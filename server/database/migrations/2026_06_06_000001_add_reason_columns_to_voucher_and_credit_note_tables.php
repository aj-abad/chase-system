<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add cancel/unpost reason columns to the canonical AP/AR document headers,
     * matching the cancel()/unpost() pattern used by the other modules.
     */
    public function up(): void
    {
        foreach (['vouchers', 'credit_notes'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('cancelled_reason', 30)->nullable();
                $t->string('unposted_reason', 100)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['vouchers', 'credit_notes'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn(['cancelled_reason', 'unposted_reason']);
            });
        }
    }
};
