<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use Illuminate\Support\Facades\DB;

/**
 * Time-of-stocks (MREPTS) — per item: when first/last received, when last sold,
 * current on-hand, and days idle since the last sale. Lifetime view (no period),
 * scoped by item-master filters. Surfaces slow movers / dead stock from the
 * ITMHIST movement dates + the live item stock columns.
 *
 * Movement codes: received = 202 (stock receiving) / 220 (misc receiving) /
 * 209 (transfer in); sold = 206 (sales invoice) / 217 (truck sales).
 */
class TimeOfStocksBuilder implements ReportBuilder
{
    use AppliesReportFilters;
    use PagesReportRows;

    private const RECEIVED = ['202', '220', '209'];

    private const SOLD = ['206', '217'];

    public function build(array $definition, array $filters): array
    {
        $p = $definition['params'] ?? [];
        $scope = $this->itemScope($filters);

        $received = "'".implode("','", self::RECEIVED)."'";
        $sold = "'".implode("','", self::SOLD)."'";
        $onHand = 'i.stock_stockroom + i.stock_selling_area + i.stock_bad_order';

        $query = DB::table('item_histories as ih')
            ->join('items as i', 'ih.item_id', '=', 'i.id')
            ->leftJoin('suppliers as s', 'i.supplier_id', '=', 's.id')
            ->join('movement_types as mt', 'ih.movement_type_id', '=', 'mt.id')
            ->selectRaw('i.code as item_code, i.description, s.name as supplier_name')
            ->selectRaw("({$onHand}) as on_hand")
            ->selectRaw("min(case when mt.code in ({$received}) then ih.doc_date end) as first_received")
            ->selectRaw("max(case when mt.code in ({$received}) then ih.doc_date end) as last_received")
            ->selectRaw("max(case when mt.code in ({$sold}) then ih.doc_date end) as last_sold")
            ->groupBy('i.id', 'i.code', 'i.description', 's.name', 'i.stock_stockroom', 'i.stock_selling_area', 'i.stock_bad_order');

        foreach (['supplier_id', 'department_id', 'classification_id', 'category_id', 'sub_category_id'] as $col) {
            if (! empty($scope[$col])) {
                $query->whereIn("i.{$col}", $scope[$col]);
            }
        }

        $order = $filters['order_by'] ?? $p['order'] ?? 'item';
        match ($order) {
            'idle' => $query->orderByRaw('max(case when mt.code in ('.$sold.') then ih.doc_date end) asc nulls last'),
            'on_hand' => $query->orderByRaw("({$onHand}) desc"),
            default => $query->orderBy('i.code'),
        };

        $paged = $this->pageRows($query, $definition, $filters, $this->rowCap($filters, $p, 1000));

        $paged['rows'] = $paged['rows']->map(function (object $row): object {
            $row->on_hand = (float) $row->on_hand;
            $row->days_idle = $row->last_sold !== null
                ? now()->startOfDay()->diffInDays($row->last_sold, absolute: true)
                : null;

            return $row;
        });

        return $paged;
    }
}
