<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Broadcast;

// Core & Auth Controllers
use App\Http\Controllers\Api\V1\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Api\V1\Employee\AuthController as EmployeeAuthController;
use App\Http\Controllers\Api\V1\Admin\BoardAuthController;

// Admin Resource Controllers
use App\Http\Controllers\Api\V1\Admin\CompanyApiController;
use App\Http\Controllers\Api\V1\Admin\BranchController;
use App\Http\Controllers\Api\V1\Admin\DepartmentController;
use App\Http\Controllers\Api\V1\Admin\DesignationController;
use App\Http\Controllers\Api\V1\Admin\EmployeeController;
use App\Http\Controllers\Api\V1\Admin\ModuleController;
use App\Http\Controllers\Api\V1\Admin\RolePermissionController;
use App\Http\Controllers\Api\V1\Admin\SystemActionController;
use App\Http\Controllers\Api\V1\Admin\DebitVoucherApiController;
use App\Http\Controllers\Api\V1\Admin\AccessControlController;
use App\Http\Controllers\Api\V1\Admin\CustomerController;
use App\Http\Controllers\Api\V1\Admin\MemberController;
use App\Http\Controllers\Api\V1\Admin\MemberDesignationController;
use App\Http\Controllers\Api\V1\Admin\AgentController;
use App\Http\Controllers\Api\V1\Admin\LandownerController;
use App\Http\Controllers\Api\V1\Admin\VendorController;
use App\Http\Controllers\Api\V1\Admin\SalaryController;
use App\Http\Controllers\Api\V1\Admin\SalaryApiController;
use App\Http\Controllers\Api\V1\Admin\LedgerController;
use App\Http\Controllers\Api\V1\Admin\LedgerRegisterController;
use App\Http\Controllers\Api\V1\Admin\LetterheadController;
use App\Http\Controllers\Api\V1\Admin\InterestedCustomerController;
use App\Http\Controllers\Api\V1\Admin\IdCardController;
use App\Http\Controllers\Api\V1\Admin\MediaController;
use App\Http\Controllers\Api\V1\Admin\BulkDeleteController;
use App\Http\Controllers\Api\V1\Admin\SuperAdminController;
use App\Http\Controllers\Api\V1\Admin\DirectorController;
use App\Http\Controllers\Api\V1\Admin\TelecallerAccessController;
use App\Http\Controllers\Api\V1\Admin\ActionApprovalController;
use App\Http\Controllers\Api\V1\Admin\TaskTrackingModuleController;
use App\Http\Controllers\Api\V1\Admin\TaskController;
use App\Http\Controllers\Api\V1\Admin\BankDetailController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\WhatsAppWebhookController;

/*
|--------------------------------------------------------------------------
| MULTI-PORTAL UNIFIED API ARCHITECTURE
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ==========================================================================
    // SECTION 1: PORTAL AUTHENTICATION ROUTES
    // ==========================================================================

    // 1A. Admin / Developer Auth
    Route::prefix('admin')->group(function () {
        Route::post('/auth/login-request', [AdminAuthController::class, 'requestLogin']);
        Route::post('/auth/verify-passkey', [AdminAuthController::class, 'verifyPasskey']);

                                  Route::post('/auth/login-request', [AdminAuthController::class, 'loginRequest']);
        Route::get('/auth/login-action/{token}/{decision}', [AdminAuthController::class, 'handleLoginAction']);
        Route::post('/auth/verify-passkey', [AdminAuthController::class, 'verifyPasskey']);

        Route::post('/auth/register-request', [AdminAuthController::class, 'registerRequest']);
        Route::get('/auth/register-action/{token}/{decision}', [AdminAuthController::class, 'handleRegisterAction']);

        Route::post('/auth/forgot-password', [AdminAuthController::class, 'forgotPassword']);
        Route::post('/auth/reset-password', [AdminAuthController::class, 'resetPassword']);




        // CEO OTP Login
        Route::post('/auth/super-admin/request-otp', [AdminAuthController::class, 'superAdminRequestOtp']);
        Route::post('/auth/super-admin/verify-otp', [AdminAuthController::class, 'superAdminVerifyOtp']);
        Route::post('/board/biometric/login-options', [\App\Http\Controllers\Api\V1\Admin\BoardBiometricController::class, 'loginOptions']);
        Route::post('/board/biometric/login', [\App\Http\Controllers\Api\V1\Admin\BoardBiometricController::class, 'biometricLogin']);


        // CEO & Director Unified OTP + 24-hr Passkey Login
        Route::post('/auth/board/request-otp', [BoardAuthController::class, 'requestOtp']);
        Route::post('/auth/board/verify-login', [BoardAuthController::class, 'verifyLogin']);

        Route::middleware(['auth:sanctum', \App\Http\Middleware\EnforceBoardCompanyScope::class])->group(function () {
            Route::get('/auth/me', [AdminAuthController::class, 'me']);
            Route::post('/auth/logout-current', [AdminAuthController::class, 'logoutCurrent']);
            Route::post('/auth/logout-all', [AdminAuthController::class, 'logoutAll']);
            Route::post('/auth/logout-device/{id}', [AdminAuthController::class, 'logoutDevice']);
            Route::get('/auth/board/passkey', [BoardAuthController::class, 'getPasskey']);
            Route::get('/auth/sessions', [AdminAuthController::class, 'getActiveSessions']);

            Route::get('/general-leads/export', [InterestedCustomerController::class, 'downloadExport'])->name('general_leads.export');

            // Welcome Letter Template Editor
            Route::get('/welcome-letter-entities', [\App\Http\Controllers\Api\V1\Admin\WelcomeLetterAdminController::class, 'getEntities']);
            Route::get('/welcome-letter-template', [\App\Http\Controllers\Api\V1\Admin\WelcomeLetterAdminController::class, 'getTemplate']);
            Route::post('/welcome-letter-template', [\App\Http\Controllers\Api\V1\Admin\WelcomeLetterAdminController::class, 'updateTemplate']);
        });
    });

    // 1B. CEO & Director Portal Auth Aliases (Shared with AdminAuthController)
    foreach (['ceo', 'director'] as $boardPortal) {
        Route::prefix($boardPortal)
            ->middleware(['auth:sanctum', \App\Http\Middleware\EnforceBoardCompanyScope::class])
            ->group(function () {
                Route::get('/auth/me', [AdminAuthController::class, 'me']);
                Route::post('/auth/logout-current', [AdminAuthController::class, 'logoutCurrent']);
                Route::post('/auth/logout-all', [AdminAuthController::class, 'logoutAll']);
                Route::post('/auth/logout-device/{id}', [AdminAuthController::class, 'logoutDevice']);
                Route::get('/auth/board/passkey', [BoardAuthController::class, 'getPasskey']);
                Route::get('/auth/sessions', [AdminAuthController::class, 'getActiveSessions']);

                Route::get('/general-leads/export', [InterestedCustomerController::class, 'downloadExport']);
                Route::get('/welcome-letter-entities', [\App\Http\Controllers\Api\V1\Admin\WelcomeLetterAdminController::class, 'getEntities']);
                Route::get('/welcome-letter-template', [\App\Http\Controllers\Api\V1\Admin\WelcomeLetterAdminController::class, 'getTemplate']);
                Route::post('/welcome-letter-template', [\App\Http\Controllers\Api\V1\Admin\WelcomeLetterAdminController::class, 'updateTemplate']);
            });
    }

    // 1C. Employee Auth & Attendance
    Route::prefix('employee')->group(function () {

                 Route::post('/preview-profile', function (Request $request) {
            $panelId = trim((string) $request->input('panel_id', ''));
            if ($panelId === '') {
                return response()->json(['status' => 'not_found']);
            }

            $emp = \Illuminate\Support\Facades\DB::table('employee_logins')
                ->join('adm_regist', 'employee_logins.user_id', '=', 'adm_regist.member_id')
                ->where(function ($q) use ($panelId) {
                    $q->where('employee_logins.panel_id', $panelId)
                      ->orWhere('adm_regist.member_id', $panelId);
                })
                ->select('adm_regist.full_name', 'adm_regist.passport_photo', 'adm_regist.photo_transform')
                ->first();

            if (!$emp || empty($emp->passport_photo)) {
                return response()->json(['status' => 'not_found']);
            }

            $photo = trim((string) $emp->passport_photo);
            $photoUrl = str_starts_with($photo, 'http') ? $photo : asset(ltrim($photo, '/'));
            $transform = $emp->photo_transform ? json_decode($emp->photo_transform, true) : null;

            return response()->json([
                'status'    => 'success',
                'name'      => $emp->full_name ?? 'Employee',
                'photo'     => $photoUrl,
                'transform' => is_array($transform) ? $transform : ['scale' => 1.03, 'x' => 0, 'y' => 0],
            ]);
        });

        Route::post('/save-photo-transform', function (Request $request) {
            $data = $request->validate([
                'panel_id' => 'required|string|max:60',
                'scale'    => 'required|numeric|min:0.6|max:3.0',
                'x'        => 'required|numeric|min:-200|max:200',
                'y'        => 'required|numeric|min:-200|max:200',
            ]);

            $memberId = \Illuminate\Support\Facades\DB::table('employee_logins')
                ->where('panel_id', $data['panel_id'])
                ->value('user_id') ?? $data['panel_id'];

            $payload = json_encode([
                'scale' => round((float) $data['scale'], 3),
                'x'     => round((float) $data['x'], 1),
                'y'     => round((float) $data['y'], 1),
            ]);

            \Illuminate\Support\Facades\DB::table('adm_regist')
                ->where('member_id', $memberId)
                ->update(['photo_transform' => $payload]);

            return response()->json(['status' => 'success']);
        });



        Route::post('/verify-id', [EmployeeAuthController::class, 'verifyId']);
        Route::post('/verify-passkey', [EmployeeAuthController::class, 'verifyPasskey']);
        Route::post('/bind-device', [EmployeeAuthController::class, 'bindDevice']);
        Route::post('/verify-otp', [EmployeeAuthController::class, 'verifyOtp']);
        Route::post('/resend-otp', [EmployeeAuthController::class, 'resendOtp']);



        Route::post('/biometric/login-options', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'loginOptions']);
        Route::post('/biometric/verify-passkey', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'verifyPasskeyBiometric']);
        Route::post('/biometric/login-verify', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'biometricLogin']);

        Route::middleware(['auth:sanctum', \App\Http\Middleware\EnforceBoardCompanyScope::class])->group(function () {
            Route::get('/auth/me', [EmployeeAuthController::class, 'me']);
            Route::post('/mark-attendance', [EmployeeAuthController::class, 'markAttendance']);
            Route::post('/mark-on-duty', [EmployeeAuthController::class, 'markOnDuty']);
            Route::post('/punch-out', [EmployeeAuthController::class, 'punchOut']);
            Route::get('/dashboard-data', [EmployeeAuthController::class, 'getDashboardData']);
            Route::post('/logout', [EmployeeAuthController::class, 'logout']);

            Route::prefix('biometric')->group(function () {
                Route::get('/register-options', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'registerOptions']);
                Route::post('/register', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'register']);
                Route::get('/verify-options', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'verifyOptions']);
                Route::post('/verify', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'verify']);
            });
        });
    });

    // 1D. Member Auth & Attendance
    Route::prefix('member')->group(function () {

                   Route::post('/auth/preview-profile', function (Request $request) {
            $loginId = trim((string)$request->input('login_id', ''));
            if ($loginId === '') {
                return response()->json(['status' => 'not_found']);
            }

            $query = \Illuminate\Support\Facades\DB::table('members');$query->where(function ($q) use ($loginId) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('members', 'contact_no')) {
                    $q->orWhere('contact_no',$loginId);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('members', 'mobile')) {
                    $q->orWhere('mobile',$loginId);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('members', 'email')) {
                    $q->orWhere('email',$loginId);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('members', 'member_id')) {
                    $q->orWhere('member_id',$loginId);
                }
            });

            $member =$query->select('member_name', 'passport_photo', 'photo_transform')->first();

            if (!$member || empty($member->passport_photo)) {
                return response()->json(['status' => 'not_found']);
            }

            $photo = trim((string) $member->passport_photo);$photoUrl = str_starts_with($photo, 'http') ?$photo : asset(ltrim($photo, '/'));$transform = $member->photo_transform ? json_decode($member->photo_transform, true) : null;

            return response()->json([
                'status'    => 'success',
                'name'      => $member->full_name ?? 'Associate Member',
                'photo'     => $photoUrl,
                'transform' => is_array($transform) ?$transform : ['scale' => 1.03, 'x' => 0, 'y' => 0],
            ]);
        });

        Route::post('/auth/save-photo-transform', function (Request $request) {
            $data =$request->validate([
                'login_id' => 'required|string|max:120',
                'scale'    => 'required|numeric|min:0.6|max:3.0',
                'x'        => 'required|numeric|min:-200|max:200',
                'y'        => 'required|numeric|min:-200|max:200',
            ]);

            $loginId = trim((string) $data['login_id']);$payload = json_encode([
                'scale' => round((float) $data['scale'], 3),
                'x'     => round((float) $data['x'], 1), 'y'     => round((float)$data['y'], 1),
            ]);

            $query = \Illuminate\Support\Facades\DB::table('members');$query->where(function ($q) use ($loginId) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('members', 'contact_no')) {
                    $q->orWhere('contact_no',$loginId);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('members', 'mobile')) {
                    $q->orWhere('mobile',$loginId);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('members', 'email')) {
                    $q->orWhere('email',$loginId);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('members', 'member_id')) {
                    $q->orWhere('member_id',$loginId);
                }
            })->update(['photo_transform' => $payload]);

            return response()->json(['status' => 'success']);
        });


            


        Route::post('/auth/login-request', [\App\Http\Controllers\Api\V1\Member\AuthController::class, 'requestLogin']);
        Route::post('/auth/verify-otp', [\App\Http\Controllers\Api\V1\Member\AuthController::class, 'verifyOtp']);

        Route::middleware(['auth:sanctum', 'time.matrix', \App\Http\Middleware\SecondaryDeviceGuard::class])->group(function () {
            Route::get('/auth/me', [\App\Http\Controllers\Api\V1\Member\AuthController::class, 'me']);
            Route::get('/attendance/today-status', [\App\Http\Controllers\Api\V1\Member\AttendanceController::class, 'getTodayStatus']);
            Route::post('/attendance/mark', [\App\Http\Controllers\Api\V1\Member\AttendanceController::class, 'markAttendance']);
            Route::get('/attendance/monthly', [\App\Http\Controllers\Api\V1\Member\AttendanceController::class, 'getMonthlyAttendance']);

            Route::post('/auth/logout', function (Request $request) {
                $request->user()->currentAccessToken()->delete();
                return response()->json(['status' => 'success', 'message' => 'Logged out successfully']);
            });
        });
    });

    // ==========================================================================
    // SECTION 2: PUBLIC ACTION APPROVAL LINKS
    // ==========================================================================
    Route::prefix('action')->group(function () {
        Route::get('/approve/{id}', [ActionApprovalController::class, 'approve'])->name('admin.action.approve');
        Route::get('/reject/{id}', [ActionApprovalController::class, 'reject'])->name('admin.action.reject');
    });

    // ==========================================================================
    // SECTION 3: PROTECTED CORE BUSINESS & HR APIs
    // ==========================================================================
    Route::middleware([
        'auth:sanctum',
        'time.matrix',
        \App\Http\Middleware\SecondaryDeviceGuard::class,
        \App\Http\Middleware\EnforceBoardCompanyScope::class,
    ])->group(function () {

        // ----------------------------------------------------------------------
        // 3.1 STRICT DEVELOPER ONLY ROUTES
        // ----------------------------------------------------------------------
        Route::middleware(['is_developer'])->group(function () {
            Route::get('modules/parents', [ModuleController::class, 'getParents']);
            Route::apiResource('modules', ModuleController::class);
            Route::apiResource('system-actions', SystemActionController::class);

            Route::get('/developer/tables', [TaskTrackingModuleController::class, 'getTables']);
            Route::post('/developer/columns', [TaskTrackingModuleController::class, 'getColumns']);
            Route::post('/developer/tracking-modules', [TaskTrackingModuleController::class, 'store']);

            Route::get('privileged-access/search', [\App\Http\Controllers\Api\V1\Admin\PrivilegedAccessController::class, 'searchUsers']);
            Route::get('privileged-access/modules', [\App\Http\Controllers\Api\V1\Admin\PrivilegedAccessController::class, 'getModules']);
            Route::get('privileged-access', [\App\Http\Controllers\Api\V1\Admin\PrivilegedAccessController::class, 'index']);
            Route::post('privileged-access', [\App\Http\Controllers\Api\V1\Admin\PrivilegedAccessController::class, 'store']);
            Route::put('privileged-access/{id}', [\App\Http\Controllers\Api\V1\Admin\PrivilegedAccessController::class, 'update']);
            Route::delete('privileged-access/{id}', [\App\Http\Controllers\Api\V1\Admin\PrivilegedAccessController::class, 'destroy']);
        });

        // ----------------------------------------------------------------------
        // 3.2 GLOBAL CONTEXT, PROFILE, NOTIFICATIONS & SHARED UTILITIES
        // ----------------------------------------------------------------------
        Route::get('/context', function () {
            $controller = new \App\Http\Controllers\Controller();
            return response()->json($controller->getGlobalContext());
        });

        Route::prefix('admin/auth/board/biometric')->group(function () {
            Route::get('/status', [\App\Http\Controllers\Api\V1\Admin\BoardBiometricController::class, 'status']);
            Route::post('/register-options', [\App\Http\Controllers\Api\V1\Admin\BoardBiometricController::class, 'registerOptions']);
            Route::post('/register', [\App\Http\Controllers\Api\V1\Admin\BoardBiometricController::class, 'register']);
            Route::delete('/remove', [\App\Http\Controllers\Api\V1\Admin\BoardBiometricController::class, 'remove']);
        });


        // Executive Dashboard Analytics (Admin / CEO / Director)
        Route::prefix('dashboard-analytics')->group(function () {
            Route::get('/init-context', [\App\Http\Controllers\Api\V1\Admin\DashboardAnalyticsController::class, 'initContext']);
            Route::get('/data', [\App\Http\Controllers\Api\V1\Admin\DashboardAnalyticsController::class, 'analytics']);
            Route::get('/drilldown', [\App\Http\Controllers\Api\V1\Admin\DashboardAnalyticsController::class, 'drilldown']);
        });



        Route::post('/profile/update', [\App\Http\Controllers\Api\V1\ProfileController::class, 'updateProfile']);
        Route::post('/media/upload', [MediaController::class, 'upload']);
        Route::post('/bulk-delete', [BulkDeleteController::class, 'delete']);

        Route::get('/notifications/unread', [NotificationController::class, 'getUnread']);
        Route::post('/notifications/mark-read', [NotificationController::class, 'markAsRead']);

        Route::get('/welcome-letter/generate', [\App\Http\Controllers\Api\V1\Employee\WelcomeLetterApiController::class, 'getLetter']);
        Route::apiResource('terms-conditions', \App\Http\Controllers\Api\V1\Admin\TermConditionController::class);
        Route::apiResource('rules-regulations', \App\Http\Controllers\Api\V1\Admin\RulesRegulationController::class);
        Route::apiResource('tds-settings', \App\Http\Controllers\Api\V1\Admin\TdsSettingApiController::class);

        Route::get('garbage-settings', [\App\Http\Controllers\Api\V1\Admin\GarbageSettingController::class, 'index']);
        Route::post('garbage-settings/update', [\App\Http\Controllers\Api\V1\Admin\GarbageSettingController::class, 'update']);

        // ----------------------------------------------------------------------
        // 3.3 ROLE MANAGER, ACCESS CONTROL & DEVICE SECURITY
        // ----------------------------------------------------------------------
        Route::get('role-manager/users', [RolePermissionController::class, 'getUsers']);
        Route::post('role-manager/assign', [RolePermissionController::class, 'assignPowers']);
        Route::post('role-manager/clear', [RolePermissionController::class, 'clearUserPowers']);
        Route::post('role-manager/revoke-permission', [RolePermissionController::class, 'revokeSinglePermission']);
        Route::post('role-manager/revoke-module', [RolePermissionController::class, 'revokeModulePermissions']);
        Route::get('role-manager/roles-permissions', [RolePermissionController::class, 'getRolesAndPermissions']);
        Route::post('role-manager/grade-matrix/load', [RolePermissionController::class, 'loadGradeMatrix']);
        Route::post('role-manager/grade-matrix/save', [RolePermissionController::class, 'saveGradeMatrix']);
        Route::post('role-manager/designation-matrix/load', [RolePermissionController::class, 'loadDesignationMatrix']);
        Route::post('role-manager/designation-matrix/save', [RolePermissionController::class, 'saveDesignationMatrix']);
        Route::post('role-manager/matrix/load', [RolePermissionController::class, 'loadExceptionMatrix']);
        Route::post('role-manager/matrix/save', [RolePermissionController::class, 'saveExceptions']);

        Route::prefix('role-manager/dropdown')->group(function () {
            Route::get('companies', [RolePermissionController::class, 'getCompanies']);
            Route::get('branches', [RolePermissionController::class, 'getBranches']);
            Route::get('departments', [RolePermissionController::class, 'getDepartments']);
            Route::get('designations', [RolePermissionController::class, 'getDesignations']);
            Route::get('targets', [RolePermissionController::class, 'getTargetUsers']);
        });

        // Zero-Trust Employee Device & Panel Access
        Route::get('panel-access', [AccessControlController::class, 'index']);
        Route::post('/panel-access/bulk-delete', [AccessControlController::class, 'bulkDelete']);
        Route::post('generate-access', [AccessControlController::class, 'generateEmployeeAccess']);
        Route::get('get-employees-list', [AccessControlController::class, 'getEmployeesList']);
        Route::post('grant-emergency-access', [AccessControlController::class, 'grantEmergencyAccess']);
        Route::post('reject-device', [AccessControlController::class, 'rejectDeviceRequest']);
        Route::post('unblock-device', [AccessControlController::class, 'unblockDevice']);
        Route::post('block-device', [AccessControlController::class, 'blockDevice']);
        Route::get('get-session-logs', [AccessControlController::class, 'getSessionLogs']);
        Route::post('/revoke-device', [AccessControlController::class, 'revokeDeviceAccess']);
        Route::post('/hard-reset-access', [AccessControlController::class, 'hardResetDevice']);
        Route::post('/set-device-role', [AccessControlController::class, 'setDeviceRole']);
        Route::post('/smart-unbind-device', [AccessControlController::class, 'processSmartUnbind']);
        Route::post('/update-shift-timings', [AccessControlController::class, 'updateShiftTimings']);
        Route::post('/update-company-shift-timings', [AccessControlController::class, 'updateCompanyShiftTimings']);
        Route::post('/remove-other-device', [AccessControlController::class, 'removeOtherDevice']);
        Route::post('/toggle-primary-device-type', [AccessControlController::class, 'togglePrimaryDeviceType']);
        Route::post('/swap-device-role', [AccessControlController::class, 'swapDeviceRole']);
        Route::post('/regenerate-passkey', [AccessControlController::class, 'regeneratePasskey']);

        // Member Device Tracking
        Route::get('member-devices', [\App\Http\Controllers\Api\V1\Admin\MemberDeviceController::class, 'index']);
        Route::post('member-devices/{id}/status', [\App\Http\Controllers\Api\V1\Admin\MemberDeviceController::class, 'updateStatus']);
        Route::post('member-devices/{id}/swap', [\App\Http\Controllers\Api\V1\Admin\MemberDeviceController::class, 'swapType']);
        Route::get('member-devices/{id}/logs', [\App\Http\Controllers\Api\V1\Admin\MemberDeviceController::class, 'getLogs']);

        // Telecaller Access
        Route::get('telecaller-access', [TelecallerAccessController::class, 'index']);
        Route::post('telecaller-access/toggle', [TelecallerAccessController::class, 'toggleAccess']);

        // ----------------------------------------------------------------------
        // 3.4 ORGANIZATION MASTERS (COMPANIES, BRANCHES, DEPTS, DESIGNATIONS)
        // ----------------------------------------------------------------------
        Route::get('/companies/search-dynamic', [CompanyApiController::class, 'searchDynamic']);
        Route::get('/get-active-companies', [CompanyApiController::class, 'getActiveCompanies']);
        Route::apiResource('companies', CompanyApiController::class);

        Route::get('/branches/search-dynamic', [BranchController::class, 'searchDynamic']);
        Route::get('branches/ui-context', [BranchController::class, 'uiContext']);
        Route::post('branches/bulk-delete', [BranchController::class, 'bulkDelete']);
        Route::post('branches/{id}/approve', [BranchController::class, 'approve']);
        Route::post('branches/{id}/reject', [BranchController::class, 'reject']);
        Route::apiResource('branches', BranchController::class);

        Route::get('/departments/search-dynamic', [DepartmentController::class, 'searchDynamic']);
        Route::post('departments/bulk-delete', [DepartmentController::class, 'bulkDelete']);
        Route::post('departments/{id}/approve', [DepartmentController::class, 'approve']);
        Route::post('departments/{id}/reject', [DepartmentController::class, 'reject']);
        Route::post('departments/{id}/status', [DepartmentController::class, 'updateStatus']);
        Route::get('get-active-departments', [DepartmentController::class, 'getActiveDepartments']);
        Route::get('get-departments-by-company', [DepartmentController::class, 'getDepartmentsByCompany']);
        Route::post('get-branches-by-companies', [DepartmentController::class, 'getBranchesByCompanies']);
        Route::get('departments-pending', [DepartmentController::class, 'getPendingRequests']);
        Route::apiResource('departments', DepartmentController::class);

        Route::get('/designations/search-dynamic', [DesignationController::class, 'searchDynamic']);
        Route::get('get-designations-by-dept', [DesignationController::class, 'getDesignationsByDepartment']);
        Route::apiResource('designations', DesignationController::class);

        // ----------------------------------------------------------------------
        // 3.5 BOARD, EMPLOYEES, MEMBERS, CUSTOMERS, AGENTS, LANDOWNERS, VENDORS
        // ----------------------------------------------------------------------

        // Super Admins (CEOs)
        Route::get('super-admins/next-id', [SuperAdminController::class, 'getNextId']);
        Route::post('super-admins/bulk-delete', [SuperAdminController::class, 'bulkDelete']);
        Route::post('super-admins/bulk-delete-permanent', [SuperAdminController::class, 'bulkDeletePermanent']);
        Route::patch('super-admins/{id}/status', [SuperAdminController::class, 'updateStatus']);
        Route::apiResource('super-admins', SuperAdminController::class);

        // Directors
        Route::get('directors/active', [DirectorController::class, 'getActiveDirectors']);
        Route::get('directors/next-id', [DirectorController::class, 'getNextId']);
        Route::post('directors/bulk-delete', [DirectorController::class, 'bulkDelete']);
        Route::post('directors/bulk-delete-permanent', [DirectorController::class, 'bulkDeletePermanent']);
        Route::patch('directors/{id}/status', [DirectorController::class, 'updateStatus']);
        Route::apiResource('directors', DirectorController::class);

        // Employees
        Route::get('health-insurance/companies', [\App\Http\Controllers\Api\V1\Admin\EmployeeController::class, 'searchInsuranceCompanies']);
        Route::post('employees/bulk-delete-permanent', [EmployeeController::class, 'bulkDeletePermanent']);
        Route::post('employees/search-transfer', [EmployeeController::class, 'searchForTransfer']);
        Route::post('employees/next-id', [EmployeeController::class, 'getNextSmartId']);
        Route::post('/employees/check-aadhar', [EmployeeController::class, 'checkAadhar']);
        Route::post('v1/employees/check-aadhar', [EmployeeController::class, 'checkAadhar']);
        Route::get('employees-pending', [EmployeeController::class, 'getPendingRequests']);
        Route::post('employees/report-data', [EmployeeController::class, 'getReportData']);
        Route::post('employees/{id}/status', [EmployeeController::class, 'updateStatus']);
        Route::apiResource('employees', EmployeeController::class);

        // Employee NOC
        Route::get('/employee-nocs-get-employees', [\App\Http\Controllers\Api\V1\Admin\EmployeeNocController::class, 'getEmployeesByFilter']);
        Route::post('/employee-nocs/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\EmployeeNocController::class, 'bulkDelete']);
        Route::post('/employee-nocs/{id}/status', [\App\Http\Controllers\Api\V1\Admin\EmployeeNocController::class, 'updateStatus']);
        Route::apiResource('employee-nocs', \App\Http\Controllers\Api\V1\Admin\EmployeeNocController::class);

        // ID Cards
        Route::get('/id-cards/staff-list', [IdCardController::class, 'getStaffList']);
        Route::post('/id-cards/save-settings', [IdCardController::class, 'saveCardSettings']);
        Route::post('/id-cards/reset-settings', [IdCardController::class, 'resetCardSettings']);

        // Customers & Inline Declarations
        Route::get('/customers/generate-credentials', [CustomerController::class, 'generateCredentials']);
        Route::get('/customers/search-old', [CustomerController::class, 'searchOldCustomer']);
        Route::post('/customers/bulk-delete', [CustomerController::class, 'bulkDelete']);
        Route::post('/customers/bulk-delete-permanent', [CustomerController::class, 'bulkDeletePermanent']);
        Route::get('/customers/directory', [CustomerController::class, 'directory']);
        Route::post('/customers/check-aadhar', [CustomerController::class, 'checkAadhar']);
        Route::post('/customers/{id}/restore', [CustomerController::class, 'restore']);
        Route::post('/customers/{id}/status', [CustomerController::class, 'updateStatus']);
        Route::apiResource('customers', CustomerController::class);

        Route::get('/declarations/search-team-heads', [CustomerController::class, 'searchTeamHeads']);
        Route::get('/declarations/get-all-designations', [CustomerController::class, 'getAllDesignations']);
        Route::get('/declarations/get-downline', [CustomerController::class, 'getDownlineMembers']);
        Route::post('/declarations/save-declaration', [CustomerController::class, 'saveDeclarationForm']);
        Route::get('/declarations/search-associate', [CustomerController::class, 'searchAssociateMembers']);
        Route::get('/declarations/get-upline-team-head', [CustomerController::class, 'getUplineTeamHead']);

        // Associate Members & Designations (Custom routes strictly before apiResource)
        Route::get('members/next-id', [MemberController::class, 'getNextId']);
        Route::post('members/bulk-delete', [MemberController::class, 'bulkDelete']);
        Route::post('members/bulk-delete-permanent', [MemberController::class, 'bulkDeletePermanent']);
        Route::get('/members/search-dynamic', [MemberController::class, 'searchDynamic']);
        Route::get('/members/check-aadhar', [MemberController::class, 'checkAadhar']);
        Route::get('members/available-designations', [MemberController::class, 'getAvailableDesignations']);
        Route::get('members/all-time-records', [MemberController::class, 'allTimeIndex']);
        Route::get('members/transferred', [MemberController::class, 'getTransferredMembers']);
        Route::get('/members/search-companies', [MemberController::class, 'searchCompanies']);
        Route::get('/members/search-branches', [MemberController::class, 'searchBranches']);
        Route::get('/members/search-departments', [MemberController::class, 'searchDepartments']);
        Route::get('/members/search-filter-designations', [MemberController::class, 'searchFilterDesignations']);
        Route::get('/members/search-sponsor', [MemberController::class, 'searchSponsorDynamic']);
        Route::get('members/export-excel', [MemberController::class, 'exportExcel']);
        Route::get('members/print', [MemberController::class, 'printMembers']);
        Route::get('members/downline/tree', [MemberController::class, 'getDownline']);
        Route::post('members/{id}/restore', [MemberController::class, 'restore']);
        Route::post('members/{id}/approve', [MemberController::class, 'approve']);
        Route::post('members/{id}/reject', [MemberController::class, 'reject']);
        Route::post('members/{id}/status', [MemberController::class, 'updateStatus']);
        Route::post('members/{id}/exec-comm-mode', [MemberController::class, 'updateExecCommMode']);
        Route::get('member-health-insurance/companies', [MemberController::class, 'searchInsuranceCompanies']);
        Route::apiResource('members', MemberController::class);
        Route::apiResource('member-designations', MemberDesignationController::class);

        // Agents
        Route::post('agents/bulk-delete', [AgentController::class, 'bulkDelete']);
        Route::post('agents/bulk-delete-permanent', [AgentController::class, 'bulkDeletePermanent']);
        Route::get('/agents/search-dynamic', [AgentController::class, 'searchDynamic']);
        Route::post('agents/check-aadhar', [AgentController::class, 'checkAadhar']);
        Route::get('agents/next-id', [AgentController::class, 'getNextId']);
        Route::get('agents/phases-by-branch', [AgentController::class, 'getPhasesByBranch']);
        Route::post('agents/{id}/approve', [AgentController::class, 'approve']);
        Route::post('agents/{id}/reject', [AgentController::class, 'reject']);
        Route::post('agents/{id}/restore', [AgentController::class, 'restore']);
        Route::post('agents/{id}/status', [AgentController::class, 'updateStatus']);
        Route::apiResource('agents', AgentController::class);

        // Landowners
        Route::post('landowners/check-aadhar', [LandownerController::class, 'checkAadhar']);
        Route::get('landowners/dropdown/companies', [CompanyApiController::class, 'searchDynamic']);
        Route::get('landowners/dropdown/branches', [BranchController::class, 'searchDynamic']);
        Route::get('landowners/dropdown/phases', [AgentController::class, 'getPhasesByBranch']);
        Route::get('landowners/dropdown/agents', [AgentController::class, 'searchDynamic']);
        Route::get('landowners/next-ids', [LandownerController::class, 'getNextIds']);
        Route::post('landowners/bulk-delete', [LandownerController::class, 'bulkDelete']);
        Route::post('landowners/bulk-delete-permanent', [LandownerController::class, 'bulkDeletePermanent']);
        Route::post('landowners/{id}/restore', [LandownerController::class, 'restore']);
        Route::post('landowners/{id}/status', [LandownerController::class, 'updateStatus']);
        Route::apiResource('landowners', LandownerController::class);

        // Vendors
        Route::post('vendors/check-aadhar', [VendorController::class, 'checkAadhar']);
        Route::get('vendors/next-id', [VendorController::class, 'getNextVendorId']);
        Route::post('vendors/bulk-delete', [VendorController::class, 'bulkDelete']);
        Route::post('vendors/bulk-delete-permanent', [VendorController::class, 'bulkDeletePermanent']);
        Route::post('vendors/{id}/restore', [VendorController::class, 'restore']);
        Route::post('vendors/{id}/status', [VendorController::class, 'updateStatus']);
        Route::post('vendors/{id}/approve', [VendorController::class, 'approve']);
        Route::post('vendors/{id}/reject', [VendorController::class, 'reject']);
        Route::apiResource('vendors', VendorController::class);

        // ----------------------------------------------------------------------
        // 3.6 FINANCE, LEDGERS, DEBIT VOUCHERS, RECEIPTS, BANK & COMMISSIONS
        // ----------------------------------------------------------------------

        // Ledgers
        Route::get('/ledgers/generate-code', [LedgerController::class, 'generateCode']);
        Route::get('/ledgers/copy-companies', [LedgerController::class, 'getCopyCompanies']);
        Route::get('/ledgers/copy-branches', [LedgerController::class, 'getCopyBranches']);
        Route::get('/ledgers/copy-source', [LedgerController::class, 'getCopySourceLedgers']);
        Route::post('/ledgers/copy-store', [LedgerController::class, 'copyStore']);
        Route::get('/ledgers/move-targets', [LedgerController::class, 'getMoveTargets']);
        Route::post('/ledgers/move-child', [LedgerController::class, 'moveChildLedger']);
        Route::post('/ledgers/bulk-delete', [LedgerController::class, 'bulkDelete']);
        Route::post('/ledgers/bulk-force-delete', [LedgerController::class, 'bulkForceDelete']);
        Route::post('/ledgers/{id}/status', [LedgerController::class, 'updateStatus']);
        Route::apiResource('ledgers', LedgerController::class);

        // Ledger Register
        Route::prefix('ledger-register')->group(function () {
            Route::get('/init-context', [LedgerRegisterController::class, 'getInitContext']);
            Route::get('/head-of-accounts', [LedgerRegisterController::class, 'getHeadOfAccounts']);
            Route::get('/child-ledgers', [LedgerRegisterController::class, 'getChildLedgers']);
            Route::get('/persons', [LedgerRegisterController::class, 'getPersons']);
            Route::get('/generate', [LedgerRegisterController::class, 'generate']);
        });

        // Bank Details
        Route::get('/bank-details/ceo-banks', [BankDetailController::class, 'getCeoBanks']);
        Route::get('/bank-details/daily', [BankDetailController::class, 'getDailyData']);
        Route::get('/bank-details/directory', [BankDetailController::class, 'getDirectoryData']);
        Route::get('/bank-details/search-holder', [BankDetailController::class, 'searchAccountHolder']);
        Route::post('/bank-details/{id}/status', [BankDetailController::class, 'updateStatus']);
        Route::apiResource('bank-details', BankDetailController::class);

        // Debit Vouchers
        Route::get('/debit_vouchers/get-loan-stats', [DebitVoucherApiController::class, 'getEmployeeLoanStats']);
        Route::get('/debit_vouchers/get-child-ledgers', [DebitVoucherApiController::class, 'getChildLedgers']);
        Route::get('/debit_vouchers/ledger-details', [DebitVoucherApiController::class, 'getLedgerDetailsByCode']);
        Route::post('/debit_vouchers/ledger-quick-update/{id}', [DebitVoucherApiController::class, 'quickUpdateLedger']);
        Route::get('/debit_vouchers/get-khesra', [DebitVoucherApiController::class, 'getLandownerKhesra']);
        Route::get('/debit_vouchers/get-vendor-stats', [DebitVoucherApiController::class, 'getVendorBillStats']);
        Route::get('/debit_vouchers/person-history', [DebitVoucherApiController::class, 'getPersonPaymentHistory']);
        Route::get('/debit_vouchers/ledger-history', [DebitVoucherApiController::class, 'getLedgerHistory']);
        Route::get('/debit_vouchers/hoa-history', [DebitVoucherApiController::class, 'getHeadOfAccountHistory']);
        Route::get('/debit_vouchers/get-member-stats', [DebitVoucherApiController::class, 'getMemberStats']);
        Route::get('/debit_vouchers/get-agent-landowners', [DebitVoucherApiController::class, 'getAgentLandowners']);
        Route::get('/debit_vouchers/search-companies', [DebitVoucherApiController::class, 'searchCompanies']);
        Route::get('/debit_vouchers/search-branches', [DebitVoucherApiController::class, 'searchBranches']);
        Route::get('/debit_vouchers/search-ledgers', [DebitVoucherApiController::class, 'searchLedgers']);
        Route::get('/debit_vouchers/search-paid-to', [DebitVoucherApiController::class, 'searchPaidTo']);
        Route::get('/debit_vouchers/summary-permission', [DebitVoucherApiController::class, 'getSummaryPermission']);
        Route::get('/debit_vouchers/search-tds-members', [DebitVoucherApiController::class, 'searchTdsMembers']);
        Route::get('/debit_vouchers/get-salary-details', [DebitVoucherApiController::class, 'fetchSalaryDetails']);
        Route::get('/debit_vouchers/get-advance-history', [DebitVoucherApiController::class, 'getEmployeeAdvanceHistory']);
        Route::get('/debit_vouchers/authorized-signatories', [DebitVoucherApiController::class, 'getAuthorizedSignatories']);
        Route::post('/debit_vouchers/bulk-delete', [DebitVoucherApiController::class, 'bulkDelete']);
        Route::post('/debit_vouchers/bulk-delete-permanent', [DebitVoucherApiController::class, 'bulkDeletePermanent']);
        Route::post('/debit_vouchers/{id}/approve', [DebitVoucherApiController::class, 'approve']);
        Route::post('/debit_vouchers/{id}/reject', [DebitVoucherApiController::class, 'reject']);
        Route::post('/debit_vouchers/{id}/cancel', [DebitVoucherApiController::class, 'cancel']);
        Route::post('/debit_vouchers/{id}/restore', [DebitVoucherApiController::class, 'restore']);

        Route::get('/get-authorized-signatories', [DebitVoucherApiController::class, 'getAuthorizedSignatories']);
        Route::get('/check-dv-no', [DebitVoucherApiController::class, 'checkDvNo']);
        Route::get('/get-next-dv-no', [DebitVoucherApiController::class, 'getNextDvNo']);
        Route::get('/get-member-bank', [DebitVoucherApiController::class, 'getMemberBankDetails']);
        Route::get('/get-sender-bank', [DebitVoucherApiController::class, 'getSenderBankDetails']);
        Route::apiResource('debit_vouchers', DebitVoucherApiController::class);

        // Signatory Master
        Route::post('/signatory-master/hierarchies/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'bulkDeleteHierarchies']);
        Route::get('/signatory-master/get-branches', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'getBranches']);
        Route::get('/signatory-master/get-departments', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'getDepartments']);
        Route::get('/signatory-master/get-persons', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'getPersons']);
        Route::get('/signatory-master/hierarchies', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'getHierarchies']);
        Route::post('/signatory-master/hierarchies', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'saveHierarchy']);
        Route::delete('/signatory-master/hierarchies/{id}', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'deleteHierarchy']);

        // Temp Receipts
        Route::get('/receipts/get-customers', [\App\Http\Controllers\Api\V1\Admin\TempReceiptApiController::class, 'getCustomersData']);
        Route::get('/receipts/get-employees', [\App\Http\Controllers\Api\V1\Admin\TempReceiptApiController::class, 'getEmployeesData']);
        Route::get('/receipts/form-data', [\App\Http\Controllers\Api\V1\Admin\TempReceiptApiController::class, 'getFormData']);
        Route::get('/receipts/get-branches/{company_id}', [\App\Http\Controllers\Api\V1\Admin\TempReceiptApiController::class, 'getBranches']);
        Route::apiResource('receipts', \App\Http\Controllers\Api\V1\Admin\TempReceiptApiController::class);

        // Receipt Vouchers / Payments
        Route::prefix('payments')->group(function () {
            Route::get('/check-unique', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'checkUniqueField']);
            Route::get('/active-global-offers', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getActiveGlobalOffers']);
            Route::get('/', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'index']);
            Route::get('/pending-customers', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getPendingCustomers']);
            Route::get('/get-signatory', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getSignatoryForEmployee']);
            Route::post('/send-cash-otp', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'sendCashOtp']);
            Route::post('/verify-cash-otp', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'verifyCashOtp']);
            Route::get('/form-dependencies', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getFormDependencies']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'bulkDelete']);
            Route::post('/bulk-force-delete', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'bulkForceDelete']);
            Route::get('/booking-details/{booking_id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getBookingDetails']);
            Route::post('/store', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'store']);
            Route::get('/passbook-data/{passbook_no}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getPassbookData']);
            Route::get('/customer-passbooks/{customer_id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getCustomerPassbooks'])->whereNumber('customer_id');
            Route::get('/activity-logs/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getActivityLogs'])->whereNumber('id');
            Route::post('/cancel/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'cancelReceipt']);
            Route::post('/restore/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'restore']);
            Route::put('/update/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'updateReceipt']);
            Route::post('/approve/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'approve']);
            Route::post('/reject/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'reject']);
            Route::get('/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'show'])->whereNumber('id');
            Route::get('/passbook-ledger/init-context', [\App\Http\Controllers\Api\V1\Admin\PassbookLedgerApiController::class, 'initContext']);
            Route::get('/passbook-ledger/list', [\App\Http\Controllers\Api\V1\Admin\PassbookLedgerApiController::class, 'index']);
        });

        // Financial Rules
        Route::prefix('financial-rules')->group(function () {
            Route::get('/offers', [\App\Http\Controllers\Api\V1\Admin\FinancialRuleApiController::class, 'getOffers']);
            Route::post('/offers', [\App\Http\Controllers\Api\V1\Admin\FinancialRuleApiController::class, 'storeOffer']);
            Route::delete('/offers/{id}', [\App\Http\Controllers\Api\V1\Admin\FinancialRuleApiController::class, 'deleteOffer']);

            Route::get('/penalties', [\App\Http\Controllers\Api\V1\Admin\FinancialRuleApiController::class, 'getPenalties']);
            Route::post('/penalties', [\App\Http\Controllers\Api\V1\Admin\FinancialRuleApiController::class, 'storePenalty']);
            Route::delete('/penalties/{id}', [\App\Http\Controllers\Api\V1\Admin\FinancialRuleApiController::class, 'deletePenalty']);
        });

        // Associate & Executive Commission Sheets
        Route::prefix('commission-sheet')->group(function () {
            Route::get('/init-context', [\App\Http\Controllers\Api\V1\Admin\CommissionSheetController::class, 'getInitContext']);
            Route::get('/members', [\App\Http\Controllers\Api\V1\Admin\CommissionSheetController::class, 'getMembers']);
            Route::get('/generate', [\App\Http\Controllers\Api\V1\Admin\CommissionSheetController::class, 'generate']);
            Route::get('/passbook-receipts', [\App\Http\Controllers\Api\V1\Admin\CommissionSheetController::class, 'getPassbookReceipts']);
            Route::get('/member-dvs', [\App\Http\Controllers\Api\V1\Admin\CommissionSheetController::class, 'getMemberDebitVouchers']);
        });

        Route::prefix('executive-commission-sheet')->group(function () {
            Route::get('/init-context', [\App\Http\Controllers\Api\V1\Admin\ExecutiveCommissionSheetController::class, 'getInitContext']);
            Route::get('/members', [\App\Http\Controllers\Api\V1\Admin\ExecutiveCommissionSheetController::class, 'getMembers']);
            Route::get('/generate', [\App\Http\Controllers\Api\V1\Admin\ExecutiveCommissionSheetController::class, 'generate']);
            Route::get('/member-dvs', [\App\Http\Controllers\Api\V1\Admin\ExecutiveCommissionSheetController::class, 'getMemberDebitVouchers']);
            Route::get('/receipt-preview/{id}', [\App\Http\Controllers\Api\V1\Admin\ExecutiveCommissionSheetController::class, 'getReceiptPrintHtml']);
        });

        // Declaration Forms
        Route::prefix('declaration-forms')->group(function () {
            Route::get('/directory', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'directory']);
            Route::get('/init-context', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'getInitContext']);
            Route::get('/customers', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'getCustomers']);
            Route::get('/customer-passbook/{customerId}', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'getCustomerPassbook']);
            Route::get('/managing-directors', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'getManagingDirectors']);
            Route::get('/team-heads', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'getTeamHeads']);
            Route::get('/chain-members', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'getChainMembers']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'bulkDelete']);
            Route::post('/force-bulk-delete', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'forceBulkDelete']);
            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'approve']);
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'reject']);
        });
        Route::apiResource('declaration-forms', \App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class);

        // Customer Agreements
        Route::prefix('customer-agreements')->group(function () {
            Route::get('/init-context', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'getInitContext']);
            Route::get('/branches', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'getBranches']);
            Route::get('/board-members', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'getBoardMembers']);
            Route::get('/customers', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'getCustomers']);
            Route::get('/customer-bookings', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'getCustomerBookings']);
            Route::get('/next-agreement-no', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'getNextAgreementNo']);
            Route::post('/preview-data', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'previewData']);
            Route::post('/finalize-template', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'finalizeTemplate']);
            Route::post('/reset-finalized-template', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'resetFinalizedTemplate']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'bulkDelete']);
            Route::post('/bulk-force-delete', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'bulkForceDelete']);
            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'approve'])->whereNumber('id');
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'reject'])->whereNumber('id');
        });
        Route::apiResource('customer-agreements', \App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class);

        // Customer Allotments
        Route::prefix('customer-allotments')->group(function () {
            Route::get('/combined-list', [\App\Http\Controllers\Api\V1\Admin\CustomerAllotmentApiController::class, 'combinedList']);
            Route::get('/next-ref-no', [\App\Http\Controllers\Api\V1\Admin\CustomerAllotmentApiController::class, 'getNextRefNo']);
            Route::post('/preview-data', [\App\Http\Controllers\Api\V1\Admin\CustomerAllotmentApiController::class, 'previewData']);
            Route::post('/finalize-template', [\App\Http\Controllers\Api\V1\Admin\CustomerAllotmentApiController::class, 'finalizeTemplate']);
            Route::post('/reset-finalized-template', [\App\Http\Controllers\Api\V1\Admin\CustomerAllotmentApiController::class, 'resetFinalizedTemplate']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\CustomerAllotmentApiController::class, 'bulkDelete']);
            Route::post('/bulk-force-delete', [\App\Http\Controllers\Api\V1\Admin\CustomerAllotmentApiController::class, 'bulkForceDelete']);
            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\CustomerAllotmentApiController::class, 'approve'])->whereNumber('id');
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\CustomerAllotmentApiController::class, 'reject'])->whereNumber('id');
        });
        Route::apiResource('customer-allotments', \App\Http\Controllers\Api\V1\Admin\CustomerAllotmentApiController::class);

        // Customer Payments Ledger (cust_pay)
        Route::prefix('cust-pay')->group(function () {
            Route::get('/init-context', [\App\Http\Controllers\Api\V1\Admin\CustomerPaymentApiController::class, 'initContext']);
            Route::get('/branches', [\App\Http\Controllers\Api\V1\Admin\CustomerPaymentApiController::class, 'getBranches']);
            Route::get('/projects', [\App\Http\Controllers\Api\V1\Admin\CustomerPaymentApiController::class, 'getProjects']);
            Route::get('/phases', [\App\Http\Controllers\Api\V1\Admin\CustomerPaymentApiController::class, 'getPhases']);
            Route::get('/customers', [\App\Http\Controllers\Api\V1\Admin\CustomerPaymentApiController::class, 'getCustomers']);
            Route::post('/preview-data', [\App\Http\Controllers\Api\V1\Admin\CustomerPaymentApiController::class, 'previewData']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\CustomerPaymentApiController::class, 'bulkDelete']);
            Route::post('/bulk-force-delete', [\App\Http\Controllers\Api\V1\Admin\CustomerPaymentApiController::class, 'bulkForceDelete']);
        });
        Route::apiResource('cust-pay', \App\Http\Controllers\Api\V1\Admin\CustomerPaymentApiController::class);

        // ----------------------------------------------------------------------
        // 3.7 HR, ATTENDANCE, SALARIES, INCENTIVES, LEAVES, TA, FINES & NOTICES
        // ----------------------------------------------------------------------

        // Salaries (Legacy SalaryController kept first; SalaryApiController overrides GET/DELETE + custom endpoints)
        Route::apiResource('salaries', SalaryController::class);
        Route::post('salaries/toggle-checked/{id}', [SalaryApiController::class, 'toggleCheckedStatus']);
        Route::post('salaries/attendance-dates', [SalaryApiController::class, 'getAttendanceDatesDetail']);
        Route::post('salaries/financial-details', [SalaryApiController::class, 'getFinancialDetails']);
        Route::post('salaries/toggle-single-status', [SalaryApiController::class, 'toggleSingleSalaryStatus']);
        Route::post('salaries/calculate', [SalaryApiController::class, 'calculateData']);
        Route::post('salaries/store', [SalaryApiController::class, 'store']);
        Route::post('salaries/preview-branch', [SalaryApiController::class, 'previewBranchSalaries']);
        Route::post('salaries/bulk-store', [SalaryApiController::class, 'bulkStore']);
        Route::post('salaries/bulk-delete', [SalaryApiController::class, 'bulkDelete']);
        Route::get('saved-salaries/fetch/{id}', [SalaryApiController::class, 'showSavedSalary']);
        Route::put('saved-salaries/update/{id}', [SalaryApiController::class, 'updateSavedSalary']);
        Route::get('salaries', [SalaryApiController::class, 'index']);
        Route::delete('salaries/{id}', [SalaryApiController::class, 'destroy']);

        // Employee Incentives & Types
        Route::get('/incentives/search-companies', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'searchCompanies']);
        Route::get('/incentives/search-branches', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'searchBranches']);
        Route::get('/incentives/search-departments', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'searchDepartments']);
        Route::get('/incentives/search-designations', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'searchDesignations']);
        Route::get('/incentives/search-employees', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'searchEmployees']);
        Route::post('/incentives/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'bulkDeletePermanent']);
        Route::post('/incentives/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'approve']);
        Route::post('/incentives/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'reject']);
        Route::apiResource('incentives', \App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class);

        Route::get('/incentive-types/active', [\App\Http\Controllers\Api\V1\Admin\IncentiveTypeApiController::class, 'getActive']);
        Route::post('/incentive-types/store', [\App\Http\Controllers\Api\V1\Admin\IncentiveTypeApiController::class, 'store']);

        // Attendance Matrix & Time Windows
        Route::post('attendance-matrix', [\App\Http\Controllers\Api\V1\Admin\AttendanceAdminController::class, 'getFilteredAttendance']);
        Route::post('attendance-correction', [\App\Http\Controllers\Api\V1\Admin\AttendanceAdminController::class, 'saveCorrection']);
        Route::post('attendance-verify-punch', [\App\Http\Controllers\Api\V1\Admin\AttendanceAdminController::class, 'verifyPendingPunch']);

        Route::post('/attendance-time-windows/early-off', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'declareEarlyOff']);
        Route::post('/attendance-time-windows/cancel-early-off', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'cancelEarlyOff']);
        Route::get('attendance-time-windows/dropdown', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'getDropdownData']);
        Route::post('attendance-time-windows/store', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'store']);
        Route::post('attendance-time-windows/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'bulkDelete']);
        Route::get('attendance-time-windows', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'index']);
        Route::put('attendance-time-windows/{id}', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'update']);
        Route::delete('attendance-time-windows/{id}', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'destroy']);
        Route::get('/employee/check-early-off-status', [EmployeeAuthController::class, 'checkEarlyOffStatus']);

        // Member HR Attendance Matrix
        Route::prefix('member-attendance-matrix-api')->group(function () {
            Route::get('/companies', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'getCompanies']);
            Route::post('/branches', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'getBranches']);
            Route::post('/departments', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'getDepartments']);
            Route::post('/designations', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'getDesignations']);
            Route::post('/members', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'getMembers']);
            Route::post('/load-matrix', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'loadMatrix']);
            Route::post('/get-route', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'getMemberRoute']);
        });

        // Leave Applications
        Route::post('filters/companies', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getFilterCompanies']);
        Route::post('filters/branches', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getFilterBranches']);
        Route::post('filters/departments', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getFilterDepartments']);
        Route::post('filters/designations', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getFilterDesignations']);
        Route::post('filters/employees', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getFilterEmployees']);
        Route::post('filters/leave-report', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'generateReport']);
        Route::get('short-leave-status', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getShortLeaveStatus']);
        Route::post('toggle-short-leave', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'toggleShortLeaveStatus']);
        Route::get('leave-applications/dropdown/users', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getUsersByDesignation']);
        Route::get('leave-applications/dropdown/apply-to', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getApplyToOptions']);
        Route::post('leave-applications/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'approve']);
        Route::post('leave-applications/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'reject']);
        Route::post('leave-applications/{id}/remark', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'addRemark']);
        Route::get('leave-applications/{id}/view', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'viewHtml']);
        Route::apiResource('leave-applications', \App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class);

        // Travel Allowances (Custom routes before apiResource)
        Route::get('travel-allowances/generate-report', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'generateReport']);
        Route::get('travel-allowances/search-filters', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'searchFilters']);
        Route::post('travel-allowances/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'bulkDelete']);
        Route::post('travel-allowances/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'approve']);
        Route::post('travel-allowances/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'reject']);
        Route::post('travel-allowances/{id}/remarks', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'updateRemarks']);
        Route::apiResource('travel-allowances', \App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class);

        // Fine & Penalties
        Route::post('fine-penalties/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'bulkDelete']);
        Route::post('fine-penalties/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'approve']);
        Route::post('fine-penalties/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'reject']);
        Route::post('fine-penalties/{id}/remark', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'updateRemark']);
        Route::post('get-filtered-departments', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'getFilteredDepartments']);
        Route::post('get-filtered-designations', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'getFilteredDesignations']);
        Route::post('get-filtered-employees', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'getFilteredEmployees']);
        Route::apiResource('fine-penalties', \App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class);

        // Notices & My Alerts
        Route::get('notices/audience-entities', [\App\Http\Controllers\Api\V1\Admin\NoticeAdminController::class, 'getAudienceEntities']);
        Route::post('notices/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\NoticeAdminController::class, 'approve']);
        Route::post('notices/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\NoticeAdminController::class, 'reject']);
        Route::get('notices/{id}/replies', [\App\Http\Controllers\Api\V1\Admin\NoticeAdminController::class, 'getReplies']);
        Route::apiResource('notices', \App\Http\Controllers\Api\V1\Admin\NoticeAdminController::class);

        Route::get('/my-alerts', [\App\Http\Controllers\Api\V1\Employee\NoticeApiController::class, 'getMyAlerts']);
        Route::post('/my-alerts/bulk-delete', [\App\Http\Controllers\Api\V1\Employee\NoticeApiController::class, 'bulkDeleteAlerts']);
        Route::get('/my-notices', [\App\Http\Controllers\Api\V1\Employee\NoticeApiController::class, 'index']);
        Route::get('/my-notices/{id}', [\App\Http\Controllers\Api\V1\Employee\NoticeApiController::class, 'show']);
        Route::post('/my-notices/{id}/reply', [\App\Http\Controllers\Api\V1\Employee\NoticeApiController::class, 'submitReply']);

        // Letterheads & Templates
        Route::get('/letterhead-templates/schema/{category}', [\App\Http\Controllers\Api\V1\Admin\LetterheadTemplateController::class, 'getSchema']);
        Route::post('/letterhead-templates/resolve', [\App\Http\Controllers\Api\V1\Admin\LetterheadTemplateController::class, 'resolveTemplate']);
        Route::get('/letterhead-templates/entity-details', [\App\Http\Controllers\Api\V1\Admin\LetterheadTemplateController::class, 'getEntityDetails']);
        Route::apiResource('letterhead-templates', \App\Http\Controllers\Api\V1\Admin\LetterheadTemplateController::class);

        Route::prefix('letterheads')->group(function () {
            Route::get('/next-ref', [LetterheadController::class, 'getNextRefNo']);
            Route::get('/search-entities', [LetterheadController::class, 'searchEntities']);
            Route::post('/upload-image', [LetterheadController::class, 'uploadImage']);
            Route::get('/{id}/prepare-whatsapp', [LetterheadController::class, 'prepareWhatsapp']);
            Route::post('/bulk-delete', [LetterheadController::class, 'bulkDelete']);
            Route::post('/{id}/approve', [LetterheadController::class, 'approve']);
            Route::post('/{id}/reject', [LetterheadController::class, 'reject']);
            Route::post('/{id}/upload-signed', [LetterheadController::class, 'uploadSignedCopy']);
            Route::post('/send', [LetterheadController::class, 'sendToNoticeBoard']);
            Route::post('/send-email', [LetterheadController::class, 'sendEmail']);
        });
        Route::apiResource('letterheads', LetterheadController::class);

        // Greetings & Events
        Route::get('/greeting-templates', [\App\Http\Controllers\Api\V1\Admin\GreetingTemplateController::class, 'index']);
        Route::post('/greeting-templates', [\App\Http\Controllers\Api\V1\Admin\GreetingTemplateController::class, 'store']);
        Route::get('/events-dashboard', [\App\Http\Controllers\Api\V1\Admin\EventDashboardController::class, 'index']);
        Route::get('/my-greetings', [\App\Http\Controllers\Api\V1\MyGreetingController::class, 'getMyGreetings']);

        // ----------------------------------------------------------------------
        // 3.8 CRM, LEADS, TELECALLING, TASKS, SITE VISITS & VISITORS
        // ----------------------------------------------------------------------

        // Tasks & Auto Tasks
        Route::get('/tracking-modules', [TaskTrackingModuleController::class, 'index']);
        Route::get('/task-reports-data', [TaskController::class, 'progressReport']);
        Route::post('tasks/{id}/reply', [TaskController::class, 'addReply']);
        Route::post('tasks/logs/{log_id}/edit', [TaskController::class, 'editReply']);
        Route::post('tasks/logs/{log_id}/delete', [TaskController::class, 'deleteReply']);
        Route::apiResource('tasks', TaskController::class);

        Route::post('auto-task-settings/{id}/status', [\App\Http\Controllers\Api\V1\Admin\AutoTaskSettingController::class, 'updateStatus']);
        Route::apiResource('auto-task-settings', \App\Http\Controllers\Api\V1\Admin\AutoTaskSettingController::class);

        // Interested Customers / Leads
        Route::get('/interested-customers/member-template', [InterestedCustomerController::class, 'downloadMemberTemplate']);
        Route::get('/interested-customers/member-portal/leads', [InterestedCustomerController::class, 'getMemberPortalLeads']);
        Route::get('/interested-customers/member-summary/{member_id}', [InterestedCustomerController::class, 'getMemberLeadsSummary'])->where('member_id', '.*');
        Route::post('/interested-customers/report-employees', [InterestedCustomerController::class, 'getReportEmployees']);
        Route::get('/interested-customers/next-provider-id', [InterestedCustomerController::class, 'getNextProviderId']);
        Route::get('/interested-customers/import-template', [InterestedCustomerController::class, 'downloadImportTemplate']);
        Route::post('/interested-customers/generate-report', [InterestedCustomerController::class, 'generatePerformanceReport']);
        Route::post('/interested-customers/check-mobile', [InterestedCustomerController::class, 'checkMobile']);
        Route::post('/interested-customers/bulk-delete', [InterestedCustomerController::class, 'bulkDelete']);
        Route::post('interested-customers/assign-telecaller', [InterestedCustomerController::class, 'assignTelecaller']);
        Route::post('interested-customers/filter-reports', [InterestedCustomerController::class, 'filterReports']);
        Route::post('interested-customers/{id}/status', [InterestedCustomerController::class, 'updateEntryStatus']);
        Route::post('interested-customers/import', [InterestedCustomerController::class, 'import']);
        Route::apiResource('interested-customers', InterestedCustomerController::class);

        // Telecalling & Customer Calling Portal
        Route::get('/available-providers', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getAvailableProviders']);
        Route::get('/provider-stats/{provider_id}', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getProviderStats']);
        Route::get('/telecalling/allocations', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getAllocations']);
        Route::post('/telecalling/allocations/{id}/feedback', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'updateFeedback']);
        Route::get('/telecalling/allocations/print', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'printReport']);
        Route::get('/telecalling/allocations/summary', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getSummary']);
        Route::get('/telecalling/allocations/detailed-summary', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getDetailedSummary']);
        Route::get('/telecalling/allocations/summary/print', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'printSummary']);
        Route::post('/telecalling/report-breach', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'reportSecurityBreach']);
        Route::get('/telecalling/allocated-telecallers', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getAllocatedTelecallersList']);
        Route::post('/telecalling/reassign-stats', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getReassignmentStats']);
        Route::post('/telecalling/reset-reassign-data', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'resetReassignData']);
        Route::post('/telecalling/reassign-date-stats', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getReassignDateStats']);
        Route::post('/fix-allocation-blunder', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'fixBlunder']);

        Route::prefix('calling-portal')->group(function () {
            Route::get('/filter-dependencies', [\App\Http\Controllers\Api\V1\Employee\CustomerCallingController::class, 'getFilterDependencies']);
            Route::get('/assigned-queue', [\App\Http\Controllers\Api\V1\Employee\CustomerCallingController::class, 'getAssignedQueue']);
            Route::post('/submit-log', [\App\Http\Controllers\Api\V1\Employee\CustomerCallingController::class, 'submitCallLog']);
            Route::get('/supervisor-dashboard', [\App\Http\Controllers\Api\V1\Employee\CustomerCallingController::class, 'getSupervisorDashboard']);
        });

        // Site Visits
        Route::prefix('site-visits')->group(function () {
                        Route::get('/search-company', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'searchCompanyForSV']);
            Route::get('/search-department', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'searchDepartmentForSV']);
            Route::get('/search-designation', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'searchDesignationForSV']);
            Route::get('/search-project', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'searchProjectForSV']);

            Route::get('/search-branch', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'searchBranchForSV']);
            Route::get('/search-employee', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'searchEmployeeForSV']);
            Route::get('/search-phase', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'searchPhaseForSV']);
            Route::post('/fetch-scheduled-customers', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'fetchScheduledCustomers']);
            Route::post('/validate-date', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'validateVisitDate']);
            Route::post('/generate-report', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'generateReport']);
            Route::post('/calculate-stats', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'calculateStats']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'bulkDelete']);
            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'approve']);
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'reject']);
            Route::delete('/image/{id}', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'deleteImage']);
        });
        Route::apiResource('site-visits', \App\Http\Controllers\Api\V1\Admin\SiteVisitController::class);
        Route::apiResource('site-visit-settings', \App\Http\Controllers\Api\V1\Admin\SiteVisitSettingController::class);

        // Visitors
        Route::prefix('visitors')->group(function () {
            Route::get('/directory', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'directory']);
            Route::get('/export', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'export']);
            Route::get('/history', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'history']);
            Route::get('/search-host', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'searchHost']);
            Route::post('/add-general-lead', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'addGeneralLead']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'destroy']);
        });
        Route::apiResource('visitors', \App\Http\Controllers\Api\V1\Admin\VisitorController::class);

        // ----------------------------------------------------------------------
        // 3.9 PROJECTS, PHASES, PROPERTY, MAPS, BOOKINGS & SITE DEVELOPMENT
        // ----------------------------------------------------------------------

        // Projects
        Route::prefix('projects')->group(function () {
            Route::get('/get-branches/{company_id}', [\App\Http\Controllers\Api\V1\Admin\ProjectApiController::class, 'getBranchesWithHeadOffice']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\ProjectApiController::class, 'bulkDelete']);
            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\ProjectApiController::class, 'approve']);
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\ProjectApiController::class, 'reject']);
        });
        Route::get('/projects/get-by-branch/{branch_id?}', [\App\Http\Controllers\Api\V1\Admin\ProjectApiController::class, 'getProjectsByBranch']);
        Route::apiResource('projects', \App\Http\Controllers\Api\V1\Admin\ProjectApiController::class);

        // Phases
        Route::post('/phases/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PhaseApiController::class, 'bulkDelete']);
        Route::get('/phases/form-data', [\App\Http\Controllers\Api\V1\Admin\PhaseApiController::class, 'create']);
        Route::get('/phases/get-branches/{company_id}', [\App\Http\Controllers\Api\V1\Admin\PhaseApiController::class, 'getBranches']);
        Route::get('/phases/search-dynamic-list', [\App\Http\Controllers\Api\V1\Admin\PhaseApiController::class, 'searchDynamicList']);
        Route::get('/phases/get-by-project/{project_id}', [\App\Http\Controllers\Api\V1\Admin\PhaseApiController::class, 'getPhasesByProject']);
        Route::apiResource('phases', \App\Http\Controllers\Api\V1\Admin\PhaseApiController::class);

        // Property Dependencies
        Route::prefix('property-dependencies')->group(function () {
            Route::get('/types/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyDependencyApiController::class, 'getTypes']);
            Route::get('/categories/{type_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyDependencyApiController::class, 'getCategories']);
            Route::get('/areas/{category_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyDependencyApiController::class, 'getAreas']);
            Route::get('/phase-categories/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'getPhaseCategories']);
            Route::get('/charges/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'getPhaseCharges']);
            Route::get('/phase-areas/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'getPhaseAreas']);
        });

        // Map Entities
        Route::post('/map-entities/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\MapEntityApiController::class, 'bulkDelete']);
        Route::post('/map-entities/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\MapEntityApiController::class, 'approve']);
        Route::post('/map-entities/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\MapEntityApiController::class, 'reject']);
        Route::get('/map-entities/phase-data/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\MapEntityApiController::class, 'getPhaseEntities']);
        Route::apiResource('map-entities', \App\Http\Controllers\Api\V1\Admin\MapEntityApiController::class);

        // Property Masters
        Route::post('/property-types/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PropertyTypeApiController::class, 'bulkDelete']);
        Route::post('/property-types/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\PropertyTypeApiController::class, 'approve']);
        Route::post('/property-types/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\PropertyTypeApiController::class, 'reject']);
        Route::apiResource('property-types', \App\Http\Controllers\Api\V1\Admin\PropertyTypeApiController::class);

        Route::post('/property-categories/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PropertyCategoryApiController::class, 'bulkDelete']);
        Route::post('/property-categories/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\PropertyCategoryApiController::class, 'approve']);
        Route::post('/property-categories/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\PropertyCategoryApiController::class, 'reject']);
        Route::apiResource('property-categories', \App\Http\Controllers\Api\V1\Admin\PropertyCategoryApiController::class);

        Route::post('/property-sub-types/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PropertySubTypeApiController::class, 'bulkDelete']);
        Route::apiResource('property-sub-types', \App\Http\Controllers\Api\V1\Admin\PropertySubTypeApiController::class);

        Route::post('/property-areas/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PropertyAreaApiController::class, 'bulkDelete']);
        Route::post('/property-areas/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\PropertyAreaApiController::class, 'approve']);
        Route::post('/property-areas/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\PropertyAreaApiController::class, 'reject']);
        Route::apiResource('property-areas', \App\Http\Controllers\Api\V1\Admin\PropertyAreaApiController::class);

        Route::post('/property-rates/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PropertyRateApiController::class, 'bulkDelete']);
        Route::post('/property-rates/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\PropertyRateApiController::class, 'approve']);
        Route::post('/property-rates/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\PropertyRateApiController::class, 'reject']);
        Route::apiResource('property-rates', \App\Http\Controllers\Api\V1\Admin\PropertyRateApiController::class);

        Route::post('/property-emi-plans/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PropertyEmiPlanApiController::class, 'bulkDelete']);
        Route::post('/property-emi-plans/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\PropertyEmiPlanApiController::class, 'approve']);
        Route::post('/property-emi-plans/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\PropertyEmiPlanApiController::class, 'reject']);
        Route::apiResource('property-emi-plans', \App\Http\Controllers\Api\V1\Admin\PropertyEmiPlanApiController::class);

        Route::post('/property-charges/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PropertyChargeApiController::class, 'bulkDelete']);
        Route::post('/property-charges/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\PropertyChargeApiController::class, 'approve']);
        Route::post('/property-charges/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\PropertyChargeApiController::class, 'reject']);
        Route::apiResource('property-charges', \App\Http\Controllers\Api\V1\Admin\PropertyChargeApiController::class);

        // Property Units & Maps
        Route::post('/property-units/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'bulkDelete']);
        Route::post('/property-units/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'approve']);
        Route::post('/property-units/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'reject']);
        Route::get('/property-units/phase-map/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'getPhaseMapData']);
        Route::post('/property-units/save-layout-map', [\App\Http\Controllers\Api\V1\Admin\PhaseApiController::class, 'saveCanvasAsBaseMap']);
        Route::get('/master-map-print', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'masterMapPrint'])->name('master.map.print');
        Route::apiResource('property-units', \App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class);

        // Bookings
        Route::prefix('bookings')->group(function () {
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'bulkDelete']);
            Route::get('/check-declaration/{id}', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'checkCustomerDeclaration']);
            Route::get('/cadre-limits/{customerId}', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getCadreLimits']);
            Route::get('/cadre-designations', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getCadreDesignations']);
            Route::get('/customers', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getCustomers']);
            Route::get('/emi-plans/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getEmiPlans']);
            Route::post('/store', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'storeBooking']);
            Route::get('/token-details/{id}', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getTokenDetails']);
            Route::post('/convert-to-allotment', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'convertToAllotment']);
            Route::get('/members', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getActiveMembers']);
            Route::get('/sub-types/{category_id}', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getSubTypes']);
            Route::post('/calculate-multi-discount', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'calculateMultiCadreDiscount']);
            Route::post('/calculate-live-price', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'calculateLivePrice']);
            Route::post('/toggle-hold', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'toggleCartHold']);
            Route::post('/{id}/status', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'updateStatus']);
        });
        Route::get('/bookings', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'index']);
        Route::post('/bookings/{id}/cancel', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'cancelBooking']);
        Route::get('/bookings/{id}/edit-data', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'editData']);
        Route::put('/bookings/{id}', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'updateBooking']);

        // Site Development & Vehicle Trips
        Route::get('site-allocations/employees', [\App\Http\Controllers\Api\V1\Admin\SiteAllocationController::class, 'getSiteEmployees']);
        Route::post('site-allocations/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\SiteAllocationController::class, 'bulkDelete']);
        Route::apiResource('site-allocations', \App\Http\Controllers\Api\V1\Admin\SiteAllocationController::class);

        Route::get('site-entries/allowed-categories', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'getAllowedCategories']);
        Route::get('site-entries/shops', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'getShops']);
        Route::get('site-entries/history/{id}', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'getHistory']);
        Route::post('site-entries/update/{id}', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'update']);
        Route::post('site-entries/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'bulkDelete']);
        Route::get('site-entries/export', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'exportExcel'])->name('site_entries.export');
        Route::apiResource('site-entries', \App\Http\Controllers\Api\V1\Admin\SiteEntryController::class);

        Route::post('/vehicle-trips/store', [\App\Http\Controllers\Api\V1\Admin\VehicleTripController::class, 'store']);

        // ----------------------------------------------------------------------
        // 3.10 STOCK MANAGEMENT, STOCK MASTERS & DAILY STOCK ENTRY
        // ----------------------------------------------------------------------
        Route::prefix('stocks/masters')->group(function () {
            Route::get('/categories', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'indexCategories']);
            Route::post('/categories', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'storeCategory']);
            Route::put('/categories/{id}', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'updateCategory']);
            Route::post('/categories/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'bulkDeleteCategories']);
            Route::post('/categories/{id}/status', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'statusCategory']);

            Route::get('/types', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'indexTypes']);
            Route::post('/types', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'storeType']);
            Route::put('/types/{id}', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'updateType']);
            Route::post('/types/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'bulkDeleteTypes']);
            Route::post('/types/{id}/status', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'statusType']);
            Route::get('/types/{category_id}', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'getTypesByCategory']);

            Route::get('/stores', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'indexStores']);
            Route::post('/stores', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'storeStore']);
            Route::put('/stores/{id}', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'updateStore']);
            Route::post('/stores/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'bulkDeleteStores']);
            Route::post('/stores/{id}/status', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'statusStore']);

            Route::get('/brands', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'indexBrands']);
            Route::post('/brands', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'storeBrand']);
            Route::put('/brands/{id}', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'updateBrand']);
            Route::post('/brands/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'bulkDeleteBrands']);
            Route::post('/brands/{id}/status', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'statusBrand']);

            Route::get('/attributes', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'indexAttributes']);
            Route::post('/attributes', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'storeAttribute']);
            Route::put('/attributes/{id}', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'updateAttribute']);
            Route::post('/attributes/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'bulkDeleteAttributes']);
            Route::post('/attributes/{id}/status', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'statusAttribute']);

            Route::get('/dropdown-categories', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'getDropdownCategories']);
        });

        Route::prefix('stocks')->group(function () {
            Route::get('/search-companies', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'searchCompanies']);
            Route::get('/search-branches', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'searchBranches']);
            Route::get('/filters', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'getFilterOptions']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'bulkDelete']);
            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'approve']);
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'reject']);
            Route::post('/{id}/lost', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'markAsLost']);
        });
        Route::apiResource('stocks', \App\Http\Controllers\Api\V1\Admin\StockApiController::class);

        Route::prefix('entry')->group(function () {
            Route::get('/employees', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'getActiveEmployees']);
            Route::get('/stores', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'getStores']);
            Route::get('/types/{category_id}', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'getTypes']);
            Route::get('/type-dependencies/{type_id}', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'getTypeDependencies']);
            Route::post('/quick-add/store', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'quickAddStore']);
            Route::post('/quick-add/category', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'quickAddCategory']);
            Route::post('/quick-add/type', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'quickAddType']);
            Route::post('/quick-add/brand', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'quickAddBrand']);
            Route::post('/store', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'storeStockEntry']);
            Route::get('/today', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'getTodayEntries']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'bulkDelete']);
            Route::post('/{id}/status', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'updateStatus']);
            Route::put('/{id}', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'updateStockEntry']);
        });

        // ----------------------------------------------------------------------
        // 3.11 SOCIAL POSTS & BLOG APPROVALS (social_p / social_o)
        // ----------------------------------------------------------------------
        Route::prefix('social-posts')->group(function () {
            Route::get('/my-posts', [\App\Http\Controllers\Api\V1\Admin\SocialPostApiController::class, 'myPosts']);
            Route::get('/approvals', [\App\Http\Controllers\Api\V1\Admin\SocialPostApiController::class, 'approvalList']);
            Route::post('/', [\App\Http\Controllers\Api\V1\Admin\SocialPostApiController::class, 'store']);
            Route::get('/{id}', [\App\Http\Controllers\Api\V1\Admin\SocialPostApiController::class, 'show'])->whereNumber('id');
            Route::post('/{id}/update', [\App\Http\Controllers\Api\V1\Admin\SocialPostApiController::class, 'update'])->whereNumber('id');
            Route::delete('/{id}', [\App\Http\Controllers\Api\V1\Admin\SocialPostApiController::class, 'destroy'])->whereNumber('id');
            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\SocialPostApiController::class, 'approve'])->whereNumber('id');
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\SocialPostApiController::class, 'reject'])->whereNumber('id');
            Route::get('/{id}/comments', [\App\Http\Controllers\Api\V1\Admin\SocialPostApiController::class, 'comments']);
            Route::post('/{id}/comments/reply', [\App\Http\Controllers\Api\V1\Admin\SocialPostApiController::class, 'replyComments']);
        });

        Route::prefix('authorization-letters')->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\V1\Admin\AuthorizationLetterController::class, 'index']);
            Route::get('/meta', [\App\Http\Controllers\Api\V1\Admin\AuthorizationLetterController::class, 'getFormMeta']);
            Route::get('/next-series', [\App\Http\Controllers\Api\V1\Admin\AuthorizationLetterController::class, 'getNextSeries']);
            Route::get('/customers', [\App\Http\Controllers\Api\V1\Admin\AuthorizationLetterController::class, 'getCustomersByCompany']);
            Route::post('/', [\App\Http\Controllers\Api\V1\Admin\AuthorizationLetterController::class, 'store']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\AuthorizationLetterController::class, 'bulkDelete']);
            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\AuthorizationLetterController::class, 'approve'])->whereNumber('id');
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\AuthorizationLetterController::class, 'reject'])->whereNumber('id');
            Route::get('/{id}', [\App\Http\Controllers\Api\V1\Admin\AuthorizationLetterController::class, 'show'])->whereNumber('id');
            Route::put('/{id}', [\App\Http\Controllers\Api\V1\Admin\AuthorizationLetterController::class, 'update'])->whereNumber('id');
            Route::delete('/{id}', [\App\Http\Controllers\Api\V1\Admin\AuthorizationLetterController::class, 'destroy'])->whereNumber('id');
        });

        // ----------------------------------------------------------------------
        // 3.12 DYNAMIC SEO MANAGER (Global Keywords, Sitemap & Location Pages)
        // ----------------------------------------------------------------------
        Route::prefix('seo-manager')->group(function () {
            Route::get('/init', [\App\Http\Controllers\Api\V1\Admin\SeoManagerApiController::class, 'init']);
            Route::post('/settings', [\App\Http\Controllers\Api\V1\Admin\SeoManagerApiController::class, 'saveSettings']);
            Route::post('/sync-locations', [\App\Http\Controllers\Api\V1\Admin\SeoManagerApiController::class, 'syncLocations']);
            Route::post('/clear-cache', [\App\Http\Controllers\Api\V1\Admin\SeoManagerApiController::class, 'clearCache']);
            Route::post('/pages', [\App\Http\Controllers\Api\V1\Admin\SeoManagerApiController::class, 'storePage']);
            Route::put('/pages/{id}', [\App\Http\Controllers\Api\V1\Admin\SeoManagerApiController::class, 'updatePage'])->whereNumber('id');
            Route::post('/pages/{id}/toggle-status', [\App\Http\Controllers\Api\V1\Admin\SeoManagerApiController::class, 'togglePageStatus'])->whereNumber('id');
            Route::delete('/pages/{id}', [\App\Http\Controllers\Api\V1\Admin\SeoManagerApiController::class, 'destroyPage'])->whereNumber('id');
        });
    });

    //ends here

    // ==========================================================================
    // SECTION 4: UNPROTECTED V1 ROUTES (FAQ, CHATBOT, PROMOTIONS, TASK DROPDOWNS)
    // ==========================================================================
    Route::apiResource('faqs', FaqController::class);

    Route::prefix('chat')->group(function () {
        Route::post('/capture-lead', [ChatController::class, 'captureLead']);
        Route::post('/send-message', [ChatController::class, 'handleMessage']);
    });

    Route::get('/promotion-templates/get', [\App\Http\Controllers\Api\V1\Admin\PromotionTemplateController::class, 'getTemplate']);
    Route::post('/promotion-templates/save', [\App\Http\Controllers\Api\V1\Admin\PromotionTemplateController::class, 'saveTemplate']);
    Route::post('/promotions/search', [\App\Http\Controllers\Admin\PromotionController::class, 'searchStaff']);
    Route::post('/promotions/submit', [\App\Http\Controllers\Admin\PromotionController::class, 'submitPromotion']);

    Route::prefix('task-dependencies')->group(function () {
        Route::get('/companies', [\App\Http\Controllers\Api\V1\Admin\TaskDependencyController::class, 'getCompanies']);
        Route::get('/branches', [\App\Http\Controllers\Api\V1\Admin\TaskDependencyController::class, 'getBranches']);
        Route::get('/departments', [\App\Http\Controllers\Api\V1\Admin\TaskDependencyController::class, 'getDepartments']);
        Route::get('/designations', [\App\Http\Controllers\Api\V1\Admin\TaskDependencyController::class, 'getDesignations']);
        Route::get('/employees', [\App\Http\Controllers\Api\V1\Admin\TaskDependencyController::class, 'getEmployees']);
        Route::get('/members', [\App\Http\Controllers\Api\V1\Admin\TaskDependencyController::class, 'getMembers']);
    });

    Route::get('/cleanup-future-followups', function () {
        $today = now()->toDateString();

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $allocations = \App\Models\TelecallerAllocation::with(['customer', 'task'])
                ->whereDate('created_at', $today)
                ->where('call_status', 'Pending')
                ->get();

            $deletedCount = 0;

            foreach ($allocations as $alloc) {
                $customer = $alloc->customer;

                if ($customer && $customer->followup_date && \Carbon\Carbon::parse($customer->followup_date)->toDateString() > $today) {
                    if ($alloc->task && $alloc->task->target_count > 0) {
                        $alloc->task->decrement('target_count');
                    }

                    $alloc->delete();
                    $deletedCount++;
                }
            }

            \Illuminate\Support\Facades\DB::commit();

            return response()->json([
                'status'  => 'Success',
                'message' => "Total {$deletedCount} future follow-up leads aaj ki list se hata di gayi hain!"
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['status' => 'Error', 'message' => $e->getMessage()]);
        }
    });
});

// ==============================================================================
// SECTION 5: ROOT-LEVEL UTILITY & WEBHOOK ROUTES
// ==============================================================================
Route::get('/fix-21k-leads', function () {
    \Illuminate\Support\Facades\DB::beginTransaction();
    try {
        \App\Models\TelecallerAllocation::with('assignee')->chunk(500, function ($allocations) {
            foreach ($allocations as $alloc) {
                if ($alloc->assignee) {
                    $telecallerId = $alloc->assignee->member_id ?? $alloc->assignee->id;

                    \App\Models\InterestedCustomer::where('id', $alloc->customer_id)
                        ->update(['assigned_telecaller' => $telecallerId]);
                }
            }
        });
        \Illuminate\Support\Facades\DB::commit();
        return response()->json(['status' => 'Success', 'message' => 'Saari 21,000+ leads successfully telecallers ke naam par lock ho chuki hain!']);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\DB::rollBack();
        return response()->json(['status' => 'Error', 'message' => $e->getMessage()]);
    }
});

Route::get('/cleanup-bad-allocations', function () {
    $blacklistStatuses = [
        'Number Doesn\'t Exists call',
        'Number Does Not exists',
        'Site Visit Done Call',
        'Site Visit Done',
        'Booking Done',
        'Booking Confirm',
        'Lost',
        'Lost Lead',
        'Not Interested',
        'Not Interested Call',
        'Registry Completed',
        'registry Done'
    ];

    \Illuminate\Support\Facades\DB::beginTransaction();
    try {
        $allocationsToDelete = \App\Models\TelecallerAllocation::where('call_status', 'Pending')
            ->whereHas('customer', function ($query) use ($blacklistStatuses) {
                $query->whereIn('status', $blacklistStatuses);
            })->get();

        $deletedCount = 0;
        $customerIdsToUnlock = [];

        foreach ($allocationsToDelete as $alloc) {
            $customerIdsToUnlock[] = $alloc->customer_id;
            $alloc->delete();
            $deletedCount++;
        }

        if (!empty($customerIdsToUnlock)) {
            \App\Models\InterestedCustomer::whereIn('id', $customerIdsToUnlock)
                ->update(['assigned_telecaller' => null]);
        }

        \Illuminate\Support\Facades\DB::commit();

        return response()->json([
            'status'  => 'Success',
            'message' => "Total {$deletedCount} galat allocations (Lost/Not Interested) telecallers ke panel se hata di gayi hain!"
        ]);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\DB::rollBack();
        return response()->json(['status' => 'Error', 'message' => $e->getMessage()]);
    }
});

Route::get('/telecalling/today-stats', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getTodayStats']);
Route::get('/sync-legacy-allocations', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'syncLegacyData']);

// Meta WhatsApp Webhook (Public)
Route::get('/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify']);
Route::post('/whatsapp/webhook', [WhatsAppWebhookController::class, 'receive']);
