<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; font-size: 14px; color: #333; line-height: 1.6; }
        .container { padding: 20px; border: 1px solid #cbd5e1; border-radius: 8px; background: #f8fafc; max-width: 600px; margin: 0 auto; }
        .stats-box { background: #fff; padding: 15px; border-radius: 6px; border: 1px solid #e2e8f0; margin: 15px 0; border-left: 4px solid #3b82f6; }
        .stats-box h4 { margin: 0 0 10px 0; color: #0f172a; font-size: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 5px; }
        .stats-box ul { margin: 0; padding-left: 20px; }
        .stats-box li { margin-bottom: 6px; color: #475569; font-size: 13.5px; }
        .val-hl { font-weight: bold; color: #0f172a; }
    </style>
</head>
<body>
    <div class="container">
        <h3 style="color: #0f172a; margin-top: 0;">Daily Attendance Summary</h3>
        <p>Dear Administrator,</p>
        <p>Here is the automated branch-wise attendance overview of <b>active members</b> for <strong>{{ \Carbon\Carbon::parse($date)->format('d-m-Y (l)') }}</strong>:</p>
        
        <!-- Yahan par $summary variable ka use hoga, $groupedData ka nahi -->
        @foreach($summary as $branchName => $stats)
        <div class="stats-box">
            <h4>🏢 {{ $branchName }}</h4>
            <ul>
                <li>Total Active Members: <span class="val-hl">{{ $stats['total_active'] }}</span></li>
                <li>Members Present Today: <span class="val-hl" style="color: #166534;">{{ $stats['total_present'] }}</span></li>
                <li>Late In (LT) Marks: <span class="val-hl" style="color: #d97706;">{{ $stats['late_count'] }}</span></li>
                <li>Missed Punch-In: <span class="val-hl" style="color: #dc3545;">{{ $stats['missed_in'] }}</span></li>
                <li>Missed Punch-Out: <span class="val-hl" style="color: #dc3545;">{{ $stats['missed_out'] }}</span></li>
            </ul>
        </div>
        @endforeach

        <p>For detailed employee-wise logs, exact timings, status breakdowns, and GPS location maps, <strong>please find the attached PDF report</strong>.</p>
        
        <p style="margin-top: 25px; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; paddingTop: 10px;">
            Regards,<br><strong>JankiVilla Automated System</strong>
        </p>
    </div>
</body>
</html>