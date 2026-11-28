<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('adm_regist', function (Blueprint $table) {
            // communication_address ke theek baad naya column add kar rahe hain
            $table->text('correspondence_address')->nullable()->after('communication_address');
        });
    }

    public function down()
    {
        Schema::table('adm_regist', function (Blueprint $table) {
            $table->dropColumn('correspondence_address');
        });
    }
};