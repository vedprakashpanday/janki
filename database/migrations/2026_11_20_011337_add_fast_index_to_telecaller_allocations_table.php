<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telecaller_allocations', function (Blueprint $table) {
            $table->index(['assignee_id', 'call_status', 'created_at', 'called_at'], 'idx_tele_fast');
        });
    }

    public function down(): void
    {
        Schema::table('telecaller_allocations', function (Blueprint $table) {
            $table->dropIndex('idx_tele_fast');
        });
    }
};