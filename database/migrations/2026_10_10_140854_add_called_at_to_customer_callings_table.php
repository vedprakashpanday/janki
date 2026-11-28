<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('customer_callings', function (Blueprint $table) {
            // call_time ke baad called_at column add kar rahe hain
            $table->date('called_at')->nullable()->after('call_time');
        });
    }

    public function down()
    {
        Schema::table('customer_callings', function (Blueprint $table) {
            $table->dropColumn('called_at');
        });
    }
};