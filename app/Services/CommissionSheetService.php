<?php

namespace App\Services;

use App\Models\Company;
use App\Models\DeclarationForm;
use App\Models\TdsSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class CommissionSheetService
{
    private const SITE_VISIT_PRINCIPAL_RESERVE = 15000.00;
    private const SITE_VISIT_MILESTONE_AMOUNT  = 16100.00;
    private const MAX_MATRIX_CADRE_POSITION    = 12; // AM (1) to MD (12) — FM & ED excluded

    /**
     * Resolve period dates: supports all_time (blank), date_range, or month_range.
     */
    public function resolvePeriod(array $filters): array
    {
        $periodType = strtolower(trim((string) ($filters['period_type'] ?? '')));
        $dateFrom   = trim((string) ($filters['date_from'] ?? ''));
        $dateTo     = trim((string) ($filters['date_to'] ?? ''));
        $monthFrom  = trim((string) ($filters['month_from'] ?? ''));
        $monthTo    = trim((string) ($filters['month_to'] ?? ''));

        if (
            $periodType === 'all_time'
            || ($dateFrom === '' && $dateTo === '' && $monthFrom === '' && $monthTo === '')
        ) {
            return [
                'period_type'  => 'all_time',
                'is_all_time'  => true,
                'date_from'    => null,
                'date_to'      => now()->toDateString(),
                'period_label' => 'All Time (Till ' . now()->format('d M Y') . ')',
            ];
        }

        if ($periodType === 'month_range' || ($monthFrom !== '' || $monthTo !== '')) {
            $mFrom = $monthFrom !== '' ? $monthFrom : $dateFrom;
            $mTo   = $monthTo !== '' ? $monthTo : $dateTo;

            if ($mFrom === '' || $mTo === '') {
                throw new InvalidArgumentException('Month From and Month To are both required.');
            }

            $fromCarbon = Carbon::createFromFormat('Y-m', substr($mFrom, 0, 7))->startOfMonth();
            $toCarbon   = Carbon::createFromFormat('Y-m', substr($mTo, 0, 7))->endOfMonth();

            if ($fromCarbon->gt($toCarbon)) {
                throw new InvalidArgumentException('Month From cannot be greater than Month To.');
            }

            return [
                'period_type'  => 'month_range',
                'is_all_time'  => false,
                'date_from'    => $fromCarbon->toDateString(),
                'date_to'      => $toCarbon->toDateString(),
                'period_label' => $fromCarbon->format('M Y') . ' to ' . $toCarbon->format('M Y'),
            ];
        }

        if ($dateFrom === '' || $dateTo === '') {
            throw new InvalidArgumentException('Date From and Date To are both required.');
        }

        $fromCarbon = Carbon::parse($dateFrom)->startOfDay();
        $toCarbon   = Carbon::parse($dateTo)->endOfDay();

        if ($fromCarbon->gt($toCarbon)) {
            throw new InvalidArgumentException('Date From cannot be greater than Date To.');
        }

        return [
            'period_type'  => 'date_range',
            'is_all_time'  => false,
            'date_from'    => $fromCarbon->toDateString(),
            'date_to'      => $toCarbon->toDateString(),
            'period_label' => $fromCarbon->format('d M Y') . ' to ' . $toCarbon->format('d M Y'),
        ];
    }

    /**
     * Main entry point: supports `combined`, `plot`, and `construction` sheet types.
     */
    public function generateReport(
        ?int $companyId,
        string $memberIdentifier,
        array $periodFilters,
        string $sheetType = 'combined'
    ): array {
        $sheetType = in_array(strtolower($sheetType), ['combined', 'plot', 'construction'], true)
            ? strtolower($sheetType)
            : 'combined';

        $period = $this->resolvePeriod($periodFilters);

        // Load active designations once for all company sheets
        $allActiveDesignations = DB::table('designations')
            ->where('status', 'active')
            ->orderByDesc('position')
            ->get();

        $designationsById   = $allActiveDesignations->keyBy('id');
        $designationsByDept = $allActiveDesignations->groupBy('department_id');

        // Matrix Cadre Columns: Position 2 (SE) to 12 (MD) — AM (1), FM (13), ED (14) excluded
        $matrixCadres = $allActiveDesignations
            ->filter(fn($d) => $d->position !== null && (int) $d->position >= 2 && (int) $d->position <= self::MAX_MATRIX_CADRE_POSITION)
            ->sortBy('position')
            ->unique('position')
            ->map(fn($d) => [
                'id'               => (int) $d->id,
                'position'         => (int) $d->position,
                'designation_code' => $d->designation_code,
                'designation_name' => $d->designation_name,
            ])
            ->values()
            ->all();

        $profiles = $this->resolveMemberCompanyProfiles($companyId, $memberIdentifier);

        if (empty($profiles)) {
            throw new InvalidArgumentException('Selected associate member was not found.');
        }

        $primaryProfile = $profiles[0];
        $sheets         = [];

        foreach ($profiles as $profile) {
            $sheets[] = $this->buildSingleCompanySheet(
                $profile,
                $period,
                $sheetType,
                $matrixCadres,
                $designationsById,
                $designationsByDept
            );
        }

        $totalCompanies = count($sheets);

        return [
            'meta' => [
                'generated_at'     => now()->format('d M Y, h:i A'),
                'sheet_type'       => $sheetType,
                'period'           => $period,
                'company_filter'   => $companyId,
                'is_multi_company' => $totalCompanies > 1,
                'total_companies'  => $totalCompanies,
                'matrix_cadres'    => $matrixCadres,
                'primary_member'   => [
                    'id'          => (int) $primaryProfile->id,
                    'member_id'   => trim((string) $primaryProfile->member_id),
                    'service_id'  => $primaryProfile->service_id ?? null,
                    'member_name' => $primaryProfile->member_name,
                ],
            ],
            'sheets' => $sheets,
        ];
    }

    /**
     * Fetch passbook receipts for Admin / Privileged Employee drilldown modal.
     * - mode = 'total_amt'   : Till $dateTo, excludes Admission/Penalty/Offer (includes Enrollment)
     * - mode = 'deposit_amt' : Till $dateTo, excludes Admission/Penalty/Offer AND deducts ₹15,000 Enrollment chunk
     * - mode = 'mon_dip'     : Only within [$dateFrom, $dateTo], excludes Admission/Penalty/Offer AND ₹15,000 Enrollment chunk
     */
    public function getPassbookReceipts(
        int $companyId,
        string $passbookNo,
        string $mode = 'total_amt',
        ?string $dateTo = null,
        ?string $dateFrom = null
    ): array {
        $passbookNo = trim($passbookNo);
        $mode       = in_array($mode, ['total_amt', 'deposit_amt', 'mon_dip'], true) ? $mode : 'total_amt';

        $activeBookingId = DB::table('bookings')
            ->where('company_id', $companyId)
            ->where('passbook_no', $passbookNo)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('id')
            ->value('id');

        $query = DB::table('receipt_vouchers')
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer'])
            ->orderBy('receipt_date', 'asc')
            ->orderBy('id', 'asc');

        if ($activeBookingId) {
            $query->where('booking_id', $activeBookingId);
        } else {
            $query->where('company_id', $companyId)->where('passbook_no', $passbookNo);
        }

        if (!empty($dateTo)) {
            $query->whereDate('receipt_date', '<=', $dateTo);
        }

        $receipts = $query->get([
            'id',
            'receipt_date',
            'receipt_no',
            'receipt_type',
            'amount',
            'payment_mode',
            'auth_signatory_id',
            'created_by',
        ]);

        $personIds = $receipts->pluck('auth_signatory_id')
            ->merge($receipts->pluck('created_by'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $personNameMap = $this->resolvePersonNamesMap($personIds);

        $rows                 = [];
        $totalSum             = 0.00;
        $remainingEnrollChunk = self::SITE_VISIT_PRINCIPAL_RESERVE; // ₹15,000

        foreach ($receipts as $rv) {
            $origAmount   = round((float) $rv->amount, 2);
            $shownAmount  = $origAmount;
            $enrollDeduct = 0.00;
            $rDateRaw     = $rv->receipt_date ? substr((string) $rv->receipt_date, 0, 10) : '';

            // deposit_amt aur mon_dip dono mein ₹15,000 Enrollment chunk chronologically deduct hoga
            if ($mode === 'deposit_amt' || $mode === 'mon_dip') {
                if ($remainingEnrollChunk > 0) {
                    $enrollDeduct         = min($shownAmount, $remainingEnrollChunk);
                    $shownAmount          = round($shownAmount - $enrollDeduct, 2);
                    $remainingEnrollChunk = round($remainingEnrollChunk - $enrollDeduct, 2);
                }

                if ($shownAmount <= 0) {
                    continue;
                }
            }

            // mon_dip mein sirf selected date range [$dateFrom, $dateTo] ki receipts dikhengi
            if ($mode === 'mon_dip' && !empty($dateFrom)) {
                $fromStr = substr((string) $dateFrom, 0, 10);
                if ($rDateRaw === '' || $rDateRaw < $fromStr) {
                    continue;
                }
            }

            $approverId   = trim((string) ($rv->auth_signatory_id ?: $rv->created_by ?: ''));
            $approverName = $approverId !== '' ? ($personNameMap[$approverId] ?? $approverId) : '-';

            $rows[] = [
                'id'                  => (int) $rv->id,
                'receipt_date'        => $rv->receipt_date ? Carbon::parse($rv->receipt_date)->format('d-M-Y') : '-',
                'receipt_date_raw'    => $rDateRaw,
                'receipt_no'          => $rv->receipt_no ?: '-',
                'receipt_type'        => $rv->receipt_type,
                'original_amount'     => $origAmount,
                'enrollment_deducted' => round($enrollDeduct, 2),
                'amount'              => $shownAmount,
                'payment_mode'        => strtoupper((string) ($rv->payment_mode ?? '')),
                'approved_by'         => $approverName,
            ];

            $totalSum += $shownAmount;
        }

        return [
            'passbook_no' => $passbookNo,
            'company_id'  => $companyId,
            'mode'        => $mode,
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
            'rows'        => $rows,
            'total_sum'   => round($totalSum, 2),
        ];
    }

    /**
     * Resolve all (company_id, member_id) profiles via `member_service_records` + `members.service_id`.
     */
    private function resolveMemberCompanyProfiles(?int $companyId, string $memberIdentifier): array
    {
        $baseMember = DB::table('members')
            ->whereNull('deleted_at')
            ->where(function ($q) use ($memberIdentifier) {
                $q->where('member_id', $memberIdentifier);
                if (ctype_digit($memberIdentifier)) {
                    $q->orWhere('id', (int) $memberIdentifier);
                }
            })
            ->when($companyId !== null, fn($q) => $q->where('company_id', $companyId))
            ->first();

        if (!$baseMember) {
            return [];
        }

        if ($companyId !== null) {
            return [$baseMember];
        }

        $serviceCodes = [];
        if (!empty($baseMember->service_id)) {
            $serviceCodes[] = trim((string) $baseMember->service_id);
        }

        if (Schema::hasTable('member_service_records')) {
            $ownSvcCodes = DB::table('member_service_records')
                ->where('member_id_ref', $baseMember->id)
                ->pluck('service_code')
                ->filter()
                ->map(fn($c) => trim((string) $c))
                ->toArray();

            $serviceCodes = array_values(array_unique(array_merge($serviceCodes, $ownSvcCodes)));
        }

        $linkedMemberRefIds = [(int) $baseMember->id];

        if (!empty($serviceCodes) && Schema::hasTable('member_service_records')) {
            $refIds = DB::table('member_service_records')
                ->whereIn('service_code', $serviceCodes)
                ->pluck('member_id_ref')
                ->filter()
                ->map(fn($id) => (int) $id)
                ->toArray();

            $linkedMemberRefIds = array_values(array_unique(array_merge($linkedMemberRefIds, $refIds)));
        }

        $linkedMembers = DB::table('members')
            ->whereNull('deleted_at')
            ->whereNotNull('company_id')
            ->where(function ($q) use ($linkedMemberRefIds, $serviceCodes) {
                $q->whereIn('id', $linkedMemberRefIds);
                if (!empty($serviceCodes)) {
                    $q->orWhereIn('service_id', $serviceCodes);
                }
            })
            ->orderBy('company_id', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return $linkedMembers
            ->unique(fn($m) => $m->company_id . ':' . strtoupper(trim((string) $m->member_id)))
            ->values()
            ->all();
    }

    /**
     * Build complete Commission + Site Visit + Matrix data for one company profile.
     */
    private function buildSingleCompanySheet(
        object $member,
        array $period,
        string $sheetType,
        array $matrixCadres,
        $designationsById,
        $designationsByDept
    ): array {
        $companyId        = (int) $member->company_id;
        $isAllTime        = $period['is_all_time'];
        $dateFrom         = $period['date_from'];
        $dateTo           = $period['date_to'];
        $targetMemberCode = trim((string) $member->member_id);
        $wildcardId       = str_replace('/', '%', $targetMemberCode);

        $company = Company::find($companyId);
        if (!$company) {
            throw new InvalidArgumentException("Company ID {$companyId} not found.");
        }

        $memberDesignation = !empty($member->designation_id)
            ? ($designationsById->get((int) $member->designation_id)
                ?: DB::table('designations')
                ->where('id', $member->designation_id)
                ->first(['id', 'position', 'designation_code', 'designation_name']))
            : null;

        $memberPosition    = ($memberDesignation && $memberDesignation->position !== null)
            ? (int) $memberDesignation->position
            : null;
        $isAssociateMember = ($memberPosition === 1);
        $amCode            = $memberDesignation ? trim((string) $memberDesignation->designation_code) : 'AM';
        $amName            = $memberDesignation ? trim((string) $memberDesignation->designation_name) : 'Associate Member';

        // Member ke designation_id ke position tak hi Cadre columns dikhenge (seniors hide)
        if ($memberPosition !== null) {
            if ($isAssociateMember) {
                $sheetMatrixCadres = [[
                    'id'               => (int) $memberDesignation->id,
                    'position'         => 1,
                    'designation_code' => $amCode,
                    'designation_name' => $amName,
                ]];
            } else {
                $maxVisiblePos     = min($memberPosition, self::MAX_MATRIX_CADRE_POSITION);
                $sheetMatrixCadres = array_values(array_filter(
                    $matrixCadres,
                    fn($mc) => (int) $mc['position'] <= $maxVisiblePos
                ));
                if (empty($sheetMatrixCadres)) {
                    $sheetMatrixCadres = $matrixCadres;
                }
            }
        } else {
            $sheetMatrixCadres = $matrixCadres;
        }

        // 1. Entry Point: DeclarationForm (Company Isolated + NULL company_id fallback via customers)
        $forms = DeclarationForm::whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'inactive');
            })
            ->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->orWhere(function ($sq) use ($companyId) {
                        $sq->whereNull('company_id')
                            ->whereIn('customer_id', function ($sub) use ($companyId) {
                                $sub->select('id')->from('customers')->where('company_id', $companyId);
                            });
                    });
            })
            ->where('declaration_form', 'LIKE', '%' . $wildcardId . '%')
            ->orderBy('id', 'asc')
            ->get();

        $commissionDeclarations = [];
        $siteVisitDeclarations  = [];
        $customerIds            = [];

        foreach ($forms as $form) {
            $payload = $form->structured_payload;
            if (!is_array($payload)) {
                $payload = is_string($form->declaration_form)
                    ? (json_decode($form->declaration_form, true) ?: [])
                    : (is_array($form->declaration_form) ? $form->declaration_form : []);
            }

            $matchedCommissions = [];
            foreach (($payload['commissions'] ?? []) as $row) {
                if (isset($row['member_id']) && strcasecmp(trim((string) $row['member_id']), $targetMemberCode) === 0) {
                    $matchedCommissions[] = $row;
                }
            }

            $matchedSacrifices = [];
            foreach (($payload['cadre_discount'] ?? []) as $row) {
                if (isset($row['member_id']) && strcasecmp(trim((string) $row['member_id']), $targetMemberCode) === 0) {
                    $matchedSacrifices[] = $row;
                }
            }
            // Fallback: agar cadre_discount empty ho aur row-level cadre_sacrifice flags maujood hon
            if (empty($matchedSacrifices)) {
                foreach ($matchedCommissions as $cRow) {
                    if (!empty($cRow['cadre_sacrifice']) && !empty($cRow['sacrifice_from']) && !empty($cRow['sacrifice_to'])) {
                        $matchedSacrifices[] = [
                            'member_id'           => $cRow['member_id'] ?? '',
                            'from_designation_id' => $cRow['sacrifice_from'],
                            'to_designation_id'   => $cRow['sacrifice_to'],
                            'discount_type'       => $cRow['discount_type'] ?? 'both',
                            'discount_amount'     => round((float) ($cRow['cadre_discount_amount'] ?? 0), 2),
                        ];
                    }
                }
            }

            if (!empty($matchedCommissions)) {
                $commissionDeclarations[] = [
                    'declaration' => $form,
                    'commissions' => $matchedCommissions,
                    'sacrifices'  => $matchedSacrifices,
                ];
                if (!empty($form->customer_id)) {
                    $customerIds[] = (int) $form->customer_id;
                }
            }

            $svMemberId = trim((string) ($payload['site_visit']['member_id'] ?? ''));
            if ($svMemberId !== '' && strcasecmp($svMemberId, $targetMemberCode) === 0) {
                $siteVisitDeclarations[] = $form;
                if (!empty($form->customer_id)) {
                    $customerIds[] = (int) $form->customer_id;
                }
            }
        }

        $customerIds                 = array_values(array_unique($customerIds));
        $customersMap                = $this->fetchCustomersMap($customerIds);
        $fallbackPassbooksByCustomer = $this->fetchFallbackPassbooks($companyId, $customerIds);

        $allPassbookNos = [];
        foreach ($commissionDeclarations as &$item) {
            $pbNo = $this->resolvePassbookNo($item['declaration'], $fallbackPassbooksByCustomer);
            $item['pb_no'] = $pbNo;
            if ($pbNo !== '') {
                $allPassbookNos[] = $pbNo;
            }
        }
        unset($item);

        $siteVisitEntries = [];
        foreach ($siteVisitDeclarations as $decl) {
            $pbNo = $this->resolvePassbookNo($decl, $fallbackPassbooksByCustomer);
            $siteVisitEntries[] = [
                'declaration' => $decl,
                'pb_no'       => $pbNo,
            ];
            if ($pbNo !== '') {
                $allPassbookNos[] = $pbNo;
            }
        }

        $allPassbookNos = array_values(array_unique($allPassbookNos));

        // 2. Batch fetch Bookings Meta (Plot No., Area, Status) & Receipts
        $bookingsMetaByPb   = $this->fetchBookingsMetaByPassbook($companyId, $allPassbookNos);
        $activeBookingsByPb = [];
        foreach ($bookingsMetaByPb as $pbKey => $bMeta) {
            if ($bMeta['is_active'] && !empty($bMeta['booking_id'])) {
                $activeBookingsByPb[$pbKey] = (int) $bMeta['booking_id'];
            }
        }

        $receiptsByPb = $this->fetchReceiptsGrouped($companyId, $allPassbookNos, $activeBookingsByPb);

        // 3. Passbook-wise Commission Breakdown + Matrix Row Totals
        $passbookRows         = [];
        $processedCommPbs     = [];
        $grandTotalCollection = 0.00;
        $grandTotalPlotComm   = 0.00;
        $grandTotalConstComm  = 0.00;
        $grandTotalSacrifice  = 0.00;
        $grandTotalNetPayable = 0.00;

        // Matrix Column Totals (Total Amt. -> Mon Dip)
        $matrixCadreTotals = [];
        foreach ($sheetMatrixCadres as $mc) {
            $matrixCadreTotals[$mc['position']] = 0.00;
        }
        $matrixTotals = [
            'total_amt'    => 0.00,
            'deposit_amt'  => 0.00,
            'cadre_totals' => $matrixCadreTotals,
            'total_comm'   => 0.00,
            'mon_dip'      => 0.00,
        ];

        foreach ($commissionDeclarations as $entry) {
            $decl = $entry['declaration'];
            $pbNo = $entry['pb_no'];

            if ($pbNo === '' || isset($processedCommPbs[$pbNo])) {
                continue;
            }
            $processedCommPbs[$pbNo] = true;

            $receipts = $receiptsByPb[$pbNo] ?? collect();

            $principalBefore  = 0.00;
            $principalTillEnd = 0.00;

            foreach ($receipts as $rv) {
                $type = strtolower(trim((string) ($rv->receipt_type ?? '')));
                if (in_array($type, ['admission', 'penalty', 'offer'], true)) {
                    continue;
                }

                $rDate = substr((string) $rv->receipt_date, 0, 10);
                $amt   = (float) $rv->amount;

                if ($isAllTime) {
                    $principalTillEnd += $amt;
                } else {
                    if ($rDate < $dateFrom) {
                        $principalBefore += $amt;
                    }
                    if ($rDate <= $dateTo) {
                        $principalTillEnd += $amt;
                    }
                }
            }

            // Total Amt (till date_to, excl Admission, incl Enrollment)
            $totalAmt   = round($principalTillEnd, 2);
            // Deposit Amt (Total Amt - 15000 Enrollment)
            $depositAmt = round(max(0.0, $principalTillEnd - self::SITE_VISIT_PRINCIPAL_RESERVE), 2);
            // Mon Dip (Selected range collection excl Admission & Enrollment; 0 if only Enrollment came in range)
            $monDip     = round(
                max(0.0, $principalTillEnd - self::SITE_VISIT_PRINCIPAL_RESERVE)
                    - max(0.0, $principalBefore - self::SITE_VISIT_PRINCIPAL_RESERVE),
                2
            );

            // Plot / Construction matrix mein commission Deposit Amt. (cumulative till date_to - 15000) par chalega
            $commissionableInPeriod = in_array($sheetType, ['plot', 'construction'], true)
                ? $depositAmt
                : $monDip;

            // Cadre-wise Breakdown + Declaration Cadre Range Labels
            $plotCadres        = [];
            $constCadres       = [];
            $plotRangeLabels   = [];
            $constRangeLabels  = [];

            foreach ($entry['commissions'] as $commRow) {
                $discountType = strtolower(trim((string) ($commRow['discount_type'] ?? 'both')));
                $commObj      = is_array($commRow['commission'] ?? null) ? $commRow['commission'] : [];

                $allowPlot  = in_array($discountType, ['plot', 'both'], true)
                    || ($discountType === '' && ((float) ($commObj['plot'] ?? 0) > 0));
                $allowConst = in_array($discountType, ['construction', 'both'], true)
                    || ($discountType === '' && ((float) ($commObj['construction'] ?? 0) > 0));

                $fromId = $commRow['designation_from'] ?? null;
                $toId   = $commRow['designation_to'] ?? null;

                $fromDesig = $designationsById->get((int) $fromId);
                $toDesig   = $designationsById->get((int) $toId);
                $rangeText = $this->formatDesignationRangeCode($fromDesig, $toDesig);

                if ($allowPlot && $rangeText !== '') {
                    $plotRangeLabels[] = $rangeText;
                }
                if ($allowConst && $rangeText !== '') {
                    $constRangeLabels[] = $rangeText;
                }

                $cadreList = $this->resolveCadreRange($fromId, $toId, $designationsById, $designationsByDept);

                foreach ($cadreList as $desig) {
                    $posKey = (int) $desig->position;

                    if ($allowPlot) {
                        $plotPct = (float) $desig->plot_commission;
                        if (!isset($plotCadres[$posKey])) {
                            $plotCadres[$posKey] = [
                                'designation_id'   => (int) $desig->id,
                                'designation_code' => $desig->designation_code,
                                'designation_name' => $desig->designation_name,
                                'position'         => $posKey,
                                'percent'          => round($plotPct, 2),
                                'collection'       => $commissionableInPeriod,
                                'amount'           => round($commissionableInPeriod * ($plotPct / 100), 2),
                            ];
                        }
                    }

                    if ($allowConst) {
                        $constPct = (float) $desig->construction_commission;
                        if (!isset($constCadres[$posKey])) {
                            $constCadres[$posKey] = [
                                'designation_id'   => (int) $desig->id,
                                'designation_code' => $desig->designation_code,
                                'designation_name' => $desig->designation_name,
                                'position'         => $posKey,
                                'percent'          => round($constPct, 2),
                                'collection'       => $commissionableInPeriod,
                                'amount'           => round($commissionableInPeriod * ($constPct / 100), 2),
                            ];
                        }
                    }
                }
            }

            // Filter row by sheet_type if Plot or Construction tab selected
            if ($sheetType === 'plot' && empty($plotCadres)) {
                continue;
            }
            if ($sheetType === 'construction' && empty($constCadres)) {
                continue;
            }

          $bMeta = $bookingsMetaByPb[$pbNo] ?? [
                'booking_id'     => null,
                'booking_number' => null,
                'plot_no'        => '-',
                'area_sqft'      => 0.00,
                'net_payable'    => 0.00,
                'is_cancelled'   => false,
            ];

            // Active Booking ka final net_payable resolve karein (Flat ₹ FIFO % ke liye)
            $bookingNetPayable = round((float) ($bMeta['net_payable'] ?? 0), 2);
            if ($bookingNetPayable <= 0 && !empty($entry['sacrifices']) && !empty($decl->customer_id)) {
                $fallbackNet = DB::table('bookings')
                    ->where('company_id', $companyId)
                    ->where('customer_id', $decl->customer_id)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->orderByDesc('id')
                    ->value('net_payable');
                $bookingNetPayable = round((float) ($fallbackNet ?? 0), 2);
            }

            // Gross (Pre-Sacrifice) totals for Combined Sheet breakdown
            krsort($plotCadres);
            krsort($constCadres);
            $grossPlotCadresList  = array_values($plotCadres);
            $grossConstCadresList = array_values($constCadres);

            $plotCommTotal  = round(array_sum(array_column($grossPlotCadresList, 'amount')), 2);
            $constCommTotal = round(array_sum(array_column($grossConstCadresList, 'amount')), 2);

            // Ascending FIFO Cadre Sacrifice Engine (Amount = 0 -> 0%, Amount > 0 -> (Amt/NetPayable)*100 ASC FIFO)
            $cadreSyncService = app(BookingCadreSyncService::class);
            $plotFifo = $cadreSyncService->applyAscendingFifoSacrifices(
                $plotCadres,
                $entry['sacrifices'],
                $bookingNetPayable,
                'plot',
                $designationsById,
                $designationsByDept
            );
            $constFifo = $cadreSyncService->applyAscendingFifoSacrifices(
                $constCadres,
                $entry['sacrifices'],
                $bookingNetPayable,
                'construction',
                $designationsById,
                $designationsByDept
            );

            $effectivePlotCadres  = $plotFifo['cadres_by_pos'];
            $effectiveConstCadres = $constFifo['cadres_by_pos'];
            krsort($effectivePlotCadres);
            krsort($effectiveConstCadres);

            $plotCadresList  = ($sheetType === 'combined') ? $grossPlotCadresList : array_values($effectivePlotCadres);
            $constCadresList = ($sheetType === 'combined') ? $grossConstCadresList : array_values($effectiveConstCadres);

            $plotSacrificePct    = $plotFifo['total_sacrificed_pct'];
            $constSacrificePct   = $constFifo['total_sacrificed_pct'];
            $plotSacrificeAmt    = $plotFifo['total_sacrificed_amt'];
            $constSacrificeAmt   = $constFifo['total_sacrificed_amt'];
            $cadreSacrificeTotal = round($plotSacrificeAmt + $constSacrificeAmt, 2);

            $netPayablePassbook = round($plotFifo['total_effective_amt'] + $constFifo['total_effective_amt'], 2);

            // Matrix-specific fields: Har cadre column me post-FIFO bacha hua exact amount dikhega
            $activeCadresMap   = ($sheetType === 'construction') ? $effectiveConstCadres : $effectivePlotCadres;
            $cadreAmountsByPos = [];
            foreach ($sheetMatrixCadres as $mc) {
                $pos = $mc['position'];
                if (isset($activeCadresMap[$pos])) {
                    $amt = (float) $activeCadresMap[$pos]['amount'];
                    $cadreAmountsByPos[$pos] = $amt;
                    $matrixTotals['cadre_totals'][$pos] = round($matrixTotals['cadre_totals'][$pos] + $amt, 2);
                } elseif ($isAssociateMember && $pos === 1 && !empty($activeCadresMap)) {
                    $amt = round(array_sum(array_column($activeCadresMap, 'amount')), 2);
                    $cadreAmountsByPos[$pos] = $amt;
                    $matrixTotals['cadre_totals'][$pos] = round($matrixTotals['cadre_totals'][$pos] + $amt, 2);
                } else {
                    $cadreAmountsByPos[$pos] = null; // Frontend shows "-"
                }
            }

            $matrixRowTotalComm = ($sheetType === 'construction')
                ? $constFifo['total_effective_amt']
                : $plotFifo['total_effective_amt'];

            $cadreRangeLabel = $isAssociateMember
                ? $amCode
                : (($sheetType === 'construction')
                    ? implode(', ', array_unique($constRangeLabels))
                    : implode(', ', array_unique($plotRangeLabels)));

            $passbookRows[] = [
                'declaration_id'                => (int) $decl->id,
                'passbook_no'                   => $pbNo,
                'booking_id'                    => $bMeta['booking_id'],
                'booking_number'                => $bMeta['booking_number'],
                'plot_no'                       => $bMeta['plot_no'],
                'is_booking_cancelled'          => (bool) $bMeta['is_cancelled'],
                'area_sqft'                     => round((float) $bMeta['area_sqft'], 2),
                'cadre_range_label'             => $cadreRangeLabel !== '' ? $cadreRangeLabel : '-',
                'customer_id'                   => (int) $decl->customer_id,
                'customer_name'                 => $customersMap[(int) $decl->customer_id] ?? 'N/A',
                'total_amt'                     => $totalAmt,
                'deposit_amt'                   => $depositAmt,
                'mon_dip'                       => $monDip,
                'principal_before'              => round($principalBefore, 2),
                'principal_till_end'            => round($principalTillEnd, 2),
                'commissionable_collection'     => $commissionableInPeriod,
                'plot_commission_total'         => $plotCommTotal,
                'plot_percent_total'            => round(array_sum(array_column($plotCadresList, 'percent')), 2),
                'plot_cadres'                   => $plotCadresList,
                'construction_commission_total' => $constCommTotal,
                'construction_percent_total'    => round(array_sum(array_column($constCadresList, 'percent')), 2),
                'construction_cadres'           => $constCadresList,
                'cadre_amounts'                 => $cadreAmountsByPos,
                'matrix_total_comm'             => $matrixRowTotalComm,
                'cadre_sacrifice_plot_pct'      => round($plotSacrificePct, 2),
                'cadre_sacrifice_const_pct'     => round($constSacrificePct, 2),
                'cadre_sacrifice_total'         => $cadreSacrificeTotal,
                'net_payable_commission'        => $netPayablePassbook,
            ];

            $grandTotalCollection += $commissionableInPeriod;
            $grandTotalPlotComm   += $plotCommTotal;
            $grandTotalConstComm  += $constCommTotal;
            $grandTotalSacrifice  += $cadreSacrificeTotal;
            $grandTotalNetPayable += $netPayablePassbook;

            $matrixTotals['total_amt']   = round($matrixTotals['total_amt'] + $totalAmt, 2);
            $matrixTotals['deposit_amt'] = round($matrixTotals['deposit_amt'] + $depositAmt, 2);
            $matrixTotals['total_comm']  = round($matrixTotals['total_comm'] + $matrixRowTotalComm, 2);
            $matrixTotals['mon_dip']     = round($matrixTotals['mon_dip'] + $monDip, 2);
        }



        $grandTotalCollection = round($grandTotalCollection, 2);
        $grandTotalPlotComm   = round($grandTotalPlotComm, 2);
        $grandTotalConstComm  = round($grandTotalConstComm, 2);
        $grandTotalSacrifice  = round($grandTotalSacrifice, 2);
        $grandTotalNetPayable = round($grandTotalNetPayable, 2);

        // 4. Bottom Grand Total Reverse TDS Accounting ONLY
        $tdsRule    = TdsSetting::getTdsRateForDate($dateTo);
        $tdsPercent = is_object($tdsRule) ? (float) ($tdsRule->tds_percent ?? 0) : (float) ($tdsRule ?? 0);

        if ($tdsPercent > 0 && $tdsPercent < 100 && $grandTotalNetPayable > 0) {
            $grandTotalNetCommission = round(($grandTotalNetPayable * 100) / (100 - $tdsPercent), 2);
            $totalTdsAmount          = round($grandTotalNetCommission - $grandTotalNetPayable, 2);
        } else {
            $grandTotalNetCommission = $grandTotalNetPayable;
            $totalTdsAmount          = 0.00;
        }

        // 5. Advance & Commission Payout Summary
        $advanceSummary        = $this->computeAdvanceSummary($companyId, $targetMemberCode, $isAllTime ? null : $dateTo);
        $commissionAlreadyPaid = 0.00;
        $commissionCashPaid    = 0.00;
        $commissionAdvanceCut  = 0.00;

        if (Schema::hasTable('member_commission_payouts')) {
            $commPayoutQuery = DB::table('member_commission_payouts')
                ->where('company_id', $companyId)
                ->where('member_id', $targetMemberCode)
                ->where('payout_type', 'commission')
                ->where('status', 'active');

            if (!$isAllTime) {
                $commPayoutQuery->whereDate('payout_date', '<=', $dateTo);
            }

            $payoutRow = $commPayoutQuery
                ->selectRaw('COALESCE(SUM(commission_settled), 0) as total_settled, COALESCE(SUM(amount_paid), 0) as total_cash_paid, COALESCE(SUM(advance_cut), 0) as total_advance_cut')
                ->first();

            $commissionAlreadyPaid = round((float) ($payoutRow->total_settled ?? 0), 2);
            $commissionCashPaid    = round((float) ($payoutRow->total_cash_paid ?? 0), 2);
            $commissionAdvanceCut  = round((float) ($payoutRow->total_advance_cut ?? 0), 2);
        }

        $finalNetBalance = round($grandTotalNetPayable - $commissionAlreadyPaid - $advanceSummary['remaining_advance'], 2);

        // 6. SEPARATE Site Visit Section (Strictly Excluded from Commission & TDS)
        $siteVisitItems       = [];
        $totalSiteVisitAmount = 0.00;
        $seenSvPassbooks      = [];

        foreach ($siteVisitEntries as $svEntry) {
            $decl = $svEntry['declaration'];
            $pbNo = $svEntry['pb_no'];

            if ($pbNo === '' || isset($seenSvPassbooks[$pbNo])) {
                continue;
            }
            $seenSvPassbooks[$pbNo] = true;

            $receipts      = $receiptsByPb[$pbNo] ?? collect();
            $cumulative    = 0.00;
            $milestoneDate = null;

            foreach ($receipts as $rv) {
                $type = strtolower(trim((string) ($rv->receipt_type ?? '')));
                if (in_array($type, ['penalty', 'offer'], true)) {
                    continue;
                }

                $cumulative += (float) $rv->amount;
                if ($cumulative >= self::SITE_VISIT_MILESTONE_AMOUNT) {
                    $milestoneDate = substr((string) $rv->receipt_date, 0, 10);
                    break;
                }
            }

            $isEligibleInPeriod = $milestoneDate !== null
                && ($isAllTime || ($milestoneDate >= $dateFrom && $milestoneDate <= $dateTo));

            if ($isEligibleInPeriod) {
                $svRule   = TdsSetting::getSiteVisitAmountForDate($milestoneDate);
                $svAmount = round(
                    is_object($svRule) ? (float) ($svRule->site_visit_amount ?? 0) : (float) ($svRule ?? 0),
                    2
                );

                $siteVisitItems[] = [
                    'declaration_id'    => (int) $decl->id,
                    'passbook_no'       => $pbNo,
                    'customer_id'       => (int) $decl->customer_id,
                    'customer_name'     => $customersMap[(int) $decl->customer_id] ?? 'N/A',
                    'milestone_date'    => $milestoneDate,
                    'site_visit_amount' => $svAmount,
                ];

                $totalSiteVisitAmount += $svAmount;
            }
        }

        $totalSiteVisitAmount = round($totalSiteVisitAmount, 2);
        $siteVisitAlreadyPaid = 0.00;

        if (Schema::hasTable('member_commission_payouts')) {
            $svPayoutQuery = DB::table('member_commission_payouts')
                ->where('company_id', $companyId)
                ->where('member_id', $targetMemberCode)
                ->where('payout_type', 'site_visit')
                ->where('status', 'active');

            if (!$isAllTime) {
                $svPayoutQuery->whereDate('payout_date', '<=', $dateTo);
            }

            $siteVisitAlreadyPaid = round((float) $svPayoutQuery->sum('amount_paid'), 2);
        }

        $remainingSiteVisitBalance = round($totalSiteVisitAmount - $siteVisitAlreadyPaid, 2);

        // 7. STATEMENT SUMMARY (3 Columns × 3 Rows — Strict [date_from, date_to] period filter)
        // Rule: Unpaid/Payable (Col 1 & Col 3) => Direct TDS%; Paid (Col 2) => FIFO Waterfall + Vendor JSON
        $totalGeneratedComm = round(
            in_array($sheetType, ['plot', 'construction'], true)
                ? (float) $matrixTotals['total_comm']
                : (float) $grandTotalNetPayable,
            2
        );

        // Column 1: Generated Commission (Direct TDS Rule)
        $tdsOnGenerated    = ($tdsPercent > 0 && $totalGeneratedComm != 0.0)
            ? round(($totalGeneratedComm * $tdsPercent) / 100, 2)
            : 0.00;
        $afterTdsTotalComm = round($totalGeneratedComm - $tdsOnGenerated, 2);

        // Column 2: Paid Commission & TDS Paid (FIFO Waterfall for FM/ED + Vendor paid_tds_member JSON)
        $fifoBreakdown = $this->resolveFifoPayoutBreakdown(
            $companyId,
            $targetMemberCode,
            'member',
            $totalGeneratedComm,
            $isAllTime ? null : $dateFrom,
            $dateTo,
            $isAllTime,
            $tdsPercent
        );

        $paidCommissionPeriod = $fifoBreakdown['paid_commission'];
        $paidCommWithoutTds   = $fifoBreakdown['paid_comm_without_tds'];
        $totalTdsGenOnPaid    = $fifoBreakdown['total_tds_gen_on_paid'];
        $tdsPaidPeriod        = $fifoBreakdown['tds_paid'];
        $tdsUnpaid            = $fifoBreakdown['tds_unpaid'];

        // Column 3: Eligibility & Remaining Balance (Direct TDS Rule, using Paid Commission)
        $eligibilityComm = round($totalGeneratedComm - $paidCommissionPeriod, 2);
        $tdsOnRemaining  = ($tdsPercent > 0 && $eligibilityComm != 0.0)
            ? round(($eligibilityComm * $tdsPercent) / 100, 2)
            : 0.00;
        $netEligibility  = round($eligibilityComm - $tdsOnRemaining, 2);

        $statementSummary = [
            'tds_percent'                => round($tdsPercent, 2),
            // Column 1: Generated Commission
            'total_generated_commission' => round($totalGeneratedComm, 2),
            'tds_on_generated'           => $tdsOnGenerated,
            'after_tds_total_commission' => $afterTdsTotalComm,
            // Column 2: Paid Commission & TDS Paid
            'paid_commission'            => $paidCommissionPeriod,
            'paid_comm_without_tds'      => $paidCommWithoutTds,
            'total_tds_gen_on_paid'      => $totalTdsGenOnPaid,
            'tds_paid'                   => $tdsPaidPeriod,
            'tds_unpaid'                 => $tdsUnpaid,
            // Column 3: Eligibility & Remaining Balance
            'eligibility_commission'     => $eligibilityComm,
            'tds_on_remaining'           => $tdsOnRemaining,
            'net_eligibility_commission' => $netEligibility,
        ];

        return [
            'company_id'        => $companyId,
            'statement_summary' => $statementSummary,
            'company'           => [
                'id'           => $company->id,
                'company_name' => $company->company_name,
                'company_logo' => $company->company_logo ? asset($company->company_logo) : null,
                'cin_no'       => $company->cin_no ?? null,
                'iso_no'       => $company->iso_no ?? null,
            ],
            'company_model'      => $company,
            'branch'             => null,
            'member'             => [
                'id'               => (int) $member->id,
                'member_id'        => $targetMemberCode,
                'service_id'       => $member->service_id ?? null,
                'member_name'      => $member->member_name,
                'designation_code' => $memberDesignation->designation_code ?? null,
                'designation_name' => $memberDesignation->designation_name ?? null,
            ],
            'passbooks'          => $passbookRows,
            'matrix_cadres'      => $sheetMatrixCadres,
            'matrix_totals'      => $matrixTotals,
            'commission_summary' => [
                'total_passbooks'                     => count($passbookRows),
                'grand_total_collection'              => $grandTotalCollection,
                'grand_total_plot_commission'         => $grandTotalPlotComm,
                'grand_total_construction_commission' => $grandTotalConstComm,
                'grand_total_cadre_sacrifice'         => $grandTotalSacrifice,
                'grand_total_net_payable'             => $grandTotalNetPayable,
                'tds_percent'                         => round($tdsPercent, 2),
                'grand_total_net_commission'          => $grandTotalNetCommission,
                'total_tds_amount'                    => $totalTdsAmount,
                'total_advance_taken'                 => $advanceSummary['total_advance_taken'],
                'advance_repaid'                      => $advanceSummary['advance_repaid'],
                'remaining_advance'                   => $advanceSummary['remaining_advance'],
                'commission_already_paid'             => $commissionAlreadyPaid,
                'commission_cash_paid'                => $commissionCashPaid,
                'commission_advance_cut'              => $commissionAdvanceCut,
                'final_net_balance'                   => $finalNetBalance,
            ],
            'site_visit_summary' => [
                'items'                        => $siteVisitItems,
                'total_eligible_site_visits'   => count($siteVisitItems),
                'total_site_visit_amount'      => $totalSiteVisitAmount,
                'already_paid'                 => $siteVisitAlreadyPaid,
                'remaining_site_visit_balance' => $remainingSiteVisitBalance,
            ],
        ];
    }

    /**
     * Reverse TDS calculation: works identically for both positive and negative amounts.
     */
    private function calculateReverseTds(float $amount, float $tdsPercent): float
    {
        if ($tdsPercent <= 0 || $tdsPercent >= 100 || $amount == 0.0) {
            return 0.00;
        }

        $gross = round(($amount * 100) / (100 - $tdsPercent), 2);
        return round($gross - $amount, 2);
    }

    private function formatDesignationRangeCode(?object $fromDesig, ?object $toDesig): string
    {
        if (!$fromDesig && !$toDesig) {
            return '';
        }
        $fromCode = $fromDesig ? trim((string) $fromDesig->designation_code) : '';
        $toCode   = $toDesig ? trim((string) $toDesig->designation_code) : '';

        if ($fromCode !== '' && $toCode !== '') {
            return $fromCode === $toCode ? $fromCode : "{$fromCode} - {$toCode}";
        }
        return $fromCode ?: $toCode;
    }

    private function resolveCadreRange($fromId, $toId, $designationsById, $designationsByDept): array
    {
        $fromDesig = $designationsById->get((int) $fromId);
        $toDesig   = $designationsById->get((int) $toId);

        if (!$fromDesig && !$toDesig) {
            return [];
        }
        if (!$fromDesig) {
            return [$toDesig];
        }
        if (!$toDesig) {
            return [$fromDesig];
        }

        $deptId = $fromDesig->department_id;
        $minPos = min((int) $fromDesig->position, (int) $toDesig->position);
        $maxPos = max((int) $fromDesig->position, (int) $toDesig->position);

        return $designationsByDept->get($deptId, collect())
            ->filter(fn($d) => (int) $d->position >= $minPos && (int) $d->position <= $maxPos)
            ->unique('position')
            ->sortByDesc('position')
            ->values()
            ->all();
    }

    private function resolvePassbookNo(object $declaration, array $fallbackMap): string
    {
        $pbNo = trim((string) ($declaration->pb_no ?? ''));
        if ($pbNo !== '') {
            return $pbNo;
        }
        return (string) ($fallbackMap[(int) $declaration->customer_id] ?? '');
    }

    private function fetchCustomersMap(array $customerIds): array
    {
        if (empty($customerIds)) {
            return [];
        }
        return DB::table('customers')
            ->whereIn('id', $customerIds)
            ->pluck('customer_name', 'id')
            ->toArray();
    }

    private function fetchFallbackPassbooks(int $companyId, array $customerIds): array
    {
        if (empty($customerIds)) {
            return [];
        }
        $rows = DB::table('receipt_vouchers')
            ->where('company_id', $companyId)
            ->whereIn('customer_id', $customerIds)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('passbook_no')
            ->orderByDesc('id')
            ->get(['customer_id', 'passbook_no']);

        $map = [];
        foreach ($rows as $r) {
            $cid = (int) $r->customer_id;
            if (!isset($map[$cid])) {
                $map[$cid] = (string) $r->passbook_no;
            }
        }
        return $map;
    }

    /**
     * Batch fetch Booking metadata (Plot No., Area Sqft, Status) per passbook_no.
     */
    private function fetchBookingsMetaByPassbook(int $companyId, array $passbookNos): array
    {
        if (empty($passbookNos)) {
            return [];
        }

        $bookings = DB::table('bookings')
            ->where('company_id', $companyId)
            ->whereIn('passbook_no', $passbookNos)
            ->whereNull('deleted_at')
            ->orderByRaw("CASE WHEN status != 'cancelled' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('id')
            ->get(['id', 'passbook_no', 'booking_number', 'booking_type', 'temp_plot', 'total_area', 'net_payable', 'status']);

        $bookingIds = $bookings->pluck('id')->all();

        // Batch fetch allotted plot numbers from booking_units + property_units
        $unitsByBooking = [];
        if (!empty($bookingIds) && Schema::hasTable('booking_units') && Schema::hasTable('property_units')) {
            $unitRows = DB::table('booking_units')
                ->join('property_units', 'booking_units.property_unit_id', '=', 'property_units.id')
                ->whereIn('booking_units.booking_id', $bookingIds)
                ->get(['booking_units.booking_id', 'property_units.unit_number', 'property_units.display_unit_number']);

            foreach ($unitRows as $ur) {
                $uName = trim((string) ($ur->display_unit_number ?: $ur->unit_number ?: ''));
                if ($uName !== '') {
                    $unitsByBooking[(int) $ur->booking_id][] = $uName;
                }
            }
        }

        $map = [];
        foreach ($bookings as $b) {
            $pb = trim((string) $b->passbook_no);
            if ($pb === '' || isset($map[$pb])) {
                continue;
            }

            $isCancelled = strtolower((string) $b->status) === 'cancelled';

            if ($isCancelled) {
                $plotNo = 'Cancelled';
            } elseif (strtolower((string) $b->booking_type) === 'token') {
                $plotNo = trim((string) ($b->temp_plot ?? '')) !== '' ? trim((string) $b->temp_plot) : 'Token';
            } else {
                $uList  = array_values(array_unique($unitsByBooking[(int) $b->id] ?? []));
                $plotNo = !empty($uList)
                    ? implode(', ', $uList)
                    : (trim((string) ($b->temp_plot ?? '')) ?: '-');
            }

           $map[$pb] = [
                'booking_id'     => (int) $b->id,
                'booking_number' => $b->booking_number,
                'plot_no'        => $plotNo,
                'area_sqft'      => (float) ($b->total_area ?? 0),
                'net_payable'    => round((float) ($b->net_payable ?? 0), 2),
                'is_cancelled'   => $isCancelled,
                'is_active'      => !$isCancelled,
            ];
        }

        return $map;
    }

    private function fetchReceiptsGrouped(int $companyId, array $passbookNos, array $activeBookingsByPb): array
    {
        if (empty($passbookNos)) {
            return [];
        }

        $bookingIds = array_values(array_unique(array_values($activeBookingsByPb)));
        $pbByBkgId  = array_flip($activeBookingsByPb);

        $directPbs  = array_values(array_diff($passbookNos, array_keys($activeBookingsByPb)));
        $numericPbs = array_values(array_filter(array_map('intval', $directPbs), fn($v) => $v > 0));

        $grouped = [];

        if (!empty($bookingIds)) {
            $bkgReceipts = DB::table('receipt_vouchers')
                ->whereIn('booking_id', $bookingIds)
                ->whereNull('deleted_at')
                ->where('status', 'active')
                ->orderBy('receipt_date', 'asc')
                ->orderBy('id', 'asc')
                ->get(['id', 'booking_id', 'passbook_no', 'receipt_date', 'receipt_type', 'amount']);

            foreach ($bkgReceipts as $rv) {
                $pb = $pbByBkgId[(int) $rv->booking_id] ?? (string) $rv->passbook_no;
                $grouped[$pb][] = $rv;
            }
        }

        if (!empty($directPbs)) {
            $pbReceipts = DB::table('receipt_vouchers')
                ->where('company_id', $companyId)
                ->whereIn('passbook_no', !empty($numericPbs) ? $numericPbs : $directPbs)
                ->whereNull('deleted_at')
                ->where('status', 'active')
                ->orderBy('receipt_date', 'asc')
                ->orderBy('id', 'asc')
                ->get(['id', 'booking_id', 'passbook_no', 'receipt_date', 'receipt_type', 'amount']);

            foreach ($pbReceipts as $rv) {
                $pb = (string) $rv->passbook_no;
                $grouped[$pb][] = $rv;
            }
        }

        $result = [];
        foreach ($grouped as $pb => $items) {
            $result[$pb] = collect($items);
        }

        return $result;
    }

    private function resolvePersonNamesMap(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $map = [];
        foreach (DB::table('adm_regist')->whereIn('member_id', $ids)->pluck('full_name', 'member_id') as $k => $v) {
            $map[$k] = "{$v} ({$k})";
        }
        foreach (DB::table('super_admins')->whereIn('ceo_id', $ids)->pluck('full_name', 'ceo_id') as $k => $v) {
            $map[$k] = $map[$k] ?? "{$v} ({$k})";
        }
        foreach (DB::table('directors')->whereIn('director_id', $ids)->pluck('full_name', 'director_id') as $k => $v) {
            $map[$k] = $map[$k] ?? "{$v} ({$k})";
        }

        return $map;
    }

    private function computeAdvanceSummary(int $companyId, string $memberCode, ?string $dateTo): array
    {
        $totalAdvanceTaken = 0.00;
        $advanceRepaid     = 0.00;

        if (!Schema::hasTable('member_loans')) {
            return [
                'total_advance_taken' => 0.00,
                'advance_repaid'      => 0.00,
                'remaining_advance'   => 0.00,
            ];
        }

        $loanQuery = DB::table('member_loans')
            ->leftJoin('debit_vouchers', 'member_loans.debit_voucher_id', '=', 'debit_vouchers.id')
            ->where('member_loans.company_id', $companyId)
            ->where('member_loans.member_id', $memberCode);

        if ($dateTo !== null) {
            $loanQuery->whereRaw('COALESCE(debit_vouchers.voucher_date, DATE(member_loans.created_at)) <= ?', [$dateTo]);
        }

        if (Schema::hasColumn('member_loans', 'status')) {
            $loanQuery->where('member_loans.status', '!=', 'inactive');
        }

        $loans             = $loanQuery->get(['member_loans.id', 'member_loans.total_amount']);
        $loanIds           = $loans->pluck('id')->all();
        $totalAdvanceTaken = round((float) $loans->sum('total_amount'), 2);

        if (!empty($loanIds) && Schema::hasTable('member_loan_repayments')) {
            $repayQuery = DB::table('member_loan_repayments')
                ->whereIn('member_loan_id', $loanIds);

            if ($dateTo !== null) {
                $repayQuery->whereDate('deduction_date', '<=', $dateTo);
            }

            if (Schema::hasColumn('member_loan_repayments', 'status')) {
                $repayQuery->where('status', '!=', 'inactive');
            }

            $advanceRepaid = round((float) $repayQuery->sum('amount_deducted'), 2);
        }

        return [
            'total_advance_taken' => $totalAdvanceTaken,
            'advance_repaid'      => $advanceRepaid,
            'remaining_advance'   => round($totalAdvanceTaken - $advanceRepaid, 2),
        ];
    }

    /**
     * Check whether member holds an Executive designation (position > 12, i.e., FM / ED).
     */
    public function isExecutiveMember(int $companyId, string $memberCode): bool
    {
        return DB::table('members as m')
            ->join('designations as d', 'm.designation_id', '=', 'd.id')
            ->where('m.company_id', $companyId)
            ->where('m.member_id', trim($memberCode))
            ->whereNull('m.deleted_at')
            ->where('d.status', 'active')
            ->whereNotNull('d.position')
            ->where('d.position', '>', self::MAX_MATRIX_CADRE_POSITION)
            ->exists();
    }

    /**
     * Compute Member Commission generated cap (Plot + Construction - Cadre Sacrifice)
     * for FIFO waterfall allocation between Member Sheet and FM/Executive Sheet.
     */
    public function computeMemberGeneratedCommissionTotal(
        int $companyId,
        string $memberCode,
        ?string $dateFrom,
        string $dateTo,
        bool $isAllTime
    ): float {
        $targetMemberCode = trim($memberCode);
        if ($targetMemberCode === '') {
            return 0.00;
        }

        $wildcardId = str_replace('/', '%', $targetMemberCode);

        $allActiveDesignations = DB::table('designations')
            ->where('status', 'active')
            ->orderByDesc('position')
            ->get();

        $designationsById   = $allActiveDesignations->keyBy('id');
        $designationsByDept = $allActiveDesignations->groupBy('department_id');

        $forms = DeclarationForm::whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'inactive');
            })
            ->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->orWhere(function ($sq) use ($companyId) {
                        $sq->whereNull('company_id')
                            ->whereIn('customer_id', function ($sub) use ($companyId) {
                                $sub->select('id')->from('customers')->where('company_id', $companyId);
                            });
                    });
            })
            ->where('declaration_form', 'LIKE', '%' . $wildcardId . '%')
            ->orderBy('id', 'asc')
            ->get();

        $commissionDeclarations = [];
        $customerIds            = [];

        foreach ($forms as $form) {
            $payload = $form->structured_payload;
            if (!is_array($payload)) {
                $payload = is_string($form->declaration_form)
                    ? (json_decode($form->declaration_form, true) ?: [])
                    : (is_array($form->declaration_form) ? $form->declaration_form : []);
            }

            $matchedCommissions = [];
            foreach (($payload['commissions'] ?? []) as $row) {
                if (isset($row['member_id']) && strcasecmp(trim((string) $row['member_id']), $targetMemberCode) === 0) {
                    $matchedCommissions[] = $row;
                }
            }

            if (empty($matchedCommissions)) {
                continue;
            }

            $matchedSacrifices = [];
            foreach (($payload['cadre_discount'] ?? []) as $row) {
                if (isset($row['member_id']) && strcasecmp(trim((string) $row['member_id']), $targetMemberCode) === 0) {
                    $matchedSacrifices[] = $row;
                }
            }
            if (empty($matchedSacrifices)) {
                foreach ($matchedCommissions as $cRow) {
                    if (!empty($cRow['cadre_sacrifice']) && !empty($cRow['sacrifice_from']) && !empty($cRow['sacrifice_to'])) {
                        $matchedSacrifices[] = [
                            'member_id'           => $cRow['member_id'] ?? '',
                            'from_designation_id' => $cRow['sacrifice_from'],
                            'to_designation_id'   => $cRow['sacrifice_to'],
                            'discount_type'       => $cRow['discount_type'] ?? 'both',
                            'discount_amount'     => round((float) ($cRow['cadre_discount_amount'] ?? 0), 2),
                        ];
                    }
                }
            }

            $commissionDeclarations[] = [
                'declaration' => $form,
                'commissions' => $matchedCommissions,
                'sacrifices'  => $matchedSacrifices,
            ];
            if (!empty($form->customer_id)) {
                $customerIds[] = (int) $form->customer_id;
            }
        }

        if (empty($commissionDeclarations)) {
            return 0.00;
        }

        $fallbackPassbooks = $this->fetchFallbackPassbooks($companyId, array_values(array_unique($customerIds)));
        $allPassbookNos    = [];

        foreach ($commissionDeclarations as &$item) {
            $pbNo = $this->resolvePassbookNo($item['declaration'], $fallbackPassbooks);
            $item['pb_no'] = $pbNo;
            if ($pbNo !== '') {
                $allPassbookNos[] = $pbNo;
            }
        }
        unset($item);

        $allPassbookNos     = array_values(array_unique($allPassbookNos));
        $bookingsMetaByPb   = $this->fetchBookingsMetaByPassbook($companyId, $allPassbookNos);
        $activeBookingsByPb = [];
        foreach ($bookingsMetaByPb as $pbKey => $bMeta) {
            if ($bMeta['is_active'] && !empty($bMeta['booking_id'])) {
                $activeBookingsByPb[$pbKey] = (int) $bMeta['booking_id'];
            }
        }

        $receiptsByPb = $this->fetchReceiptsGrouped($companyId, $allPassbookNos, $activeBookingsByPb);

        $processedPbs = [];
        $grandTotal   = 0.00;

        foreach ($commissionDeclarations as $entry) {
            $pbNo = $entry['pb_no'];
            if ($pbNo === '' || isset($processedPbs[$pbNo])) {
                continue;
            }
            $processedPbs[$pbNo] = true;

            $receipts         = $receiptsByPb[$pbNo] ?? collect();
            $principalBefore  = 0.00;
            $principalTillEnd = 0.00;

            foreach ($receipts as $rv) {
                $type = strtolower(trim((string) ($rv->receipt_type ?? '')));
                if (in_array($type, ['admission', 'penalty', 'offer'], true)) {
                    continue;
                }

                $rDate = substr((string) $rv->receipt_date, 0, 10);
                $amt   = (float) $rv->amount;

                if ($isAllTime) {
                    $principalTillEnd += $amt;
                } else {
                    if (!empty($dateFrom) && $rDate < $dateFrom) {
                        $principalBefore += $amt;
                    }
                    if ($rDate <= $dateTo) {
                        $principalTillEnd += $amt;
                    }
                }
            }

            $commissionable = $isAllTime
                ? round(max(0.0, $principalTillEnd - self::SITE_VISIT_PRINCIPAL_RESERVE), 2)
                : round(
                    max(0.0, $principalTillEnd - self::SITE_VISIT_PRINCIPAL_RESERVE)
                        - max(0.0, $principalBefore - self::SITE_VISIT_PRINCIPAL_RESERVE),
                    2
                );

            if ($commissionable <= 0) {
                continue;
            }

            $plotCadres  = [];
            $constCadres = [];

            foreach ($entry['commissions'] as $commRow) {
                $discountType = strtolower(trim((string) ($commRow['discount_type'] ?? 'both')));
                $commObj      = is_array($commRow['commission'] ?? null) ? $commRow['commission'] : [];

                $allowPlot  = in_array($discountType, ['plot', 'both'], true)
                    || ($discountType === '' && ((float) ($commObj['plot'] ?? 0) > 0));
                $allowConst = in_array($discountType, ['construction', 'both'], true)
                    || ($discountType === '' && ((float) ($commObj['construction'] ?? 0) > 0));

                $cadreList = $this->resolveCadreRange(
                    $commRow['designation_from'] ?? null,
                    $commRow['designation_to'] ?? null,
                    $designationsById,
                    $designationsByDept
                );

                foreach ($cadreList as $desig) {
                    $posKey = (int) $desig->position;
                    if ($allowPlot && !isset($plotCadres[$posKey])) {
                        $pct = (float) $desig->plot_commission;
                        $plotCadres[$posKey] = [
                            'percent'    => $pct,
                            'collection' => $commissionable,
                            'amount'     => round($commissionable * ($pct / 100), 2),
                        ];
                    }
                    if ($allowConst && !isset($constCadres[$posKey])) {
                        $pct = (float) $desig->construction_commission;
                        $constCadres[$posKey] = [
                            'percent'    => $pct,
                            'collection' => $commissionable,
                            'amount'     => round($commissionable * ($pct / 100), 2),
                        ];
                    }
                }
            }

            $bkgNetPayable = round((float) ($bookingsMetaByPb[$pbNo]['net_payable'] ?? 0), 2);
            if ($bkgNetPayable <= 0 && !empty($entry['sacrifices']) && !empty($entry['declaration']->customer_id)) {
                $bkgNetPayable = round((float) (DB::table('bookings')
                    ->where('company_id', $companyId)
                    ->where('customer_id', $entry['declaration']->customer_id)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->orderByDesc('id')
                    ->value('net_payable') ?? 0), 2);
            }

            $cadreSyncService = app(BookingCadreSyncService::class);
            $plotFifo = $cadreSyncService->applyAscendingFifoSacrifices(
                $plotCadres,
                $entry['sacrifices'],
                $bkgNetPayable,
                'plot',
                $designationsById,
                $designationsByDept
            );
            $constFifo = $cadreSyncService->applyAscendingFifoSacrifices(
                $constCadres,
                $entry['sacrifices'],
                $bkgNetPayable,
                'construction',
                $designationsById,
                $designationsByDept
            );

            $grandTotal = round($grandTotal + $plotFifo['total_effective_amt'] + $constFifo['total_effective_amt'], 2);
        }

        return round(max(0.0, $grandTotal), 2);
    }

    /**
     * Fetch all active TDS Paid entries for a member in a company & period:
     * 1. Direct Member TDS DVs (member_commission_payouts where payout_type = 'tds')
     * 2. Vendor / Consolidated TDS DVs (debit_vouchers.paid_tds_member JSON split)
     */
    public function fetchCombinedTdsPaidRecords(
        int $companyId,
        string $memberCode,
        ?string $dateFrom,
        ?string $dateTo,
        bool $isAllTime
    ): array {
        $memberCode  = trim($memberCode);
        $targetUpper = strtoupper($memberCode);
        $records     = [];
        $seenDvIds   = [];

        // 1. Direct Member TDS DVs
        if (Schema::hasTable('member_commission_payouts')) {
            $directQ = DB::table('member_commission_payouts as mcp')
                ->leftJoin('debit_vouchers as dv', 'mcp.debit_voucher_id', '=', 'dv.id')
                ->where('mcp.company_id', $companyId)
                ->where('mcp.member_id', $memberCode)
                ->where('mcp.payout_type', 'tds')
                ->where('mcp.status', 'active')
                ->where(function ($q) {
                    $q->whereNull('mcp.debit_voucher_id')
                        ->orWhere(function ($sq) {
                            $sq->whereNull('dv.deleted_at')
                                ->whereNotIn('dv.status', ['cancelled', 'rejected', 'inactive']);
                        });
                })
                ->orderBy('mcp.payout_date', 'asc')
                ->orderBy('mcp.id', 'asc');

            if (!$isAllTime) {
                if (!empty($dateFrom) && !empty($dateTo)) {
                    $directQ->whereBetween('mcp.payout_date', [$dateFrom, $dateTo]);
                } elseif (!empty($dateFrom)) {
                    $directQ->whereDate('mcp.payout_date', '>=', $dateFrom);
                } elseif (!empty($dateTo)) {
                    $directQ->whereDate('mcp.payout_date', '<=', $dateTo);
                }
            }

            foreach (
                $directQ->get([
                    'mcp.id as payout_id',
                    'mcp.debit_voucher_id as dv_id',
                    'mcp.amount_paid',
                    'mcp.payout_date',
                    'dv.dv_no',
                    'dv.voucher_date',
                    'dv.payment_mode',
                ]) as $r
            ) {
                $amt = round((float) ($r->amount_paid ?? 0), 2);
                if ($amt <= 0) {
                    continue;
                }
                if (!empty($r->dv_id)) {
                    $seenDvIds[(int) $r->dv_id] = true;
                }
                $sortDate = $r->voucher_date
                    ? substr((string) $r->voucher_date, 0, 10)
                    : substr((string) ($r->payout_date ?? ''), 0, 10);

                $records[] = [
                    'sort_date'    => $sortDate,
                    'sort_id'      => (int) ($r->dv_id ?: $r->payout_id),
                    'payout_id'    => (int) $r->payout_id,
                    'dv_id'        => $r->dv_id ? (int) $r->dv_id : null,
                    'dv_no'        => (string) ($r->dv_no ?: ('DV #' . ($r->dv_id ?? '-'))),
                    'voucher_date' => $sortDate !== '' ? Carbon::parse($sortDate)->format('d-M-Y') : '-',
                    'amount'       => $amt,
                    'payment_mode' => strtoupper((string) ($r->payment_mode ?? '')),
                    'is_vendor'    => false,
                ];
            }
        }

        // 2. Vendor / Non-Member TDS DVs (paid_tds_member JSON)
        if (Schema::hasColumn('debit_vouchers', 'paid_tds_member')) {
            $vendorQ = DB::table('debit_vouchers')
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->whereNotIn('status', ['cancelled', 'rejected', 'inactive'])
                ->whereNotNull('paid_tds_member')
                ->where('paid_tds_member', 'LIKE', '%"' . $memberCode . '"%')
                ->orderBy('voucher_date', 'asc')
                ->orderBy('id', 'asc');

            if (!$isAllTime) {
                if (!empty($dateFrom) && !empty($dateTo)) {
                    $vendorQ->whereBetween('voucher_date', [$dateFrom, $dateTo]);
                } elseif (!empty($dateFrom)) {
                    $vendorQ->whereDate('voucher_date', '>=', $dateFrom);
                } elseif (!empty($dateTo)) {
                    $vendorQ->whereDate('voucher_date', '<=', $dateTo);
                }
            }

            foreach ($vendorQ->get(['id', 'dv_no', 'voucher_date', 'payment_mode', 'paid_tds_member']) as $dv) {
                if (isset($seenDvIds[(int) $dv->id])) {
                    continue;
                }

                $decoded = is_string($dv->paid_tds_member)
                    ? json_decode($dv->paid_tds_member, true)
                    : (is_array($dv->paid_tds_member) ? $dv->paid_tds_member : null);

                if (!is_array($decoded)) {
                    continue;
                }

                $matchedEntry = null;
                foreach ($decoded as $mKey => $entryVal) {
                    if (strtoupper(trim((string) $mKey)) === $targetUpper) {
                        $matchedEntry = $entryVal;
                        break;
                    }
                }

                if ($matchedEntry === null) {
                    continue;
                }

                $entries = (isset($matchedEntry['tds_amount']) || isset($matchedEntry['dv_no']))
                    ? [$matchedEntry]
                    : (is_array($matchedEntry) ? $matchedEntry : []);

                $sortDate = $dv->voucher_date ? substr((string) $dv->voucher_date, 0, 10) : '';

                foreach ($entries as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $amt = round((float) ($item['tds_amount'] ?? 0), 2);
                    if ($amt <= 0) {
                        continue;
                    }

                    $records[] = [
                        'sort_date'    => $sortDate,
                        'sort_id'      => (int) $dv->id,
                        'payout_id'    => 0,
                        'dv_id'        => (int) $dv->id,
                        'dv_no'        => (string) (!empty($item['dv_no']) ? $item['dv_no'] : $dv->dv_no),
                        'voucher_date' => $sortDate !== '' ? Carbon::parse($sortDate)->format('d-M-Y') : '-',
                        'amount'       => $amt,
                        'payment_mode' => strtoupper((string) ($dv->payment_mode ?? '')),
                        'is_vendor'    => true,
                    ];
                }
            }
        }

        usort($records, fn($a, $b) => [$a['sort_date'], $a['sort_id']] <=> [$b['sort_date'], $b['sort_id']]);

        return $records;
    }

    /**
     * Unified FIFO Waterfall Engine for Member Sheet ('member') & FM/Executive Sheet ('executive').
     * - Normal Members (position <= 12): 100% Paid Comm & TDS Paid stays in Member Sheet.
     * - Executive Members (position > 12): Paid Comm settles Member Sheet first (up to $memberCommCap);
     *   remaining overflow goes to FM/Executive Sheet. Same FIFO waterfall applies to T.D.S Paid.
     */
    public function resolveFifoPayoutBreakdown(
        int $companyId,
        string $memberCode,
        string $scope,
        ?float $memberCommCap,
        ?string $dateFrom,
        ?string $dateTo,
        bool $isAllTime,
        float $fallbackTdsPct = 0.0
    ): array {
        $scope        = strtolower($scope) === 'executive' ? 'executive' : 'member';
        $isExecMember = ($scope === 'executive') ? true : $this->isExecutiveMember($companyId, $memberCode);
        $hasTdsCol    = Schema::hasTable('member_commission_payouts')
            && Schema::hasColumn('member_commission_payouts', 'tds_percent');

        $commRecords = collect();
        if (Schema::hasTable('member_commission_payouts')) {
            $commQ = DB::table('member_commission_payouts as mcp')
                ->leftJoin('debit_vouchers as dv', 'mcp.debit_voucher_id', '=', 'dv.id')
                ->where('mcp.company_id', $companyId)
                ->where('mcp.member_id', trim($memberCode))
                ->where('mcp.payout_type', 'commission')
                ->where('mcp.status', 'active')
                ->where(function ($q) {
                    $q->whereNull('mcp.debit_voucher_id')
                        ->orWhere(function ($sq) {
                            $sq->whereNull('dv.deleted_at')
                                ->whereNotIn('dv.status', ['cancelled', 'rejected', 'inactive']);
                        });
                })
                ->orderBy('mcp.payout_date', 'asc')
                ->orderBy('mcp.id', 'asc');

            if (!$isAllTime) {
                if (!empty($dateFrom) && !empty($dateTo)) {
                    $commQ->whereBetween('mcp.payout_date', [$dateFrom, $dateTo]);
                } elseif (!empty($dateFrom)) {
                    $commQ->whereDate('mcp.payout_date', '>=', $dateFrom);
                } elseif (!empty($dateTo)) {
                    $commQ->whereDate('mcp.payout_date', '<=', $dateTo);
                }
            }

            $cols = [
                'mcp.id as payout_id',
                'mcp.debit_voucher_id as dv_id',
                'mcp.amount_paid',
                'mcp.payout_date',
                'mcp.payout_type',
                'dv.dv_no',
                'dv.voucher_date',
                'dv.payment_mode',
            ];
            if ($hasTdsCol) {
                $cols[] = 'mcp.tds_percent';
            }

            $commRecords = $commQ->get($cols);
        }

        // Step 1: FIFO Waterfall Allocation for Commission Paid
        $memberRemainingCap = $isExecMember ? max(0.0, (float) ($memberCommCap ?? 0.0)) : INF;
        $memberSlabs        = [];
        $execSlabs          = [];
        $memberCommRows     = [];
        $execCommRows       = [];

        foreach ($commRecords as $rec) {
            $amt     = round((float) ($rec->amount_paid ?? 0), 2);
            $slabTds = ($hasTdsCol && $rec->tds_percent !== null) ? (float) $rec->tds_percent : $fallbackTdsPct;
            $slabKey = number_format($slabTds, 4, '.', '');

            $baseDvNo = (string) ($rec->dv_no ?: ('DV #' . ($rec->dv_id ?? '-')));
            $vDateFmt = $rec->voucher_date
                ? Carbon::parse($rec->voucher_date)->format('d-M-Y')
                : ($rec->payout_date ? Carbon::parse($rec->payout_date)->format('d-M-Y') : '-');
            $payMode  = strtoupper((string) ($rec->payment_mode ?? ''));

            if (!$isExecMember) {
                $forMember = $amt;
                $forExec   = 0.00;
            } else {
                $forMember          = ($amt > 0 && $memberRemainingCap > 0) ? round(min($amt, $memberRemainingCap), 2) : 0.00;
                $memberRemainingCap = round(max(0.0, $memberRemainingCap - $forMember), 2);
                $forExec            = round($amt - $forMember, 2);
            }

            if ($forMember != 0.0) {
                $memberSlabs[$slabKey] = ($memberSlabs[$slabKey] ?? 0.0) + $forMember;
                $dvLabel = ($isExecMember && $forExec > 0.005)
                    ? "{$baseDvNo} (Part of ₹" . number_format($amt, 2) . ')'
                    : $baseDvNo;

                $memberCommRows[] = [
                    'payout_id'    => (int) $rec->payout_id,
                    'dv_id'        => $rec->dv_id ? (int) $rec->dv_id : null,
                    'payout_type'  => $rec->payout_type,
                    'dv_no'        => $dvLabel,
                    'voucher_date' => $vDateFmt,
                    'amount'       => $forMember,
                    'payment_mode' => $payMode,
                ];
            }

            if ($forExec != 0.0) {
                $execSlabs[$slabKey] = ($execSlabs[$slabKey] ?? 0.0) + $forExec;
                $dvLabel = ($forMember > 0.005)
                    ? "{$baseDvNo} (Overflow of ₹" . number_format($amt, 2) . ')'
                    : $baseDvNo;

                $execCommRows[] = [
                    'payout_id'    => (int) $rec->payout_id,
                    'dv_id'        => $rec->dv_id ? (int) $rec->dv_id : null,
                    'payout_type'  => $rec->payout_type,
                    'dv_no'        => $dvLabel,
                    'voucher_date' => $vDateFmt,
                    'amount'       => $forExec,
                    'payment_mode' => $payMode,
                ];
            }
        }

        $calcSlabTotals = function (array $slabs): array {
            $paid  = 0.00;
            $gross = 0.00;
            foreach ($slabs as $rateStr => $slabPaid) {
                $rate  = (float) $rateStr;
                $paid += $slabPaid;
                if ($rate > 0 && $rate < 100 && $slabPaid != 0.0) {
                    $gross += ($slabPaid * 100) / (100 - $rate);
                } else {
                    $gross += $slabPaid;
                }
            }
            $paid  = round($paid, 2);
            $gross = round($gross, 2);
            return [
                'paid'    => $paid,
                'gross'   => $gross,
                'tds_gen' => round($gross - $paid, 2),
            ];
        };

        $memberTotals = $calcSlabTotals($memberSlabs);
        $execTotals   = $calcSlabTotals($execSlabs);

        // Step 2: FIFO Waterfall Allocation for T.D.S Paid (Direct + Vendor JSON)
        $allTdsRecords = $this->fetchCombinedTdsPaidRecords($companyId, $memberCode, $dateFrom, $dateTo, $isAllTime);
        $memberTdsCap  = $isExecMember ? max(0.0, $memberTotals['tds_gen']) : INF;
        $memberTdsPaid = 0.00;
        $execTdsPaid   = 0.00;
        $memberTdsRows = [];
        $execTdsRows   = [];

        foreach ($allTdsRecords as $tRec) {
            $amt    = round((float) $tRec['amount'], 2);
            $vTag   = !empty($tRec['is_vendor']) ? ' [Vendor TDS]' : '';
            $baseNo = $tRec['dv_no'] . $vTag;

            if (!$isExecMember) {
                $forMemberTds = $amt;
                $forExecTds   = 0.00;
            } else {
                $forMemberTds = ($amt > 0 && $memberTdsCap > 0) ? round(min($amt, $memberTdsCap), 2) : 0.00;
                $memberTdsCap = round(max(0.0, $memberTdsCap - $forMemberTds), 2);
                $forExecTds   = round($amt - $forMemberTds, 2);
            }

            if ($forMemberTds > 0) {
                $memberTdsPaid = round($memberTdsPaid + $forMemberTds, 2);
                $label = ($isExecMember && $forExecTds > 0.005)
                    ? "{$baseNo} (Part of ₹" . number_format($amt, 2) . ')'
                    : $baseNo;

                $memberTdsRows[] = [
                    'payout_id'    => $tRec['payout_id'],
                    'dv_id'        => $tRec['dv_id'],
                    'payout_type'  => 'tds',
                    'dv_no'        => $label,
                    'voucher_date' => $tRec['voucher_date'],
                    'amount'       => $forMemberTds,
                    'payment_mode' => $tRec['payment_mode'],
                ];
            }

            if ($forExecTds > 0) {
                $execTdsPaid = round($execTdsPaid + $forExecTds, 2);
                $label = ($forMemberTds > 0.005)
                    ? "{$baseNo} (Overflow of ₹" . number_format($amt, 2) . ')'
                    : $baseNo;

                $execTdsRows[] = [
                    'payout_id'    => $tRec['payout_id'],
                    'dv_id'        => $tRec['dv_id'],
                    'payout_type'  => 'tds',
                    'dv_no'        => $label,
                    'voucher_date' => $tRec['voucher_date'],
                    'amount'       => $forExecTds,
                    'payment_mode' => $tRec['payment_mode'],
                ];
            }
        }

        if ($scope === 'executive') {
            return [
                'paid_commission'       => $execTotals['paid'],
                'paid_comm_without_tds' => $execTotals['gross'],
                'total_tds_gen_on_paid' => $execTotals['tds_gen'],
                'tds_paid'              => $execTdsPaid,
                'tds_unpaid'            => round($execTotals['tds_gen'] - $execTdsPaid, 2),
                'commission_rows'       => $execCommRows,
                'tds_rows'              => $execTdsRows,
            ];
        }

        return [
            'paid_commission'       => $memberTotals['paid'],
            'paid_comm_without_tds' => $memberTotals['gross'],
            'total_tds_gen_on_paid' => $memberTotals['tds_gen'],
            'tds_paid'              => $memberTdsPaid,
            'tds_unpaid'            => round($memberTotals['tds_gen'] - $memberTdsPaid, 2),
            'commission_rows'       => $memberCommRows,
            'tds_rows'              => $memberTdsRows,
        ];
    }

    /**
     * Fetch active Debit Vouchers for Paid Commission or T.D.S Paid drilldown modal
     * (FIFO-scoped for Member Sheet vs FM/Executive Sheet + includes Vendor TDS JSON).
     */
    public function getMemberDebitVouchers(
        int $companyId,
        string $memberId,
        string $payoutType = 'commission',
        ?string $dateFrom = null,
        ?string $dateTo = null,
        string $scope = 'member'
    ): array {
        $memberId   = trim($memberId);
        $payoutType = in_array(strtolower($payoutType), ['commission', 'tds'], true)
            ? strtolower($payoutType)
            : 'commission';
        $scope      = strtolower($scope) === 'executive' ? 'executive' : 'member';
        $isAllTime  = empty($dateFrom) && empty($dateTo);
        $effDateTo  = !empty($dateTo) ? $dateTo : now()->toDateString();

        $tdsRule        = TdsSetting::getTdsRateForDate($effDateTo);
        $fallbackTdsPct = is_object($tdsRule) ? (float) ($tdsRule->tds_percent ?? 0) : (float) ($tdsRule ?? 0);

        $memberCap = ($scope === 'executive' || $this->isExecutiveMember($companyId, $memberId))
            ? $this->computeMemberGeneratedCommissionTotal($companyId, $memberId, $dateFrom, $effDateTo, $isAllTime)
            : null;

        $fifo = $this->resolveFifoPayoutBreakdown(
            $companyId,
            $memberId,
            $scope,
            $memberCap,
            $dateFrom,
            $effDateTo,
            $isAllTime,
            $fallbackTdsPct
        );

        $rows     = $payoutType === 'tds' ? $fifo['tds_rows'] : $fifo['commission_rows'];
        $totalSum = $payoutType === 'tds' ? $fifo['tds_paid'] : $fifo['paid_commission'];

        return [
            'company_id'  => $companyId,
            'member_id'   => $memberId,
            'payout_type' => $payoutType,
            'scope'       => $scope,
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
            'rows'        => $rows,
            'total_sum'   => round((float) $totalSum, 2),
        ];
    }
}
