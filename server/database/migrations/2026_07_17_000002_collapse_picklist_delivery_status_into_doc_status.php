<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Collapse the picklist delivery-status axis into doc_status.
 *
 * The legacy system tracked two status axes; ETL carried DOCSTAT into
 * `doc_status_id` (uniformly POSTED for committed picklists) and the real scan
 * pipeline — SCANNING → PRINTED → RELEASED — into `delivery_status_id`, which
 * no application code reads. The scan picker therefore could not tell a printed
 * picklist (awaiting scan) from an already-released one, and offered all ~156k.
 *
 * doc_statuses already seeds SCANNING / PRINTED / RELEASED, so we fold the
 * delivery axis into doc_status by name. Only rows still at the generic POSTED
 * are touched — an OPEN or CANCELLED picklist keeps its status regardless of any
 * stale delivery value. After this, PicklistController's POSTED|PRINTED scannable
 * filter means exactly "committed but not yet released", matching legacy TSM002.
 *
 * MUST run before the migration that drops delivery_status_id (it reads the
 * delivery_statuses lookup). Raw SQL — a set-based update over ~156k rows, and
 * raw statements fire no model events, so no audit rows are generated (matching
 * an ETL-style bulk correction, which this is).
 *
 * Not cleanly reversible: once folded, a RELEASED picklist is indistinguishable
 * from one released through the app. down() is a documented no-op; the delivery
 * axis is re-derivable only from a fresh ETL. See the drop migration's note.
 */
return new class extends Migration
{
    public function up(): void
    {
        $postedId = DB::table('doc_statuses')->where('name', 'POSTED')->value('id');

        if ($postedId === null) {
            return; // fresh/empty install — nothing to collapse
        }

        // Map each picklist sitting at POSTED to the doc_status of the same name
        // as its delivery_status (RELEASED/PRINTED/SCANNING all exist in both
        // lookups). Postgres UPDATE ... FROM with a join on the two lookups.
        DB::statement(<<<'SQL'
            UPDATE picklists AS p
            SET doc_status_id = ds_doc.id
            FROM delivery_statuses AS ds_del
            JOIN doc_statuses AS ds_doc ON ds_doc.name = ds_del.name
            WHERE p.delivery_status_id = ds_del.id
              AND p.doc_status_id = :posted
              AND ds_del.name IN ('SCANNING', 'PRINTED', 'RELEASED')
        SQL, ['posted' => $postedId]);
    }

    public function down(): void
    {
        // No-op — the collapse is lossy (a folded RELEASED is indistinguishable
        // from an app-released one). Re-run the ETL to restore the two-axis state.
    }
};
