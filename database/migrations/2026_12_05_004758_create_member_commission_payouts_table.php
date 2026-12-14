<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('member_commission_payouts')) {
            Schema::create('member_commission_payouts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('debit_voucher_id')->nullable()->index();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->string('member_id', 100)->index();
                $table->string('payout_type', 30)->default('commission'); // commission | site_visit
                $table->decimal('commission_settled', 15, 2)->default(0); // amount_paid + advance_cut
                $table->decimal('advance_cut', 15, 2)->default(0);        // no TDS on advance cut
                $table->decimal('amount_paid', 15, 2)->default(0);        // actual DV amount
                $table->decimal('tds_percent', 5, 2)->default(0);
                $table->decimal('tds_amount', 15, 2)->default(0);
                $table->decimal('gross_commission', 15, 2)->default(0);
                $table->date('payout_date')->nullable();
                $table->string('status', 20)->default('active');          // active | inactive
                $table->timestamps();

                $table->foreign('debit_voucher_id')
                    ->references('id')->on('debit_vouchers')
                    ->onDelete('set null');
            });
        }

        // member_loans mein debit_voucher_id & status safely ensure karein
        if (Schema::hasTable('member_loans')) {
            Schema::table('member_loans', function (Blueprint $table) {
                if (!Schema::hasColumn('member_loans', 'debit_voucher_id')) {
                    $table->unsignedBigInteger('debit_voucher_id')->nullable()->after('id')->index();
                }
                if (!Schema::hasColumn('member_loans', 'status')) {
                    $table->string('status', 20)->default('active');
                }
            });
        }

        // member_loan_repayments mein status safely ensure karein
        if (Schema::hasTable('member_loan_repayments')) {
            Schema::table('member_loan_repayments', function (Blueprint $table) {
                if (!Schema::hasColumn('member_loan_repayments', 'status')) {
                    $table->string('status', 20)->default('active')->after('amount_deducted');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('member_commission_payouts');
    }
};
