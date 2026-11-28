<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tbl_ledgers', function (Blueprint $table) {
            $table->id();
            $table->string('ledger_code')->unique();
            $table->string('ledger_name');
            $table->unsignedBigInteger('head_of_account_id')->nullable(); // Parent ledger id
            $table->enum('status', ['active', 'inactive', 'pending'])->default('active');
            $table->timestamps();

            // Foreign Key Constraint
            $table->foreign('head_of_account_id')->references('id')->on('ledgers')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('tbl_ledgers');
    }
};