<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Branch extends Model
{
    use HasFactory,Notifiable;

   protected $fillable = [
        'company_id',
        'branch_id',
        'branch_code',
        'branch_name',
        'branch_state',
        'branch_district',
        'opening_date',
        'branch_location',
        'branch_map',
        'map_url',
        'latitude',
        'longitude',
        'branch_status'
    ];

    // Branch belongs to a Company
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function siteAllocations()
{
    return $this->hasMany(SiteAllocation::class, 'branch_id');
}
}