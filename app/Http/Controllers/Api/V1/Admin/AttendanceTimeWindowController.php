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
        }
        elseif ($context->is_director) {
            $directorMapping = DB::table('company_director')->where('director_id', $context->profile_id)->first();
            $lockedCompanyId = $directorMapping ? $directorMapping->company_id : $context->company_id;

            $companies = Company::where('id', $lockedCompanyId)->where('status', 'active')->with(['branches' => function ($q) {
                $q->where('branch_status', 'active');
            }])->get();
        }
        elseif ($context->is_employee) {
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
            'min_working_hours' => 'required|numeric'
        ]);

        $status = $hasDirect ? 'active' : 'pending';
        $today = Carbon::today()->format('Y-m-d');
        $yesterday = Carbon::yesterday()->format('Y-m-d');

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
                    // 🔥 MAGIC 1: Puraane rule ko automatically 'yesterday' pe close kar do
                    AttendanceTimeWindow::where('company_id', $companyId)
                        ->where('branch_id', $branchId)
                        ->whereNull('end_date')
                        ->update(['end_date' => $yesterday]);

                    // 🔥 Naya rule create karo jisme start_date = today ho
                    AttendanceTimeWindow::create([
                        'company_id' => $companyId,
                        'branch_id' => $branchId,
                        'login_start' => $request->login_start,
                        'login_end' => $request->login_end,
                        'late_time' => $request->late_time,
                        'logout_start' => $request->logout_start,
                        'logout_end' => $request->logout_end,
                        'min_working_hours' => $request->min_working_hours,
                        'start_date' => $today, // Naya Column Date
                        'end_date' => null,     // Naya Column Date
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
        // Sirf wahi dikhayenge jo abhi active (current) hain frontend table ke liye
        $query = AttendanceTimeWindow::with(['company', 'branch'])->whereNull('end_date');

        if ($context->is_director) {
            $directorMapping = DB::table('company_director')->where('director_id', $context->profile_id)->first();
            $query->where('company_id', $directorMapping ? $directorMapping->company_id : $context->company_id);
        } elseif ($context->is_employee) {
            $query->where('company_id', $context->company_id);
            if ($context->branch_id) $query->where('branch_id', $context->branch_id);
            else $query->whereNull('branch_id');
        }

        return response()->json(['status' => 'success', 'data' => $query->orderBy('id', 'desc')->get()]);
    }

    public function update(Request $request, $id)
    {
        // Update sirf current settings me typo theek karne ke liye hai, history break nahi karega
        $request->validate([
            'login_start' => 'required', 'login_end' => 'required', 'late_time' => 'required',
            'logout_start' => 'required', 'logout_end' => 'required', 'min_working_hours' => 'required|numeric'
        ]);

        $window = AttendanceTimeWindow::findOrFail($id);
        $window->update($request->only(['login_start', 'login_end', 'late_time', 'logout_start', 'logout_end', 'min_working_hours']));
        return response()->json(['status' => 'success', 'message' => 'Time Window Updated!']);
    }

    public function destroy($id)
    {
        // Delete karne par record udayenge nahi, bas close kar denge taaki history bachi rahe
        $window = AttendanceTimeWindow::findOrFail($id);
        $window->update(['end_date' => Carbon::yesterday()->format('Y-m-d')]);
        return response()->json(['status' => 'success', 'message' => 'Time Window Rule Closed Successfully!']);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate(['ids' => 'required|array']);
        AttendanceTimeWindow::whereIn('id', $request->ids)->update(['end_date' => Carbon::yesterday()->format('Y-m-d')]);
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
            if ($branchId) $empQuery->where('branch_id', $branchId); else $empQuery->whereNull('branch_id');
            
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
}