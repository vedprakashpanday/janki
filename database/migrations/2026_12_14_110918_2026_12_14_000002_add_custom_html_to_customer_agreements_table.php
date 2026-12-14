<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_agreements') && !Schema::hasColumn('customer_agreements', 'custom_html')) {
            Schema::table('customer_agreements', function (Blueprint $table) {
                $table->longText('custom_html')->nullable()->after('khesra_no');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('customer_agreements') && Schema::hasColumn('customer_agreements', 'custom_html')) {
            Schema::table('customer_agreements', function (Blueprint $table) {
                $table->dropColumn('custom_html');
            });
        }
    }
};