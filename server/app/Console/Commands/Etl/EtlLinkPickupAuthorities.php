<?php

namespace App\Console\Commands\Etl;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Backfill credit_memos.pickup_authority_id from the legacy ref_no linkage.
 *
 * Legacy TCM1/TCMA1 carry no cross-reference column — the link lives in ref_no:
 *   - CM.ref_no = "APUS#<zero-padded PA id>"  (explicit CM → PA)
 *   - PA.ref_no = "<CM id>"                    (PA → CM, higher coverage)
 *
 * Two passes, explicit first. Idempotent: only fills rows still NULL, so it is
 * safe to re-run and is invoked by etl:all after credit-memos + pickup-authorities.
 */
class EtlLinkPickupAuthorities extends Command
{
    protected $signature = 'etl:link-pickup-authorities {--fresh : Accepted for etl:all parity; this backfill is idempotent}';

    protected $description = 'Backfill credit_memos.pickup_authority_id from the legacy PA/CM ref_no linkage';

    public function handle(): int
    {
        // Reset first — pickup_authority ids are regenerated on every
        // etl:pickup-authorities --fresh, leaving stale ids here. All links are
        // ETL-derived (nothing creates them in-app), so it's safe to clear and
        // repopulate from scratch, keeping this command correct after a reload.
        $reset = DB::update('UPDATE credit_memos SET pickup_authority_id = NULL WHERE pickup_authority_id IS NOT NULL');
        $this->info("Reset existing links: {$reset}");

        // Pass 1 — explicit CM → PA via the "APUS#<padded docno>" reference.
        // 0* eats the zero padding; \d+ guards against an all-zero ref.
        $viaApus = DB::update(<<<'SQL'
            UPDATE credit_memos cm
            SET pickup_authority_id = pa.id
            FROM pickup_authorities pa
            WHERE cm.pickup_authority_id IS NULL
              AND cm.ref_no ~ '^APUS#0*\d+$'
              AND pa.id = regexp_replace(cm.ref_no, '^APUS#0*', '')::bigint
        SQL);
        $this->info("Linked via APUS# reference: {$viaApus}");

        // Pass 2 — fill gaps from PA.ref_no → CM.id, but only where a
        // single PA names that credit memo (skip ambiguous many→one cases).
        $viaRefNo = DB::update(<<<'SQL'
            UPDATE credit_memos cm
            SET pickup_authority_id = sub.pa_id
            FROM (
                SELECT pa.ref_no::bigint AS cm_legacy, min(pa.id) AS pa_id
                FROM pickup_authorities pa
                WHERE pa.ref_no ~ '^\d+$'
                GROUP BY pa.ref_no::bigint
                HAVING count(*) = 1
            ) sub
            WHERE cm.pickup_authority_id IS NULL
              AND cm.id = sub.cm_legacy
        SQL);
        $this->info("Linked via PA.ref_no (unambiguous): {$viaRefNo}");

        // Visibility — ambiguous PA→CM groups skipped, and remaining coverage.
        $ambiguous = DB::selectOne(<<<'SQL'
            SELECT count(*) AS n FROM (
                SELECT pa.ref_no::bigint
                FROM pickup_authorities pa
                WHERE pa.ref_no ~ '^\d+$'
                GROUP BY pa.ref_no::bigint
                HAVING count(*) > 1
            ) t
        SQL)->n;
        if ($ambiguous > 0) {
            $this->warn("Skipped {$ambiguous} ambiguous CM doc number(s) named by multiple pickup authorities.");
        }

        $linked = DB::table('credit_memos')->whereNotNull('pickup_authority_id')->count();
        $unlinked = DB::table('credit_memos')->whereNull('pickup_authority_id')->count();
        $this->info("Total credit memos linked: {$linked} | still unlinked: {$unlinked}");

        return self::SUCCESS;
    }
}
