<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (Schema::hasColumn('members', 'so_do_name')) {
                $table->renameColumn('so_do_name', 'father_name');
            }
            if (Schema::hasColumn('members', 'nominee_so_do_wo')) {
                $table->renameColumn('nominee_so_do_wo', 'nominee_father_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (Schema::hasColumn('members', 'father_name')) {
                $table->renameColumn('father_name', 'so_do_name');
            }
            if (Schema::hasColumn('members', 'nominee_father_name')) {
                $table->renameColumn('nominee_father_name', 'nominee_so_do_wo');
            }
        });
    }
};