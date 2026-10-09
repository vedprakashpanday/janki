<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('customer_callings', function (Blueprint $table) {
            $table->id();
            
            // Foreign Keys
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            // Employee model ka table 'adm_regist' hai, isliye explicitly table name dena hoga
            $table->foreignId('employee_id')->constrained('adm_regist')->onDelete('cascade');
            
            // Call Details
            $table->string('call_status'); // 'Connected', 'Busy', 'Follow Up' etc.
            $table->text('remarks')->nullable();
            $table->dateTime('next_followup_date')->nullable();
            
            // Tracking
            $table->string('call_duration')->nullable(); // Ex: "02:45" (Mins:Secs)
            $table->time('call_time')->nullable();
            
            // Proof Attachment (Audio, PDF, Image)
            $table->string('proof_file_path')->nullable(); 
            
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('customer_callings');
    }
};