<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Item Type master (legacy ITYPEG / "Item Type Table", Master TABLES).
 *
 * `items.type` has been carrying a single-character type code since the item
 * ETL, but there was no table giving those codes a name — so the legacy
 * "Filtered by Item Type" prompt on the costing/off-take reports had nothing to
 * offer, and Maintenance had no screen for it.
 *
 * The code stays char(1) to match `items.type`; joining is by value, not FK,
 * because the item column is already populated across the migrated data and
 * rewriting it to an FK would be a much larger change for no reporting gain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 1)->unique();
            $table->string('name', 50);
            $table->integer('display_order')->default(0);
            $table->timestamps();
        });

        // Seed from what the migrated item master actually uses, so the filter
        // offers real codes on day one. Names are the code until someone edits
        // them in Maintenance — inventing labels for codes we cannot decode
        // would be worse than showing the code itself.
        //
        // `items.type` is a Postgres enum (`item_type_kind`), not a varchar, so
        // the blank is filtered in PHP: comparing an enum column to '' is a
        // hard error ("invalid input value for enum"), and an enum cannot hold
        // a blank anyway. Ordering is the enum's own sort order.
        $codes = DB::table('items')
            ->whereNotNull('type')
            ->distinct()
            ->orderBy('type')
            ->pluck('type')
            ->map(fn ($code) => trim((string) $code))
            ->filter()
            ->values();

        $now = now();
        $rows = $codes->values()->map(fn ($code, $i) => [
            'code' => $code,
            'name' => $code,
            'display_order' => $i + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        if ($rows !== []) {
            DB::table('item_types')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('item_types');
    }
};
