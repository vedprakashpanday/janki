<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_health_insurance', function (Blueprint $table) {
            $table->id();

            // Member link (members.id & string member_id)
            $table->unsignedBigInteger('member_id_ref')->index();
            $table->string('member_id', 100)->nullable()->index();
            $table->unsignedBigInteger('company_id')->nullable()->index();

            // Policy Core Details
            $table->string('insurance_company', 255)->nullable()->index();
            $table->date('insurance_date')->nullable();
            $table->string('policy_no', 100)->nullable();
            $table->string('policy_type', 50)->nullable(); // Individual, Family, Floater, Group
            $table->decimal('sum_insured', 12, 2)->nullable();
            $table->decimal('premium_amount', 12, 2)->nullable();
            $table->string('premium_term', 30)->nullable(); // Monthly, Quarterly, Half Yearly, Yearly
            $table->date('premium_due_date')->nullable();
            $table->date('renewal_date')->nullable();
            $table->string('health_card_no', 100)->nullable();
            $table->string('tpa_name', 255)->nullable();
            $table->string('policy_status', 50)->nullable(); // Active, Pending, Lapsed, Expired, Cancelled

            // Multiple TPA Claims (JSON) + Legacy First Claim Columns
            $table->boolean('has_tpa_claim')->default(false);
            $table->json('tpa_claims')->nullable();
            $table->string('claim_no', 100)->nullable();
            $table->string('hospital_name', 255)->nullable();
            $table->date('admission_date')->nullable();
            $table->date('discharge_date')->nullable();
            $table->decimal('claim_amount', 12, 2)->nullable();
            $table->decimal('approved_amount', 12, 2)->nullable();
            $table->decimal('settlement_amount', 12, 2)->nullable();

            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->foreign('member_id_ref')
                ->references('id')
                ->on('members')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_health_insurance');
    }
};
