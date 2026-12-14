<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class Landowner extends Model
{
    use HasFactory, Notifiable, SoftDeletes;
    protected $guarded = [];

    // JSON Casting
    protected $casts = [
        'khesra_no' => 'array',
        'khata' => 'array',
        'rakuwa' => 'array',
        'chauhaddi' => 'array',
        'nominee_address_json' => 'array',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    // 🔥 NAYA: Company Relation 🔥
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    // JSON Casting ke theek neeche ye add karein
    protected $appends = ['bank_branch_text'];

    public function getBankBranchTextAttribute()
    {
        return array_key_exists('branch', $this->attributes) ? $this->attributes['branch'] : '';
    }

    // 🔥 NAYA: Phase Relation 🔥
    public function phase()
    {
        return $this->belongsTo(Phase::class, 'phase_id');
    }

    // Multiple Bank Details Relation (Linked via tbl_bank_details.member_id = landowners.land_owner_id)
    public function bankDetails()
    {
        return $this->hasMany(BankDetail::class, 'member_id', 'land_owner_id');
    }

    public function creator()
    {
        return $this->morphTo('creator', 'created_by_type', 'created_by');
    }
}
