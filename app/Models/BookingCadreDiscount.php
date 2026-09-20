<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingCadreDiscount extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function booking() { return $this->belongsTo(Booking::class); }
    public function member() { return $this->belongsTo(Member::class, 'associate_member_id'); }
    public function fromDesignation() { return $this->belongsTo(Designation::class, 'from_designation_id'); }
    public function toDesignation() { return $this->belongsTo(Designation::class, 'to_designation_id'); }
}