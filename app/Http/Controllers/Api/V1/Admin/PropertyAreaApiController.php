<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PropertyArea;
use Illuminate\Http\Request;

class PropertyAreaApiController extends Controller
{
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
       $query = PropertyArea::with(['company', 'branch', 'project', 'category.propertyType.phase']);
        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if (!$context->is_director && $context->branch_id) {
                $query->where('branch_id', $context->branch_id);
            }
        }

        $totalData = $query->count();
        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where('area_name', 'LIKE', "%{$search}%");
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
            'area_name' => 'required|string|max:255',
            'front' => 'required|numeric',
            'length' => 'required|numeric'
        ]);

        $hasDirect = $context->is_god || in_array('p_area_add_direct', $context->permissions);
        $status = $hasDirect ? 'active' : 'pending';

        // 🔥 FIX: 'HO_1' type values ko database ke liye NULL (Head Office) me convert karna 🔥
        $rawBranchId = $request->branch_id ? $request->branch_id[0] : ($context->branch_id ?? null);
        $finalBranchId = (is_string($rawBranchId) && str_starts_with($rawBranchId, 'HO_')) ? null : $rawBranchId;

        // Direct single insert as Master Template
        PropertyArea::create([
            'company_id' => $request->company_id ? $request->company_id[0] : ($context->company_id ?? 1),
            'branch_id' => $finalBranchId, // Yahan fixed variable pass kiya hai
            'project_id' => $request->project_id ? $request->project_id[0] : null,
            'property_category_id' => null, // Hamesha ke liye Decoupled
            'front' => $request->front,
            'length' => $request->length,
            'area_name' => $request->area_name,
            'measurement_unit' => $request->measurement_unit ?? 'Sq Ft',
            'status' => $status,
            'created_by' => $context->profile_id
        ]);

        return response()->json(['success' => true, 'message' => 'Master Area Template saved successfully!']);
    }

    public function update(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        $area = PropertyArea::findOrFail($id);
        
        if (!$context->is_god && $area->company_id != $context->company_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized Scope!'], 403);
        }

        $request->validate([
            'front'=>'required|numeric', 
            'length'=>'required|numeric', 
            'area_name' => 'required|string|max:255'
        ]);

        $area->update([
            'front' => $request->front, 
            'length' => $request->length, 
            'area_name' => $request->area_name, 
            'measurement_unit' => $request->measurement_unit ?? 'Sq Ft',
            'status' => $request->has('status') ? $request->status : $area->status
        ]);

        return response()->json(['success' => true, 'message' => 'Master Area Template updated successfully.']);
    }


    public function destroy($id) { PropertyArea::findOrFail($id)->delete(); return response()->json(['success' => true, 'message' => 'Deleted successfully.']); }
    public function bulkDelete(Request $request) { PropertyArea::whereIn('id', $request->ids)->delete(); return response()->json(['success' => true, 'message' => 'Deleted successfully!']); }
    public function approve($id) { PropertyArea::findOrFail($id)->update(['status' => 'active']); return response()->json(['success' => true, 'message' => 'Approved!']); }
    public function reject($id) { PropertyArea::findOrFail($id)->update(['status' => 'inactive']); return response()->json(['success' => true, 'message' => 'Rejected!']); }

    // 🟢 PRINT PREVIEW METHOD
    public function printPreview(Request $request)
    {
        if ($request->has('token')) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($token) { auth()->setUser($token->tokenable); }
        }
        $context = $this->getGlobalContext();
        if (!$context) return abort(401, 'Unauthorized Access.');

        $query = PropertyArea::with(['company', 'branch', 'project', 'category.propertyType.phase']);
        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if (!$context->is_director && $context->branch_id) $query->where('branch_id', $context->branch_id);
        }

        $propertyAreas = $query->latest()->get();
        $company = $context->company_id ? \App\Models\Company::find($context->company_id) : null;
        $branch = $context->branch_id ? \App\Models\Branch::find($context->branch_id) : null;

        return view('admin.property_areas.print', compact('propertyAreas', 'company', 'branch'));
    }

    // 🟢 EXPORT CSV METHOD
    public function exportExcel(Request $request)
    {
        if ($request->has('token')) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($token) { auth()->setUser($token->tokenable); }
        }
        $context = $this->getGlobalContext();
        if (!$context) return abort(401, 'Unauthorized Access.');

        $query = PropertyArea::with(['company', 'branch', 'project', 'category.propertyType.phase']);
        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if (!$context->is_director && $context->branch_id) $query->where('branch_id', $context->branch_id);
        }

        $propertyAreas = $query->latest()->get();
        $fileName = 'property_areas_' . date('Y-m-d_H-i') . '.csv';

        $headers = [ "Content-type" => "text/csv", "Content-Disposition" => "attachment; filename=$fileName", "Pragma" => "no-cache", "Cache-Control" => "must-revalidate", "Expires" => "0" ];

        $callback = function() use($propertyAreas) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Area Name', 'Unit', 'Category Name', 'Type Name', 'Phase Name', 'Company', 'Branch', 'Status']);

            foreach ($propertyAreas as $row) {
                fputcsv($file, [
                    $row->id,
                    $row->area_name,
                    $row->measurement_unit,
                    $row->category ? $row->category->category_name : 'N/A',
                    ($row->category && $row->category->propertyType) ? $row->category->propertyType->type_name : 'N/A',
                    ($row->category && $row->category->propertyType && $row->category->propertyType->phase) ? $row->category->propertyType->phase->phase_name : 'N/A',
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