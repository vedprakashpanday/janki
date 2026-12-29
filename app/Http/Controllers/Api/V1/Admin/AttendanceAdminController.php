<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Holiday;
use App\Models\LeaveApplication;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AttendanceAdminController extends Controller
{
    public function getFilteredAttendance(Request $request)
    {
        $user = auth()->user();
        $context = $this->getGlobalContext();
        $developerEmails = ['admin@jankivilla.com', 'superadmin@example.com', 'vedprakash@infoera.in'];
        $isGodAdmin = ($context && $context->is_god)
            || in_array(strtolower($user->email ?? ''), $developerEmails)
            || (method_exists($user, 'hasRole') && $user->hasRole('CEO'));
        $isDirector = ($context && $context->is_director)
            || (method_exists($user, 'hasRole') && $user->hasRole('Director'));


        // 🔥 FIX 1: Dates ko upar calculate kar liya taaki Inactive employees filter karne me kaam aaye
        $startDate = ($request->filled('start_date') && $request->filled('end_date')) ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $endDate = ($request->filled('start_date') && $request->filled('end_date')) ? Carbon::parse($request->end_date) : Carbon::now()->endOfMonth();

        $empQuery = \App\Models\Employee::query()->with(['department', 'designation']);

        // 🔥 FIX 2: Active employees + wo Inactive employees jinka is date range me attendance/correction hai
        $empQuery->where(function ($q) use ($startDate, $endDate) {
            $q->where('emp_status', 'active')
                ->orWhereIn('member_id', function ($sub) use ($startDate, $endDate) {
                    $sub->select('user_id')->from('attendances')->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
                })
                ->orWhereIn('id', function ($sub) use ($startDate, $endDate) {
                    $sub->select('user_id')->from('attendance_corrections')->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
                });
        });

        // Company, Branch, Department permissions wahi hain
        if ($isGodAdmin) {
            if ($request->filled('company_id')) $empQuery->where('company_id', $request->company_id);
            if ($request->filled('branch_id')) {
                if ($request->branch_id === 'HO') $empQuery->whereNull('branch_id');
                else $empQuery->where('branch_id', $request->branch_id);
            }
        } elseif ($isDirector) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $empQuery->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
            if ($request->filled('company_id')) {
                $empQuery->where('company_id', $request->company_id);
            }
            if ($request->filled('branch_id')) {
                if ($request->branch_id === 'HO') $empQuery->whereNull('branch_id');
                else $empQuery->where('branch_id', $request->branch_id);
            }
        } else {
            $empQuery->where('company_id', $user->company_id);
            if ($user->branch_id) $empQuery->where('branch_id', $user->branch_id);
            else $empQuery->whereNull('branch_id');
        }
        if ($request->filled('department_id')) $empQuery->where('department_id', $request->department_id);

        // Alphabetical sorting jo pehle lagaya tha
        $employees = $empQuery->get()->sortBy(function ($emp) {
            return strtoupper($emp->full_name ?? $emp->employee_name ?? $emp->name ?? '');
        })->values();

        if ($employees->isEmpty()) return response()->json(['success' => true, 'matrix' => []]);

        $dates = [];
        for ($d = $startDate->copy(); $d->lte($endDate); $d->addDay()) {
            $dates[] = $d->copy();
        }

        // Iske aage ka code ($empIds, $empDbIds wagera...) bilkul same rahega
        $empIds = $employees->pluck('member_id')->toArray();
        $empDbIds = $employees->pluck('id')->toArray();
        $attendances = \App\Models\Attendance::whereIn('user_id', $empIds)->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])->get()->groupBy('user_id');
        $corrections = \App\Models\AttendanceCorrection::whereIn('user_id', $empDbIds)->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])->get()->groupBy('user_id');

        // 🔥 MAGIC: Hum poori history utha rahe hain taaki Date Loop me filter kar sakein
        $timeWindows = \App\Models\AttendanceTimeWindow::all();
        // 🔥 NAYA: Early Duty Offs fetch kar rahe hain for this date range
        $earlyOffs = DB::table('early_duty_offs')->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])->get();

        // 🔥 NEW: Optimized Holiday & Special Working Day Array Builder 🔥
        $holidayData = [];
        $workingDaysData = [];

        $holidaysList = \App\Models\Holiday::all();
        foreach ($holidaysList as $holiday) {
            if ($holiday->is_custom_date == 1 && is_array($holiday->custom_dates)) {
                foreach ($holiday->custom_dates as $cd) $holidayData[$cd] = $holiday->notice_id;
            } elseif ($holiday->start_date) {
                $period = \Carbon\CarbonPeriod::create($holiday->start_date, $holiday->end_date ?? $holiday->start_date);
                foreach ($period as $dt) $holidayData[$dt->format('Y-m-d')] = $holiday->notice_id;
            }
        }

        $workingDaysList = \App\Models\NoticeWorkingDay::with('notice')->get();
        foreach ($workingDaysList as $wd) {
            if (!$wd->notice || $wd->notice->status !== 'active') continue;
            if ($wd->is_custom_date == 1 && is_array($wd->custom_dates)) {
                foreach ($wd->custom_dates as $cd) $workingDaysData[$cd][] = $wd->notice;
            } elseif ($wd->start_date) {
                $period = \Carbon\CarbonPeriod::create($wd->start_date, $wd->end_date ?? $wd->start_date);
                foreach ($period as $dt) $workingDaysData[$dt->format('Y-m-d')][] = $wd->notice;
            }
        }

        $leaves = \App\Models\LeaveApplication::whereIn('user_id', $empDbIds)->where('status', 'approved')->where(function ($q) use ($startDate, $endDate) {
            $q->where(function ($subQ) use ($startDate, $endDate) {
                $subQ->where('is_custom_date', 0)->whereNotNull('approved_start_datetime')->where('approved_start_datetime', '<=', $endDate->format('Y-m-d 23:59:59'))->where('approved_end_datetime', '>=', $startDate->format('Y-m-d 00:00:00'));
            })->orWhere(function ($subQ) {
                $subQ->where('is_custom_date', 1)->whereNotNull('approved_custom_dates');
            });
        })->get()->groupBy('user_id');

        $matrix = [];
        $todayStr = Carbon::today()->format('Y-m-d');

        // 🔥 NAYA: Fast Performance ke liye designations aur departments ko pehle hi DB se nikal kar array bana rahe hain 🔥
        $designationsMap = \Illuminate\Support\Facades\DB::table('designations')->pluck('designation_name', 'id')->toArray();
        $departmentsMap = \Illuminate\Support\Facades\DB::table('departments')->pluck('department_name', 'id')->toArray();

        foreach ($employees as $emp) {
            $empAtt = $attendances->has($emp->member_id) ? $attendances->get($emp->member_id)->keyBy('date') : collect();
            $empCorr = $corrections->has($emp->id) ? $corrections->get($emp->id)->keyBy('date') : collect();
            $empLeaves = $leaves->has($emp->id) ? $leaves->get($emp->id) : collect();

            $stats = ['present' => 0, 'absent' => 0, 'half_day' => 0, 'leave' => 0, 'extra_day' => 0, 'late' => 0, 'od' => 0, 'extra_minutes' => 0];
            $rawRecords = [];
            $lateCount = 0;
            // 🔥 NAYA: Pehle 'doj' check karega, agar nahi mili tabhi 'created_at' use karega
            $joinDate = !empty($emp->doj) ? Carbon::parse($emp->doj)->startOfDay() : ($emp->created_at ? Carbon::parse($emp->created_at)->startOfDay() : Carbon::parse('2000-01-01'));
            $leaveDate = !empty($emp->d_o_l) ? Carbon::parse($emp->d_o_l)->startOfDay() : null;
            $isTransferred = (strtolower($emp->emp_status ?? '') === 'transferred' || strtolower($emp->employment_stage ?? '') === 'transferred');

            $customOffDay = $emp->weekly_off_day ?: 'Tuesday';
            $offStart = $emp->weekly_off_start_date;
            $offEnd = $emp->weekly_off_end_date;

            foreach ($dates as $dateObj) {
                $dStr = $dateObj->format('Y-m-d');

                // 🔥 DATE RANGE TIME WINDOW LOGIC 🔥
                // Find applicable window for THIS specific date
                $empWindow = $timeWindows->filter(function ($w) use ($emp, $dStr) {
                    $matchCompany = $w->company_id == $emp->company_id;
                    $matchBranch = $w->branch_id == $emp->branch_id;
                    $validStart = empty($w->start_date) || $w->start_date <= $dStr;
                    $validEnd = empty($w->end_date) || $w->end_date >= $dStr;
                    return $matchCompany && $matchBranch && $validStart && $validEnd;
                })->sortByDesc('id')->first();

                if (!$empWindow && $emp->branch_id) { // Fallback to HO rule if branch rule not found
                    $empWindow = $timeWindows->filter(function ($w) use ($emp, $dStr) {
                        return $w->company_id == $emp->company_id && empty($w->branch_id) && (empty($w->start_date) || $w->start_date <= $dStr) && (empty($w->end_date) || $w->end_date >= $dStr);
                    })->sortByDesc('id')->first();
                }

                // 🔥 EARLY DUTY OFF LOGIC 🔥
                $isEarlyOffToday = false;
                foreach ($earlyOffs as $eo) {
                    if ($eo->date == $dStr && $eo->company_id == $emp->company_id && (empty($eo->branch_id) || $eo->branch_id == $emp->branch_id)) {
                        $isEarlyOffToday = true;
                        break;
                    }
                }

                $effectiveOffDay = 'Tuesday';
                $isValidRange = true;
                if ($offStart && $dStr < $offStart) $isValidRange = false;
                if ($offEnd && $dStr > $offEnd) $isValidRange = false;
                if ($isValidRange) $effectiveOffDay = $customOffDay;

                // 🔥 NAYA: Special Working Day Checker for this specific employee 🔥
                $isSpecialWorkingDay = false;
                if (isset($workingDaysData[$dStr])) {
                    foreach ($workingDaysData[$dStr] as $n) {
                        $companyMatch = empty($n->target_company_id) || $n->target_company_id == $emp->company_id;
                        $branchMatch = empty($n->target_branch_id) || ($n->target_branch_id == 'HO' ? empty($emp->branch_id) : $n->target_branch_id == $emp->branch_id);
                        if ($companyMatch && $branchMatch) {
                            $isSpecialWorkingDay = true;
                            break;
                        }
                    }
                }

                $isWeeklyOff = (strtolower($dateObj->format('l')) === strtolower($effectiveOffDay));
                $isHoliday = isset($holidayData[$dStr]);
                $noticeId = $isHoliday ? $holidayData[$dStr] : null;

                // 🔥 OVERRIDE 🔥
                if ($isSpecialWorkingDay) {
                    $isWeeklyOff = false;
                    $isHoliday = false;
                    $noticeId = null; // Working day hai, holiday notice ki zarurat nahi
                }
                $isFuture = $dStr > $todayStr;
                $status = 'A';
                $remark = '';
                $inTime = null;
                $outTime = null;
                $inLat = null;
                $inLng = null;
                $outLat = null;
                $outLng = null;

                if ($empAtt->has($dStr)) {
                    $tempAtt = $empAtt->get($dStr);
                    $inTime = $tempAtt->login_time ? date('h:i A', strtotime($tempAtt->login_time)) : null;
                    $outTime = $tempAtt->logout_time ? date('h:i A', strtotime($tempAtt->logout_time)) : null;

                    // 🔥 Location data database se fetch kar rahe hain
                    $inLat = $tempAtt->latitude;
                    $inLng = $tempAtt->longitude;

                    if (!empty($tempAtt->session_logs)) {
                        $logs = is_string($tempAtt->session_logs) ? json_decode($tempAtt->session_logs, true) : $tempAtt->session_logs;
                        if (is_array($logs) && count($logs) > 0) {
                            $lastLog = end($logs);
                            $outLat = $lastLog['out_lat'] ?? null;
                            $outLng = $lastLog['out_lng'] ?? null;
                        }
                    }
                }

                // 🔥 NAYA: Leave ID Capture Karna
                $leaveId = null;
                $onLeave = false;
                $leaveType = 'L';
                if ($empLeaves->isNotEmpty()) {
                    foreach ($empLeaves as $leave) {
                        if ($leave->is_custom_date) {
                            $customDates = is_array($leave->approved_custom_dates) ? $leave->approved_custom_dates : [];
                            if (in_array($dStr, $customDates)) {
                                $onLeave = true;
                                $leaveId = $leave->id;
                                if ($leave->application_type === 'Short Leave') $leaveType = 'SL';
                                break;
                            }
                        } else {
                            if (!$leave->approved_start_datetime || !$leave->approved_end_datetime) continue;
                            $lStart = Carbon::parse($leave->approved_start_datetime)->format('Y-m-d');
                            $lEnd = Carbon::parse($leave->approved_end_datetime)->format('Y-m-d');
                            if ($dStr >= $lStart && $dStr <= $lEnd) {
                                $onLeave = true;
                                $leaveId = $leave->id;
                                if ($leave->application_type === 'Short Leave') $leaveType = 'SL';
                                break;
                            }
                        }
                    }
                }

                if ($dateObj->lt($joinDate)) {
                    $status = 'N/A';
                    $remark = 'Before Joining';
                } elseif ($leaveDate && ($isTransferred ? $dateObj->gte($leaveDate) : $dateObj->gt($leaveDate))) {
                    $status = 'N/A';
                    $remark = $isTransferred ? 'Transferred' : 'After Leaving';
                } elseif ($empCorr->has($dStr)) {
                    $corr = $empCorr->get($dStr);
                    $status = $corr->corrected_status;
                    $remark = "Corrected: " . $corr->reason;
                    // ... stat increments ...
                } elseif ($empAtt->has($dStr)) {
                    $att = $empAtt->get($dStr);

                    // 🔥 NAYA: Pending On Duty (OD) Request
                    if (!empty($att->is_on_duty) && $att->hr_verification_status === 'pending') {
                        $status = 'OD';
                        $remark = $att->punch_reason ?: 'On Duty (Pending HR Verification)';
                        $stats['od']++;
                    } elseif ($isWeeklyOff || $isHoliday) {
                        $status = 'ED';
                        $remark = 'Worked on ' . ($isWeeklyOff ? 'Weekly Off' : 'Holiday');
                        $stats['extra_day']++;
                    } elseif (!empty($att->login_time) && empty($att->logout_time)) {
                        if ($dStr === $todayStr) {
                            $isLateToday = false;
                            if ($empWindow) {
                                $lateLimit = !empty($empWindow->late_time) ? Carbon::parse($dStr . ' ' . $empWindow->late_time) : Carbon::parse($dStr . ' ' . $empWindow->login_start)->addMinutes(60);
                                if (Carbon::parse($dStr . ' ' . $att->login_time)->gt($lateLimit)) {
                                    $isLateToday = true;
                                }
                            } elseif ($att->is_late_punch) {
                                $isLateToday = true;
                            }

                            if ($isLateToday) $lateCount++;
                            if ($onLeave && $leaveType === 'SL') {
                                $status = 'SL';
                                $remark = 'Short Leave (In-Office)';
                            } elseif ($isLateToday) {
                                $status = 'LT';
                                $remark = 'Late In-Office (Active)';
                                $stats['late']++;
                                $stats['present']++;
                            } else {
                                $status = 'P';
                                $remark = 'Present In-Office (Active)';
                                $stats['present']++;
                            }
                        } else {
                            if ($onLeave && $leaveType === 'SL') {
                                $status = 'SL';
                                $remark = 'Short Leave (Missed Punch-Out)';
                                $stats['leave']++;
                            } else {
                                $status = 'HD';
                                $remark = 'Missed Punch-Out';
                                $stats['half_day']++;
                            }
                        }
                    } elseif (empty($att->login_time) && !empty($att->logout_time)) {
                        if ($onLeave && $leaveType === 'SL') {
                            $status = 'SL';
                            $remark = 'Short Leave (Missed Punch-In)';
                            $stats['leave']++;
                        } else {
                            $status = 'HD';
                            $remark = 'Missed Punch-In';
                            $stats['half_day']++;
                        }
                    } elseif (empty($att->login_time) && empty($att->logout_time)) {
                        $status = 'A';
                        $remark = 'Did not punch In/Out';
                        $stats['absent']++;
                    } else {
                        // 1. LATE PUNCH-IN CHECK
                        $isLateIn = false;
                        if ($empWindow) {
                            $lateLimit = !empty($empWindow->late_time) ? Carbon::parse($dStr . ' ' . $empWindow->late_time) : Carbon::parse($dStr . ' ' . $empWindow->login_start)->addMinutes(60);
                            if (Carbon::parse($dStr . ' ' . $att->login_time)->gt($lateLimit)) {
                                $isLateIn = true;
                            }
                        } elseif ($att->is_late_punch) {
                            $isLateIn = true;
                        }

                        $minHoursRaw = $empWindow ? $empWindow->min_working_hours : 8.25;
                        $minHours = (strpos((string)$minHoursRaw, ':') !== false) ? (int)explode(':', $minHoursRaw)[0] + ((int)explode(':', $minHoursRaw)[1] / 60) : (float)$minHoursRaw;

                        // Calculate Total Worked Minutes
                        $in = Carbon::parse($dStr . ' ' . $att->login_time);
                        $out = Carbon::parse($dStr . ' ' . $att->logout_time);
                        $diffSeconds = $out->timestamp - $in->timestamp;
                        if ($diffSeconds < 0) {
                            $out->addDay();
                            $diffSeconds = $out->timestamp - $in->timestamp;
                        }
                        $workedMins = round($diffSeconds / 60);

                        // Calculate Extra Minutes
                        if ($workedMins > ($minHours * 60) && (!$onLeave || $leaveType !== 'SL')) {
                            $stats['extra_minutes'] += ($workedMins - ($minHours * 60));
                        }

                        // 2. SHORT HOURS & EARLY OFF CHECK
                        if ($isEarlyOffToday) {
                            $isShortHours = false; // Early off me short hours maaf hain
                            $remarkExtra = ' (Early Duty Off)';
                        } else {
                            $isShortHours = ($workedMins < ($minHours * 60));
                            $remarkExtra = '';
                        }
                        if ($onLeave && $leaveType === 'SL') $isShortHours = false;

                        // 🔥 NAYA LOGIC: Late In HO YA Short Hours HO = LATE MARK (LT)
                        $hasLateMarkToday = $isLateIn || $isShortHours;

                        if ($hasLateMarkToday) {
                            $lateCount++; // Dono case me Late Count badhega
                        }

                        // 🔥 PENALTY RULE: Har 4th Late Par 1 Absent (A)
                        if ($hasLateMarkToday && $lateCount > 0 && ($lateCount % 4 == 0)) {
                            $status = 'A';
                            $remark = 'Absent (Penalty for 4th Late/Short Hours)';
                            $stats['absent']++;
                        } elseif ($onLeave && $leaveType === 'SL') {
                            $status = 'SL';
                            $remark = 'Worked on Short Leave';
                            $stats['leave']++;
                        } elseif ($hasLateMarkToday) {
                            // Agar penalty nahi lagi to Late (LT) mark karo
                            $status = 'LT';
                            $wHours = floor($workedMins / 60);
                            $wMins = $workedMins % 60;

                            // Remark me saaf likho ki kis wajah se Late laga hai
                            if ($isLateIn && $isShortHours) {
                                $remark = 'Late In & Short Hrs (' . $wHours . 'h ' . $wMins . 'm)';
                            } elseif ($isShortHours) {
                                $remark = 'Short Working Hrs (' . $wHours . 'h ' . $wMins . 'm)';
                            } else {
                                $remark = 'Late Punch In' . $remarkExtra;
                            }
                            $stats['late']++;
                            $stats['present']++; // Present me count hoga, bas mark LT rahega
                        } else {
                            $status = 'P';
                            $remark = 'On Time' . $remarkExtra;
                            $stats['present']++;
                        }
                    }
                } elseif ($onLeave) {
                    $status = $leaveType === 'SL' ? 'SL' : 'L';
                    $remark = $leaveType === 'SL' ? 'Approved Short Leave' : 'Approved Leave';
                    $stats['leave']++;
                } elseif ($isFuture) {
                    $status = 'N/A';
                    if ($isWeeklyOff) {
                        $status = 'WO';
                        $remark = 'Upcoming Weekly Off';
                    } elseif ($isHoliday) {
                        $status = 'HO';
                        $remark = 'Upcoming Holiday';
                    }
                } else {
                    if ($isWeeklyOff) {
                        $status = 'WO';
                        $remark = 'Weekly Off';
                    } elseif ($isHoliday) {
                        $status = 'HO';
                        $remark = 'Holiday';
                    } else {
                        $status = 'A';
                        $stats['absent']++;
                    }
                }

                $attRow = $empAtt->has($dStr) ? $empAtt->get($dStr) : null;

                $rawRecords[$dStr] = [
                    'id'                  => $attRow ? $attRow->id : null,
                    'status'              => $status,
                    'remark'              => $remark,
                    'in'                  => $inTime,
                    'out'                 => $outTime,
                    'in_lat'              => $inLat,
                    'in_lng'              => $inLng,
                    'out_lat'             => $outLat,
                    'out_lng'             => $outLng,
                    'leave_id'            => $leaveId,
                    'notice_id'           => $noticeId,
                    'verification_status' => $attRow ? $attRow->hr_verification_status : 'none',
                    'reason'              => $attRow ? $attRow->punch_reason : null,
                    'proof_images'        => $attRow ? $attRow->punch_proof_images : [],
                ];
            }

            // ... Sandwich Rule aur Final Mapping ko untouched rakha gaya hai ...
            // Yahan se aapka code pehle jaisa same rahega (Sandwich check aur matrix loop)
            $finalDatesRecord = $rawRecords;

            // ==================== SANDWICH RULE LOGIC ====================
            $dateKeys = array_keys($finalDatesRecord);
            for ($i = 0; $i < count($dateKeys); $i++) {
                $dStr = $dateKeys[$i];
                $data = $finalDatesRecord[$dStr];

                // Agar aaj Weekly Off ('WO') ya Holiday ('HO') hai, tab check karo aage-peeche kya hai
                if ($data['status'] === 'WO' || $data['status'] === 'HO') {

                    // 🔥 FIX: Agar employee ne chhutti ke din punch-in kiya hai (bhale out na kiya ho), 
                    // toh uspar Sandwich Rule apply NAHI hoga. Usne effort lagaya hai, streak break!
                    if (!empty($data['in'])) {
                        // In-Punch hai, iska matlab us din kuch toh duty ki hai (ED ya HD form me).
                        // Isliye isko Sandwich A mat banao.
                        continue;
                    }

                    // 1. Pichhla (Previous) Working Day dhoondo
                    $prevStatus = 'P'; // Default safe maante hain
                    for ($p = $i - 1; $p >= 0; $p--) {
                        $pStatus = $finalDatesRecord[$dateKeys[$p]]['status'];
                        if (!in_array($pStatus, ['N/A', 'WO', 'HO'])) {
                            $prevStatus = $pStatus;
                            break;
                        }
                    }

                    // 2. Agla (Next) Working Day dhoondo
                    $nextStatus = 'P'; // Default safe maante hain
                    for ($n = $i + 1; $n < count($dateKeys); $n++) {
                        $nStatus = $finalDatesRecord[$dateKeys[$n]]['status'];
                        if (!in_array($nStatus, ['N/A', 'WO', 'HO'])) {
                            $nextStatus = $nStatus;
                            break;
                        }
                    }

                    // 3. Apply Sandwich Rule: Agar dono taraf A/L/SL/HD hai, to beech ka WO/HO bhi Absent (A) ho jayega
                    $penaltyStatuses = ['A', 'L', 'SL', 'HD'];

                    if (in_array($prevStatus, $penaltyStatuses) && in_array($nextStatus, $penaltyStatuses)) {
                        $data['status'] = 'A';
                        $data['remark'] = 'Absent (Sandwich Rule Applied)';
                        $stats['absent']++; // Fine/Absent badha do
                    }

                    $finalDatesRecord[$dStr] = $data;
                }
            }
            // ==================== SANDWICH RULE END ====================

            $extH = floor($stats['extra_minutes'] / 60);
            $extM = $stats['extra_minutes'] % 60;
            $stats['extra_hours_str'] = "{$extH}h {$extM}m"; // 🔥 Ye Frontend Matrix pe dikhega

            // 🔥 NAYA: Name ko UPPERCASE(member_id) format me change kiya
            $empName = strtoupper($emp->full_name ?? $emp->employee_name ?? $emp->name ?? 'Unknown') . ' (' . $emp->member_id . ')';

            // Designation table se name nikalna
            $desigName = isset($designationsMap[$emp->designation_id]) ? $designationsMap[$emp->designation_id] : ($emp->designation ?? 'N/A');

            // Department table se name nikalna (same logic)
            $deptName = isset($departmentsMap[$emp->department_id]) ? $departmentsMap[$emp->department_id] : ($emp->department ?? 'N/A');

            $matrix[] = [
                'employee' => [
                    'db_id' => $emp->id,
                    'member_id' => $emp->member_id,
                    'name' => $empName,
                    'department' => $deptName,
                    'designation' => $desigName
                ],
                'stats' => $stats,
                'dates' => $finalDatesRecord
            ];
        } // End of foreach ($employees as $emp)


        return response()->json(['success' => true, 'matrix' => $matrix, 'dates_list' => array_keys($matrix[0]['dates'] ?? [])]);
    }

    public function saveCorrection(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:adm_regist,id',
            'date' => 'required|date',
            'corrected_status' => 'required|in:P,A,HD,L,WO,LT,SL',
            'reason' => 'required|string'
        ]);

        $context = $this->getGlobalContext();
        if ($context && $context->is_director) {
            $empCompId = Employee::where('id', $request->employee_id)->value('company_id');
            if (!$this->isCompanyAllowed($context, $empCompId)) {
                return response()->json(['success' => false, 'message' => 'Unauthorized Company Scope!'], 403);
            }
        }


        AttendanceCorrection::updateOrCreate(
            ['user_id' => $request->employee_id, 'date' => $request->date],
            [
                'corrected_status' => $request->corrected_status,
                'reason' => $request->reason,
                'action_by' => auth()->user()->id
            ]
        );

        return response()->json(['success' => true, 'message' => 'Attendance manually corrected and locked!']);
    }

    public function verifyPendingPunch(Request $request)
    {
        $request->validate([
            'attendance_id' => 'required|exists:attendances,id',
            'action_status' => 'required|in:approved,rejected',
            'final_attendance_status' => 'required|in:P,HD,A,L,LT,SL',
            'hr_remark' => 'required|string|min:2'
        ]);

        DB::beginTransaction();
        try {
            $attendance = Attendance::find($request->attendance_id);

            $attendance->hr_verification_status = $request->action_status;
            $attendance->hr_remark = $request->hr_remark;

            $attendance->present = 0;
            $attendance->absent = 0;
            $attendance->half_day = 0;
            $attendance->leave = 0;

            if ($request->final_attendance_status == 'P' || $request->final_attendance_status == 'LT') $attendance->present = 1;
            elseif ($request->final_attendance_status == 'HD') $attendance->half_day = 1;
            elseif ($request->final_attendance_status == 'A') $attendance->absent = 1;
            elseif ($request->final_attendance_status == 'L' || $request->final_attendance_status == 'SL') $attendance->leave = 1;

            $attendance->save();

            $emp = \App\Models\Employee::where('member_id', $attendance->user_id)->first();
            if ($emp) {
                $attDate = Carbon::parse($attendance->date)->format('Y-m-d');
                $existingCorr = \App\Models\AttendanceCorrection::where('user_id', $emp->id)
                    ->whereDate('date', $attDate)
                    ->first();

                if ($existingCorr) {
                    $existingCorr->update([
                        'corrected_status' => $request->final_attendance_status,
                        'reason'           => 'HR Verification: ' . $request->hr_remark,
                        'action_by'        => auth()->user()->id,
                    ]);
                } else {
                    \App\Models\AttendanceCorrection::create([
                        'user_id'          => $emp->id,
                        'date'             => $attDate,
                        'corrected_status' => $request->final_attendance_status,
                        'reason'           => 'HR Verification: ' . $request->hr_remark,
                        'action_by'        => auth()->user()->id,
                    ]);
                }
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Attendance Verified & Updated Successfully!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
