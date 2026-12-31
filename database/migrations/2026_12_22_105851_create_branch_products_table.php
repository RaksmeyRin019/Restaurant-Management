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
        Schema::create('branch_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->foreign('branch_id')
                ->references('id')
                ->on('branches')
                ->onDelete('restrict');
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->onDelete('restrict');
            $table->unsignedBigInteger('variation_id')->nullable();
            $table->foreign('variation_id')
                ->references('id')
                ->on('product_variations')
                ->onDelete('restrict');
            $table->decimal('selling_price', 12, 2);
            $table->boolean('is_available')->default(true);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->index(
                ['branch_id', 'product_id'],
                'branch_products_branch_product_index'
            );
            $table->index(
                ['branch_id', 'is_available'],
                'branch_products_branch_available_index'
            );
            $table->index(
                ['branch_id', 'is_visible'],
                'branch_products_branch_visible_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branch_products');
    }
};
