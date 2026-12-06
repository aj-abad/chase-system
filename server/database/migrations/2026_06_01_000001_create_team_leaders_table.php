<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_leaders', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('legacy_code', 50)->nullable()->unique();
            $table->timestamps();
            $table->index('name');
        });

        // Seed from the denormalized data already in warehouse_manifests so existing
        // installs don't need an immediate re-ETL. One row per distinct legacy code;
        // canonical name = most frequent non-blank team_lead_name for that code,
        // falling back to the code itself when no usable name exists.
        DB::statement(<<<'SQL'
            INSERT INTO team_leaders (legacy_code, name, created_at, updated_at)
            SELECT c.code,
                   COALESCE(n.name, c.code) AS name,
                   now(), now()
            FROM (
                SELECT DISTINCT btrim(team_lead_code) AS code
                FROM warehouse_manifests
                WHERE team_lead_code IS NOT NULL AND btrim(team_lead_code) <> ''
            ) c
            LEFT JOIN (
                SELECT btrim(team_lead_code) AS code,
                       MODE() WITHIN GROUP (ORDER BY team_lead_name) AS name
                FROM warehouse_manifests
                WHERE team_lead_code IS NOT NULL AND btrim(team_lead_code) <> ''
                  AND team_lead_name IS NOT NULL AND btrim(team_lead_name) <> ''
                GROUP BY btrim(team_lead_code)
            ) n ON n.code = c.code
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('team_leaders');
    }
};
