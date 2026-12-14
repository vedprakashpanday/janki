<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customer_allotments')) {
            Schema::create('customer_allotments', function (Blueprint $table) {
                $table->id();
                $table->string('ref_no')->unique();
                $table->unsignedBigInteger('series_no')->default(1)->index();
                $table->date('allotment_date');

                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('branch_id')->nullable()->index(); // Head Office ke liye NULL
                $table->unsignedBigInteger('project_id')->nullable()->index();
                $table->unsignedBigInteger('phase_id')->nullable()->index();

                // Multiple CEO / Directors JSON array
                $table->json('signatories')->nullable();

                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('booking_id')->index();
                $table->string('passbook_no', 100)->nullable()->index();

                $table->string('khata_no', 150)->nullable();
                $table->string('khesra_no', 150)->nullable();
                $table->longText('custom_html')->nullable();

                $table->enum('status', ['active', 'pending', 'inactive'])->default('pending')->index();

                // Audit JSON columns
                $table->json('created_by')->nullable();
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
        Schema::dropIfExists('customer_allotments');
    }
};
