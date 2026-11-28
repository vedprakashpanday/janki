<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('member_loan_repayments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_loan_id');
            $table->unsignedBigInteger('debit_voucher_id')->nullable();
            $table->string('commission_month'); // e.g. 2026-11
            $table->date('deduction_date');
            $table->decimal('amount_deducted', 10, 2);
            $table->timestamps();

            $table->foreign('member_loan_id')->references('id')->on('member_loans')->onDelete('cascade');
            $table->foreign('debit_voucher_id')->references('id')->on('debit_vouchers')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('member_loan_repayments');
    }
};