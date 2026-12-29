<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;

class DashboardAnalyticsController extends Controller
{
    private function authenticateFromQueryToken(Request $request): void
    {
        if (!auth()->check() && $request->filled('token')) {
            $accessToken = PersonalAccessToken::findToken($request->query('token'));
            if ($accessToken && $accessToken->tokenable) {
                auth()->setUser($accessToken->tokenable);
            }
        }
    }

    private function canAccessExecutiveDashboard($context): bool
    {
        if (!$context) {
            return false;
        }
        $roleLvl = strtolower((string) ($context->role_level ?? ''));

        return (bool) (
            $context->is_god
            || $context->is_ceo
            || $context->is_director
            || $context->is_master_admin
            || in_array($roleLvl, ['developer', 'admin', 'ceo', 'director', 'delegated_admin'], true)
        );
    }

    private function resolveCompanyScope(Request $request, $context): array
    {
        $canAll = (bool) ($context->is_god || $context->can_select_all_companies);
        $allowedIds = $canAll ? [] : $this->getAllowedCompanyIds($context);

        $reqCompanyId = $request->filled('company_id') && $request->input('company_id') !== 'all'
            ? (int) $request->input('company_id')
            : null;

        if (!$canAll) {
            if (empty($allowedIds)) {
                return ['error' => 'No company assigned to your account.', 'status' => 403];
            }
            if ($reqCompanyId !== null && !in_array($reqCompanyId, $allowedIds, true)) {
                return ['error' => 'Unauthorized Company Scope!', 'status' => 403];
            }
            $targetCompanyIds = $reqCompanyId !== null ? [$reqCompanyId] : $allowedIds;
        } else {
            $targetCompanyIds = $reqCompanyId !== null ? [$reqCompanyId] : [];
        }

        return [
            'can_all'            => $canAll,
            'allowed_ids'        => $allowedIds,
            'target_company_ids' => $targetCompanyIds,
            'selected_company'   => $reqCompanyId,
        ];
    }

    private function applyCompanyAndBranchFilter(
        $query,
        array $targetCompanyIds,
        ?string $branchRaw,
        string $companyCol = 'company_id',
        ?string $branchCol = 'branch_id'
    ): void {
        if (!empty($targetCompanyIds)) {
            $query->whereIn($companyCol, $targetCompanyIds);
        }

        if ($branchCol !== null && $branchRaw !== null && $branchRaw !== '' && $branchRaw !== 'all') {
            if ($branchRaw === 'HO' || str_starts_with($branchRaw, 'HO_')) {
                $query->where(function ($q) use ($branchCol) {
                    $q->whereNull($branchCol)
                        ->orWhere($branchCol, '')
                        ->orWhere($branchCol, 0);
                });
            } else {
                $query->where($branchCol, (int) $branchRaw);
            }
        }
    }

    private function resolveDateWindow(Request $request): array
    {
        $mode = strtolower(trim((string) $request->input('filter_mode', 'month_range')));

        if ($mode === 'date_range' && $request->filled('start_date') && $request->filled('end_date')) {
            $start = Carbon::parse($request->input('start_date'))->startOfDay();
            $end   = Carbon::parse($request->input('end_date'))->endOfDay();
        } elseif ($request->filled('start_month') && $request->filled('end_month')) {
            $start = Carbon::parse($request->input('start_month') . '-01')->startOfMonth();
            $end   = Carbon::parse($request->input('end_month') . '-01')->endOfMonth();
            $mode  = 'month_range';
        } else {
            $start = Carbon::now('Asia/Kolkata')->startOfMonth();
            $end   = Carbon::now('Asia/Kolkata')->endOfDay();
            $mode  = 'month_range';
        }

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        $daysSpan  = max(1, $start->diffInDays($end) + 1);
        $prevEnd   = $start->copy()->subDay()->endOfDay();
        $prevStart = $prevEnd->copy()->subDays($daysSpan - 1)->startOfDay();

        return [
            'mode'        => $mode,
            'start'       => $start,
            'end'         => $end,
            'start_str'   => $start->toDateString(),
            'end_str'     => $end->toDateString(),
            'prev_start'  => $prevStart->toDateString(),
            'prev_end'    => $prevEnd->toDateString(),
            'granularity' => $daysSpan <= 45 ? 'daily' : 'monthly',
            'label'       => $start->format('d M Y') . ' - ' . $end->format('d M Y'),
        ];
    }

    private function buildEntityCounts(
        string $table,
        string $statusCol,
        array $compIds,
        ?string $branchRaw,
        bool $hasSoftDeletes = true
    ): array {
        if (!Schema::hasTable($table)) {
            return ['total' => 0, 'active' => 0, 'inactive' => 0, 'pending' => 0];
        }

        $q = DB::table($table);
        if ($hasSoftDeletes && Schema::hasColumn($table, 'deleted_at')) {
            $q->whereNull('deleted_at');
        }
        $this->applyCompanyAndBranchFilter($q, $compIds, $branchRaw);

        $row = $q->selectRaw("
            COUNT(*) as total_cnt,
            SUM(CASE WHEN LOWER(COALESCE({$statusCol}, '')) = 'active' THEN 1 ELSE 0 END) as active_cnt,
            SUM(CASE WHEN LOWER(COALESCE({$statusCol}, '')) = 'pending' THEN 1 ELSE 0 END) as pending_cnt
        ")->first();

        $total    = (int) ($row->total_cnt ?? 0);
        $active   = (int) ($row->active_cnt ?? 0);
        $pending  = (int) ($row->pending_cnt ?? 0);
        $inactive = max(0, $total - $active - $pending);

        return [
            'total'    => $total,
            'active'   => $active,
            'inactive' => $inactive,
            'pending'  => $pending,
        ];
    }

    private function formatKhesraLabel($rawKhesra): string
    {
        if (empty($rawKhesra)) {
            return '-';
        }
        $k = is_array($rawKhesra) ? $rawKhesra : json_decode((string) $rawKhesra, true);
        if (!is_array($k)) {
            return trim((string) $rawKhesra) ?: '-';
        }
        $newK = trim((string) ($k['new_khesra_no'] ?? ''));
        $oldK = trim((string) ($k['old_khesra_no'] ?? ''));
        if ($newK === '' && $oldK === '') {
            return '-';
        }
        return 'New: ' . ($newK !== '' ? $newK : '-') . ' / Old: ' . ($oldK !== '' ? $oldK : '-');
    }

    private function formatMediaUrl(?string $path): string
    {
        $clean = trim((string) $path);
        if ($clean === '') {
            return '';
        }
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }
        return '/' . ltrim($clean, '/');
    }

    private function resolvePaidToDisplayMap(array $rawValues): array
    {
        $map = [];
        $lookupIds = [];

        foreach ($rawValues as $raw) {
            $raw = trim((string) $raw);
            if ($raw === '') {
                continue;
            }
            if (preg_match('/^(.*?)\s*-\s*([^\s\[]+)\s*\[/', $raw, $m)) {
                $map[$raw] = strtoupper(trim($m[1])) . ' (' . strtoupper(trim($m[2])) . ')';
            } else {
                $lookupIds[] = $raw;
            }
        }

        $lookupIds = array_values(array_unique($lookupIds));
        if (empty($lookupIds)) {
            return $map;
        }

        $sources = [
            ['table' => 'adm_regist',   'id' => 'member_id',     'name' => 'full_name'],
            ['table' => 'members',      'id' => 'member_id',     'name' => 'member_name'],
            ['table' => 'vendors',      'id' => 'vendor_id',     'name' => 'full_name'],
            ['table' => 'landowners',   'id' => 'land_owner_id', 'name' => 'land_owner_name'],
            ['table' => 'agents',       'id' => 'agent_id',      'name' => 'full_name'],
            ['table' => 'customers',    'id' => 'customer_id',   'name' => 'customer_name'],
            ['table' => 'super_admins', 'id' => 'ceo_id',        'name' => 'full_name'],
            ['table' => 'directors',    'id' => 'director_id',   'name' => 'full_name'],
            ['table' => 'companies',    'id' => 'company_code',  'name' => 'company_name'],
            ['table' => 'branches',     'id' => 'branch_id',     'name' => 'branch_name'],
        ];

        $resolved = [];
        foreach ($sources as $src) {
            if (!Schema::hasTable($src['table'])) {
                continue;
            }
            $rows = DB::table($src['table'])->whereIn($src['id'], $lookupIds)->pluck($src['name'], $src['id']);
            foreach ($rows as $idKey => $nameVal) {
                if (!isset($resolved[$idKey]) && !empty($nameVal)) {
                    $resolved[$idKey] = strtoupper(trim((string) $nameVal)) . ' (' . strtoupper((string) $idKey) . ')';
                }
            }
        }

        foreach ($lookupIds as $id) {
            $map[$id] = $resolved[$id] ?? $id;
        }

        return $map;
    }

    private function buildActionPermissions($context): array
    {
        $isExec = (bool) ($context->is_god || $context->is_ceo || $context->is_director || $context->is_master_admin);
        $perms  = is_array($context->permissions ?? null) ? $context->permissions : [];

        return [
            'can_print'           => $isExec || in_array('dv_print', $perms, true) || in_array('recp_print', $perms, true),
            'can_edit_dv'         => $isExec || in_array('dv_edit', $perms, true) || in_array('dv_dir_edit', $perms, true),
            'can_edit_receipt'    => $isExec || in_array('recp_edit', $perms, true) || in_array('recp_dir_edit', $perms, true) || in_array('receipt_voucher_edit', $perms, true),
            'can_edit_booking'    => $isExec || in_array('bookings_edit', $perms, true),
            'can_create_dv'       => $isExec || in_array('dv_add_direct', $perms, true) || in_array('dv_add_request', $perms, true),
            'can_create_receipt'  => $isExec || in_array('recp_add_direct', $perms, true) || in_array('recp_add_request', $perms, true),
            'can_create_booking'  => $isExec || in_array('bookings_add_direct', $perms, true) || in_array('bookings_add_request', $perms, true),
            'can_appr_sv'         => $isExec || in_array('sv_appr', $perms, true),
            'can_rej_sv'          => $isExec || in_array('sv_rej', $perms, true),
            'can_view_leaves'     => $isExec || in_array('leave_view', $perms, true) || in_array('leave_appr', $perms, true),
            'can_view_attendance' => $isExec || in_array('attendance_view', $perms, true),
        ];
    }

    // =========================================================================
    // ATTENDANCE & LEAVE ENGINE (Synced with AttendanceAdminController Rules)
    // =========================================================================
    private function computeAttendanceSummaryAndRows(array $window, array $compIds, ?string $branchRaw): array
    {
        $todayCarbon = Carbon::now('Asia/Kolkata')->startOfDay();
        $todayStr    = $todayCarbon->toDateString();

        $evalStart = $window['start']->copy()->startOfDay();
        $evalEnd   = $window['end']->copy()->startOfDay();
        if ($evalEnd->gt($todayCarbon)) {
            $evalEnd = $todayCarbon->copy();
        }

        $emptySummary = [
            'is_single_day'      => $evalStart->isSameDay($evalEnd),
            'evaluated_label'    => $evalStart->gt($evalEnd)
                ? 'Future Period'
                : ($evalStart->isSameDay($evalEnd) ? $evalStart->format('d M Y') : $evalStart->format('d M') . ' - ' . $evalEnd->format('d M Y')),
            'total_employees'    => 0,
            'present_employees'  => 0,
            'absent_employees'   => 0,
            'leave_employees'    => 0,
            'half_day_employees' => 0,
            'late_employees'     => 0,
            'od_employees'       => 0,
            'present_days'       => 0,
            'absent_days'        => 0,
            'leave_days'         => 0,
            'half_days'          => 0,
            'late_days'          => 0,
            'od_days'            => 0,
        ];

        if ($evalStart->gt($evalEnd) || !Schema::hasTable('adm_regist')) {
            return [
                'summary'       => $emptySummary,
                'employee_rows' => [],
                'leave_rows'    => [],
            ];
        }

        $startStr = $evalStart->toDateString();
        $endStr   = $evalEnd->toDateString();

        $empQuery = DB::table('adm_regist as e')
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereRaw("LOWER(COALESCE(e.emp_status, '')) = 'active'");
                if (Schema::hasTable('attendances')) {
                    $q->orWhereIn('e.member_id', function ($sub) use ($startStr, $endStr) {
                        $sub->select('user_id')->from('attendances')->whereBetween('date', [$startStr, $endStr]);
                    });
                }
                if (Schema::hasTable('attendance_corrections')) {
                    $q->orWhereIn('e.id', function ($sub) use ($startStr, $endStr) {
                        $sub->select('user_id')->from('attendance_corrections')->whereBetween('date', [$startStr, $endStr]);
                    });
                }
            });

        $this->applyCompanyAndBranchFilter($empQuery, $compIds, $branchRaw, 'e.company_id', 'e.branch_id');

        $employees = $empQuery->select([
            'e.id',
            'e.member_id',
            'e.full_name',
            'e.contact_no',
            'e.company_id',
            'e.branch_id',
            'e.department_id',
            'e.designation_id',
            'e.doj',
            'e.d_o_l',
            'e.created_at',
            'e.emp_status',
            'e.employment_stage',
            'e.weekly_off_day',
            'e.weekly_off_start_date',
            'e.weekly_off_end_date',
        ])->orderBy('e.full_name', 'asc')->get();

        if ($employees->isEmpty()) {
            return [
                'summary'       => $emptySummary,
                'employee_rows' => [],
                'leave_rows'    => [],
            ];
        }

        $dates = [];
        for ($d = $evalStart->copy(); $d->lte($evalEnd); $d->addDay()) {
            $dates[] = $d->copy();
        }

        $empMemberIds = $employees->pluck('member_id')->filter()->values()->toArray();
        $empDbIds     = $employees->pluck('id')->values()->toArray();

        $attendances = Schema::hasTable('attendances')
            ? DB::table('attendances')->whereIn('user_id', $empMemberIds)->whereBetween('date', [$startStr, $endStr])->get()->groupBy('user_id')
            : collect();

        $corrections = Schema::hasTable('attendance_corrections')
            ? DB::table('attendance_corrections')->whereIn('user_id', $empDbIds)->whereBetween('date', [$startStr, $endStr])->get()->groupBy('user_id')
            : collect();

        $timeWindows = Schema::hasTable('attendance_time_windows')
            ? DB::table('attendance_time_windows')->get()
            : collect();

        $earlyOffs = Schema::hasTable('early_duty_offs')
            ? DB::table('early_duty_offs')->whereBetween('date', [$startStr, $endStr])->get()
            : collect();

        // Holidays & Special Working Days
        $holidayDates = [];
        if (Schema::hasTable('holidays')) {
            foreach (DB::table('holidays')->get() as $holiday) {
                if (!empty($holiday->is_custom_date)) {
                    $cDates = is_array($holiday->custom_dates) ? $holiday->custom_dates : json_decode((string) $holiday->custom_dates, true);
                    if (is_array($cDates)) {
                        foreach ($cDates as $cd) {
                            $holidayDates[$cd] = true;
                        }
                    }
                } elseif (!empty($holiday->start_date)) {
                    $period = CarbonPeriod::create($holiday->start_date, $holiday->end_date ?? $holiday->start_date);
                    foreach ($period as $dt) {
                        $holidayDates[$dt->format('Y-m-d')] = true;
                    }
                }
            }
        }

        $workingDaysData = [];
        if (Schema::hasTable('notice_working_days') && Schema::hasTable('notices')) {
            $wdRows = DB::table('notice_working_days as nwd')
                ->join('notices as n', 'n.id', '=', 'nwd.notice_id')
                ->where('n.status', 'active')
                ->select('nwd.*', 'n.target_company_id', 'n.target_branch_id')
                ->get();
            foreach ($wdRows as $wd) {
                if (!empty($wd->is_custom_date)) {
                    $cDates = is_array($wd->custom_dates) ? $wd->custom_dates : json_decode((string) $wd->custom_dates, true);
                    if (is_array($cDates)) {
                        foreach ($cDates as $cd) {
                            $workingDaysData[$cd][] = $wd;
                        }
                    }
                } elseif (!empty($wd->start_date)) {
                    $period = CarbonPeriod::create($wd->start_date, $wd->end_date ?? $wd->start_date);
                    foreach ($period as $dt) {
                        $workingDaysData[$dt->format('Y-m-d')][] = $wd;
                    }
                }
            }
        }

        // Approved Leaves in Range (for Employees)
        $leavesByUser = collect();
        if (Schema::hasTable('leave_applications')) {
            $lq = DB::table('leave_applications')
                ->whereIn('user_id', $empDbIds)
                ->where(function ($q) {
                    $q->where('user_type', 'employee')->orWhereNull('user_type');
                })
                ->where('status', 'approved')
                ->where(function ($q) use ($startStr, $endStr) {
                    $q->where(function ($subQ) use ($startStr, $endStr) {
                        $subQ->where('is_custom_date', 0)
                            ->whereNotNull('approved_start_datetime')
                            ->where('approved_start_datetime', '<=', $endStr . ' 23:59:59')
                            ->where('approved_end_datetime', '>=', $startStr . ' 00:00:00');
                    })->orWhere(function ($subQ) {
                        $subQ->where('is_custom_date', 1)
                            ->whereNotNull('approved_custom_dates');
                    });
                });

            if (Schema::hasColumn('leave_applications', 'deleted_at')) {
                $lq->whereNull('deleted_at');
            }
            $leavesByUser = $lq->get()->groupBy('user_id');
        }

        $compMap     = DB::table('companies')->pluck('company_code', 'id');
        $compNameMap = DB::table('companies')->pluck('company_name', 'id');
        $branchMap   = DB::table('branches')->pluck('branch_name', 'id');
        $deptMap     = DB::table('departments')->pluck('department_name', 'id');
        $desigMap    = DB::table('designations')->pluck('designation_name', 'id');

        $summary = $emptySummary;
        $summary['total_employees'] = $employees->count();

        $employeeRows = [];
        $leaveRowsMap = [];

        foreach ($employees as $emp) {
            $empAtt    = $attendances->has($emp->member_id) ? $attendances->get($emp->member_id)->keyBy('date') : collect();
            $empCorr   = $corrections->has($emp->id) ? $corrections->get($emp->id)->keyBy('date') : collect();
            $empLeaves = $leavesByUser->has($emp->id) ? $leavesByUser->get($emp->id) : collect();

            $stats = ['present' => 0, 'absent' => 0, 'half_day' => 0, 'leave' => 0, 'late' => 0, 'od' => 0, 'extra_day' => 0];
            $rawRecords = [];
            $lateCount  = 0;

            $joinDate      = !empty($emp->doj) ? Carbon::parse($emp->doj)->startOfDay() : ($emp->created_at ? Carbon::parse($emp->created_at)->startOfDay() : Carbon::parse('2000-01-01'));
            $leaveDate     = !empty($emp->d_o_l) ? Carbon::parse($emp->d_o_l)->startOfDay() : null;
            $isTransferred = (strtolower((string) ($emp->emp_status ?? '')) === 'transferred' || strtolower((string) ($emp->employment_stage ?? '')) === 'transferred');

            $customOffDay = $emp->weekly_off_day ?: 'Tuesday';
            $offStart     = $emp->weekly_off_start_date;
            $offEnd       = $emp->weekly_off_end_date;

            foreach ($dates as $dateObj) {
                $dStr = $dateObj->format('Y-m-d');

                $empWindow = $timeWindows->filter(function ($w) use ($emp, $dStr) {
                    return $w->company_id == $emp->company_id
                        && $w->branch_id == $emp->branch_id
                        && (empty($w->start_date) || $w->start_date <= $dStr)
                        && (empty($w->end_date) || $w->end_date >= $dStr);
                })->sortByDesc('id')->first();

                if (!$empWindow && $emp->branch_id) {
                    $empWindow = $timeWindows->filter(function ($w) use ($emp, $dStr) {
                        return $w->company_id == $emp->company_id
                            && empty($w->branch_id)
                            && (empty($w->start_date) || $w->start_date <= $dStr)
                            && (empty($w->end_date) || $w->end_date >= $dStr);
                    })->sortByDesc('id')->first();
                }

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

                $isSpecialWorkingDay = false;
                if (isset($workingDaysData[$dStr])) {
                    foreach ($workingDaysData[$dStr] as $n) {
                        $cMatch = empty($n->target_company_id) || $n->target_company_id == $emp->company_id;
                        $bMatch = empty($n->target_branch_id) || ($n->target_branch_id == 'HO' ? empty($emp->branch_id) : $n->target_branch_id == $emp->branch_id);
                        if ($cMatch && $bMatch) {
                            $isSpecialWorkingDay = true;
                            break;
                        }
                    }
                }

                $isWeeklyOff = (strtolower($dateObj->format('l')) === strtolower($effectiveOffDay));
                $isHoliday   = isset($holidayDates[$dStr]);
                if ($isSpecialWorkingDay) {
                    $isWeeklyOff = false;
                    $isHoliday   = false;
                }

                // Approved leave match on this date
                $matchedLeave = null;
                $leaveType    = 'L';
                if ($empLeaves->isNotEmpty()) {
                    foreach ($empLeaves as $lv) {
                        if (!empty($lv->is_custom_date)) {
                            $cDates = is_array($lv->approved_custom_dates) ? $lv->approved_custom_dates : json_decode((string) $lv->approved_custom_dates, true);
                            if (is_array($cDates) && in_array($dStr, $cDates, true)) {
                                $matchedLeave = $lv;
                                if (($lv->application_type ?? '') === 'Short Leave') {
                                    $leaveType = 'SL';
                                }
                                break;
                            }
                        } else {
                            if (empty($lv->approved_start_datetime) || empty($lv->approved_end_datetime)) {
                                continue;
                            }
                            $lStart = Carbon::parse($lv->approved_start_datetime)->format('Y-m-d');
                            $lEnd   = Carbon::parse($lv->approved_end_datetime)->format('Y-m-d');
                            if ($dStr >= $lStart && $dStr <= $lEnd) {
                                $matchedLeave = $lv;
                                if (($lv->application_type ?? '') === 'Short Leave') {
                                    $leaveType = 'SL';
                                }
                                break;
                            }
                        }
                    }
                }
                $onLeave = ($matchedLeave !== null);

                $attRow  = $empAtt->has($dStr) ? $empAtt->get($dStr) : null;
                $inTime  = ($attRow && !empty($attRow->login_time)) ? date('h:i A', strtotime($attRow->login_time)) : null;
                $outTime = ($attRow && !empty($attRow->logout_time)) ? date('h:i A', strtotime($attRow->logout_time)) : null;

                $status = 'A';
                $remark = '';

                if ($dateObj->lt($joinDate)) {
                    $status = 'N/A';
                    $remark = 'Before Joining';
                } elseif ($leaveDate && ($isTransferred ? $dateObj->gte($leaveDate) : $dateObj->gt($leaveDate))) {
                    $status = 'N/A';
                    $remark = $isTransferred ? 'Transferred' : 'After Leaving';
                } elseif ($empCorr->has($dStr)) {
                    $corr   = $empCorr->get($dStr);
                    $status = strtoupper((string) $corr->corrected_status);
                    $remark = 'Corrected: ' . ($corr->reason ?? '');

                    if ($status === 'P') {
                        $stats['present']++;
                    } elseif ($status === 'LT') {
                        $stats['present']++;
                        $stats['late']++;
                    } elseif ($status === 'HD') {
                        $stats['half_day']++;
                    } elseif ($status === 'L' || $status === 'SL') {
                        $stats['leave']++;
                    } elseif ($status === 'A') {
                        $stats['absent']++;
                    }
                } elseif ($attRow) {
                    if (!empty($attRow->is_on_duty) && ($attRow->hr_verification_status ?? '') === 'pending') {
                        $status = 'OD';
                        $remark = $attRow->punch_reason ?: 'On Duty (Pending Verification)';
                        $stats['od']++;
                    } elseif ($isWeeklyOff || $isHoliday) {
                        $status = 'ED';
                        $remark = 'Extra Day';
                        $stats['extra_day']++;
                        $stats['present']++;
                    } elseif (!empty($attRow->login_time) && empty($attRow->logout_time)) {
                        if ($dStr === $todayStr) {
                            $isLateToday = false;
                            if ($empWindow) {
                                $lateLimit = !empty($empWindow->late_time)
                                    ? Carbon::parse($dStr . ' ' . $empWindow->late_time)
                                    : Carbon::parse($dStr . ' ' . $empWindow->login_start)->addMinutes(60);
                                if (Carbon::parse($dStr . ' ' . $attRow->login_time)->gt($lateLimit)) {
                                    $isLateToday = true;
                                }
                            } elseif (!empty($attRow->is_late_punch)) {
                                $isLateToday = true;
                            }

                            if ($isLateToday) $lateCount++;
                            if ($onLeave && $leaveType === 'SL') {
                                $status = 'SL';
                                $remark = 'Short Leave (In-Office)';
                                $stats['leave']++;
                            } elseif ($isLateToday) {
                                $status = 'LT';
                                $remark = 'Late In-Office (Active)';
                                $stats['late']++;
                                $stats['present']++;
                            } else {
                                $status = 'P';
                                $remark = 'Present In-Office';
                                $stats['present']++;
                            }
                        } else {
                            if ($onLeave && $leaveType === 'SL') {
                                $status = 'SL';
                                $remark = 'Short Leave';
                                $stats['leave']++;
                            } else {
                                $status = 'HD';
                                $remark = 'Missed Punch-Out';
                                $stats['half_day']++;
                            }
                        }
                    } elseif (empty($attRow->login_time) && !empty($attRow->logout_time)) {
                        if ($onLeave && $leaveType === 'SL') {
                            $status = 'SL';
                            $remark = 'Short Leave';
                            $stats['leave']++;
                        } else {
                            $status = 'HD';
                            $remark = 'Missed Punch-In';
                            $stats['half_day']++;
                        }
                    } elseif (empty($attRow->login_time) && empty($attRow->logout_time)) {
                        $status = 'A';
                        $remark = 'No Punch';
                        $stats['absent']++;
                    } else {
                        $isLateIn = false;
                        if ($empWindow) {
                            $lateLimit = !empty($empWindow->late_time)
                                ? Carbon::parse($dStr . ' ' . $empWindow->late_time)
                                : Carbon::parse($dStr . ' ' . $empWindow->login_start)->addMinutes(60);
                            if (Carbon::parse($dStr . ' ' . $attRow->login_time)->gt($lateLimit)) {
                                $isLateIn = true;
                            }
                        } elseif (!empty($attRow->is_late_punch)) {
                            $isLateIn = true;
                        }

                        $minHoursRaw = $empWindow ? $empWindow->min_working_hours : 8.25;
                        $minHours = (strpos((string) $minHoursRaw, ':') !== false)
                            ? (int) explode(':', (string) $minHoursRaw)[0] + ((int) explode(':', (string) $minHoursRaw)[1] / 60)
                            : (float) $minHoursRaw;

                        $in  = Carbon::parse($dStr . ' ' . $attRow->login_time);
                        $out = Carbon::parse($dStr . ' ' . $attRow->logout_time);
                        $diffSeconds = $out->timestamp - $in->timestamp;
                        if ($diffSeconds < 0) {
                            $out->addDay();
                            $diffSeconds = $out->timestamp - $in->timestamp;
                        }
                        $workedMins = round($diffSeconds / 60);

                        $isShortHours = $isEarlyOffToday ? false : ($workedMins < ($minHours * 60));
                        if ($onLeave && $leaveType === 'SL') $isShortHours = false;

                        $hasLateMark = $isLateIn || $isShortHours;
                        if ($hasLateMark) $lateCount++;

                        if ($hasLateMark && $lateCount > 0 && ($lateCount % 4 === 0)) {
                            $status = 'A';
                            $remark = 'Absent (4th Late Penalty)';
                            $stats['absent']++;
                        } elseif ($onLeave && $leaveType === 'SL') {
                            $status = 'SL';
                            $remark = 'Worked on Short Leave';
                            $stats['leave']++;
                        } elseif ($hasLateMark) {
                            $status = 'LT';
                            $remark = $isShortHours ? 'Short Working Hrs' : 'Late Punch In';
                            $stats['late']++;
                            $stats['present']++;
                        } else {
                            $status = 'P';
                            $remark = 'On Time';
                            $stats['present']++;
                        }
                    }
                } elseif ($onLeave) {
                    $status = $leaveType === 'SL' ? 'SL' : 'L';
                    $remark = $leaveType === 'SL' ? 'Approved Short Leave' : 'Approved Leave';
                    $stats['leave']++;
                } elseif ($isWeeklyOff) {
                    $status = 'WO';
                    $remark = 'Weekly Off';
                } elseif ($isHoliday) {
                    $status = 'HO';
                    $remark = 'Holiday';
                } else {
                    $status = 'A';
                    $remark = 'Absent';
                    $stats['absent']++;
                }

                // Collect leave application row for Leave Drilldown
                if ($onLeave && $matchedLeave && in_array($status, ['L', 'SL'], true)) {
                    $lvKey = $emp->id . '_' . $matchedLeave->id;
                    if (!isset($leaveRowsMap[$lvKey])) {
                        $leaveRowsMap[$lvKey] = [
                            'leave_id'          => (int) $matchedLeave->id,
                            'employee_id'       => (int) $emp->id,
                            'employee_code'     => (string) ($emp->member_id ?? '-'),
                            'employee_name'     => (string) ($emp->full_name ?? 'N/A'),
                            'department'        => (string) ($deptMap[$emp->department_id] ?? '-'),
                            'designation'       => (string) ($desigMap[$emp->designation_id] ?? '-'),
                            'mobile'            => (string) ($emp->contact_no ?? '-'),
                            'company_code'      => (string) ($compMap[$emp->company_id] ?? ''),
                            'branch_name'       => $emp->branch_id ? (string) ($branchMap[$emp->branch_id] ?? 'Branch') : 'HO',
                            'application_type'  => (string) ($matchedLeave->application_type ?? 'Leave'),
                            'approved_duration' => $matchedLeave->approved_duration ?? $matchedLeave->duration ?? 1,
                            'reason'            => trim((string) ($matchedLeave->reason ?? '')),
                            'remarks'           => trim((string) ($matchedLeave->remarks ?? '')),
                            'applied_to'        => (string) ($matchedLeave->applied_to ?? '-'),
                            'status'            => strtolower((string) ($matchedLeave->status ?? 'approved')),
                            'user_type'         => 'employee',
                            'matched_dates'     => [],
                        ];
                    }
                    $leaveRowsMap[$lvKey]['matched_dates'][] = Carbon::parse($dStr)->format('d M Y');
                } elseif ($status === 'L' || $status === 'SL') {
                    $lvKey = $emp->id . '_corr_' . $dStr;
                    $leaveRowsMap[$lvKey] = [
                        'leave_id'          => null,
                        'employee_id'       => (int) $emp->id,
                        'employee_code'     => (string) ($emp->member_id ?? '-'),
                        'employee_name'     => (string) ($emp->full_name ?? 'N/A'),
                        'department'        => (string) ($deptMap[$emp->department_id] ?? '-'),
                        'designation'       => (string) ($desigMap[$emp->designation_id] ?? '-'),
                        'mobile'            => (string) ($emp->contact_no ?? '-'),
                        'company_code'      => (string) ($compMap[$emp->company_id] ?? ''),
                        'branch_name'       => $emp->branch_id ? (string) ($branchMap[$emp->branch_id] ?? 'Branch') : 'HO',
                        'application_type'  => $status === 'SL' ? 'Short Leave (Corrected)' : 'Leave (Corrected)',
                        'approved_duration' => $status === 'SL' ? 0.5 : 1,
                        'reason'            => $remark,
                        'remarks'           => '',
                        'applied_to'        => 'HR Correction',
                        'status'            => 'approved',
                        'user_type'         => 'employee',
                        'matched_dates'     => [Carbon::parse($dStr)->format('d M Y')],
                    ];
                }

                $rawRecords[$dStr] = [
                    'status' => $status,
                    'remark' => $remark,
                    'in'     => $inTime,
                    'out'    => $outTime,
                ];
            }

            // Sandwich Rule Check
            $dateKeys = array_keys($rawRecords);
            $penaltyStatuses = ['A', 'L', 'SL', 'HD'];
            for ($i = 0; $i < count($dateKeys); $i++) {
                $dStr = $dateKeys[$i];
                if ($rawRecords[$dStr]['status'] === 'WO' || $rawRecords[$dStr]['status'] === 'HO') {
                    if (!empty($rawRecords[$dStr]['in'])) {
                        continue;
                    }
                    $prevStatus = 'P';
                    for ($p = $i - 1; $p >= 0; $p--) {
                        $ps = $rawRecords[$dateKeys[$p]]['status'];
                        if (!in_array($ps, ['N/A', 'WO', 'HO'], true)) {
                            $prevStatus = $ps;
                            break;
                        }
                    }
                    $nextStatus = 'P';
                    for ($n = $i + 1; $n < count($dateKeys); $n++) {
                        $ns = $rawRecords[$dateKeys[$n]]['status'];
                        if (!in_array($ns, ['N/A', 'WO', 'HO'], true)) {
                            $nextStatus = $ns;
                            break;
                        }
                    }
                    if (in_array($prevStatus, $penaltyStatuses, true) && in_array($nextStatus, $penaltyStatuses, true)) {
                        $rawRecords[$dStr]['status'] = 'A';
                        $rawRecords[$dStr]['remark'] = 'Absent (Sandwich Rule)';
                        $stats['absent']++;
                    }
                }
            }

            // Aggregate counters
            if ($stats['present'] > 0) $summary['present_employees']++;
            if ($stats['absent'] > 0) $summary['absent_employees']++;
            if ($stats['leave'] > 0) $summary['leave_employees']++;
            if ($stats['half_day'] > 0) $summary['half_day_employees']++;
            if ($stats['late'] > 0) $summary['late_employees']++;
            if ($stats['od'] > 0) $summary['od_employees']++;

            $summary['present_days'] += $stats['present'];
            $summary['absent_days']  += $stats['absent'];
            $summary['leave_days']   += $stats['leave'];
            $summary['half_days']    += $stats['half_day'];
            $summary['late_days']    += $stats['late'];
            $summary['od_days']      += $stats['od'];

            $presentDates = [];
            $lateDates    = [];
            $absentDates  = [];
            $leaveDates   = [];
            $lastRec      = null;

            foreach ($rawRecords as $dtKey => $rec) {
                $lastRec = $rec;
                $fmtDt = Carbon::parse($dtKey)->format('d M');
                if (in_array($rec['status'], ['P', 'LT', 'ED'], true)) {
                    $presentDates[] = $fmtDt;
                }
                if ($rec['status'] === 'LT') {
                    $lateDates[] = $fmtDt;
                }
                if ($rec['status'] === 'A') {
                    $absentDates[] = $fmtDt;
                } elseif (in_array($rec['status'], ['L', 'SL'], true)) {
                    $leaveDates[] = $fmtDt;
                }
            }

            $employeeRows[] = [
                'id'            => (int) $emp->id,
                'company_id'    => (int) ($emp->company_id ?? 0),
                'company_name'  => (string) ($compNameMap[$emp->company_id] ?? 'Other Company'),
                'code'          => (string) ($emp->member_id ?? '-'),
                'name'          => (string) ($emp->full_name ?? 'N/A'),
                'department'    => (string) ($deptMap[$emp->department_id] ?? '-'),
                'designation'   => (string) ($desigMap[$emp->designation_id] ?? '-'),
                'mobile'        => (string) ($emp->contact_no ?? '-'),
                'company_code'  => (string) ($compMap[$emp->company_id] ?? ''),
                'branch_name'   => $emp->branch_id ? (string) ($branchMap[$emp->branch_id] ?? 'Branch') : 'HO',
                'present_days'  => $stats['present'],
                'absent_days'   => $stats['absent'],
                'leave_days'    => $stats['leave'],
                'half_days'     => $stats['half_day'],
                'late_days'     => $stats['late'],
                'od_days'       => $stats['od'],
                'latest_status' => $lastRec ? $lastRec['status'] : 'N/A',
                'latest_remark' => $lastRec ? $lastRec['remark'] : '',
                'in_time'       => $lastRec ? ($lastRec['in'] ?: '-') : '-',
                'out_time'      => $lastRec ? ($lastRec['out'] ?: '-') : '-',
                'present_dates' => implode(', ', array_slice($presentDates, 0, 8)) . (count($presentDates) > 8 ? ' +' . (count($presentDates) - 8) : ''),
                'late_dates'    => implode(', ', array_slice($lateDates, 0, 8)) . (count($lateDates) > 8 ? ' +' . (count($lateDates) - 8) : ''),
                'absent_dates'  => implode(', ', array_slice($absentDates, 0, 8)) . (count($absentDates) > 8 ? ' +' . (count($absentDates) - 8) : ''),
                'leave_dates'   => implode(', ', array_slice($leaveDates, 0, 8)) . (count($leaveDates) > 8 ? ' +' . (count($leaveDates) - 8) : ''),
            ];
        }

        $leaveRows = array_values(array_map(function ($row) {
            $dates = $row['matched_dates'] ?? [];
            $row['dates_label'] = count($dates) > 2
                ? ($dates[0] . ' to ' . end($dates) . ' (' . count($dates) . 'd)')
                : implode(', ', $dates);
            $row['days_in_range'] = count($dates);
            return $row;
        }, $leaveRowsMap));

        return [
            'summary'       => $summary,
            'employee_rows' => $employeeRows,
            'leave_rows'    => $leaveRows,
        ];
    }

    // =========================================================================
    // OCCASIONS / CELEBRATIONS ENGINE (ALL 8 ROLES: Birthday, Work & Marriage Anniv)
    // =========================================================================
    private function collectOccasions(array $window, array $compIds, ?string $branchRaw): array
    {
        $todayCarbon = Carbon::now('Asia/Kolkata')->startOfDay();
        $todayMd     = $todayCarbon->format('m-d');
        $todayYear   = (int) $todayCarbon->format('Y');

        $rangeMdMap = [];
        $daysSpan   = max(1, $window['start']->diffInDays($window['end']) + 1);
        if ($daysSpan >= 366) {
            $cursor = $todayCarbon->copy();
            for ($i = 0; $i < 366; $i++) {
                $rangeMdMap[$cursor->format('m-d')] = (int) $cursor->format('Y');
                $cursor->addDay();
            }
        } else {
            $cursor = $window['start']->copy()->startOfDay();
            while ($cursor->lte($window['end'])) {
                $md = $cursor->format('m-d');
                if (!isset($rangeMdMap[$md])) {
                    $rangeMdMap[$md] = (int) $cursor->format('Y');
                }
                $cursor->addDay();
            }
        }

        $allCheckMds = $rangeMdMap;
        if (!isset($allCheckMds[$todayMd])) {
            $allCheckMds[$todayMd] = $todayYear;
        }

        $compMap   = DB::table('companies')->pluck('company_code', 'id');
        $branchMap = DB::table('branches')->pluck('branch_name', 'id');

        $sources = [
            [
                'role'        => 'Employee',
                'table'       => 'adm_regist',
                'name_col'    => 'full_name',
                'code_col'    => 'member_id',
                'mobile_col'  => 'contact_no',
                'status_col'  => 'emp_status',
                'dob_col'     => 'dob',
                'work_col'    => 'doj',
                'anniv_col'   => 'anniversary_date',
                'has_branch'  => true,
                'soft_delete' => false,
                'pivot_dir'   => false,
            ],
            [
                'role'        => 'Member',
                'table'       => 'members',
                'name_col'    => 'member_name',
                'code_col'    => 'member_id',
                'mobile_col'  => 'mobile',
                'status_col'  => 'status',
                'dob_col'     => 'dob',
                'work_col'    => 'doj',
                'anniv_col'   => 'date_of_anniversary',
                'has_branch'  => true,
                'soft_delete' => true,
                'pivot_dir'   => false,
            ],
            [
                'role'        => 'Customer',
                'table'       => 'customers',
                'name_col'    => 'customer_name',
                'code_col'    => 'customer_id',
                'mobile_col'  => 'customer_mobile',
                'status_col'  => 'status',
                'dob_col'     => 'dob',
                'work_col'    => null,
                'anniv_col'   => 'date_of_anniversary',
                'has_branch'  => true,
                'soft_delete' => true,
                'pivot_dir'   => false,
            ],
            [
                'role'        => 'Landowner',
                'table'       => 'landowners',
                'name_col'    => 'land_owner_name',
                'code_col'    => 'land_owner_id',
                'mobile_col'  => 'mobile1',
                'status_col'  => 'status',
                'dob_col'     => 'lo_dob',
                'work_col'    => null,
                'anniv_col'   => 'anniversary_date',
                'has_branch'  => true,
                'soft_delete' => true,
                'pivot_dir'   => false,
            ],
            [
                'role'        => 'Agent',
                'table'       => 'agents',
                'name_col'    => 'full_name',
                'code_col'    => 'agent_id',
                'mobile_col'  => 'contact_no',
                'status_col'  => 'agent_status',
                'dob_col'     => 'dob',
                'work_col'    => 'joining_date',
                'anniv_col'   => 'anniversary_date',
                'has_branch'  => true,
                'soft_delete' => true,
                'pivot_dir'   => false,
            ],
            [
                'role'        => 'Vendor',
                'table'       => 'vendors',
                'name_col'    => 'full_name',
                'code_col'    => 'vendor_id',
                'mobile_col'  => 'contact_no',
                'status_col'  => 'vendor_status',
                'dob_col'     => 'dob',
                'work_col'    => null,
                'anniv_col'   => 'anniversary_date',
                'has_branch'  => true,
                'soft_delete' => true,
                'pivot_dir'   => false,
            ],
            [
                'role'        => 'Director',
                'table'       => 'directors',
                'name_col'    => 'full_name',
                'code_col'    => 'director_id',
                'mobile_col'  => 'contact_no',
                'status_col'  => 'status',
                'dob_col'     => 'dob',
                'work_col'    => 'doj',
                'anniv_col'   => 'anniversary_date',
                'has_branch'  => false,
                'soft_delete' => true,
                'pivot_dir'   => true,
            ],
            [
                'role'        => 'CEO',
                'table'       => 'super_admins',
                'name_col'    => 'full_name',
                'code_col'    => 'ceo_id',
                'mobile_col'  => 'contact_no',
                'status_col'  => 'status',
                'dob_col'     => 'dob',
                'work_col'    => 'doj',
                'anniv_col'   => 'anniversary_date',
                'has_branch'  => false,
                'soft_delete' => true,
                'pivot_dir'   => false,
            ],
        ];

        $todayItems = [];
        $rangeItems = [];
        $seenKeys   = [];

        foreach ($sources as $src) {
            $tbl = $src['table'];
            if (!Schema::hasTable($tbl)) {
                continue;
            }

            $hasDob   = $src['dob_col'] && Schema::hasColumn($tbl, $src['dob_col']);
            $hasWork  = $src['work_col'] && Schema::hasColumn($tbl, $src['work_col']);
            $hasAnniv = $src['anniv_col'] && Schema::hasColumn($tbl, $src['anniv_col']);

            if (!$hasDob && !$hasWork && !$hasAnniv) {
                continue;
            }

            $selectCols = ['id', $src['name_col'] . ' as person_name'];
            if (Schema::hasColumn($tbl, $src['code_col'])) {
                $selectCols[] = $src['code_col'] . ' as person_code';
            }
            if (Schema::hasColumn($tbl, $src['mobile_col'])) {
                $selectCols[] = $src['mobile_col'] . ' as person_mobile';
            }
            $hasCompCol = Schema::hasColumn($tbl, 'company_id');
            if ($hasCompCol) {
                $selectCols[] = 'company_id';
            }
            $hasBrCol = $src['has_branch'] && Schema::hasColumn($tbl, 'branch_id');
            if ($hasBrCol) {
                $selectCols[] = 'branch_id';
            }
            if ($hasDob) $selectCols[] = $src['dob_col'] . ' as raw_dob';
            if ($hasWork) $selectCols[] = $src['work_col'] . ' as raw_work';
            if ($hasAnniv) $selectCols[] = $src['anniv_col'] . ' as raw_anniv';

            $q = DB::table($tbl)->select($selectCols);

            if ($src['soft_delete'] && Schema::hasColumn($tbl, 'deleted_at')) {
                $q->whereNull('deleted_at');
            }
            if (Schema::hasColumn($tbl, $src['status_col'])) {
                $q->whereRaw("LOWER(COALESCE({$src['status_col']}, '')) = 'active'");
            }

            if ($src['pivot_dir'] && !empty($compIds) && Schema::hasTable('company_director')) {
                $dirIds = DB::table('company_director')->whereIn('company_id', $compIds)->pluck('director_id')->filter()->unique()->toArray();
                $q->where(function ($sub) use ($compIds, $dirIds, $hasCompCol) {
                    if ($hasCompCol) {
                        $sub->whereIn('company_id', $compIds);
                    }
                    if (!empty($dirIds)) {
                        $sub->orWhereIn('id', $dirIds);
                    }
                });
            } elseif ($hasCompCol && !empty($compIds)) {
                $q->whereIn('company_id', $compIds);
            }

            if ($hasBrCol && $branchRaw !== null && $branchRaw !== '' && $branchRaw !== 'all') {
                if ($branchRaw === 'HO' || str_starts_with($branchRaw, 'HO_')) {
                    $q->where(function ($sub) {
                        $sub->whereNull('branch_id')->orWhere('branch_id', '')->orWhere('branch_id', 0);
                    });
                } else {
                    $q->where('branch_id', (int) $branchRaw);
                }
            }

            $q->where(function ($sub) use ($hasDob, $hasWork, $hasAnniv, $src) {
                if ($hasDob) $sub->orWhereNotNull($src['dob_col']);
                if ($hasWork) $sub->orWhereNotNull($src['work_col']);
                if ($hasAnniv) $sub->orWhereNotNull($src['anniv_col']);
            });

            $records = $q->get();

            foreach ($records as $r) {
                $name = trim((string) ($r->person_name ?? ''));
                if ($name === '') {
                    continue;
                }
                $code   = trim((string) ($r->person_code ?? ('#' . $r->id)));
                $mobile = trim((string) ($r->person_mobile ?? '')) ?: '-';
                $cCode  = ($hasCompCol && !empty($r->company_id)) ? (string) ($compMap[$r->company_id] ?? '') : '';
                $bName  = ($hasBrCol && !empty($r->branch_id)) ? (string) ($branchMap[$r->branch_id] ?? 'Branch') : 'HO';

                $checks = [];
                if ($hasDob && !empty($r->raw_dob)) {
                    $checks[] = ['key' => 'birthday', 'label' => 'Birthday', 'raw' => $r->raw_dob, 'require_past_year' => false];
                }
                if ($hasWork && !empty($r->raw_work)) {
                    $checks[] = ['key' => 'work_anniversary', 'label' => 'Work Anniversary', 'raw' => $r->raw_work, 'require_past_year' => true];
                }
                if ($hasAnniv && !empty($r->raw_anniv)) {
                    $checks[] = ['key' => 'marriage_anniversary', 'label' => 'Marriage Anniversary', 'raw' => $r->raw_anniv, 'require_past_year' => false];
                }

                foreach ($checks as $chk) {
                    $rawStr = trim((string) $chk['raw']);
                    if ($rawStr === '' || str_starts_with($rawStr, '0000-00-00')) {
                        continue;
                    }
                    try {
                        $dt = Carbon::parse($rawStr);
                    } catch (\Throwable $e) {
                        continue;
                    }

                    $md = $dt->format('m-d');
                    if (!isset($allCheckMds[$md])) {
                        continue;
                    }

                    $dedupeKey = $src['role'] . '|' . strtolower($code ?: $name) . '|' . $chk['key'] . '|' . $md;
                    if (isset($seenKeys[$dedupeKey])) {
                        continue;
                    }
                    $seenKeys[$dedupeKey] = true;

                    $occYear  = (int) $allCheckMds[$md];
                    $origYear = (int) $dt->format('Y');
                    $years    = max(0, $occYear - $origYear);

                    if ($chk['require_past_year'] && $years < 1) {
                        continue;
                    }

                    $isToday    = ($md === $todayMd);
                    $inRange    = isset($rangeMdMap[$md]);
                    $occDateStr = sprintf('%04d-%s', $occYear, $md);

                    $item = [
                        'name'          => $name,
                        'code'          => $code,
                        'role'          => $src['role'],
                        'occasion_key'  => $chk['key'],
                        'occasion'      => $chk['label'],
                        'date_label'    => $dt->format('d M'),
                        'md_sort'       => $md,
                        'occ_date'      => $occDateStr,
                        'original_date' => $dt->format('d M Y'),
                        'years'         => $years,
                        'is_today'      => $isToday,
                        'mobile'        => $mobile,
                        'company_code'  => $cCode,
                        'branch_name'   => $bName,
                    ];

                    if ($isToday) {
                        $todayItems[] = $item;
                    }
                    if ($inRange) {
                        $rangeItems[] = $item;
                    }
                }
            }
        }

        $sorter = function (array $a, array $b): int {
            if ($a['is_today'] !== $b['is_today']) {
                return $a['is_today'] ? -1 : 1;
            }
            $cmp = strcmp($a['occ_date'], $b['occ_date']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcasecmp($a['name'], $b['name']);
        };

        usort($todayItems, $sorter);
        usort($rangeItems, $sorter);

        $countsByType = ['birthday' => 0, 'work_anniversary' => 0, 'marriage_anniversary' => 0];
        foreach ($rangeItems as $it) {
            if (isset($countsByType[$it['occasion_key']])) {
                $countsByType[$it['occasion_key']]++;
            }
        }

        return [
            'today_label'    => $todayCarbon->format('d M Y'),
            'today_count'    => count($todayItems),
            'range_count'    => count($rangeItems),
            'counts_by_type' => $countsByType,
            'today_items'    => $todayItems,
            'range_items'    => $rangeItems,
        ];
    }

    // =========================================================================
    // 1. INIT CONTEXT (Role-Scoped Companies, Branches & Action Rights)
    // =========================================================================
    public function initContext(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$this->canAccessExecutiveDashboard($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $canAll = (bool) ($context->is_god || $context->can_select_all_companies);
        $allowedIds = $canAll ? [] : $this->getAllowedCompanyIds($context);

        $compQuery = DB::table('companies')
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', 'active');
            })
            ->orderBy('company_name', 'asc');

        if (!$canAll) {
            $compQuery->whereIn('id', !empty($allowedIds) ? $allowedIds : [0]);
        }

        $companies = $compQuery->get(['id', 'company_name', 'company_code', 'is_head']);
        $isLockedSingle = !$canAll && $companies->count() === 1;

        $branchQuery = DB::table('branches')
            ->where('branch_status', 'active')
            ->orderBy('branch_name', 'asc');

        if (!$canAll) {
            $branchQuery->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }
        $branches = $branchQuery->get(['id', 'company_id', 'branch_name']);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'role_level'               => $context->role_level,
                'can_select_all_companies' => $canAll,
                'is_multi_company_dir'     => !$canAll && $companies->count() > 1,
                'locked_company_id'        => $isLockedSingle ? (int) $companies->first()->id : null,
                'companies'                => $companies,
                'branches'                 => $branches,
                'default_start_date'       => Carbon::now('Asia/Kolkata')->startOfMonth()->toDateString(),
                'default_end_date'         => Carbon::now('Asia/Kolkata')->toDateString(),
                'default_month'            => Carbon::now('Asia/Kolkata')->format('Y-m'),
                'can_export'               => $context->is_god || $context->is_ceo || $context->is_director || in_array('dashboard_export', $context->permissions ?? [], true),
                'actions'                  => $this->buildActionPermissions($context),
            ],
        ]);
    }

    // =========================================================================
    // 2. CORE ANALYTICS BUILDER (JSON + CSV Export)
    // =========================================================================
    private function buildAnalyticsPayload(Request $request, $context): array
    {
        $scope = $this->resolveCompanyScope($request, $context);
        if (isset($scope['error'])) {
            return $scope;
        }

        $window    = $this->resolveDateWindow($request);
        $compIds   = $scope['target_company_ids'];
        $branchRaw = $request->input('branch_id', 'all');

        // A. RECEIPT VOUCHERS (INCOME)
        $rvDateExpr = 'COALESCE(receipt_date, DATE(created_at))';

        $rvBase = DB::table('receipt_vouchers')
            ->whereNull('deleted_at')
            ->where('status', 'active');
        $this->applyCompanyAndBranchFilter($rvBase, $compIds, $branchRaw);

        $rvPeriod     = (clone $rvBase)->whereRaw("{$rvDateExpr} BETWEEN ? AND ?", [$window['start_str'], $window['end_str']]);
        $totalIncome  = (float) (clone $rvPeriod)->sum('amount');
        $totalPenalty = (float) (clone $rvPeriod)->sum('late_penalty');
        $incomeCount  = (int) (clone $rvPeriod)->count();

        $prevIncome = (float) (clone $rvBase)
            ->whereRaw("{$rvDateExpr} BETWEEN ? AND ?", [$window['prev_start'], $window['prev_end']])
            ->sum('amount');

        $incomeGrowth = $prevIncome > 0
            ? round((($totalIncome - $prevIncome) / $prevIncome) * 100, 1)
            : ($totalIncome > 0 ? 100.0 : 0.0);

        $incomeByMode = (clone $rvPeriod)
            ->selectRaw("COALESCE(NULLIF(TRIM(payment_mode), ''), 'Other') as mode, COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total")
            ->groupBy('mode')
            ->orderByDesc('total')
            ->get()
            ->map(fn($r) => [
                'mode'  => strtoupper((string) $r->mode),
                'count' => (int) $r->cnt,
                'total' => round((float) $r->total, 2),
            ])->values();

        $incomeByType = (clone $rvPeriod)
            ->selectRaw("COALESCE(NULLIF(TRIM(receipt_type), ''), 'Other') as rtype, COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total")
            ->groupBy('rtype')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn($r) => [
                'type'  => ucfirst((string) $r->rtype),
                'count' => (int) $r->cnt,
                'total' => round((float) $r->total, 2),
            ])->values();

        // B. DEBIT VOUCHERS (EXPENSE)
        $dvBase = DB::table('debit_vouchers')
            ->whereNull('deleted_at')
            ->whereIn('status', ['approved', 'active']);
        $this->applyCompanyAndBranchFilter($dvBase, $compIds, $branchRaw);

        $dvPeriod     = (clone $dvBase)->whereBetween('voucher_date', [$window['start_str'], $window['end_str']]);
        $totalExpense = (float) (clone $dvPeriod)->sum('amount');
        $expenseCount = (int) (clone $dvPeriod)->count();

        $prevExpense = (float) (clone $dvBase)
            ->whereBetween('voucher_date', [$window['prev_start'], $window['prev_end']])
            ->sum('amount');

        $expenseGrowth = $prevExpense > 0
            ? round((($totalExpense - $prevExpense) / $prevExpense) * 100, 1)
            : ($totalExpense > 0 ? 100.0 : 0.0);

        $ledgerNames = DB::table('ledgers')->pluck('ledger_name', 'ledger_code');
        $topExpenseHeads = (clone $dvPeriod)
            ->selectRaw("head_of_account, COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total")
            ->groupBy('head_of_account')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(function ($row) use ($ledgerNames) {
                return [
                    'code'  => (string) ($row->head_of_account ?? ''),
                    'head'  => strtoupper((string) ($ledgerNames[$row->head_of_account] ?? $row->head_of_account ?? 'OTHER')),
                    'count' => (int) $row->cnt,
                    'total' => round((float) $row->total, 2),
                ];
            })->values();

        // C. PROFIT / LOSS
        $netProfit = round($totalIncome - $totalExpense, 2);
        $marginPct = $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 1) : 0.0;

        // D. BOOKINGS & BOOKING UNITS
        $bkDateExpr = 'COALESCE(bookings.booking_date, DATE(bookings.created_at))';

        $bkBase = DB::table('bookings')->whereNull('bookings.deleted_at');
        $this->applyCompanyAndBranchFilter($bkBase, $compIds, $branchRaw, 'bookings.company_id', 'bookings.branch_id');

        $bkPeriod       = (clone $bkBase)->whereRaw("{$bkDateExpr} BETWEEN ? AND ?", [$window['start_str'], $window['end_str']]);
        $bkActivePeriod = (clone $bkPeriod)->where('bookings.status', '!=', 'cancelled');

        $bkConfirmedCnt = (int) (clone $bkPeriod)->where('bookings.status', 'confirmed')->count();
        $bkPendingCnt   = (int) (clone $bkPeriod)->where('bookings.status', 'pending')->count();
        $bkCancelledCnt = (int) (clone $bkPeriod)->where('bookings.status', 'cancelled')->count();
        $bkTotalActive  = $bkConfirmedCnt + $bkPendingCnt;

        $bkAllotmentCnt = (int) (clone $bkActivePeriod)->where('bookings.booking_type', 'allotment')->count();
        $bkTokenCnt     = (int) (clone $bkActivePeriod)->where('bookings.booking_type', 'token')->count();

        $bkTotalValue = (float) (clone $bkActivePeriod)
            ->selectRaw('COALESCE(SUM(CASE WHEN bookings.net_payable > 1 THEN bookings.net_payable ELSE 0 END), 0) as total_val')
            ->value('total_val');

        $bkTotalArea = (float) (clone $bkActivePeriod)->sum('bookings.total_area');

        $bkUnitsCount = (int) DB::table('booking_units')
            ->join('bookings', 'bookings.id', '=', 'booking_units.booking_id')
            ->whereNull('bookings.deleted_at')
            ->where('bookings.status', '!=', 'cancelled')
            ->whereRaw("{$bkDateExpr} BETWEEN ? AND ?", [$window['start_str'], $window['end_str']])
            ->when(!empty($compIds), fn($q) => $q->whereIn('bookings.company_id', $compIds))
            ->when($branchRaw !== null && $branchRaw !== '' && $branchRaw !== 'all', function ($q) use ($branchRaw) {
                if ($branchRaw === 'HO' || str_starts_with($branchRaw, 'HO_')) {
                    $q->where(function ($sub) {
                        $sub->whereNull('bookings.branch_id')->orWhere('bookings.branch_id', '')->orWhere('bookings.branch_id', 0);
                    });
                } else {
                    $q->where('bookings.branch_id', (int) $branchRaw);
                }
            })
            ->count();

        // E. SITE VISITS
        $svTotal      = 0;
        $svApproved   = 0;
        $svPending    = 0;
        $svRejected   = 0;
        $svWithImages = 0;
        $pendingSvAll = 0;
        $svSeriesMap  = collect();

        if (Schema::hasTable('site_visits')) {
            $svBase = DB::table('site_visits');
            $this->applyCompanyAndBranchFilter($svBase, $compIds, $branchRaw);

            $svPeriod = (clone $svBase)->whereBetween('visit_date', [$window['start_str'], $window['end_str']]);
            $svAgg = (clone $svPeriod)->selectRaw("
                COUNT(*) as total_cnt,
                SUM(CASE WHEN LOWER(COALESCE(status, '')) = 'active' THEN 1 ELSE 0 END) as active_cnt,
                SUM(CASE WHEN LOWER(COALESCE(status, '')) = 'pending' THEN 1 ELSE 0 END) as pending_cnt,
                SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('inactive', 'rejected') THEN 1 ELSE 0 END) as rejected_cnt
            ")->first();

            $svTotal    = (int) ($svAgg->total_cnt ?? 0);
            $svApproved = (int) ($svAgg->active_cnt ?? 0);
            $svPending  = (int) ($svAgg->pending_cnt ?? 0);
            $svRejected = (int) ($svAgg->rejected_cnt ?? 0);

            if ($svTotal > 0 && Schema::hasTable('site_visit_images')) {
                $svIds = (clone $svPeriod)->pluck('id')->toArray();
                if (!empty($svIds)) {
                    $svWithImages = (int) DB::table('site_visit_images')
                        ->whereIn('site_visit_id', $svIds)
                        ->distinct()
                        ->count('site_visit_id');
                }
            }

            $pendingSvAll = (int) (clone $svBase)
                ->whereRaw("LOWER(COALESCE(status, '')) = 'pending'")
                ->count();

            $dateFmtSqlSv = $window['granularity'] === 'daily' ? '%Y-%m-%d' : '%Y-%m';
            $svSeriesMap = (clone $svPeriod)
                ->selectRaw("DATE_FORMAT(visit_date, '{$dateFmtSqlSv}') as bucket, COUNT(*) as cnt")
                ->groupBy('bucket')
                ->pluck('cnt', 'bucket');
        }

        // F. ATTENDANCE & LEAVES SUMMARY (Period Scoped)
        $attendanceData = $this->computeAttendanceSummaryAndRows($window, $compIds, $branchRaw);

        // F2. COMPANY-WISE LIVE PUNCH-IN / PUNCH-OUT / LATE BOARD (Today or Selected Single Day)
        $todayCarbon = Carbon::now('Asia/Kolkata')->startOfDay();
        if ($attendanceData['summary']['is_single_day'] && $window['start']->lte($todayCarbon)) {
            $punchBoardSource  = $attendanceData['employee_rows'];
            $punchBoardDate    = $window['start']->format('d M Y');
            $punchBoardIsToday = $window['start']->isSameDay($todayCarbon);
        } else {
            $todayOnlyData = $this->computeAttendanceSummaryAndRows(
                ['start' => $todayCarbon->copy(), 'end' => $todayCarbon->copy()],
                $compIds,
                $branchRaw
            );
            $punchBoardSource  = $todayOnlyData['employee_rows'];
            $punchBoardDate    = $todayCarbon->format('d M Y');
            $punchBoardIsToday = true;
        }

        $statusPriority = ['LT' => 1, 'P' => 2, 'ED' => 3, 'OD' => 4, 'HD' => 5, 'SL' => 6, 'L' => 7, 'A' => 8, 'WO' => 9, 'HO' => 10, 'N/A' => 11];
        $companyPunchGroups = [];

        foreach ($punchBoardSource as $er) {
            if (($er['latest_status'] ?? 'N/A') === 'N/A') {
                continue;
            }
            $cid = (int) ($er['company_id'] ?? 0);
            if (!isset($companyPunchGroups[$cid])) {
                $companyPunchGroups[$cid] = [
                    'company_id'   => $cid,
                    'company_name' => $er['company_name'] ?: 'Company',
                    'company_code' => $er['company_code'] ?: '',
                    'total'        => 0,
                    'present'      => 0,
                    'late'         => 0,
                    'absent'       => 0,
                    'leave'        => 0,
                    'half_day'     => 0,
                    'rows'         => [],
                ];
            }
            $st = $er['latest_status'];
            $companyPunchGroups[$cid]['total']++;
            if (in_array($st, ['P', 'LT', 'ED'], true)) $companyPunchGroups[$cid]['present']++;
            if ($st === 'LT') $companyPunchGroups[$cid]['late']++;
            if ($st === 'A') $companyPunchGroups[$cid]['absent']++;
            if (in_array($st, ['L', 'SL'], true)) $companyPunchGroups[$cid]['leave']++;
            if ($st === 'HD') $companyPunchGroups[$cid]['half_day']++;

            $companyPunchGroups[$cid]['rows'][] = [
                'id'          => $er['id'],
                'code'        => $er['code'],
                'name'        => $er['name'],
                'designation' => $er['designation'],
                'branch_name' => $er['branch_name'],
                'status'      => $st,
                'in_time'     => $er['in_time'],
                'out_time'    => $er['out_time'],
                'remark'      => $er['latest_remark'],
                'mobile'      => $er['mobile'],
            ];
        }

        foreach ($companyPunchGroups as &$grp) {
            usort($grp['rows'], function ($a, $b) use ($statusPriority) {
                $pa = $statusPriority[$a['status']] ?? 99;
                $pb = $statusPriority[$b['status']] ?? 99;
                return ($pa <=> $pb) ?: strcasecmp($a['name'], $b['name']);
            });
        }
        unset($grp);
        usort($companyPunchGroups, fn($a, $b) => strcasecmp($a['company_name'], $b['company_name']));

        // G. OCCASIONS / CELEBRATIONS (Today + Selected Range across all 8 roles)
        $occasionsData = $this->collectOccasions($window, $compIds, $branchRaw);

        // H. TIME-SERIES CHARTS
        $dateFmtSql = $window['granularity'] === 'daily' ? '%Y-%m-%d' : '%Y-%m';

        $rvSeriesMap = (clone $rvPeriod)
            ->selectRaw("DATE_FORMAT({$rvDateExpr}, '{$dateFmtSql}') as bucket, COALESCE(SUM(amount), 0) as total")
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $dvSeriesMap = (clone $dvPeriod)
            ->selectRaw("DATE_FORMAT(voucher_date, '{$dateFmtSql}') as bucket, COALESCE(SUM(amount), 0) as total")
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $bkSeriesMap = (clone $bkActivePeriod)
            ->selectRaw("DATE_FORMAT({$bkDateExpr}, '{$dateFmtSql}') as bucket, COUNT(*) as cnt")
            ->groupBy('bucket')
            ->pluck('cnt', 'bucket');

        $chartLabels     = [];
        $chartIncome     = [];
        $chartExpense    = [];
        $chartProfit     = [];
        $chartBookings   = [];
        $chartSiteVisits = [];
        $seriesRows      = [];

        if ($window['granularity'] === 'daily') {
            $cursor = $window['start']->copy();
            while ($cursor->lte($window['end'])) {
                $key = $cursor->format('Y-m-d');
                $lbl = $cursor->format('d M');
                $inc = round((float) ($rvSeriesMap[$key] ?? 0), 2);
                $exp = round((float) ($dvSeriesMap[$key] ?? 0), 2);
                $net = round($inc - $exp, 2);
                $bkc = (int) ($bkSeriesMap[$key] ?? 0);
                $svc = (int) ($svSeriesMap[$key] ?? 0);

                $chartLabels[]     = $lbl;
                $chartIncome[]     = $inc;
                $chartExpense[]    = $exp;
                $chartProfit[]     = $net;
                $chartBookings[]   = $bkc;
                $chartSiteVisits[] = $svc;
                $seriesRows[]      = ['period' => $cursor->format('d-m-Y'), 'income' => $inc, 'expense' => $exp, 'net' => $net, 'bookings' => $bkc, 'site_visits' => $svc];
                $cursor->addDay();
            }
        } else {
            $cursor   = $window['start']->copy()->startOfMonth();
            $endMonth = $window['end']->copy()->startOfMonth();
            while ($cursor->lte($endMonth)) {
                $key = $cursor->format('Y-m');
                $lbl = $cursor->format('M Y');
                $inc = round((float) ($rvSeriesMap[$key] ?? 0), 2);
                $exp = round((float) ($dvSeriesMap[$key] ?? 0), 2);
                $net = round($inc - $exp, 2);
                $bkc = (int) ($bkSeriesMap[$key] ?? 0);
                $svc = (int) ($svSeriesMap[$key] ?? 0);

                $chartLabels[]     = $lbl;
                $chartIncome[]     = $inc;
                $chartExpense[]    = $exp;
                $chartProfit[]     = $net;
                $chartBookings[]   = $bkc;
                $chartSiteVisits[] = $svc;
                $seriesRows[]      = ['period' => $lbl, 'income' => $inc, 'expense' => $exp, 'net' => $net, 'bookings' => $bkc, 'site_visits' => $svc];
                $cursor->addMonth();
            }
        }

        // I. ALL ENTITIES (Active / Inactive / Pending / Total)
        $empStats  = $this->buildEntityCounts('adm_regist', 'emp_status', $compIds, $branchRaw, false);
        $memStats  = $this->buildEntityCounts('members', 'status', $compIds, $branchRaw, true);
        $loStats   = $this->buildEntityCounts('landowners', 'status', $compIds, $branchRaw, true);
        $agStats   = $this->buildEntityCounts('agents', 'agent_status', $compIds, $branchRaw, true);
        $custStats = $this->buildEntityCounts('customers', 'status', $compIds, $branchRaw, true);
        $vendStats = $this->buildEntityCounts('vendors', 'vendor_status', $compIds, $branchRaw, true);

        // J. PENDING APPROVALS (11 MODULES)
        $pendingDvQ = DB::table('debit_vouchers')->whereNull('deleted_at')->where('status', 'pending');
        $this->applyCompanyAndBranchFilter($pendingDvQ, $compIds, $branchRaw);
        $pendingDv = (int) $pendingDvQ->count();

        $pendingRvQ = DB::table('receipt_vouchers')->whereNull('deleted_at')->where('status', 'pending');
        $this->applyCompanyAndBranchFilter($pendingRvQ, $compIds, $branchRaw);
        $pendingRv = (int) $pendingRvQ->count();

        $pendingBkAll = (int) (clone $bkBase)->where('bookings.status', 'pending')->count();

        $pendingLeaves = 0;
        if (Schema::hasTable('leave_applications')) {
            $plQ = DB::table('leave_applications')->where('status', 'pending');
            if (Schema::hasColumn('leave_applications', 'deleted_at')) {
                $plQ->whereNull('deleted_at');
            }
            $this->applyCompanyAndBranchFilter($plQ, $compIds, $branchRaw);
            $pendingLeaves = (int) $plQ->count();
        }

        $pendingBreakdown = [
            'debit_vouchers'   => $pendingDv,
            'receipt_vouchers' => $pendingRv,
            'bookings'         => $pendingBkAll,
            'site_visits'      => $pendingSvAll,
            'leaves'           => $pendingLeaves,
            'employees'        => $empStats['pending'],
            'members'          => $memStats['pending'],
            'landowners'       => $loStats['pending'],
            'agents'           => $agStats['pending'],
            'customers'        => $custStats['pending'],
            'vendors'          => $vendStats['pending'],
        ];

        // K. COMPANY-WISE SUMMARY
        $companyBreakdown = [];
        if (count($compIds) !== 1) {
            $compLookupQ = DB::table('companies')
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', 'active');
                })
                ->orderBy('company_name');
            if (!empty($compIds)) {
                $compLookupQ->whereIn('id', $compIds);
            }
            $compList = $compLookupQ->get(['id', 'company_name', 'company_code']);

            $incByComp = (clone $rvPeriod)->selectRaw('company_id, COALESCE(SUM(amount), 0) as total')->groupBy('company_id')->pluck('total', 'company_id');
            $expByComp = (clone $dvPeriod)->selectRaw('company_id, COALESCE(SUM(amount), 0) as total')->groupBy('company_id')->pluck('total', 'company_id');
            $bkByComp  = (clone $bkActivePeriod)
                ->selectRaw('bookings.company_id, COUNT(*) as cnt, COALESCE(SUM(CASE WHEN bookings.net_payable > 1 THEN bookings.net_payable ELSE 0 END), 0) as val')
                ->groupBy('bookings.company_id')
                ->get()
                ->keyBy('company_id');

            foreach ($compList as $c) {
                $ci = round((float) ($incByComp[$c->id] ?? 0), 2);
                $ce = round((float) ($expByComp[$c->id] ?? 0), 2);
                $bkRow = $bkByComp[$c->id] ?? null;
                $companyBreakdown[] = [
                    'company_id'     => (int) $c->id,
                    'company_name'   => $c->company_name,
                    'company_code'   => $c->company_code,
                    'income'         => $ci,
                    'expense'        => $ce,
                    'net'            => round($ci - $ce, 2),
                    'bookings_count' => $bkRow ? (int) $bkRow->cnt : 0,
                    'bookings_value' => $bkRow ? round((float) $bkRow->val, 2) : 0.0,
                ];
            }
        }

        return [
            'period' => [
                'mode'        => $window['mode'],
                'start_date'  => $window['start_str'],
                'end_date'    => $window['end_str'],
                'label'       => $window['label'],
                'granularity' => $window['granularity'],
            ],
            'kpis' => [
                'total_income'      => round($totalIncome, 2),
                'total_penalty'     => round($totalPenalty, 2),
                'income_count'      => $incomeCount,
                'income_growth'     => $incomeGrowth,
                'total_expense'     => round($totalExpense, 2),
                'expense_count'     => $expenseCount,
                'expense_growth'    => $expenseGrowth,
                'net_profit'        => $netProfit,
                'is_profit'         => $netProfit >= 0,
                'margin_percent'    => $marginPct,
                'pending_total'     => array_sum($pendingBreakdown),
                'pending_breakdown' => $pendingBreakdown,
            ],
            'bookings' => [
                'total_active' => $bkTotalActive,
                'confirmed'    => $bkConfirmedCnt,
                'pending'      => $bkPendingCnt,
                'cancelled'    => $bkCancelledCnt,
                'allotment'    => $bkAllotmentCnt,
                'token'        => $bkTokenCnt,
                'total_value'  => round($bkTotalValue, 2),
                'total_area'   => round($bkTotalArea, 2),
                'units_count'  => $bkUnitsCount,
            ],
            'site_visits' => [
                'total'       => $svTotal,
                'approved'    => $svApproved,
                'pending'     => $svPending,
                'rejected'    => $svRejected,
                'with_images' => $svWithImages,
            ],
            'attendance' => $attendanceData['summary'],
            'today_punch_board' => [
                'date_label' => $punchBoardDate,
                'is_today'   => $punchBoardIsToday,
                'companies'  => array_values($companyPunchGroups),
            ],
            'occasions' => [
                'today_label'    => $occasionsData['today_label'],
                'today_count'    => $occasionsData['today_count'],
                'range_count'    => $occasionsData['range_count'],
                'counts_by_type' => $occasionsData['counts_by_type'],
                'today_items'    => array_slice($occasionsData['today_items'], 0, 25),
                'range_items'    => array_slice($occasionsData['range_items'], 0, 40),
            ],
            'workforce' => [
                'employees' => $empStats,
                'members'   => $memStats,
            ],
            'entities' => [
                'employees'  => $empStats,
                'members'    => $memStats,
                'landowners' => $loStats,
                'agents'     => $agStats,
                'customers'  => $custStats,
                'vendors'    => $vendStats,
            ],
            'charts' => [
                'labels'      => $chartLabels,
                'income'      => $chartIncome,
                'expense'     => $chartExpense,
                'profit'      => $chartProfit,
                'bookings'    => $chartBookings,
                'site_visits' => $chartSiteVisits,
            ],
            'series_rows'       => $seriesRows,
            'income_by_mode'    => $incomeByMode,
            'income_by_type'    => $incomeByType,
            'top_expense_heads' => $topExpenseHeads,
            'company_breakdown' => $companyBreakdown,
        ];
    }

    // 3. LIVE DASHBOARD JSON ENDPOINT
    public function analytics(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$this->canAccessExecutiveDashboard($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $result = $this->buildAnalyticsPayload($request, $context);
        if (isset($result['error'])) {
            return response()->json(['status' => 'error', 'message' => $result['error']], $result['status'] ?? 403);
        }

        return response()->json(['status' => 'success', 'data' => $result]);
    }

    // =========================================================================
    // 4. INTERACTIVE DRILLDOWN MODAL API
    // Types: income | expense | bookings | site_visits | attendance_present |
    //        attendance_late | attendance_absent | attendance_leave | leaves |
    //        occasions | employees | members | landowners | agents | customers | vendors
    // =========================================================================
    public function drilldown(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$this->canAccessExecutiveDashboard($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access!'], 403);
        }

        $scope = $this->resolveCompanyScope($request, $context);
        if (isset($scope['error'])) {
            return response()->json(['status' => 'error', 'message' => $scope['error']], $scope['status'] ?? 403);
        }

        $type        = strtolower(trim((string) $request->input('type', 'income')));
        $onlyPending = $request->boolean('only_pending');
        $window      = $this->resolveDateWindow($request);
        $compIds     = $scope['target_company_ids'];
        $branchRaw   = $request->input('branch_id', 'all');
        $headCode    = trim((string) $request->input('head_code', ''));
        $actions     = $this->buildActionPermissions($context);

        $compMap   = DB::table('companies')->pluck('company_code', 'id');
        $branchMap = DB::table('branches')->pluck('branch_name', 'id');

        // ------------------------------------------------------------------
        // A. ATTENDANCE DRILLDOWNS (Present | Late | Absent | On Leave)
        // ------------------------------------------------------------------
        if (in_array($type, ['attendance_present', 'attendance_late', 'attendance_absent', 'attendance_leave'], true)) {
            $attData = $this->computeAttendanceSummaryAndRows($window, $compIds, $branchRaw);

            if ($type === 'attendance_leave') {
                $rows = $attData['leave_rows'];
                return response()->json([
                    'status' => 'success',
                    'data'   => [
                        'type'         => 'attendance_leave',
                        'only_pending' => false,
                        'title'        => 'Employees On Approved Leave',
                        'period_label' => $attData['summary']['evaluated_label'],
                        'rows'         => $rows,
                        'summary'      => [
                            'count'           => count($rows),
                            'leave_employees' => $attData['summary']['leave_employees'],
                            'leave_days'      => $attData['summary']['leave_days'],
                        ],
                        'actions'      => $actions,
                    ],
                ]);
            }

            $metricKey = $type === 'attendance_late'
                ? 'late_days'
                : ($type === 'attendance_absent' ? 'absent_days' : 'present_days');

            $filtered = array_values(array_filter($attData['employee_rows'], fn($r) => ($r[$metricKey] ?? 0) > 0));

            usort($filtered, function ($a, $b) use ($metricKey) {
                return strcasecmp($a['company_name'], $b['company_name'])
                    ?: (($b[$metricKey] ?? 0) <=> ($a[$metricKey] ?? 0))
                    ?: strcasecmp($a['name'], $b['name']);
            });

            $titleMap = [
                'attendance_present' => 'Present Employees (Company-Wise)',
                'attendance_late'    => 'Late Arriving / Short-Hours Employees (Company-Wise)',
                'attendance_absent'  => 'Absent Employees (Company-Wise)',
            ];

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'          => $type,
                    'only_pending'  => false,
                    'is_single_day' => $attData['summary']['is_single_day'],
                    'title'         => $titleMap[$type],
                    'period_label'  => $attData['summary']['evaluated_label'],
                    'rows'          => $filtered,
                    'summary'       => $attData['summary'],
                    'actions'       => $actions,
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // B. PENDING / ALL LEAVE APPLICATIONS DRILLDOWN
        // ------------------------------------------------------------------
        if ($type === 'leaves') {
            if (!Schema::hasTable('leave_applications')) {
                return response()->json([
                    'status' => 'success',
                    'data'   => ['type' => 'leaves', 'only_pending' => $onlyPending, 'title' => 'Leave Applications', 'period_label' => $window['label'], 'rows' => [], 'summary' => ['count' => 0], 'actions' => $actions],
                ]);
            }

            $q = DB::table('leave_applications as la');
            if (Schema::hasColumn('leave_applications', 'deleted_at')) {
                $q->whereNull('la.deleted_at');
            }
            if ($onlyPending) {
                $q->where('la.status', 'pending');
            } else {
                $q->whereBetween(DB::raw('DATE(la.created_at)'), [$window['start_str'], $window['end_str']]);
            }
            $this->applyCompanyAndBranchFilter($q, $compIds, $branchRaw, 'la.company_id', 'la.branch_id');

            $records = $q->orderByDesc('la.id')->limit(500)->get();

            $empIds = $records->where('user_type', '!=', 'member')->pluck('user_id')->filter()->unique()->toArray();
            $memIds = $records->where('user_type', 'member')->pluck('user_id')->filter()->unique()->toArray();

            $empMap = !empty($empIds)
                ? DB::table('adm_regist')->whereIn('id', $empIds)->get(['id', 'full_name', 'member_id', 'contact_no'])->keyBy('id')
                : collect();
            $memMap = !empty($memIds)
                ? DB::table('members')->whereIn('id', $memIds)->get(['id', 'member_name', 'member_id', 'mobile'])->keyBy('id')
                : collect();
            $deptMap  = DB::table('departments')->pluck('department_name', 'id');
            $desigMap = DB::table('designations')->pluck('designation_name', 'id');

            $rows = [];
            foreach ($records as $idx => $lv) {
                $isMem  = (($lv->user_type ?? 'employee') === 'member');
                $person = $isMem ? ($memMap[$lv->user_id] ?? null) : ($empMap[$lv->user_id] ?? null);
                $pName  = $isMem ? ($person->member_name ?? 'Member #' . $lv->user_id) : ($person->full_name ?? 'Employee #' . $lv->user_id);
                $pCode  = $person->member_id ?? '-';
                $pMob   = $isMem ? ($person->mobile ?? '-') : ($person->contact_no ?? '-');

                $datesLabel = '-';
                if (!empty($lv->is_custom_date)) {
                    $cRaw = $lv->approved_custom_dates ?: $lv->custom_dates;
                    $cArr = is_array($cRaw) ? $cRaw : json_decode((string) $cRaw, true);
                    if (is_array($cArr) && !empty($cArr)) {
                        $fmtDates = array_map(fn($d) => Carbon::parse($d)->format('d M Y'), $cArr);
                        $datesLabel = count($fmtDates) > 2 ? ($fmtDates[0] . ' to ' . end($fmtDates) . ' (' . count($fmtDates) . 'd)') : implode(', ', $fmtDates);
                    }
                } else {
                    $sDt = $lv->approved_start_datetime ?: $lv->start_datetime;
                    $eDt = $lv->approved_end_datetime ?: $lv->end_datetime;
                    if ($sDt && $eDt) {
                        $sFmt = Carbon::parse($sDt)->format('d M Y');
                        $eFmt = Carbon::parse($eDt)->format('d M Y');
                        $datesLabel = ($sFmt === $eFmt) ? $sFmt : "{$sFmt} to {$eFmt}";
                    }
                }

                $rows[] = [
                    'sl_no'             => $idx + 1,
                    'leave_id'          => (int) $lv->id,
                    'employee_id'       => (int) $lv->user_id,
                    'employee_code'     => (string) $pCode,
                    'employee_name'     => (string) $pName,
                    'user_type'         => $isMem ? 'member' : 'employee',
                    'department'        => (string) ($deptMap[$lv->department_id] ?? '-'),
                    'designation'       => (string) ($desigMap[$lv->designation_id] ?? '-'),
                    'mobile'            => (string) $pMob,
                    'company_code'      => (string) ($compMap[$lv->company_id] ?? ''),
                    'branch_name'       => $lv->branch_id ? (string) ($branchMap[$lv->branch_id] ?? 'Branch') : 'HO',
                    'application_type'  => (string) ($lv->application_type ?? 'Leave'),
                    'approved_duration' => $lv->approved_duration ?? $lv->duration ?? '-',
                    'dates_label'       => $datesLabel,
                    'reason'            => trim((string) ($lv->reason ?? '')),
                    'remarks'           => trim((string) ($lv->remarks ?? '')),
                    'applied_to'        => (string) ($lv->applied_to ?? '-'),
                    'status'            => strtolower((string) ($lv->status ?? 'pending')),
                ];
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'         => 'attendance_leave',
                    'only_pending' => $onlyPending,
                    'title'        => $onlyPending ? 'Pending Leave Applications' : 'Leave Applications',
                    'period_label' => $onlyPending ? 'All Pending Approvals' : $window['label'],
                    'rows'         => $rows,
                    'summary'      => ['count' => count($rows)],
                    'actions'      => $actions,
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // C. OCCASIONS / CELEBRATIONS DRILLDOWN
        // ------------------------------------------------------------------
        if ($type === 'occasions') {
            $occScope = strtolower(trim((string) $request->input('occasion_scope', 'range')));
            $occData  = $this->collectOccasions($window, $compIds, $branchRaw);
            $rows     = ($occScope === 'today') ? $occData['today_items'] : $occData['range_items'];

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'           => 'occasions',
                    'occasion_scope' => $occScope,
                    'only_pending'   => false,
                    'title'          => $occScope === 'today' ? "Today's Occasions & Celebrations" : 'Occasions & Celebrations',
                    'period_label'   => $occScope === 'today' ? $occData['today_label'] : $window['label'],
                    'rows'           => $rows,
                    'summary'        => [
                        'count'          => count($rows),
                        'today_count'    => $occData['today_count'],
                        'range_count'    => $occData['range_count'],
                        'counts_by_type' => $occData['counts_by_type'],
                    ],
                    'actions'        => $actions,
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // D. INCOME DRILLDOWN (RECEIPT VOUCHERS)
        // ------------------------------------------------------------------
        if ($type === 'income') {
            $rvDateExpr = 'COALESCE(rv.receipt_date, DATE(rv.created_at))';
            $q = DB::table('receipt_vouchers as rv')
                ->leftJoin('customers as c', 'c.id', '=', 'rv.customer_id')
                ->leftJoin('bookings as b', 'b.id', '=', 'rv.booking_id')
                ->whereNull('rv.deleted_at');

            if ($onlyPending) {
                $q->where('rv.status', 'pending');
            } else {
                $q->where('rv.status', 'active')
                    ->whereRaw("{$rvDateExpr} BETWEEN ? AND ?", [$window['start_str'], $window['end_str']]);
            }

            $this->applyCompanyAndBranchFilter($q, $compIds, $branchRaw, 'rv.company_id', 'rv.branch_id');

            $records = $q->select([
                'rv.id',
                'rv.company_id',
                'rv.branch_id',
                'rv.receipt_date',
                'rv.created_at',
                'rv.receipt_no',
                'rv.admission_no',
                'rv.passbook_no',
                'rv.receipt_type',
                'rv.amount',
                'rv.payment_mode',
                'rv.status',
                'rv.created_by',
                'c.customer_name',
                'c.customer_code',
                'c.customer_id as customer_uid',
                'b.passbook_no as booking_pb',
                'b.booking_number',
            ])
                ->orderByRaw("{$rvDateExpr} DESC")
                ->orderByDesc('rv.id')
                ->limit(1000)
                ->get();

            $totalSum = 0.0;
            $cashSum  = 0.0;
            $bankSum  = 0.0;
            $rows     = [];

            foreach ($records as $idx => $r) {
                $amt    = round((float) ($r->amount ?? 0), 2);
                $mode   = strtoupper(trim((string) ($r->payment_mode ?? 'CASH')));
                $isCash = ($mode === 'CASH');

                $totalSum += $amt;
                if ($isCash) {
                    $cashSum += $amt;
                } else {
                    $bankSum += $amt;
                }

                $rawDate = $r->receipt_date ?: ($r->created_at ? substr((string) $r->created_at, 0, 10) : '');
                $refNo   = ($r->receipt_no && (int) $r->receipt_no > 0)
                    ? ('#' . $r->receipt_no)
                    : ($r->admission_no ? ('Adm #' . $r->admission_no) : ('ID #' . $r->id));

                $rows[] = [
                    'sl_no'         => $idx + 1,
                    'id'            => (int) $r->id,
                    'date'          => $rawDate ? Carbon::parse($rawDate)->format('d M Y') : '-',
                    'date_raw'      => $rawDate,
                    'ref_no'        => $refNo,
                    'receipt_no'    => $r->receipt_no,
                    'admission_no'  => $r->admission_no,
                    'passbook_no'   => $r->passbook_no ?: ($r->booking_pb ?: '-'),
                    'customer_name' => $r->customer_name ?: 'N/A',
                    'customer_code' => $r->customer_code ?: ($r->customer_uid ?: ''),
                    'receipt_type'  => strtoupper((string) ($r->receipt_type ?: 'RECEIPT')),
                    'payment_mode'  => $mode,
                    'is_cash'       => $isCash,
                    'amount'        => $amt,
                    'company_code'  => $compMap[$r->company_id] ?? '',
                    'branch_name'   => $r->branch_id ? ($branchMap[$r->branch_id] ?? 'Branch') : 'HO',
                    'status'        => strtolower((string) ($r->status ?? 'active')),
                    'created_by'    => (string) ($r->created_by ?? '-'),
                ];
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'         => 'income',
                    'only_pending' => $onlyPending,
                    'title'        => $onlyPending ? 'Pending Receipt Vouchers' : 'Income Ledger (Active Receipt Vouchers)',
                    'period_label' => $onlyPending ? 'All Pending Approvals' : $window['label'],
                    'rows'         => $rows,
                    'summary'      => [
                        'count'        => count($rows),
                        'total_amount' => round($totalSum, 2),
                        'cash_total'   => round($cashSum, 2),
                        'bank_total'   => round($bankSum, 2),
                    ],
                    'actions'      => $actions,
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // E. EXPENSE DRILLDOWN (DEBIT VOUCHERS)
        // ------------------------------------------------------------------
        if ($type === 'expense') {
            $q = DB::table('debit_vouchers as dv')->whereNull('dv.deleted_at');

            if ($onlyPending) {
                $q->where('dv.status', 'pending');
            } else {
                $q->whereIn('dv.status', ['approved', 'active'])
                    ->whereBetween('dv.voucher_date', [$window['start_str'], $window['end_str']]);
            }

            $this->applyCompanyAndBranchFilter($q, $compIds, $branchRaw, 'dv.company_id', 'dv.branch_id');

            if ($headCode !== '') {
                $q->where('dv.head_of_account', $headCode);
            }

            $records = $q->select([
                'dv.id',
                'dv.company_id',
                'dv.branch_id',
                'dv.branch_name',
                'dv.dv_no',
                'dv.voucher_date',
                'dv.head_of_account',
                'dv.tbl_ledger_id',
                'dv.paid_to',
                'dv.amount',
                'dv.payment_mode',
                'dv.status',
                'dv.narration',
                'dv.emp_id',
            ])
                ->orderByDesc('dv.voucher_date')
                ->orderByDesc('dv.id')
                ->limit(1000)
                ->get();

            $hoaMap    = DB::table('ledgers')->pluck('ledger_name', 'ledger_code');
            $childIds  = $records->pluck('tbl_ledger_id')->filter()->unique()->values()->toArray();
            $childMap  = !empty($childIds)
                ? DB::table('tbl_ledgers')->whereIn('id', $childIds)->pluck('ledger_name', 'id')
                : collect();
            $paidToMap = $this->resolvePaidToDisplayMap($records->pluck('paid_to')->filter()->unique()->values()->toArray());

            $totalSum = 0.0;
            $cashSum  = 0.0;
            $bankSum  = 0.0;
            $rows     = [];

            foreach ($records as $idx => $r) {
                $amt    = round((float) ($r->amount ?? 0), 2);
                $mode   = strtoupper(trim((string) ($r->payment_mode ?? 'CASH')));
                $isCash = ($mode === 'CASH');

                $totalSum += $amt;
                if ($isCash) {
                    $cashSum += $amt;
                } else {
                    $bankSum += $amt;
                }

                $rawPaid = trim((string) ($r->paid_to ?? ''));
                $rows[] = [
                    'sl_no'           => $idx + 1,
                    'id'              => (int) $r->id,
                    'date'            => $r->voucher_date ? Carbon::parse($r->voucher_date)->format('d M Y') : '-',
                    'date_raw'        => (string) ($r->voucher_date ?? ''),
                    'dv_no'           => (string) ($r->dv_no ?? '-'),
                    'head_of_account' => strtoupper((string) ($hoaMap[$r->head_of_account] ?? $r->head_of_account ?? '-')),
                    'ledger_name'     => $r->tbl_ledger_id ? strtoupper((string) ($childMap[$r->tbl_ledger_id] ?? '-')) : '-',
                    'paid_to_display' => $rawPaid !== '' ? ($paidToMap[$rawPaid] ?? $rawPaid) : '-',
                    'payment_mode'    => $mode,
                    'is_cash'         => $isCash,
                    'amount'          => $amt,
                    'narration'       => trim((string) ($r->narration ?? '')),
                    'company_code'    => $compMap[$r->company_id] ?? '',
                    'branch_name'     => $r->branch_id ? ($branchMap[$r->branch_id] ?? ($r->branch_name ?: 'Branch')) : 'HO',
                    'status'          => strtolower((string) ($r->status ?? 'approved')),
                ];
            }

            $title = $onlyPending ? 'Pending Debit Vouchers' : 'Expense Ledger (Approved Debit Vouchers)';
            if ($headCode !== '' && !$onlyPending) {
                $title = 'Expenses: ' . strtoupper((string) ($hoaMap[$headCode] ?? $headCode));
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'         => 'expense',
                    'only_pending' => $onlyPending,
                    'title'        => $title,
                    'period_label' => $onlyPending ? 'All Pending Approvals' : $window['label'],
                    'rows'         => $rows,
                    'summary'      => [
                        'count'        => count($rows),
                        'total_amount' => round($totalSum, 2),
                        'cash_total'   => round($cashSum, 2),
                        'bank_total'   => round($bankSum, 2),
                    ],
                    'actions'      => $actions,
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // F. BOOKINGS DRILLDOWN
        // ------------------------------------------------------------------
        if ($type === 'bookings') {
            $bkDateExpr = 'COALESCE(b.booking_date, DATE(b.created_at))';
            $q = DB::table('bookings as b')
                ->leftJoin('customers as c', 'c.id', '=', 'b.customer_id')
                ->leftJoin('projects as pr', 'pr.id', '=', 'b.project_id')
                ->leftJoin('phases as ph', 'ph.id', '=', 'b.phase_id')
                ->whereNull('b.deleted_at');

            if ($onlyPending) {
                $q->where('b.status', 'pending');
            } else {
                $q->where('b.status', '!=', 'cancelled')
                    ->whereRaw("{$bkDateExpr} BETWEEN ? AND ?", [$window['start_str'], $window['end_str']]);
            }

            $this->applyCompanyAndBranchFilter($q, $compIds, $branchRaw, 'b.company_id', 'b.branch_id');

            $records = $q->select([
                'b.id',
                'b.company_id',
                'b.branch_id',
                'b.booking_number',
                'b.passbook_no',
                'b.temp_plot',
                'b.booking_date',
                'b.created_at',
                'b.booking_type',
                'b.total_area',
                'b.net_payable',
                'b.status',
                'c.customer_name',
                'c.customer_code',
                'c.customer_id as customer_uid',
                'pr.project_name',
                'ph.phase_name',
            ])
                ->orderByRaw("{$bkDateExpr} DESC")
                ->orderByDesc('b.id')
                ->limit(1000)
                ->get();

            $bookingIds = $records->pluck('id')->toArray();
            $unitsByBooking = [];
            if (!empty($bookingIds)) {
                $unitRows = DB::table('booking_units as bu')
                    ->join('property_units as pu', 'pu.id', '=', 'bu.property_unit_id')
                    ->whereIn('bu.booking_id', $bookingIds)
                    ->get(['bu.booking_id', 'pu.unit_number']);
                foreach ($unitRows as $ur) {
                    $unitsByBooking[$ur->booking_id][] = $ur->unit_number;
                }
            }

            $totalValue = 0.0;
            $totalArea  = 0.0;
            $rows       = [];

            foreach ($records as $idx => $r) {
                $val  = (float) ($r->net_payable ?? 0);
                $area = round((float) ($r->total_area ?? 0), 2);
                if ($val > 1) {
                    $totalValue += $val;
                }
                $totalArea += $area;

                $rawDate = $r->booking_date ?: ($r->created_at ? substr((string) $r->created_at, 0, 10) : '');
                $plots   = !empty($unitsByBooking[$r->id])
                    ? implode(', ', array_unique($unitsByBooking[$r->id]))
                    : ((!empty($r->temp_plot) && !in_array((string) $r->temp_plot, ['0', '00'], true)) ? $r->temp_plot : '-');

                $rows[] = [
                    'sl_no'          => $idx + 1,
                    'id'             => (int) $r->id,
                    'date'           => $rawDate ? Carbon::parse($rawDate)->format('d M Y') : '-',
                    'booking_number' => (string) ($r->booking_number ?? '-'),
                    'passbook_no'    => $r->passbook_no ?: '-',
                    'customer_name'  => $r->customer_name ?: 'N/A',
                    'customer_code'  => $r->customer_code ?: ($r->customer_uid ?: ''),
                    'project_phase'  => trim(($r->project_name ?: '') . ($r->phase_name ? ' / ' . $r->phase_name : '')) ?: '-',
                    'plots'          => $plots,
                    'booking_type'   => strtoupper((string) ($r->booking_type ?? 'allotment')),
                    'total_area'     => $area,
                    'net_payable'    => $val > 1 ? round($val, 2) : 0,
                    'company_code'   => $compMap[$r->company_id] ?? '',
                    'status'         => strtolower((string) ($r->status ?? 'pending')),
                ];
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'         => 'bookings',
                    'only_pending' => $onlyPending,
                    'title'        => $onlyPending ? 'Pending Property Bookings' : 'Property Bookings (Confirmed & Pending)',
                    'period_label' => $onlyPending ? 'All Pending Approvals' : $window['label'],
                    'rows'         => $rows,
                    'summary'      => [
                        'count'        => count($rows),
                        'total_amount' => round($totalValue, 2),
                        'total_area'   => round($totalArea, 2),
                    ],
                    'actions'      => $actions,
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // G. SITE VISITS DRILLDOWN (With Description, Remarks & Images)
        // ------------------------------------------------------------------
        if ($type === 'site_visits') {
            if (!Schema::hasTable('site_visits')) {
                return response()->json([
                    'status' => 'success',
                    'data'   => [
                        'type' => 'site_visits',
                        'only_pending' => $onlyPending,
                        'title' => 'Site Visits',
                        'period_label' => $window['label'],
                        'rows' => [],
                        'summary' => ['count' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0],
                        'actions' => $actions,
                    ],
                ]);
            }

            $q = DB::table('site_visits as sv')
                ->leftJoin('adm_regist as e', 'e.id', '=', 'sv.employee_id')
                ->leftJoin('phases as ph', 'ph.id', '=', 'sv.phase_id')
                ->leftJoin('designations as dg', 'dg.id', '=', 'sv.designation_id');

            if ($onlyPending) {
                $q->whereRaw("LOWER(COALESCE(sv.status, '')) = 'pending'");
            } else {
                $q->whereBetween('sv.visit_date', [$window['start_str'], $window['end_str']]);
            }

            $this->applyCompanyAndBranchFilter($q, $compIds, $branchRaw, 'sv.company_id', 'sv.branch_id');

            $records = $q->select([
                'sv.id',
                'sv.company_id',
                'sv.branch_id',
                'sv.visit_date',
                'sv.visit_time',
                'sv.customer_name',
                'sv.customer_contact_number',
                'sv.description',
                'sv.remarks',
                'sv.status',
                'sv.approved_by',
                'e.full_name as employee_name',
                'e.member_id as employee_code',
                'dg.designation_name',
                'ph.phase_name',
            ])
                ->orderByDesc('sv.visit_date')
                ->orderByDesc('sv.id')
                ->limit(1000)
                ->get();

            $svIds = $records->pluck('id')->toArray();
            $imagesByVisit = [];
            if (!empty($svIds) && Schema::hasTable('site_visit_images')) {
                $imgRows = DB::table('site_visit_images')
                    ->whereIn('site_visit_id', $svIds)
                    ->orderBy('id', 'asc')
                    ->get(['id', 'site_visit_id', 'media_path']);
                foreach ($imgRows as $img) {
                    $url = $this->formatMediaUrl($img->media_path);
                    if ($url !== '') {
                        $imagesByVisit[$img->site_visit_id][] = [
                            'id'  => (int) $img->id,
                            'url' => $url,
                        ];
                    }
                }
            }

            $approverIds     = $records->pluck('approved_by')->filter()->unique()->values()->toArray();
            $empApproverMap  = !empty($approverIds) ? DB::table('adm_regist')->whereIn('id', $approverIds)->pluck('full_name', 'id') : collect();
            $userApproverMap = !empty($approverIds) ? DB::table('users')->whereIn('id', $approverIds)->pluck('name', 'id') : collect();

            $approvedCnt = 0;
            $pendingCnt  = 0;
            $rejectedCnt = 0;
            $rows        = [];

            foreach ($records as $idx => $r) {
                $st = strtolower((string) ($r->status ?? 'pending'));
                if ($st === 'active') {
                    $approvedCnt++;
                } elseif ($st === 'pending') {
                    $pendingCnt++;
                } else {
                    $rejectedCnt++;
                }

                $timeFmt = '-';
                if (!empty($r->visit_time) && $r->visit_time !== '00:00:00') {
                    try {
                        $timeFmt = Carbon::createFromFormat('H:i:s', (string) $r->visit_time)->format('h:i A');
                    } catch (\Throwable $e) {
                        $timeFmt = (string) $r->visit_time;
                    }
                }

                $apprName = '-';
                if (!empty($r->approved_by)) {
                    $apprName = $empApproverMap[$r->approved_by]
                        ?? $userApproverMap[$r->approved_by]
                        ?? ('User #' . $r->approved_by);
                }

                $imgs = $imagesByVisit[$r->id] ?? [];

                $rows[] = [
                    'sl_no'                   => $idx + 1,
                    'id'                      => (int) $r->id,
                    'visit_date'              => $r->visit_date ? Carbon::parse($r->visit_date)->format('d M Y') : '-',
                    'visit_time'              => $timeFmt,
                    'customer_name'           => trim((string) ($r->customer_name ?? '')) ?: 'N/A',
                    'customer_contact_number' => trim((string) ($r->customer_contact_number ?? '')) ?: '-',
                    'employee_name'           => trim((string) ($r->employee_name ?? '')) ?: 'N/A',
                    'employee_code'           => trim((string) ($r->employee_code ?? '')),
                    'designation'             => trim((string) ($r->designation_name ?? '')) ?: '-',
                    'phase_name'              => trim((string) ($r->phase_name ?? '')) ?: '-',
                    'description'             => trim((string) ($r->description ?? '')),
                    'remarks'                 => trim((string) ($r->remarks ?? '')),
                    'approved_by'             => $apprName,
                    'images'                  => $imgs,
                    'images_count'            => count($imgs),
                    'company_code'            => $compMap[$r->company_id] ?? '',
                    'branch_name'             => $r->branch_id ? ($branchMap[$r->branch_id] ?? 'Branch') : 'HO',
                    'status'                  => $st,
                ];
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'         => 'site_visits',
                    'only_pending' => $onlyPending,
                    'title'        => $onlyPending ? 'Pending Site Visits' : 'Site Visits Register',
                    'period_label' => $onlyPending ? 'All Pending Approvals' : $window['label'],
                    'rows'         => $rows,
                    'summary'      => [
                        'count'    => count($rows),
                        'approved' => $approvedCnt,
                        'pending'  => $pendingCnt,
                        'rejected' => $rejectedCnt,
                    ],
                    'actions'      => $actions,
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // H. EMPLOYEES DRILLDOWN
        // ------------------------------------------------------------------
        if ($type === 'employees') {
            $q = DB::table('adm_regist as e')
                ->leftJoin('designations as d', 'd.id', '=', 'e.designation_id');
            $this->applyCompanyAndBranchFilter($q, $compIds, $branchRaw, 'e.company_id', 'e.branch_id');

            if ($onlyPending) {
                $q->whereRaw("LOWER(COALESCE(e.emp_status, '')) = 'pending'");
            }

            $records = $q->select([
                'e.id',
                'e.member_id',
                'e.full_name',
                'e.contact_no',
                'e.emp_status',
                'e.employment_stage',
                'e.company_id',
                'e.branch_id',
                'e.doj',
                'd.designation_name',
            ])
                ->orderByRaw("CASE WHEN LOWER(COALESCE(e.emp_status,'')) = 'pending' THEN 0 WHEN LOWER(COALESCE(e.emp_status,'')) = 'active' THEN 1 ELSE 2 END ASC")
                ->orderBy('e.full_name', 'asc')
                ->limit(1000)
                ->get();

            $activeCnt = 0;
            $pendingCnt = 0;
            $inactiveCnt = 0;
            $rows = [];

            foreach ($records as $idx => $r) {
                $st = strtolower((string) ($r->emp_status ?? 'inactive'));
                if ($st === 'active') {
                    $activeCnt++;
                } elseif ($st === 'pending') {
                    $pendingCnt++;
                } else {
                    $inactiveCnt++;
                }
                $rows[] = [
                    'sl_no'        => $idx + 1,
                    'id'           => (int) $r->id,
                    'code'         => (string) ($r->member_id ?? '-'),
                    'name'         => (string) ($r->full_name ?? 'N/A'),
                    'subtitle'     => (string) ($r->designation_name ?? '-'),
                    'extra'        => (string) ($r->employment_stage ?? '-'),
                    'mobile'       => (string) ($r->contact_no ?? '-'),
                    'doj'          => $r->doj ? Carbon::parse($r->doj)->format('d M Y') : '-',
                    'company_code' => $compMap[$r->company_id] ?? '',
                    'branch_name'  => $r->branch_id ? ($branchMap[$r->branch_id] ?? 'Branch') : 'HO',
                    'status'       => $st,
                ];
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'         => 'employees',
                    'only_pending' => $onlyPending,
                    'title'        => $onlyPending ? 'Pending Employees' : 'Employees Directory',
                    'period_label' => $onlyPending ? 'Pending Approvals' : 'Current Status',
                    'rows'         => $rows,
                    'summary'      => ['count' => count($rows), 'active' => $activeCnt, 'inactive' => $inactiveCnt, 'pending' => $pendingCnt],
                    'actions'      => $actions,
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // I. ASSOCIATE MEMBERS DRILLDOWN
        // ------------------------------------------------------------------
        if ($type === 'members') {
            $q = DB::table('members as m')
                ->leftJoin('designations as d', 'd.id', '=', 'm.designation_id')
                ->whereNull('m.deleted_at');
            $this->applyCompanyAndBranchFilter($q, $compIds, $branchRaw, 'm.company_id', 'm.branch_id');

            if ($onlyPending) {
                $q->whereRaw("LOWER(COALESCE(m.status, '')) = 'pending'");
            }

            $records = $q->select([
                'm.id',
                'm.member_id',
                'm.member_name',
                'm.mobile',
                'm.status',
                'm.sponsor_id',
                'm.sponsor_name',
                'm.doj',
                'm.company_id',
                'm.branch_id',
                'm.created_at',
                'd.designation_name',
            ])
                ->orderByRaw("CASE WHEN LOWER(COALESCE(m.status,'')) = 'pending' THEN 0 WHEN LOWER(COALESCE(m.status,'')) = 'active' THEN 1 ELSE 2 END ASC")
                ->orderBy('m.member_name', 'asc')
                ->limit(1000)
                ->get();

            $activeCnt = 0;
            $pendingCnt = 0;
            $inactiveCnt = 0;
            $rows = [];

            foreach ($records as $idx => $r) {
                $st = strtolower((string) ($r->status ?? 'inactive'));
                if ($st === 'active') {
                    $activeCnt++;
                } elseif ($st === 'pending') {
                    $pendingCnt++;
                } else {
                    $inactiveCnt++;
                }
                $dateVal = $r->doj ?: $r->created_at;
                $sponsor = trim(($r->sponsor_name ?: '') . ($r->sponsor_id ? " ({$r->sponsor_id})" : '')) ?: '-';

                $rows[] = [
                    'sl_no'        => $idx + 1,
                    'id'           => (int) $r->id,
                    'code'         => (string) ($r->member_id ?? '-'),
                    'name'         => (string) ($r->member_name ?? 'N/A'),
                    'subtitle'     => (string) ($r->designation_name ?? '-'),
                    'extra'        => $sponsor,
                    'mobile'       => (string) ($r->mobile ?? '-'),
                    'doj'          => $dateVal ? Carbon::parse($dateVal)->format('d M Y') : '-',
                    'company_code' => $compMap[$r->company_id] ?? '',
                    'branch_name'  => $r->branch_id ? ($branchMap[$r->branch_id] ?? 'Branch') : 'HO',
                    'status'       => $st,
                ];
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'         => 'members',
                    'only_pending' => $onlyPending,
                    'title'        => $onlyPending ? 'Pending Associate Members' : 'Associate Members Directory',
                    'period_label' => $onlyPending ? 'Pending Approvals' : 'Current Status',
                    'rows'         => $rows,
                    'summary'      => ['count' => count($rows), 'active' => $activeCnt, 'inactive' => $inactiveCnt, 'pending' => $pendingCnt],
                    'actions'      => $actions,
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // J. LANDOWNERS DRILLDOWN
        // ------------------------------------------------------------------
        if ($type === 'landowners') {
            $q = DB::table('landowners as lo')
                ->leftJoin('phases as ph', 'ph.id', '=', 'lo.phase_id')
                ->whereNull('lo.deleted_at');
            $this->applyCompanyAndBranchFilter($q, $compIds, $branchRaw, 'lo.company_id', 'lo.branch_id');

            if ($onlyPending) {
                $q->whereRaw("LOWER(COALESCE(lo.status, '')) = 'pending'");
            }

            $records = $q->select([
                'lo.id',
                'lo.land_owner_id',
                'lo.land_id',
                'lo.land_owner_name',
                'lo.mobile1',
                'lo.mauze_name',
                'lo.khesra_no',
                'lo.agent_id',
                'lo.total_land_value',
                'lo.agree_date',
                'lo.status',
                'lo.company_id',
                'lo.branch_id',
                'lo.created_at',
                'ph.phase_name',
            ])
                ->orderByRaw("CASE WHEN LOWER(COALESCE(lo.status,'')) = 'pending' THEN 0 WHEN LOWER(COALESCE(lo.status,'')) = 'active' THEN 1 ELSE 2 END ASC")
                ->orderByDesc('lo.id')
                ->limit(1000)
                ->get();

            $agentIds = $records->pluck('agent_id')->filter()->unique()->values()->toArray();
            $agentMap = !empty($agentIds)
                ? DB::table('agents')->whereIn('agent_id', $agentIds)->pluck('full_name', 'agent_id')
                : collect();

            $activeCnt = 0;
            $pendingCnt = 0;
            $inactiveCnt = 0;
            $totalVal = 0.0;
            $rows = [];

            foreach ($records as $idx => $r) {
                $st = strtolower((string) ($r->status ?? 'inactive'));
                if ($st === 'active') {
                    $activeCnt++;
                } elseif ($st === 'pending') {
                    $pendingCnt++;
                } else {
                    $inactiveCnt++;
                }
                $val = round((float) ($r->total_land_value ?? 0), 2);
                $totalVal += $val;
                $dateVal = $r->agree_date ?: $r->created_at;
                $agentDisp = $r->agent_id ? (($agentMap[$r->agent_id] ?? 'Agent') . " ({$r->agent_id})") : 'Direct';

                $rows[] = [
                    'sl_no'        => $idx + 1,
                    'id'           => (int) $r->id,
                    'code'         => (string) ($r->land_owner_id ?? '-'),
                    'land_id'      => (string) ($r->land_id ?? '-'),
                    'name'         => (string) ($r->land_owner_name ?? 'N/A'),
                    'subtitle'     => ($r->phase_name ?: '-') . ($r->mauze_name ? ' • ' . $r->mauze_name : ''),
                    'extra'        => $this->formatKhesraLabel($r->khesra_no),
                    'agent_name'   => $agentDisp,
                    'total_value'  => $val,
                    'mobile'       => (string) ($r->mobile1 ?? '-'),
                    'doj'          => $dateVal ? Carbon::parse($dateVal)->format('d M Y') : '-',
                    'company_code' => $compMap[$r->company_id] ?? '',
                    'branch_name'  => $r->branch_id ? ($branchMap[$r->branch_id] ?? 'Branch') : 'HO',
                    'status'       => $st,
                ];
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'         => 'landowners',
                    'only_pending' => $onlyPending,
                    'title'        => $onlyPending ? 'Pending Landowners' : 'Landowners Directory',
                    'period_label' => $onlyPending ? 'Pending Approvals' : 'Current Status',
                    'rows'         => $rows,
                    'summary'      => [
                        'count'        => count($rows),
                        'active'       => $activeCnt,
                        'inactive'     => $inactiveCnt,
                        'pending'      => $pendingCnt,
                        'total_amount' => round($totalVal, 2),
                    ],
                    'actions'      => $actions,
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // K. AGENTS DRILLDOWN
        // ------------------------------------------------------------------
        if ($type === 'agents') {
            $q = DB::table('agents as a')
                ->leftJoin('phases as ph', 'ph.id', '=', 'a.phase_id')
                ->whereNull('a.deleted_at');
            $this->applyCompanyAndBranchFilter($q, $compIds, $branchRaw, 'a.company_id', 'a.branch_id');

            if ($onlyPending) {
                $q->whereRaw("LOWER(COALESCE(a.agent_status, '')) = 'pending'");
            }

            $records = $q->select([
                'a.id',
                'a.agent_id',
                'a.full_name',
                'a.contact_no',
                'a.joining_date',
                'a.agent_status',
                'a.company_id',
                'a.branch_id',
                'a.created_at',
                'ph.phase_name',
            ])
                ->orderByRaw("CASE WHEN LOWER(COALESCE(a.agent_status,'')) = 'pending' THEN 0 WHEN LOWER(COALESCE(a.agent_status,'')) = 'active' THEN 1 ELSE 2 END ASC")
                ->orderBy('a.full_name', 'asc')
                ->limit(1000)
                ->get();

            $activeCnt = 0;
            $pendingCnt = 0;
            $inactiveCnt = 0;
            $rows = [];

            foreach ($records as $idx => $r) {
                $st = strtolower((string) ($r->agent_status ?? 'inactive'));
                if ($st === 'active') {
                    $activeCnt++;
                } elseif ($st === 'pending') {
                    $pendingCnt++;
                } else {
                    $inactiveCnt++;
                }
                $dateVal = $r->joining_date ?: $r->created_at;

                $rows[] = [
                    'sl_no'        => $idx + 1,
                    'id'           => (int) $r->id,
                    'code'         => (string) ($r->agent_id ?? '-'),
                    'name'         => (string) ($r->full_name ?? 'N/A'),
                    'subtitle'     => (string) ($r->phase_name ?? 'All Phases'),
                    'extra'        => '-',
                    'mobile'       => (string) ($r->contact_no ?? '-'),
                    'doj'          => $dateVal ? Carbon::parse($dateVal)->format('d M Y') : '-',
                    'company_code' => $compMap[$r->company_id] ?? '',
                    'branch_name'  => $r->branch_id ? ($branchMap[$r->branch_id] ?? 'Branch') : 'HO',
                    'status'       => $st,
                ];
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'         => 'agents',
                    'only_pending' => $onlyPending,
                    'title'        => $onlyPending ? 'Pending Land Agents' : 'Land Agents Directory',
                    'period_label' => $onlyPending ? 'Pending Approvals' : 'Current Status',
                    'rows'         => $rows,
                    'summary'      => ['count' => count($rows), 'active' => $activeCnt, 'inactive' => $inactiveCnt, 'pending' => $pendingCnt],
                    'actions'      => $actions,
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // L. CUSTOMERS DRILLDOWN
        // ------------------------------------------------------------------
        if ($type === 'customers') {
            $q = DB::table('customers as c')->whereNull('c.deleted_at');
            $this->applyCompanyAndBranchFilter($q, $compIds, $branchRaw, 'c.company_id', 'c.branch_id');

            if ($onlyPending) {
                $q->whereRaw("LOWER(COALESCE(c.status, '')) = 'pending'");
            }

            $records = $q->select([
                'c.id',
                'c.customer_id',
                'c.customer_code',
                'c.customer_name',
                'c.customer_mobile',
                'c.team_head',
                'c.member_id',
                'c.registration_date',
                'c.status',
                'c.company_id',
                'c.branch_id',
                'c.created_at',
            ])
                ->orderByRaw("CASE WHEN LOWER(COALESCE(c.status,'')) = 'pending' THEN 0 WHEN LOWER(COALESCE(c.status,'')) = 'active' THEN 1 ELSE 2 END ASC")
                ->orderByDesc('c.id')
                ->limit(1000)
                ->get();

            $refMemIds = array_values(array_unique(array_filter(array_merge(
                $records->pluck('team_head')->toArray(),
                $records->pluck('member_id')->toArray()
            ))));
            $memNameMap = !empty($refMemIds)
                ? DB::table('members')->whereIn('member_id', $refMemIds)->pluck('member_name', 'member_id')
                : collect();

            $activeCnt = 0;
            $pendingCnt = 0;
            $inactiveCnt = 0;
            $rows = [];

            foreach ($records as $idx => $r) {
                $st = strtolower((string) ($r->status ?? 'inactive'));
                if ($st === 'active') {
                    $activeCnt++;
                } elseif ($st === 'pending') {
                    $pendingCnt++;
                } else {
                    $inactiveCnt++;
                }
                $dateVal = $r->registration_date ?: $r->created_at;
                $thDisp = $r->team_head ? (($memNameMap[$r->team_head] ?? '') ? "{$memNameMap[$r->team_head]} ({$r->team_head})" : $r->team_head) : '-';
                $amDisp = $r->member_id ? (($memNameMap[$r->member_id] ?? '') ? "{$memNameMap[$r->member_id]} ({$r->member_id})" : $r->member_id) : '-';

                $rows[] = [
                    'sl_no'         => $idx + 1,
                    'id'            => (int) $r->id,
                    'code'          => (string) ($r->customer_id ?? '-'),
                    'customer_code' => (string) ($r->customer_code ?? '-'),
                    'name'          => (string) ($r->customer_name ?? 'N/A'),
                    'subtitle'      => $thDisp,
                    'extra'         => $amDisp,
                    'mobile'        => (string) ($r->customer_mobile ?? '-'),
                    'doj'           => $dateVal ? Carbon::parse($dateVal)->format('d M Y') : '-',
                    'company_code'  => $compMap[$r->company_id] ?? '',
                    'branch_name'   => $r->branch_id ? ($branchMap[$r->branch_id] ?? 'Branch') : 'HO',
                    'status'        => $st,
                ];
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'         => 'customers',
                    'only_pending' => $onlyPending,
                    'title'        => $onlyPending ? 'Pending Customers' : 'Customers Directory',
                    'period_label' => $onlyPending ? 'Pending Approvals' : 'Current Status',
                    'rows'         => $rows,
                    'summary'      => ['count' => count($rows), 'active' => $activeCnt, 'inactive' => $inactiveCnt, 'pending' => $pendingCnt],
                    'actions'      => $actions,
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // M. VENDORS DRILLDOWN
        // ------------------------------------------------------------------
        if ($type === 'vendors') {
            $q = DB::table('vendors as v')->whereNull('v.deleted_at');
            $this->applyCompanyAndBranchFilter($q, $compIds, $branchRaw, 'v.company_id', 'v.branch_id');

            if ($onlyPending) {
                $q->whereRaw("LOWER(COALESCE(v.vendor_status, '')) = 'pending'");
            }

            $records = $q->select([
                'v.id',
                'v.vendor_id',
                'v.full_name',
                'v.vendor_type',
                'v.contact_no',
                'v.vendor_status',
                'v.company_id',
                'v.branch_id',
                'v.created_at',
            ])
                ->orderByRaw("CASE WHEN LOWER(COALESCE(v.vendor_status,'')) = 'pending' THEN 0 WHEN LOWER(COALESCE(v.vendor_status,'')) = 'active' THEN 1 ELSE 2 END ASC")
                ->orderBy('v.full_name', 'asc')
                ->limit(1000)
                ->get();

            $activeCnt = 0;
            $pendingCnt = 0;
            $inactiveCnt = 0;
            $rows = [];

            foreach ($records as $idx => $r) {
                $st = strtolower((string) ($r->vendor_status ?? 'inactive'));
                if ($st === 'active') {
                    $activeCnt++;
                } elseif ($st === 'pending') {
                    $pendingCnt++;
                } else {
                    $inactiveCnt++;
                }

                $rows[] = [
                    'sl_no'        => $idx + 1,
                    'id'           => (int) $r->id,
                    'code'         => (string) ($r->vendor_id ?? '-'),
                    'name'         => (string) ($r->full_name ?? 'N/A'),
                    'subtitle'     => (string) ($r->vendor_type ?? '-'),
                    'extra'        => '-',
                    'mobile'       => (string) ($r->contact_no ?? '-'),
                    'doj'          => $r->created_at ? Carbon::parse($r->created_at)->format('d M Y') : '-',
                    'company_code' => $compMap[$r->company_id] ?? '',
                    'branch_name'  => $r->branch_id ? ($branchMap[$r->branch_id] ?? 'Branch') : 'HO',
                    'status'       => $st,
                ];
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'type'         => 'vendors',
                    'only_pending' => $onlyPending,
                    'title'        => $onlyPending ? 'Pending Vendors' : 'Vendors Directory',
                    'period_label' => $onlyPending ? 'Pending Approvals' : 'Current Status',
                    'rows'         => $rows,
                    'summary'      => ['count' => count($rows), 'active' => $activeCnt, 'inactive' => $inactiveCnt, 'pending' => $pendingCnt],
                    'actions'      => $actions,
                ],
            ]);
        }

        return response()->json(['status' => 'error', 'message' => 'Invalid drilldown type.'], 422);
    }

    // =========================================================================
    // 5. EXPORT CSV REPORT
    // =========================================================================
    public function exportCsv(Request $request)
    {
        $this->authenticateFromQueryToken($request);

        $context = $this->getGlobalContext();
        if (!$this->canAccessExecutiveDashboard($context)) {
            abort(403, 'Unauthorized Access!');
        }

        $data = $this->buildAnalyticsPayload($request, $context);
        if (isset($data['error'])) {
            abort($data['status'] ?? 403, $data['error']);
        }

        $fileName = 'Executive_Dashboard_Report_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            if (ob_get_level() > 0) {
                ob_clean();
            }
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $kpis = $data['kpis'];
            $bk   = $data['bookings'];
            $sv   = $data['site_visits'];
            $att  = $data['attendance'];
            $ent  = $data['entities'];
            $occ  = $data['occasions'];

            fputcsv($out, ['EXECUTIVE DASHBOARD SUMMARY REPORT']);
            fputcsv($out, ['Period', $data['period']['label']]);
            fputcsv($out, ['Generated At', now('Asia/Kolkata')->format('d M Y, h:i A')]);
            fputcsv($out, []);

            fputcsv($out, ['METRIC', 'VALUE']);
            fputcsv($out, ['Total Income (Active Receipt Vouchers)', number_format($kpis['total_income'], 2, '.', '')]);
            fputcsv($out, ['Receipt Voucher Count', $kpis['income_count']]);
            fputcsv($out, ['Total Expense (Approved Debit Vouchers)', number_format($kpis['total_expense'], 2, '.', '')]);
            fputcsv($out, ['Debit Voucher Count', $kpis['expense_count']]);
            fputcsv($out, [$kpis['is_profit'] ? 'Net Profit' : 'Net Loss', number_format($kpis['net_profit'], 2, '.', '')]);
            fputcsv($out, ['Profit / Loss Margin (%)', $kpis['margin_percent'] . '%']);
            fputcsv($out, ['Bookings (Confirmed / Pending / Cancelled)', "{$bk['confirmed']} / {$bk['pending']} / {$bk['cancelled']}"]);
            fputcsv($out, ['Total Booking Value (INR)', number_format($bk['total_value'], 2, '.', '')]);
            fputcsv($out, ['Total Booked Area (Sq.Ft.)', number_format($bk['total_area'], 2, '.', '')]);
            fputcsv($out, ['Site Visits (Total / Approved / Pending / Rejected)', "{$sv['total']} / {$sv['approved']} / {$sv['pending']} / {$sv['rejected']}"]);
            fputcsv($out, ['Attendance Evaluated Period', $att['evaluated_label']]);
            fputcsv($out, ['Attendance Present (Emp / Days)', "{$att['present_employees']} / {$att['present_days']}"]);
            fputcsv($out, ['Attendance Late (Emp / Days)', "{$att['late_employees']} / {$att['late_days']}"]);
            fputcsv($out, ['Attendance Absent (Emp / Days)', "{$att['absent_employees']} / {$att['absent_days']}"]);
            fputcsv($out, ['Attendance On Leave (Emp / Days)', "{$att['leave_employees']} / {$att['leave_days']}"]);
            fputcsv($out, ['Employees (Active / Inactive / Pending)', "{$ent['employees']['active']} / {$ent['employees']['inactive']} / {$ent['employees']['pending']}"]);
            fputcsv($out, ['Associate Members (Active / Inactive / Pending)', "{$ent['members']['active']} / {$ent['members']['inactive']} / {$ent['members']['pending']}"]);
            fputcsv($out, ['Landowners (Active / Inactive / Pending)', "{$ent['landowners']['active']} / {$ent['landowners']['inactive']} / {$ent['landowners']['pending']}"]);
            fputcsv($out, ['Agents (Active / Inactive / Pending)', "{$ent['agents']['active']} / {$ent['agents']['inactive']} / {$ent['agents']['pending']}"]);
            fputcsv($out, ['Customers (Active / Inactive / Pending)', "{$ent['customers']['active']} / {$ent['customers']['inactive']} / {$ent['customers']['pending']}"]);
            fputcsv($out, ['Vendors (Active / Inactive / Pending)', "{$ent['vendors']['active']} / {$ent['vendors']['inactive']} / {$ent['vendors']['pending']}"]);
            fputcsv($out, []);

            if (!empty($occ['range_items'])) {
                fputcsv($out, ['OCCASIONS & CELEBRATIONS IN PERIOD']);
                fputcsv($out, ['Date', 'Name', 'ID', 'Role', 'Occasion', 'Years', 'Mobile']);
                foreach ($occ['range_items'] as $it) {
                    fputcsv($out, [
                        $it['date_label'],
                        $it['name'],
                        $it['code'],
                        $it['role'],
                        $it['occasion'],
                        $it['years'] > 0 ? $it['years'] : '-',
                        $it['mobile'],
                    ]);
                }
                fputcsv($out, []);
            }

            if (!empty($data['company_breakdown'])) {
                fputcsv($out, ['COMPANY-WISE PROFIT, LOSS & BOOKINGS']);
                fputcsv($out, ['Company', 'Code', 'Income (INR)', 'Expense (INR)', 'Net Profit / Loss (INR)', 'Bookings', 'Booking Value (INR)']);
                foreach ($data['company_breakdown'] as $cb) {
                    fputcsv($out, [
                        $cb['company_name'],
                        $cb['company_code'],
                        number_format($cb['income'], 2, '.', ''),
                        number_format($cb['expense'], 2, '.', ''),
                        number_format($cb['net'], 2, '.', ''),
                        $cb['bookings_count'],
                        number_format($cb['bookings_value'], 2, '.', ''),
                    ]);
                }
                fputcsv($out, []);
            }

            fputcsv($out, ['PERIOD-WISE INCOME, EXPENSE, PROFIT/LOSS, BOOKINGS & SITE VISITS']);
            fputcsv($out, ['Period', 'Income (INR)', 'Expense (INR)', 'Net Profit / Loss (INR)', 'Bookings', 'Site Visits']);
            foreach ($data['series_rows'] as $sr) {
                fputcsv($out, [
                    $sr['period'],
                    number_format($sr['income'], 2, '.', ''),
                    number_format($sr['expense'], 2, '.', ''),
                    number_format($sr['net'], 2, '.', ''),
                    $sr['bookings'],
                    $sr['site_visits'],
                ]);
            }

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
