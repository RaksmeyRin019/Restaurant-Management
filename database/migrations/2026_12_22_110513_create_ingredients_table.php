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
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('restaurant_id');
            $table->foreign('restaurant_id')
                ->references('id')
                ->on('restaurants')
                ->onDelete('restrict');
            $table->unsignedBigInteger('unit_id');
            $table->foreign('unit_id')
                ->references('id')
                ->on('units')
                ->onDelete('restrict');
            $table->string('name', 180);
            $table->string('sku', 100);
            $table->text('description')->nullable();
            $table->decimal('minimum_stock', 14, 4)->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(
                ['restaurant_id', 'sku'],
                'ingredients_restaurant_sku_unique'
            );
            $table->index(
                ['restaurant_id', 'status'],
                'ingredients_restaurant_status_index'
            );
            $table->index(
                ['restaurant_id', 'name'],
                'ingredients_restaurant_name_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};
