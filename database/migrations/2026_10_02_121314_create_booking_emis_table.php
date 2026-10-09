<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up()
    {
        Schema::create('booking_emis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('customer_code')->nullable();
            $table->string('passbook_no')->nullable(); // Ye future me receipt system se aayega
            
            $table->integer('installment_no'); // EMI Number (1, 2, 3...)
            $table->date('emi_date'); // EMI Due Date
            
            $table->decimal('emi_amount', 15, 2); // 1 kisht kitne ki hai
            $table->decimal('amount_paid', 15, 2)->default(0.00); // Is kisht me kitna diya
            $table->decimal('amount_left', 15, 2); // Is kisht me kitna baaki hai
            
            $table->decimal('total_amount_paid', 15, 2)->default(0.00); // Overall kitna de diya ab tak
            $table->decimal('total_amount_left', 15, 2); // Overall kitna baaki hai
            
            $table->enum('status', ['pending', 'partial', 'paid'])->default('pending');
            $table->enum('loan_status', ['active', 'closed'])->default('active');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_emis');
    }
};
