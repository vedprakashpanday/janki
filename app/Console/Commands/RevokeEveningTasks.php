<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LeaveApplication;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskProgressLog;
use App\Models\TelecallerAllocation;
use App\Models\InterestedCustomer;
use App\Models\Attendance;
use Illuminate\Support\Facades\DB;

class RevokeEveningTasks extends Command
{
    // Cron job chalane ke liye command name
    protected $signature = 'task:revoke-5pm';
    protected $description = 'At 5 PM: Revoke tasks and release fresh leads for users who are absent (no login) or on an approved leave.';

    public function handle()
    {
        $this->info('Starting 5 PM Task Revocation Check (Absent & Leave)...');
        
        $today = now()->toDateString();

        // 1. Aaj jinko bhi tasks assign hue hain, unki unique list nikal lein
        $assigneesWithTasks = Task::whereDate('created_at', $today)
            ->select('assignee_type', 'assignee_id')
            ->distinct()
            ->get();

        if ($assigneesWithTasks->isEmpty()) {
            $this->info("No tasks assigned today ({$today}).");
            return;
        }

        $revokedTaskCount = 0;
        $releasedLeadsCount = 0;

        foreach ($assigneesWithTasks as $assignee) {
            $assigneeRecord = $assignee->assignee_type::find($assignee->assignee_id);
            if (!$assigneeRecord) continue;

            $memberId = $assigneeRecord->member_id ?? $assigneeRecord->id;
            
            // ============================================================
            // CONDITION 1: KYA EMPLOYEE KI LEAVE APPROVED HAI? 
            // (Agar login kiya bhi ho, par leave approved hai toh data wapas lenge)
            // ============================================================
            $userTypeForLeave = str_contains($assignee->assignee_type, 'Member') ? 'member' : 'employee';
            
            $isOnLeave = LeaveApplication::where('user_id', $assignee->assignee_id)
                ->where('user_type', $userTypeForLeave)
                ->where('status', 'approved')
                ->where('application_type', 'Leave') // Sirf full-day leave
                ->where(function($q) use ($today) {
                    $q->where(function($subQ) use ($today) {
                        $subQ->where('is_custom_date', 0)
                             ->whereDate('approved_start_datetime', '<=', $today)
                             ->whereDate('approved_end_datetime', '>=', $today);
                    })
                    ->orWhere(function($subQ) use ($today) {
                        $subQ->where('is_custom_date', 1)
                             ->whereJsonContains('approved_custom_dates', $today);
                    });
                })
                ->exists();

            // ============================================================
            // CONDITION 2: KYA EMPLOYEE 5 BAJE TAK ABSENT HAI? (No Login / Punch-In)
            // ============================================================
            $attendance = Attendance::where('user_id', $memberId)->where('date', $today)->first();
            
            $isAbsent = false;
            // Agar attendance ka koi record nahi hai, ya fir login_time khali hai
            if (!$attendance || empty($attendance->login_time)) {
                $isAbsent = true;
            }

            // ============================================================
            // ACTION: AGAR LEAVE PAR HAI YA ABSENT HAI, TOH TASK REVOKE KARO
            // ============================================================
            if ($isOnLeave || $isAbsent) {
                
                $reason = $isOnLeave ? "On Approved Leave" : "Absent (No Punch-in before 5 PM)";
                $this->info("Assignee {$memberId} is {$reason}. Revoking tasks...");

                // Is employee ke aaj ke saare tasks uthao
                $tasks = Task::where('assignee_id', $assignee->assignee_id)
                    ->where('assignee_type', $assignee->assignee_type)
                    ->whereDate('created_at', $today)
                    ->get();

                foreach ($tasks as $task) {
                    DB::beginTransaction();
                    try {
                        // Attachments aur logs delete karna
                        TaskAttachment::where('task_id', $task->id)->delete();
                        TaskProgressLog::where('task_id', $task->id)->delete();

                        // Sirf 'Fresh Leads' (is_rollover = 0) ke customer_ids nikalna
                        $freshCustomerIds = TelecallerAllocation::where('task_id', $task->id)
                            ->where('is_rollover', 0)
                            ->pluck('customer_id')
                            ->toArray();

                        // Fresh leads ko wapas Master Pool me bhej dena (is_assigned = 0)
                        if (!empty($freshCustomerIds)) {
                            InterestedCustomer::whereIn('id', $freshCustomerIds)->update([
                                'is_assigned'         => 0,
                                'assigned_telecaller' => null,
                                'updated_at'          => now()
                            ]);
                            $releasedLeadsCount += count($freshCustomerIds);
                        }

                        // Allocations aur Task Delete karna
                        TelecallerAllocation::where('task_id', $task->id)->delete();
                        $task->delete();

                        DB::commit();
                        $revokedTaskCount++;

                    } catch (\Exception $e) {
                        DB::rollBack();
                        $this->error("Failed to revoke Task ID {$task->id}: " . $e->getMessage());
                    }
                }
            }
        }

        $this->info("Completed! Revoked {$revokedTaskCount} tasks and released {$releasedLeadsCount} fresh leads back to the pool at 5 PM.");
    }
}