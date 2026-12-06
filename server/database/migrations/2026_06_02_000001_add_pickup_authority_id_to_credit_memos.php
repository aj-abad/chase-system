<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_memos', function (Blueprint $table) {
            // The originating pickup authority. Nullable: app-created credit
            // memos have no PA (there is no "create CM from PA" flow yet); this
            // FK is populated for legacy rows by etl:link-pickup-authorities and
            // drives the pickup-authority unpost downstream guard.
            $table->foreignId('pickup_authority_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('credit_memos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pickup_authority_id');
        });
    }
};
