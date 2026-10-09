<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // 1. Bookings table me joint customer aur form tracker lagana
        Schema::table('bookings', function (Blueprint $table) {
            $table->json('co_applicant_ids')->nullable()->after('customer_id');
            $table->string('declaration_token')->nullable()->after('co_applicant_ids');
        });

        // 2. Declaration Forms me customer ID link karna
        Schema::table('declaration_forms', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->nullable()->after('id');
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