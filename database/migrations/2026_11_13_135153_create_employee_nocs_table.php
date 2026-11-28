<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('employee_nocs', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no')->unique(); // Format: ABDPL-NOC/001
            $table->date('creation_date');
            $table->date('job_separation_date');
            
            // Cascading Dropdowns
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('designation_id')->nullable();
            
            // Target Employee & Creator
            $table->unsignedBigInteger('employee_id')->comment('References adm_regist id');
            $table->unsignedBigInteger('created_by')->nullable();
            
            // Data Fields
            $table->json('reasons'); // Dynamic textareas array form me store karne ke liye
            
            $table->enum('status', ['active', 'inactive', 'pending'])->default('pending');
            $table->timestamps();

            // Foreign keys
            $table->foreign('employee_id')->references('id')->on('adm_regist')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('employee_nocs');
    }
};