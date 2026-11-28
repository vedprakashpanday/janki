<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Existing columns rename (Purana data safe rahega)
        DB::statement("ALTER TABLE landowners CHANGE `relation_name` `father_name` VARCHAR(255) NULL");
        DB::statement("ALTER TABLE landowners CHANGE `jamabandi` `jamabandi_old` VARCHAR(255) NULL");

        // 2. Landowners table me naye columns add karein
        Schema::table('landowners', function (Blueprint $table) {
            // Personal Info: Gender, Marital Status, Spouse Name, Anniversary Date
            $table->string('gender', 20)->nullable()->after('father_name');
            $table->string('marital_status', 20)->nullable()->after('gender');
            $table->string('spouse_name')->nullable()->after('marital_status');
            $table->date('anniversary_date')->nullable()->after('spouse_name');

            // Land Info: Halka & Computerized Jamabandi
            $table->string('halka')->nullable()->after('branch_id');
            $table->string('jamabandi_computerized')->nullable()->after('jamabandi_old');
        });
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE landowners CHANGE `father_name` `relation_name` VARCHAR(255) NULL");
        DB::statement("ALTER TABLE landowners CHANGE `jamabandi_old` `jamabandi` VARCHAR(255) NULL");

        Schema::table('landowners', function (Blueprint $table) {
            $table->dropColumn([
                'gender',
                'marital_status',
                'spouse_name',
                'anniversary_date',
                'halka',
                'jamabandi_computerized',
            ]);
        });
    }
};