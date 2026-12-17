<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customer_payments')) {
            Schema::create('customer_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('branch_id')->nullable()->index(); // Head Office ke liye NULL
                $table->unsignedBigInteger('project_id')->nullable()->index();
                $table->unsignedBigInteger('phase_id')->nullable()->index();

                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('booking_id')->nullable()->index();
                $table->string('passbook_no', 100)->nullable()->index();

                // Future / optional admin-editable fields (abhi default NULL -> view/print par "-")
                $table->string('rakwa', 150)->nullable();
                $table->text('remarks')->nullable();
                $table->date('date_of_registry')->nullable();
                $table->string('deed_no', 150)->nullable();
                $table->string('link_deed_no', 150)->nullable();
                $table->date('dispatch_date')->nullable();

                $table->enum('status', ['active', 'inactive'])->default('active')->index();

                // Audit JSON columns (same as Agreements & Allotments)
                $table->json('created_by')->nullable();
                $table->json('printed_by')->nullable();
                $table->string('deleted_by', 100)->nullable();

                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_payments');
    }
};
