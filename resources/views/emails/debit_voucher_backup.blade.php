<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 13px;
            color: #222;
            line-height: 1.5;
        }

        .box {
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 14px 16px;
            max-width: 560px;
            background: #fafafa;
        }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            color: #fff;
            background: #2563eb;
        }

        .badge-deleted {
            background: #dc2626;
        }

        .badge-updated {
            background: #d97706;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 12.5px;
        }

        td {
            padding: 5px 6px;
            border-bottom: 1px solid #e5e7eb;
        }

        td.lbl {
            font-weight: bold;
            color: #555;
            width: 38%;
        }
    </style>
</head>

<body>
    <div class="box">
        <p style="margin-top: 0;">
            Namaste Team,<br>
            Debit Voucher backup record neeche diya gaya hai:
        </p>

        @php
            $actLower = strtolower($action);
            $badgeClass = $actLower === 'deleted' ? 'badge-deleted' : ($actLower === 'updated' ? 'badge-updated' : '');
        @endphp

        <table>
            <tr>
                <td class="lbl">Action</td>
                <td><span class="badge {{ $badgeClass }}">{{ strtoupper($action) }}</span></td>
            </tr>
            <tr>
                <td class="lbl">DV No</td>
                <td><strong>{{ $voucher->dv_no }}</strong></td>
            </tr>
            <tr>
                <td class="lbl">Date</td>
                <td>{{ $voucher->voucher_date ? date('d-M-Y', strtotime($voucher->voucher_date)) : '-' }}</td>
            </tr>
            <tr>
                <td class="lbl">Company / Branch</td>
                <td>
                    {{ $company->company_name ?? 'N/A' }}
                    ({{ $branch ? $branch->branch_name : $voucher->branch_name ?? 'Head Office' }})
                </td>
            </tr>
            <tr>
                <td class="lbl">Head of Account</td>
                <td>{{ strtoupper($ledgerName) }}</td>
            </tr>
            <tr>
                <td class="lbl">Paid To</td>
                <td>{{ $voucher->paid_to ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td class="lbl">Amount Paid</td>
                <td><strong>₹{{ number_format((float) $voucher->amount, 2) }}</strong>
                    ({{ strtoupper($voucher->payment_mode ?? 'CASH') }})</td>
            </tr>
            <tr>
                <td class="lbl">Status</td>
                <td>{{ ucfirst($voucher->status ?? 'pending') }}</td>
            </tr>
            <tr>
                <td class="lbl">Action By</td>
                <td>{{ $actorName }} | {{ date('d-M-Y h:i A') }}</td>
            </tr>
        </table>

        <p style="margin-bottom: 0; margin-top: 12px; font-size: 12px; color: #555;">
            Is email ke saath <strong>Office Copy PDF</strong>{{ $hasProofs ? ' aur attached proof file(s)' : '' }}
            attach ki gayi hain.
        </p>
    </div>
</body>

</html>
