<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_manifests', function (Blueprint $table) {
            $table->id();
            $table->integer('legacy_doc_no')->unique();
            $table->integer('picklist_no')->nullable();
            $table->string('team_lead_code', 15)->nullable();
            $table->string('team_lead_name', 30)->nullable();
            $table->integer('do_ref_no')->nullable();
            $table->tinyInteger('do_tag')->nullable();
            $table->integer('rs_ref_no')->nullable();
            $table->tinyInteger('rs_tag')->nullable();
            $table->string('cancelled_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index('team_lead_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_manifests');
    }
};
