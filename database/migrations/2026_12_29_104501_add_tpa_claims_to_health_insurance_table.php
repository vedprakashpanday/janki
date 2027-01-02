<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('health_insurance', function (Blueprint $table) {
            $table->json('tpa_claims')->nullable()->after('has_tpa_claim');
        });
    }

    public function down(): void
    {
        Schema::table('health_insurance', function (Blueprint $table) {
            $table->dropColumn('tpa_claims');
        });
    }
};
