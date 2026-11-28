<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class EmployeeLogin extends Model
{
    use HasFactory, Notifiable;

    protected $guarded = [];

    protected $casts = [
        'other_devices'        => 'array',
        'blocked_devices'      => 'array',
        'otp_time_till'        => 'datetime',
        'passkey_locked_until' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'user_id', 'member_id');
    }

    public function sessionLogs()
    {
        return $this->hasMany(EmployeeSessionLog::class, 'user_id', 'user_id');
    }
}