<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `landowners` MODIFY `status` VARCHAR(50) NOT NULL DEFAULT 'pending'");
        DB::statement("ALTER TABLE `landowners` MODIFY `lo_aadhar` VARCHAR(255) NULL");
        DB::statement("ALTER TABLE `landowners` MODIFY `mobile1` VARCHAR(255) NULL");
        DB::statement("ALTER TABLE `landowners` MODIFY `mobile2` VARCHAR(255) NULL");
    }

    public function down(): void {}
};
