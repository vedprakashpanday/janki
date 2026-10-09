<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f7fc; margin: 0; padding: 0; }
        .email-container { max-width: 600px; margin: 30px auto; background-color: #ffffff; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); overflow: hidden; }
        /* NAYA: Update hue to color alag hoga */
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
        @endphp

        <div class="content">
            <p>Dear <b>
                @foreach($allCustomers as $c)
                    {{ $c->customer_name }}@if(!$loop->last), @endif
                @endforeach
            </b>,</p>
            
            @if($isUpdate)
                <p>Your existing booking (<b>{{ $booking->booking_number }}</b>) has been successfully updated with the latest details. Please find your revised booking receipt attached.</p>
            @elseif($booking->status == 'confirmed')
                <p>Congratulations! Your booking (<b>{{ $booking->booking_number }}</b>) has been successfully confirmed. Please find your official booking receipt attached to this email.</p>
            @else
                <p>Your property booking request (<b>{{ $booking->booking_number }}</b>) has been received and the requested plots have been successfully locked for you.</p>
                <p>Your downpayment of <b>₹{{ number_format($booking->downpayment_amount, 2) }}</b> has been noted. Our team will verify and confirm your booking shortly. Please find your booking summary attached.</p>
            @endif

            <table style="width: 100%; margin-top: 15px; border-collapse: collapse;">
                <tr>
                    <td style="padding: 8px; border-bottom: 1px solid #ddd;"><b>Net Payable:</b></td>
                    <td style="padding: 8px; border-bottom: 1px solid #ddd; color: #198754; font-weight: bold;">₹{{ number_format($booking->net_payable, 2) }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px; border-bottom: 1px solid #ddd;"><b>Project/Phase:</b></td>
                    <td style="padding: 8px; border-bottom: 1px solid #ddd;">{{ $booking->project->project_name ?? '' }} - {{ $booking->phase->phase_name ?? '' }}</td>
                </tr>
            </table>

            <p style="margin-top: 20px;">Thank you for choosing us.</p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ $booking->company->company_name ?? '' }}. All rights reserved.<br>
            Please check the attached PDF for complete details.
        </div>
    </div>
</body>
</html>