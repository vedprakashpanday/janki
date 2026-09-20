<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Naya column add karna
        Schema::table('property_units', function (Blueprint $table) {
            $table->string('display_unit_number')->nullable()->after('unit_number');
        });

        // 2. Purane data me unit_number ki value ko display_unit_number me copy karna
        DB::statement('UPDATE property_units SET display_unit_number = unit_number');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('property_units', function (Blueprint $table) {
            $table->dropColumn('display_unit_number');
        });
    }
};