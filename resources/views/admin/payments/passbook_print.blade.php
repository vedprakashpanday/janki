@php
    $cssPrintedBy = addcslashes(
        'Printed By: ' .
            ($printedByLabel ?? 'System') .
            '  |  ' .
            ($filterMeta['printed_at'] ?? now()->format('d/m/Y, h:i A')),
        "\"\\",
    );

    $colMeta = [
        'sl_no'            => ['label' => 'Sl No',            'w' => 2.4],
        'passbook_no'      => ['label' => 'PB No',            'w' => 4.0],
        'customer_name'    => ['label' => 'Customer Name',    'w' => 8.4],
        'date_of_booking'  => ['label' => 'Date of Booking',  'w' => 5.0],
        'plot_no'          => ['label' => 'Plot No',          'w' => 4.2],
        'extent'           => ['label' => 'Extent',           'w' => 3.8],
        'booking_status'   => ['label' => 'Booking Status',   'w' => 4.8],
        'allotment_status' => ['label' => 'Allotment',        'w' => 4.4],
        'agreement_status' => ['label' => 'Agreement',        'w' => 4.4],
        'registry_status'  => ['label' => 'Registry',         'w' => 4.4],
        'total_unit_cost'  => ['label' => 'Total Unit Cost',  'w' => 6.2],
        'deposit_amount'   => ['label' => 'Deposit Amount',   'w' => 6.2],
        'remaining_amount' => ['label' => 'Remaining Amount', 'w' => 6.2],
        'total_discount'   => ['label' => 'Total Discount',   'w' => 5.4],
        'payment_term'     => ['label' => 'Payment Term',     'w' => 4.8],
        'phase'            => ['label' => 'Phase',            'w' => 5.8],
        'property_type'    => ['label' => 'Property Type',    'w' => 4.8],
        'md_name'          => ['label' => 'MD',               'w' => 7.4],
        'associate_member' => ['label' => 'Associate Member', 'w' => 7.4],
    ];

    $activeCols = !empty($visibleCols) && is_array($visibleCols)
        ? array_values(array_filter($visibleCols, fn($k) => isset($colMeta[$k])))
        : array_keys($colMeta);

    if (empty($activeCols)) {
        $activeCols = array_keys($colMeta);
    }

    $totalBaseWidth = 0;
    foreach ($activeCols as $ck) {
        $totalBaseWidth += $colMeta[$ck]['w'];
    }
    $colWidths = [];
    foreach ($activeCols as $ck) {
        $colWidths[$ck] = $totalBaseWidth > 0 ? round(($colMeta[$ck]['w'] / $totalBaseWidth) * 100, 2) : round(100 / count($activeCols), 2);
    }

    $colCount      = count($activeCols);
    $dynBodyFont   = $colCount <= 10 ? '8.6px' : ($colCount <= 14 ? '7.7px' : '6.9px');
    $dynHeadFont   = $colCount <= 10 ? '8.4px' : ($colCount <= 14 ? '7.5px' : '6.8px');
    $dynFootFont   = $colCount <= 10 ? '8.8px' : ($colCount <= 14 ? '8.0px' : '7.2px');

    $amountColKeys = ['total_unit_cost', 'deposit_amount', 'remaining_amount', 'total_discount'];
    $firstAmtIdx   = null;
    foreach ($activeCols as $idx => $ck) {
        if (in_array($ck, $amountColKeys, true)) {
            $firstAmtIdx = $idx;
            break;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Customer Passbook Ledger - Print</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        @page {
            size: A4 landscape;
            margin: 7mm 6mm 14mm 6mm;

            @bottom-left {
                content: "{{ $cssPrintedBy }}";
                font-family: 'Segoe UI', Arial, sans-serif;
                font-size: 8pt;
                font-weight: 700;
                color: #1e293b;
                border-top: 1px solid #94a3b8;
                padding-top: 3px;
                vertical-align: top;
            }

            @bottom-right {
                content: "Page " counter(page) " of " counter(pages);
                font-family: 'Segoe UI', Arial, sans-serif;
                font-size: 8pt;
                font-weight: 700;
                color: #1e293b;
                border-top: 1px solid #94a3b8;
                padding-top: 3px;
                vertical-align: top;
                white-space: nowrap;
            }
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #0f172a;
            font-family: 'Segoe UI', Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .bg-danger {
            background-color: #dc3545 !important;
            color: #ffffff !important;
        }

        .text-white {
            color: #ffffff !important;
        }

        .text-danger {
            color: #dc3545 !important;
        }

        .p-1 {
            padding: 2px 6px !important;
        }

        .rounded {
            border-radius: 4px !important;
        }

        /* Screen Action Toolbar (Print me hide hoga) */
        .print-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            background: #1A365D;
            color: #ffffff;
            padding: 8px 14px;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        .print-toolbar .pt-title {
            font-size: 13px;
            font-weight: 700;
        }

        .print-toolbar .pt-actions {
            display: flex;
            gap: 8px;
        }

        .pt-btn {
            border: none;
            border-radius: 5px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .pt-btn-primary {
            background: #22c55e;
            color: #ffffff;
        }

        .pt-btn-close {
            background: #e2e8f0;
            color: #0f172a;
        }

        /* Centered Soft Company Watermark — STRICTLY BEHIND CONTENT (z-index: 0) */
        .page-watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            pointer-events: none;
            z-index: 0;
            text-align: center;
        }

        .page-watermark img {
            width: 340px;
            max-width: 45vw;
            max-height: 45vh;
            height: auto;
            opacity: 0.08;
            object-fit: contain;
        }

        .landscape-mode {
            width: 100%;
            position: relative;
            z-index: 2;
        }

        /* Crisp Compact PrintHeader for Landscape */
        .landscape-mode .header-wrap {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: flex-start !important;
            padding-bottom: 6px !important;
            margin-bottom: 8px !important;
            border-bottom: 2px solid #1A365D !important;
            width: 100% !important;
        }

        .landscape-mode .header-logo {
            width: 20% !important;
            flex: 0 0 20% !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
        }

        .landscape-mode .header-text {
            width: 80% !important;
            flex: 0 0 80% !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
        }

        .landscape-mode .logo-image {
            display: block !important;
            width: auto !important;
            max-width: 150px !important;
            max-height: 60px !important;
            object-fit: contain !important;
        }

        .landscape-mode .company-title {
            font-size: 22px !important;
            padding: 0 !important;
            margin-bottom: 3px !important;
        }

        .landscape-mode .cin-text {
            font-size: 9.5px !important;
            margin-bottom: 3px !important;
        }

        .landscape-mode .small-text {
            font-size: 10px !important;
            line-height: 1.3 !important;
        }

        /* Report Title & Active Filter Strip */
        .report-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(241, 245, 249, 0.85);
            border: 1px solid #cbd5e1;
            border-left: 4px solid #1A365D;
            border-radius: 4px;
            padding: 5px 10px;
            margin-bottom: 8px;
        }

        .report-title {
            font-size: 12.5px;
            font-weight: 800;
            color: #1A365D;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .report-filters {
            font-size: 9.2px;
            color: #334155;
            font-weight: 600;
        }

        .report-filters span {
            margin-left: 10px;
        }

        /* Summary Strip (Admin, CEO & Director Only) */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 6px;
            margin-bottom: 8px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .sum-card {
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 5px 8px;
            background: rgba(248, 250, 252, 0.88);
        }

        .sum-card.c-primary {
            border-left: 3.5px solid #2563eb;
        }

        .sum-card.c-dark {
            border-left: 3.5px solid #0f172a;
        }

        .sum-card.c-success {
            border-left: 3.5px solid #16a34a;
        }

        .sum-card.c-danger {
            border-left: 3.5px solid #dc2626;
        }

        .sum-card.c-info {
            border-left: 3.5px solid #0284c7;
        }

        .sum-lbl {
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }

        .sum-val {
            font-size: 12px;
            font-weight: 800;
            color: #0f172a;
        }

        .c-primary .sum-val {
            color: #1d4ed8;
        }

        .c-success .sum-val {
            color: #15803d;
        }

        .c-danger .sum-val {
            color: #b91c1c;
        }

        .c-info .sum-val {
            color: #0369a1;
        }

        .ledger-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: {{ $dynBodyFont }};
            background: transparent;
        }

        .ledger-table thead {
            display: table-header-group;
        }

        .ledger-table tfoot {
            display: table-row-group;
        }

        .ledger-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .ledger-table thead th {
            background: #1A365D;
            color: #ffffff;
            font-size: {{ $dynHeadFont }};
            font-weight: 700;
            padding: 4px 2px;
            border: 1px solid #334155;
            text-align: center;
            vertical-align: middle;
            line-height: 1.15;
            word-wrap: break-word;
        }

        .ledger-table tbody td {
            border: 1px solid #cbd5e1;
            padding: 3px 2px;
            vertical-align: middle;
            line-height: 1.18;
            word-wrap: break-word;
            overflow-wrap: break-word;
            color: #0f172a;
            background: transparent;
        }

        .ledger-table tbody tr:nth-child(even) td {
            background: rgba(248, 250, 252, 0.72);
        }

        .ledger-table tfoot td {
            background: rgba(226, 232, 240, 0.9);
            border: 1.2px solid #475569;
            padding: 4px 2px;
            font-size: {{ $dynFootFont }};
            font-weight: 800;
            color: #0f172a;
        }

        .tc {
            text-align: center;
        }

        .tr {
            text-align: right;
        }

        .tl {
            text-align: left;
        }

        .fw-bold {
            font-weight: 700;
        }

        .c-pb {
            color: #1d4ed8;
            font-weight: 800;
        }

        .c-green {
            color: #15803d;
            font-weight: 700;
        }

        .c-red {
            color: #b91c1c;
            font-weight: 700;
        }

        .c-cyan {
            color: #0369a1;
            font-weight: 700;
        }

        .c-muted {
            color: #64748b;
            font-weight: 700;
        }

        .comp-tag {
            display: inline-block;
            font-size: 5.8px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #475569;
            padding: 0 2px;
            border-radius: 2px;
            margin-top: 1px;
        }

        .badge-done {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            font-size: 6px;
            font-weight: 700;
            padding: 1px 3.5px;
            border-radius: 10px;
            white-space: nowrap;
        }

        .badge-pending {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
            font-size: 6px;
            font-weight: 700;
            padding: 1px 3.5px;
            border-radius: 10px;
            white-space: nowrap;
        }

        .badge-not-done {
            display: inline-block;
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            font-size: 6px;
            font-weight: 700;
            padding: 1px 3.5px;
            border-radius: 10px;
            white-space: nowrap;
        }

        .screen-footer-preview {
            display: flex;
            justify-content: space-between;
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px solid #94a3b8;
            font-size: 10px;
            font-weight: 700;
            color: #1e293b;
        }

        @media screen {
            body {
                padding: 12px;
                background: #e2e8f0;
            }

            .landscape-mode {
                background: #ffffff;
                padding: 10mm;
                box-shadow: 0 6px 24px rgba(0, 0, 0, 0.15);
                max-width: 297mm;
                margin: 0 auto;
            }
        }

        @media print {

            .no-print,
            .screen-footer-preview {
                display: none !important;
            }

            body {
                padding: 0 !important;
                background: #ffffff !important;
            }

            .landscape-mode {
                max-width: 100% !important;
                padding: 0 !important;
                box-shadow: none !important;
                background: transparent !important;
            }
        }
    </style>
</head>

<body>
    {{-- Screen Action Bar --}}
    <div class="print-toolbar no-print">
        <div class="pt-title">
            <i class="fas fa-print"></i> Customer Passbook Ledger — Landscape Print Preview
        </div>
        <div class="pt-actions">
            <button type="button" class="pt-btn pt-btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Print / Save PDF
            </button>
            <button type="button" class="pt-btn pt-btn-close" onclick="window.close()">
                Close
            </button>
        </div>
    </div>

    {{-- Har page par center me repeat hone wala soft company watermark --}}
    @if ($company && !empty($company->company_logo))
        <div class="page-watermark">
            <img src="{{ asset($company->company_logo) }}" alt="Company Watermark">
        </div>
    @endif

    <div class="landscape-mode">
        {{-- 1. COMPANY PRINT HEADER --}}
        <x-print-header :company="$company" :branch="$branch" />

        {{-- 2. REPORT TITLE & FILTER INFO --}}
        <div class="report-title-bar">
            <div class="report-title">Customer Passbook Ledger Report</div>
            <div class="report-filters">
                <span><strong>Company:</strong> {{ $filterMeta['company_label'] }}</span>
                <span><strong>Passbook:</strong> {{ $filterMeta['passbook_no'] }}</span>
                <span><strong>Period:</strong> {{ $filterMeta['period_label'] }}</span>
            </div>
        </div>

        {{-- 3. TOTAL SUMMARY STRIP (ADMIN, CEO & DIRECTOR ONLY) --}}
        @if (!empty($canViewSummary) && !empty($summary))
            <div class="summary-grid">
                <div class="sum-card c-primary">
                    <div class="sum-lbl">Total Passbooks</div>
                    <div class="sum-val">{{ $summary['total_passbooks'] ?? 0 }}</div>
                </div>
                <div class="sum-card c-dark">
                    <div class="sum-lbl">Total Unit Cost</div>
                    <div class="sum-val">₹{{ $summary['total_unit_cost'] ?? '0' }}</div>
                </div>
                <div class="sum-card c-success">
                    <div class="sum-lbl">Total Deposit</div>
                    <div class="sum-val">₹{{ $summary['total_deposit'] ?? '0' }}</div>
                </div>
                <div class="sum-card c-danger">
                    <div class="sum-lbl">Total Remaining</div>
                    <div class="sum-val">₹{{ $summary['total_remaining'] ?? '0' }}</div>
                </div>
                <div class="sum-card c-info">
                    <div class="sum-lbl">Total Discount</div>
                    <div class="sum-val">₹{{ $summary['total_discount'] ?? '0' }}</div>
                </div>
            </div>
        @endif

       {{-- 4. DYNAMIC COLUMN LEDGER TABLE --}}
        <table class="ledger-table">
            <thead>
                <tr>
                    @foreach ($activeCols as $colKey)
                        <th style="width: {{ $colWidths[$colKey] }}%;">{{ $colMeta[$colKey]['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    @php
                        $bkgSt = strtolower((string) ($r['booking_status'] ?? ''));
                    @endphp
                    <tr>
                        @foreach ($activeCols as $colKey)
                            @if ($colKey === 'sl_no')
                                <td class="tc fw-bold">{{ $r['sl_no'] }}</td>
                            @elseif ($colKey === 'passbook_no')
                                <td class="tc c-pb">
                                    {{ $r['passbook_no'] }}
                                    @if (!empty($showCompTag) && !empty($r['company_code']) && $r['company_code'] !== '-')
                                        <br><span class="comp-tag">{{ $r['company_code'] }}</span>
                                    @endif
                                </td>
                            @elseif ($colKey === 'customer_name')
                                <td class="tl fw-bold">{{ $r['customer_name'] }}</td>
                            @elseif ($colKey === 'date_of_booking')
                                <td class="tc">{{ $r['date_of_booking'] }}</td>
                            @elseif ($colKey === 'plot_no')
                                <td class="tc fw-bold">{{ $r['plot_no'] }}</td>
                            @elseif ($colKey === 'extent')
                                <td class="tr">{{ $r['extent'] }}</td>
                            @elseif ($colKey === 'booking_status')
                                <td class="tc">
                                    @if ($bkgSt === 'confirmed')
                                        <span class="badge-done">Confirmed</span>
                                    @elseif ($bkgSt === 'pending')
                                        <span class="badge-pending">Pending</span>
                                    @elseif ($bkgSt === 'cancelled')
                                        <span class="badge-not-done">Cancelled</span>
                                    @else
                                        <span class="c-muted">-</span>
                                    @endif
                                </td>
                            @elseif ($colKey === 'allotment_status')
                                <td class="tc">
                                    @if ($r['allotment_status'] === 'Done')
                                        <span class="badge-done">Done</span>
                                    @elseif ($r['allotment_status'] === '-')
                                        <span class="c-muted">-</span>
                                    @else
                                        <span class="badge-not-done">Not Done</span>
                                    @endif
                                </td>
                            @elseif ($colKey === 'agreement_status')
                                <td class="tc">
                                    @if ($r['agreement_status'] === 'Done')
                                        <span class="badge-done">Done</span>
                                    @elseif ($r['agreement_status'] === '-')
                                        <span class="c-muted">-</span>
                                    @else
                                        <span class="badge-not-done">Not Done</span>
                                    @endif
                                </td>
                            @elseif ($colKey === 'registry_status')
                                <td class="tc">
                                    @if ($r['registry_status'] === 'Done')
                                        <span class="badge-done">Done</span>
                                    @elseif ($r['registry_status'] === '-')
                                        <span class="c-muted">-</span>
                                    @else
                                        <span class="badge-not-done">Not Done</span>
                                    @endif
                                </td>
                            @elseif ($colKey === 'total_unit_cost')
                                <td class="tr fw-bold">₹{{ $r['total_unit_cost'] }}</td>
                            @elseif ($colKey === 'deposit_amount')
                                <td class="tr c-green">₹{{ $r['deposit_amount'] }}</td>
                            @elseif ($colKey === 'remaining_amount')
                                <td class="tr c-red">₹{{ $r['remaining_amount'] }}</td>
                            @elseif ($colKey === 'total_discount')
                                <td class="tr c-cyan">₹{{ $r['total_discount'] }}</td>
                            @elseif ($colKey === 'payment_term')
                                <td class="tc">{{ $r['payment_term'] }}</td>
                            @elseif ($colKey === 'phase')
                                <td class="tl">{{ $r['phase'] }}</td>
                            @elseif ($colKey === 'property_type')
                                <td class="tc">{{ $r['property_type'] }}</td>
                            @elseif ($colKey === 'md_name')
                                <td class="tl">{{ $r['md_name'] }}</td>
                            @elseif ($colKey === 'associate_member')
                                <td class="tl">{{ $r['associate_member'] }}</td>
                            @endif
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $colCount }}" class="tc" style="padding: 16px; color: #64748b; font-size: 10px;">
                            No passbook records found for the selected filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (!empty($canViewSummary) && !empty($summary) && count($rows) > 0)
                <tfoot>
                    <tr>
                        @if ($firstAmtIdx === null)
                            <td colspan="{{ $colCount }}" class="tc">
                                GRAND TOTAL ({{ $summary['total_passbooks'] ?? 0 }} Passbooks)
                            </td>
                        @else
                            @if ($firstAmtIdx > 0)
                                <td colspan="{{ $firstAmtIdx }}" class="tr">
                                    GRAND TOTAL ({{ $summary['total_passbooks'] ?? 0 }} Passbooks)
                                </td>
                            @endif
                            @for ($i = $firstAmtIdx; $i < $colCount; $i++)
                                @php $fCol = $activeCols[$i]; @endphp
                                @if ($fCol === 'total_unit_cost')
                                    <td class="tr">₹{{ $summary['total_unit_cost'] ?? '0' }}</td>
                                @elseif ($fCol === 'deposit_amount')
                                    <td class="tr c-green">₹{{ $summary['total_deposit'] ?? '0' }}</td>
                                @elseif ($fCol === 'remaining_amount')
                                    <td class="tr c-red">₹{{ $summary['total_remaining'] ?? '0' }}</td>
                                @elseif ($fCol === 'total_discount')
                                    <td class="tr c-cyan">₹{{ $summary['total_discount'] ?? '0' }}</td>
                                @else
                                    <td></td>
                                @endif
                            @endfor
                        @endif
                    </tr>
                </tfoot>
            @endif
        </table>

        <div class="screen-footer-preview">
            <div>Printed By: {{ $printedByLabel }} &nbsp;|&nbsp; {{ $filterMeta['printed_at'] }}</div>
            <div>Page X of Y (Auto on Print)</div>
        </div>
    </div>

    @if (!empty($autoPrint))
        <script>
            window.addEventListener('load', function() {
                setTimeout(function() {
                    window.print();
                }, 250);
            });
        </script>
    @endif
</body>

</html>
