<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. created_by ko BIGINT se VARCHAR(100) karo taaki member_id store ho sake
        DB::statement("ALTER TABLE `adm_regist` MODIFY `created_by` VARCHAR(100) NULL");

        // 2. Purane numeric created_by (e.g. '24') ko unke employee ke member_id se backfill karo
        DB::statement("
            UPDATE `adm_regist` AS target
            INNER JOIN `adm_regist` AS creator ON target.created_by = CAST(creator.id AS CHAR)
            SET target.created_by = creator.member_id
            WHERE target.created_by IS NOT NULL
              AND target.created_by REGEXP '^[0-9]+$'
              AND creator.member_id IS NOT NULL
        ");
    }

    public function down(): void
    {
        // Rollback safe (column type string hi rehne dena safe hai)
    }
};
