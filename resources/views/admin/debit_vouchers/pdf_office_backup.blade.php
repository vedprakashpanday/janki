<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Debit Voucher - {{ $voucher->dv_no }}</title>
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
            margin: 16px;
        }

        .copy-tag {
            text-align: right;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            color: #b91c1c;
            margin-bottom: 4px;
        }

        .voucher-box {
            border: 1.5px solid #222;
            padding: 14px;
            border-radius: 4px;
        }

        .title-bar {
            text-align: center;
            background: #1e293b;
            color: #fff;
            padding: 5px;
            font-weight: bold;
            font-size: 13px;
            letter-spacing: 0.8px;
            margin: 8px 0 12px;
        }

        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        table.meta td {
            padding: 5px 7px;
            border: 1px solid #555;
        }

        td.k {
            font-weight: bold;
            background: #f3f4f6;
            width: 22%;
        }

        .sign-row {
            display: flex;
            justify-content: space-between;
            margin-top: 38px;
            text-align: center;
            font-size: 11px;
            font-weight: bold;
        }

        .sign-col {
            width: 30%;
            border-top: 1px solid #333;
            padding-top: 5px;
        }

        .proof-section {
            page-break-before: always;
            margin-top: 16px;
        }

        .proof-card {
            border: 1px solid #ccc;
            padding: 10px;
            margin-bottom: 14px;
            text-align: center;
            page-break-inside: avoid;
        }

        .proof-card img {
            max-width: 100%;
            max-height: 780px;
            object-fit: contain;
        }
    </style>
</head>

<body>
    <div class="copy-tag">OFFICE COPY (BACKUP)</div>

    <div class="voucher-box">
        <x-print-header :company="$company" :branch="$branch" />

        <div class="title-bar">DEBIT VOUCHER</div>

        <table class="meta">
            <tr>
                <td class="k">DV No.</td>
                <td><strong>{{ $voucher->dv_no }}</strong></td>
                <td class="k">Date</td>
                <td>{{ $voucher->voucher_date ? date('d-M-Y', strtotime($voucher->voucher_date)) : '-' }}</td>
            </tr>
            <tr>
                <td class="k">Head of Account</td>
                <td>{{ strtoupper($ledgerName) }}</td>
                <td class="k">Payment Mode</td>
                <td>{{ strtoupper($voucher->payment_mode ?? 'CASH') }}</td>
            </tr>
            <tr>
                <td class="k">Paid To</td>
                <td colspan="3"><strong>{{ $voucher->paid_to ?? 'N/A' }}</strong></td>
            </tr>
            <tr>
                <td class="k">Amount Paid</td>
                <td><strong>₹{{ number_format((float) $voucher->amount, 2) }}</strong></td>
                <td class="k">Status</td>
                <td>{{ ucfirst($voucher->status ?? 'pending') }}</td>
            </tr>
            <tr>
                <td class="k">Amount in Words</td>
                <td colspan="3">{{ $voucher->amount_words ?? '-' }}</td>
            </tr>
            @if (strtolower((string) $voucher->payment_mode) === 'bank transfer')
                <tr>
                    <td class="k">Bank / A/c No.</td>
                    <td>{{ $voucher->bank_name ?? '-' }} / {{ $voucher->account_no ?? '-' }}</td>
                    <td class="k">IFSC / Tr. Type</td>
                    <td>{{ $voucher->ifsc_code ?? '-' }} / {{ $voucher->type ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="k">Tr. ID / Cheque No.</td>
                    <td>{{ $voucher->transaction_id ?? '-' }}</td>
                    <td class="k">Tr. / Cheque Date</td>
                    <td>{{ $voucher->bank_date ? date('d-M-Y', strtotime($voucher->bank_date)) : '-' }}</td>
                </tr>
            @endif
            <tr>
                <td class="k">Narration</td>
                <td colspan="3">{{ $voucher->narration ?? '-' }}</td>
            </tr>
        </table>

        <div class="sign-row">
            <div class="sign-col">Prepared By</div>
            <div class="sign-col">Approved By<br><span
                    style="font-weight: normal;">{{ $voucher->approved_by ?? '' }}</span></div>
            <div class="sign-col">Authorized Signatory<br><span
                    style="font-weight: normal;">{{ $voucher->authorized_signatory ?? '' }}</span></div>
        </div>
    </div>

    {{-- Image Proofs Embedded inside Office Copy PDF --}}
    @if (!empty($imageProofs))
        <div class="proof-section">
            <div class="title-bar">ATTACHED PROOF(S) - {{ $voucher->dv_no }}</div>
            @foreach ($imageProofs as $idx => $img)
                <div class="proof-card">
                    <div style="font-size: 11px; font-weight: bold; margin-bottom: 6px; color: #444;">
                        Proof #{{ $idx + 1 }}: {{ $img['name'] }}
                    </div>
                    <img src="{{ $img['data_uri'] }}" alt="Proof">
                </div>
            @endforeach
        </div>
    @endif
</body>

</html>
