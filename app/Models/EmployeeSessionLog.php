<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeSessionLog extends Model
{
    use HasFactory;

    protected $table = 'employee_session_logs';
    protected $guarded = [];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'user_id', 'member_id');
    }

    public function employeeLogin()
    {
        return $this->belongsTo(EmployeeLogin::class, 'panel_id', 'panel_id');
    }
}