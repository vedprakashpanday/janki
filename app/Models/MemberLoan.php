<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberLoan extends Model
{
    use HasFactory;

    protected $table = 'member_loans';
    protected $guarded = [];

    public function repayments()
    {
        return $this->hasMany(MemberLoanRepayment::class, 'member_loan_id');
    }

    public function debitVoucher()
    {
        return $this->belongsTo(DebitVoucher::class, 'debit_voucher_id');
    }
}