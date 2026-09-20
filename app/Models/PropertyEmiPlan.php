<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyEmiPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'branch_id', 'project_id', 'phase_id', 'property_category_id', 'plan_name', 
        'emi_tenure', 'tenure_from', 'tenure_to', 
        'rate_discount_per_sqft', 'dp_type', 'dp_value', 'downpayment_percentage', // 👈 Yahan add kiya
        'start_date', 'end_date', 'status', 'created_by'
    ];

    public function company() { return $this->belongsTo(Company::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function project() { return $this->belongsTo(Project::class); }
    public function phase() { return $this->belongsTo(Phase::class); }
    public function category() { return $this->belongsTo(PropertyCategory::class, 'property_category_id'); }
}