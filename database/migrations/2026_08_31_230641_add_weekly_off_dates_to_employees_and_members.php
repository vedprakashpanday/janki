<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // For Employees Table
        Schema::table('adm_regist', function (Blueprint $table) {
            $table->date('weekly_off_start_date')->nullable()->after('weekly_off_day');
            $table->date('weekly_off_end_date')->nullable()->after('weekly_off_start_date');
        });

        // For Members Table
        Schema::table('members', function (Blueprint $table) {
            $table->date('weekly_off_start_date')->nullable()->after('weekly_off_day');
            $table->date('weekly_off_end_date')->nullable()->after('weekly_off_start_date');
        });
    }

    public function down()
    {
        Schema::table('adm_regist', function (Blueprint $table) {
            $table->dropColumn(['weekly_off_start_date', 'weekly_off_end_date']);
        });
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['weekly_off_start_date', 'weekly_off_end_date']);
        });
    }
};