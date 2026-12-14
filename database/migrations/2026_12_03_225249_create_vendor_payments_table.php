<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('vendor_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendor_bill_id');
            $table->string('vendor_id')->index();
            $table->unsignedBigInteger('debit_voucher_id')->nullable();
            $table->decimal('amount_paid', 15, 2)->default(0.00);
            $table->date('payment_date');
            $table->timestamps();

            $table->foreign('vendor_bill_id')->references('id')->on('vendor_bills')->onDelete('cascade');
            $table->foreign('debit_voucher_id')->references('id')->on('debit_vouchers')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('vendor_payments');
    }
};
