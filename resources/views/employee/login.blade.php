<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Employee Workspace | Secure Sign In</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --bg-canvas: #f8fafc;
            --surface: #ffffff;
            --surface-subtle: #f8fafc;
            --ink-primary: #0f172a;
            --ink-secondary: #475569;
            --ink-muted: #94a3b8;
            --accent-royal: #1e3a8a;
            --accent-blue: #2563eb;
            --accent-gold: #d97706;
            --accent-gold-soft: #fef3c7;
            --accent-emerald: #059669;
            --accent-emerald-soft: #ecfdf5;
            --border-hairline: #e2e8f0;
            --border-focus: #2563eb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-canvas);
            background-image:
                radial-gradient(at 15% 15%, rgba(254, 243, 199, 0.55) 0px, transparent 48%),
                radial-gradient(at 85% 10%, rgba(219, 234, 254, 0.65) 0px, transparent 50%),
                radial-gradient(at 50% 95%, rgba(241, 245, 249, 0.9) 0px, transparent 55%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
            color: var(--ink-primary);
            margin: 0;
            -webkit-font-smoothing: antialiased;
        }

        .auth-shell {
            width: 100%;
            max-width: 430px;
        }

        .auth-card {
            background: var(--surface);
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 24px;
            box-shadow:
                0 4px 6px -1px rgba(15, 23, 42, 0.03),
                0 20px 40px -12px rgba(15, 23, 42, 0.08);
            padding: 32px 28px 28px;
            position: relative;
        }

        @media (max-width: 420px) {
            .auth-card {
                padding: 26px 20px 24px;
                border-radius: 20px;
            }
        }

        /* Clean Brand Header */
        .brand-mark {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            border: 1px solid #fde68a;
            color: var(--accent-gold);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 14px;
            box-shadow: 0 4px 12px rgba(217, 119, 6, 0.12);
        }

        .auth-title {
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            color: var(--ink-primary);
            margin-bottom: 4px;
        }

        .auth-subtitle {
            font-size: 0.84rem;
            color: var(--ink-secondary);
            font-weight: 500;
            margin-bottom: 0;
        }

        /* Minimal 3-Step Progress Tracker */
        .step-tracker {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin: 22px 0 24px;
            padding: 10px 12px;
            background: var(--surface-subtle);
            border: 1px solid var(--border-hairline);
            border-radius: 14px;
        }

        .tracker-node {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--ink-muted);
            transition: all 0.2s ease;
        }

        .tracker-dot {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #e2e8f0;
            color: #64748b;
            font-size: 0.7rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .tracker-node.active {
            color: var(--ink-primary);
        }

        .tracker-node.active .tracker-dot {
            background: var(--accent-royal);
            color: #ffffff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .tracker-node.done {
            color: var(--accent-emerald);
        }

        .tracker-node.done .tracker-dot {
            background: var(--accent-emerald);
            color: #ffffff;
        }

        .tracker-line {
            flex: 1;
            height: 1.5px;
            background: #e2e8f0;
            border-radius: 2px;
        }

        .tracker-line.done {
            background: var(--accent-emerald);
        }

        /* Step Transitions */
        .step-section {
            display: none;
            animation: smoothReveal 0.24s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .step-section.active {
            display: block;
        }

        @keyframes smoothReveal {
            from {
                opacity: 0;
                transform: translateY(6px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Clean Labels & Single-Surface Inputs */
        .field-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--ink-primary);
            margin-bottom: 7px;
            display: block;
        }

        .input-shell {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-left {
            position: absolute;
            left: 15px;
            color: var(--ink-muted);
            font-size: 0.95rem;
            pointer-events: none;
            transition: color 0.2s ease;
        }

        .clean-input {
            width: 100%;
            height: 48px;
            padding: 10px 16px 10px 42px;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--ink-primary);
            background: #ffffff;
            border: 1.5px solid var(--border-hairline);
            border-radius: 13px;
            outline: none;
            transition: all 0.18s ease;
        }

        .clean-input::placeholder {
            color: #94a3b8;
            font-weight: 500;
        }

        .clean-input:hover {
            border-color: #cbd5e1;
        }

        .clean-input:focus {
            border-color: var(--border-focus);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.09);
        }

        .input-shell:focus-within .input-icon-left {
            color: var(--accent-blue);
        }

        .password-toggle-btn {
            position: absolute;
            right: 12px;
            background: transparent;
            border: none;
            color: var(--ink-muted);
            padding: 4px 6px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: color 0.15s ease;
        }

        .password-toggle-btn:hover {
            color: var(--ink-primary);
        }

        .helper-caption {
            font-size: 0.76rem;
            color: var(--ink-secondary);
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Autocomplete Dropdown (localStorage previous inputs only) */
        .id-input-wrapper {
            position: relative;
        }

        .id-autocomplete-menu {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            right: 0;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            box-shadow: 0 14px 30px -8px rgba(15, 23, 42, 0.14);
            z-index: 1050;
            max-height: 205px;
            overflow-y: auto;
            padding: 4px;
            display: none;
        }

        .id-autocomplete-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 9px 12px;
            border-radius: 10px;
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--ink-primary);
            cursor: pointer;
            transition: background 0.12s ease;
        }

        .id-autocomplete-item:hover,
        .id-autocomplete-item.active {
            background: #f1f5f9;
            color: var(--accent-blue);
        }

        .id-autocomplete-remove {
            color: #94a3b8;
            font-size: 0.78rem;
            padding: 3px 7px;
            border-radius: 6px;
            transition: all 0.12s ease;
        }

        .id-autocomplete-remove:hover {
            background: #fee2e2;
            color: #dc2626;
        }

        /* Sleek Context Banners */
        .context-banner {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 12px 14px;
            border-radius: 14px;
            font-size: 0.81rem;
            line-height: 1.45;
            margin-bottom: 18px;
        }

        .context-banner-icon {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 0.92rem;
        }

        .banner-amber {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
        }

        .banner-amber .context-banner-icon {
            background: #fef3c7;
            color: #d97706;
        }

        .banner-blue {
            background: #eff6ff;
            border: 1px solid #dbeafe;
            color: #1e40af;
        }

        .banner-blue .context-banner-icon {
            background: #dbeafe;
            color: #2563eb;
        }

        .banner-emerald {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }

        .banner-emerald .context-banner-icon {
            background: #d1fae5;
            color: #059669;
        }

        /* Device Selector Cards */
        .device-option-card {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 12px;
            border: 1.5px solid var(--border-hairline);
            border-radius: 13px;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.18s ease;
            position: relative;
        }

        .device-option-card:hover {
            border-color: #cbd5e1;
            background: #f8fafc;
        }

        .device-option-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: #f1f5f9;
            color: var(--ink-secondary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            transition: all 0.18s ease;
        }

        .btn-check:checked+.device-option-card {
            border-color: var(--accent-blue);
            background: #eff6ff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .btn-check:checked+.device-option-card .device-option-icon {
            background: var(--accent-blue);
            color: #ffffff;
        }

        /* 6-Box Segmented Code Input (Passkey & OTP) */
        .otp-grid {
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }

        .otp-digit-box {
            width: 100%;
            max-width: 50px;
            height: 52px;
            text-align: center;
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--ink-primary);
            background: #ffffff;
            border: 1.5px solid var(--border-hairline);
            border-radius: 13px;
            outline: none;
            transition: all 0.16s ease;
            padding: 0;
        }

        .otp-digit-box:focus {
            border-color: var(--accent-blue);
            background: #f8fafc;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
            transform: translateY(-1px);
        }

        .otp-digit-box.filled {
            border-color: #94a3b8;
            background: #f8fafc;
        }

        /* Biometric Card & Divider */
        .bio-panel {
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            border: 1px solid var(--border-hairline);
            border-radius: 16px;
            padding: 14px;
            text-align: center;
            margin-bottom: 16px;
        }

        .or-divider {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--ink-muted);
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin: 14px 0;
        }

        .or-divider::before,
        .or-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border-hairline);
        }

        .mock-otp-chip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f0fdf4;
            border: 1px dashed #34d399;
            color: #065f46;
            border-radius: 12px;
            padding: 9px 14px;
            font-size: 0.82rem;
            margin-bottom: 14px;
        }

        /* Crisp Action Buttons */
        .btn-clean {
            height: 48px;
            border-radius: 13px;
            font-size: 0.92rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            transition: all 0.18s ease;
        }

        .btn-clean:active:not(:disabled) {
            transform: scale(0.99);
        }

        .btn-ink-primary {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #ffffff;
            box-shadow: 0 8px 18px -6px rgba(15, 23, 42, 0.35);
        }

        .btn-ink-primary:hover:not(:disabled) {
            background: linear-gradient(135deg, #020617 0%, #172554 100%);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 12px 22px -6px rgba(30, 58, 138, 0.42);
        }

        .btn-gold-primary {
            background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%);
            color: #ffffff;
            box-shadow: 0 8px 18px -6px rgba(217, 119, 6, 0.38);
        }

        .btn-gold-primary:hover:not(:disabled) {
            background: linear-gradient(135deg, #b45309 0%, #d97706 100%);
            color: #ffffff;
            transform: translateY(-1px);
        }

        .btn-emerald-primary {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: #ffffff;
            box-shadow: 0 8px 18px -6px rgba(5, 150, 105, 0.38);
        }

        .btn-emerald-primary:hover:not(:disabled) {
            background: linear-gradient(135deg, #047857 0%, #059669 100%);
            color: #ffffff;
            transform: translateY(-1px);
        }

        .btn-bio-outline {
            background: #ffffff;
            color: var(--accent-royal);
            border: 1.5px solid #cbd5e1;
            height: 44px;
            border-radius: 12px;
            font-size: 0.86rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.16s ease;
        }

        .btn-bio-outline:hover:not(:disabled) {
            border-color: var(--accent-blue);
            background: #eff6ff;
            color: var(--accent-blue);
        }

        .subtle-link-btn {
            background: transparent;
            border: none;
            color: var(--ink-secondary);
            font-size: 0.8rem;
            font-weight: 600;
            padding: 4px 0;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.15s ease;
        }

        .subtle-link-btn:hover {
            color: var(--ink-primary);
        }

        .timer-pill {
            font-size: 0.74rem;
            font-weight: 700;
            color: #dc2626;
            background: #fef2f2;
            border: 1px solid #fecaca;
            padding: 2px 8px;
            border-radius: 999px;
        }

        .footer-trust {
            text-align: center;
            margin-top: 18px;
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--ink-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
    </style>
</head>

<body>

    <div class="auth-shell">
        <div class="auth-card">

            <!-- Clean Minimal Brand Header -->
            <div class="text-center">
                <div class="brand-mark">
                    <i class="fas fa-shield-halved"></i>
                </div>
                <h1 class="auth-title">Employee Workspace</h1>
                <p class="auth-subtitle">Sign in securely to your staff portal</p>
            </div>

            <!-- 3-Step Visual Progress Tracker -->
            <div class="step-tracker">
                <div class="tracker-node active" id="track-step-1">
                    <span class="tracker-dot">1</span>
                    <span>Identity</span>
                </div>
                <div class="tracker-line" id="track-line-1"></div>
                <div class="tracker-node" id="track-step-2">
                    <span class="tracker-dot">2</span>
                    <span>Security</span>
                </div>
                <div class="tracker-line" id="track-line-2"></div>
                <div class="tracker-node" id="track-step-3">
                    <span class="tracker-dot">3</span>
                    <span>Verify</span>
                </div>
            </div>

            <!-- =============================================================== -->
            <!-- STEP 1: LAYER 1 — PANEL ID & DEVICE LIST VERIFICATION           -->
            <!-- =============================================================== -->
            <div id="step-1-id" class="step-section active">
                <form id="verifyIdForm" autocomplete="on">
                    <div class="mb-4 id-input-wrapper">
                        <label for="panel_id_input" class="field-label">Employee Panel ID</label>
                        <div class="input-shell">
                            <i class="fas fa-id-badge input-icon-left"></i>
                            <input type="text" name="panel_id" class="clean-input text-uppercase" id="panel_id_input"
                                placeholder="Enter ID (e.g. EMP101)" required autocomplete="off" autofocus>
                        </div>

                        <!-- Autocomplete Suggestions Dropdown (Saved Input History from localStorage) -->
                        <div id="panelIdAutocompleteMenu" class="id-autocomplete-menu"></div>

                        <div class="helper-caption">
                            <i class="fas fa-circle-info text-primary"></i>
                            <span>Aapka authorized Office ya Personal device automatically verify hoga.</span>
                        </div>
                    </div>

                    <button type="submit" class="btn-clean btn-ink-primary w-100" id="btnVerifyId">
                        <span>Continue</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>
            </div>

            <!-- =============================================================== -->
            <!-- STEP 2A: FIRST-TIME DEVICE BINDING (PRIMARY / SECONDARY SLOT)   -->
            <!-- =============================================================== -->
            <div id="step-2-password" class="step-section">
                <div class="context-banner banner-amber">
                    <div class="context-banner-icon">
                        <i class="fas fa-laptop-medical"></i>
                    </div>
                    <div>
                        <div class="fw-bold" id="bindSlotBadge">Device Binding Required</div>
                        <div class="opacity-90" id="bindSlotMsg">Enter password to register this device to your profile.
                        </div>
                    </div>
                </div>

                <form id="bindDeviceForm">
                    <!-- Device Type Selector (Shown for Primary Device Binding) -->
                    <div id="deviceTypeWrapper" class="mb-3">
                        <label class="field-label">Select Device Type</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="device_type_radio" id="devTypeOffice"
                                    value="office" checked>
                                <label class="device-option-card w-100" for="devTypeOffice">
                                    <span class="device-option-icon"><i class="fas fa-building"></i></span>
                                    <div>
                                        <div class="fw-bold" style="font-size: 0.82rem;">Office</div>
                                        <div class="text-muted" style="font-size: 0.7rem;">Workstation</div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="device_type_radio" id="devTypePersonal"
                                    value="personal">
                                <label class="device-option-card w-100" for="devTypePersonal">
                                    <span class="device-option-icon"><i class="fas fa-mobile-screen-button"></i></span>
                                    <div>
                                        <div class="fw-bold" style="font-size: 0.82rem;">Personal</div>
                                        <div class="text-muted" style="font-size: 0.7rem;">Phone / Laptop</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="panel_password_input" class="field-label">Account Password</label>
                        <div class="input-shell">
                            <i class="fas fa-lock input-icon-left"></i>
                            <input type="password" class="clean-input pe-5" id="panel_password_input"
                                placeholder="Enter your password" required autocomplete="current-password">
                            <button type="button" class="password-toggle-btn" id="togglePasswordBtn"
                                title="Show/Hide Password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-clean btn-ink-primary w-100" id="btnBindDevice">
                        <i class="fas fa-link"></i>
                        <span>Bind Device & Continue</span>
                    </button>
                </form>

                <div class="text-center mt-3">
                    <button type="button" class="subtle-link-btn back-btn">
                        <i class="fas fa-arrow-left"></i> Change Employee ID
                    </button>
                </div>
            </div>

            <!-- =============================================================== -->
            <!-- STEP 2C: LAYER 2 — PASSKEY OR FINGERPRINT VERIFICATION          -->
            <!-- =============================================================== -->
            <div id="step-2c-passkey" class="step-section">
                <div class="context-banner banner-blue">
                    <div class="context-banner-icon">
                        <i class="fas fa-circle-check"></i>
                    </div>
                    <div>
                        <div class="fw-bold" id="verifiedDeviceBadge">Authorized Device</div>
                        <div class="opacity-90" id="passkeyLayerMsg">6-digit Passkey enter karein ya Fingerprint scan
                            karein.</div>
                    </div>
                </div>

                <!-- Fingerprint Option on Layer 2 -->
                <div id="passkeyBioBox" class="bio-panel d-none">
                    <button type="button" class="btn-bio-outline w-100" id="btnPasskeyFingerprint">
                        <i class="fas fa-fingerprint text-primary fs-5"></i>
                        <span>Verify with Fingerprint</span>
                    </button>
                    <div class="small text-muted mt-2" style="font-size: 0.74rem;" id="passkeyBioStatus">
                        Sensor par finger lagayein ya neeche 6-digit Passkey enter karein
                    </div>
                    <div class="or-divider mb-0">or enter 6-digit passkey</div>
                </div>

                <form id="verifyPasskeyForm">
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="field-label mb-0">6-Digit Security Passkey</label>
                            <button type="button" class="subtle-link-btn py-0" id="togglePasskeyMaskBtn"
                                style="font-size: 0.74rem;">
                                <i class="fas fa-eye"></i> Show
                            </button>
                        </div>

                        <!-- Hidden synced input for form & JS compatibility -->
                        <input type="hidden" id="panel_passkey_input" required>

                        <!-- 6 Clean Segmented Boxes -->
                        <div class="otp-grid" id="passkeyBoxesGrid">
                            <input type="password" class="otp-digit-box passkey-box" maxlength="1"
                                inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="password" class="otp-digit-box passkey-box" maxlength="1"
                                inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="password" class="otp-digit-box passkey-box" maxlength="1"
                                inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="password" class="otp-digit-box passkey-box" maxlength="1"
                                inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="password" class="otp-digit-box passkey-box" maxlength="1"
                                inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="password" class="otp-digit-box passkey-box" maxlength="1"
                                inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                        </div>
                    </div>

                    <button type="submit" class="btn-clean btn-gold-primary w-100" id="btnVerifyPasskey">
                        <span>Verify Passkey</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>

                <div class="text-center mt-3">
                    <button type="button" class="subtle-link-btn back-btn">
                        <i class="fas fa-arrow-left"></i> Change Employee ID
                    </button>
                </div>
            </div>

            <!-- =============================================================== -->
            <!-- STEP 3: LAYER 3 — OTP OR FINGERPRINT -> DIRECT DASHBOARD        -->
            <!-- =============================================================== -->
            <div id="step-3-otp" class="step-section">
                <div class="context-banner banner-emerald">
                    <div class="context-banner-icon">
                        <i class="fas fa-lock-open"></i>
                    </div>
                    <div>
                        <div class="fw-bold">Passkey Verified</div>
                        <div class="opacity-90" id="otpLayerMsg">Fingerprint scan karein ya OTP enter karke Dashboard
                            kholein.</div>
                    </div>
                </div>

                <!-- Mock OTP Display (Shown when Email OTP mode is off) -->
                <div id="mockOtpBanner" class="mock-otp-chip d-none">
                    <span><i class="fas fa-bolt me-1"></i> Instant Verification OTP</span>
                    <strong class="fs-6" style="letter-spacing: 2px;" id="mockOtpCode">------</strong>
                </div>

                <!-- Fingerprint Direct Login Option on Layer 3 -->
                <div id="otpBioBox" class="bio-panel d-none">
                    <button type="button" class="btn-bio-outline w-100" id="btnOtpFingerprint"
                        style="color: #059669; border-color: #a7f3d0;">
                        <i class="fas fa-fingerprint fs-5"></i>
                        <span>Login with Fingerprint</span>
                    </button>
                    <div class="small text-muted mt-2" style="font-size: 0.74rem;" id="otpBioStatus">
                        Fingerprint scan karte hi direct Dashboard khulega
                    </div>
                    <div class="or-divider mb-0">or enter 6-digit otp</div>
                </div>

                <form id="verifyOtpForm">
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="field-label mb-0">Enter 6-Digit OTP</label>
                            <span class="timer-pill" id="otpTimerText">03:00</span>
                        </div>

                        <!-- Hidden synced input for form & JS compatibility -->
                        <input type="hidden" id="panel_otp_input" required>

                        <!-- 6 Clean Segmented Boxes -->
                        <div class="otp-grid" id="otpBoxesGrid">
                            <input type="text" class="otp-digit-box otp-box" maxlength="1" inputmode="numeric"
                                pattern="[0-9]*" autocomplete="one-time-code">
                            <input type="text" class="otp-digit-box otp-box" maxlength="1" inputmode="numeric"
                                pattern="[0-9]*" autocomplete="off">
                            <input type="text" class="otp-digit-box otp-box" maxlength="1" inputmode="numeric"
                                pattern="[0-9]*" autocomplete="off">
                            <input type="text" class="otp-digit-box otp-box" maxlength="1" inputmode="numeric"
                                pattern="[0-9]*" autocomplete="off">
                            <input type="text" class="otp-digit-box otp-box" maxlength="1" inputmode="numeric"
                                pattern="[0-9]*" autocomplete="off">
                            <input type="text" class="otp-digit-box otp-box" maxlength="1" inputmode="numeric"
                                pattern="[0-9]*" autocomplete="off">
                        </div>
                    </div>

                    <button type="submit" class="btn-clean btn-emerald-primary w-100" id="btnVerifyOtp">
                        <i class="fas fa-right-to-bracket"></i>
                        <span>Verify & Open Dashboard</span>
                    </button>
                </form>

                <div class="d-flex justify-content-between align-items-center mt-3 pt-1">
                    <button type="button" class="subtle-link-btn back-btn">
                        <i class="fas fa-arrow-left"></i> Change ID
                    </button>
                    <button type="button" class="subtle-link-btn text-primary" id="btnResendOtp">
                        <i class="fas fa-rotate-right"></i> Resend OTP
                    </button>
                </div>
            </div>

        </div>

        <div class="footer-trust">
            <i class="fas fa-shield-check text-success"></i>
            <span>Zero-Trust Device Binding & WebAuthn Encrypted</span>
        </div>
    </div>

    <!-- jQuery & Bootstrap Bundle & SweetAlert2 -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            // =========================================================================
            // 0. INITIALIZE CSRF, DEVICE TOKEN & STATE VARIABLES
            // =========================================================================
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                }
            });

            function getOrCreateDeviceToken() {
                let token = localStorage.getItem('emp_device_token');
                if (!token) {
                    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                        token = window.crypto.randomUUID().replace(/-/g, '');
                    } else {
                        token = 'dev_' + Date.now().toString(36) + Math.random().toString(36).substring(2, 14);
                    }
                    localStorage.setItem('emp_device_token', token);
                }
                return token;
            }

            const deviceToken = getOrCreateDeviceToken();
            let currentPanelId = '';
            let currentBindSlot = 'primary';
            let cachedPasskeyBioOpts = null;
            let isPasskeyBioScanning = false;
            let cachedOtpBioOpts = null;
            let isOtpBioScanning = false;
            let otpCountdownInterval = null;

            // =========================================================================
            // UI HELPERS: STEP TRACKER, PASSWORD TOGGLE & 6-BOX PIN/OTP INPUTS
            // =========================================================================
            function setStepProgress(stepNum) {
                $('#track-step-1, #track-step-2, #track-step-3').removeClass('active done');
                $('#track-line-1, #track-line-2').removeClass('done');

                if (stepNum === 1) {
                    $('#track-step-1').addClass('active');
                } else if (stepNum === 2) {
                    $('#track-step-1').addClass('done');
                    $('#track-line-1').addClass('done');
                    $('#track-step-2').addClass('active');
                } else if (stepNum === 3) {
                    $('#track-step-1, #track-step-2').addClass('done');
                    $('#track-line-1, #track-line-2').addClass('done');
                    $('#track-step-3').addClass('active');
                }
            }

            $('#togglePasswordBtn').on('click', function() {
                const inp = $('#panel_password_input');
                const isPwd = inp.attr('type') === 'password';
                inp.attr('type', isPwd ? 'text' : 'password');
                $(this).find('i').toggleClass('fa-eye fa-eye-slash');
            });

            let passkeyVisible = false;
            $('#togglePasskeyMaskBtn').on('click', function() {
                passkeyVisible = !passkeyVisible;
                $('.passkey-box').attr('type', passkeyVisible ? 'text' : 'password');
                $(this).html(passkeyVisible ? '<i class="fas fa-eye-slash"></i> Hide' :
                    '<i class="fas fa-eye"></i> Show');
            });

            function bindDigitBoxes(boxSelector, hiddenInputSelector) {
                const boxes = $(boxSelector);

                function syncValue() {
                    let combined = '';
                    boxes.each(function() {
                        const v = $(this).val();
                        $(this).toggleClass('filled', v.length > 0);
                        combined += v;
                    });
                    $(hiddenInputSelector).val(combined);
                }

                boxes.on('input', function() {
                    const clean = this.value.replace(/\D/g, '');
                    this.value = clean.slice(-1);
                    syncValue();
                    if (this.value && boxes.index(this) < boxes.length - 1) {
                        boxes.eq(boxes.index(this) + 1).focus();
                    }
                });

                boxes.on('keydown', function(e) {
                    const idx = boxes.index(this);
                    if (e.key === 'Backspace' && !this.value && idx > 0) {
                        boxes.eq(idx - 1).val('').focus();
                        syncValue();
                    } else if (e.key === 'ArrowLeft' && idx > 0) {
                        boxes.eq(idx - 1).focus();
                    } else if (e.key === 'ArrowRight' && idx < boxes.length - 1) {
                        boxes.eq(idx + 1).focus();
                    }
                });

                boxes.on('paste', function(e) {
                    e.preventDefault();
                    const pasted = (e.originalEvent.clipboardData || window.clipboardData)
                        .getData('text').replace(/\D/g, '').slice(0, boxes.length);
                    if (!pasted) return;
                    boxes.each(function(i) {
                        $(this).val(pasted[i] || '');
                    });
                    syncValue();
                    const focusIdx = Math.min(pasted.length, boxes.length - 1);
                    boxes.eq(focusIdx).focus();
                });
            }

            function clearDigitBoxes(boxSelector, hiddenInputSelector, autoFocus = false) {
                $(boxSelector).val('').removeClass('filled');
                $(hiddenInputSelector).val('');
                if (autoFocus) {
                    $(boxSelector).first().focus();
                }
            }

            bindDigitBoxes('.passkey-box', '#panel_passkey_input');
            bindDigitBoxes('.otp-box', '#panel_otp_input');

            // =========================================================================
            // INPUT AUTOCOMPLETE HISTORY (localStorage — ONLY PREVIOUSLY ENTERED IDs)
            // =========================================================================
            const INPUT_HISTORY_KEY = 'emp_panel_id_input_history';

            function getSavedInputHistory() {
                try {
                    const list = JSON.parse(localStorage.getItem(INPUT_HISTORY_KEY) || '[]');
                    return Array.isArray(list) ? list : [];
                } catch (e) {
                    return [];
                }
            }

            function saveInputToHistory(panelId) {
                if (!panelId) return;
                const cleanId = String(panelId).trim().toUpperCase();
                if (!cleanId) return;
                let list = getSavedInputHistory().filter(item => item !== cleanId);
                list.unshift(cleanId);
                list = list.slice(0, 8);
                localStorage.setItem(INPUT_HISTORY_KEY, JSON.stringify(list));
            }

            function removeInputFromHistory(panelId) {
                const list = getSavedInputHistory().filter(item => item !== panelId);
                localStorage.setItem(INPUT_HISTORY_KEY, JSON.stringify(list));
            }

            function renderAutocompleteDropdown(filterText = '') {
                const menu = $('#panelIdAutocompleteMenu');
                const query = String(filterText).trim().toUpperCase();
                const allItems = getSavedInputHistory();
                const matched = query ? allItems.filter(id => id.includes(query)) : allItems;

                menu.empty();

                if (matched.length === 0) {
                    menu.hide();
                    return;
                }

                matched.forEach(id => {
                    const row = $(`
                        <div class="id-autocomplete-item" data-id="${id}">
                            <span><i class="fas fa-history text-muted me-2"></i>${id}</span>
                            <span class="id-autocomplete-remove" data-remove="${id}" title="Remove">
                                <i class="fas fa-times"></i>
                            </span>
                        </div>
                    `);
                    menu.append(row);
                });

                menu.show();
            }

            $('#panel_id_input').on('focus click', function() {
                renderAutocompleteDropdown($(this).val());
            });

            $('#panel_id_input').on('input', function() {
                renderAutocompleteDropdown($(this).val());
            });

            $(document).on('mousedown', function(e) {
                if (!$(e.target).closest('.id-input-wrapper').length) {
                    $('#panelIdAutocompleteMenu').hide();
                }
            });

            $(document).on('click', '.id-autocomplete-item', function(e) {
                if ($(e.target).closest('.id-autocomplete-remove').length) return;
                const selectedId = $(this).attr('data-id');
                $('#panel_id_input').val(selectedId);
                $('#panelIdAutocompleteMenu').hide();
            });

            $(document).on('click', '.id-autocomplete-remove', function(e) {
                e.stopPropagation();
                const removeId = $(this).attr('data-remove');
                removeInputFromHistory(removeId);
                renderAutocompleteDropdown($('#panel_id_input').val());
            });

            // =========================================================================
            // WEBAUTHN BASE64URL HELPERS
            // =========================================================================
            function b64UrlToBuf(base64url) {
                const padding = '='.repeat((4 - (base64url.length % 4)) % 4);
                const base64 = (base64url + padding).replace(/-/g, '+').replace(/_/g, '/');
                const rawData = window.atob(base64);
                const outputArray = new Uint8Array(rawData.length);
                for (let i = 0; i < rawData.length; ++i) {
                    outputArray[i] = rawData.charCodeAt(i);
                }
                return outputArray.buffer;
            }

            function bufToB64Url(buffer) {
                const bytes = new Uint8Array(buffer);
                let binary = '';
                for (let i = 0; i < bytes.byteLength; i++) {
                    binary += String.fromCharCode(bytes[i]);
                }
                return window.btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
            }

            // =========================================================================
            // GEOLOCATION HELPER (NON-BLOCKING)
            // =========================================================================
            function getCoordinates() {
                return new Promise((resolve) => {
                    if (!navigator.geolocation) {
                        return resolve({
                            lat: 'Not Supported',
                            lng: 'Not Supported'
                        });
                    }
                    navigator.geolocation.getCurrentPosition(
                        (pos) => resolve({
                            lat: String(pos.coords.latitude),
                            lng: String(pos.coords.longitude)
                        }),
                        () => resolve({
                            lat: 'Location Denied',
                            lng: 'Location Denied'
                        }), {
                            enableHighAccuracy: false,
                            timeout: 4000,
                            maximumAge: 60000
                        }
                    );
                });
            }

            // =========================================================================
            // AUTH SUCCESS HANDLER -> SAVE emp_token & REDIRECT TO DASHBOARD
            // =========================================================================
            function completeLoginAndRedirect(res) {
                if (otpCountdownInterval) clearInterval(otpCountdownInterval);

                const token = res.emp_token || res.token || res.access_token || (res.data && res.data.token);
                const panelId = res.emp_panel_id || res.panel_id || currentPanelId;

                if (token) {
                    localStorage.setItem('emp_token', token);
                    localStorage.setItem('employee_token', token);
                    localStorage.setItem('auth_token', token);
                }
                if (panelId) {
                    localStorage.setItem('emp_panel_id', panelId);
                    saveInputToHistory(panelId);
                }
                if (res.employee) {
                    localStorage.setItem('employee_profile', JSON.stringify(res.employee));
                }

                Swal.fire({
                    icon: 'success',
                    title: 'Access Granted!',
                    text: res.message || 'Redirecting to Employee Dashboard...',
                    timer: 900,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = res.redirect_url || '/employee/dashboard';
                });
            }

            // =========================================================================
            // STEP 1: SUBMIT PANEL ID -> BACKGROUND DEVICE LIST CHECK
            // =========================================================================
            $('#verifyIdForm').on('submit', async function(e) {
                e.preventDefault();
                const panelId = $('#panel_id_input').val().trim();
                if (!panelId) return;

                $('#panelIdAutocompleteMenu').hide();
                saveInputToHistory(panelId);

                const btn = $('#btnVerifyId');
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm"></span><span>Checking Device...</span>'
                );

                const coords = await getCoordinates();
                sendVerifyRequest(panelId, coords.lat, coords.lng, btn);
            });

            function sendVerifyRequest(panelId, lat, lng, btn) {
                $.ajax({
                    url: '/api/v1/employee/verify-id',
                    type: 'POST',
                    data: {
                        panel_id: panelId,
                        device_token: deviceToken,
                        latitude: lat,
                        longitude: lng
                    },
                    success: function(res) {
                        currentPanelId = res.panel_id || panelId;
                        saveInputToHistory(currentPanelId);

                        if (res.status === 'require_password') {
                            currentBindSlot = res.bind_slot || 'primary';
                            setStepProgress(2);
                            $('.step-section').removeClass('active');
                            $('#step-2-password').addClass('active');

                            if (currentBindSlot === 'secondary') {
                                $('#bindSlotBadge').text('Secondary Device Binding');
                                $('#deviceTypeWrapper').addClass('d-none');
                            } else {
                                $('#bindSlotBadge').text('Primary Device Binding');
                                $('#deviceTypeWrapper').removeClass('d-none');
                            }
                            $('#bindSlotMsg').text(res.message ||
                                'Enter password to bind this device to your account.');
                            $('#panel_password_input').val('').focus();

                        } else if (res.status === 'require_passkey') {
                            openPasskeyLayer(res);

                        } else if (res.status === 'require_otp') {
                            handleOtpOrMobileBiometric(currentPanelId, res);

                        } else {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Notice',
                                text: res.message || 'Unexpected response from server.'
                            });
                        }
                    },
                    error: function(err) {
                        const msg = err.responseJSON ? err.responseJSON.message :
                            'Invalid Panel ID or inactive account.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Unauthorized Access',
                            text: msg
                        });
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(
                            '<span>Continue</span><i class="fas fa-arrow-right"></i>');
                    }
                });
            }

            // =========================================================================
            // STEP 2A: FIRST-TIME DEVICE BINDING FORM SUBMIT
            // =========================================================================
            $('#bindDeviceForm').on('submit', async function(e) {
                e.preventDefault();
                const password = $('#panel_password_input').val();
                if (!password) return;

                const btn = $('#btnBindDevice');
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm"></span><span>Binding Device...</span>'
                );

                const coords = await getCoordinates();
                const selectedDeviceType = (currentBindSlot === 'secondary') ?
                    'secondary' :
                    ($('input[name="device_type_radio"]:checked').val() || 'office');

                $.ajax({
                    url: '/api/v1/employee/bind-device',
                    type: 'POST',
                    data: {
                        panel_id: currentPanelId,
                        panel_password: password,
                        device_token: deviceToken,
                        device_type: selectedDeviceType,
                        latitude: coords.lat,
                        longitude: coords.lng
                    },
                    success: function(res) {
                        if (res.status === 'require_passkey') {
                            openPasskeyLayer(res);
                        } else if (res.status === 'require_otp') {
                            handleOtpOrMobileBiometric(currentPanelId, res);
                        } else if (res.status === 'success') {
                            completeLoginAndRedirect(res);
                        } else {
                            Swal.fire('Notice', res.message || 'Device bound successfully.',
                                'info');
                        }
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON ? xhr.responseJSON.message :
                            'Device binding failed! Check password.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Binding Failed',
                            text: msg
                        });
                        $('#panel_password_input').val('').focus();
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(
                            '<i class="fas fa-link"></i><span>Bind Device & Continue</span>'
                            );
                    }
                });
            });

            // =========================================================================
            // STEP 2C (LAYER 2): PASSKEY OR FINGERPRINT VERIFICATION
            // =========================================================================
            async function openPasskeyLayer(res) {
                setStepProgress(2);
                $('.step-section').removeClass('active');
                $('#step-2c-passkey').addClass('active');
                clearDigitBoxes('.passkey-box', '#panel_passkey_input', false);
                $('#verifiedDeviceBadge').text(res.device_label || 'Authorized Device');
                $('#passkeyLayerMsg').text(res.message ||
                    '6-digit Passkey enter karein ya Fingerprint scan karein.');

                cachedPasskeyBioOpts = null;
                if (res.biometric_registered && res.biometric_options && window.PublicKeyCredential && window
                    .isSecureContext) {
                    cachedPasskeyBioOpts = res.biometric_options;
                    $('#passkeyBioBox').removeClass('d-none');
                    $('#passkeyBioStatus').text(
                        'Sensor par finger lagayein ya neeche 6-digit Passkey enter karein');
                    await triggerPasskeyFingerprintScan();
                } else {
                    $('#passkeyBioBox').addClass('d-none');
                    $('.passkey-box').first().focus();
                }
            }

            async function triggerPasskeyFingerprintScan() {
                if (!cachedPasskeyBioOpts || isPasskeyBioScanning) return;
                isPasskeyBioScanning = true;
                const activeOpts = cachedPasskeyBioOpts;
                cachedPasskeyBioOpts = null;

                try {
                    const opts = JSON.parse(JSON.stringify(activeOpts));
                    opts.challenge = b64UrlToBuf(opts.challenge);
                    opts.allowCredentials = opts.allowCredentials.map(c => ({
                        ...c,
                        id: b64UrlToBuf(c.id)
                    }));

                    const assertion = await navigator.credentials.get({
                        publicKey: opts
                    });
                    $('#passkeyBioStatus').text('Fingerprint verified! Layer 3 load ho raha hai...');

                    const res = await $.ajax({
                        url: '/api/v1/employee/biometric/verify-passkey',
                        type: 'POST',
                        data: {
                            panel_id: currentPanelId,
                            device_token: deviceToken,
                            credential_id: assertion.id,
                            clientDataJSON: bufToB64Url(assertion.response.clientDataJSON),
                            authenticatorData: bufToB64Url(assertion.response.authenticatorData),
                            signature: bufToB64Url(assertion.response.signature),
                            userHandle: assertion.response.userHandle ? bufToB64Url(assertion.response
                                .userHandle) : ''
                        }
                    });

                    if (res && res.status === 'require_otp') {
                        await handleOtpOrMobileBiometric(currentPanelId, res);
                    }
                } catch (err) {
                    cachedPasskeyBioOpts = activeOpts;
                    const msg = (err && err.responseJSON && err.responseJSON.message) ?
                        err.responseJSON.message :
                        'Fingerprint cancel hua — dubara button dabayein ya 6-digit Passkey enter karein.';
                    $('#passkeyBioStatus').text(msg);
                    $('.passkey-box').first().focus();
                } finally {
                    isPasskeyBioScanning = false;
                }
            }

            $('#btnPasskeyFingerprint').on('click', function() {
                triggerPasskeyFingerprintScan();
            });

            $('#verifyPasskeyForm').on('submit', function(e) {
                e.preventDefault();
                const passkey = $('#panel_passkey_input').val().trim();
                if (passkey.length !== 6) {
                    $('.passkey-box').filter(function() {
                        return !this.value;
                    }).first().focus();
                    return Swal.fire('Warning', 'Please enter a valid 6-digit Passkey.', 'warning');
                }

                const btn = $('#btnVerifyPasskey');
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm"></span><span>Verifying Passkey...</span>'
                );

                $.ajax({
                    url: '/api/v1/employee/verify-passkey',
                    type: 'POST',
                    data: {
                        panel_id: currentPanelId,
                        passkey: passkey,
                        device_token: deviceToken
                    },
                    success: function(res) {
                        if (res && res.status === 'require_otp') {
                            handleOtpOrMobileBiometric(currentPanelId, res);
                        }
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON ? xhr.responseJSON.message :
                            'Passkey verification failed!';
                        Swal.fire({
                            icon: 'error',
                            title: 'Passkey Error',
                            text: msg
                        });
                        clearDigitBoxes('.passkey-box', '#panel_passkey_input', true);
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(
                            '<span>Verify Passkey</span><i class="fas fa-arrow-right"></i>');
                    }
                });
            });

            // =========================================================================
            // STEP 3 (LAYER 3): OTP OR FINGERPRINT -> DIRECT DASHBOARD
            // =========================================================================
            function startOtpTimer(seconds = 180) {
                if (otpCountdownInterval) clearInterval(otpCountdownInterval);
                let remaining = seconds;

                function updateDisplay() {
                    const mins = String(Math.floor(remaining / 60)).padStart(2, '0');
                    const secs = String(remaining % 60).padStart(2, '0');
                    $('#otpTimerText').text(`${mins}:${secs}`);
                }

                updateDisplay();
                otpCountdownInterval = setInterval(() => {
                    remaining--;
                    if (remaining <= 0) {
                        clearInterval(otpCountdownInterval);
                        $('#otpTimerText').text('Expired');
                    } else {
                        updateDisplay();
                    }
                }, 1000);
            }

            async function handleOtpOrMobileBiometric(panelId, res) {
                setStepProgress(3);
                $('.step-section').removeClass('active');
                $('#step-3-otp').addClass('active');
                clearDigitBoxes('.otp-box', '#panel_otp_input', false);
                $('#otpLayerMsg').text(res.message ||
                    'Fingerprint scan karein ya OTP enter karke Dashboard kholein.');

                if (res.mock_otp) {
                    $('#mockOtpCode').text(res.mock_otp);
                    $('#mockOtpBanner').removeClass('d-none');
                } else {
                    $('#mockOtpBanner').addClass('d-none');
                }

                startOtpTimer(180);

                cachedOtpBioOpts = null;
                if (!res.email_otp_mode && res.biometric_registered && res.biometric_options && window
                    .PublicKeyCredential && window.isSecureContext) {
                    cachedOtpBioOpts = res.biometric_options;
                    $('#otpBioBox').removeClass('d-none');
                    $('#otpBioStatus').text('Fingerprint scan karte hi direct Dashboard khulega');
                    await triggerOtpFingerprintLogin();
                } else {
                    $('#otpBioBox').addClass('d-none');
                    $('.otp-box').first().focus();
                }
            }

            async function triggerOtpFingerprintLogin() {
                if (!cachedOtpBioOpts || isOtpBioScanning) return;
                isOtpBioScanning = true;
                const activeOpts = cachedOtpBioOpts;
                cachedOtpBioOpts = null;

                try {
                    const opts = JSON.parse(JSON.stringify(activeOpts));
                    opts.challenge = b64UrlToBuf(opts.challenge);
                    opts.allowCredentials = opts.allowCredentials.map(c => ({
                        ...c,
                        id: b64UrlToBuf(c.id)
                    }));

                    const assertion = await navigator.credentials.get({
                        publicKey: opts
                    });
                    $('#otpBioStatus').text('Fingerprint verified! Dashboard open ho raha hai...');

                    const coords = await getCoordinates();

                    const res = await $.ajax({
                        url: '/api/v1/employee/biometric/login-verify',
                        type: 'POST',
                        data: {
                            panel_id: currentPanelId,
                            device_token: deviceToken,
                            latitude: coords.lat,
                            longitude: coords.lng,
                            credential_id: assertion.id,
                            clientDataJSON: bufToB64Url(assertion.response.clientDataJSON),
                            authenticatorData: bufToB64Url(assertion.response.authenticatorData),
                            signature: bufToB64Url(assertion.response.signature),
                            userHandle: assertion.response.userHandle ? bufToB64Url(assertion.response
                                .userHandle) : ''
                        }
                    });

                    if (res && res.status === 'success') {
                        completeLoginAndRedirect(res);
                    }
                } catch (err) {
                    cachedOtpBioOpts = activeOpts;
                    const msg = (err && err.responseJSON && err.responseJSON.message) ?
                        err.responseJSON.message :
                        'Fingerprint cancel hua — dubara scan karein ya neeche 6-digit OTP enter karein.';
                    $('#otpBioStatus').text(msg);
                    $('.otp-box').first().focus();
                } finally {
                    isOtpBioScanning = false;
                }
            }

            $('#btnOtpFingerprint').on('click', function() {
                triggerOtpFingerprintLogin();
            });

            $('#verifyOtpForm').on('submit', async function(e) {
                e.preventDefault();
                const otp = $('#panel_otp_input').val().trim();
                if (otp.length !== 6) {
                    $('.otp-box').filter(function() {
                        return !this.value;
                    }).first().focus();
                    return Swal.fire('Warning', 'Please enter a valid 6-digit OTP.', 'warning');
                }

                const btn = $('#btnVerifyOtp');
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm"></span><span>Verifying OTP...</span>'
                );

                const coords = await getCoordinates();

                $.ajax({
                    url: '/api/v1/employee/verify-otp',
                    type: 'POST',
                    data: {
                        panel_id: currentPanelId,
                        panel_otp: otp,
                        device_token: deviceToken,
                        latitude: coords.lat,
                        longitude: coords.lng
                    },
                    success: function(res) {
                        if (res && res.status === 'success') {
                            completeLoginAndRedirect(res);
                        }
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON ? xhr.responseJSON.message :
                            'Invalid or expired OTP!';
                        Swal.fire({
                            icon: 'error',
                            title: 'OTP Verification Failed',
                            text: msg
                        });
                        clearDigitBoxes('.otp-box', '#panel_otp_input', true);
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(
                            '<i class="fas fa-right-to-bracket"></i><span>Verify & Open Dashboard</span>'
                        );
                    }
                });
            });

            // =========================================================================
            // RESEND OTP & BACK NAVIGATION
            // =========================================================================
            $('#btnResendOtp').on('click', function() {
                const btn = $(this);
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Sending...');

                $.ajax({
                    url: '/api/v1/employee/resend-otp',
                    type: 'POST',
                    data: {
                        panel_id: currentPanelId,
                        device_token: deviceToken
                    },
                    success: function(res) {
                        handleOtpOrMobileBiometric(currentPanelId, res);
                        Swal.fire({
                            icon: 'success',
                            title: 'OTP Resent',
                            text: res.message || 'Naya OTP generate ho gaya hai.',
                            timer: 1200,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON ? xhr.responseJSON.message :
                            'Unable to resend OTP right now.';
                        Swal.fire('Error', msg, 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(
                            '<i class="fas fa-rotate-right"></i> Resend OTP');
                    }
                });
            });

            $('.back-btn').on('click', function() {
                if (otpCountdownInterval) clearInterval(otpCountdownInterval);
                cachedPasskeyBioOpts = null;
                cachedOtpBioOpts = null;
                $('#panel_password_input').val('');
                clearDigitBoxes('.passkey-box', '#panel_passkey_input', false);
                clearDigitBoxes('.otp-box', '#panel_otp_input', false);

                setStepProgress(1);
                $('.step-section').removeClass('active');
                $('#step-1-id').addClass('active');
                $('#panel_id_input').focus();
            });
        });
    </script>

</body>

</html>
