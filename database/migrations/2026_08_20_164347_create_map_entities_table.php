<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('map_entities', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('company_id')->unsigned();
            $table->bigInteger('branch_id')->unsigned()->nullable();
            $table->bigInteger('phase_id')->unsigned();
            
            $table->string('entity_name'); // e.g., 'Park', 'Plot', '30ft Road'
            $table->string('bg_color')->default('#ffffff');
            $table->string('text_color')->default('#000000');
            
            $table->enum('status', ['active', 'pending', 'inactive'])->default('active');
            $table->bigInteger('created_by')->unsigned()->nullable();
            
            $table->timestamps();

            // Foreign keys (Optional, but good for database integrity)
            // $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            // $table->foreign('phase_id')->references('id')->on('phases')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('map_entities');
    }
};