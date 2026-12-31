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
        Schema::create('unit_conversions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('from_unit_id');
            $table->foreign('from_unit_id')
                ->references('id')
                ->on('units')
                ->onDelete('restrict');
            $table->unsignedBigInteger('to_unit_id');
            $table->foreign('to_unit_id')
                ->references('id')
                ->on('units')
                ->onDelete('restrict');
            $table->decimal('conversion_factor', 20, 8);
            $table->timestamps();
            $table->unique(
                ['from_unit_id', 'to_unit_id'],
                'unit_conversions_from_to_unique'
            );
            $table->index(
                'to_unit_id',
                'unit_conversions_to_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('unit_conversions');
    }
};
