<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'signature_photo')) {
                $table->string('signature_photo')->nullable()->after('passport_photo');
            }
            if (!Schema::hasColumn('customers', 'nom_signature_photo')) {
                $table->string('nom_signature_photo')->nullable()->after('nom_passport_photo');
            }
            if (!Schema::hasColumn('customers', 'kyc_pdf')) {
                $table->string('kyc_pdf')->nullable()->after('otherdoc');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['signature_photo', 'nom_signature_photo', 'kyc_pdf']);
        });
    }
};
