<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Credit-memo line (TCM2) returns reporting engine — the returns analog of
 * {@see SalesInvoiceItemReport}. Backs the customer-returns aggregate family
 * ("Return From Customer Per Supplier", "Customer Returns Summary", "Grouped
 * Items Returns"): one parametric {@see aggregate()} over the same dimension set,
 * reading `credit_memos JOIN credit_memo_items` for POSTED memos in a period.
 *
 * Schema translation:
 *  - `TCM2` line → `credit_memo_items`; `TCM1` header → `credit_memos`.
 *  - Supplier is attributed via the item master (`items.supplier_id`) — the line
 *    snapshot `credit_memo_items.supplier_id` did not survive ETL (100% NULL),
 *    exactly as on the sales side.
 *  - `DOCSTAT='POSTED'` → `doc_status_id`; period filters `credit_memos.cm_date`.
 *  - `returns` = Σ line amount (the credited value); cost = Σ net_cost.
 */
class CreditMemoItemReport
{
    /** @var array<string, array{select: array<string, string>, group: list<string>}> */
    private const DIMENSIONS = [
        'supplier' => [
            'select' => ['supplier_id' => 'i.supplier_id', 'supplier_name' => 's.name'],
            'group' => ['i.supplier_id', 's.name'],
        ],
        'customer' => [
            'select' => ['customer_id' => 'cm.customer_id', 'customer_name' => 'c.name'],
            'group' => ['cm.customer_id', 'c.name'],
        ],
        // Line first, header fallback — TCM2.SCODE is the populated one in legacy.
        'salesman' => [
            'select' => ['salesman_id' => self::SALESMAN, 'salesman_name' => 'sm.name'],
            'group' => [self::SALESMAN, 'sm.name'],
        ],
        'item' => [
            'select' => ['item_id' => 'cmi.item_id', 'item_code' => 'i.code', 'description' => 'i.description'],
            'group' => ['cmi.item_id', 'i.code', 'i.description'],
        ],
        'area' => [
            'select' => ['area_code' => 'c.area_code', 'area_name' => 'c.area_name'],
            'group' => ['c.area_code', 'c.area_name'],
        ],
    ];

    private const SALESMAN = 'coalesce(cmi.salesman_id, cm.salesman_id)';

    /** Aggregate metric expressions, keyed by output alias. */
    private const METRICS = [
        'qty' => 'sum(cmi.qty)',
        'gross' => 'sum(cmi.gross)',
        'returns' => 'sum(cmi.amount)',
        'discount' => 'sum(cmi.discount_amount)',
        'vat' => 'sum(cmi.vat)',
        'cost' => 'sum(cmi.net_cost)',
        'memo_count' => 'count(distinct cm.id)',
        'line_count' => 'count(*)',
    ];

    /**
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  array<string, mixed>  $filters
     */
    public function baseQuery(array $range, array $filters = []): Builder
    {
        $status = $filters['status'] ?? 'POSTED';

        $query = DB::table('credit_memo_items as cmi')
            ->join('credit_memos as cm', 'cmi.credit_memo_id', '=', 'cm.id')
            ->leftJoin('items as i', 'cmi.item_id', '=', 'i.id')
            ->leftJoin('suppliers as s', 'i.supplier_id', '=', 's.id')
            ->leftJoin('customers as c', 'cm.customer_id', '=', 'c.id')
            ->leftJoin('salesmen as sm', 'sm.id', '=', DB::raw(self::SALESMAN))
            ->whereBetween('cm.cm_date', [$range[0]->toDateString(), $range[1]->toDateString()])
            ->whereNull('cm.deleted_at');

        if ($status !== null && $status !== 'ALL') {
            $query->whereIn('cm.doc_status_id', DB::table('doc_statuses')->where('name', $status)->pluck('id'));
        }

        $columnFor = [
            'supplier_id' => 'i.supplier_id',
            'customer_id' => 'cm.customer_id',
            'salesman_id' => self::SALESMAN,
            'area_code' => 'c.area_code',
            'customer_group_id' => 'cm.customer_group_id',
            'department_id' => 'i.department_id',
            'classification_id' => 'i.classification_id',
            'category_id' => 'i.category_id',
            'sub_category_id' => 'i.sub_category_id',
        ];

        foreach ($columnFor as $key => $column) {
            if (! empty($filters[$key])) {
                $query->whereIn(str_contains($column, '(') ? DB::raw($column) : $column, (array) $filters[$key]);
            }
        }

        return $query;
    }

    /**
     * Aggregate return metrics grouped by one or more dimensions.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  list<string>  $dimensions
     * @param  array<string, mixed>  $filters
     * @param  'dimension'|'returns'|'qty'  $order
     * @return Collection<int, object>
     */
    public function aggregate(array $range, array $dimensions, array $filters = [], string $order = 'dimension', ?int $limit = null): Collection
    {
        $query = $this->aggregateQuery($range, $dimensions, $filters, $order);

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $this->castAggregateRows($query->get());
    }

    /**
     * The unlimited aggregate query behind {@see aggregate()} — handed to the
     * report builders so they can count, page and total it themselves.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @param  list<string>  $dimensions
     * @param  array<string, mixed>  $filters
     */
    public function aggregateQuery(array $range, array $dimensions, array $filters = [], string $order = 'dimension'): Builder
    {
        $select = [];
        $group = [];

        foreach ($dimensions as $dim) {
            $spec = self::DIMENSIONS[$dim] ?? throw new \InvalidArgumentException("Unknown report dimension: {$dim}");
            foreach ($spec['select'] as $alias => $expr) {
                $select[] = "{$expr} as {$alias}";
            }
            $group = array_merge($group, $spec['group']);
        }

        foreach (self::METRICS as $alias => $expr) {
            $select[] = "{$expr} as {$alias}";
        }

        $query = $this->baseQuery($range, $filters)
            ->selectRaw(implode(', ', $select))
            ->groupByRaw(implode(', ', $group));

        match ($order) {
            'returns' => $query->orderByRaw(self::METRICS['returns'].' desc'),
            'qty' => $query->orderByRaw(self::METRICS['qty'].' desc'),
            default => $query->orderByRaw(implode(', ', $group)),
        };

        return $query;
    }

    /**
     * Apply the numeric casts to aggregate rows fetched from {@see aggregateQuery()}.
     *
     * @param  Collection<int, object>  $rows
     * @return Collection<int, object>
     */
    public function castAggregateRows(Collection $rows): Collection
    {
        return $rows->map($this->castMetrics(...));
    }

    private function castMetrics(object $row): object
    {
        foreach (array_keys(self::METRICS) as $alias) {
            if (isset($row->{$alias})) {
                $row->{$alias} = in_array($alias, ['memo_count', 'line_count'], true)
                    ? (int) $row->{$alias}
                    : round((float) $row->{$alias}, 2);
            }
        }

        return $row;
    }
}
