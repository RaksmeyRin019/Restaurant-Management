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
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('abbreviation', 20);
            $table->string('unit_type', 30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(
                'abbreviation',
                'units_abbreviation_unique'
            );
            $table->index(
                ['unit_type', 'is_active'],
                'units_type_active_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
