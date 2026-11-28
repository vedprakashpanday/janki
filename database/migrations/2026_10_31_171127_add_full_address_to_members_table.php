<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('members', function (Blueprint $table) {
            // Naye columns add kar rahe hain
            $table->text('communication_address')->nullable()->after('mobile');
            $table->text('correspondence_address')->nullable()->after('communication_address');
        });
    }

    public function down()
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['communication_address', 'correspondence_address']);
        });
    }
};