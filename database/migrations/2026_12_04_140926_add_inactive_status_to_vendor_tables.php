<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // vendor_bills.status ko string kar rahe hain taaki 'active', 'settled', 'inactive' sab chale
        DB::statement("ALTER TABLE vendor_bills MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active'");

        if (!Schema::hasColumn('vendor_payments', 'status')) {
            Schema::table('vendor_payments', function (Blueprint $table) {
                $table->string('status', 20)->default('active')->after('payment_date');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('vendor_payments', 'status')) {
            Schema::table('vendor_payments', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};
