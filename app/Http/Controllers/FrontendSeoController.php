<?php

namespace App\Http\Controllers;

use App\Models\SocialPost;
use App\Models\SeoLocationPage;
use App\Services\SeoConfigService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FrontendSeoController extends Controller
{
    public function sitemap()
    {
        $seoService = app(SeoConfigService::class);
        $xml = Cache::remember('frontend_sitemap_xml', 600, function () use ($seoService) {
            $baseUrl = rtrim(url('/'), '/');
            $urls = [];

            // 1. Static / Core Public Pages
            $staticPages = [
                ['loc' => $baseUrl . '/',              'changefreq' => 'daily',   'priority' => '1.0', 'lastmod' => now()->toAtomString()],
                ['loc' => $baseUrl . '/blogs',         'changefreq' => 'daily',   'priority' => '0.9', 'lastmod' => now()->toAtomString()],
                ['loc' => $baseUrl . '/about-company', 'changefreq' => 'monthly', 'priority' => '0.7', 'lastmod' => now()->toAtomString()],
                ['loc' => $baseUrl . '/about-director', 'changefreq' => 'monthly', 'priority' => '0.7', 'lastmod' => now()->toAtomString()],
                ['loc' => $baseUrl . '/privacy-policy', 'changefreq' => 'yearly',  'priority' => '0.3', 'lastmod' => now()->toAtomString()],
                ['loc' => $baseUrl . '/terms',         'changefreq' => 'yearly',  'priority' => '0.3', 'lastmod' => now()->toAtomString()],
                ['loc' => $baseUrl . '/refund-policy', 'changefreq' => 'yearly',  'priority' => '0.3', 'lastmod' => now()->toAtomString()],
            ];

            foreach ($staticPages as $sp) {
                $urls[] = $sp;
            }

            // 2. Active Phase Maps (Sirf wahi phases jinka map drawn hai, coming-soon nahi)
            if (Schema::hasTable('phases') && Schema::hasTable('property_units')) {
                $excludedPhaseIds = $seoService->getComingSoonPhaseIds();

                $phasesWithMap = DB::table('property_units')
                    ->whereNotNull('map_coordinates')
                    ->where('map_coordinates', '!=', '')
                    ->where('map_coordinates', '!=', '[]')
                    ->whereNotIn('phase_id', $excludedPhaseIds)
                    ->when(Schema::hasColumn('property_units', 'deleted_at'), fn($q) => $q->whereNull('deleted_at'))
                    ->distinct()
                    ->pluck('phase_id')
                    ->filter()
                    ->all();

                if (!empty($phasesWithMap)) {
                    $phQ = DB::table('phases')->whereIn('id', $phasesWithMap);
                    if (Schema::hasColumn('phases', 'deleted_at')) $phQ->whereNull('deleted_at');
                    if (Schema::hasColumn('phases', 'status')) $phQ->whereRaw("LOWER(TRIM(status)) = 'active'");

                    foreach ($phQ->orderBy('id', 'asc')->get(['id', 'updated_at']) as $ph) {
                        if (in_array((int) $ph->id, $excludedPhaseIds, true)) {
                            continue;
                        }
                        $urls[] = [
                            'loc'        => $baseUrl . '/projects/phase/' . $ph->id . '/map',
                            'changefreq' => 'weekly',
                            'priority'   => '0.85',
                            'lastmod'    => $ph->updated_at ? \Carbon\Carbon::parse($ph->updated_at)->toAtomString() : now()->toAtomString(),
                        ];
                    }
                }
            }

            // 2B. Published Dynamic Location SEO Landing Pages (/plots-in-{slug})
            foreach ($seoService->getPublishedLocationPages() as $locPage) {
                $urls[] = [
                    'loc'        => $locPage['url'],
                    'changefreq' => 'weekly',
                    'priority'   => '0.9',
                    'lastmod'    => $locPage['updated_at'] ?? now()->toAtomString(),
                ];
            }

            // 3. Approved Blog Posts (Daily 4-5 posts auto-indexed + image sitemap tags)
            if (Schema::hasTable('social_posts')) {
                $videoExts = ['mp4', 'mov', 'webm'];
                $posts = SocialPost::where('status', 'approved')
                    ->orderByDesc('approved_at')
                    ->orderByDesc('id')
                    ->get(['slug', 'title', 'description', 'images', 'approved_at', 'updated_at', 'created_at']);

                foreach ($posts as $post) {
                    if (empty($post->slug)) continue;

                    // Thin content (< 150 words) ko sitemap se exclude karein (Hindi + English safe)
                    $plainDesc = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($post->description ?? ''))));
                    $cleanWordText = preg_replace('/https?:\/\/\S+|#[\p{L}\p{N}_]+/u', ' ', $plainDesc);
                    preg_match_all('/[\p{L}\p{N}]+/u', (string) $cleanWordText, $wMatches);
                    $minWords = $seoService->getThinPostMinWords();
                    if ($minWords > 0 && count($wMatches[0] ?? []) < $minWords) {
                        continue;
                    }

                    $postImages = [];
                    if (is_array($post->images)) {
                        foreach ($post->images as $imgPath) {
                            $ext = strtolower(pathinfo((string) $imgPath, PATHINFO_EXTENSION));
                            if (!in_array($ext, $videoExts, true)) {
                                $postImages[] = [
                                    'loc'   => $baseUrl . '/' . ltrim((string) $imgPath, '/'),
                                    'title' => $post->title ?: 'Amitabh Builders Update',
                                ];
                            }
                        }
                    }

                    $lastmodDate = $post->updated_at ?? $post->approved_at ?? $post->created_at;
                    $urls[] = [
                        'loc'        => $baseUrl . '/blogs/' . $post->slug,
                        'changefreq' => 'weekly',
                        'priority'   => '0.8',
                        'lastmod'    => $lastmodDate ? $lastmodDate->toAtomString() : now()->toAtomString(),
                        'images'     => array_slice($postImages, 0, 5),
                    ];
                }
            }

            $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

            foreach ($urls as $u) {
                $out .= "  <url>\n";
                $out .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
                if (!empty($u['lastmod'])) {
                    $out .= '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
                }
                $out .= '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
                $out .= '    <priority>' . $u['priority'] . "</priority>\n";

                if (!empty($u['images'])) {
                    foreach ($u['images'] as $im) {
                        $out .= "    <image:image>\n";
                        $out .= '      <image:loc>' . htmlspecialchars($im['loc'], ENT_XML1, 'UTF-8') . "</image:loc>\n";
                        $out .= '      <image:title>' . htmlspecialchars($im['title'], ENT_XML1, 'UTF-8') . "</image:title>\n";
                        $out .= "    </image:image>\n";
                    }
                }
                $out .= "  </url>\n";
            }

            $out .= '</urlset>';
            return $out;
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function locationPage(string $slug)
    {
        $seoService = app(SeoConfigService::class);
        $seoBundle  = $seoService->getBundle();
        $seoCfg     = $seoBundle['settings'];

        $page = SeoLocationPage::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $comingSoonIds = $seoService->getComingSoonPhaseIds();
        $matchedPhases = collect();
        $isFallbackProjects = false;

        if (Schema::hasTable('phases') && Schema::hasTable('projects')) {
            $projQuery = DB::table('projects');
            if (Schema::hasColumn('projects', 'deleted_at')) $projQuery->whereNull('deleted_at');
            if (Schema::hasColumn('projects', 'status')) $projQuery->whereRaw("LOWER(TRIM(status)) = 'active'");
            $projectsById = $projQuery->get()->keyBy('id');

            $phaseBase = DB::table('phases');
            if (Schema::hasColumn('phases', 'deleted_at')) $phaseBase->whereNull('deleted_at');
            if (Schema::hasColumn('phases', 'status')) $phaseBase->whereRaw("LOWER(TRIM(status)) = 'active'");
            $allActivePhases = $phaseBase->orderBy('id', 'asc')->get();

            $linkedPhaseIds   = array_map('intval', (array) ($page->linked_phase_ids ?? []));
            $linkedProjectIds = array_map('intval', (array) ($page->linked_project_ids ?? []));

            if (!empty($linkedPhaseIds)) {
                $matchedPhases = $allActivePhases->whereIn('id', $linkedPhaseIds)->values();
            } elseif (!empty($linkedProjectIds)) {
                $matchedPhases = $allActivePhases->whereIn('project_id', $linkedProjectIds)->values();
            } else {
                $terms = array_values(array_unique(array_filter(array_map(
                    fn($v) => mb_strtolower(trim((string) $v), 'UTF-8'),
                    array_merge([$page->location_name, $page->city_name], explode(',', (string) $page->location_name))
                ), fn($v) => mb_strlen($v) >= 3)));

                $matchedPhases = $allActivePhases->filter(function ($ph) use ($projectsById, $terms) {
                    $proj = $projectsById->get($ph->project_id);
                    $haystack = mb_strtolower(implode(' ', [
                        $ph->phase_name ?? '',
                        $ph->phase_location ?? '',
                        $ph->location ?? '',
                        $proj->project_name ?? '',
                        $proj->location ?? '',
                    ]), 'UTF-8');

                    foreach ($terms as $t) {
                        if (str_contains($haystack, $t)) {
                            return true;
                        }
                    }
                    return false;
                })->values();
            }

            if ($matchedPhases->isEmpty()) {
                $isFallbackProjects = true;
                $matchedPhases = $allActivePhases->take(6)->values();
            }

            // Map & Available Plot Counts
            $phaseIds = $matchedPhases->pluck('id')->all();
            $unitStats = [];
            if (!empty($phaseIds) && Schema::hasTable('property_units')) {
                $uq = DB::table('property_units')->whereIn('phase_id', $phaseIds);
                if (Schema::hasColumn('property_units', 'deleted_at')) $uq->whereNull('deleted_at');
                if (Schema::hasColumn('property_units', 'status')) $uq->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) != 'inactive'");
                if (Schema::hasColumn('property_units', 'is_split_container')) {
                    $uq->where(fn($q) => $q->whereNull('is_split_container')->orWhere('is_split_container', 0));
                }

                foreach ($uq->get(['phase_id', 'availability_status', 'map_coordinates', 'virtual_map_coordinates', 'property_area_id', 'virtual_area']) as $u) {
                    $pid = (int) $u->phase_id;
                    if (!isset($unitStats[$pid])) {
                        $unitStats[$pid] = ['available' => 0, 'has_map' => false];
                    }
                    if (!empty($u->map_coordinates) || !empty($u->virtual_map_coordinates)) {
                        $unitStats[$pid]['has_map'] = true;
                    }
                    if (($u->property_area_id !== null || $u->virtual_area !== null) && strtolower((string) $u->availability_status) === 'available') {
                        $unitStats[$pid]['available']++;
                    }
                }
            }

            $matchedPhases = $matchedPhases->map(function ($ph) use ($projectsById, $unitStats, $comingSoonIds) {
                $proj = $projectsById->get($ph->project_id);
                $st   = $unitStats[(int) $ph->id] ?? ['available' => 0, 'has_map' => false];
                $isComingSoon = in_array((int) $ph->id, $comingSoonIds, true) || !$st['has_map'];

                return (object) [
                    'id'              => (int) $ph->id,
                    'project_name'    => $proj->project_name ?? 'Janki Villa',
                    'phase_name'      => $ph->phase_name ?? '',
                    'location'        => trim((string) ($ph->phase_location ?? $ph->location ?? ($proj->location ?? 'Bihar'))),
                    'available_count' => $st['available'],
                    'is_coming_soon'  => $isComingSoon,
                    'map_url'         => url('/projects/phase/' . $ph->id . '/map'),
                ];
            });
        }

        $otherLocations = SeoLocationPage::where('status', 'published')
            ->where('id', '!=', $page->id)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->limit(12)
            ->get(['location_name', 'slug']);

        return view('frontend.location_page', [
            'page'               => $page,
            'matchedPhases'      => $matchedPhases,
            'isFallbackProjects' => $isFallbackProjects,
            'otherLocations'     => $otherLocations,
            'seoCfg'             => $seoCfg,
        ]);
    }
}
