<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
   public function up(): void
{
    Schema::table('agents', function (Blueprint $table) {
        if (!Schema::hasColumn('agents', 'phase_id')) {
            $table->unsignedBigInteger('phase_id')->nullable()->after('branch_id');
        }
        if (!Schema::hasColumn('agents', 'nominee_address_json')) {
            $table->text('nominee_address_json')->nullable()->after('nominee_address');
        }
        if (!Schema::hasColumn('agents', 'approved_by')) {
            $table->text('approved_by')->nullable()->after('agent_status');
        }
        if (!Schema::hasColumn('agents', 'deleted_by')) {
            $table->text('deleted_by')->nullable()->after('approved_by');
        }
        if (!Schema::hasColumn('agents', 'deleted_at')) {
            $table->softDeletes();
        }
    });

    // agent_status enum me 'pending' aur 'draft' bhi support add karein
    DB::statement("ALTER TABLE `agents` MODIFY COLUMN `agent_status` ENUM('active', 'inactive', 'pending', 'draft') NOT NULL DEFAULT 'pending'");
}

public function down(): void
{
    Schema::table('agents', function (Blueprint $table) {
        if (Schema::hasColumn('agents', 'phase_id')) {
            $table->dropColumn('phase_id');
        }
        if (Schema::hasColumn('agents', 'nominee_address_json')) {
            $table->dropColumn('nominee_address_json');
        }
        if (Schema::hasColumn('agents', 'approved_by')) {
            $table->dropColumn('approved_by');
        }
        if (Schema::hasColumn('agents', 'deleted_by')) {
            $table->dropColumn('deleted_by');
        }
        if (Schema::hasColumn('agents', 'deleted_at')) {
            $table->dropSoftDeletes();
        }
    });

    DB::statement("ALTER TABLE `agents` MODIFY COLUMN `agent_status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active'");
}
};
