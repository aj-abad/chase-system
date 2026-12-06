<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Supplier servicing line items.
     *
     * Two ETL line sources land here:
     *   - 'formal' parent — TDMS2 lines. Carry full price + service-charge data.
     *   - 'scan' parent   — TSIX2OS lines (NOT TSIX2). Carry qty, uom, conv,
     *     discounts, and scanner metadata only. Price/amount/gross/vat and
     *     all service-charge fields are null until /complete fills them in.
     */
    public function up(): void
    {
        Schema::create('servicing_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('servicing_order_id')->constrained()->cascadeOnDelete();
            $table->integer('line_number');

            // Date / receiving-report bridge fields (formal only — TDMS2)
            $table->date('dm_date')->nullable();
            $table->integer('rr_no')->nullable();
            $table->date('rr_date')->nullable();

            // Item — present on both sources
            $table->foreignId('item_id')->nullable()->constrained();
            $table->string('item_description', 35)->nullable();
            $table->decimal('qty', 13, 2)->nullable();
            $table->string('uom', 6)->nullable();
            $table->decimal('conversion', 7, 2)->nullable();

            // Monetary — populated for formal at ETL; null for scan until /complete
            $table->decimal('price', 13, 2)->nullable();
            $table->decimal('amount', 13, 2)->nullable();
            $table->decimal('gross', 13, 2)->nullable();
            $table->decimal('vat', 13, 2)->nullable();

            // Line discounts — TDMS2 / TSIX2OS both carry these
            $table->tinyInteger('discount_code')->nullable();
            $table->decimal('discount_1', 13, 2)->nullable();
            $table->decimal('discount_2', 13, 2)->nullable();
            $table->decimal('discount_3', 13, 2)->nullable();
            $table->decimal('discount_4', 13, 2)->nullable();
            $table->decimal('discount_5', 13, 2)->nullable();
            $table->decimal('discount_additional', 13, 2)->nullable();
            $table->decimal('discount_amount', 13, 2)->nullable();

            // Service charge — formal source only at ETL time; scan filled by /complete
            $table->tinyInteger('service_code')->nullable();
            $table->decimal('service_percent', 13, 2)->nullable();
            $table->decimal('service_additional', 13, 2)->nullable();
            $table->decimal('service_amount', 13, 2)->nullable();

            // Cost / RR fields (formal only)
            $table->decimal('net_cost', 13, 2)->nullable();
            $table->decimal('unit_net_cost', 13, 2)->nullable();
            $table->decimal('rr_qty', 13, 2)->nullable();
            $table->decimal('rr_conversion', 13, 2)->nullable();

            // Classification / inventory metadata (formal only)
            $table->string('return_type', 10)->nullable();
            $table->string('location', 20)->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained();
            $table->decimal('supplier_cost', 13, 2)->nullable();
            $table->integer('department')->nullable();
            $table->integer('classification')->nullable();
            $table->integer('category')->nullable();
            $table->integer('sub_category')->nullable();
            $table->string('item_type', 1)->nullable();
            $table->boolean('taxable')->default(false);
            $table->boolean('with_serial')->default(false);
            $table->boolean('with_expiry')->default(false);
            $table->string('serial_no', 20)->nullable();
            $table->string('lot_no', 20)->nullable();
            $table->date('expiry')->nullable();
            $table->string('tag', 10)->nullable();
            $table->boolean('is_processed')->default(false);

            // Scan-source extras — TSIX2OS-only fields
            $table->decimal('scanned_qty', 13, 2)->nullable();
            $table->string('scan_smancode', 15)->nullable();
            $table->string('scan_stat', 1)->nullable();
            $table->string('disc_tag', 10)->nullable();
            $table->string('disc_str', 50)->nullable();

            $table->integer('sort_order')->default(0);
            $table->timestamps();

            // Indexes
            $table->index(['servicing_order_id', 'line_number']);
            $table->index('item_id');
            $table->index('supplier_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicing_order_lines');
    }
};
