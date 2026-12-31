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
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id');
            $table->foreign('payment_id')
                ->references('id')
                ->on('payments')
                ->onDelete('restrict');
            $table->string('provider', 100);
            $table->string('provider_transaction_id', 191)->nullable();
            $table->string('transaction_reference', 191)->nullable();
            $table->string('transaction_type', 30)->default('initiate');
            $table->string('status', 30)->default('pending');
            $table->string('currency', 3)->default('USD');
            $table->decimal('amount', 18, 4);
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->string('provider_response_code', 100)->nullable();
            $table->text('provider_response_message')->nullable();
            $table->json('response_data')->nullable();
            $table->timestamp('initiated_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index('payment_id');
            $table->index('provider_transaction_id');
            $table->index('transaction_reference');
            $table->index(['provider', 'status']);
            $table->index('verified_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
