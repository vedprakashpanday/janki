<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\User;
use App\Models\Company;
use App\Models\Branch;
use App\Notifications\MissedPunchNotification;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;

class SendDailyAttendanceReport extends Command
{
    protected $signature = 'attendance:daily-report';
    protected $description = 'Send daily PDF report and missed punch notifications branch-wise';

    public function handle()
    {
        $today = Carbon::today()->format('Y-m-d');
        $attendances = Attendance::where('date', $today)->get();
        $admin = User::where('email', 'admin@jankivilla.com')->first(); 
        $mainCompany = Company::first(); // For the main header

        // 🔥 NAYA: Sirf ACTIVE employees fetch honge
        $activeEmployees = Employee::where('emp_status', 'active')->get();
        
        $companies = Company::all()->keyBy('id');
        $branches = Branch::all()->keyBy('id');

        $groupedReportData = [];
        $groupedSummary = [];

        foreach ($activeEmployees as $emp) {
            // Company & Branch ka naam nikalna
            $compName = isset($companies[$emp->company_id]) ? $companies[$emp->company_id]->company_name : 'Unknown Company';
            $branchName = isset($branches[$emp->branch_id]) ? $branches[$emp->branch_id]->branch_name : 'Head Office';
            
            // Naya Branch Group Key
            $branchKey = $compName . ' (' . $branchName . ')';

            if (!isset($groupedReportData[$branchKey])) {
                $groupedReportData[$branchKey] = ['present' => [], 'leave' => [], 'absent' => []];
                $groupedSummary[$branchKey] = [
                    'total_active' => 0,
                    'total_present' => 0,
                    'late_count' => 0,
                    'missed_in' => 0,
                    'missed_out' => 0,
                ];
            }

            $groupedSummary[$branchKey]['total_active']++;

            $att = $attendances->where('user_id', $emp->member_id)->first();
            $inTime = $att->login_time ?? null;
            $outTime = $att->logout_time ?? null;
            
            $missedIn = empty($inTime);
            $missedOut = empty($outTime);

            if ($missedIn) $groupedSummary[$branchKey]['missed_in']++;
            if (!$missedIn && $missedOut) $groupedSummary[$branchKey]['missed_out']++;
            if ($att && $att->status == 'lt') $groupedSummary[$branchKey]['late_count']++;
            if (!$missedIn) $groupedSummary[$branchKey]['total_present']++;

            // Status Logic
            if ($att && !$missedIn) {
                $status = $att->status ?? 'present';
                $statusLabel = $missedOut ? 'Present (Missed Out)' : (($status == 'lt') ? 'Late In (LT)' : 'Present');
            } elseif ($att && in_array($att->status, ['leave', 'cl', 'half_day'])) {
                $status = $att->status;
                $statusLabel = strtoupper($status);
            } else {
                $status = 'absent';
                $statusLabel = 'Absent';
            }

            // Notifications
            if ($missedIn || $missedOut) {
                $statusMsg = $missedIn ? "Punch-In" : "Punch-Out";
                
                $emp->notify(new MissedPunchNotification(
                    "Missed $statusMsg", 
                    "Aapne aaj apna $statusMsg miss kiya hai.", 
                    "/employee/dashboard"
                ));

                // if ($admin) {
                //     $admin->notify(new MissedPunchNotification(
                //         "Missed Punch: " . $emp->full_name, 
                //         "{$emp->full_name} ({$emp->member_id}) - $branchKey ne $statusMsg miss kiya.", 
                //         "/admin/member-attendance?member_id=" . $emp->member_id, 
                //         "fa-user-clock", 
                //         "text-warning"
                //     ));
                // }
            }

            $rowItem = [
                'name' => $emp->full_name,
                'member_id' => $emp->member_id,
                'in_time' => $inTime ? date('h:i A', strtotime($inTime)) : 'Missed',
                'out_time' => $outTime ? date('h:i A', strtotime($outTime)) : 'Missed',
                'in_lat' => $att->latitude ?? null,
                'in_lng' => $att->longitude ?? null,
                'status' => $statusLabel
            ];

            // Category Wise Sorting Inside Branch
            if (!$missedIn || in_array($status, ['present', 'lt', 'half_day'])) {
                $groupedReportData[$branchKey]['present'][] = $rowItem;
            } elseif (in_array($status, ['leave', 'cl'])) {
                $groupedReportData[$branchKey]['leave'][] = $rowItem;
            } else {
                $groupedReportData[$branchKey]['absent'][] = $rowItem;
            }
        }

        // Arrays ko merge karna (Present -> Leave -> Absent) har branch ke andar
        $finalPdfData = [];
        foreach ($groupedReportData as $bKey => $cats) {
            $finalPdfData[$bKey] = array_merge($cats['present'], $cats['leave'], $cats['absent']);
        }

        // PDF Generate karna
        $pdf = Pdf::loadView('emails.daily_attendance_pdf', [
            'groupedData' => $finalPdfData, 
            'date' => $today,
            'company' => $mainCompany
        ]);

        Mail::send('emails.daily_attendance_body', ['summary' => $groupedSummary, 'date' => $today], function ($message) use ($pdf, $today) {
    $message->to('ved526543@gmail.com')
            ->subject("Daily Branch-Wise Attendance Report - $today")
            ->attachData($pdf->output(), "Attendance_Report_$today.pdf");
});

        $this->info('Daily branch-wise report sent successfully!');
    }
}