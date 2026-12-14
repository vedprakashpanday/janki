<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            $table->index('tbl_ledger_id', 'idx_dv_tbl_ledger_id');
        });
    }

    public function down(): void
    {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            $table->dropIndex('idx_dv_tbl_ledger_id');
        });
    }
};
