<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        $rows = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
        return !empty($rows);
    }

    public function up(): void
    {
        if (Schema::hasTable('receipt_vouchers')) {
            Schema::table('receipt_vouchers', function (Blueprint $table) {
                if (!$this->indexExists('receipt_vouchers', 'idx_rv_comp_pb_date')) {
                    $table->index(['company_id', 'passbook_no', 'receipt_date'], 'idx_rv_comp_pb_date');
                }
                if (!$this->indexExists('receipt_vouchers', 'idx_rv_booking_id')) {
                    $table->index('booking_id', 'idx_rv_booking_id');
                }
                if (!$this->indexExists('receipt_vouchers', 'idx_rv_customer_id')) {
                    $table->index('customer_id', 'idx_rv_customer_id');
                }
            });
        }

        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (!$this->indexExists('bookings', 'idx_bkg_comp_pb')) {
                    $table->index(['company_id', 'passbook_no'], 'idx_bkg_comp_pb');
                }
                if (!$this->indexExists('bookings', 'idx_bkg_customer_id')) {
                    $table->index('customer_id', 'idx_bkg_customer_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('receipt_vouchers')) {
            Schema::table('receipt_vouchers', function (Blueprint $table) {
                if ($this->indexExists('receipt_vouchers', 'idx_rv_comp_pb_date')) {
                    $table->dropIndex('idx_rv_comp_pb_date');
                }
                if ($this->indexExists('receipt_vouchers', 'idx_rv_booking_id')) {
                    $table->dropIndex('idx_rv_booking_id');
                }
                if ($this->indexExists('receipt_vouchers', 'idx_rv_customer_id')) {
                    $table->dropIndex('idx_rv_customer_id');
                }
            });
        }

        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if ($this->indexExists('bookings', 'idx_bkg_comp_pb')) {
                    $table->dropIndex('idx_bkg_comp_pb');
                }
                if ($this->indexExists('bookings', 'idx_bkg_customer_id')) {
                    $table->dropIndex('idx_bkg_customer_id');
                }
            });
        }
    }
};
