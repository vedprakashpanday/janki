<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('privileged_accesses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // Employee ya Member ki table ID (users table ID)
            $table->string('user_type')->default('employee'); // 'employee' ya 'member'
            $table->unsignedBigInteger('granted_by')->nullable(); // Jisne access diya (Admin ID)
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('privileged_accesses');
    }
};