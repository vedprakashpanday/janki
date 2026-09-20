<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyUnit extends Model
{
    use HasFactory;

 protected $fillable = [
        'parent_id',
        'company_id',
        'branch_id',
        'project_id',
        'phase_id',
        'entity_type',
        'property_type_id',
        'property_category_id',
        'property_sub_type_id',
        'property_area_id',
        'unit_number',
        'display_unit_number',
        'boundaries',
        'charge_ids',
        'map_coordinates',
        'status',
        'availability_status',
        'is_sliced',
        'created_by',
        'original_boundaries',
        'original_map_coordinates',
        // 🔥 YE 3 NAYE COLUMNS YAHAN ADD KARNE HAIN 🔥
        'virtual_area',
        'virtual_boundaries',
        'virtual_map_coordinates',
    ];

   protected $casts = [
        'boundaries' => 'array',
        'map_coordinates' => 'array',
        'original_boundaries' => 'array',
        'original_map_coordinates' => 'array',
        'charge_ids' => 'array',
        // NAYE VIRTUAL COLUMNS YAHAN ADD KAREIN:
        'virtual_boundaries' => 'array',
        'virtual_map_coordinates' => 'array',
    ];

    public function company() { return $this->belongsTo(Company::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function project() { return $this->belongsTo(Project::class); }
    public function phase() { return $this->belongsTo(Phase::class); }
    public function type() { return $this->belongsTo(PropertyType::class, 'property_type_id'); }
    public function category() { return $this->belongsTo(PropertyCategory::class, 'property_category_id'); }
    public function area() { return $this->belongsTo(PropertyArea::class, 'property_area_id'); }
    public function parent() { 
        return $this->belongsTo(PropertyUnit::class, 'parent_id'); 
    }
    public function children() { 
        return $this->hasMany(PropertyUnit::class, 'parent_id'); 
    }
}