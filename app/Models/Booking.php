<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

   // Relationships
    public function company() { 
        return $this->belongsTo(Company::class, 'company_id'); 
    }
    public function branch() { 
        return $this->belongsTo(Branch::class, 'branch_id'); 
    }

    public function project() { 
        return $this->belongsTo(Project::class, 'project_id'); 
    }



    public function phase() { 
        return $this->belongsTo(Phase::class, 'phase_id'); 
    }
    public function customer() { 
        return $this->belongsTo(Customer::class, 'customer_id'); 
    }
    public function emiPlan() { 
        return $this->belongsTo(PropertyEmiPlan::class, 'emi_plan_id'); 
    }
    public function bookingUnits() { 
        return $this->hasMany(BookingUnit::class, 'booking_id'); 
    }
    public function cadreDiscounts() { 
        return $this->hasMany(BookingCadreDiscount::class, 'booking_id'); 
    }

    // app/Models/Booking.php
public function penalties() {
    return $this->hasMany(EmiPenalty::class, 'booking_id');
}

public function offers() {
    return $this->hasMany(BookingOffer::class, 'booking_id'); // Naya model jo banana padega
}

// ==========================================
    // 🔥 NAYA RELATION ADD KAREIN 🔥
    // ==========================================
    public function bookingEmis() 
    { 
        return $this->hasMany(BookingEmi::class, 'booking_id'); 
    }

// 🟢 NAYA RELATION: Jisne create kiya uska pura Model fetch karne ke liye
    public function creator()
    {
        return $this->morphTo('creator', 'created_by_type', 'created_by');
    }

    public function declarationForm()
    {
        return $this->belongsTo(\App\Models\DeclarationForm::class, 'declaration_form_id');
    }

}