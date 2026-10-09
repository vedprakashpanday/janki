<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\MapEntity;
use Illuminate\Http\Request;

class MapEntityApiController extends Controller
{
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = MapEntity::with(['company', 'branch', 'project', 'phase.project']);

        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if (!$context->is_director && $context->branch_id) {
                $query->where('branch_id', $context->branch_id);
            }
        }

        $totalData = $query->count();
        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where('entity_name', 'LIKE', "%{$search}%");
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
            'phase_id' => 'required|integer',
            'entity_name' => 'required|string|max:255',
            'bg_color' => 'required|string|max:20',
            'text_color' => 'required|string|max:20',
        ]);

        $phase = \App\Models\Phase::findOrFail($request->phase_id);

        // Security / Approval Check
        $hasDirect = $context->is_god || in_array('map_entity_add_direct', $context->permissions ?? []);
        $status = $hasDirect ? 'active' : 'pending';

        MapEntity::create([
            'company_id' => $phase->company_id,
            'branch_id' => $phase->branch_id,
            'project_id' => $phase->project_id, // 👈 Project ID added
            'phase_id' => $phase->id,
            'entity_name' => $request->entity_name,
            'bg_color' => $request->bg_color,
            'text_color' => $request->text_color,
            'status' => $status,
            'created_by' => $context->profile_id
        ]);

        return response()->json(['success' => true, 'message' => $hasDirect ? 'Map Entity saved successfully!' : 'Request submitted.']);
    }

    public function update(Request $request, $id)
    {
        $entity = MapEntity::findOrFail($id);
        $request->validate([
            'entity_name' => 'required|string|max:255',
            'bg_color' => 'required|string|max:20',
            'text_color' => 'required|string|max:20',
        ]);

        $entity->update([
            'project_id' => $request->project_id,
            'entity_name' => $request->entity_name,
            'bg_color' => $request->bg_color,
            'text_color' => $request->text_color,
        ]);

        return response()->json(['success' => true, 'message' => 'Updated successfully.']);
    }

    public function destroy($id)
    {
        MapEntity::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Deleted successfully.']);
    }
    public function bulkDelete(Request $request)
    {
        MapEntity::whereIn('id', $request->ids)->delete();
        return response()->json(['success' => true, 'message' => 'Deleted successfully!']);
    }
    public function approve($id)
    {
        MapEntity::findOrFail($id)->update(['status' => 'active']);
        return response()->json(['success' => true, 'message' => 'Approved!']);
    }
    public function reject($id)
    {
        MapEntity::findOrFail($id)->update(['status' => 'inactive']);
        return response()->json(['success' => true, 'message' => 'Rejected!']);
    }

    // 🔥 THE MAGIC API FOR MAP BUILDER 🔥
    public function getPhaseEntities($phase_id)
    {
        $entities = MapEntity::where('phase_id', $phase_id)->where('status', 'active')->get(['id', 'entity_name', 'bg_color', 'text_color']);
        return response()->json(['success' => true, 'data' => $entities]);
    }
}
