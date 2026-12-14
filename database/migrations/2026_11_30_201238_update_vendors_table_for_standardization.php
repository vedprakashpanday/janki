<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            if (Schema::hasColumn('vendors', 'father_spouse_name') && !Schema::hasColumn('vendors', 'father_name')) {
                $table->renameColumn('father_spouse_name', 'father_name');
            } elseif (!Schema::hasColumn('vendors', 'father_name')) {
                $table->string('father_name')->nullable()->after('full_name');
            }

            if (Schema::hasColumn('vendors', 'nominee_so_do_wo') && !Schema::hasColumn('vendors', 'nominee_father_name')) {
                $table->renameColumn('nominee_so_do_wo', 'nominee_father_name');
            } elseif (!Schema::hasColumn('vendors', 'nominee_father_name')) {
                $table->string('nominee_father_name')->nullable()->after('nominee_relation');
            }

            if (!Schema::hasColumn('vendors', 'nominee_address_json')) {
                $table->json('nominee_address_json')->nullable()->after('nominee_address');
            }

            if (!Schema::hasColumn('vendors', 'approved_by')) {
                $table->string('approved_by')->nullable()->after('vendor_status');
            }

            if (!Schema::hasColumn('vendors', 'deleted_by')) {
                $table->string('deleted_by')->nullable()->after('approved_by');
            }

            if (!Schema::hasColumn('vendors', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // vendor_status ko 'pending' support karne ke liye string/enum update
        \Illuminate\Support\Facades\DB::statement(
            "ALTER TABLE `vendors` MODIFY COLUMN `vendor_status` VARCHAR(30) NOT NULL DEFAULT 'pending'"
        );
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            if (Schema::hasColumn('vendors', 'father_name') && !Schema::hasColumn('vendors', 'father_spouse_name')) {
                $table->renameColumn('father_name', 'father_spouse_name');
            }
            if (Schema::hasColumn('vendors', 'nominee_father_name') && !Schema::hasColumn('vendors', 'nominee_so_do_wo')) {
                $table->renameColumn('nominee_father_name', 'nominee_so_do_wo');
            }
            if (Schema::hasColumn('vendors', 'nominee_address_json')) {
                $table->dropColumn('nominee_address_json');
            }
            if (Schema::hasColumn('vendors', 'approved_by')) {
                $table->dropColumn('approved_by');
            }
            if (Schema::hasColumn('vendors', 'deleted_by')) {
                $table->dropColumn('deleted_by');
            }
            if (Schema::hasColumn('vendors', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
