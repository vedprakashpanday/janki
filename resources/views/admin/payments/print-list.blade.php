<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Receipt Vouchers Report ({{ $viewType === 'daily' ? 'Today' : 'All Time' }})</title>
    <style>
        body, html {
            font-family: Arial, sans-serif;
            color: #000;
            background: #fff;
            font-size: 11px;
            margin: 0;
            padding: 0;
        }

        .page-container {
            padding: 10mm;
            position: relative;
        }

        /* 🔥 Background Watermark (Har print page par centered rahega) 🔥 */
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 55%;
            opacity: 0.12;
            z-index: 0;
            pointer-events: none;
        }

        .content-layer {
            position: relative;
            z-index: 2;
        }

        .report-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 10px 0 12px 0;
            padding: 6px 10px;
            background: #f8f9fa;
            border: 1px solid #ccc;
            font-size: 11px;
            font-weight: bold;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            background: transparent;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #333;
            padding: 6px 5px;
            text-align: center;
            vertical-align: middle;
            font-size: 10.5px;
        }

        table.data-table thead th {
            background-color: #e9ecef;
            font-weight: bold;
            text-transform: uppercase;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        table.data-table tfoot td {
            background-color: #f1f3f5;
            font-weight: bold;
            font-size: 11.5px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .no-print {
            text-align: right;
            margin-bottom: 10px;
        }

        .btn-print {
            background: #0d6efd;
            color: #fff;
            border: none;
            padding: 6px 16px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            font-size: 12px;
        }

        @media print {
            @page {
                size: A4 landscape;
                margin: 8mm;
            }
            .no-print {
                display: none !important;
            }
            .page-container {
                padding: 0;
            }
            body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>

<body class="landscape-mode">
    @php
        $logoSrc = '';
        if ($company && !empty($company->company_logo)) {
            $logoPath = public_path($company->company_logo);
            if (file_exists($logoPath)) {
                $ext = pathinfo($logoPath, PATHINFO_EXTENSION);
                $logoSrc = 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($logoPath));
            } else {
                $logoSrc = asset($company->company_logo);
            }
        }
        $grandTotal = 0;
    @endphp

    @if ($logoSrc)
        <img src="{{ $logoSrc }}" class="watermark" alt="Watermark">
    @endif

    <div class="page-container">
        <div class="no-print">
            <button class="btn-print" onclick="window.print()">Print / Save PDF</button>
        </div>

        <div class="content-layer">
            <x-print-header :company="$company" :branch="$branch" />

            <div class="report-meta">
                <span>RECEIPT VOUCHERS REPORT ({{ $viewType === 'daily' ? 'TODAY' : 'ALL TIME' }})</span>
                <span>Total Records: {{ $rows->count() }} | Printed On: {{ now()->format('d/m/Y h:i A') }}</span>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 13%;">Company Name</th>
                        <th style="width: 10%;">Branch</th>
                        <th style="width: 8%;">Date</th>
                        <th style="width: 8%;">Receipt No</th>
                        <th style="width: 12%;">Type</th>
                        <th style="width: 8%;">Passbook No</th>
                        <th style="width: 9%;">Amount (₹)</th>
                        <th style="width: 13%;">Customer Name</th>
                        <th style="width: 9%;">Customer Code</th>
                        <th style="width: 10%;">Created By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                      @php
                            $compName   = $r->company->company_name ?? '-';
                            $branchName = $r->branch ? $r->branch->branch_name : 'Head Office';
                            $amt   = (float) ($r->amount ?? 0);
                            $recNo = ($r->receipt_no && $r->receipt_no != 0)
                                ? $r->receipt_no
                                : ($r->admission_no ? 'Adm: ' . $r->admission_no : '-');
                            $pb    = $r->passbook_no ?: ($r->booking->passbook_no ?? '-');
                            $cName = $r->customer->customer_name ?? ($r->booking->customer->customer_name ?? '-');
                            $cCode = $r->customer->customer_code ?? ($r->booking->customer->customer_code ?? '-');
                        @endphp
                        <tr>
                            <td>{{ $compName }}</td>
                            <td>{{ $branchName }}</td>
                            <td>{{ $r->created_at ? \Carbon\Carbon::parse($r->created_at)->format('d/m/Y') : '-' }}</td>
                            <td><strong>{{ $recNo }}</strong></td>
                            <td>{{ strtoupper((string) ($r->receipt_type ?? '-')) }}</td>
                            <td>{{ $pb }}</td>
                            <td><strong>₹{{ number_format($amt, 2) }}</strong></td>
                            <td>{{ $cName }}</td>
                            <td>{{ $cCode }}</td>
                            <td>{{ $r->created_by_display ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="padding: 15px;">No receipts found.</td>
                        </tr>
                    @endforelse
                </tbody>
                {{-- @if ($rows->count() > 0)
                    <tfoot>
                        <tr>
                            <td colspan="4" style="text-align: right; padding-right: 10px;">Grand Total (Active)</td>
                            <td>₹{{ number_format($grandTotal, 2) }}</td>
                            <td colspan="3"></td>
                        </tr>
                    </tfoot>
                @endif --}}
            </table>
        </div>
    </div>

    <script>
        window.onload = function () {
            window.print();
        };
    </script>
</body>

</html>