<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerCalling extends Model
{
    use HasFactory;

    protected $table = 'customer_callings';
    protected $guarded = [];

    // Relation with Customer
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    // Relation with Telecaller (Employee)
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}