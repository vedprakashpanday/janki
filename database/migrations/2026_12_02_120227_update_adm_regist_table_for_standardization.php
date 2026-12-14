<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Row size limit (65535 bytes) safe rakhne ke liye
        DB::statement("
            ALTER TABLE `adm_regist`
            MODIFY `gender` VARCHAR(30) NULL,
            MODIFY `marital_status` VARCHAR(30) NULL,
            MODIFY `nationality` VARCHAR(50) NOT NULL DEFAULT 'Indian',
            MODIFY `blood_group` VARCHAR(20) NULL,
            MODIFY `pin_code` VARCHAR(20) NULL,
            MODIFY `nominee_pincode` VARCHAR(20) NULL,
            MODIFY `pan_no` VARCHAR(20) NULL,
            MODIFY `nominee_pan` VARCHAR(20) NULL
        ");

        Schema::table('adm_regist', function (Blueprint $table) {
            if (Schema::hasColumn('adm_regist', 'nominee_so_do_wo') && !Schema::hasColumn('adm_regist', 'nominee_father_name')) {
                $table->renameColumn('nominee_so_do_wo', 'nominee_father_name');
            } elseif (!Schema::hasColumn('adm_regist', 'nominee_father_name')) {
                $table->string('nominee_father_name', 150)->nullable()->after('nominee_relation');
            }

            if (!Schema::hasColumn('adm_regist', 'nominee_address_json')) {
                $table->json('nominee_address_json')->nullable()->after('nominee_address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('adm_regist', function (Blueprint $table) {
            if (Schema::hasColumn('adm_regist', 'nominee_father_name') && !Schema::hasColumn('adm_regist', 'nominee_so_do_wo')) {
                $table->renameColumn('nominee_father_name', 'nominee_so_do_wo');
            }
            if (Schema::hasColumn('adm_regist', 'nominee_address_json')) {
                $table->dropColumn('nominee_address_json');
            }
        });
    }
};