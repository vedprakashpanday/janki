<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Designation;
use App\Models\Booking;
use App\Models\PropertyUnit;



class BookingApiController extends Controller
{
   // 1. Cadre Discount Dropdown ke liye Designations lana
    public function getCadreDesignations()
    {
        
        // Position 12 par M.D. hai, isliye 12 ke baad walo (13, 14...) ko exclude kar diya hai
        $designations = Designation::whereNotNull('position')
            ->where('status', 'active')
            ->where('position', '<=', 12) 
            ->orderBy('position', 'asc')
            ->get(['id', 'designation_name', 'position', 'plot_commission', 'construction_commission']);

        return response()->json(['success' => true, 'data' => $designations]);
    }
    

    // 3. Customers Load Karne Ke Liye Clean Dropdown API
    public function getCustomers(Request $request)
    {
        $query = \App\Models\Customer::where('status', 'active');
        
        if ($request->has('company_id') && $request->company_id != '') {
            $query->where('company_id', $request->company_id);
        }
        
        // Agar branch_id empty string aayi hai, iska matlab Head Office (null) select hua hai
        if ($request->has('branch_id')) {
            if ($request->branch_id == '') {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $request->branch_id);
            }
        }

        $customers = $query->get(['id', 'customer_name', 'customer_id', 'customer_mobile']);
        return response()->json(['success' => true, 'data' => $customers]);
    }

    // 4. EMI Plans Load Karne Ke Liye API
    public function getEmiPlans($phase_id)
    {
        $plans = \App\Models\PropertyEmiPlan::where('phase_id', $phase_id)
                    ->where('status', 'active')
                    ->get(['id', 'plan_name', 'emi_tenure', 'downpayment_percentage', 'rate_discount_per_sqft']);
                    
        return response()->json(['success' => true, 'data' => $plans]);
    }

   

  public function storeBooking(Request $request)
    {
        $request->validate([
            'customer_id' => 'required',
            'phase_id' => 'required',
            'base_amount' => 'required|numeric|min:1'
        ]);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            
           // 1. Booking Create
            $booking = Booking::create([
                'booking_number' => 'BKG-' . strtoupper(uniqid()),
                'company_id' => $request->company_id,
                
                // 🔥 FIX: 'HO' text ko pakad kar wapas NULL me convert kar diya 🔥
                'branch_id' => ($request->branch_id === 'HO' || $request->branch_id == '') ? null : $request->branch_id,
                
                'project_id' => $request->project_id, // 👈 NAYA: Project ID save ho raha hai
                'phase_id' => $request->phase_id,
                'customer_id' => $request->customer_id,
                'booking_type' => $request->booking_type,
                'total_area' => $request->total_area,
                'emi_plan_id' => $request->emi_plan_id,
                'base_amount' => $request->base_amount,
                'discount_amount' => $request->discount_amount,
                'net_payable' => $request->net_payable,
                'status' => 'confirmed',
                'created_by' => auth()->id() ?? 1
            ]);

         // 🔥 NAYA: Multi-Member Cadre Discount Saving (Safe Version) 🔥
            if ($request->has('cadre_sacrifices_data')) {
                // Decode JSON safely and provide an empty array as fallback if null
                $sacrifices = json_decode($request->cadre_sacrifices_data, true) ?? [];
                
                if (is_array($sacrifices) && !empty($sacrifices)) {
                    foreach($sacrifices as $sac) {
                        // Validate array keys exist before accessing
                        if (!isset($sac['member_id'], $sac['from_designation_id'], $sac['to_designation_id'], $sac['discount_type'])) {
                            continue; // Skip invalid sacrifice rows
                        }

                        $fromDesig = \App\Models\Designation::find($sac['from_designation_id']);
                        $toDesig = \App\Models\Designation::find($sac['to_designation_id']);
                        $type = $sac['discount_type'];
                        $rowDiscount = 0;

                        if ($fromDesig && $toDesig && $fromDesig->position !== null && $toDesig->position !== null) {
                            $minPos = min($fromDesig->position, $toDesig->position);
                            $maxPos = max($fromDesig->position, $toDesig->position);

                            if ($type == 'both' || $type == 'plot') {
                                $rowDiscount += \App\Models\Designation::whereBetween('position', [$minPos, $maxPos])->where('status', 'active')->sum('plot_commission');
                            }
                            if ($type == 'both' || $type == 'construction') {
                                $rowDiscount += \App\Models\Designation::whereBetween('position', [$minPos, $maxPos])->where('status', 'active')->sum('construction_commission');
                            }
                        }

                        \App\Models\BookingCadreDiscount::create([
                            'booking_id' => $booking->id,
                            'associate_member_id' => $sac['member_id'],
                            'from_designation_id' => $sac['from_designation_id'],
                            'to_designation_id' => $sac['to_designation_id'],
                            'discount_type' => $sac['discount_type'],
                            'discount_percentage' => $rowDiscount 
                        ]);
                    }
                }
            }

            // 2. Plots Processing, Slicing Lock & Virtual Merge (Advance-Safe Version)
            $plots = json_decode($request->booking_plot_data, true) ?? [];
            
            $anchorName = null;
            if (is_array($plots) && count($plots) > 0 && isset($plots[0]['id'])) {
                $firstPlot = \App\Models\PropertyUnit::find($plots[0]['id']);
                $anchorName = $firstPlot ? $firstPlot->unit_number : null;
            }

            // 🔥 FIX: Hard Exception hata di gayi hai. Agar plots honge tabhi loop chalega, 
            // warna Advance/Token booking bina plots ke safely save ho jayegi.
            if (is_array($plots) && !empty($plots)) {
                foreach($plots as $p) {
                    if (!isset($p['id'], $p['area_taken'], $p['is_sliced'])) continue;

                    $unit = \App\Models\PropertyUnit::find($p['id']);
                    if(!$unit) continue;
                    
                    $rateObj = \App\Models\PropertyRate::where('property_area_id', $unit->property_area_id)->latest()->first();
                    $rate = $rateObj ? $rateObj->rate_amount : 0;

                    \App\Models\BookingUnit::create([
                        'booking_id' => $booking->id,
                        'property_unit_id' => $unit->id,
                        'area_taken' => $p['area_taken'],
                        'rate_applied' => $rate,
                        'total_amount' => $p['area_taken'] * $rate
                    ]);

                 // Slicing Logic with Non-Destructive Virtual Columns
                    if ($p['is_sliced']) {$remName = $this->generateNextSliceName($unit->unit_number);
                        
                        $bData = is_array($unit->boundaries) ? $unit->boundaries : json_decode($unit->boundaries, true) ?? [];

                        $bookedB = isset($p['booked_boundaries']) ? $p['booked_boundaries'] :$bData;
                        $remB = isset($p['rem_boundaries']) ? $p['rem_boundaries'] :$bData;

                        // 1. Remnant Plot (Bacha Hua Naya Tukda, e.g. 179A)
                        $remUnit = $unit->replicate();
                        $remUnit->parent_id = $unit->id;
                        $remUnit->unit_number = $remName;
                        $remUnit->display_unit_number = $remName; 
                        $remUnit->availability_status = 'available';
                        $remUnit->is_sliced = false;
                        $remUnit->boundaries = $remB;
                        $remUnit->map_coordinates = $p['rem_coords'] ?? null; 
                        $remUnit->virtual_boundaries = null;
                        $remUnit->virtual_map_coordinates = null;
                        
                        // 🔥 THE BIG FIX: Yahan 'null' nahi, VIRTUAL AREA aayega 🔥
                        $remUnit->virtual_area = $p['remaining_area'] ?? null; 
                        
                        $remUnit->save();

                        // 2. Anchor Plot (Kata hua Booked Tukda, e.g. 179)
                        $unit->update([
                            'is_sliced' => true,
                            'availability_status' => 'booked',
                            'display_unit_number' => $anchorName,
                            'virtual_boundaries' => $bookedB,
                            'virtual_map_coordinates' => $p['booked_coords'] ?? null,
                            // 🔥 NAYA FIX: Booked area ka value Frontend se 'area_taken' key me aata hai 🔥
                            'virtual_area' => $p['area_taken'] ?? null
                        ]);
                    } else {
                        $unit->update([
                            'availability_status' => 'booked',
                            'display_unit_number' => $anchorName
                        ]);
                    }
                }
            }

            \Illuminate\Support\Facades\DB::commit();

            \App\Jobs\SendBookingConfirmationJob::dispatch($booking->id);


            return response()->json(['success' => true, 'message' => 'Booking Confirmed! Plots Locked.']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ==========================================
    // 🔥 PHASE 2: UPGRADED API ENGINE 🔥
    // ==========================================

    // 1. Members Dropdown API (For Cadre Sacrifice)
    public function getActiveMembers(Request $request)
    {
        $query = \App\Models\Member::where('status', 'active');
        
        if ($request->has('company_id') && $request->company_id != '') {
            $query->where('company_id', $request->company_id);
        }
        if ($request->has('branch_id')) {
            if ($request->branch_id == '') {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $request->branch_id);
            }
        }

        $members = $query->get(['id', 'member_name', 'member_id']);
        return response()->json(['success' => true, 'data' => $members]);
    }

    // 2. Villa Subtypes API (e.g., 1BHK Simplex)
    public function getSubTypes($category_id)
    {
        $subTypes = \App\Models\PropertySubType::where('property_category_id', $category_id)
                    ->where('status', 'active')
                    ->get(['id', 'sub_type_name']);
                    
        return response()->json(['success' => true, 'data' => $subTypes]);
    }

    // 3. Multi-Member Cadre Calculator (Engine 2.0)
    public function calculateMultiCadreDiscount(Request $request)
    {
        $sacrifices = json_decode($request->sacrifices, true);
        if (!$sacrifices || !is_array($sacrifices)) {
            return response()->json(['success' => true, 'data' => ['plot' => 0, 'construction' => 0]]);
        }

        $totalPlot = 0;
        $totalConst = 0;

        foreach ($sacrifices as $sac) {
            $fromDesig = \App\Models\Designation::find($sac['from_designation_id']);
            $toDesig = \App\Models\Designation::find($sac['to_designation_id']);
            $type = $sac['discount_type']; // 'plot', 'construction', ya 'both'

            if ($fromDesig && $toDesig && $fromDesig->position !== null && $toDesig->position !== null) {
                $minPos = min($fromDesig->position, $toDesig->position);
                $maxPos = max($fromDesig->position, $toDesig->position);

                $plotSum = \App\Models\Designation::whereBetween('position', [$minPos, $maxPos])
                    ->where('status', 'active')->sum('plot_commission');
                
                $constSum = \App\Models\Designation::whereBetween('position', [$minPos, $maxPos])
                    ->where('status', 'active')->sum('construction_commission');

                if ($type == 'both' || $type == 'plot') $totalPlot += $plotSum;
                if ($type == 'both' || $type == 'construction') $totalConst += $constSum;
            }
        }

        return response()->json([
            'success' => true, 
            'data' => [
                'plot_discount_percentage' => $totalPlot, 
                'construction_discount_percentage' => $totalConst
            ]
        ]);
    }

   // 4. Live Pricing Engine (Original Base Amount + EMI Discount separation)
    public function calculateLivePrice(Request $request)
    {
        $plots = json_decode($request->plots, true);
        $subTypeId = $request->property_sub_type_id; 
        $emiPlanId = $request->emi_plan_id; 

        if (!$plots) return response()->json(['success' => false, 'message' => 'No plots provided']);

        $emiDiscountPerSqft = 0;
        if ($emiPlanId) {
            $emiPlan = \App\Models\PropertyEmiPlan::find($emiPlanId);
            if ($emiPlan) {
                $emiDiscountPerSqft = floatval($emiPlan->rate_discount_per_sqft);
            }
        }

        $totalOriginalBaseAmount = 0; // Pure original rate ke hisab se total
        $totalEmiDiscountAmount = 0;  // Jitna chhoot mila uska total
        $details = [];

        foreach ($plots as $plot) {
            $unit = \App\Models\PropertyUnit::find($plot['id']);
            if (!$unit) continue;

            $rateQuery = \App\Models\PropertyRate::where('property_area_id', $unit->property_area_id)
                ->where('status', 'active')
                ->whereDate('start_date', '<=', today())
                ->where(function($q) {
                    $q->whereNull('end_date')->orWhereDate('end_date', '>=', today());
                });

            if ($subTypeId) {
                $rateQuery->where('property_sub_type_id', $subTypeId);
            } else {
                $rateQuery->whereNull('property_sub_type_id');
            }

            $rateObj = $rateQuery->orderBy('start_date', 'desc')->first();
            $baseRate = $rateObj ? $rateObj->rate_amount : 0;

            if ($baseRate == 0) {
                return response()->json(['success' => false, 'message' => "Rate missing for Unit {$unit->unit_number}! Check Master Rates."]);
            }

            $areaTaken = $plot['area_taken'];
            
            // 1. Original Plot Cost (Bina kisi EMI discount ke)
            $plotBaseCost = $areaTaken * $baseRate;
            
            // 2. EMI Plan ka discount for this plot
            $plotEmiDiscount = $areaTaken * $emiDiscountPerSqft;

            $chargesAmount = 0;
            if (!empty($unit->charge_ids)) {
                $charges = \App\Models\PropertyCharge::whereIn('id', $unit->charge_ids)->get();
                foreach($charges as $c) {
                    // Charges hamesha original plot cost par lagenge
                    $chargesAmount += ($plotBaseCost * $c->charge_percentage) / 100;
                }
            }

            // Total Original Value (Zameen + Additional Charges)
            $plotTotalOriginal = $plotBaseCost + $chargesAmount;
            
            $totalOriginalBaseAmount += $plotTotalOriginal;
            $totalEmiDiscountAmount += $plotEmiDiscount;

            $details[] = [
                'unit' => $unit->unit_number, 
                'original_rate' => $baseRate, 
                'emi_discount_per_sqft' => $emiDiscountPerSqft,
                'plot_cost' => $plotBaseCost,       
                'charges_amount' => $chargesAmount, 
                'total_original_value' => $plotTotalOriginal,
                'total_emi_discount_for_this_plot' => $plotEmiDiscount
            ];
        } 

        return response()->json([
            'success' => true, 
            'original_base_amount' => $totalOriginalBaseAmount, 
            'total_emi_discount' => $totalEmiDiscountAmount,
            'details' => $details
        ]);
    }

    // 🔥 NAYA: Smart Naming Engine for Sliced Plots 🔥
    private function generateNextSliceName($currentName) {
        $lastChar = substr($currentName, -1);
        if (is_numeric($lastChar)) {
            return $currentName . 'A';
        } else {
            return $currentName . '1';
        }
    }

    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        
        $query = Booking::with(['customer', 'phase', 'project', 'company', 'branch', 'bookingUnits.propertyUnit']);

        // Scope Security
        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if (!$context->is_director && $context->branch_id) {
                $query->where('branch_id', $context->branch_id);
            }
        }

        $totalData = $query->count();

        // Search Filter
        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $query->where(function($q) use ($search) {
                $q->where('booking_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('customer', function($cq) use ($search) {
                      $cq->where('customer_name', 'LIKE', "%{$search}%")
                         ->orWhere('customer_mobile', 'LIKE', "%{$search}%");
                  });
            });
        }
        $totalFiltered = $query->count();

        // Pagination
        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        $data = $query->latest()->get();

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data" => $data,
            "permissions" => $context->permissions 
        ]);
    }

    // 🔥 THE BULLETPROOF MAP RESTORATION ENGINE 🔥
    public function cancelBooking(Request $request, $id)
    {
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $booking = Booking::with('bookingUnits.propertyUnit')->findOrFail($id);
            if ($booking->status === 'cancelled') return response()->json(['success' => false, 'message' => 'Already cancelled']);

            foreach($booking->bookingUnits as $bUnit) {
                $unit = $bUnit->propertyUnit;
                if ($unit) {
                    // Force check: Agar is_sliced true hai YA iske andar bacche (A, B) bane hue hain
                    $children = \App\Models\PropertyUnit::where('parent_id', $unit->id)->get();
                    
                    if ($unit->is_sliced || $children->count() > 0) {
                        $canRestore = true;
                        foreach($children as $child) {
                            if (in_array($child->availability_status, ['booked', 'hold'])) {
                                $canRestore = false;
                            }
                        }

                        if ($canRestore) {
                            // Baccho (e.g. 180A) ko Map se mita do
                            \App\Models\PropertyUnit::where('parent_id', $unit->id)->delete();
                            
                            // Anchor plot (e.g. 180) ke Virtual columns null karke wapas original shape me laao
                            $unit->update([
                                'availability_status' => 'available',
                                'display_unit_number' => $unit->unit_number,
                                'is_sliced' => false,
                                'virtual_boundaries' => null,
                                'virtual_map_coordinates' => null,
                                'virtual_area' => null,
                            ]);
                        } else {
                            $unit->update(['availability_status' => 'available', 'display_unit_number' => $unit->unit_number]);
                        }
                    } else {
                        // Normal Plot Restoration
                        $unit->update(['availability_status' => 'available', 'display_unit_number' => $unit->unit_number]);
                    }
                }
            }

            $booking->update(['status' => 'cancelled']);
            \Illuminate\Support\Facades\DB::commit();
            return response()->json(['success' => true, 'message' => 'Booking cancelled and Map automatically restored!']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }


    // 🔥 NAYA: Fetch Token Details & Paid Amount from Receipts 🔥
    public function getTokenDetails($id)
    {
        try {
            $booking = Booking::with(['customer', 'phase'])->findOrFail($id);

            // Receipt table se check karenge ki ab tak kitna paisa actual me receive ho chuka hai
            $paidTokenAmount = \Illuminate\Support\Facades\DB::table('receipt_vouchers')
                ->where('booking_id', $id)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->whereIn('receipt_type', ['Admission', 'Enrollment', 'Allotment', 'Premium']) // Penalty vagera ignore karenge
                ->sum('amount');

            return response()->json([
                'success' => true,
                'data' => $booking,
                'paid_token_amount' => $paidTokenAmount
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    // 🔥 FINAL ENGINE: Convert Token to Allotment & Lock Plots 🔥
    public function convertToAllotment(Request $request)
    {
        $request->validate([
            'booking_id' => 'required',
            'base_amount' => 'required|numeric',
            'net_payable' => 'required|numeric',
            'booking_plot_data' => 'required'
        ]);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $booking = Booking::findOrFail($request->booking_id);

            // 1. Update Booking Status and Math
            $booking->update([
                'booking_type' => 'allotment',
                'emi_plan_id' => $request->emi_plan_id,
                'base_amount' => $request->base_amount,
                'net_payable' => $request->net_payable,
                'status' => 'confirmed'
            ]);

            // 2. Plots Processing, Slicing Lock & Virtual Merge
            $plots = json_decode($request->booking_plot_data, true) ?? [];
            
            $anchorName = null;
            if (is_array($plots) && count($plots) > 0 && isset($plots[0]['id'])) {
                $firstPlot = \App\Models\PropertyUnit::find($plots[0]['id']);
                $anchorName = $firstPlot ? $firstPlot->unit_number : null;
            }

            if (is_array($plots) && !empty($plots)) {
                foreach($plots as $p) {
                    if (!isset($p['id'], $p['area_taken'], $p['is_sliced'])) continue;

                    $unit = \App\Models\PropertyUnit::find($p['id']);
                    if(!$unit) continue;
                    
                    $rateObj = \App\Models\PropertyRate::where('property_area_id', $unit->property_area_id)->latest()->first();
                    $rate = $rateObj ? $rateObj->rate_amount : 0;

                    \App\Models\BookingUnit::create([
                        'booking_id' => $booking->id,
                        'property_unit_id' => $unit->id,
                        'area_taken' => $p['area_taken'],
                        'rate_applied' => $rate,
                        'total_amount' => $p['area_taken'] * $rate
                    ]);

                  // Slicing Logic with Non-Destructive Virtual Columns
                    if ($p['is_sliced']) {$remName = $this->generateNextSliceName($unit->unit_number);
                        
                        $bData = is_array($unit->boundaries) ? $unit->boundaries : json_decode($unit->boundaries, true) ?? [];

                        $bookedB = isset($p['booked_boundaries']) ? $p['booked_boundaries'] :$bData;
                        $remB = isset($p['rem_boundaries']) ? $p['rem_boundaries'] :$bData;

                       $remUnit = $unit->replicate();
                        $remUnit->parent_id = $unit->id;
                        $remUnit->unit_number = $remName;
                        $remUnit->display_unit_number = $remName; 
                        $remUnit->availability_status = 'available';
                        $remUnit->is_sliced = false;
                        $remUnit->boundaries = $remB;
                        $remUnit->map_coordinates = $p['rem_coords'] ?? null; 
                        $remUnit->virtual_boundaries = null;
                        $remUnit->virtual_map_coordinates = null;
                        
                        // 🔥 THE BIG FIX: Yahan 'null' nahi, VIRTUAL AREA aayega 🔥
                        $remUnit->virtual_area = $p['remaining_area'] ?? null; 
                        
                        $remUnit->save();

                        // 2. Anchor Plot (Kata hua Booked Tukda, e.g. 179)
                        $unit->update([
                            'is_sliced' => true,
                            'availability_status' => 'booked',
                            'display_unit_number' => $anchorName,
                            'virtual_boundaries' => $bookedB,
                            'virtual_map_coordinates' => $p['booked_coords'] ?? null,
                            // 🔥 NAYA FIX: Booked area ka value Frontend se 'area_taken' key me aata hai 🔥
                            'virtual_area' => $p['area_taken'] ?? null
                        ]);
                    } else {
                        $unit->update([
                            'availability_status' => 'booked',
                            'display_unit_number' => $anchorName
                        ]);
                    }
                }
            }

            \Illuminate\Support\Facades\DB::commit();

            return response()->json(['success' => true, 'message' => 'Token Successfully Converted to Allotment!']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }


}