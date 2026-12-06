<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Models\DiscountTag;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\Picklist;
use App\Models\WarehouseManifest;
use App\Models\WarehouseManifestDocument;
use App\Models\WarehouseManifestLineItem;
use App\Services\SalesCalculationService;
use App\Services\WrrPdfService;
use App\Services\WrrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarehouseManifestController extends Controller
{
    private const ENDPOINT = 'warehouse-manifests';

    /** Single source of truth for detail-payload eager loads. */
    public static function detailRelations(): array
    {
        return [
            'documents.lineItems.item:id,code,description,short_description',
            'documents.salesman:id,name,code',
            // Scanned-items inquiry: the WRR's own released lines (legacy WRR3) —
            // wrr_no-scoped, carries scan_qty (== released qty), and is 100%
            // populated, unlike the upstream picklist scans (often 0 on migrated
            // rows + consolidated away). item.supplier drives the supplier grouping.
            'lineItems.item:id,code,description,short_description,supplier_id',
            'lineItems.item.supplier:id,code,name',
            'teamLeader',
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $query = WarehouseManifest::with(['documents']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('id', 'ilike', "%{$search}%")
                    // Legacy's ledger had a By Picklist No tab; the picklist is
                    // how the warehouse refers to a release, so it has to be
                    // searchable and not merely sortable.
                    ->orWhere('picklist_no', 'ilike', "%{$search}%")
                    ->orWhere('team_lead_name', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('doc_status_id')) {
            $ids = array_filter(explode(',', (string) $request->input('doc_status_id')));
            if ($ids) {
                $query->whereIn('doc_status_id', $ids);
            }
        }

        if ($request->filled('date_from')) {
            $query->where('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('created_at', '<=', $request->input('date_to').' 23:59:59');
        }

        $perPage = $request->input('per_page', 100);

        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';

        if ($sortBy === 'doc_status_id') {
            $query->orderByDocStatusWorkflow($sortDirection);
        } elseif (in_array($sortBy, ['id', 'picklist_no', 'team_lead_name', 'created_at'], true)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $wrr = WarehouseManifest::with(self::detailRelations())->findOrFail($id);

        return response()->json($wrr);
    }

    public function createFromPicklist(int $picklistId, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'team_lead_id' => ['nullable', 'integer', 'exists:team_leaders,id'],
        ]);

        $picklist = Picklist::findOrFail($picklistId);

        // PRINTED counts: printing a posted picklist is the normal hand-off to
        // the warehouse and leaves it just as releasable as a POSTED one.
        if (! in_array($picklist->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Picklist must be POSTED or PRINTED to create a WRR.'], 422);
        }

        // Scanning happens after posting, so a POSTED picklist is not evidence
        // that anything was picked. Without this, an untouched picklist would
        // yield a WRR with no lines (WrrService skips scanned_qty <= 0).
        if (! $picklist->scanItems()->where('scanned_qty', '>', 0)->exists()) {
            return response()->json(['message' => 'Picklist has no scanned items to release.'], 422);
        }

        // A cancelled WRR no longer holds the picklist — cancel() reverts the
        // picklist to POSTED — so only a live (non-cancelled) WRR blocks a new one.
        $existing = WarehouseManifest::where('picklist_no', $picklist->id)
            ->where('doc_status_id', '!=', DocStatus::idFor('CANCELLED'))
            ->first();
        if ($existing) {
            return response()->json([
                'message' => 'A WRR already exists for this picklist.',
                'wrr_id' => $existing->id,
            ], 422);
        }

        // The team leader is accountable for what leaves the warehouse, so a
        // release names one: the scan station sets it before scanning
        // (picklists/{id}/team-lead) and it can also be passed here. Legacy
        // carries it on 139,221 of its 139,230 WRRs.
        $teamLeadId = $validated['team_lead_id'] ?? $picklist->team_lead_id;
        if (! $teamLeadId) {
            return response()->json([
                'message' => 'A team leader is required to release this picklist.',
                'errors' => ['team_lead_id' => ['Name the team leader accountable for this picking session.']],
            ], 422);
        }

        $wrr = WrrService::createFromPicklist($picklist, $request->user()?->id, $teamLeadId);

        EntityChanged::dispatch(self::ENDPOINT, $wrr->id, 'created');
        // The picklist advanced to RELEASED inside the service — tell any scan
        // device or picklist view watching it to refetch (it leaves the picker).
        EntityChanged::dispatch('picklists', $picklist->id, 'released');

        return response()->json($wrr->load(self::detailRelations()), 201);
    }

    /**
     * PUT /api/warehouse-manifests/{wrr}/documents/{document}/lines
     *
     * The legacy Invoice Item List (TWRR): Insert / Change / Delete / Save over
     * one document's released lines. The WRR is the last point where a release
     * can be corrected before the invoice is cut, so the biller edits here
     * rather than reopening the picklist or waiting for the SI.
     *
     * Lines arrive as a full set and are replaced wholesale — the legacy grid
     * saved the same way, and a released line has no identity worth preserving
     * across an edit beyond its item and unit.
     */
    public function updateDocumentLines(int $id, int $documentId, Request $request): JsonResponse
    {
        $wrr = WarehouseManifest::findOrFail($id);

        if ($wrr->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN warehouse release reports can be edited.'], 422);
        }
        if ($guard = self::downstreamGuard($wrr)) {
            return response()->json(['message' => $guard], 422);
        }

        $document = WarehouseManifestDocument::where('warehouse_manifest_id', $wrr->id)
            ->where('id', $documentId)
            ->firstOrFail();

        $validated = $request->validate([
            'lines' => ['present', 'array'],
            'lines.*.item_code' => ['required', 'string', 'exists:items,code'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0'],
            'lines.*.uom' => ['nullable', 'string', 'max:6'],
            'lines.*.price' => ['required', 'numeric', 'min:0'],
            'lines.*.location' => ['nullable', 'in:STOCKROOM,SELLING AREA,BAD ORDER'],
            'lines.*.transaction_type' => ['nullable', 'in:S,D,R'],
            'lines.*.discount_charge' => ['nullable', 'string', 'in:INHOUSE,SUPPLIER'],
            'lines.*.discount_1' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.discount_2' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.discount_3' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.discount_4' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.discount_5' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.discount_additional' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Legacy demanded a charge-to tag as soon as a discount was applied; the
        // supplier claim reports read it, so an untagged discount is a silent
        // hole in a claim rather than a cosmetic omission.
        if ($errors = self::untaggedDiscountErrors($validated['lines'])) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($wrr, $document, $validated, $request) {
            $document->lineItems()->delete();

            foreach (array_values($validated['lines']) as $index => $line) {
                WarehouseManifestLineItem::create(
                    self::lineAttributes($line, $index, $wrr, $document),
                );
            }

            WrrService::recalcDocumentTotals($document);

            $document->update(['updated_by' => $request->user()?->id]);
            $wrr->update(['updated_by' => $request->user()?->id]);
            $wrr->logAuditAction('lines-edited', [], [
                'document' => $document->id,
                'lines' => count($validated['lines']),
            ]);
        });

        EntityChanged::dispatch(self::ENDPOINT, $wrr->id, 'updated');

        return response()->json($wrr->fresh()->load(self::detailRelations()));
    }

    /**
     * A discount with no charge-to tag, per line index.
     *
     * @return array<string, list<string>>
     */
    private static function untaggedDiscountErrors(array $lines): array
    {
        $errors = [];

        foreach (array_values($lines) as $index => $line) {
            $discounted = collect(['discount_1', 'discount_2', 'discount_3', 'discount_4', 'discount_5', 'discount_additional'])
                ->contains(fn (string $key) => (float) ($line[$key] ?? 0) > 0);

            if ($discounted && blank($line['discount_charge'] ?? null)) {
                $errors["lines.{$index}.discount_charge"] = ['Select Discount Tag!'];
            }
        }

        return $errors;
    }

    /**
     * Build a persisted line from the editor's payload. The CS/WH conversion is
     * resolved from the item master rather than trusted from the client, and a
     * unit the item has no conversion for is rejected — the same guard stock
     * receiving got in P1.5, for the same reason: a silent conversion of 1
     * mis-prices the whole line.
     */
    private static function lineAttributes(array $in, int $index, WarehouseManifest $wrr, WarehouseManifestDocument $document): array
    {
        $item = Item::where('code', $in['item_code'])->firstOrFail();
        $uom = $in['uom'] ?? 'PC';
        $conversion = self::conversionFor($item, $uom, $index);

        $qty = (float) $in['qty'];
        $price = (float) $in['price'];
        $amount = round($qty * $conversion * $price, 2);

        $gross = SalesCalculationService::applyCascadingDiscount(
            $amount,
            (float) ($in['discount_1'] ?? 0), (float) ($in['discount_2'] ?? 0),
            (float) ($in['discount_3'] ?? 0), (float) ($in['discount_4'] ?? 0),
            (float) ($in['discount_5'] ?? 0), (float) ($in['discount_additional'] ?? 0),
        );

        return [
            'wrr_no' => $wrr->id,
            'doc_no' => $document->id,
            'line_number' => $index + 1,
            'item_id' => $item->id,
            'item_description' => $item->short_description ?? $item->description,
            'qty' => $qty,
            'uom' => $uom,
            'conversion' => $conversion,
            'price' => $price,
            'amount' => $amount,
            'gross' => $gross,
            'vat' => SalesCalculationService::calculateVatInclusive($gross),
            'discount_1' => (float) ($in['discount_1'] ?? 0),
            'discount_2' => (float) ($in['discount_2'] ?? 0),
            'discount_3' => (float) ($in['discount_3'] ?? 0),
            'discount_4' => (float) ($in['discount_4'] ?? 0),
            'discount_5' => (float) ($in['discount_5'] ?? 0),
            'discount_additional' => (float) ($in['discount_additional'] ?? 0),
            'discount_amount' => round($amount - $gross, 2),
            'discount_tag_id' => DiscountTag::idForCharge($in['discount_charge'] ?? null),
            'location' => $in['location'] ?? 'STOCKROOM',
            'transaction_type' => $in['transaction_type'] ?? 'S',
            'supplier_id' => $item->supplier_id,
            'item_type' => $item->type,
            'taxable' => $item->taxable,
            'salesman_id' => $document->salesman_id,
            // A hand-edited line is no longer the scanned quantity; keeping the
            // scan figure would make the scanned-items inquiry lie about what
            // the warehouse actually counted.
            'scan_qty' => $qty,
            'scan_conversion' => $conversion,
        ];
    }

    private static function conversionFor(Item $item, string $uom, int $index): float
    {
        if ($uom === 'PC') {
            return 1.0;
        }

        $field = ['CS' => 'case_conversion', 'WH' => 'whole_conversion'][$uom] ?? null;
        if (! $field) {
            return 1.0;
        }

        $conversion = (float) ($item->{$field} ?? 0);
        if ($conversion <= 0) {
            throw ValidationException::withMessages([
                "lines.{$index}.uom" => ['Unit has no Conversion! Item '.($item->code ?? $item->id)." has no {$uom} conversion configured."],
            ]);
        }

        return $conversion;
    }

    /**
     * DELETE /api/warehouse-manifests/{wrr}
     *
     * Remove a WRR ledger entry. Restricted to an OPEN release with nothing
     * downstream: once it has been dispatched or remitted the WRR is part of a
     * reconciliation trail, and once posted it is cancelled instead so the
     * record survives.
     */
    public function destroy(int $id): JsonResponse
    {
        $wrr = WarehouseManifest::findOrFail($id);

        if ($wrr->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN warehouse release reports can be deleted. Cancel it instead.'], 422);
        }
        if ($guard = self::downstreamGuard($wrr)) {
            return response()->json(['message' => $guard], 422);
        }

        // Header-only soft delete, as elsewhere: documents and lines are reached
        // through the header, and hard-deleting them under it would make a
        // restore return an empty release.
        $wrr->delete();

        EntityChanged::dispatch(self::ENDPOINT, $wrr->id, 'deleted');

        return response()->json(null, 204);
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $wrr = WarehouseManifest::findOrFail($id);

        if ($wrr->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN warehouse release reports can be posted.'], 422);
        }

        $wrr->update([
            'doc_status_id' => DocStatus::idFor('POSTED'),
            'updated_by' => $request->user()?->id,
        ]);
        $wrr->logAuditAction('posted', ['doc_status' => 'OPEN'], ['doc_status' => 'POSTED']);

        EntityChanged::dispatch(self::ENDPOINT, $wrr->id, 'posted');

        return response()->json($wrr->fresh()->load(self::detailRelations()));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        $wrr = WarehouseManifest::findOrFail($id);

        if (! in_array($wrr->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            return response()->json(['message' => 'Only POSTED or PRINTED warehouse release reports can be unposted.'], 422);
        }
        if ($guard = self::downstreamGuard($wrr)) {
            return response()->json(['message' => $guard], 422);
        }

        $from = $wrr->doc_status_name;
        $wrr->update([
            'doc_status_id' => DocStatus::idFor('OPEN'),
            'updated_by' => $request->user()?->id,
        ]);
        $wrr->logAuditAction('unposted', ['doc_status' => $from], ['doc_status' => 'OPEN'], ['reason' => $request->input('unposted_reason')]);

        EntityChanged::dispatch(self::ENDPOINT, $wrr->id, 'unposted');

        return response()->json($wrr->fresh()->load(self::detailRelations()));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate(['cancelled_reason' => ['required', 'string', 'max:30']]);

        $wrr = WarehouseManifest::findOrFail($id);

        if ($wrr->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN warehouse release reports can be cancelled. Unpost first if POSTED or PRINTED.'], 422);
        }
        if ($guard = self::downstreamGuard($wrr)) {
            return response()->json(['message' => $guard], 422);
        }

        $userId = $request->user()?->id;

        DB::transaction(function () use ($wrr, $request, $userId) {
            $wrr->update([
                'doc_status_id' => DocStatus::idFor('CANCELLED'),
                'cancelled_reason' => $request->input('cancelled_reason'),
                'updated_by' => $userId,
            ]);
            $wrr->logAuditAction('cancelled', ['doc_status' => 'OPEN'], ['doc_status' => 'CANCELLED'], ['reason' => $request->input('cancelled_reason')]);

            // Un-release the source picklist: cancelling the release returns it to
            // POSTED so it can be re-released or unposted. Mirrors the RELEASED
            // transition WrrService applies on creation. Only a picklist this WRR
            // actually released (still RELEASED) is reverted.
            $picklist = Picklist::find($wrr->picklist_no);
            if ($picklist && $picklist->doc_status_name === 'RELEASED') {
                $picklist->update([
                    'doc_status_id' => DocStatus::idFor('POSTED'),
                    'updated_by' => $userId,
                ]);
                $picklist->logAuditAction(
                    'unreleased',
                    ['doc_status' => 'RELEASED'],
                    ['doc_status' => 'POSTED'],
                    ['wrr_id' => $wrr->id],
                );
            }
        });

        EntityChanged::dispatch(self::ENDPOINT, $wrr->id, 'cancelled');
        if ($wrr->picklist_no) {
            EntityChanged::dispatch('picklists', $wrr->picklist_no, 'unreleased');
        }

        return response()->json($wrr->fresh()->load(self::detailRelations()));
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $wrr = WarehouseManifest::findOrFail($id);
        $status = $wrr->doc_status_name;

        if (in_array($status, ['OPEN', 'POSTED', 'PRINTED'], true)) {
            $isReprint = (bool) $wrr->lastAuditedAt('printed');
            $action = $isReprint ? 'reprinted' : 'printed';

            if ($status !== 'PRINTED') {
                $wrr->update([
                    'doc_status_id' => DocStatus::idFor('PRINTED'),
                    'updated_by' => $request->user()?->id,
                ]);
                $wrr->logAuditAction($action, ['doc_status' => $status], ['doc_status' => 'PRINTED']);
            } else {
                $wrr->logAuditAction($action);
            }

            EntityChanged::dispatch(self::ENDPOINT, $wrr->id, 'updated');

            return self::pdfResponse(WrrPdfService::generate($wrr->fresh(), $isReprint), $wrr->id);
        }

        if (app()->environment('local', 'development')) {
            return self::pdfResponse(WrrPdfService::generate($wrr), $wrr->id);
        }

        return response()->json(['message' => 'This warehouse release report cannot be printed.'], 422);
    }

    public function auditTrails(int $id): JsonResponse
    {
        $wrr = WarehouseManifest::findOrFail($id);
        $wrr->load('creator:id,name,code');

        $events = $wrr->auditTrails()
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id']);

        return response()->json([
            'creator' => $wrr->creator,
            'created_at' => $wrr->created_at,
            'updated_at' => $wrr->updated_at,
            'events' => $events,
        ]);
    }

    /**
     * Block unpost/cancel once the WRR has moved downstream — dispatched (DO)
     * or remitted (RS). Mirrors the legacy WRR1 DOTAG/RSTAG guards.
     */
    private static function downstreamGuard(WarehouseManifest $wrr): ?string
    {
        $blockers = [];
        if ($wrr->do_tag) {
            $blockers[] = 'dispatched (DO)';
        }
        if ($wrr->rs_tag) {
            $blockers[] = 'remitted (RS)';
        }

        return $blockers
            ? 'Cannot modify — this WRR is already '.implode(' and ', $blockers).'.'
            : null;
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"WRR-{$id}.pdf\"",
        ]);
    }
}
