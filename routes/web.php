<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DebitVoucherWebController;
use App\Http\Controllers\Admin\CompanyWebController;
use App\Http\Controllers\Admin\CustomerWebController;
use App\Http\Controllers\Api\V1\Admin\InterestedCustomerController;
use App\Http\Controllers\Api\V1\Admin\MemberController;
use App\Http\Controllers\Api\V1\Employee\TelecallingController;






/*
|--------------------------------------------------------------------------
| Web Routes (User Interface / Blade Views)
|--------------------------------------------------------------------------
*/

// ==========================================
// 1. PUBLIC ROUTES & REDIRECTS
// ==========================================
Route::middleware([\App\Http\Middleware\RedirectInPublicPagesToCom::class])->group(function () {
    Route::get('/', [\App\Http\Controllers\FrontendProjectController::class, 'welcome'])->name('frontend.home');

    Route::get('/about-company', function () {
        return view('about-company');
    })->name('about.company');

    Route::get('/about-director', function () {
        return view('about-director');
    })->name('about.director');

    // 🔥 NAYE PUBLIC ROUTES FOR PRIVACY & TERMS 🔥
    Route::get('/privacy-policy', function () {
        return view('privacy');
    })->name('privacy.policy');

    Route::get('/refund-policy', fn() => view('refund'))->name('refund.policy');
    Route::redirect('/return', '/refund-policy', 301);
    Route::get('/sitemap.xml', [\App\Http\Controllers\FrontendSeoController::class, 'sitemap'])->name('frontend.sitemap');

    Route::get('/plots-in-{slug}', [\App\Http\Controllers\FrontendSeoController::class, 'locationPage'])
        ->where('slug', '[a-z0-9\-]+')
        ->name('frontend.location.page');

    Route::get('/terms', function () {
        return view('terms');
    })->name('terms.conditions');
});
Route::get('/employee-print', [\App\Http\Controllers\Api\V1\Admin\EmployeeController::class, 'printPage'])->name('employee.print');

Route::get('/adm', function () {
    return redirect('/admin/login');
});


Route::get('/emp', function () {
    return redirect('/employee/login');
});

Route::get('/mem', function () {
    return redirect('/member/login');
});


Route::get('/ceo', function () {
    return redirect('/ceo/login');
});

Route::get('/dir', function () {
    return redirect('/director/login');
});
Route::middleware([\App\Http\Middleware\RedirectInPublicPagesToCom::class])->group(function () {
    // Public Website Blog Pages
    Route::get('/blogs', function () {
        $posts = \App\Models\SocialPost::where('status', 'approved')->latest('approved_at')->paginate(12);
        return view('blogs.index', compact('posts'));
    })->name('blogs.index');

    Route::get('/blogs/{slug}', function ($slug) {
        $post = \App\Models\SocialPost::where('slug', $slug)->where('status', 'approved')->first();

        if (!$post) {
            $oldRow = \Illuminate\Support\Facades\DB::table('social_post_slug_redirects')
                ->where('old_slug', $slug)
                ->first();

            if ($oldRow) {
                $target = \App\Models\SocialPost::where('status', 'approved')->find($oldRow->social_post_id);
                if ($target && $target->slug !== $slug) {
                    return redirect()->route('blogs.show', $target->slug, 301);
                }
            }

            abort(404);
        }

        $recentPosts = \App\Models\SocialPost::where('status', 'approved')
            ->where('id', '!=', $post->id)
            ->latest('approved_at')
            ->take(5)
            ->get();

        return view('blogs.show', compact('post', 'recentPosts'));
    })->name('blogs.show');

    // Public Dynamic Project & Phase Map Routes
    Route::get('/projects/phase/{id}/map', [\App\Http\Controllers\FrontendProjectController::class, 'phaseMap'])->name('frontend.phase.map');
    Route::get('/projects/{id}/coming-soon', [\App\Http\Controllers\FrontendProjectController::class, 'projectComingSoon'])->name('frontend.project.coming_soon');
});
$sharedWebRoutes = function () {

    // 1. Master Grade Setup (Yahan extra duplication hata diya hai)
    Route::get('/role-manager', function () {
        return view('admin.role_manager.index');
    })->name('roles');

    // 2. Employee Exception Manager (Individual Overrides)
    Route::get('/role-manager/employee', function () {
        return view('admin.role_manager.employee_roles');
    })->name('roles.employee');

    // Designation-Based Access Control (DBAC) Setup
    Route::get('/role-manager/designation', function () {
        return view('admin.role_manager.designation_roles');
    })->name('roles.designation');

    // 3. 🔥 NAYA: Member Master Grade Setup
    Route::get('/role-manager/member-grades', function () {
        return view('admin.role_manager.member_index');
    })->name('roles.member_grades');

    // 3. Member Exception Manager (Individual Overrides)
    Route::get('/role-manager/member', function () {
        return view('admin.role_manager.member_roles');
    })->name('roles.member');

    Route::get('/role-manager/board', function () {
        return view('admin.role_manager.board_roles');
    })->name('roles.board');


    Route::get('/module-master', function () {
        return view('admin.modules.index');
    })->name('modules');
    Route::get('/action-master', function () {
        return view('admin.actions.index');
    })->name('actions');
    Route::get('/give-access', function () {
        return view('admin.give_access');
    })->name('give_access');
    Route::get('/panel-access', function () {
        return view('admin.panel_access');
    })->name('panel_access');

    // 🔴 Companies & Hierarchy
    Route::get('/companies', [CompanyWebController::class, 'index'])->name('companies.index');
    Route::get('/branches', function () {
        return view('admin.branch');
    })->name('branches');
    Route::get('/departments', function () {
        return view('admin.departments.index');
    })->name('departments');


    Route::get('/department-requests', function () {
        return view('admin.departments.requests'); // Nayi file ka path
    })->name('department_requests');


    Route::get('/designations', function () {
        return view('admin.desigantions');
    })->name('designations');

    // 🔴 Core Executives
    Route::get('/super-admins', function () {
        return view('admin.super_admins');
    })->name('super_admins.index');
    Route::get('/directors', function () {
        return view('admin.directors');
    })->name('directors');

    Route::get('/dir', function () {
        return redirect('/director/login');
    });


    // 🟢 Finance & Ledgers
    Route::get('/ledgers', function () {
        return view('admin.ledgers');
    })->name('ledgers');

    Route::get('/member_leads', function () {
        return view('admin.member_leads');
    })->name('member_leads');

    // 🔥 NAYA: Debit Vouchers - Current Date (Slug: dv_*)
    Route::get('/debit-vouchers', [\App\Http\Controllers\Admin\DebitVoucherWebController::class, 'index'])->name('debit_vouchers.index');

    // 🔥 NAYA: Debit Vouchers - All Time Directory (Slug: dv_dir_*)
    Route::get('/debit-vouchers-directory', [\App\Http\Controllers\Admin\DebitVoucherWebController::class, 'directory'])->name('debit_vouchers.directory');

    Route::get('/debit_vouchers/create', [\App\Http\Controllers\Admin\DebitVoucherWebController::class, 'create'])->name('debit_vouchers.create');
    Route::get('/debit_vouchers/print/{id}', [\App\Http\Controllers\Admin\DebitVoucherWebController::class, 'print'])->name('debit_vouchers.print');
    Route::get('/debit_vouchers/export-excel', [\App\Http\Controllers\Api\V1\Admin\DebitVoucherApiController::class, 'exportExcel'])->name('debit_vouchers.export_excel');
    Route::get('/debit_vouchers/print-list', [\App\Http\Controllers\Api\V1\Admin\DebitVoucherApiController::class, 'printList'])->name('debit_vouchers.print_list');
    Route::get('/debit_vouchers/print-history', [\App\Http\Controllers\Api\V1\Admin\DebitVoucherApiController::class, 'printHistory'])->name('debit_vouchers.print_history');

    // 🟢 CRM, Network & Associates
    // Route::get('/customers', function () {
    //     return view('admin.customers');
    // })->name('customers');
    Route::get('/interested-customers', function () {
        return view('admin.interested_customers');
    })->name('interested_customers');

    // 🟢 CRM, Network & Associates (Inside $sharedWebRoutes)
    Route::get('/general-leads', function () {
        return view('admin.general_leads');
    })->name('general_leads');

    Route::get('/interested-leads', function () {
        return view('admin.interested_leads');
    })->name('interested_leads');

    // 🟢 CRM, Network & Associates (Inside $sharedWebRoutes)
    Route::get('/phases', function () {
        return view('phases.index');
    })->name('phases.index');

    Route::get('/phases/create', function () {
        return view('phases.create');
    })->name('phases.create');

    // 👇 YEH NAYA EDIT ROUTE ADD KAREIN 👇
    Route::get('/phases/{id}/edit', function ($id) {
        return view('phases.edit', compact('id'));
    })->name('phases.edit');



    Route::get('/members', function () {
        return view('admin.members');
    })->name('members');

    Route::get('/member-designations', function () {
        return view('admin.member_designations');
    })->name('member_designations');

    // Daily View (Current Date)
    Route::get('/agents', function () {
        return view('admin.agent_daily', ['view_type' => 'daily']);
    })->name('agents.index');

    // Directory View (All Time)
    Route::get('/agents-directory', function () {
        return view('admin.agent_directory', ['view_type' => 'directory']);
    })->name('agents.directory');

    Route::get('/agents/export-excel', [\App\Http\Controllers\Api\V1\Admin\AgentController::class, 'exportExcel'])->name('agents.export');
    Route::get('/agents/print', [\App\Http\Controllers\Api\V1\Admin\AgentController::class, 'printAgents'])->name('agents.print');

    // Daily View (Current Date)
    Route::get('/landowners', function () {
        return view('admin.landowners.index', ['view_type' => 'daily']);
    })->name('landowners.index');

    // Directory View (All Time)
    Route::get('/landowners-directory', function () {
        return view('admin.landowners.directory', ['view_type' => 'directory']);
    })->name('landowners.directory');

    // Single Row Print Route
    Route::get('/landowners/print/{id}', [\App\Http\Controllers\Api\V1\Admin\LandownerController::class, 'printPreview'])->name('landowners.print');

    // 🔥 NAYA: List (Puri Table) Print Route 🔥
    Route::get('/landowners/print-list', [\App\Http\Controllers\Api\V1\Admin\LandownerController::class, 'printList'])->name('landowners.print_list');
    Route::get('/landowners/export-excel', [\App\Http\Controllers\Api\V1\Admin\LandownerController::class, 'exportExcel'])->name('landowners.export');

    // 🟢 Vendors / Landowners UI Routes

    // 1. Daily View (Sirf current date ka data)
    Route::get('/vendors', function () {
        // Hum resources/views/admin/vendors/ folder me index.blade.php banayenge
        return view('admin.vendors.index');
    })->name('vendors.index');

    // 2. Directory View (All-time data)
    Route::get('/vendors-directory', function () {
        // Same folder me directory.blade.php banayenge
        return view('admin.vendors.directory');
    })->name('vendors.directory');

    // 🟢 HR & Users
    Route::get('/employees', function () {
        return view('admin.employees');
    })->name('employees');

    // 👇 YAHAN SE NAYA ROUTE ADD KAREIN 👇
    Route::get('/employee-directory', function () {
        return view('admin.employee_directory'); // Nayi file ka naam
    })->name('employee_directory');



    Route::get('/employee-requests', function () {
        return view('admin.employee_requests');
    })->name('employee_requests');
    Route::get('/salaries', function () {
        return view('admin.salaries');
    })->name('salaries');

    // 🟢 Task Management (Shared View for Admin, Employee, Director)
    Route::get('/tasks', function () {
        return view('admin.tasks.index');
    })->name('tasks.index');

    // 🔴 Developer Task Tracking Setup (Only Accessible to Developers via API/UI block)
    Route::get('/task-tracking-setup', function () {
        return view('admin.tasks.tracking_setup');
    })->name('tasks.tracking_setup');

    // 1. Employee / Staff Tasks (Permission: task_*)
    Route::get('/tasks/staff', function () {
        return view('admin.tasks.employee_tasks'); // Hum iske liye naya blade banayenge
    })->name('tasks.staff');

    // 2. Member / Associate Tasks (Permission: task_mem_*)
    Route::get('/tasks/associates', function () {
        return view('admin.tasks.member_tasks'); // Hum iske liye naya blade banayenge
    })->name('tasks.associates');

    // 🟢 Print & Utilities
    // Daily View (Current Date)
    Route::get('/letterheads', function () {
        return view('admin.letterhead_daily', ['view_type' => 'daily']);
    })->name('letterheads.index');

    // Directory View (All Time)
    Route::get('/letterheads-directory', function () {
        return view('admin.letterheads', ['view_type' => 'directory']);
    })->name('letterheads.directory');

    Route::get('/letterheads/print/{id}', [\App\Http\Controllers\Api\V1\Admin\LetterheadController::class, 'printPreview'])->name('letterheads.print');
    Route::get('/letterheads/print-bulk', [\App\Http\Controllers\Api\V1\Admin\LetterheadController::class, 'printBulkPreview'])->name('letterheads.print_bulk');
    Route::get('/id-cards', function () {
        return view('admin.id_cards');
    })->name('id_cards');
    Route::get('/id-cards/print/{type}', [\App\Http\Controllers\Api\V1\Admin\IdCardController::class, 'printPreview'])->name('id_cards.print');

    Route::get('/terms-conditions', function () {
        return view('admin.terms_conditions');
    })->name('terms_conditions');

    // 🟢 Task Progress Report Dashboard
    Route::get('/task-reports', function () {
        return view('admin.tasks.report');
    })->name('tasks.report');


    // Shared Web Routes ke andar sabse niche add karein
    Route::get('/welcome-letter', function () {
        return view('employee.welcome_letter'); // Path hamne generic/shared folder me rakha hai
    })->name('welcome_letter');

    // --- Notices Module ---
    Route::get('/notices', function () {
        return view('admin.notices.index');
    })->name('notices.index');

    Route::get('/my-notices', function () {
        return view('admin.notices.my_notices');
    })->name('my_notices');

    Route::get('/notices/print/{id}', [\App\Http\Controllers\Admin\NoticeWebController::class, 'printNotice'])->name('notices.print');
    // 🔥 NEW: PDF Download Route 🔥
    Route::get('/notices/download/{id}', [\App\Http\Controllers\Admin\NoticeWebController::class, 'downloadPdf']);
    // 🔥 TEMPORARY API FOR OLD REF NUMBERS 🔥
    Route::get('/fix-notice-refs', [\App\Http\Controllers\Api\V1\Admin\NoticeAdminController::class, 'generateOldRefNumbers']);
    // 🟢 Travel Allowance (TA) Management
    Route::get('/travel-allowances', function () {
        return view('admin.travel_allowances.index'); // Phase 3 me yeh blade banayenge
    })->name('travel_allowances.index');

    // Print TA Route
    Route::get('/travel-allowances/print/{id}', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'printPreview'])->name('travel_allowances.print');




    // 🟢 Leaves & Applications
    Route::get('/leave-applications', function () {
        return view('admin.leave_applications.index');
    })->name('leave_applications.index');

    // 🔥 NAYA: Member Leave Applications ka Route add karein
    Route::get('/member-leave-applications', function () {
        return view('admin.leave_applications.member_index');
    })->name('member_leave_applications.index');


    Route::get('/leave-applications/print/{id}', [\App\Http\Controllers\Api\V1\Admin\LeaveApplicationApiController::class, 'printPreview'])->name('leave.print');

    Route::get('/fine-penalties', function () {
        return view('admin.fine_penalties.index');
    })->name('fine_penalties.index');

    Route::get('/fine-penalties/print/{id}', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'printPreview'])->name('fine_penalties.print');
    Route::view('/attendance', 'admin.attendance.index');

    // Auto Task Settings UI
    Route::get('/auto-task-settings', function () {
        return view('admin.tasks.auto_settings');
    })->name('auto_task_settings');

    // Telecaller Calling Portal UI
    Route::get('/my-calling-portal', function () {
        return view('employee.calling_portal'); // Hum ye view banayenge
    })->name('my_calling_portal');

    // Attendance Time Window UI (Shared)
    Route::get('/attendance-windows', function () {
        return view('admin.attendance.time_windows');
    })->name('attendance_windows');

    // --- My Penalties (Employee Portal) ---
    Route::get('/my-penalties', function () {
        return view('employee.my_penalties'); // Ye view employee folder me banayenge
    })->name('my_penalties');

    Route::get('/fine-penalties/print-all', [\App\Http\Controllers\Api\V1\Admin\FinePenaltyApiController::class, 'printAllPreview'])->name('fine_penalties.print_all');

    Route::get('/site-allocations', function () {
        return view('admin.site_allocations.index');
    })->name('site_allocations');

    Route::get('/site-entries', function () {
        return view('site_entries.index'); // Admin aur Employee dono ke liye shared view
    })->name('site_entries');

    Route::get('site-entries/print/{id}', [\App\Http\Controllers\Api\V1\Admin\SiteEntryController::class, 'printPreview'])->name('site_entries.print');

    Route::get('/site-allocations/print/{id}', [\App\Http\Controllers\Api\V1\Admin\SiteAllocationController::class, 'printPreview'])->name('site_allocations.print');

    // 🔥 Vehicle Trip Slip Routes (Shared for all portals)
    Route::get('/vehicle-trips/generate-blank', [\App\Http\Controllers\Api\V1\Admin\VehicleTripController::class, 'generateBlankSlips'])->name('vehicle_trips.generate_blank');
    Route::get('/vehicle-trips/print', [\App\Http\Controllers\Api\V1\Admin\VehicleTripController::class, 'printPreview'])->name('vehicle_trips.print');

    Route::get('/rules-regulations', function () {
        return view('admin.rules_regulations');
    })->name('rules_regulations');

    // web.php me $sharedWebRoutes closure ke andar ye route add kar dena:
    Route::get('/visiting-cards', function () {
        return view('admin.visiting_cards');
    })->name('visiting_cards');

    Route::get('/member-device-tracking', function () {
        return view('admin.members.device_tracking');
    })->name('member.device.tracking');

    // 🟢 Shared Profile Page
    Route::get('/my-profile', function () {
        // Ye view hum ek shared folder me rakhenge taaki dono use kar sakein
        return view('shared.profile');
    })->name('my_profile');

    // 🟢 Temporary Receipts (Form & Print)
    Route::get('/receipts/create', function () {
        return view('admin.receipts.index');
    })->name('admin.receipts.create');

    // 🔥 NAYA PRINT ROUTE (Direct Data Passing) 🔥
    Route::get('/receipts/print/{id}', function ($id) {
        $receipt = \App\Models\TempReceipt::with(['company', 'branch', 'approvedByEmployee', 'authorizedCeo'])->findOrFail($id);
        return view('admin.receipts.print', compact('receipt'));
    })->name('admin.receipts.print');

    Route::get('bank-details/index', function () {
        return view('bank-details.index');
    });

    Route::get('/bank-details-print', [\App\Http\Controllers\Api\V1\Admin\BankDetailController::class, 'printPreview'])->name('bank_details.print');


    // Page 1: Daily View
    Route::get('/bank-details-daily', function () {
        return view('bank-details.index');
    })->name('bank_details.daily');

    // Page 2: Directory View
    Route::get('/bank-details-directory', function () {
        return view('bank-details.bank-details-directory');
    })->name('bank_details.directory');

    // Greeting Templates Settings Page
    Route::get('/greeting-settings', function () {
        return view('admin.greeting_settings');
    })->name('greeting_settings');

    // Upcoming Events Dashboard
    Route::get('/upcoming-events', function () {
        return view('admin.events_dashboard');
    })->name('upcoming_events');

    // Individual Greetings Page
    Route::get('/my-greetings', function () {
        return view('shared.my_greetings'); // Ise hum shared folder me banayenge
    })->name('my_greetings');

    // Matrix UI Route
    Route::get('/hr-attendance-matrix', function () {
        return view('admin.attendance.matrix'); // Jo file humne pichle step me banayi thi
    })->name('hr_attendance_matrix');
    Route::get('/customers', [CustomerWebController::class, 'index'])->name('customers.index');
    Route::get('/cust_dir', [CustomerWebController::class, 'dir'])->name('customers.dir');

    // Promotion Templates UI
    Route::get('/promotion-templates', function () {
        return view('admin.promotion_templates.index');
    })->name('promotion_templates');


    // Promote Staff UI
    Route::get('/promote-staff', [\App\Http\Controllers\Admin\PromotionController::class, 'index'])->name('promote_staff');

    Route::get('/members-directory', function () {
        return view('shared.members_directory');
    })->name('members_directory');

    Route::get('/salaries/print', [\App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'printRegister'])->name('salaries.print');

    // Downline Tree UI Route
    Route::get('/my-downline', function () {
        return view('shared.my_downline'); // Ye blade file hum next step me banayenge
    })->name('my_downline');


    // ==========================================
    // 🔥 INCENTIVE MODULE ROUTES 🔥
    // ==========================================

    // Daily Incentives Page (Slug: incentive_*)
    Route::get('/incentives', function () {
        return view('admin.incentives.index');
    })->name('incentives.index');

    // All-Time Directory Page (Slug: incentive_dir_*)
    Route::get('/incentives-directory', function () {
        return view('admin.incentives.directory');
    })->name('incentives.directory');

    // Print Route (ID ya filters pass karne ke liye)
    Route::get('/incentives/print', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'printPreview'])->name('incentives.print');
    // Individual Receipt Print
    Route::get('/incentives/receipt/{id}', [\App\Http\Controllers\Api\V1\Admin\IncentiveApiController::class, 'printReceipt'])->name('incentives.receipt');
    Route::get('/salaries/{id}/print-slip', [\App\Http\Controllers\Api\V1\Admin\SalaryApiController::class, 'printSlip'])->name('salaries.print_slip');

    Route::get('/interested-customers/import-template', [InterestedCustomerController::class, 'downloadImportTemplate']);
    Route::get('/interested-customers/next-provider-id', [InterestedCustomerController::class, 'getNextProviderId']);


    // ==========================================
    // 🔥 SITE VISIT MODULE UI ROUTES 🔥
    // ==========================================

    // Site Visit Settings (Payout Logic)
    Route::get('/site-visit-settings', function () {
        return view('admin.site_visits.settings');
    })->name('site_visit_settings.index');

    // Main Site Visit Details Page
    Route::get('/site-visits', function () {
        return view('admin.site_visits.index');
    })->name('site_visits.index');

    // ==========================================
    // 🔥 VISITOR MANAGEMENT UI ROUTES 🔥
    // ==========================================

    // 1. Today's Data (Slug: visitors_*)
    Route::get('/visitors', function () {
        return view('shared.visitors.index');
    })->name('visitors.index');

    // 2. All-Time Directory (Slug: visitors_dir_*)
    Route::get('/visitors-directory', function () {
        return view('shared.visitors.directory');
    })->name('visitors.directory');

    Route::get('/visitors/print', [\App\Http\Controllers\Api\V1\Admin\VisitorController::class, 'printPreview'])->name('visitors.print');

    Route::get('/debug-stats', [App\Http\Controllers\Api\V1\Employee\TelecallingController::class, 'debugTodayStats']);


    //Faqs

    Route::get('/faqs-dir', function () {
        return view('faqs.index');
    })->name('faqs.index');

    // Property Module UI Routes
    Route::get('/property-types', function () {
        return view('admin.property_types.index'); // Folder create karna hoga
    })->name('property_types.index');

    Route::get('/property-types/print', [\App\Http\Controllers\Api\V1\Admin\PropertyTypeApiController::class, 'printPreview'])->name('property_types.print');
    Route::get('/property-types/export', [\App\Http\Controllers\Api\V1\Admin\PropertyTypeApiController::class, 'exportExcel'])->name('property_types.export');

    Route::get('/property-categories', function () {
        return view('admin.property_categories.index');
    })->name('property_categories.index');
    Route::get('/property-categories/print', [\App\Http\Controllers\Api\V1\Admin\PropertyCategoryApiController::class, 'printPreview'])->name('property_categories.print');
    Route::get('/property-categories/export', [\App\Http\Controllers\Api\V1\Admin\PropertyCategoryApiController::class, 'exportExcel'])->name('property_categories.export');

    Route::get('/map-entities', function () {
        return view('admin.map_entities.index');
    })->name('map_entities.index');


    Route::get('/property-areas', function () {
        return view('admin.property_areas.index');
    })->name('property_areas.index');
    Route::get('/property-areas/print', [\App\Http\Controllers\Api\V1\Admin\PropertyAreaApiController::class, 'printPreview'])->name('property_areas.print');
    Route::get('/property-areas/export', [\App\Http\Controllers\Api\V1\Admin\PropertyAreaApiController::class, 'exportExcel'])->name('property_areas.export');

    Route::get('/property-rates', function () {
        return view('admin.property_rates.index');
    })->name('property_rates.index');
    Route::get('/property-rates/print', [\App\Http\Controllers\Api\V1\Admin\PropertyRateApiController::class, 'printPreview'])->name('property_rates.print');
    Route::get('/property-rates/export', [\App\Http\Controllers\Api\V1\Admin\PropertyRateApiController::class, 'exportExcel'])->name('property_rates.export');

    // --- Member Print & Export (Shared for All Portals) ---
    Route::get('/members/export-excel', [MemberController::class, 'exportExcel'])->name('members.export');
    Route::get('/members/print', [MemberController::class, 'printMembers'])->name('members.print');


    Route::get('/property-emi-plans', function () {
        return view('admin.property_emi_plans.index');
    })->name('property_emi_plans.index');
    Route::get('/property-emi-plans/print', [\App\Http\Controllers\Api\V1\Admin\PropertyEmiPlanApiController::class, 'printPreview'])->name('property_emi_plans.print');
    Route::get('/property-emi-plans/export', [\App\Http\Controllers\Api\V1\Admin\PropertyEmiPlanApiController::class, 'exportExcel'])->name('property_emi_plans.export');


    Route::get('/property-charges', function () {
        return view('admin.property_charges.index');
    })->name('property_charges.index');
    Route::get('/property-charges/print', [\App\Http\Controllers\Api\V1\Admin\PropertyChargeApiController::class, 'printPreview'])->name('property_charges.print');
    Route::get('/property-charges/export', [\App\Http\Controllers\Api\V1\Admin\PropertyChargeApiController::class, 'exportExcel'])->name('property_charges.export');

    Route::get('/property-units', function () {
        return view('admin.property_units.index');
    })->name('property_units.index');
    Route::get('/property-units/print', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'printPreview'])->name('property_units.print');
    Route::get('/property-units/export', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'exportExcel'])->name('property_units.export');





    // 🟢 Stock Management
    Route::get('/stocks', function () {
        return view('admin.stocks.index');
    })->name('stocks.index');

    // Print Route
    Route::get('/stocks/print-report', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'printPreview'])->name('stocks.print');
    Route::get('/stocks/print', [\App\Http\Controllers\Api\V1\Admin\StockApiController::class, 'printReport'])->name('stocks.print');

    // Stock Master Settings
    Route::get('/stock-masters', function () {
        return view('admin.stocks.masters');
    })->name('stock_masters');


    // Daily Stock Entry Page
    Route::get('/stock-entry', function () {
        return view('admin.stocks.daily_entry');
    })->name('stock_entry');

    Route::get('/signatory-master', [\App\Http\Controllers\Admin\SignatoryMasterWebController::class, 'index'])->name('admin.signatory_master');

    Route::get('/property-sub-types', function () {
        return view('admin.property_sub_types.index');
    })->name('property_sub_types.index');


    // 🟢 BOOKING MODULE UI
    Route::get('/bookings/create', function () {
        return view('admin.bookings.create');
    })->name('bookings.create');

    // 🔥 NAYA: Edit Booking UI Route 🔥
    Route::get('/bookings/{id}/edit', function ($id) {
        return view('admin.bookings.edit', compact('id'));
    })->name('bookings.edit');

    Route::get('/bookings/convert', function () {
        return view('admin.bookings.convert');
    })->name('bookings.convert');

    Route::get('/bookings', function () {
        return view('admin.bookings.index');
    });

    // 1. Daily View (Today's Data Only)
    Route::get('/payments/collect', function () {
        return view('admin.payments.collect', ['view_type' => 'daily']);
    })->name('payments.collect');

    // 2. Directory View (All-Time Data)
    Route::get('/payments/directory', function () {
        return view('admin.payments.collect', ['view_type' => 'directory']);
    })->name('payments.directory');

    // 3. 🔥 THE MISSING PRINT ROUTE 🔥
    Route::get('/payments/print/{id}', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'printPreview'])->name('payments.print');
    Route::get('/payments/export-excel', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'exportExcel']);
    Route::get('/payments/print-list', [\App\Http\Controllers\Api\V1\Admin\PaymentApiController::class, 'printList']);
    Route::get('/payments/passbook-ledger/export-excel', [\App\Http\Controllers\Api\V1\Admin\PassbookLedgerApiController::class, 'exportExcel']);
    Route::get('/payments/passbook-ledger/print', [\App\Http\Controllers\Api\V1\Admin\PassbookLedgerApiController::class, 'printReport']);

    Route::get('/customer-passbook', function () {
        return view('admin.payments.passbook');
    })->name('customer_passbook');


    Route::get('/financial-rules', function () {
        return view('admin.financial_rules.index');
    })->name('financial_rules');



    // routes/web.php
    Route::get('/role-manager/privileged-access', function () {
        return view('admin.role_manager.privileged_access');
    })->name('roles.privileged_access');


    // Project UI Routes
    Route::get('/projects', [\App\Http\Controllers\Admin\ProjectWebController::class, 'index'])->name('projects.index');
    Route::get('/projects/print', [\App\Http\Controllers\Admin\ProjectWebController::class, 'print'])->name('projects.print');

    Route::get('/reports/email-sender', [TelecallingController::class, 'showEmailSender'])->name('reports.email_sender');
    Route::post('/reports/send-email-now', [TelecallingController::class, 'sendDailyReportEmail'])->name('reports.send_email_now');

    Route::get('/my-alerts', function () {
        return view('employee.my_alerts');
    });


    // Travel Allowance Export & Print Routes
    Route::get('travel-allowances/export-excel', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'exportExcel']);
    Route::get('travel-allowances/print-report', [\App\Http\Controllers\Api\V1\Admin\TravelAllowanceApiController::class, 'printReport']);

    // Telecaller Calling Portal UI (Shared)
    Route::get('/cust-calling-portal', function () {
        return view('employee.cust_calling_portal');
    })->name('cust_calling_portal');

    Route::get('/print-customer-calling-report', [\App\Http\Controllers\Api\V1\Employee\CustomerCallingController::class, 'printReport']);
    // Admin / Supervisor Dashboard Route
    Route::get('/supervisor-escalations', function () {
        return view('admin.telecalling.calling_supervisor_dashboard');
    })->name('admin.supervisor.dashboard');



    // Security Breach Route (Web.php me daalein taaki auth()->user() kaam kare)
    Route::post('/telecalling/report-breach', [TelecallingController::class, 'reportSecurityBreach']);

    Route::get('/garbage-settings', function () {
        return view('admin.settings.garbage_collection');
    })->name('garbage_settings');

    Route::get('/master-map-viewer', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'masterMapViewer'])->name('master.map.viewer');

    Route::get('/master-map-print', [\App\Http\Controllers\Api\V1\Admin\PropertyUnitApiController::class, 'masterMapPrint'])->name('master.map.print');

    Route::get('/customers/print', function () {
        return view('admin.customers.print');
        // Dhyan rahe folder path wahi ho jahan aap blade banayenge
    });


    Route::get('/kyc/{id}', [App\Http\Controllers\Api\V1\Admin\EmployeeController::class, 'kycView'])->name('employee.kyc');
    Route::get('/customer-kyc/{id}', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'kycView'])->name('customer.kyc');


    // 1. Daily View (Sirf Aaj ka data)
    Route::get('/employee-noc', function () {
        return view('admin.employee_noc.index');
    })->name('employee_noc.index');

    // 2. Directory View (All-Time data)
    Route::get('/employee-noc-directory', function () {
        return view('admin.employee_noc.directory_noc');
    })->name('emp_noc_dir.index'); // Aapke bataye hue prefix ke anusar

    // Print Route
    Route::get('/employee-noc/print/{id}', [\App\Http\Controllers\Api\V1\Admin\EmployeeNocController::class, 'printPreview'])->name('employee_noc.print');

    Route::get('/member-kyc/{id}', [\App\Http\Controllers\Api\V1\Admin\MemberController::class, 'kycView'])->name('member.kyc');

    // ==========================================
    // 🔥 DECLARATION FORM MODULE UI & PRINT ROUTES 🔥
    // ==========================================
    Route::get('/declaration-forms', function () {
        return view('admin.declaration_forms.index', ['view_type' => 'daily']);
    })->name('declaration_forms.index');

    Route::get('/declaration-forms-directory', function () {
        return view('admin.declaration_forms.index', ['view_type' => 'directory']);
    })->name('declaration_forms.directory');

    Route::get('/declaration-forms/print/{id}', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'printPreview'])->name('declaration_forms.print');
    Route::get('/declaration-forms/download-blank', [\App\Http\Controllers\Api\V1\Admin\DeclarationFormApiController::class, 'downloadBlankPdf'])->name('declaration_forms.download_blank');

    Route::get('/vendors/print-list', [\App\Http\Controllers\Api\V1\Admin\VendorController::class, 'printList'])->name('vendors.print_list');
    Route::get('/vendors/export-excel', [\App\Http\Controllers\Api\V1\Admin\VendorController::class, 'exportExcel'])->name('vendors.export_excel');

    Route::get('/customers/print-list', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'printList'])->name('customers.print_list');
    Route::get('/customers/export-excel', [\App\Http\Controllers\Api\V1\Admin\CustomerController::class, 'exportExcel'])->name('customers.export_excel');


    // ==========================================
    // 🔥 ASSOCIATE MEMBER COMMISSION SHEET UI, PRINT & EXPORT ROUTES 🔥
    // ==========================================
    Route::get('/commission-sheet/generate', function () {
        return view('admin.commissions.generate');
    })->name('commission_sheet.generate');

    Route::get('/commission-sheet/view', function () {
        return view('admin.commissions.sheet');
    })->name('commission_sheet.view');

    Route::get('/commission-sheet/print', [\App\Http\Controllers\Api\V1\Admin\CommissionSheetController::class, 'printSheet'])
        ->name('commission_sheet.print');

    Route::get('/commission-sheet/export-csv', [\App\Http\Controllers\Api\V1\Admin\CommissionSheetController::class, 'exportCsv'])
        ->name('commission_sheet.export_csv');

    // ==========================================
    // 🔥 GENERATE LEDGER & ALL EXPENSE REGISTER ROUTES 🔥
    // ==========================================
    Route::get('/ledger-register/generate', function () {
        return view('admin.ledger_register.generate');
    })->name('ledger_register.generate');

    Route::get('/ledger-register/view', function () {
        return view('admin.ledger_register.view');
    })->name('ledger_register.view');

    Route::get('/ledger-register/print', [\App\Http\Controllers\Api\V1\Admin\LedgerRegisterController::class, 'printReport'])
        ->name('ledger_register.print');

    Route::prefix('executive-commission-sheet')->group(function () {
        Route::get('/generate', fn() => view('admin.commissions.exec_generate'));
        Route::get('/view', fn() => view('admin.commissions.exec_sheet'));
        Route::get('/export-csv', [\App\Http\Controllers\Api\V1\Admin\ExecutiveCommissionSheetController::class, 'exportCsv']);
        Route::get('/print', [\App\Http\Controllers\Api\V1\Admin\ExecutiveCommissionSheetController::class, 'printSheet']);
    });

    // ==========================================
    // CUSTOMER AGREEMENTS MODULE UI & PRINT ROUTES
    // ==========================================
    Route::prefix('customer-agreements')->group(function () {
        Route::get('/', fn() => view('admin.customer_agreements.generate'))->name('customer_agreements.index');
        Route::get('/generate', fn() => view('admin.customer_agreements.generate'))->name('customer_agreements.generate');
        Route::get('/view', fn() => view('admin.customer_agreements.view'))->name('customer_agreements.view');
        Route::get('/print-bulk', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'printBulkPdf'])->name('customer_agreements.print_bulk');
        Route::get('/print/{id}', [\App\Http\Controllers\Api\V1\Admin\CustomerAgreementApiController::class, 'printPdf'])->name('customer_agreements.print');
    });

    // ==========================================
    // CUSTOMER ALLOTMENTS MODULE UI & PRINT ROUTES
    // ==========================================
    Route::prefix('customer-allotments')->group(function () {
        Route::get('/view', fn() => view('admin.customer_agreements.allotment_view'))->name('customer_allotments.view');
        Route::get('/print-bulk', [\App\Http\Controllers\Api\V1\Admin\CustomerAllotmentApiController::class, 'printBulkPdf'])->name('customer_allotments.print_bulk');
        Route::get('/print/{id}', [\App\Http\Controllers\Api\V1\Admin\CustomerAllotmentApiController::class, 'printPdf'])->name('customer_allotments.print');
    });

    // ==========================================
    // CUSTOMER PAYMENTS LEDGER MODULE UI & PRINT ROUTES
    // ==========================================
    Route::prefix('cust-pay')->group(function () {
        Route::get('/', fn() => view('admin.customer_payments.generate'))->name('cust_pay.generate');
        Route::get('/view', fn() => view('admin.customer_payments.view'))->name('cust_pay.view');
        Route::get('/print-bulk', [\App\Http\Controllers\Api\V1\Admin\CustomerPaymentApiController::class, 'printBulkPdf'])->name('cust_pay.print_bulk');
        Route::get('/print/{id}', [\App\Http\Controllers\Api\V1\Admin\CustomerPaymentApiController::class, 'printPdf'])->name('cust_pay.print');
    });

    Route::get('/dashboard/export-csv', [\App\Http\Controllers\Api\V1\Admin\DashboardAnalyticsController::class, 'exportCsv'])
        ->name('dashboard.export_csv');


    // Social Posts (Personal & Approver)
    Route::get('/my-posts', function () {
        return view('shared.social_posts.my_posts');
    })->name('social_posts.my_posts');

    Route::get('/social-approvals', function () {
        return view('shared.social_posts.approvals');
    })->name('social_posts.approvals');

    // ==========================================
    // AUTHORIZATION LETTERS MODULE UI & PRINT ROUTES
    // ==========================================
    Route::prefix('authorization-letters')->group(function () {
        Route::get('/', fn() => view('admin.authorization_letters.index'))->name('authorization_letters.index');
        Route::get('/print/{id}', [\App\Http\Controllers\Api\V1\Admin\AuthorizationLetterController::class, 'printView'])->name('authorization_letters.print');
    });

    // ==========================================
    // DYNAMIC SEO MANAGER UI ROUTE
    // ==========================================
    Route::get('/seo-manager', fn() => view('admin.seo_manager.index'))->name('seo_manager.index');
};





//  Shared routes ends here

// ==========================================
// 2. ADMIN PORTAL (Views)
// ==========================================
Route::prefix('admin')->name('admin.')->group(function () use ($sharedWebRoutes) {
    Route::get('/login', function () {
        return view('admin.auth.login');
    })->name('login');

    // 🔥 THE 500 CRASH FIX: Ye missing route alias add karein 🔥
    Route::get('/fallback-login', function () {
        return redirect('/admin/login');
    })->name('login.view');


    Route::get('/tds-settings', function () {
        return view('admin.tds_settings.index');
    })->name('tds_settings.index');

    // 🔥 ADD THIS LINE (The Alias) so the system doesn't crash on redirect
    Route::get('/general-leads/export', [\App\Http\Controllers\Api\V1\Admin\InterestedCustomerController::class, 'downloadExport'])->name('general_leads.export');


    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    })->name('dashboard');

    // 🔥 Admin Letter Edit View
    Route::get('/welcome-letter/edit', function () {
        return view('admin.welcome_letter_edit');
    })->name('welcome_letter_edit');


    // Yahan saare routes load ho gaye Admin ke liye
    $sharedWebRoutes();
});


// ==========================================
// 3. EMPLOYEE PORTAL (Views)
// ==========================================
Route::prefix('employee')->name('employee.')->group(function () use ($sharedWebRoutes) {
    Route::get('/login', function () {
        return view('employee.login');
    })->name('login');
    Route::get('/dashboard', function () {
        return view('employee.dashboard');
    })->name('dashboard');



    // Yahan saare routes load ho gaye Employee ke liye (jaisa aapne kaha tha)
    $sharedWebRoutes();
});


// ==========================================
// 4. CEO & DIRECTOR PORTALS
// ==========================================
Route::prefix('ceo')->name('ceo.')->group(function () use ($sharedWebRoutes) {
    Route::get('/login', function () {
        return view('admin.auth.board_login', [
            'portalType'  => 'ceo',
            'portalTitle' => 'CEO Executive Portal',
            'badgeText'   => 'SUPER ADMIN / CEO'
        ]);
    })->name('login');

    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    })->name('dashboard');

    $sharedWebRoutes();
});

Route::prefix('director')->name('director.')->group(function () use ($sharedWebRoutes) {
    Route::get('/login', function () {
        return view('admin.auth.board_login', [
            'portalType'  => 'director',
            'portalTitle' => 'Director Board Portal',
            'badgeText'   => 'COMPANY DIRECTOR'
        ]);
    })->name('login');

    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    })->name('dashboard');

    $sharedWebRoutes();
});


Route::prefix('director')->name('director.')->group(function () use ($sharedWebRoutes) {
    // Route::get('/login', function () { return view('admin.auth.login'); })->name('login');
    // Route::get('/dashboard', function () { return view('admin.dashboard'); })->name('dashboard');
    // $sharedWebRoutes();
});

// ==========================================
// 5. CUSTOMER PORTAL
// ==========================================
Route::prefix('customer')->name('customer.')->group(function () use ($sharedWebRoutes) {
    // Route::get('/login', function () { return view('customer.login'); })->name('login');
    // Route::get('/dashboard', function () { return view('customer.dashboard'); })->name('dashboard');
    // $sharedWebRoutes();
});



// ==========================================
// 6. MEMBER PORTAL (Views)
// ==========================================
Route::prefix('member')->name('member.')->group(function () use ($sharedWebRoutes) {
    Route::get('/login', function () {
        return view('member.login'); // Ye view hum abhi banayenge
    })->name('login');

    Route::get('/dashboard', function () {
        return view('member.dashboard'); // Dashboard view (isme tum total income wagerah dikhaoge)
    })->name('dashboard');

    // Tumhare saare shared routes (Notices, Rules, Welcome Letter) yahan load ho jayenge
    $sharedWebRoutes();
});

Route::get('/fix-customer-ids', function () {
    \Illuminate\Support\Facades\DB::beginTransaction();
    try {
        // withTrashed() isliye lagaya hai taaki delete ho chuke customers 
        // ki sequence bhi update ho aur future me ID duplicate na ho.
        $customers = \App\Models\Customer::withTrashed()
            ->where('customer_id', 'LIKE', '%-CUST/%')
            ->get();

        $count = 0;
        foreach ($customers as $customer) {
            $oldId = $customer->customer_id;

            // Sirf customer_id me -CUST/ ko -REG/ se replace karenge
            $newId = str_replace('-CUST/', '-REG/', $oldId);

            // 1. Update Customers Table (Disabled timestamps so it doesn't change update_at)
            $customer->timestamps = false;
            $customer->update(['customer_id' => $newId]);

            // 2. Update CustomerRecords Table (Taaki history sync rahe)
            \App\Models\CustomerRecord::where('customer_id', $oldId)
                ->update(['customer_id' => $newId]);

            $count++;
        }

        \Illuminate\Support\Facades\DB::commit();
        return response()->json([
            'status' => 'Success',
            'message' => "Total {$count} customers ki ID '-CUST/' se '-REG/' me successfully update ho gayi hai! Ab latest series theek se kaam karegi."
        ]);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\DB::rollBack();
        return response()->json(['status' => 'Error', 'message' => $e->getMessage()]);
    }
});
