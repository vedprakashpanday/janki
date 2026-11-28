<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NoticeWorkingDay extends Model
{
    use HasFactory;

    protected $guarded = [];

    // JSON column ko array me cast karne ke liye
    protected $casts = [
        'custom_dates' => 'array',
    ];

    public function notice()
    {
        return $this->belongsTo(Notice::class, 'notice_id');
    }
}