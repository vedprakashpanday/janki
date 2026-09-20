<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\TelecallerAllocation;
use App\Models\InterestedCustomer;
use App\Models\Task;
use App\Models\TaskProgressLog;

class UpdateTaskProgressJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $jobData;

    // Rollover statuses ki list (Service file jaisi hi)
    protected $rolloverStatuses = [
        'Busy', 'Switch Off', 'Switched Off', 'DND/Call Rejected', 
        'DND/Call Restricted', 'Not Reachable', 'Not Reachable call', 
        'Not Answering', 'Not Answering Call', 'Incoming Call Not Available'
    ];

    public function __construct($data)
    {
        $this->jobData = $data;
    }

    public function handle()
    {
        $data = $this->jobData;

        // 1. 🔥 HEAVY TASK: Update Master Customer Table
        if (!empty($data['customer_id'])) {
            $custUpdate = $data['customer_data'];
            $custUpdate['called_by'] = $data['user_name'];
            
            $currentStatus = $custUpdate['status'] ?? null;
            $isPermanentBlacklisted = false;

            // ==============================================================
            // 🚨 THE GLOBAL PERMANENT BLACKLIST & POOL RELEASE LOGIC 🚨
            // ==============================================================
            if ($currentStatus && in_array($currentStatus, $this->rolloverStatuses)) {
                
                // Check karo kitne UNIQUE telecallers ne ab tak is lead par rollover status dala hai
                $uniqueTelecallersCount = TelecallerAllocation::where('customer_id', $data['customer_id'])
                    ->whereIn('call_status', $this->rolloverStatuses)
                    ->distinct('assignee_id')
                    ->count('assignee_id');

                // LIMIT: Agar 4 alag-alag telecallers fail ho gaye hain
                if ($uniqueTelecallersCount >= 4) {
                    
                    // Status ke aage 'Permanent' laga do (e.g., 'Permanent Not Answering Call')
                    $custUpdate['status'] = 'Permanent ' . $currentStatus;
                    $custUpdate['is_assigned'] = 1; // Pool se hamesha ke liye block
                    $isPermanentBlacklisted = true;
                    
                } else {
                    // Agar 4 ki limit cross nahi hui, toh lead ko Master Pool me azaad (FREE) kar do.
                    // Taaki jab Wednesday aaye, toh 'allocateWednesdayRotations' kisi naye bande ko ye de sake!
                    $custUpdate['is_assigned'] = 0;
                    $custUpdate['assigned_telecaller'] = null;
                }

            } else {
                // Agar status priority wala (Interested/FollowUp) hai, toh usi telecaller ke paas retain rakho
                $custUpdate['assigned_telecaller'] = $data['user_member_id'];
                $custUpdate['is_assigned'] = 1;
            }
            
            // Final Database Update (Fast and Non-blocking)
            InterestedCustomer::where('id', $data['customer_id'])->update($custUpdate);
        }

        // 2. 🔥 UPDATE PROGRESS & LOGS
        $startOfDay = now()->startOfDay();
        $endOfDay = now()->endOfDay();

        $achievedCount = TelecallerAllocation::where('assignee_id', $data['assignee_id'])
            ->where('assignee_type', $data['assignee_type'])
            ->whereBetween('called_at', [$startOfDay, $endOfDay]) 
            ->whereNotIn('call_status', ['Pending', 'pending', 'Pending status'])
            ->count();

        $todayTask = Task::where('assignee_id', $data['assignee_id'])
            ->where('assignee_type', $data['assignee_type'])
            ->whereBetween('created_at', [$startOfDay, $endOfDay]) 
            ->first();

        if ($todayTask) {
            $todayTask->achieved_count = $achievedCount; 
            
            if ($todayTask->achieved_count >= $todayTask->target_count && $todayTask->status !== 'Completed') {
                $todayTask->status = 'Completed';
                TaskProgressLog::create([
                    'task_id' => $todayTask->id,
                    'actor_type' => $data['user_class'],
                    'actor_id' => $data['user_id'],
                    'log_type' => 'progress_update',
                    'message_or_remark' => "🎉 Target Met or Overachieved! Total calls completed today: {$achievedCount}/{$todayTask->target_count}.",
                    'entries_completed' => 0
                ]);
            } elseif ($todayTask->status === 'Pending' && $achievedCount > 0) {
                $todayTask->status = 'In-Progress';
            }
            $todayTask->save();

            // Late Call Alert Log
            if ($data['is_late']) {
                TaskProgressLog::create([
                    'task_id' => $todayTask->id,
                    'actor_type' => $data['user_class'],
                    'actor_id' => $data['user_id'],
                    'log_type' => 'progress_update', 
                    'message_or_remark' => "🚨 Late Alert: Customer {$data['phone']} ki details update karne me {$data['late_by_minutes']} mins ki deri ki gayi. (Call: {$data['time_formatted']}, Dur: {$data['calling_duration']}m)",
                    'entries_completed' => 0
                ]);
            }

            // Permanent Blacklist Alert Log
            if (isset($isPermanentBlacklisted) && $isPermanentBlacklisted) {
                TaskProgressLog::create([
                    'task_id' => $todayTask->id,
                    'actor_type' => $data['user_class'],
                    'actor_id' => $data['user_id'],
                    'log_type' => 'progress_update',
                    'message_or_remark' => "⛔ Global Blacklist: Customer {$data['phone']} ko 4 alag telecallers ne try kar liya hai. Lead is now marked as 'Permanent {$currentStatus}'.",
                    'entries_completed' => 0
                ]);
            }
        }
    }
}