<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('petty_cash_wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('wallet_month'); // e.g. "2026-11"
            $table->decimal('allocated_limit', 10, 2)->default(0.00); // Admin set karega
            $table->decimal('carry_forward_amount', 10, 2)->default(0.00); // Pichle mahine ka bacha hua
            $table->decimal('used_amount', 10, 2)->default(0.00); // DV banne par badhega
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('petty_cash_wallets');
    }
};