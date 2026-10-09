<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Check if column does not exist before adding
            if (!Schema::hasColumn('bookings', 'property_type_id')) {
                $table->unsignedBigInteger('property_type_id')->nullable()->after('phase_id');
            }
            if (!Schema::hasColumn('bookings', 'std_discount_percent')) {
                $table->decimal('std_discount_percent', 5, 2)->default(0.00)->after('base_amount');
            }
            if (!Schema::hasColumn('bookings', 'std_discount_amount')) {
                $table->decimal('std_discount_amount', 15, 2)->default(0.00)->after('std_discount_percent');
            }
            if (!Schema::hasColumn('bookings', 'custom_emi_months')) {
                $table->integer('custom_emi_months')->nullable()->after('emi_plan_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'property_type_id', 
                'std_discount_percent', 
                'std_discount_amount', 
                'custom_emi_months'
            ]);
        });
    }
};