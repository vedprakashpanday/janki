<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('letterheads', function (Blueprint $table) {
            // Naya column for uploading Signed PDF/Image
            $table->string('signed_file_path')->nullable()->after('status');
        });
    }

    public function down()
    {
        Schema::table('letterheads', function (Blueprint $table) {
            $table->dropColumn('signed_file_path');
        });
    }
};