<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertySubType extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function category() { 
        return $this->belongsTo(PropertyCategory::class, 'property_category_id'); 
    }
    // File: app/Models/PropertySubType.php me add karein
    public function project() { 
        return $this->belongsTo(Project::class, 'project_id'); 
    }
}