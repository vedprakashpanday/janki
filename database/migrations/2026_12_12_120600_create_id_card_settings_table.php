<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('id_card_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->unique();
            $table->string('custom_logo_path')->nullable();
            $table->decimal('logo_width_cm', 5, 2)->default(4.00);
            $table->decimal('logo_height_cm', 5, 2)->default(1.25);
            $table->string('logo_fit_mode', 20)->default('cover');
            $table->decimal('card_width_cm', 5, 2)->default(5.50);
            $table->decimal('card_height_cm', 5, 2)->default(8.60);
            $table->decimal('card_border_cm', 5, 3)->default(0.040);
            $table->string('font_family', 100)->default('Segoe UI');
            $table->string('text_case', 30)->default('default');
            $table->integer('text_scale')->default(100);
            $table->string('updated_by', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('id_card_settings');
    }
};
