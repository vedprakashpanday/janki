<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commission Sheet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    @php
        $meta = $report['meta'] ?? [];
        $sheets = $report['sheets'] ?? [];
        $primaryMember = $meta['primary_member'] ?? [];
        $sheetType = strtolower((string) ($meta['sheet_type'] ?? 'combined'));
        $isMatrix = in_array($sheetType, ['plot', 'construction'], true);
        $matrixCadres = $meta['matrix_cadres'] ?? [];
    @endphp
    <style>
        @page {
            size: {{ $isMatrix ? 'A4 landscape' : 'A4 portrait' }};
            margin: 6mm;
        }

        body {
            background: #f1f5f9;
            color: #0f172a;
            font-size: {{ $isMatrix ? '9.5px' : '11px' }};
        }

        .print-toolbar {
            max-width: {{ $isMatrix ? '1220px' : '980px' }};
            margin: 12px auto 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .sheet-page {
            position: relative;
            max-width: {{ $isMatrix ? '1220px' : '980px' }};
            margin: 10px auto 20px;
            background: #ffffff;
            padding: 14px 18px;
            border-radius: 8px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }

        .sheet-page+.sheet-page {
            page-break-before: always;
            break-before: page;
        }

        .company-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 320px;
            max-width: 55%;
            opacity: 0.07;
            pointer-events: none;
            z-index: 0;
            user-select: none;
        }

        .company-watermark img {
            width: 100%;
            height: auto;
            object-fit: contain;
        }

        .sheet-content {
            position: relative;
            z-index: 1;
        }

        .sheet-main-heading {
            font-size: 13.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 2px 0 6px;
            text-align: center;
        }

        .meta-strip {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 5px 10px;
            margin-bottom: 8px;
            font-size: 10.5px;
        }

        .meta-strip .meta-left {
            text-align: left;
            flex: 1;
        }

        .meta-strip .meta-center {
            text-align: center;
            flex: 1;
        }

        .meta-strip .meta-right {
            text-align: right;
            flex: 1;
        }

        .section-heading {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-left: 3.5px solid #1e3a8a;
            padding-left: 7px;
            margin: 8px 0 5px;
        }

        .summary-keep-together {
            page-break-inside: avoid;
            break-inside: avoid;
            margin-top: 6px;
        }

        .sv-box {
            border: 1.5px solid #0dcaf0;
            border-radius: 6px;
            padding: 8px 10px;
            background: rgba(240, 249, 255, 0.85);
            margin-top: 10px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .table th,
        .table td {
            padding: {{ $isMatrix ? '3px 4px' : '4px 6px' }};
            vertical-align: middle;
        }

        .matrix-print-table {
            font-size: 8.6px;
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }

        .matrix-print-table th,
        .matrix-print-table td {
            padding: 2.5px 3.5px !important;
            line-height: 1.2;
        }

        .matrix-print-table thead th {
            background: #f1f5f9 !important;
            color: #0f172a;
            font-weight: 700;
            text-align: center;
            border-color: #94a3b8 !important;
        }

        .matrix-print-table thead tr.cadre-subhead th {
            background: #e2e8f0 !important;
            border-top: 1.5px solid #475569 !important;
            font-size: 8.2px;
        }

        .matrix-print-table tfoot td {
            background: #f8fafc !important;
            font-weight: 700;
            border-top: 1.5px solid #0f172a !important;
        }

        .negative-val {
            color: #dc2626 !important;
            font-weight: 700;
        }

        .stmt-print-table {
            width: 100%;
            border-collapse: collapse;
            font-size: {{ $isMatrix ? '9.2px' : '10.2px' }};
            margin-top: 4px;
            margin-bottom: 0;
        }

        .stmt-print-table thead th {
            background: #0f172a !important;
            color: #ffffff !important;
            font-weight: 700;
            text-align: center;
            padding: 4px 6px !important;
            border: 1px solid #334155 !important;
        }

        .stmt-print-table td {
            width: 33.33%;
            padding: 4px 6px !important;
            vertical-align: top;
            border: 1px solid #94a3b8 !important;
        }

        .stmt-row-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 6px;
        }

        .stmt-hr {
            margin: 3px 0;
            border: 0;
            border-top: 1px dashed #64748b;
        }

        .stmt-tds-split {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 6px;
            font-size: {{ $isMatrix ? '8.8px' : '9.5px' }};
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .no-print {
                display: none !important;
            }

            .sheet-page {
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 2px 4px !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                overflow: visible !important;
            }

            .header-wrap {
                padding-bottom: 4px !important;
                margin-bottom: 6px !important;
            }

            .landscape-mode .logo-image {
                max-height: 62px !important;
            }

            .landscape-mode .company-title {
                font-size: 22px !important;
                padding: 2px 8px !important;
            }

            .landscape-mode .small-text {
                font-size: 10px !important;
            }

            .company-watermark {
                position: absolute !important;
                top: 50% !important;
                left: 50% !important;
                transform: translate(-50%, -50%) !important;
                opacity: 0.09 !important;
                z-index: 9999 !important;
            }

            body.single-company-print .company-watermark {
                position: fixed !important;
            }


            tr {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .summary-keep-together {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
        }
    </style>
</head>

<body class="{{ count($sheets) === 1 ? 'single-company-print' : '' }}">


    <div class="print-toolbar no-print">
        <div>
            <strong>Commission Sheet Print Preview</strong>
            <span class="text-muted ms-2">
                ({{ $primaryMember['member_name'] ?? '' }} — {{ $primaryMember['member_id'] ?? '' }})
            </span>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-secondary btn-sm" onclick="window.close()">Close</button>
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print Now</button>
        </div>
    </div>

    @forelse($sheets as $sheet)
        @php
            $companyModel = $sheet['company_model'] ?? null;
            $companyInfo = $sheet['company'] ?? [];
            $memberInfo = $sheet['member'] ?? [];
            $passbooks = $sheet['passbooks'] ?? [];
            $cs = $sheet['commission_summary'] ?? [];
            $ss = $sheet['statement_summary'] ?? null;
            $sv = $sheet['site_visit_summary'] ?? [];
            $svItems = $sv['items'] ?? [];
            $mt = $sheet['matrix_totals'] ?? [];
            $sheetCadres = $sheet['matrix_cadres'] ?? $matrixCadres;
            $logoUrl = $companyInfo['company_logo'] ?? null;

            $fmtInr = function ($val) {
                $num = (float) ($val ?? 0);
                return ($num < 0 ? '-₹' : '₹') . number_format(abs($num), 2);
            };
        @endphp

        <div class="sheet-page {{ $isMatrix ? 'landscape-mode' : '' }}">
            @if (!empty($logoUrl))
                <div class="company-watermark">
                    <img src="{{ $logoUrl }}" alt="Company Watermark">
                </div>
            @endif

            <div class="sheet-content">
                {{-- Component Header: branch strictly null --}}
                <x-print-header :company="$companyModel" :branch="null" />

                {{-- Heading: Sirf "Commission Sheet" --}}
                <div class="sheet-main-heading">Commission Sheet</div>

                {{-- Single-Line Meta Strip: Left Member Name | Center Designation | Right Period --}}
                <div class="meta-strip">
                    <div class="meta-left">
                        <strong>Member Name:</strong>
                        {{ $memberInfo['member_name'] ?? '' }} ({{ $memberInfo['member_id'] ?? '' }})
                    </div>
                    <div class="meta-center">
                        <strong>Designation:</strong> {{ $memberInfo['designation_name'] ?? 'N/A' }}
                    </div>
                    <div class="meta-right">
                        <strong>Period:</strong> {{ $meta['period']['period_label'] ?? 'All Time' }}
                    </div>
                </div>

                @if ($isMatrix)
                    {{-- ========================================================= --}}
                    {{-- PLOT / CONSTRUCTION MATRIX PRINT TABLE (LANDSCAPE)        --}}
                    {{-- ========================================================= --}}
                    <table class="table table-bordered table-sm matrix-print-table mb-2">
                        <thead>
                            <tr>
                                <th rowspan="2" style="width: 24px;">Sl</th>
                                <th rowspan="2">PB No. / Booking ID</th>
                                <th rowspan="2">Plot No.</th>
                                <th rowspan="2">Area (Sqft)</th>
                                <th rowspan="2">Cadre</th>
                                <th rowspan="2">Total Amt.</th>
                                <th rowspan="2">Deposit Amt.</th>
                                <th colspan="{{ count($sheetCadres) }}">Cadre</th>
                                <th rowspan="2">Total Comm</th>
                                <th rowspan="2">Mon Dip</th>
                            <tr class="cadre-subhead">
                                @foreach ($sheetCadres as $mc)
                                    <th>{!! $mc['designation_code'] !== '' ? e($mc['designation_code']) : '&nbsp;' !!}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($passbooks as $idx => $pb)
                                @php
                                    $rowComm = (float) ($pb['matrix_total_comm'] ?? 0);
                                    $rowMon = (float) ($pb['mon_dip'] ?? 0);
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td class="fw-semibold">
                                        PB #{{ $pb['passbook_no'] }}
                                        @if (!empty($pb['booking_number']))
                                            <br><small class="text-muted"
                                                style="font-size: 7.5px;">{{ $pb['booking_number'] }}</small>
                                        @endif
                                    </td>
                                    <td
                                        class="text-center {{ !empty($pb['is_booking_cancelled']) ? 'negative-val' : '' }}">
                                        {{ $pb['plot_no'] ?? '-' }}
                                    </td>
                                    <td class="text-end">
                                        {{ (float) ($pb['area_sqft'] ?? 0) > 0 ? number_format((float) $pb['area_sqft'], 2) : '-' }}
                                    </td>
                                    <td class="text-center fw-semibold">{{ $pb['cadre_range_label'] ?? '-' }}</td>
                                    <td class="text-end">{{ number_format((float) ($pb['total_amt'] ?? 0), 2) }}</td>
                                    <td class="text-end">{{ number_format((float) ($pb['deposit_amt'] ?? 0), 2) }}</td>

                                    @foreach ($sheetCadres as $mc)
                                        @php
                                            $cVal = $pb['cadre_amounts'][$mc['position']] ?? null;
                                        @endphp
                                        @if ($cVal === null)
                                            <td class="text-center text-muted">-</td>
                                        @else
                                            <td class="text-end {{ (float) $cVal < 0 ? 'negative-val' : '' }}">
                                                {{ number_format((float) $cVal, 2) }}
                                            </td>
                                        @endif
                                    @endforeach

                                    <td class="text-end fw-bold {{ $rowComm < 0 ? 'negative-val' : '' }}">
                                        {{ number_format($rowComm, 2) }}
                                    </td>
                                    <td class="text-end fw-semibold {{ $rowMon < 0 ? 'negative-val' : '' }}">
                                        {{ number_format($rowMon, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 9 + count($sheetCadres) }}" class="text-center text-muted py-3">
                                        No commissionable passbooks found for this sheet type &amp; period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if (!empty($passbooks))
                            <tfoot>
                                @php
                                    $tTotalAmt = (float) ($mt['total_amt'] ?? 0);
                                    $tDepAmt = (float) ($mt['deposit_amt'] ?? 0);
                                    $tComm = (float) ($mt['total_comm'] ?? 0);
                                    $tMonDip = (float) ($mt['mon_dip'] ?? 0);
                                @endphp
                                <tr>
                                    <td colspan="5" class="text-end text-uppercase">Total</td>
                                    <td class="text-end {{ $tTotalAmt < 0 ? 'negative-val' : '' }}">
                                        {{ number_format($tTotalAmt, 2) }}
                                    </td>
                                    <td class="text-end {{ $tDepAmt < 0 ? 'negative-val' : '' }}">
                                        {{ number_format($tDepAmt, 2) }}
                                    </td>
                                    @foreach ($sheetCadres as $mc)
                                        @php
                                            $ctv = (float) ($mt['cadre_totals'][$mc['position']] ?? 0);
                                        @endphp
                                        <td class="text-end {{ $ctv < 0 ? 'negative-val' : '' }}">
                                            {{ number_format($ctv, 2) }}
                                        </td>
                                    @endforeach
                                    <td class="text-end {{ $tComm < 0 ? 'negative-val' : '' }}">
                                        {{ number_format($tComm, 2) }}
                                    </td>
                                    <td class="text-end {{ $tMonDip < 0 ? 'negative-val' : '' }}">
                                        {{ number_format($tMonDip, 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                @else
                    {{-- ========================================================= --}}
                    {{-- COMBINED SHEET PRINT LAYOUT (PORTRAIT)                    --}}
                    {{-- ========================================================= --}}
                    <div class="section-heading">Passbook-Wise Commission Breakdown</div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-2">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 34px;">#</th>
                                    <th>Passbook No</th>
                                    <th>Customer Name</th>
                                    <th class="text-end">Comm. Collection</th>
                                    <th class="text-end">Plot Comm.</th>
                                    <th class="text-end">Const. Comm.</th>
                                    <th class="text-end">Cadre Sacrifice</th>
                                    <th class="text-end">Net Payable</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($passbooks as $idx => $pb)
                                    @php
                                        $pbNet = (float) ($pb['net_payable_commission'] ?? 0);
                                    @endphp
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td class="fw-semibold">PB #{{ $pb['passbook_no'] }}</td>
                                        <td>{{ $pb['customer_name'] }}</td>
                                        <td class="text-end">
                                            ₹{{ number_format((float) ($pb['commissionable_collection'] ?? 0), 2) }}
                                        </td>
                                        <td class="text-end">
                                            ₹{{ number_format((float) ($pb['plot_commission_total'] ?? 0), 2) }}
                                            <small class="text-muted">({{ $pb['plot_percent_total'] ?? 0 }}%)</small>
                                        </td>
                                        <td class="text-end">
                                            ₹{{ number_format((float) ($pb['construction_commission_total'] ?? 0), 2) }}
                                            <small
                                                class="text-muted">({{ $pb['construction_percent_total'] ?? 0 }}%)</small>
                                        </td>
                                        <td
                                            class="text-end {{ (float) ($pb['cadre_sacrifice_total'] ?? 0) > 0 ? 'negative-val' : '' }}">
                                            {{ (float) ($pb['cadre_sacrifice_total'] ?? 0) > 0 ? '-₹' . number_format((float) $pb['cadre_sacrifice_total'], 2) : '₹0.00' }}
                                        </td>
                                        <td class="text-end fw-bold {{ $pbNet < 0 ? 'negative-val' : '' }}">
                                            {{ $pbNet < 0 ? '-₹' . number_format(abs($pbNet), 2) : '₹' . number_format($pbNet, 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-2">
                                            No commissionable passbooks in selected period.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="summary-keep-together">
                        <div class="section-heading">Commission Summary &amp; Settlement</div>

                        @php
                            $netPayable = (float) ($cs['grand_total_net_payable'] ?? 0);
                            $netGross = (float) ($cs['grand_total_net_commission'] ?? 0);
                            $tdsAmt = (float) ($cs['total_tds_amount'] ?? 0);
                            $advTaken = (float) ($cs['total_advance_taken'] ?? 0);
                            $advRepaid = (float) ($cs['advance_repaid'] ?? 0);
                            $advRemaining = (float) ($cs['remaining_advance'] ?? 0);
                            $paidComm = (float) ($cs['commission_already_paid'] ?? 0);
                            $finalBal = (float) ($cs['final_net_balance'] ?? 0);
                        @endphp

                        <div class="row g-2">
                            <div class="col-6">
                                <table class="table table-bordered table-sm mb-0">
                                    <tbody>
                                        <tr>
                                            <td>Grand Total Collection</td>
                                            <td class="text-end fw-semibold">
                                                ₹{{ number_format((float) ($cs['grand_total_collection'] ?? 0), 2) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Grand Total Plot Commission</td>
                                            <td class="text-end">
                                                ₹{{ number_format((float) ($cs['grand_total_plot_commission'] ?? 0), 2) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Grand Total Construction Commission</td>
                                            <td class="text-end">
                                                ₹{{ number_format((float) ($cs['grand_total_construction_commission'] ?? 0), 2) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Grand Total Cadre Sacrifice</td>
                                            <td
                                                class="text-end {{ (float) ($cs['grand_total_cadre_sacrifice'] ?? 0) > 0 ? 'negative-val' : '' }}">
                                                -₹{{ number_format((float) ($cs['grand_total_cadre_sacrifice'] ?? 0), 2) }}
                                            </td>
                                        </tr>
                                        <tr class="table-light">
                                            <td class="fw-bold">Grand Total Net Payable Commission</td>
                                            <td class="text-end fw-bold">₹{{ number_format($netPayable, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td>Net Commission (Reverse Gross-up)</td>
                                            <td class="text-end fw-semibold">₹{{ number_format($netGross, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td>TDS ({{ $cs['tds_percent'] ?? 0 }}%)</td>
                                            <td class="text-end">₹{{ number_format($tdsAmt, 2) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="col-6">
                                <table class="table table-bordered table-sm mb-0">
                                    <tbody>
                                        <tr>
                                            <td>Total Advance Taken</td>
                                            <td class="text-end">₹{{ number_format($advTaken, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td>Advance Repaid</td>
                                            <td class="text-end">₹{{ number_format($advRepaid, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td>Remaining Advance</td>
                                            <td class="text-end {{ $advRemaining > 0 ? 'negative-val' : '' }}">
                                                {{ $advRemaining < 0 ? '-₹' . number_format(abs($advRemaining), 2) : '₹' . number_format($advRemaining, 2) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Commission Already Paid</td>
                                            <td class="text-end">₹{{ number_format($paidComm, 2) }}</td>
                                        </tr>
                                        <tr class="table-light">
                                            <td class="fw-bold">Final Net Balance</td>
                                            <td class="text-end fw-bold {{ $finalBal < 0 ? 'negative-val' : '' }}">
                                                {{ $finalBal < 0 ? '-₹' . number_format(abs($finalBal), 2) : '₹' . number_format($finalBal, 2) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="sv-box">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-uppercase" style="font-size: 11px;">
                                Site Visit Summary (Excluded from Commission &amp; TDS)
                            </span>
                            <span class="small fw-semibold">
                                Eligible Visits: {{ $sv['total_eligible_site_visits'] ?? 0 }}
                            </span>
                        </div>

                        @if (!empty($svItems))
                            <table class="table table-bordered table-sm bg-white mb-2">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 34px;">#</th>
                                        <th>Passbook No</th>
                                        <th>Customer Name</th>
                                        <th class="text-center">Milestone Date</th>
                                        <th class="text-end">Site Visit Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($svItems as $sIdx => $svItem)
                                        <tr>
                                            <td class="text-center">{{ $sIdx + 1 }}</td>
                                            <td>PB #{{ $svItem['passbook_no'] }}</td>
                                            <td>{{ $svItem['customer_name'] }}</td>
                                            <td class="text-center">{{ $svItem['milestone_date'] }}</td>
                                            <td class="text-end">
                                                ₹{{ number_format((float) ($svItem['site_visit_amount'] ?? 0), 2) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif

                        @php
                            $svTotal = (float) ($sv['total_site_visit_amount'] ?? 0);
                            $svPaid = (float) ($sv['already_paid'] ?? 0);
                            $svRem = (float) ($sv['remaining_site_visit_balance'] ?? 0);
                        @endphp

                        <div class="row g-2 small fw-semibold">
                            <div class="col-4">Total SV Amount: ₹{{ number_format($svTotal, 2) }}</div>
                            <div class="col-4 text-center">SV Already Paid: ₹{{ number_format($svPaid, 2) }}</div>
                            <div class="col-4 text-end {{ $svRem < 0 ? 'negative-val' : '' }}">
                                SV Balance:
                                {{ $svRem < 0 ? '-₹' . number_format(abs($svRem), 2) : '₹' . number_format($svRem, 2) }}
                            </div>
                        </div>
                    </div>
                @endif

                {{-- ========================================================= --}}
                {{-- STATEMENT SUMMARY (3x3) — HEADING + TABLE KEPT TOGETHER   --}}
                {{-- ========================================================= --}}
                @if (!empty($ss))
                    @php
                        $ssTdsPct = number_format((float) ($ss['tds_percent'] ?? 0), 2);
                    @endphp
                    <div class="summary-keep-together">
                        <div class="section-heading">Statement Summary (TDS @ {{ $ssTdsPct }}%)</div>
                        <table class="table table-bordered table-sm stmt-print-table">
                            <thead>
                                <tr>
                                    <th>Generated Commission</th>
                                    <th>Paid Commission &amp; TDS Paid</th>
                                    <th>Eligibility &amp; Remaining Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <div class="stmt-row-flex">
                                            <span>Total Generated Commission</span>
                                            <strong
                                                class="{{ (float) $ss['total_generated_commission'] < 0 ? 'negative-val' : '' }}">
                                                {{ $fmtInr($ss['total_generated_commission']) }}
                                            </strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="stmt-row-flex">
                                            <span>Paid Commission</span>
                                            <strong
                                                class="{{ (float) $ss['paid_commission'] < 0 ? 'negative-val' : '' }}">
                                                {{ $fmtInr($ss['paid_commission']) }}
                                            </strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="stmt-row-flex">
                                            <span>Eligibility Commission</span>
                                            <strong
                                                class="{{ (float) $ss['eligibility_commission'] < 0 ? 'negative-val' : '' }}">
                                                {{ $fmtInr($ss['eligibility_commission']) }}
                                            </strong>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="stmt-row-flex">
                                            <span>TDS on Total Generated Comm. ({{ $ssTdsPct }}%)</span>
                                            <strong
                                                class="{{ (float) $ss['tds_on_generated'] < 0 ? 'negative-val' : '' }}">
                                                {{ $fmtInr($ss['tds_on_generated']) }}
                                            </strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="stmt-row-flex">
                                            <span>Paid Comm. (Without TDS Deduction)</span>
                                            <strong
                                                class="{{ (float) $ss['paid_comm_without_tds'] < 0 ? 'negative-val' : '' }}">
                                                {{ $fmtInr($ss['paid_comm_without_tds']) }}
                                            </strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="stmt-row-flex">
                                            <span>TDS on Remaining Balance ({{ $ssTdsPct }}%)</span>
                                            <strong
                                                class="{{ (float) $ss['tds_on_remaining'] < 0 ? 'negative-val' : '' }}">
                                                {{ $fmtInr($ss['tds_on_remaining']) }}
                                            </strong>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="table-light">
                                        <div class="stmt-row-flex">
                                            <strong>After TDS Total Commission</strong>
                                            <strong
                                                class="{{ (float) $ss['after_tds_total_commission'] < 0 ? 'negative-val' : '' }}">
                                                {{ $fmtInr($ss['after_tds_total_commission']) }}
                                            </strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="stmt-row-flex">
                                            <span>Total TDS Gen (On Paid Amt.)</span>
                                            <strong
                                                class="{{ (float) $ss['total_tds_gen_on_paid'] < 0 ? 'negative-val' : '' }}">
                                                {{ $fmtInr($ss['total_tds_gen_on_paid']) }}
                                            </strong>
                                        </div>
                                        <hr class="stmt-hr">
                                        <div class="stmt-tds-split">
                                            <span>
                                                T.D.S Paid:
                                                <strong
                                                    class="{{ (float) $ss['tds_paid'] < 0 ? 'negative-val' : '' }}">
                                                    {{ $fmtInr($ss['tds_paid']) }}
                                                </strong>
                                            </span>
                                            <span>
                                                Unpaid:
                                                <strong
                                                    class="{{ (float) $ss['tds_unpaid'] < 0 ? 'negative-val' : '' }}">
                                                    {{ $fmtInr($ss['tds_unpaid']) }}
                                                </strong>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="table-light">
                                        <div class="stmt-row-flex">
                                            <strong>Net Eligibility Commission</strong>
                                            <strong
                                                class="{{ (float) $ss['net_eligibility_commission'] < 0 ? 'negative-val' : '' }}">
                                                {{ $fmtInr($ss['net_eligibility_commission']) }}
                                            </strong>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="sheet-page text-center py-5 text-muted">
            No commission sheet data found for the selected criteria.
        </div>
    @endforelse

    <script>
        window.addEventListener('load', function() {
            setTimeout(function() {
                if (document.querySelectorAll('.sheet-page').length > 0 && !document.querySelector(
                        '.sheet-page.text-center')) {
                    window.print();
                }
            }, 300);
        });
    </script>
</body>

</html>
