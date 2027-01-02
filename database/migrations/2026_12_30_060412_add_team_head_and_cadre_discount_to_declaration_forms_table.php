<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('declaration_forms', function (Blueprint $table) {
            if (!Schema::hasColumn('declaration_forms', 'team_head')) {
                $table->string('team_head', 100)->nullable()->after('customer_id');
            }
            if (!Schema::hasColumn('declaration_forms', 'cadre_discount_amount')) {
                $table->decimal('cadre_discount_amount', 12, 2)->default(0)->after('submission_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('declaration_forms', function (Blueprint $table) {
            if (Schema::hasColumn('declaration_forms', 'team_head')) {
                $table->dropColumn('team_head');
            }
            if (Schema::hasColumn('declaration_forms', 'cadre_discount_amount')) {
                $table->dropColumn('cadre_discount_amount');
            }
        });
    }
};