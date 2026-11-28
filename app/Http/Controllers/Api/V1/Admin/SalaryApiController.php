<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Employee;
use App\Models\Salary;
use App\Models\FinePenalty;
use App\Models\TravelAllowance;
use App\Models\EmployeeLoan;
use App\Models\EmployeeLoanRepayment;
use App\Models\SiteVisit;
use App\Models\SiteVisitSetting;
use Illuminate\Support\Facades\Mail;
use App\Mail\SalaryFinalizedMail;

class SalaryApiController extends Controller
{
    // ==============================================================
    // CORE HELPER: CALCULATE SALARY FOR ANY SINGLE EMPLOYEE
    // ==============================================================
    private function getSalaryCalculations($employee, $monthStr)
    {
        $startDate = Carbon::parse($monthStr . '-01')->startOfMonth();
        $endDate = Carbon::parse($monthStr . '-01')->endOfMonth();
        $todayStr = Carbon::today()->format('Y-m-d');
        $daysInMonth = $startDate->daysInMonth;

        $latestSalary = $employee->current_salary ?? 0;

        $timeWindows = \App\Models\AttendanceTimeWindow::where('status', 'active')->get();
        $empWindow = $timeWindows->where('company_id', $employee->company_id)->where('branch_id', $employee->branch_id)->first() ?? $timeWindows->where('company_id', $employee->company_id)->whereNull('branch_id')->first();

        $attendances = \App\Models\Attendance::where('user_id', $employee->member_id)->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])->get()->keyBy('date');
        $corrections = \App\Models\AttendanceCorrection::where('user_id', $employee->id)->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])->get()->keyBy('date');
        $serviceRecords = \App\Models\ServiceRecord::where('user_id', $employee->id)->orderBy('joining_date', 'asc')->get();

        $holidaysList = \App\Models\Holiday::where(function ($query) use ($startDate, $endDate) {
            $query->whereBetween('start_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                ->orWhere(function ($q) use ($startDate, $endDate) {
                    $q->where('start_date', '<=', $endDate->format('Y-m-d'))->where(function ($subQ) use ($startDate) {
                        $subQ->whereNull('end_date')->orWhere('end_date', '>=', $startDate->format('Y-m-d'));
                    });
                });
        })->get();

       // 🔥 NEW: Optimized Holiday & Special Working Day Fetcher (Supports Custom Dates) 🔥
        $allHolidays = \App\Models\Holiday::all();
        $holidays = [];
        foreach ($allHolidays as $holiday) {
            if ($holiday->is_custom_date == 1 && is_array($holiday->custom_dates)) {
                foreach ($holiday->custom_dates as $cd) { $holidays[] = $cd; }
            } elseif ($holiday->start_date) {
                $period = \Carbon\CarbonPeriod::create($holiday->start_date, $holiday->end_date ?? $holiday->start_date);
                foreach ($period as $dt) { $holidays[] = $dt->format('Y-m-d'); }
            }
        }

        // 🔥 NAYA: Special Working Days Fetch Karna 🔥
        $allWorkingDays = \App\Models\NoticeWorkingDay::with('notice')->get();
        $specialWorkingDays = [];
        foreach ($allWorkingDays as $wd) {
            if (!$wd->notice || $wd->notice->status !== 'active') continue;
            
            $n = $wd->notice;
            if (!empty($n->target_company_id) && $n->target_company_id != $employee->company_id) continue;
            if (!empty($n->target_branch_id) && $n->target_branch_id != 'HO' && $n->target_branch_id != $employee->branch_id) continue;

            if ($wd->is_custom_date == 1 && is_array($wd->custom_dates)) {
                foreach ($wd->custom_dates as $cd) { $specialWorkingDays[] = $cd; }
            } elseif ($wd->start_date) {
                $period = \Carbon\CarbonPeriod::create($wd->start_date, $wd->end_date ?? $wd->start_date);
                foreach ($period as $dt) { $specialWorkingDays[] = $dt->format('Y-m-d'); }
            }
        }

        $empLeaves = \App\Models\LeaveApplication::where('user_id', $employee->id)
            ->where('status', 'approved')->whereNotNull('approved_start_datetime')
            ->where('approved_start_datetime', '<=', $endDate->format('Y-m-d 23:59:59'))
            ->where('approved_end_datetime', '>=', $startDate->format('Y-m-d 00:00:00'))->get();

        $dates = [];
        for ($d = $startDate->copy(); $d->lte($endDate); $d->addDay()) { $dates[] = $d->copy(); }

        $rawRecords = [];
        $dailySalaries = [];
        $lateCount = 0;
        $totalMonthlyBase = 0;
       // 🌟 NAYA LOGIC: Actual Joining Date Fetch Karega 🌟
        $firstService = \App\Models\ServiceRecord::where('user_id', $employee->id)->orderBy('joining_date', 'asc')->first();
        if ($firstService && $firstService->joining_date) {
            $joinDate = Carbon::parse($firstService->joining_date)->startOfDay();
        } else {
            $joinDate = $employee->created_at ? Carbon::parse($employee->created_at)->startOfDay() : Carbon::parse('2000-01-01');
        }

      foreach ($dates as $dateObj) {
            $dStr = $dateObj->format('Y-m-d');
            
            // 🔥 Dynamic Week-off Logic (Replaces hardcoded isTuesday) 🔥
            $customOffDay = $employee->weekly_off_day ?: 'Tuesday';
            $offStart = $employee->weekly_off_start_date;
            $offEnd = $employee->weekly_off_end_date;
            $effectiveOffDay = 'Tuesday';
            $isValidRange = true;
            if ($offStart && $dStr < $offStart) $isValidRange = false;
            if ($offEnd && $dStr > $offEnd) $isValidRange = false;
            if ($isValidRange) $effectiveOffDay = $customOffDay;

            $isWeeklyOff = (strtolower($dateObj->format('l')) === strtolower($effectiveOffDay));
            $isHoliday = in_array($dStr, $holidays);
            $isFuture = $dStr > $todayStr;

            // 🔥 OVERRIDE: Agar Special Working Day hai, toh Week-off / Holiday cancel 🔥
            if (in_array($dStr, $specialWorkingDays)) {
                $isWeeklyOff = false;
                $isHoliday = false;
            }

            $dailySalary = $latestSalary;
            if ($serviceRecords->count() > 0) {
                $validRecord = $serviceRecords->filter(function ($record) use ($dStr) {
                    $join = Carbon::parse($record->joining_date)->format('Y-m-d');
                    $leave = $record->date_of_leaving ? Carbon::parse($record->date_of_leaving)->format('Y-m-d') : '9999-12-31';
                    return $dStr >= $join && $dStr <= $leave;
                })->last();
                if ($validRecord) { $dailySalary = $validRecord->current_salary ?? $latestSalary; }
            }
            $dailySalaries[$dStr] = $dailySalary;
            $totalMonthlyBase += $dailySalary; 

            $status = 'A';
            $onLeave = false;
            $leaveType = 'L';
            $isPaidLeave = false;

           // 🔥 FIX: SL aur Custom Dates ka Leave Logic ab perfectly work karega 🔥
            foreach ($empLeaves as $leave) {
                if ($leave->is_custom_date) {
                    $customDates = is_string($leave->approved_custom_dates) ? json_decode($leave->approved_custom_dates, true) : (is_array($leave->approved_custom_dates) ? $leave->approved_custom_dates : []);
                    if (is_array($customDates) && in_array($dStr, $customDates)) {
                        $onLeave = true; $isPaidLeave = $leave->is_paid_leave == 1;
                        if ($leave->application_type === 'Short Leave') $leaveType = 'SL';
                        break;
                    }
                } else {
                    if (!$leave->approved_start_datetime || !$leave->approved_end_datetime) continue;
                    $lStart = Carbon::parse($leave->approved_start_datetime)->format('Y-m-d');
                    $lEnd = Carbon::parse($leave->approved_end_datetime)->format('Y-m-d');
                    if ($dStr >= $lStart && $dStr <= $lEnd) {
                        $onLeave = true; $isPaidLeave = $leave->is_paid_leave == 1;
                        if ($leave->application_type === 'Short Leave') $leaveType = 'SL';
                        break;
                    }
                }
            }

            // PURANA: if ($dateObj->lt($joinDate)) { $status = 'N/A';
            if ($dateObj->lt($joinDate)) { $status = 'A'; // 🔥 FIX: Joining se pehle ke din direct Absent (A) mark honge
            } elseif ($corrections->has($dStr)) { $status = $corrections->get($dStr)->corrected_status;
            } elseif ($attendances->has($dStr)) {
                $att = $attendances->get($dStr);
                if (!empty($att->is_on_duty) && $att->hr_verification_status === 'pending') {
                    $status = 'OD';
                } elseif ($isWeeklyOff || $isHoliday) { $status = 'ED';
                } elseif (!empty($att->login_time) && empty($att->logout_time)) {
                    if ($dStr === $todayStr) {
                        $isLateToday = false;
                        if ($empWindow) {
                            $lateLimit = !empty($empWindow->late_time) ? Carbon::parse($dStr . ' ' . $empWindow->late_time) : Carbon::parse($dStr . ' ' . $empWindow->login_start)->addMinutes(60);
                            if (Carbon::parse($dStr . ' ' . $att->login_time)->gt($lateLimit)) { $isLateToday = true; }
                        } elseif ($att->is_late_punch) { $isLateToday = true; }
                        
                        if ($onLeave && $leaveType === 'SL') $status = 'SL';
                        elseif ($isLateToday) $status = 'LT';
                        else $status = 'P';
                  } else { 
                        // 🔥 FIX: Agar SL hai, toh Missed Punch par HD penalty nahi lagegi 🔥
                        $status = ($onLeave && $leaveType === 'SL') ? 'SL' : 'HD'; 
                    } 
                } elseif (empty($att->login_time) && !empty($att->logout_time)) { 
                    $status = ($onLeave && $leaveType === 'SL') ? 'SL' : 'HD';
                } elseif (empty($att->login_time) && empty($att->logout_time)) { $status = 'A';
                } else {
                    $isLateToday = false;
                    if ($empWindow) {
                        $lateLimit = !empty($empWindow->late_time) ? Carbon::parse($dStr . ' ' . $empWindow->late_time) : Carbon::parse($dStr . ' ' . $empWindow->login_start)->addMinutes(60);
                        if (Carbon::parse($dStr . ' ' . $att->login_time)->gt($lateLimit)) { $isLateToday = true; }
                    } elseif ($att->is_late_punch) { $isLateToday = true; }
                    
                    $minHoursRaw = $empWindow ? $empWindow->min_working_hours : 8.25;
                    $minHours = (strpos((string)$minHoursRaw, ':') !== false) ? (int)explode(':', $minHoursRaw)[0] + ((int)explode(':', $minHoursRaw)[1] / 60) : (float)$minHoursRaw;
                    $in = Carbon::parse($dStr . ' ' . $att->login_time);
                    $out = Carbon::parse($dStr . ' ' . $att->logout_time);
                    $diffSeconds = $out->timestamp - $in->timestamp;
                    if ($diffSeconds < 0) { $out->addDay(); $diffSeconds = $out->timestamp - $in->timestamp; }
                    
                    $workedHours = $diffSeconds / 3600;
                    $isShortHours = ($workedHours < $minHours);
                    if ($onLeave && $leaveType === 'SL') $isShortHours = false;
                    
                    if ($isShortHours) $status = 'HD';
                    elseif ($onLeave && $leaveType === 'SL') $status = 'SL';
                    elseif ($isLateToday) $status = 'LT';
                    else $status = 'P';
                }
            } elseif ($onLeave) {
                if ($leaveType === 'SL' && !$isFuture && $dStr < $todayStr) $status = 'A';
                else $status = ($leaveType === 'SL') ? 'SL' : ($isPaidLeave ? 'PL' : 'L');
           } elseif ($isFuture) { $status = 'N/A';
            } else {
                // 🔥 FIX: $isWeeklyOff use kiya
                if ($isWeeklyOff) $status = 'WO'; elseif ($isHoliday) $status = 'HO'; else $status = 'A';
            }

            if ($status === 'LT') { $lateCount++; if ($lateCount % 3 == 0) $status = 'A'; }
            $rawRecords[$dStr] = $status;
        }

        $stats = ['P' => 0, 'A' => 0, 'HD' => 0, 'L' => 0, 'PL' => 0, 'CL' => 0, 'SL' => 0, 'ED' => 0, 'LT' => 0, 'WO' => 0, 'HO' => 0, 'OD' => 0, 'N/A' => 0];

        $cl_available = 1; 
        $calculatedRegularSalary = 0;
        $totalDeductionAmount = 0;
        $edSalary = 0;

        for ($i = 0; $i < count($dates); $i++) {
            $dStr = $dates[$i]->format('Y-m-d');
            $currStatus = $rawRecords[$dStr];
            $perDayRate = $dailySalaries[$dStr] / 30; 

            if ($currStatus === 'WO' || $currStatus === 'HO') {
                $prevStatus = ($i > 0) ? $rawRecords[$dates[$i - 1]->format('Y-m-d')] : 'P';
                $nextStatus = ($i < count($dates) - 1) ? $rawRecords[$dates[$i + 1]->format('Y-m-d')] : 'P';
                if (in_array($prevStatus, ['A', 'L', 'SL']) && in_array($nextStatus, ['A', 'L', 'SL'])) { $currStatus = 'A'; }
            }

            if (in_array($currStatus, ['L', 'A']) && $cl_available > 0) { $currStatus = 'CL'; $cl_available--; }
            if (isset($stats[$currStatus])) { $stats[$currStatus]++; }

            if (in_array($currStatus, ['P', 'LT', 'CL', 'PL', 'WO', 'HO'])) { $calculatedRegularSalary += $perDayRate;
            } elseif (in_array($currStatus, ['HD', 'SL'])) { $calculatedRegularSalary += ($perDayRate * 0.5); $totalDeductionAmount += ($perDayRate * 0.5);
            } elseif (in_array($currStatus, ['A', 'L', 'OD', 'N/A'])) { $totalDeductionAmount += $perDayRate;
            } elseif ($currStatus === 'ED') { $edSalary += $perDayRate; }
        }

        $averageMonthlySalary = $totalMonthlyBase / $daysInMonth; 
        $totalDeductionDays = $stats['A'] + $stats['L'] + $stats['OD'] + $stats['N/A'] + ($stats['HD'] * 0.5) + ($stats['SL'] * 0.5);
        $finalRegularDays = 30 - $totalDeductionDays;
        if ($finalRegularDays < 0) $finalRegularDays = 0; 
        $payableDays = $finalRegularDays + $stats['ED']; 

        $finalRegularSalary = $averageMonthlySalary - $totalDeductionAmount;
        if ($finalRegularSalary < 0) $finalRegularSalary = 0;

        $actualSalary = $finalRegularSalary + $edSalary; 
        if ($actualSalary < 0) $actualSalary = 0;

        $fines = FinePenalty::where('employee_id', $employee->id)->where('status', 'Approved')->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])->get();
        $totalFineAmount = 0;
        foreach ($fines as $fine) {
            $totalFineAmount += ($fine->fine_rupees ?? 0) + ($fine->penalty_rupees ?? 0) + (($fine->fine_days ?? 0) * ($averageMonthlySalary / 30)) + (($fine->penalty_days ?? 0) * ($averageMonthlySalary / 30));
        }

        $totalTA = TravelAllowance::where('employee_id', $employee->id)->where('status', 'active')->whereBetween('ta_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])->sum('approved_amount');
        
        $activeLoan = EmployeeLoan::where('employee_id', $employee->member_id)->where('status', 'active')->orderBy('id', 'asc')->first();
        $remainingLoan = $activeLoan ? $activeLoan->remaining_amount : 0;

        $defaultLoanDeduction = 0;
        if ($remainingLoan > 0) {
            $baseForLoan = $actualSalary - $totalFineAmount;
            if ($baseForLoan > 0) {
                $defaultLoanDeduction = min($baseForLoan * 0.30, $remainingLoan);
            }
        }

        $pendingIncentives = DB::table('incentives')
            ->where('emp_id', $employee->member_id)
            ->whereIn('incentive_status', ['pending', 'active'])
            ->whereBetween('created_at', [$startDate->format('Y-m-d 00:00:00'), $endDate->format('Y-m-d 23:59:59')])
            ->sum('left');

        // 🔥 FIXED TIERED SITE VISIT LOGIC 🔥
        $activeVisits = SiteVisit::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->whereBetween('visit_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->orderBy('visit_date', 'asc') 
            ->get();

        $totalVisitCount = $activeVisits->count();
        $siteVisitAmount = 0;

        if ($totalVisitCount > 0) {
            $visitNumber = 1;
            foreach ($activeVisits as $visit) {
                $setting = SiteVisitSetting::where('min_visits', '<=', $visitNumber)
                    ->where(function ($q) use ($visitNumber) {
                        $q->whereNull('max_visits')->orWhere('max_visits', '>=', $visitNumber);
                    })
                    ->where('start_date', '<=', $visit->visit_date)
                    ->orderBy('start_date', 'desc')
                    ->first();

                if ($setting) {
                    $siteVisitAmount += $setting->amount;
                }
                $visitNumber++; 
            }
        }

        return [
            'base_salary'      => round($averageMonthlySalary),
            'per_day_salary'   => round($averageMonthlySalary / 30),
            'latest_per_day'   => round($latestSalary / 30),
            'attendance'       => [
                'present'     => $stats['P'],
                'absent'      => $stats['A'],
                'half_day'    => $stats['HD'],
                'late_punch'  => $stats['LT'],
                'leaves'      => $stats['L'],
                'cl'          => $stats['CL'],
                'paid_leaves' => $stats['PL'],
                'short_leaves'=> $stats['SL'],
                'week_offs'   => $stats['WO'],
                'holidays'    => $stats['HO'],
                'extra_days'  => $stats['ED'],
                'on_duty'     => $stats['OD'],
                'payable_days'=> $payableDays
            ],
            'actual_salary'    => round($actualSalary),
            'total_fine'       => round($totalFineAmount),
            'total_ta'         => round($totalTA),
            'active_loan'      => $activeLoan ? ['id' => $activeLoan->id, 'remaining_amount' => round($remainingLoan), 'default_cut' => round($defaultLoanDeduction)] : null,
            'total_pending_incentive' => round($pendingIncentives),
            'site_visit_amount'=> round($siteVisitAmount),
            'site_visit_count' => $totalVisitCount
        ];
    }

    // ==============================================================
    // 2. WIZARD: SINGLE EMPLOYEE DATA PREVIEW
    // ==============================================================
    public function calculateData(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:adm_regist,id',
            'month'       => 'required|date_format:Y-m'
        ]);
        $employee = Employee::find($request->employee_id);
        
        return response()->json([
            'status' => 'success',
            'data' => $this->getSalaryCalculations($employee, $request->month)
        ]);
    }

   // ==============================================================
    // 3. BATCH PREVIEW (AUTO-CALCULATE BRANCH)
    // ==============================================================
    public function previewBranchSalaries(Request $request)
    {
        $request->validate([
            'company_id' => 'required',
            'month'      => 'required|date_format:Y-m'
        ]);

        $month = $request->month;
        
        $query = Employee::where('company_id', $request->company_id);

        // 1. Branch Handle (Including 'HO' logic)
        if (!empty($request->branch_id)) {
            if ($request->branch_id === 'HO' || $request->branch_id === 'null') {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $request->branch_id);
            }
        }

        // 2. Extra Filters Handle
        if (!empty($request->department_id)) {
            $query->where('department_id', $request->department_id);
        }
        if (!empty($request->designation_id)) {
            $query->where('designation_id', $request->designation_id);
        }
        if (!empty($request->employee_id)) {
            $query->where('id', $request->employee_id);
        }

        // Date range pehle nikal lo taaki query me use kar sakein
        $startDate = Carbon::parse($month . '-01')->startOfMonth()->format('Y-m-d');
        $endDate = Carbon::parse($month . '-01')->endOfMonth()->format('Y-m-d');

        // 3. Smart Employee Fetch (Active + Inactive but worked this month)
        $employees = $query->where(function ($q) use ($startDate, $endDate, $month) {
            // Case 1: Employee abhi current me Active hai
            $q->whereIn('emp_status', ['active', 'Active', 'ACTIVE'])
              
              // Case 2: Employee Inactive hai, par us mahine uski Attendances me entry hai
              ->orWhereExists(function ($sub) use ($startDate, $endDate) {
                  $sub->select(DB::raw(1))
                      ->from('attendances')
                      ->whereColumn('attendances.user_id', 'adm_regist.member_id')
                      ->whereBetween('attendances.date', [$startDate, $endDate]);
              })
              
              // Case 3: Employee Inactive hai, par us mahine ki salary pehle se (Draft/Pending) me save hai
              ->orWhereExists(function ($sub2) use ($month) {
                  $sub2->select(DB::raw(1))
                       ->from('salaries')
                       ->whereColumn('salaries.employee_id', 'adm_regist.id')
                       ->where('salaries.salary_month', $month);
              });
        })->get();

        $previewData = [];
        $startDate = Carbon::parse($month . '-01')->startOfMonth()->format('Y-m-d');
        $endDate = Carbon::parse($month . '-01')->endOfMonth()->format('Y-m-d');

        foreach ($employees as $emp) {
            $existing = Salary::where('employee_id', $emp->id)->where('salary_month', $month)->first();
            $activeLoan = EmployeeLoan::where('employee_id', $emp->member_id)->where('status', 'active')->latest('id')->first();
            $loanBal = $activeLoan ? $activeLoan->remaining_amount : 0;

            // 🔥 NAYA: Site Visit Count for that Month
            $svCount = SiteVisit::where('employee_id', $emp->id)
                ->where('status', 'active')
                ->whereBetween('visit_date', [$startDate, $endDate])
                ->count();

            if ($existing) {

            // 🔥 NAYA FIX: Check if Salary already exists in DB for this month 🔥
            $existingRecord = \App\Models\Salary::where('employee_id',$emp->id)
                                                ->where('salary_month', $month)
                                                ->first();
            
            $finalStatus = $existingRecord ? $existingRecord->status : 'draft';
            $isSaved = $existingRecord ? true : false;
            $dbId = $existingRecord ? $existingRecord->id : null;


                // $previewData[] = [
                //     'is_saved'       => true,
                //     'db_id'          => $existing->id,
                //     'employee_id'    => $emp->id,
                //     'emp_code'       => $emp->member_id,
                //     'name'           => $emp->full_name,
                //     'base_salary'    => $existing->base_salary,
                //     'actual_salary'  => $existing->actual_salary,
                //     'present'        => $existing->present_days,
                //     'payable_days'   => $existing->total_payable_days ?? 0, // 🔥 NAYA ADD KIYA
                //     'absent'         => $existing->absent_days,
                  
                //     'hd'             => $existing->half_days,
                //     'l'              => $existing->paid_leaves,
                //     'cl'             => $existing->cl,
                //     'sl'             => $existing->short_leaves,
                //     'wo'             => $existing->week_offs,
                //     'h'              => $existing->holidays,
                //     'ed'             => $existing->extra_days,
                //     'sv_amount'      => $existing->site_visit_amount ?? 0,
                //     'sv_count'       => $svCount, // 🔥 FIX: Yahan SV Count Bheja
                //     'incentive'      => $existing->incentive_added,
                //     'fine'           => $existing->fine_deduction,
                //     'loan_cut'       => $existing->loan_deduction,
                //     'loan_bal'       => $loanBal, // 🔥 FIX: Yahan add kar diya
                //     'ta'             => $existing->travel_allowance_added,
                //     'payable'        => $existing->net_payable_salary,
                //     'status'         => $existing->status,
                // ];
            } else {
                $calc = $this->getSalaryCalculations($emp, $month); 
                $defaultLoanCut = $calc['active_loan'] ? $calc['active_loan']['default_cut'] : 0;
                $netPayable = ($calc['actual_salary'] + ($calc['site_visit_amount'] ?? 0) + ($calc['total_ta'] ?? 0)) - $defaultLoanCut - $calc['total_fine'];
                if ($netPayable < 0) $netPayable = 0;

                $previewData[] = [
                    'is_saved'       => false,
                    'db_id'          => null,
                    'employee_id'    => $emp->id,
                    'emp_code'       => $emp->member_id,
                    'name'           => $emp->full_name,
                    'base_salary'    => $calc['base_salary'],
                    'actual_salary'  => $calc['actual_salary'],
                    'present'        => $calc['attendance']['present'],
                    'payable_days'   => $calc['attendance']['payable_days'], // 🔥 NAYA ADD KIYA
                    'absent'         => $calc['attendance']['absent'],
                    'hd'             => $calc['attendance']['half_day'],
                    'l'              => $calc['attendance']['leaves'],
                    'cl'             => $calc['attendance']['cl'],
                    'sl'             => $calc['attendance']['short_leaves'],
                    'wo'             => $calc['attendance']['week_offs'],
                    'h'              => $calc['attendance']['holidays'],
                    'ed'             => $calc['attendance']['extra_days'],
                    'od'             => $calc['attendance']['on_duty'] ?? 0,
                    'sv_amount'      => $calc['site_visit_amount'] ?? 0,
                    'sv_count'       => $calc['site_visit_count'] ?? 0, // 🔥 FIX: Wizard Wala Count
                    'incentive'      => 0,
                    'fine'           => $calc['total_fine'],
                    'loan_cut'       => $defaultLoanCut,
                    'loan_bal'       => $loanBal, // 🔥 Yahan pehle se tha
                    'ta'             => $calc['total_ta'] ?? 0,
                    'payable'        => $netPayable,
                    'status'         => 'draft',
                ];
            }
        }

        return response()->json(['status' => 'success', 'data' => $previewData]);
    }

   
   // ==============================================================
    // 4. BULK SAVE & FINALIZE API
    // ==============================================================
    public function bulkStore(Request $request)
    {
        $request->validate([
            'action'     => 'required|in:save,finalize',
            'salaries'   => 'required|array',
            'month'      => 'required|date_format:Y-m',
            'company_id' => 'required' // Frontend se ab explicitly aa raha hai
        ]);

        $status = $request->action === 'finalize' ? 'active' : 'pending';
        $month = $request->month;
        $user = auth()->user();
        
        DB::beginTransaction();
        try {
            foreach ($request->salaries as $sal) {
                // Agar status pehle se active (finalized) hai toh use chhedna nahi hai
                if (isset($sal['status']) && $sal['status'] === 'active') {
                    continue;
                }

                $employee = Employee::find($sal['employee_id']);
                if (!$employee) continue;

                // Total Payable Days calculate karna wapas (Draft data se)
                $dedDays = $sal['absent'] + $sal['l'] + ($sal['hd'] * 0.5) + ($sal['sl'] * 0.5);
                $regDays = 30 - $dedDays; if ($regDays < 0) $regDays = 0;
                $payableDays = $regDays + $sal['ed'];

                $salaryRecord = Salary::updateOrCreate(
                    [
                        'employee_id'  => $employee->id, 
                        'salary_month' => $month
                    ],
                    [
                        'company_id'             => $employee->company_id,
                        'branch_id'              => $employee->branch_id,
                        'department_id'          => $employee->department_id,
                        'designation_id'         => $employee->designation_id,
                        
                        'base_salary'            => $sal['base_salary'],
                        'per_day_salary'         => round($sal['base_salary'] / 30),
                        
                        'present_days'           => $sal['present'],
                        'absent_days'            => $sal['absent'],
                        'half_days'              => $sal['hd'],
                        'paid_leaves'            => $sal['l'],
                        'cl'                     => $sal['cl'],
                        'short_leaves'           => $sal['sl'],
                        'week_offs'              => $sal['wo'],
                        'holidays'               => $sal['h'],
                        'extra_days'             => $sal['ed'],
                        'total_payable_days'     => $payableDays,
                        
                        'actual_salary'          => $sal['actual_salary'],
                        'travel_allowance_added' => $sal['ta'],
                        'incentive_added'        => $sal['incentive'], 
                        'site_visit_amount'      => $sal['sv_amount'], 
                        'fine_deduction'         => $sal['fine'],
                        'loan_deduction'         => $sal['loan_cut'],
                        'net_payable_salary'     => $sal['payable'],
                        
                        'left_amount'            => $sal['payable'],
                        'status'                 => $status,
                        'created_by'             => $user ? $user->id : null,
                        'approved_by'            => ($status === 'active') ? ($user ? $user->id : null) : null,
                    ]
                );

                // 🔥 DEDUCTIONS LOGIC (SIRF JAB FINALIZE HO RAHA HO) 🔥
                if ($status === 'active') {
                    // 1. Loan Repayment
                    if ($sal['loan_cut'] > 0) {
                        $activeLoan = EmployeeLoan::where('employee_id', $employee->member_id)->where('status', 'active')->orderBy('id', 'asc')->first();
                        if ($activeLoan) {
                            $existsRepayment = EmployeeLoanRepayment::where('salary_id', $salaryRecord->id)->first();
                            if (!$existsRepayment) {
                                EmployeeLoanRepayment::create([
                                    'employee_loan_id' => $activeLoan->id,
                                    'salary_id'        => $salaryRecord->id,
                                    'salary_month'     => $month,
                                    'deduction_date'   => now()->format('Y-m-d'),
                                    'amount_deducted'  => $sal['loan_cut'],
                                ]);
                                $activeLoan->paid_amount += $sal['loan_cut'];
                                $activeLoan->remaining_amount -= $sal['loan_cut'];
                                if ($activeLoan->remaining_amount <= 0) { $activeLoan->status = 'settled'; }
                                $activeLoan->save();
                            }
                        }
                    }

                    // 2. Incentive Deduction (FIFO)
                    $amountToDistribute = $sal['incentive'] ?? 0;
                    if ($amountToDistribute > 0) {
                        $startDate = Carbon::parse($month . '-01')->startOfMonth()->format('Y-m-d 00:00:00');
                        $endDate = Carbon::parse($month . '-01')->endOfMonth()->format('Y-m-d 23:59:59');

                        $incentives = DB::table('incentives')
                            ->where('emp_id', $employee->member_id)
                            ->whereIn('incentive_status', ['pending', 'active'])
                            ->whereBetween('created_at', [$startDate, $endDate])
                            ->orderBy('id', 'asc')
                            ->get();

                        foreach ($incentives as $inc) {
                            if ($amountToDistribute <= 0) break;
                            $payableForThisRow = min($inc->left, $amountToDistribute);
                            
                            $newPaid = $inc->paid + $payableForThisRow;
                            $newTotalPaid = $inc->total_paid + $payableForThisRow;
                            $newLeft = $inc->left - $payableForThisRow;
                            $newTotalLeft = $inc->total_left - $payableForThisRow;
                            $newStatus = $newLeft <= 0 ? 'calculated' : 'active';

                            DB::table('incentives')->where('id', $inc->id)->update([
                                'paid' => $newPaid, 'total_paid' => $newTotalPaid,
                                'left' => $newLeft, 'total_left' => $newTotalLeft,
                                'incentive_status' => $newStatus, 'updated_at' => now()
                            ]);
                            $amountToDistribute -= $payableForThisRow;
                        }
                    }
                }
            }
            DB::commit();

            // 🔥 STEP 5 LOGIC: FINALIZE HONE PAR PDF BANAYEIN AUR 9 PM EMAIL SCHEDULE KAREIN 🔥
            if ($status === 'active') {
                
                // 🔥 NAYA FIX: Direct request se ID lena aur Company/Branch load karna
                $companyId = $request->company_id;
                $branchId = $request->branch_id;

                $finalSalariesQuery = Salary::with(['employee', 'company', 'branch'])
                                            ->where('salary_month', $month)
                                            ->where('company_id', $companyId);
                                            
                if (!empty($branchId) && $branchId !== 'HO' && $branchId !== 'null') {
                    $finalSalariesQuery->where('branch_id', $branchId);
                } else {
                    $finalSalariesQuery->whereNull('branch_id');
                }
                
                $finalSalaries = $finalSalariesQuery->get();

                // 🔥 NAYA FIX: View ke liye $isPending set karna
                $isPending = false; 

                // PDF Generate karo
                $pdf = \PDF::loadView('admin.salaries.pdf_register_pure', compact('finalSalaries', 'month', 'isPending'))
                           ->setPaper('a4', 'landscape');
                
                $fileName = 'Salary_Register_' . $month . '_' . time() . '.pdf';
            
                $pdfDirectory = public_path('pdfs');
                if (!file_exists($pdfDirectory)) {
                    mkdir($pdfDirectory, 0777, true);
                }
                
                file_put_contents($pdfDirectory . '/' . $fileName, $pdf->output());

                $sendAt = Carbon::today()->setTime(21, 0, 0);
                if (now()->gt($sendAt)) { 
                    $sendAt->addDay(); 
                }

                Mail::to('ved526543@gmail.com')->later($sendAt, new SalaryFinalizedMail($fileName, $month));

                return response()->json([
                    'status' => 'success', 
                    'message' => 'Salaries Finalized! PDF Generated & Email Scheduled for 9:00 PM.'
                ]);
            }

            return response()->json(['status' => 'success', 'message' => 'Salaries Saved as Pending Successfully!']);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==============================================================
    // 4. STORE FINALIZED SALARY (SINGLE WIZARD - REMAINS UNCHANGED FOR NOW)
    // ==============================================================
    public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $isGodMode = false;
        if ($context && isset($context->is_god) && $context->is_god) { $isGodMode = true; }
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        if ($user && in_array(strtolower($user->email ?? ''), $developerEmails)) { $isGodMode = true; }

        $userPerms = [];
        if ($user && method_exists($user, 'getAllPermissions')) {
            try { $userPerms = $user->getAllPermissions()->pluck('name')->toArray(); } catch (\Exception $e) { }
        } elseif ($context && isset($context->permissions) && is_array($context->permissions)) {
            $userPerms = $context->permissions;
        }

        $hasDirect = $isGodMode || in_array('emp_salary_add_direct', $userPerms) || in_array('emp_salary_add', $userPerms);
        $hasRequest = in_array('emp_salary_add_request', $userPerms);

        if (!$hasDirect && !$hasRequest) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Required permissions missing.'], 403);
        }

        $request->validate([
            'employee_id'            => 'required|exists:adm_regist,id',
            'salary_month'           => 'required|date_format:Y-m',
            'base_salary'            => 'required|numeric',
            'actual_salary'          => 'required|numeric',
            'fine_deduction'         => 'required|numeric',
            'loan_deduction'         => 'required|numeric',
            'travel_allowance_added' => 'required|numeric',
            'net_payable_salary'     => 'required|numeric',
            'incentive_added'        => 'nullable|numeric', 
            'site_visit_amount'      => 'nullable|numeric', 
        ]);

      DB::beginTransaction();
        try {
            $employee = Employee::find($request->employee_id);
            $salaryStatus = ($isGodMode || $hasDirect) ? 'active' : 'pending';

            $exists = Salary::where('employee_id', $employee->id)->where('salary_month', $request->salary_month)->first();

            if ($exists) {
                return response()->json(['status' => 'error', 'message' => 'Salary for this month already exists!'], 400);
            }

           $salary = Salary::create([
                'company_id'             => $employee->company_id,
                'branch_id'              => $employee->branch_id,
                'department_id'          => $employee->department_id,
                'designation_id'         => $employee->designation_id,
                'employee_id'            => $employee->id,
                'salary_month'           => $request->salary_month,
                
                'base_salary'            => round($request->base_salary),
                'per_day_salary'         => round($request->per_day_salary ?? ($request->base_salary / 30)),
                
                'present_days'           => $request->present_days ?? 0,
                'absent_days'            => $request->absent_days ?? 0,
                'half_days'              => $request->half_days ?? 0,
                'paid_leaves'            => $request->paid_leaves ?? 0,
                'cl'                     => $request->cl ?? 0,
                'short_leaves'           => $request->short_leaves ?? 0,
                'week_offs'              => $request->week_offs ?? 0,
                'holidays'               => $request->holidays ?? 0,
                'extra_days'             => $request->extra_days ?? 0,
                'total_payable_days'     => $request->total_payable_days ?? 0,
                
                'actual_salary'          => round($request->actual_salary),
                'travel_allowance_added' => round($request->travel_allowance_added ?? 0),
                'incentive_added'        => round($request->incentive_added ?? 0), 
                'site_visit_amount'      => round($request->site_visit_amount ?? 0), 
                'fine_deduction'         => round($request->fine_deduction ?? 0),
                'loan_deduction'         => round($request->loan_deduction ?? 0),
                'net_payable_salary'     => round($request->net_payable_salary),
                
                'paid_amount'            => 0,
                'left_amount'            => round($request->net_payable_salary),
                'salary_payment_type'    => 'none',
                'dv_no'                  => null,
                
                'status'                 => $salaryStatus,
                'created_by'             => $user ? $user->id : null,
                'reward_days'            => $request->reward_days ?? 0,
                'remarks'                => $request->remarks,
                'approved_by'            => ($isGodMode || $hasDirect) && $user ? $user->id : null,
            ]);

            if ($request->loan_deduction > 0 && $request->active_loan_id) {
                $loan = EmployeeLoan::find($request->active_loan_id);
                if ($loan && $loan->status === 'active') {
                    EmployeeLoanRepayment::create([
                        'employee_loan_id' => $loan->id,
                        'salary_id'        => $salary->id,
                        'salary_month'     => $salary->salary_month,
                        'deduction_date'   => now()->format('Y-m-d'),
                        'amount_deducted'  => $request->loan_deduction,
                    ]);

                    $loan->paid_amount += $request->loan_deduction;
                    $loan->remaining_amount -= $request->loan_deduction;
                    if ($loan->remaining_amount <= 0) { $loan->status = 'settled'; }
                    $loan->save();
                }
            }

            $amountToDistribute = $request->incentive_added ?? 0;
            
            if ($amountToDistribute > 0) {
                $startDate = Carbon::parse($request->salary_month . '-01')->startOfMonth()->format('Y-m-d 00:00:00');
                $endDate = Carbon::parse($request->salary_month . '-01')->endOfMonth()->format('Y-m-d 23:59:59');

                $incentives = DB::table('incentives')
                    ->where('emp_id', $employee->member_id)
                    ->whereIn('incentive_status', ['pending', 'active'])
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->orderBy('id', 'asc')
                    ->get();

                foreach ($incentives as $inc) {
                    if ($amountToDistribute <= 0) break;
                    
                    $payableForThisRow = min($inc->left, $amountToDistribute);
                    
                    $newPaid = $inc->paid + $payableForThisRow;
                    $newTotalPaid = $inc->total_paid + $payableForThisRow;
                    $newLeft = $inc->left - $payableForThisRow;
                    $newTotalLeft = $inc->total_left - $payableForThisRow;
                    
                    $newStatus = $newLeft <= 0 ? 'calculated' : 'active';

                    DB::table('incentives')->where('id', $inc->id)->update([
                        'paid' => $newPaid,
                        'total_paid' => $newTotalPaid,
                        'left' => $newLeft,
                        'total_left' => $newTotalLeft,
                        'incentive_status' => $newStatus,
                        'updated_at' => now()
                    ]);
                    $amountToDistribute -= $payableForThisRow;
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Salary Finalized and Saved Successfully!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ==============================================================
    // 5. FETCH DATA FOR DATATABLE
    // ==============================================================
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = Salary::with(['employee', 'department', 'designation']);

        // 🔥 NAYA FIX: Datatable se 'draft' aur 'checked' hide karne ke liye 🔥
        $query->whereNotIn('status', ['draft', 'checked']);

        // Role based restriction
        if (!$context->is_god) {
            $query->where('company_id', $context->company_id);
            if ($context->is_employee && $context->branch_id) {
                $query->where('branch_id', $context->branch_id);
            }
        }

        // 🌟 FIX 1: 'HO' logic applied perfectly for ALL roles 🌟
        if ($request->filled('branch_id')) {
            if ($request->branch_id === 'HO' || $request->branch_id === 'null') {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $request->branch_id);
            }
        }

        // Apply other dropdown filters
        if ($request->filled('company_id')) $query->where('company_id', $request->company_id);
        if ($request->filled('department_id')) $query->where('department_id', $request->department_id);
        if ($request->filled('month')) $query->where('salary_month', $request->month);
        if ($request->filled('employee_id')) $query->where('employee_id', $request->employee_id);

        $totalFiltered = $query->count();
        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        $salaries = $query->orderBy('id', 'desc')->get();

        $data = $salaries->map(function ($s) {
            
            // 🌟 FIX 2: Pending records ke liye direct Active Loan table se balance 🌟
            $loanBal = 0;
            if ($s->status === 'active' && $s->loan_deduction > 0) {
                $rep = EmployeeLoanRepayment::where('salary_id', $s->id)->first();
                if ($rep) {
                    $l = EmployeeLoan::find($rep->employee_loan_id);
                    if ($l) { $loanBal = $l->remaining_amount; }
                }
            } else {
                // Pending me current active loan uthayega
                $l = EmployeeLoan::where('employee_id', $s->employee->member_id)->where('status', 'active')->latest('id')->first();
                if ($l) { $loanBal = $l->remaining_amount; }
            }

            return [
                'id'          => $s->id,
                'employee_id' => $s->employee_id,               // 🔥 NAYA ADD KIYA
                'month_raw'   => $s->salary_month,
                'emp_code'    => $s->employee->member_id ?? '-',
                'name'        => $s->employee->full_name ?? '-',
                'month'       => Carbon::parse($s->salary_month)->format('M Y'),
                'present'     => $s->present_days,
                'payable_days'=> $s->total_payable_days ?? 0,
                'absent'      => $s->absent_days,
                'hd'          => $s->half_days, // ALREADY THA
                'l'           => $s->paid_leaves, // ALREADY THA
                'sl'          => $s->short_leaves, // ALREADY THA
                'wo'          => $s->week_offs,
                'h'           => $s->holidays,
                'ed'          => $s->extra_days,
                'actual'      => $s->actual_salary,
                'fine'        => $s->fine_deduction,
                'loan'        => $s->loan_deduction,
                'loan_bal'    => $loanBal, 
                'ta'          => $s->travel_allowance_added,
                'sv_amount'   => $s->site_visit_amount ?? 0, 
                'payable'     => $s->net_payable_salary,
                'status'      => $s->status,
            ];
        });

        return response()->json([ "draw" => intval($request->input('draw')), "recordsTotal" => Salary::count(), "recordsFiltered" => $totalFiltered, "data" => $data ]);
    }

  // ==============================================================
    // 6. PRINT REGISTER / EXPORT LOGIC
    // ==============================================================
    public function printRegister(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($accessToken) { auth()->login($accessToken->tokenable); }
        }

        $context = $this->getGlobalContext();
        $user = auth()->user();

        if (!$user) { abort(401, 'Unauthorized Access! Token missing or invalid.'); }

        $isGodMode = ($context && $context->is_god) || in_array(strtolower($user->email ?? ''), ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in']);

        $query = Salary::with(['employee', 'department', 'designation']);

        // 🔥 NAYA FIX: Print aur Excel Export se bhi 'draft' aur 'checked' hide karne ke liye 🔥
        $query->whereNotIn('status', ['draft', 'checked']);

        // 🔥 PRINT QUERY FIX: Priority given to Request Parameters 🔥
        $filterCompany = $request->filled('company_id') ? $request->company_id : ($context->company_id ?? null);
        if ($filterCompany) { $query->where('company_id', $filterCompany); }

        if ($request->filled('branch_id')) {
            if ($request->branch_id === 'HO' || $request->branch_id === 'null') {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $request->branch_id);
            }
        } elseif (!$isGodMode && $context->is_employee && $context->branch_id) {
            $query->where('branch_id', $context->branch_id);
        }

        if ($request->filled('department_id')) $query->where('department_id', $request->department_id);
        if ($request->filled('employee_id')) $query->where('employee_id', $request->employee_id);
        if ($request->filled('month')) $query->where('salary_month', $request->month);

        $salaries = $query->orderBy('id', 'desc')->get();

        // Check if fully Finalized
        $isFinalized = $salaries->count() > 0 && $salaries->whereIn('status', ['pending', 'draft', 'PENDING'])->count() === 0;
        $isPending = !$isFinalized;

        // Export to Excel Logic
        if ($request->export === 'excel') {
            $monthName = $request->filled('month') ? date('F_Y', strtotime($request->month . '-01')) : 'All_Months';
            $fileName = "Salary_Register_" . $monthName . ".csv";

            $headers = [
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$fileName",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ];

            $columns = ['S.N.', 'EMP Code', 'Name', 'P', 'A', 'HD', 'L', 'CL', 'SL', 'WO', 'H', 'ED', 'Base Salary', 'Actual Salary', 'Incentive', 'S.V.', 'Fine', 'L.Cut', 'L.Bal', 'TA', 'Net Payable'];

            $callback = function () use ($salaries, $columns) {
                $file = fopen('php://output', 'w');
                fputcsv($file, $columns);
                foreach ($salaries as $key => $sal) {
                    
                    $loanBal = 0;
                    if ($sal->status === 'active' && $sal->loan_deduction > 0) {
                        $rep = EmployeeLoanRepayment::where('salary_id', $sal->id)->first();
                        if ($rep) { $l = EmployeeLoan::find($rep->employee_loan_id); if ($l) { $loanBal = $l->remaining_amount; } }
                    } else {
                        $l = EmployeeLoan::where('employee_id', $sal->employee->member_id)->latest('id')->first();
                        if ($l) { $loanBal = $l->remaining_amount; }
                    }

                    fputcsv($file, [
                        $key + 1, $sal->employee->member_id ?? '-', $sal->employee->full_name ?? '-',
                        $sal->present_days, $sal->absent_days, $sal->half_days, $sal->paid_leaves, $sal->cl, $sal->short_leaves, $sal->week_offs, $sal->holidays, $sal->extra_days,
                        $sal->base_salary, $sal->actual_salary, $sal->incentive_added, ($sal->site_visit_amount ?? 0), $sal->fine_deduction, $sal->loan_deduction, $loanBal, $sal->travel_allowance_added, $sal->net_payable_salary
                    ]);
                }
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

      $company = \App\Models\Company::find($filterCompany ?? 1);
        $branchId = ($request->filled('branch_id') && $request->branch_id !== 'HO' && $request->branch_id !== 'null') ? $request->branch_id : ($context->branch_id ?? null);
        $branch = $branchId ? \App\Models\Branch::find($branchId) : null;

        $preparedBy = ($user->full_name ?? $user->name) . " (" . ($user->member_id ?? $user->id) . ")";
        $checkedBy = ($isGodMode || strtolower($user->email ?? '') === 'admin@jankivilla.com') ? "HR Management" : "Accountant";

        $ceo = DB::table('super_admins')->where('status', 'active')->first();
        $authorizedSignatory = $ceo ? $ceo->full_name . " (" . $ceo->ceo_id . ")" : "Authorized Signatory";

        return view('admin.salaries.print', compact('salaries', 'company', 'branch', 'preparedBy', 'checkedBy', 'authorizedSignatory', 'request', 'isFinalized', 'isPending'));
    }
    // ==============================================================
    // 7. DELETE & BULK DELETE ACTIONS
    // ==============================================================
    public function destroy($id)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $isGodMode = ($context && $context->is_god) || ($user && in_array(strtolower($user->email ?? ''), ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in']));
        $userPerms = [];
        if ($user && method_exists($user, 'getAllPermissions')) {
            try { $userPerms = $user->getAllPermissions()->pluck('name')->toArray(); } catch (\Exception $e) {}
        }

        if (!$isGodMode && !in_array('emp_salary_delete', $userPerms)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to delete salary!'], 403);
        }

        $salary = Salary::findOrFail($id);

        if ($salary->loan_deduction > 0) {
            $repayment = EmployeeLoanRepayment::where('salary_id', $salary->id)->first();
            if ($repayment) {
                $loan = EmployeeLoan::find($repayment->employee_loan_id);
                if ($loan) {
                    $loan->paid_amount -= $repayment->amount_deducted;
                    $loan->remaining_amount += $repayment->amount_deducted;
                    $loan->status = 'active'; 
                    $loan->save();
                }
            }
        }

        $salary->delete();
        return response()->json(['status' => 'success', 'message' => 'Salary deleted and loan deductions reverted!']);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate(['ids' => 'required|array']);
        foreach ($request->ids as $id) {
            $this->destroy($id);
        }
        return response()->json(['status' => 'success', 'message' => 'Selected salaries deleted successfully!']);
    }

    // ==============================================================
    // 8. INDIVIDUAL SALARY SLIP PRINT
    // ==============================================================
    public function printSlip($id)
    {
        $salary = Salary::with(['employee', 'department', 'designation', 'company'])->findOrFail($id);
        
        $gross = $salary->actual_salary;
        
        $breakup = [
            'basic_pay' => $gross * 0.40,
            'hra'       => $gross * 0.08,
            'da'        => $gross * 0.08,
            'medical'   => $gross * 0.08,
            'other_allow' => $gross * 0.36,
            'ta'        => $salary->travel_allowance_added,
            'site_visit'=> $salary->site_visit_amount ?? 0, 
            'gross_earn'=> $gross + $salary->travel_allowance_added + ($salary->site_visit_amount ?? 0), 
            
            'pf'  => 0, 'esi' => 0, 'other_deduc' => $salary->fine_deduction,
            'advance' => $salary->loan_deduction,
            'gross_deduc' => $salary->fine_deduction + $salary->loan_deduction,
        ];

        $loans = EmployeeLoan::where('employee_id', $salary->employee->member_id)->with('repayments')->get();

        return view('admin.salaries.salary_slip', compact('salary', 'breakup', 'loans'));
    }

   
   // ==============================================================
    // NAYA: FETCH SINGLE SAVED SALARY FOR EDITING
    // ==============================================================
    public function showSavedSalary($id)
    {
        // 🔥 FIX: Removed undefined 'employee.activeLoan' relationship 🔥
        $salary = Salary::with(['employee'])->findOrFail($id);
        
        $activeLoan = EmployeeLoan::where('employee_id', $salary->employee->member_id)->latest('id')->first();
        $loanBal = $activeLoan ? $activeLoan->remaining_amount : 0;

        // 🔥 NAYA: Exact Count Fetching
        $startDate = Carbon::parse($salary->salary_month . '-01')->startOfMonth()->format('Y-m-d');
        $endDate = Carbon::parse($salary->salary_month . '-01')->endOfMonth()->format('Y-m-d');
        $svCount = SiteVisit::where('employee_id', $salary->employee_id)
                ->where('status', 'active')
                ->whereBetween('visit_date', [$startDate, $endDate])
                ->count();

        return response()->json([
            'status' => 'success',
            'data' => [
                'db_id'          => $salary->id,
                'employee_id'    => $salary->employee_id,
                'emp_code'       => $salary->employee->member_id,
                'name'           => $salary->employee->full_name,
                'base_salary'    => $salary->base_salary,
                'actual_salary'  => $salary->actual_salary,
                'present'        => $salary->present_days,
                'payable_days'   => $salary->total_payable_days ?? 0, // 🔥 NAYA ADD KIYA
                'absent'         => $salary->absent_days,
                'hd'             => $salary->half_days,
                'l'              => $salary->paid_leaves,
                'cl'             => $salary->cl,
                'sl'             => $salary->short_leaves,
                'wo'             => $salary->week_offs,
                'h'              => $salary->holidays,
                'ed'             => $salary->extra_days,
                'sv_amount'      => $salary->site_visit_amount ?? 0,
                'sv_count'       => $svCount, // 🔥 FIX
                'incentive'      => $salary->incentive_added,
                'fine'           => $salary->fine_deduction,
                'loan_cut'       => $salary->loan_deduction,
                'loan_bal'       => $loanBal,
                'ta'             => $salary->travel_allowance_added,
                'payable'        => $salary->net_payable_salary,
                'status'         => $salary->status,
                'month'          => Carbon::parse($salary->salary_month)->format('Y-m'),
            ]
        ]);
    }

    // ==============================================================
    // 🌟 NAYA: UPDATE SAVED SALARY (DB RECORD EDIT)
    // ==============================================================
    public function updateSavedSalary(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $salary = Salary::findOrFail($id);
            
            // Agar Salary Active hai, toh purana loan deduction reverse karna padega 
            // warna employee ka loan balance galat ho jayega
            if ($salary->status === 'active' && $salary->loan_deduction > 0) {
                $repayment = EmployeeLoanRepayment::where('salary_id', $salary->id)->first();
                if ($repayment) {
                    $loan = EmployeeLoan::find($repayment->employee_loan_id);
                    if ($loan) {
                        $loan->paid_amount -= $repayment->amount_deducted;
                        $loan->remaining_amount += $repayment->amount_deducted;
                        $loan->status = 'active';
                        $loan->save();
                        $repayment->delete();
                    }
                }
            }

            // Update record
            $salary->update([
                'actual_salary'      => $request->actual_salary,
                'fine_deduction'     => $request->fine_deduction,
                'loan_deduction'     => $request->loan_deduction,
                'incentive_added'    => $request->incentive_added,
                'net_payable_salary' => $request->net_payable_salary,
                'left_amount'        => $request->net_payable_salary,
            ]);

            // Agar Salary Active hai, toh naya loan cut wapas EMI me daalo
            if ($salary->status === 'active' && $request->loan_deduction > 0) {
                $activeLoan = EmployeeLoan::where('employee_id', $salary->employee->member_id)->where('status', 'active')->orderBy('id', 'asc')->first();
                if ($activeLoan) {
                    EmployeeLoanRepayment::create([
                        'employee_loan_id' => $activeLoan->id,
                        'salary_id'        => $salary->id,
                        'salary_month'     => $salary->salary_month,
                        'deduction_date'   => now()->format('Y-m-d'),
                        'amount_deducted'  => $request->loan_deduction,
                    ]);
                    $activeLoan->paid_amount += $request->loan_deduction;
                    $activeLoan->remaining_amount -= $request->loan_deduction;
                    if ($activeLoan->remaining_amount <= 0) { $activeLoan->status = 'settled'; }
                    $activeLoan->save();
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Salary Updated Successfully!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

   // ==============================================================
    // NAYA: TOGGLE STATUS (CHECKED <-> PENDING/DRAFT)
    // ==============================================================
    public function toggleCheckedStatus(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        if (!$context) { return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 401); }

        try {
            $salary = Salary::findOrFail($id);
            
            // Allow toggling only if it's not finalized
            if ($salary->status === 'active') {
                return response()->json(['status' => 'error', 'message' => 'Finalized salaries cannot be modified.'], 400);
            }

            // Toggle logic
            $newStatus = ($salary->status === 'checked') ? 'pending' : 'checked';
            $salary->update(['status' => $newStatus]);
            
            return response()->json([
                'status' => 'success', 
                'message' => "Salary marked as " . strtoupper($newStatus) . "!",
                'new_status' => $newStatus
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
   // ==============================================================
    // STEP 1: FETCH ATTENDANCE DATES DETAIL FOR MODAL (WITH TIME & SL FIX)
    // ==============================================================
    public function getAttendanceDatesDetail(Request $request)
    {
                $request->validate([
                    'employee_id' => 'required|exists:adm_regist,id',
                    'month'       => 'required|date_format:Y-m'
                ]);

                $employee = Employee::find($request->employee_id);
                $monthStr = $request->month;

                $startDate = Carbon::parse($monthStr . '-01')->startOfMonth();
                $endDate = Carbon::parse($monthStr . '-01')->endOfMonth();
                $todayStr = Carbon::today()->format('Y-m-d');

                // Master Data Fetching
                $timeWindows = \App\Models\AttendanceTimeWindow::where('status', 'active')->get();
                $empWindow = $timeWindows->where('company_id', $employee->company_id)->where('branch_id', $employee->branch_id)->first() ?? $timeWindows->where('company_id', $employee->company_id)->whereNull('branch_id')->first();

                $attendances = \App\Models\Attendance::where('user_id', $employee->member_id)->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])->get()->keyBy('date');
                $corrections = \App\Models\AttendanceCorrection::where('user_id', $employee->id)->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])->get()->keyBy('date');
                
                $firstService = \App\Models\ServiceRecord::where('user_id', $employee->id)->orderBy('joining_date', 'asc')->first();
                if ($firstService && $firstService->joining_date) {
                    $joinDate = Carbon::parse($firstService->joining_date)->startOfDay();
                } else {
                    $joinDate = $employee->created_at ? Carbon::parse($employee->created_at)->startOfDay() : Carbon::parse('2000-01-01');
                }

              // 🔥 NAYA: Optimized Holiday & Special Working Day Fetcher 🔥
        $allHolidays = \App\Models\Holiday::all();
        $holidays = [];
        foreach ($allHolidays as $holiday) {
            if ($holiday->is_custom_date == 1 && is_array($holiday->custom_dates)) {
                foreach ($holiday->custom_dates as $cd) { $holidays[] = $cd; }
            } elseif ($holiday->start_date) {
                $period = \Carbon\CarbonPeriod::create($holiday->start_date, $holiday->end_date ?? $holiday->start_date);
                foreach ($period as $dt) { $holidays[] = $dt->format('Y-m-d'); }
            }
        }

        $allWorkingDays = \App\Models\NoticeWorkingDay::with('notice')->get();
        $specialWorkingDays = [];
        foreach ($allWorkingDays as $wd) {
            if (!$wd->notice || $wd->notice->status !== 'active') continue;
            $n = $wd->notice;
            if (!empty($n->target_company_id) && $n->target_company_id != $employee->company_id) continue;
            if (!empty($n->target_branch_id) && $n->target_branch_id != 'HO' && $n->target_branch_id != $employee->branch_id) continue;

            if ($wd->is_custom_date == 1 && is_array($wd->custom_dates)) {
                foreach ($wd->custom_dates as $cd) { $specialWorkingDays[] = $cd; }
            } elseif ($wd->start_date) {
                $period = \Carbon\CarbonPeriod::create($wd->start_date, $wd->end_date ?? $wd->start_date);
                foreach ($period as $dt) { $specialWorkingDays[] = $dt->format('Y-m-d'); }
            }
        }

                // 🔥 LEAVES FETCH (Including Custom Dates) 🔥
                $empLeaves = \App\Models\LeaveApplication::where('user_id', $employee->id)
                    ->where('status', 'approved')
                    ->where(function($q) use ($startDate, $endDate) {
                        $q->where(function($subQ) use ($startDate, $endDate) {
                            $subQ->where('is_custom_date', 0)
                                ->whereNotNull('approved_start_datetime')
                                ->where('approved_start_datetime', '<=', $endDate->format('Y-m-d 23:59:59'))
                                ->where('approved_end_datetime', '>=', $startDate->format('Y-m-d 00:00:00'));
                        })->orWhere(function($subQ) {
                            $subQ->where('is_custom_date', 1)->whereNotNull('approved_custom_dates');
                        });
                    })->get();

                $dates = [];
                for ($d = $startDate->copy(); $d->lte($endDate); $d->addDay()) { $dates[] = $d->copy(); }

                $rawRecords = [];
                $lateCount = 0;

                foreach ($dates as $dateObj) {
                   $dStr = $dateObj->format('Y-m-d');
                
                // 🔥 Dynamic Week-off Logic 🔥
                $customOffDay = $employee->weekly_off_day ?: 'Tuesday';
                $offStart = $employee->weekly_off_start_date;
                $offEnd = $employee->weekly_off_end_date;
                $effectiveOffDay = 'Tuesday';
                $isValidRange = true;
                if ($offStart && $dStr < $offStart) $isValidRange = false;
                if ($offEnd && $dStr > $offEnd) $isValidRange = false;
                if ($isValidRange) $effectiveOffDay = $customOffDay;

                $isWeeklyOff = (strtolower($dateObj->format('l')) === strtolower($effectiveOffDay));
                $isHoliday = in_array($dStr, $holidays);
                $isFuture = $dStr > $todayStr;

                // 🔥 OVERRIDE: Agar Special Working Day hai, toh Week-off / Holiday cancel 🔥
                if (in_array($dStr, $specialWorkingDays)) {
                    $isWeeklyOff = false;
                    $isHoliday = false;
                }
                   $status = 'A';
            $onLeave = false;
            $leaveType = 'L';
            $isPaidLeave = false;
            $leaveReason = 'No reason provided'; // 🔥 NAYA ADD KIYA

            // 🔥 LEAVE MATCHING LOGIC 🔥
            foreach ($empLeaves as $leave) {
                if ($leave->is_custom_date) {
                    $customDates = is_string($leave->approved_custom_dates) ? json_decode($leave->approved_custom_dates, true) : (is_array($leave->approved_custom_dates) ? $leave->approved_custom_dates : []);
                    if (is_array($customDates) && in_array($dStr, $customDates)) {
                        $onLeave = true; $isPaidLeave = $leave->is_paid_leave == 1;
                        $leaveReason = $leave->reason; // 🔥 REASON FETCH KIYA
                        if ($leave->application_type === 'Short Leave') $leaveType = 'SL';
                        break;
                    }
                } else {
                    if (!$leave->approved_start_datetime || !$leave->approved_end_datetime) continue;
                    $lStart = Carbon::parse($leave->approved_start_datetime)->format('Y-m-d');
                    $lEnd = Carbon::parse($leave->approved_end_datetime)->format('Y-m-d');
                    if ($dStr >= $lStart && $dStr <= $lEnd) {
                        $onLeave = true; $isPaidLeave = $leave->is_paid_leave == 1;
                        $leaveReason = $leave->reason; // 🔥 REASON FETCH KIYA
                        if ($leave->application_type === 'Short Leave') $leaveType = 'SL';
                        break;
                    }
                }
            }

                    // 🔥 TIME FETCHING LOGIC 🔥
                    $inTime = '--:--';
                    $outTime = '--:--';
                    $workedMins = 0;

                    if ($attendances->has($dStr)) {
                        $att = $attendances->get($dStr);
                        if (!empty($att->login_time)) $inTime = date('h:i A', strtotime($att->login_time));
                        if (!empty($att->logout_time)) $outTime = date('h:i A', strtotime($att->logout_time));
                        
                        if (!empty($att->login_time) && !empty($att->logout_time)) {
                            $in = Carbon::parse($dStr . ' ' . $att->login_time);
                            $out = Carbon::parse($dStr . ' ' . $att->logout_time);
                            $diffSeconds = $out->timestamp - $in->timestamp;
                            if ($diffSeconds < 0) { $out->addDay(); $diffSeconds = $out->timestamp - $in->timestamp; }
                            $workedMins = round($diffSeconds / 60);
                        }
                    }

                    // 🔥 STATUS EVALUATION 🔥
                    if ($dateObj->lt($joinDate)) { $status = 'A';
                    } elseif ($corrections->has($dStr)) { $status = $corrections->get($dStr)->corrected_status;
                    } elseif ($attendances->has($dStr)) {
                        $att = $attendances->get($dStr);
                        if (!empty($att->is_on_duty) && $att->hr_verification_status === 'pending') {
                            $status = 'OD';
                        } elseif ($isWeeklyOff || $isHoliday) { $status = 'ED';
                        } elseif (!empty($att->login_time) && empty($att->logout_time)) {
                            if ($dStr === $todayStr) {
                                $isLateToday = false;
                                if ($empWindow) {
                                    $lateLimit = !empty($empWindow->late_time) ? Carbon::parse($dStr . ' ' . $empWindow->late_time) : Carbon::parse($dStr . ' ' . $empWindow->login_start)->addMinutes(60);
                                    if (Carbon::parse($dStr . ' ' . $att->login_time)->gt($lateLimit)) { $isLateToday = true; }
                                } elseif ($att->is_late_punch) { $isLateToday = true; }
                                
                                if ($onLeave && $leaveType === 'SL') $status = 'SL';
                                elseif ($isLateToday) $status = 'LT';
                                else $status = 'P';
                            } else { 
                                $status = ($onLeave && $leaveType === 'SL') ? 'SL' : 'HD'; 
                            }
                        } elseif (empty($att->login_time) && !empty($att->logout_time)) { 
                            $status = ($onLeave && $leaveType === 'SL') ? 'SL' : 'HD';
                        } elseif (empty($att->login_time) && empty($att->logout_time)) { $status = 'A';
                        } else {
                            $isLateToday = false;
                            if ($empWindow) {
                                $lateLimit = !empty($empWindow->late_time) ? Carbon::parse($dStr . ' ' . $empWindow->late_time) : Carbon::parse($dStr . ' ' . $empWindow->login_start)->addMinutes(60);
                                if (Carbon::parse($dStr . ' ' . $att->login_time)->gt($lateLimit)) { $isLateToday = true; }
                            } elseif ($att->is_late_punch) { $isLateToday = true; }
                            
                            $minHoursRaw = $empWindow ? $empWindow->min_working_hours : 8.25;
                            $minHours = (strpos((string)$minHoursRaw, ':') !== false) ? (int)explode(':', $minHoursRaw)[0] + ((int)explode(':', $minHoursRaw)[1] / 60) : (float)$minHoursRaw;
                            
                            $isShortHours = ($workedMins < ($minHours * 60));
                            if ($onLeave && $leaveType === 'SL') $isShortHours = false;
                            
                            if ($isShortHours) $status = 'HD';
                            elseif ($onLeave && $leaveType === 'SL') $status = 'SL';
                            elseif ($isLateToday) $status = 'LT';
                            else $status = 'P';
                        }
                    } elseif ($onLeave) {
                        if ($leaveType === 'SL' && !$isFuture && $dStr < $todayStr) $status = 'A';
                        else $status = ($leaveType === 'SL') ? 'SL' : ($isPaidLeave ? 'PL' : 'L');
                    } elseif ($isFuture) { $status = 'N/A';
                    } else {
                        if ($isWeeklyOff) $status = 'WO'; elseif ($isHoliday) $status = 'HO'; else $status = 'A';
                    }

                    if ($status === 'LT') { $lateCount++; if ($lateCount % 3 == 0) $status = 'A'; }
                    
                   // Array me time aur reason dono save kiya
           $attRow = $attendances->has($dStr) ? $attendances->get($dStr) : null;
            $rawRecords[$dStr] = [
                'status'       => $status,
                'in'           => $inTime,
                'out'          => $outTime,
                'leave_reason' => $leaveReason,
                'att_id'       => $attRow ? $attRow->id : null,
                'od_reason'    => $attRow ? $attRow->punch_reason : null,
                'od_proofs'    => $attRow ? ($attRow->punch_proof_images ?? []) : [],
                'in_lat'       => $attRow ? $attRow->latitude : null,
                'in_lng'       => $attRow ? $attRow->longitude : null,
            ];
                }

                $categorizedDates = [
                    'A'  => [], 'HD' => [], 'L'  => [], 'SL' => [], 'ED' => [], 'OD' => [],
                ];

                $cl_available = 1;
                for ($i = 0; $i < count($dates); $i++) {
                    $dStr = $dates[$i]->format('Y-m-d');
                    $currStatus = $rawRecords[$dStr]['status'];

                    if ($currStatus === 'WO' || $currStatus === 'HO') {
                        $prevStatus = ($i > 0) ? $rawRecords[$dates[$i - 1]->format('Y-m-d')]['status'] : 'P';
                        $nextStatus = ($i < count($dates) - 1) ? $rawRecords[$dates[$i + 1]->format('Y-m-d')]['status'] : 'P';
                        if (in_array($prevStatus, ['A', 'L', 'SL']) && in_array($nextStatus, ['A', 'L', 'SL'])) { $currStatus = 'A'; }
                    }
                    if (in_array($currStatus, ['L', 'A']) && $cl_available > 0) { $currStatus = 'CL'; $cl_available--; }

                   if (isset($categorizedDates[$currStatus])) {
                $timeString = "";
                // Agar attendance lagi hai tabhi time show karo
                if ($rawRecords[$dStr]['in'] !== '--:--' || $rawRecords[$dStr]['out'] !== '--:--') {
                    $timeString = " <br><span class='text-muted' style='font-size:11px;'><i class='fas fa-clock'></i> In: <b>{$rawRecords[$dStr]['in']}</b> | Out: <b>{$rawRecords[$dStr]['out']}</b></span>";
                }
                
                // 🔥 NAYA: Pura Object Return Karenge Frontend ke liye
               $categorizedDates[$currStatus][] = [
                    'display'   => Carbon::parse($dStr)->format('d-m-Y (l)') . $timeString,
                    'date'      => $dStr,
                    'in_time'   => $rawRecords[$dStr]['in'],
                    'reason'    => $currStatus === 'OD' ? ($rawRecords[$dStr]['od_reason'] ?? 'On Duty Request') : ($rawRecords[$dStr]['leave_reason'] ?? 'N/A'),
                    'att_id'    => $rawRecords[$dStr]['att_id'],
                    'od_proofs' => $rawRecords[$dStr]['od_proofs'] ?? [],
                    'in_lat'    => $rawRecords[$dStr]['in_lat'],
                    'in_lng'    => $rawRecords[$dStr]['in_lng'],
                ];
            }
                }

                return response()->json([
                    'status' => 'success',
                    'data' => $categorizedDates
                ]);
    }
    // ==============================================================
    // STEP 3: FETCH FINANCIAL DETAILS (SV, TA, INC, LOAN)
    // ==============================================================
    public function getFinancialDetails(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:adm_regist,id',
            'month'       => 'required|date_format:Y-m',
            'type'        => 'required|in:sv,ta,inc,loan'
        ]);

        $employee = Employee::find($request->employee_id);
        $startDate = Carbon::parse($request->month . '-01')->startOfMonth()->format('Y-m-d');
        $endDate = Carbon::parse($request->month . '-01')->endOfMonth()->format('Y-m-d');
        $type = $request->type;

        // 1. SITE VISIT DATA
        if ($type === 'sv') {
            $data = SiteVisit::with(['phase'])
                ->where('employee_id', $employee->id)
                ->where('status', 'active')
                ->whereBetween('visit_date', [$startDate, $endDate])
                ->orderBy('visit_date', 'asc')
                ->get()
                ->map(function($sv) {
                    return [
                        'id'       => $sv->id,
                        'date'     => Carbon::parse($sv->visit_date)->format('d-m-Y'),
                        'customer' => $sv->customer_name ?? 'N/A',
                        'phase'    => $sv->phase->phase_name ?? 'N/A',
                    ];
                });
            return response()->json(['status' => 'success', 'data' => $data]);
        }

        // 2. TA DATA
        if ($type === 'ta') {
            $data = TravelAllowance::where('employee_id', $employee->id)
                ->where('status', 'active')
                ->whereBetween('ta_date', [$startDate, $endDate])
                ->orderBy('ta_date', 'asc')
                ->get()
                ->map(function($ta) {
                    return [
                        'id'          => $ta->id,
                        'date'        => Carbon::parse($ta->ta_date)->format('d-m-Y'),
                        'destination' => $ta->destination,
                        'purpose'     => $ta->purpose,
                        'amount'      => $ta->approved_amount ?? $ta->amount,
                    ];
                });
            return response()->json(['status' => 'success', 'data' => $data]);
        }

        // 3. INCENTIVE DATA
        if ($type === 'inc') {
            $data = DB::table('incentives')
                ->where('emp_id', $employee->member_id)
                ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                ->orderBy('created_at', 'asc')
                ->get()
                ->map(function($inc) {
                    return [
                        'id'     => $inc->id,
                        'date'   => Carbon::parse($inc->created_at)->format('d-m-Y'),
                        'amount' => $inc->calculated_amount,
                        'status' => $inc->incentive_status,
                    ];
                });
            return response()->json(['status' => 'success', 'data' => $data]);
        }

        // 4. LOAN & DEDUCTION DATA
        if ($type === 'loan') {
            $loan = EmployeeLoan::with(['debitVoucher', 'repayments.salary'])
                ->where('employee_id', $employee->member_id)
                ->latest('id')
                ->first();

            if (!$loan) {
                return response()->json(['status' => 'success', 'data' => null]);
            }

            $repayments = $loan->repayments->map(function($rep) {
                return [
                    'date'   => Carbon::parse($rep->deduction_date)->format('d-m-Y'),
                    'amount' => $rep->amount_deducted,
                    'month'  => Carbon::parse($rep->salary_month)->format('M Y')
                ];
            });

            $data = [
                'loan_id'        => $loan->id,
                'total_amount'   => $loan->loan_amount,
                'paid_amount'    => $loan->paid_amount,
                'remaining'      => $loan->remaining_amount,
                'dv_no'          => $loan->debitVoucher ? $loan->debitVoucher->voucher_no : 'N/A',
                'disbursed_date' => Carbon::parse($loan->created_at)->format('d-m-Y'),
                'repayments'     => $repayments
            ];
            return response()->json(['status' => 'success', 'data' => $data]);
        }
    }

    // ==============================================================
    // NAYA: SAVE & TOGGLE STATUS (FOR TEMP TO DB CHECKED/DRAFT)
    // ==============================================================
    public function toggleSingleSalaryStatus(Request $request)
    {
        $request->validate([
            'salary_data' => 'required|array',
            'month'       => 'required|date_format:Y-m',
            'status'      => 'required|in:draft,checked'
        ]);

        $sal = $request->salary_data;
        $month = $request->month;
        $user = auth()->user();
        $employee = Employee::find($sal['employee_id']);

        if (!$employee) {
            return response()->json(['status' => 'error', 'message' => 'Employee not found'], 404);
        }

        DB::beginTransaction();
        try {
            // Total Payable Days calculate karna
            $dedDays = $sal['absent'] + $sal['l'] + ($sal['hd'] * 0.5) + ($sal['sl'] * 0.5);
            $regDays = 30 - $dedDays; if ($regDays < 0) $regDays = 0;
            $payableDays = $regDays + $sal['ed'];

            // DB me Update ya Create karo
            $salaryRecord = Salary::updateOrCreate(
                [
                    'employee_id'  => $employee->id, 
                    'salary_month' => $month
                ],
                [
                    'company_id'             => $employee->company_id,
                    'branch_id'              => $employee->branch_id,
                    'department_id'          => $employee->department_id,
                    'designation_id'         => $employee->designation_id,
                    'base_salary'            => $sal['base_salary'],
                    'per_day_salary'         => round($sal['base_salary'] / 30),
                    'present_days'           => $sal['present'],
                    'absent_days'            => $sal['absent'],
                    'half_days'              => $sal['hd'],
                    'paid_leaves'            => $sal['l'],
                    'cl'                     => $sal['cl'],
                    'short_leaves'           => $sal['sl'],
                    'week_offs'              => $sal['wo'],
                    'holidays'               => $sal['h'],
                    'extra_days'             => $sal['ed'],
                    'total_payable_days'     => $payableDays,
                    'actual_salary'          => $sal['actual_salary'],
                    'travel_allowance_added' => $sal['ta'],
                    'incentive_added'        => $sal['incentive'], 
                    'site_visit_amount'      => $sal['sv_amount'], 
                    'fine_deduction'         => $sal['fine'],
                    'loan_deduction'         => $sal['loan_cut'],
                    'net_payable_salary'     => $sal['payable'],
                    'left_amount'            => $sal['payable'],
                    'status'                 => $request->status, // 🔥 'checked' ya 'draft' save hoga
                    'created_by'             => $user ? $user->id : null,
                ]
            );

            DB::commit();
            return response()->json([
                'status' => 'success', 
                'message' => 'Status changed to ' . strtoupper($request->status),
                'db_id' => $salaryRecord->id
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}