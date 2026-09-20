<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('property_units', function (Blueprint $table) {
            $table->json('original_map_coordinates')->nullable()->after('map_coordinates');
            $table->json('original_boundaries')->nullable()->after('boundaries');
        });
    }

    public function down()
    {
        Schema::table('property_units', function (Blueprint $table) {
            $table->dropColumn(['original_map_coordinates', 'original_boundaries']);
        });
    }
};
