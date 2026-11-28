<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f7fc; margin: 0; padding: 0; }
        .email-container { max-width: 600px; margin: 30px auto; background-color: #ffffff; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background-color: {{ $isUpdate ? '#0dcaf0' : ($booking->status == 'confirmed' ? '#198754' : '#fd7e14') }}; color: #ffffff; text-align: center; padding: 20px; }
        .content { padding: 30px; color: #333333; line-height: 1.6; }
        .footer { background-color: #eeeeee; text-align: center; padding: 15px; font-size: 12px; color: #777777; }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <h2>{{ $booking->company->company_name ?? 'Our Company' }}</h2>
            <p>Booking {{ $isUpdate ? 'Details Updated' : ($booking->status == 'confirmed' ? 'Confirmed' : 'Requested & Locked') }}</p>
        </div>
        @php
            $allCustomerIds = [$booking->customer_id];
            if (!empty($booking->co_applicant_ids)) {
                $coAppIds = is_string($booking->co_applicant_ids) ? json_decode($booking->co_applicant_ids, true) : $booking->co_applicant_ids;
                if(is_array($coAppIds)) { $allCustomerIds = array_merge($allCustomerIds, $coAppIds); }
            }
            $allCustomers = \App\Models\Customer::whereIn('id', $allCustomerIds)->get();

            $netPayable = (float) ($booking->net_payable ?? 0);
            $dpAmount = (float) ($booking->downpayment_amount ?? 0);
            $leftBalance = max(0, $netPayable - $dpAmount);
            $emiMonths = (int) ($booking->custom_emi_months ?: ($booking->emiPlan->emi_tenure ?? 0));
            $monthlyEmi = ($emiMonths > 0 && $leftBalance > 0) ? round($leftBalance / $emiMonths, 2) : 0;
        @endphp

        <div class="content">
            <p>Dear <b>
                @foreach($allCustomers as $c)
                    {{ $c->customer_name }}@if(!$loop->last), @endif
                @endforeach
            </b>,</p>
            
            @if($isUpdate)
                <p>Your existing property booking has been successfully updated with the latest details. Please find your revised booking summary attached.</p>
            @elseif($booking->status == 'confirmed')
                <p>Congratulations! Your property booking has been successfully confirmed. Please find your official booking receipt attached to this email.</p>
            @else
                <p>Your property booking request has been received and the requested plots have been successfully locked for you.</p>
                @if($dpAmount > 0)
                    <p>Your downpayment of <b>&#8377;{{ number_format($dpAmount, 2) }}</b> has been noted. Our team will verify and confirm your booking shortly. Please find your booking summary attached.</p>
                @else
                    <p>Our team will verify and confirm your booking shortly. Please find your booking summary attached.</p>
                @endif
            @endif

            <table style="width: 100%; margin-top: 15px; border-collapse: collapse; border: 1px solid #e5e7eb;">
                <tr style="background-color: #f8f9fa;">
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd;"><b>Project / Phase:</b></td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd;">{{ $booking->project->project_name ?? '' }} - {{ $booking->phase->phase_name ?? '' }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd;"><b>Base Amount:</b></td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd;">&#8377;{{ number_format($booking->base_amount ?? 0, 2) }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd;"><b>Total Discount:</b></td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd; color: #dc3545;">- &#8377;{{ number_format($booking->discount_amount ?? 0, 2) }}</td>
                </tr>
                <tr style="background-color: #e8f5e9;">
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd;"><b>Total Net Payable:</b></td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd; color: #198754; font-weight: bold; font-size: 15px;">&#8377;{{ number_format($netPayable, 2) }}</td>
                </tr>
                @if($booking->booking_type !== 'token')
                <tr>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd;"><b>Downpayment Amount:</b></td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd; color: #d63384; font-weight: bold;">&#8377;{{ number_format($dpAmount, 2) }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd;"><b>Remaining Payable Balance:</b></td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd; color: #0d6efd; font-weight: bold;">&#8377;{{ number_format($leftBalance, 2) }}</td>
                </tr>
                @endif
                @if($emiMonths > 0)
                <tr>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd;"><b>EMI Plan & Tenure:</b></td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #ddd;">{{ $booking->emiPlan->plan_name ?? 'Custom EMI' }} ({{ $emiMonths }} Months @ &#8377;{{ number_format($monthlyEmi, 2) }}/mo)</td>
                </tr>
                @endif
            </table>

            <p style="margin-top: 20px;">Thank you for choosing us.</p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ $booking->company->company_name ?? '' }}. All rights reserved.<br>
            Please check the attached PDF for complete plot and payment breakdown.
        </div>
    </div>
</body>
</html>