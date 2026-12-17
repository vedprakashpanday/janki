<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\CommissionSheetService;
use App\Services\ExecutiveCommissionSheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laravel\Sanctum\PersonalAccessToken;

class ExecutiveCommissionSheetController extends Controller
{
    public function __construct(
        private ExecutiveCommissionSheetService $execService,
        private CommissionSheetService $commissionService
    ) {}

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

    private function hasAdminOrPrivilegedAccess($context): bool
    {
        if (!$context) {
            return false;
        }

        return (bool) (
            $context->is_god
            || $context->can_select_all_companies
            || $this->hasModuleAdminPower($context, 'exec_com')
            || $this->hasModuleAdminPower($context, 'exec_view')
            || $this->hasModuleAdminPower($context, 'com_sheet')
            || $this->hasModuleAdminPower($context, 'com_gen')
        );
    }

    private function canEditReceiptOrPayout($context): bool
    {
        if (!$context) {
            return false;
        }
        if ($this->hasAdminOrPrivilegedAccess($context)) {
            return true;
        }

        $perms = is_array($context->permissions ?? null) ? $context->permissions : [];
        return in_array('exec_com_edit', $perms, true)
            || in_array('exec_view_edit', $perms, true)
            || in_array('com_sheet_edit', $perms, true)
            || in_array('com_gen_edit', $perms, true);
    }

    private function canDrilldownPayouts($context): bool
    {
        if (!$context || !empty($context->is_member)) {
            return false;
        }

        return $this->hasAdminOrPrivilegedAccess($context) || $this->canEditReceiptOrPayout($context);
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
        return in_array('exec_com_print', $perms, true)
            || in_array('exec_view_print', $perms, true)
            || in_array('com_sheet_print', $perms, true)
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
        return in_array('exec_com_export', $perms, true)
            || in_array('exec_view_export', $perms, true)
            || in_array('com_sheet_export', $perms, true)
            || in_array('com_gen_export', $perms, true);
    }

    /**
     * GET /api/v1/executive-commission-sheet/init-context
     */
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

        if ($isMember || (!$canSelectAllCompanies && !empty($context->company_id))) {
            $companiesQuery->where('id', $context->company_id);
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
                'can_select_all_companies' => $canSelectAllCompanies,
                'can_drilldown_payouts'    => $this->canDrilldownPayouts($context),
                'can_print'                => $this->canPrintSheet($context),
                'can_export'               => $this->canExportSheet($context),
                'locked_company_id'        => ($isMember || !$canSelectAllCompanies)
                    ? ($context->company_id ? (int) $context->company_id : null)
                    : null,
                'locked_member'            => $lockedMember,
                'companies'                => $companies,
            ],
        ]);
    }

    /**
     * GET /api/v1/executive-commission-sheet/members
     * Only designations with position > 12 (above Marketing Director).
     */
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
            $exec  = $this->execService->searchExecutiveMembers(
                $user->company_id ? (int) $user->company_id : null,
                $mCode,
                5
            )->firstWhere('member_id', $mCode);

            if (!$exec) {
                return response()->json([
                    'status'  => 'success',
                    'results' => [],
                ]);
            }

            return response()->json([
                'status'  => 'success',
                'results' => [[
                    'id'         => $mCode,
                    'text'       => "{$exec->member_name} ({$mCode}) — {$exec->designation_name}",
                    'company_id' => $exec->company_id ? (int) $exec->company_id : null,
                ]],
            ]);
        }

        $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        if ((!$isAdminOrPrivileged || $context->is_director) && !empty($context->company_id)) {
            $companyId = (int) $context->company_id;
        }

        $search = trim((string) $request->input('q', ''));
        $rows   = $this->execService->searchExecutiveMembers($companyId, $search, 50);

        $results = $rows->map(function ($m) {
            $code  = trim((string) $m->member_id);
            $name  = trim((string) $m->member_name);
            $desig = trim((string) ($m->designation_name ?? ''));

            return [
                'id'         => $code,
                'text'       => $desig !== '' ? "{$name} ({$code}) — {$desig}" : "{$name} ({$code})",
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

        if ($isMember) {
            $companyId = !empty($user->company_id)
                ? (int) $user->company_id
                : (!empty($context->company_id) ? (int) $context->company_id : null);
            $memberId  = trim((string) ($user->member_id ?? ''));
        } else {
            $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
            if (!$isAdminOrPrivileged && !empty($context->company_id)) {
                $companyId = (int) $context->company_id;
            }
            $memberId = trim((string) $request->input('member_id', ''));
        }

        if ($memberId === '') {
            throw new InvalidArgumentException('Please select an Executive Member.');
        }

        return [
            'context'        => $context,
            'company_id'     => $companyId,
            'member_id'      => $memberId,
            'period_filters' => [
                'period_type' => $request->input('period_type', ''),
                'date_from'   => $request->input('date_from', ''),
                'date_to'     => $request->input('date_to', ''),
                'month_from'  => $request->input('month_from', ''),
                'month_to'    => $request->input('month_to', ''),
            ],
        ];
    }

    /**
     * GET /api/v1/executive-commission-sheet/generate
     */
    public function generate(Request $request)
    {
        try {
            $params  = $this->resolveAuthorizedParams($request);
            $context = $params['context'];

            $report = $this->execService->generateReport(
                $params['company_id'],
                $params['member_id'],
                $params['period_filters']
            );

            $report['meta']['can_print']             = $this->canPrintSheet($context);
            $report['meta']['can_export']            = $this->canExportSheet($context);
            $report['meta']['can_edit']              = $this->canEditReceiptOrPayout($context);
            $report['meta']['can_drilldown_payouts'] = $this->canDrilldownPayouts($context);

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

    /**
     * GET /api/v1/executive-commission-sheet/member-dvs
     */
    public function getMemberDebitVouchers(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        if (!$this->canDrilldownPayouts($context)) {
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

        try {
            $data = $this->commissionService->getMemberDebitVouchers(
                $companyId,
                $memberId,
                $payoutType,
                $dateFrom,
                $dateTo,
                'executive'
            );

            return response()->json([
                'status' => 'success',
                'data'   => $data,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/v1/executive-commission-sheet/receipt-preview/{id}
     * Clean Receipt Print HTML for Admin & Employee with Admin Power modal.
     */
    public function getReceiptPrintHtml(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        if (!$this->canDrilldownPayouts($context)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized! Only Admin or Privileged Employees can view Receipt Print preview.',
            ], 403);
        }

        $receipt = \App\Models\ReceiptVoucher::with([
            'company',
            'branch',
            'booking.customer',
            'booking.project',
            'booking.phase',
            'booking.bookingUnits.propertyUnit',
            'customer',
            'project',
            'phase',
        ])->findOrFail($id);

        $showPlotPassbook = false;
        if ($receipt->booking) {
            $netPay = (float) ($receipt->booking->net_payable ?? $receipt->booking->total_amount ?? 0);
            $paidAmt = (float) ($receipt->booking->paid_amount ?? $receipt->amount ?? 0);
            $showPlotPassbook = ($netPay > 0 && ($paidAmt / $netPay) >= 0.10) || !empty($receipt->booking->plot_allotted);
        }

        $html = view('admin.payments.print', [
            'receipt'          => $receipt,
            'copyTypes'        => ['OFFICE COPY'],
            'showPlotPassbook' => $showPlotPassbook,
            'isPdf'            => true,
        ])->render();

        // Strip any inline window.onload / window.print inside modal preview
        $html = preg_replace('/window\.onload\s*=\s*function\s*\(\)\s*\{.*?window\.print\(\);.*?\};?/is', '', $html);
        $html = str_replace('window.print();', '', $html);

        return response()->json([
            'status' => 'success',
            'html'   => $html,
        ]);
    }

    /**
     * GET /executive-commission-sheet/export-csv
     */
    public function exportCsv(Request $request)
    {
        $this->authenticateFromQueryToken($request);

        $context = $this->getGlobalContext();
        if (!$context) {
            abort(401, 'Unauthorized');
        }
        if (!$this->canExportSheet($context)) {
            abort(403, 'You do not have permission to export the Executive Commission Sheet.');
        }

        try {
            $params = $this->resolveAuthorizedParams($request);
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        $report = $this->execService->generateReport(
            $params['company_id'],
            $params['member_id'],
            $params['period_filters']
        );

        $pm         = $report['meta']['primary_member'] ?? [];
        $memberSlug = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($pm['member_id'] ?? $params['member_id']));
        $fileName   = 'Executive_Commission_Sheet_' . $memberSlug . '_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control'       => 'no-store, no-cache',
        ];

        return response()->stream(function () use ($report) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $meta = $report['meta'] ?? [];
            $pm   = $meta['primary_member'] ?? [];

            fputcsv($out, ['EXECUTIVE COMMISSION SHEET']);
            fputcsv($out, ['Member Name', trim(($pm['member_name'] ?? '') . ' (' . ($pm['member_id'] ?? '') . ')')]);
            fputcsv($out, ['Designation', $pm['designation_name'] ?? 'N/A']);
            fputcsv($out, ['Period', $meta['period']['period_label'] ?? 'All Time']);
            fputcsv($out, ['Generated At', $meta['generated_at'] ?? now()->format('d M Y, h:i A')]);
            fputcsv($out, []);

            foreach (($report['sheets'] ?? []) as $sheet) {
                $compName = $sheet['company']['company_name'] ?? 'N/A';
                $memCode  = $sheet['member']['member_id'] ?? '';
                $desig    = $sheet['member']['designation_name'] ?? '';
                $totals   = $sheet['totals'] ?? [];

                fputcsv($out, ['COMPANY', $compName, 'MEMBER ID', $memCode, 'DESIGNATION', $desig]);
                fputcsv($out, ['Month', 'Receipt Date', 'Receipt No', 'Passbook / Booking', 'Type', 'Mode', 'Rate (%)', 'Company Collection (INR)', 'Commission Earned (INR)']);

                foreach (($sheet['months'] ?? []) as $mBlock) {
                    foreach (($mBlock['receipts'] ?? []) as $rv) {
                        $pbBook = 'PB #' . ($rv['passbook_no'] ?? '-')
                            . (!empty($rv['booking_number']) && $rv['booking_number'] !== '-' ? ' / ' . $rv['booking_number'] : '');

                        fputcsv($out, [
                            $mBlock['month_label'] ?? '',
                            $rv['receipt_date'] ?? '-',
                            $rv['receipt_no'] ?? '-',
                            $pbBook,
                            $rv['receipt_type'] ?? '-',
                            $rv['payment_mode'] ?? '-',
                            number_format((float) ($rv['rate_percent'] ?? 0), 2, '.', ''),
                            number_format((float) ($rv['amount'] ?? 0), 2, '.', ''),
                            number_format((float) ($rv['commission'] ?? 0), 2, '.', ''),
                        ]);
                    }
                }

                fputcsv($out, [
                    '',
                    'GRAND TOTAL',
                    '',
                    '',
                    '',
                    '',
                    '',
                    number_format((float) ($totals['grand_total_collection'] ?? 0), 2, '.', ''),
                    number_format((float) ($totals['grand_total_commission'] ?? 0), 2, '.', ''),
                ]);

                fputcsv($out, []);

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
     * GET /executive-commission-sheet/print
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

        try {
            $params = $this->resolveAuthorizedParams($request);
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        $report = $this->execService->generateReport(
            $params['company_id'],
            $params['member_id'],
            $params['period_filters']
        );

        return view('admin.commissions.exec_print_sheet', compact('report'));
    }
}
