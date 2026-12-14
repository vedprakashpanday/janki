<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandownerPayment extends Model
{
    use HasFactory;

    protected $table = 'landowner_payments';
    protected $guarded = [];

    public function landowner()
    {
        return $this->belongsTo(Landowner::class, 'landowner_record_id');
    }

    public function debitVoucher()
    {
        return $this->belongsTo(DebitVoucher::class, 'debit_voucher_id');
    }
}
