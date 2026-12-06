<?php

namespace App\Http\Middleware;

use App\Models\PaymentRemittance;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RequirePostedDocumentForPrint
{
    /** Final transaction copies always require posting, including local installs. */
    public function handle(Request $request, Closure $next): Response
    {
        $resource = $request->segment(2);
        if ($request->segment(3) === 'batch') {
            return $next($request); // each included document is checked by BatchPrintController
        }
        // A servicing warehouse work sheet is used before release/posting.
        if ($resource === 'servicing-orders' && $request->segment(4) === 'picklist') {
            return $next($request);
        }
        $model = match ($resource) {
            'remittances' => PaymentRemittance::class,
            default => 'App\\Models\\'.Str::studly(Str::singular($resource)),
        };
        $doc = $model::findOrFail($request->segment(3));
        $status = $doc->doc_status_name ?? $doc->status;
        $allowed = ['POSTED', 'PRINTED', 'CLOSED'];
        if ($resource === 'picklists') {
            $allowed[] = 'RELEASED';
        }
        if (! in_array($status, $allowed, true)) {
            return response()->json(['message' => 'Post the transaction before printing.'], 422);
        }
        $reprint = $status === 'PRINTED' || $doc->lastAuditedAt('printed') !== null || $doc->lastAuditedAt('reprinted') !== null;
        // These layouts already render their own reprint banner.
        $hasBanner = in_array($resource, ['ar-ledgers', 'cashier-deposits', 'cashier-switchings', 'dispatch-clearings', 'stock-receivings', 'warehouse-manifests'], true);
        app()->instance('document.print_reprint', $reprint && ! $hasBanner);
        app()->instance('document.is_reprint', $reprint);
        try {
            return $next($request);
        } finally {
            app()->forgetInstance('document.print_reprint');
            app()->forgetInstance('document.is_reprint');
        }
    }
}
