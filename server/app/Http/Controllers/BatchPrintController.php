<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequirePostedDocumentForPrint;
use App\Services\OrderSlipPdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

class BatchPrintController extends Controller
{
    public const RESOURCES = [
        'order-slips', 'picklists', 'sales-invoices', 'credit-memos', 'damage-memos',
        'stock-receivings', 'purchase-orders', 'warehouse-manifests', 'pickup-authorities',
        'transfer-ins', 'transfer-outs', 'location-transfers', 'misc-stock-ins', 'misc-stock-outs',
        'physical-inventories', 'stock-adjustments', 'van-loadings', 'servicing-orders',
        'vouchers', 'credit-notes', 'remittances', 'ar-payments', 'ar-ledgers',
        'dispatch-clearings', 'cheques', 'cashier-deposits', 'cashier-switchings',
    ];

    /** Combine selected final documents; failures roll back every print audit/status change. */
    public function print(Request $request, string $resource): Response
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);
        abort_unless(in_array($resource, self::RESOURCES, true), 404);

        $content = DB::transaction(function () use ($request, $resource, $validated) {
            $renderOrderSlips = $resource === 'order-slips';
            $pdf = $renderOrderSlips ? OrderSlipPdfService::createDocument() : new Fpdi;
            if (! $renderOrderSlips) {
                $pdf->SetAutoPageBreak(false);
            }

            foreach ($validated['ids'] as $id) {
                $subrequest = Request::create("/print/{$resource}/{$id}", 'GET');
                $subrequest->setUserResolver(fn () => $request->user());
                $route = app('router')->getRoutes()->match($subrequest);
                $subrequest->setRouteResolver(fn () => $route);
                app('router')->substituteBindings($route);
                app('router')->substituteImplicitBindings($route);
                $print = $renderOrderSlips
                    ? fn () => $route->getController()->print((int) $id, $subrequest, $pdf)
                    : fn () => $route->run();
                $response = app(RequirePostedDocumentForPrint::class)->handle($subrequest, $print);
                abort_unless($response->isSuccessful(), $response->getStatusCode(), json_decode($response->getContent(), true)['message'] ?? 'Document could not be printed.');

                if ($renderOrderSlips) {
                    continue;
                }

                $count = $pdf->setSourceFile(StreamReader::createByString($response->getContent()));
                for ($page = 1; $page <= $count; $page++) {
                    $template = $pdf->importPage($page);
                    $size = $pdf->getTemplateSize($template);
                    $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $pdf->useTemplate($template);
                }
            }

            return $pdf->Output('S');
        });

        return response($content, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="batch-'.$resource.'.pdf"']);
    }
}
