<?php

namespace App\Services;

use App\Models\CustomerCalling;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CustomerCallingService
{
    // Wo status jinko kal wapas call karna hai
    protected $rolloverStatuses = [
        'Busy',
        'Switch Off',
        'Switched Off',
        'DND/Call Rejected',
        'DND/Call Restricted',
        'Not Reachable',
        'Not Reachable call',
        'Not Answering',
        'Not Answering Call',
        'Incoming Call Not Available',
        'On Hold',
    ];

    /**
     * 1. DAILY ROLLOVER LOGIC (Raat 12 baje chalega)
     */
    public function processDailyRollover()
    {
        $today = Carbon::today()->toDateString();
        $tomorrow = Carbon::tomorrow()->toDateString();

        // Aaj ke wo calls jo Pending reh gaye, Follow-up hain, ya Rollover Status me hain
        $callsToRollover = CustomerCalling::whereDate('created_at', $today)
            ->where(function ($query) use ($today) {
                $query->whereIn('call_status', $this->rolloverStatuses)
                      ->orWhere('call_status', 'Pending')
                      ->orWhere(function ($q) use ($today) {
                          $q->where('call_status', 'Follow Up')
                            ->whereDate('next_followup_date', '<=', $today); // Aaj ya aaj se pehle ka followup
                      });
            })
            ->get();

        DB::beginTransaction();
        try {
            foreach ($callsToRollover as $call) {
                // Kal ke liye ek fresh 'Pending' entry banayenge taaki queue me dikhe
                CustomerCalling::create([
                    'customer_id' => $call->customer_id,
                    'employee_id' => $call->employee_id,
                    'call_status' => 'Pending',
                    'remarks' => 'Auto-Rollover: Previous Status was ' . $call->call_status,
                    'created_at' => Carbon::now(), // Naya task ban gaya
                    'next_followup_date' => $tomorrow, // Followup kal ka set kar diya
                ]);
            }
            DB::commit();
            return count($callsToRollover);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Daily Rollover Error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * 2. MID-MONTH AUTO ASSIGN LOGIC (15 tareekh ke baad chalega)
     */
    public function processMidMonthAssignments()
    {
        // Example: Client se confirm hone ke baad yahan exact statuses dalenge
        $midMonthStatuses = ['Will pay next month', 'EMI Paid This Month'];

        // Jo calls pichle mahine in statuses me the, unko ab wapas Pending me daalna hai
        // TODO: Client se finalize hone par yahan logic likhenge
    }

    /**
     * 3. PERMANENT BLOCK / BLACKLIST LOGIC (Roz raat ko cleanup karega)
     */
    public function blockCompletedOrCancelled()
    {
        // Yahan hum wo customers dhoondhenge jinki sabhi bookings Cancelled hain 
        // ya Total Left EMI 0 ho chuki hai.
        
        // TODO: Customer table me 'is_blacklisted' ya 'is_completed' flag true kar denge
        // jisse queue query me inko filter out kiya ja sake.
    }
}