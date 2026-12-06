<?php

use App\Models\DocStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bring warehouse_manifests (WRR) to the canonical transactional shape: a
 * header-level doc_status (legacy WRR1 carried RECORDSTATUS / DOCSTAT and
 * PRINTED stamps) plus soft deletes for audit preservation.
 *
 * Lifecycle: OPEN (created from picklist) -> POSTED -> PRINTED, with
 * unpost/cancel guarded by the dispatch/remittance tags (do_tag/rs_tag).
 * Existing migrated rows are released history → backfilled to POSTED.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_manifests', function (Blueprint $table) {
            $table->foreignId('doc_status_id')->nullable()->after('legacy_doc_no')->constrained('doc_statuses');
            $table->softDeletes();
        });

        $posted = DocStatus::idFor('POSTED');
        if ($posted) {
            DB::table('warehouse_manifests')->whereNull('doc_status_id')->update(['doc_status_id' => $posted]);
        }
    }

    public function down(): void
    {
        Schema::table('warehouse_manifests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('doc_status_id');
            $table->dropSoftDeletes();
        });
    }
};
