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

    // Exact permission action suffixes (Directory / Sub-module prefix collision rokne ke liye)
    public static array $validActionSuffixes = [
        'view',
        'add',
        'add_direct',
        'add_request',
        'edit',
        'delete',
        'print',
        'export',
        'restore',
        'appr',
        'approve',
        'rej',
        'reject',
        'remark',
        'acpt',
        'alt',
        'appr_by',
        'auth_sign',
        'penalty_view'
    ];

    public static function permissionBelongsToModule(string $perm, string $moduleSlug): bool
    {
        $p = strtolower(trim($perm));
        $slug = strtolower(trim($moduleSlug));
        if ($slug === '') return false;
        if ($p === $slug) return true;
        if (!str_starts_with($p, $slug . '_')) return false;

        $suffix = substr($p, strlen($slug) + 1);
        return in_array($suffix, self::$validActionSuffixes, true);
    }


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
            'is_company_admin'         => false, // Director + is_head=0 Privileged (on privileged modules)
            'can_select_all_companies' => false,
            'company_scope'            => 'self', // 'all' | 'assigned' | 'self'
            'allowed_company_ids'      => [],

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
            'profile_id'               => $user->member_id ?? $user->ceo_id ?? $user->director_id ?? $user->id,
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

        // Company is_head = 1 check (Cached 5 min)
        $isHeadCompanyUser = false;
        if (!empty($user->company_id)) {
            $isHeadCompanyUser = Cache::remember("company_is_head_{$user->company_id}", 300, function () use ($user) {
                return DB::table('companies')
                    ->where('id', $user->company_id)
                    ->where('is_head', 1)
                    ->exists();
            });
        }

        $hasFullPrivilege = false;
        $isPrivilegedOnCurrentRoute = false;

        if ($privilegedRecord) {
            $context->is_privileged = true;
            $allowedModules = $privilegedRecord->allowed_modules
                ? json_decode($privilegedRecord->allowed_modules, true)
                : null;

            if (empty($allowedModules) || in_array('*', $allowedModules, true)) {
                $hasFullPrivilege = true;
                $isPrivilegedOnCurrentRoute = true;
                $context->privileged_modules = ['*'];
            } else {
                $context->privileged_modules = $allowedModules;
                $refererPath = strtolower(trim((string) parse_url((string) request()->headers->get('referer', ''), PHP_URL_PATH), '/'));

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

                $matchesAllowedModule = function (string $pathToCheck) use ($allowedModules, $moduleRoutes): bool {
                    if ($pathToCheck === '') return false;
                    foreach ($allowedModules as $slug) {
                        $slugClean = strtolower(trim((string) $slug));
                        $slugHyphen = str_replace('_', '-', $slugClean);
                        if ($slugClean !== '' && (str_contains($pathToCheck, $slugClean) || str_contains($pathToCheck, $slugHyphen))) {
                            return true;
                        }
                    }
                    foreach ($moduleRoutes as $mRoute) {
                        $cleanRoute = strtolower(trim(preg_replace('/^(admin|employee|member|customer|ceo|director)\//i', '', trim((string) $mRoute, '/')), '/'));
                        if ($cleanRoute !== '' && $cleanRoute !== '#' && str_contains($pathToCheck, $cleanRoute)) {
                            return true;
                        }
                    }
                    return false;
                };

                // A. Current API/Web path direct match
                if ($matchesAllowedModule($currentPath)) {
                    $isPrivilegedOnCurrentRoute = true;
                }

                // B. Shared Dropdown GET APIs -> Sirf tabhi bypass jab Referer page allowed module ka ho
                if (!$isPrivilegedOnCurrentRoute && request()->isMethod('get')) {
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
                        if (str_contains($currentPath, $kw) && $matchesAllowedModule($refererPath)) {
                            $isPrivilegedOnCurrentRoute = true;
                            break;
                        }
                    }
                }
            }
        }

               $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $isDeveloper = in_array(strtolower((string) ($user->email ?? '')), $developerEmails, true);

        // RULE 1: STRICT MASTER ADMIN / DEVELOPER (Sirf admin@jankivilla.com & developer emails)
        if ($isDeveloper) {
            $context->is_master_admin          = true;
            $context->is_god                   = true;
            $context->can_select_all_companies = true;
            $context->company_scope            = 'all';
            $context->role_level               = 'developer';
            $context->profile_id               = $user->id;
        }
        // RULE 1B: SPECIAL / DELEGATED ADMIN (Admin login se aane wale baaki sabhi users)
        // Ye Master Admin nahi hain — sirf assigned permissions dikhengi, par un sections mein full admin power rahegi
        elseif ($table === 'users' && in_array(strtolower((string) ($user->role ?? '')), ['admin', 'superadmin', 'super_admin'], true)) {
            $context->is_master_admin          = false;
            $context->is_god                   = true;
            $context->is_privileged            = true;
            $context->is_employee              = true;
            $context->can_select_all_companies = true;
            $context->company_scope            = 'all';
            $context->role_level               = 'delegated_admin';
            $context->profile_id               = $user->id;
        }

        // RULE 2: CEO (super_admins -> Sirf assigned modules + ALL companies & branches)
        elseif ($table === 'super_admins' || (method_exists($user, 'hasRole') && $user->hasRole(['CEO', 'Super Admin']))) {
            $context->is_master_admin          = false;
            $context->is_god                   = true;
            $context->is_ceo                   = true;
            $context->can_select_all_companies = true;
            $context->company_scope            = 'all';
            $context->role_level               = 'ceo';
            $context->profile_id               = $user->ceo_id ?? $user->id;
        }
        // RULE 3: DIRECTOR (Sirf assigned modules + apni sabhi assigned companies & unke branches)
        elseif ($table === 'directors' || ($table === 'users' && strtolower((string) ($user->role ?? '')) === 'director') || (method_exists($user, 'hasRole') && $user->hasRole('Director'))) {
            $context->is_director              = true;
            $context->is_company_admin         = true;
            $context->is_god                   = false;
            $context->can_select_all_companies = false;
            $context->company_scope            = 'assigned';
            $context->role_level               = 'director';
            $context->company_id               = $user->company_id ?? null;
            $context->profile_id               = $user->director_id ?? $user->id;
            $context->allowed_company_ids      = $this->getAllowedCompanyIds($context);
        }
        // RULE 4: PRIVILEGED EMPLOYEE (is_head = 1 -> CEO jaisa All Companies, full ya module-based)
        elseif ($context->is_privileged && $isHeadCompanyUser && $isPrivilegedOnCurrentRoute) {
            $context->is_master_admin          = $hasFullPrivilege;
            $context->is_god                   = true;
            $context->can_select_all_companies = true;
            $context->company_scope            = 'all';
            $context->role_level               = $hasFullPrivilege ? 'delegated_admin' : 'scoped_admin';
            $context->profile_id               = $user->member_id ?? $user->id;
        }
        // RULE 5: PRIVILEGED EMPLOYEE (is_head = 0 -> Director jaisa sirf apni company, full ya module-based)
        elseif ($context->is_privileged && !$isHeadCompanyUser && $isPrivilegedOnCurrentRoute) {
            $context->is_master_admin          = false;
            $context->is_god                   = false;
            $context->is_company_admin         = true;
            $context->can_select_all_companies = false;
            $context->company_scope            = 'assigned';
            $context->role_level               = $hasFullPrivilege ? 'delegated_admin' : 'scoped_admin';
            $context->company_id               = $user->company_id ?? null;
            $context->branch_id                = $user->branch_id ?? null;
            $context->profile_id               = $user->member_id ?? $user->id;
            $context->allowed_company_ids      = !empty($user->company_id) ? [(int) $user->company_id] : [];
        }
        // RULE 6: NORMAL EMPLOYEE / MEMBER / VENDOR / CUSTOMER (aur non-privileged modules)
        elseif ($table === 'adm_regist' || $table === 'employees' || ($table === 'users' && in_array(strtolower((string) ($user->role ?? '')), ['employee', 'staff', 'telecaller'], true))) {
            $context->is_employee         = true;
            $context->company_scope       = 'self';
            $context->role_level          = 'employee';
            $context->company_id          = $user->company_id ?? null;
            $context->branch_id           = $user->branch_id ?? null;
            $context->profile_id          = $user->member_id ?? $user->id;
            $context->allowed_company_ids = !empty($user->company_id) ? [(int) $user->company_id] : [];
        } elseif ($table === 'members') {
            $context->is_member           = true;
            $context->company_scope       = 'self';
            $context->role_level          = 'member';
            $context->company_id          = $user->company_id ?? null;
            $context->branch_id           = $user->branch_id ?? null;
            $context->profile_id          = $user->member_id ?? $user->id;
            $context->allowed_company_ids = !empty($user->company_id) ? [(int) $user->company_id] : [];
        } elseif ($table === 'vendors') {
            $context->is_vendor           = true;
            $context->company_scope       = 'self';
            $context->role_level          = 'vendor';
            $context->company_id          = $user->company_id ?? null;
            $context->branch_id           = $user->branch_id ?? null;
            $context->profile_id          = $user->vendor_id ?? $user->id;
            $context->allowed_company_ids = !empty($user->company_id) ? [(int) $user->company_id] : [];
        } else {
            $context->is_customer         = true;
            $context->company_scope       = 'self';
            $context->role_level          = ($table === 'users') ? strtolower((string) ($user->role ?? 'customer')) : 'customer';
            $context->company_id          = $user->company_id ?? null;
            $context->branch_id           = $user->branch_id ?? null;
            $context->profile_id          = $user->customer_id ?? $user->id;
            $context->allowed_company_ids = !empty($user->company_id) ? [(int) $user->company_id] : [];
        }

        self::$requestContextCache[$memoKey] = clone $context;
        return $context;
    }

    /**
     * Reusable Helper: Check if user has Admin power for a specific module slug
     */
    public function hasModuleAdminPower($context, string $moduleSlug): bool
    {
        if (!$context) return false;
        if ($context->is_god) return true;
        if ($context->is_privileged && !empty($context->privileged_modules)) {
            return in_array('*', $context->privileged_modules, true) || in_array($moduleSlug, $context->privileged_modules, true);
        }
        if ($context->is_director) {
            foreach (($context->permissions ?? []) as $perm) {
                if (self::permissionBelongsToModule((string) $perm, $moduleSlug)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Reusable Company/Branch Scope Helper
     */
    protected function applyContextScope($query, $context, string $companyCol = 'company_id', ?string $branchCol = 'branch_id')
    {
        if (!$context || $context->is_god) {
            return $query;
        }

        $allowedIds = $this->getAllowedCompanyIds($context);
        if ($context->is_director || !empty($context->is_company_admin)) {
            return $query->whereIn($companyCol, !empty($allowedIds) ? $allowedIds : [0]);
        }

        if (!empty($allowedIds)) {
            $query->whereIn($companyCol, $allowedIds);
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
                        $exactNames = [];
                        foreach ($allowedModules as $modSlug) {
                            $slug = trim((string) $modSlug);
                            if ($slug === '') continue;
                            $exactNames[] = $slug;
                            foreach (self::$validActionSuffixes as $act) {
                                $exactNames[] = $slug . '_' . $act;
                            }
                        }
                        if (!empty($exactNames)) {
                            $privilegedPerms = DB::table('permissions')
                                ->whereIn('name', array_values(array_unique($exactNames)))
                                ->pluck('name')->toArray();
                        }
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

    public function getAllowedCompanyIds($context = null): array
    {
        $context = $context ?? $this->getGlobalContext();
        if (!$context || $context->is_god) return [];

        if (!empty($context->allowed_company_ids) && is_array($context->allowed_company_ids)) {
            return $context->allowed_company_ids;
        }


        $ids = [];
        if (!empty($context->company_id)) {
            $ids[] = (int)$context->company_id;
        }

        if (!empty($context->is_director)) {
            $user = auth('sanctum')->user() ?? auth()->user() ?? request()->user();
            $dirDbId = ($user && method_exists($user, 'getTable') && $user->getTable() === 'directors')
                ? $user->id
                : \Illuminate\Support\Facades\DB::table('directors')
                ->where('director_id', $context->profile_id ?? '')
                ->value('id');

            if ($dirDbId) {
                $pivotIds = \Illuminate\Support\Facades\DB::table('company_director')
                    ->where('director_id', $dirDbId)
                    ->pluck('company_id')
                    ->map(fn($v) => (int)$v)
                    ->toArray();
                $ids = array_merge($ids, $pivotIds);
            }
        }

        $ids = array_values(array_unique(array_filter($ids)));
        $context->allowed_company_ids = $ids;
        return $ids;
    }

    public function isCompanyAllowed($context, $companyId): bool
    {
        if (!$context) return false;
        if ($context->is_god) return true;
        return in_array((int) $companyId, $this->getAllowedCompanyIds($context), true);
    }
}
