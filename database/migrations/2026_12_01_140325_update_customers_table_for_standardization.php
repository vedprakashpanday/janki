<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Row size limit (65535 bytes) free karne ke liye chhote columns ko VARCHAR(50) karo
        DB::statement("
            ALTER TABLE `customers`
            MODIFY `gender` VARCHAR(50) NULL,
            MODIFY `marital_status` VARCHAR(50) NULL,
            MODIFY `nationality` VARCHAR(50) NOT NULL DEFAULT 'Indian',
            MODIFY `pincode` VARCHAR(20) NULL,
            MODIFY `nominee_pincode` VARCHAR(20) NULL,
            MODIFY `pan_number` VARCHAR(20) NULL,
            MODIFY `nominee_pan` VARCHAR(20) NULL,
            MODIFY `account_type` VARCHAR(50) NULL,
            MODIFY `ifsc_code` VARCHAR(30) NULL
        ");

        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'nominee_so_do_wo') && !Schema::hasColumn('customers', 'nominee_father_name')) {
                $table->renameColumn('nominee_so_do_wo', 'nominee_father_name');
            } elseif (!Schema::hasColumn('customers', 'nominee_father_name')) {
                $table->string('nominee_father_name', 150)->nullable()->after('nominee_relation');
            }

            if (!Schema::hasColumn('customers', 'nominee_address_json')) {
                $table->json('nominee_address_json')->nullable()->after('nominee_address');
            }

            if (!Schema::hasColumn('customers', 'approved_by')) {
                $table->string('approved_by', 100)->nullable()->after('status');
            }

            if (!Schema::hasColumn('customers', 'deleted_by')) {
                $table->string('deleted_by', 100)->nullable()->after('approved_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'nominee_father_name') && !Schema::hasColumn('customers', 'nominee_so_do_wo')) {
                $table->renameColumn('nominee_father_name', 'nominee_so_do_wo');
            }
            if (Schema::hasColumn('customers', 'nominee_address_json')) {
                $table->dropColumn('nominee_address_json');
            }
            if (Schema::hasColumn('customers', 'approved_by')) {
                $table->dropColumn('approved_by');
            }
            if (Schema::hasColumn('customers', 'deleted_by')) {
                $table->dropColumn('deleted_by');
            }
        });
    }
};
