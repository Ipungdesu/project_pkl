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
        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->index(
                ['category', 'action', 'created_at'],
                'activity_logs_category_action_created_at_index',
            );
            $table->index(
                ['user_id', 'category', 'action', 'created_at', 'id'],
                'activity_logs_user_category_action_created_at_id_index',
            );
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index(['status', 'locked_until'], 'users_status_locked_until_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_status_locked_until_index');
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropIndex('activity_logs_user_category_action_created_at_id_index');
            $table->dropIndex('activity_logs_category_action_created_at_index');
        });
    }
};
