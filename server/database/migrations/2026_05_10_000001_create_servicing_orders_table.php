<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Supplier servicing (consignment) header table.
     *
     * Two ETL sources land here, distinguished by the `source` column:
     *
     *   - 'formal' — TDMS1 / TDMS2 (1,237 rows). Full data: supplier, customer,
     *     prices, per-line service charges (SVCCODE/SVCP/SVCA model). Enters
     *     the lifecycle at LOADING.
     *
     *   - 'scan'   — TSIX1 where TSIXTYPE='B' (156,627 rows), with line items
     *     in TSIX2OS (NOT TSIX2). Pre-sale staging only: only `qty`, `uom`,
     *     `conversion`, scanner metadata, and a `supplier_hint` (raw COMPANY
     *     value) are populated. No customer, no prices, no service charge
     *     until the row passes through POST /api/servicing-orders/{id}/complete.
     *     Enters the lifecycle at SCAN_STAGED.
     *
     * Per-source nullability is documented in
     * docs/order-to-cash/10-supplier-servicing.md (ServicingOrder section).
     */
    public function up(): void
    {
        Schema::create('servicing_orders', function (Blueprint $table) {
            $table->id();

            // Source discriminator + status FKs (added before other columns
            // so listing queries can index them right after the PK)
            $table->string('source', 10);
            $table->foreignId('doc_status_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pay_status_id')->nullable()->constrained()->nullOnDelete();

            // Legacy bridge
            $table->bigInteger('legacy_doc_no')->nullable()->unique();

            // Document identification
            $table->date('dm_date')->nullable();
            $table->integer('rr_no')->nullable();
            $table->date('rr_date')->nullable();
            $table->decimal('rr_amount', 13, 2)->nullable();
            $table->string('ref_no', 15)->nullable();
            $table->date('ref_date')->nullable();
            $table->string('location', 20)->nullable();
            $table->string('doc_type', 20)->nullable();

            // Parties — both sides nullable to admit scan-source rows pre-completion
            $table->foreignId('supplier_id')->nullable()->constrained();
            $table->string('supplier_name', 50)->nullable();
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->string('customer_name', 50)->nullable();

            // Scan-source raw legacy hints — not present on formal rows
            $table->string('company', 50)->nullable();
            $table->string('supplier_hint', 50)->nullable();

            // Free text
            $table->string('remarks', 100)->nullable();

            // Header monetary fields — all nullable; populated for formal at
            // ETL time and for scan only after /complete
            $table->decimal('gross_amount', 13, 2)->nullable();
            $table->smallInteger('discount_code')->nullable();
            $table->decimal('percent_discount_1', 13, 2)->nullable();
            $table->decimal('percent_discount_2', 13, 2)->nullable();
            $table->decimal('percent_discount_3', 13, 2)->nullable();
            $table->decimal('percent_discount_4', 13, 2)->nullable();
            $table->decimal('percent_discount_5', 13, 2)->nullable();
            $table->decimal('additional_discount', 13, 2)->nullable();
            $table->decimal('item_amount', 13, 2)->nullable();
            $table->decimal('dm_amount', 13, 2)->nullable();
            $table->decimal('dm_vat', 13, 2)->nullable();
            $table->decimal('dm_qty', 13, 2)->nullable();
            $table->decimal('dm_cost', 13, 2)->nullable();
            $table->decimal('discount_amount', 13, 2)->nullable();
            $table->decimal('item_discount_amount', 13, 2)->nullable();

            // Scan metadata — present on both sources but mostly populated for scan
            $table->decimal('scan_qty', 13, 2)->nullable();
            $table->decimal('scan_conversion', 7, 2)->nullable();
            $table->boolean('scan_tag')->default(false);
            $table->tinyInteger('price_level')->nullable();

            // Audit / lifecycle timestamps
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users');
            $table->timestamp('printed_at')->nullable();
            $table->foreignId('printed_by')->nullable()->constrained('users');
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancelled_reason', 30)->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->timestamps();

            // Indexes for the dominant query patterns
            $table->index('source');
            $table->index('doc_status_id');
            $table->index('pay_status_id');
            $table->index('dm_date');
            $table->index('supplier_id');
            $table->index('customer_id');
            $table->index('ref_no');
            $table->index(['source', 'doc_status_id']);          // listing by source + status
            $table->index(['source', 'completed_at']);           // "scan rows needing completion"
        });

        // CHECK constraint: source must be 'formal' or 'scan'.
        DB::statement(
            "ALTER TABLE servicing_orders ADD CONSTRAINT servicing_orders_source_check "
                ."CHECK (source IN ('formal', 'scan'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('servicing_orders');
    }
};
