<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeNoc extends Model
{
    use HasFactory, SoftDeletes; // SoftDeletes add kiya gaya

    protected $guarded = [];

    protected $casts = [
        'reasons' => 'array',
        'creation_date' => 'date',
        'job_separation_date' => 'date',
    ];

    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
    public function creator() { return $this->belongsTo(Employee::class, 'created_by'); }
    public function company() { return $this->belongsTo(Company::class, 'company_id'); }
    public function branch() { return $this->belongsTo(Branch::class, 'branch_id'); }
    public function department() { return $this->belongsTo(Department::class, 'department_id'); }
    public function designation() { return $this->belongsTo(Designation::class, 'designation_id'); }
}