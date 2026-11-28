<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_session_logs', function (Blueprint $table) {
            $table->id();
            $table->string('user_id')->index();
            $table->string('panel_id')->index();
            $table->enum('event_type', ['login', 'manual_logout', 'auto_logout', 'force_logout']);
            $table->string('device_token')->nullable();
            $table->string('device_role', 50)->nullable(); // primary_office, primary_personal, secondary, shared_primary
            $table->string('latitude', 50)->nullable();
            $table->string('longitude', 50)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->date('event_date')->index();
            $table->time('event_time');
            $table->timestamps();

            $table->index(['user_id', 'event_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_session_logs');
    }
};