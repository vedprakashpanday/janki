<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landowners', function (Blueprint $table) {
            if (!Schema::hasColumn('landowners', 'father_name')) {
                $table->string('father_name')->nullable()->after('land_owner_name');
            }
            if (!Schema::hasColumn('landowners', 'gender')) {
                $table->string('gender', 20)->nullable()->after('father_name');
            }
            if (!Schema::hasColumn('landowners', 'marital_status')) {
                $table->string('marital_status', 20)->nullable()->after('gender');
            }
            if (!Schema::hasColumn('landowners', 'spouse_name')) {
                $table->string('spouse_name')->nullable()->after('marital_status');
            }
            if (!Schema::hasColumn('landowners', 'anniversary_date')) {
                $table->date('anniversary_date')->nullable()->after('spouse_name');
            }
            if (!Schema::hasColumn('landowners', 'halka')) {
                $table->string('halka')->nullable();
            }
            if (!Schema::hasColumn('landowners', 'jamabandi_old')) {
                $table->string('jamabandi_old')->nullable();
            }
            if (!Schema::hasColumn('landowners', 'jamabandi_computerized')) {
                $table->string('jamabandi_computerized')->nullable();
            }
            if (!Schema::hasColumn('landowners', 'agree_date')) {
                $table->date('agree_date')->nullable();
            }
            if (!Schema::hasColumn('landowners', 'nominee_father_name')) {
                $table->string('nominee_father_name')->nullable();
            }
            if (!Schema::hasColumn('landowners', 'nominee_address_json')) {
                $table->text('nominee_address_json')->nullable();
            }
            if (!Schema::hasColumn('landowners', 'approved_by')) {
                $table->string('approved_by')->nullable();
            }
            if (!Schema::hasColumn('landowners', 'deleted_by')) {
                $table->string('deleted_by')->nullable();
            }
            if (!Schema::hasColumn('landowners', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    public function down(): void
    {
        Schema::table('landowners', function (Blueprint $table) {
            $cols = [
                'nominee_father_name',
                'nominee_address_json',
                'approved_by',
                'deleted_by',
                'deleted_at'
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('landowners', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
