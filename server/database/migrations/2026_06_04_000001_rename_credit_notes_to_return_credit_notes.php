<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rename the TCN1-sourced `credit_notes` table to `return_credit_notes`.
     *
     * TCN1 (SQL Server RMS) credit notes credit a customer against a sales
     * invoice, referencing either an AR payment (ref_type 'ARP') or a delivery
     * order (ref_type 'TDO') — they are return-credit documents. They are
     * distinct from the high-volume cn-db `ar.credit_note` accounting system,
     * which takes over the `credit_notes` name in a later migration.
     *
     * Renaming forward (rather than editing the original create migration)
     * preserves the existing rows and works on both the live DB and a fresh
     * rebuild.
     */
    public function up(): void
    {
        Schema::rename('credit_notes', 'return_credit_notes');
        $this->reprefix('return_credit_notes', 'credit_notes_', 'return_credit_notes_');
    }

    public function down(): void
    {
        $this->reprefix('return_credit_notes', 'return_credit_notes_', 'credit_notes_');
        Schema::rename('return_credit_notes', 'credit_notes');
    }

    /**
     * Postgres keeps a table's original index / constraint / sequence names
     * when the table is renamed, so they squat on the old prefix and collide
     * when a new table of the old name is created. Re-prefix every such object
     * to match the renamed table.
     */
    private function reprefix(string $table, string $from, string $to): void
    {
        $cut = strlen($from) + 1;

        DB::unprepared(<<<SQL
DO \$do\$
DECLARE r record;
BEGIN
  FOR r IN SELECT relname FROM pg_class
           WHERE relkind = 'S' AND relname LIKE '{$from}%' LOOP
    EXECUTE format('ALTER SEQUENCE %I RENAME TO %I', r.relname, '{$to}' || substr(r.relname, {$cut}));
  END LOOP;
  FOR r IN SELECT c.relname FROM pg_class c JOIN pg_index i ON i.indexrelid = c.oid
           WHERE i.indrelid = '{$table}'::regclass AND c.relname LIKE '{$from}%' LOOP
    EXECUTE format('ALTER INDEX %I RENAME TO %I', r.relname, '{$to}' || substr(r.relname, {$cut}));
  END LOOP;
  FOR r IN SELECT conname FROM pg_constraint
           WHERE conrelid = '{$table}'::regclass AND conname LIKE '{$from}%' LOOP
    EXECUTE format('ALTER TABLE {$table} RENAME CONSTRAINT %I TO %I', r.conname, '{$to}' || substr(r.conname, {$cut}));
  END LOOP;
END
\$do\$;
SQL);
    }
};
