<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceTimeWindow;
use App\Models\Company;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Notifications\SystemAlertNotification; // NAYA: Notification ke liye
use Illuminate\Support\Facades\Notification;

class AttendanceTimeWindowController extends Controller
{
    public function getDropdownData(Request $request)
    {
        $context = $this->getGlobalContext();
        $companies = collect();

        if ($context->is_god) {
            $companies = Company::where('status', 'active')->with(['branches' => function ($q) {
                $q->where('branch_status', 'active');
            }])->get();
        } elseif ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $companies = Company::whereIn('id', !empty($allowedIds) ? $allowedIds : [0])
                ->where('status', 'active')
                ->with(['branches' => function ($q) {
                    $q->where('branch_status', 'active');
                }])->get();
        } elseif ($context->is_employee) {
            $companies = Company::where('id', $context->company_id)->where('status', 'active')->with(['branches' => function ($q) use ($context) {
                if ($context->branch_id) {
                    $q->where('id', $context->branch_id)->where('branch_status', 'active');
                } else {
                    $q->whereRaw('1 = 0');
                }
            }])->get();
        }

        $dropdownList = [];
        foreach ($companies as $comp) {
            if ($context->is_god || $context->is_director || empty($context->branch_id)) {
                $dropdownList[] = [
                    'id' => 'HO_' . $comp->id,
                    'text' => $comp->company_name . ' (Head Office)'
                ];
            }

            foreach ($comp->branches as $branch) {
                $dropdownList[] = [
                    'id' => 'BR_' . $branch->id,
                    'text' => $comp->company_name . ' - ' . $branch->branch_name
                ];
            }
        }

        return response()->json(['status' => 'success', 'data' => $dropdownList]);
    }

    public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $hasDirect = $context->is_god || $context->is_director;
        if (!$hasDirect) {
            $permissions = self::getLiveActivePermissions($user);
            $hasDirect = in_array('atten_wind_add_direct', $permissions);
            if (!$hasDirect && !in_array('atten_wind_add_request', $permissions)) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
            }
        }

        $request->validate([
            'selections' => 'required|array',
            'login_start' => 'required',
            'login_end' => 'required',
            'late_time' => 'required',
            'logout_start' => 'required',
            'logout_end' => 'required',
            'min_working_hours' => 'required|numeric',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date'
        ]);

        $status = $hasDirect ? 'active' : 'pending';

        // 🔥 FIX: Purane rule ko nayi start date se thik 1 din pehle close karna hai
        $newStartDate = Carbon::parse($request->start_date);
        $closeDate = $newStartDate->copy()->subDay()->format('Y-m-d');

        DB::beginTransaction();
        try {
            foreach ($request->selections as $selection) {
                $companyId = null;
                $branchId = null;

                if (str_starts_with($selection, 'HO_')) {
                    $companyId = str_replace('HO_', '', $selection);
                } elseif (str_starts_with($selection, 'BR_')) {
                    $branchId = str_replace('BR_', '', $selection);
                    $branch = Branch::find($branchId);
                    if ($branch) $companyId = $branch->company_id;
                }

                if ($companyId) {
                    if ($context->is_director && !$this->isCompanyAllowed($context, $companyId)) {
                        continue;
                    }

                    // Purane active/overlapping rule ko close karo (purani closed history safe rahegi)
                    AttendanceTimeWindow::where('company_id', $companyId)
                        ->where('branch_id', $branchId)
                        ->where(function ($q) use ($request) {
                            $q->whereNull('end_date')
                                ->orWhere('end_date', '>=', $request->start_date);
                        })
                        ->update(['end_date' => $closeDate]);

                    // 🔥 FIX: Naya rule user ki di hui dates ke sath save hoga, hardcoded $today nahi
                    AttendanceTimeWindow::create([
                        'company_id' => $companyId,
                        'branch_id' => $branchId,
                        'login_start' => $request->login_start,
                        'login_end' => $request->login_end,
                        'late_time' => $request->late_time,
                        'logout_start' => $request->logout_start,
                        'logout_end' => $request->logout_end,
                        'min_working_hours' => $request->min_working_hours,
                        'start_date' => $request->start_date, // User Input
                        'end_date' => $request->end_date,     // User Input
                        'status' => $status,
                        'action_by' => $user->id,
                    ]);
                }
            }
            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Time Windows Updated! Old rules preserved securely.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = AttendanceTimeWindow::with(['company', 'branch']);

        $periodStart = null;
        $periodEnd = null;
        $isFilterApplied = false;

        // 🔥 PRIORITY 1: Date Range Filter
        if ($request->filled('from_date')) {
            $periodStart = $request->from_date;
            // Agar To Date khali hai to aaj ki date le lo
            $periodEnd = $request->filled('to_date') ? $request->to_date : Carbon::today()->format('Y-m-d');
            $isFilterApplied = true;
        }
        // 🔥 PRIORITY 2: Month Filter (Agar Date Range nahi hai tabhi chalega)
        elseif ($request->filled('month')) {
            $monthStr = $request->month;
            $periodStart = Carbon::parse($monthStr . '-01')->startOfMonth()->format('Y-m-d');
            $periodEnd = Carbon::parse($monthStr . '-01')->endOfMonth()->format('Y-m-d');
            $isFilterApplied = true;
        }

        // 🔥 Data Filter Karne ka Core Logic
        if ($isFilterApplied) {
            $query->where(function ($q) use ($periodStart, $periodEnd) {
                $q->where(function ($subQ) use ($periodEnd) {
                    // Rule us waqt start ho chuka tha ya hamesha se active (NULL) tha
                    $subQ->whereNull('start_date')->orWhere('start_date', '<=', $periodEnd);
                })->where(function ($subQ) use ($periodStart) {
                    // Rule us waqt end nahi hua tha ya hamesha ke liye active (NULL) hai
                    $subQ->whereNull('end_date')->orWhere('end_date', '>=', $periodStart);
                });
            });
        } else {
            // Default View: Jo rules aaj ki date me exactly current active hain
            $query->whereNull('end_date');
        }

        // Role-based filtering same rahegi
        if ($context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
            if ($request->filled('company_id')) {
                $query->where('company_id', $request->company_id);
            }
        } elseif ($context->is_employee) {
            $query->where('company_id', $context->company_id);
            if ($context->branch_id) $query->where('branch_id', $context->branch_id);
            else $query->whereNull('branch_id');
        }

        return response()->json(['status' => 'success', 'data' => $query->orderBy('id', 'desc')->get()]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'login_start' => 'required',
            'login_end' => 'required',
            'late_time' => 'required',
            'logout_start' => 'required',
            'logout_end' => 'required',
            'min_working_hours' => 'required|numeric',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date'
        ]);

        $window = AttendanceTimeWindow::findOrFail($id);
        $context = $this->getGlobalContext();
        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $window->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }


        if ($request->has('create_new_version') && $request->create_new_version == 1) {

            // Naya version banane ke liye purana kal ki date ya start date se pehle close hoga
            $newStartDate = Carbon::parse($request->start_date);
            $closeDate = $newStartDate->copy()->subDay()->format('Y-m-d');

            DB::beginTransaction();
            try {
                // 1. 🔥 FIX: Purane rule ko sirf close karna hai, baaki details wahi rahengi
                $window->update(['end_date' => $closeDate]);

                // 2. Naya rule create karo
                AttendanceTimeWindow::create([
                    'company_id' => $window->company_id,
                    'branch_id' => $window->branch_id,
                    'login_start' => $request->login_start,
                    'login_end' => $request->login_end,
                    'late_time' => $request->late_time,
                    'logout_start' => $request->logout_start,
                    'logout_end' => $request->logout_end,
                    'min_working_hours' => $request->min_working_hours,
                    'start_date' => $request->start_date, // User Input
                    'end_date' => $request->end_date,     // User Input
                    'status' => $window->status,
                    'action_by' => auth()->user()->id,
                ]);
                DB::commit();
                return response()->json(['status' => 'success', 'message' => 'New Time Window Version Created Successfully!']);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
            }
        } else {
            // 🔥 FIX: 'Update Current' mein start_date aur end_date shamil kar diya gaya hai!
            $window->update($request->only(['login_start', 'login_end', 'late_time', 'logout_start', 'logout_end', 'min_working_hours', 'start_date', 'end_date']));
            return response()->json(['status' => 'success', 'message' => 'Current Time Window Updated!']);
        }
    }


    public function destroy($id)
    {
        // Delete karne par record udayenge nahi, bas close kar denge taaki history bachi rahe
        $window = AttendanceTimeWindow::findOrFail($id);
        $context = $this->getGlobalContext();
        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $window->company_id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }

        $window->update(['end_date' => Carbon::yesterday()->format('Y-m-d')]);
        return response()->json(['status' => 'success', 'message' => 'Time Window Rule Closed Successfully!']);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate(['ids' => 'required|array']);
        $context = $this->getGlobalContext();
        $q = AttendanceTimeWindow::whereIn('id', $request->ids);
        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $q->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }
        $q->update(['end_date' => Carbon::yesterday()->format('Y-m-d')]);

        return response()->json(['status' => 'success', 'message' => count($request->ids) . ' Time Windows closed successfully!']);
    }

    // 🔥 NAYA: EARLY DUTY OFF TRIGGER API 🔥
    public function declareEarlyOff(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'location_id' => 'required'
        ]);

        $companyId = null;
        $branchId = null;
        $locStr = '';

        if (str_starts_with($request->location_id, 'HO_')) {
            $companyId = str_replace('HO_', '', $request->location_id);
            $locStr = Company::find($companyId)->company_name ?? 'Head Office';
        } elseif (str_starts_with($request->location_id, 'BR_')) {
            $branchId = str_replace('BR_', '', $request->location_id);
            $branch = Branch::find($branchId);
            if ($branch) {
                $companyId = $branch->company_id;
                $locStr = $branch->branch_name;
            }
        }
        $context = $this->getGlobalContext();
        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $companyId)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }


        // Database Entry Check & Insert
        $exists = DB::table('early_duty_offs')->where('date', $request->date)->where('company_id', $companyId)->where('branch_id', $branchId)->exists();

        if (!$exists) {
            DB::table('early_duty_offs')->insert([
                'date' => $request->date,
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'declared_by' => auth()->user()->id,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Sabhi employees ko notify karna
            $empQuery = \App\Models\Employee::where('emp_status', 'active')->where('company_id', $companyId);
            if ($branchId) $empQuery->where('branch_id', $branchId);
            else $empQuery->whereNull('branch_id');

            $employees = $empQuery->get();
            if ($employees->isNotEmpty()) {
                Notification::send($employees, new SystemAlertNotification(
                    'Early Duty Off Declared 🚨',
                    'Duty has been closed early today for ' . $locStr . '. You can punch out now!',
                    '/employee/dashboard',
                    'fa-clock',
                    'text-danger'
                ));
            }
        }

        return response()->json(['status' => 'success', 'message' => 'Early Duty Off Declared & Notification Sent!']);
    }

    public function cancelEarlyOff(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'location_id' => 'required'
        ]);

        $companyId = null;
        $branchId = null;

        if (str_starts_with($request->location_id, 'HO_')) {
            $companyId = str_replace('HO_', '', $request->location_id);
        } elseif (str_starts_with($request->location_id, 'BR_')) {
            $branchId = str_replace('BR_', '', $request->location_id);
            $branch = Branch::find($branchId);
            if ($branch) {
                $companyId = $branch->company_id;
            }
        }

        DB::table('early_duty_offs')
            ->where('date', $request->date)
            ->where('company_id', $companyId)
            ->where('branch_id', $branchId)
            ->delete();

        return response()->json(['status' => 'success', 'message' => 'Early Duty Off has been canceled successfully!']);
    }
}
