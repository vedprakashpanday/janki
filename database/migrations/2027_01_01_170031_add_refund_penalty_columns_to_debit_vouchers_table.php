<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            if (!Schema::hasColumn('debit_vouchers', 'penalty_percent')) {
                $table->decimal('penalty_percent', 5, 2)->nullable()->after('amount');
            }
            if (!Schema::hasColumn('debit_vouchers', 'penalty_amount')) {
                $table->decimal('penalty_amount', 15, 2)->nullable()->after('penalty_percent');
            }
        });
    }

    public function down(): void
    {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('debit_vouchers', 'penalty_percent')) {
                $cols[] = 'penalty_percent';
            }
            if (Schema::hasColumn('debit_vouchers', 'penalty_amount')) {
                $cols[] = 'penalty_amount';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
