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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->foreign('order_id')
                ->references('id')
                ->on('orders')
                ->onDelete('restrict');
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->onDelete('restrict');
            $table->unsignedBigInteger('product_variation_id')->nullable();
            $table->foreign('product_variation_id')
                ->references('id')
                ->on('product_variations')
                ->onDelete('restrict');
            $table->string('product_name');
            $table->string('variation_name')->nullable();
            $table->string('product_sku', 100)->nullable();
            $table->decimal('quantity', 18, 4);
            $table->decimal('unit_price', 18, 4);
            $table->decimal('discount_amount', 18, 4)->default(0);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('subtotal', 18, 4)->default(0);
            $table->decimal('line_total', 18, 4)->default(0);
            $table->string('status', 30)->default('pending');
            $table->text('special_instructions')->nullable();
            $table->timestamps();
            $table->index('order_id');
            $table->index('product_id');
            $table->index('product_variation_id');
            $table->index(
                ['order_id', 'status'],
                'order_items_order_status_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
