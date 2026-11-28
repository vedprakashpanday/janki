<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('notice_working_days', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('notice_id');
            $table->integer('total_days')->default(1);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            
            // Custom non-continuous dates ke liye
            $table->boolean('is_custom_date')->default(0);
            $table->json('custom_dates')->nullable();
            
            $table->timestamps();

            // Relation with notices table
            $table->foreign('notice_id')->references('id')->on('notices')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('notice_working_days');
    }
};