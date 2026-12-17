<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $portalTitle ?? 'Board Portal Login' }} - Janki Villa ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            padding: 12px;
        }

        .login-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.35);
            width: 100%;
            max-width: 420px;
            overflow: hidden;
        }

        .login-header {
            background: #1A365D;
            color: #fff;
            padding: 24px 20px;
            text-align: center;
            border-bottom: 3px solid #D69E2E;
        }

        .portal-badge {
            display: inline-block;
            background: rgba(214, 158, 46, 0.2);
            color: #f6e05e;
            border: 1px solid #D69E2E;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 3px 12px;
            border-radius: 20px;
            margin-bottom: 8px;
        }

        .login-body {
            padding: 24px 22px;
        }

        .otp-input {
            letter-spacing: 8px;
            font-size: 22px;
            font-weight: 700;
            text-align: center;
        }

        .btn-primary-brand {
            background-color: #1A365D;
            border-color: #1A365D;
            color: #fff;
            font-weight: 600;
        }

        .btn-primary-brand:hover {
            background-color: #132846;
            color: #fff;
        }

        .passkey-note {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 8px 10px;
            font-size: 11.5px;
            color: #475569;
        }
    </style>
</head>

<body>

    <div class="login-card">
        <div class="login-header">
            <div class="portal-badge">
                <i class="fas {{ ($portalType ?? 'ceo') === 'ceo' ? 'fa-crown' : 'fa-user-shield' }} me-1"></i>
                {{ $badgeText ?? 'EXECUTIVE PORTAL' }}
            </div>
            <h5 class="fw-bold mb-1">{{ $portalTitle ?? 'Board Login' }}</h5>
            <small class="text-white-50">Passwordless Zero-Trust Authentication</small>
        </div>

        <div class="login-body">
            {{-- STEP 1: MOBILE OR EMAIL --}}
            <div id="step1Box">
                <form id="requestOtpForm">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Registered Mobile No or Email ID</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-id-badge text-primary"></i></span>
                            <input type="text" id="identifier" class="form-control"
                                placeholder="Enter Mobile or Email" required autofocus>
                        </div>
                        <span id="err_identifier" class="text-danger small d-none mt-1"></span>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary-brand py-2" id="btnSendOtp">
                            Next <i class="fas fa-arrow-right ms-1"></i>
                        </button>
                    </div>
                </form>
            </div>

            {{-- STEP 2: OTP OR 24-HR PASSKEY --}}
            <div id="step2Box" style="display: none;">
                <div class="alert alert-light border py-2 px-3 mb-3 small">
                    <div class="fw-bold text-dark" id="welcomeUserName"></div>
                    <div class="text-muted">OTP sent to <strong id="maskedEmailText" class="text-primary"></strong>
                    </div>
                </div>

                <form id="verifyLoginForm">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Enter 6-Digit OTP or 24-Hr
                            Passkey</label>
                        <input type="text" id="otpCode" class="form-control otp-input" maxlength="6"
                            inputmode="numeric" placeholder="••••••" required>
                        <span id="err_code" class="text-danger small d-none mt-1"></span>
                    </div>

                    <div class="passkey-note mb-3">
                        <i class="fas fa-key text-warning me-1"></i>
                        <strong>OTP delayed?</strong> You can directly enter your <strong>24-Hour Backup
                            Passkey</strong> here to login.
                    </div>

                    <div class="d-grid mb-2">
                        <button type="submit" class="btn btn-success py-2 fw-bold" id="btnVerifyLogin">
                            <i class="fas fa-shield-alt me-1"></i> Verify & Login
                        </button>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-2 small">
                        <a href="#" id="btnChangeIdentifier" class="text-decoration-none text-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Change Email/Mobile
                        </a>
                        <button type="button" id="btnResendOtp"
                            class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" disabled>
                            Resend OTP (<span id="resendTimer">30</span>s)
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(document).ready(function() {
            const PORTAL_TYPE = "{{ $portalType ?? 'ceo' }}";
            let timerInterval = null;

            function startResendTimer() {
                let sec = 30;
                $('#btnResendOtp').prop('disabled', true).html(
                `Resend OTP (<span id="resendTimer">${sec}</span>s)`);
                clearInterval(timerInterval);
                timerInterval = setInterval(() => {
                    sec--;
                    $('#resendTimer').text(sec);
                    if (sec <= 0) {
                        clearInterval(timerInterval);
                        $('#btnResendOtp').prop('disabled', false).text('Resend OTP');
                    }
                }, 1000);
            }

            // STEP 1: Request OTP
            $('#requestOtpForm').on('submit', function(e) {
                e.preventDefault();
                $('#err_identifier').addClass('d-none').text('');

                const identifier = $('#identifier').val().trim();
                if (!identifier) {
                    $('#err_identifier').removeClass('d-none').text('Mobile No or Email ID is required.');
                    return;
                }

                const btn = $('#btnSendOtp');
                const orig = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin me-1"></i> Sending OTP...').prop('disabled',
                    true);

                $.ajax({
                    url: '/api/v1/admin/auth/board/request-otp',
                    type: 'POST',
                    data: {
                        identifier: identifier,
                        portal_type: PORTAL_TYPE
                    },
                    success: function(res) {
                        $('#welcomeUserName').text('Welcome, ' + (res.full_name ||
                        'Executive'));
                        $('#maskedEmailText').text(res.masked_email || '');
                        $('#step1Box').hide();
                        $('#step2Box').fadeIn();
                        $('#otpCode').val('').focus();
                        startResendTimer();

                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: res.status === 'warning' ? 'warning' : 'success',
                            title: res.message,
                            showConfirmButton: false,
                            timer: 3000
                        });
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON ? xhr.responseJSON.message :
                            'Unable to send OTP.';
                        $('#err_identifier').removeClass('d-none').text(msg);
                    },
                    complete: function() {
                        btn.html(orig).prop('disabled', false);
                    }
                });
            });

            // STEP 2: Verify OTP or Passkey
            $('#verifyLoginForm').on('submit', function(e) {
                e.preventDefault();
                $('#err_code').addClass('d-none').text('');

                const identifier = $('#identifier').val().trim();
                const code = $('#otpCode').val().trim();
                if (code.length !== 6) {
                    $('#err_code').removeClass('d-none').text(
                        'Please enter a valid 6-digit OTP or Passkey.');
                    return;
                }

                const btn = $('#btnVerifyLogin');
                const orig = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin me-1"></i> Verifying...').prop('disabled', true);

                $.ajax({
                    url: '/api/v1/admin/auth/board/verify-login',
                    type: 'POST',
                    data: {
                        identifier: identifier,
                        code: code,
                        portal_type: PORTAL_TYPE
                    },
                    success: function(res) {
                        // Clear other portal tokens & store in admin_token
                        localStorage.removeItem('emp_token');
                        localStorage.removeItem('mem_token');
                        localStorage.setItem('admin_token', res.token);
                        localStorage.setItem('portal_type', res.portal_type);

                        Swal.fire({
                            icon: 'success',
                            title: 'Authenticated!',
                            text: res.message,
                            timer: 1200,
                            showConfirmButton: false
                        }).then(() => {
                            window.location.href = res.redirect ||
                                `/${PORTAL_TYPE}/dashboard`;
                        });
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON ? xhr.responseJSON.message :
                            'Invalid OTP or Passkey.';
                        $('#err_code').removeClass('d-none').text(msg);
                    },
                    complete: function() {
                        btn.html(orig).prop('disabled', false);
                    }
                });
            });

            $('#btnResendOtp').on('click', function() {
                $('#requestOtpForm').trigger('submit');
            });

            $('#btnChangeIdentifier').on('click', function(e) {
                e.preventDefault();
                clearInterval(timerInterval);
                $('#step2Box').hide();
                $('#step1Box').fadeIn();
                $('#identifier').focus();
            });
        });
    </script>
</body>

</html>
