<!DOCTYPE html>
<html>
<head>
    <style>
        body { margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f7f6; width: 100%; }
        .email-container { width: 96%; margin: 15px auto; background-color: #ffffff; border: 1px solid #dddddd; border-radius: 8px; overflow: hidden; }
        .email-header { background-color: #3b25ba; color: #ffffff; padding: 20px; text-align: center; font-size: 22px; font-weight: bold; }
        .email-body { padding: 30px; color: #333333; line-height: 1.6; font-size: 16px; text-align: center; }
        .email-footer { background-color: #f8f9fa; padding: 15px; text-align: center; color: #777777; font-size: 12px; border-top: 1px solid #eeeeee; }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            Payment Received Successfully
        </div>
        <div class="email-body">
            <p>Dear <strong>{{ $mailData['customerName'] }}</strong>,</p>
            <p style="font-size: 18px; color: #28a745; font-weight: bold;">We have received your payment of ₹{{ number_format($mailData['amount'], 2) }}.</p>
            <p>Thank you for choosing us and being a valued customer.</p>
            <p style="margin-top: 30px;">Regards,<br><strong>{{ $mailData['companyName'] }}</strong></p>
        </div>
        <div class="email-footer">
            This is an automated email. Please do not reply directly to this message.
        </div>
    </div>
</body>
</html>