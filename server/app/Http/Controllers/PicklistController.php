<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Models\AuditTrail;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\OrderSlip;
use App\Models\Picklist;
use App\Models\PicklistLine;
use App\Models\PicklistScanItem;
use App\Models\Route;
use App\Models\WarehouseManifestDocument;
use App\Services\PicklistPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PicklistController extends Controller
{
    use ResolvesConcurrentUpdate;

    /**
     * The statuses a picklist can be scanned in — the "committed" set, i.e.
     * everything post() produces and print() carries it on to. Posting is what
     * releases a picklist to the warehouse floor; the crew then scans against
     * it, so scanning happens after POSTED, never before. Mirrors the set
     * unpost() reverses and the one StockReceiving/DamageMemo print() accept.
     */
    private const SCANNABLE_STATUSES = ['POSTED', 'PRINTED'];

    public function index(Request $request): JsonResponse
    {
        $query = Picklist::with([
            'customer:id,name',
            'salesman:id,name,code',
            'lines:id,picklist_id,order_slip_id',
            'lines.orderSlip:id,customer_id,salesman_id',
            'lines.orderSlip.customer:id,name,area_name',
            'lines.orderSlip.salesman:id,name',
        ]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('picklists.id', 'ilike', "%{$search}%")
                    ->orWhere('vehicle', 'ilike', "%{$search}%")
                    ->orWhere('route_label', 'ilike', "%{$search}%")
                    ->orWhere('picker', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'ilike', "%{$search}%"))
                    ->orWhereHas('salesman', fn ($sq) => $sq->where('name', 'ilike', "%{$search}%"));
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        // Scan-picker filter: only documents the scan() endpoint would accept,
        // and only those with at least one line to scan against.
        if ($request->boolean('scannable')) {
            $query->withStatuses(self::SCANNABLE_STATUSES)
                ->whereHas('scanItems');
        }
        if ($request->filled('customer_id')) {
            $query->whereIn('customer_id', explode(',', $request->input('customer_id')));
        }
        if ($request->filled('salesman_id')) {
            $query->whereIn('salesman_id', explode(',', $request->input('salesman_id')));
        }
        if ($request->filled('picklist_type')) {
            $query->whereIn('picklist_type', explode(',', $request->input('picklist_type')));
        }
        if ($request->filled('invoicing')) {
            $query->whereIn('invoicing', explode(',', $request->input('invoicing')));
        }
        if ($request->filled('route_label')) {
            $query->whereIn('route_label', explode(',', $request->input('route_label')));
        }
        if ($request->filled('date_from')) {
            $query->where('picklist_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('picklist_date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 100);

        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';

        $sortableColumns = ['id', 'picklist_date', 'picklist_type', 'vehicle', 'picker', 'doc_status'];
        $relationSorts = [
            'customer' => ['customers', 'customer_id', 'name'],
        ];
        // Sorts the SME asked for that live on the lines, not the header: a
        // GROUP picklist spans several order slips (88,760 of them do), the
        // header salesman is set on a few hundred, and area is the customer's.
        // One aggregate over the lines per picklist, joined only when asked for.
        $lineSorts = [
            'salesman_name' => 'coalesce(hs.name, agg.salesman_name)',
            'area_name' => 'agg.area_name',
            'order_slip_id' => 'agg.first_order_slip_id',
        ];

        if ($sortBy === 'doc_status') {
            $query->orderByDocStatusWorkflow($sortDirection);
        } elseif (isset($lineSorts[$sortBy])) {
            $query->leftJoinSub(
                DB::table('picklist_lines as pl')
                    ->leftJoin('salesmen as s', 's.id', '=', 'pl.salesman_id')
                    ->leftJoin('order_slips as os', 'os.id', '=', 'pl.order_slip_id')
                    ->leftJoin('customers as c', 'c.id', '=', 'os.customer_id')
                    ->groupBy('pl.picklist_id')
                    ->selectRaw('pl.picklist_id, min(pl.order_slip_id) as first_order_slip_id, min(s.name) as salesman_name, min(c.area_name) as area_name'),
                'agg',
                'agg.picklist_id',
                '=',
                'picklists.id',
            )
                ->leftJoin('salesmen as hs', 'hs.id', '=', 'picklists.salesman_id')
                ->orderByRaw("{$lineSorts[$sortBy]} {$sortDirection} nulls last")
                ->orderBy('picklists.id', $sortDirection);
        } elseif (isset($relationSorts[$sortBy])) {
            [$table, $foreignKey, $relColumn] = $relationSorts[$sortBy];
            $query->leftJoin($table, "picklists.{$foreignKey}", '=', "{$table}.id")
                ->orderByRaw("{$table}.{$relColumn} {$sortDirection} nulls last")
                ->select('picklists.*');
        } elseif (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        // Live, derived overscan flag (no persisted column). Overscan = any line
        // scanned beyond its ordered qty (a misscan) — flagged in any status,
        // since over-picking is always wrong. Short picks are deliberately NOT
        // flagged: an item can be included on a picklist but left unscanned for
        // release, so scanned < ordered is normal operation, not a discrepancy.
        // Correlated subquery — no scan-item hydration. ::int sidesteps the pgsql
        // boolean→string cast so the model's boolean cast normalizes it cleanly.
        // Re-select picklists.* here because the sort branches above may have
        // reset the column list (and the default branch never set it).
        $query->select('picklists.*')->selectRaw(
            '(EXISTS (
                SELECT 1 FROM picklist_scan_items psi
                WHERE psi.picklist_id = picklists.id
                  AND psi.scanned_qty > psi.ordered_qty
            ))::int AS has_overscan'
        );

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $picklist = Picklist::with([
            'customer',
            'lines.orderSlip' => fn ($q) => $q->withCount('items')->with('customer'),
            'scanItems.item:id,code,description,short_description,supplier_id,piece_barcode,case_barcode,whole_barcode',
            'scanItems.item.supplier:id,code,name',
        ])->findOrFail($id);

        return response()->json($picklist);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'picklist_type' => ['required', 'string', 'in:delivery,counter_sale'],
            'invoicing' => ['required_if:picklist_type,delivery', 'nullable', 'string', 'in:merged,per_order'],
            'order_slip_ids' => ['required', 'array', 'min:1'],
            'order_slip_ids.*' => ['required', 'exists:order_slips,id'],
            'picklist_date' => ['required', 'date'],
            'vehicle' => ['nullable', 'string', 'max:15'],
            'vehicle_description' => ['nullable', 'string', 'max:30'],
            'picker' => ['nullable', 'string', 'max:35'],
            'team_lead_id' => ['nullable', 'integer', 'exists:team_leaders,id'],
            'customer_id' => ['required_if:picklist_type,counter_sale', 'nullable', 'exists:customers,id'],
            'salesman_id' => ['nullable', 'integer', 'exists:salesmen,id'],
            'route_label' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string', 'max:100'],
        ]);

        // Validate all OS are POSTED with outstanding items
        $orderSlips = OrderSlip::with(['items', 'customer:id,name,route_id'])
            ->whereIn('id', $request->input('order_slip_ids'))
            ->get();

        foreach ($orderSlips as $os) {
            if (! in_array($os->doc_status_name, ['POSTED', 'PRINTED'], true)) {
                return response()->json([
                    'message' => "Order Slip #{$os->id} is not POSTED or PRINTED (status: {$os->doc_status_name}).",
                ], 422);
            }

            $hasOutstanding = $os->items->contains(fn ($item) => ($item->os_qty ?? 0) > 0);
            if (! $hasOutstanding) {
                return response()->json([
                    'message' => "Order Slip #{$os->id} has no outstanding items.",
                ], 422);
            }
        }

        // All selected OS customers must share at most one route.
        $distinctRouteIds = $orderSlips
            ->pluck('customer.route_id')
            ->filter(fn ($id) => $id !== null)
            ->unique()
            ->values();

        if ($distinctRouteIds->count() > 1) {
            $routeNames = Route::whereIn('id', $distinctRouteIds)
                ->pluck('name')
                ->join(', ');

            return response()->json([
                'message' => "Order Slips span multiple routes ({$routeNames}). A picklist can only cover one route.",
            ], 422);
        }

        $picklist = DB::transaction(function () use ($request, $orderSlips) {
            $picklist = Picklist::create([
                'picklist_date' => $request->input('picklist_date'),
                'picklist_type' => $request->input('picklist_type'),
                'invoicing' => $request->input('invoicing'),
                'customer_id' => $request->input('customer_id'),
                'route_label' => $request->input('route_label'),
                'salesman_id' => $request->input('salesman_id'),
                'vehicle' => $request->input('vehicle'),
                'vehicle_description' => $request->input('vehicle_description'),
                'picker' => $request->input('picker'),
                'team_lead_id' => $request->input('team_lead_id'),
                'remarks' => $request->input('remarks'),
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'scan_tag' => true,
                'created_by' => $request->user()?->id,
            ]);

            // Create picklist lines linking to each OS
            foreach ($orderSlips as $os) {
                $picklist->lines()->create([
                    'order_slip_id' => $os->id,
                    'customer_code' => $os->customer?->code ?? '',
                    'company' => $os->company,
                    'invoicing' => $request->input('invoicing'),
                    'doc_amount' => $os->os_amount,
                    'salesman_id' => $os->salesman_id,
                    'area' => $os->customer?->area ?? null,
                ]);
            }

            // The scan list is what the warehouse picks, so it is always
            // consolidated per item + UOM — one line per SKU, whatever the
            // invoicing choice. Legacy does the same: across 155,782 picklists
            // (3,000,895 lines) TSIX2OS never repeats an item + UOM, and the
            // per-order-slip breakdown lives in TSIX3 (our picklist_lines).
            //
            // Splitting the list per order slip instead (the old `per_order`
            // branch) put the same SKU on several lines, and the scan then
            // filled only the first one: the picker beeped a case that was
            // genuinely ordered and got "over qty" while another line for the
            // same SKU stayed at 0 — SME finding 2026-09-19.
            //
            // `invoicing` still decides how the release is invoiced (one
            // document per customer vs one per order slip); WrrService splits
            // the scanned quantity back across the order slips.
            $consolidated = [];

            foreach ($orderSlips as $os) {
                foreach ($os->items as $line) {
                    if (($line->os_qty ?? 0) <= 0) {
                        continue;
                    }

                    $key = $line->item_id.'-'.$line->uom;

                    if (isset($consolidated[$key])) {
                        $consolidated[$key]['ordered_qty'] += (float) $line->os_qty;
                        $consolidated[$key]['amount'] += (float) ($line->gross ?? $line->amount ?? 0);

                        continue;
                    }

                    $consolidated[$key] = [
                        'item_id' => $line->item_id,
                        'item_description' => $line->item_description,
                        'uom' => $line->uom,
                        'conversion' => $line->conversion,
                        'ordered_qty' => (float) $line->os_qty,
                        'price' => $line->price,
                        'amount' => (float) ($line->gross ?? $line->amount ?? 0),
                        'discount_1' => $line->discount_1,
                        'discount_2' => $line->discount_2,
                        'discount_3' => $line->discount_3,
                        'discount_4' => $line->discount_4,
                        'discount_5' => $line->discount_5,
                        'discount_additional' => $line->discount_additional,
                        'location' => $line->location,
                        'salesman_id' => $line->salesman_id,
                    ];
                }
            }

            $sortOrder = 1;
            foreach ($consolidated as $scanItem) {
                $picklist->scanItems()->create(array_merge($scanItem, [
                    'scanned_qty' => 0,
                    'sort_order' => $sortOrder++,
                ]));
            }

            // Link OS back to this picklist
            OrderSlip::whereIn('id', $orderSlips->pluck('id'))
                ->update(['van_delivery_doc' => $picklist->id]);

            return $picklist;
        });

        return response()->json(
            $picklist->load(['customer', 'lines.orderSlip', 'scanItems.item:id,code,description,short_description,supplier_id,piece_barcode,case_barcode,whole_barcode', 'scanItems.item.supplier:id,code,name']),
            201,
        );
    }

    /**
     * Edit header metadata on an OPEN picklist. Structural fields
     * (picklist_type, invoicing, order_slip_ids) are intentionally NOT editable:
     * they drive line + scan-item construction at create time and changing them
     * post-creation would desync the already-built scan_items. team_lead_name is
     * stamped automatically by HasTeamLeadSnapshot when team_lead_id changes.
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $picklist = Picklist::findOrFail($id);

        if ($picklist->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN picklists can be edited.'], 422);
        }

        // Header-only update: structural fields + scan items are built at create
        // time and never edited here, so guard the editable header fields only.
        $rules = [
            'picklist_date' => ['sometimes', 'required', 'date'],
            'picker' => ['sometimes', 'nullable', 'string', 'max:35'],
            'team_lead_id' => ['sometimes', 'nullable', 'integer', 'exists:team_leaders,id'],
            'customer_id' => ['sometimes', 'nullable', 'exists:customers,id'],
            'remarks' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];

        if ($conflict = $this->detectUpdateConflicts($request, $picklist, array_keys($rules), [])) {
            return $conflict;
        }

        $validated = $request->validate($rules);

        $validated['updated_by'] = $request->user()?->id;

        $picklist->update($validated);

        EntityChanged::dispatch('picklists', $picklist->id, 'updated');

        return response()->json(
            $picklist->fresh(['customer', 'lines.orderSlip', 'scanItems.item:id,code,description,short_description,supplier_id,piece_barcode,case_barcode,whole_barcode', 'scanItems.item.supplier:id,code,name']),
        );
    }

    /**
     * Name the team leader accountable for a picking session.
     *
     * Legacy asks for it the moment a scan starts (the TSM scan window's F3 /
     * GETLINKCODE prompt) and carries it onto the release: WRR1.TLEADCODE is
     * filled on 139,221 of 139,230 legacy WRRs. The picklist's own team lead is
     * a planning field the office may leave blank, so the scan station sets it
     * here — it needs only the `scan` permission, not `edit`.
     */
    public function teamLead(int $id, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'team_lead_id' => ['required', 'integer', 'exists:team_leaders,id'],
        ]);

        $picklist = Picklist::findOrFail($id);

        if (! in_array($picklist->doc_status_name, self::SCANNABLE_STATUSES, true)) {
            return response()->json(['message' => 'Only POSTED or PRINTED picklists can be scanned.'], 422);
        }

        // team_lead_name is stamped by HasTeamLeadSnapshot.
        $picklist->update([
            'team_lead_id' => $validated['team_lead_id'],
            'updated_by' => $request->user()?->id,
        ]);

        EntityChanged::dispatch('picklists', $picklist->id, 'updated');

        return response()->json($picklist->fresh([
            'customer',
            'lines.orderSlip',
            'scanItems.item:id,code,description,short_description,supplier_id,piece_barcode,case_barcode,whole_barcode',
            'scanItems.item.supplier:id,code,name',
        ]));
    }

    public function scan(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'barcode' => ['required', 'string'],
            'qty' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $picklist = Picklist::findOrFail($id);

        if (! in_array($picklist->doc_status_name, self::SCANNABLE_STATUSES, true)) {
            return response()->json(['message' => 'Only POSTED or PRINTED picklists can be scanned.'], 422);
        }

        $barcode = $request->input('barcode');
        $scanQty = (float) ($request->input('qty', 1));

        // Resolve item from barcode
        $item = Item::where('piece_barcode', $barcode)
            ->orWhere('case_barcode', $barcode)
            ->orWhere('whole_barcode', $barcode)
            ->first();

        if (! $item) {
            return response()->json(['message' => 'No item found for barcode.'], 404);
        }

        // Determine UOM from barcode match
        if ($item->piece_barcode === $barcode) {
            $uom = 'PC';
        } elseif ($item->case_barcode === $barcode) {
            $uom = 'CS';
        } else {
            $uom = 'WH';
        }

        // Every line for this SKU, oldest first. New picklists carry one line
        // per item + UOM, but picklists built before the scan list was
        // consolidated (and anything hand-edited) can carry several, so the
        // beep lands on the first line that still has room rather than always
        // on the first line.
        $scanItems = PicklistScanItem::where('picklist_id', $picklist->id)
            ->where('item_id', $item->id)
            ->where('uom', $uom)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($scanItems->isEmpty()) {
            return response()->json([
                'message' => "Item '{$item->description}' ({$uom}) is not on this picklist.",
            ], 422);
        }

        // An over-scan is refused outright: the warehouse may not release more
        // than the customers ordered, and a line left over-scanned would block
        // the whole session until a supervisor cleared it. Legacy never let a
        // line exceed its quantity either.
        $ordered = (float) $scanItems->sum('ordered_qty');
        $scanned = (float) $scanItems->sum('scanned_qty');
        $remaining = round($ordered - $scanned, 2);

        if ($remaining < $scanQty) {
            return response()->json([
                'message' => $remaining <= 0
                    ? "Item '{$item->description}' ({$uom}) is already fully scanned ({$scanned} of {$ordered})."
                    : "Only {$remaining} of '{$item->description}' ({$uom}) is left to scan ({$scanned} of {$ordered} done).",
                'scanned_qty' => $scanned,
                'ordered_qty' => $ordered,
            ], 422);
        }

        $scanItem = $scanItems->first(fn ($line) => (float) $line->scanned_qty < (float) $line->ordered_qty)
            ?? $scanItems->first();

        // Capture the pre-scan qty to detect the overscan transition below.
        // The per-scan qty change itself is audited automatically on the scan
        // item — PicklistScanItem uses HasAuditTrail, and increment() fires the
        // model's "updated" event, recording scanned_qty old -> new (who/when
        // via the audit row's user_id/created_at).
        $previousQty = (float) $scanItem->scanned_qty;

        // Increment scanned qty
        $scanItem->increment('scanned_qty', $scanQty);
        $scanItem->refresh();

        $this->syncSiQty($picklist);

        $scannedQty = (float) $scanItem->scanned_qty;
        $orderedQty = (float) $scanItem->ordered_qty;

        // Reachable only for a line that was already over-scanned before the
        // refusal above existed (migrated data), or one hand-edited since.
        $warning = null;
        if ($scannedQty > $orderedQty) {
            $warning = "Scanned qty ({$scanItem->scanned_qty}) exceeds ordered qty ({$scanItem->ordered_qty}).";

            // Flag the moment a line first crosses into overscan as a header
            // audit event — the business-significant signal, parallel to the
            // bespoke 'misscans_cleared' action. Guard on the transition so a
            // repeatedly over-scanned line logs once here (further beeps stay
            // captured on the scan-item trail), not a header row per beep.
            if ($previousQty <= $orderedQty) {
                $picklist->logAuditAction(
                    'overscanned',
                    ['scanned_qty' => $previousQty],
                    ['scanned_qty' => $scannedQty],
                    [
                        'scan_item_id' => $scanItem->id,
                        'item_id' => $scanItem->item_id,
                        'uom' => $uom,
                        'ordered_qty' => $orderedQty,
                    ],
                );
            }
        }

        EntityChanged::dispatch('picklists', $picklist->id, 'scanned');

        return response()->json([
            'scan_item' => $scanItem->load('item:id,code,description,short_description'),
            'warning' => $warning,
        ]);
    }

    /**
     * Clear misscanned (over-scanned) lines on a scannable picklist.
     *
     * A "misscan" persists as a line whose scanned_qty exceeds its ordered_qty.
     * Clearing caps each such line back to its ordered quantity — the discrepancy
     * is removed while the line stays marked as fully picked. Broadcasting
     * EntityChanged lets the live scan device refetch and re-enable scanning.
     *
     * TODO: gate this action to a supervisor/manager role once RBAC lands.
     */
    public function clearMisscans(int $id, Request $request): JsonResponse
    {
        $picklist = Picklist::findOrFail($id);

        if (! in_array($picklist->doc_status_name, self::SCANNABLE_STATUSES, true)) {
            return response()->json(['message' => 'Only POSTED or PRINTED picklists can be corrected.'], 422);
        }

        $overScanned = PicklistScanItem::where('picklist_id', $picklist->id)
            ->whereColumn('scanned_qty', '>', 'ordered_qty')
            ->get();

        if ($overScanned->isEmpty()) {
            return response()->json(['message' => 'No misscanned items to clear.'], 422);
        }

        DB::transaction(function () use ($picklist, $overScanned, $request) {
            foreach ($overScanned as $line) {
                $line->update(['scanned_qty' => $line->ordered_qty]);
            }

            $this->syncSiQty($picklist);

            $picklist->logAuditAction(
                'misscans_cleared',
                ['over_scanned_line_ids' => $overScanned->pluck('id')->all()],
                ['cleared_count' => $overScanned->count()],
                ['cleared_by' => $request->user()?->id],
            );
        });

        EntityChanged::dispatch('picklists', $picklist->id, 'misscans_cleared');

        return response()->json(
            $picklist->fresh()->load(['customer', 'lines.orderSlip', 'scanItems.item:id,code,description,short_description,supplier_id,piece_barcode,case_barcode,whole_barcode', 'scanItems.item.supplier:id,code,name']),
        );
    }

    /**
     * Post a picklist — the hand-off to the warehouse, not the wrap-up.
     *
     * Posting is what makes a picklist scannable (see SCANNABLE_STATUSES), so
     * it deliberately does NOT require anything to have been scanned yet: on a
     * fresh picklist nothing has. The downstream guard against releasing an
     * unscanned picklist lives where it can actually fire — WRR creation.
     */
    public function post(int $id, Request $request): JsonResponse
    {
        $picklist = Picklist::findOrFail($id);

        if ($picklist->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN picklists can be posted.'], 422);
        }

        DB::transaction(fn () => $this->applyPost($picklist, $request->user()?->id));

        EntityChanged::dispatch('picklists', $picklist->id, 'posted');

        return response()->json(
            $picklist->fresh()->load(['customer', 'lines.orderSlip', 'scanItems.item:id,code,description,short_description,supplier_id,piece_barcode,case_barcode,whole_barcode', 'scanItems.item.supplier:id,code,name']),
        );
    }

    /**
     * The OPEN -> POSTED transition, shared by post() and by print()'s
     * "Post & Print" path. Caller is responsible for the wrapping transaction
     * and the EntityChanged broadcast.
     */
    private function applyPost(Picklist $picklist, ?int $userId): void
    {
        $fromStatus = $picklist->doc_status_name;

        $picklist->update([
            'doc_status_id' => DocStatus::idFor('POSTED'),
            'posted_at' => now(),
            'posted_by_id' => $userId,
            'updated_by' => $userId,
        ]);

        // Normally a no-op (nothing is scanned before posting), but a picklist
        // unposted mid-scan keeps its scan items, so re-posting must pick their
        // total back up rather than leave si_qty stale.
        $this->syncSiQty($picklist);

        $picklist->logAuditAction(
            'posted',
            ['doc_status' => $fromStatus],
            ['doc_status' => 'POSTED'],
        );
    }

    /**
     * Mirror the header's scanned total onto si_qty — the quantity a WRR reads
     * to decide what to release and invoice. Recomputed from the lines rather
     * than incremented, because clearMisscans() caps them back downward.
     */
    private function syncSiQty(Picklist $picklist): void
    {
        $picklist->update([
            'si_qty' => PicklistScanItem::where('picklist_id', $picklist->id)->sum('scanned_qty'),
        ]);
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        $picklist = Picklist::findOrFail($id);

        // Cancel is only valid from OPEN. A POSTED or PRINTED picklist must be
        // unposted first — mirrors the order-slip cancel rule.
        if ($picklist->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN picklists can be cancelled. Unpost first if POSTED or PRINTED.'], 422);
        }

        $fromStatus = $picklist->doc_status_name;

        DB::transaction(function () use ($picklist, $request, $fromStatus) {
            // Free the source order slips so they can be picked again (same
            // unlink destroy() does — cancel is a terminal exit for the picklist).
            OrderSlip::where('van_delivery_doc', $picklist->id)
                ->update(['van_delivery_doc' => null]);

            $picklist->update([
                'doc_status_id' => DocStatus::idFor('CANCELLED'),
                'cancelled_reason' => $request->input('cancelled_reason'),
                'updated_by' => $request->user()?->id,
            ]);

            $picklist->logAuditAction(
                'cancelled',
                ['doc_status' => $fromStatus],
                ['doc_status' => 'CANCELLED'],
                ['reason' => $request->input('cancelled_reason')],
            );
        });

        EntityChanged::dispatch('picklists', $picklist->id, 'cancelled');

        return response()->json(
            $picklist->fresh()->load(['customer', 'lines.orderSlip', 'scanItems.item:id,code,description,short_description,supplier_id,piece_barcode,case_barcode,whole_barcode', 'scanItems.item.supplier:id,code,name']),
        );
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'unposted_reason' => ['required', 'string', 'max:30'],
        ]);

        $picklist = Picklist::findOrFail($id);

        // A RELEASED picklist has been handed to a WRR (releasing sets this
        // status). It can't roll straight back to OPEN — the release has to be
        // undone first by cancelling the WRR, which reverts the picklist to
        // POSTED. Called out explicitly so the error names the actual blocker
        // rather than the generic "only POSTED or PRINTED" below.
        if ($picklist->doc_status_name === 'RELEASED') {
            return response()->json([
                'message' => 'Cannot unpost a RELEASED picklist. Cancel its warehouse release report first.',
            ], 422);
        }

        // PRINTED is treated like POSTED for reversal — both are "committed"
        // states that roll back to OPEN.
        if (! in_array($picklist->doc_status_name, ['POSTED', 'PRINTED'])) {
            return response()->json(['message' => 'Only POSTED or PRINTED picklists can be unposted.'], 422);
        }

        // Downstream safety net — block if any warehouse release report document
        // built from this picklist is POSTED or PRINTED. With the RELEASED guard
        // above this is now largely unreachable (a picklist with a WRR is
        // RELEASED), but it stays as defense for any legacy/edge state where a
        // POSTED picklist still carries a WRR. WRR docs carry the picklist id in
        // van_delivery_doc.
        $blockedIds = [DocStatus::idFor('POSTED'), DocStatus::idFor('PRINTED')];

        $wrrIds = WarehouseManifestDocument::where('van_delivery_doc', $picklist->id)
            ->whereIn('doc_status_id', $blockedIds)
            ->pluck('id', 'id')
            ->map(fn ($legacy, $docId) => $legacy ?? $docId)
            ->values()
            ->all();

        if (! empty($wrrIds)) {
            return response()->json([
                'message' => 'Cannot unpost, this picklist is used by posted warehouse release report(s) '
                    .implode(', ', $wrrIds).'.',
            ], 422);
        }

        // TODO(rbac): gate on unpost permission bit when RBAC enforcement ships.

        $fromStatus = $picklist->doc_status_name;

        DB::transaction(function () use ($picklist, $request, $fromStatus) {
            // Reverse post()'s stamps, but keep si_qty: it mirrors the scan
            // items, and those survive an unpost so the picklist reopens with
            // its scan progress intact. applyPost() resyncs it on the way back.
            $picklist->update([
                'doc_status_id' => DocStatus::idFor('OPEN'),
                'posted_at' => null,
                'posted_by_id' => null,
                'updated_by' => $request->user()?->id,
            ]);

            $picklist->logAuditAction(
                'unposted',
                ['doc_status' => $fromStatus],
                ['doc_status' => 'OPEN'],
                ['reason' => $request->input('unposted_reason')],
            );
        });

        EntityChanged::dispatch('picklists', $picklist->id, 'unposted');

        return response()->json(
            $picklist->fresh()->load(['customer', 'lines.orderSlip', 'scanItems.item:id,code,description,short_description,supplier_id,piece_barcode,case_barcode,whole_barcode', 'scanItems.item.supplier:id,code,name']),
        );
    }

    /**
     * Audit history for a picklist — creator + timestamps + full event trail.
     *
     * Separated from show() so the main detail payload stays lean; the UI
     * fetches this lazily when rendering the audit log section.
     */
    public function auditTrails(int $id): JsonResponse
    {
        $picklist = Picklist::findOrFail($id);
        $picklist->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $picklist->auditTrails()
            ->with('user:id,name')
            ->get($columns);

        // Child-row audits (scan items + lines) live on their own morphs, not
        // the parent. Surface them alongside header changes so the UI shows
        // per-scan qty changes, line adds and misscan caps. Match by live FK:
        // scan items/lines are never deleted while the picklist lives (they
        // cascade only when the picklist itself is hard-deleted, after which
        // there's no trail left to view), so this needs no JSON-snapshot
        // fallback — and matching by id also catches "updated" scan events,
        // whose dirty delta omits the parent id. Mirrors the intent of
        // OrderSlip::auditTrails(), which uses a JSON lookup only because its
        // items ARE hard-deleted mid-life.
        $childEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where(function ($q) use ($id) {
                $q->where(function ($scan) use ($id) {
                    $scan->where('auditable_type', (new PicklistScanItem)->getMorphClass())
                        ->whereIn('auditable_id', function ($sub) use ($id) {
                            $sub->select('id')->from('picklist_scan_items')->where('picklist_id', $id);
                        });
                })->orWhere(function ($line) use ($id) {
                    $line->where('auditable_type', (new PicklistLine)->getMorphClass())
                        ->whereIn('auditable_id', function ($sub) use ($id) {
                            $sub->select('id')->from('picklist_lines')->where('picklist_id', $id);
                        });
                });
            })
            ->get($columns);

        $events = $parentEvents->concat($childEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $picklist->creator,
            'created_at' => $picklist->created_at,
            'updated_at' => $picklist->updated_at,
            'events' => $events,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $picklist = Picklist::findOrFail($id);

        if ($picklist->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN picklists can be deleted.'], 422);
        }

        // Unlink OS
        OrderSlip::where('van_delivery_doc', $picklist->id)
            ->update(['van_delivery_doc' => null]);

        $picklist->delete();

        return response()->json(null, 204);
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $picklist = Picklist::findOrFail($id);

        $status = $picklist->doc_status_name;
        $isDev = app()->environment('local', 'development');

        if ($status === 'OPEN' || $status === 'POSTED') {
            $pdfContent = DB::transaction(function () use ($picklist, $request, $status) {
                // The FE offers this as "Post & Print" on an OPEN picklist, and
                // now it genuinely posts: PRINTED is scannable, so jumping OPEN
                // straight there would strand a picklist that the warehouse can
                // scan and a WRR can release without it ever having been posted.
                if ($status === 'OPEN') {
                    $this->applyPost($picklist, $request->user()?->id);
                }

                $content = PicklistPdfService::generate($picklist);

                $picklist->update([
                    'doc_status_id' => DocStatus::idFor('PRINTED'),
                    'updated_by' => $request->user()?->id,
                ]);

                $picklist->logAuditAction('printed');

                return $content;
            });

            EntityChanged::dispatch('picklists', $picklist->id, 'updated');

            return self::pdfResponse($pdfContent, $picklist->id);
        }

        if ($status === 'PRINTED' && ($isDev || $picklist->lastAuditedAt('printed')?->diffInMinutes(now()) <= 60)) {
            $picklist->logAuditAction('reprinted');

            return self::pdfResponse(PicklistPdfService::generate($picklist), $picklist->id);
        }

        // A RELEASED picklist is terminal (handed to a WRR); its pick sheet can be
        // reprinted for reference at any time — the recent-print window that guards
        // PRINTED doesn't apply, since a released picklist is no longer in play.
        if ($status === 'RELEASED') {
            $picklist->logAuditAction('reprinted');

            return self::pdfResponse(PicklistPdfService::generate($picklist), $picklist->id);
        }

        if ($isDev) {
            return self::pdfResponse(PicklistPdfService::generate($picklist), $picklist->id);
        }

        return response()->json(['message' => 'This picklist cannot be printed.'], 422);
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"PL-{$id}.pdf\"",
        ]);
    }
}
