<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Unit me Subtype add karna taaki Map par Plot aur Villa alag pehchane jayein
        Schema::table('property_units', function (Blueprint $table) {
            $table->unsignedBigInteger('property_sub_type_id')->nullable()->after('property_category_id');
        });

        // Rates table me Subtype add karna (Simplex ka rate alag, Duplex ka alag)
        Schema::table('property_rates', function (Blueprint $table) {
            $table->unsignedBigInteger('property_sub_type_id')->nullable()->after('property_area_id');
        });

        // Bookings table ko update karna
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('property_category_id')->nullable()->after('phase_id');
            $table->unsignedBigInteger('property_sub_type_id')->nullable()->after('property_category_id');
            
            // Purane single-member columns hata rahe hain kyunki ab Naya Pivot table kaam karega
            $table->dropColumn([
                'discount_from_designation', 
                'discount_to_designation', 
                'discount_type', 
                'cadre_discount_percentage'
            ]);
        });
    }

    public function down(): void
    {
        // Rollback rules if needed
    }
};