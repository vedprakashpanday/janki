<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PropertySubType;
use Illuminate\Http\Request;

class PropertySubTypeApiController extends Controller
{
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = PropertySubType::with(['category.propertyType.phase', 'category.propertyType.company', 'category.propertyType.project']);

        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
        }

        $totalData = $query->count();
        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where('sub_type_name', 'LIKE', "%{$search}%");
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
        $request->validate([
            'property_category_id' => 'required|integer',
            'sub_type_name' => 'required|string|max:255'
        ]);

        $context = $this->getGlobalContext();
        
        // Category ke zariye parent details nikalenge
        $category = \App\Models\PropertyCategory::with('propertyType')->find($request->property_category_id);
        
        PropertySubType::create([
            'company_id' => $category->propertyType->company_id,
            'branch_id' => $category->propertyType->branch_id,
            'project_id' => $category->propertyType->project_id,
            'property_category_id' => $request->property_category_id,
            'sub_type_name' => $request->sub_type_name,
            'status' => 'active',
            'created_by' => $context->profile_id
        ]);

        return response()->json(['success' => true, 'message' => 'Sub Type added successfully!']);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'property_category_id' => 'required|integer',
            'sub_type_name' => 'required|string|max:255',
            'status' => 'sometimes|in:active,inactive,pending'
        ]);

        $category = \App\Models\PropertyCategory::with('propertyType')->find($request->property_category_id);
        $subType = PropertySubType::findOrFail($id);
        
        $subType->update([
            'company_id' => $category->propertyType->company_id,
            'branch_id' => $category->propertyType->branch_id,
            'project_id' => $category->propertyType->project_id,
            'property_category_id' => $request->property_category_id,
            'sub_type_name' => $request->sub_type_name,
            'status' => $request->has('status') ? $request->status : $subType->status
        ]);

        return response()->json(['success' => true, 'message' => 'Sub Type updated successfully!']);
    }

    public function destroy($id) { PropertySubType::findOrFail($id)->delete(); return response()->json(['success' => true, 'message' => 'Deleted!']); }
    public function bulkDelete(Request $request) { PropertySubType::whereIn('id', $request->ids)->delete(); return response()->json(['success' => true, 'message' => 'Deleted!']); }
    public function approve($id) { PropertySubType::findOrFail($id)->update(['status' => 'active']); return response()->json(['success' => true, 'message' => 'Activated!']); }
    public function reject($id) { PropertySubType::findOrFail($id)->update(['status' => 'inactive']); return response()->json(['success' => true, 'message' => 'Deactivated!']); }
}