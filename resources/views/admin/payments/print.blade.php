<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Receipt #{{ $receipt->receipt_no ?? $receipt->admission_no }}</title>
    <style>
        /* 🟢 STRICT A4 HEIGHTS 🟢 */
        body,
        html {
            font-family: Arial, sans-serif;
            color: #000;
            background: #fff;
            font-size: 11px;
            margin: 0;
            padding: 0;
            height: 100%;
        }

        .page-container {
            padding: 5mm;
            height: 100%;
            box-sizing: border-box;
        }

        .receipt-wrapper {
            width: 100%;
            height: 130mm;
            border: 1.5px solid #000;
            padding: 12px 14px;
            position: relative;
            box-sizing: border-box;
            z-index: 1;
        }

        .cut-separator {
            text-align: center;
            margin: 6mm 0;
            position: relative;
        }

        .copy-badge {
            position: absolute;
            top: -10px;
            right: 30px;
            background: #fff;
            padding: 0 10px;
            font-weight: 900;
            border: 1.5px solid #000;
            border-radius: 4px;
            font-size: 10px;
            letter-spacing: 0.5px;
            z-index: 10;
        }

        .pill-dark {
            background-color: rgb(100, 77, 226);
            color: #fff;
            border-radius: 20px;
            padding: 3px 18px;
            font-size: 16px;
            font-weight: 900;
            display: inline-block;
            letter-spacing: 1px;
        }

        .pill-sub {
            background-color: rgb(100, 77, 226);
            color: #fff;
            font-size: 10px;
            font-weight: bold;
            padding: 2px 12px;
            border-radius: 8px;
            display: inline-block;
            margin-top: 2px;
        }

        .capsule-sq {
            border: 1.5px solid #000;
            border-radius: 12px;
            padding: 4px 8px;
            display: inline-block;
            font-weight: bold;
            font-size: 11px;
        }

        .date-grid {
            border: 1.5px solid #000;
            border-radius: 4px;
            border-collapse: separate;
            border-spacing: 0;
            display: inline-table;
            background: #fff;
        }

        .date-grid td {
            border-right: 1px solid #000;
            padding: 3px 6px;
            text-align: center;
            font-size: 12px;
            font-weight: bold;
        }

        .date-grid td:last-child {
            border-right: none;
        }

        table {
            position: relative;
            z-index: 2;
            width: 100%;
            border-collapse: collapse;
        }

        .amount-tbl {
            border: 2px solid #000;
            border-collapse: collapse;
            width: 100%;
        }

        .amt-left {
            background-color: rgb(100, 77, 226);
            color: #fff;
            padding: 5px 5px;
            text-align: right;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .amt-right {
            padding: 5px 15px;
            font-size: 20px;
            font-weight: bold;
            background-color: #fff;
            color: #000;
            text-align: center;
        }

        table.content-table {
            margin-top: 15px;
        }

        table.content-table td {
            vertical-align: bottom;
            font-size: 11px;
        }

        .line-val {
            border-bottom: 1.5px solid #000;
            font-weight: bold;
            padding-left: 6px;
            font-size: 12px;
        }

        .line-val-center {
            border-bottom: 1.5px solid #000;
            font-weight: bold;
            text-align: center;
            padding: 0 10px;
            font-size: 12px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .watermark {
            position: absolute;
            top: 25%;
            left: 15%;
            width: 70%;
            opacity: 0.25;
            z-index: 0;
            pointer-events: none;
        }

        /* 🔥 FIX: Tick mark style for digital payments 🔥 */
        .pay-opts span {
            display: inline-block;
            text-align: center;
            width: 45px;
        }

        .pay-opts small {
            display: block;
            font-size: 10px;
            line-height: 0.8;
        }

        .pay-opts .checked-tick {
            font-size: 12px;
            font-weight: bold;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 5mm;
            }

            body {
                height: 100vh;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>

<body>
    <div class="page-container">
        @php
            // Currency Function
            $amountToWords = function ($number) {
                $no = floor($number);
                $point = round($number - $no, 2) * 100;
                $hundred = null;
                $digits_1 = strlen($no);
                $i = 0;
                $str = [];
                $words = [
                    '0' => '',
                    '1' => 'One',
                    '2' => 'Two',
                    '3' => 'Three',
                    '4' => 'Four',
                    '5' => 'Five',
                    '6' => 'Six',
                    '7' => 'Seven',
                    '8' => 'Eight',
                    '9' => 'Nine',
                    '10' => 'Ten',
                    '11' => 'Eleven',
                    '12' => 'Twelve',
                    '13' => 'Thirteen',
                    '14' => 'Fourteen',
                    '15' => 'Fifteen',
                    '16' => 'Sixteen',
                    '17' => 'Seventeen',
                    '18' => 'Eighteen',
                    '19' => 'Nineteen',
                    '20' => 'Twenty',
                    '30' => 'Thirty',
                    '40' => 'Forty',
                    '50' => 'Fifty',
                    '60' => 'Sixty',
                    '70' => 'Seventy',
                    '80' => 'Eighty',
                    '90' => 'Ninety',
                ];
                $digits = ['', 'Hundred', 'Thousand', 'Lakh', 'Crore'];
                while ($i < $digits_1) {
                    $divider = $i == 2 ? 10 : 100;
                    $number = floor($no % $divider);
                    $no = floor($no / $divider);
                    $i += $divider == 10 ? 1 : 2;
                    if ($number) {
                        $str[] =
                            $number < 21
                                ? $words[$number] . ' ' . $digits[$i / 2]
                                : $words[floor($number / 10) * 10] . ' ' . $words[$number % 10] . ' ' . $digits[$i / 2];
                    } else {
                        $str[] = null;
                    }
                }
                $str = array_reverse($str);
                $result = implode(' ', array_filter($str));
                $points = $point ? ' And ' . $words[$point / 10] . ' ' . $words[($point = $point % 10)] . ' Paise' : '';
                return ucwords(strtolower(trim($result . $points))) . ' Only';
            };

            $amountInWords = $amountToWords($receipt->amount);

            $rDate = \Carbon\Carbon::parse($receipt->receipt_date);
            $d1 = substr($rDate->format('d'), 0, 1);
            $d2 = substr($rDate->format('d'), 1, 1);
            $m1 = substr($rDate->format('m'), 0, 1);
            $m2 = substr($rDate->format('m'), 1, 1);
            $y1 = substr($rDate->format('Y'), 0, 1);
            $y2 = substr($rDate->format('Y'), 1, 1);
            $y3 = substr($rDate->format('Y'), 2, 1);
            $y4 = substr($rDate->format('Y'), 3, 1);

            $custObj = $receipt->booking->customer ?? $receipt->customer;
$customerName = strtoupper($custObj->customer_name ?? 'XXXX');
$customerCode = $custObj->customer_code ?? 'XXXX';
           // 🔥 NAYA PASSBOOK DISPLAY LOGIC 🔥
      // 🔥 Direct vs Booked Project & Phase Logic 🔥
            $isDirectReceipt = ($receipt->is_direct == 1 || empty($receipt->booking_id));

            $projectObj = $isDirectReceipt
                ? $receipt->project
                : ($receipt->booking->project ?? $receipt->project);

            $phaseObj = $isDirectReceipt
                ? $receipt->phase
                : ($receipt->booking->phase ?? $receipt->phase);

            // 🔥 PASSBOOK DISPLAY LOGIC 🔥
            $rawPassbook = $receipt->passbook_no ?? '';
            $projCode = $projectObj->project_code ?? '';
            $passbookDisplay = !empty($rawPassbook)
                ? (!empty($projCode) ? strtoupper($projCode) . '/' . $rawPassbook : $rawPassbook)
                : '';

            // 🔥 Phase null rahega toh hide hoga, Project by default Janki Villa 🔥
            $phaseName = $phaseObj->phase_name ?? '';
            $projectName = $projectObj->project_name ?? 'JANKI VILLA';
            // Base values
            $rawMode = strtoupper($receipt->payment_mode);
            $chqNoValue = !empty($receipt->chq_no) ? $receipt->chq_no : 'XXXX';
            $bottomDate = !empty($receipt->chq_date)
                ? \Carbon\Carbon::parse($receipt->chq_date)->format('d/m/Y')
                : 'XXXX';

            // Banks
            $senderBankDisplay = !empty($receipt->sender_bank) ? strtoupper($receipt->sender_bank) : 'XXXX';
            // 🔥 FIX: Defined $receiverBankDisplay here to solve the "Undefined variable" error
            $receiverBankDisplay = !empty($receipt->bank_name) ? strtoupper($receipt->bank_name) : 'XXXX';
            $bankDisplay = !empty($receipt->bank_name) ? strtoupper($receipt->bank_name) : 'XXXX'; // Added back $bankDisplay if needed in fallback logic.

            // Display Labels
            $isUpiFam = in_array($rawMode, ['NEFT', 'RTGS', 'IMPS', 'UPI']);

            if ($rawMode === 'CASH') {
                $paymentModeLabel = 'By Cash';
                $modeDisplay = 'XXXX';
            } elseif ($rawMode === 'CHEQUE') {
                $paymentModeLabel = 'By Cheque No.:';
                $modeDisplay = strtoupper($chqNoValue);
            } else {
                $paymentModeLabel = 'By Cash/Chq. No.:';
                $modeDisplay = 'XXXX';
            }

            $unitType = 'Plot';
            $unitNumber = '';
            if ($receipt->booking && $receipt->booking->bookingUnits->count() > 0) {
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

            if (!empty($combinedUnitNumbers)) {
                $unitNumber = $combinedUnitNumbers;
            }

            $copiesToPrint = isset($copyTypes) ? $copyTypes : ['OFFICE COPY', 'CUSTOMER COPY'];

            $logoSrc = '';
            if (!empty($receipt->company->company_logo)) {
                $logoPath = public_path($receipt->company->company_logo);
                if (file_exists($logoPath)) {
                    $type = pathinfo($logoPath, PATHINFO_EXTENSION);
                    $logoSrc = 'data:image/' . $type . ';base64,' . base64_encode(file_get_contents($logoPath));
                } else {
                    $logoSrc = asset($receipt->company->company_logo);
                }
            }

            $compCode = $receipt->company->company_code ?? 'CMP';
            $branchCode = $receipt->branch ? $receipt->branch->branch_code : 'H';
            $rawSerial = $receipt->receipt_type === 'Admission' ? $receipt->admission_no : $receipt->receipt_no;
            $formattedSrNo = $compCode . '-' . $branchCode . '/' . $rawSerial;

            $rawType = $receipt->receipt_type ?? '';
            if (strtoupper($rawType) === 'ADMISSION') {
                $rawLabel = 'ADMISSION AMOUNT';
            } else {
                $typesArray = array_filter(array_map('trim', explode('+', $rawType)));
                if (count($typesArray) > 1) {
                    $formattedTypes = array_map(function ($t) {
                        return strtoupper($t) . ' AMT.';
                    }, $typesArray);
                    $rawLabel = implode(' + ', $formattedTypes);
                } else {
                    $rawLabel = strtoupper($rawType) . ' AMOUNT';
                }
            }
        @endphp

        @foreach ($copiesToPrint as $index => $copyType)
            <div class="receipt-wrapper">
                <div class="copy-badge">{{ $copyType }}</div>

                @if ($logoSrc)
                    <img src="{{ $logoSrc }}" class="watermark">
                @endif

                <div style="text-align: center; margin-bottom: 14px;">
                    <x-print-header :company="$receipt->company" :branch="$receipt->branch" />
                </div>

                <table width="100%">
                    <tr>
                        <td width="30%" valign="top">
                            <div
                                style="background-color: rgb(100, 77, 226); color: #fff; font-size: 10px; padding: 3px 10px; border-radius: 10px; display: inline-block; font-weight: bold; -webkit-print-color-adjust: exact; print-color-adjust: exact;">
                                Customer Code</div>
                            <div style="margin-top: 5px;">
                                <div class="capsule-sq" style="min-width: 130px;">ABDPL -
                                    {{ str_replace('ABDPL-', '', $customerCode) }}</div>
                            </div>
                        </td>
                        <td width="40%" align="center" valign="top">
                            <div class="pill-dark">
                                {{ $receipt->receipt_type === 'Admission' ? 'ADMISSION FEE' : 'RECEIPT' }}</div><br>
                            @if ($receipt->receipt_type !== 'Admission')
                                <div class="pill-sub">
                                    ✦ Payment Acknowledgement ✦
                                  
                                </div>
                            @endif
                        </td>
                        <td width="30%" align="right" valign="top">
                            <table cellpadding="0" cellspacing="0" style="display: inline-table; width: auto;">
                                <tr>
                                    <td valign="middle" style="padding-right: 8px; font-weight: bold; font-size: 12px;">
                                        Date</td>
                                    <td>
                                        <table class="date-grid" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td>{{ $d1 }}</td>
                                                <td>{{ $d2 }}</td>
                                                <td>{{ $m1 }}</td>
                                                <td>{{ $m2 }}</td>
                                                <td>{{ $y1 }}</td>
                                                <td>{{ $y2 }}</td>
                                                <td>{{ $y3 }}</td>
                                                <td>{{ $y4 }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            <table width="100%" style="margin-top: 18px;" cellpadding="0" cellspacing="0">
                <tr>
                    <td width="26%" valign="bottom" style="font-size: 12px; white-space: nowrap;">
                        Sr.No. &nbsp; <span style="border-bottom: 1.5px solid #000; font-weight: bold; display: inline-block; width: 68%; text-align: center; font-size: 13px;">{{ $formattedSrNo }}</span>
                    </td>
                    <td width="22%" align="center">
                        <!-- 🔥 Passbook display variable updated 🔥 -->
                        @if (!empty($passbookDisplay)) 
                            <div class="capsule-sq" style="border-radius: 20px;">Passbook No. -&nbsp; {{ $passbookDisplay }}</div> 
                        @endif
                    </td>
                    <td width="24%" align="center">
                        <!-- 🔥 Plot abhi bhi 10% payment threshold par hi dikhega 🔥 -->
                        @if ($showPlotPassbook) 
                            <div class="capsule-sq" style="border-radius: 20px;">Plot No. -&nbsp; {{ $unitNumber }}</div> 
                        @endif
                    </td>
                   <td width="28%" align="right">
    @if (!empty($phaseName))
        <div class="capsule-sq" style="border-radius: 20px;">Phase -&nbsp; {{ strtoupper($phaseName) }}</div>
    @endif
</td>
                </tr>
            </table>

                <table width="100%" style="margin-top: 18px;" cellpadding="0" cellspacing="0">
                    <tr>
                        <td width="55%">
                            <div class="capsule-sq"
                                style="width: 90%; padding: 5px 12px; font-size: 12px; border-radius: 20px;">Project
                                Name- <b>{{ strtoupper($projectName) }}</b></div>
                        </td>
                        <td width="45%" align="right">
                            <div class="capsule-sq" style="font-size: 10px; padding: 5px 12px; border-radius: 20px;">
                                Unit type ☑ &nbsp;&nbsp;
                                Plot {!! $unitType == 'Plot' ? '☑' : '☐' !!} &nbsp;&nbsp;
                                Villa {!! $unitType == 'Villa' ? '☑' : '☐' !!} &nbsp;&nbsp;
                                Flat {!! $unitType == 'Flat' ? '☑' : '☐' !!}
                            </div>
                        </td>
                    </tr>
                </table>

                <table class="content-table" style="margin-top: 18px;" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="width: 200px;">Received with thanks from Shri/Smt.</td>
                        <td class="line-val-center">{{ $customerName }}</td>
                    </tr>
                </table>

                <table class="content-table" style="margin-top: 18px;" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="width: 160px;">the Sum of Rupees (in words)</td>
                        <td class="line-val-center" style="font-size: 11px;">{{ $amountInWords }}</td>
                    </tr>
                </table>

                <table class="content-table" style="margin-top: 18px;" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="width: 75px;">Installment of</td>
                        <td class="line-val"
                            style="text-align: center; font-size: 9.5px; line-height: 1.25; padding-bottom: 2px; white-space: normal; word-wrap: break-word;">
                            {{ $rawLabel }}</td>
                        <td style="width: 115px; text-align: right; padding-right: 6px;">{{ $paymentModeLabel }}</td>
                        <td class="line-val" style="text-align: center; width: 110px;">{{ $modeDisplay }}</td>
                        <td style="width: 35px; text-align: right; padding-right: 6px;">Date</td>
                        <td class="line-val" style="text-align: center; width: 90px;">{{ $bottomDate }}</td>
                    </tr>
                </table>

                <!-- 🔥 BANK DETAILS LOGIC (FIXED WIDTHS & INLINE TICK MARK) 🔥 -->
                @if ($rawMode === 'CASH')
                    <table class="content-table" style="margin-top: 18px;" cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="width: 20px; ">Bank</td>
                           <td class="line-val" style="text-align: center; width: 160px;">XXXX</td>
                        </tr>
                    </table>
                @else
                    <table class="content-table" style="margin-top: 18px; width: 100%;" cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="width: 75px;">{{ $rawMode === 'CHEQUE' ? "Cheque's Bank" : "Sender's Bank" }}
                            </td>
                            <td class="line-val" style="text-align: center; width: 130px;">{{ $senderBankDisplay }}
                            </td>

                            @if ($rawMode === 'CHEQUE')
                                @if ($copyType === 'OFFICE COPY')
                                    <td style="width: 100px; text-align: right; padding-right: 6px;">Receiver's Bank
                                    </td>
                                    <td class="line-val" style="text-align: center; width: 180px;">
                                        {{ $receiverBankDisplay }}</td>
                                @else
                                    <td style="width: 140px; text-align: right; padding-right: 6px;">UPI/NEFT/RTGS/IMPS
                                        No.:</td>
                                    <td class="line-val" style="text-align: center; width: 140px;">XXXX</td>
                                @endif
                                <td style="width: auto;"></td> <!-- remaining space filler -->
                            @else
                                @if ($copyType === 'OFFICE COPY')
                                    <td style="width: 95px; text-align: right; padding-right: 6px;">Receiver's Bank
                                    </td>
                                    <td class="line-val" style="text-align: center; width: 120px;">
                                        {{ $receiverBankDisplay }}</td>
                                @else
                                    <td style="width: 95px; text-align: right; padding-right: 6px;"></td>
                                    <td class="line-val"
                                        style="text-align: center; width: 120px; border-bottom: none;"></td>
                                @endif
                                <td
                                    style="width: 140px; text-align: right; padding-right: 6px; vertical-align: bottom;">
                                    <!-- Simple Inline Table for Ticks -->
                                    <table cellpadding="0" cellspacing="0"
                                        style="display: inline-table; font-size: 9px; margin-bottom: 2px;">
                                        <tr style="position: absolute; margin-top:-11px; ">
                                            <td align="center" style="padding: 0 3px; line-height: 1;">UPI<br><span
                                                    style="font-size: 12px; font-weight: bold;">{!! $rawMode == 'UPI' ? '✓' : '&nbsp;' !!}</span>
                                            </td>
                                            <td align="center" style="padding: 0 3px; line-height: 1;">NEFT<br><span
                                                    style="font-size: 12px; font-weight: bold;">{!! $rawMode == 'NEFT' ? '✓' : '&nbsp;' !!}</span>
                                            </td>
                                            <td align="center" style="padding: 0 3px; line-height: 1;">RTGS<br><span
                                                    style="font-size: 12px; font-weight: bold;">{!! $rawMode == 'RTGS' ? '✓' : '&nbsp;' !!}</span>
                                            </td>
                                            <td align="center" style="padding: 0 3px; line-height: 1;">IMPS<br><span
                                                    style="font-size: 12px; font-weight: bold;">{!! $rawMode == 'IMPS' ? '✓' : '&nbsp;' !!}</span>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td class="line-val" style="text-align: center; width: 120px;">
                                    {{ strtoupper($chqNoValue) }}</td>
                            @endif
                        </tr>
                    </table>
                @endif

                <table width="100%" style="margin-top: 25px;" cellpadding="0" cellspacing="0">
                    <tr>
                        <td width="38%" valign="bottom">
                            <table class="amount-tbl" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td class="amt-left">
                                        <div style="font-size: 12px; line-height: 1;">Amount <span
                                                style="font-size: 9px; font-weight: normal; margin-top: 2px;">(In
                                                Figures)</span></div>
                                        <div style="font-size: 16px; margin-top: 4px; font-family: DejaVu Sans;">₹
                                        </div>
                                    </td>
                                    <td class="amt-right">{{ number_format($receipt->amount, 0) }}/-</td>
                                </tr>
                            </table>
                            <div style="font-size: 9px; font-weight: bold; margin-top: 6px; text-align: center;">ALL PAYMENTS ARE SUBJECT TO
                                REALISATION</div>
                        </td>

                        <td width="62%" valign="bottom" align="right">
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td width="50%" align="center" valign="bottom" style="padding-bottom: 5px;">
                                        @php
                                            $initiatorName = \Illuminate\Support\Facades\DB::table('adm_regist')
                                                ->where('member_id', $receipt->created_by)
                                                ->value('full_name');
                                            $displayInitiator = $initiatorName
                                                ? $initiatorName . ' (' . $receipt->created_by . ')'
                                                : $receipt->created_by;
                                        @endphp
                                        <div
                                            style="font-weight: bold; font-size: 11px; margin-bottom: 3px; color: #333; text-transform: uppercase;">
                                            {{ $displayInitiator }}
                                        </div>
                                        <div
                                            style="border-top: 1.5px solid #000; padding-top: 4px; font-weight: bold; font-size: 11px; width: 85%;">
                                            PREPARED BY
                                        </div>
                                    </td>
                                    <td width="50%" align="center" valign="bottom" style="padding-bottom: 5px;">
                                        <div
                                            style="font-weight: bold; font-size: 11px; margin-bottom: 3px; color: #333; text-transform: uppercase;">
                                            &nbsp;
                                        </div>
                                        <div
                                            style="border-top: 1.5px solid #000; padding-top: 4px; font-weight: bold; font-size: 11px; width: 85%;">
                                            VERIFIED & AUTHORIZED BY
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>

            @if ($index === 0 && count($copiesToPrint) > 1)
                <div class="cut-separator">
                    <span
                        style="background: #fff; padding: 0 10px; font-size: 14px; position: relative; top: 10px; color: #555;">✂</span>
                    <hr style="border: 1px dashed #aaa; margin: 0 0 30px 0;">
                </div>
            @endif
        @endforeach
    </div>

    @if (!isset($isPdf))
        <script>
            window.onload = function() {
                window.print();
            }
        </script>
    @endif
</body>

</html>
