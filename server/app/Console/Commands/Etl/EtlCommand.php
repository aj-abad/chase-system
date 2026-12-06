<?php

namespace App\Console\Commands\Etl;

use App\Models\Branch;
use App\Models\CustomerGroup;
use App\Models\DiscountTag;
use App\Models\DocStatus;
use App\Models\MovementType;
use App\Models\PayStatus;
use App\Models\Route;
use App\Models\Salesman;
use App\Models\Supplier;
use App\Models\TeamLeader;
use App\Models\User;
use App\Services\DocumentKeyIntegrity;
use App\Support\LegacyDate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

abstract class EtlCommand extends Command
{
    abstract protected function legacyTable(): string;

    abstract protected function model(): string;

    abstract protected function transformRow(object $row): array;

    protected string $legacyConnection = 'legacy';

    protected int $chunkSize = 50000;

    protected array $userMap = [];

    /**
     * Runs before handle() for ALL subcommands — even those that
     * override handle() without calling parent::handle().
     */
    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        parent::initialize($input, $output);

        // CLI processes: remove PHP memory ceiling so large chunks and
        // buildMap() calls aren't artificially constrained.
        ini_set('memory_limit', '-1');
    }

    public function handle(): int
    {
        $this->loadUserMap();
        $this->loadSupplierMap();
        $this->loadSalesmanMap();
        $this->loadBranchMap();
        $this->loadRouteMap();
        $this->loadCustomerGroupMap();

        $modelClass = $this->model();
        $table = (new $modelClass)->getTable();

        if ($this->option('fresh')) {
            // Use DELETE instead of TRUNCATE to avoid AccessExclusiveLock
            // deadlocks when multiple ETL processes run concurrently.
            // session_replication_role = replica skips FK trigger checks.
            DB::statement("SET session_replication_role = 'replica'");
            DB::table($table)->delete();
            DB::statement("ALTER SEQUENCE IF EXISTS {$table}_id_seq RESTART WITH 1");
            $this->info("Cleared {$table}");
        }

        $query = $this->legacyQuery();
        $total = $query->count();

        if ($total === 0) {
            $this->info('No rows to migrate from '.$this->legacyTable());

            return self::SUCCESS;
        }

        // Prevent Laravel from accumulating query strings in memory
        DB::connection($this->legacyConnection)->disableQueryLog();
        DB::disableQueryLog();

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        // Performance: drop indexes and set UNLOGGED before bulk load
        $savedIndexes = $this->dropIndexes($table);
        $this->setTableLogging($table, false);

        DB::beginTransaction();

        try {
            DocumentKeyIntegrity::lockForWrites($table);
            $orderCol = $this->legacyOrderColumn();
            $this->legacyChunk($this->legacyTable(), $orderCol, $this->chunkSize, function ($rows) use ($modelClass, $bar) {
                $batch = [];
                foreach ($rows as $row) {
                    $transformed = $this->transformRow($row);
                    if (! empty($transformed)) {
                        $batch[] = $transformed;
                    }
                }
                $this->copyBatch($modelClass, $batch);
                $bar->advance(count($batch));
            });

            DocumentKeyIntegrity::syncSequence($table);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->setTableLogging($table, true);
            $this->restoreIndexes($savedIndexes);
            throw $e;
        }

        // Restore: set LOGGED and recreate indexes
        $this->setTableLogging($table, true);
        $this->restoreIndexes($savedIndexes);

        $bar->finish();
        $this->newLine();

        $this->afterImport();

        $this->reportLookupMisses();

        $this->info('Done. '.$modelClass::count().' rows in '.$table);

        return self::SUCCESS;
    }

    /**
     * Hook called after the main ETL import loop completes.
     * Override in subclasses to perform additional imports (e.g. archive tables).
     */
    protected function afterImport(): void
    {
        // No-op by default
    }

    protected function legacyQuery()
    {
        return DB::connection($this->legacyConnection)->table($this->legacyTable());
    }

    /**
     * Chunk through a legacy table using WHERE-based pagination (SELECT TOP N ... WHERE col > ?).
     * SQL Server 2008 does not support OFFSET...FETCH, so Laravel's built-in chunk() fails.
     *
     * Uses parameterized queries to preserve raw column values (including char padding)
     * so that the > comparison works correctly with SQL Server's trailing-space semantics.
     *
     * $select narrows the column list (default every column); the order columns
     * must be among them. $orderBy can be a single column string or an array of
     * columns for composite key pagination. Detail tables where RECNO is a per-document line number
     * (not globally unique) MUST use composite ordering, e.g. ['DOCNO', 'RECNO'],
     * to avoid silently skipping rows.
     */
    protected function legacyChunk(string $table, string|array $orderBy, int $chunkSize, callable $callback, string $select = '*'): void
    {
        $columns = is_array($orderBy) ? $orderBy : [$orderBy];
        $lastValues = null;

        while (true) {
            $sql = "SELECT TOP {$chunkSize} {$select} FROM [{$table}]";
            $bindings = [];

            if ($lastValues !== null) {
                // Build composite WHERE clause:
                // Single column: WHERE [A] > ?
                // Two columns:   WHERE [A] > ? OR ([A] = ? AND [B] > ?)
                // Three columns: WHERE [A] > ? OR ([A] = ? AND [B] > ?) OR ([A] = ? AND [B] = ? AND [C] > ?)
                $conditions = [];
                for ($i = 0; $i < count($columns); $i++) {
                    $parts = [];
                    for ($j = 0; $j < $i; $j++) {
                        $parts[] = "[{$columns[$j]}] = ?";
                        $bindings[] = $lastValues[$j];
                    }
                    $parts[] = "[{$columns[$i]}] > ?";
                    $bindings[] = $lastValues[$i];
                    $conditions[] = '('.implode(' AND ', $parts).')';
                }
                $sql .= ' WHERE '.implode(' OR ', $conditions);
            }

            $orderClauses = array_map(fn ($col) => "[{$col}] ASC", $columns);
            $sql .= ' ORDER BY '.implode(', ', $orderClauses);

            $rows = DB::connection($this->legacyConnection)->select($sql, $bindings);

            if (empty($rows)) {
                break;
            }

            $rows = collect($rows);
            $callback($rows);

            // Preserve the raw values (including char padding) for correct SQL Server comparison
            $last = $rows->last();
            $lastValues = array_map(fn ($col) => $last->{$col}, $columns);
            $done = $rows->count() < $chunkSize;

            // Free the chunk's memory before the next iteration.
            // Without this, PHP's GC may not reclaim Collection/stdClass
            // memory fast enough, causing OOM on large tables.
            unset($rows, $last);
            gc_collect_cycles();

            if ($done) {
                break;
            }
        }
    }

    protected function legacyOrderColumn(): string|array
    {
        return 'CODE';
    }

    /**
     * Which lookup maps have been loaded. The resolvers load their own map on
     * first use: a command that overrides handle() (most transaction ETLs do)
     * used to skip the base handle()'s load calls and silently resolve every
     * code against an empty array — which is how sales_invoices.salesman_id,
     * sales_invoice_items.supplier_id and friends were migrated as NULL.
     *
     * @var array<string, bool>
     */
    protected array $loaded = [];

    protected function ensureLoaded(string $map, string $loader): void
    {
        if (empty($this->loaded[$map])) {
            $this->{$loader}();
        }
    }

    protected function loadUserMap(): void
    {
        $this->userMap = User::whereNotNull('code')
            ->pluck('id', 'code')
            ->toArray();
        $this->loaded['userMap'] = true;
    }

    protected function resolveUserId(?string $legacyCode): ?int
    {
        if ($legacyCode === null) {
            return null;
        }

        $code = trim($legacyCode);

        $this->ensureLoaded('userMap', 'loadUserMap');

        return $code === '' ? null : ($this->userMap[$code] ?? null);
    }

    // ── Supplier map ────────────────────────────────────────────

    protected array $supplierMap = [];

    protected function loadSupplierMap(): void
    {
        $this->supplierMap = Supplier::whereNotNull('code')
            ->pluck('id', 'code')
            ->toArray();
        $this->loaded['supplierMap'] = true;
    }

    protected function resolveSupplierId(?string $legacyCode): ?int
    {
        if ($legacyCode === null) {
            return null;
        }

        $code = trim($legacyCode);

        $this->ensureLoaded('supplierMap', 'loadSupplierMap');

        return $code === '' ? null : ($this->supplierMap[$code] ?? null);
    }

    /**
     * The party on a stock transfer's "branch" field. Legacy's BRANCH table is
     * the supplier list under two code schemes — V37, and the older bare
     * number for the same supplier (121 = V121 GOLDEN NUTRITIOUS) — plus the
     * company's "00 WAREHOUSE". Returns ['supplier_id' => ?, 'branch_id' => ?]
     * with the supplier resolved first (as-is, then V-prefixed) and the branch
     * kept for what is not a supplier. Needs both maps loaded.
     */
    protected function resolveTransferParty(?string $legacyCode): array
    {
        $code = trim((string) $legacyCode);
        if ($code === '') {
            return ['supplier_id' => null, 'branch_id' => null];
        }

        $this->ensureLoaded('supplierMap', 'loadSupplierMap');
        $this->ensureLoaded('branchMap', 'loadBranchMap');

        $supplierId = $this->supplierMap[$code] ?? $this->supplierMap['V'.$code] ?? null;

        return [
            'supplier_id' => $supplierId,
            'branch_id' => $supplierId ? null : ($this->branchMap[$code] ?? null),
        ];
    }

    // ── Salesman map ─────────────────────────────────────────

    protected array $salesmanMap = [];

    protected function loadSalesmanMap(): void
    {
        $this->salesmanMap = Salesman::whereNotNull('code')
            ->pluck('id', 'code')
            ->toArray();
        $this->loaded['salesmanMap'] = true;
    }

    protected function resolveSalesmanId(?string $legacyCode): ?int
    {
        if ($legacyCode === null) {
            return null;
        }

        $code = trim($legacyCode);

        $this->ensureLoaded('salesmanMap', 'loadSalesmanMap');

        return $code === '' ? null : ($this->salesmanMap[$code] ?? null);
    }

    /**
     * Normalize a person name into a sort-tokenized key.
     * "MITRA, RICHARD" and "RICHARD MITRA" both map to "MITRA RICHARD".
     */
    protected function normalizePersonName(?string $name): string
    {
        if ($name === null) {
            return '';
        }
        $stripped = preg_replace('/[^A-Z0-9 ]+/', ' ', strtoupper($name)) ?? '';
        $tokens = array_filter(preg_split('/\s+/', $stripped) ?: [], fn ($t) => $t !== '');
        sort($tokens);

        return implode(' ', $tokens);
    }

    // ── Branch map ───────────────────────────────────────────

    protected array $branchMap = [];

    protected function loadBranchMap(): void
    {
        $this->branchMap = Branch::whereNotNull('code')
            ->pluck('id', 'code')
            ->toArray();
        $this->loaded['branchMap'] = true;
    }

    protected function resolveBranchId(?string $legacyCode): ?int
    {
        if ($legacyCode === null) {
            return null;
        }

        $code = trim($legacyCode);

        $this->ensureLoaded('branchMap', 'loadBranchMap');

        return $code === '' ? null : ($this->branchMap[$code] ?? null);
    }

    // ── Route map (keyed by name AND code — legacy data is mixed) ──

    protected array $routeMap = [];

    protected function loadRouteMap(): void
    {
        $this->routeMap = [];
        foreach (Route::all(['id', 'name', 'code']) as $route) {
            if ($route->name !== null && $route->name !== '') {
                $this->routeMap[$route->name] = $route->id;
            }
            if ($route->code !== null && $route->code !== '') {
                $this->routeMap[$route->code] = $route->id;
            }
        }
        $this->loaded['routeMap'] = true;
    }

    protected function resolveRouteId(?string $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $key = trim($value);

        $this->ensureLoaded('routeMap', 'loadRouteMap');

        return $key === '' ? null : ($this->routeMap[$key] ?? null);
    }

    // ── Customer group map ───────────────────────────────────

    protected array $customerGroupMap = [];

    protected function loadCustomerGroupMap(): void
    {
        $this->customerGroupMap = CustomerGroup::whereNotNull('code')
            ->pluck('id', 'code')
            ->toArray();
        $this->loaded['customerGroupMap'] = true;
    }

    protected function resolveCustomerGroupId(?string $legacyCode): ?int
    {
        if ($legacyCode === null) {
            return null;
        }

        $code = trim($legacyCode);

        $this->ensureLoaded('customerGroupMap', 'loadCustomerGroupMap');

        return $code === '' ? null : ($this->customerGroupMap[$code] ?? null);
    }

    // ── Team leader map (derived lookup, keyed by code) ──

    protected array $teamLeaderMap = [];          // code → id

    protected array $teamLeaderNameByCode = [];   // code → canonical name

    protected function loadTeamLeaderMap(): void
    {
        $this->teamLeaderMap = [];
        $this->teamLeaderNameByCode = [];
        foreach (TeamLeader::all(['id', 'name', 'code']) as $tl) {
            if ($tl->code !== null && $tl->code !== '') {
                $this->teamLeaderMap[$tl->code] = $tl->id;
                $this->teamLeaderNameByCode[$tl->code] = $tl->name;
            }
        }
    }

    protected function resolveTeamLeadId(?string $legacyCode): ?int
    {
        if ($legacyCode === null) {
            return null;
        }

        $code = trim($legacyCode);

        return $code === '' ? null : ($this->teamLeaderMap[$code] ?? null);
    }

    protected function resolveTeamLeadName(?string $legacyCode): ?string
    {
        if ($legacyCode === null) {
            return null;
        }

        $code = trim($legacyCode);

        return $code === '' ? null : ($this->teamLeaderNameByCode[$code] ?? null);
    }

    /**
     * Read distinct (TLEADCODE, TLEADNAME) from legacy WRR1 — the authoritative
     * source of team-lead codes+names — and upsert each code into team_leaders
     * (keyed by code). Canonical name = most frequent non-blank name per
     * code. Idempotent: only inserts codes not already present. Refreshes the
     * in-process maps afterward so resolveTeamLead*() can be used immediately.
     */
    protected function upsertTeamLeadersFromLegacy(): void
    {
        $this->info('Upserting team leaders from WRR1.TLEADCODE/TLEADNAME...');

        $rows = DB::connection($this->legacyConnection)->select(
            'SELECT TLEADCODE, TLEADNAME, COUNT(*) AS C FROM WRR1 '
            .'WHERE TLEADCODE IS NOT NULL AND LEN(LTRIM(RTRIM(TLEADCODE))) > 0 '
            .'GROUP BY TLEADCODE, TLEADNAME'
        );

        // Pick the most frequent non-blank name per code; track every code so
        // a code with only blank names still gets a row (name falls back to code).
        $bestName = [];
        $bestCount = [];
        $allCodes = [];
        foreach ($rows as $row) {
            $code = trim((string) $row->TLEADCODE);
            if ($code === '') {
                continue;
            }
            $allCodes[$code] = true;

            $name = trim((string) ($row->TLEADNAME ?? ''));
            if ($name === '') {
                continue;
            }
            $count = (int) $row->C;
            if (! isset($bestCount[$code]) || $count > $bestCount[$code]) {
                $bestName[$code] = $name;
                $bestCount[$code] = $count;
            }
        }

        $existing = array_flip(
            TeamLeader::whereNotNull('code')->pluck('code')->all()
        );

        $now = now()->toDateTimeString();
        $insertRows = [];
        foreach (array_keys($allCodes) as $code) {
            if (isset($existing[$code])) {
                continue;
            }
            $insertRows[] = [
                'code' => mb_substr($code, 0, 50),
                'name' => mb_substr($bestName[$code] ?? $code, 0, 50),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // insertOrIgnore (ON CONFLICT DO NOTHING) tolerates the race where a
        // concurrent ETL process inserts the same code first — etl:all
        // --parallel runs warehouse-manifests and dispatch-clearings in the
        // same phase, and both call this method. The $existing pre-filter above
        // stays as an optimization for the common single-process path.
        foreach (array_chunk($insertRows, 1000) as $chunk) {
            TeamLeader::insertOrIgnore($chunk);
        }

        $this->loadTeamLeaderMap();

        $this->info('Team leaders upserted: '.count($this->teamLeaderMap).' (added '.count($insertRows).').');
    }

    /**
     * Resolve a legacy DOCSTAT string (e.g. 'POSTED', 'OPEN ', null) to its
     * doc_statuses.id. Trims whitespace, treats blanks as null.
     *
     * Backed by the in-process cache on App\Models\DocStatus, so the first
     * call hits the DB once and subsequent calls are O(1).
     */
    /** Unresolved lookup values seen this run, keyed by legacy column name. */
    private array $lookupMisses = [];

    protected function resolveDocStatusId(?string $name): ?int
    {
        return DocStatus::idFor($name);
    }

    /**
     * Resolve a legacy PAYSTAT string (e.g. 'UNPAID', 'PAID', 'UNCLAIMED',
     * 'CLAIMED', null) to its pay_statuses.id. Same shape as resolveDocStatusId.
     */
    protected function resolvePayStatusId(?string $name): ?int
    {
        return PayStatus::idFor($name);
    }

    /**
     * Resolve a legacy TRTYPE code (e.g. '206', '207', '310', null) from
     * ITMHIST to its movement_types.id.
     */
    protected function resolveMovementTypeId(?string $code): ?int
    {
        return $this->countLookupMiss('TRTYPE', $code, MovementType::idFor($code));
    }

    /**
     * Resolve a legacy DISCTAG value (e.g. '0', '1', '2', null) to its
     * discount_tags.id.
     */
    protected function resolveDiscountTagId(?string $code): ?int
    {
        return $this->countLookupMiss('DISCTAG', $code, DiscountTag::idFor($code));
    }

    /**
     * Track lookup resolutions that came back null for a non-blank legacy value.
     *
     * The lookup models resolve by code and return null *silently* on a miss, so
     * a renamed or missing lookup row would otherwise write NULL across millions
     * of FK columns with nothing in the output to show for it. Counting the
     * misses turns that failure mode into a visible warning.
     */
    private function countLookupMiss(string $lookup, ?string $value, ?int $resolved): ?int
    {
        if ($resolved === null && $value !== null && trim($value) !== '') {
            $this->lookupMisses[$lookup] = ($this->lookupMisses[$lookup] ?? 0) + 1;
        }

        return $resolved;
    }

    /**
     * Warn about unresolved lookup values accumulated during an import.
     * Called at the end of both ETL paths (handle() and migrateTable()).
     */
    protected function reportLookupMisses(): void
    {
        foreach ($this->lookupMisses as $lookup => $count) {
            $this->warn("{$count} rows had an unresolved {$lookup} value and were written as NULL — check the lookup table.");
        }

        $this->lookupMisses = [];
    }

    /**
     * Normalize a legacy varchar boolean-tag value to a true PHP boolean.
     *
     * Legacy stored these as varchar with values: '0', '1', '', null, and
     * occasional cruft like '65'. After Phase 1.8 the columns are actual
     * `boolean NULL` so writes must produce boolean (or null) not strings.
     *
     * Mapping:
     *   null  → null   (preserve "not yet set")
     *   '1', '65', anything truthy non-zero → true
     *   '0', '', anything else falsy        → false
     */
    protected function normalizeTagBool($value): ?bool
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);

        if ($str === '') {
            return false;
        }

        // '0' is falsy in PHP; everything else (including '1', '65') is truthy.
        return (bool) $str && $str !== '0';
    }

    /**
     * Build a large key→value map from a model without exceeding memory.
     * Uses chunked queries instead of a single pluck().
     */
    protected function buildMap(string $modelClass, string $valueColumn, string $keyColumn, ?callable $filter = null): array
    {
        $map = [];
        $query = $modelClass::query()->select([$valueColumn, $keyColumn]);
        if ($filter) {
            $filter($query);
        }
        $query->chunk(50000, function ($rows) use (&$map, $valueColumn, $keyColumn) {
            foreach ($rows as $row) {
                $map[$row->{$keyColumn}] = $row->{$valueColumn};
            }
        });

        return $map;
    }

    // ──────────────────────────────────────────────
    // Bulk Insert via PostgreSQL COPY
    // ──────────────────────────────────────────────

    /**
     * Bulk insert using PostgreSQL COPY FROM STDIN.
     * 5-10x faster than INSERT and bypasses the 65535 parameter limit.
     */
    protected function copyBatch(string $modelClass, array $batch): void
    {
        if (empty($batch)) {
            return;
        }

        $table = (new $modelClass)->getTable();
        $columns = array_keys($batch[0]);

        $lines = [];
        foreach ($batch as $row) {
            $fields = [];
            foreach ($row as $value) {
                if ($value === null) {
                    $fields[] = '\N';
                } elseif (is_bool($value)) {
                    $fields[] = $value ? 't' : 'f';
                } elseif (is_float($value)) {
                    // pdo_dblib returns legacy SQL Server FLOAT/REAL/MONEY
                    // columns as PHP floats. Integral floats (e.g. 12345.0)
                    // must be int-cast so COPY accepts them for integer target
                    // columns ("invalid input syntax for type integer: 0.0").
                    // Fractional floats (e.g. 904.06) MUST keep their decimals —
                    // int-casting them silently truncated every migrated amount.
                    // %.6f rounds away IEEE-754 artifacts (904.0599999 -> 904.06)
                    // and covers every decimal column scale in the schema (max 4),
                    // then trailing zeros/point are trimmed.
                    $fields[] = ($value == floor($value))
                        ? (string) (int) $value
                        : rtrim(rtrim(sprintf('%.6f', $value), '0'), '.');
                } elseif (is_string($value) && preg_match('/^-?\d+\.0+$/', $value)) {
                    // Whole-number floats that arrive as strings ("0.0",
                    // "12345.0") — same integer-target-column concern as above.
                    $fields[] = (string) (int) ((float) $value);
                } else {
                    // Escape for COPY text format. Backslash MUST be escaped
                    // first — escaping it last would double-escape the
                    // backslashes introduced by the tab/newline replacements.
                    $fields[] = str_replace(
                        ['\\', "\t", "\n", "\r"],
                        ['\\\\', '\\t', '\\n', '\\r'],
                        (string) $value
                    );
                }
            }
            $lines[] = implode("\t", $fields);
        }

        $columnList = implode(',', $columns);

        DB::connection()->getPdo()->copyFromArray(
            $table,
            $lines,
            "\t",
            null,       // use default null marker (\N)
            $columnList
        );

        // Free the COPY payload immediately — for wide tables like
        // scan_invoice_outstandings (40+ columns) this can be significant.
        unset($lines);
    }

    /**
     * Fallback INSERT for cases where COPY is not suitable.
     */
    protected function insertBatch(string $modelClass, array $batch): void
    {
        if (empty($batch)) {
            return;
        }

        $cols = count($batch[0]);
        $maxRows = $cols > 0 ? intdiv(65535, $cols) : count($batch);

        foreach (array_chunk($batch, $maxRows) as $slice) {
            $modelClass::insert($slice);
        }
    }

    // ──────────────────────────────────────────────
    // Table Migration (multi-table ETLs)
    // ──────────────────────────────────────────────

    protected function migrateTable(string $legacyTable, string $modelClass, string|array $orderBy, int $chunkSize, callable $transform): void
    {
        $query = DB::connection($this->legacyConnection)->table($legacyTable);
        $total = $query->count();

        if ($total === 0) {
            $this->info("No rows to migrate from {$legacyTable}");

            return;
        }

        $table = (new $modelClass)->getTable();

        // Prevent Laravel from accumulating query strings in memory
        DB::connection($this->legacyConnection)->disableQueryLog();
        DB::disableQueryLog();

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        // Performance: drop indexes and set UNLOGGED before bulk load
        $savedIndexes = $this->dropIndexes($table);
        $this->setTableLogging($table, false);

        DB::beginTransaction();

        try {
            DocumentKeyIntegrity::lockForWrites($table);
            $this->legacyChunk($legacyTable, $orderBy, $chunkSize, function ($rows) use ($modelClass, $bar, $transform) {
                $batch = [];
                foreach ($rows as $row) {
                    $record = $transform($row);
                    if ($record !== null) {
                        $batch[] = $record;
                    }
                }
                if (! empty($batch)) {
                    $this->copyBatch($modelClass, $batch);
                }
                $bar->advance(count($rows));
            });

            DocumentKeyIntegrity::syncSequence($table);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->setTableLogging($table, true);
            $this->restoreIndexes($savedIndexes);
            throw $e;
        }

        // Restore: set LOGGED and recreate indexes
        $this->setTableLogging($table, true);
        $this->restoreIndexes($savedIndexes);

        $bar->finish();
        $this->newLine();
        $this->reportLookupMisses();

        $this->info('Done. '.$modelClass::count().' rows in '.$table);
    }

    // ──────────────────────────────────────────────
    // Performance Helpers
    // ──────────────────────────────────────────────

    /**
     * Set a table to UNLOGGED (skip WAL writes) or back to LOGGED.
     * UNLOGGED is ~2x faster for bulk inserts but data is lost on crash.
     * Temporarily disables FK constraints to allow the mode change
     * even when other tables reference this one.
     */
    protected function setTableLogging(string $table, bool $logged): void
    {
        $mode = $logged ? 'LOGGED' : 'UNLOGGED';

        try {
            // session_replication_role = replica is already set by --fresh truncation.
            // For non-fresh runs, set it here too so ALTER TABLE can proceed
            // without FK-related lock contention.
            DB::statement("SET session_replication_role = 'replica'");
            DB::statement("ALTER TABLE \"{$table}\" SET {$mode}");
        } catch (\Throwable $e) {
            // Not fatal — just means we lose the WAL optimization
        }
    }

    /**
     * Drop non-primary-key, non-unique-constraint indexes on a table
     * and return their CREATE INDEX statements for later restoration.
     *
     * Unique constraints (which back unique indexes) cannot be dropped
     * via DROP INDEX — they must stay to preserve data integrity.
     * Foreign key indexes are also kept since they're small and needed.
     */
    protected function dropIndexes(string $table): array
    {
        // Get non-unique, non-PK indexes only
        $indexes = DB::select("
            SELECT i.indexname, i.indexdef
            FROM pg_indexes i
            JOIN pg_class c ON c.relname = i.indexname
            JOIN pg_index ix ON ix.indexrelid = c.oid
            WHERE i.tablename = ?
              AND i.indexname NOT LIKE '%_pkey'
              AND ix.indisunique = false
        ", [$table]);

        $saved = [];
        foreach ($indexes as $idx) {
            $saved[] = $idx->indexdef;
            DB::statement("DROP INDEX IF EXISTS \"{$idx->indexname}\"");
        }

        return $saved;
    }

    /**
     * Recreate previously dropped indexes.
     */
    protected function restoreIndexes(array $statements): void
    {
        foreach ($statements as $sql) {
            try {
                DB::statement($sql);
            } catch (\Throwable $e) {
                $this->warn("Index restore failed: {$e->getMessage()}");
            }
        }
    }

    // ──────────────────────────────────────────────
    // Housekeeping
    // ──────────────────────────────────────────────

    protected function truncateModels(array $modelClasses): void
    {
        // Use DELETE instead of TRUNCATE to avoid AccessExclusiveLock
        // deadlocks when multiple ETL processes run concurrently.
        DB::statement("SET session_replication_role = 'replica'");
        foreach ($modelClasses as $modelClass) {
            $table = (new $modelClass)->getTable();
            DB::table($table)->delete();
            DB::statement("ALTER SEQUENCE IF EXISTS {$table}_id_seq RESTART WITH 1");
        }
        $tables = collect($modelClasses)->map(fn ($m) => (new $m)->getTable())->join(', ');
        $this->info("Cleared {$tables}");
    }

    /**
     * Trim a legacy string and return null if empty.
     *
     * The legacy connection uses charset=CP1252 so FreeTDS returns raw
     * bytes without conversion (avoiding error 2403 on undefined bytes).
     * We convert to UTF-8 here in PHP where invalid bytes are gracefully
     * substituted, then strip C1 control characters and trim whitespace.
     *
     * Some legacy rows already contain raw UTF-8 bytes despite the CP1252
     * charset (e.g. text pasted through a UTF-8-aware tool at data-entry
     * time). Blindly reinterpreting those bytes as CP1252 turns one
     * multi-byte UTF-8 character into two mojibake characters (e.g. "Ñ"
     * 0xC3 0x91 -> "Ã" + "'"), silently inflating the string's character
     * count and overflowing downstream varchar columns. Skip the CP1252
     * conversion when the bytes already decode as valid UTF-8.
     */
    protected function trimOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = (string) $value;

        // Convert from CP1252 (legacy server encoding) to UTF-8.
        // mb_convert_encoding gracefully substitutes any undefined bytes
        // instead of throwing like FreeTDS does with charset=UTF-8.
        $str = mb_check_encoding($str, 'UTF-8')
            ? $str
            : mb_convert_encoding($str, 'UTF-8', 'Windows-1252');

        // Strip C1 control characters (U+0080–U+009F) that may appear
        // from undefined bytes in the legacy char fields
        $str = preg_replace('/[\x{0080}-\x{009F}]/u', '', $str);

        $trimmed = trim($str);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * trimOrNull() for legacy customer codes (CUSTOMER.CODE and every
     * CUSTCODE / CUSTVC.CODE reference to it), keeping codes unique.
     *
     * Legacy codes C20267–C20286 end in two bytes (0x81 0x81) that are
     * undefined in CP1252, so trimOrNull() strips them and they read as
     * "C20267"… — but the legacy app has since reissued those plain codes to
     * other customers. A code carrying undefined CP1252 bytes therefore maps
     * to its stripped form plus "-X" (C20267 + 0x81 0x81 → "C20267-X"). Must
     * be used on both sides of every customer-code lookup.
     *
     * FreeTDS (charset=CP1252) hands the bytes over raw, but pdo_sqlsrv
     * returns UTF-8 with them already decoded to U+0081…, so both forms count.
     */
    protected function legacyCustomerCode(mixed $value): ?string
    {
        $code = $this->trimOrNull($value);

        if ($code === null) {
            return null;
        }

        $raw = (string) $value;
        $hasUndefinedBytes = mb_check_encoding($raw, 'UTF-8')
            ? preg_match('/[\x{0081}\x{008D}\x{008F}\x{0090}\x{009D}]/u', $raw) === 1
            : strpbrk($raw, "\x81\x8D\x8F\x90\x9D") !== false;

        return $hasUndefinedBytes ? $code.'-X' : $code;
    }

    protected function nullIfZero(mixed $value): mixed
    {
        if ($value === null || $value === 0 || $value === 0.0) {
            return null;
        }

        return $value;
    }

    protected function legacyDate(?int $dateInt): ?string
    {
        return LegacyDate::toDate($dateInt)?->toDateString();
    }

    protected function legacyDateTime(?int $dateInt, ?int $timeInt = null): ?string
    {
        return LegacyDate::toDateTime($dateInt, $timeInt)?->toDateTimeString();
    }
}
