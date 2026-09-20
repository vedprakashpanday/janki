<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('early_duty_offs', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('declared_by')->nullable(); // Jis Admin/HR ne declare kiya
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('early_duty_offs');
    }
};