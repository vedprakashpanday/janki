<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            if (!Schema::hasColumn('vendors', 'created_by_type')) {
                $table->string('created_by_type', 150)->nullable()->after('created_by');
                $table->index(['created_by', 'created_by_type'], 'vendors_creator_index');
            }
            if (!Schema::hasColumn('vendors', 'spouse_name')) {
                $table->string('spouse_name', 255)->nullable()->after('marital_status');
            }
        });

        // contact_no ko nullable karo taaki sirf Aadhaar ya sirf Mobile dono case allow hon
        DB::statement("ALTER TABLE `vendors` MODIFY `contact_no` VARCHAR(255) NULL");
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            if (Schema::hasColumn('vendors', 'created_by_type')) {
                $table->dropIndex('vendors_creator_index');
                $table->dropColumn('created_by_type');
            }
            if (Schema::hasColumn('vendors', 'spouse_name')) {
                $table->dropColumn('spouse_name');
            }
        });
    }
};
