<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberCommissionPayout extends Model
{
    protected $table = 'member_commission_payouts';
    protected $guarded = [];

    public function debitVoucher()
    {
        return $this->belongsTo(DebitVoucher::class, 'debit_voucher_id');
    }
}
