<!DOCTYPE html>
<html>
<head>
    <style>
        body { margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f7f6; width: 100%; }
        
        /* 🔥 FIX: max-width hata diya gaya hai, ab ye full screen cover karega 🔥 */
        .email-container { width: 96%; margin: 15px auto; background-color: #ffffff; border: 1px solid #dddddd; border-radius: 8px; overflow: hidden; }
        
        .email-header { background-color: #3b25ba; color: #ffffff; padding: 20px; text-align: center; font-size: 22px; font-weight: bold; }
        .email-body { padding: 30px; color: #333333; line-height: 1.6; font-size: 16px; }
        .email-footer { background-color: #f8f9fa; padding: 15px; text-align: center; color: #777777; font-size: 12px; border-top: 1px solid #eeeeee; }
        .details-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .details-table td { padding: 12px; border-bottom: 1px solid #eeeeee; }
        .details-table td strong { color: #555555; }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            Payment Acknowledgement
        </div>
        <div class="email-body">
            <p>Dear <strong>{{ $mailData['customerName'] }}</strong>,</p>
            <p>We have successfully received your payment. Please find the details below and the attached receipt for your records.</p>
            
            <table class="details-table">
                <tr>
                    <td style="width: 40%;"><strong>{{ $mailData['bookingLabel'] ?? 'Booking Number' }}:</strong></td>
                    <td>{{ $mailData['bookingNumber'] }}</td>
                </tr>
                <tr>
                    <td><strong>Amount Paid:</strong></td>
                    <td style="color: #28a745; font-weight: bold; font-size: 18px;">₹{{ number_format($mailData['amount'], 2) }}</td>
                </tr>
                <tr>
                    <td><strong>Date:</strong></td>
                    <td>{{ \Carbon\Carbon::parse($mailData['paymentDate'])->format('d M Y') }}</td>
                </tr>
            </table>

            <p style="margin-top: 30px;">Regards,<br><strong>{{ $mailData['companyName'] }}</strong></p>
        </div>
        <div class="email-footer">
            This is an automated email. Please do not reply directly to this message.
        </div>
    </div>
</body>
</html>