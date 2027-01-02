<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal - JankiVilla Real Estate ERP</title>
    <link rel="icon" type="image/png" href="{{ asset('uploads/harihomes1-logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('uploads/harihomes1-logo.png') }}">
    @vite(['resources/js/app.js'])

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --gold: #d4af37;
            --gold-bright: #f5d76e;
            --navy: #0b132b;
            --navy-mid: #16213e;
            --primary: #0d6efd;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            min-height: 100vh;
            overflow-x: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            transition: background 1.5s ease;
        }

        /* ==========================================
           DYNAMIC TIME-OF-DAY SKY THEMES
        ========================================== */
        body.theme-sunrise {
            background: linear-gradient(180deg, #1e2952 0%, #6b4e71 32%, #e07a5f 68%, #f2cc8f 100%);
        }

        body.theme-day {
            background: linear-gradient(180deg, #1e6091 0%, #34a0a4 45%, #76c893 80%, #d9ed92 100%);
            background: linear-gradient(180deg, #0f4c81 0%, #2a85c7 45%, #7cc6fe 85%, #d4ecff 100%);
        }

        body.theme-sunset {
            background: linear-gradient(180deg, #1a1423 0%, #5c2a69 35%, #d95d39 72%, #f4a261 100%);
        }

        body.theme-night {
            background: radial-gradient(circle at 25% 15%, #162447 0%, #0b132b 50%, #040711 100%);
        }

        /* ==========================================
           CELESTIAL BODIES (SUN & MOON)
        ========================================== */
        .sky-stage {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }

        /* Sun */
        .celestial-sun {
            position: absolute;
            width: 110px;
            height: 110px;
            border-radius: 50%;
            background: radial-gradient(circle, #fffbe6 0%, #ffd166 45%, #f77f00 100%);
            box-shadow: 0 0 60px rgba(255, 209, 102, 0.9), 0 0 120px rgba(247, 127, 0, 0.55);
            transition: all 1.5s ease;
            opacity: 0;
            transform: translate(-50%, -50%);
        }

        body.theme-sunrise .celestial-sun {
            opacity: 1;
            background: radial-gradient(circle, #fff3b0 0%, #f4a261 55%, #e76f51 100%);
            box-shadow: 0 0 70px rgba(244, 162, 97, 0.95), 0 0 140px rgba(231, 111, 81, 0.6);
        }

        body.theme-day .celestial-sun {
            opacity: 1;
        }

        body.theme-sunset .celestial-sun {
            opacity: 1;
            background: radial-gradient(circle, #ffd166 0%, #e76f51 60%, #9b2226 100%);
            box-shadow: 0 0 80px rgba(231, 111, 81, 0.95), 0 0 150px rgba(217, 93, 57, 0.65);
        }

        /* Moon */
        .celestial-moon {
            position: absolute;
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, #ffffff 0%, #e2e8f0 60%, #cbd5e1 100%);
            box-shadow: 0 0 45px rgba(226, 232, 240, 0.75), 0 0 95px rgba(148, 163, 184, 0.35);
            transition: all 1.5s ease;
            opacity: 0;
            transform: translate(-50%, -50%);
        }

        .celestial-moon::after {
            content: '';
            position: absolute;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: rgba(148, 163, 184, 0.25);
            top: 22px;
            left: 20px;
            box-shadow: 24px 18px 0 -4px rgba(148, 163, 184, 0.2), 8px 34px 0 -6px rgba(148, 163, 184, 0.22);
        }

        body.theme-night .celestial-moon {
            opacity: 1;
        }

        /* Stars (Visible at Night & faintly at Sunrise/Sunset) */
        .stars-layer {
            position: absolute;
            inset: 0;
            opacity: 0;
            transition: opacity 1.5s ease;
        }

        body.theme-night .stars-layer { opacity: 1; }
        body.theme-sunrise .stars-layer,
        body.theme-sunset .stars-layer { opacity: 0.25; }

        .star {
            position: absolute;
            background: #fff;
            border-radius: 50%;
            animation: twinkle 3.5s ease-in-out infinite;
        }

        @keyframes twinkle {
            0%, 100% { opacity: 0.2; transform: scale(0.8); }
            50% { opacity: 1; transform: scale(1.2); }
        }

        /* Soft Drifting Clouds (Visible in Day, Sunrise, Sunset) */
        .clouds-layer {
            position: absolute;
            inset: 0;
            opacity: 0;
            transition: opacity 1.5s ease;
        }

        body.theme-day .clouds-layer { opacity: 0.65; }
        body.theme-sunrise .clouds-layer,
        body.theme-sunset .clouds-layer { opacity: 0.35; }
        body.theme-night .clouds-layer { opacity: 0.08; }

        .cloud {
            position: absolute;
            background: rgba(255, 255, 255, 0.75);
            border-radius: 50px;
            filter: blur(2px);
            animation: driftCloud 45s linear infinite;
        }

        .cloud::before, .cloud::after {
            content: '';
            position: absolute;
            background: inherit;
            border-radius: 50%;
        }

        .cloud-1 { width: 140px; height: 42px; top: 14%; left: -160px; animation-duration: 42s; }
        .cloud-1::before { width: 65px; height: 65px; top: -30px; left: 22px; }
        .cloud-1::after { width: 50px; height: 50px; top: -20px; left: 68px; }

        .cloud-2 { width: 180px; height: 50px; top: 26%; left: -220px; animation-duration: 58s; animation-delay: -18s; }
        .cloud-2::before { width: 80px; height: 80px; top: -38px; left: 32px; }
        .cloud-2::after { width: 60px; height: 60px; top: -24px; left: 95px; }

        .cloud-3 { width: 120px; height: 36px; top: 10%; left: -140px; animation-duration: 50s; animation-delay: -30s; }
        .cloud-3::before { width: 55px; height: 55px; top: -25px; left: 20px; }
        .cloud-3::after { width: 42px; height: 42px; top: -18px; left: 60px; }

        @keyframes driftCloud {
            0% { transform: translateX(0); }
            100% { transform: translateX(calc(100vw + 300px)); }
        }

        /* 3D Perspective Blueprint Grid */
        .blueprint-perspective {
            position: fixed;
            inset: 0;
            z-index: 1;
            overflow: hidden;
            pointer-events: none;
            perspective: 600px;
        }

        .blueprint-plane {
            position: absolute;
            width: 200%;
            height: 160%;
            left: -50%;
            top: 25%;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.08) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.08) 1px, transparent 1px);
            background-size: 55px 55px;
            transform: rotateX(62deg);
            animation: blueprintScroll 20s linear infinite;
            mask-image: linear-gradient(to bottom, transparent 10%, rgba(0, 0, 0, 0.7) 65%, rgba(0, 0, 0, 1) 100%);
            -webkit-mask-image: linear-gradient(to bottom, transparent 10%, rgba(0, 0, 0, 0.7) 65%, rgba(0, 0, 0, 1) 100%);
        }

        @keyframes blueprintScroll {
            0% { background-position: 0 0; }
            100% { background-position: 0 55px; }
        }

        /* City Skyline SVG */
        .city-skyline-bg {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 210px;
            z-index: 2;
            pointer-events: none;
            transition: opacity 1.2s ease;
        }

        .city-skyline-bg svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .skyline-silhouette {
            fill: #070d1f;
            transition: fill 1.5s ease;
        }

        body.theme-day .skyline-silhouette { fill: #1b3b5a; opacity: 0.72; }
        body.theme-sunrise .skyline-silhouette { fill: #261c3a; opacity: 0.85; }
        body.theme-sunset .skyline-silhouette { fill: #1d1128; opacity: 0.88; }
        body.theme-night .skyline-silhouette { fill: #050914; opacity: 0.95; }

        .win-glow {
            fill: var(--gold-bright);
            opacity: 0;
            transition: opacity 1.2s ease;
        }

        body.theme-night .win-glow,
        body.theme-sunset .win-glow {
            animation: windowTwinkle 4s ease-in-out infinite;
        }

        .win-glow.d1 { animation-delay: 0.6s; }
        .win-glow.d2 { animation-delay: 1.4s; }
        .win-glow.d3 { animation-delay: 2.3s; }
        .win-glow.d4 { animation-delay: 3.1s; }

        @keyframes windowTwinkle {
            0%, 100% { opacity: 0.2; }
            50% { opacity: 0.95; }
        }

        /* Live Time Badge */
        .live-sky-badge {
            position: fixed;
            top: 18px;
            right: 22px;
            z-index: 20;
            background: rgba(11, 19, 43, 0.55);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #fff;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        /* ==========================================
           MAIN AUTH CARD
        ========================================== */
        .auth-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 960px;
            margin: 20px;
            display: flex;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.45), 0 0 0 1px rgba(255, 255, 255, 0.22);
            background: rgba(11, 19, 43, 0.45);
            backdrop-filter: blur(18px);
        }

        .brand-panel {
            flex: 1.05;
            background: linear-gradient(155deg, rgba(11, 19, 43, 0.88), rgba(22, 33, 62, 0.82));
            color: #fff;
            padding: 44px 36px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            border-right: 1px solid rgba(212, 175, 55, 0.2);
        }

        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(212, 175, 55, 0.16);
            border: 1px solid rgba(212, 175, 55, 0.45);
            color: var(--gold-bright);
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 500;
            width: fit-content;
        }

        .brand-headline {
            font-size: 28px;
            font-weight: 700;
            line-height: 1.3;
            margin-top: 20px;
        }

        .brand-headline span {
            background: linear-gradient(90deg, #d4af37, #f5d76e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .feature-list {
            list-style: none;
            padding: 0;
            margin: 24px 0 0;
        }

        .feature-list li {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.86);
            margin-bottom: 14px;
        }

        .feature-list li i {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: rgba(212, 175, 55, 0.15);
            border: 1px solid rgba(212, 175, 55, 0.25);
            color: var(--gold-bright);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
        }

        .skyline-svg {
            width: 100%;
            height: 85px;
            opacity: 0.45;
            margin-top: 18px;
        }

        .skyline-path {
            stroke: var(--gold);
            stroke-width: 1.6;
            fill: none;
            stroke-dasharray: 1200;
            stroke-dashoffset: 1200;
            animation: drawSkyline 3.8s ease forwards;
        }

        @keyframes drawSkyline {
            to { stroke-dashoffset: 0; }
        }

        .form-panel {
            flex: 1;
            background: rgba(255, 255, 255, 0.97);
            padding: 36px 34px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .brand-logo-box {
            text-align: center;
            margin-bottom: 20px;
        }

        .brand-logo-box img {
            max-width: 220px;
            height: auto;
            max-height: 60px;
            object-fit: contain;
        }

        .form-section {
            animation: fadeSlideIn 0.35s ease;
        }

        @keyframes fadeSlideIn {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 4px;
        }

        .section-subtitle {
            font-size: 12.5px;
            color: #64748b;
            margin-bottom: 18px;
        }

        .input-group-custom {
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.25s ease;
            background: #f8fafc;
        }

        .input-group-custom:focus-within {
            border-color: var(--navy);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(11, 19, 43, 0.09);
        }

        .input-group-custom .input-group-text {
            background: transparent;
            border: none;
            color: #64748b;
            padding-left: 14px;
        }

        .input-group-custom .form-control {
            background: transparent;
            border: none;
            box-shadow: none;
            font-size: 14px;
            padding: 11px 12px 11px 4px;
        }

        .toggle-pass-btn {
            background: transparent;
            border: none;
            color: #64748b;
            padding: 0 14px;
            cursor: pointer;
        }

        .btn-realestate {
            background: linear-gradient(135deg, #0b132b 0%, #1c2541 100%);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            font-size: 14.5px;
            letter-spacing: 0.3px;
            transition: all 0.3s ease;
        }

        .btn-realestate:hover {
            background: linear-gradient(135deg, #16213e 0%, #0b132b 100%);
            color: var(--gold-bright);
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(11, 19, 43, 0.32);
        }

        .auth-footer-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 18px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
            font-size: 13px;
        }

        .auth-footer-links a {
            text-decoration: none;
            font-weight: 600;
            color: var(--navy);
            transition: color 0.2s;
        }

        .auth-footer-links a:hover {
            color: var(--primary);
        }

        .passkey-box {
            background: linear-gradient(135deg, rgba(13, 110, 253, 0.05), rgba(212, 175, 55, 0.09));
            border: 1.5px dashed var(--navy);
            border-radius: 12px;
            padding: 14px;
        }

        @media (max-width: 767.98px) {
            .brand-panel { display: none; }
            .auth-wrapper { max-width: 440px; }
            .form-panel { padding: 30px 22px; }
            .city-skyline-bg { height: 140px; }
            .live-sky-badge { top: 10px; right: 12px; font-size: 11px; padding: 5px 11px; }
        }
    </style>
</head>

<body class="theme-day">
    <!-- LIVE SYSTEM TIME & SKY STATUS BADGE -->
    <div class="live-sky-badge" id="liveSkyBadge">
        <i class="fas fa-sun text-warning" id="skyIcon"></i>
        <span id="liveClockText">--:--</span>
    </div>

    <!-- DYNAMIC SKY STAGE (SUN, MOON, STARS, CLOUDS) -->
    <div class="sky-stage">
        <div class="stars-layer" id="starsLayer"></div>
        <div class="celestial-sun" id="celestialSun"></div>
        <div class="celestial-moon" id="celestialMoon"></div>
        <div class="clouds-layer">
            <div class="cloud cloud-1"></div>
            <div class="cloud cloud-2"></div>
            <div class="cloud cloud-3"></div>
        </div>
    </div>

    <!-- 3D ARCHITECTURAL BLUEPRINT FLOOR -->
    <div class="blueprint-perspective">
        <div class="blueprint-plane"></div>
    </div>

    <!-- PURE SVG CITY SKYLINE -->
    <div class="city-skyline-bg">
        <svg viewBox="0 0 1440 220" preserveAspectRatio="none">
            <path class="skyline-silhouette"
                d="M0,220 L0,145 L55,145 L55,95 L110,95 L110,160 L150,160 L150,65 L195,45 L240,65 L240,150 L295,150 L295,110 L355,110 L355,170 L410,170 L410,35 L485,35 L485,145 L540,145 L540,85 L615,85 L615,165 L680,165 L680,55 L745,25 L810,55 L810,150 L875,150 L875,100 L945,100 L945,165 L1015,165 L1015,45 L1095,45 L1095,140 L1165,140 L1165,90 L1240,90 L1240,155 L1310,155 L1310,70 L1385,70 L1385,145 L1440,145 L1440,220 Z" />
            <!-- Glowing Windows (Auto-lit at Sunset & Night) -->
            <rect class="win-glow" x="72" y="112" width="7" height="10" rx="1" />
            <rect class="win-glow d2" x="88" y="112" width="7" height="10" rx="1" />
            <rect class="win-glow d1" x="172" y="82" width="8" height="12" rx="1" />
            <rect class="win-glow d3" x="192" y="82" width="8" height="12" rx="1" />
            <rect class="win-glow d2" x="212" y="105" width="8" height="12" rx="1" />
            <rect class="win-glow" x="430" y="58" width="9" height="12" rx="1" />
            <rect class="win-glow d4" x="452" y="58" width="9" height="12" rx="1" />
            <rect class="win-glow d1" x="430" y="84" width="9" height="12" rx="1" />
            <rect class="win-glow d2" x="452" y="108" width="9" height="12" rx="1" />
            <rect class="win-glow d3" x="715" y="72" width="9" height="12" rx="1" />
            <rect class="win-glow" x="740" y="72" width="9" height="12" rx="1" />
            <rect class="win-glow d1" x="765" y="96" width="9" height="12" rx="1" />
            <rect class="win-glow d2" x="1038" y="68" width="9" height="12" rx="1" />
            <rect class="win-glow d4" x="1062" y="92" width="9" height="12" rx="1" />
            <rect class="win-glow d1" x="1332" y="90" width="8" height="11" rx="1" />
            <rect class="win-glow d3" x="1354" y="112" width="8" height="11" rx="1" />
        </svg>
    </div>

    <!-- MAIN AUTH CONTAINER -->
    <div class="auth-wrapper">
        <!-- LEFT PANEL -->
        <div class="brand-panel">
            <div>
                <div class="brand-badge">
                    <i class="fas fa-building"></i> JankiVilla Enterprise ERP
                </div>
                <h2 class="brand-headline">
                   जानकी <span>विला</span> Command Center
                </h2>
                <p class="small text-white-50 mt-2">
                    Zero-Trust Admin Authentication with Real-Time Approval & Daily Dynamic Passkey Protection.
                </p>

                <ul class="feature-list">
                    <li><i class="fas fa-shield-alt"></i> Multi-Layer Credential & Email Approval</li>
                    <li><i class="fas fa-key"></i> Single Daily Passkey Security System</li>
                    <li><i class="fas fa-bolt"></i> Real-Time WebSocket Session Verification</li>
                </ul>
            </div>

            <svg class="skyline-svg" viewBox="0 0 500 100" preserveAspectRatio="none">
                <path class="skyline-path"
                    d="M0,95 L35,95 L35,55 L55,55 L55,35 L80,35 L80,95 L105,95 L105,20 L135,10 L165,20 L165,95 L195,95 L195,45 L230,45 L230,95 L255,95 L255,15 L290,15 L290,95 L320,95 L320,40 L355,40 L355,60 L385,60 L385,25 L420,25 L420,95 L450,95 L450,50 L480,50 L480,95 L500,95" />
            </svg>
        </div>

        <!-- RIGHT PANEL -->
        <div class="form-panel">
                       @include('partials.brand_wordmark')


            <div id="messageBox" class="mb-3 d-none" style="font-size: 13.5px;"></div>

            <!-- 1. LOGIN SECTION -->
            <div id="loginSection" class="form-section">
                <h4 class="section-title">Admin Sign In</h4>
                <p class="section-subtitle">Enter your authorized credentials to continue.</p>

                <form id="loginForm">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Email Address</label>
                        <div class="input-group input-group-custom">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" class="form-control" id="email" placeholder="name@jankivilla.com" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Secure Password</label>
                        <div class="input-group input-group-custom">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="password" placeholder="••••••••" required>
                            <button type="button" class="toggle-pass-btn" data-target="#password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-realestate w-100 mt-1" id="loginBtn">
                        Secure Login <i class="fas fa-arrow-right ms-2"></i>
                    </button>
                </form>

                <div id="actionLinks" class="mt-3 d-flex justify-content-between px-1 d-none" style="font-size: 12.5px;">
                    <a href="javascript:void(0)" id="resendBtn" class="text-decoration-none fw-bold text-primary">
                        <i class="fas fa-redo-alt me-1"></i> Resend Email
                    </a>
                    <a href="javascript:void(0)" id="tryAnotherWayBtn" class="text-decoration-none fw-bold text-secondary">
                        Enter Passkey <i class="fas fa-chevron-right ms-1" style="font-size:10px;"></i>
                    </a>
                </div>

                <div id="passkeySection" class="passkey-box mt-3 d-none">
                    <label class="form-label small fw-bold text-dark mb-1">
                        <i class="fas fa-key text-warning me-1"></i> Enter Today's 6-Digit Passkey
                    </label>
                    <div class="input-group">
                        <input type="text" class="form-control text-center fw-bold" id="passkeyInput"
                            maxlength="6" placeholder="000000">
                        <button class="btn btn-realestate px-3" type="button" id="verifyPasskeyBtn">Verify</button>
                    </div>
                    <small class="text-muted d-block mt-1" style="font-size:11px;">
                        Per-day single passkey is sent to your registered approval email.
                    </small>
                </div>

                <div class="auth-footer-links">
                    <a href="javascript:void(0)" onclick="switchAuthView('forgotSection')">
                        <i class="fas fa-unlock-alt me-1 text-warning"></i> Forgot Password?
                    </a>
                    <a href="javascript:void(0)" onclick="switchAuthView('registerSection')">
                        <i class="fas fa-user-plus me-1 text-primary"></i> Register Admin
                    </a>
                </div>
            </div>

            <!-- 2. REGISTER ADMIN SECTION -->
            <div id="registerSection" class="form-section d-none">
                <h4 class="section-title">Register New Admin</h4>
                <p class="section-subtitle">Account requires approval before activation.</p>

                <form id="registerForm">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">Full Name</label>
                        <div class="input-group input-group-custom">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" class="form-control" id="reg_name" placeholder="Full Name" required>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">Email Address</label>
                        <div class="input-group input-group-custom">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" class="form-control" id="reg_email" placeholder="yourname@jankivilla.com" required>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">Mobile Number</label>
                        <div class="input-group input-group-custom">
                            <span class="input-group-text"><i class="fas fa-phone"></i></span>
                            <input type="text" class="form-control" id="reg_phone" maxlength="10" placeholder="10-digit Mobile" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-secondary mb-1">Password</label>
                            <div class="input-group input-group-custom">
                                <input type="password" class="form-control ps-3" id="reg_password" placeholder="Min 6 chars" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-secondary mb-1">Confirm</label>
                            <div class="input-group input-group-custom">
                                <input type="password" class="form-control ps-3" id="reg_password_confirm" placeholder="Repeat" required>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-realestate w-100" id="registerBtn">
                        Submit Registration <i class="fas fa-paper-plane ms-2"></i>
                    </button>
                </form>

                <div class="auth-footer-links justify-content-center">
                    <a href="javascript:void(0)" onclick="switchAuthView('loginSection')">
                        <i class="fas fa-arrow-left me-1"></i> Back to Admin Login
                    </a>
                </div>
            </div>

            <!-- 3. FORGOT / RESET PASSWORD SECTION -->
            <div id="forgotSection" class="form-section d-none">
                <h4 class="section-title">Reset Password</h4>
                <p class="section-subtitle">Verify your email with OTP to set a new password.</p>

                <form id="forgotRequestForm">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Registered Email</label>
                        <div class="input-group input-group-custom">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" class="form-control" id="forgot_email" placeholder="Enter your email" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-realestate w-100" id="sendResetOtpBtn">
                        Send Reset OTP <i class="fas fa-paper-plane ms-2"></i>
                    </button>
                </form>

                <form id="resetPasswordForm" class="d-none">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">6-Digit OTP</label>
                        <div class="input-group input-group-custom">
                            <span class="input-group-text"><i class="fas fa-shield-alt"></i></span>
                            <input type="text" class="form-control fw-bold" id="reset_otp" maxlength="6" placeholder="Enter OTP" required>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-secondary mb-1">New Password</label>
                        <div class="input-group input-group-custom">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="reset_new_password" placeholder="New Password" required>
                            <button type="button" class="toggle-pass-btn" data-target="#reset_new_password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Confirm New Password</label>
                        <div class="input-group input-group-custom">
                            <span class="input-group-text"><i class="fas fa-check-double"></i></span>
                            <input type="password" class="form-control" id="reset_confirm_password" placeholder="Confirm Password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-realestate w-100" id="confirmResetBtn">
                        Update Password <i class="fas fa-check-circle ms-2"></i>
                    </button>
                </form>

                <div class="auth-footer-links justify-content-center">
                    <a href="javascript:void(0)" onclick="switchAuthView('loginSection')">
                        <i class="fas fa-arrow-left me-1"></i> Back to Admin Login
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="module">
        // ==========================================
        // 0. SYSTEM-TIME BASED DYNAMIC SKY ENGINE
        // ==========================================
        (function initDynamicSky() {
            // Generate twinkling stars once
            const starsLayer = document.getElementById('starsLayer');
            for (let i = 0; i < 65; i++) {
                const s = document.createElement('span');
                s.className = 'star';
                const size = (Math.random() * 2.4 + 1).toFixed(1) + 'px';
                s.style.width = size;
                s.style.height = size;
                s.style.top = (Math.random() * 68) + '%';
                s.style.left = (Math.random() * 100) + '%';
                s.style.animationDelay = (Math.random() * 4).toFixed(2) + 's';
                starsLayer.appendChild(s);
            }

            function updateSkyBySystemTime() {
                const now = new Date();
                const hour = now.getHours() + now.getMinutes() / 60;
                const body = document.body;
                const sun = document.getElementById('celestialSun');
                const moon = document.getElementById('celestialMoon');
                const clockText = document.getElementById('liveClockText');
                const skyIcon = document.getElementById('skyIcon');

                const formattedTime = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

                body.classList.remove('theme-sunrise', 'theme-day', 'theme-sunset', 'theme-night');

                if (hour >= 5 && hour < 7.5) {
                    // SUNRISE (5:00 AM - 7:30 AM)
                    body.classList.add('theme-sunrise');
                    const p = (hour - 5) / 2.5; // 0 to 1
                    sun.style.left = (12 + p * 14) + '%';
                    sun.style.top = (76 - p * 32) + '%';
                    skyIcon.className = 'fas fa-cloud-sun text-warning';
                    clockText.textContent = `${formattedTime} • Sunrise`;
                } else if (hour >= 7.5 && hour < 17) {
                    // DAYTIME (7:30 AM - 5:00 PM)
                    body.classList.add('theme-day');
                    const p = (hour - 7.5) / 9.5; // 0 to 1
                    const arcY = 44 - Math.sin(p * Math.PI) * 30; // Arcs up at noon
                    sun.style.left = (26 + p * 48) + '%';
                    sun.style.top = arcY + '%';
                    skyIcon.className = 'fas fa-sun text-warning';
                    clockText.textContent = `${formattedTime} • Daylight`;
                } else if (hour >= 17 && hour < 19) {
                    // SUNSET (5:00 PM - 7:00 PM)
                    body.classList.add('theme-sunset');
                    const p = (hour - 17) / 2; // 0 to 1
                    sun.style.left = (74 + p * 14) + '%';
                    sun.style.top = (44 + p * 32) + '%';
                    skyIcon.className = 'fas fa-sun text-danger';
                    clockText.textContent = `${formattedTime} • Sunset`;
                } else {
                    // NIGHT (7:00 PM - 5:00 AM)
                    body.classList.add('theme-night');
                    const nightHour = hour >= 19 ? (hour - 19) : (hour + 5); // 0 to 10
                    const p = nightHour / 10;
                    const arcY = 40 - Math.sin(p * Math.PI) * 24;
                    moon.style.left = (18 + p * 64) + '%';
                    moon.style.top = arcY + '%';
                    skyIcon.className = 'fas fa-moon text-info';
                    clockText.textContent = `${formattedTime} • Night`;
                }
            }

            updateSkyBySystemTime();
            setInterval(updateSkyBySystemTime, 30000); // Update every 30 seconds
        })();

        // ==========================================
        // AUTH & REVERB LOGIC
        // ==========================================
        const currentLoginSessionId = 'jv_' + Math.random().toString(36).substr(2, 9);

        window.switchAuthView = function(targetId) {
            $('#loginSection, #registerSection, #forgotSection').addClass('d-none');
            $('#' + targetId).removeClass('d-none');
            $('#messageBox').addClass('d-none').html('');

            if (targetId === 'forgotSection') {
                $('#forgotRequestForm').removeClass('d-none');
                $('#resetPasswordForm').addClass('d-none');
            }
        };

        function showAlert(type, icon, msg) {
            const cls = {
                success: 'alert-success bg-success bg-opacity-10 text-success',
                danger: 'alert-danger bg-danger bg-opacity-10 text-danger',
                warning: 'alert-warning bg-warning bg-opacity-10 text-warning-emphasis',
                info: 'alert-info bg-info bg-opacity-10 text-info-emphasis'
            }[type] || 'alert-info';

            $('#messageBox').removeClass('d-none').html(
                `<div class="alert ${cls} border-0 py-2 px-3 mb-0"><i class="fas ${icon} me-2"></i>${msg}</div>`
            );
        }

        $(document).on('click', '.toggle-pass-btn', function() {
            const input = $($(this).data('target'));
            const icon = $(this).find('i');
            if (input.attr('type') === 'password') {
                input.attr('type', 'text');
                icon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                input.attr('type', 'password');
                icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });

        // 1. LOGIN & PASSKEY
        $('#loginForm').on('submit', function(e) {
            e.preventDefault();
            sendLoginRequest(false);
        });

        function sendLoginRequest(isResend = false) {
            const data = {
                email: $('#email').val(),
                password: $('#password').val(),
                session_id: currentLoginSessionId,
                force_resend: isResend ? 1 : 0
            };

            $('#loginBtn').html('<i class="fas fa-spinner fa-spin me-2"></i> Checking...').prop('disabled', true);
            $('#messageBox').addClass('d-none');
            if (isResend) $('#resendBtn').html('<i class="fas fa-spinner fa-spin"></i> Sending...');

            $.ajax({
                url: '/api/v1/admin/auth/login-request',
                type: 'POST',
                data: data,
                success: function(response) {
                    if (response.status === 'passkey_required') {
                        $('#loginBtn').html('Secure Login <i class="fas fa-arrow-right ms-2"></i>').prop('disabled', false);
                        showAlert('info', 'fa-key', response.message);
                        $('#passkeySection').removeClass('d-none').hide().slideDown();
                        $('#passkeyInput').focus();
                        $('#actionLinks').removeClass('d-none');
                        $('#tryAnotherWayBtn').addClass('d-none');
                    } else {
                        showAlert('warning', 'fa-envelope-open-text', response.message || 'Waiting for approval email confirmation...');
                        $('#actionLinks').removeClass('d-none');
                        $('#tryAnotherWayBtn').removeClass('d-none');
                        $('#resendBtn').html('<i class="fas fa-redo-alt me-1"></i> Resend Email');
                    }
                },
                error: function(xhr) {
                    $('#loginBtn').html('Secure Login <i class="fas fa-arrow-right ms-2"></i>').prop('disabled', false);
                    showAlert('danger', 'fa-exclamation-circle', xhr.responseJSON?.message || 'Invalid credentials.');
                    $('#resendBtn').html('<i class="fas fa-redo-alt me-1"></i> Resend Email');
                }
            });
        }

        $('#resendBtn').on('click', () => sendLoginRequest(true));
        $('#tryAnotherWayBtn').on('click', () => {
            $('#passkeySection').removeClass('d-none').hide().slideDown();
            $('#passkeyInput').focus();
        });

        $('#verifyPasskeyBtn').on('click', function() {
            const passkey = $('#passkeyInput').val().trim();
            if (!passkey) {
                showAlert('danger', 'fa-exclamation-circle', 'Please enter today\'s 6-digit passkey.');
                return;
            }

            $(this).html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

            $.ajax({
                url: '/api/v1/admin/auth/verify-passkey',
                type: 'POST',
                data: {
                    email: $('#email').val(),
                    password: $('#password').val(),
                    passkey: passkey
                },
                success: function(data) {
                    showAlert('success', 'fa-check-circle', 'Passkey Verified! Redirecting...');
                    saveSessionAndRedirect(data);
                },
                error: function(xhr) {
                    $('#verifyPasskeyBtn').html('Verify').prop('disabled', false);
                    showAlert('danger', 'fa-times-circle', xhr.responseJSON?.message || 'Invalid Passkey.');
                }
            });
        });

        // 2. ADMIN REGISTRATION
        $('#registerForm').on('submit', function(e) {
            e.preventDefault();
            const pass = $('#reg_password').val();
            const confirmPass = $('#reg_password_confirm').val();

            if (pass !== confirmPass) {
                showAlert('danger', 'fa-exclamation-circle', 'Passwords do not match.');
                return;
            }

            $('#registerBtn').html('<i class="fas fa-spinner fa-spin me-2"></i> Submitting...').prop('disabled', true);

            $.ajax({
                url: '/api/v1/admin/auth/register-request',
                type: 'POST',
                data: {
                    name: $('#reg_name').val(),
                    email: $('#reg_email').val(),
                    phone: $('#reg_phone').val(),
                    password: pass,
                    password_confirmation: confirmPass
                },
                success: function(res) {
                    $('#registerBtn').html('Submit Registration <i class="fas fa-paper-plane ms-2"></i>').prop('disabled', false);
                    $('#registerForm')[0].reset();
                    showAlert('success', 'fa-check-circle', res.message || 'Registration request sent for approval!');
                },
                error: function(xhr) {
                    $('#registerBtn').html('Submit Registration <i class="fas fa-paper-plane ms-2"></i>').prop('disabled', false);
                    showAlert('danger', 'fa-exclamation-circle', xhr.responseJSON?.message || 'Registration failed.');
                }
            });
        });

        // 3. FORGOT & RESET PASSWORD
        $('#forgotRequestForm').on('submit', function(e) {
            e.preventDefault();
            $('#sendResetOtpBtn').html('<i class="fas fa-spinner fa-spin me-2"></i> Sending OTP...').prop('disabled', true);

            $.ajax({
                url: '/api/v1/admin/auth/forgot-password',
                type: 'POST',
                data: { email: $('#forgot_email').val() },
                success: function(res) {
                    $('#sendResetOtpBtn').html('Send Reset OTP <i class="fas fa-paper-plane ms-2"></i>').prop('disabled', false);
                    showAlert('info', 'fa-envelope', res.message || 'OTP sent to your email.');
                    $('#forgotRequestForm').addClass('d-none');
                    $('#resetPasswordForm').removeClass('d-none');
                },
                error: function(xhr) {
                    $('#sendResetOtpBtn').html('Send Reset OTP <i class="fas fa-paper-plane ms-2"></i>').prop('disabled', false);
                    showAlert('danger', 'fa-exclamation-circle', xhr.responseJSON?.message || 'Unable to send OTP.');
                }
            });
        });

        $('#resetPasswordForm').on('submit', function(e) {
            e.preventDefault();
            const newPass = $('#reset_new_password').val();
            const confPass = $('#reset_confirm_password').val();

            if (newPass !== confPass) {
                showAlert('danger', 'fa-exclamation-circle', 'New passwords do not match.');
                return;
            }

            $('#confirmResetBtn').html('<i class="fas fa-spinner fa-spin me-2"></i> Updating...').prop('disabled', true);

            $.ajax({
                url: '/api/v1/admin/auth/reset-password',
                type: 'POST',
                data: {
                    email: $('#forgot_email').val(),
                    otp: $('#reset_otp').val(),
                    password: newPass,
                    password_confirmation: confPass
                },
                success: function(res) {
                    $('#confirmResetBtn').html('Update Password <i class="fas fa-check-circle ms-2"></i>').prop('disabled', false);
                    $('#resetPasswordForm')[0].reset();
                    switchAuthView('loginSection');
                    showAlert('success', 'fa-check-circle', res.message || 'Password updated! Please login.');
                },
                error: function(xhr) {
                    $('#confirmResetBtn').html('Update Password <i class="fas fa-check-circle ms-2"></i>').prop('disabled', false);
                    showAlert('danger', 'fa-times-circle', xhr.responseJSON?.message || 'Invalid OTP or error.');
                }
            });
        });

        function saveSessionAndRedirect(data) {
            localStorage.setItem('admin_token', data.token);
            if (data.user) {
                localStorage.setItem('user_email', data.user.email || '');
                localStorage.setItem('user_role', data.user.role || '');
                localStorage.setItem('user_name', data.user.name || '');
                localStorage.setItem('member_id', data.user.member_id || '');
                localStorage.setItem('designation', data.user.designation || '');
            }
            setTimeout(() => {
                window.location.href = '/admin/dashboard';
            }, 1000);
        }

        // 4. REVERB LISTENER
        window.Echo.channel('login-status.' + currentLoginSessionId)
            .listen('.LoginApproved', (data) => {
                if (data.status === 'approved') {
                    showAlert('success', 'fa-check-circle', 'Access Granted! Redirecting...');
                    saveSessionAndRedirect(data);
                } else if (data.status === 'rejected') {
                    showAlert('danger', 'fa-times-circle', 'Access Denied by Administrator.');
                    $('#loginBtn').html('Secure Login <i class="fas fa-arrow-right ms-2"></i>').prop('disabled', false);
                }
            });
    </script>
    @include('partials.live_sky_weather')
</body>


</html>
