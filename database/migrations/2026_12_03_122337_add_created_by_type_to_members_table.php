<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (!Schema::hasColumn('members', 'created_by_type')) {
                $table->text('created_by_type')->nullable()->after('created_by');
                $table->index(['created_by', 'created_by_type'], 'members_creator_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (Schema::hasColumn('members', 'created_by_type')) {
                $table->dropIndex('members_creator_index');
                $table->dropColumn('created_by_type');
            }
        });
    }
};
