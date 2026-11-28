<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->boolean('is_head')->default(false)->after('parent_id');
        });

        // ABDPL (ID 1) ko default Head Company set kar dete hain
        DB::table('companies')->where('id', 1)->update(['is_head' => 1]);
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('is_head');
        });
    }
};