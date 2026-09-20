<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MapEntity extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'branch_id', 'project_id', 'phase_id', // 👈 Project ID added
        'entity_name', 'bg_color', 'text_color', 'status', 'created_by'
    ];

    public function project() { return $this->belongsTo(Project::class); }

    public function company() { 
        return $this->belongsTo(Company::class); 
    }
    
    public function branch() { 
        return $this->belongsTo(Branch::class); 
    }
    
    public function phase() { 
        return $this->belongsTo(Phase::class); 
    }
}