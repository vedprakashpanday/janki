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
        Schema::table('property_areas', function (Blueprint $table) {
            // Adding 'front' and 'length' columns with DECIMAL(10,2)
            $table->decimal('front', 10, 2)->nullable()->after('property_category_id');
            $table->decimal('length', 10, 2)->nullable()->after('front');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('property_areas', function (Blueprint $table) {
            // Drop the columns if rollback is triggered
            $table->dropColumn(['front', 'length']);
        });
    }
};