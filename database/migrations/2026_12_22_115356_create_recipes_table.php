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
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->unsignedInteger('version')->default(1);
            $table->decimal('yield_quantity', 18, 4)->default(1);
            $table->unsignedBigInteger('yield_unit_id');
            $table->string('status')->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->onDelete('restrict');
            $table->foreign('branch_id')
                ->references('id')
                ->on('branches')
                ->onDelete('restrict');
            $table->foreign('yield_unit_id')
                ->references('id')
                ->on('units')
                ->onDelete('restrict');
            $table->index('product_id');
            $table->index('branch_id');
            $table->index(
                ['product_id', 'branch_id', 'status'],
                'recipes_product_branch_status_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};
