<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ledgers', 'applicable_for')) {
            Schema::table('ledgers', function (Blueprint $table) {
                $table->text('applicable_for')->nullable()->after('ledger_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ledgers', 'applicable_for')) {
            Schema::table('ledgers', function (Blueprint $table) {
                $table->dropColumn('applicable_for');
            });
        }
    }
};
