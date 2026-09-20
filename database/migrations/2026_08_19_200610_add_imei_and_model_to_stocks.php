<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->string('model_number')->nullable()->after('item_name');
            $table->string('imei1')->nullable()->after('serial_number');
            $table->string('imei2')->nullable()->after('imei1');
        });
    }

    public function down(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropColumn(['model_number', 'imei1', 'imei2']);
        });
    }
};