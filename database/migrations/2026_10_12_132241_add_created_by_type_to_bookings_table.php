<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Polymorphic relation ke liye 'created_by_type' add kar rahe hain
            $table->string('created_by_type')->nullable()->after('created_by');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('created_by_type');
        });
    }
};
