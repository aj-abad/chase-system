<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vendor ↔ supplier self-service crosswalk. AP vouchers are vendor-keyed; the
 * item-supply side is supplier-keyed and the two masters have no migrated link.
 * This lets a user map each vendor to its supplier so supplier-side AP views
 * (and later, voucher↔receiving reconciliation) become possible.
 */
class VendorController extends Controller
{
    /**
     * GET /api/vendor-links — every vendor with its linked supplier and, for
     * the unlinked, an unambiguous exact-name suggestion. Filterable by search
     * and link status (linked|unlinked|all).
     */
    public function links(Request $request): JsonResponse
    {
        $status = $request->input('status', 'all');

        $vendors = Vendor::query()
            ->with('supplier:id,name,code')
            ->when($request->input('search'), function ($q, $search) {
                $q->where(fn ($w) => $w->where('name', 'ilike', "%{$search}%")
                    ->orWhere('vendor_code', 'ilike', "%{$search}%"));
            })
            ->when($status === 'linked', fn ($q) => $q->whereNotNull('supplier_id'))
            ->when($status === 'unlinked', fn ($q) => $q->whereNull('supplier_id'))
            ->orderBy('name')
            ->get(['id', 'vendor_code', 'name', 'supplier_id']);

        // Unambiguous exact-name suggestions for the unlinked rows.
        $byName = $this->suppliersByLowerName();
        $vendors->each(function ($v) use ($byName) {
            $match = $v->supplier_id ? [] : ($byName[$this->norm($v->name)] ?? []);
            $v->suggested_supplier = count($match) === 1
                ? ['id' => $match[0]->id, 'name' => $match[0]->name]
                : null;
        });

        return response()->json([
            'data' => $vendors,
            'counts' => [
                'total' => Vendor::count(),
                'linked' => Vendor::whereNotNull('supplier_id')->count(),
                'suggested' => $vendors->whereNull('supplier_id')->whereNotNull('suggested_supplier')->count(),
            ],
        ]);
    }

    /**
     * PUT /api/vendors/{vendor}/supplier — set or clear (supplier_id: null) the
     * crosswalk for one vendor.
     */
    public function setSupplier(Request $request, Vendor $vendor): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
        ]);

        $vendor->update(['supplier_id' => $validated['supplier_id'] ?? null]);

        return response()->json($vendor->fresh()->load('supplier:id,name,code'));
    }

    /**
     * POST /api/vendors/auto-link — link every still-unlinked vendor whose name
     * exactly matches exactly one supplier. Ambiguous (multi-match) names are
     * skipped for a human to resolve.
     */
    public function autoLink(): JsonResponse
    {
        $byName = $this->suppliersByLowerName();
        $linked = 0;
        $ambiguous = 0;

        Vendor::whereNull('supplier_id')->get(['id', 'name'])->each(function ($v) use ($byName, &$linked, &$ambiguous) {
            $match = $byName[$this->norm($v->name)] ?? [];
            if (count($match) === 1) {
                Vendor::whereKey($v->id)->update(['supplier_id' => $match[0]->id]);
                $linked++;
            } elseif (count($match) > 1) {
                $ambiguous++;
            }
        });

        return response()->json(['linked' => $linked, 'ambiguous' => $ambiguous]);
    }

    /** @return array<string, array<int, object>> lower(name) => [suppliers] */
    private function suppliersByLowerName(): array
    {
        $map = [];
        foreach (Supplier::get(['id', 'name']) as $s) {
            $map[$this->norm($s->name)][] = $s;
        }

        return $map;
    }

    private function norm(?string $name): string
    {
        return mb_strtolower(trim((string) $name));
    }
}
