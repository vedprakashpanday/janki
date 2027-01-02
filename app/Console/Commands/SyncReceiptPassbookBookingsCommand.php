<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncReceiptPassbookBookingsCommand extends Command
{
    protected $signature = 'receipts:sync-passbook-bookings
        {--dry-run : Sirf mismatched rows dikhao, update mat karo}
        {--passbook= : Specific passbook numbers ki EMI rebuild karein (e.g. 58,59)}';

    protected $description = 'Fix mismatched receipt passbook/booking links and rebuild affected booking EMIs';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $affectedBookingIds = [];

        // Agar manually --passbook=58,59 diya gaya ho toh unki booking IDs bhi queue me lein
        $manualPbs = trim((string) $this->option('passbook'));
        if ($manualPbs !== '') {
            $pbList = array_values(array_filter(array_map('trim', explode(',', $manualPbs))));
            if (!empty($pbList)) {
                $manualBookingIds = DB::table('bookings')
                    ->whereIn('passbook_no', $pbList)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->pluck('id')
                    ->map(fn($v) => (int) $v)
                    ->all();
                $affectedBookingIds = array_merge($affectedBookingIds, $manualBookingIds);
            }
        }

        $mismatched = DB::table('receipt_vouchers as rv')
            ->leftJoin('bookings as b', 'b.id', '=', 'rv.booking_id')
            ->whereNull('rv.deleted_at')
            ->where('rv.status', '!=', 'cancelled')
            ->whereNotNull('rv.passbook_no')
            ->where('rv.passbook_no', '!=', '')
            ->where(function ($q) {
                $q->whereNull('rv.booking_id')
                    ->orWhereRaw("TRIM(COALESCE(b.passbook_no, '')) != TRIM(rv.passbook_no)");
            })
            ->select([
                'rv.id',
                'rv.company_id',
                'rv.receipt_no',
                'rv.passbook_no as rv_pb',
                'rv.booking_id as old_booking_id',
                'rv.customer_id as old_customer_id',
                'b.passbook_no as old_bkg_pb',
            ])
            ->orderBy('rv.id', 'asc')
            ->get();

        $fixed = 0;

        foreach ($mismatched as $row) {
            $pb = trim((string) $row->rv_pb);

            $targetBooking = DB::table('bookings')
                ->where('company_id', $row->company_id)
                ->where('passbook_no', $pb)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->orderByDesc('id')
                ->first(['id', 'customer_id', 'branch_id', 'project_id', 'phase_id']);

            if (!$targetBooking && empty($row->old_booking_id)) {
                continue;
            }

            $newBookingId  = $targetBooking ? (int) $targetBooking->id : null;
            $newCustomerId = $targetBooking ? (int) $targetBooking->customer_id : $row->old_customer_id;

            if ((int) $row->old_booking_id === (int) $newBookingId && (int) $row->old_customer_id === (int) $newCustomerId) {
                continue;
            }

            $this->line(
                "RV#{$row->id} (RecNo: {$row->receipt_no}, PB: {$pb}): "
                . "booking_id " . ($row->old_booking_id ?: 'NULL') . " (PB: " . ($row->old_bkg_pb ?: 'NULL') . ") -> "
                . ($newBookingId ?: 'NULL')
                . " | customer_id {$row->old_customer_id} -> {$newCustomerId}"
            );

            if (!empty($row->old_booking_id)) {
                $affectedBookingIds[] = (int) $row->old_booking_id;
            }
            if (!empty($newBookingId)) {
                $affectedBookingIds[] = (int) $newBookingId;
            }

            if (!$dryRun) {
                $updates = [
                    'booking_id'  => $newBookingId,
                    'customer_id' => $newCustomerId,
                    'is_direct'   => $newBookingId ? 0 : 1,
                ];
                if ($targetBooking) {
                    $updates['branch_id']  = $targetBooking->branch_id;
                    $updates['project_id'] = $targetBooking->project_id;
                    $updates['phase_id']   = $targetBooking->phase_id;
                }
                DB::table('receipt_vouchers')->where('id', $row->id)->update($updates);
            }

            $fixed++;
        }

        $affectedBookingIds = array_values(array_unique(array_filter($affectedBookingIds)));

        if ($dryRun) {
            $this->info("Dry run complete! {$fixed} mismatched receipt(s) aur " . count($affectedBookingIds) . " booking(s) ki EMI rebuild list me hain.");
            return self::SUCCESS;
        }

        foreach ($affectedBookingIds as $bId) {
            $this->rebuildBookingEmis($bId);
            $this->line("Rebuilt EMIs for Booking #{$bId}");
        }

        $this->info("Done! {$fixed} receipt(s) synced & " . count($affectedBookingIds) . " booking(s) ki EMIs rebuild ho gayin.");
        return self::SUCCESS;
    }

    private function rebuildBookingEmis(int $bookingId): void
    {
        $emis = \App\Models\BookingEmi::where('booking_id', $bookingId)
            ->orderBy('installment_no', 'asc')
            ->get();

        if ($emis->isEmpty()) {
            return;
        }

        $totalScheduleAmt = round((float) $emis->sum('emi_amount'), 2);

        $totalPaidPrincipal = (float) DB::table('receipt_vouchers')
            ->where('booking_id', $bookingId)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])
            ->sum('amount');

        $remainingToApply = round(max(0.0, $totalPaidPrincipal), 2);
        $runningPaid      = 0.0;

        foreach ($emis as $emi) {
            $emiAmt = round((float) $emi->emi_amount, 2);

            if ($emiAmt > 0 && $remainingToApply >= $emiAmt) {
                $paidThis         = $emiAmt;
                $leftThis         = 0.0;
                $rowStatus        = 'paid';
                $remainingToApply = round($remainingToApply - $emiAmt, 2);
            } elseif ($remainingToApply > 0) {
                $paidThis         = round($remainingToApply, 2);
                $leftThis         = round(max(0.0, $emiAmt - $paidThis), 2);
                $rowStatus        = 'partial';
                $remainingToApply = 0.0;
            } else {
                $paidThis  = 0.0;
                $leftThis  = $emiAmt;
                $rowStatus = 'pending';
            }

            $runningPaid = round($runningPaid + $paidThis, 2);

            $emi->update([
                'amount_paid'       => $paidThis,
                'amount_left'       => $leftThis,
                'status'            => $rowStatus,
                'total_amount_paid' => $runningPaid,
                'total_amount_left' => round(max(0.0, $totalScheduleAmt - $runningPaid), 2),
            ]);
        }
    }
}