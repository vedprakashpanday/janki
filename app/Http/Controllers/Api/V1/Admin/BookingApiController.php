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


    // 3. Customers Load Karne Ke Liye Clean Dropdown API (With Passbook Filter)
    public function getCustomers(Request $request)
    {
        $context = $this->getGlobalContext();
        $editBookingId = $request->booking_id; // Edit mode ke liye

        $query = \App\Models\Customer::where('status', 'active')
            ->where(function ($q) use ($editBookingId) {
                // Case 1: Koi aisi active booking nahi hai jisme passbook_no allot ho chuka ho
                $q->whereDoesntHave('bookings', function ($bq) use ($editBookingId) {
                    $bq->where('status', '!=', 'cancelled')
                        ->whereNotNull('passbook_no')
                        ->where('passbook_no', '!=', '');
                    if ($editBookingId) {
                        $bq->where('id', '!=', $editBookingId);
                    }
                })
                    // Case 2: YA receipt_vouchers me booking_id NULL hai (Direct Receipt -> Booking flow, bhale passbook_no mil gaya ho)
                    ->orWhereIn('id', function ($sub) {
                        $sub->select('customer_id')
                            ->from('receipt_vouchers')
                            ->whereNull('booking_id')
                            ->whereNull('deleted_at')
                            ->where('status', '!=', 'cancelled')
                            ->whereNotNull('customer_id');
                    });
            });

        // Company Filter
        if ($request->has('company_id') && $request->company_id != '') {
            $query->where('company_id', $request->company_id);
        }

        // Branch Filter (Empty string means Head Office)
        if ($request->has('branch_id')) {
            if ($request->branch_id == '') {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $request->branch_id);
            }
        }

        // Member vs Admin Customer Filtering
        if (!$context->is_god && !$context->is_director && $context->role_level === 'member') {
            $memberId = $context->profile_id;
            $query->where(function ($q) use ($memberId) {
                $q->where('member_id', $memberId)
                    ->orWhere('team_head', $memberId);
            });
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

    private function calculateSacrificeCommission($fromDesig, $toDesig, string $type): array
    {
        $plot = 0.0;
        $const = 0.0;
        $type = strtolower(trim($type));

        if (!$fromDesig || !$toDesig) {
            return ['plot' => 0.0, 'construction' => 0.0];
        }

        if ((int) $fromDesig->id === (int) $toDesig->id) {
            // Same designation ID -> No sum, direct value
            if (in_array($type, ['plot', 'both'])) {
                $plot = round((float) ($fromDesig->plot_commission ?? 0), 2);
            }
            if (in_array($type, ['construction', 'both'])) {
                $const = round((float) ($fromDesig->construction_commission ?? 0), 2);
            }
        } elseif ($fromDesig->position !== null && $toDesig->position !== null) {
            // Different IDs -> Sirf same department ke andar range sum
            $minPos = min((int) $fromDesig->position, (int) $toDesig->position);
            $maxPos = max((int) $fromDesig->position, (int) $toDesig->position);

            $rangeDesigs = \App\Models\Designation::where('status', 'active')
                ->where('department_id', $fromDesig->department_id)
                ->whereBetween('position', [$minPos, $maxPos])
                ->get()
                ->unique('position');

            if (in_array($type, ['plot', 'both'])) {
                $plot = round((float) $rangeDesigs->sum('plot_commission'), 2);
            }
            if (in_array($type, ['construction', 'both'])) {
                $const = round((float) $rangeDesigs->sum('construction_commission'), 2);
            }
        }

        return ['plot' => $plot, 'construction' => $const];
    }

    public function storeBooking(Request $request)
    {
        $request->validate([
            'customer_ids' => 'required',
            'phase_id' => 'required'
        ], [
            'customer_ids.required' => 'Please select at least one customer.'
        ]);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $plots = json_decode($request->booking_plot_data, true) ?? [];

            if (is_array($plots) && count($plots) > 0) {
                $plotIds = array_column($plots, 'id');
                $lockedUnits = \App\Models\PropertyUnit::whereIn('id', $plotIds)->lockForUpdate()->get();
                foreach ($lockedUnits as $lu) {
                    if ($lu->availability_status === 'booked') {
                        throw new \Exception("Oops! {$lu->unit_number} was just booked by another user right now. Please select another.");
                    }
                }
            }

            // 🔥 FIX: Nayi booking hamesha PENDING aur plot LOCKED rahega jab tak Receipt na bane
            $finalStatus = 'pending';
            $plotStatus = 'locked';

            $rawCustIds = $request->customer_ids;
            $customerIdsArray = is_string($rawCustIds) ? explode(',', $rawCustIds) : (array) $rawCustIds;

            $primaryCustomerId = isset($customerIdsArray[0]) ? (int) trim($customerIdsArray[0]) : null;
            $coApplicants = count($customerIdsArray) > 1 ? array_slice($customerIdsArray, 1) : null;
            $coApplicantsJson = $coApplicants ? json_encode(array_values($coApplicants)) : null;

            if (!$primaryCustomerId) {
                throw new \Exception("Valid Customer ID is missing.");
            }

            $bookingDate = $request->booking_date ?: \Carbon\Carbon::now()->toDateString();

            $booking = Booking::create([
                'booking_number' => 'BKG-' . strtoupper(uniqid()),
                'company_id' => $request->company_id,
                'branch_id' => ($request->branch_id === 'HO' || $request->branch_id == '') ? null : $request->branch_id,
                'project_id' => $request->project_id,
                'phase_id' => $request->phase_id,
                'booking_date' => $bookingDate,
                'property_type_id' => $request->property_type_id === 'mixed' ? null : $request->property_type_id,
                'property_category_id' => $request->property_category_id,
                'property_sub_type_id' => $request->property_sub_type_id,
                'customer_id' => $primaryCustomerId,
                'co_applicant_ids' => $coApplicantsJson,
                'booking_type' => $request->booking_type,
                'temp_plot' => $request->booking_type === 'token' ? $request->temp_plot : null,

                // 🔥 FIX 1: Agar area null/khali aaye toh 0 save karo
                'total_area' => $request->total_area ?: 0,

                'emi_plan_id' => $request->emi_plan_id,
                'custom_emi_months' => $request->custom_emi_months,

                // 🔥 FIX 2: Base amount ko bhi fallback de do
                'base_amount' => $request->base_amount ?: 0,
                'std_discount_percent' => $request->std_discount_percent ?? 0,
                'std_discount_amount' => $request->std_discount_amount ?? 0,
                'downpayment_amount' => $request->downpayment_amount ?? 0,
                'discount_amount' => $request->discount_amount,
                'net_payable' => $request->net_payable,
                'status' => $finalStatus,
                'created_by' => auth()->id() ?? 1,
                'created_by_type' => auth()->check() ? get_class(auth()->user()) : 'App\\Models\\User',
            ]);

            if ($request->has('cadre_sacrifices_data')) {
                $sacrifices = json_decode($request->cadre_sacrifices_data, true) ?? [];
                if (isset($booking->id) && $request->isMethod('put')) {
                    $booking->cadreDiscounts()->delete();
                }

                $cadreDiscountJsonEntries = [];

                if (is_array($sacrifices) && !empty($sacrifices)) {
                    foreach ($sacrifices as $sac) {
                        if (!isset($sac['member_id'], $sac['from_designation_id'], $sac['to_designation_id'], $sac['discount_type'])) continue;

                        $fromDesig = \App\Models\Designation::find($sac['from_designation_id']);
                        $toDesig   = \App\Models\Designation::find($sac['to_designation_id']);
                        $type      = strtolower(trim($sac['discount_type']));

                        $calc = $this->calculateSacrificeCommission($fromDesig, $toDesig, $type);
                        $plotDiscount  = $calc['plot'];
                        $constDiscount = $calc['construction'];
                        $rowDiscount   = round($plotDiscount + $constDiscount, 2);

                        $associateMember = \App\Models\Member::where('member_id', $sac['member_id'])
                            ->orWhere('id', is_numeric($sac['member_id']) ? (int) $sac['member_id'] : 0)
                            ->first();

                        if ($associateMember) {
                            \App\Models\BookingCadreDiscount::create([
                                'booking_id'          => $booking->id,
                                'associate_member_id' => $associateMember->id,
                                'from_designation_id' => $sac['from_designation_id'],
                                'to_designation_id'   => $sac['to_designation_id'],
                                'discount_type'       => $type,
                                'discount_percentage' => $rowDiscount,
                            ]);

                            $cadreDiscountJsonEntries[] = [
                                'member_id'           => $associateMember->member_id,
                                'from_designation_id' => $sac['from_designation_id'],
                                'to_designation_id'   => $sac['to_designation_id'],
                                'discount_type'       => $type,
                                'discount'            => [
                                    'plot'         => $plotDiscount,
                                    'construction' => $constDiscount,
                                ],
                            ];
                        }
                    }
                }

                $this->syncCadreDiscountToDeclaration(
                    $primaryCustomerId,
                    $cadreDiscountJsonEntries,
                    $request->input('declaration_token')
                );
            }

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

                    $rateQuery = \App\Models\PropertyRate::where('property_category_id', $request->property_category_id)->where('status', 'active');
                    if ($request->property_sub_type_id) {
                        $rateQuery->where('property_sub_type_id', $request->property_sub_type_id);
                    } else {
                        $rateQuery->whereNull('property_sub_type_id');
                    }
                    $rateObj = $rateQuery->orderBy('start_date', 'desc')->first();
                    $rate = $rateObj ? $rateObj->rate_amount : 0;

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
                            'availability_status' => $plotStatus,
                            'display_unit_number' => $anchorName,
                            'virtual_boundaries' => $bookedB,
                            'virtual_map_coordinates' => $p['booked_coords'] ?? null,
                            'virtual_area' => $p['area_taken'] ?? null
                        ]);
                    } else {
                        $unit->update([
                            'availability_status' => $plotStatus,
                            'display_unit_number' => $anchorName
                        ]);
                    }
                }
            }

            // =========================================================
            // 🔥 FIXED: SMART EMI SCHEDULE GENERATOR (Creates EMIs if Custom OR Standard Plan selected)
            // =========================================================
            $months = 0;
            if ($request->has('custom_emi_months') && $request->custom_emi_months > 0) {
                $months = (int) $request->custom_emi_months;
            } elseif ($request->has('emi_plan_id') && $request->emi_plan_id != '') {
                $plan = \App\Models\PropertyEmiPlan::find($request->emi_plan_id);
                if ($plan) $months = (int) $plan->emi_tenure;
            }

            if ($months > 0) {
                $netPayable = (float) $booking->net_payable;
                $dpAmount = (float) ($booking->downpayment_amount ?? 0);
                $emiPrincipal = max(0, $netPayable - $dpAmount);
                $emiAmount = round($emiPrincipal / $months, 2);

                $bDateForEmi = \Carbon\Carbon::parse($bookingDate);
                for ($i = 1; $i <= $months; $i++) {
                    \App\Models\BookingEmi::create([
                        'booking_id' => $booking->id,
                        'customer_code' => \App\Models\Customer::find($primaryCustomerId)->customer_code ?? null,
                        'installment_no' => $i,
                        'emi_date' => $bDateForEmi->copy()->addMonths($i)->toDateString(),
                        'emi_amount' => $emiAmount,
                        'amount_paid' => 0.00,
                        'amount_left' => $emiAmount,
                        'total_amount_paid' => 0.00,
                        'total_amount_left' => $emiPrincipal,
                        'status' => 'pending',
                        'loan_status' => 'active'
                    ]);
                }
            }


            $this->syncReceiptsAndEmis($booking, $primaryCustomerId);

            \Illuminate\Support\Facades\DB::commit();
            \App\Jobs\SendBookingConfirmationJob::dispatch($booking->id);

            return response()->json(['success' => true, 'message' => 'Booking Saved! Plots Locked.', 'booking_id' => $booking->id]);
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

    private function syncReceiptsAndEmis($booking, $primaryCustomerId)
    {
        // 1. Is customer ki unlinked direct receipts (booking_id NULL) check karein
        $unlinkedQuery = \App\Models\ReceiptVoucher::where('customer_id', $primaryCustomerId)
            ->whereNull('booking_id')
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled');

        // Agar booking par pehle se passbook_no hai, toh sirf usi passbook (ya blank passbook) ki receipts link karein
        if (!empty($booking->passbook_no)) {
            $unlinkedQuery->where(function ($q) use ($booking) {
                $q->where('passbook_no', $booking->passbook_no)
                    ->orWhereNull('passbook_no')
                    ->orWhere('passbook_no', '');
            });
        }

        $unlinkedReceipts = $unlinkedQuery->get();

        if ($unlinkedReceipts->isNotEmpty()) {
            // Unique passbook_no nikal kar booking me set karein (agar booking me khali hai)
            $directPassbook = $unlinkedReceipts->whereNotNull('passbook_no')
                ->where('passbook_no', '!=', '')
                ->value('passbook_no');

            if (empty($booking->passbook_no) && !empty($directPassbook)) {
                $booking->update(['passbook_no' => $directPassbook]);
            }

            // Sirf is unique passbook (ya bina passbook) wali unlinked receipts ko is booking_id se link karein
            $idsToLink = $unlinkedReceipts->filter(function ($r) use ($booking) {
                return empty($booking->passbook_no)
                    || empty($r->passbook_no)
                    || $r->passbook_no == $booking->passbook_no;
            })->pluck('id');

            if ($idsToLink->isNotEmpty()) {
                \App\Models\ReceiptVoucher::whereIn('id', $idsToLink)
                    ->update([
                        'booking_id'  => $booking->id,
                        'passbook_no' => $booking->passbook_no ?: \Illuminate\Support\Facades\DB::raw('passbook_no')
                    ]);
            }
        }

        // 2. Is booking ki SAARI active receipts fetch karein (purani + nayi linked)
        $allReceipts = \App\Models\ReceiptVoucher::where('booking_id', $booking->id)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->get();

        if ($allReceipts->isEmpty()) return;

        // 3. Total Paid & Principal calculate karein
        $totalPaidAll = $allReceipts->whereNotIn('receipt_type', ['Penalty', 'Offer'])->sum('amount');
        $totalPaidPrincipal = $allReceipts->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])->sum('amount');

        // 4. Fresh EMIs par total paid principal adjust karein
        if ($totalPaidPrincipal > 0) {
            $pendingEmis = \App\Models\BookingEmi::where('booking_id', $booking->id)
                ->whereIn('status', ['pending', 'partial'])
                ->orderBy('installment_no', 'asc')
                ->get();

            $amountToDeduct = (float) $totalPaidPrincipal;
            foreach ($pendingEmis as $emi) {
                if ($amountToDeduct <= 0) break;
                $fillableAmount = (float) $emi->amount_left;

                if ($amountToDeduct >= $fillableAmount) {
                    $emi->update([
                        'amount_paid'       => $emi->amount_paid + $fillableAmount,
                        'amount_left'       => 0,
                        'status'            => 'paid',
                        'total_amount_paid' => \Illuminate\Support\Facades\DB::raw("total_amount_paid + $fillableAmount"),
                        'total_amount_left' => \Illuminate\Support\Facades\DB::raw("total_amount_left - $fillableAmount"),
                    ]);
                    $amountToDeduct -= $fillableAmount;
                } else {
                    $emi->update([
                        'amount_paid'       => $emi->amount_paid + $amountToDeduct,
                        'amount_left'       => $emi->amount_left - $amountToDeduct,
                        'status'            => 'partial',
                        'total_amount_paid' => \Illuminate\Support\Facades\DB::raw("total_amount_paid + $amountToDeduct"),
                        'total_amount_left' => \Illuminate\Support\Facades\DB::raw("total_amount_left - $amountToDeduct"),
                    ]);
                    $amountToDeduct = 0;
                }
            }
        }

        // 5. Status confirm aur plots booked karein agar >= 1100 jama hai
        if ($totalPaidAll >= 1100 && $booking->status === 'pending') {
            $booking->update(['status' => 'confirmed']);
            $booking->load('bookingUnits.propertyUnit');
            foreach ($booking->bookingUnits as $bu) {
                if ($bu->propertyUnit) {
                    $bu->propertyUnit->update(['availability_status' => 'booked']);
                }
            }
        }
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
            return response()->json(['success' => true, 'data' => ['plot_discount_percentage' => 0, 'construction_discount_percentage' => 0]]);
        }

        $totalPlot = 0;
        $totalConst = 0;

        foreach ($sacrifices as $sac) {
            $fromDesig = \App\Models\Designation::find($sac['from_designation_id'] ?? null);
            $toDesig   = \App\Models\Designation::find($sac['to_designation_id'] ?? null);
            $type      = $sac['discount_type'] ?? 'both';

            $calc = $this->calculateSacrificeCommission($fromDesig, $toDesig, $type);
            $totalPlot  += $calc['plot'];
            $totalConst += $calc['construction'];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'plot_discount_percentage'         => round($totalPlot, 2),
                'construction_discount_percentage' => round($totalConst, 2),
            ]
        ]);
    }

    // 🔥 THE ULTIMATE PRICING ENGINE (100% FRONTEND DRIVEN) 🔥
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

            $isVilla = (stripos($unit->entity_type, 'villa') !== false || stripos($unit->entity_type, 'simplex') !== false || stripos($unit->entity_type, 'duplex') !== false);
            $areaTakenSqft = floatval($plot['area_taken']);

            // 1. Mixed mode aur Normal mode ke hisaab se Target Category aur SubType nikalo
            $isMixed = $request->property_type_id === 'mixed';
            $targetCatId = ($isVilla && $isMixed) ? $request->villa_category_id : $request->property_category_id;
            $targetSubTypeId = $isVilla ? $request->property_sub_type_id : null;

            // 2. LIVE RATE MATCHING (Decoupled from Area)
            $rateQuery = \App\Models\PropertyRate::where('property_category_id', $targetCatId)
                ->where('status', 'active')
                ->whereDate('start_date', '<=', today())
                ->where(function ($q) {
                    $q->whereNull('end_date')->orWhereDate('end_date', '>=', today());
                });

            if ($targetSubTypeId) {
                $rateQuery->where('property_sub_type_id', $targetSubTypeId);
            } else {
                $rateQuery->whereNull('property_sub_type_id');
            }

            $rateObj = $rateQuery->orderBy('start_date', 'desc')->first();
            $baseRate = $rateObj ? $rateObj->rate_amount : 0;

            if ($baseRate == 0) {
                return response()->json(['success' => false, 'message' => "Rate missing for Area {$areaTakenSqft} SqFt with selected Category/Sub-Type! Check Master Rates."]);
            }

            // Calculation
            $plotBaseCost = $areaTakenSqft * $baseRate;
            $effectiveRate = max(0, $baseRate - $emiDiscountPerSqft);
            $effectivePlotCost = $areaTakenSqft * $effectiveRate;

            $originalChargesAmount = 0;
            $effectiveChargesAmount = 0;

            if (!empty($unit->charge_ids)) {
                $cIdsArray = is_string($unit->charge_ids) ? json_decode($unit->charge_ids, true) : $unit->charge_ids;
                if (is_array($cIdsArray)) {
                    $charges = \App\Models\PropertyCharge::whereIn('id', $cIdsArray)->get();
                    foreach ($charges as $c) {
                        $originalChargesAmount += ($plotBaseCost * $c->charge_percentage) / 100;
                        $effectiveChargesAmount += ($effectivePlotCost * $c->charge_percentage) / 100;
                    }
                }
            }

            $plotTotalOriginal = $plotBaseCost + $originalChargesAmount;
            $plotTotalEffective = $effectivePlotCost + $effectiveChargesAmount;

            // Rate discount + Charges par bacha hua 10% dono include ho jayega
            $plotEmiDiscount = $plotTotalOriginal - $plotTotalEffective;

            $totalOriginalBaseAmount += $plotTotalOriginal;
            $totalEmiDiscountAmount += $plotEmiDiscount;

            $details[] = [
                'unit' => $unit->unit_number,
                'original_rate' => $baseRate,
                'effective_rate' => $effectiveRate,
                'emi_discount_per_sqft' => $emiDiscountPerSqft,
                'plot_cost' => $effectivePlotCost,
                'charges_amount' => $effectiveChargesAmount,
                'total_original_value' => $plotTotalOriginal,
                'total_effective_value' => $plotTotalEffective,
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

        // 🔥 NAYA FIX: 'creator', 'customer.teamHeadMember' aur Designations ko Eager Load kiya 🔥
        $query = Booking::with([
            'customer.teamHeadMember',
            'phase',
            'project',
            'company',
            'branch',
            'bookingUnits.propertyUnit',
            'creator',
            'cadreDiscounts.member',
            'cadreDiscounts.fromDesignation',
            'cadreDiscounts.toDesignation'
        ]);

        // Scope Security
        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);

            if ($context->is_director) {
                // Director ko puri company ka dikhega
            } elseif ($context->role_level === 'employee') {
                // 🟢 EMPLOYEE: Sirf wo jo usne khud banayi ho (Apni ID aur Apne Model Type se)
                $query->where('created_by', auth()->id())
                    ->where('created_by_type', 'App\\Models\\User'); // Ya jo bhi aapka employee model ho
            } elseif ($context->role_level === 'member') {
                // 🟢 MEMBER: Wo booking jo khud banayi ho, YA Team Head ho, YA uske Declaration JSON me shamil ho
                $query->where(function ($q) use ($context) {

                    // 1. Ya toh is member ne khud booking create ki ho
                    $q->where(function ($subQ) {
                        $subQ->where('created_by', auth()->id())
                            ->where('created_by_type', 'App\\Models\\Member');
                    })

                        // 2. Ya fir ye member us customer ka Team Head ho
                        ->orWhereHas('customer', function ($cq) use ($context) {
                            $cq->where('team_head', $context->profile_id);
                        })

                        // 3. 🔥 THE ULTIMATE FIX: Slash (/) ko Wildcard (%) se replace kar diya 🔥
                        ->orWhereHas('customer', function ($cq) use ($context) {

                            // Isse 'ABDPL-M/007' ban jayega 'ABDPL-M%007'. Ab slashes ka koi jhanjhat nahi!
                            $wildcardProfileId = str_replace('/', '%', $context->profile_id);

                            $cq->whereIn('declaration_token', function ($subQuery) use ($wildcardProfileId) {
                                $subQuery->select('token_no')
                                    ->from('declaration_forms')
                                    // Seedha wildcard match karega
                                    ->where('declaration_form', 'LIKE', '%' . $wildcardProfileId . '%');
                            });
                        });
                });
            } elseif (!$context->is_director && $context->branch_id) {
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

            // 🔥 NAYA: Cancellation hone par Email trigger 🔥
            // \App\Jobs\SendBookingCancellationJob::dispatch($booking->id);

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

                    $rateQuery = \App\Models\PropertyRate::where('property_category_id', $booking->property_category_id)->where('status', 'active');
                    if ($booking->property_sub_type_id) {
                        $rateQuery->where('property_sub_type_id', $booking->property_sub_type_id);
                    } else {
                        $rateQuery->whereNull('property_sub_type_id');
                    }
                    $rateObj = $rateQuery->orderBy('start_date', 'desc')->first();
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
                        $remUnit->virtual_area = $p['remaining_area'] ?? null;
                        $remUnit->save();

                        // 2. Anchor Plot (Kata hua Booked Tukda, e.g. 179)
                        $unit->update([
                            'is_sliced' => true,
                            'availability_status' => 'booked',
                            'display_unit_number' => $anchorName,
                            'virtual_boundaries' => $bookedB,
                            'virtual_map_coordinates' => $p['booked_coords'] ?? null,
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

            if ($request->has('custom_emi_months') && $request->custom_emi_months > 0) {
                $months = (int) $request->custom_emi_months;
                $netPayable = (float) $booking->net_payable;
                $emiAmount = round($netPayable / $months, 2);
                $bookingDate = \Carbon\Carbon::now();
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

    // 🔥 FIXED: Always return logged_in_position even when Customer is New (ID = 0) 🔥
    public function checkCustomerDeclaration(Request $request, $ids)
    {
        try {
            // 1. SABSE PEHLE Logged-in Member ki Aukaat (Position) Nikalo
            $loggedInPos = 12; // Default MD ki position (for Admin/Employee)
            if ($request->has('profile_id') && !empty($request->profile_id)) {
                $loggedInMember = \App\Models\Member::where('member_id', $request->profile_id)->first();
                if ($loggedInMember && $loggedInMember->designation_id) {
                    $desig = \App\Models\Designation::find($loggedInMember->designation_id);
                    if ($desig && $desig->position !== null) {
                        $loggedInPos = (int) $desig->position;
                    }
                }
            }

            $idArray = array_filter(explode(',', $ids), function ($val) {
                return is_numeric($val) && (int)$val > 0;
            });

            // Agar Naya Customer ban raha hai (Quick Customer Modal), toh position ke sath return karo
            if (empty($idArray)) {
                return response()->json([
                    'success' => true,
                    'has_declaration' => false,
                    'forms' => [],
                    'latest_token' => null,
                    'team_head' => null,
                    'team_head_name' => null,
                    'logged_in_position' => $loggedInPos
                ]);
            }

            $customers = \App\Models\Customer::whereIn('id', $idArray)->get();
            if ($customers->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No customers found.',
                    'logged_in_position' => $loggedInPos
                ]);
            }

            $tokens = $customers->pluck('declaration_token')->filter()->unique()->toArray();

            $forms = \App\Models\DeclarationForm::whereIn('customer_id', $idArray)
                ->orWhereIn('token_no', $tokens)
                ->orderBy('id', 'desc')
                ->get()
                ->unique('token_no');

            $formattedForms = [];
            foreach ($forms as $f) {
                $rows = $f->declaration_rows;
                if (is_string($rows)) $rows = json_decode($rows, true);
                if (is_string($rows)) $rows = json_decode($rows, true);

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
                    'date' => $f->created_at ? $f->created_at->format('d M Y, h:i A') : '',
                    'rows' => is_array($rows) ? $rows : []
                ];
            }

            $primaryCustomer = $customers->firstWhere('id', reset($idArray)) ?? $customers->first();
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
                'team_head_name' => $teamHeadName,
                'logged_in_position' => $loggedInPos
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'logged_in_position' => 12]);
        }
    }

    // 🔥 UPDATE 2: getCadreLimits (Split Plot/Construction Limits + Logged-In Position) 🔥
    public function getCadreLimits(Request $request, $customerId)
    {
        try {
            $customer = \App\Models\Customer::findOrFail($customerId);

            $tokenToUse = $request->token_no ?? $customer->declaration_token;

            if (empty($tokenToUse)) {
                return response()->json(['success' => false, 'message' => 'Declaration missing.']);
            }

            $declaration = \App\Models\DeclarationForm::where('token_no', $tokenToUse)->first();
            if (!$declaration) return response()->json(['success' => false, 'message' => 'Invalid Declaration Token.']);

            $formRows = $declaration->declaration_rows;
            if (is_string($formRows)) {
                $formRows = json_decode($formRows, true);
            }
            if (is_string($formRows)) {
                $formRows = json_decode($formRows, true);
            }

            // Team Head Fallback
            $teamHeadId = $customer->team_head;
            if (empty($teamHeadId) && is_array($formRows) && count($formRows) > 0) {
                $teamHeadId = $formRows[0]['member_id'];
            }

            if (empty($teamHeadId)) return response()->json(['success' => false, 'message' => 'Team Head missing.']);

            $allowedMembers = [];
            $highestDownlinePos = 0;
            $downlineMembers = [];

            if (is_array($formRows)) {
                foreach ($formRows as $row) {
                    $mem = \App\Models\Member::where('member_id', $row['member_id'])->first();
                    $desigFrom = \App\Models\Designation::find($row['designation_from']);
                    $desigTo = \App\Models\Designation::find($row['designation_to']);
                    $cType = $row['discount_type'] ?? 'both';

                    if ($mem && $desigFrom && $desigTo) {
                        $maxD = (int) max($desigFrom->position, $desigTo->position);
                        $minD = (int) min($desigFrom->position, $desigTo->position);

                        if ($maxD > $highestDownlinePos && $mem->member_id !== $teamHeadId) {
                            $highestDownlinePos = $maxD;
                        }

                        if (!isset($downlineMembers[$mem->member_id])) {
                            $downlineMembers[$mem->member_id] = [
                                'member_id' => $mem->member_id,
                                'member_name' => $mem->member_name,
                                'allowed_from_pos' => $maxD,
                                'allowed_to_pos' => $minD,
                                'plot_from_pos' => null,
                                'plot_to_pos' => null,
                                'const_from_pos' => null,
                                'const_to_pos' => null,
                            ];
                        } else {
                            // Merge overall min/max if split rows exist for the same member
                            $downlineMembers[$mem->member_id]['allowed_from_pos'] = max($downlineMembers[$mem->member_id]['allowed_from_pos'], $maxD);
                            $downlineMembers[$mem->member_id]['allowed_to_pos'] = min($downlineMembers[$mem->member_id]['allowed_to_pos'], $minD);
                        }

                        // Map Plot specific limits
                        if ($cType === 'plot' || $cType === 'both') {
                            $downlineMembers[$mem->member_id]['plot_from_pos'] = $maxD;
                            $downlineMembers[$mem->member_id]['plot_to_pos'] = $minD;
                        }
                        // Map Construction specific limits
                        if ($cType === 'construction' || $cType === 'both') {
                            $downlineMembers[$mem->member_id]['const_from_pos'] = $maxD;
                            $downlineMembers[$mem->member_id]['const_to_pos'] = $minD;
                        }
                    }
                }
            }

            $teamHead = \App\Models\Member::where('member_id', $teamHeadId)->first();

            if ($teamHead) {
                $designationQuery = \App\Models\Designation::whereHas('department', function ($q) use ($customer) {
                    $q->where(function ($sub) use ($customer) {
                        $sub->whereNull('company_ids')
                            ->orWhereJsonContains('company_ids', 'all')
                            ->orWhereJsonContains('company_ids', (string)$customer->company_id)
                            ->orWhereJsonContains('company_ids', (int)$customer->company_id);
                    });
                })->where('id', $teamHead->designation_id)->first();

                $maxPos = $designationQuery ? (int) $designationQuery->position : 12;

                $teamHeadAllowedTo = ($highestDownlinePos > 0) ? ($highestDownlinePos + 1) : 1;
                if ($teamHeadAllowedTo > $maxPos) {
                    $teamHeadAllowedTo = $maxPos;
                }

                // Agar Team Head pehle se declaration form rows me maujood hai, toh uske declared limits rakho, warna default fallback
                if (isset($downlineMembers[$teamHead->member_id])) {
                    $thEntry = $downlineMembers[$teamHead->member_id];
                    $thEntry['member_name'] = $teamHead->member_name . ' (Team Head)';
                    $allowedMembers[$teamHead->member_id] = $thEntry;
                } else {
                    $allowedMembers[$teamHead->member_id] = [
                        'member_id' => $teamHead->member_id,
                        'member_name' => $teamHead->member_name . ' (Team Head)',
                        'allowed_from_pos' => $maxPos,
                        'allowed_to_pos' => $teamHeadAllowedTo,
                        'plot_from_pos' => $maxPos,
                        'plot_to_pos' => $teamHeadAllowedTo,
                        'const_from_pos' => $maxPos,
                        'const_to_pos' => $teamHeadAllowedTo,
                    ];
                }
            }

            foreach ($downlineMembers as $k => $v) {
                if (!isset($allowedMembers[$k])) {
                    $allowedMembers[$k] = $v;
                }
            }

            // Logged-in Member ki Position nikalna
            $loggedInPos = 12;
            if ($request->has('profile_id') && !empty($request->profile_id)) {
                $loggedInMember = \App\Models\Member::where('member_id', $request->profile_id)->first();
                if ($loggedInMember && $loggedInMember->designation_id) {
                    $desig = \App\Models\Designation::find($loggedInMember->designation_id);
                    if ($desig) {
                        $loggedInPos = (int) $desig->position;
                    }
                }
            }

            return response()->json([
                'success' => true,
                'team_head' => $teamHeadId,
                'allowed_members' => array_values($allowedMembers),
                'logged_in_position' => $loggedInPos
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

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
                'cadreDiscounts.member',
                'cadreDiscounts.fromDesignation',
                'cadreDiscounts.toDesignation',
                'emiPlan'
            ])->findOrFail($id);

            // 🔥 FIX 3: Load Co-Applicants Completely 🔥
            $coAppIds = json_decode($booking->co_applicant_ids, true);
            if ($coAppIds && is_array($coAppIds) && count($coAppIds) > 0) {
                // Remove potential quotes or brackets if stored improperly
                $cleanIds = [];
                foreach ($coAppIds as $cid) {
                    $cleanId = trim($cid, ' "\[\]');
                    if (is_numeric($cleanId)) {
                        $cleanIds[] = (int) $cleanId;
                    }
                }
                if (!empty($cleanIds)) {
                    $booking->co_applicants = \App\Models\Customer::whereIn('id', $cleanIds)->get();
                } else {
                    $booking->co_applicants = [];
                }
            } else {
                $booking->co_applicants = [];
            }

            return response()->json(['success' => true, 'data' => $booking]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }


    public function updateBooking(Request $request, $id)
    {
        $request->validate([
            'base_amount' => 'required|numeric',
            'net_payable' => 'required|numeric',
            'customer_ids' => 'required'
        ]);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $booking = Booking::with('bookingUnits.propertyUnit')->findOrFail($id);

            // 🔥 FIX: Update ke dauran Booking ka purana status hi rakhna hai 🔥
            $finalStatus = $booking->status;
            $plotStatus = ($finalStatus === 'pending') ? 'locked' : 'booked';

            if ($request->has('is_map_edited') && $request->is_map_edited === 'true') {
                $plots = json_decode($request->booking_plot_data, true) ?? [];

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
                $booking->bookingUnits()->delete();

                $anchorName = null;
                if (is_array($plots) && count($plots) > 0 && isset($plots[0]['id'])) {
                    $firstPlot = \App\Models\PropertyUnit::find($plots[0]['id']);
                    $anchorName = $firstPlot ? $firstPlot->unit_number : null;
                }

                foreach ($plots as $p) {
                    if (!isset($p['id'], $p['area_taken'], $p['is_sliced'])) continue;
                    $unit = \App\Models\PropertyUnit::find($p['id']);
                    if (!$unit) continue;

                    $rateQuery = \App\Models\PropertyRate::where('property_category_id', $request->property_category_id)->where('status', 'active');
                    if ($request->property_sub_type_id) {
                        $rateQuery->where('property_sub_type_id', $request->property_sub_type_id);
                    } else {
                        $rateQuery->whereNull('property_sub_type_id');
                    }
                    $rateObj = $rateQuery->orderBy('start_date', 'desc')->first();
                    $rate = $rateObj ? $rateObj->rate_amount : 0;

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
                            'availability_status' => $plotStatus, // Dynamically Linked
                            'display_unit_number' => $anchorName,
                            'virtual_boundaries' => $bookedB,
                            'virtual_map_coordinates' => $p['booked_coords'] ?? null,
                            'virtual_area' => $p['area_taken'] ?? null
                        ]);
                    } else {
                        $unit->update([
                            'availability_status' => $plotStatus, // Dynamically Linked
                            'display_unit_number' => $anchorName
                        ]);
                    }
                }
            }

            $rawCustIds = $request->customer_ids;
            $customerIdsArray = is_string($rawCustIds) ? explode(',', $rawCustIds) : (array) $rawCustIds;
            $primaryCustomerId = isset($customerIdsArray[0]) ? (int) trim($customerIdsArray[0]) : $booking->customer_id;
            $coApplicants = count($customerIdsArray) > 1 ? array_slice($customerIdsArray, 1) : null;
            $coApplicantsJson = $coApplicants ? json_encode(array_values($coApplicants)) : null;

            $booking->update([
                'booking_date' => $request->booking_date,
                'property_type_id' => $request->property_type_id === 'mixed' ? null : $request->property_type_id,
                'property_category_id' => $request->property_category_id,
                'property_sub_type_id' => $request->property_sub_type_id,
                'customer_id' => $primaryCustomerId,
                'co_applicant_ids' => $coApplicantsJson,
                'booking_type' => $request->booking_type,
                'temp_plot' => $request->booking_type === 'token' ? $request->temp_plot : null,
                'temp_plot' => $request->booking_type === 'token' ? $request->temp_plot : null,

                'temp_plot' => $request->booking_type === 'token' ? $request->temp_plot : null,

                // 🔥 FIX 1: Yahan bhi fallback lagayein
                'total_area' => $request->total_area ?: 0,

                'emi_plan_id' => $request->emi_plan_id,
                'custom_emi_months' => $request->custom_emi_months,

                // 🔥 FIX 2: Fallback for base_amount
                'base_amount' => $request->base_amount ?: 0,
                'std_discount_percent' => $request->std_discount_percent ?? 0,
                'std_discount_amount' => $request->std_discount_amount ?? 0,
                'downpayment_amount' => $request->downpayment_amount ?? 0,
                'discount_amount' => $request->discount_amount,
                'net_payable' => $request->net_payable,
                'status' => $finalStatus, // Status remains the same as before
            ]);

            if ($request->has('cadre_sacrifices_data')) {
                $sacrifices = json_decode($request->cadre_sacrifices_data, true) ?? [];
                if (isset($booking->id) && $request->isMethod('put')) {
                    $booking->cadreDiscounts()->delete();
                }

                $cadreDiscountJsonEntries = [];

                if (is_array($sacrifices) && !empty($sacrifices)) {
                    foreach ($sacrifices as $sac) {
                        if (!isset($sac['member_id'], $sac['from_designation_id'], $sac['to_designation_id'], $sac['discount_type'])) continue;

                        $fromDesig = \App\Models\Designation::find($sac['from_designation_id']);
                        $toDesig   = \App\Models\Designation::find($sac['to_designation_id']);
                        $type      = strtolower(trim($sac['discount_type']));

                        $calc = $this->calculateSacrificeCommission($fromDesig, $toDesig, $type);
                        $plotDiscount  = $calc['plot'];
                        $constDiscount = $calc['construction'];
                        $rowDiscount   = round($plotDiscount + $constDiscount, 2);

                        $associateMember = \App\Models\Member::where('member_id', $sac['member_id'])
                            ->orWhere('id', is_numeric($sac['member_id']) ? (int) $sac['member_id'] : 0)
                            ->first();

                        if ($associateMember) {
                            \App\Models\BookingCadreDiscount::create([
                                'booking_id'          => $booking->id,
                                'associate_member_id' => $associateMember->id,
                                'from_designation_id' => $sac['from_designation_id'],
                                'to_designation_id'   => $sac['to_designation_id'],
                                'discount_type'       => $type,
                                'discount_percentage' => $rowDiscount,
                            ]);

                            $cadreDiscountJsonEntries[] = [
                                'member_id'           => $associateMember->member_id,
                                'from_designation_id' => $sac['from_designation_id'],
                                'to_designation_id'   => $sac['to_designation_id'],
                                'discount_type'       => $type,
                                'discount'            => [
                                    'plot'         => $plotDiscount,
                                    'construction' => $constDiscount,
                                ],
                            ];
                        }
                    }
                }

                $this->syncCadreDiscountToDeclaration(
                    $primaryCustomerId,
                    $cadreDiscountJsonEntries,
                    $request->input('declaration_token')
                );
            }

            // =========================================================
            // 🔥 FIXED: SMART EMI SCHEDULE RE-GENERATOR (Custom & Standard)
            // =========================================================
            $months = 0;
            if ($request->has('custom_emi_months') && $request->custom_emi_months > 0) {
                $months = (int) $request->custom_emi_months;
            } elseif ($request->has('emi_plan_id') && $request->emi_plan_id != '') {
                $plan = \App\Models\PropertyEmiPlan::find($request->emi_plan_id);
                if ($plan) $months = (int) $plan->emi_tenure;
            }

            // Pehle ke EMIs uda do (Kyunki update ho raha hai)
            \App\Models\BookingEmi::where('booking_id', $booking->id)->delete();

            if ($months > 0) {
                $netPayable = (float) $booking->net_payable;
                $dpAmount = (float) ($booking->downpayment_amount ?? 0);
                $emiPrincipal = max(0, $netPayable - $dpAmount);
                $emiAmount = round($emiPrincipal / $months, 2);
                $bookingDate = \Carbon\Carbon::parse($booking->booking_date ?? now());

                for ($i = 1; $i <= $months; $i++) {
                    \App\Models\BookingEmi::create([
                        'booking_id' => $booking->id,
                        'customer_code' => \App\Models\Customer::find($primaryCustomerId)->customer_code ?? null,
                        'installment_no' => $i,
                        'emi_date' => $bookingDate->copy()->addMonths($i)->toDateString(),
                        'emi_amount' => $emiAmount,
                        'amount_paid' => 0.00,
                        'amount_left' => $emiAmount,
                        'total_amount_paid' => 0.00,
                        'total_amount_left' => $emiPrincipal,
                        'status' => 'pending',
                        'loan_status' => 'active'
                    ]);
                }
            }
            $this->syncReceiptsAndEmis($booking, $primaryCustomerId);

            \Illuminate\Support\Facades\DB::commit();
            \App\Jobs\SendBookingConfirmationJob::dispatch($booking->id, true);

            return response()->json(['success' => true, 'message' => 'Booking Updated Successfully!', 'booking_id' => $booking->id]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function bulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        $livePerms = self::getLiveActivePermissions(auth()->user());

        // Agar permission check karna hai (optional)
        if (!$context->is_god && !in_array('bookings_delete', $livePerms)) {
            return response()->json(['message' => 'Unauthorized!'], 403);
        }

        $request->validate(['ids' => 'required|array']);

        // Soft delete all selected bookings
        \App\Models\Booking::whereIn('id', $request->ids)->delete();

        return response()->json(['success' => true, 'message' => count($request->ids) . ' Bookings deleted.']);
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

    // 🔥 NAYA: Approve / Reject Action Engine 🔥
    public function updateStatus(Request $request, $id)
    {
        $request->validate(['action' => 'required|in:approve,reject']);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $booking = Booking::with('bookingUnits.propertyUnit')->findOrFail($id);

            if ($request->action === 'approve') {
                $booking->update(['status' => 'confirmed']);

                // Map par 'locked' se 'booked' karna
                foreach ($booking->bookingUnits as $bu) {
                    if ($bu->propertyUnit) {
                        $bu->propertyUnit->update(['availability_status' => 'booked']);
                    }
                }

                $msg = "Booking Approved & Confirmed!";
                \App\Jobs\SendBookingConfirmationJob::dispatch($booking->id);
            } elseif ($request->action === 'reject') {
                $booking->update(['status' => 'cancelled']);

                // Map par wapas release aur merge karna
                $rootsToCheck = [];
                foreach ($booking->bookingUnits as $bu) {
                    if ($bu->propertyUnit) {
                        $bu->propertyUnit->update([
                            'availability_status' => 'available',
                            'display_unit_number' => $bu->propertyUnit->unit_number
                        ]);
                        $root = $bu->propertyUnit;
                        while ($root->parent_id != null) {
                            $root = \App\Models\PropertyUnit::find($root->parent_id);
                        }
                        $rootsToCheck[$root->id] = $root;
                    }
                }
                foreach ($rootsToCheck as $rootId => $root) {
                    $this->attemptTreeMerge($rootId);
                }

                $msg = "Booking Rejected & Plots Freed!";
                // 🔥 NAYA: Cancel/Reject Email Job (Aapko ye job banani padegi agar nahi hai toh) 🔥
                // \App\Jobs\SendBookingCancellationJob::dispatch($booking->id); 
            }

            \Illuminate\Support\Facades\DB::commit();
            return response()->json(['success' => true, 'message' => $msg]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    private function syncCadreDiscountToDeclaration($primaryCustomerId, array $cadreDiscountEntries, ?string $tokenNo = null): void
    {
        $customer = \App\Models\Customer::find($primaryCustomerId);
        $targetToken = $tokenNo ?: ($customer->declaration_token ?? null);

        $declaration = null;
        if (!empty($targetToken)) {
            $declaration = \App\Models\DeclarationForm::where('token_no', $targetToken)->latest('id')->first();
        }
        if (!$declaration && $primaryCustomerId) {
            $declaration = \App\Models\DeclarationForm::where('customer_id', $primaryCustomerId)->latest('id')->first();
        }
        if (!$declaration) return;

        $payload = $declaration->structured_payload;
        $payload['cadre_discount'] = $cadreDiscountEntries;

        $declaration->update([
            'declaration_form' => $payload,
        ]);
    }
}
