<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->decimal('paid_price', 10, 2)->nullable()->after('price');
            // JSON column to store array of multiple image paths
            $table->text('images')->nullable()->after('image'); 
        });
    }

    public function down(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropColumn(['paid_price', 'images']);
        });
    }
};