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
        // 1. Tasks table me naya column
        if (Schema::hasTable('tasks') && !Schema::hasColumn('tasks', 'is_strict_my_data')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->boolean('is_strict_my_data')->default(0)->after('allocation_mode')->comment('1 = Strictly assign their own mapped data only');
            });
        }

        // 2. Auto Task Settings table me naya column
        if (Schema::hasTable('auto_task_settings') && !Schema::hasColumn('auto_task_settings', 'is_strict_my_data')) {
            Schema::table('auto_task_settings', function (Blueprint $table) {
                $table->boolean('is_strict_my_data')->default(0)->after('allocation_mode')->comment('1 = Strictly assign their own mapped data only');
            });
        }

        // 3. Interested Customers table me rotation track karne ke liye column
        if (Schema::hasTable('interested_customers') && !Schema::hasColumn('interested_customers', 'rotation_count')) {
            Schema::table('interested_customers', function (Blueprint $table) {
                $table->integer('rotation_count')->default(0)->after('assigned_telecaller')->comment('Tracks how many times data is rotated on Wednesday');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('tasks') && Schema::hasColumn('tasks', 'is_strict_my_data')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->dropColumn('is_strict_my_data');
            });
        }

        if (Schema::hasTable('auto_task_settings') && Schema::hasColumn('auto_task_settings', 'is_strict_my_data')) {
            Schema::table('auto_task_settings', function (Blueprint $table) {
                $table->dropColumn('is_strict_my_data');
            });
        }

        if (Schema::hasTable('interested_customers') && Schema::hasColumn('interested_customers', 'rotation_count')) {
            Schema::table('interested_customers', function (Blueprint $table) {
                $table->dropColumn('rotation_count');
            });
        }
    }
};