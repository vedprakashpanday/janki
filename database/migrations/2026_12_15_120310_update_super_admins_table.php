<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Enum columns update
        DB::statement("ALTER TABLE super_admins MODIFY COLUMN marital_status ENUM('Unmarried', 'Married', 'Other') NOT NULL DEFAULT 'Unmarried'");
        DB::statement("ALTER TABLE super_admins MODIFY COLUMN status ENUM('active', 'inactive', 'pending') NOT NULL DEFAULT 'pending'");

        // 2. Purane columns safely drop karna (agar abhi tak drop nahi hue hain)
        $dropCols = [
            'father_spouse_name',
            'native_place',
            'communication_address',
            'city',
            'pincode',
            'account_holder_name',
            'account_no',
            'account_type',
            'bank_name',
            'ifsc_code',
            'nominee_address',
            'nominee_pincode',
            'nominee_state',
            'nominee_district',
        ];
        $existingToDrop = array_filter($dropCols, fn($col) => Schema::hasColumn('super_admins', $col));
        if (!empty($existingToDrop)) {
            Schema::table('super_admins', function (Blueprint $table) use ($existingToDrop) {
                $table->dropColumn(array_values($existingToDrop));
            });
        }

        // 3. Basic naye columns
        Schema::table('super_admins', function (Blueprint $table) {
            if (!Schema::hasColumn('super_admins', 'father_name')) {
                $table->string('father_name', 150)->nullable()->after('full_name');
            }
            if (!Schema::hasColumn('super_admins', 'spouse_name')) {
                $table->string('spouse_name', 150)->nullable()->after('marital_status');
            }
            if (!Schema::hasColumn('super_admins', 'is_draft')) {
                $table->boolean('is_draft')->default(false)->after('status');
            }
            if (!Schema::hasColumn('super_admins', 'current_step')) {
                $table->unsignedTinyInteger('current_step')->default(1)->after('is_draft');
            }
            if (!Schema::hasColumn('super_admins', 'same_as_comm_address')) {
                $table->boolean('same_as_comm_address')->default(false);
            }
            if (!Schema::hasColumn('super_admins', 'nom_same_as_comm_address')) {
                $table->boolean('nom_same_as_comm_address')->default(false);
            }
        });

        // 4. Address columns (varchar(100) taaki 65535 row limit kabhi cross na ho)
        $addressFields = [
            'comm_ward_house_no' => 100,
            'comm_mohalla_village' => 100,
            'comm_panchayat' => 100,
            'comm_post_office' => 100,
            'comm_police_station' => 100,
            'comm_block_circle' => 100,
            'comm_district' => 100,
            'comm_state' => 100,
            'comm_pincode' => 10,
            'comm_landmark' => 120,

            'corr_ward_house_no' => 100,
            'corr_mohalla_village' => 100,
            'corr_panchayat' => 100,
            'corr_post_office' => 100,
            'corr_police_station' => 100,
            'corr_block_circle' => 100,
            'corr_district' => 100,
            'corr_state' => 100,
            'corr_pincode' => 10,
            'corr_landmark' => 120,

            'nom_comm_ward_house_no' => 100,
            'nom_comm_mohalla_village' => 100,
            'nom_comm_panchayat' => 100,
            'nom_comm_post_office' => 100,
            'nom_comm_police_station' => 100,
            'nom_comm_block_circle' => 100,
            'nom_comm_district' => 100,
            'nom_comm_state' => 100,
            'nom_comm_pincode' => 10,
            'nom_comm_landmark' => 120,

            'nom_corr_ward_house_no' => 100,
            'nom_corr_mohalla_village' => 100,
            'nom_corr_panchayat' => 100,
            'nom_corr_post_office' => 100,
            'nom_corr_police_station' => 100,
            'nom_corr_block_circle' => 100,
            'nom_corr_district' => 100,
            'nom_corr_state' => 100,
            'nom_corr_pincode' => 10,
            'nom_corr_landmark' => 120,
        ];

        // Pehle jo already varchar(255) ban gaye hain unko shrink karna
        foreach ($addressFields as $col => $len) {
            if (Schema::hasColumn('super_admins', $col)) {
                DB::statement("ALTER TABLE super_admins MODIFY COLUMN `{$col}` VARCHAR({$len}) NULL");
            }
        }

        // Ab bache hue columns add karna
        Schema::table('super_admins', function (Blueprint $table) use ($addressFields) {
            foreach ($addressFields as $col => $len) {
                if (!Schema::hasColumn('super_admins', $col)) {
                    $table->string($col, $len)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        // Safe rollback
    }
};
