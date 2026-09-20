<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_emi_plans', function (Blueprint $table) {
            // Naye Columns Add Karein
            $table->unsignedBigInteger('property_category_id')->nullable()->after('phase_id');
            $table->integer('tenure_from')->default(1)->after('plan_name');
            $table->integer('tenure_to')->default(12)->after('tenure_from');
            $table->enum('dp_type', ['percent', 'flat'])->default('percent')->after('rate_discount_per_sqft');
            $table->decimal('dp_value', 15, 2)->default(0)->after('dp_type');
        });
    }

    public function down(): void
    {
        Schema::table('property_emi_plans', function (Blueprint $table) {
            $table->dropColumn(['property_category_id', 'tenure_from', 'tenure_to', 'dp_type', 'dp_value']);
        });
    }
};