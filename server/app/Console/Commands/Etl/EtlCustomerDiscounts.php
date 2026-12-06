<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\CustomerDiscount;

class EtlCustomerDiscounts extends EtlCommand
{
    protected $signature = 'etl:customer-discounts {--fresh : Truncate target table first}';

    protected $description = 'Migrate CUSTDISC (per-customer-per-supplier discounts) from legacy SQL Server to customer_discounts';

    private ?array $customerMap = null;

    /** Resolved (customer_id:supplier_id) pairs already emitted — dedup guard for the unique index. */
    private array $seen = [];

    private int $skippedOrphan = 0;

    private int $skippedDup = 0;

    protected function legacyTable(): string
    {
        return 'CUSTDISC';
    }

    protected function model(): string
    {
        return CustomerDiscount::class;
    }

    /**
     * CUSTDISC has no single-column PK — keyset-paginate on the composite
     * business key so chunking can never silently skip rows.
     */
    protected function legacyOrderColumn(): string|array
    {
        return ['CUSTCODE', 'SUPPCODE'];
    }

    protected function transformRow(object $row): array
    {
        if ($this->customerMap === null) {
            $this->customerMap = $this->buildMap(
                Customer::class, 'id', 'code', fn ($q) => $q->whereNotNull('code')
            );
        }

        // Resolve customer. Legacy CUSTCODE appears as both 'C10009' and the bare
        // numeric '00001' — fall back to the C-prefixed form when the bare misses.
        $custCode = $this->legacyCustomerCode($row->CUSTCODE);
        $custCode = $custCode !== null ? rtrim($custCode, ',') : null;
        $customerId = $custCode ? ($this->customerMap[$custCode] ?? null) : null;
        if ($customerId === null && $custCode !== null && preg_match('/^[0-9]+$/', $custCode)) {
            $customerId = $this->customerMap['C'.$custCode] ?? null;
        }

        if ($customerId === null) {
            $this->skippedOrphan++;

            return []; // orphan customer — base loop skips empty rows
        }

        $supplierId = $this->resolveSupplierId($row->SUPPCODE);

        // Guard the (customer_id, supplier_id) unique index against code-normalization
        // collisions (distinct legacy codes can resolve to the same FK pair).
        $pairKey = $customerId.':'.($supplierId ?? 'null');
        if (isset($this->seen[$pairKey])) {
            $this->skippedDup++;

            return [];
        }
        $this->seen[$pairKey] = true;

        return [
            'customer_id' => $customerId,
            'supplier_id' => $supplierId,
            'supplier_name' => $this->trimOrNull($row->SUPPNAME),
            'discount_1' => $row->DISC1,
            'discount_2' => $row->DISC2,
            'discount_3' => $row->DISC3,
            'discount_4' => $row->DISC4,
            'discount_5' => $row->DISC5,
            'discount_additional' => $row->DISCA,
            'discount_amount' => $row->DISCAMT,
            'discount_tag' => $this->trimOrNull($row->DISCTAG),
            'funding_source' => $this->trimOrNull($row->DISCSTR),
            'legacy_disc_code' => $row->DISCCODE,
            'promo_tag' => $row->PROMOTAG,
            'start_date' => $this->legacyDate($row->SDATE),
            'end_date' => $this->legacyDate($row->EDATE),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'updated_by' => $this->resolveUserId($row->UPDATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME),
        ];
    }

    protected function afterImport(): void
    {
        if ($this->skippedOrphan > 0) {
            $this->warn("Skipped {$this->skippedOrphan} rows with unresolved customer code.");
        }
        if ($this->skippedDup > 0) {
            $this->warn("Skipped {$this->skippedDup} rows collapsing to a duplicate (customer, supplier) pair.");
        }
    }
}
