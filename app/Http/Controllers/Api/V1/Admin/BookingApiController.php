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

        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }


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
            'customer_ids'       => 'required',
            'phase_id'           => 'required',
            'builtup_area'       => 'nullable|numeric|min:0',
            'carpet_area'        => 'nullable|numeric|min:0',
            'super_builtup_area' => 'nullable|numeric|min:0',
            'extent'             => 'nullable|numeric|min:0',
        ], [
            'customer_ids.required' => 'Please select at least one customer.'
        ]);

        $context = $this->getGlobalContext();
        if ($context && $context->is_director && !$this->isCompanyAllowed($context, $request->company_id)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized Company Scope!'], 403);
        }


        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $plots = json_decode($request->booking_plot_data, true) ?? [];

            if (is_array($plots) && count($plots) > 0) {
                $plotIds = array_column($plots, 'id');
                $lockedUnits = \App\Models\PropertyUnit::whereIn('id', $plotIds)->lockForUpdate()->get();
                foreach ($lockedUnits as $lu) {
                    if ($lu->availability_status === 'booked' || $lu->is_split_container) {
                        throw new \Exception("Oops! {$lu->unit_number} was just booked by another user right now. Please select another.");
                    }
                }
            }

            // Nayi booking hamesha PENDING aur plot LOCKED rahega jab tak Receipt na bane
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
                'booking_number'       => 'BKG-' . strtoupper(uniqid()),
                'company_id'           => $request->company_id,
                'branch_id'            => ($request->branch_id === 'HO' || $request->branch_id == '') ? null : $request->branch_id,
                'project_id'           => $request->project_id,
                'phase_id'             => $request->phase_id,
                'booking_date'         => $bookingDate,
                'property_type_id'     => $request->property_type_id === 'mixed' ? null : $request->property_type_id,
                'property_category_id' => $request->property_category_id,
                'property_sub_type_id' => $request->property_sub_type_id,
                'customer_id'          => $primaryCustomerId,
                'co_applicant_ids'     => $coApplicantsJson,
                'booking_type'         => $request->booking_type,
                'temp_plot'            => $request->booking_type === 'token' ? $request->temp_plot : null,
                'total_area'           => $request->total_area ?: 0,
                'builtup_area'         => $request->filled('builtup_area') ? $request->builtup_area : null,
                'carpet_area'          => $request->filled('carpet_area') ? $request->carpet_area : null,
                'super_builtup_area'   => $request->filled('super_builtup_area') ? $request->super_builtup_area : null,
                'extent'               => $request->filled('extent') ? $request->extent : null,
                'emi_plan_id'          => $request->emi_plan_id,
                'custom_emi_months'    => $request->custom_emi_months,
                'base_amount'          => $request->base_amount ?: 0,
                'std_discount_percent' => $request->std_discount_percent ?? 0,
                'std_discount_amount'  => $request->std_discount_amount ?? 0,
                'downpayment_amount'   => $request->downpayment_amount ?? 0,
                'discount_amount'      => $request->discount_amount,
                'net_payable'          => $request->net_payable,
                'status'               => $finalStatus,
                'created_by'           => auth()->id() ?? 1,
                'created_by_type'      => auth()->check() ? get_class(auth()->user()) : 'App\\Models\\User',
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

            // Binary-Tree Plot Slicing + Merged Display Label (e.g. 77+76A)
            $mergedDisplayLabel = is_array($plots) ? $this->buildMergedDisplayLabel($plots) : null;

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

                    if ($p['is_sliced']) {
                        $bookedUnit = $this->executeBinaryPlotSplit($unit, $p, $plotStatus, $mergedDisplayLabel);
                        $targetUnitId = $bookedUnit->id;
                    } else {
                        $unit->update([
                            'availability_status' => $plotStatus,
                            'display_unit_number' => $mergedDisplayLabel ?: $unit->unit_number,
                        ]);
                        $targetUnitId = $unit->id;
                    }

                    \App\Models\BookingUnit::create([
                        'booking_id'       => $booking->id,
                        'property_unit_id' => $targetUnitId,
                        'area_taken'       => $p['area_taken'],
                        'rate_applied'     => $rate,
                        'total_amount'     => $p['area_taken'] * $rate,
                    ]);
                }
            }

            $this->syncBookingUnitsFinalRates($booking);

            // SMART EMI SCHEDULE GENERATOR (Creates EMIs if Custom OR Standard Plan selected)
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
                        'booking_id'        => $booking->id,
                        'customer_code'     => \App\Models\Customer::find($primaryCustomerId)->customer_code ?? null,
                        'installment_no'    => $i,
                        'emi_date'          => $bDateForEmi->copy()->addMonths($i)->toDateString(),
                        'emi_amount'        => $emiAmount,
                        'amount_paid'       => 0.00,
                        'amount_left'       => $emiAmount,
                        'total_amount_paid' => 0.00,
                        'total_amount_left' => $emiPrincipal,
                        'status'            => 'pending',
                        'loan_status'       => 'active'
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
    // PHASE 2: UPGRADED API ENGINE
    // ==========================================

    // 1. Members Dropdown API (For Cadre Sacrifice)
    public function getActiveMembers(Request $request)
    {
        $query = \App\Models\Member::where('status', 'active');

        $context = $this->getGlobalContext();
        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }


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

        if (!empty($booking->passbook_no)) {
            $unlinkedQuery->where(function ($q) use ($booking) {
                $q->where('passbook_no', $booking->passbook_no)
                    ->orWhereNull('passbook_no')
                    ->orWhere('passbook_no', '');
            });
        }

        $unlinkedReceipts = $unlinkedQuery->get();

        if ($unlinkedReceipts->isNotEmpty()) {
            $directPassbook = $unlinkedReceipts->whereNotNull('passbook_no')
                ->where('passbook_no', '!=', '')
                ->value('passbook_no');

            if (empty($booking->passbook_no) && !empty($directPassbook)) {
                $booking->update(['passbook_no' => $directPassbook]);
            }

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

    // THE ULTIMATE PRICING ENGINE (100% FRONTEND DRIVEN)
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
            $plotEmiDiscount = $plotTotalOriginal - $plotTotalEffective;

            $totalOriginalBaseAmount += $plotTotalOriginal;
            $totalEmiDiscountAmount += $plotEmiDiscount;

            $details[] = [
                'unit'                               => $unit->unit_number,
                'original_rate'                      => $baseRate,
                'effective_rate'                     => $effectiveRate,
                'emi_discount_per_sqft'              => $emiDiscountPerSqft,
                'plot_cost'                          => $effectivePlotCost,
                'charges_amount'                     => $effectiveChargesAmount,
                'total_original_value'               => $plotTotalOriginal,
                'total_effective_value'              => $plotTotalEffective,
                'total_emi_discount_for_this_plot'   => $plotEmiDiscount
            ];
        }

        return response()->json([
            'success'              => true,
            'original_base_amount' => $totalOriginalBaseAmount,
            'total_emi_discount'   => $totalEmiDiscountAmount,
            'details'              => $details
        ]);
    }

    // ==========================================
    // BINARY-TREE PLOT SLICING & MERGE ENGINE
    // ==========================================

    /**
     * Naming Rule:
     * 76   -> 76A (booked), 76B (remaining)
     * 76A  -> 76A1 (booked), 76A2 (remaining)
     * 76B  -> 76B1 (booked), 76B2 (remaining)
     * 76A1 -> 76A1A (booked), 76A1B (remaining)
     */
    private function generateSplitChildNames(string $parentName): array
    {
        $trimmed = trim($parentName);
        $lastChar = substr($trimmed, -1);

        if (ctype_digit($lastChar)) {
            return [
                'booked'    => $trimmed . 'A',
                'remaining' => $trimmed . 'B',
            ];
        }

        return [
            'booked'    => $trimmed . '1',
            'remaining' => $trimmed . '2',
        ];
    }

    /**
     * Merged Display Label banata hai: e.g. 77 (full) + 76 (sliced) => "77+76A"
     */
    private function buildMergedDisplayLabel(array $plots): ?string
    {
        $names = [];
        foreach ($plots as $p) {
            if (!isset($p['id'])) continue;
            $unit = \App\Models\PropertyUnit::find($p['id']);
            if (!$unit) continue;

            if (!empty($p['is_sliced'])) {
                $childNames = $this->generateSplitChildNames($unit->unit_number);
                $names[] = $childNames['booked'];
            } else {
                $names[] = (string) $unit->unit_number;
            }
        }
        $names = array_values(array_unique(array_filter($names)));
        return !empty($names) ? implode('+', $names) : null;
    }

    /**
     * Parent plot ko 2 clean leaf children (Booked + Remaining) me split karta hai.
     * Parent ki original boundaries, map_coordinates aur virtual_area safe rehti hain.
     */
    private function executeBinaryPlotSplit(
        \App\Models\PropertyUnit $parentUnit,
        array $p,
        string $plotStatus,
        ?string $mergedDisplayLabel
    ): \App\Models\PropertyUnit {
        $childNames = $this->generateSplitChildNames($parentUnit->unit_number);
        $bookedName = $childNames['booked'];
        $remName    = $childNames['remaining'];

        $origBData = is_array($parentUnit->boundaries)
            ? $parentUnit->boundaries
            : (json_decode($parentUnit->boundaries, true) ?? []);

        $bookedB = isset($p['booked_boundaries']) ? $p['booked_boundaries'] : $origBData;
        $remB    = isset($p['rem_boundaries']) ? $p['rem_boundaries'] : $origBData;

        // Cut side boundaries enforce karo taaki dono children ek dusre ko exact point karein
        $pushDir = strtolower((string) ($p['push_direction'] ?? 'east'));
        if ($pushDir === 'south') {
            $bookedB['south'] = $remName;
            $remB['north']    = $bookedName;
        } elseif ($pushDir === 'north') {
            $bookedB['north'] = $remName;
            $remB['south']    = $bookedName;
        } elseif ($pushDir === 'west') {
            $bookedB['west']  = $remName;
            $remB['east']     = $bookedName;
        } else {
            $bookedB['east']  = $remName;
            $remB['west']     = $bookedName;
        }

        // 1. Booked Child (e.g. 76A ya 76A1)
        $bookedChild = $parentUnit->replicate();
        $bookedChild->parent_id               = $parentUnit->id;
        $bookedChild->unit_number             = $bookedName;
        $bookedChild->display_unit_number     = $mergedDisplayLabel ?: $bookedName;
        $bookedChild->availability_status     = $plotStatus;
        $bookedChild->is_sliced               = false;
        $bookedChild->is_split_container      = false;
        $bookedChild->boundaries              = $bookedB;
        $bookedChild->map_coordinates         = $p['booked_coords'] ?? $parentUnit->map_coordinates;
        $bookedChild->virtual_boundaries      = null;
        $bookedChild->virtual_map_coordinates = null;
        $bookedChild->virtual_area            = $p['area_taken'] ?? null;
        $bookedChild->save();

        // 2. Remaining Child (e.g. 76B ya 76A2)
        $remChild = $parentUnit->replicate();
        $remChild->parent_id               = $parentUnit->id;
        $remChild->unit_number             = $remName;
        $remChild->display_unit_number     = $remName;
        $remChild->availability_status     = 'available';
        $remChild->is_sliced               = false;
        $remChild->is_split_container      = false;
        $remChild->boundaries              = $remB;
        $remChild->map_coordinates         = $p['rem_coords'] ?? $parentUnit->map_coordinates;
        $remChild->virtual_boundaries      = null;
        $remChild->virtual_map_coordinates = null;
        $remChild->virtual_area            = $p['remaining_area'] ?? null;
        $remChild->save();

        // 3. Parent ko split container mark karo (original coords/boundaries/virtual_area safe rahengi)
        $parentUnit->update([
            'is_sliced'           => true,
            'is_split_container'  => true,
            'availability_status' => $plotStatus,
        ]);

        // 4. Touching neighbors ki boundaries update karo
        $this->syncNeighborBoundariesOnSplit(
            $parentUnit->phase_id,
            $parentUnit,
            $bookedName,
            $remName,
            $pushDir,
            [$bookedChild->id, $remChild->id, $parentUnit->id]
        );

        return $bookedChild;
    }

    /**
     * Split hone par aaju-baaju ke plots ki boundary me parentName ko bookedName/remName se update karna
     */
    private function syncNeighborBoundariesOnSplit(
        $phaseId,
        \App\Models\PropertyUnit $parentUnit,
        string $bookedName,
        string $remName,
        string $pushDir,
        array $excludeIds = []
    ): void {
        if (!$phaseId) return;

        $parentName = trim((string) $parentUnit->unit_number);
        $opposite = ['east' => 'west', 'west' => 'east', 'north' => 'south', 'south' => 'north'];

        if ($pushDir === 'west') {
            $bookedSide = 'east';
            $remSide = 'west';
        } elseif ($pushDir === 'north') {
            $bookedSide = 'south';
            $remSide = 'north';
        } elseif ($pushDir === 'south') {
            $bookedSide = 'north';
            $remSide = 'south';
        } else {
            $bookedSide = 'west';
            $remSide = 'east';
        }

        $leafUnits = \App\Models\PropertyUnit::where('phase_id', $phaseId)
            ->where(function ($q) {
                $q->whereNull('is_split_container')->orWhere('is_split_container', 0);
            })
            ->whereNotIn('id', $excludeIds)
            ->get();

        foreach ($leafUnits as $neighbor) {
            $bData = is_array($neighbor->boundaries)
                ? $neighbor->boundaries
                : (json_decode($neighbor->boundaries, true) ?? []);
            if (empty($bData)) continue;

            $changed = false;
            foreach (['north', 'south', 'east', 'west'] as $dir) {
                if (empty($bData[$dir])) continue;

                $tokens = array_map('trim', explode(',', (string) $bData[$dir]));
                $matched = false;
                $newTokens = [];

                foreach ($tokens as $tk) {
                    if (strcasecmp($tk, $parentName) === 0) {
                        $matched = true;
                        $parentSideFacingNeighbor = $opposite[$dir];
                        if ($parentSideFacingNeighbor === $bookedSide) {
                            $newTokens[] = $bookedName;
                        } elseif ($parentSideFacingNeighbor === $remSide) {
                            $newTokens[] = $remName;
                        } else {
                            $newTokens[] = $bookedName;
                            $newTokens[] = $remName;
                        }
                    } else {
                        $newTokens[] = $tk;
                    }
                }

                if ($matched) {
                    $bData[$dir] = implode(', ', array_values(array_unique($newTokens)));
                    $changed = true;
                }
            }

            if ($changed) {
                $neighbor->update(['boundaries' => $bData]);
            }
        }
    }

    /**
     * Merge hone par aaju-baaju ke plots ki boundary me childNames ko wapas parentName me revert karna
     */
    private function syncNeighborBoundariesOnMerge($phaseId, string $parentName, array $childNames): void
    {
        if (!$phaseId || empty($childNames)) return;

        $childLower = array_map(fn($n) => strtolower(trim((string) $n)), $childNames);

        $leafUnits = \App\Models\PropertyUnit::where('phase_id', $phaseId)
            ->where(function ($q) {
                $q->whereNull('is_split_container')->orWhere('is_split_container', 0);
            })
            ->get();

        foreach ($leafUnits as $neighbor) {
            $bData = is_array($neighbor->boundaries)
                ? $neighbor->boundaries
                : (json_decode($neighbor->boundaries, true) ?? []);
            if (empty($bData)) continue;

            $changed = false;
            foreach (['north', 'south', 'east', 'west'] as $dir) {
                if (empty($bData[$dir])) continue;

                $tokens = array_map('trim', explode(',', (string) $bData[$dir]));
                $matched = false;
                $newTokens = [];

                foreach ($tokens as $tk) {
                    if (in_array(strtolower($tk), $childLower, true)) {
                        $matched = true;
                        $newTokens[] = $parentName;
                    } else {
                        $newTokens[] = $tk;
                    }
                }

                if ($matched) {
                    $bData[$dir] = implode(', ', array_values(array_unique($newTokens)));
                    $changed = true;
                }
            }

            if ($changed) {
                $neighbor->update(['boundaries' => $bData]);
            }
        }
    }

    /**
     * Bottom-Up Recursive Merge:
     * 76B1 + 76B2 dono available -> 76B restore -> check 76A + 76B dono available -> 76 restore!
     */
    private function attemptBottomUpMerge($parentId): void
    {
        if (empty($parentId)) return;

        $parent = \App\Models\PropertyUnit::find($parentId);
        if (!$parent) return;

        // Backward compatibility: purane non-container sliced records ke liye
        if (!$parent->is_split_container) {
            $this->attemptTreeMerge($parent->id);
            return;
        }

        $children = \App\Models\PropertyUnit::where('parent_id', $parent->id)->get();
        if ($children->isEmpty()) return;

        foreach ($children as $child) {
            if ($child->is_split_container || $child->availability_status !== 'available') {
                return; // Abhi merge nahi ho sakta
            }
        }

        $childNames = $children->pluck('unit_number')->toArray();
        $childIds   = $children->pluck('id')->toArray();

        // 1. Children delete karo
        \App\Models\PropertyUnit::whereIn('id', $childIds)->delete();

        // 2. Parent ko exact original state (original boundaries, coords, virtual_area) me restore karo
        $parent->update([
            'is_split_container'      => false,
            'is_sliced'               => false,
            'availability_status'     => 'available',
            'display_unit_number'     => $parent->unit_number,
            'virtual_boundaries'      => null,
            'virtual_map_coordinates' => null,
        ]);

        // 3. Neighbors ki boundary wapas parent name par sync karo
        $this->syncNeighborBoundariesOnMerge($parent->phase_id, $parent->unit_number, $childNames);

        // 4. Upar parent level par bhi recursively check karo
        if ($parent->parent_id) {
            $this->attemptBottomUpMerge($parent->parent_id);
        }
    }

    public function index(Request $request)
    {
        $context = $this->getGlobalContext();

        $query = Booking::query()
            ->leftJoin('customers as cust_sort', 'bookings.customer_id', '=', 'cust_sort.id')
            ->select('bookings.*')
            ->with([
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

        // Scope Security (Table-qualified to avoid ambiguity with leftJoin)
        if (!$context->is_god) {
            $query->where('bookings.company_id', $context->company_id);

            if ($context->is_director) {
                // Director ko puri company ka dikhega
            } elseif ($context->role_level === 'employee') {
                $query->where('bookings.created_by', auth()->id())
                    ->where('bookings.created_by_type', 'App\\Models\\User');
            } elseif ($context->role_level === 'member') {
                $query->where(function ($q) use ($context) {
                    $q->where(function ($subQ) {
                        $subQ->where('bookings.created_by', auth()->id())
                            ->where('bookings.created_by_type', 'App\\Models\\Member');
                    })
                        ->orWhere('cust_sort.team_head', $context->profile_id)
                        ->orWhereIn('cust_sort.declaration_token', function ($subQuery) use ($context) {
                            $wildcardProfileId = str_replace('/', '%', $context->profile_id);
                            $subQuery->select('token_no')
                                ->from('declaration_forms')
                                ->where('declaration_form', 'LIKE', '%' . $wildcardProfileId . '%');
                        });
                });
            } elseif (!$context->is_director && $context->branch_id) {
                $query->where('bookings.branch_id', $context->branch_id);
            }
        }

        $totalData = (clone $query)->count('bookings.id');

        // Smart Search Filter (Passbook No., Customer ID, Customer Code, Name, Mobile, Booking No.)
        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                if (preg_match('/^\d+$/', $search)) {
                    // Pure number search (e.g. "109" ya "79") -> Exact passbook number match (1090, 2109, REG/109 nahi aayega)
                    $searchNum = (int) $search;

                    if ($searchNum > 0) {
                        $q->where(function ($pbQ) use ($searchNum) {
                            $pbQ->whereNotNull('bookings.passbook_no')
                                ->whereRaw("TRIM(bookings.passbook_no) != ''")
                                ->whereRaw("TRIM(bookings.passbook_no) != '0'")
                                ->whereRaw("UPPER(bookings.passbook_no) NOT LIKE '%REG%'")
                                ->whereRaw("SUBSTRING_INDEX(SUBSTRING_INDEX(SUBSTRING_INDEX(TRIM(bookings.passbook_no), '-', -1), '/', -1), ' ', -1) REGEXP '^[0-9]+$'")
                                ->whereRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(SUBSTRING_INDEX(TRIM(bookings.passbook_no), '-', -1), '/', -1), ' ', -1) AS UNSIGNED) = ?", [$searchNum]);
                        })->orWhere(function ($cidQ) use ($searchNum) {
                            $cidQ->whereNotNull('cust_sort.customer_id')
                                ->whereRaw("TRIM(cust_sort.customer_id) != ''")
                                ->whereRaw("UPPER(cust_sort.customer_id) NOT LIKE '%REG%'")
                                ->whereRaw("SUBSTRING_INDEX(SUBSTRING_INDEX(SUBSTRING_INDEX(TRIM(cust_sort.customer_id), '-', -1), '/', -1), ' ', -1) REGEXP '^[0-9]+$'")
                                ->whereRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(SUBSTRING_INDEX(TRIM(cust_sort.customer_id), '-', -1), '/', -1), ' ', -1) AS UNSIGNED) = ?", [$searchNum]);
                        });
                    }

                    // 7+ digit number hone par mobile number par bhi match karega
                    if (strlen($search) >= 7) {
                        $q->orWhere('cust_sort.customer_mobile', 'LIKE', "%{$search}%");
                    }
                } elseif (preg_match('/[-\\/]\d+$/', $search)) {
                    // Prefixed ID search (e.g. "ABDPL-109", "ABDPL-REG/012", "ABDPL-CUST/05") -> Exact match
                    $q->whereRaw('TRIM(bookings.passbook_no) = ?', [$search])
                        ->orWhereRaw('TRIM(cust_sort.customer_id) = ?', [$search])
                        ->orWhereRaw('TRIM(cust_sort.customer_code) = ?', [$search])
                        ->orWhere('bookings.booking_number', 'LIKE', "%{$search}%");
                } else {
                    // Normal text search (Name, Booking No., partial text)
                    $q->where('bookings.booking_number', 'LIKE', "%{$search}%")
                        ->orWhere('bookings.passbook_no', 'LIKE', "%{$search}%")
                        ->orWhere('cust_sort.customer_name', 'LIKE', "%{$search}%")
                        ->orWhere('cust_sort.customer_mobile', 'LIKE', "%{$search}%")
                        ->orWhere('cust_sort.customer_id', 'LIKE', "%{$search}%")
                        ->orWhere('cust_sort.customer_code', 'LIKE', "%{$search}%");
                }
            });
        }

        $totalFiltered = (clone $query)->count('bookings.id');

        // Effective Passbook: bookings.passbook_no (valid) OR customers.customer_id (non-REG)
        $effectivePbExpr = "
            CASE
                WHEN bookings.passbook_no IS NOT NULL
                     AND TRIM(bookings.passbook_no) != ''
                     AND TRIM(bookings.passbook_no) != '0'
                     AND UPPER(bookings.passbook_no) NOT LIKE '%REG%'
                     AND bookings.passbook_no REGEXP '[0-9]'
                THEN TRIM(bookings.passbook_no)
                WHEN cust_sort.customer_id IS NOT NULL
                     AND TRIM(cust_sort.customer_id) != ''
                     AND UPPER(cust_sort.customer_id) NOT LIKE '%REG%'
                     AND cust_sort.customer_id REGEXP '[0-9]'
                THEN TRIM(cust_sort.customer_id)
                ELSE NULL
            END
        ";

        // Sorting: Bina passbook_no (REG) wale top par (latest first), uske neeche numeric descending (181, 180, 179... 79, 73)
        $query->orderByRaw("
            CASE WHEN ({$effectivePbExpr}) IS NULL THEN 0 ELSE 1 END ASC,
            CASE
                WHEN ({$effectivePbExpr}) IS NULL THEN 0
                ELSE CAST(
                    SUBSTRING_INDEX(
                        SUBSTRING_INDEX(
                            SUBSTRING_INDEX(({$effectivePbExpr}), '-', -1),
                        '/', -1),
                    ' ', -1)
                AS UNSIGNED)
            END DESC,
            bookings.id DESC
        ");

        // Pagination
        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset((int) $request->input('start', 0))->limit((int) $request->input('length', 10));
        }

        $data = $query->get();

        return response()->json([
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => $totalData,
            "recordsFiltered" => $totalFiltered,
            "data"            => $data,
            "permissions"     => $context->permissions
        ]);
    }
    // THE BULLETPROOF MAP RESTORATION ENGINE (Bottom-Up Recursive Merge)
    public function cancelBooking(Request $request, $id)
    {
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $booking = Booking::with('bookingUnits.propertyUnit')->findOrFail($id);
            $dirCtx = $this->getGlobalContext();
            if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $booking->company_id)) {
                return response()->json(['success' => false, 'message' => 'Unauthorized Company Scope!'], 403);
            }

            if ($booking->status === 'cancelled') return response()->json(['success' => false, 'message' => 'Already cancelled']);

            $parentsToCheck = [];

            foreach ($booking->bookingUnits as $bUnit) {
                $unit = $bUnit->propertyUnit;
                if ($unit) {
                    $unit->update([
                        'availability_status' => 'available',
                        'display_unit_number' => $unit->unit_number,
                    ]);

                    if ($unit->parent_id) {
                        $parentsToCheck[$unit->parent_id] = $unit->parent_id;
                    } elseif ($unit->is_sliced) {
                        $parentsToCheck[$unit->id] = $unit->id;
                    }
                }
            }

            $booking->update(['status' => 'cancelled']);
            \Illuminate\Support\Facades\DB::commit();

            foreach ($parentsToCheck as $parentId) {
                $this->attemptBottomUpMerge($parentId);
            }

            return response()->json(['success' => true, 'message' => 'Booking cancelled and Map automatically restored!']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    // Fetch Token Details & Paid Amount from Receipts
    public function getTokenDetails($id)
    {
        try {
            $booking = Booking::with(['customer', 'phase'])->findOrFail($id);

            $paidTokenAmount = \Illuminate\Support\Facades\DB::table('receipt_vouchers')
                ->where('booking_id', $id)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->whereIn('receipt_type', ['Admission', 'Enrollment', 'Allotment', 'Premium'])
                ->sum('amount');

            return response()->json([
                'success'           => true,
                'data'              => $booking,
                'paid_token_amount' => $paidTokenAmount
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    // FINAL ENGINE: Convert Token to Allotment & Lock Plots
    public function convertToAllotment(Request $request)
    {
        $request->validate([
            'booking_id'        => 'required',
            'base_amount'       => 'required|numeric',
            'net_payable'       => 'required|numeric',
            'booking_plot_data' => 'required'
        ]);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $plots = json_decode($request->booking_plot_data, true) ?? [];

            if (is_array($plots) && count($plots) > 0) {
                $plotIds = array_column($plots, 'id');
                $lockedUnits = \App\Models\PropertyUnit::whereIn('id', $plotIds)->lockForUpdate()->get();
                foreach ($lockedUnits as $lu) {
                    if ($lu->availability_status === 'booked' || $lu->is_split_container) {
                        throw new \Exception("Oops! {$lu->unit_number} was just booked by another user right now. Please select another.");
                    }
                }
            }
            $booking = Booking::findOrFail($request->booking_id);

            // 1. Update Booking Status and Math
            $booking->update([
                'booking_type' => 'allotment',
                'emi_plan_id'  => $request->emi_plan_id,
                'base_amount'  => $request->base_amount,
                'net_payable'  => $request->net_payable,
                'status'       => 'confirmed'
            ]);

            // 2. Plots Processing, Binary-Tree Slicing Lock & Merged Display Label
            $mergedDisplayLabel = is_array($plots) ? $this->buildMergedDisplayLabel($plots) : null;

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

                    if ($p['is_sliced']) {
                        $bookedUnit = $this->executeBinaryPlotSplit($unit, $p, 'booked', $mergedDisplayLabel);
                        $targetUnitId = $bookedUnit->id;
                    } else {
                        $unit->update([
                            'availability_status' => 'booked',
                            'display_unit_number' => $mergedDisplayLabel ?: $unit->unit_number,
                        ]);
                        $targetUnitId = $unit->id;
                    }

                    \App\Models\BookingUnit::create([
                        'booking_id'       => $booking->id,
                        'property_unit_id' => $targetUnitId,
                        'area_taken'       => $p['area_taken'],
                        'rate_applied'     => $rate,
                        'total_amount'     => $p['area_taken'] * $rate,
                    ]);
                }
            }

            $this->syncBookingUnitsFinalRates($booking);

            if ($request->has('custom_emi_months') && $request->custom_emi_months > 0) {
                $months = (int) $request->custom_emi_months;
                $netPayable = (float) $booking->net_payable;
                $emiAmount = round($netPayable / $months, 2);
                $bookingDate = \Carbon\Carbon::now();
                \App\Models\BookingEmi::where('booking_id', $booking->id)->delete();

                for ($i = 1; $i <= $months; $i++) {
                    \App\Models\BookingEmi::create([
                        'booking_id'        => $booking->id,
                        'customer_code'     => \App\Models\Customer::find($booking->customer_id)->customer_code ?? null,
                        'installment_no'    => $i,
                        'emi_date'          => $bookingDate->copy()->addMonths($i)->toDateString(),
                        'emi_amount'        => $emiAmount,
                        'amount_paid'       => 0.00,
                        'amount_left'       => $emiAmount,
                        'total_amount_paid' => 0.00,
                        'total_amount_left' => $netPayable,
                        'status'            => 'pending',
                        'loan_status'       => 'active'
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

    // Always return logged_in_position even when Customer is New (ID = 0)
    public function checkCustomerDeclaration(Request $request, $ids)
    {
        try {
            $loggedInPos = 12;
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

            if (empty($idArray)) {
                return response()->json([
                    'success'            => true,
                    'has_declaration'    => false,
                    'forms'              => [],
                    'latest_token'       => null,
                    'team_head'          => null,
                    'team_head_name'     => null,
                    'logged_in_position' => $loggedInPos
                ]);
            }

            $customers = \App\Models\Customer::whereIn('id', $idArray)->get();
            if ($customers->isEmpty()) {
                return response()->json([
                    'success'            => false,
                    'message'            => 'No customers found.',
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
                    'token_no'       => $f->token_no,
                    'associate_name' => $associateName,
                    'date'           => $f->created_at ? $f->created_at->format('d M Y, h:i A') : '',
                    'rows'           => is_array($rows) ? $rows : []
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
                'success'            => true,
                'has_declaration'    => count($formattedForms) > 0,
                'forms'              => array_values($formattedForms),
                'latest_token'       => $primaryCustomer->declaration_token ?? null,
                'team_head'          => $teamHeadId,
                'team_head_name'     => $teamHeadName,
                'logged_in_position' => $loggedInPos
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'logged_in_position' => 12]);
        }
    }

    // getCadreLimits (Split Plot/Construction Limits + Logged-In Position)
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
                                'member_id'        => $mem->member_id,
                                'member_name'      => $mem->member_name,
                                'allowed_from_pos' => $maxD,
                                'allowed_to_pos'   => $minD,
                                'plot_from_pos'    => null,
                                'plot_to_pos'      => null,
                                'const_from_pos'   => null,
                                'const_to_pos'     => null,
                            ];
                        } else {
                            $downlineMembers[$mem->member_id]['allowed_from_pos'] = max($downlineMembers[$mem->member_id]['allowed_from_pos'], $maxD);
                            $downlineMembers[$mem->member_id]['allowed_to_pos'] = min($downlineMembers[$mem->member_id]['allowed_to_pos'], $minD);
                        }

                        if ($cType === 'plot' || $cType === 'both') {
                            $downlineMembers[$mem->member_id]['plot_from_pos'] = $maxD;
                            $downlineMembers[$mem->member_id]['plot_to_pos'] = $minD;
                        }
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

                if (isset($downlineMembers[$teamHead->member_id])) {
                    $thEntry = $downlineMembers[$teamHead->member_id];
                    $thEntry['member_name'] = $teamHead->member_name . ' (Team Head)';
                    $allowedMembers[$teamHead->member_id] = $thEntry;
                } else {
                    $allowedMembers[$teamHead->member_id] = [
                        'member_id'        => $teamHead->member_id,
                        'member_name'      => $teamHead->member_name . ' (Team Head)',
                        'allowed_from_pos' => $maxPos,
                        'allowed_to_pos'   => $teamHeadAllowedTo,
                        'plot_from_pos'    => $maxPos,
                        'plot_to_pos'      => $teamHeadAllowedTo,
                        'const_from_pos'   => $maxPos,
                        'const_to_pos'     => $teamHeadAllowedTo,
                    ];
                }
            }

            foreach ($downlineMembers as $k => $v) {
                if (!isset($allowedMembers[$k])) {
                    $allowedMembers[$k] = $v;
                }
            }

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
                'success'            => true,
                'team_head'          => $teamHeadId,
                'allowed_members'    => array_values($allowedMembers),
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
                if ($unit->availability_status === 'booked' || $unit->is_split_container) {
                    return response()->json(['success' => false, 'message' => 'Already booked by someone else!']);
                }
                $unit->update(['availability_status' => 'hold', 'updated_at' => now()]);
            } else {
                if ($unit->availability_status === 'hold') {
                    $unit->update(['availability_status' => 'available']);

                    if ($unit->parent_id) {
                        $this->attemptBottomUpMerge($unit->parent_id);
                    } elseif ($unit->is_sliced) {
                        $this->attemptTreeMerge($unit->id);
                    }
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

            $dirCtx = $this->getGlobalContext();
            if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $booking->company_id)) {
                return response()->json(['success' => false, 'message' => 'Unauthorized Company Scope!'], 403);
            }


            $coAppIds = json_decode($booking->co_applicant_ids, true);
            if ($coAppIds && is_array($coAppIds) && count($coAppIds) > 0) {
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
            'base_amount'        => 'required|numeric',
            'net_payable'        => 'required|numeric',
            'customer_ids'       => 'required',
            'builtup_area'       => 'nullable|numeric|min:0',
            'carpet_area'        => 'nullable|numeric|min:0',
            'super_builtup_area' => 'nullable|numeric|min:0',
            'extent'             => 'nullable|numeric|min:0',
        ]);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $booking = Booking::with('bookingUnits.propertyUnit')->findOrFail($id);
            $dirCtx = $this->getGlobalContext();
            if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $booking->company_id)) {
                return response()->json(['success' => false, 'message' => 'Unauthorized Company Scope!'], 403);
            }


            // Update ke dauran Booking ka purana status hi rakhna hai
            $finalStatus = $booking->status;
            $plotStatus = ($finalStatus === 'pending') ? 'locked' : 'booked';

            if ($request->has('is_map_edited') && $request->is_map_edited === 'true') {
                $plots = json_decode($request->booking_plot_data, true) ?? [];

                if (is_array($plots) && count($plots) > 0) {
                    $plotIds = array_column($plots, 'id');
                    $lockedUnits = \App\Models\PropertyUnit::whereIn('id', $plotIds)->lockForUpdate()->get();
                    foreach ($lockedUnits as $lu) {
                        $isAlreadyMine = $booking->bookingUnits->contains('property_unit_id', $lu->id);
                        if (($lu->availability_status === 'booked' || $lu->is_split_container) && !$isAlreadyMine) {
                            throw new \Exception("Oops! {$lu->unit_number} was just booked by someone else. Please refresh map.");
                        }
                    }
                }

                $incomingPlotIds = array_map('intval', array_column($plots, 'id'));
                $parentsToMerge = [];

                foreach ($booking->bookingUnits as $bUnit) {
                    $unit = $bUnit->propertyUnit;
                    if ($unit && !in_array((int) $unit->id, $incomingPlotIds, true)) {
                        $unit->update([
                            'availability_status' => 'available',
                            'display_unit_number' => $unit->unit_number,
                        ]);
                        if ($unit->parent_id) {
                            $parentsToMerge[$unit->parent_id] = $unit->parent_id;
                        } elseif ($unit->is_sliced) {
                            $parentsToMerge[$unit->id] = $unit->id;
                        }
                    }
                }

                foreach ($parentsToMerge as $parentId) {
                    $this->attemptBottomUpMerge($parentId);
                }

                $booking->bookingUnits()->delete();

                $mergedDisplayLabel = is_array($plots) ? $this->buildMergedDisplayLabel($plots) : null;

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

                    if ($p['is_sliced']) {
                        $bookedUnit = $this->executeBinaryPlotSplit($unit, $p, $plotStatus, $mergedDisplayLabel);
                        $targetUnitId = $bookedUnit->id;
                    } else {
                        $unit->update([
                            'availability_status' => $plotStatus,
                            'display_unit_number' => $mergedDisplayLabel ?: $unit->unit_number,
                        ]);
                        $targetUnitId = $unit->id;
                    }

                    \App\Models\BookingUnit::create([
                        'booking_id'       => $booking->id,
                        'property_unit_id' => $targetUnitId,
                        'area_taken'       => $p['area_taken'],
                        'rate_applied'     => $rate,
                        'total_amount'     => $p['area_taken'] * $rate,
                    ]);
                }
            }

            $rawCustIds = $request->customer_ids;
            $customerIdsArray = is_string($rawCustIds) ? explode(',', $rawCustIds) : (array) $rawCustIds;
            $primaryCustomerId = isset($customerIdsArray[0]) ? (int) trim($customerIdsArray[0]) : $booking->customer_id;
            $coApplicants = count($customerIdsArray) > 1 ? array_slice($customerIdsArray, 1) : null;
            $coApplicantsJson = $coApplicants ? json_encode(array_values($coApplicants)) : null;

            $booking->update([
                'booking_date'         => $request->booking_date,
                'property_type_id'     => $request->property_type_id === 'mixed' ? null : $request->property_type_id,
                'property_category_id' => $request->property_category_id,
                'property_sub_type_id' => $request->property_sub_type_id,
                'customer_id'          => $primaryCustomerId,
                'co_applicant_ids'     => $coApplicantsJson,
                'booking_type'         => $request->booking_type,
                'temp_plot'            => $request->booking_type === 'token' ? $request->temp_plot : null,
                'total_area'           => $request->total_area ?: 0,
                'builtup_area'         => $request->filled('builtup_area') ? $request->builtup_area : null,
                'carpet_area'          => $request->filled('carpet_area') ? $request->carpet_area : null,
                'super_builtup_area'   => $request->filled('super_builtup_area') ? $request->super_builtup_area : null,
                'extent'               => $request->filled('extent') ? $request->extent : null,
                'emi_plan_id'          => $request->emi_plan_id,
                'custom_emi_months'    => $request->custom_emi_months,
                'base_amount'          => $request->base_amount ?: 0,
                'std_discount_percent' => $request->std_discount_percent ?? 0,
                'std_discount_amount'  => $request->std_discount_amount ?? 0,
                'downpayment_amount'   => $request->downpayment_amount ?? 0,
                'discount_amount'      => $request->discount_amount,
                'net_payable'          => $request->net_payable,
                'status'               => $finalStatus,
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

            $this->syncBookingUnitsFinalRates($booking);

            // SMART EMI SCHEDULE RE-GENERATOR (Custom & Standard)
            $months = 0;
            if ($request->has('custom_emi_months') && $request->custom_emi_months > 0) {
                $months = (int) $request->custom_emi_months;
            } elseif ($request->has('emi_plan_id') && $request->emi_plan_id != '') {
                $plan = \App\Models\PropertyEmiPlan::find($request->emi_plan_id);
                if ($plan) $months = (int) $plan->emi_tenure;
            }

            \App\Models\BookingEmi::where('booking_id', $booking->id)->delete();

            if ($months > 0) {
                $netPayable = (float) $booking->net_payable;
                $dpAmount = (float) ($booking->downpayment_amount ?? 0);
                $emiPrincipal = max(0, $netPayable - $dpAmount);
                $emiAmount = round($emiPrincipal / $months, 2);
                $bookingDate = \Carbon\Carbon::parse($booking->booking_date ?? now());

                for ($i = 1; $i <= $months; $i++) {
                    \App\Models\BookingEmi::create([
                        'booking_id'        => $booking->id,
                        'customer_code'     => \App\Models\Customer::find($primaryCustomerId)->customer_code ?? null,
                        'installment_no'    => $i,
                        'emi_date'          => $bookingDate->copy()->addMonths($i)->toDateString(),
                        'emi_amount'        => $emiAmount,
                        'amount_paid'       => 0.00,
                        'amount_left'       => $emiAmount,
                        'total_amount_paid' => 0.00,
                        'total_amount_left' => $emiPrincipal,
                        'status'            => 'pending',
                        'loan_status'       => 'active'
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

        if (!$context->is_god && !in_array('bookings_delete', $livePerms)) {
            return response()->json(['message' => 'Unauthorized!'], 403);
        }

        $request->validate(['ids' => 'required|array']);

        $delQuery = \App\Models\Booking::whereIn('id', $request->ids);
        if ($context && $context->is_director) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $delQuery->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }
        $delQuery->delete();


        return response()->json(['success' => true, 'message' => count($request->ids) . ' Bookings deleted.']);
    }

    // ==========================================
    // LEGACY MAP TREE MERGING HELPERS (Backward Compatibility)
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
                'availability_status'     => 'available',
                'display_unit_number'     => $root->unit_number,
                'is_sliced'               => false,
                'virtual_boundaries'      => null,
                'virtual_map_coordinates' => null,
                'virtual_area'            => null,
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

    // Approve / Reject Action Engine
    public function updateStatus(Request $request, $id)
    {
        $request->validate(['action' => 'required|in:approve,reject']);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $booking = Booking::with('bookingUnits.propertyUnit')->findOrFail($id);

            $dirCtx = $this->getGlobalContext();
            if ($dirCtx && $dirCtx->is_director && !$this->isCompanyAllowed($dirCtx, $booking->company_id)) {
                return response()->json(['success' => false, 'message' => 'Unauthorized Company Scope!'], 403);
            }


            if ($request->action === 'approve') {
                $booking->update(['status' => 'confirmed']);

                foreach ($booking->bookingUnits as $bu) {
                    if ($bu->propertyUnit) {
                        $bu->propertyUnit->update(['availability_status' => 'booked']);
                    }
                }

                $msg = "Booking Approved & Confirmed!";
                \App\Jobs\SendBookingConfirmationJob::dispatch($booking->id);
            } elseif ($request->action === 'reject') {
                $booking->update(['status' => 'cancelled']);

                $parentsToCheck = [];
                foreach ($booking->bookingUnits as $bu) {
                    if ($bu->propertyUnit) {
                        $bu->propertyUnit->update([
                            'availability_status' => 'available',
                            'display_unit_number' => $bu->propertyUnit->unit_number,
                        ]);
                        if ($bu->propertyUnit->parent_id) {
                            $parentsToCheck[$bu->propertyUnit->parent_id] = $bu->propertyUnit->parent_id;
                        } elseif ($bu->propertyUnit->is_sliced) {
                            $parentsToCheck[$bu->propertyUnit->id] = $bu->propertyUnit->id;
                        }
                    }
                }

                foreach ($parentsToCheck as $parentId) {
                    $this->attemptBottomUpMerge($parentId);
                }

                $msg = "Booking Rejected & Plots Freed!";
            }

            \Illuminate\Support\Facades\DB::commit();
            return response()->json(['success' => true, 'message' => $msg]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }


    private function syncBookingUnitsFinalRates(Booking $booking): void
    {
        $booking->load(['bookingUnits.propertyUnit', 'emiPlan', 'cadreDiscounts']);
        if ($booking->bookingUnits->isEmpty()) {
            return;
        }

        $emiDiscountPerSqft = $booking->emiPlan
            ? (float) ($booking->emiPlan->rate_discount_per_sqft ?? 0)
            : 0.0;

        $stdPercent = (float) ($booking->std_discount_percent ?? 0);
        $stdFlat    = (float) ($booking->std_discount_amount ?? 0);
        $cadrePct   = (float) $booking->cadreDiscounts->sum('discount_percentage');

        $unitCalc         = [];
        $sumUnitEffective = 0.0;
        $totalArea        = 0.0;

        foreach ($booking->bookingUnits as $bu) {
            $area         = (float) ($bu->area_taken ?? 0);
            $baseRate     = (float) ($bu->rate_applied ?? 0);
            $rateAfterEmi = max(0, $baseRate - $emiDiscountPerSqft);
            $effPlotCost  = $area * $rateAfterEmi;

            $chargePct = 0.0;
            if ($bu->propertyUnit && !empty($bu->propertyUnit->charge_ids)) {
                $cIds = is_string($bu->propertyUnit->charge_ids)
                    ? json_decode($bu->propertyUnit->charge_ids, true)
                    : $bu->propertyUnit->charge_ids;
                if (is_array($cIds) && !empty($cIds)) {
                    $chargePct = (float) \App\Models\PropertyCharge::whereIn('id', $cIds)->sum('charge_percentage');
                }
            }

            $effCharges         = ($effPlotCost * $chargePct) / 100;
            $unitEffectiveTotal = $effPlotCost + $effCharges;

            $unitCalc[$bu->id] = [
                'rate_after_emi'       => $rateAfterEmi,
                'eff_charges'          => $effCharges,
                'unit_effective_total' => $unitEffectiveTotal,
            ];

            $sumUnitEffective += $unitEffectiveTotal;
            $totalArea        += $area;
        }

        if ($totalArea <= 0) {
            $totalArea = (float) ($booking->total_area ?? 0);
        }
        $flatPerSqft = ($totalArea > 0 && $stdFlat > 0) ? ($stdFlat / $totalArea) : 0.0;
        $pctFactor   = max(0, 1 - (($stdPercent + $cadrePct) / 100));

        foreach ($booking->bookingUnits as $bu) {
            $c = $unitCalc[$bu->id];

            $rateAfterFlat = max(0, $c['rate_after_emi'] - $flatPerSqft);
            $finalRate     = max(0, $rateAfterFlat * $pctFactor);

            $unitFlatShare    = ($sumUnitEffective > 0 && $stdFlat > 0)
                ? ($stdFlat * ($c['unit_effective_total'] / $sumUnitEffective))
                : 0.0;
            $unitAfterFlat    = max(0, $c['unit_effective_total'] - $unitFlatShare);
            $finalTotalAmount = max(0, $unitAfterFlat * $pctFactor);

            $bu->update([
                'final_rate'                => round($finalRate, 2),
                'additional_charges_amount' => round($c['eff_charges'], 2),
                'final_total_amount'        => round($finalTotalAmount, 2),
            ]);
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
