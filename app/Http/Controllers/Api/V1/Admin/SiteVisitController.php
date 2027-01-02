<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteVisit;
use App\Models\SiteVisitImage;
use App\Models\SiteVisitSetting;
use App\Models\Employee;
use App\Models\Company;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Project;
use App\Models\Phase;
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

        $query = SiteVisit::with([
            'company',
            'branch',
            'department',
            'designation',
            'employee',
            'project',
            'phase',
            'images'
        ])->latest();

        if (!$context->is_god) {
            if (!in_array('sv_view', $userPerms)) {
                return response()->json([
                    'draw' => intval($request->input('draw')),
                    'recordsTotal' => 0,
                    'recordsFiltered' => 0,
                    'data' => []
                ]);
            }

            if ($context->is_director) {
                $allowedIds = $this->getAllowedCompanyIds($context);
                $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [$context->company_id]);
            } elseif ($context->is_employee) {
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
        if ($request->filled('project_id')) $query->where('project_id', $request->project_id);

        // Global Month Filter & Date Filters Logic
        if ($request->filled('month_start') && $request->filled('month_end')) {
            $query->whereBetween('visit_date', [$request->month_start, $request->month_end]);
        } elseif ($request->filled('filter_month')) {
            $month = \Carbon\Carbon::parse($request->filter_month . '-01');
            $query->whereMonth('visit_date', $month->month)->whereYear('visit_date', $month->year);
        } else {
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
    // 2. STORE ACTION (With project_id & visit_time)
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
            'project_id' => 'required',
            'phase_id' => 'required',
            'customer_name' => 'required|string|max:255',
            'customer_contact_number' => 'required|string|max:20',
            'visit_date' => 'required|date',
            'visit_time' => 'required',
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
                'project_id' => $request->project_id,
                'phase_id' => $request->phase_id,
                'customer_name' => $request->customer_name,
                'customer_contact_number' => $request->customer_contact_number,
                'visit_date' => $request->visit_date,
                'visit_time' => $request->visit_time,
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
            return response()->json([
                'status' => 'success',
                'message' => $hasDirect ? 'Site Visit Added Successfully!' : 'Site Visit Requested (Pending Approval).'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $visit = SiteVisit::with([
            'company',
            'branch',
            'department',
            'designation',
            'employee',
            'project',
            'phase',
            'images'
        ])->findOrFail($id);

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
            'project_id' => $request->project_id,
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
                    SiteVisitImage::create([
                        'site_visit_id' => $visit->id,
                        'media_path' => $mediaRecord->file_path
                    ]);
                }
            }
        }

        return response()->json(['status' => 'success', 'message' => 'Site Visit Updated Successfully!']);
    }

    public function approve(Request $request, $id)
    {
        $visit = SiteVisit::findOrFail($id);
        $visit->update(['status' => 'active', 'remarks' => $request->remarks, 'approved_by' => auth()->id()]);
        return response()->json(['status' => 'success', 'message' => 'Site Visit Approved!']);
    }

    public function reject(Request $request, $id)
    {
        $visit = SiteVisit::findOrFail($id);
        $visit->update(['status' => 'inactive', 'remarks' => $request->remarks]);
        return response()->json(['status' => 'success', 'message' => 'Site Visit Rejected!']);
    }

    public function bulkDelete(Request $request)
    {
        SiteVisit::whereIn('id', $request->ids)->delete();
        return response()->json(['status' => 'success', 'message' => 'Selected Site Visits Deleted!']);
    }

    public function deleteImage($id)
    {
        $image = SiteVisitImage::findOrFail($id);
        $image->delete();
        return response()->json(['status' => 'success', 'message' => 'Image removed!']);
    }

    // ==========================================
    // 3. AUTO-FETCH CASCADING DROPDOWNS (NO TYPING REQUIRED)
    // ==========================================

    public function searchCompanyForSV(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = Company::where('status', 'active');

        if ($context && !$context->is_god) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            if (!empty($allowedIds)) {
                $query->whereIn('id', $allowedIds);
            } elseif (!empty($context->company_id)) {
                $query->where('id', $context->company_id);
            }
        }

        if ($request->filled('q')) {
            $query->where('company_name', 'LIKE', "%{$request->q}%");
        }

        $companies = $query->orderBy('company_name', 'asc')->get(['id', 'company_name']);
        return response()->json(['data' => $companies]);
    }

    public function searchBranchForSV(Request $request)
    {
        $query = Branch::where('company_id', $request->company_id)
            ->where('branch_status', 'active');

        if ($request->filled('q')) {
            $query->where('branch_name', 'LIKE', "%{$request->q}%");
        }

        $branches = $query->orderBy('branch_name', 'asc')->get(['id', 'branch_name']);
        $branches->prepend(['id' => 'null', 'branch_name' => 'Head Office (By Default)']);

        return response()->json(['data' => $branches]);
    }

    public function searchDepartmentForSV(Request $request)
    {
        $branchId = ($request->branch_id === 'null' || $request->branch_id === '' || $request->branch_id === null) ? null : $request->branch_id;

        $query = Department::where('status', 'active');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if ($branchId !== null) {
            $query->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)->orWhereNull('branch_id');
            });
        } else {
            $query->whereNull('branch_id');
        }

        if ($request->filled('q')) {
            $query->where('department_name', 'LIKE', "%{$request->q}%");
        }

        $departments = $query->orderBy('department_name', 'asc')->get(['id', 'department_name']);
        return response()->json(['data' => $departments]);
    }

    public function searchDesignationForSV(Request $request)
    {
        $query = Designation::query();

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('q')) {
            $query->where('designation_name', 'LIKE', "%{$request->q}%");
        }

        $designations = $query->orderBy('designation_name', 'asc')->get(['id', 'designation_name']);
        return response()->json(['data' => $designations]);
    }

    public function searchEmployeeForSV(Request $request)
    {
        $branchId = ($request->branch_id === 'null' || $request->branch_id === '' || $request->branch_id === null) ? null : $request->branch_id;

        $query = Employee::where('emp_status', 'active');

        if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
        if ($request->filled('department_id')) $query->where('department_id', $request->department_id);
        if ($request->filled('designation_id')) $query->where('designation_id', $request->designation_id);

        $query->where(function ($sq) use ($branchId) {
            if ($branchId === null) {
                $sq->whereNull('branch_id');
            } else {
                $sq->where('branch_id', $branchId);
            }
        });

        if ($request->filled('q')) {
            $query->where('full_name', 'LIKE', "%{$request->q}%");
        }

        $employees = $query->orderBy('full_name', 'asc')->get(['id', 'full_name', 'member_id']);
        return response()->json(['data' => $employees]);
    }

    public function searchProjectForSV(Request $request)
    {
        $branchId = ($request->branch_id === 'null' || $request->branch_id === '' || $request->branch_id === null) ? null : $request->branch_id;

        $query = Project::where('status', 'active');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        // Branch select hone par us branch ke + Head Office (branch_id NULL) projects dono dikhenge
        if ($branchId !== null) {
            $query->where(function ($sq) use ($branchId) {
                $sq->where('branch_id', $branchId)->orWhereNull('branch_id');
            });
        } else {
            $query->whereNull('branch_id');
        }

        if ($request->filled('q')) {
            $query->where('project_name', 'LIKE', "%{$request->q}%");
        }

        $projects = $query->orderBy('project_name', 'asc')->get(['id', 'project_name']);
        return response()->json(['data' => $projects]);
    }

    public function searchPhaseForSV(Request $request)
    {
        $query = Phase::where('status', 'active');

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        } elseif ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if ($request->filled('q')) {
            $query->where('phase_name', 'LIKE', "%{$request->q}%");
        }

        $phases = $query->orderBy('phase_name', 'asc')->get(['id', 'phase_name']);
        return response()->json(['data' => $phases]);
    }

    // ==========================================
    // 4. STATS, SCHEDULED CUSTOMERS, DATE VALIDATION & REPORT
    // ==========================================
    public function calculateStats(Request $request)
    {
        $empId = $request->employee_id;
        $start = $request->month_start;
        $end = $request->month_end;

        if (!$empId || !$start || !$end) {
            return response()->json(['status' => 'error', 'message' => 'Missing parameters']);
        }

        $allVisits = SiteVisit::where('employee_id', $empId)
            ->whereBetween('visit_date', [$start, $end])
            ->orderBy('visit_date', 'asc')->get();

        $totalVisits = $allVisits->count();
        $totalAmount = 0;

        $vNum = 1;
        foreach ($allVisits as $visit) {
            $setting = SiteVisitSetting::where('min_visits', '<=', $vNum)
                ->where(function ($q) use ($vNum) {
                    $q->whereNull('max_visits')->orWhere('max_visits', '>=', $vNum);
                })
                ->where('start_date', '<=', $visit->visit_date)
                ->orderBy('start_date', 'desc')->first();
            if ($setting) $totalAmount += $setting->amount;
            $vNum++;
        }

        $apprVisits = SiteVisit::where('employee_id', $empId)
            ->where('status', 'active')
            ->whereBetween('visit_date', [$start, $end])
            ->orderBy('visit_date', 'asc')->get();

        $approvedVisits = $apprVisits->count();
        $approvedAmount = 0;

        $aNum = 1;
        foreach ($apprVisits as $visit) {
            $setting = SiteVisitSetting::where('min_visits', '<=', $aNum)
                ->where(function ($q) use ($aNum) {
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

    public function fetchScheduledCustomers(Request $request)
    {
        $date = $request->visit_date;
        $assigneeId = $request->employee_id ?? auth()->id();

        if (!$date || !$assigneeId) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $customers = DB::table('telecaller_allocations')
            ->join('interested_customers', 'telecaller_allocations.customer_id', '=', 'interested_customers.id')
            ->whereDate('telecaller_allocations.followup_date', $date)
            ->where('telecaller_allocations.assignee_id', $assigneeId)
            ->where('telecaller_allocations.call_status', 'Site Visit Scheduled')
            ->select('interested_customers.id', 'interested_customers.cust_name', 'interested_customers.mobile')
            ->distinct()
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

        if ($visitDate->gte($today)) {
            return response()->json(['valid' => true]);
        }

        $employee = Employee::find($request->employee_id);
        if (!$employee) return response()->json(['valid' => false, 'message' => 'Employee not found.']);

        $customOffDay = $employee->weekly_off_day ?: 'Tuesday';
        $offStart = $employee->weekly_off_start_date;
        $offEnd = $employee->weekly_off_end_date;

        $searchStartDate = $today->copy()->subDays(60);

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
                if (is_array($dates)) {
                    foreach ($dates as $d) $leaveDates[] = $d;
                }
            } else {
                $lStart = \Carbon\Carbon::parse($leave->approved_start_datetime)->startOfDay();
                $lEnd = \Carbon\Carbon::parse($leave->approved_end_datetime)->startOfDay();
                $period = \Carbon\CarbonPeriod::create($lStart, $lEnd);
                foreach ($period as $dt) $leaveDates[] = $dt->format('Y-m-d');
            }
        }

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

            if (!$isWeeklyOff && !$isHoliday && !$isLeave) {
                $workingDaysCount++;
            }
        }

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

        if (!$context->is_god && !$context->is_director && !in_array('sv_appr', $userPerms) && !in_array('sv_rej', $userPerms)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to view this report!'], 403);
        }

        $query = SiteVisit::with(['company', 'branch', 'employee'])->latest();

        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if (!empty($context->branch_id)) {
                $query->where('branch_id', $context->branch_id);
            }
        }

        if ($request->filled('filter_company_id')) $query->where('company_id', $request->filter_company_id);
        if ($request->filled('filter_branch_id') && $request->filter_branch_id !== 'null') $query->where('branch_id', $request->filter_branch_id);
        if ($request->filled('filter_department_id')) $query->where('department_id', $request->filter_department_id);
        if ($request->filled('filter_designation_id')) $query->where('designation_id', $request->filter_designation_id);
        if ($request->filled('filter_employee_id')) $query->where('employee_id', $request->filter_employee_id);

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

        $designationsMap = DB::table('designations')->pluck('designation_name', 'id')->toArray();

        $grouped = [];
        foreach ($visits as $visit) {
            $compName = $visit->company->company_name ?? 'Unknown Company';
            $branchName = $visit->branch->branch_name ?? 'Head Office';
            $empId = $visit->employee_id;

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

                    $buildDateStr = function ($visitsArr, $btnClass) {
                        if (empty($visitsArr)) return '<span class="text-muted">-</span>';
                        $links = [];
                        foreach ($visitsArr as $v) {
                            $links[] = '<a href="javascript:void(0)" class="badge ' . $btnClass . ' text-decoration-none p-2 m-1 shadow-sm view-report-detail" data-desc="' . $v['desc'] . '" data-remark="' . $v['remark'] . '"><i class="fas fa-calendar-day me-1"></i>' . $v['date'] . '</a>';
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
