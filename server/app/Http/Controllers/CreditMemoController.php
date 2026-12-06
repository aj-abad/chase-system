<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Http\Controllers\Concerns\DiffsLineItems;
use App\Http\Controllers\Concerns\ResolvesConcurrentUpdate;
use App\Http\Controllers\Concerns\ScansReturnLines;
use App\Models\AuditTrail;
use App\Models\CreditMemo;
use App\Models\CreditMemoItem;
use App\Models\Customer;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\PayStatus;
use App\Models\PickupAuthority;
use App\Models\SalesInvoice;
use App\Services\CreditMemoPdfService;
use App\Services\CreditMemoPostService;
use App\Services\CreditMemoUnpostService;
use App\Services\PickupAuthorityReturnService;
use App\Services\SalesCalculationService;
use App\Services\SalesInvoiceReturnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreditMemoController extends Controller
{
    use DiffsLineItems;
    use ResolvesConcurrentUpdate;
    use ScansReturnLines;

    private const ENDPOINT = 'credit-memos';

    /** Single source of truth for detail-payload eager loads. */
    public static function detailRelations(): array
    {
        return [
            'customer', 'salesman', 'pickupAuthority:id,cm_date,doc_status_id',
            'items.item:id,code,description,short_description,supplier_id,piece_barcode,case_barcode,whole_barcode',
            'items.item.supplier:id,code,name',
        ];
    }

    private static function pdfResponse(string $content, int|string $id): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"CM-{$id}.pdf\"",
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = CreditMemo::with(['customer:id,name', 'salesman:id,name,code']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('credit_memos.id', 'ilike', "%{$search}%")
                    ->orWhere('credit_memos.id', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'ilike', "%{$search}%"))
                    ->orWhere(fn ($sq) => $sq
                        ->whereNull('customer_id')
                        ->where('credit_memos.company', 'ilike', "%{$search}%"))
                    ->orWhereHas('salesman', fn ($sq) => $sq->where('name', 'ilike', "%{$search}%"));
            });
        }

        if ($request->filled('doc_status_id')) {
            $query->whereIn('doc_status_id', explode(',', $request->input('doc_status_id')));
        }
        // Scan-picker filter: the returns still being checked. The warehouse
        // counts the goods against the document before posting moves the
        // stock, so an OPEN return with lines is what the scan device lists
        // (see ScansReturnLines).
        if ($request->boolean('scannable')) {
            $query->withStatus('OPEN')->whereHas('items');
        }
        if ($request->filled('doc_type')) {
            $query->whereIn('doc_type', explode(',', $request->input('doc_type')));
        }
        if ($request->filled('pay_status_id')) {
            $query->whereIn('pay_status_id', explode(',', $request->input('pay_status_id')));
        }
        if ($request->filled('customer_id')) {
            $query->whereIn('customer_id', explode(',', $request->input('customer_id')));
        }
        if ($request->filled('date_from')) {
            $query->where('cm_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('cm_date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 100);

        $sortBy = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';

        $sortableColumns = ['id', 'cm_date', 'doc_type', 'cm_amount', 'doc_status', 'pay_status'];
        $relationSorts = [
            // sort key => [join table, FK on base table, related col, base-table fallback col]
            'customer' => ['customers', 'customer_id', 'name', 'company'],
        ];

        if ($sortBy === 'doc_status') {
            $query->orderByDocStatusWorkflow($sortDirection);
        } elseif ($sortBy === 'pay_status') {
            $query->orderByPayStatusWorkflow($sortDirection);
        } elseif (isset($relationSorts[$sortBy])) {
            [$table, $foreignKey, $relColumn, $fallbackColumn] = $relationSorts[$sortBy];
            $query->leftJoin($table, "credit_memos.{$foreignKey}", '=', "{$table}.id")
                ->orderByRaw("COALESCE({$table}.{$relColumn}, credit_memos.{$fallbackColumn}) {$sortDirection} nulls last")
                ->select('credit_memos.*');
        } elseif (in_array($sortBy, $sortableColumns)) {
            $query->orderByNullsLast($sortBy, $sortDirection);
        } else {
            $query->orderByNullsLast('id', $sortDirection);
        }

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $cm = CreditMemo::with(['customer', 'salesman', 'items.item:id,code,description,short_description'])
            ->findOrFail($id);

        return response()->json($cm);
    }

    /**
     * The source document's lines this credit memo can still return — the
     * linked invoice's or pick-up authority's returnable lines with the CM's
     * own lines excluded from the reservation, so an edit can re-claim what it
     * already returns. Powers the edit-mode picker. A memo with no source has
     * nothing to list: its lines are keyed in.
     */
    public function returnableLines(int $id): JsonResponse
    {
        $cm = CreditMemo::findOrFail($id);

        if ($cm->source === 'apus' && $cm->pickup_authority_id) {
            $pa = PickupAuthority::find($cm->pickup_authority_id);
            if (! $pa || ! in_array($pa->doc_status_name, ['POSTED', 'PRINTED'], true)) {
                return response()->json(['message' => 'The linked pick-up authority is not available for returns.'], 422);
            }

            return response()->json(['data' => PickupAuthorityReturnService::returnableLines($pa, $cm->id)]);
        }

        if (! $cm->si_number) {
            return response()->json(['message' => 'This credit memo has no source document.'], 422);
        }

        $si = SalesInvoice::find($cm->si_number);
        if (! $si || $si->doc_status_name !== 'POSTED') {
            return response()->json(['message' => 'The linked sales invoice is not available for returns.'], 422);
        }

        return response()->json(['data' => SalesInvoiceReturnService::returnableLines($si, $cm->id)]);
    }

    /**
     * A return from a customer, keyed to its document source — legacy's F2
     * "Doc.Source". Against a sales invoice, the lines are the invoice's and
     * carry its price and discounts (110,984 of 110,986 migrated lines do);
     * against a pick-up authority, the lines are the authority's, for no more
     * than it authorised, and the operator may discount them; with no source
     * the lines are keyed in at the customer's price, and may be discounted.
     * All three are live practice (2025: 37% / 38% / 25% of returns).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->headerRules());
        $source = $validated['source'];
        $request->validate($this->lineRules($source));

        $customer = Customer::findOrFail($validated['customer_id']);

        try {
            [$lineData, $lineTotals] = match ($source) {
                'si' => $this->buildSiLines($request->input('items'), $this->sourceInvoice($validated['si_number'] ?? null, $customer)),
                'apus' => $this->buildApusLines($request->input('items'), $this->sourceAuthority($validated['pickup_authority_id'] ?? null, $customer)),
                default => $this->buildFreeLines($request->input('items'), $customer),
            };
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // The subtotal discount (legacy F6): percent tiers or a peso amount off
        // the item total, on authority-sourced and manual returns. Not on an
        // invoice-sourced one — its lines already carry the invoiced terms and
        // a header discount would double-count (63,589 of 63,589 migrated
        // invoice-sourced returns mirror the invoice's header exactly).
        $headerDisc = $source === 'si' ? [0, 0, 0, 0, 0, 0] : [
            (float) ($validated['percent_discount_1'] ?? 0), (float) ($validated['percent_discount_2'] ?? 0),
            (float) ($validated['percent_discount_3'] ?? 0), (float) ($validated['percent_discount_4'] ?? 0),
            (float) ($validated['percent_discount_5'] ?? 0), (float) ($validated['additional_discount'] ?? 0),
        ];
        $headerCalc = SalesCalculationService::calculateHeaderTotals($lineTotals, ...$headerDisc);

        $validated['si_number'] = $source === 'si' ? $validated['si_number'] : null;
        $validated['pickup_authority_id'] = $source === 'apus' ? $validated['pickup_authority_id'] : null;
        $validated['company'] = $customer->name;
        $validated['customer_group_id'] = $customer->customer_group_id;
        $validated['doc_status_id'] = DocStatus::idFor('OPEN');
        $validated['pay_status_id'] = PayStatus::idFor('UNCLAIMED');
        $validated['cm_date'] = $validated['cm_date'] ?? now()->toDateString();
        $validated['created_by'] = $request->user()?->id;
        $validated = array_merge($validated, $this->headerAmounts($headerCalc, $headerDisc, $lineData));

        if (! isset($validated['location'])) {
            $validated['location'] = ($validated['doc_type'] ?? 'B.O.') === 'GOOD' ? 'STOCKROOM' : 'BAD ORDER';
        }

        $cm = DB::transaction(function () use ($validated, $lineData) {
            $cm = CreditMemo::create($validated);
            foreach ($lineData as $line) {
                $cm->items()->create($line);
            }

            return $cm;
        });

        return response()->json($cm->load(self::detailRelations()), 201);
    }

    /** The header figures every save writes: totals, and the discount fields as applied. */
    private function headerAmounts(array $headerCalc, array $headerDisc, array $lineData): array
    {
        return [
            'gross_amount' => $headerCalc['gross_amount'],
            'item_amount' => $headerCalc['item_amount'],
            'discount_amount' => $headerCalc['discount_amount'],
            'item_discount_amount' => round(array_sum(array_column($lineData, 'discount_amount')), 2),
            'cm_amount' => $headerCalc['final_amount'],
            'cm_vat' => $headerCalc['vat'],
            'cm_qty' => round(array_sum(array_column($lineData, 'qty')), 2),
            'percent_discount_1' => $headerDisc[0],
            'percent_discount_2' => $headerDisc[1],
            'percent_discount_3' => $headerDisc[2],
            'percent_discount_4' => $headerDisc[3],
            'percent_discount_5' => $headerDisc[4],
            'additional_discount' => $headerDisc[5],
            // Legacy DISCCODE on the header: 2 when the subtotal discount is a peso amount.
            'discount_code' => $headerDisc[5] > 0 ? 2 : ($headerDisc[0] + $headerDisc[1] + $headerDisc[2] + $headerDisc[3] + $headerDisc[4] > 0 ? 1 : 0),
        ];
    }

    /** The POSTED invoice of this customer a return is raised against. */
    private function sourceInvoice(?int $siId, Customer $customer): SalesInvoice
    {
        // credit_memos.si_number is the invoice's id (legacy SINO = TSI1.DOCNO),
        // not the printed number, which repeats and is blank on half the invoices.
        $si = $siId ? SalesInvoice::find($siId) : null;
        if (! $si) {
            throw new \RuntimeException('Linked sales invoice not found.');
        }
        if ($si->doc_status_name !== 'POSTED') {
            throw new \RuntimeException('A credit memo can only be raised against a POSTED sales invoice.');
        }
        if ((int) $si->customer_id !== (int) $customer->id) {
            throw new \RuntimeException('The selected sales invoice belongs to a different customer.');
        }

        return $si;
    }

    /** The posted pick-up authority of this customer a return is collected under. */
    private function sourceAuthority(?int $paId, Customer $customer): PickupAuthority
    {
        $pa = $paId ? PickupAuthority::find($paId) : null;
        if (! $pa) {
            throw new \RuntimeException('Linked pick-up authority not found.');
        }
        if (! in_array($pa->doc_status_name, ['POSTED', 'PRINTED'], true)) {
            throw new \RuntimeException('A credit memo can only be raised against a POSTED pick-up authority.');
        }
        if ((int) $pa->customer_id !== (int) $customer->id) {
            throw new \RuntimeException('The selected pick-up authority belongs to a different customer.');
        }

        return $pa;
    }

    /** What a payload's lines must carry, by source. */
    private function lineRules(string $source, bool $isUpdate = false): array
    {
        $rules = [
            'items' => [$isUpdate ? 'sometimes' : 'required', 'array', 'min:1'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.return_type' => ['required', 'string', 'in:B.O.,GOOD,LOOSE'],
        ];
        if ($source === 'si') {
            $rules['items.*.si_rec_no'] = ['required', 'integer'];

            return $rules;
        }

        // Authority-sourced and manual lines name their item and may carry the
        // operator's discount: percent tiers, or a peso amount per unit
        // (legacy DISCCODE 1 / 2; the two were never combined).
        $rules['items.*.item_id'] = ['required', 'integer', 'exists:items,id'];
        $rules['items.*.uom'] = ['required', 'string', 'in:PC,CS,WH'];
        foreach (['discount_1', 'discount_2', 'discount_3', 'discount_4', 'discount_5'] as $d) {
            $rules["items.*.{$d}"] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }
        $rules['items.*.discount_additional'] = ['nullable', 'numeric', 'min:0'];
        if ($source === 'none') {
            $rules['items.*.price'] = ['nullable', 'numeric', 'min:0'];
        }

        return $rules;
    }

    /**
     * Lines against a pick-up authority: each must be on the authority (item +
     * UOM) for no more than it authorised less what other live memos against
     * it already return. Price and discounts start from the authority's line;
     * the operator may override the discount.
     */
    private function buildApusLines(array $items, PickupAuthority $pa, ?int $excludeCmId = null): array
    {
        $paLines = $pa->items()->get()->keyBy(fn ($l) => PickupAuthorityReturnService::key($l->item_id, $l->uom));
        $returned = PickupAuthorityReturnService::returnedByItem($pa, $excludeCmId);

        $lineData = [];
        $lineTotals = [];
        $requested = [];

        foreach ($items as $index => $in) {
            $key = PickupAuthorityReturnService::key((int) $in['item_id'], $in['uom']);
            $paLine = $paLines->get($key);
            if (! $paLine) {
                throw ValidationException::withMessages(["items.{$index}.item_id" => 'That item is not on the linked pick-up authority.']);
            }

            $qty = (float) $in['qty'];
            $requested[$key] = ($requested[$key] ?? 0) + $qty;
            $remaining = round((float) $paLine->qty - ($returned[$key] ?? 0.0), 2);
            if ($requested[$key] - $remaining > 0.0001) {
                $label = $paLine->item_description ?? ('line '.$paLine->line_number);
                throw ValidationException::withMessages(["items.{$index}.qty" => "Return qty for {$label} exceeds what the pick-up authority allows ({$remaining})."]);
            }

            $disc = $this->lineDiscounts($in, [
                (float) $paLine->disc_1, (float) $paLine->disc_2, (float) $paLine->disc_3, (float) $paLine->disc_4, (float) $paLine->disc_5, 0.0,
            ]);
            $price = (float) ($paLine->price ?? 0);
            $calc = SalesCalculationService::calculateLineTotal($qty, $price, ...$disc);
            $lineTotals[] = $calc;

            $lineData[] = $this->lineRow($index, $paLine->item_id, $paLine->item_description, $paLine->price_level, $qty, $paLine->uom,
                (float) ($paLine->conversion ?? 1), $price, $calc, $disc, $in['return_type'], $paLine->supplier_id, [
                    'net_cost' => $paLine->net_cost ?? 0, 'unit_net_cost' => $paLine->unit_net_cost ?? 0, 'supplier_cost' => $paLine->supplier_cost ?? 0,
                    'item_type' => $paLine->item_type, 'taxable' => $paLine->taxable, 'with_serial' => $paLine->with_serial, 'with_expiry' => $paLine->with_expiry,
                ]);
        }

        return [$lineData, $lineTotals];
    }

    /**
     * Lines keyed in with no source document. The price is the customer's
     * (their price level for the item, as an invoice would charge) unless the
     * operator gives one, and the discounts default to the customer's
     * agreement unless the operator gives them.
     */
    private function buildFreeLines(array $items, Customer $customer): array
    {
        $lineData = [];
        $lineTotals = [];

        foreach ($items as $index => $in) {
            $item = Item::findOrFail((int) $in['item_id']);
            $uom = $in['uom'];
            $resolved = SalesCalculationService::resolveCustomerLinePrice($item, $customer, $uom);

            $qty = (float) $in['qty'];
            $price = array_key_exists('price', $in) && $in['price'] !== null ? (float) $in['price'] : (float) $resolved['unit_price'];
            $disc = $this->lineDiscounts($in, [
                (float) $resolved['discount_1'], (float) $resolved['discount_2'], (float) $resolved['discount_3'],
                (float) $resolved['discount_4'], (float) $resolved['discount_5'], (float) $resolved['discount_amount'],
            ]);
            $calc = SalesCalculationService::calculateLineTotal($qty, $price, ...$disc);
            $lineTotals[] = $calc;

            $unitCost = (float) ($item->unit_cost_net ?? 0);
            $conversion = (float) $resolved['conversion'];
            $lineData[] = $this->lineRow($index, $item->id, $item->short_description ?? $item->description, $resolved['price_level'], $qty, $uom,
                $conversion, $price, $calc, $disc, $in['return_type'], $item->supplier_id, [
                    'net_cost' => round($unitCost * $conversion * $qty, 2), 'unit_net_cost' => $unitCost,
                    'supplier_cost' => $item->unit_supplier_cost ?? 0, 'item_type' => $item->type, 'taxable' => $item->taxable ?? null,
                    'with_serial' => $item->with_serial ?? null, 'with_expiry' => $item->with_expiry ?? null,
                ]);
        }

        return [$lineData, $lineTotals];
    }

    /**
     * The operator's discount on a line, or the default when the payload
     * carries none. Percent tiers and a per-unit amount are the two legacy
     * types and were never combined: an amount given wins over the tiers.
     *
     * @return array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}
     */
    private function lineDiscounts(array $in, array $default): array
    {
        $given = collect(['discount_1', 'discount_2', 'discount_3', 'discount_4', 'discount_5', 'discount_additional'])
            ->contains(fn ($k) => array_key_exists($k, $in) && $in[$k] !== null && $in[$k] !== '');
        if (! $given) {
            return $default;
        }

        $additional = (float) ($in['discount_additional'] ?? 0);
        if ($additional > 0) {
            return [0.0, 0.0, 0.0, 0.0, 0.0, $additional];
        }

        return [
            (float) ($in['discount_1'] ?? 0), (float) ($in['discount_2'] ?? 0), (float) ($in['discount_3'] ?? 0),
            (float) ($in['discount_4'] ?? 0), (float) ($in['discount_5'] ?? 0), 0.0,
        ];
    }

    /** One persisted return line. */
    private function lineRow(int $index, ?int $itemId, ?string $description, $priceLevel, float $qty, string $uom, float $conversion,
        float $price, array $calc, array $disc, string $returnType, ?int $supplierId, array $extra = []): array
    {
        return array_merge([
            'line_number' => $index + 1,
            'item_id' => $itemId,
            'item_description' => $description,
            'price_level' => $priceLevel,
            'qty' => $qty,
            'uom' => $uom,
            'conversion' => $conversion,
            'price' => $price,
            'amount' => $calc['amount'],
            'gross' => $calc['gross'],
            'vat' => $calc['vat'],
            'discount_code' => $disc[5] > 0 ? 2 : (array_sum(array_slice($disc, 0, 5)) > 0 ? 1 : 0),
            'discount_1' => $disc[0],
            'discount_2' => $disc[1],
            'discount_3' => $disc[2],
            'discount_4' => $disc[3],
            'discount_5' => $disc[4],
            'discount_additional' => $disc[5],
            'discount_amount' => $calc['disc_amount'],
            'return_type' => $returnType,
            'supplier_id' => $supplierId,
            'location' => $returnType === 'GOOD' ? 'STOCKROOM' : 'BAD ORDER',
        ], $extra);
    }

    /**
     * Build credit-memo line attributes from an SI-scoped return payload,
     * enforcing per-line eligibility (qty <= invoiced - returned - reserved).
     * Each line inherits the SI line's item/uom/price/discounts so the credit
     * equals what was invoiced. Throws on an unknown line or an over-return.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  int|null  $excludeCmId  exclude this CM's own lines from the reservation (edit case)
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>} [$lineData, $lineTotals]
     */
    private function buildSiLines(array $items, SalesInvoice $si, ?int $excludeCmId = null): array
    {
        $siLines = $si->items()->get()->keyBy('id');
        $reserved = SalesInvoiceReturnService::openReservedByLine($si->id, $excludeCmId);

        $lineData = [];
        $lineTotals = [];
        $requested = [];

        foreach ($items as $index => $lineInput) {
            $recNo = (int) $lineInput['si_rec_no'];
            $siLine = $siLines->get($recNo);
            if (! $siLine) {
                throw ValidationException::withMessages([
                    "items.{$index}.si_rec_no" => 'That line is not on the linked sales invoice.',
                ]);
            }

            $qty = (float) $lineInput['qty'];
            $requested[$recNo] = ($requested[$recNo] ?? 0) + $qty;
            $remaining = SalesInvoiceReturnService::remaining($siLine, $reserved[$recNo] ?? 0.0);
            if ($requested[$recNo] - $remaining > 0.0001) {
                $label = $siLine->item_description ?? ('line '.$siLine->line_number);
                throw ValidationException::withMessages([
                    "items.{$index}.qty" => "Return qty for {$label} exceeds the returnable quantity ({$remaining}).",
                ]);
            }

            $d1 = (float) ($siLine->discount_1 ?? 0);
            $d2 = (float) ($siLine->discount_2 ?? 0);
            $d3 = (float) ($siLine->discount_3 ?? 0);
            $d4 = (float) ($siLine->discount_4 ?? 0);
            $d5 = (float) ($siLine->discount_5 ?? 0);
            $dA = (float) ($siLine->discount_additional ?? 0);

            $calc = SalesCalculationService::calculateLineTotal(
                $qty, (float) ($siLine->price ?? 0),
                $d1, $d2, $d3, $d4, $d5, $dA,
            );

            $lineTotals[] = $calc;

            $returnType = $lineInput['return_type'];
            $lineData[] = [
                'line_number' => $index + 1,
                'item_id' => $siLine->item_id,
                'item_description' => $siLine->item_description,
                'price_level' => $siLine->price_level,
                'qty' => $qty,
                'uom' => $siLine->uom,
                'conversion' => $siLine->conversion ?? 1,
                'price' => $siLine->price,
                'amount' => $calc['amount'],
                'gross' => $calc['gross'],
                'vat' => $calc['vat'],
                'discount_1' => $d1,
                'discount_2' => $d2,
                'discount_3' => $d3,
                'discount_4' => $d4,
                'discount_5' => $d5,
                'discount_additional' => $dA,
                'discount_amount' => $calc['disc_amount'],
                'net_cost' => $siLine->net_cost ?? 0,
                'unit_net_cost' => $siLine->unit_net_cost ?? 0,
                'si_qty' => $siLine->qty,
                'si_conversion' => $siLine->conversion ?? 1,
                'si_rec_no' => $siLine->id,
                'return_type' => $returnType,
                'supplier_cost' => $siLine->supplier_cost ?? 0,
                'item_type' => $siLine->item_type,
                'taxable' => $siLine->taxable,
                'with_serial' => $siLine->with_serial,
                'with_expiry' => $siLine->with_expiry,
                'location' => $returnType === 'GOOD' ? 'STOCKROOM' : 'BAD ORDER',
            ];
        }

        return [$lineData, $lineTotals];
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $cm = CreditMemo::findOrFail($id);

        if ($cm->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN credit memos can be edited.'], 422);
        }

        if ($conflict = $this->detectUpdateConflicts($request, $cm, array_keys($this->headerRules(true)))) {
            return $conflict;
        }

        $validated = $request->validate($this->headerRules(true));
        $validated['updated_by'] = $request->user()?->id;
        $source = $cm->source ?? ($cm->si_number ? 'si' : ($cm->pickup_authority_id ? 'apus' : 'none'));

        // The source and its document are structural — the lines are tied to
        // them — and an invoice-sourced return carries no header discount.
        unset($validated['source'], $validated['si_number'], $validated['pickup_authority_id']);
        if ($source === 'si') {
            unset(
                $validated['percent_discount_1'], $validated['percent_discount_2'], $validated['percent_discount_3'],
                $validated['percent_discount_4'], $validated['percent_discount_5'], $validated['additional_discount'],
            );
        }

        try {
            DB::transaction(function () use ($cm, $validated, $request, $source) {
                $headerDisc = $source === 'si' ? [0, 0, 0, 0, 0, 0] : [
                    (float) ($validated['percent_discount_1'] ?? $cm->percent_discount_1 ?? 0),
                    (float) ($validated['percent_discount_2'] ?? $cm->percent_discount_2 ?? 0),
                    (float) ($validated['percent_discount_3'] ?? $cm->percent_discount_3 ?? 0),
                    (float) ($validated['percent_discount_4'] ?? $cm->percent_discount_4 ?? 0),
                    (float) ($validated['percent_discount_5'] ?? $cm->percent_discount_5 ?? 0),
                    (float) ($validated['additional_discount'] ?? $cm->additional_discount ?? 0),
                ];
                $headerDiscChanged = $source !== 'si' && collect(['percent_discount_1', 'percent_discount_2', 'percent_discount_3', 'percent_discount_4', 'percent_discount_5', 'additional_discount'])
                    ->contains(fn ($k) => array_key_exists($k, $validated));

                if ($request->has('items')) {
                    $request->validate($this->lineRules($source, true));

                    // Exclude this CM's own lines from the reservation so an edit
                    // can re-claim what it already returns.
                    [$lineData, $lineTotals] = match ($source) {
                        'si' => $this->buildSiLines($request->input('items'), $this->sourceInvoice($cm->si_number, $cm->customer), $cm->id),
                        'apus' => $this->buildApusLines($request->input('items'), $this->sourceAuthority($cm->pickup_authority_id, $cm->customer), $cm->id),
                        default => $this->buildFreeLines($request->input('items'), $cm->customer),
                    };

                    $headerCalc = SalesCalculationService::calculateHeaderTotals($lineTotals, ...$headerDisc);
                    $validated = array_merge($validated, $this->headerAmounts($headerCalc, $headerDisc, $lineData));

                    // Diff/upsert so per-line edits are audited and ids stay stable
                    // (see DiffsLineItems) rather than wipe-and-reinsert. Invoice
                    // lines key by the invoice line; the others by item + UOM.
                    $this->upsertLines(
                        $cm->items(),
                        $lineData,
                        array_fill(0, count($lineData), null),
                        $source === 'si'
                            ? fn ($a) => (string) ($a['si_rec_no'] ?? '')
                            : fn ($a) => ($a['item_id'] ?? '').'|'.($a['uom'] ?? ''),
                    );
                } elseif ($headerDiscChanged) {
                    // A new subtotal discount over the lines as they stand.
                    $lines = $cm->items()->get();
                    $lineTotals = $lines->map(fn ($l) => ['amount' => (float) $l->amount, 'gross' => (float) $l->gross])->all();
                    $headerCalc = SalesCalculationService::calculateHeaderTotals($lineTotals, ...$headerDisc);
                    $validated = array_merge($validated, $this->headerAmounts($headerCalc, $headerDisc, $lines->map(fn ($l) => $l->toArray())->all()));
                }

                $cm->update($validated);
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $cm->id, 'updated');

        return response()->json($cm->fresh()->load(self::detailRelations()));
    }

    /** The scan check on a return from a customer — see ScansReturnLines. */
    public function scan(int $id, Request $request): JsonResponse
    {
        return $this->scanReturnLine(CreditMemo::findOrFail($id), $request, self::ENDPOINT, 'credit memo');
    }

    public function clearMisscans(int $id, Request $request): JsonResponse
    {
        return $this->clearReturnMisscans(CreditMemo::findOrFail($id), $request, self::ENDPOINT, 'credit memo', self::detailRelations());
    }

    public function post(int $id, Request $request): JsonResponse
    {
        $cm = CreditMemo::findOrFail($id);

        try {
            $cm = CreditMemoPostService::post($cm, $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $cm->id, 'posted');

        return response()->json($cm->fresh()->load(self::detailRelations()));
    }

    public function unpost(int $id, Request $request): JsonResponse
    {
        $request->validate(['unposted_reason' => ['required', 'string', 'max:30']]);

        $cm = CreditMemo::findOrFail($id);

        try {
            $cm = CreditMemoUnpostService::unpost($cm, $request->input('unposted_reason'), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        EntityChanged::dispatch(self::ENDPOINT, $cm->id, 'unposted');

        return response()->json($cm->fresh()->load(self::detailRelations()));
    }

    public function cancel(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:30'],
        ]);

        $cm = CreditMemo::findOrFail($id);

        if ($cm->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN credit memos can be cancelled. Unpost first if POSTED.'], 422);
        }

        $cm->update([
            'doc_status_id' => DocStatus::idFor('CANCELLED'),
            'cancelled_reason' => $request->input('cancelled_reason'),
            'updated_by' => $request->user()?->id,
        ]);

        $cm->logAuditAction(
            'cancelled',
            ['doc_status' => 'OPEN'],
            ['doc_status' => 'CANCELLED'],
            ['reason' => $request->input('cancelled_reason')],
        );

        EntityChanged::dispatch(self::ENDPOINT, $cm->id, 'cancelled');

        return response()->json($cm->fresh()->load(self::detailRelations()));
    }

    public function print(int $id, Request $request): Response|JsonResponse
    {
        $cm = CreditMemo::findOrFail($id);
        $status = $cm->doc_status_name;

        if (in_array($status, ['OPEN', 'POSTED', 'PRINTED'], true)) {
            $action = $cm->lastAuditedAt('printed') ? 'reprinted' : 'printed';

            if ($status !== 'PRINTED') {
                $cm->update([
                    'doc_status_id' => DocStatus::idFor('PRINTED'),
                    'updated_by' => $request->user()?->id,
                ]);
                $cm->logAuditAction($action, ['doc_status' => $status], ['doc_status' => 'PRINTED']);
            } else {
                $cm->logAuditAction($action);
            }

            EntityChanged::dispatch(self::ENDPOINT, $cm->id, 'updated');

            return self::pdfResponse(CreditMemoPdfService::generate($cm->fresh()), $cm->id);
        }

        if (app()->environment('local', 'development')) {
            return self::pdfResponse(CreditMemoPdfService::generate($cm), $cm->id);
        }

        return response()->json(['message' => 'This credit memo cannot be printed.'], 422);
    }

    public function auditTrails(int $id): JsonResponse
    {
        $cm = CreditMemo::findOrFail($id);
        $cm->load('creator:id,name,code');

        $columns = ['id', 'user_id', 'action', 'old_values', 'new_values', 'metadata', 'created_at', 'auditable_type', 'auditable_id'];

        $parentEvents = $cm->auditTrails()->with('user:id,name')->get($columns);

        // Line-item audits live on the CreditMemoItem morph. Match surviving lines
        // by auditable_id (an `updated` event only snapshots the changed columns —
        // not the unchanged credit_memo_id — so a JSON lookup alone misses edits),
        // and deleted lines (whose id is gone) by the JSON credit_memo_id that
        // created/deleted snapshots carry.
        $itemIds = $cm->items()->pluck('id');

        $itemEvents = AuditTrail::query()
            ->with('user:id,name')
            ->where('auditable_type', (new CreditMemoItem)->getMorphClass())
            ->where(function ($q) use ($id, $itemIds) {
                $q->whereIn('auditable_id', $itemIds)
                    ->orWhereRaw("(new_values->>'credit_memo_id')::int = ?", [$id])
                    ->orWhereRaw("(old_values->>'credit_memo_id')::int = ?", [$id]);
            })
            ->get($columns);

        $events = $parentEvents->concat($itemEvents)
            ->sortByDesc(fn ($e) => [$e->created_at->getTimestamp(), $e->id])
            ->values();

        return response()->json([
            'creator' => $cm->creator,
            'created_at' => $cm->created_at,
            'updated_at' => $cm->updated_at,
            'events' => $events,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $cm = CreditMemo::findOrFail($id);

        if ($cm->doc_status_name !== 'OPEN') {
            return response()->json(['message' => 'Only OPEN credit memos can be deleted.'], 422);
        }

        $cm->delete();

        EntityChanged::dispatch(self::ENDPOINT, $cm->id, 'deleted');

        return response()->json(null, 204);
    }

    private function headerRules(bool $isUpdate = false): array
    {
        return [
            'cm_date' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'customer_id' => [$isUpdate ? 'sometimes' : 'required', 'exists:customers,id'],
            'doc_type' => [$isUpdate ? 'sometimes' : 'required', 'string', 'in:B.O.,GOOD,LOOSE'],
            // The document source (legacy F2 Doc.Source): the invoice returned
            // against, the pick-up authority collected under, or none.
            'source' => [$isUpdate ? 'sometimes' : 'required', 'string', 'in:si,apus,none'],
            'si_number' => ['nullable', 'integer', 'required_if:source,si', 'exists:sales_invoices,id'],
            'pickup_authority_id' => ['nullable', 'integer', 'required_if:source,apus', 'exists:pickup_authorities,id'],
            'salesman_id' => ['nullable', 'integer', 'exists:salesmen,id'],
            'location' => ['nullable', 'in:STOCKROOM,SELLING AREA,BAD ORDER'],
            'remarks' => ['nullable', 'string', 'max:100'],
            'percent_discount_1' => ['nullable', 'numeric'],
            'percent_discount_2' => ['nullable', 'numeric'],
            'percent_discount_3' => ['nullable', 'numeric'],
            'percent_discount_4' => ['nullable', 'numeric'],
            'percent_discount_5' => ['nullable', 'numeric'],
            'additional_discount' => ['nullable', 'numeric'],
        ];
    }
}
