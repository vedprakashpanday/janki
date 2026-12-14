<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('agent_land_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('agent_id')->index();                        // e.g. ABDPL-H-Agent/01
            $table->unsignedBigInteger('landowner_record_id')->index(); // landowners.id
            $table->string('land_owner_id')->index();                   // e.g. ABDPL-H-LO/01
            $table->string('khesra_no')->nullable();                    // e.g. New: 279 / Old: 149
            $table->unsignedBigInteger('debit_voucher_id')->nullable();
            $table->decimal('amount_paid', 15, 2)->default(0.00);
            $table->date('payment_date');
            $table->enum('status', ['active', 'cancelled'])->default('active');
            $table->timestamps();

            $table->foreign('landowner_record_id')->references('id')->on('landowners')->onDelete('cascade');
            $table->foreign('debit_voucher_id')->references('id')->on('debit_vouchers')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('agent_land_payments');
    }
};
