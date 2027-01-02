<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingEmi;
use App\Models\Customer;
use App\Models\DeclarationForm;
use App\Models\Designation;
use App\Models\Member;
use App\Models\PropertyCharge;
use App\Models\PropertyEmiPlan;
use App\Models\ReceiptVoucher;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BookingCadreSyncService
{
    /**
     * Active designations ko [minPos..maxPos] range me ASC order (Pos 2 -> Pos 12) me return karta hai (FIFO ready).
     */
    public function resolveRangeDesignations($fromId, $toId, ?Collection $allDesigs = null): Collection
    {
        $allDesigs = $allDesigs ?? Designation::where('status', 'active')->get()->keyBy('id');

        $fromObj = $fromId ? $allDesigs->get((int) $fromId) : null;
        $toObj   = $toId ? $allDesigs->get((int) $toId) : null;

        if (!$fromObj && !$toObj) {
            return collect();
        }
        if (!$fromObj) {
            return collect([$toObj]);
        }
        if (!$toObj || (int) $fromObj->id === (int) $toObj->id) {
            return collect([$fromObj]);
        }

        $minPos = min((int) $fromObj->position, (int) $toObj->position);
        $maxPos = max((int) $fromObj->position, (int) $toObj->position);

        return $allDesigs->filter(function ($d) use ($fromObj, $minPos, $maxPos) {
            if ($d->position === null) {
                return false;
            }
            $p = (int) $d->position;
            $sameDept = empty($fromObj->department_id) || ((int) $d->department_id === (int) $fromObj->department_id);
            return $sameDept && $p >= $minPos && $p <= $maxPos;
        })
            ->unique('position')
            ->sortBy('position') // Strict Ascending (Pos 2 -> Pos 12) for FIFO
            ->values();
    }

    /**
     * Kisi range ke liye Plot & Construction commission percentage ka total nikalna.
     */
    public function calculateRangePercentages($fromId, $toId, string $type = 'both', ?Collection $allDesigs = null): array
    {
        $type  = strtolower(trim($type ?: 'both'));
        $range = $this->resolveRangeDesignations($fromId, $toId, $allDesigs);

        $plot  = 0.0;
        $const = 0.0;

        foreach ($range as $d) {
            if (in_array($type, ['plot', 'both'], true)) {
                $plot += (float) ($d->plot_commission ?? 0);
            }
            if (in_array($type, ['construction', 'both'], true)) {
                $const += (float) ($d->construction_commission ?? 0);
            }
        }

        $plot  = round($plot, 2);
        $const = round($const, 2);

        return [
            'plot'         => $plot,
            'construction' => $const,
            'total'        => round($plot + $const, 2),
        ];
    }

    /**
     * Booking ke apne discounts (EMI + Standard Flat + Standard %) ke baad ka Pre-Cadre Net Payable nikalna.
     * Re-edit hone par bhi kabhi double-discount nahi hoga.
     */
    public function computeBookingPreCadreSummary(Booking $booking): array
    {
        $booking->loadMissing(['bookingUnits.propertyUnit', 'emiPlan']);

        $emiDiscountPerSqft = $booking->emiPlan
            ? (float) ($booking->emiPlan->rate_discount_per_sqft ?? 0)
            : 0.0;

        $unitCalc         = [];
        $sumOrigTotal     = 0.0;
        $sumUnitEffective = 0.0;
        $totalArea        = 0.0;

        foreach ($booking->bookingUnits as $bu) {
            $area         = (float) ($bu->area_taken ?? 0);
            $baseRate     = (float) ($bu->rate_applied ?? 0);
            $origPlotCost = $area * $baseRate;
            $rateAfterEmi = max(0.0, $baseRate - $emiDiscountPerSqft);
            $effPlotCost  = $area * $rateAfterEmi;

            $chargePct = 0.0;
            if ($bu->propertyUnit && !empty($bu->propertyUnit->charge_ids)) {
                $cIds = is_string($bu->propertyUnit->charge_ids)
                    ? json_decode($bu->propertyUnit->charge_ids, true)
                    : $bu->propertyUnit->charge_ids;
                if (is_array($cIds) && !empty($cIds)) {
                    $chargePct = (float) PropertyCharge::whereIn('id', $cIds)->sum('charge_percentage');
                }
            }

            $origCharges        = ($origPlotCost * $chargePct) / 100;
            $effCharges         = ($effPlotCost * $chargePct) / 100;
            $unitOrigTotal      = $origPlotCost + $origCharges;
            $unitEffectiveTotal = $effPlotCost + $effCharges;

            $unitCalc[$bu->id] = [
                'area'                 => $area,
                'base_rate'            => $baseRate,
                'rate_after_emi'       => $rateAfterEmi,
                'eff_charges'          => $effCharges,
                'unit_orig_total'      => $unitOrigTotal,
                'unit_effective_total' => $unitEffectiveTotal,
            ];

            $sumOrigTotal     += $unitOrigTotal;
            $sumUnitEffective += $unitEffectiveTotal;
            $totalArea        += $area;
        }

        if ($totalArea <= 0) {
            $totalArea = (float) ($booking->total_area ?? 0);
        }

        $baseAmount  = (float) ($booking->base_amount ?? 0);
        if ($baseAmount <= 0 && $sumOrigTotal > 0) {
            $baseAmount = round($sumOrigTotal, 2);
        }

        $emiDiscount = ($booking->bookingUnits->isNotEmpty())
            ? round(max(0.0, $sumOrigTotal - $sumUnitEffective), 2)
            : 0.0;

        $stdFlat       = round((float) ($booking->std_discount_amount ?? 0), 2);
        $stdPercent    = round((float) ($booking->std_discount_percent ?? 0), 2);
        $intermediate  = max(0.0, $baseAmount - $emiDiscount - $stdFlat);
        $stdPercentAmt = round(($intermediate * $stdPercent) / 100, 2);
        $preCadreNet   = round(max(0.0, $intermediate - $stdPercentAmt), 2);

        $totalPaidPrincipal = (float) ReceiptVoucher::where('booking_id', $booking->id)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])
            ->sum('amount');

        return [
            'base_amount'          => round($baseAmount, 2),
            'emi_discount'         => $emiDiscount,
            'emi_discount_per_sqft'=> $emiDiscountPerSqft,
            'std_discount_amount'  => $stdFlat,
            'std_discount_percent' => $stdPercent,
            'std_percent_amount'   => $stdPercentAmt,
            'booking_own_discount' => round($emiDiscount + $stdFlat + $stdPercentAmt, 2),
            'pre_cadre_net'        => $preCadreNet,
            'total_paid_principal' => round($totalPaidPrincipal, 2),
            'unit_calc'            => $unitCalc,
            'sum_unit_effective'   => $sumUnitEffective,
            'total_area'           => $totalArea,
        ];
    }

    /**
     * Cadre Sacrifice entries ko evaluate karta hai:
     * - Amount blank/0 -> Percentage mode (range ka % pre_cadre_net par off hoga)
     * - Amount > 0     -> Flat Rupee mode (sirf exact ₹ off hoga, double % nahi; net_payable ke hisaab se FIFO % check)
     */
    public function evaluateCadreSacrifices(array $entries, float $preCadreNet, ?Collection $allDesigs = null): array
    {
        $allDesigs = $allDesigs ?? Designation::where('status', 'active')->get()->keyBy('id');

        $evaluated          = [];
        $totalRupeeOff      = 0.0;
        $totalPctModePct    = 0.0;
        $totalFlatAmount    = 0.0;

        // Pass 1: Total Cadre Rupee Off & Final Net Payable nikalna
        foreach ($entries as $entry) {
            $fromId = $entry['from_designation_id'] ?? ($entry['sacrifice_from'] ?? null);
            $toId   = $entry['to_designation_id'] ?? ($entry['sacrifice_to'] ?? null);
            if (empty($fromId) || empty($toId)) {
                continue;
            }

            $rawMemId = trim((string) ($entry['member_id'] ?? ''));
            $isDirect = ($rawMemId === '' || strtoupper($rawMemId) === 'DIRECT');
            $type     = strtolower(trim((string) ($entry['discount_type'] ?? 'both')));
            if (!in_array($type, ['plot', 'construction', 'both'], true)) {
                $type = 'both';
            }

            $flatAmount = round(max(0.0, (float) ($entry['discount_amount'] ?? ($entry['cadre_discount_amount'] ?? 0))), 2);
            $mode       = $flatAmount > 0 ? 'amount' : 'percent';
            $rangePct   = $this->calculateRangePercentages($fromId, $toId, $type, $allDesigs);

            if ($mode === 'amount') {
                $rowRupeeOff      = $flatAmount;
                $totalFlatAmount += $flatAmount;
            } else {
                $rowRupeeOff      = round(($preCadreNet * $rangePct['total']) / 100, 2);
                $totalPctModePct += $rangePct['total'];
            }

            $totalRupeeOff += $rowRupeeOff;

            $evaluated[] = [
                'member_id'           => $isDirect ? '' : $rawMemId,
                'is_direct'           => $isDirect,
                'from_designation_id' => (int) $fromId,
                'to_designation_id'   => (int) $toId,
                'discount_type'       => $type,
                'mode'                => $mode,
                'flat_amount'         => $flatAmount,
                'rupee_off'           => $rowRupeeOff,
                'max_plot_pct'        => $rangePct['plot'],
                'max_const_pct'       => $rangePct['construction'],
                'max_total_pct'       => $rangePct['total'],
            ];
        }

        $totalRupeeOff   = round(min($preCadreNet, $totalRupeeOff), 2);
        $finalNetPayable = round(max(0.0, $preCadreNet - $totalRupeeOff), 2);

        // Pass 2: Har row ka final_net_payable par Required %, Overflow check aur Ascending FIFO preview
        $hasAnyOverflow = false;
        $totalOverflowPct = 0.0;
        $totalOverflowAmt = 0.0;

        foreach ($evaluated as &$row) {
            if ($row['mode'] === 'amount') {
                $reqPct      = ($finalNetPayable > 0) ? round(($row['flat_amount'] / $finalNetPayable) * 100, 4) : 0.0;
                $effPct      = round(min($reqPct, $row['max_total_pct']), 4);
                $overflowPct = round(max(0.0, $reqPct - $row['max_total_pct']), 4);
                $maxCoverAmt = round(($finalNetPayable * $row['max_total_pct']) / 100, 2);
                $overflowAmt = round(max(0.0, $row['flat_amount'] - $maxCoverAmt), 2);

                if ($overflowPct > 0.005) {
                    $hasAnyOverflow    = true;
                    $totalOverflowPct += $overflowPct;
                    $totalOverflowAmt += $overflowAmt;
                }

                $row['required_pct']      = $reqPct;
                $row['effective_pct']     = $effPct;
                $row['max_coverable_amt'] = $maxCoverAmt;
                $row['overflow_pct']      = $overflowPct;
                $row['overflow_amount']   = $overflowAmt;
            } else {
                $row['required_pct']      = $row['max_total_pct'];
                $row['effective_pct']     = $row['max_total_pct'];
                $row['max_coverable_amt'] = $row['rupee_off'];
                $row['overflow_pct']      = 0.0;
                $row['overflow_amount']   = 0.0;
            }
        }
        unset($row);

        return [
            'rows'                  => $evaluated,
            'pre_cadre_net'         => round($preCadreNet, 2),
            'total_cadre_rupee_off' => $totalRupeeOff,
            'total_flat_amount'     => round($totalFlatAmount, 2),
            'total_pct_mode_pct'    => round($totalPctModePct, 2),
            'final_net_payable'     => $finalNetPayable,
            'has_overflow'          => $hasAnyOverflow,
            'total_overflow_pct'    => round($totalOverflowPct, 2),
            'total_overflow_amount' => round($totalOverflowAmt, 2),
        ];
    }

    /**
     * Booking Units ka final_rate aur final_total_amount update karta hai
     * taaki booking_units ka total bookings.net_payable se exact match kare.
     */
    public function syncBookingUnitsFinalRates(Booking $booking, ?array $preSummary = null, ?float $cadreRupeeOff = null): void
    {
        $summary = $preSummary ?? $this->computeBookingPreCadreSummary($booking);
        $booking->loadMissing(['bookingUnits.propertyUnit']);

        if ($booking->bookingUnits->isEmpty()) {
            return;
        }

        $stdFlat          = $summary['std_discount_amount'];
        $stdPercent       = $summary['std_discount_percent'];
        $sumUnitEffective = $summary['sum_unit_effective'];
        $totalArea        = $summary['total_area'];
        $preCadreNet      = $summary['pre_cadre_net'];

        $actualCadreOff = $cadreRupeeOff !== null
            ? round(max(0.0, $cadreRupeeOff), 2)
            : round(max(0.0, $preCadreNet - (float) ($booking->net_payable ?? $preCadreNet)), 2);

        $flatPerSqft = ($totalArea > 0 && $stdFlat > 0) ? ($stdFlat / $totalArea) : 0.0;
        $stdFactor   = max(0.0, 1.0 - ($stdPercent / 100));
        $cadreFactor = ($preCadreNet > 0) ? max(0.0, ($preCadreNet - $actualCadreOff) / $preCadreNet) : 1.0;

        foreach ($booking->bookingUnits as $bu) {
            $c = $summary['unit_calc'][$bu->id] ?? null;
            if (!$c) {
                continue;
            }

            $rateAfterFlat  = max(0.0, $c['rate_after_emi'] - $flatPerSqft);
            $ratePreCadre   = max(0.0, $rateAfterFlat * $stdFactor);
            $finalRate      = max(0.0, $ratePreCadre * $cadreFactor);

            $unitFlatShare  = ($sumUnitEffective > 0 && $stdFlat > 0)
                ? ($stdFlat * ($c['unit_effective_total'] / $sumUnitEffective))
                : 0.0;
            $unitAfterFlat  = max(0.0, $c['unit_effective_total'] - $unitFlatShare);
            $unitPreCadre   = max(0.0, $unitAfterFlat * $stdFactor);
            $finalTotalAmt  = max(0.0, $unitPreCadre * $cadreFactor);

            $bu->update([
                'final_rate'                => round($finalRate, 2),
                'additional_charges_amount' => round($c['eff_charges'], 2),
                'final_total_amount'        => round($finalTotalAmt, 2),
            ]);
        }
    }

    /**
     * Booking EMIs ko naye net_payable ke hisaab se rebuild karke
     * saari active principal receipts chronologically replay karta hai.
     */
    public function rebuildEmisAndReplayReceipts(Booking $booking): void
    {
        $existingEmis = BookingEmi::where('booking_id', $booking->id)
            ->orderBy('installment_no', 'asc')
            ->get();

        $months = $existingEmis->count();
        if ($months <= 0) {
            if (!empty($booking->custom_emi_months) && (int) $booking->custom_emi_months > 0) {
                $months = (int) $booking->custom_emi_months;
            } elseif (!empty($booking->emi_plan_id)) {
                $plan = PropertyEmiPlan::find($booking->emi_plan_id);
                if ($plan) {
                    $months = (int) $plan->emi_tenure;
                }
            }
        }

        if ($months <= 0) {
            return;
        }

        $netPayable   = round((float) ($booking->net_payable ?? 0), 2);
        $dpAmount     = round(min($netPayable, max(0.0, (float) ($booking->downpayment_amount ?? 0))), 2);
        $emiPrincipal = round(max(0.0, $netPayable - $dpAmount), 2);
        $emiAmount    = round($emiPrincipal / $months, 2);

        $existingDates = $existingEmis->pluck('emi_date', 'installment_no')->toArray();
        $customerCode  = $existingEmis->first()->customer_code
            ?? Customer::where('id', $booking->customer_id)->value('customer_code');
        $bDate         = Carbon::parse($booking->booking_date ?? now());

        BookingEmi::where('booking_id', $booking->id)->delete();

        for ($i = 1; $i <= $months; $i++) {
            // Last installment me rounding paisa difference adjust karein
            $instAmt = ($i === $months)
                ? round(max(0.0, $emiPrincipal - ($emiAmount * ($months - 1))), 2)
                : $emiAmount;

            $dueDate = $existingDates[$i] ?? $bDate->copy()->addMonths($i)->toDateString();

            BookingEmi::create([
                'booking_id'        => $booking->id,
                'customer_code'     => $customerCode,
                'installment_no'    => $i,
                'emi_date'          => $dueDate,
                'emi_amount'        => $instAmt,
                'amount_paid'       => 0.00,
                'amount_left'       => $instAmt,
                'total_amount_paid' => 0.00,
                'total_amount_left' => $emiPrincipal,
                'status'            => 'pending',
                'loan_status'       => 'active',
            ]);
        }

        // Active principal receipts replay karein
        $totalPaidPrincipal = (float) ReceiptVoucher::where('booking_id', $booking->id)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])
            ->sum('amount');

        if ($totalPaidPrincipal > 0) {
            $freshEmis = BookingEmi::where('booking_id', $booking->id)
                ->orderBy('installment_no', 'asc')
                ->get();

            $remainingToApply = round($totalPaidPrincipal, 2);
            $runningPaid      = 0.0;

            foreach ($freshEmis as $emi) {
                if ($remainingToApply <= 0) {
                    $emi->update([
                        'total_amount_paid' => round($runningPaid, 2),
                        'total_amount_left' => round(max(0.0, $emiPrincipal - $runningPaid), 2),
                    ]);
                    continue;
                }

                $fillable = (float) $emi->amount_left;
                if ($remainingToApply >= $fillable) {
                    $runningPaid      += $fillable;
                    $remainingToApply  = round($remainingToApply - $fillable, 2);
                    $emi->update([
                        'amount_paid'       => $fillable,
                        'amount_left'       => 0.00,
                        'status'            => 'paid',
                        'total_amount_paid' => round($runningPaid, 2),
                        'total_amount_left' => round(max(0.0, $emiPrincipal - $runningPaid), 2),
                    ]);
                } else {
                    $runningPaid += $remainingToApply;
                    $emi->update([
                        'amount_paid'       => $remainingToApply,
                        'amount_left'       => round($fillable - $remainingToApply, 2),
                        'status'            => 'partial',
                        'total_amount_paid' => round($runningPaid, 2),
                        'total_amount_left' => round(max(0.0, $emiPrincipal - $runningPaid), 2),
                    ]);
                    $remainingToApply = 0.0;
                }
            }
        }
    }

    /**
     * Existing Active Booking ko Declaration Form ke Cadre Sacrifice ke saath atomically sync karna:
     * - bookings (cadre_discount_amount, discount_amount, net_payable, downpayment_amount)
     * - booking_cadre_discounts
     * - booking_units (final_rate, final_total_amount)
     * - booking_emis + paid receipts replay
     */
    public function syncBookingFromDeclaration(Booking $booking, DeclarationForm $form, ?array $cadreEntriesOverride = null): array
    {
        if (strtolower((string) $booking->status) === 'cancelled') {
            return ['synced' => false, 'reason' => 'cancelled'];
        }

        $entries = $cadreEntriesOverride ?? ($form->structured_payload['cadre_discount'] ?? []);
        $entries = is_array($entries) ? $entries : [];

        $preSummary = $this->computeBookingPreCadreSummary($booking);
        $eval       = $this->evaluateCadreSacrifices($entries, $preSummary['pre_cadre_net']);

        $newNetPayable = $eval['final_net_payable'];
        $cadreRupeeOff = $eval['total_cadre_rupee_off'];

        // Overpayment Guardrail: Naya net_payable customer ke already-paid principal se kam nahi ho sakta
        if ($preSummary['total_paid_principal'] > 0 && ($newNetPayable + 0.01) < $preSummary['total_paid_principal']) {
            throw new InvalidArgumentException(
                'Cadre discount apply karne ke baad Net Payable (₹' . number_format($newNetPayable, 2)
                . ') customer ke already jama principal amount (₹' . number_format($preSummary['total_paid_principal'], 2)
                . ') se kam ho raha hai. Kripya discount kam karein.'
            );
        }

        $newTotalDiscount = round($preSummary['booking_own_discount'] + $cadreRupeeOff, 2);

        // Agar EMI plan ka DP percentage active hai to naye net_payable par DP update karein
        $newDpAmount = (float) ($booking->downpayment_amount ?? 0);
        if ($booking->emiPlan && (float) ($booking->emiPlan->downpayment_percentage ?? 0) > 0) {
            $newDpAmount = round(($newNetPayable * (float) $booking->emiPlan->downpayment_percentage) / 100, 2);
        } elseif ($newDpAmount > $newNetPayable) {
            $newDpAmount = $newNetPayable;
        }

        $booking->update([
            'cadre_discount_amount' => $cadreRupeeOff,
            'discount_amount'       => $newTotalDiscount,
            'net_payable'           => $newNetPayable,
            'downpayment_amount'    => $newDpAmount,
        ]);

        // booking_cadre_discounts ko clean sync karein
        DB::table('booking_cadre_discounts')
            ->where('booking_id', $booking->id)
            ->delete();

        $now = now();
        foreach ($eval['rows'] as $row) {
            $memberPk = null;
            if (!$row['is_direct'] && $row['member_id'] !== '') {
                $memberPk = Member::where('member_id', $row['member_id'])->value('id');
                if (!$memberPk) {
                    continue;
                }
            }

            DB::table('booking_cadre_discounts')->insert([
                'booking_id'          => $booking->id,
                'declaration_form_id' => $form->id,
                'associate_member_id' => $memberPk,
                'from_designation_id' => $row['from_designation_id'],
                'to_designation_id'   => $row['to_designation_id'],
                'discount_type'       => $row['discount_type'],
                'discount_percentage' => round((float) $row['effective_pct'], 2),
                'discount_amount'     => round((float) $row['flat_amount'], 2),
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
        }

        $this->syncBookingUnitsFinalRates($booking, $preSummary, $cadreRupeeOff);
        $this->rebuildEmisAndReplayReceipts($booking);

        return [
            'synced'                => true,
            'booking_id'            => $booking->id,
            'pre_cadre_net'         => $preSummary['pre_cadre_net'],
            'total_cadre_rupee_off' => $cadreRupeeOff,
            'final_net_payable'     => $newNetPayable,
            'has_overflow'          => $eval['has_overflow'],
        ];
    }

    /**
     * Shared Ascending FIFO Commission Deduction Engine (CommissionSheetService + MemberCommissionService).
     *
     * - Amount = 0 (Percentage Mode): Sacrificed range ke sabhi cadres seedha 0% ho jayenge.
     * - Amount > 0 (Flat Rupee Mode): Required % = (Amount / Booking Net Payable) * 100 ko
     *   sacrificed range me Ascending Order (Pos 2 -> Pos 12) me FIFO deduct kiya jayega.
     *
     * @param array      $cadresByPos       Keyed by int position: ['percent' => float, 'collection' => float, 'amount' => float, ...]
     * @param array      $sacrifices        Member ke matched cadre_discount entries
     * @param float      $bookingNetPayable Active booking ka final net_payable
     * @param string     $type              'plot' or 'construction'
     * @param Collection $designationsById
     * @param Collection $designationsByDept
     */
    public function applyAscendingFifoSacrifices(
        array $cadresByPos,
        array $sacrifices,
        float $bookingNetPayable,
        string $type,
        Collection $designationsById,
        Collection $designationsByDept
    ): array {
        $type = strtolower($type) === 'construction' ? 'construction' : 'plot';

        if (empty($cadresByPos) || empty($sacrifices)) {
            $effAmt = round(array_sum(array_column($cadresByPos, 'amount')), 2);
            return [
                'cadres_by_pos'         => $cadresByPos,
                'total_sacrificed_pct'  => 0.0,
                'total_sacrificed_amt'  => 0.0,
                'total_effective_amt'   => $effAmt,
            ];
        }

        // Original commission total (sacrifice se pehle)
        $origTotalAmt    = round(array_sum(array_column($cadresByPos, 'amount')), 2);
        $totalSacPct     = 0.0;

        foreach ($cadresByPos as $pos => &$c) {
            $c['original_percent']   = (float) ($c['percent'] ?? 0);
            $c['sacrificed_percent'] = 0.0;
        }
        unset($c);

        foreach ($sacrifices as $sacRow) {
            $sacType = strtolower(trim((string) ($sacRow['discount_type'] ?? 'both')));
            if ($sacType !== 'both' && $sacType !== $type) {
                continue;
            }

            $fromId = $sacRow['from_designation_id'] ?? ($sacRow['sacrifice_from'] ?? null);
            $toId   = $sacRow['to_designation_id'] ?? ($sacRow['sacrifice_to'] ?? null);
            $amt    = round(max(0.0, (float) ($sacRow['discount_amount'] ?? ($sacRow['cadre_discount_amount'] ?? 0))), 2);

            // Range positions ko strict ASC order (Pos 2 -> Pos 12) me sort karein
            $rangePositions = [];
            $fromObj = $fromId ? $designationsById->get((int) $fromId) : null;
            $toObj   = $toId ? $designationsById->get((int) $toId) : null;

            if ($fromObj && $toObj) {
                $minP   = min((int) $fromObj->position, (int) $toObj->position);
                $maxP   = max((int) $fromObj->position, (int) $toObj->position);
                $deptId = $fromObj->department_id;

                $rangePositions = $designationsByDept->get($deptId, collect())
                    ->filter(fn($d) => $d->position !== null && (int) $d->position >= $minP && (int) $d->position <= $maxP)
                    ->pluck('position')
                    ->map(fn($p) => (int) $p)
                    ->unique()
                    ->sort() // Strict Ascending (Pos 2 -> Pos 12)
                    ->values()
                    ->all();
            }

            // Fallback agar purane record me from/to missing ho to member ke saare cadres ASC me lo
            if (empty($rangePositions)) {
                $rangePositions = array_map('intval', array_keys($cadresByPos));
                sort($rangePositions);
            }

            if ($amt > 0 && $bookingNetPayable > 0) {
                // CASE 2: Flat Rupee Mode -> (Amount / Net Payable) * 100 in Ascending FIFO
                $remainingPct = ($amt / $bookingNetPayable) * 100.0;

                foreach ($rangePositions as $pos) {
                    if ($remainingPct <= 0.00001) {
                        break;
                    }
                    if (!isset($cadresByPos[$pos])) {
                        continue;
                    }
                    $availPct = (float) ($cadresByPos[$pos]['percent'] ?? 0);
                    if ($availPct <= 0) {
                        continue;
                    }

                    $deduct = min($availPct, $remainingPct);
                    $cadresByPos[$pos]['percent']            = round(max(0.0, $availPct - $deduct), 4);
                    $cadresByPos[$pos]['sacrificed_percent'] = round(($cadresByPos[$pos]['sacrificed_percent'] ?? 0) + $deduct, 4);
                    $remainingPct                            = max(0.0, $remainingPct - $deduct);
                    $totalSacPct                            += $deduct;
                }
            } else {
                // CASE 1: Percentage Mode (Amount = 0) -> Selected range ke cadres seedha 0%
                $legacyPct = isset($sacRow['discount'][$type]) ? (float) $sacRow['discount'][$type] : null;
                $hasExplicitRange = ($fromObj && $toObj);

                if ($hasExplicitRange) {
                    foreach ($rangePositions as $pos) {
                        if (!isset($cadresByPos[$pos])) {
                            continue;
                        }
                        $availPct = (float) ($cadresByPos[$pos]['percent'] ?? 0);
                        if ($availPct <= 0) {
                            continue;
                        }
                        $cadresByPos[$pos]['sacrificed_percent'] = round(($cadresByPos[$pos]['sacrificed_percent'] ?? 0) + $availPct, 4);
                        $cadresByPos[$pos]['percent']            = 0.0;
                        $totalSacPct                            += $availPct;
                    }
                } elseif ($legacyPct !== null && $legacyPct > 0) {
                    $remainingPct = $legacyPct;
                    foreach ($rangePositions as $pos) {
                        if ($remainingPct <= 0.00001) {
                            break;
                        }
                        if (!isset($cadresByPos[$pos])) {
                            continue;
                        }
                        $availPct = (float) ($cadresByPos[$pos]['percent'] ?? 0);
                        if ($availPct <= 0) {
                            continue;
                        }
                        $deduct = min($availPct, $remainingPct);
                        $cadresByPos[$pos]['percent']            = round(max(0.0, $availPct - $deduct), 4);
                        $cadresByPos[$pos]['sacrificed_percent'] = round(($cadresByPos[$pos]['sacrificed_percent'] ?? 0) + $deduct, 4);
                        $remainingPct                            = max(0.0, $remainingPct - $deduct);
                        $totalSacPct                            += $deduct;
                    }
                }
            }
        }

        // Har cadre ka final commission amount bache hue effective % par recalculate karein
        $effectiveTotalAmt = 0.0;
        foreach ($cadresByPos as $pos => &$c) {
            $effPct      = round((float) ($c['percent'] ?? 0), 4);
            $collection  = (float) ($c['collection'] ?? 0);
            $c['percent'] = round($effPct, 2);
            $c['amount']  = round($collection * ($effPct / 100), 2);
            $effectiveTotalAmt += $c['amount'];
        }
        unset($c);

        $effectiveTotalAmt = round($effectiveTotalAmt, 2);
        $sacrificedTotalAmt = round(max(0.0, $origTotalAmt - $effectiveTotalAmt), 2);

        return [
            'cadres_by_pos'        => $cadresByPos,
            'total_sacrificed_pct' => round($totalSacPct, 2),
            'total_sacrificed_amt' => $sacrificedTotalAmt,
            'total_effective_amt'  => $effectiveTotalAmt,
        ];
    }
}