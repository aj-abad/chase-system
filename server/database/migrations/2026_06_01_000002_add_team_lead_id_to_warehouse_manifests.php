<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_manifests', function (Blueprint $table) {
            $table->foreignId('team_lead_id')->nullable()->after('picklist_no')
                ->constrained('team_leaders')->nullOnDelete();
            $table->index('team_lead_id');
        });

        DB::statement(
            'UPDATE warehouse_manifests wm SET team_lead_id = tl.id '
            .'FROM team_leaders tl WHERE btrim(wm.team_lead_code) = tl.legacy_code'
        );

        Schema::table('warehouse_manifests', function (Blueprint $table) {
            $table->dropIndex(['team_lead_code']);
            $table->dropColumn('team_lead_code');
            // Keep team_lead_name as a write-on-save snapshot; widen to match team_leaders.name.
            $table->string('team_lead_name', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_manifests', function (Blueprint $table) {
            $table->string('team_lead_code', 15)->nullable()->after('picklist_no');
            $table->string('team_lead_name', 30)->nullable()->change();
        });

        DB::statement(
            'UPDATE warehouse_manifests wm SET team_lead_code = tl.legacy_code '
            .'FROM team_leaders tl WHERE wm.team_lead_id = tl.id'
        );

        Schema::table('warehouse_manifests', function (Blueprint $table) {
            $table->index('team_lead_code');
            $table->dropForeign(['team_lead_id']);
            $table->dropIndex(['team_lead_id']);
            $table->dropColumn('team_lead_id');
        });
    }
};
