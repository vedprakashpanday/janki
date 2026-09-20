<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number')->unique();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('phase_id');
            $table->unsignedBigInteger('customer_id');
            
            $table->enum('booking_type', ['token', 'allotment'])->default('allotment');
            $table->decimal('total_area', 10, 2); // Customer ne total kitna area manga
            $table->unsignedBigInteger('emi_plan_id')->nullable();
            
            // Cadre Commission Sacrifice Engine
            $table->unsignedBigInteger('discount_from_designation')->nullable();
            $table->unsignedBigInteger('discount_to_designation')->nullable();
            $table->enum('discount_type', ['none', 'plot', 'construction', 'both'])->default('none');
            $table->decimal('cadre_discount_percentage', 5, 2)->default(0);
            
            // Financial Engine
            $table->decimal('base_amount', 15, 2); // Bina kisi discount ke actual cost
            $table->decimal('discount_amount', 15, 2)->default(0); // Cadre discount in Rupees
            $table->decimal('net_payable', 15, 2); // Final amount to be paid
            
            $table->enum('status', ['pending', 'confirmed', 'cancelled'])->default('pending');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};