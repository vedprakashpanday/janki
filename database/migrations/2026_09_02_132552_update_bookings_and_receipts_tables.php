<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up()
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->date('booking_date')->nullable()->after('customer_id');
            $table->decimal('advance_token_amount', 15, 2)->default(0)->after('net_payable');
        });

        // Updating ENUM using DB statement (safer for ENUMs in Laravel)
        DB::statement("ALTER TABLE receipt_vouchers MODIFY COLUMN receipt_type ENUM('Admission', 'General', 'Enrollment', 'Allotment', 'Premium', 'Penalty', 'Offer') NOT NULL");
    }

    public function down()
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['booking_date', 'advance_token_amount']);
        });
        DB::statement("ALTER TABLE receipt_vouchers MODIFY COLUMN receipt_type ENUM('Admission', 'General', 'Offer') NOT NULL");
    }
};