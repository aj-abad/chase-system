<?php

namespace App\Services;

use App\Models\DocStatus;
use App\Models\Picklist;
use App\Models\WarehouseManifest;
use App\Models\WarehouseManifestDocument;
use App\Models\WarehouseManifestLineItem;
use Illuminate\Support\Facades\DB;

class WrrService
{
    /**
     * Create a Warehouse Release Report from a posted picklist.
     * Returns the created WarehouseManifest with documents and line items.
     */
    public static function createFromPicklist(Picklist $picklist, ?int $userId = null, ?int $teamLeadId = null): WarehouseManifest
    {
        $picklist->load(['lines.orderSlip.items', 'scanItems']);
        $released = self::allocateScannedQty($picklist);

        return DB::transaction(function () use ($picklist, $userId, $teamLeadId, $released) {
            // Create WRR header. Team lead is an explicit selection that defaults
            // to the picklist's team lead; team_lead_name is filled by the
            // HasTeamLeadSnapshot trait from the resolved team_lead_id.
            $wrr = WarehouseManifest::create([
                'picklist_no' => $picklist->id,
                'team_lead_id' => $teamLeadId ?? $picklist->team_lead_id,
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'created_by' => $userId,
            ]);

            if ($picklist->invoicing === 'merged') {
                self::createMergeDocuments($wrr, $picklist, $userId, $released);
            } else {
                self::createPerOsDocuments($wrr, $picklist, $userId, $released);
            }

            // Reduce outstanding qty on source OS lines
            self::reduceOutstandingQty($picklist, $released);

            // Releasing the picklist to a WRR advances it out of the scan
            // pipeline: RELEASED is the terminal delivery state (legacy DELSTAT),
            // now carried on doc_status since the delivery axis was collapsed. It
            // also drops the picklist from the POSTED|PRINTED scan picker and,
            // via the controller's status guard, blocks a second WRR.
            $fromStatus = $picklist->doc_status_name;
            $picklist->update([
                'doc_status_id' => DocStatus::idFor('RELEASED'),
                'updated_by' => $userId,
            ]);
            $picklist->logAuditAction(
                'released',
                ['doc_status' => $fromStatus],
                ['doc_status' => 'RELEASED'],
                ['wrr_id' => $wrr->id],
            );

            return $wrr;
        });
    }

    /**
     * Split each scan line's scanned quantity back across the order-slip lines
     * that asked for that SKU.
     *
     * The scan list is consolidated per item + UOM (one line per SKU, as legacy
     * keeps it), but a release is per order slip, so the picked quantity has to
     * be handed back out. Reading the scan line's total onto every order-slip
     * line instead — what this service did before — released it once per order
     * slip: two customers ordering the same SKU each got the whole pick.
     *
     * A complete pick gives every line exactly what it ordered. A short pick is
     * shared in proportion to what each line ordered, by cumulative rounding:
     * round the running share and take differences, so the parts always add up
     * to what was picked and no line can exceed its order. Legacy splits the
     * same way — picklist 165819 (ordered 180 + 12, picked 60) released 56 + 4,
     * and picklist 165818 (120 + 120 + 12, picked 96) released 46 + 45 + 5.
     *
     * @return array<string, float> "{orderSlipId}-{itemId}-{uom}" => released qty
     */
    private static function allocateScannedQty(Picklist $picklist): array
    {
        // What each order slip wants of each SKU, in picklist-line order.
        $demand = [];
        foreach ($picklist->lines as $line) {
            $os = $line->orderSlip;
            if (! $os) {
                continue;
            }
            foreach ($os->items as $osItem) {
                $qty = (float) ($osItem->os_qty ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                $demand[$osItem->item_id.'-'.$osItem->uom][] = ['os_id' => $os->id, 'qty' => $qty];
            }
        }

        $released = [];
        foreach ($demand as $key => $claims) {
            [$itemId, $uom] = self::splitKey($key);

            $picked = (float) $picklist->scanItems
                ->where('item_id', $itemId)
                ->where('uom', $uom)
                ->sum('scanned_qty');
            $wanted = array_sum(array_column($claims, 'qty'));

            if ($picked <= 0 || $wanted <= 0) {
                continue;
            }
            // Never release more than was ordered, even if the line was
            // over-scanned before over-scans were refused.
            $picked = min($picked, $wanted);

            // Whole units in, whole units out: a case cannot be split three
            // ways. Legacy quantities are whole across all 3,000,895 picklist
            // lines and all 3,452,230 release lines; the 2-decimal path is
            // there only for data that is not.
            $whole = self::allWhole($picked, $claims);

            $runningWanted = 0.0;
            $givenSoFar = 0.0;
            foreach ($claims as $claim) {
                $runningWanted += $claim['qty'];
                $cumulative = $picked * $runningWanted / $wanted;
                $cumulative = $whole ? round($cumulative) : round($cumulative, 2);
                $share = round($cumulative - $givenSoFar, 2);
                $givenSoFar = $cumulative;

                if ($share > 0) {
                    $released[$claim['os_id'].'-'.$key] = $share;
                }
            }
        }

        return $released;
    }

    /** @param  list<array{os_id: int, qty: float}>  $claims */
    private static function allWhole(float $picked, array $claims): bool
    {
        if (fmod($picked, 1.0) !== 0.0) {
            return false;
        }
        foreach ($claims as $claim) {
            if (fmod($claim['qty'], 1.0) !== 0.0) {
                return false;
            }
        }

        return true;
    }

    /** @return array{0: int, 1: string} the item id and UOM of an "{itemId}-{uom}" key */
    private static function splitKey(string $key): array
    {
        $at = strpos($key, '-');

        return [(int) substr($key, 0, $at), substr($key, $at + 1)];
    }

    /** What this order slip releases of this SKU, or 0 when it was not picked. */
    private static function releasedQty(array $released, int $orderSlipId, $osItem): float
    {
        return (float) ($released[$orderSlipId.'-'.$osItem->item_id.'-'.$osItem->uom] ?? 0);
    }

    /**
     * MERGE mode: 1 document per customer, consolidate items across OS.
     */
    private static function createMergeDocuments(WarehouseManifest $wrr, Picklist $picklist, ?int $userId, array $released): void
    {
        // Group order slips by customer
        $byCustomer = [];
        foreach ($picklist->lines as $line) {
            $os = $line->orderSlip;
            if (! $os) {
                continue;
            }
            $custKey = $os->customer_id ?? $line->customer_code;
            $byCustomer[$custKey]['os_list'][] = $os;
            $byCustomer[$custKey]['customer_code'] = $line->customer_code;
            $byCustomer[$custKey]['company'] = $line->company ?? $os->company;
        }

        foreach ($byCustomer as $group) {
            $firstOs = $group['os_list'][0];

            $doc = self::createDocument($wrr, $firstOs, $group['customer_code'], $group['company'], $userId);

            // Consolidate items across all OS for this customer
            $consolidated = [];
            foreach ($group['os_list'] as $os) {
                foreach ($os->items as $osItem) {
                    $releasedQty = self::releasedQty($released, $os->id, $osItem);
                    if ($releasedQty <= 0) {
                        continue;
                    }

                    $ratio = $releasedQty / max($osItem->qty, 1);
                    $key = $osItem->item_id.'-'.$osItem->uom;
                    if (isset($consolidated[$key])) {
                        $consolidated[$key]['qty'] += $releasedQty;
                        $consolidated[$key]['scan_qty'] += $releasedQty;
                        $consolidated[$key]['amount'] = round($consolidated[$key]['amount'] + ($osItem->amount ?? 0) * $ratio, 2);
                        $consolidated[$key]['gross'] = round($consolidated[$key]['gross'] + ($osItem->gross ?? 0) * $ratio, 2);
                    } else {
                        $consolidated[$key] = self::buildLineData($osItem, $releasedQty, $ratio);
                    }
                }
            }

            $lineNumber = 1;
            foreach ($consolidated as $lineData) {
                $lineData['vat'] = SalesCalculationService::calculateVatInclusive($lineData['gross']);
                self::createLineItem($wrr, $doc, $lineData, $lineNumber++);
            }

            self::recalcDocumentTotals($doc);
        }
    }

    /**
     * PER_OS mode: 1 document per order slip.
     */
    private static function createPerOsDocuments(WarehouseManifest $wrr, Picklist $picklist, ?int $userId, array $released): void
    {
        foreach ($picklist->lines as $line) {
            $os = $line->orderSlip;
            if (! $os) {
                continue;
            }

            $doc = self::createDocument($wrr, $os, $line->customer_code, $line->company ?? $os->company, $userId);

            $lineNumber = 1;
            foreach ($os->items as $osItem) {
                $releasedQty = self::releasedQty($released, $os->id, $osItem);
                if ($releasedQty <= 0) {
                    continue;
                }

                $ratio = $releasedQty / max($osItem->qty, 1);
                $lineData = self::buildLineData($osItem, $releasedQty, $ratio);
                $lineData['vat'] = SalesCalculationService::calculateVatInclusive($lineData['gross']);

                self::createLineItem($wrr, $doc, $lineData, $lineNumber++);
            }

            self::recalcDocumentTotals($doc);
        }
    }

    private static function createDocument(
        WarehouseManifest $wrr,
        $os,
        ?string $customerCode,
        ?string $company,
        ?int $userId,
    ): WarehouseManifestDocument {
        return $wrr->documents()->create([
            'doc_date' => now()->toDateString(),
            'os_number' => $os->id,
            'os_date' => $os->os_date,
            'location' => $os->location ?? 'STOCKROOM',
            'customer_code' => $customerCode,
            'company' => $company,
            'customer_group_id' => $os->customer_group_id,
            'salesman_id' => $os->salesman_id,
            'vehicle' => $os->vehicle,
            'vehicle_description' => $os->vehicle_description,
            'terms' => $os->terms,
            'remarks' => $os->remarks,
            'discount_code' => $os->discount_code,
            'pay_type' => $os->pay_type,
            'van_delivery_doc' => $wrr->picklist_no,
            'created_by' => $userId,
        ]);
    }

    private static function buildLineData($osItem, float $releasedQty, float $ratio): array
    {
        return [
            'item_id' => $osItem->item_id,
            'item_description' => $osItem->item_description,
            'price_level' => $osItem->price_level,
            'qty' => $releasedQty,
            'uom' => $osItem->uom,
            'conversion' => $osItem->conversion,
            'price' => $osItem->price,
            'amount' => round(($osItem->amount ?? 0) * $ratio, 2),
            'gross' => round(($osItem->gross ?? 0) * $ratio, 2),
            'vat' => 0,
            'discount_code' => $osItem->discount_code,
            'discount_1' => $osItem->discount_1,
            'discount_2' => $osItem->discount_2,
            'discount_3' => $osItem->discount_3,
            'discount_4' => $osItem->discount_4,
            'discount_5' => $osItem->discount_5,
            'discount_additional' => $osItem->discount_additional,
            'discount_amount' => $osItem->discount_amount,
            'net_cost' => $osItem->net_cost,
            'unit_net_cost' => $osItem->unit_net_cost,
            'os_qty' => $osItem->os_qty,
            'os_conversion' => $osItem->os_conversion,
            'scan_qty' => $releasedQty,
            'scan_conversion' => $osItem->conversion,
            'supplier_id' => $osItem->supplier_id,
            'supplier_cost' => $osItem->supplier_cost,
            'item_type' => $osItem->item_type,
            'taxable' => $osItem->taxable,
            'with_serial' => $osItem->with_serial,
            'with_expiry' => $osItem->with_expiry,
            'location' => $osItem->location,
            'salesman_id' => $osItem->salesman_id,
            'transaction_type' => 'S',
        ];
    }

    private static function createLineItem(
        WarehouseManifest $wrr,
        WarehouseManifestDocument $doc,
        array $lineData,
        int $lineNumber,
    ): void {
        WarehouseManifestLineItem::create(array_merge($lineData, [
            'wrr_no' => $wrr->id,
            'doc_no' => $doc->id,
            'line_number' => $lineNumber,
        ]));
    }

    /**
     * Roll a document's lines into its header totals. Public because the WRR
     * line editor recomputes through the same path — the biller's edits and the
     * picklist-generated set must produce identical arithmetic.
     */
    public static function recalcDocumentTotals(WarehouseManifestDocument $doc): void
    {
        $lines = WarehouseManifestLineItem::where('doc_no', $doc->id)->get();

        $grossAmount = $lines->sum('amount');
        $itemAmount = $lines->sum('gross');
        $siQty = $lines->sum('qty');
        $siCost = $lines->sum(fn ($l) => ($l->net_cost ?? 0) * ($l->qty ?? 0));

        $headerCalc = SalesCalculationService::calculateHeaderTotals(
            $lines->map(fn ($l) => ['amount' => (float) $l->amount, 'gross' => (float) $l->gross])->toArray(),
            (float) ($doc->percent_discount_1 ?? 0),
            (float) ($doc->percent_discount_2 ?? 0),
            (float) ($doc->percent_discount_3 ?? 0),
            (float) ($doc->percent_discount_4 ?? 0),
            (float) ($doc->percent_discount_5 ?? 0),
            (float) ($doc->additional_discount ?? 0),
        );

        $doc->update([
            'gross_amount' => $headerCalc['gross_amount'],
            'item_amount' => $headerCalc['item_amount'],
            'discount_amount' => $headerCalc['discount_amount'],
            'si_amount' => $headerCalc['final_amount'],
            'si_vat' => $headerCalc['vat'],
            'si_qty' => $siQty,
            'si_cost' => round($siCost, 2),
            'balance' => $headerCalc['final_amount'],
        ]);
    }

    /**
     * Reduce os_qty on the source order-slip lines by what each of them
     * released — its share of the consolidated pick, not the whole pick (which
     * used to close out every order slip wanting the SKU on the first release).
     * What stays outstanding is what a later picklist can still pick up.
     *
     * @param  array<string, float>  $released  from {@see allocateScannedQty()}
     */
    private static function reduceOutstandingQty(Picklist $picklist, array $released): void
    {
        foreach ($picklist->lines as $line) {
            $os = $line->orderSlip;
            if (! $os) {
                continue;
            }

            foreach ($os->items as $osItem) {
                $releasedQty = self::releasedQty($released, $os->id, $osItem);

                if ($releasedQty > 0) {
                    $osItem->update(['os_qty' => max(0, round(($osItem->os_qty ?? 0) - $releasedQty, 2))]);
                }
            }
        }
    }
}
