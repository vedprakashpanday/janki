<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('booking_cadre_discounts') && Schema::hasColumn('booking_cadre_discounts', 'associate_member_id')) {
            DB::statement('ALTER TABLE booking_cadre_discounts MODIFY associate_member_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('booking_cadre_discounts') && Schema::hasColumn('booking_cadre_discounts', 'associate_member_id')) {
            DB::statement('ALTER TABLE booking_cadre_discounts MODIFY associate_member_id BIGINT UNSIGNED NOT NULL');
        }
    }
};