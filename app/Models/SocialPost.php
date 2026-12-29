<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SocialPost extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'social_posts';

    protected $fillable = [
        'company_id',
        'branch_id',
        'author_table',
        'author_id',
        'author_profile_id',
        'author_name',
        'author_role',
        'company_name',
        'branch_name',
        'title',
        'slug',
        'description',
        'final_caption',
        'images',
        'status',
        'rejection_reason',
        'approved_by',
        'approved_by_table',
        'approved_by_name',
        'approved_at',
        'fb_post_id',
        'ig_post_id',
        'social_sync_status',
        'social_sync_error',
    ];

    protected $casts = [
        'images' => 'array',
        'approved_at' => 'datetime',
    ];
}
