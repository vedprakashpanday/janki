<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('attendance_time_windows', function (Blueprint $table) {
            // Naye columns ko branch_id ke baad add kar rahe hain
            $table->date('start_date')->nullable()->after('branch_id');
            $table->date('end_date')->nullable()->after('start_date');
        });
    }

    public function down()
    {
        Schema::table('attendance_time_windows', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'end_date']);
        });
    }
};