<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_units', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('property_unit_id'); // Kaun sa plot ya tukda
            
            $table->decimal('area_taken', 10, 2); // Is specific plot se kitna area liya
            $table->decimal('rate_applied', 10, 2); // Us din is area ka kya rate tha
            $table->decimal('additional_charges_amount', 10, 2)->default(0); // (+5% corner etc.) ka total Rs.
            
            $table->decimal('total_amount', 15, 2); // (Area * Rate) + Charges
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_units');
    }
};