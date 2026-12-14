<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TblLedger extends Model
{
    use HasFactory;

    // Explicit table name mapping
    protected $table = 'tbl_ledgers';
    protected $guarded = [];

    protected $casts = [
        'applicable_for' => 'array',
    ];

    // Relation with Parent Head of Account
    public function headOfAccount()
    {
        return $this->belongsTo(Ledger::class, 'head_of_account_id');
    }
}
