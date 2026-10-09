<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up()
{
    Schema::create('declaration_forms', function (Blueprint $table) {
        $table->id();
        $table->string('pb_no')->nullable(); 
        $table->json('declaration_form');    
        $table->string('token_no');          // DELF-XXXX
        $table->string('created_by')->nullable(); 
        $table->timestamps();
    });
}
public function down()
{
    Schema::dropIfExists('declaration_forms');
}
};
