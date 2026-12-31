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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('order_id');
            $table->foreign('order_id')
                ->references('id')
                ->on('orders')
                ->onDelete('restrict');

            $table->string('payment_number', 100)->unique();

            $table->string('payment_method', 30);
            $table->string('status', 30)->default('pending');
            $table->string('currency', 3)->default('USD');

            $table->decimal('amount', 18, 4);
            $table->decimal('paid_amount', 18, 4)->default(0);
            $table->decimal('refunded_amount', 18, 4)->default(0);

            $table->string('provider', 100)->nullable();
            $table->string('provider_transaction_id', 191)->nullable();
            $table->string('transaction_reference', 191)->nullable();

            $table->text('payment_description')->nullable();

            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();

            $table->unsignedBigInteger('verified_by')->nullable();
            $table->foreign('verified_by')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');

            $table->unsignedBigInteger('received_by')->nullable();
            $table->foreign('received_by')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');

            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            // Indexes
            $table->index(['order_id', 'status']);
            $table->index('payment_method');
            $table->index('provider_transaction_id');
            $table->index('paid_at');

            // Prevent duplicate transaction references per provider.
            $table->unique(
                ['provider', 'transaction_reference'],
                'payments_provider_transaction_reference_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
