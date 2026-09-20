<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('booking_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->decimal('offer_amount', 15, 2);
            $table->boolean('is_applied')->default(false); // Track if claim hua ya nahi
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('booking_offers');
    }
};