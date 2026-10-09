<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingEmi extends Model
{
    use HasFactory;

    protected $guarded = [];

    // Relation with Booking
    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}