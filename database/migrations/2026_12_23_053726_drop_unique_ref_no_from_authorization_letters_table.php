<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('authorization_letters', function (Blueprint $table) {
            $table->dropUnique(['ref_no']);
            $table->index('ref_no');
        });
    }

    public function down(): void
    {
        Schema::table('authorization_letters', function (Blueprint $table) {
            $table->dropIndex(['ref_no']);
            $table->unique('ref_no');
        });
    }
};
