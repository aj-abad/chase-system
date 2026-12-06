<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use Illuminate\Support\Facades\DB;

/**
 * MREPT001 — Items Price List. The `price_level` filter selects which price tier
 * to surface (piece/case/whole), which a static column spec can't do — hence a
 * dedicated builder.
 *
 * `price_level` accepts 1-7 or the legacy "ALL LEVELS" option, which widens the
 * report to every tier at once (the pricing sheet the buyers actually use).
 * Legacy's prompt offered PRICE #1..#10, but the item master only carries seven
 * tiers, so seven is the real ceiling.
 */
class MasterItemsPriceListBuilder implements ReportBuilder
{
    use AppliesReportFilters;
    use PagesReportRows;

    /** Price tiers on the item master. */
    private const LEVELS = [1, 2, 3, 4, 5, 6, 7];

    public function build(array $definition, array $filters): array
    {
        $allLevels = strtolower((string) ($filters['price_level'] ?? '')) === 'all';
        $level = max(1, min((int) ($filters['price_level'] ?? 1), 7));

        $q = DB::table('items as i')
            ->leftJoin('departments as d', 'i.department_id', '=', 'd.id')
            ->leftJoin('suppliers as s', 'i.supplier_id', '=', 's.id');

        // The item-set narrowing legacy offered on the price sheet. `item_type`
        // is the filter key; `type` is the column it scopes.
        foreach ($this->itemScope($filters) as $column => $values) {
            if ($column === 'taxable') {
                $q->where('i.taxable', (bool) $values);

                continue;
            }
            $q->whereIn("i.{$column}", (array) $values);
        }

        if (empty($filters['include_inactive'])) {
            $q->where('i.inactive', false);
        }

        $base = [
            'i.id', 'i.code as item_code', 'i.alt_code', 'i.description', 'i.short_description',
            'i.department_id', 'd.name as department_name', 'i.supplier_id', 's.name as supplier_name',
            'i.order_uom', 'i.order_conversion', 'i.taxable',
        ];

        $q->select(array_merge($base, $this->priceColumns($allLevels, $level), ['i.supplier_cost', 'i.cost_net']))
            ->orderBy('s.name')->orderBy('i.code');

        $paged = $this->pageRows($q, $definition, $filters, $this->rowCap($filters, $definition['params'] ?? [], 20000));

        $meta = $paged['meta'] + ['price_level' => $allLevels ? 'all' : $level];
        if ($allLevels) {
            $meta['columns'] = $this->allLevelColumns($definition);
        }

        return ['rows' => $paged['rows'], 'meta' => $meta];
    }

    /**
     * One tier's three UOM prices, or every tier's when ALL LEVELS is chosen.
     *
     * @return list<string>
     */
    private function priceColumns(bool $allLevels, int $level): array
    {
        if (! $allLevels) {
            return [
                "i.piece_price_{$level} as piece_price",
                "i.case_price_{$level} as case_price",
                "i.whole_price_{$level} as whole_price",
            ];
        }

        $cols = [];
        foreach (self::LEVELS as $n) {
            $cols[] = "i.piece_price_{$n} as piece_price_{$n}";
            $cols[] = "i.case_price_{$n} as case_price_{$n}";
            $cols[] = "i.whole_price_{$n} as whole_price_{$n}";
        }

        return $cols;
    }

    /**
     * Replace the definition's three single-tier price columns with the 21
     * all-levels columns, keeping the identity columns around them so the table
     * and the export stay in step (both render meta.columns when present).
     *
     * @return list<array<string, mixed>>
     */
    private function allLevelColumns(array $definition): array
    {
        $singleTier = ['piece_price', 'case_price', 'whole_price'];
        $out = [];

        foreach ($definition['columns'] ?? [] as $col) {
            if (! in_array($col['key'] ?? '', $singleTier, true)) {
                $out[] = $col;

                continue;
            }

            // Expand this UOM's column into one per tier, in place, so the
            // piece/case/whole ordering of the original sheet is preserved.
            $uom = str_replace('_price', '', $col['key']);
            foreach (self::LEVELS as $n) {
                $out[] = [
                    'key' => "{$uom}_price_{$n}",
                    'label' => ($col['label'] ?? ucfirst($uom))." #{$n}",
                    'format' => 'currency',
                ];
            }
        }

        return $out;
    }
}
