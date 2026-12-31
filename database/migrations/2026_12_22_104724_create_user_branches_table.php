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
        Schema::table('user_branches', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('branch_id');
            $table->boolean('is_default')->default(false);
            $table->string('status', 20)->default('active');

            $table->foreign('user_id', 'user_branches_user_id_foreign')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');

            $table->foreign('branch_id', 'user_branches_branch_id_foreign')
                ->references('id')
                ->on('branches')
                ->onDelete('restrict');

            $table->unique(
                ['user_id', 'branch_id'],
                'user_branches_user_branch_unique'
            );

            $table->index(
                ['user_id', 'status'],
                'user_branches_user_status_index'
            );

            $table->index(
                ['branch_id', 'status'],
                'user_branches_branch_status_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_branches', function (Blueprint $table) {
            $table->dropForeign('user_branches_user_id_foreign');
            $table->dropForeign('user_branches_branch_id_foreign');

            $table->dropUnique('user_branches_user_branch_unique');
            $table->dropIndex('user_branches_user_status_index');
            $table->dropIndex('user_branches_branch_status_index');

            $table->dropColumn([
                'user_id',
                'branch_id',
                'is_default',
                'status',
            ]);
        });
    }
};
