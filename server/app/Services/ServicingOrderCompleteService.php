<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\DocStatus;
use App\Models\PayStatus;
use App\Models\ServicingOrder;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Promotes a scan-source ServicingOrder from COMPLETING into LOADING by
 * filling in customer, supplier, prices, and per-line service charges.
 *
 * Scan-source rows reach COMPLETING one of two ways: the live scan flow
 * (a picker opens a scan session, counts via /scan, then /finish-scan hands
 * off SCAN_STAGED → COMPLETING), or the ETL (`etl:supplier-servicing`) which
 * seeds qty/uom/conversion/supplier_hint + scanner metadata. Either way, the
 * count exists but customer/prices/service charges are null until completion.
 *
 * The line-level math mirrors the servicing store path (`ServicingOrderController::store()`):
 *   - 5-tier cascading discount on (qty * price) — price is per entered unit
 *   - service charge via SalesCalculationService::serviceCharge() — the shared
 *     four-mode resolver (none | percentage | flat | flat per qty)
 *   - VAT calculated VAT-inclusive on the line net + service charge
 *
 * Header rollups follow the spec formula:
 *   gross_amount = SUM(line.gross)               — supplier's goods value
 *   dm_amount    = gross_amount + SUM(svc_amount)  — total billed to customer
 *   dm_vat       = VAT-inclusive on dm_amount
 *   dm_qty       = SUM(line.qty)
 *   dm_cost      = SUM(line.qty * supplier_cost)  — left null if cost data unavailable
 */
class ServicingOrderCompleteService
{
    /**
     * @param  array  $payload  Validated request payload — see CompleteServicingOrderRequest.
     *                          {
     *                          'customer_code': string,
     *                          'supplier_code': string,
     *                          'price_level':  ?int,
     *                          'discount_code': ?int,
     *                          'pdisc1'..'pdisc5': float,
     *                          'additional_disc': float,
     *                          'remarks': ?string,
     *                          'lines': [{ 'id': int, 'price': float,
     *                          'svc_code': int, 'svc_percentage': ?float,
     *                          'svc_flat_amount': ?float,
     *                          'disc_code': ?int,
     *                          'discount_1'..'discount_5': float,
     *                          'discount_additional': float }]
     *                          }
     */
    public static function complete(ServicingOrder $order, array $payload, ?int $userId): ServicingOrder
    {
        if ($order->source !== 'scan') {
            throw new RuntimeException('Only scan-source servicing orders can be completed.');
        }
        if ($order->doc_status_name !== 'COMPLETING') {
            throw new RuntimeException('Servicing order must be in COMPLETING to complete (finish scanning first).');
        }

        $customer = Customer::where('code', $payload['customer_code'])->first()
            ?? throw new RuntimeException("Customer '{$payload['customer_code']}' not found.");
        $supplier = Supplier::where('code', $payload['supplier_code'])->first()
            ?? throw new RuntimeException("Supplier '{$payload['supplier_code']}' not found.");

        if ($customer->id === null || $supplier->id === null) {
            throw new RuntimeException('Customer and supplier must resolve to active records.');
        }

        // Index incoming line edits by line id for O(1) lookup against existing lines.
        $lineEdits = collect($payload['lines'])->keyBy('id')->all();

        return DB::transaction(function () use ($order, $payload, $userId, $customer, $supplier, $lineEdits) {
            $order->load('lines');
            SupplierItemGuard::validate($order->lines->toArray(), $supplier->id, 'lines');

            // Verify every persisted line has a matching edit payload — no
            // implicit retention, no implicit deletion. Edits are keyed by id.
            foreach ($order->lines as $line) {
                if (! isset($lineEdits[$line->id])) {
                    throw new RuntimeException("Missing line edit for line id={$line->id}.");
                }
            }

            $totalSvc = 0.0;
            $lineRollups = [];

            foreach ($order->lines as $line) {
                $edit = $lineEdits[$line->id];

                $qty = (float) $line->qty;
                $price = (float) ($edit['price'] ?? 0);

                $amount = round($qty * $price, 2);
                $gross = SalesCalculationService::applyCascadingDiscount(
                    $amount,
                    (float) ($edit['discount_1'] ?? 0),
                    (float) ($edit['discount_2'] ?? 0),
                    (float) ($edit['discount_3'] ?? 0),
                    (float) ($edit['discount_4'] ?? 0),
                    (float) ($edit['discount_5'] ?? 0),
                    (float) ($edit['discount_additional'] ?? 0),
                );
                $discAmount = round($amount - $gross, 2);

                $svcCode = (int) ($edit['svc_code'] ?? 0);
                $svcPct = (float) ($edit['svc_percentage'] ?? 0);
                $svcFlat = (float) ($edit['svc_flat_amount'] ?? 0);
                $svcAmount = SalesCalculationService::serviceCharge($svcCode, $gross, $svcPct, $svcFlat, $qty);

                $vat = SalesCalculationService::calculateVatInclusive($gross + $svcAmount);

                $line->update([
                    'price' => $price,
                    'amount' => $amount,
                    'gross' => $gross,
                    'vat' => $vat,
                    'discount_code' => $edit['disc_code'] ?? null,
                    'discount_1' => (float) ($edit['discount_1'] ?? 0),
                    'discount_2' => (float) ($edit['discount_2'] ?? 0),
                    'discount_3' => (float) ($edit['discount_3'] ?? 0),
                    'discount_4' => (float) ($edit['discount_4'] ?? 0),
                    'discount_5' => (float) ($edit['discount_5'] ?? 0),
                    'discount_additional' => (float) ($edit['discount_additional'] ?? 0),
                    'discount_amount' => $discAmount,
                    'service_code' => $svcCode,
                    'service_percent' => $svcPct,
                    'service_additional' => $svcFlat,
                    'service_amount' => $svcAmount,
                    'return_type' => 'GOOD',
                    'supplier_id' => $supplier->id,
                ]);

                $totalSvc += $svcAmount;
                $lineRollups[] = ['amount' => $amount, 'gross' => $gross];
            }

            $headerTotals = SalesCalculationService::calculateHeaderTotals(
                $lineRollups,
                (float) ($payload['pdisc1'] ?? 0),
                (float) ($payload['pdisc2'] ?? 0),
                (float) ($payload['pdisc3'] ?? 0),
                (float) ($payload['pdisc4'] ?? 0),
                (float) ($payload['pdisc5'] ?? 0),
                (float) ($payload['additional_disc'] ?? 0),
            );

            $dmAmount = round($headerTotals['final_amount'] + $totalSvc, 2);

            $order->update([
                'doc_status_id' => DocStatus::idFor('LOADING'),
                'pay_status_id' => PayStatus::idFor('UNCLAIMED'),
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'price_level' => $payload['price_level'] ?? null,
                'discount_code' => $payload['discount_code'] ?? null,
                'percent_discount_1' => (float) ($payload['pdisc1'] ?? 0),
                'percent_discount_2' => (float) ($payload['pdisc2'] ?? 0),
                'percent_discount_3' => (float) ($payload['pdisc3'] ?? 0),
                'percent_discount_4' => (float) ($payload['pdisc4'] ?? 0),
                'percent_discount_5' => (float) ($payload['pdisc5'] ?? 0),
                'additional_discount' => (float) ($payload['additional_disc'] ?? 0),
                'gross_amount' => $headerTotals['gross_amount'],
                'item_amount' => $headerTotals['item_amount'],
                'discount_amount' => $headerTotals['discount_amount'],
                'item_discount_amount' => $headerTotals['discount_amount'],
                'dm_amount' => $dmAmount,
                'dm_vat' => SalesCalculationService::calculateVatInclusive($dmAmount),
                'dm_qty' => $order->lines->sum('qty'),
                'remarks' => $payload['remarks'] ?? $order->remarks,
                'completed_at' => now(),
                'completed_by' => $userId,
                'updated_by' => $userId,
            ]);

            return $order->fresh(['lines', 'customer', 'supplier']);
        });
    }
}
