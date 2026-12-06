<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Cash Deposit Entry (legacy TPRX026) counts the physical notes going to
 * the bank, so the deposit needs its own denomination tally. The remittance
 * slip already carries one, but they are different counts: a deposit merges
 * several slips and the teller's bundle is what gets banked.
 *
 * `cheques.cashier_deposit_id` is the cheque-side equivalent of the remittance
 * slip's `deposit_doc_no` tag — it is what gives the Deposit Slip its lines
 * (DS No / Depository Account / Class / Check No / Amount / TOTAL).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cashier_deposits', function (Blueprint $table) {
            $table->integer('denom_1000')->nullable();
            $table->integer('denom_500')->nullable();
            $table->integer('denom_200')->nullable();
            $table->integer('denom_100')->nullable();
            $table->integer('denom_50')->nullable();
            $table->integer('denom_20')->nullable();
            $table->integer('denom_10')->nullable();
            $table->integer('denom_5')->nullable();
            $table->integer('denom_1')->nullable();
            $table->decimal('denom_coins', 13, 2)->nullable();
            $table->string('remarks', 100)->nullable();
        });

        Schema::table('cheques', function (Blueprint $table) {
            $table->foreignId('cashier_deposit_id')->nullable()->constrained('cashier_deposits')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cheques', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cashier_deposit_id');
        });

        Schema::table('cashier_deposits', function (Blueprint $table) {
            $table->dropColumn([
                'denom_1000', 'denom_500', 'denom_200', 'denom_100', 'denom_50',
                'denom_20', 'denom_10', 'denom_5', 'denom_1', 'denom_coins', 'remarks',
            ]);
        });
    }
};
