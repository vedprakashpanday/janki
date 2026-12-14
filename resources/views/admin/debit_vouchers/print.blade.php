@php
    $isPdf = $isPdf ?? false;

    $rawProofs = $voucher->proof_paths ?? [];
    if (is_string($rawProofs)) {
        $rawProofs = json_decode($rawProofs, true) ?: [];
    }
    $proofPaths = is_array($rawProofs) ? array_values(array_filter($rawProofs)) : [];
    $hasProofs = count($proofPaths) > 0;

    // Child Ledger auto-resolve
    $childLedgerDisplay = $childLedgerName ?? null;
    if (empty($childLedgerDisplay) && !empty($voucher->tbl_ledger_id)) {
        $childRow = \Illuminate\Support\Facades\DB::table('tbl_ledgers')
            ->where('id', $voucher->tbl_ledger_id)
            ->first(['ledger_name', 'ledger_code']);
        if ($childRow) {
            $childLedgerDisplay = trim(
                $childRow->ledger_name . (!empty($childRow->ledger_code) ? ' (' . $childRow->ledger_code . ')' : ''),
            );
        }
    }
    $childLedgerDisplay = $childLedgerDisplay ?: 'N/A';

    // URL query support (By default Office Copy hi rahega, user dropdown se Both/Receiver badal sakta hai)
    if ($isPdf) {
        $defaultCopy = 'office';
        $defaultProof = true;
    } else {
        $defaultCopy = in_array(request()->query('copy'), ['both', 'office', 'receiver'])
            ? request()->query('copy')
            : 'office';
        $defaultProof = request()->query('proof', '1') !== '0';
    }

    // Sender's Bank (Comp. Bank) -> BANK_NAME(XXXXXXXX1234) format (purane CEO-01 records bhi auto-convert honge)
    $senderBankDisplay = 'N/A';
    if (strtoupper((string) ($voucher->payment_mode ?? '')) !== 'CASH' && !empty($voucher->sender_bank)) {
        $rawSender = trim((string) $voucher->sender_bank);

        if (preg_match('/\([X\*]*\d{4}\)$/i', $rawSender)) {
            $senderBankDisplay = $rawSender;
        } else {
            $bankPart = $rawSender;
            $ceoPart = '';
            if (preg_match('/^(.*?)\s*\(([^()]+)\)$/', $rawSender, $sbMatch)) {
                $bankPart = trim($sbMatch[1]);
                $ceoPart = trim($sbMatch[2]);
            }

            $sbQuery = \Illuminate\Support\Facades\DB::table('tbl_bank_details')->where('member_id', 'LIKE', 'CEO-%');

            if ($ceoPart !== '' && stripos($ceoPart, 'CEO-') === 0) {
                $sbQuery->where('member_id', $ceoPart);
            }
            if ($bankPart !== '') {
                $sbQuery->where('bank_name', 'LIKE', '%' . $bankPart . '%');
            }

            $sbRow = $sbQuery->first(['bank_name', 'account_no']);
            if ($sbRow && !empty($sbRow->account_no)) {
                $cleanAcc = preg_replace('/\s+/', '', (string) $sbRow->account_no);
                $accLen = strlen($cleanAcc);
                $maskedAcc = $accLen > 4 ? str_repeat('X', $accLen - 4) . substr($cleanAcc, -4) : $cleanAcc;
                $senderBankDisplay = trim((string) $sbRow->bank_name) . '(' . $maskedAcc . ')';
            } else {
                $senderBankDisplay = $rawSender;
            }
        }
    }

    // Watermark logo (PDF mode me base64 taaki Browsershot me 100% load ho)
    $logoRelPath =
        isset($company) && !empty($company->company_logo) ? $company->company_logo : 'image/harihomes1-logo.png';
    $watermarkUrl = asset($logoRelPath);
    if ($isPdf) {
        $logoFullPath = public_path(ltrim($logoRelPath, '/'));
        if (file_exists($logoFullPath)) {
            $logoMime = mime_content_type($logoFullPath) ?: 'image/png';
            $watermarkUrl = 'data:' . $logoMime . ';base64,' . base64_encode(file_get_contents($logoFullPath));
        }
    }
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debit Voucher - {{ $formattedDvNo }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', 'Arial', sans-serif;
            background: #eef2f7;
            margin: 0;
            padding: 0;
            color: #0b192c;
        }

        .print-container {
            width: 100%;
            max-width: 1000px;
            margin: 0 auto;
            background: #fff;
            padding: 18px 15px 15px;
        }

        .voucher-wrapper {
            border: 2px solid #0f2a52;
            position: relative;
            padding: 10px 14px 8px;
            margin-top: 8px;
            margin-bottom: 14px;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: visible;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(15, 42, 82, 0.08);
        }

        .voucher-content {
            flex-grow: 1;
            position: relative;
            z-index: 1;
        }

        /* 🔥 COPY BADGE MOUNTED ON TOP-RIGHT BORDER */
        .copy-badge {
            position: absolute;
            top: -11px;
            right: 18px;
            z-index: 5;
            font-size: 9.5px;
            font-weight: 800;
            letter-spacing: 0.9px;
            text-transform: uppercase;
            border: 1.5px solid #0f2a52;
            padding: 2px 11px;
            border-radius: 20px;
            background: #0f2a52;
            color: #ffffff;
            line-height: 1.3;
        }

        .copy-badge.receiver-badge {
            background: #0d6e6e;
            border-color: #0d6e6e;
        }

        /* 💧 WATERMARK (Untouched) */
        .voucher-wrapper::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            width: 340px;
            height: 340px;
            max-height: 85%;
            background: url("{{ $watermarkUrl }}") no-repeat center;
            background-size: contain;
            opacity: 0.08 !important;
            transform: translate(-50%, -50%);
            pointer-events: none;
            z-index: 0;
        }

        /* 🚫 CANCELLED WATERMARK (Untouched) */
        .cancelled-voucher::after {
            content: "CANCELLED";
            position: absolute;
            top: 50%;
            left: 50%;
            font-size: 76px;
            font-weight: 900;
            color: rgba(255, 0, 0, 0.15);
            transform: translate(-50%, -50%) rotate(-45deg);
            pointer-events: none;
            z-index: 0;
            letter-spacing: 14px;
            white-space: nowrap;
        }

        /* 📄 TITLE SECTION */
        .title-section {
            text-align: center;
            border-bottom: 2px solid #0f2a52;
            padding-bottom: 2px;
            margin-bottom: 5px;
            position: relative;
            z-index: 1;
        }

        .main-title {
            font-size: 17px;
            font-weight: 900;
            letter-spacing: 1.5px;
            margin: 0;
            text-transform: uppercase;
            color: #0f2a52;
        }

        .sub-title {
            font-size: 10.5px;
            font-weight: 700;
            color: #b45309;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        /* VOUCHER NO & DATE BAR */
        .meta-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 5px;
            padding: 3px 9px;
            background: rgba(238, 244, 255, 0.65);
            border: 1.2px solid #9db4d4;
            border-radius: 5px;
            color: #0f2a52;
            position: relative;
            z-index: 1;
        }

        .meta-row .dv-no-val {
            color: #c62828;
            font-weight: 900;
        }

        .meta-row .dv-date-val {
            color: #0b192c;
            font-weight: 700;
        }

        /* 📋 CLEAN TABULAR FORM */
        .dv-grid-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
            position: relative;
            z-index: 1;
            border: 1.2px solid #0f2a52;
        }

        .dv-grid-table td {
            border: 1px solid #9db4d4;
            padding: 4px 7px;
            vertical-align: middle;
        }

        .dv-grid-table .tbl-lbl {
            background: rgba(240, 245, 255, 0.50);
            color: #0f2a52;
            font-weight: 700;
            white-space: nowrap;
            width: 16%;
        }

        .dv-grid-table .tbl-val {
            background: transparent;
            color: #0b192c;
            font-weight: 700;
            text-transform: uppercase;
            width: 34%;
        }

        .dv-grid-table .tbl-val.amount-cell {
            background: rgba(236, 253, 245, 0.70);
            color: #065f46;
            font-weight: 900;
            font-size: 13.5px;
        }

        .narration-text {
            display: block;
            white-space: normal;
            word-wrap: break-word;
            line-height: 16px;
            min-height: 30px;
            font-weight: 600;
        }

        /* ✂️ CUT DIVIDER (Visible in Screen + Print) */
        .copy-divider {
            border-bottom: 1.5px dashed #0f2a52;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 14px 0 16px;
            height: 1px;
        }

        .copy-divider span {
            background: #fff;
            padding: 0 12px;
            font-size: 11px;
            font-weight: 700;
            color: #0f2a52;
            position: absolute;
            z-index: 2;
            letter-spacing: 0.5px;
        }

        /* ✍️ SIGNATURE SECTION (Untouched) */
        .signature-row {
            display: flex;
            justify-content: space-between;
            padding-top: 14px;
            position: relative;
            z-index: 1;
        }

        .sig-block {
            width: 24%;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }

        .sig-name {
            font-size: 10px;
            font-weight: 800;
            color: #0b192c;
            min-height: 14px;
            margin-bottom: 1px;
            text-transform: uppercase;
        }

        .sig-line {
            border-top: 1.2px solid #0f2a52;
            padding-top: 3px;
            font-size: 10.5px;
            font-weight: 700;
            color: #0f2a52;
        }

        /* 📎 ATTACHED PROOFS STYLING */
        .proof-card {
            border: 1.5px solid #0f2a52;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 15px;
            background: #fff;
            text-align: center;
        }

        .proof-header {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f2a52;
            border-bottom: 1px solid #c7d8f5;
            padding-bottom: 4px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .proof-img {
            max-width: 100%;
            max-height: 420px;
            object-fit: contain;
            border-radius: 4px;
        }

        .proof-pdf-box {
            padding: 25px 15px;
            background: #f8fafc;
            border: 1px dashed #0f2a52;
            border-radius: 6px;
        }

        /* DYNAMIC COPY & PROOF VISIBILITY */
        .copy-office #voucher-receiver,
        .copy-office .copy-divider {
            display: none !important;
        }

        .copy-receiver #voucher-office,
        .copy-receiver .copy-divider {
            display: none !important;
        }

        .without-proof #proofs-wrapper {
            display: none !important;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 4mm 2mm;
            }

            html,
            body {
                background: #fff !important;
                margin: 0;
                padding: 0;
                width: 100%;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print {
                display: none !important;
            }

            .print-container {
                padding: 1mm 5mm 0 !important;
                max-width: 100%;
                margin: 0 auto;
            }

            /* EXACT HALF PAGE HEIGHT — GUARANTEED SINGLE A4 PAGE */
            .voucher-wrapper {
                height: 131mm !important;
                max-height: 131mm !important;
                margin-top: 2mm !important;
                margin-bottom: 0 !important;
                padding: 2.5mm 4mm 2.5mm !important;
                box-shadow: none !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .copy-divider {
                margin: 2.5mm 0 3mm !important;
            }

            .title-section {
                padding-bottom: 1px;
                margin-bottom: 3px;
            }

            .main-title {
                font-size: 15.5px;
            }

            .meta-row {
                font-size: 11px;
                padding: 2px 7px;
                margin-bottom: 3px;
            }

            .dv-grid-table {
                font-size: 10.5px;
            }

            .dv-grid-table td {
                padding: 2.2px 5px;
            }

            .dv-grid-table .tbl-val.amount-cell {
                font-size: 11.5px;
            }

            .narration-text {
                line-height: 13.5px;
                min-height: 20px;
            }

            .signature-row {
                padding-top: 8px;
            }

            .sig-line {
                font-size: 9px !important;
                white-space: nowrap !important;
            }

            /* 🔥 SMART PROOF PAGE-BREAK LOGIC 🔥 */
            .copy-both.with-proof #proofs-wrapper {
                page-break-before: always;
                break-before: page;
            }

            .copy-both.with-proof .proof-card {
                page-break-inside: avoid;
                break-inside: avoid;
                margin-bottom: 6mm;
            }

            .copy-both.with-proof .proof-card:not(:first-child) {
                page-break-before: always;
                break-before: page;
            }

            .copy-both.with-proof .proof-img {
                max-height: 255mm;
            }

            .copy-office.with-proof .proof-card:first-child,
            .copy-receiver.with-proof .proof-card:first-child {
                height: 136mm;
                max-height: 136mm;
                margin-top: 2mm;
                margin-bottom: 0;
                page-break-before: avoid;
                break-before: avoid;
                page-break-inside: avoid;
                break-inside: avoid;
                overflow: hidden;
            }

            .copy-office.with-proof .proof-card:first-child .proof-img,
            .copy-receiver.with-proof .proof-card:first-child .proof-img {
                max-height: 118mm;
            }

            .copy-office.with-proof .proof-card:not(:first-child),
            .copy-receiver.with-proof .proof-card:not(:first-child) {
                page-break-before: always;
                break-before: page;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .copy-office.with-proof .proof-card:not(:first-child) .proof-img,
            .copy-receiver.with-proof .proof-card:not(:first-child) .proof-img {
                max-height: 255mm;
            }

            body.without-proof .print-container {
                max-height: 284mm;
                overflow: hidden;
            }
        }
    </style>
</head>

<body class="copy-{{ $defaultCopy }} {{ $defaultProof ? 'with-proof' : 'without-proof' }}">

    @if (!$isPdf && $mode == 'view')
        <!-- 🔥 FLOATING ACTION PANEL (View Mode Only) -->
        <div class="no-print"
            style="max-width: 1000px; margin: 15px auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); border-left: 5px solid #0d6efd;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-primary fw-bold mb-0"><i class="fas fa-tasks me-2"></i>Voucher Action Panel</h5>
                <div>
                    <button onclick="window.close()" class="btn btn-outline-secondary btn-sm fw-bold shadow-sm">Close
                        Window</button>
                </div>
            </div>

            @if (strtolower($voucher->status) == 'pending' &&
                    ((isset($canApprove) && $canApprove) || (isset($canReject) && $canReject)))
                <div class="mb-3">
                    <label class="fw-bold small text-dark mb-1">Checker Remarks / Note (Mandatory for Reject) *</label>
                    <textarea id="checker_remarks" class="form-control border-primary" rows="2"
                        placeholder="Write your internal remarks here..."></textarea>
                </div>
                <div class="d-flex gap-2">
                    @if (isset($canApprove) && $canApprove)
                        <button onclick="takeAction('approve')" class="btn btn-success fw-bold px-4 shadow-sm"
                            id="btnApprove">
                            <i class="fas fa-check-circle me-1"></i> Approve Voucher
                        </button>
                    @endif
                    @if (isset($canReject) && $canReject)
                        <button onclick="takeAction('reject')" class="btn btn-danger fw-bold px-4 shadow-sm"
                            id="btnReject">
                            <i class="fas fa-times-circle me-1"></i> Reject Voucher
                        </button>
                    @endif
                </div>
            @else
                <div class="alert alert-info mb-0 border-info">
                    <i class="fas fa-info-circle me-1"></i> This voucher is currently
                    <strong>{{ strtoupper($voucher->status) }}</strong>. No actions available.
                </div>
            @endif
        </div>

        <script>
            function takeAction(action) {
                let remarks = document.getElementById('checker_remarks').value.trim();
                if (action === 'reject' && !remarks) {
                    alert('Error: Please enter remarks before rejecting the voucher.');
                    return;
                }

                let token = localStorage.getItem('token') || sessionStorage.getItem('token');
                if (document.getElementById('btnApprove')) document.getElementById('btnApprove').disabled = true;
                if (document.getElementById('btnReject')) document.getElementById('btnReject').disabled = true;

                fetch(`/api/v1/debit_vouchers/{{ $voucher->id }}/${action}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Authorization': 'Bearer ' + token
                        },
                        body: JSON.stringify({
                            checker_remarks: remarks
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            alert(data.message);
                            if (window.opener) window.opener.location.reload();
                            window.close();
                        } else {
                            alert(data.message);
                            window.location.reload();
                        }
                    })
                    .catch(err => alert("Something went wrong!"));
            }
        </script>
    @elseif (!$isPdf)
        <!-- 🔥 PRINT TOOLBAR (Select Copy + Print with Proof Toggle) -->
        <div class="no-print"
            style="max-width: 1000px; margin: 12px auto; background: #fff; padding: 12px 18px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border: 1px solid #dee2e6;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <!-- 1. Select Copy -->
                    <div class="d-flex align-items-center gap-2">
                        <label for="selectCopyMode" class="fw-bold small text-secondary mb-0 text-nowrap">
                            <i class="fas fa-copy me-1 text-primary"></i> Select Copy:
                        </label>
                        <select id="selectCopyMode" class="form-select form-select-sm border-primary fw-bold"
                            style="width: auto; min-width: 190px;">
                            <option value="office" {{ $defaultCopy === 'office' ? 'selected' : '' }}>Office Copy Only
                            </option>
                            <option value="both" {{ $defaultCopy === 'both' ? 'selected' : '' }}>Both (Office +
                                Receiver)</option>
                            <option value="receiver" {{ $defaultCopy === 'receiver' ? 'selected' : '' }}>Receiver Copy
                                Only</option>
                        </select>
                    </div>

                    <!-- 2. Print with Proof Toggle (Default ON) -->
                    <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                        <input class="form-check-input mt-0" type="checkbox" id="togglePrintProof"
                            {{ $defaultProof ? 'checked' : '' }} style="cursor: pointer; width: 2.5em; height: 1.25em;">
                        <label class="form-check-label fw-bold small text-dark" for="togglePrintProof"
                            style="cursor: pointer;">
                            Print with Proof
                            <span
                                class="badge bg-info-subtle text-info border border-info ms-1">{{ count($proofPaths) }}</span>
                        </label>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button onclick="window.print()" class="btn btn-dark btn-sm fw-bold px-4 shadow-sm">
                        <i class="fas fa-print me-1"></i> PRINT VOUCHER
                    </button>
                    <button onclick="window.close()" class="btn btn-outline-danger btn-sm fw-bold px-3">
                        CLOSE
                    </button>
                </div>
            </div>
        </div>
    @endif

    <div class="print-container">

        <!-- 📄 VOUCHER 1 (Office Copy) -->
        <div id="voucher-office"
            class="voucher-wrapper {{ strtolower($voucher->status) === 'cancelled' ? 'cancelled-voucher' : '' }}">
            <span class="copy-badge">Office Copy</span>

            <div class="voucher-content">
                <x-print-header :company="$company" :branch="$branch" />

                <div class="title-section">
                    <h1 class="main-title">DEBIT VOUCHER</h1>
                    <div class="sub-title">(Payment Authorization Voucher)</div>
                </div>

                <div class="meta-row">
                    <div>Voucher No.: <span class="dv-no-val">{{ $formattedDvNo }}</span></div>
                    <div>Date: <span class="dv-date-val">{{ date('d-M-Y', strtotime($voucher->voucher_date)) }}</span>
                    </div>
                </div>

                <table class="dv-grid-table">
                    <tr>
                        <td class="tbl-lbl">Head of Account</td>
                        <td class="tbl-val">{{ $ledgerName }}</td>
                        <td class="tbl-lbl">Ledger</td>
                        <td class="tbl-val">{{ $childLedgerDisplay }}</td>
                    </tr>
                    <tr>
                        <td class="tbl-lbl">Paid to Mr./Ms.</td>
                        <td class="tbl-val">{{ $paidToName }}</td>
                        <td class="tbl-lbl">Amount (Rs.)</td>
                        <td class="tbl-val amount-cell">₹ {{ number_format($voucher->amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="tbl-lbl">Rupees (In Words)</td>
                        <td class="tbl-val" colspan="3">{{ $voucher->amount_words }}</td>
                    </tr>
                    <tr>
                        <td class="tbl-lbl">Mode / Ref No.</td>
                        <td class="tbl-val">{{ $displayMode }} - {{ $paymentRef ?: 'N/A' }}</td>
                        <td class="tbl-lbl">Dated</td>
                        <td class="tbl-val">
                            {{ $voucher->bank_date ? date('d-M-Y', strtotime($voucher->bank_date)) : 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td class="tbl-lbl">On (Comp. Bank)</td>
                        <td class="tbl-val">
                            {{ $senderBankDisplay }}
                        </td>
                        <td class="tbl-lbl">Receiver's A/c No.</td>
                        <td class="tbl-val">
                            {{ strtoupper($voucher->payment_mode) === 'CASH' ? 'N/A' : $voucher->account_no ?? 'N/A' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="tbl-lbl">Bank Name</td>
                        <td class="tbl-val">
                            {{ strtoupper($voucher->payment_mode) === 'CASH' ? 'N/A' : $voucher->bank_name ?? 'N/A' }}
                        </td>
                        <td class="tbl-lbl">Branch</td>
                        <td class="tbl-val">
                            {{ strtoupper($voucher->payment_mode) === 'CASH' ? 'N/A' : $voucher->bank_branch ?? 'N/A' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="tbl-lbl">IFSC Code</td>
                        <td class="tbl-val">
                            {{ strtoupper($voucher->payment_mode) === 'CASH' ? 'N/A' : $voucher->ifsc_code ?? 'N/A' }}
                        </td>
                        <td class="tbl-lbl">Project</td>
                        <td class="tbl-val">{{ $voucher->project_name ?? 'JANKI VILLA' }}</td>
                    </tr>
                    <tr>
                        <td class="tbl-lbl" style="vertical-align: top;">Purpose / Remarks</td>
                        <td class="tbl-val" colspan="3">
                            <span class="narration-text">{{ $voucher->narration ?? '-' }}</span>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="signature-row">
                <div class="sig-block">
                    <div class="sig-name">{{ $preparedByName ?? $approverName }}</div>
                    <div class="sig-line">Prepared by (Account)</div>
                </div>
                <div class="sig-block">
                    <div class="sig-name">{{ $approverName }}</div>
                    <div class="sig-line">Verified by</div>
                </div>
                <div class="sig-block">
                    <div class="sig-name">{{ $signatoryName }}</div>
                    <div class="sig-line">Approved by (Director)</div>
                </div>
                <div class="sig-block">
                    <div class="sig-name"></div>
                    <div class="sig-line">Receiver's Signature &amp; Mob. No.</div>
                </div>
            </div>
        </div>

        @if (!$isPdf && $mode == 'print')
            <div class="copy-divider">
                <span><i class="fas fa-scissors me-1"></i> Detach Here</span>
            </div>

            <!-- 📄 VOUCHER 2 (Receiver Copy) -->
            <div id="voucher-receiver"
                class="voucher-wrapper {{ strtolower($voucher->status) === 'cancelled' ? 'cancelled-voucher' : '' }}">
                <span class="copy-badge receiver-badge">Receiver Copy</span>

                <div class="voucher-content">
                    <x-print-header :company="$company" :branch="$branch" />

                    <div class="title-section">
                        <h1 class="main-title">DEBIT VOUCHER</h1>
                        <div class="sub-title">(Payment Authorization Voucher)</div>
                    </div>

                    <div class="meta-row">
                        <div>Voucher No.: <span class="dv-no-val">{{ $formattedDvNo }}</span></div>
                        <div>Date: <span
                                class="dv-date-val">{{ date('d-M-Y', strtotime($voucher->voucher_date)) }}</span>
                        </div>
                    </div>

                    <table class="dv-grid-table">
                        <tr>
                            <td class="tbl-lbl">Head of Account</td>
                            <td class="tbl-val">{{ $ledgerName }}</td>
                            <td class="tbl-lbl">Ledger</td>
                            <td class="tbl-val">{{ $childLedgerDisplay }}</td>
                        </tr>
                        <tr>
                            <td class="tbl-lbl">Paid to Mr./Ms.</td>
                            <td class="tbl-val">{{ $paidToName }}</td>
                            <td class="tbl-lbl">Amount (Rs.)</td>
                            <td class="tbl-val amount-cell">₹ {{ number_format($voucher->amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="tbl-lbl">Rupees (In Words)</td>
                            <td class="tbl-val" colspan="3">{{ $voucher->amount_words }}</td>
                        </tr>
                        <tr>
                            <td class="tbl-lbl">Mode / Ref No.</td>
                            <td class="tbl-val">{{ $displayMode }} - {{ $paymentRef ?: 'N/A' }}</td>
                            <td class="tbl-lbl">Dated</td>
                            <td class="tbl-val">
                                {{ $voucher->bank_date ? date('d-M-Y', strtotime($voucher->bank_date)) : 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="tbl-lbl">On (Comp. Bank)</td>
                            <td class="tbl-val">
                                {{ $senderBankDisplay }}
                            </td>
                            <td class="tbl-lbl">Receiver's A/c No.</td>
                            <td class="tbl-val">
                                {{ strtoupper($voucher->payment_mode) === 'CASH' ? 'N/A' : $voucher->account_no ?? 'N/A' }}
                            </td>
                        </tr>
                        <tr>
                            <td class="tbl-lbl">Bank Name</td>
                            <td class="tbl-val">
                                {{ strtoupper($voucher->payment_mode) === 'CASH' ? 'N/A' : $voucher->bank_name ?? 'N/A' }}
                            </td>
                            <td class="tbl-lbl">Branch</td>
                            <td class="tbl-val">
                                {{ strtoupper($voucher->payment_mode) === 'CASH' ? 'N/A' : $voucher->bank_branch ?? 'N/A' }}
                            </td>
                        </tr>
                        <tr>
                            <td class="tbl-lbl">IFSC Code</td>
                            <td class="tbl-val">
                                {{ strtoupper($voucher->payment_mode) === 'CASH' ? 'N/A' : $voucher->ifsc_code ?? 'N/A' }}
                            </td>
                            <td class="tbl-lbl">Project</td>
                            <td class="tbl-val">{{ $voucher->project_name ?? 'JANKI VILLA' }}</td>
                        </tr>
                        <tr>
                            <td class="tbl-lbl" style="vertical-align: top;">Purpose / Remarks</td>
                            <td class="tbl-val" colspan="3">
                                <span class="narration-text">{{ $voucher->narration ?? '-' }}</span>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="signature-row">
                    <div class="sig-block">
                        <div class="sig-name">{{ $preparedByName ?? $approverName }}</div>
                        <div class="sig-line">Prepared by (Account)</div>
                    </div>
                    <div class="sig-block">
                        <div class="sig-name">{{ $approverName }}</div>
                        <div class="sig-line">Verified by</div>
                    </div>
                    <div class="sig-block">
                        <div class="sig-name">{{ $signatoryName }}</div>
                        <div class="sig-line">Approved by (Director)</div>
                    </div>
                    <div class="sig-block">
                        <div class="sig-name"></div>
                        <div class="sig-line">Receiver's Signature &amp; Mob. No.</div>
                    </div>
                </div>
            </div>
        @endif

        <!-- 📎 ATTACHED PROOFS SECTION -->
        @if ($hasProofs)
            <div id="proofs-wrapper">
                @foreach ($proofPaths as $index => $path)
                    @php
                        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'gif']);
                        $fullUrl = asset($path);
                        $imgSrc = $fullUrl;
                        if ($isPdf && $isImage) {
                            $localFile = public_path(ltrim($path, '/'));
                            if (file_exists($localFile)) {
                                $imgMime = mime_content_type($localFile) ?: 'image/jpeg';
                                $imgSrc =
                                    'data:' . $imgMime . ';base64,' . base64_encode(file_get_contents($localFile));
                            }
                        }
                    @endphp
                    <div class="proof-card">
                        <div class="proof-header">
                            <span><i class="fas fa-paperclip me-1"></i> Attached Proof #{{ $index + 1 }}</span>
                            <span>DV No: {{ $formattedDvNo }}</span>
                        </div>

                        @if ($isImage)
                            <img src="{{ $imgSrc }}" alt="Proof {{ $index + 1 }}" class="proof-img">
                        @else
                            <div class="proof-pdf-box">
                                <i class="fas fa-file-pdf fa-2x text-danger mb-2"></i>
                                <div class="fw-bold small mb-2">{{ basename($path) }}</div>
                                <a href="{{ $fullUrl }}" target="_blank"
                                    class="btn btn-sm btn-outline-danger no-print">
                                    <i class="fas fa-external-link-alt me-1"></i> Open / Print PDF Document
                                </a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

    </div>

    @if (!$isPdf && $mode == 'print')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const copySelect = document.getElementById('selectCopyMode');
                const proofToggle = document.getElementById('togglePrintProof');

                function updatePrintClasses() {
                    document.body.classList.remove('copy-both', 'copy-office', 'copy-receiver', 'with-proof',
                        'without-proof');
                    document.body.classList.add('copy-' + copySelect.value);
                    document.body.classList.add(proofToggle.checked ? 'with-proof' : 'without-proof');
                }

                if (copySelect) copySelect.addEventListener('change', updatePrintClasses);
                if (proofToggle) proofToggle.addEventListener('change', updatePrintClasses);
                updatePrintClasses();
            });
        </script>
    @endif
</body>

</html>
