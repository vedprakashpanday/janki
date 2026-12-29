<?php

namespace App\Console\Commands;

use App\Models\SocialPost;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FixBlogSlugsCommand extends Command
{
    protected $signature = 'blogs:fix-slugs';
    protected $description = 'Clean old Hindi/garbled blog slugs and save 301 redirects';

    public function handle(): int
    {
        $posts = SocialPost::orderBy('id', 'asc')->get();
        $updated = 0;

        foreach ($posts as $post) {
            $oldSlug = (string) $post->slug;
            $newSlug = $this->makeSeoSlug((string) ($post->title ?? ''), (string) ($post->description ?? ''), (int) $post->id);

            if ($oldSlug === $newSlug) {
                continue;
            }

            if ($oldSlug !== '') {
                DB::table('social_post_slug_redirects')->updateOrInsert(
                    ['old_slug' => $oldSlug],
                    [
                        'social_post_id' => $post->id,
                        'updated_at'     => now(),
                        'created_at'     => now(),
                    ]
                );
            }

            $post->slug = $newSlug;
            $post->save();
            $updated++;
            $this->line("#{$post->id}: {$oldSlug} -> {$newSlug}");
        }

        Cache::forget('frontend_sitemap_xml');
        Cache::forget('frontend_welcome_data_v1');

        $this->info("Done! {$updated} blog slug(s) updated & 301 redirects saved.");
        return self::SUCCESS;
    }

    private function makeSeoSlug(string $title, string $description, int $ignoreId): string
    {
        $source = trim($title) !== '' ? $title : mb_substr(strip_tags($description), 0, 70);
        $source = preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', ' ', $source);

        $map = [
            'क' => 'k',
            'ख' => 'kh',
            'ग' => 'g',
            'घ' => 'gh',
            'ङ' => 'n',
            'च' => 'ch',
            'छ' => 'chh',
            'ज' => 'j',
            'झ' => 'jh',
            'ञ' => 'ny',
            'ट' => 't',
            'ठ' => 'th',
            'ड' => 'd',
            'ढ' => 'dh',
            'ण' => 'n',
            'त' => 't',
            'थ' => 'th',
            'द' => 'd',
            'ध' => 'dh',
            'न' => 'n',
            'प' => 'p',
            'फ' => 'ph',
            'ब' => 'b',
            'भ' => 'bh',
            'म' => 'm',
            'य' => 'y',
            'र' => 'r',
            'ल' => 'l',
            'व' => 'v',
            'श' => 'sh',
            'ष' => 'sh',
            'स' => 's',
            'ह' => 'h',
            'ा' => 'a',
            'ि' => 'i',
            'ी' => 'ee',
            'ु' => 'u',
            'ू' => 'oo',
            'े' => 'e',
            'ै' => 'ai',
            'ो' => 'o',
            'ौ' => 'au',
            'ृ' => 'ri',
            'ं' => 'n',
            'ँ' => 'n',
            'ः' => 'h',
            '्' => '',
            '़' => '',
            'अ' => 'a',
            'आ' => 'aa',
            'इ' => 'i',
            'ई' => 'ee',
            'उ' => 'u',
            'ऊ' => 'oo',
            'ए' => 'e',
            'ऐ' => 'ai',
            'ओ' => 'o',
            'औ' => 'au',
            '०' => '0',
            '१' => '1',
            '२' => '2',
            '३' => '3',
            '४' => '4',
            '५' => '5',
            '६' => '6',
            '७' => '7',
            '८' => '8',
            '९' => '9',
        ];

        $translit = strtr($source, $map);
        $slugBase = Str::slug(Str::limit($translit, 70, ''));

        if ($slugBase === '') {
            $slugBase = 'janki-villa-update-' . $ignoreId;
        }

        $slug = $slugBase;
        $i = 2;
        while (SocialPost::where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
            $slug = $slugBase . '-' . $i++;
        }

        return $slug;
    }
}
