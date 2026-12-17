<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Broadcast;

// Import Controllers
use App\Http\Controllers\Api\V1\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Api\V1\Employee\AuthController as EmployeeAuthController;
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
use App\Http\Controllers\Api\V1\Admin\LedgerController;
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
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\Admin\BankDetailController;
use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Controllers\Api\V1\Admin\LedgerRegisterController;



/*
|--------------------------------------------------------------------------
| MULTI-PORTAL UNIFIED API ARCHITECTURE
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {


    // ==========================================================================
    // SECTION 1: ISOLATED AUTHENTICATION ROUTES (Portal Specific)
    // ==========================================================================
    Route::prefix('admin')->group(function () {
        Route::post('/auth/login-request', [AdminAuthController::class, 'requestLogin']);
        Route::post('/auth/verify-passkey', [AdminAuthController::class, 'verifyPasskey']);
        // 🔥 Ye dono nayi line add karni hai CEO OTP Login ke liye
        Route::post('/auth/super-admin/request-otp', [AdminAuthController::class, 'superAdminRequestOtp']);
        Route::post('/auth/super-admin/verify-otp', [AdminAuthController::class, 'superAdminVerifyOtp']);
        // 🔥 CEO & Director Unified OTP + 24-hr Passkey Login
        Route::post('/auth/board/request-otp', [\App\Http\Controllers\Api\V1\Admin\BoardAuthController::class, 'requestOtp']);
        Route::post('/auth/board/verify-login', [\App\Http\Controllers\Api\V1\Admin\BoardAuthController::class, 'verifyLogin']);


        Route::middleware(['auth:sanctum', \App\Http\Middleware\EnforceBoardCompanyScope::class])->group(function () {

            Route::get('/auth/me', [AdminAuthController::class, 'me']);
            Route::post('/auth/logout-current', [AdminAuthController::class, 'logoutCurrent']);
            Route::post('/auth/logout-all', [AdminAuthController::class, 'logoutAll']);
            Route::post('/auth/logout-device/{id}', [AdminAuthController::class, 'logoutDevice']);
            Route::get('/auth/board/passkey', [\App\Http\Controllers\Api\V1\Admin\BoardAuthController::class, 'getPasskey']);

            Route::get('/auth/sessions', [AdminAuthController::class, 'getActiveSessions']);

            Route::get('/general-leads/export', [\App\Http\Controllers\Api\V1\Admin\InterestedCustomerController::class, 'downloadExport'])->name('general_leads.export');

            // 🔥 Admin Template Editor API
            Route::get('/welcome-letter-entities', [\App\Http\Controllers\Api\V1\Admin\WelcomeLetterAdminController::class, 'getEntities']);
            Route::get('/welcome-letter-template', [\App\Http\Controllers\Api\V1\Admin\WelcomeLetterAdminController::class, 'getTemplate']);
            Route::post('/welcome-letter-template', [\App\Http\Controllers\Api\V1\Admin\WelcomeLetterAdminController::class, 'updateTemplate']);
        });
    });

    Route::prefix('employee')->group(function () {
        Route::post('/verify-id', [EmployeeAuthController::class, 'verifyId']);
        Route::post('/verify-passkey', [EmployeeAuthController::class, 'verifyPasskey']);
        Route::post('/bind-device', [EmployeeAuthController::class, 'bindDevice']);
        Route::post('/verify-otp', [EmployeeAuthController::class, 'verifyOtp']);
        Route::post('/biometric/login-options', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'loginOptions']);
        Route::post('/biometric/verify-passkey', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'verifyPasskeyBiometric']);
        Route::post('/biometric/login-verify', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'biometricLogin']);
        Route::post('/resend-otp', [\App\Http\Controllers\Api\V1\Employee\AuthController::class, 'resendOtp']);

        Route::middleware(['auth:sanctum', \App\Http\Middleware\EnforceBoardCompanyScope::class])->group(function () {

            Route::get('/auth/me', [EmployeeAuthController::class, 'me']);
            Route::post('/mark-attendance', [EmployeeAuthController::class, 'markAttendance']);
            Route::post('/mark-on-duty', [EmployeeAuthController::class, 'markOnDuty']);
            Route::post('/punch-out', [EmployeeAuthController::class, 'punchOut']);
            Route::get('/dashboard-data', [EmployeeAuthController::class, 'getDashboardData']);

            Route::prefix('biometric')->group(function () {
                Route::get('/register-options', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'registerOptions']);
                Route::post('/register', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'register']);
                Route::get('/verify-options', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'verifyOptions']);
                Route::post('/verify', [\App\Http\Controllers\Api\V1\Employee\BiometricAttendanceController::class, 'verify']);
            });

            Route::post('/logout', [EmployeeAuthController::class, 'logout']);
        });
    });
    Route::prefix('member')->group(function () {
        // Open Routes (Bina Token Ke)
        Route::post('/auth/login-request', [\App\Http\Controllers\Api\V1\Member\AuthController::class, 'requestLogin']);
        Route::post('/auth/verify-otp', [\App\Http\Controllers\Api\V1\Member\AuthController::class, 'verifyOtp']);

        // Protected Routes (Token, TimeMatrix, aur DeviceGuard ke saath)
        // Protected Routes (Token, TimeMatrix, aur DeviceGuard ke saath)
        Route::middleware(['auth:sanctum', 'time.matrix', \App\Http\Middleware\SecondaryDeviceGuard::class])->group(function () {
            Route::get('/auth/me', [\App\Http\Controllers\Api\V1\Member\AuthController::class, 'me']);

            // 👇 YEH NAYI LINE ADD KAREIN (Status check karne ke liye) 👇
            Route::get('/attendance/today-status', [\App\Http\Controllers\Api\V1\Member\AttendanceController::class, 'getTodayStatus']);
            // 👇 YEH DO LINES ADD KARNI HAIN 👇
            Route::post('/attendance/mark', [\App\Http\Controllers\Api\V1\Member\AttendanceController::class, 'markAttendance']);
            // Route::post('/attendance/ping-location', [\App\Http\Controllers\Api\V1\Member\AttendanceController::class, 'pingLocation']);

            Route::get('/attendance/monthly', [\App\Http\Controllers\Api\V1\Member\AttendanceController::class, 'getMonthlyAttendance']);

            // Logout route abhi yahan define kar dete hain future use ke liye
            Route::post('/auth/logout', function (Illuminate\Http\Request $request) {
                $request->user()->currentAccessToken()->delete();
                return response()->json(['status' => 'success', 'message' => 'Logged out successfully']);
            });
        });
    });


    // ==========================================================================
    // SECTION 2: UNIFIED DATA API (Shared Resource Routes)
    // ==========================================================================

    Route::prefix('action')->group(function () {
        Route::get('/approve/{id}', [ActionApprovalController::class, 'approve'])->name('admin.action.approve');
        Route::get('/reject/{id}', [ActionApprovalController::class, 'reject'])->name('admin.action.reject');
    });


    // 🛡️ PROTECTED CORE DATA APIs (Time Matrix applies here)
    Route::middleware(['auth:sanctum', 'time.matrix', \App\Http\Middleware\SecondaryDeviceGuard::class])->group(function () {

        Route::apiResource('tds-settings', \App\Http\Controllers\Api\V1\Admin\TdsSettingApiController::class);

        // ====================================================================
        // 🔴 ZONE 1: STRICT DEVELOPER ONLY ROUTES (God Mode Required)
        // ====================================================================
        Route::middleware(['is_developer'])->group(function () {
            // Modules & Core Actions Setup (Sirf yeh Developer ke liye rahega)
            Route::get('modules/parents', [ModuleController::class, 'getParents']);
            Route::apiResource('modules', ModuleController::class);
            Route::apiResource('system-actions', SystemActionController::class);
            // Isko show/update/destroy wale routes se upar add karein



            // Dynamic Task Tracking Setup (Developer Only)
            Route::get('/developer/tables', [TaskTrackingModuleController::class, 'getTables']);
            Route::post('/developer/columns', [TaskTrackingModuleController::class, 'getColumns']);
            Route::post('/developer/tracking-modules', [TaskTrackingModuleController::class, 'store']);

            Route::get('privileged-access/search', [\App\Http\Controllers\Api\V1\Admin\PrivilegedAccessController::class, 'searchUsers']);
            Route::get('privileged-access/modules', [\App\Http\Controllers\Api\V1\Admin\PrivilegedAccessController::class, 'getModules']); // 🔥 NAYA
            Route::get('privileged-access', [\App\Http\Controllers\Api\V1\Admin\PrivilegedAccessController::class, 'index']);
            Route::post('privileged-access', [\App\Http\Controllers\Api\V1\Admin\PrivilegedAccessController::class, 'store']);
            Route::put('privileged-access/{id}', [\App\Http\Controllers\Api\V1\Admin\PrivilegedAccessController::class, 'update']); // 🔥 NAYA
            Route::delete('privileged-access/{id}', [\App\Http\Controllers\Api\V1\Admin\PrivilegedAccessController::class, 'destroy']);
        });


        // ====================================================================
        // 🟡 ZONE 2: SHARED BUSINESS & HR ROUTES (Role Managed)
        // ====================================================================

        // UI Context & Permissions API
        Route::get('/context', function () {
            $controller = new \App\Http\Controllers\Controller();
            return response()->json($controller->getGlobalContext());
        });

        // 🟢 Member HR Attendance Matrix & Cascading Dropdowns
        Route::prefix('member-attendance-matrix-api')->group(function () {
            Route::get('/companies', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'getCompanies']);
            Route::post('/branches', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'getBranches']);
            Route::post('/departments', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'getDepartments']);
            Route::post('/designations', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'getDesignations']);
            Route::post('/members', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'getMembers']);

            // Final Matrix Data Load
            Route::post('/load-matrix', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'loadMatrix']);

            // 👇 YEH NAYI LINE ADD KAREIN 👇
            Route::post('/get-route', [\App\Http\Controllers\Api\V1\Admin\MemberAttendanceAdminController::class, 'getMemberRoute']);
        });

        // Role Manager Setup & Write Permissions
        Route::get('role-manager/users', [RolePermissionController::class, 'getUsers']);
        Route::post('role-manager/assign', [RolePermissionController::class, 'assignPowers']);
        Route::post('role-manager/clear', [RolePermissionController::class, 'clearUserPowers']);
        Route::post('role-manager/revoke-permission', [RolePermissionController::class, 'revokeSinglePermission']);
        Route::post('role-manager/revoke-module', [RolePermissionController::class, 'revokeModulePermissions']);
        Route::get('role-manager/roles-permissions', [RolePermissionController::class, 'getRolesAndPermissions']);

        // 🔥 ROLE MANAGER CASCADING DROPDOWNS API
        Route::prefix('role-manager/dropdown')->group(function () {
            Route::get('companies', [\App\Http\Controllers\Api\V1\Admin\RolePermissionController::class, 'getCompanies']);
            Route::get('branches', [\App\Http\Controllers\Api\V1\Admin\RolePermissionController::class, 'getBranches']);
            Route::get('departments', [\App\Http\Controllers\Api\V1\Admin\RolePermissionController::class, 'getDepartments']);
            Route::get('designations', [\App\Http\Controllers\Api\V1\Admin\RolePermissionController::class, 'getDesignations']);
            Route::get('targets', [\App\Http\Controllers\Api\V1\Admin\RolePermissionController::class, 'getTargetUsers']); // Employee ya Member
        });

        // --- Dynamic 3-Letter Search APIs ---
        Route::get('/companies/search-dynamic', [\App\Http\Controllers\Api\V1\Admin\CompanyApiController::class, 'searchDynamic']);
        Route::get('/branches/search-dynamic', [\App\Http\Controllers\Api\V1\Admin\BranchController::class, 'searchDynamic']);
        Route::get('/departments/search-dynamic', [\App\Http\Controllers\Api\V1\Admin\DepartmentController::class, 'searchDynamic']);
        Route::get('/designations/search-dynamic', [\App\Http\Controllers\Api\V1\Admin\DesignationController::class, 'searchDynamic']); // 🔥 NAYA

        // Naya bulk delete permanent for employees (is resource route ke sath add karein)
        Route::post('employees/bulk-delete-permanent', [\App\Http\Controllers\Api\V1\Admin\EmployeeController::class, 'bulkDeletePermanent']);


        Route::post('role-manager/grade-matrix/load', [\App\Http\Controllers\Api\V1\Admin\RolePermissionController::class, 'loadGradeMatrix']);
        Route::post('role-manager/grade-matrix/save', [\App\Http\Controllers\Api\V1\Admin\RolePermissionController::class, 'saveGradeMatrix']);
        // 🔥 DESIGNATION-BASED ACCESS CONTROL (DBAC) ROUTES
        Route::post('role-manager/designation-matrix/load', [\App\Http\Controllers\Api\V1\Admin\RolePermissionController::class, 'loadDesignationMatrix']);
        Route::post('role-manager/designation-matrix/save', [\App\Http\Controllers\Api\V1\Admin\RolePermissionController::class, 'saveDesignationMatrix']);

        // 🔥 ROLE MANAGER - EXCEPTION MATRIX ROUTES
        Route::post('role-manager/matrix/load', [\App\Http\Controllers\Api\V1\Admin\RolePermissionController::class, 'loadExceptionMatrix']);
        Route::post('role-manager/matrix/save', [\App\Http\Controllers\Api\V1\Admin\RolePermissionController::class, 'saveExceptions']);

        // Security, Device Blocks & Panel Access
        Route::get('panel-access', [AccessControlController::class, 'index']);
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

        // 🔥 NAYE ZERO-TRUST ROUTES 🔥
        Route::post('/toggle-primary-device-type', [AccessControlController::class, 'togglePrimaryDeviceType']);
        Route::post('/swap-device-role', [AccessControlController::class, 'swapDeviceRole']);
        Route::post('/regenerate-passkey', [AccessControlController::class, 'regeneratePasskey']);
        Route::post('/panel-access/bulk-delete', [AccessControlController::class, 'bulkDelete']);

        // Telecaller Access & Bulk Actions
        Route::get('telecaller-access', [TelecallerAccessController::class, 'index']);
        Route::post('telecaller-access/toggle', [TelecallerAccessController::class, 'toggleAccess']);
        Route::post('/bulk-delete', [BulkDeleteController::class, 'delete']);

        // --- Masters & Core Setup ---
        Route::apiResource('companies', CompanyApiController::class);
        Route::get('/get-active-companies', [CompanyApiController::class, 'getActiveCompanies']);

        // Departments custom actions
        Route::post('departments/bulk-delete', [DepartmentController::class, 'bulkDelete']);
        Route::post('departments/{id}/approve', [DepartmentController::class, 'approve']);
        Route::post('departments/{id}/reject', [DepartmentController::class, 'reject']);
        Route::apiResource('departments', DepartmentController::class);
        Route::get('get-active-departments', [DepartmentController::class, 'getActiveDepartments']);
        Route::get('get-departments-by-company', [DepartmentController::class, 'getDepartmentsByCompany']);
        Route::post('get-branches-by-companies', [DepartmentController::class, 'getBranchesByCompanies']);
        Route::get('departments-pending', [DepartmentController::class, 'getPendingRequests']);
        Route::post('departments/{id}/status', [DepartmentController::class, 'updateStatus']);

        Route::apiResource('designations', DesignationController::class);
        Route::get('get-designations-by-dept', [DesignationController::class, 'getDesignationsByDepartment']);

        // Custom Branch Actions
        Route::get('branches/ui-context', [BranchController::class, 'uiContext']);
        Route::post('branches/bulk-delete', [BranchController::class, 'bulkDelete']);
        Route::post('branches/{id}/approve', [BranchController::class, 'approve']);
        Route::post('branches/{id}/reject', [BranchController::class, 'reject']);
        Route::apiResource('branches', BranchController::class);


        // --- Users & Stakeholders ---
        Route::get('super-admins/next-id', [SuperAdminController::class, 'getNextId']);
        Route::post('super-admins/bulk-delete', [SuperAdminController::class, 'bulkDelete']);
        Route::patch('super-admins/{id}/status', [SuperAdminController::class, 'updateStatus']);
        Route::post('super-admins/bulk-delete-permanent', [SuperAdminController::class, 'bulkDeletePermanent']);

        Route::apiResource('super-admins', SuperAdminController::class);


        Route::get('directors/active', [DirectorController::class, 'getActiveDirectors']);
        Route::get('directors/next-id', [DirectorController::class, 'getNextId']);
        Route::post('directors/bulk-delete', [DirectorController::class, 'bulkDelete']);
        Route::post('directors/bulk-delete-permanent', [DirectorController::class, 'bulkDeletePermanent']);
        Route::patch('directors/{id}/status', [DirectorController::class, 'updateStatus']);
        Route::apiResource('directors', DirectorController::class);



        Route::post('employees/search-transfer', [EmployeeController::class, 'searchForTransfer']);
        Route::post('employees/next-id', [EmployeeController::class, 'getNextSmartId']);
        Route::get('employees-pending', [EmployeeController::class, 'getPendingRequests']);
        Route::post('employees/{id}/status', [EmployeeController::class, 'updateStatus']);
        // Naya Report Route
        Route::post('employees/report-data', [EmployeeController::class, 'getReportData']);
        Route::apiResource('employees', EmployeeController::class);

        // ✅ SAHI TARIQA (api.php mein):

        // ✅ 1. CUSTOM ROUTES HAMESHA UPAR RAHENGE
        Route::get('/customers/generate-credentials', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'generateCredentials']);
        Route::get('/customers/search-old', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'searchOldCustomer']);
        Route::post('/customers/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'bulkDelete']);
        Route::post('customers/bulk-delete-permanent', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'bulkDeletePermanent']);
        Route::get('/customers/directory', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'directory']);


        // 🔥 NAYE DECLARATION WALE ROUTES (Prefix changed to avoid 404 error)
        Route::get('/declarations/search-team-heads', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'searchTeamHeads']);
        Route::get('/declarations/get-all-designations', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'getAllDesignations']);
        Route::get('/declarations/get-downline', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'getDownlineMembers']);
        Route::post('/declarations/save-declaration', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'saveDeclarationForm']);
        // 🔥 Associate Member search (Restricted to Team Head Downline)
        Route::get('/declarations/search-associate', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'searchAssociateMembers']);

        // 🔥 Auto-fetch Upline Team Head for Member Login
        Route::get('/declarations/get-upline-team-head', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'getUplineTeamHead']);

        // 2. Base resource routes
        Route::get('/customers', [CustomerController::class, 'index']);
        Route::post('/customers', [CustomerController::class, 'store']);

        // 3. Wildcard / Dynamic ID wale routes hamesha SABSE NICHE hone chahiye
        Route::get('/customers/{id}', [CustomerController::class, 'show']);
        Route::put('/customers/{id}', [CustomerController::class, 'update']);
        Route::delete('/customers/{id}', [CustomerController::class, 'destroy']);
        Route::post('/customers/{id}/restore', [CustomerController::class, 'restore']);
        Route::post('/customers/{id}/status', [CustomerController::class, 'updateStatus']);
        Route::post('/customers/check-aadhar', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'checkAadhar']);

        Route::apiResource('customers', CustomerController::class);
        Route::get('members/next-id', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'getNextId']);
        Route::post('members/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'bulkDelete']);
        Route::post('members/bulk-delete-permanent', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'bulkDeletePermanent']);
        Route::post('members/{id}/restore', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'restore']);

        // routes/api.php में जोड़ें
        Route::get('/members/search-dynamic', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'searchDynamic']);
        Route::get('/members/check-aadhar', [MemberController::class, 'checkAadhar']);
        Route::post('members/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'approve']);
        Route::post('members/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'reject']);
        Route::post('members/{id}/status', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'updateStatus']);
        Route::post('members/{id}/exec-comm-mode', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'updateExecCommMode']);



        Route::get('members/available-designations', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'getAvailableDesignations']);
        Route::get('members/all-time-records', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'allTimeIndex']);
        Route::get('members/transferred', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'getTransferredMembers']);

        // 🔥 UNIFIED DEPENDENCY SEARCH ROUTES 🔥
        Route::get('/members/search-companies', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'searchCompanies']);
        Route::get('/members/search-branches', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'searchBranches']);
        Route::get('/members/search-departments', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'searchDepartments']);

        // 👇 YEH ROUTE MISSING THA, ISE ADD KAREIN 👇
        Route::get('/members/search-sponsor', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'searchSponsorDynamic']);

        // Auto-fill Search Routes
        Route::post('landowners/check-aadhar', [\App\Http\Controllers\Api\V1\Admin\LandownerController::class, 'checkAadhar']);
        Route::get('landowners/dropdown/companies', [\App\Http\Controllers\Api\V1\Admin\CompanyApiController::class, 'searchDynamic']);
        Route::get('landowners/dropdown/branches', [\App\Http\Controllers\Api\V1\Admin\BranchController::class, 'searchDynamic']);
        Route::get('landowners/dropdown/phases', [\App\Http\Controllers\Api\V1\Admin\AgentController::class, 'getPhasesByBranch']);
        Route::get('landowners/dropdown/agents', [\App\Http\Controllers\Api\V1\Admin\AgentController::class, 'searchDynamic']);



        Route::apiResource('members', MemberController::class);
        Route::apiResource('member-designations', MemberDesignationController::class);
        // Action Modifiers & Bulk Utilities for Agents
        Route::post('agents/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\AgentController::class, 'bulkDelete']);
        Route::post('agents/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\AgentController::class, 'approve']);
        Route::post('agents/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\AgentController::class, 'reject']);
        Route::get('/agents/search-dynamic', [\App\Http\Controllers\Api\V1\Admin\AgentController::class, 'searchDynamic']);

        Route::post('agents/check-aadhar', [AgentController::class, 'checkAadhar']);
        Route::get('agents/next-id', [AgentController::class, 'getNextId']);
        Route::get('agents/phases-by-branch', [AgentController::class, 'getPhasesByBranch']);
        Route::post('agents/bulk-delete-permanent', [AgentController::class, 'bulkDeletePermanent']);
        Route::post('agents/{id}/restore', [AgentController::class, 'restore']);
        Route::post('agents/{id}/status', [AgentController::class, 'updateStatus']);

        Route::apiResource('agents', AgentController::class);

        Route::get('landowners/next-ids', [\App\Http\Controllers\Api\V1\Admin\LandownerController::class, 'getNextIds']);
        Route::post('landowners/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\LandownerController::class, 'bulkDelete']);
        Route::post('landowners/bulk-delete-permanent', [\App\Http\Controllers\Api\V1\Admin\LandownerController::class, 'bulkDeletePermanent']);
        Route::post('landowners/{id}/restore', [\App\Http\Controllers\Api\V1\Admin\LandownerController::class, 'restore']);
        Route::post('landowners/{id}/status', [\App\Http\Controllers\Api\V1\Admin\LandownerController::class, 'updateStatus']);


        Route::apiResource('landowners', \App\Http\Controllers\Api\V1\Admin\LandownerController::class);


        Route::post('vendors/check-aadhar', [\App\Http\Controllers\Api\V1\Admin\VendorController::class, 'checkAadhar']);
        Route::get('vendors/next-id', [\App\Http\Controllers\Api\V1\Admin\VendorController::class, 'getNextVendorId']);
        Route::post('vendors/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\VendorController::class, 'bulkDelete']);
        Route::post('vendors/bulk-delete-permanent', [\App\Http\Controllers\Api\V1\Admin\VendorController::class, 'bulkDeletePermanent']);
        Route::post('vendors/{id}/restore', [\App\Http\Controllers\Api\V1\Admin\VendorController::class, 'restore']);
        Route::post('vendors/{id}/status', [\App\Http\Controllers\Api\V1\Admin\VendorController::class, 'updateStatus']);
        Route::post('vendors/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\VendorController::class, 'approve']);
        Route::post('vendors/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\VendorController::class, 'reject']);
        Route::apiResource('vendors', \App\Http\Controllers\Api\V1\Admin\VendorController::class);

        // --- Finance & Vouchers ---
        Route::apiResource('salaries', SalaryController::class);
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
        // =======================================================
        // 🔥 DEBIT VOUCHER MODULE API ROUTES
        // =======================================================

        // 1. Dynamic 3-Letter Search APIs
        Route::get('/debit_vouchers/get-loan-stats', [DebitVoucherApiController::class, 'getEmployeeLoanStats']);
        Route::get('/debit_vouchers/get-child-ledgers', [DebitVoucherApiController::class, 'getChildLedgers']);
        Route::get('/debit_vouchers/ledger-details', [DebitVoucherApiController::class, 'getLedgerDetailsByCode']);
        Route::post('/debit_vouchers/ledger-quick-update/{id}', [DebitVoucherApiController::class, 'quickUpdateLedger']);
        Route::get('/debit_vouchers/get-khesra', [\App\Http\Controllers\Api\V1\Admin\DebitVoucherApiController::class, 'getLandownerKhesra']);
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

        // 2. Action Modifiers & Utilities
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

        Route::get('/debit_vouchers/get-advance-history', [DebitVoucherApiController::class, 'getEmployeeAdvanceHistory']);

        // 3. Base API Resource (Hamesha last me rakhein)
        Route::apiResource('debit_vouchers', DebitVoucherApiController::class);


        // --- Leads & CRM ---
        Route::post('/phases/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PhaseApiController::class, 'bulkDelete']);
        Route::get('/phases/form-data', [\App\Http\Controllers\Api\V1\Admin\PhaseApiController::class, 'create']);
        Route::get('/phases/get-branches/{company_id}', [\App\Http\Controllers\Api\V1\Admin\PhaseApiController::class, 'getBranches']);
        Route::get('/phases/search-dynamic-list', [\App\Http\Controllers\Api\V1\Admin\PhaseApiController::class, 'searchDynamicList']);


        // Project select hone par Phases laane ke liye (Ye aage Property forms me kaam aayega)
        Route::get('/phases/get-by-project/{project_id}', [\App\Http\Controllers\Api\V1\Admin\PhaseApiController::class, 'getPhasesByProject']);

        Route::apiResource('phases', \App\Http\Controllers\Api\V1\Admin\PhaseApiController::class);

        Route::get('/interested-customers/member-template', [\App\Http\Controllers\Api\V1\Admin\InterestedCustomerController::class, 'downloadMemberTemplate']);

        // 🔥 MEMBER CALLING PORTAL API 🔥
        Route::get('/interested-customers/member-portal/leads', [\App\Http\Controllers\Api\V1\Admin\InterestedCustomerController::class, 'getMemberPortalLeads']);

        Route::get('/interested-customers/member-summary/{member_id}', [\App\Http\Controllers\Api\V1\Admin\InterestedCustomerController::class, 'getMemberLeadsSummary'])->where('member_id', '.*');
        Route::post('/interested-customers/report-employees', [\App\Http\Controllers\Api\V1\Admin\InterestedCustomerController::class, 'getReportEmployees']);

        Route::get('/available-providers', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getAvailableProviders']);
        Route::get('/provider-stats/{provider_id}', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getProviderStats']);
        Route::get('/interested-customers/next-provider-id', [\App\Http\Controllers\Api\V1\Admin\InterestedCustomerController::class, 'getNextProviderId']);
        // Template download route (Web session based)
        Route::get('/interested-customers/import-template', [\App\Http\Controllers\Api\V1\Admin\InterestedCustomerController::class, 'downloadImportTemplate']);
        Route::post('/interested-customers/generate-report', [\App\Http\Controllers\Api\V1\Admin\InterestedCustomerController::class, 'generatePerformanceReport']);
        Route::post('/interested-customers/check-mobile', [\App\Http\Controllers\Api\V1\Admin\InterestedCustomerController::class, 'checkMobile']);
        Route::post('/interested-customers/bulk-delete', [InterestedCustomerController::class, 'bulkDelete']);



        Route::post('interested-customers/assign-telecaller', [InterestedCustomerController::class, 'assignTelecaller']);
        Route::post('interested-customers/filter-reports', [InterestedCustomerController::class, 'filterReports']);
        Route::post('interested-customers/{id}/status', [InterestedCustomerController::class, 'updateEntryStatus']);
        Route::post('interested-customers/import', [InterestedCustomerController::class, 'import']);
        Route::apiResource('interested-customers', InterestedCustomerController::class);
        // --- Operations & Utilities ---

        // =======================================================
        // 🔥 LETTERHEAD MODULE API ROUTES 🔥
        // =======================================================
        // 🔥 Master Letterhead Templates Routes (Outside 'letterheads' prefix)
        // Master Letterhead Templates & Dynamic Schema Engine
        Route::get('/letterhead-templates/schema/{category}', [\App\Http\Controllers\Api\V1\Admin\LetterheadTemplateController::class, 'getSchema']);
        Route::post('/letterhead-templates/resolve', [\App\Http\Controllers\Api\V1\Admin\LetterheadTemplateController::class, 'resolveTemplate']);
        Route::get('/letterhead-templates/entity-details', [\App\Http\Controllers\Api\V1\Admin\LetterheadTemplateController::class, 'getEntityDetails']);
        Route::apiResource('/letterhead-templates', \App\Http\Controllers\Api\V1\Admin\LetterheadTemplateController::class);

        Route::prefix('letterheads')->group(function () {
            Route::get('/next-ref', [\App\Http\Controllers\Api\V1\Admin\LetterheadController::class, 'getNextRefNo']);
            Route::get('/search-entities', [\App\Http\Controllers\Api\V1\Admin\LetterheadController::class, 'searchEntities']);
            Route::post('/upload-image', [\App\Http\Controllers\Api\V1\Admin\LetterheadController::class, 'uploadImage']);
            Route::get('/{id}/prepare-whatsapp', [\App\Http\Controllers\Api\V1\Admin\LetterheadController::class, 'prepareWhatsapp']);

            // Action Modifiers & Bulk Utilities
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\LetterheadController::class, 'bulkDelete']);
            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\LetterheadController::class, 'approve']);
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\LetterheadController::class, 'reject']);
            // Upload Signed Copy
            Route::post('/{id}/upload-signed', [\App\Http\Controllers\Api\V1\Admin\LetterheadController::class, 'uploadSignedCopy']);

            // 🔥 NAYA: Send to Notice Board Route
            Route::post('/send', [\App\Http\Controllers\Api\V1\Admin\LetterheadController::class, 'sendToNoticeBoard']);
            // Send Letterhead via Email
            Route::post('/send-email', [\App\Http\Controllers\Api\V1\Admin\LetterheadController::class, 'sendEmail']);
        });

        Route::apiResource('letterheads', \App\Http\Controllers\Api\V1\Admin\LetterheadController::class);

        Route::get('/id-cards/staff-list', [IdCardController::class, 'getStaffList']);
        Route::post('/id-cards/save-settings', [\App\Http\Controllers\Api\V1\Admin\IdCardController::class, 'saveCardSettings']);
        Route::post('/id-cards/reset-settings', [\App\Http\Controllers\Api\V1\Admin\IdCardController::class, 'resetCardSettings']);

        Route::post('/media/upload', [MediaController::class, 'upload']);

        // 🔥 Task Management & Daily Operations 🔥
        Route::get('/tracking-modules', [TaskTrackingModuleController::class, 'index']);
        Route::apiResource('tasks', TaskController::class);
        Route::post('tasks/{id}/reply', [TaskController::class, 'addReply']);
        Route::get('/task-reports-data', [TaskController::class, 'progressReport']);

        // 👇 YAHAN PAR WO DONO ROUTES PASTE KAR DIJIYE 👇
        Route::post('tasks/logs/{log_id}/edit', [TaskController::class, 'editReply']);
        Route::post('tasks/logs/{log_id}/delete', [TaskController::class, 'deleteReply']);

        Route::apiResource('terms-conditions', \App\Http\Controllers\Api\V1\Admin\TermConditionController::class);

        Route::apiResource('rules-regulations', \App\Http\Controllers\Api\V1\Admin\RulesRegulationController::class);

        // Shared Welcome Letter
        Route::get('/welcome-letter/generate', [\App\Http\Controllers\Api\V1\Employee\WelcomeLetterApiController::class, 'getLetter']);

        // --- Notices & Communications ---
        // 🔥 NEW ROUTE: Dedicated API for Notice Target Audience Dropdown
        Route::get('notices/audience-entities', [\App\Http\Controllers\Api\V1\Admin\NoticeAdminController::class, 'getAudienceEntities']);

        Route::apiResource('notices', \App\Http\Controllers\Api\V1\Admin\NoticeAdminController::class);

        // --- Notices & Communications ---
        Route::apiResource('notices', \App\Http\Controllers\Api\V1\Admin\NoticeAdminController::class);
        // --- User Portal Notices API ---
        // --- User Portal Notices API ---
        Route::get('/my-alerts', [\App\Http\Controllers\Api\V1\Employee\NoticeApiController::class, 'getMyAlerts']);

        // 👇 YEH NAYA ROUTE ADD KAREIN 👇
        Route::post('/my-alerts/bulk-delete', [\App\Http\Controllers\Api\V1\Employee\NoticeApiController::class, 'bulkDeleteAlerts']);
        // 👆 YEH NAYA ROUTE ADD KAREIN 👆

        Route::get('/my-notices', [\App\Http\Controllers\Api\V1\Employee\NoticeApiController::class, 'index']);
        Route::get('/my-notices/{id}', [\App\Http\Controllers\Api\V1\Employee\NoticeApiController::class, 'show']);
        Route::post('/my-notices/{id}/reply', [\App\Http\Controllers\Api\V1\Employee\NoticeApiController::class, 'submitReply']);

        // 🔥 New Approve & Reject Routes 🔥
        Route::post('notices/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\NoticeAdminController::class, 'approve']);
        Route::post('notices/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\NoticeAdminController::class, 'reject']);

        Route::get('notices/{id}/replies', [\App\Http\Controllers\Api\V1\Admin\NoticeAdminController::class, 'getReplies']);

        // --- Travel Allowance (TA) API ---
        // 🔥 IS ROUTE KO SABSE UPAR RAKHEIN (Resource ya {id} wale routes se pehle)
        Route::get('travel-allowances/generate-report', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'generateReport']);

        // Iske neeche aapke purane routes aane chahiye, jaise:
        Route::get('travel-allowances/{id}', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'show']);
        // ya fir Route::apiResource('travel-allowances', ...);
        Route::get('travel-allowances/search-filters', [App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'searchFilters']);
        Route::apiResource('travel-allowances', \App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class);
        Route::post('travel-allowances/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'bulkDelete']);
        Route::post('travel-allowances/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'approve']);
        Route::post('travel-allowances/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'reject']);
        Route::post('travel-allowances/{id}/remarks', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'updateRemarks']);


        // --- Leave Applications API ---

        Route::post('filters/companies', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getFilterCompanies']);
        Route::post('filters/branches', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getFilterBranches']);
        Route::post('filters/departments', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getFilterDepartments']);
        Route::post('filters/designations', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getFilterDesignations']);
        Route::post('filters/employees', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getFilterEmployees']);

        // 🔥 Short Leave Toggle Routes
        Route::get('short-leave-status', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getShortLeaveStatus']);
        Route::post('toggle-short-leave', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'toggleShortLeaveStatus']);
        Route::get('leave-applications/dropdown/users', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getUsersByDesignation']);

        Route::post('leave-applications/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'approve']);
        Route::get('leave-applications/dropdown/apply-to', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'getApplyToOptions']);
        Route::post('leave-applications/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'reject']);
        // 🔥 NAYA ROUTE: Sirf Remark add karne ke liye (Other application type)
        Route::post('leave-applications/{id}/remark', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'addRemark']);
        Route::get('leave-applications/{id}/view', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'viewHtml']);
        Route::apiResource('leave-applications', \App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class);
        // Fine Penalty Module
        Route::apiResource('fine-penalties', \App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class);
        Route::post('fine-penalties/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'bulkDelete']);
        Route::post('fine-penalties/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'approve']);
        Route::post('fine-penalties/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'reject']);
        Route::post('fine-penalties/{id}/remark', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'updateRemark']);

        // Dependency Dropdowns
        Route::post('get-filtered-departments', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'getFilteredDepartments']);
        Route::post('get-filtered-designations', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'getFilteredDesignations']);
        Route::post('get-filtered-employees', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'getFilteredEmployees']);
        Route::get('/notifications/unread', [NotificationController::class, 'getUnread']);
        Route::post('/notifications/mark-read', [NotificationController::class, 'markAsRead']);

        // 🔥 NAYA: Attendance Matrix Routes Yahan Add Karein 🔥
        Route::post('attendance-matrix', [\App\Http\Controllers\Api\V1\Admin\AttendanceAdminController::class, 'getFilteredAttendance']);
        Route::post('attendance-correction', [\App\Http\Controllers\Api\V1\Admin\AttendanceAdminController::class, 'saveCorrection']);

        // Yeh line add karni hai 👇
        Route::post('attendance-verify-punch', [\App\Http\Controllers\Api\V1\Admin\AttendanceAdminController::class, 'verifyPendingPunch']);

        Route::post('/attendance-time-windows/early-off', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'declareEarlyOff']);

        Route::get('attendance-time-windows/dropdown', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'getDropdownData']);
        Route::post('attendance-time-windows/store', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'store']);
        Route::post('attendance-time-windows/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'bulkDelete']); // 🔥 NAYA BULK DELETE ROUTE
        Route::get('attendance-time-windows', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'index']);
        Route::put('attendance-time-windows/{id}', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'update']);
        Route::delete('attendance-time-windows/{id}', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'destroy']);

        // Auto Task Settings API
        Route::post('auto-task-settings/{id}/status', [\App\Http\Controllers\Api\V1\Admin\AutoTaskSettingController::class, 'updateStatus']);
        Route::apiResource('auto-task-settings', \App\Http\Controllers\Api\V1\Admin\AutoTaskSettingController::class);

        // Telecaller Calling Panel APIs
        Route::get('/telecalling/allocations', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getAllocations']);
        Route::post('/telecalling/allocations/{id}/feedback', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'updateFeedback']);
        // ==========================================
        // 4. PRINT REPORT FUNCTION
        // ==========================================
        Route::get('/telecalling/allocations/print', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'printReport']);
        // 🔥 YAHAN APNA NAYA SECURITY BREACH ROUTE DALEIN 🔥
        Route::post('/telecalling/report-breach', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'reportSecurityBreach']);

        // ⬇️ YAHAN YE DO LINES ADD KARO ⬇️
        Route::get('/telecalling/allocated-telecallers', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getAllocatedTelecallersList']);
        Route::post('/telecalling/reassign-stats', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getReassignmentStats']);
        Route::post('/telecalling/reset-reassign-data', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'resetReassignData']);

        // ⬇️ YEH NAYI LINE ADD KAREIN ⬇️
        Route::post('/telecalling/reassign-date-stats', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getReassignDateStats']);

        // API Routes for Time Window
        Route::get('attendance-time-windows/dropdown', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'getDropdownData']);
        Route::post('attendance-time-windows/store', [\App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'store']);
        // Route API ke andar
        Route::get('/bank-details/ceo-banks', [\App\Http\Controllers\Api\V1\Admin\BankDetailController::class, 'getCeoBanks']);
        Route::get('/bank-details/daily', [BankDetailController::class, 'getDailyData']);
        Route::get('/bank-details/directory', [BankDetailController::class, 'getDirectoryData']);
        Route::post('/bank-details/{id}/status', [BankDetailController::class, 'updateStatus']);
        Route::get('/bank-details/search-holder', [BankDetailController::class, 'searchAccountHolder']);

        Route::apiResource('bank-details', BankDetailController::class);

        // ====================================================================
        // 🔥 Site Development & Daily Entries API
        // ====================================================================

        // --- Site Allocations (Admin Setup) ---
        Route::get('site-allocations/employees', [\App\Http\Controllers\Api\V1\Admin\SiteAllocationController::class, 'getSiteEmployees']);
        Route::apiResource('site-allocations', \App\Http\Controllers\Api\V1\Admin\SiteAllocationController::class);
        Route::post('site-allocations/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\SiteAllocationController::class, 'bulkDelete']);

        // --- Site Daily Entries (Employee Panel) ---
        Route::get('site-entries/allowed-categories', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'getAllowedCategories']);
        Route::get('site-entries/shops', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'getShops']); // Shop Autofill
        Route::get('site-entries/history/{id}', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'getHistory']); // Edit History
        Route::post('site-entries/update/{id}', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'update']); // Edit Entry with Files
        Route::post('site-entries/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'bulkDelete']);

        Route::get('site-entries/export', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'exportExcel'])->name('site_entries.export');

        // Resource route sabse last me rakhte hain taki custom routes conflict na karein
        Route::apiResource('site-entries', \App\Http\Controllers\Api\V1\Admin\SiteEntryController::class);
        Route::get('site-entries/{id}', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'show']);

        Route::post('/vehicle-trips/store', [\App\Http\Controllers\Api\V1\Admin\VehicleTripController::class, 'store']);

        // Member Print & Export Routes
        Route::get('members/export-excel', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'exportExcel']);
        Route::get('members/print', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'printMembers']);


        // Member Device Tracking (Strict Security)
        Route::get('member-devices', [\App\Http\Controllers\Api\V1\Admin\MemberDeviceController::class, 'index']);
        Route::post('member-devices/{id}/status', [\App\Http\Controllers\Api\V1\Admin\MemberDeviceController::class, 'updateStatus']);
        Route::post('member-devices/{id}/swap', [\App\Http\Controllers\Api\V1\Admin\MemberDeviceController::class, 'swapType']);
        Route::get('member-devices/{id}/logs', [\App\Http\Controllers\Api\V1\Admin\MemberDeviceController::class, 'getLogs']);
        Route::post('/profile/update', [\App\Http\Controllers\Api\V1\ProfileController::class, 'updateProfile']);



        // Existing route ke theek neeche add karein
        Route::get('/telecalling/allocations/summary', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getSummary']);

        // 🔥 NAYA ROUTE: Detailed Summary + Interested Leads ke liye
        Route::get('/telecalling/allocations/detailed-summary', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getDetailedSummary']);

        Route::get('/telecalling/allocations/summary/print', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'printSummary']);

        // --- Temp Receipts ---
        Route::get('/receipts/get-customers', [\App\Http\Controllers\Api\V1\Admin\TempReceiptApiController::class, 'getCustomersData']); // 🔥 NAYA ROUTE
        Route::get('/receipts/get-employees', [\App\Http\Controllers\Api\V1\Admin\TempReceiptApiController::class, 'getEmployeesData']); // 🔥 NAYA ROUTE

        Route::get('/receipts/form-data', [\App\Http\Controllers\Api\V1\Admin\TempReceiptApiController::class, 'getFormData']);
        Route::get('/receipts/get-branches/{company_id}', [\App\Http\Controllers\Api\V1\Admin\TempReceiptApiController::class, 'getBranches']);
        Route::apiResource('receipts', \App\Http\Controllers\Api\V1\Admin\TempReceiptApiController::class);



        // Greeting Templates Setup
        Route::get('/greeting-templates', [\App\Http\Controllers\Api\V1\Admin\GreetingTemplateController::class, 'index']);
        Route::post('/greeting-templates', [\App\Http\Controllers\Api\V1\Admin\GreetingTemplateController::class, 'store']);

        Route::get('/events-dashboard', [\App\Http\Controllers\Api\V1\Admin\EventDashboardController::class, 'index']);

        Route::get('/my-greetings', [\App\Http\Controllers\Api\V1\MyGreetingController::class, 'getMyGreetings']);

        Route::post('salaries/toggle-checked/{id}', [App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'toggleCheckedStatus']);
        Route::post('salaries/attendance-dates', [\App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'getAttendanceDatesDetail']);
        Route::post('salaries/financial-details', [\App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'getFinancialDetails']);
        Route::post('salaries/toggle-single-status', [\App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'toggleSingleSalaryStatus']);
        Route::post('salaries/calculate', [\App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'calculateData']);
        Route::post('salaries/store', [\App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'store']);
        Route::post('salaries/preview-branch', [App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'previewBranchSalaries']);
        Route::post('salaries/bulk-store', [App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'bulkStore']);
        // 🔥 NAYE CONFLICT-FREE ROUTES 🔥
        Route::get('saved-salaries/fetch/{id}', [App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'showSavedSalary']);
        Route::put('saved-salaries/update/{id}', [App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'updateSavedSalary']);
        Route::get('salaries', [\App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'index']);

        // 👇 YEH DONO NAYE ROUTES YAHAN ADD KAREIN 👇
        Route::post('salaries/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'bulkDelete']);
        Route::delete('salaries/{id}', [\App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'destroy']);

        // Downline Tree API Route
        Route::get('members/downline/tree', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'getDownline']);



        // =======================================================
        // 🔥 EMPLOYEE INCENTIVES MODULE API ROUTES 🔥
        // =======================================================

        // 1. Dynamic 3-Letter Cascading Search APIs
        Route::get('/incentives/search-companies', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'searchCompanies']);
        Route::get('/incentives/search-branches', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'searchBranches']);
        Route::get('/incentives/search-departments', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'searchDepartments']);
        Route::get('/incentives/search-designations', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'searchDesignations']);
        Route::get('/incentives/search-employees', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'searchEmployees']);

        // 2. Incentive Types (Nested Modal ke liye)
        Route::get('/incentive-types/active', [\App\Http\Controllers\Api\V1\Admin\IncentiveTypeApiController::class, 'getActive']);
        Route::post('/incentive-types/store', [\App\Http\Controllers\Api\V1\Admin\IncentiveTypeApiController::class, 'store']);

        // 3. Action Modifiers & Bulk Utilities
        Route::post('/incentives/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'bulkDeletePermanent']);
        Route::post('/incentives/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'approve']);
        Route::post('/incentives/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'reject']);

        // 4. Base API Resource (Ise hamesha last me rakhein taaki conflicts na ho)
        Route::apiResource('incentives', \App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class);


        // =======================================================
        // 🔥 SITE VISIT MODULE API ROUTES 🔥
        // =======================================================

        // 1. Custom Routes HAMESHA Upar Rahenge
        Route::prefix('site-visits')->group(function () {
            Route::get('/search-branch', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'searchBranchForSV']);
            Route::get('/search-employee', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'searchEmployeeForSV']);
            Route::get('/search-phase', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'searchPhaseForSV']);

            // Stats & Scheduled Customers
            Route::post('/fetch-scheduled-customers', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'fetchScheduledCustomers']);
            // 🟢 NAYA ROUTE: Date Validation ke liye
            Route::post('/validate-date', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'validateVisitDate']);
            // 🟢 NAYA ROUTE: Report Generate Karne ke liye
            Route::post('/generate-report', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'generateReport']);
            Route::post('/calculate-stats', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'calculateStats']);

            // 🟢 Action Modifiers & Bulk Utilities (Must be before apiResource)
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'bulkDelete']);

            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'approve']);
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'reject']);
            Route::delete('/image/{id}', [\App\Http\Controllers\Api\V1\Admin\SiteVisitController::class, 'deleteImage']);
        });

        // 2. Base API Resources HAMESHA Custom Routes ke Niche Rahenge
        Route::apiResource('site-visits', \App\Http\Controllers\Api\V1\Admin\SiteVisitController::class);
        Route::apiResource('site-visit-settings', \App\Http\Controllers\Api\V1\Admin\SiteVisitSettingController::class);

        Route::post('/fix-allocation-blunder', [\App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'fixBlunder']);



        // =======================================================
        // 🔥 VISITOR MANAGEMENT API ROUTES 🔥
        // =======================================================

        Route::prefix('visitors')->group(function () {
            Route::get('/directory', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'directory']);
            Route::get('/export', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'export']);
            Route::get('/history', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'history']);
            Route::get('/search-host', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'searchHost']); // 🔥 NAYA ROUTE
            Route::post('/add-general-lead', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'addGeneralLead']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'destroy']);
        });

        Route::apiResource('visitors', \App\Http\Controllers\Api\V1\Admin\VisitorController::class);


        // =======================================================
        // 🔥 PROPERTY MODULE API ROUTES (Cascading & Shared) 🔥
        // =======================================================

        Route::prefix('property-dependencies')->group(function () {
            Route::get('/types/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyDependencyApiController::class, 'getTypes']);
            Route::get('/categories/{type_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyDependencyApiController::class, 'getCategories']);
            Route::get('/areas/{category_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyDependencyApiController::class, 'getAreas']);

            // 👇 BSS YEH 1 LINE ADD KARNI HAI YAHAN 👇
            Route::get('/phase-categories/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'getPhaseCategories']);
        });

        // =======================================================
        // 🔥 MAP ENTITIES API ROUTES 🔥
        // =======================================================
        Route::post('/map-entities/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\MapEntityApiController::class, 'bulkDelete']);
        Route::post('/map-entities/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\MapEntityApiController::class, 'approve']);
        Route::post('/map-entities/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\MapEntityApiController::class, 'reject']);
        Route::get('/map-entities/phase-data/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\MapEntityApiController::class, 'getPhaseEntities']);
        Route::apiResource('map-entities', \App\Http\Controllers\Api\V1\Admin\MapEntityApiController::class);


        // Property Type Modifiers & Bulk Actions
        Route::post('/property-types/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PropertyTypeApiController::class, 'bulkDelete']);
        Route::post('/property-types/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\PropertyTypeApiController::class, 'approve']);
        Route::post('/property-types/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\PropertyTypeApiController::class, 'reject']);

        // Base Resource API (Keep at the bottom of the block)[cite: 5]
        Route::apiResource('property-types', \App\Http\Controllers\Api\V1\Admin\PropertyTypeApiController::class);


        Route::post('/property-categories/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PropertyCategoryApiController::class, 'bulkDelete']);
        Route::post('/property-categories/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\PropertyCategoryApiController::class, 'approve']);
        Route::post('/property-categories/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\PropertyCategoryApiController::class, 'reject']);
        Route::apiResource('property-categories', \App\Http\Controllers\Api\V1\Admin\PropertyCategoryApiController::class);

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
        Route::post('/property-sub-types/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PropertySubTypeApiController::class, 'bulkDelete']);
        Route::apiResource('property-sub-types', \App\Http\Controllers\Api\V1\Admin\PropertySubTypeApiController::class);


        Route::get('/property-dependencies/charges/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'getPhaseCharges']);
        Route::post('/property-units/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'bulkDelete']);
        Route::post('/property-units/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'approve']);
        Route::post('/property-units/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'reject']);
        Route::apiResource('property-units', \App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class);

        Route::get('/property-units/phase-map/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'getPhaseMapData']);

        Route::get('/property-dependencies/phase-areas/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'getPhaseAreas']);

        Route::post('/property-units/save-layout-map', [\App\Http\Controllers\Api\V1\Admin\PhaseApiController::class, 'saveCanvasAsBaseMap']);

        // =======================================================
        // 🔥 STOCK MANAGEMENT API ROUTES 🔥
        // =======================================================

        Route::prefix('stocks')->group(function () {

            // ⚠️ SARE CUSTOM ROUTES apiResource SE UPAR RAHENGE
            Route::get('/search-companies', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'searchCompanies']);
            Route::get('/search-branches', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'searchBranches']);
            Route::get('/filters', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'getFilterOptions']); // 🔥 Ye yahan hona chahiye

            // Action Modifiers
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'bulkDelete']);
            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'approve']);
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'reject']);
            Route::post('/{id}/lost', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'markAsLost']);
        });

        // ⚠️ RESOURCE ROUTE HAMESHA SABSE LAST MEIN!
        Route::apiResource('stocks', \App\Http\Controllers\Api\V1\Admin\StockApiController::class);

        Route::prefix('stocks/masters')->group(function () {
            // Categories
            Route::get('/categories', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'indexCategories']);
            Route::post('/categories', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'storeCategory']);
            Route::put('/categories/{id}', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'updateCategory']);
            Route::post('/categories/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'bulkDeleteCategories']);
            Route::post('/categories/{id}/status', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'statusCategory']);

            // Types
            Route::get('/types', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'indexTypes']);
            Route::post('/types', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'storeType']);
            Route::put('/types/{id}', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'updateType']);
            Route::post('/types/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'bulkDeleteTypes']);
            Route::post('/types/{id}/status', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'statusType']);
            // Item Types based on category (For cascading dropdown)
            Route::get('/types/{category_id}', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'getTypesByCategory']);

            // Purchase Stores
            Route::get('/stores', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'indexStores']);
            Route::post('/stores', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'storeStore']);
            Route::put('/stores/{id}', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'updateStore']);
            Route::post('/stores/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'bulkDeleteStores']);
            Route::post('/stores/{id}/status', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'statusStore']);

            // Brands
            Route::get('/brands', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'indexBrands']);
            Route::post('/brands', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'storeBrand']);
            Route::put('/brands/{id}', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'updateBrand']);
            Route::post('/brands/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'bulkDeleteBrands']);
            Route::post('/brands/{id}/status', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'statusBrand']);

            // Specifications (Attributes)
            Route::get('/attributes', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'indexAttributes']);
            Route::post('/attributes', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'storeAttribute']);
            Route::put('/attributes/{id}', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'updateAttribute']);
            Route::post('/attributes/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'bulkDeleteAttributes']);
            Route::post('/attributes/{id}/status', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'statusAttribute']);

            // Public API for dropdowns (Filtered active only)
            Route::get('/dropdown-categories', [\App\Http\Controllers\Api\V1\Admin\StockMasterController::class, 'getDropdownCategories']);
        });

        // ==========================================
        // DAILY STOCK ENTRY ROUTES
        // ==========================================
        // ==========================================
        // DAILY STOCK ENTRY ROUTES
        // ==========================================
        Route::prefix('entry')->group(function () {
            Route::get('/employees', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'getActiveEmployees']);

            // 🟢 Naye Cascading Dropdown APIs
            Route::get('/stores', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'getStores']);
            Route::get('/types/{category_id}', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'getTypes']);
            Route::get('/type-dependencies/{type_id}', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'getTypeDependencies']);

            // 🟢 "Add on the fly" Quick Add APIs
            Route::post('/quick-add/store', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'quickAddStore']);
            Route::post('/quick-add/category', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'quickAddCategory']);
            Route::post('/quick-add/type', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'quickAddType']);
            Route::post('/quick-add/brand', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'quickAddBrand']);

            // CRUD & DataTables
            Route::post('/store', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'storeStockEntry']);
            Route::put('/{id}', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'updateStockEntry']);
            Route::get('/today', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'getTodayEntries']);
            Route::post('/{id}/status', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'updateStatus']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\StockEntryApiController::class, 'bulkDelete']);
        });



        // ==========================================
        // 🔐 HIERARCHICAL SIGNATORY MASTER APIS
        // ==========================================
        // Dropdowns ke liye filtering APIs
        // 🔐 HIERARCHICAL SIGNATORY MASTER APIS (Inhe yahan andar rakhna hai)
        Route::post('/signatory-master/hierarchies/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'bulkDeleteHierarchies']);
        Route::get('/signatory-master/get-branches', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'getBranches']);
        Route::get('/signatory-master/get-departments', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'getDepartments']);
        Route::get('/signatory-master/get-persons', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'getPersons']);
        Route::get('/signatory-master/hierarchies', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'getHierarchies']);
        Route::post('/signatory-master/hierarchies', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'saveHierarchy']);
        Route::delete('/signatory-master/hierarchies/{id}', [\App\Http\Controllers\Api\V1\Admin\SignatoryMasterApiController::class, 'deleteHierarchy']);


        // =======================================================
        // 🔥 BOOKING & COMMISSION MODULE API ROUTES 🔥
        // =======================================================
        Route::prefix('bookings')->group(function () {
            Route::post('/{id}/status', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'updateStatus']);
            Route::get('/check-declaration/{id}', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'checkCustomerDeclaration']);
            Route::get('/cadre-limits/{customerId}', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getCadreLimits']);
            Route::get('/cadre-designations', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getCadreDesignations']);
            Route::get('/customers', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getCustomers']);
            Route::get('/emi-plans/{phase_id}', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getEmiPlans']);
            Route::post('/store', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'storeBooking']);
            // 🔥 NAYI LINE: Token Data Fetch API 🔥
            Route::get('/token-details/{id}', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getTokenDetails']);
            // 🔥 YEH NAYI LINE ADD KAREIN: Token ko Allotment me convert karne ke liye 🔥
            Route::post('/convert-to-allotment', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'convertToAllotment']);



            // 🔥 Naye Multi-Feature Routes 🔥
            Route::get('/members', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getActiveMembers']);
            Route::get('/sub-types/{category_id}', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'getSubTypes']);
            Route::post('/calculate-multi-discount', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'calculateMultiCadreDiscount']);
            Route::post('/calculate-live-price', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'calculateLivePrice']);
            Route::post('/toggle-hold', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'toggleCartHold']);
        });

        Route::get('/bookings', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'index']);
        Route::post('/bookings/{id}/cancel', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'cancelBooking']);
        // Jo edit aur update wale routes the wo group ke bahar hain (Upar wala group unse pehle hona zaroori hai)
        Route::get('/bookings/{id}/edit-data', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'editData']);

        // Isko hamesha dynamic route se UPAR rakhein:
        Route::post('bookings/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'bulkDelete']);



        Route::put('/bookings/{id}', [\App\Http\Controllers\Api\V1\Admin\BookingApiController::class, 'updateBooking']);

        Route::prefix('payments')->group(function () {
            // 🔥 FIX: '/payments' hata kar sirf '/check-unique' karein 🔥
            Route::get('/check-unique', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'checkUniqueField']);
            Route::get('/active-global-offers', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getActiveGlobalOffers']);
            Route::get('/', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'index']);
            Route::get('/pending-customers', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getPendingCustomers']);
            Route::get('/get-signatory', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getSignatoryForEmployee']);
            Route::post('/send-cash-otp', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'sendCashOtp']);
            Route::post('/verify-cash-otp', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'verifyCashOtp']);
            Route::get('/form-dependencies', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getFormDependencies']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'bulkDelete']);
            Route::get('/booking-details/{booking_id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getBookingDetails']);
            Route::post('/store', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'store']);
            Route::get('/passbook-data/{passbook_no}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'getPassbookData']);
            Route::post('/cancel/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'cancelReceipt']);
            Route::post('/restore/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'restore']);
            Route::put('/update/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'updateReceipt']);
            Route::post('/approve/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'approve']);
            Route::post('/reject/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'reject']);
            Route::post('/bulk-force-delete', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'bulkForceDelete']);

            // 🔥 Wildcard {id} hamesha sabse neeche + whereNumber 🔥
            Route::get('/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'show'])->whereNumber('id');
        });

        Route::prefix('executive-commission-sheet')->group(function () {
            Route::get('/init-context', [\App\Http\Controllers\Api\V1\Admin\ExecutiveCommissionSheetController::class, 'getInitContext']);
            Route::get('/members', [\App\Http\Controllers\Api\V1\Admin\ExecutiveCommissionSheetController::class, 'getMembers']);
            Route::get('/generate', [\App\Http\Controllers\Api\V1\Admin\ExecutiveCommissionSheetController::class, 'generate']);
            Route::get('/member-dvs', [\App\Http\Controllers\Api\V1\Admin\ExecutiveCommissionSheetController::class, 'getMemberDebitVouchers']);
            Route::get('/receipt-preview/{id}', [\App\Http\Controllers\Api\V1\Admin\ExecutiveCommissionSheetController::class, 'getReceiptPrintHtml']);
        });





        Route::prefix('financial-rules')->group(function () {
            Route::get('/offers', [\App\Http\Controllers\Api\V1\Admin\FinancialRuleApiController::class, 'getOffers']);
            Route::post('/offers', [\App\Http\Controllers\Api\V1\Admin\FinancialRuleApiController::class, 'storeOffer']);
            Route::delete('/offers/{id}', [\App\Http\Controllers\Api\V1\Admin\FinancialRuleApiController::class, 'deleteOffer']);

            Route::get('/penalties', [\App\Http\Controllers\Api\V1\Admin\FinancialRuleApiController::class, 'getPenalties']);
            Route::post('/penalties', [\App\Http\Controllers\Api\V1\Admin\FinancialRuleApiController::class, 'storePenalty']);
            Route::delete('/penalties/{id}', [\App\Http\Controllers\Api\V1\Admin\FinancialRuleApiController::class, 'deletePenalty']);
        });


        Route::prefix('projects')->group(function () {
            Route::get('/get-branches/{company_id}', [\App\Http\Controllers\Api\V1\Admin\ProjectApiController::class, 'getBranchesWithHeadOffice']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\ProjectApiController::class, 'bulkDelete']);
            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\ProjectApiController::class, 'approve']);
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\ProjectApiController::class, 'reject']);
        });
        // Branch select hone par Projects laane ke liye
        Route::get('/projects/get-by-branch/{branch_id?}', [\App\Http\Controllers\Api\V1\Admin\ProjectApiController::class, 'getProjectsByBranch']);
        Route::apiResource('projects', \App\Http\Controllers\Api\V1\Admin\ProjectApiController::class);

        // Admin Route (Inside Admin Middleware)
        Route::post('/attendance-time-windows/cancel-early-off', [App\Http\Controllers\Api\V1\Admin\AttendanceTimeWindowController::class, 'cancelEarlyOff']);

        // Employee Route (Inside Employee Middleware)
        Route::get('/employee/check-early-off-status', [App\Http\Controllers\Api\V1\Employee\AuthController::class, 'checkEarlyOffStatus']);
        Route::post('filters/leave-report', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'generateReport']);

        // =======================================================
        // 🔥 CUSTOMER CALLING PORTAL APIs (Shared for Admin/Employee) 🔥
        // =======================================================
        Route::prefix('calling-portal')->group(function () {
            // Naye Filter aur Queue wale routes
            Route::get('/filter-dependencies', [\App\Http\Controllers\Api\V1\Employee\CustomerCallingController::class, 'getFilterDependencies']);
            Route::get('/assigned-queue', [\App\Http\Controllers\Api\V1\Employee\CustomerCallingController::class, 'getAssignedQueue']);


            // Call save karne wala route (jo pehle banaya tha)
            Route::post('/submit-log', [\App\Http\Controllers\Api\V1\Employee\CustomerCallingController::class, 'submitCallLog']);
        });


        Route::get('/calling-portal/supervisor-dashboard', [\App\Http\Controllers\Api\V1\Employee\CustomerCallingController::class, 'getSupervisorDashboard']);


        // Aadhaar Check & Autofill Route
        Route::post('v1/employees/check-aadhar', [EmployeeController::class, 'checkAadhar']);
        Route::post('/employees/check-aadhar', [EmployeeController::class, 'checkAadhar']);

        Route::get('/members/check-aadhar', [MemberController::class, 'checkAadhar']);

        Route::get('garbage-settings', [\App\Http\Controllers\Api\V1\Admin\GarbageSettingController::class, 'index']);
        Route::post('garbage-settings/update', [\App\Http\Controllers\Api\V1\Admin\GarbageSettingController::class, 'update']);

        Route::get('/master-map-print', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'masterMapPrint'])->name('master.map.print');

        // Employee NOC Routes (API)
        Route::get('/employee-nocs-get-employees', [\App\Http\Controllers\Api\V1\Admin\EmployeeNocController::class, 'getEmployeesByFilter']);

        Route::post('/employee-nocs/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\EmployeeNocController::class, 'bulkDelete']); // Agar bulk delete feature chahiye
        Route::post('/employee-nocs/{id}/status', [\App\Http\Controllers\Api\V1\Admin\EmployeeNocController::class, 'updateStatus']);
        Route::apiResource('employee-nocs', \App\Http\Controllers\Api\V1\Admin\EmployeeNocController::class);


        // =======================================================
        // 🔥 DECLARATION FORM MODULE API ROUTES 🔥
        // =======================================================
        Route::prefix('declaration-forms')->group(function () {
            Route::get('/directory', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'directory']);
            Route::get('/customers', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'getCustomers']);
            Route::get('/customer-passbook/{customerId}', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'getCustomerPassbook']);
            Route::get('/managing-directors', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'getManagingDirectors']);
            Route::post('/bulk-delete', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'bulkDelete']);
            Route::post('/force-bulk-delete', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'forceBulkDelete']);
            Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'approve']);
            Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'reject']);
        });
        Route::apiResource('declaration-forms', \App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class);


        // =======================================================
        // 🔥 ASSOCIATE MEMBER COMMISSION SHEET API ROUTES 🔥
        // =======================================================
        Route::prefix('commission-sheet')->group(function () {
            Route::get('/init-context', [\App\Http\Controllers\Api\V1\Admin\CommissionSheetController::class, 'getInitContext']);
            Route::get('/members', [\App\Http\Controllers\Api\V1\Admin\CommissionSheetController::class, 'getMembers']);
            Route::get('/generate', [\App\Http\Controllers\Api\V1\Admin\CommissionSheetController::class, 'generate']);
            Route::get('/passbook-receipts', [\App\Http\Controllers\Api\V1\Admin\CommissionSheetController::class, 'getPassbookReceipts']);
            Route::get('/member-dvs', [\App\Http\Controllers\Api\V1\Admin\CommissionSheetController::class, 'getMemberDebitVouchers']);
        });




        Route::prefix('ledger-register')->group(function () {
            Route::get('/init-context', [LedgerRegisterController::class, 'getInitContext']);
            Route::get('/head-of-accounts', [LedgerRegisterController::class, 'getHeadOfAccounts']);
            Route::get('/child-ledgers', [LedgerRegisterController::class, 'getChildLedgers']);
            Route::get('/persons', [LedgerRegisterController::class, 'getPersons']);
            Route::get('/generate', [LedgerRegisterController::class, 'generate']);
        });

        // =======================================================
        // CUSTOMER AGREEMENTS MODULE API ROUTES
        // =======================================================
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

        // =======================================================
        // CUSTOMER ALLOTMENTS MODULE API ROUTES
        // =======================================================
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

        // =======================================================
        // CUSTOMER PAYMENTS LEDGER MODULE (cust_pay) API ROUTES
        // =======================================================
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
    });



    //ends here









    // FAQ Admin Routes 
    Route::apiResource('faqs', FaqController::class);

    // Neha AI Chatbot Routes
    Route::prefix('chat')->group(function () {
        Route::post('/capture-lead', [ChatController::class, 'captureLead']);
        Route::post('/send-message', [ChatController::class, 'handleMessage']);
    });


    // Promotion Templates API
    Route::get('/promotion-templates/get', [\App\Http\Controllers\Api\V1\Admin\PromotionTemplateController::class, 'getTemplate']);
    Route::post('/promotion-templates/save', [\App\Http\Controllers\Api\V1\Admin\PromotionTemplateController::class, 'saveTemplate']);

    // Promotion Smart Search API
    Route::post('/promotions/search', [\App\Http\Controllers\Admin\PromotionController::class, 'searchStaff']);

    // Promotion Core Submit API
    Route::post('/promotions/submit', [\App\Http\Controllers\Admin\PromotionController::class, 'submitPromotion']);




    // 🔥 ISOLATED ROUTES FOR TASK CASCADING DROPDOWNS (Prevents breaking other pages) 🔥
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
            // Aaj ke sabhi pending allocations uthao
            $allocations = \App\Models\TelecallerAllocation::with(['customer', 'task'])
                ->whereDate('created_at', $today)
                ->where('call_status', 'Pending')
                ->get();

            $deletedCount = 0;

            foreach ($allocations as $alloc) {
                $customer = $alloc->customer;

                // Agar customer exist karta hai aur uska followup date future (kal ya uske baad) ka hai
                if ($customer && $customer->followup_date && \Carbon\Carbon::parse($customer->followup_date)->toDateString() > $today) {

                    // Task ka target count 1 se kam kar do taaki progress bar kharab na ho
                    if ($alloc->task && $alloc->task->target_count > 0) {
                        $alloc->task->decrement('target_count');
                    }

                    // Aaj ki allocation list se isko hata do
                    $alloc->delete();
                    $deletedCount++;
                }
            }

            \Illuminate\Support\Facades\DB::commit();

            return response()->json([
                'status' => 'Success',
                'message' => "Total {$deletedCount} future follow-up leads aaj ki list se hata di gayi hain!"
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['status' => 'Error', 'message' => $e->getMessage()]);
        }
    });
});


Route::get('/fix-21k-leads', function () {
    \Illuminate\Support\Facades\DB::beginTransaction();
    try {
        // 500-500 ke tukdo (chunks) me data uthayega taaki server hang na ho
        \App\Models\TelecallerAllocation::with('assignee')->chunk(500, function ($allocations) {
            foreach ($allocations as $alloc) {
                if ($alloc->assignee) {
                    // Employee ki member_id nikal raha hai
                    $telecallerId = $alloc->assignee->member_id ?? $alloc->assignee->id;

                    // Master table me update kar raha hai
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
        // Aisi allocations dhoondho jo telecaller ke paas Pending hain, 
        // par actual me blacklist status wali hain
        $allocationsToDelete = \App\Models\TelecallerAllocation::where('call_status', 'Pending')
            ->whereHas('customer', function ($query) use ($blacklistStatuses) {
                $query->whereIn('status', $blacklistStatuses);
            })->get();

        $deletedCount = 0;
        $customerIdsToUnlock = [];

        foreach ($allocationsToDelete as $alloc) {
            $customerIdsToUnlock[] = $alloc->customer_id;
            // Telecaller ki list se hata do
            $alloc->delete();
            $deletedCount++;
        }

        // Master table se unko free (unlock) kar do
        if (!empty($customerIdsToUnlock)) {
            \App\Models\InterestedCustomer::whereIn('id', $customerIdsToUnlock)
                ->update(['assigned_telecaller' => null]);
        }

        \Illuminate\Support\Facades\DB::commit();

        return response()->json([
            'status' => 'Success',
            'message' => "Total {$deletedCount} galat allocations (Lost/Not Interested) telecallers ke panel se hata di gayi hain!"
        ]);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\DB::rollBack();
        return response()->json(['status' => 'Error', 'message' => $e->getMessage()]);
    }
});




Route::get('/telecalling/today-stats', [App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'getTodayStats']);

Route::get('/sync-legacy-allocations', [App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'syncLegacyData']);

// Ekdum file ke end mein (Public API for Meta)
Route::get('/whatsapp/webhook', [\App\Http\Controllers\WhatsAppWebhookController::class, 'verify']);
Route::post('/whatsapp/webhook', [\App\Http\Controllers\WhatsAppWebhookController::class, 'receive']);
