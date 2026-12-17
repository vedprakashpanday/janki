<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    // Request-level memoization (agar ek hi request mein 2 baar call ho)
    protected static array $requestContextCache = [];

    // ========================================================
    // MASTER GLOBAL CONTEXT FUNCTION (ROUTE-AWARE + HO DROPDOWNS)
    // ========================================================
    public function getGlobalContext()
    {
        $user = auth()->user();
        if (!$user) return null;

        $table = $user->getTable();
        $currentPath = strtolower(request()->path());
        $memoKey = $table . ':' . $user->id . ':' . $currentPath;

        if (isset(self::$requestContextCache[$memoKey])) {
            return clone self::$requestContextCache[$memoKey];
        }

        $context = (object)[
            'is_master_admin'          => false,
            'is_god'                   => false,
            'is_ceo'                   => false,
            'can_select_all_companies' => false,

            'is_privileged'            => false,
            'privileged_modules'       => [],
            'is_director'              => false,
            'is_employee'              => false,
            'is_member'                => false,
            'is_vendor'                => false,
            'is_customer'              => false,
            'company_id'               => $user->company_id ?? null,
            'branch_id'                => $user->branch_id ?? null,
            'department_id'            => $user->department_id ?? null,
            'role_level'               => 'unknown',
            'profile_id'               => $user->id,
            'name'                     => $user->member_name ?? $user->employee_name ?? $user->full_name ?? $user->name ?? 'User',
            'permissions'              => self::getLiveActivePermissions($user)
        ];

        // 1. Check Privileged Access (Cached for 60s per user)
        $expectedUserType = ($table === 'members') ? 'member' : 'employee';
        $privCacheKey = "priv_access_{$expectedUserType}_{$user->id}";

        $privilegedRecord = Cache::remember($privCacheKey, 60, function () use ($user, $expectedUserType) {
            try {
                return DB::table('privileged_accesses')
                    ->where('user_id', $user->id)
                    ->where('user_type', $expectedUserType)
                    ->first();
            } catch (\Exception $e) {
                return null;
            }
        });

        // Single cached check for Head Company HO (pehle ye query 2 baar chalti thi)
        $isHeadOfficeUser = empty($user->branch_id) || $user->branch_id == '0' || strtolower((string)$user->branch_id) === 'ho';
        $isHeadCompanyUser = false;
        if ($isHeadOfficeUser && !empty($user->company_id)) {
            $isHeadCompanyUser = Cache::remember("company_is_head_{$user->company_id}", 300, function () use ($user) {
                return DB::table('companies')
                    ->where('id', $user->company_id)
                    ->where('is_head', 1)
                    ->exists();
            });
        }

        $hasFullGodPrivilege = false;
        $grantScopedRouteGod = false;

        if ($privilegedRecord) {
            $context->is_privileged = true;
            $allowedModules = $privilegedRecord->allowed_modules
                ? json_decode($privilegedRecord->allowed_modules, true)
                : null;

            if (empty($allowedModules) || in_array('*', $allowedModules)) {
                $hasFullGodPrivilege = true;
                $context->privileged_modules = ['*'];
            } else {
                $context->privileged_modules = $allowedModules;

                // A1. Privileged Employee ke liye CEO & Director dropdowns hamesha unlock rahein
                if (request()->isMethod('get')) {
                    $boardDropdowns = ['directors/active', 'super-admins'];
                    foreach ($boardDropdowns as $kw) {
                        if (str_contains($currentPath, $kw)) {
                            $grantScopedRouteGod = true;
                            break;
                        }
                    }
                }

                // A2. Head Operational Company (is_head = 1) ke Privileged HO User -> Unlock All Dropdowns
                if (!$grantScopedRouteGod && $isHeadCompanyUser && request()->isMethod('get')) {
                    $dropdownKeywords = [
                        'get-active-companies',
                        'search-companies',
                        'companies/search-dynamic',
                        'get-branches',
                        'search-branches',
                        'branches/search-dynamic',
                        'branches',
                        'get-departments',
                        'search-departments',
                        'departments/search-dynamic',
                        'get-designations',
                        'designations/search-dynamic',
                        'directors/active',
                        'super-admins',
                        'dropdown/',
                        'filters/'
                    ];
                    foreach ($dropdownKeywords as $kw) {
                        if (str_contains($currentPath, $kw)) {
                            $grantScopedRouteGod = true;
                            break;
                        }
                    }
                }


                // A. Head Operational Company (is_head = 1) ke Privileged HO User -> Unlock All Dropdowns
                if ($isHeadCompanyUser && request()->isMethod('get')) {
                    $dropdownKeywords = [
                        'get-active-companies',
                        'search-companies',
                        'companies/search-dynamic',
                        'get-branches',
                        'search-branches',
                        'branches/search-dynamic',
                        'branches',
                        'get-departments',
                        'search-departments',
                        'departments/search-dynamic',
                        'get-designations',
                        'designations/search-dynamic',
                        'dropdown/',
                        'filters/'
                    ];
                    foreach ($dropdownKeywords as $kw) {
                        if (str_contains($currentPath, $kw)) {
                            $grantScopedRouteGod = true;
                            break;
                        }
                    }
                }

                // B. Check if current API route belongs to any of the user's allowed_modules
                if (!$grantScopedRouteGod) {
                    foreach ($allowedModules as $slug) {
                        $slugClean = strtolower(trim($slug));
                        $slugHyphen = str_replace('_', '-', $slugClean);

                        if (str_contains($currentPath, $slugClean) || str_contains($currentPath, $slugHyphen)) {
                            $grantScopedRouteGod = true;
                            break;
                        }
                    }
                }

                // C. Fallback: Match against `modules` table route column for allowed_modules (Cached 5 min)
                if (!$grantScopedRouteGod) {
                    $modCacheKey = 'module_routes_' . md5(implode(',', $allowedModules));
                    $moduleRoutes = Cache::remember($modCacheKey, 300, function () use ($allowedModules) {
                        try {
                            return DB::table('modules')
                                ->whereIn('permission_base', $allowedModules)
                                ->whereNotNull('route')
                                ->pluck('route')
                                ->toArray();
                        } catch (\Exception $e) {
                            return [];
                        }
                    });

                    foreach ($moduleRoutes as $mRoute) {
                        $cleanRoute = strtolower(trim(preg_replace('/^(admin|employee|member|customer)\//i', '', trim($mRoute, '/')), '/'));
                        if ($cleanRoute && $cleanRoute !== '#' && str_contains($currentPath, $cleanRoute)) {
                            $grantScopedRouteGod = true;
                            break;
                        }
                    }
                }
            }
        }

        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];

        $isRealAdminOrCeo = in_array($user->email ?? '', $developerEmails)
            || $table === 'super_admins'
            || ($table === 'users' && in_array(strtolower($user->role ?? ''), ['admin', 'superadmin', 'ceo', 'super_admin']));

        $context->can_select_all_companies = $isRealAdminOrCeo || ($context->is_privileged && $isHeadCompanyUser);

        // 2. DEVELOPER / FULL GOD MODE / SCOPED ROUTE GOD MODE
        if (in_array($user->email ?? '', $developerEmails) || $hasFullGodPrivilege || $grantScopedRouteGod) {
            $context->is_master_admin = in_array($user->email ?? '', $developerEmails) || $hasFullGodPrivilege;
            $context->is_god          = true;
            $context->role_level      = $hasFullGodPrivilege ? 'delegated_admin' : ($grantScopedRouteGod ? 'scoped_admin' : 'developer');
        }

        // 3. users TABLE
        elseif ($table === 'users') {
            $role = strtolower($user->role ?? 'customer');
            if (in_array($role, ['admin', 'superadmin', 'ceo', 'super_admin'])) {
                $context->is_master_admin = true;
                $context->is_god          = true;
                $context->role_level      = 'admin';
                $context->profile_id      = $user->id;
            } elseif ($role === 'director') {
                $context->is_director = true;
                $context->role_level  = 'director';
                $context->profile_id  = $user->id;
            } elseif (in_array($role, ['employee', 'staff', 'telecaller'])) {
                $context->is_employee = true;
                $context->role_level  = 'employee';
                $context->profile_id  = $user->id;
            } else {
                $context->is_customer = true;
                $context->role_level  = $role;
                $context->profile_id  = $user->id;
            }
        }
        // 4. super_admins TABLE (CEO: Strict Page Permissions + All Companies Data Scope)
        elseif ($table === 'super_admins' || (method_exists($user, 'hasRole') && $user->hasRole(['CEO', 'Super Admin']))) {
            $context->is_master_admin          = false; // 🛡️ Sidebar/UI sirf assigned permissions dikhayega
            $context->is_god                   = true;  // 🌐 Saare controllers me ALL companies & branches ka data dikhega
            $context->is_ceo                   = true;
            $context->can_select_all_companies = true;
            $context->role_level               = 'ceo';
            $context->profile_id               = $user->ceo_id ?? $user->id;
        }


        // 5. directors TABLE
        elseif ($table === 'directors' || (method_exists($user, 'hasRole') && $user->hasRole('Director'))) {
            $context->is_director = true;
            $context->role_level  = 'director';
            $context->company_id  = $user->company_id ?? null;
            $context->profile_id  = $user->director_id ?? $user->id;
        }
        // 6. adm_regist / employees TABLE
        elseif ($table === 'adm_regist' || $table === 'employees') {
            $context->is_employee = true;
            $context->role_level  = 'employee';
            $context->company_id  = $user->company_id ?? null;
            $context->branch_id   = $user->branch_id ?? null;
            $context->profile_id  = $user->member_id ?? $user->id;
        }
        // 7. members TABLE
        elseif ($table === 'members') {
            $context->is_member  = true;
            $context->role_level = 'member';
            $context->company_id = $user->company_id ?? null;
            $context->branch_id  = $user->branch_id ?? null;
            $context->profile_id = $user->member_id ?? $user->id;
        }
        // 8. vendors TABLE
        elseif ($table === 'vendors') {
            $context->is_vendor  = true;
            $context->role_level = 'vendor';
            $context->company_id = $user->company_id ?? null;
            $context->branch_id   = $user->branch_id ?? null;
            $context->profile_id = $user->vendor_id ?? $user->id;
        }
        // 9. customers TABLE
        elseif ($table === 'customers') {
            $context->is_customer = true;
            $context->role_level  = 'customer';
            $context->company_id  = $user->company_id ?? null;
            $context->branch_id   = $user->branch_id ?? null;
            $context->profile_id  = $user->customer_id ?? $user->id;
        }

        self::$requestContextCache[$memoKey] = clone $context;
        return $context;
    }

    /**
     * Reusable Helper: Check if user has Admin/God power for a specific module slug
     */
    public function hasModuleAdminPower($context, string $moduleSlug): bool
    {
        if (!$context) return false;
        if ($context->is_god) return true;
        if ($context->is_privileged && !empty($context->privileged_modules)) {
            return in_array('*', $context->privileged_modules) || in_array($moduleSlug, $context->privileged_modules);
        }
        if ($context->is_director) {
            $slug = strtolower(trim($moduleSlug));
            foreach (($context->permissions ?? []) as $perm) {
                $p = strtolower((string) $perm);
                if ($p === $slug || str_starts_with($p, $slug . '_')) {
                    if ($slug === 'task' && str_starts_with($p, 'task_mem')) {
                        continue;
                    }
                    return true;
                }
            }
        }
        return false;
    }


    /**
     * Reusable Company/Branch Scope Helper (CEO = All, Director = Own Company All Branches, Staff = Own Company + Branch)
     */
    protected function applyContextScope($query, $context, string $companyCol = 'company_id', ?string $branchCol = 'branch_id')
    {
        if (!$context || $context->is_god) {
            return $query;
        }

        if ($context->is_director) {
            return $query->where($companyCol, $context->company_id);
        }

        if (!empty($context->company_id)) {
            $query->where($companyCol, $context->company_id);
        }

        if ($branchCol && !empty($context->branch_id)) {
            $query->where($branchCol, $context->branch_id);
        }

        return $query;
    }


    // ========================================================
    // UNIFIED 4-LAYER PERMISSION RESOLVER
    // (Cached per user per minute so time-bound rules stay exact)
    // ========================================================
    public static function getLiveActivePermissions($user)
    {
        if (!$user) return [];

        $table = $user->getTable();
        $minuteBucket = date('YmdHi');
        $cacheKey = "live_perms_{$table}_{$user->id}_{$minuteBucket}";

        return Cache::remember($cacheKey, 65, function () use ($user, $table) {
            $today = date('Y-m-d');
            $time = date('H:i:s');
            $modelClass = get_class($user);

            // 1. Direct Individual Permissions (Time-Bound)
            $directPerms = DB::table('model_has_permissions')
                ->join('permissions', 'model_has_permissions.permission_id', '=', 'permissions.id')
                ->where('model_id', $user->id)
                ->where('model_type', $modelClass)
                ->where(function ($q) use ($today) {
                    $q->whereNull('access_start_date')->orWhere('access_start_date', '<=', $today);
                })
                ->where(function ($q) use ($today) {
                    $q->whereNull('access_end_date')->orWhere('access_end_date', '>=', $today);
                })
                ->where(function ($q) use ($time) {
                    $q->whereNull('daily_start_time')->orWhere('daily_start_time', '<=', $time);
                })
                ->where(function ($q) use ($time) {
                    $q->whereNull('daily_end_time')->orWhere('daily_end_time', '>=', $time);
                })
                ->pluck('permissions.name')->toArray();

            // 2. Grade / Role Permissions (Time-Bound)
            $validRolesIds = DB::table('model_has_roles')
                ->where('model_id', $user->id)
                ->where('model_type', $modelClass)
                ->where(function ($q) use ($today) {
                    $q->whereNull('access_start_date')->orWhere('access_start_date', '<=', $today);
                })
                ->where(function ($q) use ($today) {
                    $q->whereNull('access_end_date')->orWhere('access_end_date', '>=', $today);
                })
                ->where(function ($q) use ($time) {
                    $q->whereNull('daily_start_time')->orWhere('daily_start_time', '<=', $time);
                })
                ->where(function ($q) use ($time) {
                    $q->whereNull('daily_end_time')->orWhere('daily_end_time', '>=', $time);
                })
                ->pluck('role_id')->toArray();

            $rolePerms = [];
            if (!empty($validRolesIds)) {
                $rolePerms = DB::table('role_has_permissions')
                    ->join('permissions', 'role_has_permissions.permission_id', '=', 'permissions.id')
                    ->whereIn('role_has_permissions.role_id', $validRolesIds)
                    ->pluck('permissions.name')->toArray();
            }

            // 3. Designation-Based Permissions (DBAC)
            $designationPerms = [];
            if (!empty($user->designation_id)) {
                try {
                    $designationPerms = DB::table('designation_permissions')
                        ->where('designation_id', $user->designation_id)
                        ->pluck('permission_name')->toArray();
                } catch (\Exception $e) {
                    $designationPerms = [];
                }
            }

            // 4. Module-Scoped Privileged Access Permissions
            $privilegedPerms = [];
            try {
                $expectedUserType = ($table === 'members') ? 'member' : 'employee';
                $priv = DB::table('privileged_accesses')
                    ->where('user_id', $user->id)
                    ->where('user_type', $expectedUserType)
                    ->first();

                if ($priv && !empty($priv->allowed_modules)) {
                    $allowedModules = json_decode($priv->allowed_modules, true);
                    if (is_array($allowedModules) && !in_array('*', $allowedModules)) {
                        $privilegedPerms = DB::table('permissions')
                            ->where(function ($q) use ($allowedModules) {
                                foreach ($allowedModules as $modSlug) {
                                    $q->orWhere('name', 'LIKE', $modSlug . '_%');
                                }
                            })
                            ->pluck('name')->toArray();
                    }
                }
            } catch (\Exception $e) {
                $privilegedPerms = [];
            }

            // Merge all granted permissions
            $merged = array_unique(array_merge($directPerms, $rolePerms, $designationPerms, $privilegedPerms));

            // 5. Subtract Individual Revoked Overrides (Deny List)
            try {
                $revokedPerms = DB::table('model_revoked_permissions')
                    ->where('model_id', $user->id)
                    ->where('model_type', $modelClass)
                    ->pluck('permission_name')->toArray();

                if (!empty($revokedPerms)) {
                    $merged = array_diff($merged, $revokedPerms);
                }
            } catch (\Exception $e) {
                // Table not migrated yet
            }

            return array_values($merged);
        });
    }

    /**
     * Quick Register (Debit Voucher Paid To +) ke liye Nominee & Document rules ko optional banayega
     */
    protected function applyQuickAddRules(Request $request, array $rules): array
    {
        if (!filter_var($request->input('quick_add'), FILTER_VALIDATE_BOOLEAN)) {
            return $rules;
        }

        $docKeys = [
            'passport_photo',
            'signature_photo',
            'aadhar_pdf',
            'pan_pdf',
            'bank_passbook_pdf',
            'driving_license_pdf',
            'aadharcard',
            'pancard',
            'bankpassbook',
            'sign'
        ];

        foreach ($rules as $field => $rule) {
            if (
                str_starts_with($field, 'nominee_') ||
                str_starts_with($field, 'nom_') ||
                in_array($field, $docKeys, true) ||
                str_ends_with($field, '_pdf')
            ) {
                unset($rules[$field]);
            }
        }

        return $rules;
    }
}
