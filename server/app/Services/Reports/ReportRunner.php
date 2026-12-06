<?php

namespace App\Services\Reports;

use App\Services\Reports\Builders\ArAgingBuilder;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use App\Services\Reports\Builders\CreditMemoAggregateBuilder;
use App\Services\Reports\Builders\CustomersPointsBuilder;
use App\Services\Reports\Builders\GenericTableBuilder;
use App\Services\Reports\Builders\InventoryCostBuilder;
use App\Services\Reports\Builders\InventorySummaryBuilder;
use App\Services\Reports\Builders\ItemHistoryAggregateBuilder;
use App\Services\Reports\Builders\ItemHistoryLinesBuilder;
use App\Services\Reports\Builders\MasterItemsPriceListBuilder;
use App\Services\Reports\Builders\PaymentFromCustomerBuilder;
use App\Services\Reports\Builders\ReportBuilder;
use App\Services\Reports\Builders\SalesInvoiceAggregateBuilder;
use App\Services\Reports\Builders\SalesInvoiceLinesBuilder;
use App\Services\Reports\Builders\SmsSummaryBuilder;
use App\Services\Reports\Builders\StatementOfAccountBuilder;
use App\Services\Reports\Builders\StaticEmptyBuilder;
use App\Services\Reports\Builders\StockReceivingPerSupplierBuilder;
use App\Services\Reports\Builders\TimeOfStocksBuilder;
use App\Services\Reports\Builders\VendorNetSalesBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Resolves a report definition by slug, normalizes the request into the filter shape
 * its builder expects, runs the builder, and assembles the `{ data, meta }` envelope
 * (period, count, totals, and the presentation schema the frontend renders from).
 *
 * `meta` also carries the paging window every query-backed builder produces via
 * {@see PagesReportRows} — page / per_page / total / last_page plus `truncated`,
 * so a capped result is never mistaken for a complete one.
 */
class ReportRunner
{
    /** Builder key (definition `builder`) => builder class, resolved via the container. */
    private const BUILDERS = [
        'generic' => GenericTableBuilder::class,
        'item_history_aggregate' => ItemHistoryAggregateBuilder::class,
        'inventory_summary' => InventorySummaryBuilder::class,
        'item_history_lines' => ItemHistoryLinesBuilder::class,
        'si_aggregate' => SalesInvoiceAggregateBuilder::class,
        'si_lines' => SalesInvoiceLinesBuilder::class,
        'cm_aggregate' => CreditMemoAggregateBuilder::class,
        'vendor_net_sales' => VendorNetSalesBuilder::class,
        'time_of_stocks' => TimeOfStocksBuilder::class,
        'statement_of_account' => StatementOfAccountBuilder::class,
        'sms_summary' => SmsSummaryBuilder::class,
        'ar_aging' => ArAgingBuilder::class,
        'payment_from_customer' => PaymentFromCustomerBuilder::class,
        'stock_receiving_per_supplier' => StockReceivingPerSupplierBuilder::class,
        'inventory_cost' => InventoryCostBuilder::class,
        'master_items_price_list' => MasterItemsPriceListBuilder::class,
        'customers_points' => CustomersPointsBuilder::class,
        'static_empty' => StaticEmptyBuilder::class,
    ];

    /** Rows per page when the request does not ask for a size. */
    public const DEFAULT_PER_PAGE = 100;

    /** Ceiling on `per_page` — a page is a screenful, not a data dump (that is what export is for). */
    public const MAX_PER_PAGE = 1000;

    public function __construct(private readonly ReportRegistry $registry) {}

    /**
     * @param  bool  $paginate  false runs the report as one complete result set (exports);
     *                          true windows it to the requested page
     * @return array{data: iterable<int, object>, meta: array<string, mixed>}
     */
    public function run(string $slug, Request $request, bool $paginate = true): array
    {
        $def = $this->registry->find($slug);
        if ($def === null) {
            throw new NotFoundHttpException("Unknown report: {$slug}");
        }

        $filters = $this->normalizeFilters($def, $request, $paginate);
        $result = $this->builderFor($def['builder'])->build($def, $filters);
        $rows = $result['rows'] instanceof Collection
            ? $result['rows']
            : collect($result['rows']);

        return [
            'data' => $rows,
            'meta' => $this->assembleMeta($def, $filters, $rows, $result['meta'] ?? []),
        ];
    }

    /**
     * Turn the request into the normalized filter array builders consume, driven by
     * the definition's filter schema.
     *
     * Alongside the declared filters this always sets the three reserved paging
     * keys — `paginate`, `page`, `per_page` — which no report declares and which
     * {@see PagesReportRows} reads to window the result set.
     *
     * @return array<string, mixed>
     */
    private function normalizeFilters(array $def, Request $request, bool $paginate): array
    {
        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'as_of_date' => ['nullable', 'date'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1'],
        ]);

        $filters = [
            'paginate' => $paginate,
            'page' => max(1, (int) $request->input('page', 1)),
            'per_page' => max(1, min((int) $request->input('per_page', self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE)),
        ];

        foreach ($def['filters'] ?? [] as $f) {
            $key = $f['key'];

            switch ($f['type']) {
                case 'date_range':
                    $end = $request->filled('end_date') ? CarbonImmutable::parse($request->input('end_date')) : CarbonImmutable::now();
                    $start = $request->filled('start_date') ? CarbonImmutable::parse($request->input('start_date')) : $end->startOfMonth();
                    $filters['period'] = [$start->startOfDay(), $end->endOfDay()];
                    $filters['start_date'] = $start->toDateString();
                    $filters['end_date'] = $end->toDateString();
                    break;

                case 'lookup_multi':
                case 'status':
                case 'pay_status':
                    $filters[$key] = $this->listParam($request, $key);
                    break;

                case 'stock_sign':
                    $filters['stocks'] = $request->input('stocks', 'all');
                    break;

                case 'boolean':
                    $filters[$key] = $request->boolean($key);
                    break;

                case 'select':
                case 'number':
                case 'lookup':
                case 'text':
                case 'date':
                default:
                    $val = $request->input($key, $f['default'] ?? null);
                    if ($val !== null && $val !== '') {
                        $filters[$key] = $val;
                    }
                    break;
            }
        }

        // Movement-code override is always honoured (item-history builders).
        $codes = $this->listParam($request, 'movement_codes');
        if ($codes !== []) {
            $filters['movement_codes'] = $codes;
        }

        if (isset($filters['limit'])) {
            $filters['limit'] = max(1, min((int) $filters['limit'], 100000));
        }

        return $filters;
    }

    private function builderFor(string $key): ReportBuilder
    {
        $class = self::BUILDERS[$key] ?? throw new \InvalidArgumentException("Unknown report builder: {$key}");

        return app($class);
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return array<string, mixed>
     */
    private function assembleMeta(array $def, array $filters, $rows, array $builderMeta): array
    {
        $meta = [
            'report' => $def['legacy_code'] ?? null,
            'slug' => $def['slug'],
            'title' => $def['title'] ?? $def['slug'],
            'category' => $def['category'] ?? null,
            'count' => $rows->count(),
            'columns' => $def['columns'] ?? [],
            'filters' => $def['filters'] ?? [],

            // Paging baseline for builders that return a fixed, already-complete
            // set (static_empty): one full page, nothing hidden. Query-backed
            // builders overwrite these from PagesReportRows via $builderMeta.
            'page' => 1,
            'per_page' => max(1, $rows->count()),
            'total' => $rows->count(),
            'last_page' => 1,
            'from' => $rows->isEmpty() ? null : 1,
            'to' => $rows->isEmpty() ? null : $rows->count(),
            'paginated' => false,
            'row_limit' => null,
            'matched' => $rows->count(),
            'truncated' => false,
        ];

        if (isset($filters['start_date'])) {
            $meta['start_date'] = $filters['start_date'];
            $meta['end_date'] = $filters['end_date'];
        }

        // Builders that page their query sum the totals across the whole result
        // set; only fall back to summing the returned rows when they don't.
        if (! array_key_exists('totals', $builderMeta)) {
            foreach ($def['totals'] ?? [] as $col) {
                $meta['totals'][$col] = round((float) $rows->sum(fn ($r) => (float) (is_array($r) ? ($r[$col] ?? 0) : ($r->{$col} ?? 0))), 2);
            }
        }

        return array_merge($meta, $builderMeta);
    }

    /** @return list<string> */
    private function listParam(Request $request, string $key): array
    {
        if (! $request->filled($key)) {
            return [];
        }
        $raw = $request->input($key);
        $values = is_array($raw) ? $raw : explode(',', (string) $raw);

        return array_values(array_filter(array_map('trim', array_map('strval', $values)), static fn ($v) => $v !== ''));
    }
}
