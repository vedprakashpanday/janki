<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('receipt_vouchers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('passbook_no')->nullable(); 
            
            // Ye auto-increment PK nahi hai, company & branch level par calculate hoga
            $table->unsignedBigInteger('receipt_no'); 
            
            $table->enum('receipt_type', ['Admission', 'General', 'Offer']);
            $table->decimal('amount', 15, 2);
            $table->string('payment_mode'); // Cash, Cheque, NEFT, RTGS, UPI
            
            // Image ke hisaab se fields
            $table->string('chq_no')->nullable();
            $table->date('chq_date')->nullable(); // Cash ke case me receipt date hi jayegi
            $table->string('bank_name')->nullable();
            $table->string('upi_no')->nullable();
            
            // Signatories (String because API fetches distinct string IDs like member_id)
            $table->string('managing_director_id')->nullable(); 
            $table->string('auth_signatory_id')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_vouchers');
    }
};