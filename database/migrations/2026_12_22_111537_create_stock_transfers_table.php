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
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('from_warehouse_id');
            $table->foreign('from_warehouse_id')
                ->references('id')
                ->on('warehouses')
                ->onDelete('restrict');
            $table->unsignedBigInteger('to_warehouse_id');
            $table->foreign('to_warehouse_id')
                ->references('id')
                ->on('warehouses')
                ->onDelete('restrict');
            $table->string('transfer_number', 50);
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('draft');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');
            $table->unsignedBigInteger('shipped_by')->nullable();
            $table->foreign('shipped_by')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');
            $table->unsignedBigInteger('received_by')->nullable();
            $table->foreign('received_by')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(
                'transfer_number',
                'stock_transfers_number_unique'
            );
            $table->index(
                ['from_warehouse_id', 'status'],
                'stock_transfers_from_status_index'
            );
            $table->index(
                ['to_warehouse_id', 'status'],
                'stock_transfers_to_status_index'
            );
            $table->index('created_by');
            $table->index('shipped_by');
            $table->index('received_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
    }
};
