<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Receipt #{{ $receipt->receipt_no ?? $receipt->admission_no }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #000;
            background: #fff;
            font-size: 12px; /* Base font size reduced to fit perfectly */
        }

        .receipt-wrapper {
            width: 100%;
            margin: 12px auto 0 auto; 
            padding: 8px 12px; /* Padding reduced */
            border: 2px solid #000 !important;
            position: relative;
            box-sizing: border-box;
            background: #fff;
        }

        .copy-badge {
            position: absolute;
            top: -10px;
            right: 20px;
            background: #fff;
            padding: 0 10px;
            font-weight: 900;
            border: 1.5px solid #000;
            border-radius: 4px;
            font-size: 11px;
            z-index: 10;
            letter-spacing: 1px;
        }

        .cut-line {
            text-align: center;
            border-top: 1.5px dashed #aaa;
            margin: 12px 0; /* Cut line gap reduced */
            color: #666;
            font-size: 12px;
            line-height: 0.1;
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 45%;
            opacity: 0.08;
            z-index: 1;
            pointer-events: none;
        }

        .cancelled-stamp {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            color: #dc3545;
            font-size: 50px;
            font-weight: 900;
            opacity: 0.3;
            z-index: 2;
            border: 6px solid #dc3545;
            padding: 5px 15px;
            border-radius: 10px;
        }

        .black-pill {
            background-color: #000 !important;
            color: #fff !important;
            border-radius: 50px;
            padding: 3px 20px;
            font-weight: 900;
            font-size: 20px;
            display: inline-block;
        }

        .receipt-sub-text {
            color: #fff;
            font-size: 11px;
            font-weight: bold;
            position: relative;
            top: -5px;
            padding: 2px 10px;
            background: #000;
        }

        .capsule-border {
            border: 1.5px solid #000 !important;
            border-radius: 20px;
            padding: 2px 10px;
            display: inline-block;
            font-weight: bold;
        }

        .capsule-border-left-flat {
            border: 1.5px solid #000 !important;
            border-top-right-radius: 20px;
            border-bottom-right-radius: 20px;
            padding: 2px 10px;
            display: inline-block;
            font-weight: bold;
            border-left: none;
        }

        .date-grid {
            display: flex;
            border: 1.5px solid #000 !important;
            border-radius: 4px;
            overflow: hidden;
            background: #fff;
        }

        .d-col {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-right: 1px solid #000 !important;
            width: 20px;
            padding: 1px 0;
        }

        .d-col:last-child {
            border-right: none !important;
        }

        .d-label {
            font-size: 7px;
            color: #888;
            line-height: 1;
        }

        .d-val {
            font-size: 12px;
            font-weight: bold;
            line-height: 1;
            color: #000;
            margin-top: 1px;
        }

        .line-input {
            border-bottom: 1.5px solid #000 !important;
            display: inline-block;
            font-weight: bold;
            padding: 0 5px;
            vertical-align: bottom;
        }

        .line-row {
            display: flex;
            align-items: flex-end;
            margin-bottom: 10px; /* Reduced space between lines */
        }

        .line-row label {
            white-space: nowrap;
            margin-right: 5px;
            font-weight: normal;
        }

        .amount-box-wrapper {
            display: flex;
            border: 2px solid #000 !important;
            width: fit-content;
            align-items: stretch;
            margin-top: 2px;
        }

        .amount-left {
            background: #000 !important;
            color: #fff !important;
            font-size: 22px;
            font-weight: bold;
            padding: 2px 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .amount-right {
            font-size: 22px;
            font-weight: bold;
            padding: 2px 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 130px;
        }

        .check-box {
            width: 12px;
            height: 12px;
            border: 1.5px solid #000 !important;
            display: inline-block;
            margin-left: 3px;
            position: relative;
            top: 2px;
        }

        .checked::after {
            content: '✔';
            font-size: 12px;
            position: absolute;
            top: -4px;
            left: 0;
        }

        .z-content {
            position: relative;
            z-index: 5;
        }

        @media print {
            body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            @page {
                size: A4 portrait;
                margin: 5mm; /* Very tight margins to fit 2 copies securely */
            }

            .receipt-wrapper {
                border: 2px solid #000 !important;
                page-break-inside: avoid;
            }
        }
    </style>
</head>

<body>

    @php
        $rDate = \Carbon\Carbon::parse($receipt->receipt_date);
        $d1 = substr($rDate->format('d'), 0, 1);
        $d2 = substr($rDate->format('d'), 1, 1);
        $m1 = substr($rDate->format('m'), 0, 1);
        $m2 = substr($rDate->format('m'), 1, 1);
        $y1 = substr($rDate->format('Y'), 0, 1);
        $y2 = substr($rDate->format('Y'), 1, 1);
        $y3 = substr($rDate->format('Y'), 2, 1);
        $y4 = substr($rDate->format('Y'), 3, 1);

        $f = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
        $amountInWords = strtoupper($f->format($receipt->amount)) . ' ONLY';

        $bottomDate =
            $receipt->payment_mode === 'Cheque' && $receipt->chq_date
                ? \Carbon\Carbon::parse($receipt->chq_date)->format('d/m/Y')
                : $rDate->format('d/m/Y');

        $customerName = $receipt->booking->customer->customer_name;
        $customerId = $receipt->booking->customer->customer_id;
        $passbook = $receipt->passbook_no ?? '';
        $phaseName = $receipt->booking->phase->phase_name ?? '';

        $unitType = 'Plot';
        $unitNumber = '';
        if ($receipt->booking->bookingUnits->count() > 0) {
            $u = $receipt->booking->bookingUnits->first()->propertyUnit;
            if ($u) {
                $unitNumber = $u->unit_number;
                if (stripos($u->entity_type, 'villa') !== false) {
                    $unitType = 'Villa';
                } elseif (stripos($u->entity_type, 'flat') !== false) {
                    $unitType = 'Flat';
                }
            }
        }

        $previousPaid = \App\Models\ReceiptVoucher::where('booking_id', $receipt->booking_id)
            ->where('id', '<', $receipt->id)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->sum('amount');

        $currentAmount = $receipt->amount;
        $totalAfter = $previousPaid + $currentAmount;
        $netPayable = $receipt->booking->net_payable ?? 0;

        $t1 = 16100;
        $t2 = max($t1, $netPayable * 0.25);

        $labels = [];

        if ($previousPaid < $t1) {
            $labels[] = 'Enrollment';
        }
        if ($totalAfter > $t1 && $previousPaid < $t2) {
            $labels[] = 'Allotment';
        }
        if ($totalAfter > $t2) {
            $labels[] = 'Premium';
        }

        $rawLabel = count($labels) > 0 ? implode(' + ', $labels) . ' Amount' : 'Amount';
        $installmentLabel = str_replace('+ Premium', '<br>+ Premium', $rawLabel);
    @endphp

    @foreach(['CUSTOMER COPY', 'OFFICE COPY'] as $index => $copyType)

    <div class="receipt-wrapper">
        <div class="copy-badge">{{ $copyType }}</div>

        @if ($receipt->company && $receipt->company->company_logo)
            <img src="{{ asset($receipt->company->company_logo) }}" class="watermark">
        @endif
        @if ($receipt->status === 'cancelled')
            <div class="cancelled-stamp">CANCELLED</div>
        @endif

        <div class="z-content">
            <div style="white-space: nowrap; overflow: hidden; text-align: center;">
                <x-print-header :company="$receipt->company" :branch="$receipt->branch" />
            </div>
        </div>

        <div class="z-content mt-2">
            @if ($receipt->receipt_type === 'Admission')
                <!-- ========================================== -->
                <!-- ADMISSION FEE RECEIPT                      -->
                <!-- ========================================== -->
                <div class="row align-items-center mb-2">
                    <div class="col-3">
                        <div style="font-size: 11px; margin-left: 10px;">Sr.No. <b class="ms-1 fs-6">{{ $receipt->admission_no }}</b></div>
                        <div class="bg-dark text-white px-2 py-1 mt-1" style="border-top-right-radius: 15px; border-bottom-right-radius: 15px; display: inline-block; font-size: 9px; font-weight: bold;">
                            Customer ID
                        </div>
                        <div class="capsule-border-left-flat mt-1 w-100" style="font-size: 11px; padding: 2px 5px;">
                            ABDPL - {{ str_replace('ABDPL-', '', $customerId) }}
                        </div>
                    </div>
                    <div class="col-6 text-center">
                        <div class="black-pill">ADMISSION FEE</div>
                    </div>
                    <div class="col-3 text-end">
                        <div class="d-flex justify-content-end align-items-end">
                            <span class="me-2 fw-bold" style="font-size: 11px;">Date</span>
                            <div class="date-grid">
                                <div class="d-col"><span class="d-label">D</span><span class="d-val">{{ $d1 }}</span></div>
                                <div class="d-col"><span class="d-label">D</span><span class="d-val">{{ $d2 }}</span></div>
                                <div class="d-col" style="border-left: 1.5px solid #000 !important;"><span class="d-label">M</span><span class="d-val">{{ $m1 }}</span></div>
                                <div class="d-col"><span class="d-label">M</span><span class="d-val">{{ $m2 }}</span></div>
                                <div class="d-col" style="border-left: 1.5px solid #000 !important;"><span class="d-label">Y</span><span class="d-val">{{ $y1 }}</span></div>
                                <div class="d-col"><span class="d-label">Y</span><span class="d-val">{{ $y2 }}</span></div>
                                <div class="d-col"><span class="d-label">Y</span><span class="d-val">{{ $y3 }}</span></div>
                                <div class="d-col"><span class="d-label">Y</span><span class="d-val">{{ $y4 }}</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="line-row mt-3">
                    <label>Project Name</label>
                    <div class="line-input text-center fs-6" style="width: 35%;">JANKI VILLA</div>
                    <label class="ms-2">Phase</label>
                    <div class="line-input flex-grow-1 text-center">{{ $phaseName }}</div>
                    <label class="ms-2">Pass Book No.</label>
                    <div class="capsule-border ms-1" style="min-width: 80px; text-align: center;">{{ $passbook }}</div>
                </div>

                <div class="line-row mt-2">
                    <label>Received with thanks from Shri/Smt.</label>
                    <div class="line-input flex-grow-1 text-uppercase">{{ $customerName }}</div>
                </div>

                <div class="line-row mt-2">
                    <label>the Sum of Rupees</label>
                    <div class="line-input text-uppercase" style="width: 55%; font-size: 12px; overflow: hidden; text-overflow: clip; white-space: nowrap;">{{ $amountInWords }}</div>
                    <label class="ms-2">By Cash/Chq. No.</label>
                    <div class="line-input flex-grow-1 text-center">
                        {{ $receipt->payment_mode === 'Cash' ? 'CASH' : $receipt->chq_no }}
                    </div>
                </div>

                <div class="line-row mt-2">
                    <label>Date</label>
                    <div class="line-input text-center" style="width: 20%;">{{ $bottomDate }}</div>
                    <label class="ms-2">Bank</label>
                    <div class="line-input text-center" style="width: 30%;">{{ $receipt->bank_name ?? '-' }}</div>
                    <label class="ms-2">UPI/NEFT/RTGS No.:</label>
                    <div class="line-input flex-grow-1 text-center">
                        {{ !in_array($receipt->payment_mode, ['Cash', 'Cheque']) ? $receipt->chq_no : '-' }}
                    </div>
                </div>

            @else
                <!-- ========================================== -->
                <!-- GENERAL RECEIPT (Payment Ack.)             -->
                <!-- ========================================== -->
                <div class="row align-items-center mb-2">
                    <div class="col-4">
                        <div class="bg-dark text-white px-2 py-1 mb-1" style="border-radius: 15px; display: inline-block; font-size: 10px; font-weight: bold;">
                            Customer ID
                        </div>
                        <div class="capsule-border-left-flat w-75 d-block" style="font-size: 11px; padding: 2px 5px;">
                            ABDPL - {{ str_replace('ABDPL-', '', $customerId) }}
                        </div>
                    </div>
                    <div class="col-4 text-center" style="line-height: 1;">
                        <div class="black-pill py-1">RECEIPT</div><br>
                        <span class="receipt-sub-text rounded" style="font-size: 9px;">✦ Payment Acknowledgement ✦</span>
                    </div>
                    <div class="col-4 text-end">
                        <div class="d-flex justify-content-end align-items-end mb-1 mt-1">
                            <span class="me-2 fw-bold" style="font-size: 11px;">Date</span>
                            <div class="date-grid">
                                <div class="d-col"><span class="d-label">D</span><span class="d-val">{{ $d1 }}</span></div>
                                <div class="d-col"><span class="d-label">D</span><span class="d-val">{{ $d2 }}</span></div>
                                <div class="d-col" style="border-left: 1.5px solid #000 !important;"><span class="d-label">M</span><span class="d-val">{{ $m1 }}</span></div>
                                <div class="d-col"><span class="d-label">M</span><span class="d-val">{{ $m2 }}</span></div>
                                <div class="d-col" style="border-left: 1.5px solid #000 !important;"><span class="d-label">Y</span><span class="d-val">{{ $y1 }}</span></div>
                                <div class="d-col"><span class="d-label">Y</span><span class="d-val">{{ $y2 }}</span></div>
                                <div class="d-col"><span class="d-label">Y</span><span class="d-val">{{ $y3 }}</span></div>
                                <div class="d-col"><span class="d-label">Y</span><span class="d-val">{{ $y4 }}</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-2 mb-2 align-items-end">
                    <div class="col-2"><label>Sr.No.</label> <span class="line-input w-50 text-center">{{ $receipt->receipt_no }}</span></div>
                    <div class="col-4 text-center">
                        <div class="capsule-border w-100 py-1 text-start ps-2">Passbook No.: <span class="ms-1 fs-6">{{ $passbook }}</span></div>
                    </div>
                    <div class="col-3 text-center">
                        <div class="capsule-border w-100 py-1 text-start ps-2">Plot No. <span class="ms-1">{{ $unitNumber }}</span></div>
                    </div>
                    <div class="col-3 text-end">
                        <div class="capsule-border w-100 py-1 text-start ps-2">Phase <span class="ms-1">{{ $phaseName }}</span></div>
                    </div>
                </div>

                <div class="row mt-2 mb-2 align-items-center">
                    <div class="col-5">
                        <div class="capsule-border w-100 py-1 fs-6 text-start ps-3">Project Name: <b>JANKI VILLA</b></div>
                    </div>
                    <div class="col-7">
                        <div class="capsule-border w-100 py-1 text-center d-flex justify-content-center align-items-center gap-2" style="font-size: 11px;">
                            <span>Unit type ☑</span>
                            <span>Plot <div class="check-box {{ $unitType == 'Plot' ? 'checked' : '' }}"></div></span>
                            <span>Villa <div class="check-box {{ $unitType == 'Villa' ? 'checked' : '' }}"></div></span>
                            <span>Flat <div class="check-box {{ $unitType == 'Flat' ? 'checked' : '' }}"></div></span>
                        </div>
                    </div>
                </div>

                <div class="line-row mt-2">
                    <label>Received with thanks from Shri/Smt.</label>
                    <div class="line-input flex-grow-1 text-uppercase">{{ $customerName }}</div>
                </div>

                <div class="line-row mt-2">
                    <label>the Sum of Rupees (in words)</label>
                    <div class="line-input flex-grow-1 text-uppercase" style="font-size: 12px;">{{ $amountInWords }}</div>
                </div>

                <div class="line-row mt-2">
                    <label>Installment of</label>
                    <div class="line-input" style="width: 35%; white-space: normal; line-height: 1.1; font-size: 10px;">
                        {!! $installmentLabel !!}
                    </div>
                    <label class="ms-2">By Cash/Chq. No.:</label>
                    <div class="line-input text-center" style="width: 15%;">{{ $receipt->payment_mode === 'Cash' ? 'CASH' : $receipt->chq_no }}</div>
                    <label class="ms-2">Date</label>
                    <div class="line-input flex-grow-1 text-center">{{ $bottomDate }}</div>
                </div>

                <div class="line-row mt-2 mb-1">
                    <label>Bank</label>
                    <div class="line-input text-center" style="width: 45%;">{{ $receipt->bank_name ?? '-' }}</div>
                    <label class="ms-2">UPI/NEFT/RTGS No.:</label>
                    <div class="line-input flex-grow-1 text-center">{{ !in_array($receipt->payment_mode, ['Cash', 'Cheque']) ? $receipt->chq_no : '-' }}</div>
                </div>
            @endif

            <!-- ========================================== -->
            <!-- COMMON AMOUNT & SIGNATURES SECTION         -->
            <!-- ========================================== -->
            <div class="d-flex justify-content-between align-items-end mt-2">
                <div style="width: 35%;">
                    <div class="amount-box-wrapper">
                        <div class="amount-left">
                            @if ($receipt->receipt_type === 'Admission')
                                <span class="text-white" style="font-family: Arial, sans-serif; font-size: 24px;">₹</span>
                            @else
                                <div style="line-height: 1; text-align: center;">
                                    <div style="font-size: 11px;">Amount</div>
                                    <div style="font-size: 8px; font-weight: normal;">(In Figures)</div>
                                </div>
                                <span class="text-white" style="font-family: Arial, sans-serif; font-size: 24px;">₹</span>
                            @endif
                        </div>
                        <div class="amount-right text-dark">
                            {{ number_format($receipt->amount, 0) }}/-
                        </div>
                    </div>
                    <div style="font-size: 8px; font-weight: bold; margin-top: 2px; margin-left: 15px;">CHEQUES ARE SUBJECT TO REALISATION</div>
                </div>

                <div class="d-flex justify-content-end" style="width: 65%; gap: 30px; padding-right: 5mm;">
                    <div class="text-center" style="width: 40%;">
                        <div style="height: 40px;"></div> <!-- Reduced height for signatures -->
                        <div style="font-size: 11px; font-weight: bold; padding-top: 4px; border-top: 1.5px solid #000 !important;">
                            Authorised Signatory
                        </div>
                    </div>
                    <div class="text-center" style="width: 60%;">
                        <div style="font-size: 9px; font-weight: bold; margin-bottom: 25px; text-align: right; overflow: hidden; white-space: nowrap;">
                            For :- {{ strtoupper($receipt->company->company_name ?? 'AMITABH BUILDERS & DEVELOPERS PVT. LTD.') }}
                        </div>
                        <div style="font-size: 11px; font-weight: bold; padding-top: 4px; border-top: 1.5px solid #000 !important;">
                            Managing Director
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($index === 0)
        <div class="cut-line">
            ✂ - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -
        </div>
    @endif

    @endforeach

    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>