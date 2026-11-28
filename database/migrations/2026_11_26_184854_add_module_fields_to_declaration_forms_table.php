<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('declaration_forms', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->after('id');
            $table->unsignedBigInteger('branch_id')->nullable()->after('company_id');
            $table->unsignedBigInteger('managing_director_id')->nullable()->after('pb_no');
            $table->string('status', 30)->default('active')->after('token_no');
            $table->softDeletes()->after('updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('declaration_forms', function (Blueprint $table) {
            $table->dropColumn([
                'company_id',
                'branch_id',
                'managing_director_id',
                'status',
                'deleted_at'
            ]);
        });
    }
};