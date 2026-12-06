<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Servicing picklists are handed to a named picker, exactly as order-slip
 * picklists are (legacy TDMS017/TDMS018 prompt "Picker" + "Remarks" before
 * printing). `remarks` already exists on the header; `picker` did not.
 *
 * Free text at 35 chars to mirror `picklists.picker` — the legacy field was
 * never a lookup, and the `pickers` master is scoped to the order-slip flow.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('servicing_orders', function (Blueprint $table) {
            $table->string('picker', 35)->nullable()->after('remarks');
        });
    }

    public function down(): void
    {
        Schema::table('servicing_orders', function (Blueprint $table) {
            $table->dropColumn('picker');
        });
    }
};
