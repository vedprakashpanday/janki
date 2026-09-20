<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PropertyEmiPlan;
use Illuminate\Http\Request;

class PropertyEmiPlanApiController extends Controller
{
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = PropertyEmiPlan::with(['company', 'branch', 'project', 'phase.project']);

        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if (!$context->is_director && $context->branch_id) $query->where('branch_id', $context->branch_id);
        }

        $totalData = $query->count();
        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where('plan_name', 'LIKE', "%{$search}%");
        }
        $totalFiltered = $query->count();

        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $query->latest()->get(),
            "permissions" => $context->permissions 
        ]);
    }

  public function store(Request $request)
    {
        $context = $this->getGlobalContext();

        $request->validate([
            'phase_id' => 'required|array',
            'plan_name' => 'required|string',
            'tenure_from' => 'required|integer|min:0',
            'tenure_to' => 'required|integer|gte:tenure_from',
            'dp_type' => 'required|in:percent,flat',
            'dp_value' => 'required|numeric|min:0',
            'start_date' => 'required|date'
        ]);

        $hasDirect = $context->is_god || in_array('p_emi_add_direct', $context->permissions);
        $status = $hasDirect ? 'active' : 'pending';
        $phases = \App\Models\Phase::whereIn('id', $request->phase_id)->get();
        $insertedCount = 0;

        foreach ($phases as $phase) {
           \App\Models\PropertyEmiPlan::create([
                'company_id' => $phase->company_id,
                'branch_id' => $phase->branch_id,
                'project_id' => $phase->project_id,
                'phase_id' => $phase->id,
                'property_category_id' => $request->property_category_id, // NAYA
                'plan_name' => $request->plan_name,
                'emi_tenure' => $request->tenure_to, // Backward compatibility
                'tenure_from' => $request->tenure_from, // NAYA
                'tenure_to' => $request->tenure_to, // NAYA
                'rate_discount_per_sqft' => $request->rate_discount_per_sqft ?? 0,
                'dp_type' => $request->dp_type, // NAYA
                'dp_value' => $request->dp_value, // NAYA\
                'downpayment_percentage' => $request->dp_type === 'percent' ? $request->dp_value : 0,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'status' => $status,
                'created_by' => $context->profile_id
            ]);
            $insertedCount++;
        }

        return response()->json(['success' => true, 'message' => "EMI Plan saved for {$insertedCount} phase(s)!"]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'plan_name' => 'required|string',
            'tenure_from' => 'required|integer|min:0',
            'tenure_to' => 'required|integer|gte:tenure_from',
            'dp_type' => 'required|in:percent,flat',
            'dp_value' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'status' => 'sometimes|in:active,inactive,pending'
        ]);

        $plan = \App\Models\PropertyEmiPlan::findOrFail($id);
        $phase = \App\Models\Phase::find($plan->phase_id);
        
        $plan->update([
            'project_id' => $phase ? $phase->project_id : $plan->project_id,
            'property_category_id' => $request->property_category_id,
            'plan_name' => $request->plan_name,
            'emi_tenure' => $request->tenure_to,
            'tenure_from' => $request->tenure_from,
            'tenure_to' => $request->tenure_to,
            'rate_discount_per_sqft' => $request->rate_discount_per_sqft ?? 0,
            'dp_type' => $request->dp_type,
            'dp_value' => $request->dp_value,
            'downpayment_percentage' => $request->dp_type === 'percent' ? $request->dp_value : 0,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'status' => $request->has('status') ? $request->status : $plan->status
        ]);

        return response()->json(['success' => true, 'message' => 'Updated successfully.']);
    }

    public function destroy($id) { PropertyEmiPlan::findOrFail($id)->delete(); return response()->json(['success' => true, 'message' => 'Deleted successfully.']); }
    public function bulkDelete(Request $request) { PropertyEmiPlan::whereIn('id', $request->ids)->delete(); return response()->json(['success' => true, 'message' => 'Deleted successfully!']); }
    public function approve($id) { PropertyEmiPlan::findOrFail($id)->update(['status' => 'active']); return response()->json(['success' => true, 'message' => 'Approved!']); }
    public function reject($id) { PropertyEmiPlan::findOrFail($id)->update(['status' => 'inactive']); return response()->json(['success' => true, 'message' => 'Rejected!']); }

    public function printPreview(Request $request)
    {
        if ($request->has('token')) { $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token); if ($token) auth()->setUser($token->tokenable); }
        $context = $this->getGlobalContext(); if (!$context) return abort(401, 'Unauthorized Access.');

        $query = PropertyEmiPlan::with(['company', 'branch', 'project', 'phase.project']);
        if (!$context->is_god) { $query->where('company_id', $context->company_id); if (!$context->is_director && $context->branch_id) $query->where('branch_id', $context->branch_id); }

        $emiPlans = $query->latest()->get();
        $company = $context->company_id ? \App\Models\Company::find($context->company_id) : null;
        $branch = $context->branch_id ? \App\Models\Branch::find($context->branch_id) : null;
        return view('admin.property_emi_plans.print', compact('emiPlans', 'company', 'branch'));
    }

    public function exportExcel(Request $request)
    {
        if ($request->has('token')) { $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token); if ($token) auth()->setUser($token->tokenable); }
        $context = $this->getGlobalContext(); if (!$context) return abort(401, 'Unauthorized Access.');

        $query = PropertyEmiPlan::with(['company', 'branch', 'project', 'phase.project']);
        if (!$context->is_god) { $query->where('company_id', $context->company_id); if (!$context->is_director && $context->branch_id) $query->where('branch_id', $context->branch_id); }

        $emiPlans = $query->latest()->get();
        $fileName = 'property_emi_plans_' . date('Y-m-d_H-i') . '.csv';
        $headers = [ "Content-type" => "text/csv", "Content-Disposition" => "attachment; filename=$fileName", "Pragma" => "no-cache", "Cache-Control" => "must-revalidate", "Expires" => "0" ];

        $callback = function() use($emiPlans) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Plan Name', 'Tenure (Months)', 'Discount/SqFt', 'Downpayment %', 'Start Date', 'End Date', 'Phase', 'Company', 'Branch', 'Status']);
            foreach ($emiPlans as $row) {
                fputcsv($file, [
                    $row->id, $row->plan_name, $row->emi_tenure, $row->rate_discount_per_sqft, $row->downpayment_percentage,
                    $row->start_date, $row->end_date ?? 'Ongoing',
                    $row->phase ? $row->phase->phase_name : 'N/A', $row->company ? $row->company->company_name : 'N/A',
                    $row->branch ? $row->branch->branch_name : 'HO', strtoupper($row->status)
                ]);
            }
            fclose($file);
        };
        return response()->stream($callback, 200, $headers);
    }
}