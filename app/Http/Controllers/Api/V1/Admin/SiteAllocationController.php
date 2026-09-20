<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteAllocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SiteAllocationController extends Controller
{
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = SiteAllocation::with(['company', 'branch', 'employee'])->latest();

        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if ($context->is_employee) {
                $query->where('employee_id', $context->profile_id);
            }
        }

        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('full_name', 'LIKE', "%{$search}%")
                  ->orWhere('member_id', 'LIKE', "%{$search}%");
            });
        }

        $totalData = SiteAllocation::count();
        $totalFiltered = $query->count();

        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        return response()->json([
            "draw"            => intval($request->input('draw', 0)),
            "recordsTotal"    => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data"            => $query->get()
        ]);
    }

    public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        
        $request->validate([
            'employee_ids' => 'required|array',
            'incharge_types' => 'required|array',
            'allowed_categories' => 'required|array',
        ]);

        $userPerms = \App\Http\Controllers\Controller::getLiveActivePermissions(auth()->user());
        $hasDirect = $context->is_god || in_array('site_add_direct', $userPerms);
        
        $finalStatus = $hasDirect ? 'active' : 'pending';

        DB::beginTransaction();
        try {
            $companyIds = $context->is_god && $request->has('company_ids') 
                            ? $request->company_ids 
                            : [$context->company_id];

            $branchIds = $request->branch_ids ?? ['HO'];

            foreach ($companyIds as $compId) {
                foreach ($branchIds as $bId) {
                    $finalBranchId = ($bId === 'HO' || empty($bId)) ? null : $bId;

                    foreach ($request->employee_ids as $empId) {
                        SiteAllocation::updateOrCreate(
                            [
                                'company_id' => $compId,
                                'branch_id' => $finalBranchId,
                                'employee_id' => $empId,
                            ],
                            [
                                'incharge_types' => $request->incharge_types, 
                                'allowed_categories' => $request->allowed_categories,
                                'status' => $finalStatus
                            ]
                        );
                    }
                }
            }

            DB::commit();
            $msg = $hasDirect ? 'Site Incharge Assigned Successfully!' : 'Incharge Request Submitted for Approval!';
            return response()->json(['status' => 'success', 'message' => $msg]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function bulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        $ids = $request->ids;

        if (empty($ids)) return response()->json(['status' => 'error', 'message' => 'No records selected!'], 400);

        $query = SiteAllocation::whereIn('id', $ids);
        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
        }

        $query->delete();
        return response()->json(['status' => 'success', 'message' => 'Allocations deleted successfully!']);
    }

    public function show($id)
    {
        $context = $this->getGlobalContext();
        $allocation = SiteAllocation::with(['company', 'branch', 'employee'])->findOrFail($id);
        
        if (!$context->is_god && $allocation->company_id != $context->company_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access'], 403);
        }
        
        return response()->json(['status' => 'success', 'data' => $allocation]);
    }

    public function update(Request $request, $id)
    {
        $allocation = SiteAllocation::findOrFail($id);
        
        $request->validate([
            'incharge_types' => 'required|array',
            'allowed_categories' => 'required|array',
            'company_ids' => 'required|array',
            'branch_ids' => 'required|array',
            'employee_ids' => 'required|array',
            'status' => 'required|in:active,inactive', // 🔥 Status Validation
        ]);

        $allocation->update([
            'company_id' => $request->company_ids[0],
            'branch_id' => $request->branch_ids[0] === 'HO' ? null : $request->branch_ids[0],
            'employee_id' => $request->employee_ids[0],
            'incharge_types' => $request->incharge_types,
            'allowed_categories' => $request->allowed_categories,
            'status' => $request->status, // 🔥 Status Update
        ]);

        return response()->json(['status' => 'success', 'message' => 'Site Allocation Updated Successfully!']);
    }

    public function printPreview($id)
    {
        $context = $this->getGlobalContext();
        $allocation = SiteAllocation::with(['company', 'branch', 'employee'])->findOrFail($id);
        
        if (!$context->is_god && $allocation->company_id != $context->company_id) {
            abort(403, 'Unauthorized Access!');
        }

        return view('admin.site_allocations.print_allocation', compact('allocation'));
    }

    public function getSiteEmployees(Request $request)
    {
        $companyId = $request->company_id;
        $branchId = $request->branch_id;

        // 1. Departments table se 'site' se miltajulte active departments ki IDs nikalna
        $deptQuery = \App\Models\Department::where('department_name', 'LIKE', '%site%')
            ->where('status', 'active');

        if (!empty($companyId)) {
            $deptQuery->where(function ($q) use ($companyId) {
                $q->whereNull('company_ids')
                  ->orWhereJsonContains('company_ids', 'all')
                  ->orWhereJsonContains('company_ids', (string)$companyId)
                  ->orWhereJsonContains('company_ids', (int)$companyId);
            });
        }

        if (!empty($branchId) && $branchId !== 'null' && $branchId !== 'HO') {
            $deptQuery->where(function ($q) use ($branchId) {
                $q->whereJsonContains('branch_ids', 'all')
                  ->orWhereJsonContains('branch_ids', (string)$branchId)
                  ->orWhereJsonContains('branch_ids', (int)$branchId);
            });
        } elseif ($branchId === 'HO') {
            $deptQuery->where(function ($q) {
                $q->whereNull('branch_ids')
                  ->orWhereJsonContains('branch_ids', null)
                  ->orWhereJsonContains('branch_ids', 'all');
            });
        }

        $siteDeptIds = $deptQuery->pluck('id')->toArray();

        // 2. Adm_regist (Employee) table se wahi employees lana jinki department_id in IDs se match kare
        $employees = [];
        if (!empty($siteDeptIds)) {
            $empQuery = \App\Models\Employee::where('emp_status', 'active')
                ->whereIn('department_id', $siteDeptIds);

            if (!empty($companyId)) {
                $empQuery->where('company_id', $companyId);
            }

            if (!empty($branchId) && $branchId !== 'null') {
                if ($branchId === 'HO' || str_starts_with($branchId, 'HO_')) {
                    $empQuery->where(function ($q) {
                        $q->whereNull('branch_id')->orWhere('branch_id', '');
                    });
                } else {
                    $empQuery->where('branch_id', $branchId);
                }
            }

            $employees = $empQuery->get(['id', 'full_name', 'member_id']);
        }

        return response()->json(['status' => 'success', 'data' => $employees]);
    }

}