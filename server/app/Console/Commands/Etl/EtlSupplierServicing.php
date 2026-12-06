<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\Item;
use App\Models\ServicingOrder;
use App\Models\ServicingOrderLine;

/**
 * ETL legacy supplier-servicing documents into `servicing_orders`.
 *
 * TDMS1 is a consignment-sale + commission document — distinct from the standalone
 * TDM "Debit Memo" (supplier-only return-to-supplier), even though its `DOCTYPE`
 * disposition is usually 'DEBIT MEMO' (the *sold* case; the other value is
 * 'RETURN ONLY'). An earlier pipeline (since retired) mis-migrated it into a
 * `debit_memos` table on that name collision; it belongs in `servicing_orders`.
 * One source path lands here — `source='formal'` (~1,237 rows, enters at LOADING).
 *
 * `source='scan'` rows are NOT migrated. An earlier revision also claimed
 * TSIX1 type=B (~156,627 rows) on the reasoning that empty CUSTCODE + zero money
 * meant "not a sales document". That inference was wrong: type=B owns every one of
 * TSIX3's 1,002,874 order-slip links and TSIX2OS's 3,000,895 scan items, and no
 * other TSIXTYPE has any. It is the GROUP picklist — merged across many customers,
 * which is exactly why it carries no single CUSTCODE and no header money (both live
 * on the linked order slips). EtlPicklists already migrates it correctly.
 *
 * The `source='scan'` lifecycle itself stays valid — scan-staged servicing orders
 * are created through the app, not ETL. See ServicingOrderCompleteService.
 *
 * Spec: docs/order-to-cash/10-supplier-servicing.md
 * Plan: docs/SUPPLIER_SERVICING_MIGRATION_PLAN.md
 */
class EtlSupplierServicing extends EtlCommand
{
    protected $signature = 'etl:supplier-servicing {--fresh}';

    protected $description = 'ETL legacy supplier servicing (formal TDMS1/TDMS2)';

    // Required by EtlCommand abstract — we override handle() so these are not used.
    protected function legacyTable(): string
    {
        return 'TDMS1';
    }

    protected function model(): string
    {
        return ServicingOrder::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadUserMap();
        $this->loadSupplierMap();

        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));
        $customerMap = $this->buildMap(Customer::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        if ($this->option('fresh')) {
            $this->truncateModels([ServicingOrderLine::class, ServicingOrder::class]);
        }

        $now = now()->toDateTimeString();

        $this->migrateFormal($customerMap, $itemMap, $now);

        return self::SUCCESS;
    }

    // ───────────────────────────────────────────────────────────────────────
    // Formal path (TDMS1/TDMS2 → servicing_orders source='formal')
    // ───────────────────────────────────────────────────────────────────────

    private function migrateFormal(array $customerMap, array $itemMap, string $now): void
    {
        $this->info('Migrating TDMS1 (formal supplier servicing headers)...');
        $this->migrateTable('TDMS1', ServicingOrder::class, 'DOCNO', 1000, function ($row) use ($customerMap, $now) {
            $custCode = $this->legacyCustomerCode($row->CUSTCODE);
            $custCode = $custCode !== null ? rtrim($custCode, ',') : null;

            // C-prefix numeric fallback — legacy CUSTCODE has both 'C8076' and '8076' formats.
            $customerId = $custCode ? ($customerMap[$custCode] ?? null) : null;
            if ($customerId === null && $custCode !== null && preg_match('/^[0-9]+$/', $custCode)) {
                $customerId = $customerMap['C'.$custCode] ?? null;
            }

            $suppCode = $this->trimOrNull($row->SUPPCODE);
            $supplierId = $suppCode ? ($this->supplierMap[$suppCode] ?? null) : null;
            if ($supplierId === null && $suppCode !== null && preg_match('/^[0-9]+$/', $suppCode)) {
                $supplierId = $this->supplierMap['V'.$suppCode] ?? null;
            }

            $cancelledAt = $this->nullIfZero($row->CANCELLEDDATE)
                ? $this->legacyDateTime($row->CANCELLEDDATE, $row->CANCELLEDTIME)
                : null;

            return [
                'source' => 'formal',
                'id' => $row->DOCNO,
                'dm_date' => $this->legacyDate($row->DMDATE),
                'rr_no' => $this->nullIfZero($row->RRNO),
                'rr_date' => $this->legacyDate($row->RRDATE),
                'rr_amount' => $row->RRAMT,
                'ref_no' => $this->trimOrNull($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'location' => $this->trimOrNull($row->LOCATION),
                'doc_type' => $this->trimOrNull($row->DOCTYPE),
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'pay_status_id' => $this->resolvePayStatusId($row->PAYSTAT),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'supplier_id' => $supplierId,
                'supplier_name' => $this->trimOrNull($row->SUPPNAME),
                'customer_id' => $customerId,
                'customer_name' => $this->trimOrNull($row->CUSTNAME),
                'gross_amount' => $row->GROSSAMT,
                'discount_code' => $this->nullIfZero($row->DISCCODE),
                'percent_discount_1' => $row->PDISC1,
                'percent_discount_2' => $row->PDISC2,
                'percent_discount_3' => $row->PDISC3,
                'percent_discount_4' => $row->PDISC4,
                'percent_discount_5' => $row->PDISC5,
                'additional_discount' => $row->ADISC,
                'item_amount' => $row->ITEMAMT,
                'dm_amount' => $row->DMAMT,
                'dm_vat' => $row->DMVAT,
                'dm_qty' => $row->DMQTY,
                'dm_cost' => $row->DMCOST,
                'discount_amount' => $row->DISCAMT,
                'item_discount_amount' => $row->IDISCAMT,
                'scan_qty' => $row->SCANQTY,
                'scan_conversion' => $row->SCANCONV,
                'scan_tag' => $this->normalizeTagBool($row->SCANTAG) ?? false,
                'price_level' => $this->nullIfZero($row->PRCLVL),
                'posted_at' => $this->nullIfZero($row->POSTEDDATE)
                    ? $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME)
                    : null,
                'posted_by' => $this->resolveUserId($row->POSTEDUSER),
                'printed_at' => $this->nullIfZero($row->PRINTEDDATE)
                    ? $this->legacyDateTime($row->PRINTEDDATE, $row->PRINTEDTIME)
                    : null,
                'printed_by' => $this->resolveUserId($row->PRINTEDUSER),
                'cancelled_at' => $cancelledAt,
                'cancelled_by' => $this->resolveUserId($row->CANCELLEDUSER),
                'cancelled_reason' => $this->trimOrNull($row->CANCELLEDREASON),
                'created_by' => $this->resolveUserId($row->CREATEDUSER),
                'updated_by' => $this->resolveUserId($row->UPDATEDUSER),
                'deleted_at' => $cancelledAt,
                'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME) ?? $now,
                'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME) ?? $now,
            ];
        });

        $headerMap = $this->buildMap(
            ServicingOrder::class,
            'id',
            'id',
            fn ($q) => $q->where('source', 'formal'),
        );

        $this->info('Migrating TDMS2 (formal supplier servicing lines)...');
        $this->migrateTable('TDMS2', ServicingOrderLine::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($headerMap, $itemMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'servicing_order_id' => $headerId,
                'line_number' => $row->RECNO,
                'dm_date' => $this->legacyDate($row->DMDATE),
                'rr_no' => $this->nullIfZero($row->RRNO),
                'rr_date' => $this->legacyDate($row->RRDATE),
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'item_description' => $this->trimOrNull($row->ITEMDESC),
                'qty' => $row->QTY,
                'uom' => $this->trimOrNull($row->UOM),
                'conversion' => $row->CONV,
                'price' => $row->PRICE,
                'amount' => $row->AMOUNT,
                'gross' => $row->GROSS,
                'vat' => $row->VAT,
                'discount_code' => $this->nullIfZero($row->DISCCODE),
                'discount_1' => $row->DISC1,
                'discount_2' => $row->DISC2,
                'discount_3' => $row->DISC3,
                'discount_4' => $row->DISC4,
                'discount_5' => $row->DISC5,
                'discount_additional' => $row->DISCA,
                'discount_amount' => $row->DISCAMT,
                'service_code' => $this->nullIfZero($row->SVCCODE),
                'service_percent' => $row->SVCP,
                'service_additional' => $row->SVCA,
                'service_amount' => $row->SVCAMOUNT,
                'net_cost' => $row->NETCOST,
                'unit_net_cost' => $row->UNETCOST,
                'rr_qty' => $row->RRQTY,
                'rr_conversion' => $row->RRCONV,
                'return_type' => $this->trimOrNull($row->RETTYPE),
                'location' => $this->trimOrNull($row->LOCATION),
                'supplier_id' => $this->resolveSupplierId($row->SUPPCODE),
                'supplier_cost' => $row->SUPPCOST,
                'department' => $this->nullIfZero($row->DEPT),
                'classification' => $this->nullIfZero($row->CLASST),
                'category' => $this->nullIfZero($row->CATEGORY),
                'sub_category' => $this->nullIfZero($row->SUBCAT),
                'item_type' => $this->trimOrNull($row->ITEMTYPE),
                'taxable' => (bool) ($row->TAXABLE ?? false),
                'with_serial' => (bool) ($row->WITHSERIAL ?? false),
                'with_expiry' => (bool) ($row->WITHEXPIRY ?? false),
                'serial_no' => $this->trimOrNull($row->SERIALNO),
                'lot_no' => $this->trimOrNull($row->LOTNO),
                'expiry' => $this->legacyDate($row->EXPIRY),
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) ($row->PTAG ?? false),
                'sort_order' => $row->RECNO,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });
    }
}
