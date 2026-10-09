<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Base amount ke baad downpayment column add karenge
            $table->decimal('downpayment_amount', 15, 2)->default(0)->after('base_amount');
            // Humara existing cash_otp column (agar pehle nahi banaya tha toh)
            if (!Schema::hasColumn('bookings', 'cash_otp')) {
                $table->string('cash_otp', 10)->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['downpayment_amount', 'cash_otp']);
        });
    }
};