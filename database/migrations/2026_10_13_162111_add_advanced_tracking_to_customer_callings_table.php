<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customer_callings', function (Blueprint $table) {
            // Customer Follow-up Status ke liye naya dropdown column
            $table->string('followup_status')->nullable()->after('call_status');
            
            // Payment Commitment Date track karne ke liye
            $table->date('payment_commitment_date')->nullable()->after('next_followup_date');
            
            // 3 Consecutive No-Answer track karne ke liye counter
            $table->integer('no_answer_count')->default(0)->after('call_duration');
            
            // Supervisor alert ke liye flag
            $table->boolean('is_escalated')->default(false)->after('no_answer_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_callings', function (Blueprint $table) {
            $table->dropColumn([
                'followup_status',
                'payment_commitment_date',
                'no_answer_count',
                'is_escalated'
            ]);
        });
    }
};