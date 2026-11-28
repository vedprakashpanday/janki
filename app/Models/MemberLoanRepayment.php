<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberLoanRepayment extends Model
{
    use HasFactory;

    protected $table = 'member_loan_repayments';
    protected $guarded = [];

    public function loan()
    {
        return $this->belongsTo(MemberLoan::class, 'member_loan_id');
    }

    public function debitVoucher()
    {
        return $this->belongsTo(DebitVoucher::class, 'debit_voucher_id');
    }
}