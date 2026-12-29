<?php

namespace App\Console\Commands;

use App\Models\SocialPost;
use App\Services\MetaSocialPublisherService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SyncSocialCommentsCommand extends Command
{
    protected $signature = 'social:sync-comments';
    protected $description = 'Sync Facebook & Instagram comments and notify author, approver, admin, CEO, director & privileged employees';

    public function handle(MetaSocialPublisherService $publisher): int
    {
        // Last 30 din ki approved posts jinka FB ya IG post ID hai
        $posts = SocialPost::where('status', 'approved')
            ->where('created_at', '>=', now()->subDays(30))
            ->where(function ($q) {
                $q->whereNotNull('fb_post_id')->orWhereNotNull('ig_post_id');
            })
            ->get();

        foreach ($posts as $post) {
            $result = $publisher->syncFacebookEngagement($post);

            if (!empty($result['new_comments'])) {
                $this->sendNotifications($post, $result['new_comments']);
            }
        }

        $this->info('Social comments synced for ' . $posts->count() . ' posts.');
        return self::SUCCESS;
    }

    private function sendNotifications(SocialPost $post, array $newComments): void
    {
        $count = count($newComments);
        $first = $newComments[0];
        $postTitle = Str::limit($post->title ?: $post->description, 45);

        $title = "New {$first['platform']} Comment" . ($count > 1 ? "s ({$count})" : '');
        $message = "{$first['commenter']}: \"" . Str::limit($first['text'], 60) . "\" on \"{$postTitle}\"";

        $recipients = [];

        // 1. Post Author (Post karne wala)
        if (!empty($post->author_id) && !empty($post->author_type)) {
            $authorPortal = str_contains(strtolower($post->author_type), 'member') ? 'member'
                : (str_contains(strtolower($post->author_type), 'employee') || str_contains(strtolower($post->author_type), 'adm') ? 'employee' : 'admin');

            $recipients[] = [
                'type' => $post->author_type,
                'id'   => $post->author_id,
                'url'  => "/{$authorPortal}/my-posts?open_comments={$post->id}",
            ];
        }

        // 2. Master Admins (users table)
        $admins = DB::table('users')
            ->whereIn(DB::raw('LOWER(role)'), ['admin', 'superadmin', 'super_admin', 'ceo'])
            ->pluck('id');
        foreach ($admins as $id) {
            $recipients[] = [
                'type' => 'App\\Models\\User',
                'id'   => $id,
                'url'  => "/admin/social-posts/approvals?open_comments={$post->id}",
            ];
        }

        // 3. CEOs (super_admins table)
        if (DB::getSchemaBuilder()->hasTable('super_admins')) {
            $ceos = DB::table('super_admins')->pluck('id');
            foreach ($ceos as $id) {
                $recipients[] = [
                    'type' => 'App\\Models\\SuperAdmin',
                    'id'   => $id,
                    'url'  => "/ceo/social-posts/approvals?open_comments={$post->id}",
                ];
            }
        }

        // 4. Directors (directors table)
        if (DB::getSchemaBuilder()->hasTable('directors')) {
            $directors = DB::table('directors')->pluck('id');
            foreach ($directors as $id) {
                $recipients[] = [
                    'type' => 'App\\Models\\Director',
                    'id'   => $id,
                    'url'  => "/director/social-posts/approvals?open_comments={$post->id}",
                ];
            }
        }

        // 5. Employees with Admin Privilege (privileged_accesses table)
        if (DB::getSchemaBuilder()->hasTable('privileged_accesses')) {
            $privEmps = DB::table('privileged_accesses')
                ->where('user_type', 'employee')
                ->get(['user_id', 'allowed_modules']);

            foreach ($privEmps as $pe) {
                $mods = $pe->allowed_modules ? json_decode($pe->allowed_modules, true) : ['*'];
                if (empty($mods) || in_array('*', $mods, true) || in_array('social_posts', $mods, true) || in_array('blogs', $mods, true)) {
                    $recipients[] = [
                        'type' => 'App\\Models\\Employee',
                        'id'   => $pe->user_id,
                        'url'  => "/employee/social-posts/approvals?open_comments={$post->id}",
                    ];
                }
            }
        }

        // Duplicate recipients hatayein aur notifications table me insert karein
        $unique = [];
        foreach ($recipients as $r) {
            $key = $r['type'] . ':' . $r['id'];
            if (isset($unique[$key])) continue;
            $unique[$key] = true;

            DB::table('notifications')->insert([
                'id'              => (string) Str::uuid(),
                'type'            => 'App\\Notifications\\SocialCommentNotification',
                'notifiable_type' => $r['type'],
                'notifiable_id'   => $r['id'],
                'data'            => json_encode([
                    'title'      => $title,
                    'message'    => $message,
                    'url'        => $r['url'],
                    'icon'       => $first['platform'] === 'Instagram' ? 'fa-comment-dots' : 'fa-comments',
                    'colorClass' => 'text-info',
                ]),
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }
    }
}
