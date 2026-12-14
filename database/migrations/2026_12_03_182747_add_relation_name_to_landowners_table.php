<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landowners', function (Blueprint $table) {
            if (!Schema::hasColumn('landowners', 'relation_name')) {
                $table->string('relation_name', 150)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('landowners', function (Blueprint $table) {
            if (Schema::hasColumn('landowners', 'relation_name')) {
                $table->dropColumn('relation_name');
            }
        });
    }
};
