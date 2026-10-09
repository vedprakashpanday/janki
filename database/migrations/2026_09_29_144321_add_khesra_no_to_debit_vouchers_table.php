<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            $table->string('khesra_no')->nullable()->after('amount');
        });
    }
    public function down() {
        Schema::table('debit_vouchers', function (Blueprint $table) {
            $table->dropColumn('khesra_no');
        });
    }
};