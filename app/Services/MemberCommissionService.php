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

        $allActiveDesignations = DB::table('designations')
            ->where('status', 'active')
            ->orderByDesc('position')
            ->get();
        $designationsById   = $allActiveDesignations->keyBy('id');
        $designationsByDept = $allActiveDesignations->groupBy('department_id');
        $cadreSyncService   = app(BookingCadreSyncService::class);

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

          // Active Booking ID & Net Payable nikaalein
            $activeBooking = DB::table('bookings')
                ->where('passbook_no', $pbNo)
                ->when(!empty($effectiveCompanyId), fn($q) => $q->where('company_id', $effectiveCompanyId))
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->orderByDesc('id')
                ->first(['id', 'net_payable']);

            if (!$activeBooking && !empty($form->customer_id)) {
                $activeBooking = DB::table('bookings')
                    ->where('customer_id', $form->customer_id)
                    ->when(!empty($effectiveCompanyId), fn($q) => $q->where('company_id', $effectiveCompanyId))
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->orderByDesc('id')
                    ->first(['id', 'net_payable']);
            }

            $activeBookingId   = $activeBooking ? (int) $activeBooking->id : null;
            $bookingNetPayable = $activeBooking ? round((float) ($activeBooking->net_payable ?? 0), 2) : 0.0;

            // A. COMMISSION CALCULATION (Strict ₹16,100 ke baad + Ascending FIFO Cadre Sacrifice)
            $commRows       = $payload['commissions'] ?? [];
            $cadreDiscounts = is_array($payload['cadre_discount'] ?? null) ? $payload['cadre_discount'] : [];

            $matchedCommRows  = [];
            $matchedSacRows   = [];

            foreach ($commRows as $row) {
                if (strcasecmp(trim((string) ($row['member_id'] ?? '')), $memberId) !== 0) continue;
                $matchedCommRows[] = $row;
            }

            foreach ($cadreDiscounts as $cd) {
                if (strcasecmp(trim((string) ($cd['member_id'] ?? '')), $memberId) !== 0) continue;
                $matchedSacRows[] = $cd;
            }
            if (empty($matchedSacRows)) {
                foreach ($matchedCommRows as $cRow) {
                    if (!empty($cRow['cadre_sacrifice']) && !empty($cRow['sacrifice_from']) && !empty($cRow['sacrifice_to'])) {
                        $matchedSacRows[] = [
                            'member_id'           => $cRow['member_id'] ?? '',
                            'from_designation_id' => $cRow['sacrifice_from'],
                            'to_designation_id'   => $cRow['sacrifice_to'],
                            'discount_type'       => $cRow['discount_type'] ?? 'both',
                            'discount_amount'     => round((float) ($cRow['cadre_discount_amount'] ?? 0), 2),
                        ];
                    }
                }
            }

            if (!empty($matchedCommRows) && !isset($processedCommPbs[$pbKey])) {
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
                    $plotCadres       = [];
                    $constCadres      = [];
                    $legacyPlotPct    = 0.0;
                    $legacyConstPct   = 0.0;

                    foreach ($matchedCommRows as $row) {
                        $dType   = strtolower(trim((string) ($row['discount_type'] ?? 'both')));
                        $commObj = is_array($row['commission'] ?? null) ? $row['commission'] : [];

                        $allowPlot  = in_array($dType, ['plot', 'both'], true) || ($dType === '' && ((float) ($commObj['plot'] ?? 0) > 0));
                        $allowConst = in_array($dType, ['construction', 'both'], true) || ($dType === '' && ((float) ($commObj['construction'] ?? 0) > 0));

                        $rangeDesigs = $cadreSyncService->resolveRangeDesignations(
                            $row['designation_from'] ?? null,
                            $row['designation_to'] ?? null,
                            $designationsById
                        );

                        if ($rangeDesigs->isNotEmpty()) {
                            foreach ($rangeDesigs as $desig) {
                                $posKey = (int) $desig->position;
                                if ($allowPlot && !isset($plotCadres[$posKey])) {
                                    $pct = (float) $desig->plot_commission;
                                    $plotCadres[$posKey] = [
                                        'percent'    => $pct,
                                        'collection' => $commissionableCollection,
                                        'amount'     => round($commissionableCollection * ($pct / 100), 2),
                                    ];
                                }
                                if ($allowConst && !isset($constCadres[$posKey])) {
                                    $pct = (float) $desig->construction_commission;
                                    $constCadres[$posKey] = [
                                        'percent'    => $pct,
                                        'collection' => $commissionableCollection,
                                        'amount'     => round($commissionableCollection * ($pct / 100), 2),
                                    ];
                                }
                            }
                        } elseif (isset($row['commission']) && is_array($row['commission'])) {
                            $legacyPlotPct  += (float) ($row['commission']['plot'] ?? 0);
                            $legacyConstPct += (float) ($row['commission']['construction'] ?? 0);
                        }
                    }

                    if (!empty($plotCadres) || !empty($constCadres)) {
                        $plotFifo = $cadreSyncService->applyAscendingFifoSacrifices(
                            $plotCadres,
                            $matchedSacRows,
                            $bookingNetPayable,
                            'plot',
                            $designationsById,
                            $designationsByDept
                        );
                        $constFifo = $cadreSyncService->applyAscendingFifoSacrifices(
                            $constCadres,
                            $matchedSacRows,
                            $bookingNetPayable,
                            'construction',
                            $designationsById,
                            $designationsByDept
                        );

                        $totalCommissionEarned += round($plotFifo['total_effective_amt'] + $constFifo['total_effective_amt'], 2);
                    } else {
                        // Legacy fallback (agar purane record me designation_from/to null ho)
                        foreach ($matchedSacRows as $cd) {
                            $legacyPlotPct  -= (float) ($cd['discount']['plot'] ?? 0);
                            $legacyConstPct -= (float) ($cd['discount']['construction'] ?? 0);
                        }
                        $effLegacyPct = max(0, $legacyPlotPct) + max(0, $legacyConstPct);
                        if ($effLegacyPct > 0) {
                            $totalCommissionEarned += round(($commissionableCollection * $effLegacyPct) / 100, 2);
                        }
                    }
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

        // 1B. Agar Member FM / ED (position > 12) hai toh unka Executive Turnover Commission bhi add karo
        $execCommissionEarned  = app(ExecutiveCommissionSheetService::class)
            ->getExecutiveCommissionTotalAsOf($memberId, $asOfDate);
        $totalCommissionEarned = round($totalCommissionEarned + $execCommissionEarned, 2);

        // 2. Already Paid / Settled Commission & Site Visits (As-Of $asOfDate & Active DVs Only)
        $commissionPaid      = 0.0;
        $siteVisitPaidCount  = 0;
        $siteVisitPaidAmount = 0.0;

        if (Schema::hasTable('member_commission_payouts')) {
            $commissionPaid = (float) DB::table('member_commission_payouts as mcp')
                ->leftJoin('debit_vouchers as dv', 'mcp.debit_voucher_id', '=', 'dv.id')
                ->where('mcp.member_id', $memberId)
                ->where('mcp.payout_type', 'commission')
                ->where('mcp.status', 'active')
                ->whereDate('mcp.payout_date', '<=', $asOfDate)
                ->where(function ($q) {
                    $q->whereNull('mcp.debit_voucher_id')
                        ->orWhere(function ($sq) {
                            $sq->whereNull('dv.deleted_at')
                                ->whereNotIn('dv.status', ['cancelled', 'rejected', 'inactive']);
                        });
                })
                ->sum('mcp.commission_settled');

            $svStats = DB::table('member_commission_payouts as mcp')
                ->leftJoin('debit_vouchers as dv', 'mcp.debit_voucher_id', '=', 'dv.id')
                ->where('mcp.member_id', $memberId)
                ->where('mcp.payout_type', 'site_visit')
                ->where('mcp.status', 'active')
                ->whereDate('mcp.payout_date', '<=', $asOfDate)
                ->where(function ($q) {
                    $q->whereNull('mcp.debit_voucher_id')
                        ->orWhere(function ($sq) {
                            $sq->whereNull('dv.deleted_at')
                                ->whereNotIn('dv.status', ['cancelled', 'rejected', 'inactive']);
                        });
                })
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(mcp.amount_paid), 0) as total_amt')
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
        $tdsRule        = TdsSetting::getTdsRateForDate($asOfDate);
        $tdsPercent     = $tdsRule ? (float) $tdsRule->tds_percent : 0.0;
        $svCurrentRule  = TdsSetting::getSiteVisitAmountForDate($asOfDate);
        $svRatePerVisit = $svCurrentRule ? (float) $svCurrentRule->site_visit_amount : 0.0;

        // 5. MEMBER TDS STATS (As-Of $asOfDate & Active Only — Direct Member TDS + Vendor paid_tds_member JSON)
        $tdsTotal     = 0.00;
        $tdsPaid      = 0.00;
        $seenTdsDvIds = [];

        if (Schema::hasTable('member_commission_payouts')) {
            $tdsTotal = (float) DB::table('member_commission_payouts as mcp')
                ->leftJoin('debit_vouchers as dv', 'mcp.debit_voucher_id', '=', 'dv.id')
                ->where('mcp.member_id', $memberId)
                ->whereIn('mcp.payout_type', ['commission', 'advance'])
                ->where('mcp.status', 'active')
                ->whereDate('mcp.payout_date', '<=', $asOfDate)
                ->where(function ($q) {
                    $q->whereNull('mcp.debit_voucher_id')
                        ->orWhere(function ($sq) {
                            $sq->whereNull('dv.deleted_at')
                                ->whereNotIn('dv.status', ['cancelled', 'rejected', 'inactive']);
                        });
                })
                ->sum('mcp.tds_amount');

            $directTdsRows = DB::table('member_commission_payouts as mcp')
                ->leftJoin('debit_vouchers as dv', 'mcp.debit_voucher_id', '=', 'dv.id')
                ->where('mcp.member_id', $memberId)
                ->where('mcp.payout_type', 'tds')
                ->where('mcp.status', 'active')
                ->whereDate('mcp.payout_date', '<=', $asOfDate)
                ->where(function ($q) {
                    $q->whereNull('mcp.debit_voucher_id')
                        ->orWhere(function ($sq) {
                            $sq->whereNull('dv.deleted_at')
                                ->whereNotIn('dv.status', ['cancelled', 'rejected', 'inactive']);
                        });
                })
                ->get(['mcp.debit_voucher_id', 'mcp.amount_paid']);

            foreach ($directTdsRows as $dRow) {
                $tdsPaid += (float) ($dRow->amount_paid ?? 0);
                if (!empty($dRow->debit_voucher_id)) {
                    $seenTdsDvIds[(int) $dRow->debit_voucher_id] = true;
                }
            }
        }

        // Vendor / Non-Member TDS DVs mein save paid_tds_member JSON ka split amount bhi jodo
        if (Schema::hasColumn('debit_vouchers', 'paid_tds_member')) {
            $targetUpper  = strtoupper(trim($memberId));
            $vendorTdsDvs = DB::table('debit_vouchers')
                ->whereNull('deleted_at')
                ->whereNotIn('status', ['cancelled', 'rejected', 'inactive'])
                ->whereNotNull('paid_tds_member')
                ->where('paid_tds_member', 'LIKE', '%"' . $memberId . '"%')
                ->whereDate('voucher_date', '<=', $asOfDate)
                ->get(['id', 'paid_tds_member']);

            foreach ($vendorTdsDvs as $vDv) {
                if (isset($seenTdsDvIds[(int) $vDv->id])) {
                    continue;
                }

                $decoded = is_string($vDv->paid_tds_member)
                    ? json_decode($vDv->paid_tds_member, true)
                    : (is_array($vDv->paid_tds_member) ? $vDv->paid_tds_member : null);

                if (!is_array($decoded)) {
                    continue;
                }

                foreach ($decoded as $mKey => $entryVal) {
                    if (strtoupper(trim((string) $mKey)) !== $targetUpper) {
                        continue;
                    }

                    $entries = (isset($entryVal['tds_amount']) || isset($entryVal['dv_no']))
                        ? [$entryVal]
                        : (is_array($entryVal) ? $entryVal : []);

                    foreach ($entries as $item) {
                        if (is_array($item) && (float) ($item['tds_amount'] ?? 0) > 0) {
                            $tdsPaid += (float) $item['tds_amount'];
                        }
                    }
                }
            }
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
            'tds_total'              => round($tdsTotal, 2),
            'tds_paid'               => round($tdsPaid, 2),
            'tds_remaining'          => $tdsRemaining,
        ];
    }
}
