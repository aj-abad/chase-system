<?php

namespace App\Services\Reports\Builders;

use App\Services\Reports\Builders\Concerns\AppliesReportFilters;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Facades\DB;

/**
 * Declarative single-table (optionally joined) SELECT builder. Covers the bulk of
 * the register / list reports (purchase orders, stock receiving, sales-invoice
 * register, credit memos, journals, vouchers, location transfers, collection list,
 * credit-memo raw lines, inventory count sheets, master lists, physical variance…).
 *
 * The `params` block is a small query spec:
 *  - from, alias, deleted_at (bool), date_column
 *  - joins: [{table, alias, on:[left,right], type:left|inner}]
 *  - status / pay_status: {column, table, param, default}  (default null = all statuses)
 *  - filters: [{param, column}]  (whereIn when the param is supplied)
 *  - where: [{column, op, value?, table?, when_param?}]  op ∈ =,!=,<,>,<=,>=,not_null,null,in_status,not_in_status
 *  - stock_sign_expr: SQL expr filtered by the `stocks` param (all|nonzero|positive|negative|zero)
 *  - select: [{expr|raw, as?}]
 *  - group_by: [col, …]   (aggregate summaries; pair with raw sum()/count() selects)
 *  - order_by: [[col, dir]]
 *  - default_limit
 */
class GenericTableBuilder implements ReportBuilder
{
    use AppliesReportFilters;
    use PagesReportRows;

    public function build(array $definition, array $filters): array
    {
        $p = $definition['params'];
        $alias = $p['alias'] ?? 'h';

        $q = DB::table("{$p['from']} as {$alias}");

        foreach ($p['joins'] ?? [] as $j) {
            $method = ($j['type'] ?? 'left') === 'inner' ? 'join' : 'leftJoin';
            $q->{$method}("{$j['table']} as {$j['alias']}", $j['on'][0], '=', $j['on'][1]);
        }

        if (! empty($p['deleted_at'])) {
            $q->whereNull("{$alias}.deleted_at");
        }

        if (! empty($p['date_column']) && isset($filters['period'])) {
            $q->whereBetween($p['date_column'], $this->periodStrings($filters));
        }

        foreach (['status', 'pay_status'] as $statusKey) {
            if (empty($p[$statusKey])) {
                continue;
            }
            $cfg = $p[$statusKey];
            $names = $filters[$cfg['param']] ?? [];
            if ($names === [] && ! empty($cfg['default'])) {
                $names = (array) $cfg['default'];
            }
            if ($names !== [] && ! in_array('ALL', $names, true)) {
                $q->whereIn($cfg['column'], $this->statusIds($names, $cfg['table'] ?? 'doc_statuses'));
            }
        }

        foreach ($p['filters'] ?? [] as $f) {
            $val = $filters[$f['param']] ?? null;
            if ($val === null || $val === '' || $val === []) {
                continue;
            }
            $q->whereIn($f['column'], (array) $val);
        }

        foreach ($p['where'] ?? [] as $w) {
            if (! empty($w['when_param']) && empty($filters[$w['when_param']])) {
                continue;
            }
            if (! empty($w['unless_param']) && ! empty($filters[$w['unless_param']])) {
                continue;
            }
            match ($w['op']) {
                'not_null' => $q->whereNotNull($w['column']),
                'null' => $q->whereNull($w['column']),
                'in_status' => $q->whereIn($w['column'], $this->statusIds((array) $w['value'], $w['table'] ?? 'doc_statuses')),
                // NULL-safe: a row with no status id is not "in" the excluded set.
                'not_in_status' => $q->where(fn ($sub) => $sub
                    ->whereNull($w['column'])
                    ->orWhereNotIn($w['column'], $this->statusIds((array) $w['value'], $w['table'] ?? 'doc_statuses'))),
                default => $q->where($w['column'], $w['op'], $w['value']),
            };
        }

        if (! empty($p['stock_sign_expr'])) {
            $clause = $this->stockSignClause($p['stock_sign_expr'], $filters['stocks'] ?? 'all');
            if ($clause !== null) {
                $q->whereRaw($clause);
            }
        }

        $q->select($this->selectColumns($p['select']));

        // Summary reports (per day, per type, …) declare their grouping here and
        // do the arithmetic in raw select expressions. Postgres requires every
        // non-aggregated select column to appear in GROUP BY, so the definition
        // owns that list rather than it being inferred.
        if (! empty($p['group_by'])) {
            $q->groupBy($p['group_by']);
        }

        foreach ($p['order_by'] ?? [] as $o) {
            $q->orderBy($o[0], $o[1] ?? 'asc');
        }

        return $this->pageRows($q, $definition, $filters, $this->rowCap($filters, $p, 5000));
    }

    /** @return list<Expression|string> */
    private function selectColumns(array $select): array
    {
        $cols = [];
        foreach ($select as $s) {
            if (isset($s['raw'])) {
                $cols[] = DB::raw($s['raw'].(isset($s['as']) ? " as {$s['as']}" : ''));
            } else {
                $cols[] = $s['expr'].(isset($s['as']) ? " as {$s['as']}" : '');
            }
        }

        return $cols;
    }
}
