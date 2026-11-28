<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::table('members', function (Blueprint $table) {
        if (!Schema::hasColumn('members', 'approved_by')) {
            $table->string('approved_by', 100)->nullable()->after('created_by');
        }
    });
}

public function down(): void
{
    Schema::table('members', function (Blueprint $table) {
        if (Schema::hasColumn('members', 'approved_by')) {
            $table->dropColumn('approved_by');
        }
    });
}
};
