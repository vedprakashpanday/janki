<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authorization_letters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();

            // Ref No. ({company_code}/AUTH/01) & Authorization Date
            $table->string('ref_no', 100)->unique();
            $table->unsignedInteger('ref_series')->default(1);
            $table->date('auth_date');

            // Board Resolution No. (01, 02...) & Date
            $table->string('resolution_no', 50);
            $table->unsignedInteger('resolution_series')->default(1);
            $table->date('resolution_date');

            // Multiple Customers (JSON array of customer IDs)
            $table->json('customer_ids');

            // Property / Registry Record - Row 1: Old (Optional)
            $table->string('old_khata', 100)->nullable();
            $table->string('old_khesra', 100)->nullable();
            $table->string('old_rakwa', 100)->nullable();
            $table->string('old_decimal', 100)->nullable();

            // Property / Registry Record - Row 2: New (Mandatory)
            $table->string('new_khata', 100);
            $table->string('new_khesra', 100);
            $table->string('new_rakwa', 100);
            $table->string('new_decimal', 100);

            // Signatories: Director (directors table), CEO (super_admins table), Specimen Name
            $table->unsignedBigInteger('director_id')->nullable();
            $table->string('director_name', 150);
            $table->string('director_din', 50)->nullable();

            $table->unsignedBigInteger('ceo_id')->nullable();
            $table->string('ceo_name', 150);
            $table->string('ceo_din', 50)->nullable();

            $table->string('specimen_name', 150);

            $table->string('created_by', 100)->nullable();
            $table->string('status', 30)->default('active');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('authorization_letters');
    }
};
