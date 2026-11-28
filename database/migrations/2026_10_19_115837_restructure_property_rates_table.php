<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('property_rates', function (Blueprint $table) {
            // 1. Purane Area ID ki foreign key aur column drop karna
            $table->dropForeign(['property_area_id']);
            $table->dropColumn('property_area_id');

            // 2. Naye Columns add karna (Type aur Category)
            $table->unsignedBigInteger('property_type_id')->nullable()->after('project_id');
            $table->unsignedBigInteger('property_category_id')->nullable()->after('property_type_id');

            // 3. Nayi Foreign Keys lagana
            $table->foreign('property_type_id')->references('id')->on('property_types')->onDelete('cascade');
            $table->foreign('property_category_id')->references('id')->on('property_categories')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('property_rates', function (Blueprint $table) {
            $table->dropForeign(['property_type_id']);
            $table->dropForeign(['property_category_id']);
            $table->dropColumn(['property_type_id', 'property_category_id']);

            $table->unsignedBigInteger('property_area_id')->nullable()->after('project_id');
            $table->foreign('property_area_id')->references('id')->on('property_areas')->onDelete('cascade');
        });
    }
};