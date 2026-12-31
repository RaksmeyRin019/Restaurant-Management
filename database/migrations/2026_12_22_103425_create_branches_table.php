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
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('restaurant_id');
            $table->foreign('restaurant_id')
                ->references('id')
                ->on('restaurants')
                ->onDelete('restrict');
            $table->string('name');
            $table->string('branch_code', 30);
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('timezone', 64)
                ->default('Asia/Phnom_Penh');
            $table->string('status', 20)
                ->default('active');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(
                ['restaurant_id', 'branch_code'],
                'branches_restaurant_code_unique'
            );
            $table->index(
                ['restaurant_id', 'status'],
                'branches_restaurant_status_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
