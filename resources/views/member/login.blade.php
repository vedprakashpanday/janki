<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Member Portal | Secure Sign In - JankiVilla</title>
    <link rel="icon" type="image/png" href="{{ asset('uploads/harihomes1-logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('uploads/harihomes1-logo.png') }}">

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
            padding: 18px 14px;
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
            background: linear-gradient(180deg, #0f4c81 0%, #2a85c7 45%, #7cc6fe 85%, #d4ecff 100%);
        }

        body.theme-sunset {
            background: linear-gradient(180deg, #1a1423 0%, #5c2a69 35%, #d95d39 72%, #f4a261 100%);
        }

        body.theme-night {
            background: radial-gradient(circle at 25% 15%, #162447 0%, #0b132b 50%, #040711 100%);
        }

        /* ==========================================
           CELESTIAL BODIES (SUN, MOON, STARS, CLOUDS)
        ========================================== */
        .sky-stage {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }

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

        body.theme-day .celestial-sun { opacity: 1; }

        body.theme-sunset .celestial-sun {
            opacity: 1;
            background: radial-gradient(circle, #ffd166 0%, #e76f51 60%, #9b2226 100%);
            box-shadow: 0 0 80px rgba(231, 111, 81, 0.95), 0 0 150px rgba(217, 93, 57, 0.65);
        }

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

        body.theme-night .celestial-moon { opacity: 1; }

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

        /* 3D Architectural Blueprint Floor */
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

        .city-skyline-bg svg { width: 100%; height: 100%; display: block; }

        .skyline-silhouette { fill: #070d1f; transition: fill 1.5s ease; }
        body.theme-day .skyline-silhouette { fill: #1b3b5a; opacity: 0.72; }
        body.theme-sunrise .skyline-silhouette { fill: #261c3a; opacity: 0.85; }
        body.theme-sunset .skyline-silhouette { fill: #1d1128; opacity: 0.88; }
        body.theme-night .skyline-silhouette { fill: #050914; opacity: 0.95; }

        .win-glow { fill: var(--gold-bright); opacity: 0; transition: opacity 1.2s ease; }
        body.theme-night .win-glow,
        body.theme-sunset .win-glow { animation: windowTwinkle 4s ease-in-out infinite; }
        .win-glow.d1 { animation-delay: 0.6s; }
        .win-glow.d2 { animation-delay: 1.4s; }
        .win-glow.d3 { animation-delay: 2.3s; }
        .win-glow.d4 { animation-delay: 3.1s; }

        @keyframes windowTwinkle {
            0%, 100% { opacity: 0.2; }
            50% { opacity: 0.95; }
        }

        /* Live Sky Time Badge */
        .live-sky-badge {
            position: fixed;
            top: 16px;
            right: 20px;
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
            max-width: 940px;
            display: flex;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.45), 0 0 0 1px rgba(255, 255, 255, 0.22);
            background: rgba(11, 19, 43, 0.45);
            backdrop-filter: blur(18px);
        }

        .brand-panel {
            flex: 1.05;
            background: linear-gradient(155deg, rgba(11, 19, 43, 0.9), rgba(22, 33, 62, 0.84));
            color: #fff;
            padding: 36px 34px 32px;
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

        /* TOP HERO WIDE RECTANGULAR PASSPORT PHOTO CARD (DESKTOP) */
        .profile-spotlight-card {
            margin-top: 16px;
            margin-bottom: 18px;
            padding: 16px;
            border-radius: 18px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.11), rgba(255, 255, 255, 0.04));
            border: 1.5px solid rgba(212, 175, 55, 0.5);
            backdrop-filter: blur(14px);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 10px;
            box-shadow: 0 14px 32px rgba(0, 0, 0, 0.28);
            animation: smoothReveal 0.35s ease;
        }

        .profile-avatar-ring {
            width: 100%;
            max-width: 240px;
            height: 220px;
            border-radius: 14px;
            border: 3px solid var(--gold);
            overflow: hidden;
            flex-shrink: 0;
            background: #ffffff;
            box-shadow: 0 0 22px rgba(212, 175, 55, 0.45), 0 8px 18px rgba(0, 0, 0, 0.35);
            touch-action: none;
            user-select: none;
            -webkit-user-select: none;
            cursor: grab;
            position: relative;
            outline: none;
        }

        .profile-avatar-ring:active,
        .mobile-avatar-ring:active {
            cursor: grabbing;
        }

        .profile-avatar-ring:focus,
        .mobile-avatar-ring:focus {
            box-shadow: 0 0 0 3px rgba(245, 215, 110, 0.75), 0 0 22px rgba(212, 175, 55, 0.5);
        }

        .profile-avatar-ring img,
        .mobile-avatar-ring img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 45%;
            transform-origin: center center;
            pointer-events: none;
            will-change: transform;
            display: block;
            image-rendering: -webkit-optimize-contrast;
        }

        .profile-meta-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--gold-bright);
            font-weight: 600;
            background: rgba(212, 175, 55, 0.14);
            padding: 3px 12px;
            border-radius: 50px;
            display: inline-block;
        }

        .profile-meta-name {
            font-size: 17px;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.25;
            margin-top: 4px;
            letter-spacing: 0.3px;
        }

        /* MOBILE HERO WIDE RECTANGULAR PROFILE CARD */
        .mobile-profile-card {
            width: 100%;
            margin: 8px 0 18px;
            padding: 14px;
            border-radius: 16px;
            background: linear-gradient(135deg, #0b132b 0%, #1c2541 100%);
            border: 1.5px solid rgba(212, 175, 55, 0.55);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 10px;
            box-shadow: 0 10px 24px rgba(11, 19, 43, 0.22);
            animation: smoothReveal 0.35s ease;
        }

        .mobile-avatar-ring {
            width: 100%;
            max-width: 240px;
            height: 215px;
            border-radius: 12px;
            border: 2.5px solid var(--gold);
            overflow: hidden;
            background: #ffffff;
            box-shadow: 0 0 18px rgba(212, 175, 55, 0.4);
            touch-action: none;
            user-select: none;
            -webkit-user-select: none;
            cursor: grab;
            position: relative;
            outline: none;
        }

        .mobile-profile-badge {
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.9px;
            color: var(--gold-bright);
            font-weight: 600;
        }

        .mobile-profile-name {
            font-size: 15px;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.2;
        }

        .photo-adjust-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 6px;
        }

        .photo-adjust-btn {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(212, 175, 55, 0.4);
            color: var(--gold-bright);
            border-radius: 6px;
            padding: 2px 9px;
            font-size: 11px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .photo-adjust-btn:hover {
            background: rgba(212, 175, 55, 0.25);
            color: #fff;
        }

        .photo-save-status {
            font-size: 10px;
            color: #94a3b8;
            min-height: 14px;
            margin-top: 3px;
        }

        @keyframes smoothReveal {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .brand-headline {
            font-size: 24px;
            font-weight: 700;
            line-height: 1.3;
            margin-top: 14px;
        }

        .brand-headline span {
            background: linear-gradient(90deg, #d4af37, #f5d76e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .feature-list {
            list-style: none;
            padding: 0;
            margin: 16px 0 0;
        }

        .feature-list li {
            display: flex;
            align-items: center;
            gap: 11px;
            font-size: 12.5px;
            color: rgba(255, 255, 255, 0.86);
            margin-bottom: 11px;
        }

        .feature-list li i {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: rgba(212, 175, 55, 0.15);
            border: 1px solid rgba(212, 175, 55, 0.25);
            color: var(--gold-bright);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }

        .skyline-svg { width: 100%; height: 68px; opacity: 0.4; margin-top: 10px; }
        .skyline-path {
            stroke: var(--gold);
            stroke-width: 1.6;
            fill: none;
            stroke-dasharray: 1200;
            stroke-dashoffset: 1200;
            animation: drawSkyline 3.8s ease forwards;
        }

        @keyframes drawSkyline { to { stroke-dashoffset: 0; } }

        /* Right Form Panel */
        .form-panel {
            flex: 1;
            background: rgba(255, 255, 255, 0.98);
            padding: 34px 32px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .brand-logo-box {
            text-align: center;
            margin-bottom: 16px;
        }

        .brand-logo-box img {
            max-width: 220px;
            height: auto;
            max-height: 56px;
            object-fit: contain;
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
            margin-bottom: 20px;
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

        .btn-emerald {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            font-size: 14.5px;
            transition: all 0.3s ease;
        }

        .btn-emerald:hover {
            background: linear-gradient(135deg, #047857 0%, #059669 100%);
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(5, 150, 105, 0.35);
        }

        .footer-trust {
            text-align: center;
            margin-top: 20px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
            font-size: 12px;
            color: #94a3b8;
        }

        @media (max-width: 767.98px) {
            .brand-panel { display: none; }
            .auth-wrapper { max-width: 440px; }
            .form-panel { padding: 24px 20px 22px; }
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

    <!-- DYNAMIC SKY STAGE -->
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
        <!-- LEFT PANEL (DESKTOP) -->
        <div class="brand-panel">
            <div>
                <div class="brand-badge">
                    <i class="fas fa-users"></i> JankiVilla Associate Network
                </div>

                <!-- TOP HERO INTERACTIVE RECTANGULAR MEMBER PHOTO CARD -->
                <div id="memProfileCard" class="profile-spotlight-card d-none">
                    <div class="profile-avatar-ring photo-pan-box" tabindex="0"
                        title="Drag to move, Scroll/Pinch or +/- to zoom, Arrows to adjust">
                        <img id="memProfileImg" src="" alt="Member Photo" draggable="false">
                    </div>
                    <div>
                        <span class="profile-meta-label"><i class="fas fa-user-check me-1"></i> Welcome Back</span>
                        <div class="profile-meta-name" id="memProfileName">Associate Member</div>
                        <div class="photo-adjust-bar">
                            <button type="button" class="photo-adjust-btn photo-zoom-out" title="Zoom Out (-)"><i class="fas fa-minus"></i></button>
                            <button type="button" class="photo-adjust-btn photo-zoom-reset" title="Reset (0)"><i class="fas fa-undo"></i></button>
                            <button type="button" class="photo-adjust-btn photo-zoom-in" title="Zoom In (+)"><i class="fas fa-plus"></i></button>
                        </div>
                        <div class="photo-save-status mem-photo-status">Drag / Scroll / Arrows to adjust</div>
                    </div>
                </div>

                <h2 class="brand-headline">
                    Associate <span>Member</span> Growth Portal
                </h2>
                <p class="small text-white-50 mt-1 mb-0">
                    Track your downline, site visits, leads, attendance, and real-time commissions securely.
                </p>

                <ul class="feature-list">
                    <li><i class="fas fa-shield-alt"></i> OTP &amp; Unique Device Token Verification</li>
                    <li><i class="fas fa-map-marker-alt"></i> Smart GPS-Enabled Secure Sign In</li>
                    <li><i class="fas fa-chart-line"></i> Live Commission &amp; Team Performance Hub</li>
                </ul>
            </div>

            <svg class="skyline-svg" viewBox="0 0 500 100" preserveAspectRatio="none">
                <path class="skyline-path"
                    d="M0,95 L35,95 L35,55 L55,55 L55,35 L80,35 L80,95 L105,95 L105,20 L135,10 L165,20 L165,95 L195,95 L195,45 L230,45 L230,95 L255,95 L255,15 L290,15 L290,95 L320,95 L320,40 L355,40 L355,60 L385,60 L385,25 L420,25 L420,95 L450,95 L450,50 L480,50 L480,95 L500,95" />
            </svg>
        </div>

        <!-- RIGHT PANEL: EXACT MEMBER LOGIN FLOW -->
        <div class="form-panel">
                       @include('partials.brand_wordmark')


            <!-- MOBILE HERO INTERACTIVE RECTANGULAR MEMBER PHOTO CARD -->
            <div id="memMobileProfile" class="mobile-profile-card d-md-none d-none">
                <div class="mobile-avatar-ring photo-pan-box" tabindex="0" title="1-finger move, 2-finger pinch zoom">
                    <img id="memMobileImg" src="" alt="Member" draggable="false">
                </div>
                <div>
                    <div class="mobile-profile-badge"><i class="fas fa-user-check me-1"></i> Welcome Back</div>
                    <div class="mobile-profile-name" id="memMobileName"></div>
                    <div class="photo-adjust-bar">
                        <button type="button" class="photo-adjust-btn photo-zoom-out"><i class="fas fa-minus"></i></button>
                        <button type="button" class="photo-adjust-btn photo-zoom-reset"><i class="fas fa-undo"></i></button>
                        <button type="button" class="photo-adjust-btn photo-zoom-in"><i class="fas fa-plus"></i></button>
                    </div>
                    <div class="photo-save-status mem-photo-status">1-finger move • 2-finger zoom</div>
                </div>
            </div>

            <h4 class="section-title">Member Portal Login</h4>
            <p class="section-subtitle">Sign in with your registered mobile or email.</p>

            <!-- STEP 1 FORM -->
            <form id="step1Form">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Mobile Number / Email</label>
                    <div class="input-group input-group-custom">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" id="login_id" class="form-control" placeholder="Enter Mobile or Email" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Password</label>
                    <div class="input-group input-group-custom">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" id="password" class="form-control" placeholder="Enter Password" required>
                        <button type="button" class="toggle-pass-btn" id="togglePassBtn">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-realestate w-100" id="btnStep1">
                    Send OTP <i class="fas fa-paper-plane ms-1"></i>
                </button>
            </form>

            <!-- STEP 2 FORM (OTP VERIFICATION) -->
            <form id="step2Form" class="d-none">
                <div class="alert alert-success border-0 bg-success bg-opacity-10 text-success small text-center py-2">
                    <i class="fas fa-check-circle me-1"></i> OTP sent successfully! (Hint: 123456)
                </div>
                <input type="hidden" id="hidden_member_id">

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Enter 6-Digit OTP</label>
                    <div class="input-group input-group-custom">
                        <span class="input-group-text"><i class="fas fa-key"></i></span>
                        <input type="text" id="otp_code" class="form-control text-center fw-bold"
                            style="letter-spacing: 5px; font-size: 16px;" placeholder="• • • • • •" required maxlength="6">
                    </div>
                </div>

                <button type="submit" class="btn btn-emerald w-100" id="btnStep2">
                    Verify &amp; Login <i class="fas fa-sign-in-alt ms-1"></i>
                </button>

                <button type="button" class="btn btn-link w-100 mt-2 text-decoration-none small text-secondary fw-semibold" id="btnBack">
                    <i class="fas fa-arrow-left me-1"></i> Back to Login
                </button>
            </form>

            <div class="footer-trust">
                <i class="fas fa-shield-alt text-success me-1"></i> Device-Verified &amp; Encrypted Member Portal
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // ==========================================
        // SYSTEM-TIME BASED DYNAMIC SKY ENGINE
        // ==========================================
        (function initDynamicSky() {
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
                    body.classList.add('theme-sunrise');
                    const p = (hour - 5) / 2.5;
                    sun.style.left = (12 + p * 14) + '%';
                    sun.style.top = (76 - p * 32) + '%';
                    skyIcon.className = 'fas fa-cloud-sun text-warning';
                    clockText.textContent = `${formattedTime} • Sunrise`;
                } else if (hour >= 7.5 && hour < 17) {
                    body.classList.add('theme-day');
                    const p = (hour - 7.5) / 9.5;
                    const arcY = 44 - Math.sin(p * Math.PI) * 30;
                    sun.style.left = (26 + p * 48) + '%';
                    sun.style.top = arcY + '%';
                    skyIcon.className = 'fas fa-sun text-warning';
                    clockText.textContent = `${formattedTime} • Daylight`;
                } else if (hour >= 17 && hour < 19) {
                    body.classList.add('theme-sunset');
                    const p = (hour - 17) / 2;
                    sun.style.left = (74 + p * 14) + '%';
                    sun.style.top = (44 + p * 32) + '%';
                    skyIcon.className = 'fas fa-sun text-danger';
                    clockText.textContent = `${formattedTime} • Sunset`;
                } else {
                    body.classList.add('theme-night');
                    const nightHour = hour >= 19 ? (hour - 19) : (hour + 5);
                    const p = nightHour / 10;
                    const arcY = 40 - Math.sin(p * Math.PI) * 24;
                    moon.style.left = (18 + p * 64) + '%';
                    moon.style.top = arcY + '%';
                    skyIcon.className = 'fas fa-moon text-info';
                    clockText.textContent = `${formattedTime} • Night`;
                }
            }

            updateSkyBySystemTime();
            setInterval(updateSkyBySystemTime, 30000);
        })();

        $(document).ready(function() {
            // Password Show/Hide Toggle
            $('#togglePassBtn').on('click', function() {
                const inp = $('#password');
                const isPwd = inp.attr('type') === 'password';
                inp.attr('type', isPwd ? 'text' : 'password');
                $(this).find('i').toggleClass('fa-eye fa-eye-slash');
            });

            // =========================================================================
            // LIVE MEMBER PHOTO PREVIEW + INTERACTIVE ZOOM / PAN / KEYPAD + AUTO-SAVE
            // =========================================================================
            let memPhotoTimer = null;
            let saveTransformTimer = null;
            let activeMemberLoginId = '';
            let photoState = { scale: 1.03, x: 0, y: 0 };

            function clampPhotoState() {
                photoState.scale = Math.min(3.0, Math.max(0.6, photoState.scale));
                photoState.x = Math.min(180, Math.max(-180, photoState.x));
                photoState.y = Math.min(180, Math.max(-180, photoState.y));
            }

            function applyPhotoTransform(shouldSave = false) {
                clampPhotoState();
                const cssVal = `translate(${photoState.x}px, ${photoState.y}px) scale(${photoState.scale})`;
                $('#memProfileImg, #memMobileImg').css('transform', cssVal);

                if (shouldSave && activeMemberLoginId) {
                    localStorage.setItem('mem_photo_tf_' + activeMemberLoginId.toLowerCase(), JSON.stringify(photoState));
                    $('.mem-photo-status').text('Saving...');

                    clearTimeout(saveTransformTimer);
                    saveTransformTimer = setTimeout(() => {
                        $.ajax({
                            url: '/api/v1/member/auth/save-photo-transform',
                            type: 'POST',
                            data: {
                                login_id: activeMemberLoginId,
                                scale: photoState.scale,
                                x: photoState.x,
                                y: photoState.y,
                                _token: $('meta[name="csrf-token"]').attr('content')
                            },
                            success: function() {
                                $('.mem-photo-status').text('Position saved');
                            },
                            error: function() {
                                $('.mem-photo-status').text('Saved on this device');
                            }
                        });
                    }, 600);
                }
            }

            function loadMemberPhotoPreview(loginId) {
                const cleanId = String(loginId || '').trim();
                if (cleanId.length < 4) {
                    $('#memProfileCard, #memMobileProfile').addClass('d-none');
                    return;
                }

                activeMemberLoginId = cleanId;

                $.ajax({
                    url: '/api/v1/member/auth/preview-profile',
                    type: 'POST',
                    data: {
                        login_id: cleanId,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        if (res.status === 'success' && res.photo) {
                            $('#memProfileImg, #memMobileImg').attr('src', res.photo);
                            $('#memProfileName, #memMobileName').text(res.name || cleanId);
                            $('#memProfileCard, #memMobileProfile').removeClass('d-none');

                            const localRaw = localStorage.getItem('mem_photo_tf_' + cleanId.toLowerCase());
                            let localTf = null;
                            try { localTf = localRaw ? JSON.parse(localRaw) : null; } catch (e) {}

                            if (res.transform && typeof res.transform.scale !== 'undefined') {
                                photoState = {
                                    scale: parseFloat(res.transform.scale) || 1.03,
                                    x: parseFloat(res.transform.x) || 0,
                                    y: parseFloat(res.transform.y) || 0
                                };
                            } else if (localTf) {
                                photoState = localTf;
                            } else {
                                photoState = { scale: 1.03, x: 0, y: 0 };
                            }

                            applyPhotoTransform(false);
                        } else {
                            $('#memProfileCard, #memMobileProfile').addClass('d-none');
                        }
                    },
                    error: function() {
                        $('#memProfileCard, #memMobileProfile').addClass('d-none');
                    }
                });
            }

            // 1. DESKTOP: MOUSE DRAG & WHEEL ZOOM
            let isMouseDragging = false;
            let dragStartX = 0, dragStartY = 0;

            $(document).on('mousedown', '.photo-pan-box', function(e) {
                isMouseDragging = true;
                dragStartX = e.clientX - photoState.x;
                dragStartY = e.clientY - photoState.y;
                $(this).focus();
                e.preventDefault();
            });

            $(document).on('mousemove', function(e) {
                if (!isMouseDragging) return;
                photoState.x = e.clientX - dragStartX;
                photoState.y = e.clientY - dragStartY;
                applyPhotoTransform(true);
            });

            $(document).on('mouseup', function() {
                isMouseDragging = false;
            });

            $(document).on('wheel', '.photo-pan-box', function(e) {
                e.preventDefault();
                const delta = e.originalEvent.deltaY < 0 ? 0.08 : -0.08;
                photoState.scale += delta;
                applyPhotoTransform(true);
            });

            // 2. MOBILE: 1-FINGER MOVE & 2-FINGER PINCH ZOOM
            let touchMode = null;
            let touchStartX = 0, touchStartY = 0;
            let pinchStartDist = 0, pinchStartScale = 1;

            function getTouchDist(t1, t2) {
                return Math.hypot(t1.clientX - t2.clientX, t1.clientY - t2.clientY);
            }

            $(document).on('touchstart', '.photo-pan-box', function(e) {
                const touches = e.originalEvent.touches;
                if (touches.length === 1) {
                    touchMode = 'pan';
                    touchStartX = touches[0].clientX - photoState.x;
                    touchStartY = touches[0].clientY - photoState.y;
                } else if (touches.length === 2) {
                    touchMode = 'pinch';
                    pinchStartDist = getTouchDist(touches[0], touches[1]);
                    pinchStartScale = photoState.scale;
                }
            });

            $(document).on('touchmove', '.photo-pan-box', function(e) {
                const touches = e.originalEvent.touches;
                if (touchMode === 'pan' && touches.length === 1) {
                    e.preventDefault();
                    photoState.x = touches[0].clientX - touchStartX;
                    photoState.y = touches[0].clientY - touchStartY;
                    applyPhotoTransform(true);
                } else if (touchMode === 'pinch' && touches.length === 2 && pinchStartDist > 0) {
                    e.preventDefault();
                    const newDist = getTouchDist(touches[0], touches[1]);
                    photoState.scale = pinchStartScale * (newDist / pinchStartDist);
                    applyPhotoTransform(true);
                }
            });

            $(document).on('touchend touchcancel', '.photo-pan-box', function() {
                touchMode = null;
            });

            // 3. KEYPAD / KEYBOARD CONTROLS (Arrows / + / - / 0)
            $(document).on('keydown', '.photo-pan-box', function(e) {
                const step = e.shiftKey ? 12 : 4;
                let handled = true;

                if (e.key === 'ArrowLeft') photoState.x -= step;
                else if (e.key === 'ArrowRight') photoState.x += step;
                else if (e.key === 'ArrowUp') photoState.y -= step;
                else if (e.key === 'ArrowDown') photoState.y += step;
                else if (e.key === '+' || e.key === '=' || e.key === 'Add') photoState.scale += 0.08;
                else if (e.key === '-' || e.key === '_' || e.key === 'Subtract') photoState.scale -= 0.08;
                else if (e.key === '0' || e.key.toLowerCase() === 'r') photoState = { scale: 1.03, x: 0, y: 0 };
                else handled = false;

                if (handled) {
                    e.preventDefault();
                    applyPhotoTransform(true);
                }
            });

            // 4. TOOLBAR BUTTONS (- / Reset / +)
            $(document).on('click', '.photo-zoom-in', function() {
                photoState.scale += 0.1;
                applyPhotoTransform(true);
            });

            $(document).on('click', '.photo-zoom-out', function() {
                photoState.scale -= 0.1;
                applyPhotoTransform(true);
            });

            $(document).on('click', '.photo-zoom-reset', function() {
                photoState = { scale: 1.03, x: 0, y: 0 };
                applyPhotoTransform(true);
            });

            $('#login_id').on('input blur', function() {
                clearTimeout(memPhotoTimer);
                const val = $(this).val();
                memPhotoTimer = setTimeout(() => loadMemberPhotoPreview(val), 450);
            });

            // Auto-load last used member login ID photo if saved
            const lastMemLoginId = localStorage.getItem('last_member_login_id');
            if (lastMemLoginId) {
                loadMemberPhotoPreview(lastMemLoginId);
            }

            // =========================================================================
            // 1. UNIQUE DEVICE TOKEN GENERATOR (Original Member Auth Logic)
            // =========================================================================
            function getDeviceToken() {
                let token = localStorage.getItem('unique_device_id');
                if (!token) {
                    token = 'DEV-' + Math.random().toString(36).substr(2, 9) + '-' + Date.now();
                    localStorage.setItem('unique_device_id', token);
                }
                return token;
            }

            // 2. BROWSER & OS DETECTOR
            function getSystemInfo() {
                let ua = navigator.userAgent;
                let browser = "Unknown", os = "Unknown";

                if (ua.indexOf("Firefox") > -1) browser = "Firefox";
                else if (ua.indexOf("Chrome") > -1) browser = "Chrome";
                else if (ua.indexOf("Safari") > -1) browser = "Safari";

                if (ua.indexOf("Win") > -1) os = "Windows";
                else if (ua.indexOf("Mac") > -1) os = "MacOS";
                else if (ua.indexOf("Android") > -1) os = "Android";
                else if (ua.indexOf("like Mac") > -1) os = "iOS";

                return { browser: browser, os: os };
            }

            // Global variables for location
            let userLat = null;
            let userLng = null;

            // 3. GET GPS LOCATION JAISE HI PAGE LOAD HO
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    userLat = position.coords.latitude;
                    userLng = position.coords.longitude;
                }, function(error) {
                    console.log("Location Denied or Unavailable: ", error);
                });
            }

            // Agar pehle se logged in hai toh direct redirect kar do
            if (localStorage.getItem('member_token')) {
                window.location.href = '/member/dashboard';
            }

            // Step 1: Login Request (Email/Mobile + Password)
            $('#step1Form').on('submit', function(e) {
                e.preventDefault();
                const enteredLoginId = $('#login_id').val().trim();
                if (enteredLoginId) {
                    localStorage.setItem('last_member_login_id', enteredLoginId);
                    loadMemberPhotoPreview(enteredLoginId);
                }

                let btn = $('#btnStep1');
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Checking...');

                $.ajax({
                    url: '/api/v1/member/auth/login-request',
                    type: 'POST',
                    data: {
                        login_id: enteredLoginId,
                        password: $('#password').val(),
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.status === 'success') {
                            $('#hidden_member_id').val(response.member_id);
                            $('#step1Form').addClass('d-none');
                            $('#step2Form').removeClass('d-none');
                            $('#otp_code').focus();
                        }
                    },
                    error: function(xhr) {
                        let msg = xhr.responseJSON ? xhr.responseJSON.message : 'An error occurred';
                        Swal.fire('Error', msg, 'error');
                        btn.prop('disabled', false).html('Send OTP <i class="fas fa-paper-plane ms-1"></i>');
                    }
                });
            });

            // 4. STEP 2 (OTP FORM SUBMIT)
            $('#step2Form').on('submit', function(e) {
                e.preventDefault();
                let btn = $('#btnStep2');
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Verifying Device & OTP...');

                let sysInfo = getSystemInfo();

                $.ajax({
                    url: '/api/v1/member/auth/verify-otp',
                    type: 'POST',
                    data: {
                        member_id: $('#hidden_member_id').val(),
                        otp: $('#otp_code').val(),
                        device_token: getDeviceToken(),
                        latitude: userLat,
                        longitude: userLng,
                        browser: sysInfo.browser,
                        os: sysInfo.os,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.status === 'success') {
                            localStorage.setItem('member_token', response.token);
                            localStorage.setItem('member_session_id', response.session_id);

                            Swal.fire({
                                icon: 'success',
                                title: 'Secure Login Successful',
                                text: response.message,
                                showConfirmButton: false,
                                timer: 2000
                            }).then(() => {
                                window.location.href = '/member/dashboard';
                            });
                        }
                    },
                    error: function(xhr) {
                        let msg = xhr.responseJSON ? xhr.responseJSON.message : 'Invalid OTP or Device Blocked';
                        Swal.fire({
                            icon: 'error',
                            title: 'Access Denied',
                            text: msg
                        });
                        btn.prop('disabled', false).html('Verify & Login <i class="fas fa-sign-in-alt ms-1"></i>');
                    }
                });
            });

            // Back button logic
            $('#btnBack').on('click', function() {
                $('#step2Form').addClass('d-none');
                $('#step1Form').removeClass('d-none');
                $('#btnStep1').prop('disabled', false).html('Send OTP <i class="fas fa-paper-plane ms-1"></i>');
            });
        });
    </script>

    @include('partials.live_sky_weather')
</body>


</html>
