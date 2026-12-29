<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\CommissionSheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laravel\Sanctum\PersonalAccessToken;

class CommissionSheetController extends Controller
{
    public function __construct(private CommissionSheetService $commissionService) {}

    /**
     * Resolve Sanctum token passed via ?token= query param (for Print / CSV Export tabs).
     */
    private function authenticateFromQueryToken(Request $request): void
    {
        if (!auth()->check() && $request->filled('token')) {
            $accessToken = PersonalAccessToken::findToken($request->query('token'));
            if ($accessToken && $accessToken->tokenable) {
                auth()->setUser($accessToken->tokenable);
            }
        }
    }

    /**
     * Admin / CEO / Developer / Privileged Employee check.
     */
    private function hasAdminOrPrivilegedAccess($context): bool
    {
        if (!$context) {
            return false;
        }

        return (bool) (
            $context->is_god
            || $context->can_select_all_companies
            || $this->hasModuleAdminPower($context, 'com_sheet')
            || $this->hasModuleAdminPower($context, 'com_gen')
        );
    }

    /**
     * 3 Selection Tabs (Combined | Plot | Construction):
     * Strictly for Admin, Privileged Employee, Director, and CEO.
     */
    private function canSwitchSheetType($context): bool
    {
        if (!$context || !empty($context->is_member)) {
            return false;
        }

        $roleLvl = strtolower((string) ($context->role_level ?? ''));

        return (bool) (
            $this->hasAdminOrPrivilegedAccess($context)
            || !empty($context->is_director)
            || in_array($roleLvl, ['admin', 'ceo', 'developer', 'director', 'delegated_admin', 'scoped_admin'], true)
        );
    }

    /**
     * Receipt Drilldown & Edit Modal (Total Amt. / Deposit Amt.):
     * Strictly for Admin, CEO, Developer, and Privileged Employee.
     */
    private function canDrilldownReceipts($context): bool
    {
        if (!$context || !empty($context->is_member)) {
            return false;
        }

        return $this->hasAdminOrPrivilegedAccess($context);
    }

    private function canEditSheet($context): bool
    {
        if (!$context) {
            return false;
        }
        if ($this->hasAdminOrPrivilegedAccess($context)) {
            return true;
        }

        $perms = is_array($context->permissions ?? null) ? $context->permissions : [];
        return in_array('com_sheet_edit', $perms, true)
            || in_array('com_gen_edit', $perms, true);
    }

    private function canPrintSheet($context): bool
    {
        if (!$context) {
            return false;
        }
        if ($this->hasAdminOrPrivilegedAccess($context)) {
            return true;
        }

        $perms = is_array($context->permissions ?? null) ? $context->permissions : [];
        return in_array('com_sheet_print', $perms, true)
            || in_array('com_gen_print', $perms, true);
    }

    private function canExportSheet($context): bool
    {
        if (!$context) {
            return false;
        }
        if ($this->hasAdminOrPrivilegedAccess($context)) {
            return true;
        }

        $perms = is_array($context->permissions ?? null) ? $context->permissions : [];
        return in_array('com_sheet_export', $perms, true)
            || in_array('com_gen_export', $perms, true);
    }

    public function getInitContext(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $user                  = auth()->user();
        $isMember              = (bool) $context->is_member;
        $isAdminOrPrivileged   = $this->hasAdminOrPrivilegedAccess($context);
        $canSelectAllCompanies = (bool) ($context->is_god || $context->can_select_all_companies);

        $companiesQuery = DB::table('companies')
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', 'active');
            })
            ->orderBy('company_name', 'asc');

        $allowedCompanyIds = $this->getAllowedCompanyIds($context);
        $isMultiCompanyDirector = (bool) ($context->is_director && count($allowedCompanyIds) > 1);

        if ($isMember) {
            if (!empty($context->company_id)) {
                $companiesQuery->where('id', $context->company_id);
            }
        } elseif (!$canSelectAllCompanies) {
            $companiesQuery->whereIn('id', !empty($allowedCompanyIds) ? $allowedCompanyIds : [0]);
        }


        $companies = $companiesQuery->get(['id', 'company_name', 'company_code']);

        $lockedMember = null;
        if ($isMember && $user) {
            $mCode = trim((string) ($user->member_id ?? ''));
            $mName = trim((string) ($user->member_name ?? $context->name));

            $lockedMember = [
                'id'        => (int) $user->id,
                'member_id' => $mCode,
                'label'     => "{$mName} ({$mCode})",
            ];
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'is_member'                => $isMember,
                'is_admin_or_privileged'   => $isAdminOrPrivileged,
                'can_select_all_companies' => $canSelectAllCompanies || $isMultiCompanyDirector,
                'can_switch_sheet_type'    => $this->canSwitchSheetType($context),
                'can_drilldown_receipts'   => $this->canDrilldownReceipts($context),
                'can_print'                => $this->canPrintSheet($context),
                'can_export'               => $this->canExportSheet($context),
                'locked_company_id'        => ($isMember || (!$canSelectAllCompanies && !$isMultiCompanyDirector))
                    ? (!empty($allowedCompanyIds) ? (int) $allowedCompanyIds[0] : ($context->company_id ? (int) $context->company_id : null))
                    : null,

                'locked_member'            => $lockedMember,
                'companies'                => $companies,
            ],
        ]);
    }

    public function getMembers(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $user                = auth()->user();
        $isMember            = (bool) $context->is_member;
        $isAdminOrPrivileged = $this->hasAdminOrPrivilegedAccess($context);

        if ($isMember && $user) {
            $mCode = trim((string) ($user->member_id ?? ''));
            $mName = trim((string) ($user->member_name ?? $context->name));

            return response()->json([
                'status'  => 'success',
                'results' => [[
                    'id'         => $mCode,
                    'text'       => "{$mName} ({$mCode})",
                    'company_id' => $user->company_id ? (int) $user->company_id : null,
                ]],
            ]);
        }

        $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $allowedIds = $this->getAllowedCompanyIds($context);
        if ($context->is_director) {
            if ($companyId !== null && !in_array($companyId, $allowedIds, true)) {
                return response()->json(['status' => 'success', 'results' => []]);
            }
            if ($companyId === null && count($allowedIds) === 1) {
                $companyId = $allowedIds[0];
            }
        } elseif (!$isAdminOrPrivileged && !empty($context->company_id)) {
            $companyId = (int) $context->company_id;
        }


        $search = trim((string) $request->input('q', ''));

        $query = DB::table('members')
            ->whereNull('deleted_at')
            ->where('status', 'active');

        if ($companyId !== null) {
            $query->where('company_id', $companyId);
        } elseif ($context->is_director) {
            $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
        }


        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('member_name', 'LIKE', "%{$search}%")
                    ->orWhere('member_id', 'LIKE', "%{$search}%")
                    ->orWhere('mobile', 'LIKE', "%{$search}%");
            });
        }

        $members = $query
            ->orderBy('member_name', 'asc')
            ->limit(50)
            ->get(['id', 'company_id', 'member_id', 'member_name']);

        $results = $members->map(function ($m) {
            $code = trim((string) $m->member_id);
            $name = trim((string) $m->member_name);

            return [
                'id'         => $code,
                'text'       => "{$name} ({$code})",
                'company_id' => $m->company_id ? (int) $m->company_id : null,
            ];
        })->values();

        return response()->json([
            'status'  => 'success',
            'results' => $results,
        ]);
    }

    private function resolveAuthorizedParams(Request $request): array
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            abort(401, 'Unauthorized');
        }

        $user                = auth()->user();
        $isMember            = (bool) $context->is_member;
        $isAdminOrPrivileged = $this->hasAdminOrPrivilegedAccess($context);

        $sheetType = strtolower(trim((string) $request->input('sheet_type', 'plot')));

        if ($isMember) {
            $companyId = !empty($user->company_id)
                ? (int) $user->company_id
                : (!empty($context->company_id) ? (int) $context->company_id : null);
            $memberId  = trim((string) ($user->member_id ?? ''));
            if (!in_array($sheetType, ['plot', 'construction'], true)) {
                $sheetType = 'plot';
            }
        } else {
            $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
            if ($context->is_director) {
                $allowedIds = $this->getAllowedCompanyIds($context);
                if ($companyId !== null && !in_array($companyId, $allowedIds, true)) {
                    throw new InvalidArgumentException('Unauthorized Company Scope!');
                }
                if ($companyId === null && count($allowedIds) === 1) {
                    $companyId = $allowedIds[0];
                }
            } elseif (!$isAdminOrPrivileged && !empty($context->company_id)) {
                $companyId = (int) $context->company_id;
            }

            $memberId = trim((string) $request->input('member_id', ''));

            if (!in_array($sheetType, ['combined', 'plot', 'construction'], true)) {
                $sheetType = 'plot';
            }
        }

        if ($memberId === '') {
            throw new InvalidArgumentException('Please select an Associate Member.');
        }

        return [
            'context'        => $context,
            'company_id'     => $companyId,
            'member_id'      => $memberId,
            'sheet_type'     => $sheetType,
            'period_filters' => [
                'period_type' => $request->input('period_type', ''),
                'date_from'   => $request->input('date_from', ''),
                'date_to'     => $request->input('date_to', ''),
                'month_from'  => $request->input('month_from', ''),
                'month_to'    => $request->input('month_to', ''),
            ],
        ];
    }

    public function generate(Request $request)
    {
        try {
            $params  = $this->resolveAuthorizedParams($request);
            $context = $params['context'];

            $report = $this->commissionService->generateReport(
                $params['company_id'],
                $params['member_id'],
                $params['period_filters'],
                $params['sheet_type']
            );

            if ($context->is_director && !empty($report['sheets'])) {
                $allowedIds = $this->getAllowedCompanyIds($context);
                $report['sheets'] = array_values(array_filter($report['sheets'], function ($s) use ($allowedIds) {
                    return in_array((int) ($s['company']['id'] ?? 0), $allowedIds, true);
                }));
            }


            $report['meta']['can_print']  = $this->canPrintSheet($context);
            $report['meta']['can_export'] = $this->canExportSheet($context);
            $report['meta']['can_edit']   = $this->canEditSheet($context);

            $report['meta']['can_switch_sheet_type']  = $this->canSwitchSheetType($context);
            $report['meta']['can_drilldown_receipts'] = $this->canDrilldownReceipts($context);

            foreach ($report['sheets'] as &$sheet) {
                unset($sheet['company_model']);
            }
            unset($sheet);

            return response()->json([
                'status' => 'success',
                'data'   => $report,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function getPassbookReceipts(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        if (!$this->canDrilldownReceipts($context)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! Only Admin or Privileged Employees can view receipt breakdown.'], 403);
        }

        $companyId  = (int) $request->input('company_id', 0);

        $passbookNo = trim((string) $request->input('passbook_no', ''));
        $mode       = strtolower(trim((string) $request->input('mode', 'total_amt')));
        $dateFrom   = $request->filled('date_from') ? trim((string) $request->input('date_from')) : null;
        $dateTo     = $request->filled('date_to') ? trim((string) $request->input('date_to')) : null;

        if ($companyId <= 0 || $passbookNo === '') {
            return response()->json(['status' => 'error', 'message' => 'Company ID and Passbook No are required.'], 422);
        }

        if ($context->is_director && !$this->isCompanyAllowed($context, $companyId)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }


        try {
            $data = $this->commissionService->getPassbookReceipts($companyId, $passbookNo, $mode, $dateTo, $dateFrom);

            return response()->json([
                'status' => 'success',
                'data'   => $data,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function getMemberDebitVouchers(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        if (!$this->canDrilldownReceipts($context)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized! Only Admin or Privileged Employees can view Debit Voucher breakdown.',
            ], 403);
        }

        $companyId  = (int) $request->input('company_id', 0);
        $memberId   = trim((string) $request->input('member_id', ''));
        $payoutType = strtolower(trim((string) $request->input('payout_type', 'commission')));
        $dateFrom   = $request->filled('date_from') ? trim((string) $request->input('date_from')) : null;
        $dateTo     = $request->filled('date_to') ? trim((string) $request->input('date_to')) : null;

        if ($companyId <= 0 || $memberId === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Company ID and Member ID are required.',
            ], 422);
        }

        if ($context->is_director && !$this->isCompanyAllowed($context, $companyId)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403);
        }


        try {
            $data = $this->commissionService->getMemberDebitVouchers(
                $companyId,
                $memberId,
                $payoutType,
                $dateFrom,
                $dateTo,
                'member'
            );

            return response()->json([
                'status' => 'success',
                'data'   => $data,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function exportCsv(Request $request)
    {
        $this->authenticateFromQueryToken($request);

        $context = $this->getGlobalContext();
        if (!$context) {
            abort(401, 'Unauthorized');
        }
        if (!$this->canExportSheet($context)) {
            abort(403, 'You do not have permission to export the Commission Sheet.');
        }

        try {
            $params = $this->resolveAuthorizedParams($request);
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        $report = $this->commissionService->generateReport(
            $params['company_id'],
            $params['member_id'],
            $params['period_filters'],
            $params['sheet_type']
        );

        if ($context->is_director && !empty($report['sheets'])) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $report['sheets'] = array_values(array_filter($report['sheets'], function ($s) use ($allowedIds) {
                return in_array((int) ($s['company']['id'] ?? 0), $allowedIds, true);
            }));
        }


        $primaryMember = $report['meta']['primary_member'] ?? [];
        $memberCodeRaw = (string) ($primaryMember['member_id'] ?? $params['member_id']);
        $memberSlug    = preg_replace('/[^A-Za-z0-9_-]/', '_', $memberCodeRaw);
        $fileName      = 'Commission_Sheet_' . strtoupper($params['sheet_type']) . '_' . $memberSlug . '_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control'       => 'no-store, no-cache',
        ];

        return response()->stream(function () use ($report) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for proper Excel rendering
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $meta          = $report['meta'] ?? [];
            $primaryMember = $meta['primary_member'] ?? [];
            $sheetType     = strtolower((string) ($meta['sheet_type'] ?? 'combined'));
            $matrixCadres  = $meta['matrix_cadres'] ?? [];

            fputcsv($out, ['COMMISSION SHEET (' . strtoupper($sheetType) . ')']);
            fputcsv($out, ['Member Name', trim(($primaryMember['member_name'] ?? '') . ' (' . ($primaryMember['member_id'] ?? '') . ')')]);
            fputcsv($out, ['Period', $meta['period']['period_label'] ?? 'All Time']);
            fputcsv($out, ['Generated At', $meta['generated_at'] ?? now()->format('d M Y, h:i A')]);
            fputcsv($out, []);

            foreach (($report['sheets'] ?? []) as $sheet) {
                $sheetCadres = $sheet['matrix_cadres'] ?? $matrixCadres;
                $compName    = $sheet['company']['company_name'] ?? 'N/A';
                $memCode     = $sheet['member']['member_id'] ?? '';
                $desigName   = $sheet['member']['designation_name'] ?? 'N/A';

                fputcsv($out, ['COMPANY', $compName, 'MEMBER ID', $memCode, 'DESIGNATION', $desigName]);

                if (in_array($sheetType, ['plot', 'construction'], true)) {
                    $headerRow = ['Sl No', 'PB No. / Booking ID', 'Plot No.', 'Area (Sqft)', 'Cadre', 'Total Amt.', 'Deposit Amt.'];
                    foreach ($sheetCadres as $mc) {
                        $headerRow[] = (string) ($mc['designation_code'] ?? '');
                    }
                    $headerRow[] = 'Total Comm';
                    $headerRow[] = 'Mon Dip';
                    fputcsv($out, $headerRow);

                    $i = 1;
                    foreach (($sheet['passbooks'] ?? []) as $pb) {
                        $pbLabel = 'PB #' . ($pb['passbook_no'] ?? '-')
                            . (!empty($pb['booking_number']) ? ' / ' . $pb['booking_number'] : '');

                        $row = [
                            $i++,
                            $pbLabel,
                            $pb['plot_no'] ?? '-',
                            number_format((float) ($pb['area_sqft'] ?? 0), 2, '.', ''),
                            $pb['cadre_range_label'] ?? '-',
                            number_format((float) ($pb['total_amt'] ?? 0), 2, '.', ''),
                            number_format((float) ($pb['deposit_amt'] ?? 0), 2, '.', ''),
                        ];

                        foreach ($sheetCadres as $mc) {
                            $pos   = $mc['position'] ?? null;
                            $val   = ($pos !== null && isset($pb['cadre_amounts'][$pos])) ? $pb['cadre_amounts'][$pos] : null;
                            $row[] = $val !== null ? number_format((float) $val, 2, '.', '') : '-';
                        }

                        $row[] = number_format((float) ($pb['matrix_total_comm'] ?? 0), 2, '.', '');
                        $row[] = number_format((float) ($pb['mon_dip'] ?? 0), 2, '.', '');
                        fputcsv($out, $row);
                    }

                    $mt       = $sheet['matrix_totals'] ?? [];
                    $totalRow = [
                        '',
                        'TOTAL',
                        '',
                        '',
                        '',
                        number_format((float) ($mt['total_amt'] ?? 0), 2, '.', ''),
                        number_format((float) ($mt['deposit_amt'] ?? 0), 2, '.', ''),
                    ];

                    foreach ($sheetCadres as $mc) {
                        $pos        = $mc['position'] ?? null;
                        $totalRow[] = number_format((float) ($mt['cadre_totals'][$pos] ?? 0), 2, '.', '');
                    }

                    $totalRow[] = number_format((float) ($mt['total_comm'] ?? 0), 2, '.', '');
                    $totalRow[] = number_format((float) ($mt['mon_dip'] ?? 0), 2, '.', '');
                    fputcsv($out, $totalRow);
                    fputcsv($out, []);
                } else {
                    $cs = $sheet['commission_summary'] ?? [];
                    $sv = $sheet['site_visit_summary'] ?? [];

                    fputcsv($out, [
                        'Sl No',
                        'Passbook No',
                        'Customer Name',
                        'Commissionable Collection (INR)',
                        'Plot Commission (INR)',
                        'Construction Commission (INR)',
                        'Cadre Sacrifice (INR)',
                        'Net Payable Commission (INR)',
                    ]);

                    $i = 1;
                    foreach (($sheet['passbooks'] ?? []) as $pb) {
                        fputcsv($out, [
                            $i++,
                            $pb['passbook_no'] ?? '-',
                            $pb['customer_name'] ?? '-',
                            number_format((float) ($pb['commissionable_collection'] ?? 0), 2, '.', ''),
                            number_format((float) ($pb['plot_commission_total'] ?? 0), 2, '.', ''),
                            number_format((float) ($pb['construction_commission_total'] ?? 0), 2, '.', ''),
                            number_format((float) ($pb['cadre_sacrifice_total'] ?? 0), 2, '.', ''),
                            number_format((float) ($pb['net_payable_commission'] ?? 0), 2, '.', ''),
                        ]);
                    }

                    fputcsv($out, []);
                    fputcsv($out, ['Grand Total Net Payable Commission', number_format((float) ($cs['grand_total_net_payable'] ?? 0), 2, '.', '')]);
                    fputcsv($out, ['Net Commission (Reverse Gross-up)', number_format((float) ($cs['grand_total_net_commission'] ?? 0), 2, '.', '')]);
                    fputcsv($out, ['TDS (' . ($cs['tds_percent'] ?? 0) . '%)', number_format((float) ($cs['total_tds_amount'] ?? 0), 2, '.', '')]);
                    fputcsv($out, ['Final Net Balance', number_format((float) ($cs['final_net_balance'] ?? 0), 2, '.', '')]);
                    fputcsv($out, ['Site Visit Total (Excluded)', number_format((float) ($sv['total_site_visit_amount'] ?? 0), 2, '.', '')]);
                    fputcsv($out, []);
                }

                $ss = $sheet['statement_summary'] ?? null;
                if (!empty($ss)) {
                    $ssTdsPct = number_format((float) ($ss['tds_percent'] ?? 0), 2);
                    fputcsv($out, ['STATEMENT SUMMARY (' . $compName . ') - TDS @ ' . $ssTdsPct . '%']);
                    fputcsv($out, [
                        'Generated Commission',
                        'Amount (INR)',
                        'Paid Commission & TDS Paid',
                        'Amount (INR)',
                        'Eligibility & Remaining Balance',
                        'Amount (INR)',
                    ]);
                    fputcsv($out, [
                        'Total Generated Commission',
                        number_format((float) ($ss['total_generated_commission'] ?? 0), 2, '.', ''),
                        'Paid Commission',
                        number_format((float) ($ss['paid_commission'] ?? 0), 2, '.', ''),
                        'Eligibility Commission',
                        number_format((float) ($ss['eligibility_commission'] ?? 0), 2, '.', ''),
                    ]);
                    fputcsv($out, [
                        'TDS on Total Generated Comm. (' . $ssTdsPct . '%)',
                        number_format((float) ($ss['tds_on_generated'] ?? 0), 2, '.', ''),
                        'Paid Comm. (Without TDS Deduction)',
                        number_format((float) ($ss['paid_comm_without_tds'] ?? 0), 2, '.', ''),
                        'TDS on Remaining Balance (' . $ssTdsPct . '%)',
                        number_format((float) ($ss['tds_on_remaining'] ?? 0), 2, '.', ''),
                    ]);
                    fputcsv($out, [
                        'After TDS Total Commission',
                        number_format((float) ($ss['after_tds_total_commission'] ?? 0), 2, '.', ''),
                        'Total TDS Gen (On Paid Amt.)',
                        number_format((float) ($ss['total_tds_gen_on_paid'] ?? 0), 2, '.', ''),
                        'Net Eligibility Commission',
                        number_format((float) ($ss['net_eligibility_commission'] ?? 0), 2, '.', ''),
                    ]);
                    fputcsv($out, [
                        '',
                        '',
                        'T.D.S Paid',
                        number_format((float) ($ss['tds_paid'] ?? 0), 2, '.', ''),
                        'T.D.S Unpaid',
                        number_format((float) ($ss['tds_unpaid'] ?? 0), 2, '.', ''),
                    ]);
                    fputcsv($out, []);
                }
            }

            fclose($out);
        }, 200, $headers);
    }

    /**
     * GET /commission-sheet/print
     */
    public function printSheet(Request $request)
    {
        $this->authenticateFromQueryToken($request);

        $context = $this->getGlobalContext();
        if (!$context) {
            abort(401, 'Unauthorized');
        }
        if (!$this->canPrintSheet($context)) {
            return response(
                '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Unauthorized Access</title></head>'
                    . '<body style="margin:0;background:#dc2626;color:#fff;font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;text-align:center;">'
                    . '<div style="padding:30px;max-width:480px;">'
                    . '<h1 style="font-size:32px;margin-bottom:12px;">&#9888; Unauthorized Access</h1>'
                    . '<p style="font-size:16px;margin-bottom:24px;">You do not have permission to print this commission sheet.</p>'
                    . '<button onclick="window.close()" style="background:#fff;color:#dc2626;border:none;padding:10px 28px;font-size:15px;font-weight:700;border-radius:6px;cursor:pointer;">Close</button>'
                    . '</div></body></html>',
                403
            );
        }

        $params = $this->resolveAuthorizedParams($request);
        $report = $this->commissionService->generateReport(
            $params['company_id'],
            $params['member_id'],
            $params['period_filters'],
            $params['sheet_type']
        );
        if ($context->is_director && !empty($report['sheets'])) {
            $allowedIds = $this->getAllowedCompanyIds($context);
            $report['sheets'] = array_values(array_filter($report['sheets'], function ($s) use ($allowedIds) {
                return in_array((int) ($s['company']['id'] ?? 0), $allowedIds, true);
            }));
        }


        return view('admin.commissions.print_sheet', compact('report'));
    }
}
