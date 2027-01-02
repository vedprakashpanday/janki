<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberHealthInsurance extends Model
{
    use HasFactory;

    protected $table = 'member_health_insurance';

    protected $fillable = [
        'member_id_ref',
        'member_id',
        'company_id',
        'insurance_company',
        'insurance_date',
        'policy_no',
        'policy_type',
        'sum_insured',
        'premium_amount',
        'premium_term',
        'premium_due_date',
        'renewal_date',
        'health_card_no',
        'tpa_name',
        'policy_status',
        'has_tpa_claim',
        'tpa_claims',
        'claim_no',
        'hospital_name',
        'admission_date',
        'discharge_date',
        'claim_amount',
        'approved_amount',
        'settlement_amount',
        'created_by',
    ];

    protected $casts = [
        'has_tpa_claim'     => 'boolean',
        'tpa_claims'        => 'array',
        'sum_insured'       => 'decimal:2',
        'premium_amount'    => 'decimal:2',
        'claim_amount'      => 'decimal:2',
        'approved_amount'   => 'decimal:2',
        'settlement_amount' => 'decimal:2',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id_ref');
    }
}
