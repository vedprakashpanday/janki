<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        Schema::table('receipt_vouchers', function (Blueprint $table) {
            // 1. booking_id ko nullable banayein
            $table->unsignedBigInteger('booking_id')->nullable()->change();
            
            // 2. Naya customer_id column add karein
            if (!Schema::hasColumn('receipt_vouchers', 'customer_id')) {
                $table->unsignedBigInteger('customer_id')->nullable()->after('booking_id');
            }
        });

        // 3. Purane saare records me customer_id auto-fill kar dein
        DB::statement("
            UPDATE receipt_vouchers rv
            JOIN bookings b ON rv.booking_id = b.id
            SET rv.customer_id = b.customer_id
            WHERE rv.customer_id IS NULL
        ");
    }

    public function down()
    {
        Schema::table('receipt_vouchers', function (Blueprint $table) {
            $table->dropColumn('customer_id');
            // Note: booking_id ko wapas not-null karne se pehle null rows handle karni hongi
        });
    }
};