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
        Schema::create('recipe_ingredients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('recipe_id');
            $table->unsignedBigInteger('ingredient_id');
            $table->decimal('quantity', 18, 4);
            $table->unsignedBigInteger('unit_id');
            $table->decimal('wastage_percentage', 8, 4)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign('recipe_id')
                ->references('id')
                ->on('recipes')
                ->onDelete('restrict');
            $table->foreign('ingredient_id')
                ->references('id')
                ->on('ingredients')
                ->onDelete('restrict');
            $table->foreign('unit_id')
                ->references('id')
                ->on('units')
                ->onDelete('restrict');
            $table->unique(
                ['recipe_id', 'ingredient_id'],
                'recipe_ingredients_unique'
            );
            $table->index('recipe_id');
            $table->index('ingredient_id');
            $table->index('unit_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recipe_ingredients');
    }
};
