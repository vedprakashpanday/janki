<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class Director extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;
    protected $guard_name = 'web';
    protected $guarded = ['id'];



    protected $hidden = [
        'password',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($director) {
            if (isset($director->password)) {
                $director->password = bcrypt($director->password);
            }
        });

        static::updating(function ($director) {
            if ($director->isDirty('password')) {
                $director->password = bcrypt($director->password);
            }
        });
    }

    public function companies()
    {
        return $this->belongsToMany(Company::class, 'company_director', 'director_id', 'company_id')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function bankAccounts()
    {
        return $this->hasMany(BankDetail::class, 'member_id', 'director_id');
    }

    public function tasksAssigned()
    {
        return $this->morphMany(Task::class, 'assigner');
    }
}
