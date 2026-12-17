<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            if (!Schema::hasColumn('debit_vouchers', 'paid_tds_member')) {
                $table->json('paid_tds_member')->nullable()->after('treated_as');
            }
        });
    }

    public function down(): void
    {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            if (Schema::hasColumn('debit_vouchers', 'paid_tds_member')) {
                $table->dropColumn('paid_tds_member');
            }
        });
    }
};
