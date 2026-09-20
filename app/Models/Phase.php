<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Phase extends Model
{
    use HasFactory;

   protected $fillable = [
        'company_id', 
        'branch_id', 
        'phase_name', 
        'phase_location', 
        'phase_details', 
        'phase_image',
        'khatiyan_map', 
        'phase_google_map_url', 
        'status', 
        'created_by', 'project_id'
    ];

    // Aap apne Company aur Branch models ke sath relationships yahan define kar sakte hain
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function project()
{
    return $this->belongsTo(Project::class, 'project_id');
}



}