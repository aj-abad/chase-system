<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('picklists', function (Blueprint $table) {
            // Team lead is distinct from the picker (free-text). No legacy backfill —
            // legacy picklists (TSIX1) carry no team lead; app-set only.
            $table->foreignId('team_lead_id')->nullable()->after('picker')
                ->constrained('team_leaders')->nullOnDelete();
            $table->string('team_lead_name', 50)->nullable()->after('team_lead_id');
            $table->index('team_lead_id');
        });
    }

    public function down(): void
    {
        Schema::table('picklists', function (Blueprint $table) {
            $table->dropForeign(['team_lead_id']);
            $table->dropIndex(['team_lead_id']);
            $table->dropColumn(['team_lead_id', 'team_lead_name']);
        });
    }
};
