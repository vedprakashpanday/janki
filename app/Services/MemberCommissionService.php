<?php

namespace App\Services;

use App\Models\DeclarationForm;
use App\Models\TdsSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MemberCommissionService
{
    /**
     * "Name - ABDPL-M/007 [member]" ya raw "ABDPL-M/007" se clean member_id nikalega
     */
    public function extractMemberId(string $raw): string
    {
        $raw = trim($raw);
        if (preg_match('/-\s*([^\s\[]+)\s*\[/', $raw, $m)) {
            return trim($m[1]);
        }
        return $raw;
    }

    /**
     * Member ka complete financial summary (As-Of Selected Voucher Date)
     */
    public function getMemberStats(string $paidToRaw, ?string $voucherDate = null): array
    {
        $memberId   = $this->extractMemberId($paidToRaw);
        $wildcardId = str_replace('/', '%', $memberId);
        $asOfDate   = $voucherDate ? Carbon::parse($voucherDate)->toDateString() : now()->toDateString();

        // 1. Entry Point: declaration_forms jahan ye member commissions ya site_visit mein hai
        $forms = DeclarationForm::whereNull('deleted_at')
            ->where('status', '!=', 'inactive')
            ->where('declaration_form', 'LIKE', '%' . $wildcardId . '%')
            ->get();

        $totalCommissionEarned = 0.0;
        $eligibleSiteVisitPbs  = [];
        $totalSiteVisitAmount  = 0.0;
        $processedCommPbs      = [];

        foreach ($forms as $form) {
            $payload = $form->structured_payload;

            $effectiveCompanyId = $form->company_id
                ?: (!empty($form->customer_id)
                    ? DB::table('customers')->where('id', $form->customer_id)->value('company_id')
                    : null);

            $pbNo = trim((string) ($form->pb_no ?? ''));
            if ($pbNo === '' && !empty($form->customer_id)) {
                $pbNo = (string) (DB::table('receipt_vouchers')
                    ->where('customer_id', $form->customer_id)
                    ->when(!empty($effectiveCompanyId), fn($q) => $q->where('company_id', $effectiveCompanyId))
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->whereNotNull('passbook_no')
                    ->where('passbook_no', '!=', '')
                    ->orderBy('id', 'desc')
                    ->value('passbook_no') ?? '');
            }
            if ($pbNo === '') continue;

            $pbKey = ($effectiveCompanyId ?: '0') . '_' . $pbNo;

            // Active Booking ID nikaalein
            $activeBookingId = DB::table('bookings')
                ->where('passbook_no', $pbNo)
                ->when(!empty($effectiveCompanyId), fn($q) => $q->where('company_id', $effectiveCompanyId))
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->value('id');

            // A. COMMISSION CALCULATION (Strict ₹16,100 ke baad, As-Of $asOfDate)
            $commRows       = $payload['commissions'] ?? [];
            $cadreDiscounts = $payload['cadre_discount'] ?? [];

            $memberPlotPct  = 0.0;
            $memberConstPct = 0.0;
            $hasMemberComm  = false;

            foreach ($commRows as $row) {
                if (strcasecmp(trim((string) ($row['member_id'] ?? '')), $memberId) !== 0) continue;
                $hasMemberComm = true;

                if (isset($row['commission']) && is_array($row['commission'])) {
                    $memberPlotPct  += (float) ($row['commission']['plot'] ?? 0);
                    $memberConstPct += (float) ($row['commission']['construction'] ?? 0);
                }
            }

            if ($hasMemberComm && is_array($cadreDiscounts)) {
                foreach ($cadreDiscounts as $cd) {
                    if (strcasecmp(trim((string) ($cd['member_id'] ?? '')), $memberId) !== 0) continue;
                    $memberPlotPct  -= (float) ($cd['discount']['plot'] ?? 0);
                    $memberConstPct -= (float) ($cd['discount']['construction'] ?? 0);
                }
            }

            $effectivePct = max(0, $memberPlotPct) + max(0, $memberConstPct);

            if ($hasMemberComm && $effectivePct > 0 && !isset($processedCommPbs[$pbKey])) {
                $processedCommPbs[$pbKey] = true;

                // Active receipts <= $asOfDate (₹1,100 Admission, Penalty, Offer exclude)
                $commQuery = DB::table('receipt_vouchers')
                    ->whereNull('deleted_at')
                    ->where('status', 'active')
                    ->whereDate('receipt_date', '<=', $asOfDate)
                    ->whereNotIn('receipt_type', ['Admission', 'Penalty', 'Offer']);

                if ($activeBookingId) {
                    $commQuery->where('booking_id', $activeBookingId);
                } else {
                    $commQuery->where('passbook_no', $pbNo)
                        ->when(!empty($effectiveCompanyId), fn($q) => $q->where('company_id', $effectiveCompanyId));
                }

                $principalCollection = (float) $commQuery->sum('amount');

                // ₹1,100 Admission pehle hi excluded hai; ab ₹15,000 Site Visit chunk bhi minus hoga (Total ₹16,100 ke baad)
                $commissionableCollection = max(0, round($principalCollection - 15000, 2));

                if ($commissionableCollection > 0) {
                    $totalCommissionEarned += round(($commissionableCollection * $effectivePct) / 100, 2);
                }
            }

            // B. SITE VISIT ELIGIBILITY & AMOUNT (Collection >= ₹16,100 as of $asOfDate)
            $svMemberId = trim((string) ($payload['site_visit']['member_id'] ?? ''));
            if ($svMemberId !== '' && strcasecmp($svMemberId, $memberId) === 0 && !isset($eligibleSiteVisitPbs[$pbKey])) {
                $svQuery = DB::table('receipt_vouchers')
                    ->whereNull('deleted_at')
                    ->where('status', 'active')
                    ->whereDate('receipt_date', '<=', $asOfDate)
                    ->whereNotIn('receipt_type', ['Penalty', 'Offer'])
                    ->orderBy('receipt_date', 'asc')
                    ->orderBy('id', 'asc');

                if ($activeBookingId) {
                    $svQuery->where('booking_id', $activeBookingId);
                } else {
                    $svQuery->where('passbook_no', $pbNo)
                        ->when(!empty($effectiveCompanyId), fn($q) => $q->where('company_id', $effectiveCompanyId));
                }

                $svReceipts    = $svQuery->get(['receipt_date', 'amount']);
                $runningTotal  = 0.0;
                $milestoneDate = null;

                foreach ($svReceipts as $r) {
                    $runningTotal += (float) $r->amount;
                    if ($runningTotal >= 16100) {
                        $milestoneDate = $r->receipt_date ?: $asOfDate;
                        break;
                    }
                }

                if ($milestoneDate !== null) {
                    $eligibleSiteVisitPbs[$pbKey] = true;
                    $svRule = TdsSetting::getSiteVisitAmountForDate($milestoneDate);
                    $svAmt  = $svRule ? (float) $svRule->site_visit_amount : 0.0;
                    $totalSiteVisitAmount += $svAmt;
                }
            }
        }

        // 2. Already Paid / Settled Commission & Site Visits (As-Of $asOfDate)
        $commissionPaid      = 0.0;
        $siteVisitPaidCount  = 0;
        $siteVisitPaidAmount = 0.0;

        if (Schema::hasTable('member_commission_payouts')) {
            $commissionPaid = (float) DB::table('member_commission_payouts')
                ->where('member_id', $memberId)
                ->where('payout_type', 'commission')
                ->where('status', 'active')
                ->whereDate('payout_date', '<=', $asOfDate)
                ->sum('commission_settled');

            $svStats = DB::table('member_commission_payouts')
                ->where('member_id', $memberId)
                ->where('payout_type', 'site_visit')
                ->where('status', 'active')
                ->whereDate('payout_date', '<=', $asOfDate)
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(amount_paid), 0) as total_amt')
                ->first();

            $siteVisitPaidCount  = (int) ($svStats->cnt ?? 0);
            $siteVisitPaidAmount = (float) ($svStats->total_amt ?? 0);
        }

        $remainingCommission = round($totalCommissionEarned - $commissionPaid, 2);
        $siteVisitRemaining  = round($totalSiteVisitAmount - $siteVisitPaidAmount, 2);

        // 3. Advance Summary (As-Of $asOfDate — No TDS)
        $totalAdvance  = 0.0;
        $advanceRepaid = 0.0;

        if (Schema::hasTable('member_loans')) {
            $loanQuery = DB::table('member_loans')
                ->leftJoin('debit_vouchers', 'member_loans.debit_voucher_id', '=', 'debit_vouchers.id')
                ->where('member_loans.member_id', $memberId)
                ->whereRaw('COALESCE(debit_vouchers.voucher_date, DATE(member_loans.created_at)) <= ?', [$asOfDate]);

            if (Schema::hasColumn('member_loans', 'status')) {
                $loanQuery->where('member_loans.status', '!=', 'inactive');
            }

            $totalAdvance = (float) (clone $loanQuery)->sum('member_loans.total_amount');

            if (Schema::hasTable('member_loan_repayments')) {
                $loanIds = (clone $loanQuery)->pluck('member_loans.id')->toArray();
                if (!empty($loanIds)) {
                    $repQuery = DB::table('member_loan_repayments')
                        ->whereIn('member_loan_id', $loanIds)
                        ->whereDate('deduction_date', '<=', $asOfDate);

                    if (Schema::hasColumn('member_loan_repayments', 'status')) {
                        $repQuery->where('status', '!=', 'inactive');
                    }
                    $advanceRepaid = (float) $repQuery->sum('amount_deducted');
                }
            }
        }

        $remainingAdvance = round($totalAdvance - $advanceRepaid, 2);

        // 4. Active TDS Rate & Site Visit Rate for $asOfDate
        $tdsRule       = TdsSetting::getTdsRateForDate($asOfDate);
        $tdsPercent    = $tdsRule ? (float) $tdsRule->tds_percent : 0.0;
        $svCurrentRule = TdsSetting::getSiteVisitAmountForDate($asOfDate);
        $svRatePerVisit = $svCurrentRule ? (float) $svCurrentRule->site_visit_amount : 0.0;

        // 🔥 MEMBER TDS STATS (As-Of Voucher Date & Active Only)
        $tdsTotal = 0.00;
        $tdsPaid  = 0.00;

        if (\Illuminate\Support\Facades\Schema::hasTable('member_commission_payouts')) {
            $tdsTotal = (float) DB::table('member_commission_payouts')
                ->where('member_id', $memberId)
                ->whereIn('payout_type', ['commission', 'advance'])
                ->where('status', 'active')
                ->whereDate('payout_date', '<=', $voucherDate)
                ->sum('tds_amount');

            $tdsPaid = (float) DB::table('member_commission_payouts')
                ->where('member_id', $memberId)
                ->where('payout_type', 'tds')
                ->where('status', 'active')
                ->whereDate('payout_date', '<=', $voucherDate)
                ->sum('amount_paid');
        }

        $tdsRemaining = round($tdsTotal - $tdsPaid, 2);

        return [
            'member_id'              => $memberId,
            'as_of_date'             => $asOfDate,
            'commission_earned'      => round($totalCommissionEarned, 2),
            'commission_paid'        => round($commissionPaid, 2),
            'commission_remaining'   => $remainingCommission,
            'advance_total'          => round($totalAdvance, 2),
            'advance_repaid'         => round($advanceRepaid, 2),
            'advance_remaining'      => $remainingAdvance,
            'site_visit_eligible'    => count($eligibleSiteVisitPbs),
            'site_visit_rate'        => round($svRatePerVisit, 2),
            'site_visit_total_amt'   => round($totalSiteVisitAmount, 2),
            'site_visit_paid_amt'    => round($siteVisitPaidAmount, 2),
            'site_visit_rem_amt'     => $siteVisitRemaining,
            'site_visit_paid'        => $siteVisitPaidCount,
            'tds_percent'            => $tdsPercent,
            'tds_total'     => round($tdsTotal, 2),
            'tds_paid'      => round($tdsPaid, 2),
            'tds_remaining' => $tdsRemaining,
        ];
    }
}
