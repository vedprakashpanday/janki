<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('adm_regist', function (Blueprint $table) {
            $table->renameColumn('father_spouse_name', 'father_name');
            $table->string('appointment_letter')->nullable();
            $table->string('invitation_letter')->nullable();
        });
    }

    public function down()
    {
        Schema::table('adm_regist', function (Blueprint $table) {
            $table->renameColumn('father_name', 'father_spouse_name');
            $table->dropColumn(['appointment_letter', 'invitation_letter']);
        });
    }
};