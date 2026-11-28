<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::table('agents', function (Blueprint $table) {
        if (Schema::hasColumn('agents', 'father_spouse_name') && !Schema::hasColumn('agents', 'father_name')) {
            $table->renameColumn('father_spouse_name', 'father_name');
        }
        if (Schema::hasColumn('agents', 'nominee_so_do_wo') && !Schema::hasColumn('agents', 'nominee_father_name')) {
            $table->renameColumn('nominee_so_do_wo', 'nominee_father_name');
        }
        if (!Schema::hasColumn('agents', 'spouse_name')) {
            $table->text('spouse_name')->nullable()->after('marital_status');
        }
    });
}

public function down(): void
{
    Schema::table('agents', function (Blueprint $table) {
        if (Schema::hasColumn('agents', 'father_name') && !Schema::hasColumn('agents', 'father_spouse_name')) {
            $table->renameColumn('father_name', 'father_spouse_name');
        }
        if (Schema::hasColumn('agents', 'nominee_father_name') && !Schema::hasColumn('agents', 'nominee_so_do_wo')) {
            $table->renameColumn('nominee_father_name', 'nominee_so_do_wo');
        }
        if (Schema::hasColumn('agents', 'spouse_name')) {
            $table->dropColumn('spouse_name');
        }
    });
}
};
