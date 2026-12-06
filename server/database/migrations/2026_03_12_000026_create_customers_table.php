<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_code', 15)->unique();
            $table->string('name', 40)->nullable();
            $table->string('address_1', 50)->nullable();
            $table->string('address_2', 50)->nullable();
            $table->string('area_code', 4)->nullable();
            $table->string('zip_code', 4)->nullable();
            $table->tinyInteger('price_matrix')->nullable();
            $table->tinyInteger('price_scheme')->nullable();
            $table->string('remarks', 30)->nullable();
            $table->string('account_number', 25)->nullable();
            $table->string('contact', 50)->nullable();
            $table->string('email', 60)->nullable();
            $table->string('phone_1', 20)->nullable();
            $table->string('phone_2', 20)->nullable();
            $table->string('phone_3', 20)->nullable();
            $table->foreignId('salesman_id')->nullable()->constrained('salesmen');
            $table->foreignId('customer_group_id')->nullable()->constrained();
            $table->foreignId('customer_type_id')->nullable()->constrained();
            $table->decimal('discount_1', 8, 2)->nullable();
            $table->decimal('discount_2', 8, 2)->nullable();
            $table->decimal('discount_3', 8, 2)->nullable();
            $table->decimal('terms', 8, 2)->nullable();
            $table->string('terms_description', 10)->nullable();
            $table->decimal('credit_limit', 13, 2)->nullable();
            $table->decimal('credit_balance', 13, 2)->nullable();
            $table->decimal('credit_memo', 13, 2)->nullable();
            $table->decimal('deposit', 13, 2)->nullable();
            $table->decimal('principal_amount', 13, 2)->nullable();
            $table->decimal('penalty_amount', 13, 2)->nullable();
            $table->decimal('due_amount', 13, 2)->nullable();
            $table->date('due_date')->nullable();
            $table->string('tin', 30)->nullable();
            $table->string('status', 10)->nullable();
            $table->boolean('senior')->default(false);
            $table->boolean('points_enabled')->default(false);
            $table->boolean('credit_enabled')->default(false);
            $table->boolean('wholesale')->default(false);
            $table->boolean('discount_enabled')->default(false);
            $table->string('pay_type', 15)->nullable();
            $table->decimal('sc', 13, 2)->nullable();
            $table->decimal('penalty', 13, 2)->nullable();
            $table->decimal('penalty_addon', 13, 2)->nullable();
            $table->smallInteger('credit_range_1_from')->nullable();
            $table->smallInteger('credit_range_1_to')->nullable();
            $table->smallInteger('credit_range_2_from')->nullable();
            $table->smallInteger('credit_range_2_to')->nullable();
            $table->smallInteger('pay_count')->nullable();
            $table->smallInteger('payment_schedule_1')->nullable();
            $table->smallInteger('payment_schedule_2')->nullable();
            $table->string('picture_path', 50)->nullable();
            $table->string('area_name', 30)->nullable();
            $table->string('route_name', 30)->nullable();
            $table->tinyInteger('print_type')->nullable();
            $table->tinyInteger('si_type')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
