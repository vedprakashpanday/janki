<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ledgers', 'description')) {
            Schema::table('ledgers', function (Blueprint $table) {
                $table->text('description')->nullable()->after('ledger_name');
            });
        }

        if (!Schema::hasColumn('tbl_ledgers', 'description')) {
            Schema::table('tbl_ledgers', function (Blueprint $table) {
                $table->text('description')->nullable()->after('ledger_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ledgers', 'description')) {
            Schema::table('ledgers', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }

        if (Schema::hasColumn('tbl_ledgers', 'description')) {
            Schema::table('tbl_ledgers', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }
    }
};
