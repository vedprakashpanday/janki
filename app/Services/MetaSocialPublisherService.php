<?php

namespace App\Services;

use App\Models\SocialPost;
use App\Models\SocialPostComment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MetaSocialPublisherService
{
    protected string $version;
    protected array $pages;

    public function __construct()
    {
        $this->version = config('services.meta_social.version', 'v21.0');
        $this->pages   = config('services.meta_social.pages', []);
    }

    public function publishPost(SocialPost $post): void
    {
        $existingFbIds = json_decode((string) $post->fb_post_id, true);
        $existingIgIds = json_decode((string) $post->ig_post_id, true);

        $fbIds  = is_array($existingFbIds) ? $existingFbIds : [];
        $igIds  = is_array($existingIgIds) ? $existingIgIds : [];
        $errors = [];

        $media = is_array($post->images) ? array_values(array_filter($post->images)) : [];
        $imageUrls  = [];
        $videoUrls  = [];
        $videoPaths = [];

        foreach ($media as $path) {
            $url = rtrim(config('app.url'), '/') . '/' . ltrim($path, '/');
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (in_array($ext, ['mp4', 'mov', 'webm'])) {
                $videoUrls[]  = $url;
                $videoPaths[] = $path;
            } else {
                $imageUrls[] = $url;
            }
        }

        // Check video duration for Facebook Reel eligibility (3 to 90 seconds)
        $isReelEligible = false;
        if (count($videoPaths) > 0) {
            $duration = $this->getVideoDuration($videoPaths[0]);
            if ($duration !== null && $duration >= 3 && $duration <= 90) {
                $isReelEligible = true;
            }
        }

        $fbCaption = (string) $post->final_caption;
        $igCaption = Str::limit($fbCaption, 2150, '...');

        foreach ($this->pages as $key => $page) {
            $token    = $page['access_token'] ?? null;
            $fbPageId = $page['fb_page_id'] ?? null;
            $igId     = $page['ig_account_id'] ?? null;

            if (!$token || !$fbPageId) {
                continue;
            }

            // 1. FACEBOOK PUBLISH (Normal Post + Reel if 3-90 sec)
            if (empty($fbIds[$key])) {
                try {
                    if (count($videoUrls) > 0) {
                        // Normal Facebook Video Post
                        $fbId = $this->publishVideoToFacebook($fbPageId, $token, $fbCaption, $videoUrls[0]);

                        // Also publish as Facebook Reel if within 3-90 seconds
                        if ($isReelEligible) {
                            try {
                                $this->publishReelToFacebook($fbPageId, $token, $fbCaption, $videoUrls[0]);
                            } catch (\Exception $reelEx) {
                                Log::warning("Meta FB Reel Publish Failed [{$key}] Post #{$post->id}: " . $reelEx->getMessage());
                            }
                        }
                    } else {
                        $fbId = $this->publishToFacebook($fbPageId, $token, $fbCaption, $imageUrls);
                    }
                    if ($fbId) {
                        $fbIds[$key] = $fbId;
                    }
                } catch (\Exception $e) {
                    $errors[] = "FB ({$key}): " . $e->getMessage();
                    Log::error("Meta FB Publish Failed [{$key}] Post #{$post->id}: " . $e->getMessage());
                }
            }

            // 2. INSTAGRAM PUBLISH (Video automatically posts as Reel + Feed)
            if ($igId && empty($igIds[$key]) && (count($videoUrls) > 0 || count($imageUrls) > 0)) {
                try {
                    if (count($videoUrls) > 0) {
                        $igPostId = $this->publishVideoToInstagram($igId, $token, $igCaption, $videoUrls[0]);
                    } else {
                        $igPostId = $this->publishToInstagram($igId, $token, $igCaption, $imageUrls);
                    }
                    if ($igPostId) {
                        $igIds[$key] = $igPostId;
                    }
                } catch (\Exception $e) {
                    $errors[] = "IG ({$key}): " . $e->getMessage();
                    Log::error("Meta IG Publish Failed [{$key}] Post #{$post->id}: " . $e->getMessage());
                }
            }
        }

        $post->fb_post_id         = !empty($fbIds) ? json_encode($fbIds) : $post->fb_post_id;
        $post->ig_post_id         = !empty($igIds) ? json_encode($igIds) : $post->ig_post_id;
        $post->social_sync_status = empty($errors) ? 'synced' : ((!empty($fbIds) || !empty($igIds)) ? 'synced' : 'failed');
        $post->social_sync_error  = !empty($errors) ? implode(' | ', $errors) : null;
        $post->save();
    }

    /**
     * Local video file ki duration (seconds me) nikalega via ffprobe
     */
    private function getVideoDuration(string $relativePath): ?float
    {
        $fullPath = public_path(ltrim($relativePath, '/'));
        if (!file_exists($fullPath)) {
            return null;
        }

        $cmd = 'ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . escapeshellarg($fullPath) . ' 2>&1';
        $output = trim((string) shell_exec($cmd));

        return is_numeric($output) ? (float) $output : null;
    }

    /**
     * Facebook: Text-only ya Single/Multiple Images (Hamesha Main Feed par dikhega)
     */
    private function publishToFacebook(string $pageId, string $token, string $caption, array $imageUrls): ?string
    {
        $baseUrl = "https://graph.facebook.com/{$this->version}/{$pageId}";

        if (count($imageUrls) === 0) {
            $res = Http::timeout(30)->post("{$baseUrl}/feed", [
                'message'      => $caption,
                'access_token' => $token,
            ]);
            if (!$res->successful()) {
                throw new \Exception($res->json('error.message') ?? $res->body());
            }
            return $res->json('id');
        }

        $attachedMedia = [];
        foreach (array_slice($imageUrls, 0, 10) as $url) {
            $photoRes = Http::timeout(30)->post("{$baseUrl}/photos", [
                'url'          => $url,
                'published'    => false,
                'access_token' => $token,
            ]);
            if ($photoRes->successful() && $photoRes->json('id')) {
                $attachedMedia[] = ['media_fbid' => $photoRes->json('id')];
            }
        }

        if (empty($attachedMedia)) {
            throw new \Exception('Facebook photo upload failed.');
        }

        $res = Http::timeout(30)->post("{$baseUrl}/feed", [
            'message'        => $caption,
            'attached_media' => $attachedMedia,
            'access_token'   => $token,
        ]);

        if (!$res->successful()) {
            throw new \Exception($res->json('error.message') ?? $res->body());
        }

        return $res->json('id');
    }

    /**
     * Facebook: Normal Video Publish
     */
    private function publishVideoToFacebook(string $pageId, string $token, string $caption, string $videoUrl): ?string
    {
        $res = Http::timeout(120)->post("https://graph.facebook.com/{$this->version}/{$pageId}/videos", [
            'file_url'     => $videoUrl,
            'description'  => $caption,
            'access_token' => $token,
        ]);

        if (!$res->successful()) {
            throw new \Exception($res->json('error.message') ?? $res->body());
        }

        return $res->json('id');
    }

    /**
     * Facebook: Reel Publish (3-step Reels API using hosted file_url)
     */
    private function publishReelToFacebook(string $pageId, string $token, string $caption, string $videoUrl): ?string
    {
        $baseUrl = "https://graph.facebook.com/{$this->version}/{$pageId}/video_reels";

        // Step 1: Initialize Upload Session
        $init = Http::timeout(30)->post($baseUrl, [
            'upload_phase' => 'start',
            'access_token' => $token,
        ]);

        if (!$init->successful() || !$init->json('video_id')) {
            throw new \Exception($init->json('error.message') ?? $init->body());
        }

        $videoId   = $init->json('video_id');
        $uploadUrl = $init->json('upload_url') ?? "https://rupload.facebook.com/video-upload/{$this->version}/{$videoId}";

        // Step 2: Upload Video from Hosted URL
        $upload = Http::timeout(120)->withHeaders([
            'Authorization' => "OAuth {$token}",
            'file_url'      => $videoUrl,
        ])->post($uploadUrl);

        if (!$upload->successful()) {
            throw new \Exception($upload->json('error.message') ?? $upload->body());
        }

        // Step 3: Finish & Publish Reel
        $finish = Http::timeout(60)->post($baseUrl, [
            'upload_phase' => 'finish',
            'video_id'     => $videoId,
            'video_state'  => 'PUBLISHED',
            'description'  => $caption,
            'access_token' => $token,
        ]);

        if (!$finish->successful()) {
            throw new \Exception($finish->json('error.message') ?? $finish->body());
        }

        return $videoId;
    }

    /**
     * Instagram: Video (Reels) Publish with status check
     */
    private function publishVideoToInstagram(string $igId, string $token, string $caption, string $videoUrl): ?string
    {
        $baseUrl = "https://graph.facebook.com/{$this->version}/{$igId}";

        $container = Http::timeout(60)->post("{$baseUrl}/media", [
            'media_type'   => 'REELS',
            'video_url'    => $videoUrl,
            'caption'      => $caption,
            'access_token' => $token,
        ]);

        if (!$container->successful() || !$container->json('id')) {
            throw new \Exception($container->json('error.message') ?? $container->body());
        }

        $creationId = $container->json('id');

        for ($i = 0; $i < 10; $i++) {
            sleep(5);
            $statusRes = Http::timeout(20)->get("https://graph.facebook.com/{$this->version}/{$creationId}", [
                'fields'       => 'status_code',
                'access_token' => $token,
            ]);
            $code = $statusRes->json('status_code');
            if ($code === 'FINISHED') {
                break;
            }
            if ($code === 'ERROR') {
                throw new \Exception('Instagram video processing failed.');
            }
        }

        $publish = Http::timeout(30)->post("{$baseUrl}/media_publish", [
            'creation_id'  => $creationId,
            'access_token' => $token,
        ]);

        if (!$publish->successful()) {
            throw new \Exception($publish->json('error.message') ?? $publish->body());
        }

        return $publish->json('id');
    }

    /**
     * Instagram: Single Image ya Carousel (Multiple Images) support
     */
    private function publishToInstagram(string $igId, string $token, string $caption, array $imageUrls): ?string
    {
        $baseUrl = "https://graph.facebook.com/{$this->version}/{$igId}";

        if (count($imageUrls) === 1) {
            $container = Http::timeout(30)->post("{$baseUrl}/media", [
                'image_url'    => $imageUrls[0],
                'caption'      => $caption,
                'access_token' => $token,
            ]);

            if (!$container->successful() || !$container->json('id')) {
                throw new \Exception($container->json('error.message') ?? $container->body());
            }

            $creationId = $container->json('id');
            sleep(3);

            $publish = Http::timeout(30)->post("{$baseUrl}/media_publish", [
                'creation_id'  => $creationId,
                'access_token' => $token,
            ]);

            if (!$publish->successful()) {
                throw new \Exception($publish->json('error.message') ?? $publish->body());
            }

            return $publish->json('id');
        }

        $childIds = [];
        foreach (array_slice($imageUrls, 0, 10) as $url) {
            $child = Http::timeout(30)->post("{$baseUrl}/media", [
                'image_url'        => $url,
                'is_carousel_item' => true,
                'access_token'     => $token,
            ]);
            if ($child->successful() && $child->json('id')) {
                $childIds[] = $child->json('id');
            }
        }

        if (count($childIds) < 2) {
            throw new \Exception('Instagram carousel child media creation failed.');
        }

        $carousel = Http::timeout(30)->post("{$baseUrl}/media", [
            'media_type'   => 'CAROUSEL',
            'children'     => implode(',', $childIds),
            'caption'      => $caption,
            'access_token' => $token,
        ]);

        if (!$carousel->successful() || !$carousel->json('id')) {
            throw new \Exception($carousel->json('error.message') ?? $carousel->body());
        }

        sleep(4);

        $publish = Http::timeout(30)->post("{$baseUrl}/media_publish", [
            'creation_id'  => $carousel->json('id'),
            'access_token' => $token,
        ]);

        if (!$publish->successful()) {
            throw new \Exception($publish->json('error.message') ?? $publish->body());
        }

        return $publish->json('id');
    }

    /**
     * Facebook Page par published post ka caption update karega
     */
    public function updatePost(SocialPost $post): array
    {
        $results = ['fb_updated' => 0, 'errors' => []];
        $fbIds = json_decode((string) $post->fb_post_id, true);

        if (!is_array($fbIds) || empty($fbIds)) {
            return $results;
        }

        foreach ($fbIds as $key => $fbPostId) {
            $token = $this->pages[$key]['access_token'] ?? null;
            if (!$token || !$fbPostId) continue;

            try {
                $res = Http::timeout(25)->post("https://graph.facebook.com/{$this->version}/{$fbPostId}", [
                    'message'      => $post->final_caption,
                    'access_token' => $token,
                ]);

                if ($res->successful()) {
                    $results['fb_updated']++;
                } else {
                    $results['errors'][] = "FB Update ({$key}): " . ($res->json('error.message') ?? $res->body());
                }
            } catch (\Exception $e) {
                $results['errors'][] = "FB Update ({$key}): " . $e->getMessage();
            }
        }

        return $results;
    }

    /**
     * Facebook Page se published post delete karega
     */
    public function deletePost(SocialPost $post): array
    {
        $results = ['fb_deleted' => 0, 'errors' => []];
        $fbIds = json_decode((string) $post->fb_post_id, true);

        if (!is_array($fbIds) || empty($fbIds)) {
            return $results;
        }

        foreach ($fbIds as $key => $fbPostId) {
            $token = $this->pages[$key]['access_token'] ?? null;
            if (!$token || !$fbPostId) continue;

            try {
                $res = Http::timeout(25)->delete("https://graph.facebook.com/{$this->version}/{$fbPostId}", [
                    'access_token' => $token,
                ]);

                if ($res->successful()) {
                    $results['fb_deleted']++;
                } else {
                    $results['errors'][] = "FB Delete ({$key}): " . ($res->json('error.message') ?? $res->body());
                }
            } catch (\Exception $e) {
                $results['errors'][] = "FB Delete ({$key}): " . $e->getMessage();
            }
        }

        return $results;
    }

    /**
     * Facebook & Instagram se Likes & Comments fetch karke DB me sync karega
     */
    public function syncFacebookEngagement(SocialPost $post): array
    {
        $fbIds = json_decode((string) $post->fb_post_id, true);
        $igIds = json_decode((string) $post->ig_post_id, true);

        $totalLikes = 0;
        $newComments = [];

        // 1. FACEBOOK SYNC
        if (is_array($fbIds)) {
            foreach ($fbIds as $pageKey => $fbPostId) {
                $token = $this->pages[$pageKey]['access_token'] ?? null;
                if (!$token || !$fbPostId) continue;

                try {
                    $res = Http::timeout(25)->get("https://graph.facebook.com/{$this->version}/{$fbPostId}", [
                        'fields'       => 'likes.summary(true),comments.limit(50){id,message,from,created_time}',
                        'access_token' => $token,
                    ]);

                    if (!$res->successful()) continue;

                    $data = $res->json();
                    $totalLikes += (int) ($data['likes']['summary']['total_count'] ?? 0);

                    foreach (($data['comments']['data'] ?? []) as $c) {
                        if (empty($c['id'])) continue;

                        $comment = SocialPostComment::updateOrCreate(
                            ['fb_comment_id' => $c['id']],
                            [
                                'social_post_id' => $post->id,
                                'page_key'       => $pageKey,
                                'commenter_name' => $c['from']['name'] ?? 'Facebook User',
                                'comment_text'   => $c['message'] ?? '',
                                'commented_at'   => !empty($c['created_time']) ? Carbon::parse($c['created_time']) : now(),
                            ]
                        );

                        if ($comment->wasRecentlyCreated) {
                            $newComments[] = [
                                'platform'  => 'Facebook',
                                'commenter' => $comment->commenter_name,
                                'text'      => $comment->comment_text,
                            ];
                        }
                    }
                } catch (\Exception $e) {
                    Log::error("FB Engagement Sync Error [{$pageKey}] Post #{$post->id}: " . $e->getMessage());
                }
            }
        }

        // 2. INSTAGRAM SYNC
        if (is_array($igIds)) {
            foreach ($igIds as $pageKey => $igPostId) {
                $token = $this->pages[$pageKey]['access_token'] ?? null;
                if (!$token || !$igPostId) continue;

                try {
                    $res = Http::timeout(25)->get("https://graph.facebook.com/{$this->version}/{$igPostId}/comments", [
                        'fields'       => 'id,text,username,timestamp',
                        'limit'        => 50,
                        'access_token' => $token,
                    ]);

                    if (!$res->successful()) continue;

                    foreach (($res->json('data') ?? []) as $c) {
                        if (empty($c['id'])) continue;

                        $comment = SocialPostComment::updateOrCreate(
                            ['fb_comment_id' => 'ig_' . $c['id']],
                            [
                                'social_post_id' => $post->id,
                                'page_key'       => $pageKey,
                                'commenter_name' => '@' . ($c['username'] ?? 'instagram_user'),
                                'comment_text'   => $c['text'] ?? '',
                                'commented_at'   => !empty($c['timestamp']) ? Carbon::parse($c['timestamp']) : now(),
                            ]
                        );

                        if ($comment->wasRecentlyCreated) {
                            $newComments[] = [
                                'platform'  => 'Instagram',
                                'commenter' => $comment->commenter_name,
                                'text'      => $comment->comment_text,
                            ];
                        }
                    }
                } catch (\Exception $e) {
                    Log::error("IG Engagement Sync Error [{$pageKey}] Post #{$post->id}: " . $e->getMessage());
                }
            }
        }

        $totalComments = SocialPostComment::where('social_post_id', $post->id)->count();

        $post->fb_likes_count    = $totalLikes;
        $post->fb_comments_count = $totalComments;
        $post->save();

        return [
            'likes'        => $totalLikes,
            'comments'     => $totalComments,
            'new_comments' => $newComments,
        ];
    }

    /**
     * Kisi ek Facebook Comment par Reply bhejega
     */
    public function replyToFacebookComment(SocialPostComment $comment, string $replyText, string $repliedByName): void
    {
        $token = $this->pages[$comment->page_key]['access_token'] ?? null;
        if (!$token) {
            $comment->update(['reply_status' => 'failed', 'reply_error' => 'Page token missing.']);
            return;
        }

        try {
            $res = Http::timeout(25)->post("https://graph.facebook.com/{$this->version}/{$comment->fb_comment_id}/comments", [
                'message'      => $replyText,
                'access_token' => $token,
            ]);

            if ($res->successful()) {
                $comment->update([
                    'reply_text'      => $replyText,
                    'fb_reply_id'     => $res->json('id'),
                    'reply_status'    => 'replied',
                    'reply_error'     => null,
                    'replied_by_name' => $repliedByName,
                    'replied_at'      => now(),
                ]);
            } else {
                $comment->update([
                    'reply_status' => 'failed',
                    'reply_error'  => $res->json('error.message') ?? $res->body(),
                ]);
            }
        } catch (\Exception $e) {
            $comment->update([
                'reply_status' => 'failed',
                'reply_error'  => $e->getMessage(),
            ]);
        }
    }
}
