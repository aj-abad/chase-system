<?php

namespace App\Http\Controllers\Lookup;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only index controller for accounting reference/master tables (vendors,
 * chart of accounts, deduction natures, sites, etc.). These back the async
 * pickers on the voucher/credit-note detail pages.
 *
 * Mirrors the search + pagination shape that the client's `useServerSearch`
 * and `useLookup` composables consume: `?search=` does a case-insensitive
 * ilike across `searchColumns()`, and `?per_page=` switches between a paginated
 * `{ data: [...] }` envelope (dropdown search) and a bare array (fetch-all).
 */
abstract class ReferenceLookupController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** Columns matched (ilike) against the `search` query param. */
    abstract protected function searchColumns(): array;

    /** Columns returned to the client (keeps the payload small). */
    abstract protected function selectColumns(): array;

    /** Column used for default ordering. */
    abstract protected function orderColumn(): string;

    public function index(Request $request): JsonResponse
    {
        $query = $this->model()::query()->select($this->selectColumns());

        if (($search = $request->input('search')) !== null && $search !== '') {
            $columns = $this->searchColumns();
            $query->where(function ($q) use ($search, $columns) {
                foreach ($columns as $i => $column) {
                    $i === 0
                        ? $q->where($column, 'ilike', "%{$search}%")
                        : $q->orWhere($column, 'ilike', "%{$search}%");
                }
            });
        }

        // Sorting: ?sort_by=&sort_direction=, whitelisted to selectable columns.
        $sortBy = $request->input('sort_by');
        if (is_string($sortBy) && $sortBy !== '' && in_array($sortBy, $this->selectColumns(), true)) {
            $direction = strtolower((string) $request->input('sort_direction')) === 'desc' ? 'desc' : 'asc';
            $query->orderBy($sortBy, $direction);
        } else {
            $query->orderBy($this->orderColumn());
        }

        if ($request->filled('per_page') || $request->filled('page')) {
            return response()->json($query->paginate((int) $request->input('per_page', 50)));
        }

        return response()->json($query->get());
    }
}
