<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customer_agreements')) {
            Schema::create('customer_agreements', function (Blueprint $table) {
                $table->id();
                $table->string('agreement_no')->unique();
                $table->unsignedBigInteger('series_no')->default(1)->index();
                $table->date('agreement_date');

                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('branch_id')->nullable()->index(); // Head Office ke liye NULL
                $table->unsignedBigInteger('project_id')->nullable()->index();
                $table->unsignedBigInteger('phase_id')->nullable()->index();

                // Multiple CEO / Directors store karne ke liye JSON array
                // Format: [{"type":"ceo","id":"CEO-01"}, {"type":"director","id":"DIR-123456"}]
                $table->json('signatories')->nullable();

                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('booking_id')->index();
                $table->string('passbook_no', 100)->nullable()->index();

                $table->string('khata_no', 150)->nullable();
                $table->string('khesra_no', 150)->nullable();

                $table->enum('status', ['active', 'pending', 'inactive'])->default('pending')->index();

                // Audit JSON columns
                // created_by: {"datetimestamp": "2026-12-14 10:30:00", "member_id": "ABDPL-A/0025"}
                $table->json('created_by')->nullable();

                // printed_by: [{"datetimestamp": "2026-12-14 10:35:00", "member_id": "ABDPL-A/0025"}, ...]
                $table->json('printed_by')->nullable();

                $table->string('approved_by', 100)->nullable();
                $table->string('deleted_by', 100)->nullable();

                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_agreements');
    }
};
