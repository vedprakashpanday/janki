<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Schema;


class PassbookLedgerApiController extends Controller
{
    private function authenticateFromTokenIfNeeded(Request $request): void
    {
        if (!auth()->check() && $request->filled('token')) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($token && $token->tokenable) {
                auth()->setUser($token->tokenable);
            }
        }
    }

    /**
     * Strictly Master Admin / Developer only (Excludes CEO, Director, Privileged Employee, Normal Employee)
     */
    private function isTrueAdmin($context): bool
    {
        if (!$context) {
            return false;
        }

        $roleLvl = strtolower((string) ($context->role_level ?? ''));

        return empty($context->is_privileged)
            && empty($context->is_ceo)
            && empty($context->is_director)
            && in_array($roleLvl, ['admin', 'developer'], true);
    }

    private function isTrueCeo($context): bool
    {
        if (!$context) {
            return false;
        }

        $roleLvl = strtolower((string) ($context->role_level ?? ''));

        return empty($context->is_privileged)
            && ($roleLvl === 'ceo' || !empty($context->is_ceo));
    }

    private function isTrueDirector($context): bool
    {
        if (!$context) {
            return false;
        }

        $roleLvl = strtolower((string) ($context->role_level ?? ''));

        return empty($context->is_privileged)
            && ($roleLvl === 'director' || !empty($context->is_director));
    }

    private function isTrueAdminOrCeo($context): bool
    {
        return $this->isTrueAdmin($context) || $this->isTrueCeo($context);
    }

    /**
     * Summary visibility:
     * - Admin & CEO: Allowed
     * - Director: Allowed (strictly scoped to own assigned company)
     * - Employee & Privileged Employee (with Admin Power): Strictly Hidden
     */
    private function canViewSummary($context): bool
    {
        return $this->isTrueAdmin($context)
            || $this->isTrueCeo($context)
            || $this->isTrueDirector($context);
    }

    /**
     * Resolve effective allowed company IDs for current request:
     * - Admin / CEO: null (all companies) or selected company_id
     * - Director: only assigned company IDs (from company_director / company_id)
     * - Employee (including Privileged Employee) / others: only own company_id
     */
    private function resolveScopedCompanyIds(Request $request, $context): ?array
    {
        $requestedCompId = $request->filled('company_id') ? (int) $request->input('company_id') : null;

        if ($this->isTrueAdminOrCeo($context)) {
            return $requestedCompId ? [$requestedCompId] : null;
        }

        if (!empty($context->is_director)) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            if (empty($allowedIds) && !empty($context->company_id)) {
                $allowedIds = [(int) $context->company_id];
            }
            if ($requestedCompId && in_array($requestedCompId, $allowedIds, true)) {
                return [$requestedCompId];
            }
            return !empty($allowedIds) ? $allowedIds : [0];
        }

        return !empty($context->company_id) ? [(int) $context->company_id] : [0];
    }

    /**
     * Init Context: Companies dropdown, company scope & summary visibility flag
     */
    public function initContext()
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $canAll = $this->isTrueAdminOrCeo($context);
        $canSummary = $this->canViewSummary($context);

        $companiesQuery = Company::query()->orderBy('company_name', 'asc');
        if (!$canAll) {
            if (!empty($context->is_director)) {
                $allowedIds = $this->getAllowedCompanyIds($context);
                if (empty($allowedIds) && !empty($context->company_id)) {
                    $allowedIds = [(int) $context->company_id];
                }
                $companiesQuery->whereIn('id', !empty($allowedIds) ? $allowedIds : [0]);
            } else {
                $companiesQuery->where('id', !empty($context->company_id) ? (int) $context->company_id : 0);
            }
        }

        $companies = $companiesQuery->get(['id', 'company_name', 'company_code']);
        $defaultCompanyId = $canAll
            ? ''
            : ($companies->count() === 1
                ? (string) $companies->first()->id
                : (string) ($context->company_id ?? ($companies->first()->id ?? '')));

        return response()->json([
            'status' => 'success',
            'data'   => [
                'can_select_all_companies' => $canAll,
                'can_view_summary'         => $canSummary,
                'default_company_id'       => $defaultCompanyId,
                'companies'                => $companies,
            ],
        ]);
    }

    /**
     * Desktop DataTable & Mobile Paginated Listing
     */
    public function index(Request $request)
    {
        try {
            $context = $this->getGlobalContext();
            if (!$context) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
            }

            $canSummary = $this->canViewSummary($context);
            $allRows = $this->buildPassbookLedgerDataset($request, $context);
            $totalRecords = count($allRows);

            $rawSearch = is_array($request->input('search'))
                ? $request->input('search.value')
                : $request->input('mobile_search');
            $search = strtolower(trim((string) $rawSearch));

            if ($search !== '') {
                $filteredRows = array_values(array_filter($allRows, function ($row) use ($search) {
                    $haystack = strtolower(implode(' ', [
                        $row['passbook_no'],
                        $row['company_code'],
                        $row['customer_name'],
                        $row['date_of_booking'],
                        $row['plot_no'],
                        $row['extent'],
                        $row['booking_status'],
                        $row['allotment_status'],
                        $row['agreement_status'],
                        $row['registry_status'],
                        $row['payment_term'],
                        $row['phase'],
                        $row['property_type'],
                        $row['md_name'],
                        $row['associate_member'],
                    ]));
                    return str_contains($haystack, $search);
                }));
            } else {
                $filteredRows = $allRows;
            }

            $totalFiltered = count($filteredRows);
            $summary = $canSummary ? $this->computeSummaryTotals($filteredRows) : null;

            // Mobile Load-More Pagination
            if ($request->input('is_mobile') === 'true') {
                $page   = max(1, (int) $request->input('page', 1));
                $limit  = max(1, min(50, (int) $request->input('limit', 15)));
                $offset = ($page - 1) * $limit;

                $slice = array_slice($filteredRows, $offset, $limit);
                foreach ($slice as $i => &$item) {
                    $item['sl_no'] = $offset + $i + 1;
                }
                unset($item);

                return response()->json([
                    'status'           => 'success',
                    'data'             => $slice,
                    'has_more'         => ($offset + $limit) < $totalFiltered,
                    'total'            => $totalFiltered,
                    'can_view_summary' => $canSummary,
                    'summary'          => $summary,
                ]);
            }

            // Desktop DataTable Pagination
            $start  = max(0, (int) $request->input('start', 0));
            $length = (int) $request->input('length', 25);

            $pageSlice = ($length === -1)
                ? $filteredRows
                : array_slice($filteredRows, $start, $length);

            foreach ($pageSlice as $i => &$item) {
                $item['sl_no'] = $start + $i + 1;
            }
            unset($item);

            return response()->json([
                'draw'             => intval($request->input('draw', 0)),
                'recordsTotal'     => $totalRecords,
                'recordsFiltered'  => $totalFiltered,
                'can_view_summary' => $canSummary,
                'summary'          => $summary,
                'data'             => $pageSlice,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Excel (UTF-8 CSV) Export with Exact 19 Columns (+ Grand Total Row for Admin Only)
     */
    public function exportExcel(Request $request)
    {
        $this->authenticateFromTokenIfNeeded($request);
        $context = $this->getGlobalContext();
        if (!$context) {
            abort(401, 'Unauthorized Access.');
        }

        $canSummary = $this->canViewSummary($context);
        $rows = $this->buildPassbookLedgerDataset($request, $context);

        $search = strtolower(trim((string) $request->input('search_text', '')));
        if ($search !== '') {
            $rows = array_values(array_filter($rows, function ($row) use ($search) {
                $haystack = strtolower(implode(' ', [
                    $row['passbook_no'],
                    $row['company_code'],
                    $row['customer_name'],
                    $row['plot_no'],
                    $row['booking_status'],
                    $row['allotment_status'],
                    $row['agreement_status'],
                    $row['registry_status'],
                    $row['phase'],
                    $row['property_type'],
                    $row['md_name'],
                    $row['associate_member'],
                ]));
                return str_contains($haystack, $search);
            }));
        }

        $summary  = $canSummary ? $this->computeSummaryTotals($rows) : null;
        $fileName = 'Passbook_Ledger_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $callback = function () use ($rows, $summary, $canSummary) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'Sl No',
                'PB No',
                'Customer Name',
                'Date of Booking',
                'Plot No',
                'Extent',
                'Booking Status',
                'Allotment',
                'Agreement',
                'Registry',
                'Total Unit Cost',
                'Deposit Amount',
                'Remaining Amount',
                'Total Discount',
                'Payment Term',
                'Phase',
                'Property Type',
                'MD',
                'Associate Member',
            ]);

            foreach ($rows as $idx => $r) {
                fputcsv($file, [
                    $idx + 1,
                    $r['passbook_no'],
                    $r['customer_name'],
                    $r['date_of_booking'],
                    $r['plot_no'],
                    $r['extent'],
                    $r['booking_status'],
                    $r['allotment_status'],
                    $r['agreement_status'],
                    $r['registry_status'],
                    number_format((float) $r['total_unit_cost_raw'], 2, '.', ''),
                    number_format((float) $r['deposit_amount_raw'], 2, '.', ''),
                    number_format((float) $r['remaining_amount_raw'], 2, '.', ''),
                    number_format((float) $r['total_discount_raw'], 2, '.', ''),
                    $r['payment_term'],
                    $r['phase'],
                    $r['property_type'],
                    $r['md_name'],
                    $r['associate_member'],
                ]);
            }

            if ($canSummary && $summary) {
                fputcsv($file, [
                    '',
                    'TOTAL (' . count($rows) . ' Passbooks)',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    number_format((float) $summary['total_unit_cost_raw'], 2, '.', ''),
                    number_format((float) $summary['total_deposit_raw'], 2, '.', ''),
                    number_format((float) $summary['total_remaining_raw'], 2, '.', ''),
                    number_format((float) $summary['total_discount_raw'], 2, '.', ''),
                    '',
                    '',
                    '',
                    '',
                    '',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Landscape A4 Print PDF (Spatie Browsershot with Watermark + Per-Page Footer)
     */
    public function printReport(Request $request)
    {
        $this->authenticateFromTokenIfNeeded($request);
        $context = $this->getGlobalContext();
        if (!$context) {
            abort(401, 'Unauthorized Access.');
        }

        $canSummary = $this->canViewSummary($context);
        $rows = $this->buildPassbookLedgerDataset($request, $context);

        $search = strtolower(trim((string) $request->input('search_text', '')));
        if ($search !== '') {
            $rows = array_values(array_filter($rows, function ($row) use ($search) {
                $haystack = strtolower(implode(' ', [
                    $row['passbook_no'],
                    $row['company_code'],
                    $row['customer_name'],
                    $row['date_of_booking'],
                    $row['plot_no'],
                    $row['extent'],
                    $row['booking_status'],
                    $row['allotment_status'],
                    $row['agreement_status'],
                    $row['registry_status'],
                    $row['payment_term'],
                    $row['phase'],
                    $row['property_type'],
                    $row['md_name'],
                    $row['associate_member'],
                ]));
                return str_contains($haystack, $search);
            }));
        }

        foreach ($rows as $idx => &$r) {
            $r['sl_no'] = $idx + 1;
        }
        unset($r);

        $summary = $canSummary ? $this->computeSummaryTotals($rows) : null;

        $canAll = $this->isTrueAdminOrCeo($context);
        $scopedCompanyIds = $this->resolveScopedCompanyIds($request, $context);

        if ($scopedCompanyIds !== null && count($scopedCompanyIds) === 1 && $scopedCompanyIds[0] > 0) {
            $selectedCompId = $scopedCompanyIds[0];
        } else {
            $selectedCompId = !empty($context->company_id) ? (int) $context->company_id : 1;
        }

        $company = Company::find($selectedCompId) ?? Company::first();
        $branch  = (!empty($context->branch_id) && !$request->filled('company_id'))
            ? Branch::find($context->branch_id)
            : null;

        [$effectiveFrom, $effectiveTo] = $this->resolveEffectiveDateBounds($request);

        if ($scopedCompanyIds === null) {
            $companyLabel = 'All Companies';
        } elseif (count($scopedCompanyIds) > 1) {
            $companyLabel = 'Assigned Companies';
        } else {
            $companyLabel = $company->company_name ?? '-';
        }

        $filterMeta = [
            'company_label' => $companyLabel,
            'passbook_no'   => trim((string) $request->input('passbook_no', '')) ?: 'All Passbooks',
            'period_label'  => ($effectiveFrom && $effectiveTo)
                ? (Carbon::parse($effectiveFrom)->format('d/m/Y') . ' to ' . Carbon::parse($effectiveTo)->format('d/m/Y'))
                : ($effectiveFrom
                    ? ('From ' . Carbon::parse($effectiveFrom)->format('d/m/Y'))
                    : ($effectiveTo ? ('Up to ' . Carbon::parse($effectiveTo)->format('d/m/Y')) : 'All Time')),
            'printed_at'    => now()->format('d/m/Y, h:i A'),
        ];

      $printedByLabel = $this->resolvePrintedByLabel();

        $allColumns = [
            'sl_no',
            'passbook_no',
            'customer_name',
            'date_of_booking',
            'plot_no',
            'extent',
            'booking_status',
            'allotment_status',
            'agreement_status',
            'registry_status',
            'total_unit_cost',
            'deposit_amount',
            'remaining_amount',
            'total_discount',
            'payment_term',
            'phase',
            'property_type',
            'md_name',
            'associate_member',
        ];

        $rawCols = trim((string) $request->input('cols', ''));
        if ($rawCols !== '') {
            $requestedCols = array_map('trim', explode(',', $rawCols));
            $visibleCols   = array_values(array_intersect($allColumns, $requestedCols));
        } else {
            $visibleCols = $allColumns;
        }
        if (empty($visibleCols)) {
            $visibleCols = $allColumns;
        }

        $viewData = [
            'rows'           => $rows,
            'summary'        => $summary,
            'canViewSummary' => $canSummary,
            'company'        => $company,
            'branch'         => $branch,
            'filterMeta'     => $filterMeta,
            'printedByLabel' => $printedByLabel,
            'showCompTag'    => ($scopedCompanyIds === null || count($scopedCompanyIds) > 1),
            'visibleCols'    => $visibleCols,
        ];

        return view('admin.payments.passbook_print', array_merge($viewData, [
            'autoPrint' => !$request->boolean('preview'),
        ]));
    }

    private function resolvePrintedByLabel(): string
    {
        $user = auth()->user();
        if (!$user) {
            return 'System';
        }

        $table = $user->getTable();

        if (in_array($table, ['adm_regist', 'employees'], true)) {
            $name = trim((string) ($user->full_name ?? $user->name ?? ''));
            $code = trim((string) ($user->member_id ?: $user->id));
            return $name !== '' ? "{$name} ({$code})" : $code;
        }

        if ($table === 'super_admins') {
            $name = trim((string) ($user->full_name ?? $user->name ?? ''));
            $code = trim((string) ($user->ceo_id ?: $user->id));
            return $name !== '' ? "{$name} ({$code})" : $code;
        }

        if ($table === 'directors') {
            $name = trim((string) ($user->full_name ?? $user->name ?? ''));
            $code = trim((string) ($user->director_id ?: $user->id));
            return $name !== '' ? "{$name} ({$code})" : $code;
        }

        if ($table === 'members') {
            $name = trim((string) ($user->member_name ?? ''));
            $code = trim((string) ($user->member_id ?: $user->id));
            return $name !== '' ? "{$name} ({$code})" : $code;
        }

        if (!empty($user->email) && Schema::hasTable('adm_regist')) {
            $emp = DB::table('adm_regist')->where('email', $user->email)->first(['full_name', 'member_id']);
            if ($emp && !empty($emp->full_name)) {
                $code = trim((string) ($emp->member_id ?: $user->id));
                return trim((string) $emp->full_name) . " ({$code})";
            }
        }

        $name = trim((string) ($user->full_name ?? $user->name ?? 'Admin'));
        $code = trim((string) ($user->member_id ?? $user->id));
        return "{$name} ({$code})";
    }



    // ========================================================
    // CORE DATASET BUILDER (BATCHED, FAST, ZERO N+1)
    // ========================================================

    private function resolveEffectiveDateBounds(Request $request): array
    {
        $fromDate  = trim((string) $request->input('from_date', ''));
        $toDate    = trim((string) $request->input('to_date', ''));
        $fromMonth = trim((string) $request->input('from_month', ''));
        $toMonth   = trim((string) $request->input('to_month', ''));

        $effectiveFrom = null;
        $effectiveTo   = null;

        if ($fromDate !== '') {
            $effectiveFrom = Carbon::parse($fromDate)->format('Y-m-d');
        } elseif ($fromMonth !== '' && preg_match('/^\d{4}-\d{2}$/', $fromMonth)) {
            $effectiveFrom = Carbon::createFromFormat('Y-m', $fromMonth)->startOfMonth()->format('Y-m-d');
        }

        if ($toDate !== '') {
            $effectiveTo = Carbon::parse($toDate)->format('Y-m-d');
        } elseif ($toMonth !== '' && preg_match('/^\d{4}-\d{2}$/', $toMonth)) {
            $effectiveTo = Carbon::createFromFormat('Y-m', $toMonth)->endOfMonth()->format('Y-m-d');
        }

        return [$effectiveFrom, $effectiveTo];
    }

    private function buildPassbookLedgerDataset(Request $request, $context): array
    {
        $scopedCompanyIds = $this->resolveScopedCompanyIds($request, $context);
        $pbFilter = trim((string) $request->input('passbook_no', ''));
        [$effectiveFrom, $effectiveTo] = $this->resolveEffectiveDateBounds($request);
        $hasDateFilter = ($effectiveFrom !== null || $effectiveTo !== null);

        // 1. RECEIPT VOUCHERS AGGREGATED PER (company_id, passbook_no)
        $rvQuery = DB::table('receipt_vouchers as rv')
            ->whereNull('rv.deleted_at')
            ->where('rv.status', '!=', 'cancelled')
            ->whereNotNull('rv.passbook_no')
            ->where('rv.passbook_no', '!=', '');

        if ($scopedCompanyIds !== null) {
            $rvQuery->whereIn('rv.company_id', $scopedCompanyIds);
        }
        if ($pbFilter !== '') {
            $rvQuery->where('rv.passbook_no', $pbFilter);
        }

        if ($effectiveFrom && $effectiveTo) {
            $rvQuery->whereRaw('COALESCE(rv.receipt_date, DATE(rv.created_at)) BETWEEN ? AND ?', [$effectiveFrom, $effectiveTo]);
        } elseif ($effectiveFrom) {
            $rvQuery->whereRaw('COALESCE(rv.receipt_date, DATE(rv.created_at)) >= ?', [$effectiveFrom]);
        } elseif ($effectiveTo) {
            $rvQuery->whereRaw('COALESCE(rv.receipt_date, DATE(rv.created_at)) <= ?', [$effectiveTo]);
        }

        $rvGroups = $rvQuery
            ->select([
                'rv.company_id',
                'rv.passbook_no',
                DB::raw('MAX(rv.booking_id) as booking_id'),
                DB::raw('MAX(rv.customer_id) as customer_id'),
                DB::raw('MAX(rv.phase_id) as rv_phase_id'),
                DB::raw("SUM(CASE WHEN rv.admission_no IS NULL AND LOWER(TRIM(rv.receipt_type)) != 'admission' THEN rv.amount ELSE 0 END) as credit_sum"),
            ])
            ->groupBy('rv.company_id', 'rv.passbook_no')
            ->get();

        $pbMap = [];
        foreach ($rvGroups as $g) {
            $key = $g->company_id . '|' . trim((string) $g->passbook_no);
            $pbMap[$key] = [
                'company_id'  => (int) $g->company_id,
                'passbook_no' => trim((string) $g->passbook_no),
                'booking_id'  => $g->booking_id ? (int) $g->booking_id : null,
                'customer_id' => $g->customer_id ? (int) $g->customer_id : null,
                'rv_phase_id' => $g->rv_phase_id ? (int) $g->rv_phase_id : null,
                'credit_sum'  => (float) ($g->credit_sum ?? 0),
            ];
        }

        // 2. BOOKINGS FETCH
        $bkgQuery = DB::table('bookings as b')
            ->whereNull('b.deleted_at')
            ->where('b.status', '!=', 'cancelled')
            ->whereNotNull('b.passbook_no')
            ->where('b.passbook_no', '!=', '');

        if ($scopedCompanyIds !== null) {
            $bkgQuery->whereIn('b.company_id', $scopedCompanyIds);
        }
        if ($pbFilter !== '') {
            $bkgQuery->where('b.passbook_no', $pbFilter);
        }

        $bookings = $bkgQuery->orderBy('b.id', 'desc')->get();
        $bookingById = [];
        $bookingByKey = [];

        foreach ($bookings as $b) {
            $bookingById[(int) $b->id] = $b;
            $key = $b->company_id . '|' . trim((string) $b->passbook_no);
            if (!isset($bookingByKey[$key])) {
                $bookingByKey[$key] = $b;
            }

            if (!$hasDateFilter && !isset($pbMap[$key])) {
                $pbMap[$key] = [
                    'company_id'  => (int) $b->company_id,
                    'passbook_no' => trim((string) $b->passbook_no),
                    'booking_id'  => (int) $b->id,
                    'customer_id' => (int) $b->customer_id,
                    'rv_phase_id' => $b->phase_id ? (int) $b->phase_id : null,
                    'credit_sum'  => 0.0,
                ];
            }
        }

        if (empty($pbMap)) {
            return [];
        }

        $allBookingIds  = [];
        $allCustomerIds = [];
        $allPhaseIds    = [];
        $allPropTypeIds = [];
        $allEmiPlanIds  = [];
        $allCompanyIds  = [];

        foreach ($pbMap as $key => &$entry) {
            $b = ($entry['booking_id'] && isset($bookingById[$entry['booking_id']]))
                ? $bookingById[$entry['booking_id']]
                : ($bookingByKey[$key] ?? null);

            $entry['booking'] = $b;
            if ($b) {
                $entry['booking_id']  = (int) $b->id;
                $entry['customer_id'] = $entry['customer_id'] ?: (int) $b->customer_id;
                $allBookingIds[]      = (int) $b->id;
                if (!empty($b->phase_id)) $allPhaseIds[] = (int) $b->phase_id;
                if (!empty($b->property_type_id)) $allPropTypeIds[] = (int) $b->property_type_id;
                if (!empty($b->emi_plan_id)) $allEmiPlanIds[] = (int) $b->emi_plan_id;
            }
            if (!empty($entry['rv_phase_id'])) {
                $allPhaseIds[] = (int) $entry['rv_phase_id'];
            }
            if (!empty($entry['customer_id'])) {
                $allCustomerIds[] = (int) $entry['customer_id'];
            }
            $allCompanyIds[] = (int) $entry['company_id'];
        }
        unset($entry);

        $allBookingIds  = array_values(array_unique(array_filter($allBookingIds)));
        $allCustomerIds = array_values(array_unique(array_filter($allCustomerIds)));
        $allPhaseIds    = array_values(array_unique(array_filter($allPhaseIds)));
        $allPropTypeIds = array_values(array_unique(array_filter($allPropTypeIds)));
        $allEmiPlanIds  = array_values(array_unique(array_filter($allEmiPlanIds)));
        $allCompanyIds  = array_values(array_unique(array_filter($allCompanyIds)));

        // 3. BATCH FETCH LOOKUP MAPS
        $companiesMap = !empty($allCompanyIds)
            ? DB::table('companies')->whereIn('id', $allCompanyIds)->pluck('company_code', 'id')->toArray()
            : [];

        $customersMap = !empty($allCustomerIds)
            ? DB::table('customers')
            ->whereIn('id', $allCustomerIds)
            ->get(['id', 'customer_id', 'customer_code', 'customer_name', 'team_head', 'member_id', 'declaration_token'])
            ->keyBy('id')
            : collect();

        $phasesMap = !empty($allPhaseIds)
            ? DB::table('phases')->whereIn('id', $allPhaseIds)->pluck('phase_name', 'id')->toArray()
            : [];

        $unitsByBooking = [];
        if (!empty($allBookingIds) && Schema::hasTable('booking_units')) {
            $buCols = ['bu.booking_id', 'bu.area_taken', 'bu.total_amount', 'pu.unit_number', 'pu.is_sliced', 'pu.property_type_id'];
            if (Schema::hasColumn('booking_units', 'final_total_amount')) {
                $buCols[] = 'bu.final_total_amount';
            }

            $buRows = DB::table('booking_units as bu')
                ->leftJoin('property_units as pu', 'pu.id', '=', 'bu.property_unit_id')
                ->whereIn('bu.booking_id', $allBookingIds)
                ->get($buCols);

            foreach ($buRows as $bu) {
                $bid = (int) $bu->booking_id;
                if (!isset($unitsByBooking[$bid])) {
                    $unitsByBooking[$bid] = [
                        'plots'      => [],
                        'area_sum'   => 0.0,
                        'amount_sum' => 0.0,
                        'prop_types' => [],
                    ];
                }
                if (!empty($bu->unit_number)) {
                    $uNum = (string) $bu->unit_number;
                    if (!empty($bu->is_sliced)) {
                        $uNum .= ' (Part)';
                    }
                    $unitsByBooking[$bid]['plots'][] = $uNum;
                }
                $unitsByBooking[$bid]['area_sum']   += (float) ($bu->area_taken ?? 0);
                $unitsByBooking[$bid]['amount_sum'] += (float) ($bu->final_total_amount ?? $bu->total_amount ?? 0);
                if (!empty($bu->property_type_id)) {
                    $unitsByBooking[$bid]['prop_types'][] = (int) $bu->property_type_id;
                    $allPropTypeIds[] = (int) $bu->property_type_id;
                }
            }
        }

        $allPropTypeIds = array_values(array_unique(array_filter($allPropTypeIds)));
        $propTypesMap = (!empty($allPropTypeIds) && Schema::hasTable('property_types'))
            ? DB::table('property_types')->whereIn('id', $allPropTypeIds)->pluck('type_name', 'id')->toArray()
            : [];

        $emiPlansMap = [];
        if (!empty($allEmiPlanIds) && Schema::hasTable('property_emi_plans')) {
            $emiCols = ['id'];
            foreach (['months', 'tenure_months', 'emi_months', 'duration_months', 'plan_name'] as $cand) {
                if (Schema::hasColumn('property_emi_plans', $cand)) {
                    $emiCols[] = $cand;
                }
            }
            foreach (DB::table('property_emi_plans')->whereIn('id', $allEmiPlanIds)->get($emiCols) as $ep) {
                $mVal = $ep->months ?? $ep->tenure_months ?? $ep->emi_months ?? $ep->duration_months ?? null;
                if ($mVal !== null && (int) $mVal > 0) {
                    $emiPlansMap[(int) $ep->id] = ((int) $mVal) . ' Months';
                } elseif (!empty($ep->plan_name)) {
                    $emiPlansMap[(int) $ep->id] = (string) $ep->plan_name;
                }
            }
        }

        // 4. ACTIVE AGREEMENTS, ACTIVE ALLOTMENTS & FUTURE REGISTRY MAPS
        $activeAgreeByBkg = [];
        $activeAgreeByKey = [];
        if (Schema::hasTable('customer_agreements')) {
            $agQ = DB::table('customer_agreements')
                ->whereNull('deleted_at')
                ->where('status', 'active');
            if ($scopedCompanyIds !== null) {
                $agQ->whereIn('company_id', $scopedCompanyIds);
            }
            foreach ($agQ->get(['company_id', 'booking_id', 'passbook_no']) as $ag) {
                if (!empty($ag->booking_id)) {
                    $activeAgreeByBkg[(int) $ag->booking_id] = true;
                }
                if (!empty($ag->passbook_no)) {
                    $activeAgreeByKey[$ag->company_id . '|' . trim((string) $ag->passbook_no)] = true;
                }
            }
        }

        $activeAllotByBkg = [];
        $activeAllotByKey = [];
        if (Schema::hasTable('customer_allotments')) {
            $alQ = DB::table('customer_allotments')
                ->whereNull('deleted_at')
                ->where('status', 'active');
            if ($scopedCompanyIds !== null) {
                $alQ->whereIn('company_id', $scopedCompanyIds);
            }
            foreach ($alQ->get(['company_id', 'booking_id', 'passbook_no']) as $al) {
                if (!empty($al->booking_id)) {
                    $activeAllotByBkg[(int) $al->booking_id] = true;
                }
                if (!empty($al->passbook_no)) {
                    $activeAllotByKey[$al->company_id . '|' . trim((string) $al->passbook_no)] = true;
                }
            }
        }

        // Future-ready Registry check (Customer Registry module / customer_payments registry info)
        $activeRegByBkg = [];
        $activeRegByKey = [];
        if (Schema::hasTable('customer_registries')) {
            $regQ = DB::table('customer_registries')
                ->whereNull('deleted_at')
                ->where('status', 'active');
            if ($scopedCompanyIds !== null) {
                $regQ->whereIn('company_id', $scopedCompanyIds);
            }
            foreach ($regQ->get(['company_id', 'booking_id', 'passbook_no']) as $rg) {
                if (!empty($rg->booking_id)) {
                    $activeRegByBkg[(int) $rg->booking_id] = true;
                }
                if (!empty($rg->passbook_no)) {
                    $activeRegByKey[$rg->company_id . '|' . trim((string) $rg->passbook_no)] = true;
                }
            }
        } elseif (Schema::hasTable('customer_payments')) {
            $cpQ = DB::table('customer_payments')
                ->whereNull('deleted_at')
                ->where(function ($q) {
                    $q->whereNotNull('date_of_registry')
                        ->orWhere(function ($sq) {
                            $sq->whereNotNull('deed_no')->where('deed_no', '!=', '');
                        });
                });
            if ($scopedCompanyIds !== null) {
                $cpQ->whereIn('company_id', $scopedCompanyIds);
            }
            foreach ($cpQ->get(['company_id', 'booking_id', 'passbook_no']) as $cp) {
                if (!empty($cp->booking_id)) {
                    $activeRegByBkg[(int) $cp->booking_id] = true;
                }
                if (!empty($cp->passbook_no)) {
                    $activeRegByKey[$cp->company_id . '|' . trim((string) $cp->passbook_no)] = true;
                }
            }
        }

        // 5. STRICT REFUND-ONLY DEBIT VOUCHERS MAP
        $refundDebitMap = $this->buildRefundDebitMap($scopedCompanyIds, $customersMap, $effectiveFrom, $effectiveTo);

        // 6. MD (team_head) & ASSOCIATE MEMBER (member_id) NAMES MAP
        $memberIds = [];
        foreach ($customersMap as $c) {
            if (!empty($c->team_head)) $memberIds[] = trim((string) $c->team_head);
            if (!empty($c->member_id)) $memberIds[] = trim((string) $c->member_id);
        }
        $memberIds = array_values(array_unique(array_filter($memberIds)));
        $membersNameMap = (!empty($memberIds) && Schema::hasTable('members'))
            ? DB::table('members')->whereIn('member_id', $memberIds)->pluck('member_name', 'member_id')->toArray()
            : [];

        // 7. ASSEMBLE FINAL ROWS
        $rows = [];
        foreach ($pbMap as $key => $entry) {
            $b     = $entry['booking'];
            $cust  = $entry['customer_id'] ? ($customersMap[$entry['customer_id']] ?? null) : null;
            $bid   = $entry['booking_id'];
            $uInfo = ($bid && isset($unitsByBooking[$bid])) ? $unitsByBooking[$bid] : null;

            // Plot No
            $plotNo = '-';
            if ($uInfo && !empty($uInfo['plots'])) {
                $plotNo = implode(', ', array_values(array_unique($uInfo['plots'])));
            } elseif ($b && !empty($b->temp_plot) && !in_array(trim((string) $b->temp_plot), ['0', '00'], true)) {
                $plotNo = trim((string) $b->temp_plot);
            }

            // Extent
            $extentNum = 0.0;
            if ($b && isset($b->extent) && (float) $b->extent > 0) {
                $extentNum = (float) $b->extent;
            } elseif ($uInfo && $uInfo['area_sum'] > 0) {
                $extentNum = (float) $uInfo['area_sum'];
            } elseif ($b && (float) ($b->total_area ?? 0) > 0) {
                $extentNum = (float) $b->total_area;
            }
            $extentDisplay = $extentNum > 0 ? $this->formatCleanNumber($extentNum) : '-';

            // Booking Status (from bookings.status)
            $bookingStatusDisplay = ($b && !empty($b->status))
                ? ucfirst(strtolower(trim((string) $b->status)))
                : '-';

            // Cascade Status Logic: Allotment -> Agreement -> Registry
            $isAllotmentDone = ($bid && isset($activeAllotByBkg[$bid])) || isset($activeAllotByKey[$key]);
            $isAgreementDone = ($bid && isset($activeAgreeByBkg[$bid])) || isset($activeAgreeByKey[$key]);
            $isRegistryDone  = ($bid && isset($activeRegByBkg[$bid])) || isset($activeRegByKey[$key]);

            $registryStatus = $isRegistryDone ? 'Done' : 'Not Done';

            if ($isAgreementDone) {
                $agreementStatus = 'Done';
            } elseif ($isRegistryDone) {
                $agreementStatus = '-';
            } else {
                $agreementStatus = 'Not Done';
            }

            if ($isAllotmentDone) {
                $allotmentStatus = 'Done';
            } elseif ($isAgreementDone || $isRegistryDone) {
                $allotmentStatus = '-';
            } else {
                $allotmentStatus = 'Not Done';
            }

            // Total Unit Cost
            $unitCost = $b ? (float) ($b->net_payable ?? 0) : 0.0;
            if ($unitCost <= 0 && $uInfo && $uInfo['amount_sum'] > 0) {
                $unitCost = (float) $uInfo['amount_sum'];
            }

            // Deposit Amount = Principal Receipts - Strict Refund Debits
            $refundDebit = 0.0;
            if ($cust) {
                $cUid = trim((string) ($cust->customer_id ?? ''));
                if ($cUid !== '' && isset($refundDebitMap[$entry['company_id'] . '|' . $cUid])) {
                    $refundDebit += $refundDebitMap[$entry['company_id'] . '|' . $cUid];
                }
            }
            $depositAmt = $entry['credit_sum'] - $refundDebit;

            // Remaining Amount
            $remainingAmt = $unitCost > 0 ? max(0, $unitCost - $depositAmt) : 0.0;

            // Total Discount
            $discountAmt = 0.0;
            if ($b) {
                $rawDisc = (float) ($b->discount_amount ?? 0);
                if ($rawDisc > 0) {
                    $discountAmt = $rawDisc;
                } elseif ((float) ($b->base_amount ?? 0) > $unitCost && $unitCost > 1) {
                    $discountAmt = (float) $b->base_amount - $unitCost;
                }
            }

            // Payment Term (EMI Months)
            $paymentTerm = '-';
            if ($b && !empty($b->custom_emi_months) && (int) $b->custom_emi_months > 0) {
                $paymentTerm = ((int) $b->custom_emi_months) . ' Months';
            } elseif ($b && !empty($b->emi_plan_id) && isset($emiPlansMap[(int) $b->emi_plan_id])) {
                $paymentTerm = $emiPlansMap[(int) $b->emi_plan_id];
            }

            // Phase
            $phaseId   = ($b && !empty($b->phase_id)) ? (int) $b->phase_id : $entry['rv_phase_id'];
            $phaseName = ($phaseId && isset($phasesMap[$phaseId])) ? strtoupper(trim((string) $phasesMap[$phaseId])) : '-';

            // Property Type
            $propTypeName = '-';
            if ($b && !empty($b->property_type_id) && isset($propTypesMap[(int) $b->property_type_id])) {
                $propTypeName = strtoupper(trim((string) $propTypesMap[(int) $b->property_type_id]));
            } elseif ($uInfo && !empty($uInfo['prop_types'])) {
                $ptNames = [];
                foreach (array_unique($uInfo['prop_types']) as $ptid) {
                    if (isset($propTypesMap[$ptid])) {
                        $ptNames[] = strtoupper(trim((string) $propTypesMap[$ptid]));
                    }
                }
                if (!empty($ptNames)) {
                    $propTypeName = implode(' & ', array_unique($ptNames));
                }
            }

            // MD (Team Head) & Associate Member
            $mdId = $cust ? trim((string) ($cust->team_head ?? '')) : '';
            $mdDisplay = '-';
            if ($mdId !== '') {
                $mName = trim((string) ($membersNameMap[$mdId] ?? ''));
                $mdDisplay = $mName !== '' ? (strtoupper($mName) . " ({$mdId})") : $mdId;
            }

            $assocId = $cust ? trim((string) ($cust->member_id ?? '')) : '';
            $assocDisplay = '-';
            if ($assocId !== '') {
                $aName = trim((string) ($membersNameMap[$assocId] ?? ''));
                $assocDisplay = $aName !== '' ? (strtoupper($aName) . " ({$assocId})") : $assocId;
            }

            $rows[] = [
                'sl_no'                => 0,
                'company_id'           => $entry['company_id'],
                'company_code'         => $companiesMap[$entry['company_id']] ?? '-',
                'passbook_no'          => $entry['passbook_no'],
                'customer_name'        => $cust ? strtoupper(trim((string) $cust->customer_name)) : '-',
                'date_of_booking'      => ($b && !empty($b->booking_date)) ? Carbon::parse($b->booking_date)->format('d/m/Y') : '-',
                'plot_no'              => $plotNo,
                'extent'               => $extentDisplay,
                'booking_status'       => $bookingStatusDisplay,
                'allotment_status'     => $allotmentStatus,
                'agreement_status'     => $agreementStatus,
                'registry_status'      => $registryStatus,
                'total_unit_cost_raw'  => round($unitCost, 2),
                'total_unit_cost'      => $unitCost > 0 ? $this->formatIndianNumber($unitCost) : '0',
                'deposit_amount_raw'   => round($depositAmt, 2),
                'deposit_amount'       => $this->formatIndianNumber($depositAmt),
                'remaining_amount_raw' => round($remainingAmt, 2),
                'remaining_amount'     => $unitCost > 0 ? $this->formatIndianNumber($remainingAmt) : '0',
                'total_discount_raw'   => round($discountAmt, 2),
                'total_discount'       => $discountAmt > 0 ? $this->formatIndianNumber($discountAmt) : '0',
                'payment_term'         => $paymentTerm,
                'phase'                => $phaseName,
                'property_type'        => $propTypeName,
                'md_name'              => $mdDisplay,
                'associate_member'     => $assocDisplay,
            ];
        }

        usort($rows, function ($a, $b) {
            if ($a['company_id'] !== $b['company_id']) {
                return $a['company_id'] <=> $b['company_id'];
            }
            $pbA = is_numeric($a['passbook_no']) ? (int) $a['passbook_no'] : PHP_INT_MAX;
            $pbB = is_numeric($b['passbook_no']) ? (int) $b['passbook_no'] : PHP_INT_MAX;
            if ($pbA !== $pbB) {
                return $pbA <=> $pbB;
            }
            return strnatcasecmp($a['passbook_no'], $b['passbook_no']);
        });

        return $rows;
    }

    private function buildRefundDebitMap(?array $scopedCompanyIds, $customersMap, ?string $effectiveFrom, ?string $effectiveTo): array
    {
        if ($customersMap->isEmpty() || !Schema::hasTable('debit_vouchers')) {
            return [];
        }

        $paidToList = $customersMap->pluck('customer_id')->filter()->map(fn($v) => trim((string) $v))->unique()->values()->toArray();
        if (empty($paidToList)) {
            return [];
        }

        $refundChildIds = Schema::hasTable('tbl_ledgers')
            ? DB::table('tbl_ledgers')
            ->whereRaw("LOWER(ledger_name) LIKE '%refund%'")
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->values()
            ->toArray()
            : [];

        $refundHoaValues = [];
        if (Schema::hasTable('ledgers')) {
            $parentRows = DB::table('ledgers')
                ->whereRaw("LOWER(ledger_name) LIKE '%refund%'")
                ->get(['ledger_code', 'ledger_name']);

            foreach ($parentRows as $row) {
                if (!empty($row->ledger_code)) $refundHoaValues[] = trim((string) $row->ledger_code);
                if (!empty($row->ledger_name)) $refundHoaValues[] = trim((string) $row->ledger_name);
            }
            $refundHoaValues = array_values(array_unique(array_filter($refundHoaValues)));
        }

        $dvQ = DB::table('debit_vouchers')
            ->whereNull('deleted_at')
            ->whereIn('status', ['active', 'approved'])
            ->whereIn('paid_to', $paidToList);

        if ($scopedCompanyIds !== null) {
            $dvQ->whereIn('company_id', $scopedCompanyIds);
        }

        if ($effectiveFrom && $effectiveTo) {
            $dvQ->whereBetween('voucher_date', [$effectiveFrom, $effectiveTo]);
        } elseif ($effectiveFrom) {
            $dvQ->where('voucher_date', '>=', $effectiveFrom);
        } elseif ($effectiveTo) {
            $dvQ->where('voucher_date', '<=', $effectiveTo);
        }

        $dvQ->where(function ($q) use ($refundChildIds, $refundHoaValues) {
            if (!empty($refundChildIds)) {
                $q->orWhereIn('tbl_ledger_id', $refundChildIds);
            }
            if (!empty($refundHoaValues)) {
                $q->orWhereIn('head_of_account', $refundHoaValues);
            }
            $q->orWhereRaw("LOWER(COALESCE(head_of_account, '')) LIKE '%refund%'");
        });

        $rows = $dvQ
            ->select(['company_id', 'paid_to', DB::raw('SUM(amount) as total_refund')])
            ->groupBy('company_id', 'paid_to')
            ->get();

        $map = [];
        foreach ($rows as $r) {
            $map[$r->company_id . '|' . trim((string) $r->paid_to)] = (float) ($r->total_refund ?? 0);
        }

        return $map;
    }

    private function computeSummaryTotals(array $rows): array
    {
        $unitCost  = 0.0;
        $deposit   = 0.0;
        $remaining = 0.0;
        $discount  = 0.0;

        foreach ($rows as $r) {
            $unitCost  += (float) $r['total_unit_cost_raw'];
            $deposit   += (float) $r['deposit_amount_raw'];
            $remaining += (float) $r['remaining_amount_raw'];
            $discount  += (float) $r['total_discount_raw'];
        }

        return [
            'total_passbooks'     => count($rows),
            'total_unit_cost_raw' => round($unitCost, 2),
            'total_unit_cost'     => $this->formatIndianNumber($unitCost),
            'total_deposit_raw'   => round($deposit, 2),
            'total_deposit'       => $this->formatIndianNumber($deposit),
            'total_remaining_raw' => round($remaining, 2),
            'total_remaining'     => $this->formatIndianNumber($remaining),
            'total_discount_raw'  => round($discount, 2),
            'total_discount'      => $this->formatIndianNumber($discount),
        ];
    }

    private function formatCleanNumber(float $val): string
    {
        if (fmod($val, 1.0) == 0.0) {
            return (string) ((int) $val);
        }
        return rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.');
    }

    private function formatIndianNumber(float $number): string
    {
        $hasDecimals = fmod(abs($number), 1.0) > 0.0001;
        $fixed = number_format(abs($number), $hasDecimals ? 2 : 0, '.', '');
        $parts = explode('.', $fixed);
        $intPart = $parts[0];
        $decPart = isset($parts[1]) ? '.' . $parts[1] : '';

        if (strlen($intPart) > 3) {
            $lastThree = substr($intPart, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($intPart, 0, -3));
            $formatted = $rest . ',' . $lastThree;
        } else {
            $formatted = $intPart;
        }

        return ($number < 0 ? '-' : '') . $formatted . $decPart;
    }
}
