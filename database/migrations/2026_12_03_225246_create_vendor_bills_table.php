<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('vendor_bills', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('vendor_id')->index(); // e.g. ABDPL-H-VD/01
            $table->unsignedBigInteger('debit_voucher_id')->nullable();
            $table->decimal('bill_amount', 15, 2)->default(0.00);
            $table->decimal('paid_amount', 15, 2)->default(0.00);
            $table->decimal('remaining_amount', 15, 2)->default(0.00);
            $table->date('bill_date');
            $table->enum('status', ['active', 'settled'])->default('active');
            $table->timestamps();

            $table->foreign('debit_voucher_id')->references('id')->on('debit_vouchers')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('vendor_bills');
    }
};
