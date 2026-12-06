<?php

namespace App\Http\Controllers\Lookup;

use App\Http\Controllers\Controller;
use App\Services\CodeGeneratorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

abstract class LookupController extends Controller
{
    abstract protected function model(): string;

    abstract protected function validationRules(bool $isUpdate = false, ?int $id = null): array;

    protected function with(): array
    {
        return [];
    }

    protected function orderBy(): array
    {
        return ['id' => 'asc'];
    }

    /**
     * Columns that can be filtered via ?filter[column]=val1,val2 query params.
     * Override in subclass to whitelist filterable columns.
     */
    protected function filterableColumns(): array
    {
        return [];
    }

    /**
     * Columns matched (case-insensitively, cast to text so numeric codes match)
     * against the ?search= param. Defaults to the common code/name columns that
     * exist on the table; override to tailor per lookup.
     */
    protected function searchColumns(): array
    {
        $table = $this->table();

        return array_values(array_filter(
            ['id', 'code', 'legacy_code', 'name', 'alt_description', 'account_name', 'account_number', 'legacy_item_code', 'legacy_location'],
            fn (string $column) => \Schema::hasColumn($table, $column),
        ));
    }

    /**
     * Base query for index(). Override to scope the default listing, e.g.
     * active-only unless ?show_all=1.
     */
    protected function baseQuery(Request $request): Builder
    {
        return $this->model()::query();
    }

    /**
     * Per-record hook to append computed/display attributes (e.g. relation
     * names) before a row is returned. Applied to both paginated and full lists.
     */
    protected function transformRecord(Model $record): Model
    {
        return $record;
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->baseQuery($request);

        foreach ($this->with() as $relation) {
            $query->with($relation);
        }

        // Apply multi-value column filters: ?filter[column]=val1,val2
        if ($filters = $request->input('filter')) {
            $allowed = $this->filterableColumns();
            foreach ((array) $filters as $column => $values) {
                if (empty($allowed) || in_array($column, $allowed)) {
                    if ($this->hasColumn($column)) {
                        $valuesArray = is_string($values) ? explode(',', $values) : (array) $values;
                        $query->whereIn($column, $valuesArray);
                    }
                }
            }
        }

        // Free-text search: ?search= across the whitelisted columns.
        if (($search = $request->input('search')) !== null && $search !== '') {
            $columns = $this->searchColumns();
            if (! empty($columns)) {
                $query->where(function ($q) use ($columns, $search) {
                    foreach ($columns as $column) {
                        $q->orWhereRaw('CAST("'.$column.'" AS TEXT) ILIKE ?', ['%'.$search.'%']);
                    }
                });
            }
        }

        // Sorting: ?sort_by=&sort_direction= (whitelisted to real columns),
        // falling back to the controller's default order.
        if (! $this->applySort($request, $query)) {
            foreach ($this->orderBy() as $column => $direction) {
                $query->orderBy($column, $direction);
            }
        }

        // Paginate only when the client asks (page/per_page). Otherwise return
        // the full array — the contract dropdown/option consumers rely on.
        if ($request->filled('page') || $request->filled('per_page')) {
            $paginated = $query->paginate((int) $request->input('per_page', 50));
            $paginated->getCollection()->transform(fn (Model $record) => $this->transformRecord($record));

            return response()->json($paginated);
        }

        $records = $query->get()->map(fn (Model $record) => $this->transformRecord($record));

        return response()->json($records);
    }

    public function show(int $id): JsonResponse
    {
        $query = $this->model()::query();

        foreach ($this->with() as $relation) {
            $query->with($relation);
        }

        $record = $query->findOrFail($id);

        return response()->json($this->transformRecord($record));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->validationRules());

        if ($this->hasColumn('created_by')) {
            $validated['created_by'] = $request->user()?->id;
        }

        // The `code` column is never taken from the request on tables that have
        // a series — CodeGeneratorService allocates it under a lock held for the
        // rest of this transaction.
        $record = DB::transaction(fn () => $this->model()::create(
            CodeGeneratorService::fill($this->table(), $validated),
        ));

        return response()->json($record, 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $record = $this->model()::findOrFail($id);

        $validated = $request->validate($this->validationRules(true, $id));

        if ($this->hasColumn('updated_by')) {
            $validated['updated_by'] = $request->user()?->id;
        }

        DB::transaction(fn () => $record->update($this->syncGeneratedCode($record, $validated)));

        return response()->json($record);
    }

    /**
     * Re-issue a generated code when the edit invalidates it. Sequence- and
     * initial-based codes are stable identifiers — other tables store them as
     * plain strings (customers.area_code, for one), so they must never move.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function syncGeneratedCode(Model $record, array $validated): array
    {
        $table = $this->table();
        $column = CodeGeneratorService::column($table);

        if ($column === null) {
            return $validated;
        }

        // MIRROR (customer_types, customer_groups, salesman_groups): the code IS
        // the name legacy stored in both columns, so a rename carries it along.
        if (CodeGeneratorService::followsSource($table)) {
            $source = CodeGeneratorService::sourceColumn($table);

            if ($source !== null && array_key_exists($source, $validated)) {
                $validated[$column] = CodeGeneratorService::generate($table, $validated);
            }

            return $validated;
        }

        // SCOPED (product hierarchy, modules): the number is only unique inside
        // its parent, so moving the row to another parent has to renumber it.
        $scope = CodeGeneratorService::scopeColumn($table);

        if ($scope !== null
            && array_key_exists($scope, $validated)
            && (string) $validated[$scope] !== (string) $record->getAttribute($scope)) {
            $validated[$column] = CodeGeneratorService::generate($table, $validated);
        }

        return $validated;
    }

    public function destroy(int $id): JsonResponse
    {
        $record = $this->model()::findOrFail($id);
        $record->delete();

        return response()->json(null, 204);
    }

    /**
     * Apply ?sort_by=&sort_direction= when sort_by is a real column on the
     * table. Returns true when a sort was applied.
     */
    protected function applySort(Request $request, Builder $query): bool
    {
        $sortBy = $request->input('sort_by');

        if (is_string($sortBy) && $sortBy !== '' && $this->hasColumn($sortBy)) {
            $direction = strtolower((string) $request->input('sort_direction')) === 'desc' ? 'desc' : 'asc';
            $query->orderBy($sortBy, $direction);

            return true;
        }

        return false;
    }

    protected function hasColumn(string $column): bool
    {
        return \Schema::hasColumn($this->table(), $column);
    }

    /** Underlying table name for the controller's model. */
    protected function table(): string
    {
        return $this->model()::query()->getModel()->getTable();
    }
}
