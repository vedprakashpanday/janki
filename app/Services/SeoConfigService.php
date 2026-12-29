<?php

namespace App\Services;

use App\Models\SeoLocationPage;
use App\Models\SeoSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SeoConfigService
{
    public const CACHE_KEY = 'seo_dynamic_bundle_v1';

    /**
     * Default global SEO config (matches current site + custom Darbhanga landmarks).
     */
    public function defaultSettings(): array
    {
        return [
            'brand_name'                  => 'Janki Villa',
            'home_title'                  => 'Janki Villa — RERA Registered Plots & Villas in Darbhanga, Bihar | Easy EMI',
            'home_meta_description'       => 'Buy RERA registered residential plots and luxury villas at Janki Villa by Amitabh Builders & Developers Pvt. Ltd. across Darbhanga, Kharthua, Madhubani & Saharsa with flexible EMI plans.',
            'default_meta_description'    => 'RERA Registered residential plots and luxury villas at Janki Villa, Darbhanga, Saharsa & Bihar by Amitabh Builders & Developers Pvt. Ltd. Clear title & flexible EMI plans.',
            'primary_phone'               => '+91-9472467007',
            'whatsapp_number'             => '9472467007',
            'primary_email'               => 'abdeveloperspl@gmail.com',
            'postal_code'                 => '846007',
            'target_keywords'             => [
                'Plots in Darbhanga',
                'Plots in Kharthua Darbhanga',
                'Plots near Darbhanga Airport',
                'Plots near Amas Darbhanga Expressway',
                'Residential Plots in Kakarghati Darbhanga',
                'EMI Plots in Darbhanga',
                'Plots in Saharsa',
                'Plots in Madhubani',
                '4BHK Villas in Darbhanga',
                'RERA Registered Township Bihar',
                'Janki Villa Darbhanga',
                'Amitabh Builders & Developers',
            ],
            'custom_areas'                => [
                'Darbhanga',
                'Kharthua, Darbhanga',
                'Darbhanga Airport, Darbhanga',
                'Darbhanga International Airport, Darbhanga',
                'Amas-Darbhanga Expressway, Darbhanga',
                'Kakarghati, Darbhanga',
                'Madhubani',
                'Saharsa',
                'Bihar',
            ],
            'coming_soon_phase_ids'       => [2],
            'thin_post_min_words'         => 150,
            'auto_sync_db_locations'      => true,
            'show_popular_searches_strip' => true,
        ];
    }

    /**
     * Cached complete SEO bundle for frontend layout, homepage, sitemap, and project controllers.
     */
    public function getBundle(): array
    {
        return Cache::remember(self::CACHE_KEY, 600, function () {
            $defaults = $this->defaultSettings();
            $row = Schema::hasTable('seo_settings') ? SeoSetting::first() : null;

            $settings = $defaults;
            if ($row) {
                $settings = [
                    'brand_name'                  => trim((string) ($row->brand_name ?: $defaults['brand_name'])),
                    'home_title'                  => trim((string) ($row->home_title ?: $defaults['home_title'])),
                    'home_meta_description'       => trim((string) ($row->home_meta_description ?: $defaults['home_meta_description'])),
                    'default_meta_description'    => trim((string) ($row->default_meta_description ?: $defaults['default_meta_description'])),
                    'primary_phone'               => trim((string) ($row->primary_phone ?: $defaults['primary_phone'])),
                    'whatsapp_number'             => trim((string) ($row->whatsapp_number ?: $defaults['whatsapp_number'])),
                    'primary_email'               => trim((string) ($row->primary_email ?: $defaults['primary_email'])),
                    'postal_code'                 => trim((string) ($row->postal_code ?: $defaults['postal_code'])),
                    'target_keywords'             => $this->normalizeStringList($row->target_keywords ?? $defaults['target_keywords']),
                    'custom_areas'                => $this->normalizeStringList($row->custom_areas ?? $defaults['custom_areas']),
                    'coming_soon_phase_ids'       => $this->normalizeIntList($row->coming_soon_phase_ids ?? $defaults['coming_soon_phase_ids']),
                    'thin_post_min_words'         => max(0, (int) ($row->thin_post_min_words ?? $defaults['thin_post_min_words'])),
                    'auto_sync_db_locations'      => (bool) ($row->auto_sync_db_locations ?? true),
                    'show_popular_searches_strip' => (bool) ($row->show_popular_searches_strip ?? true),
                ];
            }

            $publishedPages = [];
            if (Schema::hasTable('seo_location_pages')) {
                $publishedPages = SeoLocationPage::where('status', 'published')
                    ->orderBy('sort_order', 'asc')
                    ->orderBy('id', 'asc')
                    ->get()
                    ->map(function (SeoLocationPage $p) {
                        return [
                            'id'            => (int) $p->id,
                            'location_name' => $p->location_name,
                            'city_name'     => $p->city_name ?: $p->location_name,
                            'slug'          => $p->slug,
                            'url'           => url('/plots-in-' . $p->slug),
                            'h1_heading'    => $p->h1_heading ?: ('Residential Plots & Villas in ' . $p->location_name),
                            'keywords'      => $this->normalizeStringList($p->keywords ?? []),
                            'show_in_footer' => (bool) $p->show_in_footer,
                            'updated_at'    => $p->updated_at ? $p->updated_at->toAtomString() : now()->toAtomString(),
                        ];
                    })
                    ->all();
            }

            $dbLocations = $settings['auto_sync_db_locations']
                ? $this->discoverDbLocations()
                : [];

            $mergedAreas = $this->buildMergedAreas(
                $settings['custom_areas'],
                $dbLocations,
                $publishedPages
            );

            $mergedKeywords = $this->mergeKeywords(
                $settings['target_keywords'],
                $publishedPages,
                $dbLocations
            );

            return [
                'settings'        => $settings,
                'db_locations'    => $dbLocations,
                'area_served'     => $mergedAreas['schema'],
                'area_names'      => $mergedAreas['names'],
                'keywords'        => $mergedKeywords,
                'location_pages'  => $publishedPages,
            ];
        });
    }

    public function getSettings(): array
    {
        return $this->getBundle()['settings'];
    }

    public function getComingSoonPhaseIds(): array
    {
        return $this->getBundle()['settings']['coming_soon_phase_ids'] ?? [2];
    }

    public function getThinPostMinWords(): int
    {
        return (int) ($this->getBundle()['settings']['thin_post_min_words'] ?? 150);
    }

    public function getAreaServedSchema(): array
    {
        return $this->getBundle()['area_served'] ?? [];
    }

    public function getAreaNames(): array
    {
        return $this->getBundle()['area_names'] ?? ['Darbhanga', 'Saharsa', 'Bihar'];
    }

    public function getKeywords(): array
    {
        return $this->getBundle()['keywords'] ?? [];
    }

    public function getPublishedLocationPages(): array
    {
        return $this->getBundle()['location_pages'] ?? [];
    }

    /**
     * Auto-discover cities & project/phase locations from live ERP tables.
     */
    public function discoverDbLocations(): array
    {
        $discovered = [];
        $seen = [];

        $push = function (?string $rawName, string $type = 'Place', string $source = '') use (&$discovered, &$seen) {
            $clean = trim(preg_replace('/\s+/', ' ', (string) $rawName));
            if ($clean === '' || mb_strlen($clean) < 3 || mb_strlen($clean) > 65) {
                return;
            }
            // Full street addresses ko skip karein
            if (preg_match('/\b(floor|building|pappu|flat\s*no|house\s*no|ward\s*no|pin\s*code)\b/i', $clean)) {
                return;
            }
            $key = mb_strtolower($clean, 'UTF-8');
            if (isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;
            $discovered[] = [
                'name'   => $clean,
                'type'   => $type,
                'source' => $source,
            ];
        };

        // 1. Active Companies -> district & state
        if (Schema::hasTable('companies')) {
            $q = DB::table('companies');
            if (Schema::hasColumn('companies', 'deleted_at')) $q->whereNull('deleted_at');
            if (Schema::hasColumn('companies', 'status')) $q->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");

            $cols = array_values(array_filter(['district', 'state'], fn($c) => Schema::hasColumn('companies', $c)));
            if (!empty($cols)) {
                foreach ($q->get($cols) as $row) {
                    if (!empty($row->district)) {
                        $push($this->titleCasePlace((string) $row->district), 'City', 'company');
                    }
                    if (!empty($row->state)) {
                        $push($this->titleCasePlace((string) $row->state), 'State', 'company');
                    }
                }
            }
        }

        // 2. Active Branches -> district / city
        if (Schema::hasTable('branches')) {
            $q = DB::table('branches');
            if (Schema::hasColumn('branches', 'deleted_at')) $q->whereNull('deleted_at');
            if (Schema::hasColumn('branches', 'branch_status')) {
                $q->whereRaw("LOWER(TRIM(COALESCE(branch_status, 'active'))) = 'active'");
            } elseif (Schema::hasColumn('branches', 'status')) {
                $q->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");
            }

            $cols = array_values(array_filter(['district', 'city'], fn($c) => Schema::hasColumn('branches', $c)));
            if (!empty($cols)) {
                foreach ($q->get($cols) as $row) {
                    if (!empty($row->district)) {
                        $push($this->titleCasePlace((string) $row->district), 'City', 'branch');
                    }
                    if (!empty($row->city)) {
                        $push($this->titleCasePlace((string) $row->city), 'City', 'branch');
                    }
                }
            }
        }

        // 3. Active Projects -> location
        if (Schema::hasTable('projects') && Schema::hasColumn('projects', 'location')) {
            $q = DB::table('projects');
            if (Schema::hasColumn('projects', 'deleted_at')) $q->whereNull('deleted_at');
            if (Schema::hasColumn('projects', 'status')) $q->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");

            foreach ($q->pluck('location') as $loc) {
                $push((string) $loc, 'Place', 'project');
            }
        }

        // 4. Active Phases -> phase_location / location
        if (Schema::hasTable('phases')) {
            $q = DB::table('phases');
            if (Schema::hasColumn('phases', 'deleted_at')) $q->whereNull('deleted_at');
            if (Schema::hasColumn('phases', 'status')) $q->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");

            $cols = array_values(array_filter(['phase_location', 'location'], fn($c) => Schema::hasColumn('phases', $c)));
            if (!empty($cols)) {
                foreach ($q->get($cols) as $row) {
                    foreach ($cols as $col) {
                        if (!empty($row->{$col})) {
                            $push((string) $row->{$col}, 'Place', 'phase');
                        }
                    }
                }
            }
        }

        return $discovered;
    }

    /**
     * Auto-generate DRAFT location landing pages for any new city/phase location found in DB.
     */
    public function syncDraftLocationPages(?string $actorId = null): array
    {
        if (!Schema::hasTable('seo_location_pages')) {
            return ['created' => 0, 'skipped' => 0, 'items' => []];
        }

        $candidates = $this->discoverDbLocations();
        $created = 0;
        $skipped = 0;
        $createdItems = [];

        foreach ($candidates as $cand) {
            if (($cand['type'] ?? '') === 'State') {
                continue;
            }

            $locName = trim((string) $cand['name']);
            $slug = Str::slug($locName);
            if ($slug === '' || mb_strlen($slug) < 3) {
                continue;
            }

            if (SeoLocationPage::where('slug', $slug)->exists()) {
                $skipped++;
                continue;
            }

            $parts = array_values(array_filter(array_map('trim', explode(',', $locName))));
            $cityName = count($parts) > 1 ? end($parts) : $locName;

            $page = SeoLocationPage::create([
                'location_name'     => $locName,
                'city_name'         => $cityName,
                'slug'              => $slug,
                'meta_title'        => "Plots & Villas in {$locName} — Janki Villa | RERA Registered Easy EMI",
                'meta_description'  => "Explore RERA registered residential plots and villas in {$locName} by Janki Villa (Amitabh Builders & Developers). Clear title, wide roads & flexible EMI plans.",
                'h1_heading'        => "Residential Plots & Villas in {$locName}",
                'hero_subtitle'     => "RERA registered gated plots & modern villas in {$locName} with transparent registry and easy monthly EMI options.",
                'intro_content'     => "Looking for verified residential plots in {$locName}? Janki Villa by Amitabh Builders & Developers Pvt. Ltd. offers clear-title residential plots and planned township amenities in {$locName} with flexible EMI plans and dedicated customer support.",
                'highlights'        => [
                    '100% Clear Title & Transparent Registry Process',
                    'Flexible Monthly EMI Plans Available',
                    'Wide Concrete Roads, Drainage & Gated Layout',
                    'High Appreciation Corridor in ' . $cityName,
                ],
                'keywords'          => [
                    "Plots in {$locName}",
                    "Residential plots in {$locName}",
                    "EMI plots in {$locName}",
                    "Janki Villa {$locName}",
                    "Property in {$cityName}",
                ],
                'faqs'              => [
                    [
                        'q' => "Are plots in {$locName} available on EMI?",
                        'a' => "Yes, Janki Villa offers flexible downpayment and monthly EMI plans for residential plots in {$locName}.",
                    ],
                    [
                        'q' => "How can I book a site visit in {$locName}?",
                        'a' => "Call +91 94724 67007 or message us on WhatsApp to schedule a free guided site visit to our {$locName} development.",
                    ],
                ],
                'status'            => 'draft',
                'show_in_footer'    => true,
                'is_auto_generated' => true,
                'updated_by'        => $actorId,
            ]);

            $created++;
            $createdItems[] = $page->location_name;
        }

        if ($created > 0) {
            $this->clearCache();
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'items'   => $createdItems,
        ];
    }

    /**
     * Clear all SEO & frontend caches in one call (no SSH required after admin save).
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget('frontend_sitemap_xml');
        Cache::forget('frontend_welcome_data_v1');
        Cache::forget('frontend_nav_projects_v1');
    }

    private function buildMergedAreas(array $customAreas, array $dbLocations, array $publishedPages): array
    {
        $schema = [];
        $names  = [];
        $seen   = [];

        $add = function (string $name, string $type = 'Place') use (&$schema, &$names, &$seen) {
            $clean = trim($name);
            if ($clean === '') return;
            $key = mb_strtolower($clean, 'UTF-8');
            if (isset($seen[$key])) return;
            $seen[$key] = true;

            if ($key === 'bihar') {
                $type = 'State';
            }

            $schema[] = ['@type' => $type, 'name' => $clean];
            $names[]  = $clean;
        };

        foreach ($customAreas as $area) {
            $type = str_contains($area, ',') ? 'Place' : (mb_strtolower($area) === 'bihar' ? 'State' : 'City');
            $add($area, $type);
        }

        foreach ($dbLocations as $loc) {
            $add((string) $loc['name'], (string) ($loc['type'] ?? 'Place'));
        }

        foreach ($publishedPages as $page) {
            $add((string) $page['location_name'], str_contains((string) $page['location_name'], ',') ? 'Place' : 'City');
        }

        return ['schema' => $schema, 'names' => $names];
    }

    private function mergeKeywords(array $globalKeywords, array $publishedPages, array $dbLocations): array
    {
        $merged = [];
        $seen = [];

        $add = function (string $kw) use (&$merged, &$seen) {
            $clean = trim(preg_replace('/\s+/', ' ', $kw));
            if ($clean === '') return;
            $key = mb_strtolower($clean, 'UTF-8');
            if (isset($seen[$key])) return;
            $seen[$key] = true;
            $merged[] = $clean;
        };

        foreach ($globalKeywords as $kw) {
            $add($kw);
        }

        foreach ($publishedPages as $page) {
            $add('Plots in ' . $page['location_name']);
            foreach ($page['keywords'] ?? [] as $pkw) {
                $add($pkw);
            }
        }

        foreach ($dbLocations as $loc) {
            if (($loc['type'] ?? '') === 'City') {
                $add('Plots in ' . $loc['name']);
            }
        }

        return array_slice($merged, 0, 60);
    }

    private function normalizeStringList($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : preg_split('/[\r\n,]+/', $raw);
        }
        if (!is_array($raw)) {
            return [];
        }
        return array_values(array_unique(array_filter(array_map(fn($v) => trim((string) $v), $raw), fn($v) => $v !== '')));
    }

    private function normalizeIntList($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : explode(',', $raw);
        }
        if (!is_array($raw)) {
            return [];
        }
        return array_values(array_unique(array_filter(array_map('intval', $raw), fn($v) => $v > 0)));
    }

    private function titleCasePlace(string $raw): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $raw));
        if ($clean === '') return '';
        return mb_convert_case(mb_strtolower($clean, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }
}
