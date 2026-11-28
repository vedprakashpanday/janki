<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrivilegedAccess extends Model
{
    use HasFactory;

    protected $table = 'privileged_accesses';

    protected $fillable = [
        'user_id',
        'user_type',
        'allowed_modules',
        'granted_by',
    ];

    protected $casts = [
        'allowed_modules' => 'array',
    ];
}