<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('builtup_area', 12, 2)->nullable()->after('total_area');
            $table->decimal('carpet_area', 12, 2)->nullable()->after('builtup_area');
            $table->decimal('super_builtup_area', 12, 2)->nullable()->after('carpet_area');
            $table->decimal('extent', 12, 2)->nullable()->after('super_builtup_area');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'builtup_area',
                'carpet_area',
                'super_builtup_area',
                'extent',
            ]);
        });
    }
};
