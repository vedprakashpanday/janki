<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\PropertyCharge;
use Illuminate\Console\Command;

class BackfillBookingUnitsFinalAmounts extends Command
{
    protected $signature = 'bookings:backfill-unit-finals';
    protected $description = 'Calculate and fill final_rate, additional_charges_amount, and final_total_amount for all booking_units';

    public function handle(): int
    {
        $chargesMap = PropertyCharge::pluck('charge_percentage', 'id')->toArray();
        $updatedUnits = 0;

        Booking::with(['bookingUnits.propertyUnit', 'emiPlan', 'cadreDiscounts'])
            ->chunkById(100, function ($bookings) use ($chargesMap, &$updatedUnits) {
                foreach ($bookings as $booking) {
                    if ($booking->bookingUnits->isEmpty()) continue;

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
                            if (is_array($cIds)) {
                                foreach ($cIds as $cid) {
                                    $chargePct += (float) ($chargesMap[$cid] ?? 0);
                                }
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

                        $rateAfterFlat    = max(0, $c['rate_after_emi'] - $flatPerSqft);
                        $finalRate        = max(0, $rateAfterFlat * $pctFactor);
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
                        $updatedUnits++;
                    }
                }
            });

        $this->info("Done! {$updatedUnits} booking_units updated with final_rate, additional_charges_amount, and final_total_amount.");
        return self::SUCCESS;
    }
}
