<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteVisit;
use App\Models\SiteVisitImage;
use App\Models\SiteVisitSetting;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\MediaConverterService;

class SiteVisitController extends Controller
{
    protected $mediaConverter;

    public function __construct(MediaConverterService $mediaConverter)
    {
        $this->mediaConverter = $mediaConverter;
    }

    // ==========================================
    // 1. MAIN DATATABLE / CARDS INDEX
    // ==========================================
  public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $userPerms = self::getLiveActivePermissions(auth()->user());

        $query = SiteVisit::with(['company', 'branch', 'department', 'designation', 'employee', 'phase', 'images'])->latest();

        if (!$context->is_god) {
            if (!in_array('sv_view', $userPerms)) {
                return response()->json(['draw' => intval($request->input('draw')), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
            }

            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } elseif ($context->is_employee) {
                // 🟢 FIX: Agar employee ke paas Approval/Reject ki permission hai, to puri company/branch ka data dikhao
                if (in_array('sv_appr', $userPerms) || in_array('sv_rej', $userPerms)) {
                    $query->where('company_id', $context->company_id);
                    if (!empty($context->branch_id)) {
                        $query->where('branch_id', $context->branch_id);
                    }
                } else {
                    $query->where('employee_id', auth()->id());
                }
            }
        }

        // Advanced Filters
        if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
        if ($request->filled('branch_id') && $request->branch_id !== 'null') $query->where('branch_id', $request->branch_id);
        if ($request->filled('department_id')) $query->where('department_id', $request->department_id);
        if ($request->filled('designation_id')) $query->where('designation_id', $request->designation_id);
        if ($request->filled('employee_id')) $query->where('employee_id', $request->employee_id);

        // 🟢 NAYA: Global Month Filter & Date Filters Logic
        if ($request->filled('month_start') && $request->filled('month_end')) {
            $query->whereBetween('visit_date', [$request->month_start, $request->month_end]);
        } elseif ($request->filled('filter_month')) {
            $month = \Carbon\Carbon::parse($request->filter_month . '-01');
            $query->whereMonth('visit_date', $month->month)->whereYear('visit_date', $month->year);
        } else {
            // Default to current month
            $now = \Carbon\Carbon::now();
            $query->whereMonth('visit_date', $now->month)->whereYear('visit_date', $now->year);
        }

        $totalData = SiteVisit::count();
        $totalFiltered = $query->count();

        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $query->get()
        ]);
    }

    // ==========================================
    // 2. STORE ACTION (With visit_time)
    // ==========================================
    public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        $userPerms = self::getLiveActivePermissions(auth()->user());

        $hasDirect = $context->is_god || in_array('sv_add_direct', $userPerms);
        $hasRequest = in_array('sv_add_request', $userPerms);

        if (!$hasDirect && !$hasRequest) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to add Site Visit!'], 403);
        }

        $request->validate([
            'company_id' => 'required',
            'department_id' => 'required',
            'designation_id' => 'required',
            'employee_id' => 'required',
            'phase_id' => 'required',
            'customer_name' => 'required|string|max:255', // 🔥 Ye line add karein
            'customer_contact_number' => 'required|string|max:20',
            'visit_date' => 'required|date',
            'visit_time' => 'required', // 🟢 Added Time validation
            'images.*' => 'nullable|file'
        ]);

        DB::beginTransaction();
        try {
            $status = $hasDirect ? 'active' : 'pending';
            $branchId = ($request->branch_id === 'null' || empty($request->branch_id)) ? null : $request->branch_id;

            $visit = SiteVisit::create([
                'company_id' => $request->company_id,
                'branch_id' => $branchId,
                'department_id' => $request->department_id,
                'designation_id' => $request->designation_id,
                'employee_id' => $request->employee_id,
                'phase_id' => $request->phase_id,
                'customer_name' => $request->customer_name,
                'customer_contact_number' => $request->customer_contact_number,
                'visit_date' => $request->visit_date,
                'visit_time' => $request->visit_time, // 🟢 Save Time
                'description' => $request->description,
                'status' => $status,
                'created_by' => auth()->id()
            ]);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    $mediaRecord = $this->mediaConverter->uploadAndConvert($file);
                    if ($mediaRecord) {
                        SiteVisitImage::create([
                            'site_visit_id' => $visit->id,
                            'media_path' => $mediaRecord->file_path
                        ]);
                    }
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => $hasDirect ? 'Site Visit Added Successfully!' : 'Site Visit Requested (Pending Approval).']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function approve(Request $request, $id)
    { /* Same as before */
        $visit = SiteVisit::findOrFail($id);
        $visit->update(['status' => 'active', 'remarks' => $request->remarks, 'approved_by' => auth()->id()]);
        return response()->json(['status' => 'success', 'message' => 'Site Visit Approved!']);
    }

    public function reject(Request $request, $id)
    { /* Same as before */
        $visit = SiteVisit::findOrFail($id);
        $visit->update(['status' => 'inactive', 'remarks' => $request->remarks]);
        return response()->json(['status' => 'success', 'message' => 'Site Visit Rejected!']);
    }

    public function bulkDelete(Request $request)
    { /* Same as before */
        SiteVisit::whereIn('id', $request->ids)->delete();
        return response()->json(['status' => 'success', 'message' => 'Selected Site Visits Deleted!']);
    }

     public function calculateStats(Request $request)
    {
        $empId = $request->employee_id;
        $start = $request->month_start;
        $end = $request->month_end;

        if (!$empId || !$start || !$end) {
            return response()->json(['status' => 'error', 'message' => 'Missing parameters']);
        }

        // TIERED LOGIC FOR TOTAL VISITS
        $allVisits = SiteVisit::where('employee_id', $empId)
                        ->whereBetween('visit_date', [$start, $end])
                        ->orderBy('visit_date', 'asc')->get();
        
        $totalVisits = $allVisits->count();
        $totalAmount = 0;
        
        $vNum = 1;
        foreach ($allVisits as $visit) {
            $setting = SiteVisitSetting::where('min_visits', '<=', $vNum)
                        ->where(function($q) use ($vNum) {
                            $q->whereNull('max_visits')->orWhere('max_visits', '>=', $vNum);
                        })
                        ->where('start_date', '<=', $visit->visit_date)
                        ->orderBy('start_date', 'desc')->first();
            if ($setting) $totalAmount += $setting->amount;
            $vNum++;
        }

        // TIERED LOGIC FOR APPROVED VISITS
        $apprVisits = SiteVisit::where('employee_id', $empId)
                        ->where('status', 'active')
                        ->whereBetween('visit_date', [$start, $end])
                        ->orderBy('visit_date', 'asc')->get();
                        
        $approvedVisits = $apprVisits->count();
        $approvedAmount = 0;
        
        $aNum = 1;
        foreach ($apprVisits as $visit) {
            $setting = SiteVisitSetting::where('min_visits', '<=', $aNum)
                        ->where(function($q) use ($aNum) {
                            $q->whereNull('max_visits')->orWhere('max_visits', '>=', $aNum);
                        })
                        ->where('start_date', '<=', $visit->visit_date)
                        ->orderBy('start_date', 'desc')->first();
            if ($setting) $approvedAmount += $setting->amount;
            $aNum++;
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_visits' => $totalVisits,
                'approved_visits' => $approvedVisits,
                'total_amount' => $totalAmount,
                'approved_amount' => $approvedAmount
            ]
        ]);
    }



    public function deleteImage($id)
    {
        $image = SiteVisitImage::findOrFail($id);
        // Tum file system se delete karne ka logic yahan laga sakte ho (e.g. \File::delete(public_path($image->media_path));)
        $image->delete();
        return response()->json(['status' => 'success', 'message' => 'Image removed!']);
    }


    // ==========================================
    // 6. DYNAMIC CASCADING DROPDOWNS (FIXED)
    // ==========================================

    public function searchBranchForSV(Request $request)
    {
        // 🟢 FIX: No minimum length required. Load Head Office immediately.
        $query = \App\Models\Branch::where('company_id', $request->company_id)
            ->where('branch_status', 'active');

        if (!empty($request->q)) {
            $query->where('branch_name', 'LIKE', "%{$request->q}%");
        }

        $branches = $query->limit(20)->get(['id', 'branch_name']);

        // 🟢 ALWAYS Prepend Head Office
        $branches->prepend(['id' => 'null', 'branch_name' => 'Head Office (By Default)']);

        return response()->json(['data' => $branches]);
    }

    public function searchEmployeeForSV(Request $request)
    {
        $q = $request->q;
        if (strlen($q) < 3) return response()->json(['data' => []]);

        // 🟢 FIX: Safe Null Checks to prevent 500 Errors
        $branchId = ($request->branch_id === 'null' || $request->branch_id === '' || $request->branch_id === null) ? null : $request->branch_id;

        $query = Employee::where('emp_status', 'active')
            ->where('company_id', $request->company_id);

        // Sirf tabhi query me daalo jab id valid ho (warna fail ho jayega)
        if (!empty($request->department_id)) $query->where('department_id', $request->department_id);
        if (!empty($request->designation_id)) $query->where('designation_id', $request->designation_id);

        $query->where(function ($sq) use ($branchId) {
            if ($branchId === null) {
                $sq->whereNull('branch_id');
            } else {
                $sq->where('branch_id', $branchId);
            }
        });

        $employees = $query->where('full_name', 'LIKE', "%{$q}%")
            ->limit(20)
            ->get(['id', 'full_name', 'member_id']);

        return response()->json(['data' => $employees]);
    }

    public function searchPhaseForSV(Request $request)
    {
        $branchId = ($request->branch_id === 'null' || empty($request->branch_id)) ? null : $request->branch_id;
        $phases = \App\Models\Phase::where('company_id', $request->company_id)
            ->where(function ($sq) use ($branchId) {
                if ($branchId === null) {
                    $sq->whereNull('branch_id');
                } else {
                    $sq->where('branch_id', $branchId);
                }
            })->get(['id', 'phase_name']);
        return response()->json(['data' => $phases]);
    }

    // SiteVisitController.php me index() aur store() ke baad ye add karein:

    public function show($id)
    {
        $visit = SiteVisit::with(['company', 'branch', 'department', 'designation', 'employee', 'phase', 'images'])->findOrFail($id);
        return response()->json(['status' => 'success', 'data' => $visit]);
    }

    public function update(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        $userPerms = self::getLiveActivePermissions(auth()->user());

        if (!$context->is_god && !in_array('sv_edit', $userPerms)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to edit!'], 403);
        }

        $visit = SiteVisit::findOrFail($id);
        $visit->update([
            'company_id' => $request->company_id,
            'branch_id' => ($request->branch_id === 'null' || empty($request->branch_id)) ? null : $request->branch_id,
            'department_id' => $request->department_id,
            'designation_id' => $request->designation_id,
            'employee_id' => $request->employee_id,
            'phase_id' => $request->phase_id,
            'customer_name' => $request->customer_name,
            'customer_contact_number' => $request->customer_contact_number,
            'visit_date' => $request->visit_date,
            'visit_time' => $request->visit_time,
            'description' => $request->description,
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $mediaRecord = $this->mediaConverter->uploadAndConvert($file);
                if ($mediaRecord) {
                    \App\Models\SiteVisitImage::create(['site_visit_id' => $visit->id, 'media_path' => $mediaRecord->file_path]);
                }
            }
        }
        return response()->json(['status' => 'success', 'message' => 'Site Visit Updated Successfully!']);
    }

   public function fetchScheduledCustomers(Request $request)
    {
        $date = $request->visit_date;
        
        // Agar admin kisi aur employee ke liye form bhar raha hai, toh select kiya hua employee_id use hoga.
        // Agar employee khud bhar raha hai (fields locked hain), toh uski apni login ID use hogi.
        $assigneeId = $request->employee_id ?? auth()->id();

        if (!$date || !$assigneeId) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $customers = DB::table('telecaller_allocations')
            ->join('interested_customers', 'telecaller_allocations.customer_id', '=', 'interested_customers.id')
            ->whereDate('telecaller_allocations.followup_date', $date) // 🟢 called_at ki jagah followup_date
            ->where('telecaller_allocations.assignee_id', $assigneeId) // 🟢 Logged in ya selected employee id
            ->where('telecaller_allocations.call_status', 'Site Visit Scheduled')
            ->select('interested_customers.id', 'interested_customers.cust_name', 'interested_customers.mobile')
            ->distinct() // Duplicate suggestions rokne ke liye
            ->get();

        return response()->json(['status' => 'success', 'data' => $customers]);
    }

  public function validateVisitDate(Request $request)
    {
        $request->validate([
            'visit_date' => 'required|date',
            'employee_id' => 'required'
        ]);

        $visitDate = \Carbon\Carbon::parse($request->visit_date)->startOfDay();
        $today = \Carbon\Carbon::today();

        // Agar Date aaj ki ya future ki hai, toh allow kar do
        if ($visitDate->gte($today)) {
            return response()->json(['valid' => true]);
        }

        $employee = \App\Models\Employee::find($request->employee_id);
        if (!$employee) return response()->json(['valid' => false, 'message' => 'Employee not found.']);

        $customOffDay = $employee->weekly_off_day ?: 'Tuesday';
        $offStart = $employee->weekly_off_start_date;
        $offEnd = $employee->weekly_off_end_date;

        // Poshla 60 days ka data nikalte hain taaki lambi leave hone par bhi hisab theek rahe
        $searchStartDate = $today->copy()->subDays(60);

        // 1. Fetch Holidays
        $holidays = \App\Models\Holiday::where(function ($query) use ($searchStartDate, $today) {
            $query->whereBetween('start_date', [$searchStartDate->format('Y-m-d'), $today->format('Y-m-d')])
                  ->orWhere(function ($q) use ($searchStartDate, $today) {
                      $q->where('start_date', '<=', $today->format('Y-m-d'))
                        ->where(function ($subQ) use ($searchStartDate) {
                            $subQ->whereNull('end_date')->orWhere('end_date', '>=', $searchStartDate->format('Y-m-d'));
                        });
                  });
        })->get();

        $holidayDates = [];
        foreach ($holidays as $holiday) {
            $period = \Carbon\CarbonPeriod::create($holiday->start_date, $holiday->end_date ?? $holiday->start_date);
            foreach ($period as $dt) {
                $holidayDates[] = $dt->format('Y-m-d');
            }
        }

        // 2. Fetch Approved Leaves
        $leaves = \App\Models\LeaveApplication::where('user_id', $employee->id)
            ->where('status', 'approved')
            ->where(function ($q) use ($searchStartDate, $today) {
                $q->where(function ($subQ) use ($searchStartDate, $today) {
                    $subQ->where('is_custom_date', 0)
                         ->whereNotNull('approved_start_datetime')
                         ->where('approved_start_datetime', '<=', $today->format('Y-m-d 23:59:59'))
                         ->where('approved_end_datetime', '>=', $searchStartDate->format('Y-m-d 00:00:00'));
                })->orWhere(function ($subQ) {
                    $subQ->where('is_custom_date', 1)->whereNotNull('approved_custom_dates');
                });
            })->get();

        $leaveDates = [];
        foreach ($leaves as $leave) {
            if ($leave->is_custom_date) {
                $dates = is_array($leave->approved_custom_dates) ? $leave->approved_custom_dates : json_decode($leave->approved_custom_dates, true);
                if (is_array($dates)) { foreach ($dates as $d) $leaveDates[] = $d; }
            } else {
                $lStart = \Carbon\Carbon::parse($leave->approved_start_datetime)->startOfDay();
                $lEnd = \Carbon\Carbon::parse($leave->approved_end_datetime)->startOfDay();
                $period = \Carbon\CarbonPeriod::create($lStart, $lEnd);
                foreach ($period as $dt) $leaveDates[] = $dt->format('Y-m-d');
            }
        }

        // 3. Reverse loop lagakar exactly 3 Working Days ginna
        $workingDaysCount = 0;
        $limitDate = $today->copy();

        while ($workingDaysCount < 3) {
            $limitDate->subDay();
            $dStr = $limitDate->format('Y-m-d');

            $effectiveOffDay = 'Tuesday';
            $isValidRange = true;
            if ($offStart && $dStr < $offStart) $isValidRange = false;
            if ($offEnd && $dStr > $offEnd) $isValidRange = false;
            if ($isValidRange) $effectiveOffDay = $customOffDay;

            $isWeeklyOff = (strtolower($limitDate->format('l')) === strtolower($effectiveOffDay));
            $isHoliday = in_array($dStr, $holidayDates);
            $isLeave = in_array($dStr, $leaveDates);

            // Agar teeno me se kuch nahi hai, tabhi use Working Day mano
            if (!$isWeeklyOff && !$isHoliday && !$isLeave) {
                $workingDaysCount++;
            }
        }

        // Agar user ne limit date se pichhe ki date select ki hai toh error do
        if ($visitDate->lt($limitDate)) {
            return response()->json([
                'valid' => false, 
                'message' => "You cannot select a date older than 3 working days.\n\nYour calculated limit date is: " . $limitDate->format('d M, Y') . "\n(Excluding your Week Offs, Holidays & Approved Leaves)."
            ]);
        }

        return response()->json(['valid' => true]);
    }

   public function generateReport(Request $request)
    {
        $context = $this->getGlobalContext();
        $userPerms = self::getLiveActivePermissions(auth()->user());

        // Permission Check
        if (!$context->is_god && !$context->is_director && !in_array('sv_appr', $userPerms) && !in_array('sv_rej', $userPerms)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to view this report!'], 403);
        }

        // 'employee.designation' ko hata diya kyunki ab hum direct DB se map karenge
        $query = SiteVisit::with(['company', 'branch', 'employee'])->latest();

        // Admin Scope Check
        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if (!empty($context->branch_id)) {
                $query->where('branch_id', $context->branch_id);
            }
        }

        // Apply Custom Filters
        if ($request->filled('filter_company_id')) $query->where('company_id', $request->filter_company_id);
        if ($request->filled('filter_branch_id') && $request->filter_branch_id !== 'null') $query->where('branch_id', $request->filter_branch_id);
        if ($request->filled('filter_department_id')) $query->where('department_id', $request->filter_department_id);
        if ($request->filled('filter_designation_id')) $query->where('designation_id', $request->filter_designation_id);
        if ($request->filled('filter_employee_id')) $query->where('employee_id', $request->filter_employee_id);

       // Date Range Logic
        if ($request->filled('filter_start_date') && $request->filled('filter_end_date')) {
            $query->whereBetween('visit_date', [$request->filter_start_date, $request->filter_end_date]);
        } elseif ($request->filled('filter_start_date')) {
            $query->where('visit_date', '>=', $request->filter_start_date);
        } elseif ($request->filled('filter_end_date')) {
            $query->where('visit_date', '<=', $request->filter_end_date);
        } elseif ($request->filled('filter_month')) {
            $month = \Carbon\Carbon::parse($request->filter_month . '-01');
            $query->whereMonth('visit_date', $month->month)->whereYear('visit_date', $month->year);
        } else {
            $now = \Carbon\Carbon::now();
            $query->whereMonth('visit_date', $now->month)->whereYear('visit_date', $now->year);
        }

        $visits = $query->get();

        if ($visits->isEmpty()) {
            return response()->json(['success' => true, 'html' => '<div class="text-center py-4 text-muted"><i class="fas fa-folder-open fa-2x mb-2"></i><br>No site visits found for these filters.</div>']);
        }

        // 🟢 FIX: Designations table se mapping bana li taaki exact match mil sake
        $designationsMap = \Illuminate\Support\Facades\DB::table('designations')->pluck('designation_name', 'id')->toArray();

        $grouped = [];
        foreach ($visits as $visit) {
            $compName = $visit->company->company_name ?? 'Unknown Company';
            $branchName = $visit->branch->branch_name ?? 'Head Office';
            $empId = $visit->employee_id;

            // 🟢 FIX: adm_regist (employee) se designation_id lekar direct array se name nikala
            $empDesigId = $visit->employee ? $visit->employee->designation_id : null;
            $designationName = ($empDesigId && isset($designationsMap[$empDesigId])) ? $designationsMap[$empDesigId] : 'N/A';

            if (!isset($grouped[$compName])) $grouped[$compName] = [];
            if (!isset($grouped[$compName][$branchName])) $grouped[$compName][$branchName] = [];
            
            if (!isset($grouped[$compName][$branchName][$empId])) {
                $grouped[$compName][$branchName][$empId] = [
                    'name' => $visit->employee ? $visit->employee->full_name : 'Unknown',
                    'designation' => $designationName,
                    'applied' => [],
                    'approved' => [],
                    'pending' => []
                ];
            }
            
            $vData = [
                'date' => \Carbon\Carbon::parse($visit->visit_date)->format('d/m/Y'),
                'desc' => htmlspecialchars($visit->description ?? 'No Description provided', ENT_QUOTES),
                'remark' => htmlspecialchars($visit->remarks ?? 'No remarks provided', ENT_QUOTES)
            ];

            // Sabhi entries "Applied" me jayengi
            $grouped[$compName][$branchName][$empId]['applied'][] = $vData;

            if ($visit->status === 'active') {
                $grouped[$compName][$branchName][$empId]['approved'][] = $vData;
            } elseif ($visit->status === 'pending') {
                $grouped[$compName][$branchName][$empId]['pending'][] = $vData;
            }
        }

        $html = '';
        foreach ($grouped as $compName => $branches) {
            $html .= '<div class="mb-4"><h5 class="fw-bold text-light bg-primary p-2 rounded shadow-sm"><i class="fas fa-building me-2"></i>' . htmlspecialchars($compName) . '</h5>';
            
            foreach ($branches as $branchName => $employees) {
                $html .= '<div class="ms-2 mb-4 mt-3"><h6 class="fw-bold text-primary border-bottom border-primary pb-1"><i class="fas fa-code-branch me-2"></i>' . htmlspecialchars($branchName) . '</h6>';
                
                $html .= '<div class="table-responsive"><table class="table table-bordered table-hover align-middle text-center mt-2">';
                $html .= '<thead class="bg-light text-uppercase" style="font-size: 13px;"><tr><th width="25%">Employee</th><th width="25%">Site Visit Applied</th><th width="25%">Site Visit Approved</th><th width="25%">Site Visit Pending</th></tr></thead><tbody>';

                foreach ($employees as $empId => $empData) {
                    $html .= '<tr>';
                    $html .= '<td class="text-start">';
                    $html .= '<div class="fw-bold text-dark fs-6">' . $empData['name'] . '</div>';
                    $html .= '<div class="text-muted small fw-semibold"><i class="fas fa-id-badge me-1"></i>' . $empData['designation'] . '</div>';
                    $html .= '</td>';

                    $buildDateStr = function($visitsArr, $btnClass) {
                        if (empty($visitsArr)) return '<span class="text-muted">-</span>';
                        $links = [];
                        foreach ($visitsArr as $v) {
                            $links[] = '<a href="javascript:void(0)" class="badge ' . $btnClass . ' text-decoration-none p-2 m-1 shadow-sm view-report-detail" data-desc="'.$v['desc'].'" data-remark="'.$v['remark'].'"><i class="fas fa-calendar-day me-1"></i>'.$v['date'].'</a>';
                        }
                        return '<div class="d-flex flex-wrap justify-content-center align-items-center">' . implode('', $links) . '<span class="ms-2 fw-bold text-dark fs-6"> = ' . count($visitsArr) . '</span></div>';
                    };

                    $html .= '<td>' . $buildDateStr($empData['applied'], 'bg-light text-dark border border-secondary') . '</td>';
                    $html .= '<td>' . $buildDateStr($empData['approved'], 'bg-success text-white') . '</td>';
                    $html .= '<td>' . $buildDateStr($empData['pending'], 'bg-warning text-dark') . '</td>';
                    
                    $html .= '</tr>';
                }
                
                $html .= '</tbody></table></div></div>';
            }
            $html .= '</div>';
        }

        return response()->json(['success' => true, 'html' => $html]);
    }

}
