<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('adm_regist', function (Blueprint $table) {
            $table->string('weekly_off_day', 20)->default('Tuesday')->after('emp_status');
        });
    }

    public function down()
    {
        Schema::table('adm_regist', function (Blueprint $table) {
            $table->dropColumn('weekly_off_day');
        });
    }
};
