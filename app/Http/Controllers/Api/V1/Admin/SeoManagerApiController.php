<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\SeoLocationPage;
use App\Models\SeoSetting;
use App\Services\SeoConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SeoManagerApiController extends Controller
{
    public function __construct(private SeoConfigService $seoService) {}

    private function canManageSeo($context): bool
    {
        if (!$context) {
            return false;
        }

        $perms = is_array($context->permissions ?? null) ? $context->permissions : [];

        return (bool) (
            $context->is_god
            || $context->is_ceo
            || in_array($context->role_level ?? '', ['ceo', 'admin', 'developer', 'delegated_admin', 'scoped_admin'], true)
            || in_array('seo_manager_view', $perms, true)
            || in_array('seo_manager_edit', $perms, true)
            || $this->hasModuleAdminPower($context, 'seo_manager')
        );
    }

    private function resolveActorId(): string
    {
        $user = auth()->user();
        if (!$user) {
            return 'SYS';
        }
        return (string) ($user->member_id ?? $user->ceo_id ?? $user->director_id ?? $user->id ?? 'SYS');
    }

    public function init()
    {
        $context = $this->getGlobalContext();
        if (!$this->canManageSeo($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $bundle = $this->seoService->getBundle();

        // Active projects & phases for Coming Soon toggle & Location Page linking
        $projects = collect();
        if (Schema::hasTable('projects')) {
            $pq = DB::table('projects');
            if (Schema::hasColumn('projects', 'deleted_at')) $pq->whereNull('deleted_at');
            if (Schema::hasColumn('projects', 'status')) $pq->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");
            $projCols = array_values(array_filter(['id', 'project_name', 'location'], fn($c) => Schema::hasColumn('projects', $c)));
            $projects = $pq->orderBy('project_name', 'asc')->get($projCols);
        }
        $projectsById = $projects->keyBy('id');

        $phases = collect();
        if (Schema::hasTable('phases')) {
            $phq = DB::table('phases');
            if (Schema::hasColumn('phases', 'deleted_at')) $phq->whereNull('deleted_at');
            if (Schema::hasColumn('phases', 'status')) $phq->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");
            $phCols = array_values(array_filter(['id', 'project_id', 'phase_name', 'phase_location', 'location'], fn($c) => Schema::hasColumn('phases', $c)));

            $mappedPhaseIds = [];
            if (Schema::hasTable('property_units')) {
                $mappedPhaseIds = DB::table('property_units')
                    ->whereNotNull('map_coordinates')
                    ->where('map_coordinates', '!=', '')
                    ->where('map_coordinates', '!=', '[]')
                    ->when(Schema::hasColumn('property_units', 'deleted_at'), fn($q) => $q->whereNull('deleted_at'))
                    ->distinct()
                    ->pluck('phase_id')
                    ->map(fn($v) => (int) $v)
                    ->all();
            }

            $phases = $phq->orderBy('id', 'asc')->get($phCols)->map(function ($ph) use ($projectsById, $mappedPhaseIds) {
                $proj = $projectsById->get($ph->project_id ?? 0);
                return [
                    'id'             => (int) $ph->id,
                    'project_id'     => (int) ($ph->project_id ?? 0),
                    'project_name'   => $proj->project_name ?? 'Project',
                    'phase_name'     => $ph->phase_name ?? ('Phase #' . $ph->id),
                    'phase_location' => $ph->phase_location ?? ($ph->location ?? ''),
                    'has_map'        => in_array((int) $ph->id, $mappedPhaseIds, true),
                ];
            })->values();
        }

        $pages = Schema::hasTable('seo_location_pages')
            ? SeoLocationPage::orderBy('sort_order', 'asc')->orderByDesc('id')->get()->map(function (SeoLocationPage $p) {
                $arr = $p->toArray();
                $arr['public_url'] = url('/plots-in-' . $p->slug);
                return $arr;
            })->values()
            : collect();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'settings'        => $bundle['settings'],
                'db_locations'    => $bundle['db_locations'],
                'merged_areas'    => $bundle['area_names'],
                'merged_keywords' => $bundle['keywords'],
                'projects'        => $projects->values(),
                'phases'          => $phases,
                'location_pages'  => $pages,
                'sitemap_url'     => url('/sitemap.xml'),
            ],
        ]);
    }

    public function saveSettings(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$this->canManageSeo($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $validated = $request->validate([
            'brand_name'                  => 'required|string|max:150',
            'home_title'                  => 'required|string|max:255',
            'home_meta_description'       => 'nullable|string|max:500',
            'default_meta_description'    => 'nullable|string|max:500',
            'primary_phone'               => 'nullable|string|max:120',
            'whatsapp_number'             => 'nullable|string|max:30',
            'primary_email'               => 'nullable|email|max:150',
            'postal_code'                 => 'nullable|string|max:20',
            'target_keywords'             => 'nullable|array',
            'target_keywords.*'           => 'string|max:150',
            'custom_areas'                => 'nullable|array',
            'custom_areas.*'              => 'string|max:150',
            'coming_soon_phase_ids'       => 'nullable|array',
            'coming_soon_phase_ids.*'     => 'integer',
            'thin_post_min_words'         => 'required|integer|min:0|max:2000',
            'auto_sync_db_locations'      => 'boolean',
            'show_popular_searches_strip' => 'boolean',
        ]);

        $cleanList = fn($arr) => array_values(array_unique(array_filter(array_map(fn($v) => trim((string) $v), (array) $arr), fn($v) => $v !== '')));

        $payload = [
            'brand_name'                  => trim($validated['brand_name']),
            'home_title'                  => trim($validated['home_title']),
            'home_meta_description'       => trim((string) ($validated['home_meta_description'] ?? '')),
            'default_meta_description'    => trim((string) ($validated['default_meta_description'] ?? '')),
            'primary_phone'               => trim((string) ($validated['primary_phone'] ?? '')),
            'whatsapp_number'             => trim((string) ($validated['whatsapp_number'] ?? '')),
            'primary_email'               => trim((string) ($validated['primary_email'] ?? '')),
            'postal_code'                 => trim((string) ($validated['postal_code'] ?? '846007')),
            'target_keywords'             => $cleanList($validated['target_keywords'] ?? []),
            'custom_areas'                => $cleanList($validated['custom_areas'] ?? []),
            'coming_soon_phase_ids'       => array_values(array_unique(array_map('intval', $validated['coming_soon_phase_ids'] ?? []))),
            'thin_post_min_words'         => (int) $validated['thin_post_min_words'],
            'auto_sync_db_locations'      => (bool) ($validated['auto_sync_db_locations'] ?? true),
            'show_popular_searches_strip' => (bool) ($validated['show_popular_searches_strip'] ?? true),
            'updated_by'                  => $this->resolveActorId(),
        ];

        $existing = SeoSetting::first();
        if ($existing) {
            $existing->update($payload);
            $setting = $existing;
        } else {
            $setting = SeoSetting::create($payload);
        }

        $this->seoService->clearCache();

        return response()->json([
            'status'  => 'success',
            'message' => 'Global SEO settings saved & sitemap/frontend cache refreshed!',
            'data'    => $setting,
        ]);
    }

    public function syncLocations()
    {
        $context = $this->getGlobalContext();
        if (!$this->canManageSeo($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $res = $this->seoService->syncDraftLocationPages($this->resolveActorId());
        $this->seoService->clearCache();

        $msg = $res['created'] > 0
            ? "{$res['created']} naye location draft page(s) DB se auto-create ho gaye! Review karke publish karein."
            : "Sabhi DB locations ke pages pehle se bane hue hain (0 new drafts).";

        return response()->json([
            'status'  => 'success',
            'message' => $msg,
            'data'    => $res,
        ]);
    }

    public function storePage(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$this->canManageSeo($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $cleanSlug = $this->normalizeSlug((string) ($request->input('slug') ?: $request->input('location_name')));
        $request->merge(['slug' => $cleanSlug]);

        $validated = $this->validateLocationPage($request);
        $validated['updated_by'] = $this->resolveActorId();
        $validated['is_auto_generated'] = false;

        $page = SeoLocationPage::create($validated);
        $this->seoService->clearCache();

        return response()->json([
            'status'  => 'success',
            'message' => 'Location SEO page created successfully!',
            'data'    => array_merge($page->toArray(), ['public_url' => url('/plots-in-' . $page->slug)]),
        ], 201);
    }

    public function updatePage(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        if (!$this->canManageSeo($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $page = SeoLocationPage::findOrFail($id);

        $cleanSlug = $this->normalizeSlug((string) ($request->input('slug') ?: $request->input('location_name')));
        $request->merge(['slug' => $cleanSlug]);

        $validated = $this->validateLocationPage($request, (int) $page->id);
        $validated['updated_by'] = $this->resolveActorId();

        $page->update($validated);
        $this->seoService->clearCache();

        return response()->json([
            'status'  => 'success',
            'message' => 'Location SEO page updated & cache refreshed!',
            'data'    => array_merge($page->toArray(), ['public_url' => url('/plots-in-' . $page->slug)]),
        ]);
    }

    public function togglePageStatus($id)
    {
        $context = $this->getGlobalContext();
        if (!$this->canManageSeo($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $page = SeoLocationPage::findOrFail($id);
        $newStatus = $page->status === 'published' ? 'draft' : 'published';
        $page->update([
            'status'     => $newStatus,
            'updated_by' => $this->resolveActorId(),
        ]);

        $this->seoService->clearCache();

        return response()->json([
            'status'  => 'success',
            'message' => $newStatus === 'published'
                ? "Page published! Ab /plots-in-{$page->slug} live hai aur sitemap.xml me add ho gaya."
                : "Page moved to Draft & sitemap.xml se hata diya gaya.",
            'data'    => $page,
        ]);
    }

    public function destroyPage($id)
    {
        $context = $this->getGlobalContext();
        if (!$this->canManageSeo($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $page = SeoLocationPage::findOrFail($id);
        $page->delete();
        $this->seoService->clearCache();

        return response()->json([
            'status'  => 'success',
            'message' => 'Location SEO page deleted!',
        ]);
    }

    public function clearCache()
    {
        $context = $this->getGlobalContext();
        if (!$this->canManageSeo($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $this->seoService->clearCache();

        return response()->json([
            'status'  => 'success',
            'message' => 'SEO, Sitemap, Homepage & Navbar caches cleared!',
        ]);
    }

    private function validateLocationPage(Request $request, ?int $ignoreId = null): array
    {
        $slugRule = Rule::unique('seo_location_pages', 'slug');
        if ($ignoreId) {
            $slugRule = $slugRule->ignore($ignoreId);
        }

        $v = $request->validate([
            'location_name'           => 'required|string|max:150',
            'city_name'               => 'nullable|string|max:120',
            'slug'                    => ['required', 'string', 'max:191', 'regex:/^[a-z0-9\-]+$/', $slugRule],
            'meta_title'              => 'nullable|string|max:255',
            'meta_description'        => 'nullable|string|max:500',
            'h1_heading'              => 'nullable|string|max:255',
            'hero_subtitle'           => 'nullable|string|max:500',
            'intro_content'           => 'nullable|string',
            'highlights'              => 'nullable|array',
            'highlights.*'            => 'string|max:255',
            'keywords'                => 'nullable|array',
            'keywords.*'              => 'string|max:150',
            'faqs'                    => 'nullable|array',
            'faqs.*.q'                => 'nullable|string|max:300',
            'faqs.*.a'                => 'nullable|string|max:1500',
            'linked_project_ids'      => 'nullable|array',
            'linked_project_ids.*'    => 'integer',
            'linked_phase_ids'        => 'nullable|array',
            'linked_phase_ids.*'      => 'integer',
            'starting_price_override' => 'nullable|string|max:80',
            'status'                  => 'required|in:draft,published',
            'show_in_footer'          => 'boolean',
            'sort_order'              => 'nullable|integer|min:0|max:9999',
        ]);

        $cleanStrList = fn($arr) => array_values(array_unique(array_filter(array_map(fn($x) => trim((string) $x), (array) $arr), fn($x) => $x !== '')));

        $cleanFaqs = [];
        foreach ((array) ($v['faqs'] ?? []) as $faq) {
            $q = trim((string) ($faq['q'] ?? ''));
            $a = trim((string) ($faq['a'] ?? ''));
            if ($q !== '' && $a !== '') {
                $cleanFaqs[] = ['q' => $q, 'a' => $a];
            }
        }

        return [
            'location_name'           => trim($v['location_name']),
            'city_name'               => trim((string) ($v['city_name'] ?? '')) ?: trim($v['location_name']),
            'slug'                    => $v['slug'],
            'meta_title'              => trim((string) ($v['meta_title'] ?? '')),
            'meta_description'        => trim((string) ($v['meta_description'] ?? '')),
            'h1_heading'              => trim((string) ($v['h1_heading'] ?? '')),
            'hero_subtitle'           => trim((string) ($v['hero_subtitle'] ?? '')),
            'intro_content'           => trim((string) ($v['intro_content'] ?? '')),
            'highlights'              => $cleanStrList($v['highlights'] ?? []),
            'keywords'                => $cleanStrList($v['keywords'] ?? []),
            'faqs'                    => $cleanFaqs,
            'linked_project_ids'      => array_values(array_unique(array_map('intval', $v['linked_project_ids'] ?? []))),
            'linked_phase_ids'        => array_values(array_unique(array_map('intval', $v['linked_phase_ids'] ?? []))),
            'starting_price_override' => trim((string) ($v['starting_price_override'] ?? '')) ?: null,
            'status'                  => $v['status'],
            'show_in_footer'          => (bool) ($v['show_in_footer'] ?? true),
            'sort_order'              => (int) ($v['sort_order'] ?? 0),
        ];
    }

    private function normalizeSlug(string $raw): string
    {
        $slug = Str::slug($raw);
        $slug = preg_replace('/^plots-in-/', '', $slug);
        return trim((string) $slug, '-');
    }
}
