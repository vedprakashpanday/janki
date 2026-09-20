<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyArea extends Model
{
    use HasFactory;

  // File: app/Models/PropertyArea.php
    protected $fillable = ['company_id', 'branch_id', 'project_id', 'property_category_id', 'front', 'length', 'area_name', 'measurement_unit', 'status', 'created_by'];

    public function project() { return $this->belongsTo(Project::class, 'project_id'); }
    public function company() { return $this->belongsTo(Company::class, 'company_id'); }
    public function branch() { return $this->belongsTo(Branch::class, 'branch_id'); }
    
    public function category() { return $this->belongsTo(PropertyCategory::class, 'property_category_id'); }
    public function rates() { return $this->hasMany(PropertyRate::class, 'property_area_id'); }
}