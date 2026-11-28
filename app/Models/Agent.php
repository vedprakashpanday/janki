<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class Agent extends Model
{
    use HasFactory, Notifiable, SoftDeletes;
    protected $guarded = [];

    protected $casts = [
        'nominee_address_json' => 'array',
    ];
    // Company Relation
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
    
    // Branch se relation
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
    // Phase se relation
    public function phase()
    {
        return $this->belongsTo(Phase::class, 'phase_id');
    }
}