<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Changing ENUM to VARCHAR(255) to allow dynamic map entities
        DB::statement("ALTER TABLE property_units MODIFY COLUMN entity_type VARCHAR(255) NOT NULL DEFAULT 'plot'");
    }

    public function down(): void
    {
        // Reverting back to ENUM (Fallback)
        DB::statement("ALTER TABLE property_units MODIFY COLUMN entity_type ENUM('plot','road','park','temple','mosque','commercial','future_extension','other') NOT NULL DEFAULT 'plot'");
    }
};