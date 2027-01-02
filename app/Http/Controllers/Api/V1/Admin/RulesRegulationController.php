<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\RulesRegulation;
use App\Models\Company;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class RulesRegulationController extends Controller
{
    /**
     * RBAC + God/CEO/Master Admin permission resolver for 'rules_*'
     */
    private function checkPermission(string $action): bool
    {
        $user = auth()->user();
        if (!$user) return false;

        $context = $this->getGlobalContext();
        if ($context && ($context->is_master_admin || $context->is_god || $context->is_ceo)) {
            return true;
        }

        // Privileged user with wildcard '*' access
        if ($context && $context->is_privileged && in_array('*', $context->privileged_modules ?? [], true)) {
            return true;
        }

        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $email = strtolower((string) ($user->email ?? ''));
        if ($email !== '' && in_array($email, $developerEmails, true)) {
            return true;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }

        $livePerms = $context->permissions ?? self::getLiveActivePermissions($user);
        return in_array("rules_{$action}", $livePerms, true);
    }

    /**
     * Resolve logged-in user's audience strictly ('member' | 'employee' | null)
     */
    private function resolveAudience($user, $context): ?string
    {
        if (!$user) return null;

        if (($context && !empty($context->is_customer)) || ($context && !empty($context->is_vendor))) {
            return null;
        }

        $table = method_exists($user, 'getTable') ? $user->getTable() : '';
        if (($context && !empty($context->is_member)) || $table === 'members') {
            return 'member';
        }

        return 'employee';
    }

    /**
     * Dynamic Company/Branch Header + Watermark Logo resolver
     */
    private function resolveCompanyHeader($user, $context, Request $request, bool $allowOverride = false): array
    {
        $companyId = $user->company_id ?? ($context->company_id ?? null);
        $branchId  = $user->branch_id  ?? ($context->branch_id  ?? null);

        // Sirf admin preview ke liye optional ?company_id=&branch_id= override allowed
        if ($allowOverride && $request->filled('company_id')) {
            $reqCompId = (int) $request->input('company_id');
            if ($reqCompId > 0 && $this->isCompanyAllowed($context, $reqCompId)) {
                $companyId = $reqCompId;
                $branchId  = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
            }
        } elseif ($allowOverride && $request->filled('branch_id')) {
            $branchId = (int) $request->input('branch_id');
        }

        $company = null;
        if (!empty($companyId)) {
            $company = Company::find($companyId);
        }

        // Agar Master Admin/Developer ke user record par company_id null ho to head company fallback
        if (!$company) {
            $company = Company::where('is_head', 1)->first() ?? Company::orderBy('id', 'asc')->first();
            $companyId = $company->id ?? null;
        }

        $branch = null;
        if (!empty($branchId)) {
            $branch = Branch::find($branchId);
        }

        $headerHtml = '';
        if ($company && View::exists('components.print-header')) {
            try {
                $headerHtml = View::make(
                    'components.print-header',
                    compact('company', 'branch', 'companyId', 'branchId')
                )->render();
            } catch (\Throwable $e) {
                $headerHtml = '';
            }
        }

        $logoUrl = '';
        if ($company) {
            $rawLogo = $company->logo
                ?? $company->company_logo
                ?? $company->logo_url
                ?? $company->logo_path
                ?? $company->image
                ?? '';

            $rawLogo = trim((string) $rawLogo);
            if ($rawLogo !== '') {
                if (
                    str_starts_with($rawLogo, 'http://') ||
                    str_starts_with($rawLogo, 'https://') ||
                    str_starts_with($rawLogo, 'data:image')
                ) {
                    $logoUrl = $rawLogo;
                } else {
                    $logoUrl = asset(ltrim($rawLogo, '/'));
                }
            }
        }

        return [
            'company_id'   => $companyId,
            'branch_id'    => $branchId,
            'company_name' => $company ? ($company->company_name ?? $company->name ?? '') : '',
            'branch_name'  => $branch ? ($branch->branch_name ?? $branch->name ?? '') : '',
            'company_logo' => $logoUrl,
            'header_html'  => $headerHtml,
        ];
    }

    private function formatRuleForResponse(RulesRegulation $rule): array
    {
        $updated = $rule->updated_at ?? $rule->created_at;
        $arr = $rule->toArray();
        $arr['updated_at_formatted'] = $updated
            ? $updated->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A')
            : '';
        return $arr;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $context = $this->getGlobalContext();
        $isSecondary = (bool) $request->attributes->get('is_secondary_device', false);
        $hasAdminView = $this->checkPermission('view');

        // ZONE 1: ADMIN / AUTHORIZED VIEWER (Table & Cards + Preview Button)
        if ($hasAdminView) {
            $query = RulesRegulation::query();

            if ($request->filled('target_audience') && in_array($request->target_audience, ['employee', 'member'], true)) {
                $query->where('target_audience', $request->target_audience);
            }
            if ($request->filled('status') && in_array($request->status, ['active', 'inactive'], true)) {
                $query->where('status', $request->status);
            }

            $rules = $query->orderBy('id', 'desc')->get()->map(fn ($r) => $this->formatRuleForResponse($r));

            return response()->json([
                'status'              => 'success',
                'mode'                => 'admin',
                'role_level'          => $context->role_level ?? 'admin',
                'is_secondary_device' => $isSecondary,
                'permissions'         => [
                    'can_add'    => !$isSecondary && $this->checkPermission('add'),
                    'can_edit'   => !$isSecondary && $this->checkPermission('edit'),
                    'can_delete' => !$isSecondary && $this->checkPermission('delete'),
                    'can_print'  => !$isSecondary,
                ],
                'data'                => $rules,
            ]);
        }

        // ZONE 2: EMPLOYEE / MEMBER READ-ONLY OFFICIAL VIEW
        $myAudience = $this->resolveAudience($user, $context);
        if ($myAudience === null) {
            return response()->json([
                'status'              => 'success',
                'mode'                => 'restricted',
                'role_level'          => $context->role_level ?? 'unknown',
                'is_secondary_device' => $isSecondary,
                'permissions'         => [
                    'can_add'    => false,
                    'can_edit'   => false,
                    'can_delete' => false,
                    'can_print'  => false,
                ],
                'data'                => [],
                'header_html'         => '',
            ]);
        }

        $rule = RulesRegulation::where('status', 'active')
            ->where('target_audience', $myAudience)
            ->orderBy('id', 'desc')
            ->first();

        $headerData = $this->resolveCompanyHeader($user, $context, $request, false);

        return response()->json(array_merge([
            'status'              => 'success',
            'mode'                => 'reader',
            'audience'            => $myAudience,
            'role_level'          => $context->role_level ?? $myAudience,
            'is_secondary_device' => $isSecondary,
            'permissions'         => [
                'can_add'    => false,
                'can_edit'   => false,
                'can_delete' => false,
                'can_print'  => false,
            ],
            'data'                => $rule ? [$this->formatRuleForResponse($rule)] : [],
        ], $headerData));
    }

    public function store(Request $request)
    {
        if ($request->attributes->get('is_secondary_device', false)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Action blocked on Secondary / After-Hours Personal Device.'
            ], 403);
        }

        if (!$this->checkPermission('add')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $validated = $request->validate([
            'title'           => 'required|string|max:255',
            'target_audience' => 'required|in:employee,member',
            'content'         => 'required|string',
            'status'          => 'nullable|in:active,inactive',
        ]);

        $validated['status'] = $validated['status'] ?? 'active';

        $rule = RulesRegulation::create($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Rules created successfully',
            'data'    => $this->formatRuleForResponse($rule),
        ]);
    }

    public function show(Request $request, $id)
    {
        $user = auth()->user();
        $context = $this->getGlobalContext();
        $isSecondary = (bool) $request->attributes->get('is_secondary_device', false);
        $hasAdminView = $this->checkPermission('view');

        $rule = RulesRegulation::find($id);
        if (!$rule) {
            return response()->json(['status' => 'error', 'message' => 'Not found'], 404);
        }

        // Non-admin sirf apne audience ka active rule hi dekh sakta hai
        if (!$hasAdminView) {
            $myAudience = $this->resolveAudience($user, $context);
            if ($myAudience === null || $rule->status !== 'active' || $rule->target_audience !== $myAudience) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
            }
        }

        $headerData = $this->resolveCompanyHeader($user, $context, $request, $hasAdminView);

        return response()->json(array_merge([
            'status'              => 'success',
            'is_secondary_device' => $isSecondary,
            'can_print'           => $hasAdminView && !$isSecondary,
            'data'                => $this->formatRuleForResponse($rule),
        ], $headerData));
    }

    public function update(Request $request, $id)
    {
        if ($request->attributes->get('is_secondary_device', false)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Action blocked on Secondary / After-Hours Personal Device.'
            ], 403);
        }

        if (!$this->checkPermission('edit')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $rule = RulesRegulation::find($id);
        if (!$rule) {
            return response()->json(['status' => 'error', 'message' => 'Not found'], 404);
        }

        $validated = $request->validate([
            'title'           => 'required|string|max:255',
            'target_audience' => 'required|in:employee,member',
            'content'         => 'required|string',
            'status'          => 'nullable|in:active,inactive',
        ]);

        $validated['status'] = $validated['status'] ?? $rule->status;

        $rule->update($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Updated Successfully',
            'data'    => $this->formatRuleForResponse($rule->fresh()),
        ]);
    }

    public function destroy(Request $request, $id)
    {
        if ($request->attributes->get('is_secondary_device', false)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Action blocked on Secondary / After-Hours Personal Device.'
            ], 403);
        }

        if (!$this->checkPermission('delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $rule = RulesRegulation::find($id);
        if (!$rule) {
            return response()->json(['status' => 'error', 'message' => 'Not found'], 404);
        }

        $rule->delete();

        return response()->json(['status' => 'success', 'message' => 'Deleted Successfully']);
    }
}