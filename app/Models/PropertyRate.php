<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyRate extends Model
{
    use HasFactory;

    // Mass assignment azaad kar diya gaya hai
    protected $guarded = [];

    // Relationships
    public function company() { return $this->belongsTo(Company::class, 'company_id'); }
    public function branch() { return $this->belongsTo(Branch::class, 'branch_id'); }
    public function project() { return $this->belongsTo(Project::class, 'project_id'); }

    // 🔥 NAYI DECOUPLED RELATIONSHIPS 🔥
    public function propertyType() { 
        return $this->belongsTo(PropertyType::class, 'property_type_id'); 
    }
    public function category() { 
        return $this->belongsTo(PropertyCategory::class, 'property_category_id'); 
    }
    public function subType() { 
        return $this->belongsTo(PropertySubType::class, 'property_sub_type_id'); 
    }
}