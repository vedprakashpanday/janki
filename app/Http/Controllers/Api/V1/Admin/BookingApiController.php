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
            // 🔥 NAYA FIX: tenure_from aur tenure_to add kiya 🔥
            ->get(['id', 'plan_name', 'emi_tenure', 'downpayment_percentage', 'rate_discount_per_sqft', 'tenure_from', 'tenure_to']);

        return response()->json(['success' => true, 'data' => $plans]);
    }



    public function storeBooking(Request $request)
    {
        // 🔥 FIX 1: 'customer_ids' ki validation add ki aur string banaya
        $request->validate([
            'customer_ids' => 'required|array', // Frontend se array aayegi
            'phase_id' => 'required',
            'base_amount' => 'required|numeric|min:1'
        ], [
            'customer_ids.required' => 'Please select at least one customer.'
        ]);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $plots = json_decode($request->booking_plot_data, true) ?? [];

            // PESSIMISTIC HARD LOCK
            if (is_array($plots) && count($plots) > 0) {
                $plotIds = array_column($plots, 'id');
                $lockedUnits = \App\Models\PropertyUnit::whereIn('id', $plotIds)->lockForUpdate()->get();
                foreach ($lockedUnits as $lu) {
                    if ($lu->availability_status === 'booked') {
                        throw new \Exception("Oops! {$lu->unit_number} was just booked by another user right now. Please select another.");
                    }
                }
            }

            $context = $this->getGlobalContext();
            $livePerms = self::getLiveActivePermissions(auth()->user());

            // 🔥 NAYA FIX: Strict Member Check (Permission Override) 🔥
            if (isset($context->is_member) && $context->is_member === true) {
                // Agar member hai toh hamesha pending, no matter what permission they have
                $finalStatus = 'pending';
            } else {
                $isDirect = $context->is_god || in_array('bookings_add_direct', $livePerms);
                $finalStatus = $isDirect ? 'confirmed' : 'pending';
            }

           $plotStatus = ($finalStatus === 'pending') ? 'locked' : 'booked';

            // 🔥 NAYA FIX: Primary Customer aur Co-Applicants ko alag-alag save karna 🔥
            $customerIdsArray = $request->customer_ids;
            $primaryCustomerId = $customerIdsArray[0];
            $coApplicants = count($customerIdsArray) > 1 ? array_slice($customerIdsArray, 1) : null;
            $coApplicantsJson = $coApplicants ? json_encode($coApplicants) : null;

           // 1. Booking Create
            $booking = Booking::create([
                'booking_number' => 'BKG-' . strtoupper(uniqid()),
                'company_id' => $request->company_id,
                'branch_id' => ($request->branch_id === 'HO' || $request->branch_id == '') ? null : $request->branch_id,
                'project_id' => $request->project_id,
                'phase_id' => $request->phase_id,
                
                'property_type_id' => $request->property_type_id,
                'property_category_id' => $request->property_category_id,
                'property_sub_type_id' => $request->property_sub_type_id,

                // 👈 Yahan update hua
                'customer_id' => $primaryCustomerId, 
                'co_applicant_ids' => $coApplicantsJson, 

                'booking_type' => $request->booking_type,
                'temp_plot' => $request->booking_type === 'token' ? $request->temp_plot : null,
                'total_area' => $request->total_area,

                'emi_plan_id' => $request->emi_plan_id,
                'custom_emi_months' => $request->custom_emi_months, // 👈 Save EMI Months

                'base_amount' => $request->base_amount,

                // 🔥 NAYA FIX: Save Standard Discounts 🔥
                'std_discount_percent' => $request->std_discount_percent ?? 0,
                'std_discount_amount' => $request->std_discount_amount ?? 0,

                'downpayment_amount' => $request->downpayment_amount ?? 0,
                'discount_amount' => $request->discount_amount,
                'net_payable' => $request->net_payable,
                'status' => $finalStatus,
                'created_by' => auth()->id() ?? 1
            ]);

            // 🔥 NAYA: Multi-Member Cadre Discount Saving (Safe Version) 🔥
            if ($request->has('cadre_sacrifices_data')) {
                // Decode JSON safely and provide an empty array as fallback if null
                $sacrifices = json_decode($request->cadre_sacrifices_data, true) ?? [];

                // 🔥 NAYA: Multi-Member Cadre Discount Saving (Integer ID Fix) 🔥
            if ($request->has('cadre_sacrifices_data')) {
                $sacrifices = json_decode($request->cadre_sacrifices_data, true) ?? [];
                
                // Agar updateBooking me hain toh purane delete karein:
                if (isset($booking->id) && $request->isMethod('put')) {
                    $booking->cadreDiscounts()->delete(); 
                }

                if (is_array($sacrifices) && !empty($sacrifices)) {
                    foreach ($sacrifices as $sac) {
                        if (!isset($sac['member_id'], $sac['from_designation_id'], $sac['to_designation_id'], $sac['discount_type'])) continue;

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

                        // 🔥 THE FIX: Get integer ID from member_id string 🔥
                        $associateMember = \App\Models\Member::where('member_id', $sac['member_id'])->first();
                        
                        if ($associateMember) {
                            \App\Models\BookingCadreDiscount::create([
                                'booking_id' => $booking->id,
                                'associate_member_id' => $associateMember->id, // 👈 Saved as Integer!
                                'from_designation_id' => $sac['from_designation_id'],
                                'to_designation_id' => $sac['to_designation_id'],
                                'discount_type' => $sac['discount_type'],
                                'discount_percentage' => $rowDiscount
                            ]);
                        }
                    }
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

            // 🔥 NAYA FIX: Agar Direct Approval nahi hai (Pending), toh sirf 'locked' karo, warna 'booked' 🔥
            $plotStatus = ($finalStatus === 'pending') ? 'locked' : 'booked';

            // 🔥 FIX: Hard Exception hata di gayi hai. Agar plots honge tabhi loop chalega, 
            // warna Advance/Token booking bina plots ke safely save ho jayegi.
            if (is_array($plots) && !empty($plots)) {
                foreach ($plots as $p) {
                    if (!isset($p['id'], $p['area_taken'], $p['is_sliced'])) continue;

                    $unit = \App\Models\PropertyUnit::find($p['id']);
                    if (!$unit) continue;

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
                    if ($p['is_sliced']) {
                        $remName = $this->generateNextSliceName($unit->unit_number);

                        $bData = is_array($unit->boundaries) ? $unit->boundaries : json_decode($unit->boundaries, true) ?? [];

                        $bookedB = isset($p['booked_boundaries']) ? $p['booked_boundaries'] : $bData;
                        $remB = isset($p['rem_boundaries']) ? $p['rem_boundaries'] : $bData;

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
                            'availability_status' => $plotStatus, // 👈 Yahan update karein
                            'display_unit_number' => $anchorName,
                            'virtual_boundaries' => $bookedB,
                            'virtual_map_coordinates' => $p['booked_coords'] ?? null,
                            'virtual_area' => $p['area_taken'] ?? null
                        ]);
                    } else {
                        $unit->update([
                            'availability_status' => $plotStatus, // 👈 Yahan update karein
                            'display_unit_number' => $anchorName
                        ]);
                    }
                }
            }

            // =========================================================
            // 🔥 NAYA: SMART EMI SCHEDULE GENERATOR (FINANCE ENGINE) 🔥
            // =========================================================
            if ($request->has('custom_emi_months') && $request->custom_emi_months > 0) {
                $months = (int) $request->custom_emi_months;
                $netPayable = (float) $booking->net_payable;
                $emiAmount = round($netPayable / $months, 2);

                // Booking date se start karenge
                $bookingDate = \Carbon\Carbon::parse($request->booking_date ?? now());

                for ($i = 1; $i <= $months; $i++) {
                    \App\Models\BookingEmi::create([
                        'booking_id' => $booking->id,
                        // Customer relation load karke uska code nikal lenge
                        'customer_code' => \App\Models\Customer::find($booking->customer_id)->customer_code ?? null,
                        'installment_no' => $i,
                        'emi_date' => $bookingDate->copy()->addMonths($i)->toDateString(),
                        'emi_amount' => $emiAmount,
                        'amount_paid' => 0.00,
                        'amount_left' => $emiAmount,
                        'total_amount_paid' => 0.00,
                        'total_amount_left' => $netPayable, // Shuru me poora baaki hai
                        'status' => 'pending',
                        'loan_status' => 'active'
                    ]);
                }
            }

            \Illuminate\Support\Facades\DB::commit();

            \App\Jobs\SendBookingConfirmationJob::dispatch($booking->id);


            return response()->json(['success' => true, 'message' => 'Booking Confirmed! Plots Locked.', 'booking_id' => $booking->id]);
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

    public function calculateLivePrice(Request $request)
    {
        $plots = json_decode($request->plots, true);
        $emiPlanId = $request->emi_plan_id;

        if (!$plots) return response()->json(['success' => false, 'message' => 'No plots provided']);

        $emiDiscountPerSqft = 0;
        if ($emiPlanId) {
            $emiPlan = \App\Models\PropertyEmiPlan::find($emiPlanId);
            if ($emiPlan) {
                $emiDiscountPerSqft = floatval($emiPlan->rate_discount_per_sqft);
            }
        }

        $totalOriginalBaseAmount = 0;
        $totalEmiDiscountAmount = 0;
        $details = [];

        foreach ($plots as $plot) {
            $unit = \App\Models\PropertyUnit::find($plot['id']);
            if (!$unit) continue;

            $rateQuery = \App\Models\PropertyRate::where('property_area_id', $unit->property_area_id)
                ->where('status', 'active')
                ->whereDate('start_date', '<=', today())
                ->where(function ($q) {
                    $q->whereNull('end_date')->orWhereDate('end_date', '>=', today());
                });

            // 🔥 BULLETPROOF PRICING ENGINE 🔥
            $subTypeId = $request->property_sub_type_id;
            $isVilla = (stripos($unit->entity_type, 'villa') !== false || stripos($unit->entity_type, 'simplex') !== false || stripos($unit->entity_type, 'duplex') !== false);

            if ($unit->property_sub_type_id) {
                // 1. Agar Database me unit ke paas apna subtype khud assign hai
                $rateQuery->where('property_sub_type_id', $unit->property_sub_type_id);
            } elseif ($isVilla && $subTypeId) {
                // 2. Agar ye entity VILLA hai, toh UI se aaya hua Subtype (2BHK) filter me lagao
                $rateQuery->where('property_sub_type_id', $subTypeId);
            } else {
                // 3. Agar ye PLOT hai, toh Subtype ignore karke normal Plot ka rate laao
                $rateQuery->whereNull('property_sub_type_id');
            }

            $rateObj = $rateQuery->orderBy('start_date', 'desc')->first();
            $baseRate = $rateObj ? $rateObj->rate_amount : 0;

            if ($baseRate == 0) {
                return response()->json(['success' => false, 'message' => "Rate missing for Unit {$unit->unit_number}! Check Master Rates."]);
            }

            $areaTaken = $plot['area_taken'];

            // ... (baaki ka price calculate karne ka code same rahega)
            $plotBaseCost = $areaTaken * $baseRate;
            $plotEmiDiscount = $areaTaken * $emiDiscountPerSqft;

            $chargesAmount = 0;
            if (!empty($unit->charge_ids)) {
                $charges = \App\Models\PropertyCharge::whereIn('id', $unit->charge_ids)->get();
                foreach ($charges as $c) {
                    $chargesAmount += ($plotBaseCost * $c->charge_percentage) / 100;
                }
            }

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
    private function generateNextSliceName($currentName)
    {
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
            $query->where(function ($q) use ($search) {
                $q->where('booking_number', 'LIKE', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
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

    // 🔥 THE BULLETPROOF MAP RESTORATION ENGINE (Recursive Tree Merge) 🔥
    public function cancelBooking(Request $request, $id)
    {
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $booking = Booking::with('bookingUnits.propertyUnit')->findOrFail($id);
            if ($booking->status === 'cancelled') return response()->json(['success' => false, 'message' => 'Already cancelled']);

            $rootsToCheck = [];

            foreach ($booking->bookingUnits as $bUnit) {
                $unit = $bUnit->propertyUnit;
                if ($unit) {
                    // 1. Canceled tukde ko available karo
                    $unit->update([
                        'availability_status' => 'available',
                        'display_unit_number' => $unit->unit_number
                    ]);

                    // 2. Iska sabse main Root plot (Baap) dhoondho
                    $root = $unit;
                    while ($root->parent_id != null) {
                        $root = \App\Models\PropertyUnit::find($root->parent_id);
                    }
                    $rootsToCheck[$root->id] = $root;
                }
            }

            $booking->update(['status' => 'cancelled']);
            \Illuminate\Support\Facades\DB::commit();

            // 3. Har Root ke liye check karo ki kya uske saare bacche cancel ho chuke hain
            foreach ($rootsToCheck as $rootId => $root) {
                $this->attemptTreeMerge($rootId);
            }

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
            $plots = json_decode($request->booking_plot_data, true) ?? [];



            // 🔥 PHASE 3: PESSIMISTIC HARD LOCK (Race-Condition Fix) 🔥
            if (is_array($plots) && count($plots) > 0) {
                $plotIds = array_column($plots, 'id');

                // Ye line database row ko lock kar degi jab tak transaction commit nahi hota
                $lockedUnits = \App\Models\PropertyUnit::whereIn('id', $plotIds)->lockForUpdate()->get();

                foreach ($lockedUnits as $lu) {
                    if ($lu->availability_status === 'booked') {
                        throw new \Exception("Oops! {$lu->unit_number} was just booked by another user right now. Please select another.");
                    }
                }
            }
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
                foreach ($plots as $p) {
                    if (!isset($p['id'], $p['area_taken'], $p['is_sliced'])) continue;

                    $unit = \App\Models\PropertyUnit::find($p['id']);
                    if (!$unit) continue;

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
                    if ($p['is_sliced']) {
                        $remName = $this->generateNextSliceName($unit->unit_number);

                        $bData = is_array($unit->boundaries) ? $unit->boundaries : json_decode($unit->boundaries, true) ?? [];

                        $bookedB = isset($p['booked_boundaries']) ? $p['booked_boundaries'] : $bData;
                        $remB = isset($p['rem_boundaries']) ? $p['rem_boundaries'] : $bData;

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

            // =========================================================
            // 🔥 NAYA: SMART EMI SCHEDULE GENERATOR (FINANCE ENGINE) 🔥
            // =========================================================
            if ($request->has('custom_emi_months') && $request->custom_emi_months > 0) {
                $months = (int) $request->custom_emi_months;
                $netPayable = (float) $booking->net_payable;
                $emiAmount = round($netPayable / $months, 2);

                // Allotment convert hone ke din se date start hogi
                $bookingDate = \Carbon\Carbon::now();

                // Purani EMIs agar bani ho (galti se) toh unhe mita do taaki duplicate na ho
                \App\Models\BookingEmi::where('booking_id', $booking->id)->delete();

                for ($i = 1; $i <= $months; $i++) {
                    \App\Models\BookingEmi::create([
                        'booking_id' => $booking->id,
                        'customer_code' => \App\Models\Customer::find($booking->customer_id)->customer_code ?? null,
                        'installment_no' => $i,
                        'emi_date' => $bookingDate->copy()->addMonths($i)->toDateString(),
                        'emi_amount' => $emiAmount,
                        'amount_paid' => 0.00,
                        'amount_left' => $emiAmount,
                        'total_amount_paid' => 0.00,
                        'total_amount_left' => $netPayable,
                        'status' => 'pending',
                        'loan_status' => 'active'
                    ]);
                }
            }

            \Illuminate\Support\Facades\DB::commit();

            return response()->json(['success' => true, 'message' => 'Token Successfully Converted to Allotment!']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 🔥 PHASE 3 (STEP 2): Fetch ALL Declaration Tokens for MULTIPLE Customers 🔥
    public function checkCustomerDeclaration($ids)
    {
        try {
            $idArray = explode(',', $ids);

            $customers = \App\Models\Customer::whereIn('id', $idArray)->get();
            if ($customers->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'No customers found.']);
            }

            $tokens = $customers->pluck('declaration_token')->filter()->unique()->toArray();

            $forms = \App\Models\DeclarationForm::whereIn('customer_id', $idArray)
                ->orWhereIn('token_no', $tokens)
                ->orderBy('id', 'desc')
                ->get()
                ->unique('token_no');

            $formattedForms = [];
            foreach ($forms as $f) {
                $rows = is_string($f->declaration_form) ? json_decode($f->declaration_form, true) : $f->declaration_form;
                $associateName = "Group Associate";

                if (is_array($rows) && count($rows) > 0) {
                    $memId = $rows[0]['member_id'] ?? null;
                    if ($memId) {
                        $mem = \App\Models\Member::where('member_id', $memId)->first();
                        if ($mem) $associateName = $mem->member_name . ' (' . $memId . ')';
                    }
                }

                $formattedForms[] = [
                    'token_no' => $f->token_no,
                    'associate_name' => $associateName,
                    'date' => $f->created_at->format('d M Y, h:i A')
                ];
            }

            $primaryCustomer = $customers->firstWhere('id', $idArray[0]);

            // 🔥 NAYA: Customer entry ke waqt wala Team Head aur uska naam nikalna 🔥
            $teamHeadId = $primaryCustomer->team_head ?? null;
            $teamHeadName = null;
            if ($teamHeadId) {
                $thMember = \App\Models\Member::where('member_id', $teamHeadId)->first();
                if ($thMember) {
                    $teamHeadName = $thMember->member_name . ' (' . $thMember->member_id . ')';
                }
            }

            return response()->json([
                'success' => true,
                'has_declaration' => count($formattedForms) > 0,
                'forms' => array_values($formattedForms),
                'latest_token' => $primaryCustomer->declaration_token ?? null,
                'team_head' => $teamHeadId,
                'team_head_name' => $teamHeadName // Frontend me auto-fill ke liye
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    // 🔥 PHASE 3 (STEP 3): Fetch Declaration Hierarchy using SPECIFIC TOKEN 🔥
    public function getCadreLimits(Request $request, $customerId) // Request parameter add kiya
    {
        try {
            $customer = \App\Models\Customer::findOrFail($customerId);

            // 🔥 NAYA FIX: Frontend se specific token aayega, warna default token use hoga 🔥
            $tokenToUse = $request->token_no ?? $customer->declaration_token;

            if (empty($tokenToUse) || empty($customer->team_head)) {
                return response()->json(['success' => false, 'message' => 'Declaration or Team Head missing.']);
            }

            $declaration = \App\Models\DeclarationForm::where('token_no', $tokenToUse)->first();
            if (!$declaration) return response()->json(['success' => false, 'message' => 'Invalid Declaration Token.']);

            $formRows = is_array($declaration->declaration_form) ? $declaration->declaration_form : json_decode($declaration->declaration_form, true);

            $allowedMembers = [];
            $highestDownlinePos = 0;
            $downlineMembers = [];

            if (is_array($formRows)) {
                foreach ($formRows as $row) {
                    $mem = \App\Models\Member::where('member_id', $row['member_id'])->first();
                    $desigFrom = \App\Models\Designation::find($row['designation_from']);
                    $desigTo = \App\Models\Designation::find($row['designation_to']);

                    if ($mem && $desigFrom && $desigTo) {
                        $maxD = max($desigFrom->position, $desigTo->position);
                        $minD = min($desigFrom->position, $desigTo->position);

                        if ($maxD > $highestDownlinePos) {
                            $highestDownlinePos = $maxD;
                        }

                        $downlineMembers[$mem->member_id] = [
                            'member_id' => $mem->member_id,
                            'member_name' => $mem->member_name,
                            'allowed_from_pos' => $maxD,
                            'allowed_to_pos' => $minD
                        ];
                    }
                }
            }

            $teamHead = \App\Models\Member::where('member_id', $customer->team_head)->first();

            if ($teamHead) {
                $designationQuery = \App\Models\Designation::whereHas('department', function ($q) use ($customer) {
                    $q->where(function ($sub) use ($customer) {
                        $sub->whereNull('company_ids')
                            ->orWhereJsonContains('company_ids', 'all')
                            ->orWhereJsonContains('company_ids', (string)$customer->company_id)
                            ->orWhereJsonContains('company_ids', (int)$customer->company_id);
                    });
                })->where('id', $teamHead->designation_id)->first();

                $maxPos = $designationQuery ? $designationQuery->position : 12;

                // Aapka banaya hua Master Logic (Restricted to Downline + 1)
                $teamHeadAllowedTo = ($highestDownlinePos > 0) ? ($highestDownlinePos + 1) : 1;
                if ($teamHeadAllowedTo > $maxPos) {
                    $teamHeadAllowedTo = $maxPos;
                }

                $allowedMembers[$teamHead->member_id] = [
                    'member_id' => $teamHead->member_id,
                    'member_name' => $teamHead->member_name . ' (Team Head)',
                    'allowed_from_pos' => $maxPos,
                    'allowed_to_pos' => $teamHeadAllowedTo
                ];
            }

            foreach ($downlineMembers as $k => $v) {
                $allowedMembers[$k] = $v;
            }

            return response()->json([
                'success' => true,
                'team_head' => $customer->team_head,
                'allowed_members' => array_values($allowedMembers)
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    // 🔥 PHASE 3: SOFT LOCK ENGINE (For Cart Hold) 🔥
    public function toggleCartHold(Request $request)
    {
        $request->validate(['unit_id' => 'required', 'action' => 'required|in:hold,release']);

        try {
            $unit = \App\Models\PropertyUnit::findOrFail($request->unit_id);

            if ($request->action === 'hold') {
                if ($unit->availability_status === 'booked') return response()->json(['success' => false, 'message' => 'Already booked by someone else!']);
                $unit->update(['availability_status' => 'hold', 'updated_at' => now()]);
            } else {
                if ($unit->availability_status === 'hold') {
                    $unit->update(['availability_status' => 'available']);

                    // Release hone par bhi Tree Merge chalayenge taaki kooda saaf ho jaye
                    $root = $unit;
                    while ($root->parent_id != null) {
                        $root = \App\Models\PropertyUnit::find($root->parent_id);
                    }
                    $this->attemptTreeMerge($root->id);
                }
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }


    // 🔥 PHASE 4: GET BOOKING DATA FOR EDIT PAGE 🔥
    public function editData($id)
    {
        try {
            $booking = Booking::with([
                'customer',
                'phase',
                'project',
                'company',
                'branch',
                'bookingUnits.propertyUnit.category',
                'bookingUnits.propertyUnit.type',
                'cadreDiscounts',
                'emiPlan' // 🔥 Ensure EMI Plan is loaded
            ])->findOrFail($id);

            return response()->json(['success' => true, 'data' => $booking]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }


   // 🔥 PHASE 4: UPDATE BOOKING & RESTORE/RE-SLICE MAP 🔥
    public function updateBooking(Request $request, $id)
    {
        $request->validate([
            'base_amount' => 'required|numeric',
            'net_payable' => 'required|numeric',
            'customer_ids' => 'required|array' // Validation add kiya
        ]);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $booking = Booking::with('bookingUnits.propertyUnit')->findOrFail($id);

            // 1. 🟢 MAP REVERT & RE-APPLY LOGIC (Only if Map was modified) 🟢
            if ($request->has('is_map_edited') && $request->is_map_edited === 'true') {
                $plots = json_decode($request->booking_plot_data, true) ?? [];

                // A. PESSIMISTIC LOCK NAYE PLOTS PAR
                if (is_array($plots) && count($plots) > 0) {
                    $plotIds = array_column($plots, 'id');
                    $lockedUnits = \App\Models\PropertyUnit::whereIn('id', $plotIds)->lockForUpdate()->get();
                    foreach ($lockedUnits as $lu) {
                        $isAlreadyMine = $booking->bookingUnits->contains('property_unit_id', $lu->id);
                        if ($lu->availability_status === 'booked' && !$isAlreadyMine) {
                            throw new \Exception("Oops! {$lu->unit_number} was just booked by someone else. Please refresh map.");
                        }
                    }
                }

                // B. PURANE PLOTS KO FREE KARO (Auto-Restore)
                $rootsToCheck = [];
                foreach ($booking->bookingUnits as $bUnit) {
                    $unit = $bUnit->propertyUnit;
                    if ($unit) {
                        $unit->update(['availability_status' => 'available', 'display_unit_number' => $unit->unit_number]);
                        $root = $unit;
                        while ($root->parent_id != null) {
                            $root = \App\Models\PropertyUnit::find($root->parent_id);
                        }
                        $rootsToCheck[$root->id] = $root;
                    }
                }

                foreach ($rootsToCheck as $rootId => $rootObj) {
                    $this->attemptTreeMerge($rootId);
                }
                $booking->bookingUnits()->delete(); // Delete old records

                // C. NAYE PLOTS KO SLICE AUR LOCK KARO
                $anchorName = null;
                if (is_array($plots) && count($plots) > 0 && isset($plots[0]['id'])) {
                    $firstPlot = \App\Models\PropertyUnit::find($plots[0]['id']);
                    $anchorName = $firstPlot ? $firstPlot->unit_number : null;
                }

                foreach ($plots as $p) {
                    if (!isset($p['id'], $p['area_taken'], $p['is_sliced'])) continue;

                    $unit = \App\Models\PropertyUnit::find($p['id']);
                    if (!$unit) continue;

                    $rateObj = \App\Models\PropertyRate::where('property_area_id', $unit->property_area_id)->latest()->first();
                    $rate = $rateObj ? $rateObj->rate_amount : 0;

                    // 🔥 FIX 1: Naye plot booking create karte waqt existing $booking->id use karo 🔥
                    \App\Models\BookingUnit::create([
                        'booking_id' => $booking->id,
                        'property_unit_id' => $unit->id,
                        'area_taken' => $p['area_taken'],
                        'rate_applied' => $rate,
                        'total_amount' => $p['area_taken'] * $rate
                    ]);

                    if ($p['is_sliced']) {
                        $remName = $this->generateNextSliceName($unit->unit_number);
                        $bData = is_array($unit->boundaries) ? $unit->boundaries : json_decode($unit->boundaries, true) ?? [];
                        $bookedB = isset($p['booked_boundaries']) ? $p['booked_boundaries'] : $bData;
                        $remB = isset($p['rem_boundaries']) ? $p['rem_boundaries'] : $bData;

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
                        $remUnit->virtual_area = $p['remaining_area'] ?? null;
                        $remUnit->save();

                        $unit->update([
                            'is_sliced' => true,
                            'availability_status' => 'booked',
                            'display_unit_number' => $anchorName,
                            'virtual_boundaries' => $bookedB,
                            'virtual_map_coordinates' => $p['booked_coords'] ?? null,
                            'virtual_area' => $p['area_taken'] ?? null
                        ]);
                    } else {
                        $unit->update(['availability_status' => 'booked', 'display_unit_number' => $anchorName]);
                    }
                }
            }

            $context = $this->getGlobalContext();
            $livePerms = self::getLiveActivePermissions(auth()->user());

            if (isset($context->is_member) && $context->is_member === true) {
                $finalStatus = 'pending';
            } else {
                $isDirect = $context->is_god || in_array('bookings_add_direct', $livePerms);
                $finalStatus = $isDirect ? 'confirmed' : 'pending';
            }

            // 🔥 FIX 2: Customer IDs extraction 🔥
            $customerIdsArray = $request->customer_ids;
            $primaryCustomerId = null;
            $coApplicantsJson = null;
            
            if (is_array($customerIdsArray) && count($customerIdsArray) > 0) {
                $primaryCustomerId = (int) $customerIdsArray[0];
                $coApplicants = count($customerIdsArray) > 1 ? array_slice($customerIdsArray, 1) : null;
                $coApplicantsJson = $coApplicants ? json_encode($coApplicants) : null;
            } else {
                // Agar fallback chala toh current ko hi rakhein
                $primaryCustomerId = $booking->customer_id;
                $coApplicantsJson = $booking->co_applicant_ids;
            }

            // 2. 🟢 UPDATE BASIC BOOKING DETAILS 🟢
            $booking->update([
                'booking_date' => $request->booking_date,
                
                'property_type_id' => $request->property_type_id,
                'property_category_id' => $request->property_category_id,
                'property_sub_type_id' => $request->property_sub_type_id,

                // Fixed mapping
                'customer_id' => $primaryCustomerId, 
                'co_applicant_ids' => $coApplicantsJson, 

                'booking_type' => $request->booking_type,
                'temp_plot' => $request->booking_type === 'token' ? $request->temp_plot : null,
                'total_area' => $request->total_area,

                'emi_plan_id' => $request->emi_plan_id,
                'custom_emi_months' => $request->custom_emi_months,

                'base_amount' => $request->base_amount,
                'std_discount_percent' => $request->std_discount_percent ?? 0,
                'std_discount_amount' => $request->std_discount_amount ?? 0,
                'downpayment_amount' => $request->downpayment_amount ?? 0,
                'discount_amount' => $request->discount_amount,
                'net_payable' => $request->net_payable,
                'status' => $finalStatus,
            ]);

           // 🔥 NAYA: Multi-Member Cadre Discount Saving (Integer ID Fix) 🔥
            if ($request->has('cadre_sacrifices_data')) {
                $sacrifices = json_decode($request->cadre_sacrifices_data, true) ?? [];
                
                // Agar updateBooking me hain toh purane delete karein:
                if (isset($booking->id) && $request->isMethod('put')) {
                    $booking->cadreDiscounts()->delete(); 
                }

                if (is_array($sacrifices) && !empty($sacrifices)) {
                    foreach ($sacrifices as $sac) {
                        if (!isset($sac['member_id'], $sac['from_designation_id'], $sac['to_designation_id'], $sac['discount_type'])) continue;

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

                        // 🔥 THE FIX: Get integer ID from member_id string 🔥
                        $associateMember = \App\Models\Member::where('member_id', $sac['member_id'])->first();
                        
                        if ($associateMember) {
                            \App\Models\BookingCadreDiscount::create([
                                'booking_id' => $booking->id,
                                'associate_member_id' => $associateMember->id, // 👈 Saved as Integer!
                                'from_designation_id' => $sac['from_designation_id'],
                                'to_designation_id' => $sac['to_designation_id'],
                                'discount_type' => $sac['discount_type'],
                                'discount_percentage' => $rowDiscount
                            ]);
                        }
                    }
                }
            }

            \Illuminate\Support\Facades\DB::commit();

            \App\Jobs\SendBookingConfirmationJob::dispatch($booking->id, true);

            return response()->json(['success' => true, 'message' => 'Booking Updated Successfully!', 'booking_id' => $booking->id]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }



    // ==========================================
    // MAP TREE MERGING HELPERS
    // ==========================================
    private function attemptTreeMerge($rootId)
    {
        $root = \App\Models\PropertyUnit::find($rootId);
        if (!$root) return;

        $descendants = $this->getAllDescendants($rootId);

        $allAvailable = true;
        if ($root->availability_status !== 'available') $allAvailable = false;

        foreach ($descendants as $desc) {
            if ($desc->availability_status !== 'available') {
                $allAvailable = false;
                break;
            }
        }

        // Agar Root aur uske saare Bacche free hain, toh baccho ko mitao aur Root ko wapas normal kar do
        if ($allAvailable && count($descendants) > 0) {
            $descendantIds = array_column($descendants, 'id');
            \App\Models\PropertyUnit::whereIn('id', $descendantIds)->delete();

            $root->update([
                'availability_status' => 'available',
                'display_unit_number' => $root->unit_number,
                'is_sliced' => false,
                'virtual_boundaries' => null,
                'virtual_map_coordinates' => null,
                'virtual_area' => null,
            ]);
        }
    }

    private function getAllDescendants($parentId, &$all = [])
    {
        $children = \App\Models\PropertyUnit::where('parent_id', $parentId)->get();
        foreach ($children as $child) {
            $all[] = $child;
            $this->getAllDescendants($child->id, $all);
        }
        return $all;
    }
}
