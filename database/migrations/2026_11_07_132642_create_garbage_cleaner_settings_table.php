<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up()
    {
        Schema::create('garbage_cleaner_settings', function (Blueprint $table) {
            $table->id();
            $table->string('model_class'); 
            $table->string('table_name')->unique();
            $table->enum('retention_period', ['daily', 'weekly', 'half_monthly', 'monthly', 'half_yearly', 'yearly', 'never'])->default('never');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('garbage_cleaner_settings');
    }
};
