<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_cadre_discounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('associate_member_id'); // Kis Associate ne sacrifice kiya
            
            $table->unsignedBigInteger('from_designation_id');
            $table->unsignedBigInteger('to_designation_id');
            
            $table->enum('discount_type', ['plot', 'construction', 'both']);
            $table->decimal('discount_percentage', 5, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_cadre_discounts');
    }
};