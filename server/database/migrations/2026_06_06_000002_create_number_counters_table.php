<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Generic atomic number-counter store — replaces the legacy single-row
     * `acc.look` counter table (`voucher_no_max`, `expense/vendor_voucher_no_max`,
     * `journal_no_max`, `dummy`). Each series is one keyed row, allocated under
     * `SELECT … FOR UPDATE` inside the posting transaction (see NumberCounterService).
     *
     * Credit-note numbering is NOT here — it reuses `sites.max_credit_no`
     * (already seeded from legacy `ar.site`), mirroring `f_gen_credit_code`.
     *
     * Rows are created at 0; `php artisan counters:seed` (run AFTER ETL) bumps
     * each to its legacy maximum so app-issued numbers never collide.
     */
    public function up(): void
    {
        Schema::create('number_counters', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('prefix', 20)->nullable();
            $table->bigInteger('current_value')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('number_counters')->insert([
            ['key' => 'ap:voucher_no', 'prefix' => null, 'current_value' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'ap:journal_no', 'prefix' => null, 'current_value' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'ap:dummy', 'prefix' => null, 'current_value' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'ap:voucher:expense', 'prefix' => 'E-', 'current_value' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'ap:voucher:vendor', 'prefix' => 'S-', 'current_value' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('number_counters');
    }
};
