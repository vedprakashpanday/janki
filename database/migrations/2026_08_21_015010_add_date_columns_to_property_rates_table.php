<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_rates', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('rate_amount');
            $table->date('end_date')->nullable()->after('start_date');
        });

        // 🔥 SMART FIX: Purane existing rates ko zinda rakhne ke liye unki banne ki date ko start_date maan lenge
        DB::statement('UPDATE property_rates SET start_date = DATE(created_at) WHERE start_date IS NULL');
    }

    public function down(): void
    {
        Schema::table('property_rates', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'end_date']);
        });
    }
};