<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('privileged_accesses', function (Blueprint $table) {
            // NULL ya ["*"] = Full Admin, warna specific module permission_base slugs e.g. ["leads", "bookings"]
            $table->json('allowed_modules')->nullable()->after('user_type');
        });
    }

    public function down(): void
    {
        Schema::table('privileged_accesses', function (Blueprint $table) {
            $table->dropColumn('allowed_modules');
        });
    }
};