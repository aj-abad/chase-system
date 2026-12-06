<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_code', 15)->unique();
            $table->string('alt_code', 15)->nullable();
            $table->string('description', 50)->nullable();
            $table->string('short_description', 35)->nullable();
            $table->foreignId('department_id')->nullable()->constrained();
            $table->foreignId('classification_id')->nullable()->constrained();
            $table->foreignId('category_id')->nullable()->constrained();
            $table->foreignId('sub_category_id')->nullable()->constrained();
            $table->string('lookup_code', 12)->nullable();
            $table->string('color', 3)->nullable();
            $table->string('size', 3)->nullable();
            $table->string('type', 1)->nullable();
            $table->string('form', 1)->nullable();
            $table->decimal('volume', 11, 2)->nullable();
            $table->string('volume_uom', 3)->nullable();
            $table->decimal('weight', 11, 2)->nullable();
            $table->string('weight_uom', 3)->nullable();

            // PC (piece) pricing
            $table->string('piece_barcode', 15)->nullable();
            $table->decimal('piece_price_1', 13, 2)->nullable();
            $table->decimal('piece_price_2', 13, 2)->nullable();
            $table->decimal('piece_price_3', 13, 2)->nullable();
            $table->decimal('piece_price_4', 13, 2)->nullable();
            $table->decimal('piece_price_5', 13, 2)->nullable();
            $table->decimal('piece_price_6', 13, 2)->nullable();
            $table->decimal('piece_price_7', 13, 2)->nullable();

            // CS (case) pricing
            $table->string('case_barcode', 15)->nullable();
            $table->decimal('case_conversion', 13, 2)->nullable();
            $table->decimal('case_price_1', 13, 2)->nullable();
            $table->decimal('case_price_2', 13, 2)->nullable();
            $table->decimal('case_price_3', 13, 2)->nullable();
            $table->decimal('case_price_4', 13, 2)->nullable();
            $table->decimal('case_price_5', 13, 2)->nullable();
            $table->decimal('case_price_6', 13, 2)->nullable();
            $table->decimal('case_price_7', 13, 2)->nullable();

            // WH (whole) pricing
            $table->string('whole_barcode', 15)->nullable();
            $table->decimal('whole_conversion', 13, 2)->nullable();
            $table->decimal('whole_price_1', 13, 2)->nullable();
            $table->decimal('whole_price_2', 13, 2)->nullable();
            $table->decimal('whole_price_3', 13, 2)->nullable();
            $table->decimal('whole_price_4', 13, 2)->nullable();
            $table->decimal('whole_price_5', 13, 2)->nullable();
            $table->decimal('whole_price_6', 13, 2)->nullable();
            $table->decimal('whole_price_7', 13, 2)->nullable();

            // Additional pricing
            $table->decimal('price_conversion_9', 7, 2)->nullable();
            $table->decimal('price_10', 13, 2)->nullable();
            $table->string('price_10_uom', 6)->nullable();
            $table->decimal('price_conversion_10', 7, 2)->nullable();

            // Supplier / cost
            $table->foreignId('supplier_id')->nullable()->constrained();
            $table->decimal('order_minimum', 8, 2)->nullable();
            $table->string('order_uom', 6)->nullable();
            $table->decimal('order_conversion', 7, 2)->nullable();
            $table->decimal('supplier_cost', 13, 2)->nullable();
            $table->decimal('cost_discount', 13, 2)->nullable();
            $table->decimal('cost_add', 13, 2)->nullable();
            $table->decimal('cost_net', 13, 2)->nullable();
            $table->decimal('unit_supplier_cost', 13, 2)->nullable();
            $table->decimal('unit_cost_discount', 13, 2)->nullable();
            $table->decimal('unit_cost_add', 13, 2)->nullable();
            $table->decimal('unit_cost_net', 13, 2)->nullable();

            $table->boolean('taxable')->default(false);

            // Markup percentages
            $table->decimal('markup_1', 13, 2)->nullable();
            $table->decimal('markup_2', 13, 2)->nullable();
            $table->decimal('markup_3', 13, 2)->nullable();
            $table->decimal('markup_4', 13, 2)->nullable();
            $table->decimal('markup_5', 13, 2)->nullable();
            $table->decimal('markup_6', 13, 2)->nullable();
            $table->decimal('markup_7', 13, 2)->nullable();
            $table->decimal('markup_8', 13, 2)->nullable();
            $table->decimal('markup_9', 13, 2)->nullable();
            $table->decimal('markup_10', 13, 2)->nullable();

            // Discount percentages
            $table->decimal('discount_1', 13, 2)->nullable();
            $table->decimal('discount_2', 13, 2)->nullable();
            $table->decimal('discount_3', 13, 2)->nullable();
            $table->decimal('discount_4', 13, 2)->nullable();
            $table->decimal('discount_5', 13, 2)->nullable();
            $table->decimal('discount_amount', 13, 2)->nullable();

            // Add-ons
            $table->decimal('addon_1', 13, 2)->nullable();
            $table->decimal('addon_2', 13, 2)->nullable();
            $table->decimal('addon_3', 13, 2)->nullable();
            $table->decimal('addon_4', 13, 2)->nullable();
            $table->decimal('addon_5', 13, 2)->nullable();
            $table->decimal('addon_amount', 13, 2)->nullable();

            // Stock
            $table->decimal('stock_selling_area', 13, 2)->nullable();
            $table->decimal('stock_stockroom', 13, 2)->nullable();
            $table->decimal('stock_bin', 13, 2)->nullable();
            $table->decimal('stock_bad_order', 13, 2)->nullable();
            $table->decimal('stock_book', 13, 2)->nullable();
            $table->decimal('stock_reorder_point', 13, 2)->nullable();
            $table->decimal('stock_limit', 13, 2)->nullable();
            $table->decimal('stock_on_order', 13, 2)->nullable();

            // Flags
            $table->boolean('inactive')->default(false);
            $table->boolean('track_inventory')->default(false);
            $table->boolean('with_alias')->default(false);
            $table->boolean('with_serial')->default(false);
            $table->boolean('with_expiry')->default(false);
            $table->boolean('senior_discount')->default(false);
            $table->boolean('multi_supplier')->default(false);
            $table->string('tag', 1)->nullable();

            // Audit
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->string('last_delivered_by', 15)->nullable();
            $table->timestamp('last_delivered_at')->nullable();
            $table->string('last_sold_by', 15)->nullable();
            $table->timestamp('last_sold_at')->nullable();
            $table->string('last_inventory_by', 15)->nullable();
            $table->timestamp('last_inventory_at')->nullable();
            $table->string('last_adjusted_by', 15)->nullable();
            $table->timestamp('last_adjusted_at')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('description');
            $table->index('short_description');
            $table->index('lookup_code');
            $table->index('piece_barcode', 'items_pc_code_index');
            $table->index('case_barcode', 'items_cs_code_index');
            $table->index('whole_barcode', 'items_wh_code_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
