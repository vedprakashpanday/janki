<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_bank_details', function (Blueprint $table) {
            $table->dropUnique('account_no');
            $table->unique(['member_id', 'account_no'], 'tbl_bank_details_member_account_unique');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_bank_details', function (Blueprint $table) {
            $table->dropUnique('tbl_bank_details_member_account_unique');
            $table->unique('account_no', 'account_no');
        });
    }
};
