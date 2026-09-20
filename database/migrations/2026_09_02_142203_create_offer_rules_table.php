<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('offer_rules', function (Blueprint $table) {
            $table->id();
            $table->string('offer_code')->unique();
            $table->enum('discount_type', ['flat', 'percent']);
            $table->decimal('discount_value', 15, 2);
            $table->decimal('min_payment_amount', 15, 2)->default(0);
            $table->date('valid_from');
            $table->date('valid_to');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });
    }
    public function down() { Schema::dropIfExists('offer_rules'); }
};