<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            // Token Binding
            $table->unsignedBigInteger('token_id')->nullable()->after('amount');
            
            // Petty Cash Flag
            $table->boolean('is_petty_cash')->default(false)->after('token_id');
            
            // For Employee Loan & Deductions (jo aapne discuss kiya)
            $table->boolean('is_employee_loan')->default(false)->after('is_petty_cash');
            $table->boolean('is_old_salary_entry')->default(false)->after('is_employee_loan');
            $table->decimal('payable_salary', 10, 2)->nullable()->after('is_old_salary_entry');
            $table->decimal('salary_cut_amount', 10, 2)->nullable()->after('payable_salary');
            $table->string('salary_month')->nullable()->after('salary_cut_amount'); 
        });
    }

    public function down()
    {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            $table->dropColumn([
                'token_id', 'is_petty_cash', 'is_employee_loan', 
                'is_old_salary_entry', 'payable_salary', 'salary_cut_amount', 'salary_month'
            ]);
        });
    }
};