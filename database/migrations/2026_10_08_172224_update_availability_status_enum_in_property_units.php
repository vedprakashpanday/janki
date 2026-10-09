<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 'locked' ko ENUM list me add kar rahe hain
        DB::statement("ALTER TABLE property_units MODIFY COLUMN availability_status ENUM('available', 'booked', 'hold', 'locked') DEFAULT 'available'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert karne ke liye
        DB::statement("ALTER TABLE property_units MODIFY COLUMN availability_status ENUM('available', 'booked', 'hold') DEFAULT 'available'");
    }
};