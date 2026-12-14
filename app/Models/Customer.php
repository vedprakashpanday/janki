<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes; // 🔥 NAYA: SoftDeletes Import

class Customer extends Model
{
    use HasFactory, Notifiable, SoftDeletes; // 🔥 NAYA: trait add kiya

    protected $guarded = [];
    protected $casts = [
        'nominee_address_json' => 'array',
    ];

    // Branch Relation
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    // Company Relation
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    // 🔥 NAYA: Master Timeline Relation 🔥
    // Ek customer_code se uski saari records fetch karne ke liye
    public function timelineRecords()
    {
        return $this->hasMany(CustomerRecord::class, 'customer_code', 'customer_code');
    }

    // Virtual attribute for Bank Branch conflict bypass
    protected $appends = ['bank_branch_text'];

    public function getBankBranchTextAttribute()
    {
        return array_key_exists('branch', $this->attributes) ? $this->attributes['branch'] : '';
    }

    // ==========================================
    // 🔥 NAYE RELATIONS FOR CALLING PORTAL 🔥
    // ==========================================

    // Customer ki saari calls ki history
    public function callHistory()
    {
        return $this->hasMany(CustomerCalling::class, 'customer_id')->latest();
    }

    // Sirf Aakhiri Call (N+1 Optimization ke liye)
    public function latestCall()
    {
        return $this->hasOne(CustomerCalling::class, 'customer_id')->latestOfMany();
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }

    // 🔥 NAYA: Team Head ka naam fetch karne ke liye relation 🔥
    public function teamHeadMember()
    {
        return $this->belongsTo(Member::class, 'team_head', 'member_id')
            ->select(['id', 'member_id', 'member_name']);
    }

    public function bank_details()
    {
        // 1st Arg: BankDetail Model
        // 2nd Arg: tbl_bank_details me Foreign Key (tum isme Code bhejte ho)
        // 3rd Arg: customers table me Local Key (yahan customer_code lenge)

        return $this->hasOne(BankDetail::class, 'member_id', 'customer_code')
            ->where('status', 'active');
    }

    // 🔥 NAYA: Associate Member ka naam lane ke liye relation
    public function associateMember()
    {
        return $this->belongsTo(Member::class, 'member_id', 'member_id')
            ->select(['id', 'member_id', 'member_name']);
    }
}
