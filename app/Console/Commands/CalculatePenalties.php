<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Booking;

class CalculatePenalties extends Command
{
    protected $signature = 'penalties:calculate';
    protected $description = 'Auto-calculate and apply late payment penalties based on Master Rules';

    public function handle()
    {
        $dpRule = DB::table('penalty_rules')->where('penalty_type', 'downpayment_bounce')->where('status', 'active')->first();
        if (!$dpRule) return 0;

        $bookings = Booking::with('emiPlan')->where('status', 'confirmed')->get();

        foreach ($bookings as $booking) {
            if (!$booking->emiPlan || !$booking->booking_date) continue;

            // Check Downpayment Status
            $totalPaid = DB::table('receipt_vouchers')->where('booking_id', $booking->id)->whereNull('deleted_at')->sum('amount');
            $dpAmount = ($booking->emiPlan->dp_type === 'percent') ? ($booking->net_payable * $booking->emiPlan->dp_value / 100) : $booking->emiPlan->dp_value;

            if ($totalPaid < $dpAmount) {
                $dueDate = Carbon::parse($booking->booking_date)->addDays($dpRule->grace_period_days);
                
                if (now()->greaterThan($dueDate)) {
                    $daysLate = now()->diffInDays($dueDate);
                    $penaltyAmount = $daysLate * $dpRule->penalty_per_day_amount;

                    // Insert or Update the running penalty
                    DB::table('emi_penalties')->updateOrInsert(
                        ['booking_id' => $booking->id, 'status' => 'pending'],
                        ['penalty_amount' => $penaltyAmount, 'updated_at' => now()]
                    );
                }
            }
        }
        $this->info('Late penalties calculated & updated.');
    }
}