<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyRate extends Model
{
    use HasFactory;

    // 🔥 FIX: $fillable hata kar $guarded = [] kar diya gaya hai
    protected $guarded = [];

    // File: app/Models/PropertyRate.php me add karein
    public function project() { return $this->belongsTo(Project::class, 'project_id'); }
    public function company() { return $this->belongsTo(Company::class, 'company_id'); }
    public function branch() { return $this->belongsTo(Branch::class, 'branch_id'); }
    
    public function area() { return $this->belongsTo(PropertyArea::class, 'property_area_id'); }
}