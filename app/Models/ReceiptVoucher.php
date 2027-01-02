<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceiptVoucher extends Model
{
    use HasFactory, SoftDeletes;
    protected $guarded = []; 

    protected $casts = [
        'updated_by' => 'array',
        'printed_by' => 'array',
    ];

    public function company() {
        return $this->belongsTo(Company::class);
    }
    public function branch() {
        return $this->belongsTo(Branch::class);
    }
    public function booking() {
        return $this->belongsTo(Booking::class);
    }
    // 🔥 NAYA: Direct Customer Relation 🔥
    public function customer() {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function project()
{
    return $this->belongsTo(\App\Models\Project::class, 'project_id');
}

public function phase()
{
    return $this->belongsTo(\App\Models\Phase::class, 'phase_id');
}

}
