<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSenderBankToReceiptVouchersTable extends Migration
{
    public function up()
    {
        Schema::table('receipt_vouchers', function (Blueprint $table) {
            $table->string('sender_bank')->nullable()->after('payment_mode');
        });
    }

    public function down()
    {
        Schema::table('receipt_vouchers', function (Blueprint $table) {
            $table->dropColumn('sender_bank');
        });
    }
}