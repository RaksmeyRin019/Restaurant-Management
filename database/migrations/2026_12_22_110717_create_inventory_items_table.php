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
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('restaurant_id');
            $table->foreign('restaurant_id')
                ->references('id')
                ->on('restaurants')
                ->onDelete('restrict');
            $table->unsignedBigInteger('ingredient_id')->nullable();
            $table->foreign('ingredient_id')
                ->references('id')
                ->on('ingredients')
                ->onDelete('restrict');
            $table->unsignedBigInteger('product_variation_id')->nullable();
            $table->foreign('product_variation_id')
                ->references('id')
                ->on('product_variations')
                ->onDelete('restrict');
            $table->string('name', 180);
            $table->string('item_type', 30);
            $table->unsignedBigInteger('unit_id');
            $table->foreign('unit_id')
                ->references('id')
                ->on('units')
                ->onDelete('restrict');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(
                ['restaurant_id', 'ingredient_id'],
                'inventory_items_restaurant_ingredient_unique'
            );
            $table->unique(
                ['restaurant_id', 'product_variation_id'],
                'inventory_items_restaurant_variation_unique'
            );
            $table->index(
                ['restaurant_id', 'item_type'],
                'inventory_items_restaurant_type_index'
            );
            $table->index(
                ['restaurant_id', 'is_active'],
                'inventory_items_restaurant_active_index'
            );
            $table->index(
                'ingredient_id',
                'inventory_items_ingredient_index'
            );
            $table->index(
                'product_variation_id',
                'inventory_items_variation_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
