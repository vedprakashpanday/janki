<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GarbageCleanerSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'model_class',
        'table_name',
        'retention_period',
    ];
}