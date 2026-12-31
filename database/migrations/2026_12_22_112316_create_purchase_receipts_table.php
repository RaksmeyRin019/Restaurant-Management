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
        Schema::create('purchase_receipts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_id');
            $table->foreign('purchase_id')
                ->references('id')
                ->on('purchases')
                ->onDelete('restrict');
            $table->unsignedBigInteger('warehouse_id');
            $table->foreign('warehouse_id')
                ->references('id')
                ->on('warehouses')
                ->onDelete('restrict');
            $table->string('receipt_number', 50);
            $table->string('supplier_delivery_note', 100)->nullable();
            $table->date('received_date');
            $table->string('status', 30)->default('draft');
            $table->unsignedBigInteger('received_by')->nullable();
            $table->foreign('received_by')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(
                'receipt_number',
                'purchase_receipts_number_unique'
            );
            $table->index(
                ['purchase_id', 'status'],
                'purchase_receipts_purchase_status_index'
            );
            $table->index(
                ['warehouse_id', 'received_date'],
                'purchase_receipts_warehouse_date_index'
            );
            $table->index('received_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_receipts');
    }
};
