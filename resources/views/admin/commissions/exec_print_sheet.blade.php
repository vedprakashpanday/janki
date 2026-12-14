<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Founder Member Commission Sheet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    @php
        $meta = $report['meta'] ?? [];
        $sheets = $report['sheets'] ?? [];
        $primaryMember = $meta['primary_member'] ?? [];
    @endphp
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm;
        }

        body {
            background: #f1f5f9;
            color: #0f172a;
            font-size: 12px;
        }

        .print-toolbar {
            max-width: 1020px;
            margin: 12px auto 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            font-size: 13px;
        }

        .sheet-page {
            position: relative;
            max-width: 1020px;
            margin: 10px auto 20px;
            background: #ffffff;
            padding: 16px 20px;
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
            width: 360px;
            max-width: 58%;
            opacity: 0.09;
            pointer-events: none;
            z-index: 9999;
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
            font-size: 15.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 4px 0 8px;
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
            padding: 6px 12px;
            margin-bottom: 10px;
            font-size: 12px;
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
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-left: 4px solid #1e3a8a;
            padding-left: 8px;
            margin: 10px 0 6px;
        }

        .summary-keep-together {
            page-break-inside: avoid;
            break-inside: avoid;
            margin-top: 10px;
        }

        .exec-print-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
            margin-bottom: 10px;
        }

        .exec-print-table th,
        .exec-print-table td {
            padding: 5px 7px !important;
            vertical-align: middle;
            border: 1px solid #94a3b8 !important;
        }

        .exec-print-table thead th {
            background: #f1f5f9 !important;
            color: #0f172a;
            font-weight: 700;
            text-align: center;
        }

        .exec-print-table tfoot td {
            background: #f8fafc !important;
            font-weight: 700;
            border-top: 1.5px solid #0f172a !important;
            font-size: 12px;
        }

        .negative-val {
            color: #dc2626 !important;
            font-weight: 700;
        }

        .stmt-print-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
            margin-top: 5px;
            margin-bottom: 0;
        }

        .stmt-print-table thead th {
            background: #0f172a !important;
            color: #ffffff !important;
            font-weight: 700;
            text-align: center;
            padding: 5px 8px !important;
            border: 1px solid #334155 !important;
        }

        .stmt-print-table td {
            width: 33.33%;
            padding: 5px 8px !important;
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
            margin: 4px 0;
            border: 0;
            border-top: 1px dashed #64748b;
        }

        .stmt-tds-split {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 6px;
            font-size: 10.8px;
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
            <strong>Founder Member Commission Sheet Print Preview</strong>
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
            $totals = $sheet['totals'] ?? [];
            $ss = $sheet['statement_summary'] ?? null;
            $logoUrl = $companyInfo['company_logo'] ?? null;

            $fmtInr = function ($val) {
                $num = (float) ($val ?? 0);
                return ($num < 0 ? '-₹' : '₹') . number_format(abs($num), 2);
            };
        @endphp

        <div class="sheet-page">
            @if (!empty($logoUrl))
                <div class="company-watermark">
                    <img src="{{ $logoUrl }}" alt="Company Watermark">
                </div>
            @endif

            <div class="sheet-content">
                <x-print-header :company="$companyModel" :branch="null" />

                <div class="sheet-main-heading">Founder Member Commission Sheet</div>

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

                <div class="section-heading">Passbook-Wise Commission Statement</div>

                <table class="table table-bordered table-sm exec-print-table">
                    <thead>
                        <tr>
                            <th style="width: 44px;">Sl No</th>
                            <th>PB No</th>
                            <th>Date of Booking</th>
                            <th>Rate</th>
                            <th>Status of Booking</th>
                            <th class="text-end">Total Collection</th>
                            <th class="text-end">Deposit</th>
                            <th class="text-end">Total Commission</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $computedGrandDeposit = 0.0; @endphp
                        @forelse($passbooks as $idx => $pb)
                            @php
                                $isCanc = !empty($pb['is_cancelled']);
                                $rowDeposit = $isCanc
                                    ? 0.0
                                    : (isset($pb['deposit_amount'])
                                        ? (float) $pb['deposit_amount']
                                        : (float) ($pb['total_collection'] ?? 0));

                                if (!$isCanc) {
                                    $computedGrandDeposit += $rowDeposit;
                                }
                            @endphp
                            <tr class="{{ $isCanc ? 'table-danger' : '' }}">
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td class="fw-semibold">{{ $pb['pb_no'] ?? '-' }}</td>
                                <td class="text-center">{{ $pb['date_of_booking'] ?? '-' }}</td>
                                <td class="text-center">{{ number_format((float) ($pb['rate_percent'] ?? 0), 2) }}%
                                </td>
                                <td class="text-center {{ $isCanc ? 'negative-val' : '' }}">
                                    {{ $pb['status_of_booking'] ?? 'ACTIVE' }}
                                </td>
                                <td class="text-end {{ $isCanc ? 'negative-val' : '' }}">
                                    {{ $fmtInr($pb['total_collection'] ?? 0) }}
                                </td>
                                <td class="text-end {{ $isCanc ? 'negative-val' : '' }}">
                                    {{ $fmtInr($rowDeposit) }}
                                </td>
                                <td class="text-end fw-bold {{ $isCanc ? 'negative-val' : '' }}">
                                    {{ $fmtInr($pb['total_commission'] ?? 0) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-3">
                                    No passbook/booking records found for the selected period.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (!empty($passbooks))
                        @php
                            $finalGrandDeposit = isset($totals['grand_total_deposit'])
                                ? (float) $totals['grand_total_deposit']
                                : $computedGrandDeposit;
                        @endphp
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-end text-uppercase">Grand Total</td>
                                <td class="text-end">{{ $fmtInr($totals['grand_total_collection'] ?? 0) }}</td>
                                <td class="text-end">{{ $fmtInr($finalGrandDeposit) }}</td>
                                <td class="text-end">{{ $fmtInr($totals['grand_total_commission'] ?? 0) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>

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
            No Founder Member commission sheet data found for the selected criteria.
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
