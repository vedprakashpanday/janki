<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingUnit extends Model
{
    use HasFactory;

    protected $guarded = [];

    // Relationships
    public function booking() { 
        return $this->belongsTo(Booking::class, 'booking_id'); 
    }
    public function propertyUnit() { 
        return $this->belongsTo(PropertyUnit::class, 'property_unit_id'); 
    }
}