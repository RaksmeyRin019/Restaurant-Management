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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('restaurant_id');
            $table->foreign('restaurant_id')
                ->references('id')
                ->on('restaurants')
                ->onDelete('restrict');
            $table->unsignedBigInteger('branch_id');
            $table->foreign('branch_id')
                ->references('id')
                ->on('branches')
                ->onDelete('restrict');
            $table->unsignedBigInteger('restaurant_table_id')->nullable();
            $table->foreign('restaurant_table_id')
                ->references('id')
                ->on('restaurant_tables')
                ->onDelete('restrict');
            $table->unsignedBigInteger('table_session_id')->nullable();
            $table->foreign('table_session_id')
                ->references('id')
                ->on('table_sessions')
                ->onDelete('restrict');
            $table->string('order_number', 50);
            $table->string('order_source', 30)->default('pos');
            $table->string('order_type', 30)->default('dine_in');
            $table->string('customer_name')->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->decimal('subtotal', 18, 4)->default(0);
            $table->decimal('discount_amount', 18, 4)->default(0);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('service_charge', 18, 4)->default(0);
            $table->decimal('grand_total', 18, 4)->default(0);
            $table->string('status', 30)->default('pending');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');
            $table->text('notes')->nullable();
            $table->timestamp('ordered_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(
                ['restaurant_id', 'order_number'],
                'orders_restaurant_number_unique'
            );
            $table->index(
                ['branch_id', 'status'],
                'orders_branch_status_index'
            );
            $table->index(
                ['branch_id', 'ordered_at'],
                'orders_branch_date_index'
            );
            $table->index('restaurant_table_id');
            $table->index('table_session_id');
            $table->index('created_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
