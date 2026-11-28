<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Booking {{ $booking->status == 'confirmed' ? 'Receipt' : 'Summary' }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #000; margin: 10px; padding: 0; }
        .watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: -1; text-align: center; opacity: 0.07; }
        .watermark img { width: 400px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 4px; margin-bottom: 8px; }
        th, td { border: 1px solid #000; padding: 4px 6px; vertical-align: middle; }
        th { background-color: #e9ecef; font-weight: bold; text-align: left; font-size: 10px; text-transform: uppercase; }
        
        .box-title { background-color: #1A365D; color: #fff; font-weight: bold; padding: 5px 8px; text-align: left; text-transform: uppercase; font-size: 11px; margin-bottom: 0; margin-top: 12px; }
        .status-badge { display: inline-block; padding: 4px 10px; font-weight: bold; font-size: 11px; color: #fff; border-radius: 3px; }
        .status-confirmed { background-color: #198754; }
        .status-pending { background-color: #fd7e14; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
 
    </style>
</head>
<body>

    @php
        $rupeeSym = '<span style="font-family: DejaVu Sans;">₹</span>';
    @endphp

    <div class="watermark">
        @if (!empty($booking->company->company_logo))
            <img src="{{ public_path($booking->company->company_logo) }}" alt="Watermark">
        @endif
    </div>

   <!-- HEADER SECTION -->
    <table style="width: 100%; border: none; table-layout: fixed;">
        <tr>
            <td style="width: 25%; text-align: center; border: none; padding: 0;">
                @if (!empty($booking->company->company_logo))
                    @php
                        $logoPath = public_path($booking->company->company_logo);
                        $logoSrc = file_exists($logoPath) ? 'data:image/' . pathinfo($logoPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($logoPath)) : '';
                    @endphp
                    @if($logoSrc)
                        <!-- Logo ki width thodi badha di hai -->
                        <img src="{{ $logoSrc }}" style="width: 100%; max-height: 80px; object-fit: contain;">
                    @endif
                @endif
                <!-- ISO Yahan Add Kiya -->
                @if($booking->company->iso_no)
                <div style="font-size: 8px; font-weight: bold; margin-top: 4px; color: #dc3545;">
                    {{ '(An ISO ' . ($booking->company->iso_no) . ' Certified)' }}

                </div>
                 @endif
            </td>

            <td style="width: 75%; text-align: center; border: none;">
                <!-- Company Name BOLD kar diya hai aur size thoda badha diya hai -->
                <div style="font-size: 21px; font-weight: 900; color: #000; margin-bottom: 4px;">
                    {{ strtoupper($booking->company->company_name ?? 'COMPANY NAME') }}
                </div>
                <!-- CIN Yahan Add Kiya -->
                <div style="font-size: 10px; font-weight: bold; margin-bottom: 5px;">
                    <span style="background-color: #dc3545; color: #fff; padding: 2px 4px; border-radius: 2px;">
                        CIN NO. : {{ $booking->company->cin_no ?? 'U43299BR2024PTC072712' }}
                    </span>
                </div>
                <div style="font-size: 10px; line-height: 1.3; color: #000;">
                    <strong>H.O. :</strong> {{ $booking->company->address ?? '' }}<br>
                    @if ($booking->branch && $booking->branch->branch_location)
                        <strong>B.O. :</strong> {{ $booking->branch->branch_location }}<br>
                    @endif
                    <strong>Contact No.:</strong> {{ $booking->branch->phone ?? ($booking->company->phone ?? 'N/A') }} 
                    | <strong>Whatsapp:</strong> {{ $booking->branch->whatsapp ?? ($booking->company->whatsapp_no ?? 'N/A') }} 
                    | <strong>Website:</strong> {{ $booking->company->website ?? 'www.jankivilla.com' }}
                </div>
            </td>
        </tr>
    </table>

    <hr style="border: none; border-top: 2px solid #000; margin: 8px 0;">

    <!-- TITLE & STATUS -->
    <table style="width: 100%; border: none; margin-bottom: 6px;">
        <tr>
            <td style="width: 55%; border: none; font-size: 14px; font-weight: bold;">
                <u>{{ $booking->status == 'confirmed' ? 'BOOKING CONFIRMATION RECEIPT' : 'BOOKING REQUEST SUMMARY' }}</u>
            </td>
            <td style="width: 45%; border: none; text-align: right;">
                <span class="status-badge {{ $booking->status == 'confirmed' ? 'status-confirmed' : 'status-pending' }}">
                    STATUS: {{ strtoupper($booking->status == 'confirmed' ? 'CONFIRMED' : 'LOCKED (PENDING)') }}
                </span>
            </td>
        </tr>
    </table>

    <!-- 1. CUSTOMER DETAILS -->
    <div class="box-title">1. Customer Information</div>
    <table>
        @php
            $allCustomerIds = [$booking->customer_id];
            if (!empty($booking->co_applicant_ids)) {
                $coAppIds = is_string($booking->co_applicant_ids) ? json_decode($booking->co_applicant_ids, true) : $booking->co_applicant_ids;
                if(is_array($coAppIds)) {
                    foreach ($coAppIds as $cid) {
                        $cleanId = trim($cid, ' "\[\]');
                        if (is_numeric($cleanId)) $allCustomerIds[] = (int) $cleanId;
                    }
                }
            }
            $allCustomers = \App\Models\Customer::whereIn('id', array_unique($allCustomerIds))->get();
            
            // Generate full address
            $custAddress = $booking->customer->address ?? '';
            $custDist = $booking->customer->district ? ', Dist: ' . $booking->customer->district : '';
            $custState = $booking->customer->state ? ', ' . $booking->customer->state : '';
            $custPin = $booking->customer->pincode ? ' - ' . $booking->customer->pincode : '';
            $fullAddress = trim($custAddress . $custDist . $custState . $custPin, ', ');
            if(empty($fullAddress)) {
                $fullAddress = 'N/A';
            }
        @endphp
        
        <tr>
            <th style="width: 22%;">Customer Name</th>
            <td style="width: 28%; font-weight: bold;">
                @foreach($allCustomers as $c)
                    {{ strtoupper($c->customer_name) }}@if(!$loop->last)<br>@endif
                @endforeach
            </td>
            <th style="width: 22%;">Customer ID / Code</th>
            <td style="width: 28%; font-weight: bold; color: #0d6efd;">
                @foreach($allCustomers as $c)
                    {{ $c->customer_id }} ({{ $c->customer_code }})@if(!$loop->last)<br>@endif
                @endforeach
            </td>
        </tr>
        <tr>
            <th>Mobile Number</th>
            <td>{{ $booking->customer->customer_mobile ?? 'N/A' }}</td>
            <th>Email Address</th>
            <td>{{ $booking->customer->customer_email ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Full Address</th>
            <td colspan="3">{{ $fullAddress }}</td>
        </tr>
    </table>

    <!-- 2. PROJECT & OVERVIEW -->
    <div class="box-title">2. Project & Booking Overview</div>
    <table>
        <tr>
            <th style="width: 22%;">Project & Phase</th>
            <td style="width: 28%; font-weight: bold;">{{ $booking->project->project_name ?? 'N/A' }} ({{ $booking->phase->phase_name ?? 'N/A' }})</td>
            <th style="width: 22%;">Booking Date</th>
            <td style="width: 28%;">{{ \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') }}</td>
        </tr>
        <tr>
            <th>Passbook Number</th>
            <td style="font-weight: bold; color: #1A365D;">{{ $booking->passbook_no ?? 'XXXX' }}</td>
            <th>Total Req. Area</th>
            <td style="font-weight: bold; color: #dc3545;">{{ number_format((float)$booking->total_area, 2) }} Sq.Ft.</td>
        </tr>
        {{-- <tr>
            <th>Passbook Number</th>
            <td colspan="3" style="font-weight: bold; color: #1A365D;">{{ $booking->passbook_no ?? 'XXXX' }}</td>
        </tr> --}}
    </table>

    <!-- 3. DETAILED ALLOTTED UNITS BREAKDOWN -->
    <div class="box-title">3. Allotted Plot(s) / Unit(s) Breakdown</div>
    <table>
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">#</th>
                <th style="width: 15%;">Unit / Plot No.</th>
                <th style="width: 15%; text-align: center;">Area</th>
                <th style="width: 18%; text-align: right;">Base Rate ({!! $rupeeSym !!})</th>
                <th style="width: 25%;">Additional Charges</th>
                <th style="width: 22%; text-align: right;">Final Total ({!! $rupeeSym !!})</th>
            </tr>
        </thead>
    <tbody>
            @php 
                // 🔴 10% Payment & Pending Status Check Logic (Ultra Secure) 🔴
                $totalPaidTillNow = \Illuminate\Support\Facades\DB::table('receipt_vouchers')
                    ->where('booking_id', $booking->id)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled')
                    ->sum('amount');
                
                $netPayable = (float) ($booking->net_payable ?? 0);
                $paid = (float) $totalPaidTillNow;
                
                // Condition 1: Plot tabhi dikhega jab paid amount 10% ya usse zyada ho
                $showActualPlot = ($netPayable > 0 && $paid >= ($netPayable * 0.10));

                // Condition 2: Agar booking ka status 'pending' hai, toh plot kisi bhi haal me nahi dikhega
                if ($booking->status === 'pending') {
                    $showActualPlot = false;
                }

                $totalUnitArea = 0; 
                $grandTotalValue = 0;
            @endphp

            @if($booking->booking_type === 'token' && $booking->bookingUnits->isEmpty())
                <tr>
                    <td class="text-center">1</td>
                    <td style="font-weight: bold; color: #0d6efd;">
                        <!-- Token Plot Masking -->
                        {{ $showActualPlot ? ($booking->temp_plot ?? 'Token Plot') : 'XXXX' }}
                    </td>
                    <td class="text-center">{{ number_format((float)$booking->total_area, 2) }}</td>
                    <td class="text-right">-</td>
                    <td>-</td>
                    <td class="text-right" style="font-weight: bold;">Rs. {{ number_format((float)$booking->base_amount, 2) }}</td>
                </tr>
            @else
                @foreach($booking->bookingUnits as $idx => $bu)
                    @php
                        $unit = $bu->propertyUnit;
                        
                        // 🔴 Masking Applied Here 🔴
                        if ($showActualPlot) {
                            $unitNo = $unit ? $unit->unit_number : 'N/A';
                            $isSliced = ($unit && $unit->is_sliced) ? ' (Sliced)' : '';
                        } else {
                            $unitNo = 'XXXX';
                            $isSliced = '';
                        }

                        $totalUnitArea += (float) $bu->area_taken;
                        
                        // Base Calculation
                        $baseCost = (float)$bu->area_taken * (float)$bu->rate_applied;
                        $addChargeHtml = '';
                        $totalAddCharge = 0;
                        
                        // DB se Additional Charges nikalna
                        if ($unit && !empty($unit->charge_ids)) {
                            $cIds = is_string($unit->charge_ids) ? json_decode($unit->charge_ids, true) : $unit->charge_ids;
                            if(is_array($cIds) && count($cIds) > 0) {
                                $charges = \App\Models\PropertyCharge::whereIn('id', $cIds)->get();
                                foreach($charges as $chg) {
                                    $amt = ($baseCost * $chg->charge_percentage) / 100;
                                    $totalAddCharge += $amt;
                                    $addChargeHtml .= '<div><span style="font-size:9px;">' . $chg->charge_name . ' (' . $chg->charge_percentage . '%)</span><br><b>+ ' . (isset($rupeeSym) ? $rupeeSym : 'Rs.') . ' ' . number_format($amt, 2) . '</b></div>';
                                }
                            }
                        }
                        if($addChargeHtml == '') {
                            $addChargeHtml = '<span style="color: #777; font-size:9px;">None</span>';
                        }
                        
                        $finalUnitTotal = $baseCost + $totalAddCharge;
                        $grandTotalValue += $finalUnitTotal;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td style="font-weight: bold; color: #0d6efd;">{{ $unitNo }}{{ $isSliced }}</td>
                        <td class="text-center" style="font-weight: bold;">{{ number_format((float)$bu->area_taken, 2) }}</td>
                        <td class="text-right">Rs. {{ number_format((float)$bu->rate_applied, 2) }}<br><small style="color: #555;">(Total: Rs. {{ number_format($baseCost, 2) }})</small></td>
                        <td>{!! $addChargeHtml !!}</td>
                        <td class="text-right" style="font-weight: bold;">Rs. {{ number_format($finalUnitTotal, 2) }}</td>
                    </tr>
                @endforeach
                <tr style="background-color: #f8f9fa; font-weight: bold;">
                    <td colspan="2" class="text-right">Total Selected Area:</td>
                    <td class="text-center" style="color: #dc3545;">{{ number_format($totalUnitArea, 2) }}</td>
                    <td colspan="2" class="text-right">Gross Base Value (Incl. Charges):</td>
                    <td class="text-right" style="color: #198754; font-size: 13px;">Rs. {{ number_format($grandTotalValue, 2) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <!-- 4. FINANCIAL & EMI SUMMARY -->
    @php
        $baseAmount = (float) ($booking->base_amount ?? 0);
        $discountAmount = (float) ($booking->discount_amount ?? 0);
        $netPayable = (float) ($booking->net_payable ?? 0);
        $dpAmount = (float) ($booking->downpayment_amount ?? 0);
        $remainingBalance = max(0, $netPayable - $dpAmount);

        $emiMonths = (int) ($booking->custom_emi_months ?: ($booking->emiPlan->emi_tenure ?? 0));
        $emiPlanName = $booking->emiPlan ? $booking->emiPlan->plan_name : ($emiMonths > 0 ? 'Custom EMI Plan' : 'No EMI (One-Time / Full Payment)');
        $monthlyEmiAmount = ($emiMonths > 0 && $remainingBalance > 0) ? round($remainingBalance / $emiMonths, 2) : 0;
    @endphp

    <div class="box-title">4. Financial & Payment Plan Summary</div>
    <table>
        <tr>
            <th style="width: 25%;">Total Base Amount</th>
            <td style="width: 25%; font-weight: bold;">{!! $rupeeSym !!} {{ number_format($baseAmount, 2) }}</td>
            <th style="width: 25%;">Total Discount Applied</th>
            <td style="width: 25%; font-weight: bold; color: #dc3545;">- {!! $rupeeSym !!} {{ number_format($discountAmount, 2) }}</td>
        </tr>
        <tr style="background-color: #e8f5e9;">
            <th>Total Net Payable Amount</th>
            <td style="font-weight: bold; color: #198754; font-size: 13px;">{!! $rupeeSym !!} {{ number_format($netPayable, 2) }}</td>
            <th>Downpayment (Upfront)</th>
            <td style="font-weight: bold; color: #d63384; font-size: 12px;">{!! $rupeeSym !!} {{ number_format($dpAmount, 2) }}</td>
        </tr>
        <tr>
            <th>Remaining Payable Balance</th>
            <td style="font-weight: bold; color: #0d6efd; font-size: 12px;">{!! $rupeeSym !!} {{ number_format($remainingBalance, 2) }}</td>
            <th>Selected Payment / EMI Plan</th>
            <td style="font-weight: bold;">{{ $emiPlanName }}</td>
        </tr>
        @if($emiMonths > 0)
        <tr style="background-color: #fff3cd;">
            <th>Total EMI Installments</th>
            <td style="font-weight: bold; color: #000;">{{ $emiMonths }} Months (EMIs)</td>
            <th>Monthly EMI Amount</th>
            <td style="font-weight: bold; color: #dc3545; font-size: 12px;">{!! $rupeeSym !!} {{ number_format($monthlyEmiAmount, 2) }} / Month</td>
        </tr>
        @endif
    </table>

    <!-- 5. EMI SCHEDULE TABLE (IF EMI IS ENABLED) -->
    @if($emiMonths > 0 && $remainingBalance > 0)
        <div class="box-title">5. Projected EMI Installment Schedule ({{ $emiMonths }} Months)</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 15%; text-align: center;">Installment #</th>
                    <th style="width: 35%; text-align: center;">Due Date</th>
                    <th style="width: 25%; text-align: right;">Installment Amount ({!! $rupeeSym !!})</th>
                    <th style="width: 25%; text-align: right;">Balance After EMI ({!! $rupeeSym !!})</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $bDate = \Carbon\Carbon::parse($booking->booking_date);
                    $runningBal = $remainingBalance;
                @endphp
                @for($i = 1; $i <= $emiMonths; $i++)
                    @php
                        $dueDate = $bDate->copy()->addMonths($i)->format('d M Y');
                        $currEmi = ($i == $emiMonths) ? round($runningBal, 2) : $monthlyEmiAmount;
                        $runningBal = max(0, $runningBal - $currEmi);
                    @endphp
                    <tr>
                        <td class="text-center" style="font-weight: bold;">EMI #{{ $i }}</td>
                        <td class="text-center">{{ $dueDate }}</td>
                        <td class="text-right" style="font-weight: bold; color: #dc3545;">{!! $rupeeSym !!} {{ number_format($currEmi, 2) }}</td>
                        <td class="text-right">{!! $rupeeSym !!} {{ number_format($runningBal, 2) }}</td>
                    </tr>
                @endfor
            </tbody>
        </table>
    @endif

    <!-- FOOTER NOTE -->
    <div style="margin-top: 20px; text-align: center; font-size: 10px; color: #555;">
        <i>This is a system-generated document and does not require a physical signature.</i><br>
        For any queries, please contact our support team at  {{ $booking->branch->whatsapp ?? ($booking->company->whatsapp_no ?? 'N/A') }}.
    </div>
<script type="text/php">
    if (isset($pdf)) {
        $font = $fontMetrics->get_font("Arial, Helvetica", "normal");
        $size = 10;
        $color = array(0,0,0);
        $word_space = 0.0;
        $char_space = 0.0;
        $angle = 0.0;

        // 520 x-axis hai aur 820 y-axis (A4 size ke liye bottom-right corner)
        // Aap coordinates ko apne hisab se adjust kar sakte hain
        $pdf->page_text(500, 780, "Page {PAGE_NUM} of {PAGE_COUNT}", $font, $size, $color, $word_space, $char_space, $angle);
    }
</script>
</body>
</html>