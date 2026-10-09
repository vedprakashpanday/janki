<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. interested_customers table me column add karna
        Schema::table('interested_customers', function (Blueprint $table) {
            if (!Schema::hasColumn('interested_customers', 'probability')) {
                $table->integer('probability')->default(0)->after('budget');
            }
        });

        // 2. telecaller_allocations table me column add karna
        Schema::table('telecaller_allocations', function (Blueprint $table) {
            if (!Schema::hasColumn('telecaller_allocations', 'probability')) {
                $table->integer('probability')->default(0)->after('remark');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('interested_customers', function (Blueprint $table) {
            if (Schema::hasColumn('interested_customers', 'probability')) {
                $table->dropColumn('probability');
            }
        });

        Schema::table('telecaller_allocations', function (Blueprint $table) {
            if (Schema::hasColumn('telecaller_allocations', 'probability')) {
                $table->dropColumn('probability');
            }
        });
    }
};