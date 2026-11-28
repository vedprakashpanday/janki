<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_logins', function (Blueprint $table) {
            $table->enum('primary_device_type', ['office', 'personal'])
                  ->default('office')
                  ->after('primary_device');

            $table->string('passkey', 6)
                  ->nullable()
                  ->after('panel_password');

            $table->unsignedInteger('passkey_attempts')
                  ->default(0)
                  ->after('passkey');

            $table->timestamp('passkey_locked_until')
                  ->nullable()
                  ->after('passkey_attempts');
        });

        // Existing employees ke liye 6-digit passkey auto-generate (Backfill)
        $existingLogins = DB::table('employee_logins')->whereNull('passkey')->get();
        foreach ($existingLogins as $login) {
            DB::table('employee_logins')
                ->where('id', $login->id)
                ->update([
                    'passkey' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('employee_logins', function (Blueprint $table) {
            $table->dropColumn([
                'primary_device_type',
                'passkey',
                'passkey_attempts',
                'passkey_locked_until',
            ]);
        });
    }
};