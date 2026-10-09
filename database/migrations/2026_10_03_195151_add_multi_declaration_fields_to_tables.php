<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // 1. Bookings table me smart check ke sath columns add karna
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'co_applicant_ids')) {
                $table->json('co_applicant_ids')->nullable()->after('customer_id');
            }
            if (!Schema::hasColumn('bookings', 'declaration_token')) {
                $table->string('declaration_token')->nullable()->after('co_applicant_ids');
            }
        });

        // 2. Declaration Forms me smart check (Agar pehle se nahi hai tabhi banayega)
        Schema::table('declaration_forms', function (Blueprint $table) {
            if (!Schema::hasColumn('declaration_forms', 'customer_id')) {
                $table->unsignedBigInteger('customer_id')->nullable()->after('id');
            }
        });
    }

    public function down()
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['co_applicant_ids', 'declaration_token']);
        });

        Schema::table('declaration_forms', function (Blueprint $table) {
            $table->dropColumn('customer_id');
        });
    }
};