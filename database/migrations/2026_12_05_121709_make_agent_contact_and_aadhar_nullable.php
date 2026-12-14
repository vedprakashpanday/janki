<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `agents` MODIFY `contact_no` VARCHAR(255) NULL");
        DB::statement("ALTER TABLE `agents` MODIFY `aadhar_no` VARCHAR(255) NULL");
        DB::statement("ALTER TABLE `agents` MODIFY `alternate_no` VARCHAR(255) NULL");
    }

    public function down(): void
    {
        // Optional rollback
    }
};
