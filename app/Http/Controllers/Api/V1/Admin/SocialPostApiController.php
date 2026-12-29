<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\SocialPost;
use App\Models\SocialPostComment;
use App\Services\MediaConverterService;
use App\Services\MetaSocialPublisherService;
use App\Jobs\PublishSocialPostJob;
use App\Jobs\ReplySocialCommentsJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;

class SocialPostApiController extends Controller
{
    protected MediaConverterService $mediaService;

    public function __construct(MediaConverterService $mediaService)
    {
        $this->mediaService = $mediaService;
    }

    /**
     * Helper: Permission Check
     */
    private function hasPerm($context, string $perm): bool
    {
        if (!$context) return false;
        if ($context->is_god) return true;
        return in_array($perm, $context->permissions ?? [], true);
    }

    /**
     * Helper: Auto-Signature Caption Generator
     */
    private function buildFinalCaption(string $description, string $authorName, string $companyName, string $branchName, $profileId): string
    {
        $cleanDesc = trim($description);
        $sig  = "\n\n────────────────────";
        $sig .= "\nPosted By - {$authorName}";
        $sig .= "\nBranch - {$branchName}";

        return $cleanDesc . $sig;
    }

    /**
     * Helper: Upload Images & Videos
     */
    private function handleMediaUploads(Request $request): array
    {
        $paths = [];
        if (!$request->hasFile('images')) {
            return $paths;
        }

        $uploadDir = public_path('uploads/social_posts');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        foreach ($request->file('images') as $file) {
            if (!$file || !$file->isValid()) continue;

            $ext = strtolower($file->getClientOriginalExtension());
            if (in_array($ext, ['mp4', 'mov', 'webm'])) {
                $filename = time() . '_' . uniqid() . '.' . $ext;
                $file->move($uploadDir, $filename);
                $paths[] = 'uploads/social_posts/' . $filename;
            } else {
                $paths[] = $this->mediaService->uploadSocialImage($file, 'uploads/social_posts');
            }
        }

        return $paths;
    }

    /**
     * 1. MY POSTS LIST (Personal Panel — Prefix: social_p)
     */
    public function myPosts(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $query = SocialPost::where('author_table', $user->getTable())
            ->where('author_id', $user->id)
            ->orderByDesc('id');

        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected'])) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                    ->orWhere('description', 'like', "%{$s}%");
            });
        }

        $posts = $query->paginate($request->integer('per_page', 12));

        return response()->json([
            'status'         => true,
            'data'           => $posts,
            'can_add_direct' => ($context->is_master_admin || $context->is_ceo || $this->hasPerm($context, 'social_p_add_direct')),
        ]);
    }

    /**
     * 2. APPROVAL / ALL POSTS LIST (Approver Panel — Prefix: social_o)
     */
    public function approvalList(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$this->hasPerm($context, 'social_o_view')) {
            return response()->json(['status' => false, 'message' => 'Permission denied (social_o_view).'], 403);
        }

        $query = SocialPost::query()->orderByDesc('id');
        $this->applyContextScope($query, $context, 'company_id', 'branch_id');

        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected'])) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                    ->orWhere('description', 'like', "%{$s}%")
                    ->orWhere('author_name', 'like', "%{$s}%")
                    ->orWhere('author_profile_id', 'like', "%{$s}%");
            });
        }

        $posts = $query->paginate($request->integer('per_page', 15));

        return response()->json([
            'status'      => true,
            'data'        => $posts,
            'permissions' => [
                'edit'   => $this->hasPerm($context, 'social_o_edit'),
                'delete' => $this->hasPerm($context, 'social_o_delete'),
                'appr'   => $this->hasPerm($context, 'social_o_appr'),
                'rej'    => $this->hasPerm($context, 'social_o_rej'),
            ],
        ]);
    }

    /**
     * 3. CREATE POST (Admin/CEO -> Direct Approved, Baaki sab -> Pending)
     */
    public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $canDirect  = $context->is_master_admin || $context->is_ceo || $this->hasPerm($context, 'social_p_add_direct');
        $canRequest = $this->hasPerm($context, 'social_p_add_request') || $this->hasPerm($context, 'social_p_add');

        if (!$canDirect && !$canRequest && !$context->is_god) {
            return response()->json(['status' => false, 'message' => 'Aapko post create karne ki permission nahi hai.'], 403);
        }

        $request->validate([
            'title'       => 'nullable|string|max:255',
            'description' => 'required|string',
            'images.*'    => 'file|mimes:jpg,jpeg,png,webp,mp4,mov,webm|max:51200',
        ]);

        // Company & Branch Name Fetch
        $companyName = 'Amitabh Builders & Developers';
        if (!empty($context->company_id)) {
            $comp = DB::table('companies')->where('id', $context->company_id)->first();
            $companyName = $comp->company_name ?? $comp->name ?? $companyName;
        }

        $branchName = 'Head Office';
        if (!empty($context->branch_id)) {
            $br = DB::table('branches')->where('id', $context->branch_id)->first();
            $branchName = $br->branch_name ?? $br->name ?? $branchName;
        }

        // Upload Images & Videos
        $uploadedImages = $this->handleMediaUploads($request);

        $status = $canDirect ? 'approved' : 'pending';
        $slug = $this->makeSeoSlug((string) ($request->title ?? ''), (string) $request->description);
        $finalCaption = $this->buildFinalCaption(
            $request->description,
            $context->name,
            $companyName,
            $branchName,
            $context->profile_id
        );

        $post = SocialPost::create([
            'company_id'        => $context->company_id,
            'branch_id'         => $context->branch_id,
            'author_table'      => $user->getTable(),
            'author_id'         => $user->id,
            'author_profile_id' => (string) $context->profile_id,
            'author_name'       => $context->name,
            'author_role'       => $context->role_level,
            'company_name'      => $companyName,
            'branch_name'       => $branchName,
            'title'             => $request->title,
            'slug'              => $slug,
            'description'       => $request->description,
            'final_caption'     => $finalCaption,
            'images'            => $uploadedImages,
            'status'            => $status,
            'approved_by'       => $status === 'approved' ? $user->id : null,
            'approved_by_table' => $status === 'approved' ? $user->getTable() : null,
            'approved_by_name'  => $status === 'approved' ? $context->name : null,
            'approved_at'       => $status === 'approved' ? now() : null,
        ]);

        if ($status === 'approved') {
            $post->update(['social_sync_status' => 'queued']);
            PublishSocialPostJob::dispatch($post->id);
        }
        Cache::forget('frontend_sitemap_xml');
        Cache::forget('frontend_welcome_data_v1');

        return response()->json([
            'status'  => true,
            'message' => $status === 'approved'
                ? 'Post directly publish ho gayi hai!'
                : 'Post approval ke liye bhej di gayi hai (Pending).',
            'data'    => $post,
        ], 201);
    }

    /**
     * 4. SINGLE POST DETAILS
     */
    public function show($id)
    {
        $post = SocialPost::findOrFail($id);
        return response()->json(['status' => true, 'data' => $post]);
    }

    /**
     * 5. UPDATE POST
     */
    public function update(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();
        $post = SocialPost::findOrFail($id);

        $isOwner = ($post->author_table === $user->getTable() && (int) $post->author_id === (int) $user->id);
        $canApproverEdit = $this->hasPerm($context, 'social_o_edit');

        if ($post->status === 'approved') {
            if (!$canApproverEdit) {
                return response()->json(['status' => false, 'message' => 'Publish hone ke baad sirf Approver hi edit kar sakta hai.'], 403);
            }
        } else {
            if (!$isOwner && !$canApproverEdit) {
                return response()->json(['status' => false, 'message' => 'Aapko ye post edit karne ki permission nahi hai.'], 403);
            }
        }

        $request->validate([
            'title'         => 'nullable|string|max:255',
            'description'   => 'required|string',
            'images.*'      => 'file|mimes:jpg,jpeg,png,webp,mp4,mov,webm|max:51200',
            'remove_images' => 'nullable|array',
        ]);

        $currentImages = is_array($post->images) ? $post->images : [];

        // Remove selected old images/videos
        if ($request->filled('remove_images')) {
            foreach ($request->remove_images as $rmPath) {
                $fullPath = public_path($rmPath);
                if (File::exists($fullPath)) {
                    @File::delete($fullPath);
                }
                $currentImages = array_values(array_diff($currentImages, [$rmPath]));
            }
        }

        // Upload new images/videos
        $newMedia = $this->handleMediaUploads($request);
        if (!empty($newMedia)) {
            $currentImages = array_merge($currentImages, $newMedia);
        }

        $post->title = $request->title;
        $post->description = $request->description;
        $post->final_caption = $this->buildFinalCaption(
            $request->description,
            $post->author_name,
            $post->company_name ?? 'Amitabh Builders & Developers',
            $post->branch_name ?? 'Head Office',
            $post->author_profile_id
        );
        $post->images = array_values($currentImages);

        if ($isOwner && $post->status === 'rejected') {
            $post->status = 'pending';
            $post->rejection_reason = null;
        }

        $post->save();
        Cache::forget('frontend_sitemap_xml');
        $syncMsg = '';
        if ($post->status === 'approved' && !empty($post->fb_post_id)) {
            app(MetaSocialPublisherService::class)->updatePost($post);
            $syncMsg = ' (Website & Facebook par update ho gayi hai. Instagram API edit allow nahi karta.)';
        }

        return response()->json([
            'status'  => true,
            'message' => 'Post successfully update ho gayi hai.' . $syncMsg,
            'data'    => $post,
        ]);
    }

    /**
     * 6. DELETE POST
     */
    public function destroy($id)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();
        $post = SocialPost::findOrFail($id);

        $isOwner = ($post->author_table === $user->getTable() && (int) $post->author_id === (int) $user->id);
        $canApproverDelete = $this->hasPerm($context, 'social_o_delete');

        if ($post->status === 'approved') {
            if (!$canApproverDelete) {
                return response()->json(['status' => false, 'message' => 'Publish hone ke baad sirf Approver hi delete kar sakta hai.'], 403);
            }
        } else {
            if (!$isOwner && !$canApproverDelete) {
                return response()->json(['status' => false, 'message' => 'Aapko ye post delete karne ki permission nahi hai.'], 403);
            }
        }

        $syncMsg = '';
        if ($post->status === 'approved' && !empty($post->fb_post_id)) {
            app(MetaSocialPublisherService::class)->deletePost($post);
            $syncMsg = ' (Website & Facebook se delete ho gayi hai. Instagram se manually delete karna hoga.)';
        }

        // Delete media files from disk
        if (is_array($post->images)) {
            foreach ($post->images as $imgPath) {
                $fullPath = public_path($imgPath);
                if (File::exists($fullPath)) {
                    @File::delete($fullPath);
                }
            }
        }

        $post->delete();
        Cache::forget('frontend_sitemap_xml');

        return response()->json([
            'status'  => true,
            'message' => 'Post delete kar di gayi hai.' . $syncMsg,
        ]);
    }

    private function makeSeoSlug(string $title, string $description): string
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
            $slugBase = 'janki-villa-update-' . date('d-m-Y');
        }

        $slug = $slugBase;
        $i = 2;
        while (SocialPost::where('slug', $slug)->exists()) {
            $slug = $slugBase . '-' . $i++;
        }

        return $slug;
    }

    /**
     * 7. APPROVE POST (Permission: social_o_appr)
     */
    public function approve($id)
    {
        $context = $this->getGlobalContext();
        if (!$this->hasPerm($context, 'social_o_appr')) {
            return response()->json(['status' => false, 'message' => 'Permission denied (social_o_appr).'], 403);
        }

        $user = auth()->user();
        $post = SocialPost::findOrFail($id);

        $post->status            = 'approved';
        $post->rejection_reason  = null;
        $post->approved_by       = $user->id;
        $post->approved_by_table = $user->getTable();
        $post->approved_by_name  = $context->name;
        $post->approved_at       = now();
        $post->save();
        Cache::forget('frontend_sitemap_xml');

        $post->update(['social_sync_status' => 'queued']);
        PublishSocialPostJob::dispatch($post->id);

        return response()->json([
            'status'  => true,
            'message' => 'Post approve ho kar website blog par publish ho gayi hai!',
            'data'    => $post,
        ]);
    }

    /**
     * 8. REJECT POST (Permission: social_o_rej)
     */
    public function reject(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        if (!$this->hasPerm($context, 'social_o_rej')) {
            return response()->json(['status' => false, 'message' => 'Permission denied (social_o_rej).'], 403);
        }

        $post = SocialPost::findOrFail($id);
        $post->status = 'rejected';
        $post->rejection_reason = $request->input('rejection_reason', 'Rejected by approver');
        $post->save();
        Cache::forget('frontend_sitemap_xml');

        return response()->json([
            'status'  => true,
            'message' => 'Post reject kar di gayi hai.',
            'data'    => $post,
        ]);
    }

    /**
     * Check: Kya current user is post ka Author ya Approver hai?
     */
    private function canAccessComments(Request $request, SocialPost $post): bool
    {
        $user = auth()->user();
        if (!$user) return false;

        $isAuthor = ((int) $post->author_id === (int) $user->id)
            && ($post->author_table === $user->getTable());

        if ($isAuthor) return true;

        $context = $this->getGlobalContext();
        return $this->hasPerm($context, 'social_o_view')
            || $this->hasPerm($context, 'social_o_appr')
            || ($context && ($context->is_master_admin || $context->is_ceo || $context->is_god));
    }

    /**
     * 9. COMMENTS & LIKES SYNC
     */
    public function comments(Request $request, $id)
    {
        $post = SocialPost::findOrFail($id);

        if (!$this->canAccessComments($request, $post)) {
            return response()->json(['status' => false, 'message' => 'Unauthorized access.'], 403);
        }

        if ($request->boolean('sync') && $post->status === 'approved' && !empty($post->fb_post_id)) {
            app(MetaSocialPublisherService::class)->syncFacebookEngagement($post);
            $post->refresh();
        }

        $comments = SocialPostComment::where('social_post_id', $post->id)
            ->orderByDesc('commented_at')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => [
                'fb_likes_count'    => (int) $post->fb_likes_count,
                'fb_comments_count' => $comments->count(),
                'comments'          => $comments,
            ],
        ]);
    }

    /**
     * 10. SINGLE / BULK REPLY TO FB COMMENTS
     */
    public function replyComments(Request $request, $id)
    {
        $post = SocialPost::findOrFail($id);

        if (!$this->canAccessComments($request, $post)) {
            return response()->json(['status' => false, 'message' => 'Unauthorized access.'], 403);
        }

        $request->validate([
            'comment_ids'   => 'required|array|min:1',
            'comment_ids.*' => 'integer',
            'reply_text'    => 'required|string|max:1000',
        ]);

        $validIds = SocialPostComment::where('social_post_id', $post->id)
            ->whereIn('id', $request->comment_ids)
            ->pluck('id')
            ->toArray();

        if (empty($validIds)) {
            return response()->json(['status' => false, 'message' => 'No valid comments selected.'], 422);
        }

        $context = $this->getGlobalContext();
        $replierName = $context->name ?? auth()->user()->name ?? 'Admin';

        SocialPostComment::whereIn('id', $validIds)->update([
            'reply_status' => 'queued',
            'reply_text'   => trim($request->reply_text),
            'reply_error'  => null,
        ]);

        ReplySocialCommentsJob::dispatch($validIds, trim($request->reply_text), $replierName);

        return response()->json([
            'status'  => true,
            'message' => count($validIds) . ' comment(s) par reply queue kar diya gaya hai. Ek-ek karke Facebook par post ho jayega.',
        ]);
    }
}
