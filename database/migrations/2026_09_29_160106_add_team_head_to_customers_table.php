<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up()
{
    Schema::table('customers', function (Blueprint $table) {
        $table->string('team_head')->nullable()->after('member_id');
        $table->string('declaration_token')->nullable()->after('team_head');
    });
}
public function down()
{
    Schema::table('customers', function (Blueprint $table) {
        $table->dropColumn(['team_head', 'declaration_token']);
    });
}
};
