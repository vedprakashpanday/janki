<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Designation-Based Access Control (DBAC)
        Schema::create('designation_permissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('designation_id')->index();
            $table->string('permission_name')->index();
            $table->timestamps();

            $table->unique(['designation_id', 'permission_name'], 'desig_perm_unique');
        });

        // 2. Individual Deny Overrides (Agar Grade/Designation se mili permission kisi 1 user se hatani ho)
        Schema::create('model_revoked_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->string('permission_name');
            $table->timestamps();

            $table->unique(['model_type', 'model_id', 'permission_name'], 'model_revoked_perm_unique');
            $table->index(['model_id', 'model_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_revoked_permissions');
        Schema::dropIfExists('designation_permissions');
    }
};