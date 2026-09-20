<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipt_vouchers', function (Blueprint $table) {
            // New Financial Math Engine Fields
            $table->decimal('late_penalty', 15, 2)->default(0)->after('amount');
            $table->decimal('offer_adjustment', 15, 2)->default(0)->after('late_penalty');
            
            // Security, Maker-Checker & Soft Deletes
            $table->enum('status', ['active', 'pending', 'inactive', 'cancelled'])->default('pending')->after('auth_signatory_id');
            $table->string('created_by')->nullable()->after('status');
            
            $table->softDeletes(); // Ye 'deleted_at' column add karega
        });
    }

    public function down(): void
    {
        Schema::table('receipt_vouchers', function (Blueprint $table) {
            $table->dropColumn(['late_penalty', 'offer_adjustment', 'status', 'created_by']);
            $table->dropSoftDeletes();
        });
    }
};