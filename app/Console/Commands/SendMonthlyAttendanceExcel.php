<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class SendMonthlyAttendanceExcel extends Command
{
    protected $signature = 'attendance:monthly-excel';
    protected $description = 'Send previous month attendance excel report to admin';

    public function handle()
    {
        // 1. Pichhla mahina nikalna
        $prevMonth = Carbon::now()->subMonth();
        $daysInMonth = $prevMonth->daysInMonth;
        $month = $prevMonth->format('m');
        $year = $prevMonth->format('Y');
        $monthName = $prevMonth->format('F_Y');

        // 2. CSV ka header tayyar karna
        $csvData = "Emp ID,Employee Name,Status,";
        for ($i = 1; $i <= $daysInMonth; $i++) {
            $csvData .= $i . ",";
        }
        $csvData .= "Total Present,Total Absent,Total Leave\n";

        // 3. Employees fetch karna (Active + Inactive jinki attendance is mahine hai)
        $allEmployees = Employee::all();
        $monthlyAttendances = Attendance::whereMonth('date', $month)->whereYear('date', $year)->get();

        foreach ($allEmployees as $emp) {
            $empAttendances = $monthlyAttendances->where('user_id', $emp->member_id)->keyBy('date');
            
            // Agar employee inactive hai aur is mahine uski ek bhi attendance nahi hai, toh skip kardo
            if ($emp->emp_status !== 'active' && $empAttendances->isEmpty()) {
                continue; 
            }

            $csvRow = "{$emp->member_id},\"{$emp->full_name}\",{$emp->emp_status},";
            
            $presentCount = 0;
            $absentCount = 0;
            $leaveCount = 0;

            for ($i = 1; $i <= $daysInMonth; $i++) {
                $dateStr = sprintf("%04d-%02d-%02d", $year, $month, $i);
                
                if ($empAttendances->has($dateStr)) {
                    $att = $empAttendances->get($dateStr);
                    $status = strtoupper($att->status ?? 'A');
                    
                    if (in_array($status, ['PRESENT', 'LT', 'HALF_DAY'])) $presentCount++;
                    elseif (in_array($status, ['LEAVE', 'CL'])) $leaveCount++;
                    elseif ($status == 'ABSENT') $absentCount++;

                    $csvRow .= $status . ",";
                } else {
                    // Agar attendance record nahi hai
                    if ($emp->emp_status == 'inactive') {
                        // Inactive employee ke bache hue dino ke liye '-'
                        $csvRow .= "-,";
                    } else {
                        // Active employee ka record miss hai toh 'A'
                        $csvRow .= "A,";
                        $absentCount++;
                    }
                }
            }
            
            $csvRow .= "{$presentCount},{$absentCount},{$leaveCount}\n";
            $csvData .= $csvRow;
        }

      // 4. File save karke Email karna
        $fileName = "Attendance_Sheet_{$monthName}.csv";
        
        // 🔥 NAYA: Directory ensure karna ki wo exist karti ho
        if (!Storage::exists('temp')) {
            Storage::makeDirectory('temp');
        }

        Storage::put("temp/$fileName", $csvData);
        
        // Laravel ka safe path helper use karenge
        $filePath = Storage::path("temp/$fileName");

        Mail::raw("Dear Admin,\n\nPlease find the attached attendance sheet for $monthName.\nNote: Inactive employees are marked with '-' for the days after they left.", function ($msg) use ($filePath, $fileName, $monthName) {
            $msg->to('ved526543@gmail.com')
                ->subject("Monthly Attendance Sheet - $monthName")
                ->attach($filePath, ['as' => $fileName, 'mime' => 'text/csv']);
        });

        // Cleanup
        Storage::delete("temp/$fileName");

        $this->info("Monthly attendance excel sent for $monthName!");
    }
}