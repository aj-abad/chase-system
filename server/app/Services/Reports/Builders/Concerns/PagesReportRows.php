<?php

namespace App\Services\Reports\Builders\Concerns;

use App\Services\Reports\ReportRunner;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Windowing for query-backed builders — the other half of the report contract:
 * how many rows come back, and whether that is all of them.
 *
 * Reports used to return one unbounded array cut off at the definition's
 * `default_limit`, with nothing in the response saying the cut had happened —
 * a query matching 2.7M rows and one matching 9,000 looked identical from the
 * outside. {@see pageRows()} replaces that with an honest window:
 *
 *  - `meta.matched`   — rows the query actually matches, cap and page ignored;
 *  - `meta.total`     — rows reachable by paging (matched, capped);
 *  - `meta.truncated` — true when a cap hides rows (`matched > total`);
 *  - `meta.page` / `per_page` / `last_page` / `from` / `to` — the window;
 *  - `meta.totals`    — summed over the whole capped set, never over one page,
 *    so the TOTAL row keeps meaning what it has always meant.
 *
 * Paging is driven by the reserved filter keys {@see ReportRunner} normalizes
 * onto every request: `paginate` (false for exports, which take the full set),
 * `page`, and `per_page`.
 */
trait PagesReportRows
{
    /** Registry-supplied totals keys are interpolated into SQL — only plain identifiers qualify. */
    private const TOTALS_KEY_PATTERN = '/^[A-Za-z_][A-Za-z0-9_]*$/';

    /**
     * The cap bounding the entire result set, or null for "everything matched".
     *
     * An explicit `limit` filter is a deliberate Top-N and always applies. The
     * definition's `default_limit` is only a safety valve against dumping a
     * whole table into one response — so it applies to the unpaginated path
     * (exports) and steps aside when the request is paged, where the page
     * window already bounds the payload and the remaining rows stay reachable
     * instead of being silently dropped.
     */
    protected function rowCap(array $filters, array $params, ?int $fallback = null): ?int
    {
        if (isset($filters['limit']) && $filters['limit'] !== '') {
            return max(1, (int) $filters['limit']);
        }

        $default = $params['default_limit'] ?? $fallback;

        if ($default === null || ($filters['paginate'] ?? true)) {
            return null;
        }

        return max(1, (int) $default);
    }

    /**
     * Run a fully-built query as one page of a report.
     *
     * @param  Builder  $query  select + order applied, no limit/offset
     * @param  int|null  $cap  row cap for the whole result set (see {@see rowCap()})
     * @param  array<string, string>  $totalExpressions  totals key => SQL aggregate over the
     *                                                   sub-select `t`, for totals columns the
     *                                                   query does not select (rows derived in PHP)
     * @return array{rows: Collection<int, object>, meta: array<string, mixed>}
     */
    protected function pageRows(Builder $query, array $definition, array $filters, ?int $cap = null, array $totalExpressions = []): array
    {
        $matched = (clone $query)->getCountForPagination();
        $total = $cap !== null ? min($matched, $cap) : $matched;

        $paginate = (bool) ($filters['paginate'] ?? true);
        $perPage = $paginate
            ? max(1, (int) ($filters['per_page'] ?? ReportRunner::DEFAULT_PER_PAGE))
            : max(1, $total);

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = $paginate ? min(max(1, (int) ($filters['page'] ?? 1)), $lastPage) : 1;

        $offset = ($page - 1) * $perPage;
        $take = max(0, min($perPage, $total - $offset));

        $rows = $take > 0
            ? (clone $query)->offset($offset)->limit($take)->get()
            : collect();

        $meta = [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => $lastPage,
            'from' => $rows->isEmpty() ? null : $offset + 1,
            'to' => $rows->isEmpty() ? null : $offset + $rows->count(),
            'paginated' => $paginate,
            'row_limit' => $cap,
            'matched' => $matched,
            'truncated' => $matched > $total,
        ];

        $totals = $this->cappedTotals($query, $definition, $cap, $rows, $totalExpressions);
        if ($totals !== null) {
            $meta['totals'] = $totals;
        }

        return ['rows' => $rows, 'meta' => $meta];
    }

    /**
     * Sum the definition's `totals` columns across the full capped result set —
     * one aggregate over the report query as a sub-select, so the figure covers
     * every page rather than the rows that happen to be on screen.
     *
     * A totals key the query does not select (and that no caller supplied an
     * expression for) stays 0.0, matching what summing the rows used to yield.
     *
     * @param  Collection<int, object>  $rows  the current page, used to probe which keys the query selects
     * @param  array<string, string>  $totalExpressions
     * @return array<string, float>|null null when the report declares no totals
     */
    private function cappedTotals(Builder $query, array $definition, ?int $cap, Collection $rows, array $totalExpressions): ?array
    {
        $keys = $definition['totals'] ?? [];
        if ($keys === []) {
            return null;
        }

        $totals = array_fill_keys($keys, 0.0);
        if ($rows->isEmpty()) {
            return $totals;     // page is clamped to the last page, so no rows here means no rows at all
        }

        $selected = (array) $rows->first();
        $aggregates = [];
        foreach ($keys as $key) {
            if (! preg_match(self::TOTALS_KEY_PATTERN, (string) $key)) {
                continue;
            }
            if (isset($totalExpressions[$key])) {
                $aggregates[$key] = $totalExpressions[$key];
            } elseif (array_key_exists($key, $selected)) {
                $aggregates[$key] = 'sum(t."'.$key.'")';
            }
        }

        if ($aggregates === []) {
            return $totals;
        }

        // With a cap the sort decides which rows survive it, so it has to stay.
        // Uncapped, the ordering cannot change a sum — dropping it spares
        // Postgres a full sort of the result set just to add it up.
        $capped = $cap !== null
            ? (clone $query)->limit($cap)
            : $query->cloneWithout(['orders'])->cloneWithoutBindings(['order']);

        $select = [];
        foreach ($aggregates as $key => $expr) {
            $select[] = $expr.' as "'.$key.'"';
        }

        $summed = (array) DB::query()->fromSub($capped, 't')->selectRaw(implode(', ', $select))->first();

        foreach (array_keys($aggregates) as $key) {
            $totals[$key] = round((float) ($summed[$key] ?? 0), 2);
        }

        return $totals;
    }
}
