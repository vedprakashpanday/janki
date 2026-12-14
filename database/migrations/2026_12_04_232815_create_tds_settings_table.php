<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tds_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('tds_percent', 5, 2); // TDS % (e.g., 5.00, 10.00)
            $table->date('date_from')->nullable(); // Null = shuru se lagu
            $table->date('date_to')->nullable();   // Null = current date tak chalta rahega
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tds_settings');
    }
};
