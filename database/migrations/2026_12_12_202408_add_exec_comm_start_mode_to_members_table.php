<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (!Schema::hasColumn('members', 'exec_comm_start_mode')) {
                $table->enum('exec_comm_start_mode', ['dob', 'doj'])
                    ->default('dob')
                    ->after('designation_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (Schema::hasColumn('members', 'exec_comm_start_mode')) {
                $table->dropColumn('exec_comm_start_mode');
            }
        });
    }
};
