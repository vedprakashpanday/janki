<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('property_units', function (Blueprint $table) {
            // Virtual columns for non-destructive map slicing
            $table->decimal('virtual_area', 12, 2)->nullable()->after('property_area_id');
            $table->json('virtual_boundaries')->nullable()->after('boundaries');
            $table->json('virtual_map_coordinates')->nullable()->after('map_coordinates');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('property_units', function (Blueprint $table) {
            $table->dropColumn([
                'virtual_area', 
                'virtual_boundaries', 
                'virtual_map_coordinates'
            ]);
        });
    }
};