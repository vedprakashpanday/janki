<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Login OTP</title>
</head>

<body style="margin:0; padding:0; background-color:#f1f5f9; font-family: Arial, sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding: 24px 10px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0"
                    style="max-width:520px; background:#ffffff; border-radius:10px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.08);">
                    {{-- Header --}}
                    <tr>
                        <td
                            style="background-color:#1A365D; padding:20px; text-align:center; border-bottom:3px solid #D69E2E;">
                            <h2 style="margin:0; color:#ffffff; font-size:20px; letter-spacing:0.5px;">Janki Villa ERP
                            </h2>
                            <p
                                style="margin:4px 0 0; color:#f6e05e; font-size:12px; font-weight:bold; text-transform:uppercase;">
                                {{ $roleLabel }} Executive Security
                            </p>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:26px 24px; color:#334155; font-size:14px; line-height:1.6;">
                            <p style="margin:0 0 12px;">Dear <strong>{{ $fullName }}</strong>,</p>
                            <p style="margin:0 0 18px;">
                                Use the following One-Time Password (OTP) to complete your login to the
                                <strong>{{ $roleLabel }} Portal</strong>:
                            </p>

                            <div style="text-align:center; margin:20px 0;">
                                <span
                                    style="display:inline-block; background:#f8fafc; border:2px dashed #1A365D; color:#1A365D; font-size:28px; font-weight:bold; letter-spacing:8px; padding:12px 24px; border-radius:8px;">
                                    {{ $otp }}
                                </span>
                            </div>

                            <p style="margin:16px 0 0; font-size:12.5px; color:#64748b;">
                                This OTP is valid for <strong>10 minutes</strong>. For your security, please do not
                                share this code with anyone.
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td
                            style="background:#f8fafc; padding:14px 20px; text-align:center; font-size:11.5px; color:#94a3b8; border-top:1px solid #e2e8f0;">
                            &copy; {{ date('Y') }} Amitabh Builders &amp; Developers Pvt. Ltd. | Automated Security
                            Mail
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
