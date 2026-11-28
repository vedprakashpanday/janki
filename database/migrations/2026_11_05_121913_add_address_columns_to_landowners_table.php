<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up()
{
    Schema::table('landowners', function (Blueprint $table) {
        $table->text('communication_address')->nullable()->after('mobile2');
        $table->text('correspondence_address')->nullable()->after('communication_address');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('landowners', function (Blueprint $table) {
            //
        });
    }
};
