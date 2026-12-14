<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('declaration_forms', function (Blueprint $table) {
            $table->date('submission_date')->nullable()->after('managing_director_id');
        });
    }

    public function down(): void
    {
        Schema::table('declaration_forms', function (Blueprint $table) {
            $table->dropColumn('submission_date');
        });
    }
};
