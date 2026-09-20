<!DOCTYPE html>
<html>
<head><title>Daily Report</title></head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <h3>Daily Telecalling Report Summary ({{ \Carbon\Carbon::now()->format('d M Y') }})</h3>
    
    <!-- Yahan Controller se aayi hui puri summary print hogi -->
    <div style="background: #f8f9fa; padding: 15px; border-left: 4px solid #1A365D; border-radius: 4px;">
        {!! nl2br(e($summaryText)) !!}
    </div>

    <p style="margin-top: 20px;">
        Please find the detailed individual performance reports attached in PDF format.
    </p>
    <p>Thanks,<br>System Administrator</p>
</body>
</html>