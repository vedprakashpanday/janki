<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Booking {{ $booking->status == 'confirmed' ? 'Receipt' : 'Summary' }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #000; margin: 10px; padding: 0; }
        .watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: -1; text-align: center; opacity: 0.07; }
        .watermark img { width: 400px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 5px; margin-bottom: 10px; }
        th, td { border: 1px solid #000; padding: 4px 6px; vertical-align: middle; }
        th { background-color: #e9ecef; font-weight: bold; text-align: left; font-size: 10px; text-transform: uppercase; }
        
        .box-title { background-color: #1A365D; color: #fff; font-weight: bold; padding: 5px; text-align: center; text-transform: uppercase; font-size: 12px; margin-bottom: 0; margin-top: 15px;}
        .status-badge { display: inline-block; padding: 4px 10px; font-weight: bold; font-size: 12px; color: #fff; border-radius: 3px; }
        .status-confirmed { background-color: #198754; }
        .status-pending { background-color: #fd7e14; }
    </style>
</head>
<body>

    <div class="watermark">
        @if (!empty($booking->company->company_logo))
            <img src="{{ public_path($booking->company->company_logo) }}" alt="Watermark">
        @endif
    </div>

    <!-- HEADER SECTION -->
    <table style="width: 100%; border: none; table-layout: fixed;">
        <tr>
            <!-- Company Logo -->
            <td style="width: 25%; text-align: center; border: none; padding: 0;">
                @if (!empty($booking->company->company_logo))
                    @php
                        $logoPath = public_path($booking->company->company_logo);
                        $logoSrc = file_exists($logoPath) ? 'data:image/' . pathinfo($logoPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($logoPath)) : '';
                    @endphp
                    @if($logoSrc)
                        <img src="{{ $logoSrc }}" style="max-width: 150px; max-height: 60px; object-fit: contain;">
                    @endif
                @endif
            </td>

            <!-- Company Details -->
            <td style="width: 75%; text-align: center; border: none;">
                <div style="font-size: 20px; font-weight: 900; color: #000;">
                    {{ strtoupper($booking->company->company_name ?? 'COMPANY NAME') }}
                </div>
                <div style="font-size: 10px; line-height: 1.3; color: #000; margin-top: 5px;">
                    <strong>H.O. :</strong> {{ $booking->company->address ?? '' }}<br>
                    @if ($booking->branch && $booking->branch->branch_location)
                        <strong>B.O. :</strong> {{ $booking->branch->branch_location }}<br>
                    @endif
                    <strong>Contact:</strong> {{ $booking->company->phone ?? '' }} | <strong>Website:</strong> {{ $booking->company->website ?? '' }}
                </div>
            </td>
        </tr>
    </table>

    <hr style="border: none; border-top: 2px solid #000; margin: 10px 0;">

    <!-- TITLE & STATUS -->
    <table style="width: 100%; border: none; margin-bottom: 10px;">
        <tr>
            <td style="width: 50%; border: none; font-size: 14px; font-weight: bold;">
                <u>{{ $booking->status == 'confirmed' ? 'BOOKING CONFIRMATION RECEIPT' : 'BOOKING REQUEST SUMMARY' }}</u>
            </td>
            <td style="width: 50%; border: none; text-align: right;">
                <span class="status-badge {{ $booking->status == 'confirmed' ? 'status-confirmed' : 'status-pending' }}">
                    STATUS: {{ strtoupper($booking->status == 'confirmed' ? 'CONFIRMED' : 'LOCKED (PENDING)') }}
                </span>
            </td>
        </tr>
    </table>

    <!-- CUSTOMER DETAILS -->
    <div class="box-title">Customer Information</div>
    <table>
      @php
            $allCustomerIds = [$booking->customer_id];
            if (!empty($booking->co_applicant_ids)) {
                $coAppIds = is_string($booking->co_applicant_ids) ? json_decode($booking->co_applicant_ids, true) : $booking->co_applicant_ids;
                if(is_array($coAppIds)) { $allCustomerIds = array_merge($allCustomerIds, $coAppIds); }
            }
            $allCustomers = \App\Models\Customer::whereIn('id', $allCustomerIds)->get();
        @endphp
        
        <tr>
            <th style="width: 25%;">Customer Name(s)</th>
            <td style="width: 25%; font-weight: bold;">
                @foreach($allCustomers as $c)
                    {{ strtoupper($c->customer_name) }}<br>
                @endforeach
            </td>
            <th style="width: 25%;">Customer Code / ID</th>
            <td style="width: 25%;">
                @foreach($allCustomers as $c)
                    {{ $c->customer_code }} / {{ $c->customer_id }}<br>
                @endforeach
            </td>
        </tr>
        <tr>
            <th>Mobile Number</th>
            <td>{{ $booking->customer->customer_mobile }}</td>
            <th>Email Address</th>
            <td>{{ $booking->customer->customer_email ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Address</th>
            <td colspan="3">{{ $booking->customer->address ?? 'N/A' }}</td>
        </tr>
    </table>

    <!-- PROPERTY DETAILS -->
    <div class="box-title">Property Details</div>
    <table>
        <tr>
            <th style="width: 25%;">Project & Phase</th>
            <td style="width: 25%;">{{ $booking->project->project_name ?? '' }} ({{ $booking->phase->phase_name ?? '' }})</td>
            <th style="width: 25%;">Booking Number</th>
            <td style="width: 25%; font-weight: bold;">{{ $booking->booking_number }}</td>
        </tr>
        <tr>
            <th>Total Area Selected</th>
            <td>{{ $booking->total_area }} Sq.Ft.</td>
            <th>Booking Date</th>
            <td>{{ \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') }}</td>
        </tr>
        <tr>
            <th>Selected Plot(s)</th>
            <td colspan="3" style="font-weight: bold; color: #0d6efd;">
                @php
                    $plots = [];
                    foreach($booking->bookingUnits as $bu) {
                        if($bu->propertyUnit) $plots[] = $bu->propertyUnit->unit_number;
                    }
                @endphp
                {{ implode(', ', $plots) }}
            </td>
        </tr>
    </table>

    <!-- FINANCIAL DETAILS -->
    <div class="box-title">Financial Summary</div>
    <table>
        <tr>
            <th style="width: 25%;">Base Amount</th>
            <td style="width: 25%;">₹ {{ number_format($booking->base_amount, 2) }}</td>
            <th style="width: 25%;">Total Discount</th>
            <td style="width: 25%;">₹ {{ number_format($booking->discount_amount, 2) }}</td>
        </tr>
        <tr>
            <th>Net Payable Amount</th>
            <td style="font-weight: bold; color: #198754; font-size: 13px;">₹ {{ number_format($booking->net_payable, 2) }}</td>
            <th>EMI Plan Selected</th>
            <td>{{ $booking->emiPlan->plan_name ?? 'Full Payment (No EMI)' }}</td>
        </tr>
        <tr>
            <th>Downpayment Submitted</th>
            <td colspan="3" style="font-weight: bold; color: #dc3545;">₹ {{ number_format($booking->downpayment_amount, 2) }}</td>
        </tr>
    </table>

    <!-- FOOTER NOTE -->
    <div style="margin-top: 30px; text-align: center; font-size: 10px; color: #555;">
        <i>This is a system-generated document and does not require a physical signature.</i><br>
        For any queries, please contact our support team at {{ $booking->company->phone ?? '' }}.
    </div>

</body>
</html>