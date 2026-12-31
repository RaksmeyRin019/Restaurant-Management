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
        Schema::create('table_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('restaurant_table_id');
            $table->foreign('restaurant_table_id')
                ->references('id')
                ->on('restaurant_tables')
                ->onDelete('restrict');
            $table->string('session_number', 50);
            $table->string('customer_name')->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->unsignedSmallInteger('guest_count')->default(1);
            $table->string('status', 30)->default('active');
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedBigInteger('opened_by')->nullable();
            $table->foreign('opened_by')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(
                'session_number',
                'table_sessions_number_unique'
            );
            $table->index(
                ['restaurant_table_id', 'status'],
                'table_sessions_table_status_index'
            );
            $table->index('opened_by');
            $table->index('started_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('table_sessions');
    }
};
