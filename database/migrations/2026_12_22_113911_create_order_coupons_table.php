<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('order_coupons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->foreign('order_id')
                ->references('id')
                ->on('orders')
                ->onDelete('restrict');
            $table->unsignedBigInteger('coupon_id');
            $table->foreign('coupon_id')
                ->references('id')
                ->on('coupons')
                ->onDelete('restrict');
            $table->string('coupon_code', 100);
            $table->string('coupon_name');
            $table->string('discount_type', 30);
            $table->decimal('discount_value', 18, 4);
            $table->decimal('discount_amount', 18, 4);
            $table->string('currency', 3)->default('USD');
            $table->unsignedBigInteger('applied_by')->nullable();
            $table->foreign('applied_by')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(
                ['order_id', 'coupon_id'],
                'order_coupons_order_coupon_unique'
            );
            $table->index('coupon_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_coupons');
    }
};
