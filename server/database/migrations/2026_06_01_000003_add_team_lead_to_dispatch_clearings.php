<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispatch_clearings', function (Blueprint $table) {
            $table->foreignId('team_lead_id')->nullable()->after('offset_total')
                ->constrained('team_leaders')->nullOnDelete();
            // Dispatch had no name column in legacy (TDO1.TLCODE only) — add the snapshot.
            $table->string('team_lead_name', 50)->nullable()->after('team_lead_id');
            $table->index('team_lead_id');
        });

        DB::statement(
            'UPDATE dispatch_clearings dc SET team_lead_id = tl.id, team_lead_name = tl.name '
            .'FROM team_leaders tl WHERE btrim(dc.team_lead_code) = tl.legacy_code'
        );

        Schema::table('dispatch_clearings', function (Blueprint $table) {
            $table->dropColumn('team_lead_code');
        });
    }

    public function down(): void
    {
        Schema::table('dispatch_clearings', function (Blueprint $table) {
            $table->string('team_lead_code', 15)->nullable()->after('offset_total');
        });

        DB::statement(
            'UPDATE dispatch_clearings dc SET team_lead_code = tl.legacy_code '
            .'FROM team_leaders tl WHERE dc.team_lead_id = tl.id'
        );

        Schema::table('dispatch_clearings', function (Blueprint $table) {
            $table->dropForeign(['team_lead_id']);
            $table->dropIndex(['team_lead_id']);
            $table->dropColumn(['team_lead_id', 'team_lead_name']);
        });
    }
};
