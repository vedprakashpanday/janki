<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_cadre_discounts', function (Blueprint $table) {
            if (!Schema::hasColumn('booking_cadre_discounts', 'declaration_form_id')) {
                $table->unsignedBigInteger('declaration_form_id')->nullable()->after('booking_id');
            }
            if (!Schema::hasColumn('booking_cadre_discounts', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0)->after('discount_percentage');
            }
        });
    }

    public function down(): void
    {
        Schema::table('booking_cadre_discounts', function (Blueprint $table) {
            if (Schema::hasColumn('booking_cadre_discounts', 'declaration_form_id')) {
                $table->dropColumn('declaration_form_id');
            }
            if (Schema::hasColumn('booking_cadre_discounts', 'discount_amount')) {
                $table->dropColumn('discount_amount');
            }
        });
    }
};