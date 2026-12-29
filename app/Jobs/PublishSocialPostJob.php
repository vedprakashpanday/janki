<?php

namespace App\Jobs;

use App\Models\SocialPost;
use App\Services\MetaSocialPublisherService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class PublishSocialPostJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;
    public int $backoff = 15;

    public function __construct(public int $postId) {}

    public function handle(MetaSocialPublisherService $publisher): void
    {
        $post = SocialPost::find($this->postId);
        if (!$post || $post->status !== 'approved') {
            return;
        }

        $publisher->publishPost($post);
    }
}