<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->convertToActiveUnique('customer_agreements', 'agreement_no', 'active_agreement_no', 'cust_agreements_active_no_unique');
        $this->convertToActiveUnique('customer_allotments', 'ref_no', 'active_ref_no', 'cust_allotments_active_ref_unique');
    }

    private function convertToActiveUnique(string $tableName, string $colName, string $virtualCol, string $newIndexName): void
    {
        if (!Schema::hasTable($tableName)) {
            return;
        }

        $indexes = DB::select("
            SELECT DISTINCT INDEX_NAME
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?
              AND NON_UNIQUE = 0
              AND INDEX_NAME != 'PRIMARY'
        ", [$tableName, $colName]);

        Schema::table($tableName, function (Blueprint $table) use ($indexes, $tableName, $colName, $virtualCol, $newIndexName) {
            foreach ($indexes as $idx) {
                $table->dropUnique($idx->INDEX_NAME);
            }

            if (!Schema::hasColumn($tableName, $virtualCol)) {
                $table->string($virtualCol, 150)
                    ->nullable()
                    ->virtualAs("IF(`deleted_at` IS NULL, `{$colName}`, NULL)");
            }

            $table->unique($virtualCol, $newIndexName);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('customer_agreements') && Schema::hasColumn('customer_agreements', 'active_agreement_no')) {
            Schema::table('customer_agreements', function (Blueprint $table) {
                $table->dropUnique('cust_agreements_active_no_unique');
                $table->dropColumn('active_agreement_no');
                $table->unique('agreement_no');
            });
        }

        if (Schema::hasTable('customer_allotments') && Schema::hasColumn('customer_allotments', 'active_ref_no')) {
            Schema::table('customer_allotments', function (Blueprint $table) {
                $table->dropUnique('cust_allotments_active_ref_unique');
                $table->dropColumn('active_ref_no');
                $table->unique('ref_no');
            });
        }
    }
};
