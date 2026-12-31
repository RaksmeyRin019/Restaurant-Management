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
        Schema::create('kitchen_order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_item_id');
            $table->foreign('order_item_id')
                ->references('id')
                ->on('order_items')
                ->onDelete('restrict');
            $table->string('status', 30)->default('pending');
            $table->decimal('quantity', 18, 4);
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->foreign('assigned_to')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');
            $table->unsignedInteger('priority')->default(0);
            $table->text('kitchen_notes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamps();
            $table->index('order_item_id');
            $table->index('status');
            $table->index('assigned_to');
            $table->index(
                ['status', 'priority'],
                'kitchen_items_status_priority_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kitchen_order_items');
    }
};
