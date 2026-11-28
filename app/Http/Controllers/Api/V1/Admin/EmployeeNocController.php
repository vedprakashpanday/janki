<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeNoc;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class EmployeeNocController extends Controller
{
    private function hasPerm($context, $action, $isDirectory = false)
    {
        if (!$context) return false;
        if ($context->is_god) return true;
        $perms = $context->permissions ?? [];
        $prefix = $isDirectory ? 'emp_noc_dir_' : 'emp_noc_';
        
        return in_array($prefix . $action, $perms) 
            || in_array('emp_noc_' . $action, $perms) 
            || in_array('emp_noc_dir_' . $action, $perms);
    }

    private function generateReferenceNo()
    {
        $prefix = 'ABDPL-NOC/';
        $lastNoc = EmployeeNoc::withTrashed()
            ->where('reference_no', 'LIKE', $prefix . '%')
            ->orderByRaw('LENGTH(reference_no) DESC')
            ->orderBy('reference_no', 'desc')
            ->first();

        $nextSeq = 1;
        if ($lastNoc) {
            $lastSeq = (int) str_replace($prefix, '', $lastNoc->reference_no);
            $nextSeq = $lastSeq + 1;
        }
        return $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);
    }

    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $isDir = $request->input('time_scope') === 'all_time';
        $requiredPerm = $isDir ? 'emp_noc_dir_view' : 'emp_noc_view';

        if (!$context->is_god && !in_array($requiredPerm, $context->permissions ?? [])) {
            return response()->json([
                "draw" => intval($request->input('draw')),
                "recordsTotal" => 0,
                "recordsFiltered" => 0,
                "data" => [],
                "user_context" => [
                    "is_god" => $context->is_god,
                    "permissions" => $context->permissions ?? []
                ]
            ]);
        }

        $query = EmployeeNoc::with(['employee', 'company', 'branch', 'department', 'designation', 'creator']);

        // GBAC Scope Checking
        if (!$context->is_god) {
            if ($context->is_director) {
                $query->where('company_id', $context->company_id);
            } else {
                $query->where('branch_id', $context->branch_id);
            }
        }

        // Time Scope Filter (Daily vs Directory)
        if (!$isDir) {
            $query->whereDate('created_at', Carbon::today()->toDateString());
        }

        if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
        if ($request->filled('branch_id')) $query->where('branch_id', $request->branch_id);
        if ($request->filled('department_id')) $query->where('department_id', $request->department_id);

        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'LIKE', "%{$search}%")
                  ->orWhereHas('employee', function ($subQ) use ($search) {
                      $subQ->where('full_name', 'LIKE', "%{$search}%")
                           ->orWhere('member_id', 'LIKE', "%{$search}%");
                  });
            });
        }

        $totalData = EmployeeNoc::count();
        $totalFiltered = $query->count();

        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $query->latest()->get(),
            // 🔥 Frontend ke liye direct permissions & admin flag bhej rahe hain
            "user_context" => [
                "is_god" => $context->is_god,
                "permissions" => $context->permissions ?? []
            ]
        ]);
    }

    public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        $perms = $context->permissions ?? [];

        $canDirect = $context->is_god || in_array('emp_noc_add_direct', $perms) || in_array('emp_noc_dir_add_direct', $perms);
        $canRequest = in_array('emp_noc_add_request', $perms) || in_array('emp_noc_dir_add_request', $perms);

        if (!$canDirect && !$canRequest) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have permission to create NOC.'], 403);
        }

        $request->validate([
            'employee_id' => 'required',
            'creation_date' => 'required|date',
            'job_separation_date' => 'required|date',
            'reasons' => 'required|array'
        ]);

        $status = $canDirect ? 'active' : 'pending';

        DB::beginTransaction();
        try {
            $noc = new EmployeeNoc();
            $noc->reference_no = $this->generateReferenceNo();
            $noc->creation_date = $request->creation_date;
            $noc->job_separation_date = $request->job_separation_date;
            $noc->company_id = $request->company_id;
            $noc->branch_id = $request->branch_id ?: null;
            $noc->department_id = $request->department_id;
            $noc->designation_id = $request->designation_id;
            $noc->employee_id = $request->employee_id;
            $noc->created_by = auth()->id();
            $noc->reasons = $request->reasons;
            $noc->status = $status;

            if ($status === 'active') {
                Employee::where('id', $request->employee_id)->update(['emp_status' => 'inactive']);
            }

            $noc->save();
            DB::commit();

            $msg = $status === 'active' 
                ? 'NOC Generated Successfully! Reference ID: ' . $noc->reference_no 
                : 'NOC Request Submitted (Pending Approval)! Reference ID: ' . $noc->reference_no;

            return response()->json(['status' => 'success', 'message' => $msg]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $noc = EmployeeNoc::with(['employee', 'company', 'branch', 'department', 'designation'])->findOrFail($id);
        return response()->json(['status' => 'success', 'data' => $noc]);
    }

    public function update(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        if (!$this->hasPerm($context, 'edit')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to edit NOC!'], 403);
        }

        $request->validate([
            'creation_date' => 'required|date',
            'job_separation_date' => 'required|date',
            'reasons' => 'required|array'
        ]);

        try {
            $noc = EmployeeNoc::findOrFail($id);
            $noc->creation_date = $request->creation_date;
            $noc->job_separation_date = $request->job_separation_date;
            if ($request->filled('company_id')) $noc->company_id = $request->company_id;
            $noc->branch_id = $request->branch_id ?: null;
            if ($request->filled('department_id')) $noc->department_id = $request->department_id;
            if ($request->filled('designation_id')) $noc->designation_id = $request->designation_id;
            $noc->reasons = $request->reasons;
            $noc->save();

            return response()->json(['status' => 'success', 'message' => 'NOC Updated Successfully!']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // 🔥 NAYA: Approve / Reject Status Update Method (appr & rej) 🔥
    public function updateStatus(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        $request->validate(['status' => 'required|in:active,inactive']);

        $actionRequired = $request->status === 'active' ? 'appr' : 'rej';
        if (!$this->hasPerm($context, $actionRequired)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You do not have permission for this action.'], 403);
        }

        DB::beginTransaction();
        try {
            $noc = EmployeeNoc::findOrFail($id);
            $noc->status = $request->status;
            $noc->save();

            // Agar NOC approve (active) ho gaya hai, toh employee ko inactive (separated) mark karein
            if ($request->status === 'active') {
                Employee::where('id', $noc->employee_id)->update(['emp_status' => 'inactive']);
            }

            DB::commit();
            $msg = $request->status === 'active' ? 'NOC Approved Successfully!' : 'NOC Rejected (Marked Inactive)!';
            return response()->json(['status' => 'success', 'message' => $msg]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        $context = $this->getGlobalContext();
        if (!$this->hasPerm($context, 'delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to delete NOC!'], 403);
        }

        try {
            $noc = EmployeeNoc::findOrFail($id);
            if ($context->is_god) {
                $noc->forceDelete();
                $msg = 'NOC Permanently Deleted!';
            } else {
                $noc->delete();
                $msg = 'NOC Moved to Trash (Soft Deleted)!';
            }
            return response()->json(['status' => 'success', 'message' => $msg]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function bulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$this->hasPerm($context, 'delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to delete NOCs!'], 403);
        }

        $ids = $request->ids;
        if (empty($ids) || !is_array($ids)) {
            return response()->json(['status' => 'error', 'message' => 'No records selected!'], 400);
        }

        try {
            $nocs = EmployeeNoc::whereIn('id', $ids)->get();
            foreach ($nocs as $noc) {
                if ($context->is_god) {
                    $noc->forceDelete();
                } else {
                    $noc->delete();
                }
            }
            $msg = $context->is_god 
                ? count($nocs) . ' NOC(s) Permanently Deleted!' 
                : count($nocs) . ' NOC(s) Deleted!';

            return response()->json(['status' => 'success', 'message' => $msg]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function printPreview(Request $request, $id)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) auth()->login($accessToken->tokenable);
        }

        $context = $this->getGlobalContext();
        if (!$context || !$this->hasPerm($context, 'print')) {
            return response("Unauthorized Access! You do not have Print permission.", 403);
        }

        $noc = EmployeeNoc::with(['employee', 'creator', 'company', 'branch', 'department', 'designation'])->findOrFail($id);
        
        $doj = Carbon::parse($noc->employee->doj);
        $dol = Carbon::parse($noc->job_separation_date);
        $total_working_days = $doj->diffInDays($dol);

        return view('admin.employee_noc.print', compact('noc', 'total_working_days'));
    }

    public function getEmployeesByFilter(Request $request)
    {
        $query = DB::table('adm_regist')
            ->where('company_id', $request->company_id)
            ->where('department_id', $request->department_id)
            ->where('designation_id', $request->designation_id);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        } else {
            $query->whereNull('branch_id');
        }

        $employees = $query->select('id', 'full_name', 'member_id')->get();

        return response()->json(['status' => 'success', 'data' => $employees]);
    }
}