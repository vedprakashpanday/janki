<?php

namespace App\Jobs;

use App\Models\SocialPostComment;
use App\Services\MetaSocialPublisherService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReplySocialCommentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 180;

    public function __construct(
        public array $commentIds,
        public string $replyText,
        public string $repliedByName
    ) {}

    public function handle(MetaSocialPublisherService $meta): void
    {
        $comments = SocialPostComment::whereIn('id', $this->commentIds)->get();

        foreach ($comments as $comment) {
            $meta->replyToFacebookComment($comment, $this->replyText, $this->repliedByName);
            sleep(2); // Rate-limit se bachne ke liye 2 sec gap
        }
    }
}
