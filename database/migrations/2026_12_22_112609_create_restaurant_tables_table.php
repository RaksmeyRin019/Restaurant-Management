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
        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->foreign('branch_id')
                ->references('id')
                ->on('branches')
                ->onDelete('restrict');
            $table->string('table_number', 50);
            $table->string('name')->nullable();
            $table->unsignedSmallInteger('capacity')->default(2);
            $table->string('floor', 100)->nullable();
            $table->string('zone', 100)->nullable();
            $table->string('qr_token', 100)->unique();
            $table->string('status', 30)->default('available');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(
                ['branch_id', 'table_number'],
                'restaurant_tables_branch_number_unique'
            );
            $table->index(
                ['branch_id', 'status'],
                'restaurant_tables_branch_status_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('restaurant_tables');
    }
};
