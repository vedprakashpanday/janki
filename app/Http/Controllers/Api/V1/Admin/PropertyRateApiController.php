<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PropertyRate;
use Illuminate\Http\Request;

class PropertyRateApiController extends Controller
{
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        // 🔥 FIX: Area ki jagah direct propertyType, category aur subType ko eager load kiya
        $query = PropertyRate::with(['company', 'branch', 'project', 'propertyType.phase', 'category', 'subType']);

        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if (!$context->is_director && $context->branch_id) {
                $query->where('branch_id', $context->branch_id);
            }
        }

        $totalData = $query->count();
        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where('rate_amount', 'LIKE', "%{$search}%");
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
            // 🔥 FIX: Area hatakar Category ko primary identifier banaya
            'property_category_id' => 'required|array',
            'property_category_id.*' => 'integer',
            'rate_amount' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date'
        ]);

        $hasDirect = $context->is_god || in_array('p_rate_add_direct', $context->permissions);
        $status = $hasDirect ? 'active' : 'pending';

        $categories = \App\Models\PropertyCategory::with('propertyType')->whereIn('id', $request->property_category_id)->get();
        $insertedCount = 0;

        foreach ($categories as $category) {
            if (!$context->is_god) {
                if ($category->company_id != $context->company_id) continue;
                if (!$context->is_director && $context->branch_id && $category->branch_id != $context->branch_id) continue;
            }

            PropertyRate::create([
                'company_id' => $category->company_id,
                'branch_id' => $category->branch_id,
                'project_id' => $category->project_id, 
                'property_type_id' => $category->property_type_id,
                'property_category_id' => $category->id,
                'property_sub_type_id' => $request->property_sub_type_id, // Villa ke case me aayega, Plot me null
                'rate_amount' => $request->rate_amount,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'status' => $status,
                'created_by' => $context->profile_id
            ]);
            $insertedCount++;
        }

        if ($insertedCount === 0) return response()->json(['success' => false, 'message' => 'Unauthorized Scope or Invalid Categories!'], 403);

        return response()->json(['success' => true, 'message' => $hasDirect ? "Rate saved for {$insertedCount} product(s)!" : 'Request submitted.']);
    }

   public function update(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        $rate = PropertyRate::findOrFail($id);
        
        if (!$context->is_god && $rate->company_id != $context->company_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized Scope!'], 403);
        }

        $request->validate([
            'property_category_id' => 'required|array', 
            'rate_amount' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'sometimes|in:active,inactive,pending' 
        ]);
        
        $catId = $request->property_category_id[0] ?? null;
        $category = \App\Models\PropertyCategory::find($catId);

        $rate->update([
            'company_id' => $category ? $category->company_id : $rate->company_id,
            'branch_id' => $category ? $category->branch_id : $rate->branch_id,
            'project_id' => $category ? $category->project_id : $rate->project_id, 
            'property_type_id' => $category ? $category->property_type_id : $rate->property_type_id,
            'property_category_id' => $category ? $category->id : $rate->property_category_id,
            'property_sub_type_id' => $request->property_sub_type_id, 
            'rate_amount' => $request->rate_amount,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'status' => $request->has('status') ? $request->status : $rate->status
        ]);

        return response()->json(['success' => true, 'message' => 'Updated successfully.']);
    }

    public function destroy($id) { PropertyRate::findOrFail($id)->delete(); return response()->json(['success' => true, 'message' => 'Deleted successfully.']); }
    public function bulkDelete(Request $request) { PropertyRate::whereIn('id', $request->ids)->delete(); return response()->json(['success' => true, 'message' => 'Deleted successfully!']); }
    public function approve($id) { PropertyRate::findOrFail($id)->update(['status' => 'active']); return response()->json(['success' => true, 'message' => 'Approved!']); }
    public function reject($id) { PropertyRate::findOrFail($id)->update(['status' => 'inactive']); return response()->json(['success' => true, 'message' => 'Rejected!']); }

    public function printPreview(Request $request)
    {
        if ($request->has('token')) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($token) { auth()->setUser($token->tokenable); }
        }
        $context = $this->getGlobalContext();
        if (!$context) return abort(401, 'Unauthorized Access.');

        $query = PropertyRate::with(['company', 'branch', 'project', 'propertyType.phase', 'category', 'subType']);

        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if (!$context->is_director && $context->branch_id) $query->where('branch_id', $context->branch_id);
        }

        $propertyRates = $query->latest()->get();
        $company = $context->company_id ? \App\Models\Company::find($context->company_id) : null;
        $branch = $context->branch_id ? \App\Models\Branch::find($context->branch_id) : null;

        return view('admin.property_rates.print', compact('propertyRates', 'company', 'branch'));
    }

    public function exportExcel(Request $request)
    {
        if ($request->has('token')) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($token) { auth()->setUser($token->tokenable); }
        }
        $context = $this->getGlobalContext();
        if (!$context) return abort(401, 'Unauthorized Access.');

        $query = PropertyRate::with(['company', 'branch', 'project', 'propertyType.phase', 'category', 'subType']);
        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if (!$context->is_director && $context->branch_id) $query->where('branch_id', $context->branch_id);
        }

        $propertyRates = $query->latest()->get();
        $fileName = 'property_rates_' . date('Y-m-d_H-i') . '.csv';

        $headers = [ "Content-type" => "text/csv", "Content-Disposition" => "attachment; filename=$fileName", "Pragma" => "no-cache", "Cache-Control" => "must-revalidate", "Expires" => "0" ];

        $callback = function() use($propertyRates) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Rate Amount', 'Start Date', 'End Date', 'Product Type', 'Category', 'Sub Type', 'Phase', 'Company', 'Branch', 'Status']);

            foreach ($propertyRates as $row) {
                fputcsv($file, [
                    $row->id,
                    $row->rate_amount,
                    $row->start_date,
                    $row->end_date ?? 'Ongoing',
                    $row->propertyType ? $row->propertyType->type_name : 'N/A',
                    $row->category ? $row->category->category_name : 'N/A',
                    $row->subType ? $row->subType->sub_type_name : 'N/A',
                    ($row->propertyType && $row->propertyType->phase) ? $row->propertyType->phase->phase_name : 'N/A',
                    $row->company ? $row->company->company_name : 'N/A',
                    $row->branch ? $row->branch->branch_name : 'Head Office',
                    strtoupper($row->status)
                ]);
            }
            fclose($file);
        };
        return response()->stream($callback, 200, $headers);
    }
}