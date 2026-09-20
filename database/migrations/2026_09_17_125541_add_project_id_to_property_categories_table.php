<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('property_categories', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable()->after('branch_id');
        });
    }

    public function down()
    {
        Schema::table('property_categories', function (Blueprint $table) {
            $table->dropColumn('project_id');
        });
    }
};