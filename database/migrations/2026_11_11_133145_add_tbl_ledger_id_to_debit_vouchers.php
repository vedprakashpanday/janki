<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            // Child ledger tracking ke liye
            $table->unsignedBigInteger('tbl_ledger_id')->nullable()->after('head_of_account');
        });
    }
    public function down() {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            $table->dropColumn('tbl_ledger_id');
        });
    }
};