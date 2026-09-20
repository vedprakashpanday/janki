<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('weekly_off_day', 20)->default('Tuesday')->after('mem_status');
            $table->string('spouse_name', 100)->nullable()->after('marital_status');
        });
    }

    public function down()
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['weekly_off_day', 'spouse_name']);
        });
    }
};