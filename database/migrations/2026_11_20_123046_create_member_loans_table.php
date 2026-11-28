<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('member_loans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('loan_code')->unique(); // e.g. ABDPL-MAdv/001
            $table->string('member_id')->index();
            $table->unsignedBigInteger('debit_voucher_id')->nullable();
            $table->decimal('total_amount', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0.00);
            $table->decimal('remaining_amount', 10, 2);
            $table->enum('status', ['active', 'settled'])->default('active');
            $table->timestamps();

            $table->foreign('debit_voucher_id')->references('id')->on('debit_vouchers')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('member_loans');
    }
};