<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // --- TCN1: credit_notes ---
        // Note: TCN1 has no doc_date column. The existing doc_date is kept nullable
        // for potential application use but is not populated from legacy data.
        Schema::table('credit_notes', function (Blueprint $table) {
            $table->decimal('si_number', 11, 0)->nullable()->after('legacy_doc_no');
            $table->decimal('vatable_amount', 13, 2)->nullable()->after('amount');
            $table->decimal('credit_amount', 13, 2)->nullable()->after('vatable_amount');
            $table->string('pay_status', 10)->nullable()->after('doc_status');
            $table->integer('ref_doc')->nullable()->after('remarks');
            $table->string('ref_type', 4)->nullable()->after('ref_doc');
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users');
            $table->softDeletes();
            $table->string('cancelled_reason', 30)->nullable()->after('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::table('credit_notes', function (Blueprint $table) {
            $table->dropColumn([
                'si_number', 'vatable_amount', 'credit_amount',
                'pay_status', 'ref_doc', 'ref_type',
                'cancelled_reason', 'deleted_at',
            ]);
            $table->dropConstrainedForeignId('updated_by');
        });
    }
};
