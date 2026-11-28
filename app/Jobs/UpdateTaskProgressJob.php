<?php

namespace App\Jobs;

use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\TelecallerAllocation;
use App\Models\InterestedCustomer;
use App\Models\Task;
use App\Models\TaskProgressLog;

// 🔥 ShouldQueue hata diya: ab ->afterResponse() se response bhejne ke turant baad run hoga, jobs table me nahi atkega
class UpdateTaskProgressJob
{
    use Dispatchable, SerializesModels;

    protected $jobData;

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

        // 1. Update Master Customer Table
        if (!empty($data['customer_id'])) {
            $custUpdate = $data['customer_data'];
            $custUpdate['called_by'] = $data['user_name'];

            $currentStatus = $custUpdate['status'] ?? null;
            $isPermanentBlacklisted = false;

            if ($currentStatus && in_array($currentStatus, $this->rolloverStatuses)) {
                $uniqueTelecallersCount = TelecallerAllocation::where('customer_id', $data['customer_id'])
                    ->whereIn('call_status', $this->rolloverStatuses)
                    ->distinct('assignee_id')
                    ->count('assignee_id');

                if ($uniqueTelecallersCount >= 4) {
                    $custUpdate['status'] = 'Permanent ' . $currentStatus;
                    $custUpdate['is_assigned'] = 1;
                    $isPermanentBlacklisted = true;
                } else {
                    $custUpdate['is_assigned'] = 0;
                    $custUpdate['assigned_telecaller'] = null;
                }
            } else {
                $custUpdate['assigned_telecaller'] = $data['user_member_id'];
                $custUpdate['is_assigned'] = 1;
            }

            InterestedCustomer::where('id', $data['customer_id'])->update($custUpdate);
        }

        // 2. Update Task Progress & Logs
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

            if (!empty($data['is_late'])) {
                TaskProgressLog::create([
                    'task_id' => $todayTask->id,
                    'actor_type' => $data['user_class'],
                    'actor_id' => $data['user_id'],
                    'log_type' => 'progress_update',
                    'message_or_remark' => "🚨 Late Alert: Customer {$data['phone']} ki details update karne me {$data['late_by_minutes']} mins ki deri ki gayi. (Call: {$data['time_formatted']}, Dur: {$data['calling_duration']}m)",
                    'entries_completed' => 0
                ]);
            }

            if ($isPermanentBlacklisted) {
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