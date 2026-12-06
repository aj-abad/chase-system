<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Health of the `id` key on every public table backed by a sequence.
 *
 * Transaction headers use the legacy doc number as `id` (see the
 * preserve_legacy_keys_as_primary migration), so new documents are numbered by
 * the id sequence. If a table loses its primary key and its sequence falls to
 * or below MAX(id) — e.g. a restore cut off after the data load — new
 * documents silently reuse legacy numbers and every lookup by id can return
 * the legacy row instead.
 */
class DocumentKeyIntegrity
{
    /** @return list<string> */
    public static function sequencedTables(): array
    {
        $tables = DB::select(<<<'SQL'
            SELECT c.relname AS tbl
            FROM pg_class c
            WHERE c.relnamespace = 'public'::regnamespace
              AND c.relkind IN ('r', 'p')
              AND EXISTS (
                  SELECT 1 FROM pg_attribute a
                  WHERE a.attrelid = c.oid AND a.attname = 'id' AND NOT a.attisdropped
              )
            ORDER BY c.relname
        SQL);

        return array_values(array_filter(
            array_map(fn ($row) => $row->tbl, $tables),
            fn (string $table) => self::sequenceFor($table) !== null,
        ));
    }

    public static function sequenceFor(string $table): ?string
    {
        return DB::selectOne('SELECT pg_get_serial_sequence(?, ?) AS seq', [self::qualified($table), 'id'])->seq;
    }

    /**
     * @return array{table: string, has_pk: bool, dup_ids: int, max_id: ?int, next_id: int, healthy: bool}
     */
    public static function inspect(string $table): array
    {
        $seq = self::sequenceFor($table);
        $quoted = self::quote($table);

        $row = DB::selectOne(<<<SQL
            SELECT
                EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid = ?::regclass AND contype = 'p') AS has_pk,
                (SELECT count(*) FROM (SELECT id FROM {$quoted} GROUP BY id HAVING count(*) > 1) d) AS dup_ids,
                (SELECT max(id) FROM {$quoted}) AS max_id,
                (SELECT CASE WHEN is_called THEN last_value + 1 ELSE last_value END FROM {$seq}) AS next_id
        SQL, [self::qualified($table)]);

        $maxId = $row->max_id === null ? null : (int) $row->max_id;
        $nextId = (int) $row->next_id;
        $hasPk = (bool) $row->has_pk;
        $dupIds = (int) $row->dup_ids;

        return [
            'table' => $table,
            'has_pk' => $hasPk,
            'dup_ids' => $dupIds,
            'max_id' => $maxId,
            'next_id' => $nextId,
            'healthy' => $hasPk && $dupIds === 0 && $nextId > ($maxId ?? 0),
        ];
    }

    /** Block writes while a bulk import or sequence repair changes the table's numbering. */
    public static function lockForWrites(string $table): void
    {
        DB::statement('LOCK TABLE '.self::qualified($table).' IN SHARE ROW EXCLUSIVE MODE');
    }

    /** Move a lagging sequence past MAX(id) in the same transaction as its rows. */
    public static function syncSequence(string $table): void
    {
        $sequence = self::sequenceFor($table);
        if ($sequence === null || self::restartValue($table, $sequence) === null) {
            return;
        }

        DB::transaction(function () use ($table, $sequence) {
            self::lockForWrites($table);
            $restartWith = self::restartValue($table, $sequence);
            if ($restartWith !== null) {
                DB::statement("ALTER SEQUENCE {$sequence} RESTART WITH {$restartWith}");
            }
        });
    }

    /** Read the next required value without locking out routine document saves. */
    private static function restartValue(string $table, string $sequence): ?int
    {
        $qualified = self::qualified($table);

        return DB::scalar(<<<SQL
            SELECT max_id + 1
            FROM (SELECT COALESCE(MAX(id), 0) AS max_id FROM {$qualified}) AS ids
            WHERE (SELECT CASE WHEN is_called THEN last_value + 1 ELSE last_value END FROM {$sequence}) <= max_id
        SQL);
    }

    public static function addPrimaryKey(string $table): void
    {
        DB::statement('ALTER TABLE '.self::quote($table).' ADD CONSTRAINT '.self::quote($table.'_pkey').' PRIMARY KEY (id)');
    }

    public static function quote(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }

    private static function qualified(string $table): string
    {
        return 'public.'.self::quote($table);
    }
}
