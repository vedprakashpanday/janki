<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Manual Tasks table me column add karna
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('allocation_mode', 50)->default('mixed')->after('phase_id')->comment('mixed, priority_only, fresh_only');
        });

        // Auto Task Settings table me column add karna
        Schema::table('auto_task_settings', function (Blueprint $table) {
            $table->string('allocation_mode', 50)->default('mixed')->after('phase_id')->comment('mixed, priority_only, fresh_only');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('allocation_mode');
        });

        Schema::table('auto_task_settings', function (Blueprint $table) {
            $table->dropColumn('allocation_mode');
        });
    }
};