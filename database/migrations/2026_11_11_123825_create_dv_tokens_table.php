<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('dv_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token_no')->unique(); // e.g. TKN-001
            $table->unsignedBigInteger('dv_request_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('head_of_account_id')->nullable();
            $table->string('item_desc'); // "Token #123 - Stationery"
            $table->decimal('approved_amount', 10, 2);
            $table->enum('status', ['unused', 'used', 'cancelled'])->default('unused');
            $table->unsignedBigInteger('used_in_dv_id')->nullable(); // Jis debit voucher me use hua
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('dv_tokens');
    }
};