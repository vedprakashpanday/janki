<?php

namespace App\Services;

use App\Models\Company;
use App\Models\TdsSetting;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExecutiveCommissionSheetService
{
    public const MIN_EXECUTIVE_POSITION = 12; // Strictly position > 12 (above Marketing Director)
    public const ENROLLMENT_DEDUCTION   = 0.00; // Enrollment deduction disabled (only Admission ₹1,100 excluded)


    /**
     * Fetch active members whose designation has position > 12.
     */
    public function searchExecutiveMembers(?int $companyId = null, string $search = '', int $limit = 50): Collection
    {
        $query = DB::table('members as m')
            ->join('designations as d', 'm.designation_id', '=', 'd.id')
            ->whereNull('m.deleted_at')
            ->where('m.status', 'active')
            ->where('d.status', 'active')
            ->whereNotNull('d.position')
            ->where('d.position', '>', self::MIN_EXECUTIVE_POSITION);

        if ($companyId !== null && $companyId > 0) {
            $query->where('m.company_id', $companyId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('m.member_name', 'LIKE', "%{$search}%")
                    ->orWhere('m.member_id', 'LIKE', "%{$search}%")
                    ->orWhere('m.mobile', 'LIKE', "%{$search}%")
                    ->orWhere('d.designation_name', 'LIKE', "%{$search}%")
                    ->orWhere('d.designation_code', 'LIKE', "%{$search}%");
            });
        }

        return $query->orderByDesc('d.position')
            ->orderBy('m.member_name', 'asc')
            ->limit($limit)
            ->get([
                'm.id',
                'm.company_id',
                'm.member_id',
                'm.member_name',
                'm.designation_id',
                'm.exec_comm_start_mode',
                'd.position',
                'd.designation_code',
                'd.designation_name',
                'd.plot_commission',
                'd.construction_commission',
            ]);
    }

    /**
     * Generate Executive Commission Sheet (position > 12) for one or all matching companies.
     */
    public function generateReport(
        ?int $companyId,
        string $memberId,
        array $periodFilters = []
    ): array {
        $memberId = trim($memberId);
        if ($memberId === '') {
            throw new \InvalidArgumentException('Please select an Executive Member.');
        }

        [$periodType, $dateFrom, $dateTo, $periodLabel, $isAllTime] = $this->resolvePeriod($periodFilters);

        $memberRows = DB::table('members as m')
            ->join('designations as d', 'm.designation_id', '=', 'd.id')
            ->where('m.member_id', $memberId)
            ->whereNull('m.deleted_at')
            ->where('d.status', 'active')
            ->whereNotNull('d.position')
            ->where('d.position', '>', self::MIN_EXECUTIVE_POSITION)
            ->when($companyId !== null && $companyId > 0, fn($q) => $q->where('m.company_id', $companyId))
            ->orderBy('m.company_id', 'asc')
            ->get([
                'm.*',
                'd.position',
                'd.designation_code',
                'd.designation_name',
                'd.plot_commission',
                'd.construction_commission',
            ]);

        if ($memberRows->isEmpty()) {
            throw new \InvalidArgumentException(
                'Selected member is not eligible for Executive Commission Sheet (requires designation position > ' . self::MIN_EXECUTIVE_POSITION . ').'
            );
        }

        $companyIds = $memberRows->pluck('company_id')->filter()->unique()->values()->all();
        $companies  = Company::whereIn('id', $companyIds)->get()->keyBy('id');

        $sheets = [];
        foreach ($memberRows as $mRow) {
            $cid     = (int) $mRow->company_id;
            $company = $companies->get($cid);
            if (!$company) {
                continue;
            }

            $sheets[] = $this->buildCompanySheet(
                $company,
                $mRow,
                $dateFrom,
                $dateTo,
                $isAllTime
            );
        }

        if (empty($sheets)) {
            throw new \InvalidArgumentException('No active company found for the selected Executive Member.');
        }

        $first = $sheets[0];

        return [
            'meta' => [
                'sheet_type'       => 'executive',
                'primary_member'   => [
                    'member_id'        => $first['member']['member_id'],
                    'member_name'      => $first['member']['member_name'],
                    'designation_name' => $first['member']['designation_name'],
                    'designation_code' => $first['member']['designation_code'],
                    'position'         => $first['member']['position'],
                ],
                'period'           => [
                    'period_type'  => $periodType,
                    'date_from'    => $dateFrom,
                    'date_to'      => $dateTo,
                    'period_label' => $periodLabel,
                    'is_all_time'  => $isAllTime,
                ],
                'total_companies'  => count($sheets),
                'is_multi_company' => count($sheets) > 1,
                'generated_at'     => now()->format('d M Y, h:i A'),
            ],
            'sheets' => $sheets,
        ];
    }

    /**
     * Resolve effective start date:
     * - 'doj' => members.doj (no wait for declaration form)
     * - 'dob' => earliest declaration_forms.submission_date (>= members.doj)
     *   where self or any downline chain member appears.
     */
    private function resolveEffectiveStartDate(int $companyId, object $memberRow): ?string
    {
        $startMode = strtolower(trim((string) ($memberRow->exec_comm_start_mode ?? 'dob')));
        if ($startMode !== 'doj') {
            $startMode = 'dob';
        }

        $dojRaw = $memberRow->doj ?? $memberRow->date_of_joining ?? null;
        $doj    = $dojRaw ? Carbon::parse($dojRaw)->toDateString() : null;

        if ($startMode === 'doj') {
            return $doj;
        }

        $memberCode = strtoupper(trim((string) ($memberRow->member_id ?? '')));
        $chainCodes = $this->getDownlineMemberCodes($companyId, (int) $memberRow->id, $memberCode);
        if (empty($chainCodes) || !Schema::hasTable('declaration_forms')) {
            return null;
        }

        $dfCols          = Schema::getColumnListing('declaration_forms');
        $hasSubmissionDt = in_array('submission_date', $dfCols, true);
        $hasDfCompany    = in_array('company_id', $dfCols, true);
        $hasDfStatus     = in_array('status', $dfCols, true);
        $hasJsonCol      = in_array('declaration_form', $dfCols, true);

        if (!$hasSubmissionDt || !$hasJsonCol) {
            return null;
        }

        $dfQuery = DB::table('declaration_forms as df')
            ->whereNull('df.deleted_at')
            ->whereNotNull('df.submission_date');

        if ($hasDfCompany) {
            $dfQuery->where(function ($cq) use ($companyId) {
                $cq->where('df.company_id', $companyId)->orWhereNull('df.company_id');
            });
        }

        if ($hasDfStatus) {
            $dfQuery->where(function ($sq) {
                $sq->whereNull('df.status')
                    ->orWhereNotIn('df.status', ['rejected', 'cancelled', 'inactive']);
            });
        }

        if ($doj) {
            $dfQuery->whereDate('df.submission_date', '>=', $doj);
        }

        $dfQuery->where(function ($q) use ($chainCodes) {
            foreach ($chainCodes as $code) {
                $q->orWhere('df.declaration_form', 'LIKE', '%' . $code . '%');
            }
        });

        $minSubmissionDate = $dfQuery->min(DB::raw('DATE(df.submission_date)'));

        return $minSubmissionDate ? (string) $minSubmissionDate : null;
    }


    /**
     * BFS traversal for self + downline member_ids.
     */
    private function getDownlineMemberCodes(int $companyId, int $rootId, string $rootCode): array
    {
        $codes = $rootCode !== '' ? [$rootCode] : [];

        $sponsorCol = null;
        foreach (['sponsor_id', 'parent_id', 'upline_id', 'referred_by'] as $col) {
            if (Schema::hasColumn('members', $col)) {
                $sponsorCol = $col;
                break;
            }
        }

        if (!$sponsorCol) {
            return array_values(array_unique($codes));
        }

        $allMembers = DB::table('members')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->get(['id', 'member_id', $sponsorCol]);

        $childrenById   = [];
        $childrenByCode = [];

        foreach ($allMembers as $m) {
            $parentVal = trim((string) ($m->{$sponsorCol} ?? ''));
            if ($parentVal === '') {
                continue;
            }
            $childrenById[$parentVal][]              = $m;
            $childrenByCode[strtoupper($parentVal)][] = $m;
        }

        $visitedIds = [$rootId => true];
        $queue      = [[$rootId, $rootCode]];

        while (!empty($queue)) {
            [$currId, $currCode] = array_shift($queue);
            $matched = array_merge(
                $childrenById[(string) $currId] ?? [],
                $childrenByCode[strtoupper($currCode)] ?? []
            );

            foreach ($matched as $child) {
                $cid = (int) $child->id;
                if (isset($visitedIds[$cid])) {
                    continue;
                }
                $visitedIds[$cid] = true;
                $cCode = strtoupper(trim((string) $child->member_id));
                if ($cCode !== '') {
                    $codes[] = $cCode;
                }
                $queue[] = [$cid, $cCode];
            }
        }

        return array_values(array_unique($codes));
    }

    /**
     * Load valid Declaration Form lookup sets (booking_ids and passbook_nos) for a company.
     * Rule: Booking without a valid Declaration Form generates ZERO commission.
     */
    private function getDeclaredBookingAndPassbookSets(int $companyId): array
    {
        $declaredBookingIds  = [];
        $declaredPassbookNos = [];

        if (!Schema::hasTable('declaration_forms')) {
            return [$declaredBookingIds, $declaredPassbookNos];
        }

        $dfCols         = Schema::getColumnListing('declaration_forms');
        $hasDfBookingId = in_array('booking_id', $dfCols, true);
        $hasDfPbNo      = in_array('pb_no', $dfCols, true);
        $hasDfPassbook  = in_array('passbook_no', $dfCols, true);
        $hasDfCompany   = in_array('company_id', $dfCols, true);
        $hasDfStatus    = in_array('status', $dfCols, true);

        $selectCols = ['id'];
        if ($hasDfBookingId) $selectCols[] = 'booking_id';
        if ($hasDfPbNo)      $selectCols[] = 'pb_no';
        if ($hasDfPassbook)  $selectCols[] = 'passbook_no';

        $q = DB::table('declaration_forms')->whereNull('deleted_at');
        if ($hasDfCompany) {
            $q->where(function ($cq) use ($companyId) {
                $cq->where('company_id', $companyId)->orWhereNull('company_id');
            });
        }
        if ($hasDfStatus) {
            $q->where(function ($sq) {
                $sq->whereNull('status')
                    ->orWhereNotIn('status', ['rejected', 'cancelled', 'inactive']);
            });
        }

        foreach ($q->get($selectCols) as $df) {
            if ($hasDfBookingId && !empty($df->booking_id)) {
                $declaredBookingIds[(int) $df->booking_id] = true;
            }
            if ($hasDfPbNo && !empty($df->pb_no)) {
                $declaredPassbookNos[trim((string) $df->pb_no)] = true;
            }
            if ($hasDfPassbook && !empty($df->passbook_no)) {
                $declaredPassbookNos[trim((string) $df->passbook_no)] = true;
            }
        }

        return [$declaredBookingIds, $declaredPassbookNos];
    }

    /**
     * Build company-wise executive commission sheet + 3x3 statement summary.
     */
    private function buildCompanySheet(
        Company $company,
        object $memberRow,
        string $dateFrom,
        string $dateTo,
        bool $isAllTime
    ): array {
        $companyId  = (int) $company->id;
        $memberCode = trim((string) $memberRow->member_id);
        $plotRate   = round((float) ($memberRow->plot_commission ?? 0), 2);
        $constRate  = round((float) ($memberRow->construction_commission ?? 0), 2);
        $startMode  = strtolower(trim((string) ($memberRow->exec_comm_start_mode ?? 'dob')));
        if ($startMode !== 'doj') {
            $startMode = 'dob';
        }

        $effectiveStartDate = $this->resolveEffectiveStartDate($companyId, $memberRow);

        $calcDateFrom = $dateFrom;
        if ($effectiveStartDate && $effectiveStartDate > $calcDateFrom) {
            $calcDateFrom = $effectiveStartDate;
        }

        // Load Declaration Form sets (Mandatory for commission generation!)
        [$declaredBookingIds, $declaredPassbookNos] = $this->getDeclaredBookingAndPassbookSets($companyId);

        // Track cumulative prior non-admission collection per passbook/booking BEFORE $calcDateFrom
        // so the ₹15,000 Enrollment deduction is applied accurately across time!
        $priorCollectionByKey = [];
        $hasBookingDateCol    = Schema::hasColumn('bookings', 'booking_date');

        $rvQuery = DB::table('receipt_vouchers as rv')
            ->leftJoin('bookings as b', 'rv.booking_id', '=', 'b.id')
            ->where('rv.company_id', $companyId)
            ->whereNull('rv.deleted_at')
            ->where('rv.status', 'active')
            ->whereNotIn('rv.receipt_type', ['Admission', 'Penalty', 'Offer'])
            ->orderBy('rv.receipt_date', 'asc')
            ->orderBy('rv.id', 'asc');

        if ($startMode === 'dob' && $effectiveStartDate === null) {
            $rvQuery->whereRaw('1 = 0');
        } elseif ($calcDateFrom > $dateTo) {
            $rvQuery->whereRaw('1 = 0');
        } else {
            // Fetch up to $dateTo so prior receipts (< $calcDateFrom) establish whether ₹15,000 Enrollment was already absorbed
            $rvQuery->where('rv.receipt_date', '<=', $dateTo);
        }

        $selectCols = [
            'rv.id',
            'rv.receipt_date',
            'rv.receipt_no',
            'rv.passbook_no',
            'rv.booking_id',
            'rv.is_direct',
            'rv.receipt_type',
            'rv.amount',
            'rv.payment_mode',
            'b.booking_number',
            'b.passbook_no as booking_passbook_no',
            'b.status as booking_status',
            'b.deleted_at as booking_deleted_at',
            $hasBookingDateCol ? 'b.booking_date as booking_date_raw' : 'b.created_at as booking_date_raw',
        ];

        $allReceiptsUpToEnd = $rvQuery->get($selectCols);

        $groupedByMonth  = [];
        $groupedPassbook = [];
        $grandCollection = 0.00;
        $grandDeposit    = 0.00;
        $grandCommission = 0.00;
        $eligibleRvCount = 0;

        foreach ($allReceiptsUpToEnd as $rv) {
            $amt      = round((float) ($rv->amount ?? 0), 2);
            $rDateRaw = $rv->receipt_date ? substr((string) $rv->receipt_date, 0, 10) : $dateTo;

            $pbDisplay = trim((string) ($rv->passbook_no ?: ($rv->booking_passbook_no ?: '')));
            $pbKey     = !empty($rv->booking_id)
                ? 'B_' . $rv->booking_id
                : ($pbDisplay !== '' ? 'P_' . $pbDisplay : 'D_' . $rv->id);

            $bStatusRaw  = strtolower(trim((string) ($rv->booking_status ?? '')));
            $isCancelled = !empty($rv->booking_id) && ($bStatusRaw === 'cancelled' || !empty($rv->booking_deleted_at));

            // Check if Declaration Form is filled for this booking/passbook
            $hasDeclaration = false;
            if (!empty($rv->booking_id) && isset($declaredBookingIds[(int) $rv->booking_id])) {
                $hasDeclaration = true;
            } elseif ($pbDisplay !== '' && isset($declaredPassbookNos[$pbDisplay])) {
                $hasDeclaration = true;
            }

            // If receipt date is before $calcDateFrom, only accumulate toward the ₹15,000 Enrollment threshold and skip display
            if ($rDateRaw < $calcDateFrom) {
                if (!$isCancelled && $hasDeclaration) {
                    $priorCollectionByKey[$pbKey] = round(($priorCollectionByKey[$pbKey] ?? 0.00) + $amt, 2);
                }
                continue;
            }

            // RULE: Booking done, but Declaration Form NOT filled => NO commission generated (skip from sheet)
            if (!$hasDeclaration) {
                continue;
            }

            $monthKey   = substr($rDateRaw, 0, 7) ?: 'unknown';
            $rTypeLower = strtolower((string) ($rv->receipt_type ?? ''));
            if (str_contains($rTypeLower, 'const')) {
                $rate     = $constRate > 0 ? $constRate : $plotRate;
                $rateType = 'Construction';
            } else {
                $rate     = $plotRate > 0 ? $plotRate : $constRate;
                $rateType = 'Plot';
            }

            // RULE: Total Collection includes ₹15,000 Enrollment (excludes ₹1,100 Admission),
            // but Commissionable Deposit = Total Collection - ₹15,000 Enrollment!
            // Cancelled booking appears in list/table as CANCELLED, but contributes 0 to Grand Totals.
            $effectiveAmt          = $isCancelled ? 0.00 : $amt;
            $commissionableDeposit = 0.00;

            if (!$isCancelled) {
                $prevPaid         = $priorCollectionByKey[$pbKey] ?? 0.00;
                $newCumulative    = round($prevPaid + $amt, 2);
                $prevDeposit      = max(0.00, round($prevPaid - self::ENROLLMENT_DEDUCTION, 2));
                $newDeposit       = max(0.00, round($newCumulative - self::ENROLLMENT_DEDUCTION, 2));
                $commissionableDeposit = round($newDeposit - $prevDeposit, 2);

                $priorCollectionByKey[$pbKey] = $newCumulative;
            }

            $effectiveComm = $isCancelled ? 0.00 : round(($commissionableDeposit * $rate) / 100, 2);

            if (!$isCancelled) {
                $eligibleRvCount++;
                $grandCollection += $effectiveAmt;
                $grandDeposit    += $commissionableDeposit;
                $grandCommission += $effectiveComm;
            }


            $pbLabel = $pbDisplay !== '' ? 'PB #' . $pbDisplay : 'Direct';

            if (!isset($groupedByMonth[$monthKey])) {
                $groupedByMonth[$monthKey] = [
                    'month_key'         => $monthKey,
                    'month_label'       => $monthKey !== 'unknown'
                        ? Carbon::createFromFormat('Y-m', $monthKey)->format('F Y')
                        : 'Unspecified Date',
                    'receipt_count'     => 0,
                    'total_collection'  => 0.00,
                    'commission_earned' => 0.00,
                    'receipts'          => [],
                ];
            }

            $groupedByMonth[$monthKey]['receipt_count']++;
            $groupedByMonth[$monthKey]['total_collection']  = round($groupedByMonth[$monthKey]['total_collection'] + $effectiveAmt, 2);
            $groupedByMonth[$monthKey]['commission_earned'] = round($groupedByMonth[$monthKey]['commission_earned'] + $effectiveComm, 2);
            $groupedByMonth[$monthKey]['receipts'][] = [
                'id'               => (int) $rv->id,
                'receipt_date'     => $rv->receipt_date ? Carbon::parse($rv->receipt_date)->format('d-M-Y') : '-',
                'receipt_no'       => $rv->receipt_no ?: '-',
                'passbook_no'      => $pbDisplay !== '' ? $pbDisplay : '-',
                'booking_number'   => $rv->booking_number ?: ($rv->is_direct ? 'Direct' : '-'),
                'booking_status'   => $isCancelled
                    ? 'CANCELLED'
                    : (!empty($rv->booking_id) ? strtoupper($bStatusRaw ?: 'ACTIVE') : 'DIRECT'),
                'is_cancelled'     => $isCancelled,
                'receipt_type'     => $rv->receipt_type,
                'payment_mode'     => strtoupper((string) ($rv->payment_mode ?? '')),
                'rate_type'        => $rateType,
                'rate_percent'     => $rate,
                'amount'           => $amt,
                'deposit_amount'   => $commissionableDeposit,
                'commission'       => $effectiveComm,
            ];

            if (!isset($groupedPassbook[$pbKey])) {
                $bDateFormatted = '-';
                if (!empty($rv->booking_date_raw)) {
                    $bDateFormatted = Carbon::parse($rv->booking_date_raw)->format('d-M-Y');
                } elseif (!empty($rv->receipt_date)) {
                    $bDateFormatted = Carbon::parse($rv->receipt_date)->format('d-M-Y');
                }

                $groupedPassbook[$pbKey] = [
                    'pb_no'             => $pbLabel,
                    'passbook_raw'      => $pbDisplay,
                    'booking_number'    => $rv->booking_number ?: '',
                    'date_of_booking'   => $bDateFormatted,
                    'rate_percent'      => $rate,
                    'rate_type'         => $rateType,
                    'status_of_booking' => $isCancelled
                        ? 'CANCELLED'
                        : (!empty($rv->booking_id) ? strtoupper($bStatusRaw ?: 'ACTIVE') : 'DIRECT'),
                    'is_cancelled'      => $isCancelled,
                    'total_collection'  => 0.00,
                    'deposit_amount'    => 0.00,
                    'total_commission'  => 0.00,
                    'receipt_count'     => 0,
                ];
            }

            $groupedPassbook[$pbKey]['receipt_count']++;
            if ($isCancelled) {
                $groupedPassbook[$pbKey]['status_of_booking'] = 'CANCELLED';
                $groupedPassbook[$pbKey]['is_cancelled']      = true;
            } else {
                $groupedPassbook[$pbKey]['total_collection'] = round($groupedPassbook[$pbKey]['total_collection'] + $effectiveAmt, 2);
                $groupedPassbook[$pbKey]['deposit_amount']   = round($groupedPassbook[$pbKey]['deposit_amount'] + $commissionableDeposit, 2);
                $groupedPassbook[$pbKey]['total_commission'] = round($groupedPassbook[$pbKey]['total_commission'] + $effectiveComm, 2);
            }
        }

        $months    = array_values($groupedByMonth);
        $passbooks = array_values($groupedPassbook);

        $tdsRule    = TdsSetting::getTdsRateForDate($dateTo);
        $tdsPercent = is_object($tdsRule)
            ? (float) ($tdsRule->tds_percent ?? 0)
            : (float) ($tdsRule ?? 0);

        $totalGeneratedComm = round($grandCommission, 2);

        $tdsOnGenerated    = ($tdsPercent > 0 && $totalGeneratedComm != 0.0)
            ? round(($totalGeneratedComm * $tdsPercent) / 100, 2)
            : 0.00;
        $afterTdsTotalComm = round($totalGeneratedComm - $tdsOnGenerated, 2);

        $paidCommissionPeriod  = 0.00;
        $paidCommWithoutTdsRaw = 0.00;
        $tdsPaidPeriod         = 0.00;

        if (Schema::hasTable('member_commission_payouts')) {
            $basePayoutQ = DB::table('member_commission_payouts as mcp')
                ->leftJoin('debit_vouchers as dv', 'mcp.debit_voucher_id', '=', 'dv.id')
                ->where('mcp.company_id', $companyId)
                ->where('mcp.member_id', $memberCode)
                ->where('mcp.status', 'active')
                ->where(function ($q) {
                    $q->whereNull('mcp.debit_voucher_id')
                        ->orWhere(function ($sq) {
                            $sq->whereNull('dv.deleted_at')
                                ->whereNotIn('dv.status', ['cancelled', 'rejected', 'inactive']);
                        });
                });

            if (!$isAllTime) {
                $basePayoutQ->whereBetween('mcp.payout_date', [$dateFrom, $dateTo]);
            }

            if (Schema::hasColumn('member_commission_payouts', 'tds_percent')) {
                $commSlabs = (clone $basePayoutQ)
                    ->where('mcp.payout_type', 'commission')
                    ->selectRaw('mcp.tds_percent, COALESCE(SUM(mcp.amount_paid), 0) as slab_paid')
                    ->groupBy('mcp.tds_percent')
                    ->get();

                foreach ($commSlabs as $slab) {
                    $slabPaid = (float) ($slab->slab_paid ?? 0);
                    $slabTds  = $slab->tds_percent !== null ? (float) $slab->tds_percent : $tdsPercent;

                    $paidCommissionPeriod += $slabPaid;

                    if ($slabTds > 0 && $slabTds < 100 && $slabPaid != 0.0) {
                        $paidCommWithoutTdsRaw += ($slabPaid * 100) / (100 - $slabTds);
                    } else {
                        $paidCommWithoutTdsRaw += $slabPaid;
                    }
                }
            } else {
                $paidCommissionPeriod = (float) (clone $basePayoutQ)
                    ->where('mcp.payout_type', 'commission')
                    ->sum('mcp.amount_paid');

                $paidCommWithoutTdsRaw = ($tdsPercent > 0 && $tdsPercent < 100 && $paidCommissionPeriod != 0.0)
                    ? ($paidCommissionPeriod * 100) / (100 - $tdsPercent)
                    : $paidCommissionPeriod;
            }

            $paidCommissionPeriod = round($paidCommissionPeriod, 2);
            $tdsPaidPeriod        = round(
                (float) (clone $basePayoutQ)->where('mcp.payout_type', 'tds')->sum('mcp.amount_paid'),
                2
            );
        }

        $paidCommWithoutTds = round($paidCommWithoutTdsRaw, 2);
        $totalTdsGenOnPaid  = round($paidCommWithoutTds - $paidCommissionPeriod, 2);
        $tdsUnpaid          = round($totalTdsGenOnPaid - $tdsPaidPeriod, 2);

        $eligibilityComm = round($totalGeneratedComm - $paidCommissionPeriod, 2);
        $tdsOnRemaining  = ($tdsPercent > 0 && $eligibilityComm != 0.0)
            ? round(($eligibilityComm * $tdsPercent) / 100, 2)
            : 0.00;
        $netEligibility  = ($eligibilityComm >= 0)
            ? round($eligibilityComm - $tdsOnRemaining, 2)
            : round($eligibilityComm + $tdsOnRemaining, 2);

        // Watermark Fix
        $logoRaw = trim((string) ($company->company_logo ?? ''));
        $logoUrl = null;
        if ($logoRaw !== '') {
            $relPath  = ltrim($logoRaw, '/');
            $fullPath = public_path($relPath);
            if (file_exists($fullPath) && is_file($fullPath)) {
                $ext     = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION) ?: 'png');
                $mime    = $ext === 'jpg' ? 'jpeg' : $ext;
                $logoUrl = 'data:image/' . $mime . ';base64,' . base64_encode((string) file_get_contents($fullPath));
            } elseif (str_starts_with($logoRaw, 'http')) {
                $logoUrl = $logoRaw;
            } else {
                $logoUrl = asset($relPath);
            }
        }

        return [
            'company_id'    => $companyId,
            'company_model' => $company,
            'company'       => [
                'id'           => $companyId,
                'company_name' => $company->company_name,
                'company_code' => $company->company_code ?? '',
                'company_logo' => $logoUrl,
            ],
            'member'        => [
                'id'                      => (int) $memberRow->id,
                'member_id'               => $memberCode,
                'member_name'             => $memberRow->member_name,
                'designation_name'        => $memberRow->designation_name,
                'designation_code'        => $memberRow->designation_code,
                'position'                => (int) $memberRow->position,
                'plot_commission'         => $plotRate,
                'construction_commission' => $constRate,
                'start_mode'              => $startMode,
                'effective_start_date'    => $effectiveStartDate,
            ],
            'totals'        => [
                'total_receipts'         => $eligibleRvCount,
                'total_passbooks'        => count($passbooks),
                'grand_total_collection' => round($grandCollection, 2),
                'grand_total_deposit'    => round($grandDeposit, 2),
                'grand_total_commission' => $totalGeneratedComm,
            ],

            'months'            => $months,
            'passbooks'         => $passbooks,
            'statement_summary' => [
                'tds_percent'                => round($tdsPercent, 2),
                'total_generated_commission' => $totalGeneratedComm,
                'tds_on_generated'           => $tdsOnGenerated,
                'after_tds_total_commission' => $afterTdsTotalComm,
                'paid_commission'            => $paidCommissionPeriod,
                'paid_comm_without_tds'      => $paidCommWithoutTds,
                'total_tds_gen_on_paid'      => $totalTdsGenOnPaid,
                'tds_paid'                   => $tdsPaidPeriod,
                'tds_unpaid'                 => $tdsUnpaid,
                'eligibility_commission'     => $eligibilityComm,
                'tds_on_remaining'           => $tdsOnRemaining,
                'net_eligibility_commission' => $netEligibility,
            ],
        ];
    }

    /**
     * Resolve period filters (all_time | date_range | month_range).
     */
    private function resolvePeriod(array $filters): array
    {
        $periodType = strtolower(trim((string) ($filters['period_type'] ?? 'all_time')));

        if ($periodType === 'date_range') {
            $from = trim((string) ($filters['date_from'] ?? ''));
            $to   = trim((string) ($filters['date_to'] ?? ''));

            if ($from === '' || $to === '') {
                throw new \InvalidArgumentException('Please select both Date From and Date To.');
            }
            if ($from > $to) {
                throw new \InvalidArgumentException('Date From cannot be greater than Date To.');
            }

            $label = Carbon::parse($from)->format('d M Y') . ' to ' . Carbon::parse($to)->format('d M Y');
            return ['date_range', $from, $to, $label, false];
        }

        if ($periodType === 'month_range') {
            $mFrom = trim((string) ($filters['month_from'] ?? ''));
            $mTo   = trim((string) ($filters['month_to'] ?? ''));

            if ($mFrom === '' || $mTo === '') {
                throw new \InvalidArgumentException('Please select both Month From and Month To.');
            }
            if ($mFrom > $mTo) {
                throw new \InvalidArgumentException('Month From cannot be greater than Month To.');
            }

            $start = Carbon::createFromFormat('Y-m', $mFrom)->startOfMonth();
            $end   = Carbon::createFromFormat('Y-m', $mTo)->endOfMonth();
            $label = $start->format('M Y') . ' to ' . $end->format('M Y');

            return ['month_range', $start->toDateString(), $end->toDateString(), $label, false];
        }

        $today = now()->toDateString();
        return ['all_time', '2000-01-01', $today, 'All Time (Till ' . now()->format('d M Y') . ')', true];
    }
}
