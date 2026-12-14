<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letterhead_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable(); // Null = Global Template
            $table->string('category', 100)->default('General'); // HR, Customer / Plot, Accounts, Legal, General
            $table->string('template_name');
            $table->string('default_subject')->nullable();
            $table->longText('content'); // TinyMCE HTML with {{placeholders}}
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letterhead_templates');
    }
};
