<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up()
{
    Schema::table('interested_customers', function (Blueprint $table) {
        $table->unsignedBigInteger('project_id')->nullable()->after('branch_id');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('interested_customers', function (Blueprint $table) {
            //
        });
    }
};
