<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            $table->boolean('is_member_loan')->default(false)->after('salary_month');
            $table->boolean('is_old_commission_entry')->default(false)->after('is_member_loan');
            $table->decimal('payable_commission', 10, 2)->nullable()->after('is_old_commission_entry');
            $table->decimal('commission_cut_amount', 10, 2)->nullable()->after('payable_commission');
            $table->string('commission_month')->nullable()->after('commission_cut_amount');
        });
    }

    public function down()
    {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            $table->dropColumn([
                'is_member_loan',
                'is_old_commission_entry',
                'payable_commission',
                'commission_cut_amount',
                'commission_month'
            ]);
        });
    }
};