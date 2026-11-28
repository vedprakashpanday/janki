<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipt_vouchers', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable()->after('booking_id');
            $table->unsignedBigInteger('phase_id')->nullable()->after('project_id');
            $table->boolean('is_direct')->default(0)->after('phase_id');
        });
    }

    public function down(): void
    {
        Schema::table('receipt_vouchers', function (Blueprint $table) {
            $table->dropColumn(['project_id', 'phase_id', 'is_direct']);
        });
    }
};