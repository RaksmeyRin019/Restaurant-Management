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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('restaurant_id');
            $table->foreign('restaurant_id')
                ->references('id')
                ->on('restaurants')
                ->onDelete('restrict');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->onDelete('restrict');
            $table->string('name', 180);
            $table->string('sku', 100);
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->string('product_type', 30)->default('food');
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(
                ['restaurant_id', 'sku'],
                'products_restaurant_sku_unique'
            );
            $table->index(
                ['restaurant_id', 'category_id'],
                'products_restaurant_category_index'
            );
            $table->index(
                ['restaurant_id', 'status'],
                'products_restaurant_status_index'
            );
            $table->index(
                ['restaurant_id', 'product_type'],
                'products_restaurant_type_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
