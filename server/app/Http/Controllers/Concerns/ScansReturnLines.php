<?php

namespace App\Http\Controllers\Concerns;

use App\Events\EntityChanged;
use App\Models\Item;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The scan check on a return document — a credit memo (return from customer)
 * or a damage memo (return to supplier): the warehouse counts the physical
 * goods by barcode against the document's lines while it is still OPEN, before
 * posting moves the stock. Each beep counts one entered unit of the line the
 * barcode names (the case barcode a case, the piece barcode a piece), over-scans
 * are recorded and flagged for a supervisor to clear, and posting does not
 * require a scan — a return keyed in at the desk posts as it always did.
 *
 * The same shape as the picklist and van-loading scans; the line's own audit
 * trail records each beep.
 */
trait ScansReturnLines
{
    /** @param  Model  $doc  the document; its lines come from `$doc->items()` */
    protected function scanReturnLine(Model $doc, Request $request, string $endpoint, string $label): JsonResponse
    {
        $request->validate([
            'barcode' => ['required', 'string'],
            'qty' => ['nullable', 'numeric', 'gt:0'],
        ]);

        if ($doc->doc_status_name !== 'OPEN') {
            return response()->json(['message' => "Only OPEN {$label}s can be scanned."], 422);
        }

        $barcode = $request->input('barcode');
        $scanQty = (float) $request->input('qty', 1);

        $item = Item::where('piece_barcode', $barcode)
            ->orWhere('case_barcode', $barcode)
            ->orWhere('whole_barcode', $barcode)
            ->first();
        if (! $item) {
            return response()->json(['message' => 'No item found for barcode.'], 404);
        }
        $uom = $item->piece_barcode === $barcode ? 'PC' : ($item->case_barcode === $barcode ? 'CS' : 'WH');

        $line = $doc->items()->where('item_id', $item->id)->where('uom', $uom)->first();
        if (! $line) {
            return response()->json(['message' => "Item '{$item->description}' ({$uom}) is not on this {$label}."], 422);
        }

        $previous = (float) $line->scan_qty;
        // Not increment(): the credit-memo column is nullable and NULL + 1 is NULL.
        $line->update(['scan_qty' => round($previous + $scanQty, 2)]);
        $line->refresh();

        $scanned = (float) $line->scan_qty;
        $expected = (float) $line->qty;
        $warning = null;
        if ($scanned > $expected) {
            $warning = "Scanned qty ({$line->scan_qty}) exceeds the return qty ({$line->qty}).";
            if ($previous <= $expected) {
                $doc->logAuditAction('overscanned', ['scan_qty' => $previous], ['scan_qty' => $scanned], [
                    'line_id' => $line->id, 'item_id' => $line->item_id, 'uom' => $uom, 'qty' => $expected,
                ]);
            }
        }

        EntityChanged::dispatch($endpoint, $doc->id, 'scanned');

        return response()->json([
            'scan_item' => self::returnScanItem($line->load('item:id,code,description,short_description,supplier_id')),
            'warning' => $warning,
        ]);
    }

    protected function clearReturnMisscans(Model $doc, Request $request, string $endpoint, string $label, array $detail): JsonResponse
    {
        if ($doc->doc_status_name !== 'OPEN') {
            return response()->json(['message' => "Only OPEN {$label}s can be corrected."], 422);
        }

        $over = $doc->items()->whereColumn('scan_qty', '>', 'qty')->get();
        if ($over->isEmpty()) {
            return response()->json(['message' => 'No misscanned items to clear.'], 422);
        }

        DB::transaction(function () use ($doc, $over, $request) {
            foreach ($over as $line) {
                $line->update(['scan_qty' => $line->qty]);
            }
            $doc->logAuditAction(
                'misscans_cleared',
                ['over_scanned_line_ids' => $over->pluck('id')->all()],
                ['cleared_count' => $over->count()],
                ['cleared_by' => $request->user()?->id],
            );
        });

        EntityChanged::dispatch($endpoint, $doc->id, 'misscans_cleared');

        return response()->json($doc->fresh()->load($detail));
    }

    /** A return line in the shape the shared scan page reads. */
    protected static function returnScanItem(Model $line): array
    {
        return [
            'id' => $line->id,
            'item_id' => $line->item_id,
            'item_description' => $line->item_description,
            'uom' => $line->uom,
            'ordered_qty' => (float) $line->qty,
            'scanned_qty' => (float) $line->scan_qty,
            'item' => $line->item,
        ];
    }
}
