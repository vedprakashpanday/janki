<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['super_admins', 'directors'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'login_otp')) {
                    $table->string('login_otp', 10)->nullable();
                }
                if (!Schema::hasColumn($tableName, 'otp_expires_at')) {
                    $table->timestamp('otp_expires_at')->nullable();
                }
                if (!Schema::hasColumn($tableName, 'daily_passkey')) {
                    $table->string('daily_passkey', 10)->nullable();
                }
                if (!Schema::hasColumn($tableName, 'passkey_generated_at')) {
                    $table->timestamp('passkey_generated_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['super_admins', 'directors'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn(['login_otp', 'otp_expires_at', 'daily_passkey', 'passkey_generated_at']);
            });
        }
    }
};
