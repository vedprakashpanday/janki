<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $actionName }} - JankiVilla</title>
</head>

<body style="margin:0; padding:0; background-color:#f1f5f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding:30px 15px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border-radius:14px; overflow:hidden; box-shadow:0 10px 30px rgba(11,19,43,0.10); border:1px solid #e2e8f0;">
                    <!-- Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #0b132b 0%, #1c2541 100%); padding:26px 30px; text-align:center;">
                            <h2 style="margin:0; color:#f5d76e; font-size:20px; letter-spacing:0.5px;">JankiVilla Enterprise ERP</h2>
                            <p style="margin:6px 0 0; color:#cbd5e1; font-size:13px;">Admin Security &amp; Verification System</p>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:30px;">
                            <h3 style="margin:0 0 12px; color:#0b132b; font-size:18px;">{{ $actionName }}</h3>
                            <p style="margin:0 0 18px; color:#475569; font-size:14px; line-height:1.6;">
                                A security request was initiated for the admin account:
                                <strong style="color:#0b132b;">{{ $userEmail }}</strong>
                            </p>

                            <!-- OTP / Daily Passkey Box -->
                            @if(!empty($otp))
                                <div style="background:#f8fafc; border:1.5px dashed #0b132b; border-radius:10px; padding:18px; text-align:center; margin:20px 0;">
                                    <div style="font-size:12px; text-transform:uppercase; letter-spacing:1px; color:#64748b; font-weight:600; margin-bottom:6px;">
                                        @if(!empty($approveUrl))
                                            Today's Single-Day Login Passkey
                                        @else
                                            6-Digit Password Reset OTP
                                        @endif
                                    </div>
                                    <div style="font-size:30px; font-weight:700; letter-spacing:6px; color:#0b132b;">
                                        {{ $otp }}
                                    </div>
                                    <div style="font-size:11.5px; color:#64748b; margin-top:6px;">
                                        @if(!empty($approveUrl))
                                            Valid for all logins today ({{ now()->format('d M Y') }}). Do not share this passkey.
                                        @else
                                            This OTP is valid for 15 minutes only.
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <!-- Approve / Reject Buttons -->
                            @if(!empty($approveUrl) && !empty($rejectUrl))
                                <p style="margin:18px 0 14px; color:#475569; font-size:13.5px;">
                                    Click below to approve or reject this request immediately:
                                </p>
                                <table width="100%" cellpadding="0" cellspacing="0" style="margin:10px 0 20px;">
                                    <tr>
                                        <td align="center" style="padding:6px;">
                                            <a href="{{ $approveUrl }}"
                                               style="display:inline-block; background:#16a34a; color:#ffffff; text-decoration:none; font-weight:600; font-size:14px; padding:12px 28px; border-radius:8px;">
                                                &#10004; Approve Request
                                            </a>
                                        </td>
                                        <td align="center" style="padding:6px;">
                                            <a href="{{ $rejectUrl }}"
                                               style="display:inline-block; background:#dc2626; color:#ffffff; text-decoration:none; font-weight:600; font-size:14px; padding:12px 28px; border-radius:8px;">
                                                &#10006; Reject Request
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <p style="margin:20px 0 0; font-size:12px; color:#94a3b8; line-height:1.5;">
                                If you did not initiate this request, please reject it immediately or ignore this email.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:#f8fafc; padding:16px 30px; text-align:center; border-top:1px solid #e2e8f0;">
                            <p style="margin:0; font-size:11.5px; color:#64748b;">
                                &copy; {{ date('Y') }} JankiVilla Real Estate ERP. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
