<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reportTitle }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #eef2f7;
            margin: 0;
            padding: 0;
            color: #0b192c;
        }

        .toolbar {
            max-width: 960px;
            margin: 12px auto;
            background: #fff;
            padding: 10px 16px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .sheet-wrap {
            max-width: 960px;
            margin: 0 auto 24px;
            background: #fff;
            padding: 16px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(15, 42, 82, 0.08);
        }

        .print-block {
            position: relative;
            background: #fff;
            padding: 8px 4px;
        }

        /* Company Watermark per Block */
        .print-block::before {
            content: "";
            position: fixed;
            top: 50%;
            left: 50%;
            width: 360px;
            height: 360px;
            background: var(--wm-url) no-repeat center;
            background-size: contain;
            opacity: 0.09;
            transform: translate(-50%, -50%);
            pointer-events: none;
            z-index: 0;
        }

        .block-inner {
            position: relative;
            z-index: 1;
        }

        .report-banner {
            background: rgba(15, 42, 82, 0.92);
            color: #fff;
            padding: 6px 12px;
            border-radius: 5px;
            font-size: 12.5px;
            font-weight: 700;
            letter-spacing: 0.4px;
            margin: 6px 0 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .sec-title {
            font-size: 12px;
            font-weight: 800;
            color: #0f2a52;
            background: rgba(238, 244, 255, 0.75);
            border-left: 4px solid #0f2a52;
            padding: 4px 8px;
            margin: 10px 0 6px;
            text-transform: uppercase;
        }

        table.hist-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
            margin-bottom: 10px;
            border: 1.2px solid #0f2a52;
        }

        table.hist-table th {
            background: rgba(240, 245, 255, 0.75);
            color: #0f2a52;
            border: 1px solid #9db4d4;
            padding: 5px 6px;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10.5px;
        }

        table.hist-table td {
            border: 1px solid #9db4d4;
            padding: 4.5px 6px;
            vertical-align: middle;
            background: transparent;
        }

        table.hist-table tfoot th {
            background: rgba(236, 253, 245, 0.8);
            color: #065f46;
            font-size: 12px;
        }

        .page-break-before {
            page-break-before: always;
            break-before: page;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm 8mm 18mm 8mm;

                @bottom-left {
                    content: "Approved By: {{ addslashes($approvedByLabel ?? '-') }}";
                    font-size: 9px;
                    font-weight: 700;
                    color: #0f2a52;
                    border-top: 1px solid #9db4d4;
                    padding-top: 4px;
                    vertical-align: top;
                }

                @bottom-center {
                    content: "Page " counter(page) " of " counter(pages);
                    font-size: 9.5px;
                    font-weight: 800;
                    color: #0f2a52;
                    border-top: 1px solid #9db4d4;
                    padding-top: 4px;
                    vertical-align: top;
                }

                @bottom-right {
                    content: "Authorized Signatory: {{ addslashes($authSignatoryLabel ?? '-') }}";
                    font-size: 9px;
                    font-weight: 700;
                    color: #0f2a52;
                    border-top: 1px solid #9db4d4;
                    padding-top: 4px;
                    vertical-align: top;
                }
            }

            html,
            body {
                background: #fff !important;
                margin: 0;
                padding: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print {
                display: none !important;
            }

            .sheet-wrap {
                max-width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
                border-radius: 0;
            }

            .print-block {
                padding: 0;
            }

            tr {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            thead {
                display: table-header-group;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar no-print">
        <div class="fw-bold text-primary">
            <i class="fas fa-print me-2"></i>{{ $reportTitle }}
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-dark btn-sm fw-bold px-4">
                <i class="fas fa-print me-1"></i> Print
            </button>
            <button onclick="window.close()" class="btn btn-outline-danger btn-sm fw-bold px-3">
                Close
            </button>
        </div>
    </div>

    <div class="sheet-wrap">
        @if (empty($blocks))
            <div class="alert alert-info text-center mb-0">No records found to print.</div>
        @else
            @foreach ($blocks as $bIdx => $block)
                @php
                    $comp = $block['company'];
                    $br = $block['branch'];
                    $logoRel = $comp && !empty($comp->company_logo) ? $comp->company_logo : 'image/harihomes1-logo.png';
                    $wmUrl = asset($logoRel);
                @endphp

                <div class="print-block {{ $bIdx > 0 ? 'page-break-before' : '' }}"
                    style="--wm-url: url('{{ $wmUrl }}');">
                    <div class="block-inner">
                        <x-print-header :company="$comp" :branch="$br" />

                        <div class="report-banner">
                            @if ($block['mode'] === 'ledger')
                                <span>{{ $block['banner_left'] ?? '' }}</span>
                                <span style="text-align: right;">{{ $block['banner_right'] ?? '' }}</span>
                            @else
                                <span>{{ $block['subtitle'] ?? '' }}</span>
                                @if ($fromDate || $toDate)
                                    <span style="font-size: 11px; font-weight: 600;">
                                        Period: {{ $fromDate ? date('d-M-Y', strtotime($fromDate)) : 'Start' }} to
                                        {{ $toDate ? date('d-M-Y', strtotime($toDate)) : date('d-M-Y') }}
                                    </span>
                                @endif
                            @endif
                        </div>

                        @if ($block['mode'] === 'ledger' && ($fromDate || $toDate))
                            <div
                                style="text-align: right; font-size: 10.5px; font-weight: 700; color: #0f2a52; margin: -6px 0 8px;">
                                Period: {{ $fromDate ? date('d-M-Y', strtotime($fromDate)) : 'Start' }} to
                                {{ $toDate ? date('d-M-Y', strtotime($toDate)) : date('d-M-Y') }}
                            </div>
                        @endif

                        @if ($block['mode'] === 'person')
                            @foreach ($block['sections'] as $sec)
                                @php
                                    $isSal = $sec['type'] === 'salary';
                                    $isComm = $sec['type'] === 'commission';
                                    $hasCut = $isSal || $isComm;
                                    $secSum = 0;
                                @endphp
                                <div class="sec-title">{{ $sec['title'] }} ({{ count($sec['vouchers']) }})</div>
                                <table class="hist-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 45px; text-align: center;">Sl</th>
                                            <th style="width: 85px;">DV No</th>
                                            <th>Head of Account</th>
                                            <th>Ledger</th>
                                            <th style="width: 90px;">Date</th>
                                            @if ($hasCut)
                                                <th style="text-align: right;">
                                                    {{ $isSal ? 'Actual Salary' : 'Actual Comm.' }}</th>
                                                <th style="text-align: right;">Cut</th>
                                            @endif
                                            <th style="text-align: right;">Amount Paid</th>
                                            <th>Prepared By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($sec['vouchers'] as $idx => $v)
                                            @php
                                                $isExcl = in_array($v['status'], ['cancelled', 'rejected'], true);
                                                if (!$isExcl) {
                                                    $secSum += $v['amount_paid'];
                                                }
                                            @endphp
                                            <tr
                                                style="{{ $isExcl ? 'opacity: 0.5; text-decoration: line-through;' : '' }}">
                                                <td style="text-align: center;">{{ $idx + 1 }}</td>
                                                <td class="fw-bold">{{ $v['dv_no'] }}</td>
                                                <td>{{ $v['head_of_account'] }}</td>
                                                <td>{{ $v['ledger_name'] ?? '-' }}</td>
                                                <td class="text-nowrap">{{ $v['voucher_date'] }}</td>
                                                @if ($hasCut)
                                                    <td style="text-align: right;">
                                                        ₹{{ number_format($v['actual_amount'], 2) }}</td>
                                                    <td style="text-align: right; color: #b91c1c;">
                                                        ₹{{ number_format($v['cut_amount'], 2) }}</td>
                                                @endif
                                                <td style="text-align: right; font-weight: 700;">
                                                    ₹{{ number_format($v['amount_paid'], 2) }}</td>
                                                <td style="font-size: 10.5px;">{{ $v['prepared_by'] ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="{{ $hasCut ? 7 : 5 }}" style="text-align: right;">Section
                                                Total:</th>
                                            <th style="text-align: right;">₹{{ number_format($secSum, 2) }}</th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            @endforeach
                        @else
                            @php
                                $allVouchers = $block['vouchers'];
                                $grandSum = 0;
                                foreach ($allVouchers as $vItem) {
                                    if (!in_array($vItem['status'], ['cancelled', 'rejected'], true)) {
                                        $grandSum += $vItem['amount'];
                                    }
                                }

                                // Page 1 par 16 rows (Company Header ki wajah se), Page 2+ par 22 rows
                                $pageChunks = [];
                                $firstPageLimit = 17;
                                $nextPageLimit = 22;

                                if (count($allVouchers) <= $firstPageLimit) {
                                    $pageChunks[] = $allVouchers;
                                } else {
                                    $pageChunks[] = array_slice($allVouchers, 0, $firstPageLimit);
                                    $remaining = array_slice($allVouchers, $firstPageLimit);
                                    foreach (array_chunk($remaining, $nextPageLimit) as $ch) {
                                        $pageChunks[] = $ch;
                                    }
                                }

                                $slNo = 1;
                                $totalChunks = count($pageChunks);
                            @endphp

                            @foreach ($pageChunks as $chunkIdx => $chunkVouchers)
                                @php
                                    $pageSum = 0;
                                    $isLastChunk = $chunkIdx === $totalChunks - 1;
                                @endphp

                                <table class="hist-table {{ $chunkIdx > 0 ? 'page-break-before' : '' }}">
                                    <thead>
                                        <tr>
                                            <th rowspan="2" style="width: 45px; text-align: center;">Sl</th>
                                            <th rowspan="2" style="width: 105px;">DV No / Date</th>
                                            <th rowspan="2">Paid To</th>
                                            <th colspan="2" style="text-align: center;">Payment Mode</th>
                                            <th rowspan="2" style="text-align: right; width: 115px;">Amount</th>
                                            <th rowspan="2">Prepared By</th>
                                        </tr>
                                        <tr>
                                            <th style="width: 55px; text-align: center;">Bank</th>
                                            <th style="width: 55px; text-align: center;">Cash</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($chunkVouchers as $v)
                                            @php
                                                $isExcl = in_array($v['status'], ['cancelled', 'rejected'], true);
                                                if (!$isExcl) {
                                                    $pageSum += $v['amount'];
                                                }
                                                $isCash = strtoupper($v['payment_mode']) === 'CASH';
                                            @endphp
                                            <tr
                                                style="{{ $isExcl ? 'opacity: 0.5; text-decoration: line-through;' : '' }}">
                                                <td style="text-align: center;">{{ $slNo++ }}</td>
                                                <td>
                                                    <strong>{{ $v['dv_no'] }}</strong><br>
                                                    <small style="color: #475569;">{{ $v['voucher_date'] }}</small>
                                                </td>
                                                <td>{{ $v['paid_to_display'] }}</td>
                                                <td style="text-align: center; font-weight: 700; color: #0f2a52;">
                                                    {{ !$isCash ? '✓' : '-' }}</td>
                                                <td style="text-align: center; font-weight: 700; color: #065f46;">
                                                    {{ $isCash ? '✓' : '-' }}</td>
                                                <td style="text-align: right; font-weight: 700;">
                                                    ₹{{ number_format($v['amount'], 2) }}</td>
                                                <td style="font-size: 10.5px;">{{ $v['prepared_by'] ?? '-' }}</td>
                                            </tr>
                                        @endforeach

                                        {{-- Har Page ke End par Us Page ka Total --}}
                                        <tr style="background: rgba(238, 244, 255, 0.85);">
                                            <th colspan="5"
                                                style="text-align: right; color: #0f2a52; font-size: 11.5px;">
                                                Page Total:
                                            </th>
                                            <th style="text-align: right; color: #0f2a52; font-size: 12px;">
                                                ₹{{ number_format($pageSum, 2) }}
                                            </th>
                                            <th></th>
                                        </tr>

                                        {{-- Sirf Last Page par Page Total ke Just Neeche Grand Total --}}
                                        @if ($isLastChunk)
                                            <tr style="background: rgba(236, 253, 245, 0.9);">
                                                <th colspan="5"
                                                    style="text-align: right; color: #065f46; font-size: 12px;">
                                                    Grand Total (Active Vouchers):
                                                </th>
                                                <th style="text-align: right; color: #065f46; font-size: 12.5px;">
                                                    ₹{{ number_format($grandSum, 2) }}
                                                </th>
                                                <th></th>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            @endforeach
                        @endif

                    </div>
                </div>
            @endforeach
        @endif
    </div>
</body>

</html>
