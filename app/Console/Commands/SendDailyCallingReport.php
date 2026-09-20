<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Task;
use App\Models\TelecallerAllocation;
use App\Models\TaskProgressLog;
use App\Models\Employee;
use App\Notifications\SystemAlertNotification;
use App\Helpers\NotificationHelper;
use Illuminate\Support\Facades\Notification;
use Carbon\Carbon;

class SendDailyCallingReport extends Command
{
    protected $signature = 'report:daily-calling';
    protected $description = 'Send daily telecalling performance and late calling report to task chat';

    public function handle()
    {
        $this->info('Starting Daily Calling & Late Report Generation...');
        $today = now()->toDateString();

        $tasks = Task::whereDate('created_at', $today)->get();

        $connectedStatuses = [
            'Interested', 'Site visit Scheduled', 'Site Visit Done Call', 
            'Follow Up', 'FollowUp Required', 'On Hold', 'Highly Interested', 
            'Call Back Requested', 'Price Discussion', 'Connected', 'Connected ','Not Interested'
        ];

        foreach ($tasks as $task) {
            
            // 🔥 Yahan task_id nahi, balke Assignee aur aaj ki called_at date se uthaya 
            // taaki backdate (extra) calls bhi calculate ho jayein
            $allocations = TelecallerAllocation::with('customer')
                ->where('assignee_id', $task->assignee_id)
                ->where('assignee_type', $task->assignee_type)
                ->whereDate('called_at', $today)
                ->whereNotIn('call_status', ['Pending', 'pending', 'Pending status'])
                ->get();

            if ($allocations->count() > 0) {
                
                $totalCallsMadeToday = $allocations->count();
                $connectedCount = $allocations->whereIn('call_status', $connectedStatuses)->count();
                
                // 🔥 Duration Calculations
                $actualDurationSeconds = (int) $allocations->sum('calling_duration');
                
                // Entry time: Har call par 1 minute (60 sec) extra mana hai
                $entryTimeSeconds = $totalCallsMadeToday * 60; 
                $totalDurationSeconds = $actualDurationSeconds + $entryTimeSeconds;

                // Time Format Helper Function
                $formatTime = function($totalSecs) {
                    $hours = floor($totalSecs / 3600);
                    $minutes = floor(($totalSecs / 60) % 60);
                    $seconds = $totalSecs % 60;
                    
                    $str = "";
                    if ($hours > 0) $str .= "{$hours}h ";
                    if ($minutes > 0) $str .= "{$minutes}m ";
                    $str .= "{$seconds}s";
                    return $str ?: "0s";
                };

                $actualDurationStr = $formatTime($actualDurationSeconds);
                $totalDurationStr = $formatTime($totalDurationSeconds);

                $lateCalls = $allocations->where('is_late', 1);
                $totalLateCalls = $lateCalls->count();

                // Telecaller details
                $userRecord = null;
                if (str_contains($task->assignee_type, 'Employee')) {
                    $userRecord = Employee::where('id', $task->assignee_id)->orWhere('member_id', $task->assignee_id)->first();
                } else {
                    $userRecord = $task->assignee_type::find($task->assignee_id);
                }
                $empName = $userRecord ? ($userRecord->full_name ?? $userRecord->member_name) : 'Telecaller';

                // 🔥 Chat Box Message Build
                $message = "📊 **Daily Performance Summary** 📊<br><br>";
                $message .= "👤 **Telecaller:** {$empName}<br>";
                $message .= "✅ Calls Made (Incl. Backdate): **{$totalCallsMadeToday}**<br>";
                $message .= "📞 Connected Calls: **{$connectedCount}**<br>";
                $message .= "🚨 Total Late Calls: **{$totalLateCalls}**<br>";
                $message .= "⏳ Actual Call Duration: **{$actualDurationStr}**<br>";
                $message .= "⏱️ Total Time (Call + Entry): **{$totalDurationStr}**<br><br>";

                if ($totalLateCalls > 0) {
                    $message .= "🚨 **Late Calls Log:**<br>";
                    foreach ($lateCalls as $late) {
                        $phone = $late->customer ? $late->customer->mobile : 'N/A';
                        $status = $late->call_status ?? 'N/A';
                        $cTime = \Carbon\Carbon::parse($late->calling_time)->format('h:i A');
                        
                        $durMins = floor($late->calling_duration / 60);
                        $durSecs = $late->calling_duration % 60;
                        $durStr = "{$durMins}m {$durSecs}s";

                        $lateMins = $late->late_by_minutes; 

                        $message .= " - 📱 {$phone} | Status: **{$status}** | Call: {$cTime} | Dur: {$durStr} | Late: **{$lateMins}m**<br>";
                    }
                } else {
                    $message .= "✅ _Excellent! Koi call late update nahi hui._<br>";
                }

                // Insert into Task Chat
                TaskProgressLog::create([
                    'task_id'           => $task->id,
                    'actor_type'        => $task->assignee_type,
                    'actor_id'          => $task->assignee_id,
                    'log_type'          => 'progress_update', 
                    'message_or_remark' => $message,
                    'entries_completed' => 0
                ]);

                // Notification Logic...
                $companyId = $userRecord ? $userRecord->company_id : null;
                $branchId = $userRecord ? $userRecord->branch_id : null;
                $targets = NotificationHelper::getTargets($companyId, $branchId);

                if ($targets->count() > 0) {
                    Notification::send($targets, new SystemAlertNotification(
                        "Daily Performance Report 📊",
                        "Employee {$empName} ki daily calling report chat me update ho gayi hai.",
                        "/admin/tasks", 
                        "fa-chart-bar",
                        "text-info"
                    ));
                }

                $this->info("Performance Report posted for Task ID: {$task->id}");
            }
        }

        $this->info('Daily Calling & Late Reports generated successfully.');
    }
}