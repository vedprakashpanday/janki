<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('dv_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('requester_id'); // jisne request daali hai (emp_id/member_id)
            $table->string('item_name');
            $table->integer('quantity')->default(1);
            $table->decimal('estimated_amount', 10, 2);
            $table->decimal('approved_amount', 10, 2)->nullable(); // Approver set karega
            $table->unsignedBigInteger('head_of_account_id')->nullable(); // Approver set karega
            $table->string('proof_image')->nullable();
            $table->enum('status', ['pending', 'approver_approved', 'admin_approved', 'rejected'])->default('pending');
            $table->string('approver_id')->nullable(); 
            $table->string('admin_id')->nullable(); // Final Boss
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('dv_requests');
    }
};