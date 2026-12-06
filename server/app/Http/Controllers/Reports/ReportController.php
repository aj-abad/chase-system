<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Reports\Export\CsvReportExporter;
use App\Services\Reports\Export\PdfReportExporter;
use App\Services\Reports\Export\XlsxReportExporter;
use App\Services\Reports\ReportRegistry;
use App\Services\Reports\ReportRunner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Single entry point for every report. Reports are data, not code: definitions live
 * in storage/app/reports/registry.json and are executed by {@see ReportRunner} via
 * pluggable builders. Adding a report = adding a JSON entry (+ a builder only when a
 * genuinely new query shape is needed).
 *
 * Access model: the endpoint is open to any authenticated user — the `reports` route
 * is intentionally uncataloged in config/rbac.php, so AuthorizeRoute lets it through.
 * Visibility is gated *per category* instead: each registry `category` maps to a
 * `reports-{slug}.view` permission (config('rbac.report_categories')). index() returns
 * only the reports the caller may see; show()/export() 403 on a category they lack.
 * Superadmins see everything; a category with no mapping is treated as open.
 *
 *  - GET /api/reports        → list the report definitions visible to the caller
 *  - GET /api/reports/{slug} → run one report → { data, meta }
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly ReportRegistry $registry,
        private readonly ReportRunner $runner,
    ) {}

    /** List the report definitions the caller may see — drives the reports index + page schema. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $visible = array_values(array_filter(
            $this->registry->all(),
            fn (array $def) => $this->canView($user, $def),
        ));

        return response()->json(['data' => $visible]);
    }

    /** Run a single report by slug. 404 if the slug is unknown, 403 if its category is gated off. */
    public function show(string $slug, Request $request): JsonResponse
    {
        $this->authorizeReport($request->user(), $this->findOrFail($slug));

        return response()->json($this->runner->run($slug, $request));
    }

    /**
     * Run a report and stream it as a downloadable file. Same slug + filter
     * params as show(); `format` picks the exporter. Generic over the
     * {data, meta} envelope, so every report exports with no per-report code.
     *
     * Runs unpaginated: an export is the whole result set, never the page the
     * user happens to be looking at — so any `page`/`per_page` carried over
     * from the screen's query string is ignored here.
     */
    public function export(string $slug, Request $request): Response
    {
        $this->authorizeReport($request->user(), $this->findOrFail($slug));

        $request->validate(['format' => ['required', 'in:pdf,xlsx,csv']]);

        $result = $this->runner->run($slug, $request, paginate: false);

        $exporter = match ($request->input('format')) {
            'pdf' => new PdfReportExporter,
            'xlsx' => new XlsxReportExporter,
            'csv' => new CsvReportExporter,
        };

        return $exporter->export($result['data'], $result['meta']);
    }

    /** @return array<string, mixed> */
    private function findOrFail(string $slug): array
    {
        $def = $this->registry->find($slug);
        abort_if($def === null, 404, "Unknown report: {$slug}");

        return $def;
    }

    /** The `reports-{slug}.view` key a report's category requires, or null when its category is unmapped (open). */
    private function permissionFor(array $def): ?string
    {
        $slug = config('rbac.report_categories')[$def['category'] ?? null] ?? null;

        return $slug ? "reports-{$slug}.view" : null;
    }

    private function canView(?User $user, array $def): bool
    {
        $key = $this->permissionFor($def);

        return $key === null || ($user !== null && $user->hasPermission($key));
    }

    private function authorizeReport(?User $user, array $def): void
    {
        abort_unless($this->canView($user, $def), 403, 'User not allowed!');
    }
}
