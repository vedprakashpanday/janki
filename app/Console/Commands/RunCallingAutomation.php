<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CustomerCalling;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RunCallingAutomation extends Command
{
    // Terminal ya server par run karne ke liye command ka naam
    protected $signature = 'calling:automation';
    
    protected $description = 'Run daily calling automations: Rollovers, Overdue Alerts, and Reminders';

    public function handle()
    {
        $today = Carbon::today()->toDateString();
        $this->info("Running Calling Automation for {$today}");

        DB::beginTransaction();
        try {
            // ==========================================
            // RULE 1: ROLLOVER UNCONNECTED CALLS
            // ==========================================
            // Wo statuses jinki aaj baat nahi ho payi
            $unconnectedStatuses = ['No Answer', 'Switched Off', 'Not Reachable', 'Busy', 'Call Rejected', 'Incoming Not Available', 'Callback Requested'];
            
            // Har customer ki aakhiri call nikalenge
            $latestCalls = CustomerCalling::whereIn('id', function($query) {
                    $query->select(DB::raw('MAX(id)'))->from('customer_callings')->groupBy('customer_id');
                })
                ->whereIn('call_status', $unconnectedStatuses)
                ->whereDate('called_at', '<', $today) // Jo kal ya usse pehle the
                ->get();

            $rolloverCount = 0;
            foreach($latestCalls as $call) {
                CustomerCalling::create([
                    'customer_id' => $call->customer_id,
                    'employee_id' => $call->employee_id,
                    'call_status' => 'Pending',
                    'remarks' => '🔁 AUTO-ROLLOVER: Yesterday customer was ' . $call->call_status,
                    'called_at' => null, // Pending ke liye null rakhte hain
                    'next_followup_date' => $today
                ]);
                $rolloverCount++;
            }
            $this->info("Rolled over {$rolloverCount} unconnected calls.");

            // ==========================================
            // RULE 2: OVERDUE COMMITMENT ALERTS
            // ==========================================
            // Jinhone payment ka bola tha par aaj tak nahi aayi (Date cross ho gayi)
            $overdueCalls = CustomerCalling::whereIn('id', function($query) {
                    $query->select(DB::raw('MAX(id)'))->from('customer_callings')->groupBy('customer_id');
                })
                ->whereIn('followup_status', ['Payment Commitment Received', 'Partial Payment Committed'])
                ->whereDate('payment_commitment_date', '<', $today)
                ->get();

            $overdueCount = 0;
            foreach($overdueCalls as $call) {
                CustomerCalling::create([
                    'customer_id' => $call->customer_id,
                    'employee_id' => $call->employee_id,
                    'call_status' => 'Pending',
                    'followup_status' => 'Payment Due / Pending', // Status Overdue kar diya
                    'remarks' => '🚨 AUTO-ALERT: Payment Commitment Date is Overdue! Please follow up urgently.',
                    'called_at' => null,
                    'next_followup_date' => $today
                ]);
                $overdueCount++;
            }
            $this->info("Flagged {$overdueCount} overdue payment commitments.");

            DB::commit();
            $this->info("✅ Calling Automation completed successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("❌ Error: " . $e->getMessage());
        }
    }
}