<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialPostComment extends Model
{
    protected $fillable = [
        'social_post_id',
        'page_key',
        'fb_comment_id',
        'commenter_name',
        'comment_text',
        'commented_at',
        'reply_text',
        'fb_reply_id',
        'reply_status',
        'reply_error',
        'replied_by_name',
        'replied_at',
    ];

    protected $casts = [
        'commented_at' => 'datetime',
        'replied_at'   => 'datetime',
    ];

    public function post()
    {
        return $this->belongsTo(SocialPost::class, 'social_post_id');
    }
}
