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
        Schema::create('cart_item_add_ons', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('cart_item_id');
            $table->foreign('cart_item_id')
                ->references('id')
                ->on('cart_items')
                ->onDelete('restrict');

            $table->unsignedBigInteger('add_on_id');
            $table->foreign('add_on_id')
                ->references('id')
                ->on('add_ons')
                ->onDelete('restrict');

            // Add-on information snapshot
            $table->string('add_on_name');

            $table->decimal('quantity', 18, 4)->default(1);
            $table->decimal('unit_price', 18, 4)->default(0);
            $table->decimal('total_price', 18, 4)->default(0);

            $table->timestamps();

            $table->index('cart_item_id');
            $table->index('add_on_id');

            $table->unique(
                ['cart_item_id', 'add_on_id'],
                'cart_item_add_ons_item_add_on_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cart_item_add_ons');
    }
};
