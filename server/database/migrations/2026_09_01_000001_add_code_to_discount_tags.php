<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Give `discount_tags` a legacy `code` column and human-readable names.
     *
     * 2026_04_09_000003_create_discount_tags_and_link_tables.php seeded this
     * lookup using the raw legacy DISCTAG values as its *names* ('0','1','2')
     * because the business meaning was unknown then. It is now known — the
     * column records who shoulders a customer discount:
     *
     *   Code | Name     | Meaning
     *   -----+----------+---------------------------------------------------
     *    '0' | Untagged | No tag chosen (legacy blank/zero)
     *    '1' | In-House | The company absorbs the discount
     *    '2' | Supplier | The supplier does — billable back to the principal
     *
     * Confirmed from the compiled Clarion resources: RMS/TSM.dll carries the
     * radio pair In-House->'1' / Supplier->'2' on both the item-discount dialog
     * (TSM033) and the header amount-discount dialog; RMS/TABLES.DLL holds the
     * CUSTDISC "Charge to:" droplist 'INHOUSE|SUPPLIER' with the same mapping.
     *
     * Follows the `movement_types` convention (2026_04_09_000002): the legacy
     * value lives in `code` and is what ETL joins on, while `name` carries the
     * label the UI renders.
     *
     * Renaming `name` in place would have been silently fatal — DiscountTag::
     * idFor() resolved by name and returns null on a miss, so the nine ETL call
     * sites would write NULL across ~5M rows without raising anything.
     *
     * Forward-only rather than editing the original migration: that one's
     * backfill joins `dt.name` and is still correct at the point in the
     * timeline where it runs, so a fresh rebuild stays intact.
     */
    private const LABELS = [
        '0' => 'Untagged',
        '1' => 'In-House',
        '2' => 'Supplier',
    ];

    public function up(): void
    {
        Schema::table('discount_tags', function (Blueprint $table) {
            $table->string('code', 10)->nullable()->after('id');
        });

        // Capture the legacy value before the names are overwritten.
        DB::statement('UPDATE discount_tags SET code = name');

        foreach (self::LABELS as $code => $label) {
            DB::table('discount_tags')->where('code', $code)->update(['name' => $label]);
        }

        Schema::table('discount_tags', function (Blueprint $table) {
            $table->string('code', 10)->nullable(false)->change();
            $table->unique('code');
        });
    }

    public function down(): void
    {
        // Restore the legacy values as names so the original migration's own
        // down() (which writes dt.name back into a varchar(10)) stays correct.
        DB::statement('UPDATE discount_tags SET name = code');

        Schema::table('discount_tags', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
