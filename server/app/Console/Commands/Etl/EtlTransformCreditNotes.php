<?php

namespace App\Console\Commands\Etl;

use App\Models\DocStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Transform cn-db accounts-receivable staging (ar.* schema, loaded by
 * etl:run-credit-notes) into the canonical credit_notes / credit_note_items
 * tables. Idempotent — truncates and rebuilds from staging.
 *
 * Line FKs are remapped via the legacy ar.credit_note.credit_note_id (a unique
 * PK), not the series number, so duplicate series numbers can't misroute lines.
 */
class EtlTransformCreditNotes extends Command
{
    protected $signature = 'etl:transform-credit-notes {--fresh : Accepted for etl:all parity; transform is idempotent}';

    protected $description = 'Transform cn-db AR staging (ar.*) into canonical credit_notes + items';

    public function handle(): int
    {
        ini_set('memory_limit', '-1');
        DB::connection()->disableQueryLog();

        $postedId = DocStatus::idFor('POSTED');
        $cancelledId = DocStatus::idFor('CANCELLED');
        $now = now();

        $this->info('Truncating canonical credit-note tables…');
        DB::statement('TRUNCATE credit_note_items, credit_notes RESTART IDENTITY CASCADE');

        // ── Headers ──
        $this->info('Credit notes…');
        DB::table('ar.credit_note')->orderBy('credit_note_id')->chunk(1000, function ($rows) use ($postedId, $cancelledId, $now) {
            $batch = [];
            foreach ($rows as $r) {
                $cancelled = strtoupper(trim((string) $r->is_cancelled)) === 'YES';
                $batch[] = [
                    'doc_status_id' => $cancelled ? $cancelledId : $postedId,
                    'legacy_cn_id' => $r->credit_note_id,
                    'legacy_doc_no' => $this->t($r->credit_note_no),
                    'credit_date' => $r->credit_date,
                    'doc_date' => $r->credit_date ?: $r->system_date,
                    'customer_code' => $this->t($r->customer_id),
                    'customer_id' => null,
                    'total_amount' => $r->total_amount,
                    'site_code' => $this->t($r->site_code),
                    'principal_code' => $this->t($r->principal_code),
                    'program_code' => $this->t($r->program_code),
                    'prepared_by' => $this->t($r->prepared_by),
                    'title_1' => $this->t($r->title_1),
                    'title_2' => $this->t($r->title_2),
                    'title_3' => $this->t($r->title_3),
                    'title_4' => $this->t($r->title_4),
                    'printed_copy' => $r->printed_copy,
                    'is_draft' => $this->t($r->is_draft),
                    'legacy_lookup_id' => $r->lookup_id,
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
            DB::table('credit_notes')->insert($batch);
        });

        $idByLegacyCnId = DB::table('credit_notes')->pluck('id', 'legacy_cn_id')->all();
        $this->info('  '.count($idByLegacyCnId).' credit notes');

        // ── Items ──
        $this->info('Credit note items…');
        $skipped = 0;
        DB::table('ar.credit_detail')->orderBy('credit_detail_id')->chunk(2000, function ($rows) use ($idByLegacyCnId, $now, &$skipped) {
            $batch = [];
            foreach ($rows as $r) {
                $cnId = $idByLegacyCnId[$r->credit_note_id] ?? null;
                if ($cnId === null) {
                    $skipped++;

                    continue;
                }
                $batch[] = [
                    'credit_note_id' => $cnId,
                    'legacy_detail_id' => $r->credit_detail_id,
                    'sequence_no' => $r->sequence_no,
                    'credit_date' => $r->credit_date,
                    'description' => $this->t($r->description),
                    'amount' => $r->amount,
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
            if ($batch) {
                DB::table('credit_note_items')->insert($batch);
            }
        });
        if ($skipped) {
            $this->warn("  {$skipped} items skipped (no parent credit note)");
        }

        $this->info('Done.');

        return self::SUCCESS;
    }

    private function t($v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = trim((string) $v);

        return $v === '' ? null : $v;
    }
}
