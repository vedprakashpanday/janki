<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_visits', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable()->after('employee_id');
        });

        // Purane records me phase_id ke basis par project_id backfill karein
        DB::statement("
            UPDATE site_visits sv
            INNER JOIN phases p ON sv.phase_id = p.id
            SET sv.project_id = p.project_id
            WHERE sv.project_id IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('site_visits', function (Blueprint $table) {
            $table->dropColumn('project_id');
        });
    }
};
