<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::table('members', function (Blueprint $table) {
        if (!Schema::hasColumn('members', 'deleted_by')) {
            $table->text('deleted_by')->nullable()->after('approved_by');
        }
        if (!Schema::hasColumn('members', 'deleted_at')) {
            $table->softDeletes();
        }
    });
}

public function down(): void
{
    Schema::table('members', function (Blueprint $table) {
        if (Schema::hasColumn('members', 'deleted_by')) {
            $table->dropColumn('deleted_by');
        }
        if (Schema::hasColumn('members', 'deleted_at')) {
            $table->dropSoftDeletes();
        }
    });
}
};
