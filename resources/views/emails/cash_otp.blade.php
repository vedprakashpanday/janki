<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f7fc; margin: 0; padding: 0; }
        .email-container { max-width: 500px; margin: 30px auto; background-color: #ffffff; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background-color: #198754; color: #ffffff; text-align: center; padding: 20px; }
        .header h2 { margin: 0; font-size: 22px; }
        .content { padding: 30px; color: #333333; line-height: 1.6; }
        .content p { margin: 0 0 15px; }
        .otp-box { background-color: #f8f9fa; border: 2px dashed #198754; color: #198754; font-size: 28px; font-weight: bold; text-align: center; padding: 15px; margin: 20px 0; border-radius: 6px; letter-spacing: 5px; }
        .footer { background-color: #eeeeee; text-align: center; padding: 15px; font-size: 12px; color: #777777; }
        .amount-text { font-size: 18px; color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <h2>{{ $companyName }}</h2>
        </div>
        <div class="content">
            <p>Dear <b>{{ $signatoryName }}</b>,</p>
            <p>A request to collect a cash payment has been initiated at the billing desk. Please verify the details below to authorize the transaction.</p>
            
            <p>Amount to be collected: <br><span class="amount-text">₹{{ number_format($amount, 2) }}</span></p>

            <div class="otp-box">
                {{ $otp }}
            </div>

            <p>Please share this OTP with the billing executive. This OTP is strictly confidential and valid for the next <b>10 minutes</b>.</p>
            <p>If you did not authorize this payment, please contact the system administrator immediately.</p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ $companyName }}. All rights reserved.<br>
            This is an automated security message. Please do not reply.
        </div>
    </div>
</body>
</html>