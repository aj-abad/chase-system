<?php

namespace App\Services;

use App\Models\ArLedger;
use App\Models\ArLedgerItem;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PayStatus;
use App\Models\SalesInvoice;
use App\Models\Salesman;
use Illuminate\Support\Facades\DB;

class SalesInvoicePostService
{
    /**
     * Post a sales invoice — the most critical operation in the system.
     * Transaction-wrapped: inventory decrement + AR creation + status update.
     */
    public static function post(SalesInvoice $si, ?int $userId = null): SalesInvoice
    {
        return DB::transaction(function () use ($si, $userId) {
            $si = SalesInvoice::lockForUpdate()->findOrFail($si->id);
            if ($si->doc_status_name !== 'PENDING') {
                throw new \RuntimeException('Only PENDING sales invoices can be posted.');
            }
            $si->load(['items', 'customer']);

            // 1. Assign the official SI number above any recently imported history.
            $maxIssued = max(
                (int) SalesInvoice::withTrashed()->max('si_number'),
                (int) DB::table('sales_invoice_archives')->max('si_number'),
            );
            $si->si_number = NumberCounterService::next(SalesInvoice::NUMBER_COUNTER, $maxIssued);
            $si->si_date = now()->toDateString();

            // 2. Process each line item — update inventory + append item-ledger rows
            $custCode = $si->customer?->code ?? '';
            $custName = $si->customer?->name ?? '';
            $description = "SALES INVOICE ({$custCode} - {$custName})";

            foreach ($si->items as $line) {
                if (! $line->item_id) {
                    continue;
                }

                $item = Item::lockForUpdate()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $trType = $line->transaction_type ?? 'S';
                // Sales/discounts remove stock; returns add it back. Any other
                // type has no inventory effect — skip both ledger and stock.
                $sign = in_array($trType, ['S', 'D'], true) ? '-' : ($trType === 'R' ? '+' : null);
                if ($sign === null) {
                    continue;
                }

                $qtyImpact = (float) ($line->qty ?? 0) * (float) ($line->conversion ?? 1);

                // Item-ledger row — emitted BEFORE the stock mutation so
                // begin_inventory reflects the pre-post on-hand. See ItemHistoryWriter.
                ItemHistoryWriter::record($item, new MovementContext(
                    movementTypeCode: '206',
                    sign: $sign,
                    qty: (float) ($line->qty ?? 0),
                    conversion: (float) ($line->conversion ?? 1),
                    uom: $line->uom,
                    docNo: (int) $si->si_number,
                    docDate: $si->doc_date,
                    transactionDate: $si->si_date,
                    description: $description,
                    location1: $line->location ?? 'SELLING AREA',
                    itemCost: $line->unit_net_cost ?? $item->unit_cost_net,
                    itemPrice: $line->price,
                    userId: $userId,
                    sourceType: $si->getMorphClass(),
                    sourceId: $si->id,
                    sourceLineId: $line->id,
                ));

                $item->stock_selling_area = ($item->stock_selling_area ?? 0)
                    + ($sign === '-' ? -$qtyImpact : $qtyImpact);
                $item->last_sold_at = now();
                $item->save();
            }

            // 3. Recalculate header totals
            $grossAmount = $si->items->sum('amount');
            $itemAmount = $si->items->sum('gross');
            $siQty = $si->items->sum('qty');
            $siCost = $si->items->sum(fn ($l) => ($l->net_cost ?? 0) * ($l->qty ?? 0));

            $headerCalc = SalesCalculationService::calculateHeaderTotals(
                $si->items->map(fn ($l) => [
                    'amount' => (float) ($l->amount ?? 0),
                    'gross' => (float) ($l->gross ?? 0),
                ])->toArray(),
                (float) ($si->percent_discount_1 ?? 0),
                (float) ($si->percent_discount_2 ?? 0),
                (float) ($si->percent_discount_3 ?? 0),
                (float) ($si->percent_discount_4 ?? 0),
                (float) ($si->percent_discount_5 ?? 0),
                (float) ($si->additional_discount ?? 0),
            );

            $si->gross_amount = $headerCalc['gross_amount'];
            $si->item_amount = $headerCalc['item_amount'];
            $si->si_amount = $headerCalc['final_amount'];
            $si->si_vat = $headerCalc['vat'];
            $si->discount_amount = $headerCalc['discount_amount'];
            $si->si_qty = $siQty;
            $si->si_cost = round($siCost, 2);

            // 4. Determine payment status
            $terms = (float) ($si->terms ?? 0);
            if ($terms <= 0) {
                // Cash sale
                $si->pay_status_id = PayStatus::idFor('PAID');
                $si->pay_type = 'CASH';
                $si->pay_amount = $si->si_amount;
                $si->balance = 0;
            } else {
                // Credit sale
                $si->pay_status_id = PayStatus::idFor('UNPAID');
                $si->pay_type = 'CREDIT';
                $si->pay_amount = 0;
                $si->balance = $si->si_amount;
                $si->due_date = date('Y-m-d', strtotime($si->si_date.' + '.(int) $terms.' days'));

                // 5. Create AR ledger item for credit sales
                // Find or create an open AR ledger grouped by salesman/collector
                ArLedgerItem::create([
                    'ar_ledger_id' => self::getOrCreateArLedgerId($userId, $si->salesman_id, $si->company),
                    'si_number' => $si->si_number,
                    'doc_date' => $si->doc_date,
                    'si_date' => $si->si_date,
                    'customer_code' => $si->customer?->code,
                    'company' => $si->company,
                    'salesman_id' => $si->salesman_id,
                    'si_amount' => $si->si_amount,
                    'si_vat' => $si->si_vat,
                    'si_qty' => $si->si_qty,
                    'si_cost' => $si->si_cost,
                    'return_amount' => 0,
                    'pay_amount' => 0,
                    'balance' => $si->si_amount,
                    'pay_status_id' => PayStatus::idFor('UNPAID'),
                    // NB: ar_ledger_items has no SI-category pay_type column — it was
                    // renamed to payment_method (a different domain: the AR collection
                    // method, set when a payment is recorded). Writing it here threw
                    // "column pay_type does not exist" and broke every credit-sale post.
                    'created_by' => $userId,
                ]);
            }

            // 6. Finalize
            $si->doc_status_id = DocStatus::idFor('POSTED');
            $si->updated_by = $userId;
            $si->save();

            $si->logAuditAction(
                'posted',
                ['doc_status' => 'PENDING'],
                ['doc_status' => 'POSTED', 'si_number' => $si->si_number],
            );

            return $si;
        });
    }

    /**
     * Get or create an AR ledger to attach items to.
     * Groups by salesman/collector code for the current day.
     */
    private static function getOrCreateArLedgerId(?int $userId, ?int $salesmanId = null, ?string $company = null): int
    {
        // Resolve salesman ID to legacy code for collector_code matching
        // (collector_code is still varchar — will be normalized in a future phase)
        $collectorCode = null;
        $collectorName = 'AUTO';
        if ($salesmanId) {
            $salesman = Salesman::find($salesmanId);
            $collectorCode = $salesman?->code;
            $collectorName = $salesman?->name ?? $collectorCode ?? 'AUTO';
        }

        // Find today's open AR ledger for this collector, or create one
        $query = ArLedger::whereDate('created_at', today())
            ->withStatus('OPEN')
            ->whereNull('cancelled_reason');

        if ($collectorCode) {
            $query->where('collector_code', $collectorCode);
        } else {
            $query->whereNull('collector_code');
        }

        $ledger = $query->first();

        if (! $ledger) {
            $ledger = ArLedger::create([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'collector_code' => $collectorCode,
                'collector_name' => $collectorName,
                'total_si' => 0,
                'total_collection' => 0,
                'created_by' => $userId,
            ]);
        }

        return $ledger->id;
    }
}
