<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PropertyUnit;
use App\Models\PropertyCharge;
use Illuminate\Http\Request;

class PropertyUnitApiController extends Controller
{
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
       $query = PropertyUnit::with(['company', 'branch', 'project', 'phase', 'category', 'area']);

        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if (!$context->is_director && $context->branch_id) $query->where('branch_id', $context->branch_id);
        }

        $totalData = $query->count();
        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where('unit_number', 'LIKE', "%{$search}%");
        }
        $totalFiltered = $query->count();

        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        $data = $query->latest()->get()->map(function($unit) {
            // Charges JSON ko actual charge names me convert karna
            $chargeNames = [];
            if (!empty($unit->charge_ids)) {
                $chargeNames = PropertyCharge::whereIn('id', $unit->charge_ids)->pluck('charge_name')->toArray();
            }
            $unit->charge_names = $chargeNames;
            return $unit;
        });

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $data,
            "permissions" => $context->permissions 
        ]);
    }

   public function store(Request $request)
    {
        $context = $this->getGlobalContext();

        $request->validate([
            'phase_id' => 'required|integer',
            'entity_type' => 'required|string',
            'unit_number' => 'required|string|max:255',
            'map_coordinates' => 'required|string',
            'boundaries' => 'nullable|array',
            'charge_ids' => 'nullable|array'
        ]);

        $phase = \App\Models\Phase::findOrFail($request->phase_id);

        if (!$context->is_god) {
            if ($phase->company_id != $context->company_id) return response()->json(['success' => false, 'message' => 'Unauthorized Scope!'], 403);
            if (!$context->is_director && $context->branch_id && $phase->branch_id != $context->branch_id) return response()->json(['success' => false, 'message' => 'Unauthorized Scope!'], 403);
        }

        $hasDirect = $context->is_god || in_array('p_unit_add_direct', $context->permissions);
        $status = $hasDirect ? 'active' : 'pending';

        $mapCoords = json_decode($request->map_coordinates, true);

        $propAreaId = $request->property_area_id;
        $propCatId = null;
        $propTypeId = null;

        // 🔥 FIX: Smart Duplicate Prevention & Auto-Reuse 🔥
        if ($request->create_new_area == '1') {
            $request->validate([
                'new_category_id' => 'required|integer',
                'new_front' => 'required|numeric',
                'new_length' => 'required|numeric',
            ]);
            
            $areaValue = round($request->new_front * $request->new_length);
            
            // firstOrCreate check karega ki agar same dimensions pehle se hain to duplicate nahi banayega
            $newArea = \App\Models\PropertyArea::firstOrCreate([
                'company_id' => $phase->company_id,
                'branch_id' => $phase->branch_id,
                'property_category_id' => $request->new_category_id,
                'front' => $request->new_front,
                'length' => $request->new_length,
            ], [
                'area_name' => $areaValue,
                'measurement_unit' => 'Sq Ft',
                'status' => 'active',
                'created_by' => $context->profile_id
            ]);
          $propAreaId = $newArea->id;

            // 🔥 FIX: Auto-Inherit Rate for Custom Area 🔥
            $rateExists = \App\Models\PropertyRate::where('property_area_id', $propAreaId)->exists();
            if (!$rateExists) {
                // Same category ka latest rate find karo
                $existingRate = \App\Models\PropertyRate::whereHas('area', function($q) use ($request) {
                    $q->where('property_category_id', $request->new_category_id);
                })->latest('id')->first();

                \App\Models\PropertyRate::create([
                    'company_id' => $phase->company_id,
                    'branch_id' => $phase->branch_id,
                    'property_area_id' => $propAreaId,
                    'rate_amount' => $existingRate ? $existingRate->rate_amount : 0, 
                    'start_date' => now()->toDateString(),
                    'end_date' => null,
                    'status' => 'active',
                    'created_by' => $context->profile_id ?? null
                ]);
            }
        }

        if ($propAreaId) {
            $area = \App\Models\PropertyArea::with('category')->find($propAreaId);
            if ($area) {
                $propCatId = $area->property_category_id;
                $propTypeId = $area->category ? $area->category->property_type_id : null;
            }
        }

      $unit = PropertyUnit::create([
            'company_id' => $phase->company_id,
            'branch_id' => $phase->branch_id,
            'project_id' => $request->project_id ?? $phase->project_id, // 👈 FIX: Request se pehle lega
            'phase_id' => $phase->id,
            'entity_type' => $request->entity_type,
            'property_type_id' => $propTypeId,
            'property_category_id' => $propCatId,
            'property_area_id' => $propAreaId,
            'unit_number' => $request->unit_number,
            'boundaries' => $request->boundaries,
            'charge_ids' => $request->charge_ids ?? [],
            'map_coordinates' => $mapCoords, 
            'status' => $status,
            'created_by' => $context->profile_id
        ]);

        return response()->json([
            'success' => true, 
            'message' => 'Entity saved successfully on the map!',
            'unit_id' => $unit->id 
        ]);
    }


    // NAYA: Map Entity Update karne ke liye
   public function update(Request $request, $id)
    {
        $unit = PropertyUnit::findOrFail($id);
        
        $mapCoords = null;
        if ($request->has('map_coordinates')) {
            $mapCoords = json_decode($request->map_coordinates, true);
        }

        $propAreaId = $request->property_area_id;
        $propCatId = null;
        $propTypeId = null;

        // 🔥 FIX: Undefined $phase error solved by taking data from existing $unit 🔥
        $companyId = $unit->company_id;
        $branchId = $unit->branch_id;

        if ($request->create_new_area == '1') {
            $request->validate([
                'new_category_id' => 'required|integer',
                'new_front' => 'required|numeric',
                'new_length' => 'required|numeric',
            ]);
            
            $areaValue = round($request->new_front * $request->new_length);
            
            $newArea = \App\Models\PropertyArea::firstOrCreate([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'property_category_id' => $request->new_category_id,
                'front' => $request->new_front,
                'length' => $request->new_length,
            ], [
                'area_name' => $areaValue,
                'measurement_unit' => 'Sq Ft',
                'status' => 'active',
                'created_by' => $unit->created_by
            ]);
           $propAreaId = $newArea->id;

            // 🔥 FIX: Auto-Inherit Rate for Custom Area (Update Logic) 🔥
            $rateExists = \App\Models\PropertyRate::where('property_area_id', $propAreaId)->exists();
            if (!$rateExists) {
                $existingRate = \App\Models\PropertyRate::whereHas('area', function($q) use ($request) {
                    $q->where('property_category_id', $request->new_category_id);
                })->latest('id')->first();

                \App\Models\PropertyRate::create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'property_area_id' => $propAreaId,
                    'rate_amount' => $existingRate ? $existingRate->rate_amount : 0, 
                    'start_date' => now()->toDateString(),
                    'end_date' => null,
                    'status' => 'active',
                    'created_by' => $unit->created_by
                ]);
            }
        }

        if ($propAreaId) {
            $area = \App\Models\PropertyArea::with('category')->find($propAreaId);
            if ($area) {
                $propCatId = $area->property_category_id;
                $propTypeId = $area->category ? $area->category->property_type_id : null;
            }
        }

       // Manual Edit se agar phase aata hai toh wo bhi update karein
        if ($request->has('phase_id') && $request->phase_id) {
            $phase = \App\Models\Phase::find($request->phase_id);
            if ($phase) {
                $unit->company_id = $phase->company_id;
                $unit->branch_id = $phase->branch_id;
                $unit->project_id = $phase->project_id;
                $unit->phase_id = $phase->id;
            }
        }

      $unit->update([
            'project_id' => $request->project_id ?? $unit->project_id, // 👈 FIX: Update ke waqt bhi properly capture karega
            'entity_type' => $request->entity_type ?? $unit->entity_type,
            'property_type_id' => $propTypeId,
            'property_category_id' => $propCatId,
            'property_area_id' => $propAreaId,
            'unit_number' => $request->unit_number,
            'boundaries' => $request->boundaries,
            'charge_ids' => $request->charge_ids ?? [],
            'map_coordinates' => $mapCoords ?? $unit->map_coordinates,
            'status' => $request->has('status') ? $request->status : $unit->status
        ]);

        return response()->json([
            'success' => true, 
            'message' => 'Entity updated successfully!',
            'unit_id' => $unit->id
        ]);
    }

   // NAYA: Map Entity Hamesha ke liye Delete karne ke liye
    public function destroy($id)
    {
        $unit = PropertyUnit::findOrFail($id);
        $unit->delete();
        return response()->json(['success' => true, 'message' => 'Entity permanently deleted!']);
    }
    public function bulkDelete(Request $request) { PropertyUnit::whereIn('id', $request->ids)->delete(); return response()->json(['success' => true, 'message' => 'Deleted successfully!']); }
    public function approve($id) { PropertyUnit::findOrFail($id)->update(['status' => 'active']); return response()->json(['success' => true, 'message' => 'Approved!']); }
    public function reject($id) { PropertyUnit::findOrFail($id)->update(['status' => 'inactive']); return response()->json(['success' => true, 'message' => 'Rejected!']); }

    // API to fetch charges based on phase (for dropdown)
   public function getPhaseCharges($phase_id)
{
    $charges = PropertyCharge::where('phase_id', $phase_id)->where('status', 'active')
        ->select('id', 'charge_name', 'charge_percentage')->get();
    return response()->json(['success' => true, 'data' => $charges]);
}
    // Print & Export Logic
    public function printPreview(Request $request)
    {
        if ($request->has('token')) { $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token); if ($token) auth()->setUser($token->tokenable); }
        $context = $this->getGlobalContext(); if (!$context) return abort(401, 'Unauthorized Access.');

        $query = PropertyUnit::with(['company', 'branch', 'project', 'phase', 'category', 'area']);
        if (!$context->is_god) { $query->where('company_id', $context->company_id); if (!$context->is_director && $context->branch_id) $query->where('branch_id', $context->branch_id); }

        $propertyUnits = $query->latest()->get();
        $company = $context->company_id ? \App\Models\Company::find($context->company_id) : null;
        $branch = $context->branch_id ? \App\Models\Branch::find($context->branch_id) : null;
        return view('admin.property_units.print', compact('propertyUnits', 'company', 'branch'));
    }

    public function exportExcel(Request $request)
    {
        if ($request->has('token')) { $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token); if ($token) auth()->setUser($token->tokenable); }
        $context = $this->getGlobalContext(); if (!$context) return abort(401, 'Unauthorized Access.');

       $query = PropertyUnit::with(['company', 'branch', 'project', 'phase', 'category', 'area']);
        if (!$context->is_god) { $query->where('company_id', $context->company_id); if (!$context->is_director && $context->branch_id) $query->where('branch_id', $context->branch_id); }

        $propertyUnits = $query->latest()->get();
        $fileName = 'property_units_' . date('Y-m-d_H-i') . '.csv';
        $headers = [ "Content-type" => "text/csv", "Content-Disposition" => "attachment; filename=$fileName", "Pragma" => "no-cache", "Cache-Control" => "must-revalidate", "Expires" => "0" ];

        $callback = function() use($propertyUnits) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Unit Number', 'Category', 'Area', 'East', 'West', 'North', 'South', 'Availability', 'Status']);
            foreach ($propertyUnits as $row) {
                fputcsv($file, [
                    $row->id, $row->unit_number, 
                    $row->category ? $row->category->category_name : 'N/A',
                    $row->area ? $row->area->area_name . ' ' . $row->area->measurement_unit : 'N/A',
                    $row->boundaries['east'] ?? '-', $row->boundaries['west'] ?? '-',
                    $row->boundaries['north'] ?? '-', $row->boundaries['south'] ?? '-',
                    strtoupper($row->availability_status), strtoupper($row->status)
                ]);
            }
            fclose($file);
        };
        return response()->stream($callback, 200, $headers);
    }

       public function getPhaseMapData($phase_id)
    {
        // 🔥 FIX: 5 Minute Auto-Release System 🔥
        \App\Models\PropertyUnit::where('availability_status', 'hold')
            ->where('updated_at', '<', now()->subMinutes(5)) // 10 ki jagah 5 kar diya
            ->update(['availability_status' => 'available']);

        $phase = \App\Models\Phase::find($phase_id);
        if (!$phase) return response()->json(['success' => false, 'message' => 'Phase not found']);

        $allCharges = \App\Models\PropertyCharge::pluck('charge_name', 'id')->toArray();

        $units = \App\Models\PropertyUnit::with(['area.category'])->where('phase_id', $phase_id)->get()->map(function($unit) use ($allCharges) {
            $chargeNames = [];
            if (!empty($unit->charge_ids)) {
                $cIds = is_string($unit->charge_ids) ? json_decode($unit->charge_ids, true) : $unit->charge_ids;
                if(is_array($cIds)) {
                    foreach($cIds as $cId) {
                        if(isset($allCharges[$cId])) {
                            $chargeNames[] = $allCharges[$cId];
                        }
                    }
                }
            }
            $unit->charge_names = $chargeNames;
            return $unit;
        });

        return response()->json([
            'success' => true,
            'map_url' => $phase->khatiyan_map ? asset($phase->khatiyan_map) . '?v=' . time() : null,
            'units' => $units
        ]);
    }

  public function getPhaseAreas($phase_id)
    {
        $areas = \App\Models\PropertyArea::with('category')
            ->whereHas('category.propertyType', function($q) use ($phase_id) {
                $q->where('phase_id', $phase_id);
            })->where('status', 'active')->get();

        $data = $areas->map(function($area) {
            $catName = $area->category ? $area->category->category_name : 'Unknown';
            // Decimals hata kar clean mathematical round off
            $front = $area->front ? floatval($area->front) : '';
            $length = $area->length ? floatval($area->length) : '';
            $dimensions = ($front && $length) ? " ({$front} * {$length})" : "";
            return [
                'id' => $area->id,
                'name' => "{$area->area_name} {$area->measurement_unit}{$dimensions} - {$catName}"
            ];
        });

        // 🔥 NAYA FIX: Bina naya Route banaye yahi se Categories filter karke bhej rahe hain 🔥
        $categories = $areas->pluck('category')->filter()->unique('id')->map(function($cat) {
            return ['id' => $cat->id, 'category_name' => $cat->category_name];
        })->values();

        return response()->json(['success' => true, 'data' => $data, 'categories' => $categories]);
    }
   // 🔥 CATEGORY LOAD KARNE KA MISSING FUNCTION 🔥
    public function getPhaseCategories($phase_id)
    {
        $categories = \App\Models\PropertyCategory::whereHas('propertyType', function($q) use ($phase_id) {
            $q->where('phase_id', $phase_id);
        })->where('status', 'active')->get(['id', 'category_name']);
        
        return response()->json(['success' => true, 'data' => $categories]);
    }


}