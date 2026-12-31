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
        Schema::create('product_add_ons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->onDelete('restrict');
            $table->unsignedBigInteger('add_on_id');
            $table->foreign('add_on_id')
                ->references('id')
                ->on('add_ons')
                ->onDelete('restrict');
            $table->boolean('is_required')->default(false);
            $table->timestamps();
            $table->unique(
                ['product_id', 'add_on_id'],
                'product_add_ons_product_addon_unique'
            );
            $table->index(
                ['add_on_id'],
                'product_add_ons_addon_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_add_ons');
    }
};
