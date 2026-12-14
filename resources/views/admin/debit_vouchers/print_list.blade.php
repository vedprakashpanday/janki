<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Debit Vouchers List - {{ $userCompany->company_name ?? 'Report' }}</title>
    <style>
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #111;
            margin: 20px;
            position: relative;
        }

        /* Component header utility support */
        .bg-danger {
            background-color: #dc3545;
        }

        .text-white {
            color: #fff;
        }

        .text-danger {
            color: #dc3545;
        }

        .p-1 {
            padding: 3px 6px;
        }

        .rounded {
            border-radius: 4px;
        }

        /* Background Logo Watermark (Har print page par center me dikhega) */
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 0;
            pointer-events: none;
            opacity: 0.08;
            width: 55%;
            max-width: 420px;
            text-align: center;
        }

        .watermark img {
            width: 100%;
            height: auto;
            object-fit: contain;
        }

        .print-content {
            position: relative;
            z-index: 1;
        }

        .report-meta {
            text-align: center;
            margin: 8px 0 12px;
            font-size: 12px;
            color: #333;
        }

        .report-meta h3 {
            margin: 0 0 4px;
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            background: transparent;
        }

        th,
        td {
            border: 1px solid #444;
            padding: 6px 8px;
            text-align: left;
            background: transparent;
        }

        th {
            background: rgba(242, 242, 242, 0.85);
            font-weight: bold;
        }

        .text-end {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                margin: 0;
            }
        }
    </style>
</head>

<body onload="window.print()">
    @php
        $selectedCompany =
            $userCompany ?? \App\Models\Company::find(request('company_id') ?? (auth()->user()->company_id ?? 1));
        $selectedBranch =
            $branch ??
            (request()->filled('branch_id') &&
            request('branch_id') !== 'HO' &&
            !str_starts_with((string) request('branch_id'), 'HO_')
                ? \App\Models\Branch::find(request('branch_id'))
                : null);
    @endphp

    {{-- Company Logo Watermark --}}
    @if ($selectedCompany && !empty($selectedCompany->company_logo))
        <div class="watermark">
            <img src="{{ asset($selectedCompany->company_logo) }}" alt="Company Watermark">
        </div>
    @endif

    <div class="print-content">
        <div class="no-print" style="margin-bottom: 10px; text-align: right;">
            <button onclick="window.print()" style="padding: 6px 14px; cursor: pointer;">Print</button>
        </div>

        {{-- Dynamic Company & Branch Header Component --}}
        <x-print-header :company="$selectedCompany" :branch="$selectedBranch" />

        <div class="report-meta">
            <h3>Debit Vouchers List</h3>
            <div>
                Branch: <strong>{{ $selectedBranch ? $selectedBranch->branch_name : 'All / Head Office' }}</strong> |
                View:
                <strong>{{ $viewType === 'daily' ? 'Today (' . date('d-M-Y') . ')' : 'All Time Directory' }}</strong> |
                Printed: {{ date('d-M-Y h:i A') }}
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 40px;">Sl</th>
                    <th>DV No</th>
                    <th>Date</th>
                    <th>Branch</th>
                    <th>Head of Account</th>
                    <th>Paid To</th>
                    <th class="text-end">Amount (₹)</th>
                    <th>Mode</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vouchers as $idx => $v)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td><strong>{{ $v->dv_no }}</strong></td>
                        <td>{{ $v->voucher_date ? date('d-M-Y', strtotime($v->voucher_date)) : '-' }}</td>
                        <td>{{ $v->branch ? $v->branch->branch_name : $v->branch_name ?? 'Head Office' }}</td>
                        <td>{{ strtoupper($ledgerMap[$v->head_of_account] ?? $v->head_of_account) }}</td>
                        <td>{{ $v->paid_to ?? '-' }}</td>
                        <td class="text-end">{{ number_format((float) $v->amount, 2) }}</td>
                        <td>{{ strtoupper($v->payment_mode ?? 'CASH') }}</td>
                        <td>{{ ucfirst($v->status ?? 'pending') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center">No records found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>

</html>
