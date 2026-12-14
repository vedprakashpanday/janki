<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landowners', function (Blueprint $table) {
            if (!Schema::hasColumn('landowners', 'created_by_type')) {
                $table->string('created_by_type', 150)->nullable()->after('created_by');
                $table->index(['created_by', 'created_by_type'], 'landowners_creator_index');
            }
            if (!Schema::hasColumn('landowners', 'relation_name')) {
                $table->string('relation_name', 255)->nullable()->after('father_name');
            }
            if (!Schema::hasColumn('landowners', 'email')) {
                $table->string('email', 255)->nullable()->after('mobile2');
            }
        });
    }

    public function down(): void
    {
        Schema::table('landowners', function (Blueprint $table) {
            if (Schema::hasColumn('landowners', 'created_by_type')) {
                $table->dropIndex('landowners_creator_index');
                $table->dropColumn('created_by_type');
            }
            if (Schema::hasColumn('landowners', 'relation_name')) {
                $table->dropColumn('relation_name');
            }
            if (Schema::hasColumn('landowners', 'email')) {
                $table->dropColumn('email');
            }
        });
    }
};
