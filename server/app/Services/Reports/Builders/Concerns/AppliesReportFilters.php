<?php

namespace App\Services\Reports\Builders\Concerns;

use App\Models\DiscountTag;
use App\Services\Reports\ReportRunner;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Shared helpers for builders that translate normalized filters into query
 * constraints. Normalized filters come from {@see ReportRunner}:
 *  - 'period' => [CarbonImmutable $start, CarbonImmutable $end]
 *  - multi/lookup filter keys => list<string>
 *  - scalar filter keys => string|int|bool
 */
trait AppliesReportFilters
{
    /** Resolve status-name(s) to their FK ids in a status lookup table. */
    protected function statusIds(array $names, string $table = 'doc_statuses'): Collection
    {
        return DB::table($table)->whereIn('name', $names)->pluck('id');
    }

    /**
     * Build the item-master scope from normalized filters (for the ITMHIST engine).
     *
     * @return array<string, mixed>
     */
    protected function itemScope(array $filters): array
    {
        $scope = [];
        foreach (['supplier_id', 'department_id', 'classification_id', 'category_id', 'sub_category_id'] as $key) {
            if (! empty($filters[$key])) {
                $scope[$key] = (array) $filters[$key];
            }
        }

        // Legacy's "Item Type" prompt. The filter key is item_type for the
        // reader's sake; the column it scopes is items.type.
        if (! empty($filters['item_type'])) {
            $scope['type'] = (array) $filters['item_type'];
        }

        if (($taxable = $this->taxableScope($filters)) !== null) {
            $scope['taxable'] = $taxable;
        }

        return $scope;
    }

    /**
     * Legacy's Tax Option prompt (VAT / Non-VAT / all), which narrows the ITEM
     * SET rather than hiding a column — distinct from the `vat` display option
     * that projects the VAT column away. Returns null for "all".
     */
    protected function taxableScope(array $filters): ?bool
    {
        return match (strtolower((string) ($filters['taxable'] ?? ''))) {
            'vat', '1', 'true' => true,
            'nonvat', 'non-vat', '0', 'false' => false,
            default => null,
        };
    }

    /**
     * Build the sales-invoice-line filter set from normalized filters (for the TSI2 engine).
     *
     * @return array<string, mixed>
     */
    protected function salesFilters(array $filters): array
    {
        $out = ['status' => $filters['status'] ?? 'POSTED'];
        if (is_array($out['status'])) {
            $out['status'] = $out['status'][0] ?? 'POSTED';
        }

        foreach (['supplier_id', 'customer_id', 'salesman_id', 'area_code', 'customer_group_id', 'department_id', 'classification_id', 'category_id', 'sub_category_id'] as $key) {
            if (! empty($filters[$key])) {
                $out[$key] = (array) $filters[$key];
            }
        }

        // Discount charge-to: reproduces the legacy SREPT036/038 "Discount
        // Option" prompt (IN-HOUSE | SUPPLIER | -). Resolved from label to
        // discount_tags ids here so the query engines stay label-agnostic.
        //
        // An unrecognised label resolves to [-1] — no rows — rather than being
        // dropped. Silently degrading to "all" would present an unfiltered
        // total as if it were a supplier claim.
        if (! empty($filters['discount_charge'])) {
            $charge = strtoupper(trim((string) $filters['discount_charge']));

            $out['discount_charge'] = $charge === 'UNTAGGED'
                ? 'UNTAGGED'
                : [DiscountTag::idForCharge($charge) ?? -1];
        }

        return $out;
    }

    /** Stock-sign SQL clause for an expression: all|nonzero|positive|negative|zero. */
    protected function stockSignClause(string $expr, ?string $mode): ?string
    {
        return match (strtolower((string) $mode)) {
            'nonzero' => "{$expr} <> 0",
            'positive' => "{$expr} > 0",
            'negative' => "{$expr} < 0",
            'zero' => "{$expr} = 0",
            default => null,
        };
    }

    /** Period as a [startString, endString] pair for whereBetween on DATE columns. */
    protected function periodStrings(array $filters): array
    {
        [$start, $end] = $filters['period'];

        return [$start->toDateString(), $end->toDateString()];
    }
}
