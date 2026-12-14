<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tds_settings', function (Blueprint $table) {
            $table->decimal('site_visit_amount', 10, 2)->nullable()->after('date_to');
            $table->date('sv_date_from')->nullable()->after('site_visit_amount');
            $table->date('sv_date_to')->nullable()->after('sv_date_from');
        });
    }

    public function down(): void
    {
        Schema::table('tds_settings', function (Blueprint $table) {
            $table->dropColumn(['site_visit_amount', 'sv_date_from', 'sv_date_to']);
        });
    }
};
