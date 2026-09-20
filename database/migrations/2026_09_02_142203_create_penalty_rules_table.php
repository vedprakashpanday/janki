<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('penalty_rules', function (Blueprint $table) {
            $table->id();
            $table->enum('penalty_type', ['downpayment_bounce', 'emi_bounce']);
            $table->integer('grace_period_days')->default(0);
            $table->decimal('penalty_per_day_amount', 15, 2)->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });
    }
    public function down() { Schema::dropIfExists('penalty_rules'); }
};