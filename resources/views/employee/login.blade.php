<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Employee Workspace | Secure Sign In - JankiVilla</title>
    <link rel="icon" type="image/png" href="{{ asset('uploads/harihomes1-logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('uploads/harihomes1-logo.png') }}">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --gold: #d4af37;
            --gold-bright: #f5d76e;
            --navy: #0b132b;
            --navy-mid: #16213e;
            --ink-primary: #0f172a;
            --ink-secondary: #475569;
            --ink-muted: #94a3b8;
            --accent-royal: #1e3a8a;
            --accent-blue: #2563eb;
            --accent-emerald: #059669;
            --border-hairline: #e2e8f0;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
            margin: 0;
            min-height: 100vh;
            overflow-x: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 18px 14px;
            position: relative;
            transition: background 1.5s ease;
            -webkit-font-smoothing: antialiased;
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
           MAIN 2-COLUMN REAL-ESTATE AUTH CARD
        ========================================== */
        .auth-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 960px;
            display: flex;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.45), 0 0 0 1px rgba(255, 255, 255, 0.22);
            background: rgba(11, 19, 43, 0.45);
            backdrop-filter: blur(18px);
        }

        /* Left Panel */
        .brand-panel {
            flex: 1;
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
            flex: 1.05;
            background: rgba(255, 255, 255, 0.98);
            padding: 32px 32px 26px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .brand-logo-box {
            text-align: center;
            margin-bottom: 12px;
        }

        .brand-logo-box img {
            max-width: 210px;
            height: auto;
            max-height: 54px;
            object-fit: contain;
        }

        .auth-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 2px;
        }

        .auth-subtitle {
            font-size: 0.8rem;
            color: var(--ink-secondary);
            margin-bottom: 0;
        }

        /* ==========================================
           EMPLOYEE 3-STEP TRACKER & FORM COMPONENTS
        ========================================== */
        .step-tracker {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin: 16px 0 20px;
            padding: 9px 12px;
            background: #f8fafc;
            border: 1px solid var(--border-hairline);
            border-radius: 12px;
        }

        .tracker-node {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.74rem;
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
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .tracker-node.active { color: var(--navy); }
        .tracker-node.active .tracker-dot {
            background: var(--navy);
            color: var(--gold-bright);
            box-shadow: 0 0 0 3px rgba(11, 19, 43, 0.14);
        }

        .tracker-node.done { color: var(--accent-emerald); }
        .tracker-node.done .tracker-dot { background: var(--accent-emerald); color: #fff; }

        .tracker-line { flex: 1; height: 1.5px; background: #e2e8f0; border-radius: 2px; }
        .tracker-line.done { background: var(--accent-emerald); }

        .step-section { display: none; animation: smoothReveal 0.25s ease; }
        .step-section.active { display: block; }

        @keyframes smoothReveal {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .field-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 6px;
            display: block;
        }

        .input-shell { position: relative; display: flex; align-items: center; }

        .input-icon-left {
            position: absolute;
            left: 14px;
            color: var(--ink-muted);
            font-size: 0.92rem;
            pointer-events: none;
        }

        .clean-input {
            width: 100%;
            height: 46px;
            padding: 10px 14px 10px 40px;
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--ink-primary);
            background: #f8fafc;
            border: 1.5px solid var(--border-hairline);
            border-radius: 11px;
            outline: none;
            transition: all 0.2s ease;
        }

        .clean-input:focus {
            background: #fff;
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(11, 19, 43, 0.09);
        }

        .input-shell:focus-within .input-icon-left { color: var(--navy); }

        .password-toggle-btn {
            position: absolute;
            right: 12px;
            background: transparent;
            border: none;
            color: var(--ink-muted);
            padding: 4px 6px;
            cursor: pointer;
        }

        .helper-caption {
            font-size: 0.74rem;
            color: var(--ink-secondary);
            margin-top: 7px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Autocomplete Dropdown */
        .id-input-wrapper { position: relative; }
        .id-autocomplete-menu {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            right: 0;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            box-shadow: 0 14px 30px -8px rgba(15, 23, 42, 0.16);
            z-index: 1050;
            max-height: 195px;
            overflow-y: auto;
            padding: 4px;
            display: none;
        }

        .id-autocomplete-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--ink-primary);
            cursor: pointer;
        }

        .id-autocomplete-item:hover { background: #f1f5f9; color: var(--accent-blue); }

        .id-autocomplete-remove {
            color: #94a3b8;
            font-size: 0.76rem;
            padding: 3px 7px;
            border-radius: 6px;
        }
        .id-autocomplete-remove:hover { background: #fee2e2; color: #dc2626; }

        /* Context Banners */
        .context-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 11px 13px;
            border-radius: 12px;
            font-size: 0.79rem;
            line-height: 1.45;
            margin-bottom: 16px;
        }

        .context-banner-icon {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 0.88rem;
        }

        .banner-amber { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
        .banner-amber .context-banner-icon { background: #fef3c7; color: #d97706; }
        .banner-blue { background: #eff6ff; border: 1px solid #dbeafe; color: #1e40af; }
        .banner-blue .context-banner-icon { background: #dbeafe; color: #2563eb; }
        .banner-emerald { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .banner-emerald .context-banner-icon { background: #d1fae5; color: #059669; }

        /* Device Selector Cards */
        .device-option-card {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 11px;
            border: 1.5px solid var(--border-hairline);
            border-radius: 11px;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .device-option-icon {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: #f1f5f9;
            color: var(--ink-secondary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-check:checked + .device-option-card {
            border-color: var(--navy);
            background: #f8fafc;
            box-shadow: 0 0 0 3px rgba(11, 19, 43, 0.1);
        }

        .btn-check:checked + .device-option-card .device-option-icon {
            background: var(--navy);
            color: var(--gold-bright);
        }

        /* 6-Box Segmented OTP / Passkey */
        .otp-grid { display: flex; justify-content: space-between; gap: 7px; }
        .otp-digit-box {
            width: 100%;
            max-width: 50px;
            height: 48px;
            text-align: center;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--navy);
            background: #f8fafc;
            border: 1.5px solid var(--border-hairline);
            border-radius: 11px;
            outline: none;
            transition: all 0.16s ease;
            padding: 0;
        }

        .otp-digit-box:focus {
            background: #fff;
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(11, 19, 43, 0.1);
            transform: translateY(-1px);
        }

        .otp-digit-box.filled { border-color: #94a3b8; background: #fff; }

        .bio-panel {
            background: #f8fafc;
            border: 1px solid var(--border-hairline);
            border-radius: 14px;
            padding: 12px;
            text-align: center;
            margin-bottom: 14px;
        }

        .or-divider {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--ink-muted);
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin: 12px 0 0;
        }

        .or-divider::before, .or-divider::after {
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
            border-radius: 10px;
            padding: 8px 13px;
            font-size: 0.8rem;
            margin-bottom: 12px;
        }

        /* Action Buttons */
        .btn-clean {
            height: 46px;
            border-radius: 11px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            transition: all 0.25s ease;
        }

        .btn-ink-primary {
            background: linear-gradient(135deg, #0b132b 0%, #1c2541 100%);
            color: #ffffff;
        }

        .btn-ink-primary:hover:not(:disabled) {
            background: linear-gradient(135deg, #16213e 0%, #0b132b 100%);
            color: var(--gold-bright);
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(11, 19, 43, 0.3);
        }

        .btn-gold-primary {
            background: linear-gradient(135deg, #b45309 0%, #d97706 100%);
            color: #ffffff;
        }

        .btn-gold-primary:hover:not(:disabled) {
            background: linear-gradient(135deg, #92400e 0%, #b45309 100%);
            color: #fff;
            transform: translateY(-1px);
        }

        .btn-emerald-primary {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: #ffffff;
        }

        .btn-emerald-primary:hover:not(:disabled) {
            background: linear-gradient(135deg, #047857 0%, #059669 100%);
            color: #fff;
            transform: translateY(-1px);
        }

        .btn-bio-outline {
            background: #ffffff;
            color: var(--navy);
            border: 1.5px solid #cbd5e1;
            height: 42px;
            border-radius: 10px;
            font-size: 0.84rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.16s ease;
        }

        .btn-bio-outline:hover:not(:disabled) {
            border-color: var(--navy);
            background: #f1f5f9;
        }

        .subtle-link-btn {
            background: transparent;
            border: none;
            color: var(--ink-secondary);
            font-size: 0.78rem;
            font-weight: 600;
            padding: 4px 0;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .subtle-link-btn:hover { color: var(--navy); }

        .timer-pill {
            font-size: 0.72rem;
            font-weight: 700;
            color: #dc2626;
            background: #fef2f2;
            border: 1px solid #fecaca;
            padding: 2px 8px;
            border-radius: 999px;
        }

        .footer-trust {
            text-align: center;
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid #f1f5f9;
            font-size: 0.72rem;
            font-weight: 500;
            color: var(--ink-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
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
                    <i class="fas fa-building"></i> JankiVilla Staff Portal
                </div>

                <!-- TOP HERO INTERACTIVE RECTANGULAR EMPLOYEE PHOTO CARD -->
                <div id="empProfileCard" class="profile-spotlight-card d-none">
                    <div class="profile-avatar-ring photo-pan-box" tabindex="0"
                        title="Drag to move, Scroll/Pinch or +/- to zoom, Arrows to adjust">
                        <img id="empProfileImg" src="" alt="Employee Photo" draggable="false">
                    </div>
                    <div>
                        <span class="profile-meta-label"><i class="fas fa-user-check me-1"></i> Welcome Back</span>
                        <div class="profile-meta-name" id="empProfileName">Employee</div>
                        <div class="photo-adjust-bar">
                            <button type="button" class="photo-adjust-btn photo-zoom-out" title="Zoom Out (-)"><i class="fas fa-minus"></i></button>
                            <button type="button" class="photo-adjust-btn photo-zoom-reset" title="Reset (0)"><i class="fas fa-undo"></i></button>
                            <button type="button" class="photo-adjust-btn photo-zoom-in" title="Zoom In (+)"><i class="fas fa-plus"></i></button>
                        </div>
                        <div class="photo-save-status emp-photo-status">Drag / Scroll / Arrows to adjust</div>
                    </div>
                </div>

                <h2 class="brand-headline">
                    Employee <span>Workspace</span> &amp; Security Hub
                </h2>
                <p class="small text-white-50 mt-1 mb-0">
                    Zero-Trust Device Binding, 6-Digit Passkey &amp; Biometric WebAuthn Protected Access.
                </p>

                <ul class="feature-list">
                    <li><i class="fas fa-laptop-code"></i> Authorized Office &amp; Personal Device Binding</li>
                    <li><i class="fas fa-fingerprint"></i> Instant WebAuthn Biometric Verification</li>
                    <li><i class="fas fa-shield-halved"></i> Multi-Layer Passkey &amp; OTP Protection</li>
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

            <!-- MOBILE HERO INTERACTIVE RECTANGULAR PROFILE CARD -->
            <div id="empMobileProfile" class="mobile-profile-card d-md-none d-none">
                <div class="mobile-avatar-ring photo-pan-box" tabindex="0" title="1-finger move, 2-finger pinch zoom">
                    <img id="empMobileImg" src="" alt="Employee" draggable="false">
                </div>
                <div>
                    <div class="mobile-profile-badge"><i class="fas fa-user-check me-1"></i> Welcome Back</div>
                    <div class="mobile-profile-name" id="empMobileName"></div>
                    <div class="photo-adjust-bar">
                        <button type="button" class="photo-adjust-btn photo-zoom-out"><i class="fas fa-minus"></i></button>
                        <button type="button" class="photo-adjust-btn photo-zoom-reset"><i class="fas fa-undo"></i></button>
                        <button type="button" class="photo-adjust-btn photo-zoom-in"><i class="fas fa-plus"></i></button>
                    </div>
                    <div class="photo-save-status emp-photo-status">1-finger move • 2-finger zoom</div>
                </div>
            </div>

            <div class="text-center">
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

            <!-- STEP 1: LAYER 1 — PANEL ID & DEVICE LIST VERIFICATION -->
            <div id="step-1-id" class="step-section active">
                <form id="verifyIdForm" autocomplete="on">
                    <div class="mb-4 id-input-wrapper">
                        <label for="panel_id_input" class="field-label">Employee Panel ID</label>
                        <div class="input-shell">
                            <i class="fas fa-id-badge input-icon-left"></i>
                            <input type="text" name="panel_id" class="clean-input text-uppercase" id="panel_id_input"
                                placeholder="Enter ID (e.g. EMP101)" required autocomplete="off" autofocus>
                        </div>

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

            <!-- STEP 2A: FIRST-TIME DEVICE BINDING -->
            <div id="step-2-password" class="step-section">
                <div class="context-banner banner-amber">
                    <div class="context-banner-icon">
                        <i class="fas fa-laptop-medical"></i>
                    </div>
                    <div>
                        <div class="fw-bold" id="bindSlotBadge">Device Binding Required</div>
                        <div class="opacity-90" id="bindSlotMsg">Enter password to register this device to your profile.</div>
                    </div>
                </div>

                <form id="bindDeviceForm">
                    <div id="deviceTypeWrapper" class="mb-3">
                        <label class="field-label">Select Device Type</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="device_type_radio" id="devTypeOffice"
                                    value="office" checked>
                                <label class="device-option-card w-100" for="devTypeOffice">
                                    <span class="device-option-icon"><i class="fas fa-building"></i></span>
                                    <div>
                                        <div class="fw-bold" style="font-size: 0.8rem;">Office</div>
                                        <div class="text-muted" style="font-size: 0.68rem;">Workstation</div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="device_type_radio" id="devTypePersonal"
                                    value="personal">
                                <label class="device-option-card w-100" for="devTypePersonal">
                                    <span class="device-option-icon"><i class="fas fa-mobile-screen-button"></i></span>
                                    <div>
                                        <div class="fw-bold" style="font-size: 0.8rem;">Personal</div>
                                        <div class="text-muted" style="font-size: 0.68rem;">Phone / Laptop</div>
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
                        <span>Bind Device &amp; Continue</span>
                    </button>
                </form>

                <div class="text-center mt-3">
                    <button type="button" class="subtle-link-btn back-btn">
                        <i class="fas fa-arrow-left"></i> Change Employee ID
                    </button>
                </div>
            </div>

            <!-- STEP 2C: LAYER 2 — PASSKEY OR FINGERPRINT -->
            <div id="step-2c-passkey" class="step-section">
                <div class="context-banner banner-blue">
                    <div class="context-banner-icon">
                        <i class="fas fa-circle-check"></i>
                    </div>
                    <div>
                        <div class="fw-bold" id="verifiedDeviceBadge">Authorized Device</div>
                        <div class="opacity-90" id="passkeyLayerMsg">6-digit Passkey enter karein ya Fingerprint scan karein.</div>
                    </div>
                </div>

                <div id="passkeyBioBox" class="bio-panel d-none">
                    <button type="button" class="btn-bio-outline w-100" id="btnPasskeyFingerprint">
                        <i class="fas fa-fingerprint text-primary fs-5"></i>
                        <span>Verify with Fingerprint</span>
                    </button>
                    <div class="small text-muted mt-2" style="font-size: 0.72rem;" id="passkeyBioStatus">
                        Sensor par finger lagayein ya neeche 6-digit Passkey enter karein
                    </div>
                    <div class="or-divider">or enter 6-digit passkey</div>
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

                        <input type="hidden" id="panel_passkey_input" required>

                        <div class="otp-grid" id="passkeyBoxesGrid">
                            <input type="password" class="otp-digit-box passkey-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="password" class="otp-digit-box passkey-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="password" class="otp-digit-box passkey-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="password" class="otp-digit-box passkey-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="password" class="otp-digit-box passkey-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="password" class="otp-digit-box passkey-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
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

            <!-- STEP 3: LAYER 3 — OTP OR FINGERPRINT -->
            <div id="step-3-otp" class="step-section">
                <div class="context-banner banner-emerald">
                    <div class="context-banner-icon">
                        <i class="fas fa-lock-open"></i>
                    </div>
                    <div>
                        <div class="fw-bold">Passkey Verified</div>
                        <div class="opacity-90" id="otpLayerMsg">Fingerprint scan karein ya OTP enter karke Dashboard kholein.</div>
                    </div>
                </div>

                <div id="mockOtpBanner" class="mock-otp-chip d-none">
                    <span><i class="fas fa-bolt me-1"></i> Instant Verification OTP</span>
                    <strong class="fs-6" style="letter-spacing: 2px;" id="mockOtpCode">------</strong>
                </div>

                <div id="otpBioBox" class="bio-panel d-none">
                    <button type="button" class="btn-bio-outline w-100" id="btnOtpFingerprint"
                        style="color: #059669; border-color: #a7f3d0;">
                        <i class="fas fa-fingerprint fs-5"></i>
                        <span>Login with Fingerprint</span>
                    </button>
                    <div class="small text-muted mt-2" style="font-size: 0.72rem;" id="otpBioStatus">
                        Fingerprint scan karte hi direct Dashboard khulega
                    </div>
                    <div class="or-divider">or enter 6-digit otp</div>
                </div>

                <form id="verifyOtpForm">
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="field-label mb-0">Enter 6-Digit OTP</label>
                            <span class="timer-pill" id="otpTimerText">03:00</span>
                        </div>

                        <input type="hidden" id="panel_otp_input" required>

                        <div class="otp-grid" id="otpBoxesGrid">
                            <input type="text" class="otp-digit-box otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code">
                            <input type="text" class="otp-digit-box otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="text" class="otp-digit-box otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="text" class="otp-digit-box otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="text" class="otp-digit-box otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                            <input type="text" class="otp-digit-box otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                        </div>
                    </div>

                    <button type="submit" class="btn-clean btn-emerald-primary w-100" id="btnVerifyOtp">
                        <i class="fas fa-right-to-bracket"></i>
                        <span>Verify &amp; Open Dashboard</span>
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

            <div class="footer-trust">
                <i class="fas fa-shield-check text-success"></i>
                <span>Zero-Trust Device Binding &amp; WebAuthn Encrypted</span>
            </div>
        </div>
    </div>

    <!-- jQuery & Bootstrap Bundle & SweetAlert2 -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // =========================================================================
        // SYSTEM-TIME BASED DYNAMIC SKY ENGINE
        // =========================================================================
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
            // LIVE EMPLOYEE PHOTO PREVIEW + INTERACTIVE ZOOM / PAN / KEYPAD + AUTO-SAVE
            // =========================================================================
            let empPhotoTimer = null;
            let saveTransformTimer = null;
            let activePhotoPanelId = '';
            let photoState = { scale: 1.03, x: 0, y: 0 };

            function clampPhotoState() {
                photoState.scale = Math.min(3.0, Math.max(0.6, photoState.scale));
                photoState.x = Math.min(180, Math.max(-180, photoState.x));
                photoState.y = Math.min(180, Math.max(-180, photoState.y));
            }

            function applyPhotoTransform(shouldSave = false) {
                clampPhotoState();
                const cssVal = `translate(${photoState.x}px, ${photoState.y}px) scale(${photoState.scale})`;
                $('#empProfileImg, #empMobileImg').css('transform', cssVal);

                if (shouldSave && activePhotoPanelId) {
                    localStorage.setItem('emp_photo_tf_' + activePhotoPanelId.toUpperCase(), JSON.stringify(photoState));
                    $('.emp-photo-status').text('Saving...');

                    clearTimeout(saveTransformTimer);
                    saveTransformTimer = setTimeout(() => {
                        $.ajax({
                            url: '/api/v1/employee/save-photo-transform',
                            type: 'POST',
                            data: {
                                panel_id: activePhotoPanelId,
                                scale: photoState.scale,
                                x: photoState.x,
                                y: photoState.y
                            },
                            success: function() {
                                $('.emp-photo-status').text('Position saved');
                            },
                            error: function() {
                                $('.emp-photo-status').text('Saved on this device');
                            }
                        });
                    }, 600);
                }
            }

            function loadEmployeePhotoPreview(panelId) {
                const cleanId = String(panelId || '').trim();
                if (cleanId.length < 3) {
                    $('#empProfileCard, #empMobileProfile').addClass('d-none');
                    return;
                }

                activePhotoPanelId = cleanId;

                $.ajax({
                    url: '/api/v1/employee/preview-profile',
                    type: 'POST',
                    data: { panel_id: cleanId },
                    success: function(res) {
                        if (res.status === 'success' && res.photo) {
                            $('#empProfileImg, #empMobileImg').attr('src', res.photo);
                            $('#empProfileName, #empMobileName').text(res.name || cleanId);
                            $('#empProfileCard, #empMobileProfile').removeClass('d-none');

                            const localRaw = localStorage.getItem('emp_photo_tf_' + cleanId.toUpperCase());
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
                            $('#empProfileCard, #empMobileProfile').addClass('d-none');
                        }
                    },
                    error: function() {
                        $('#empProfileCard, #empMobileProfile').addClass('d-none');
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

            $('#panel_id_input').on('input blur', function() {
                clearTimeout(empPhotoTimer);
                const val = $(this).val();
                empPhotoTimer = setTimeout(() => loadEmployeePhotoPreview(val), 400);
            });

            const lastSavedEmpId = localStorage.getItem('emp_panel_id');
            if (lastSavedEmpId) {
                loadEmployeePhotoPreview(lastSavedEmpId);
            }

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
            // INPUT AUTOCOMPLETE HISTORY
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
                loadEmployeePhotoPreview(selectedId);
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
                        return resolve({ lat: 'Not Supported', lng: 'Not Supported' });
                    }
                    navigator.geolocation.getCurrentPosition(
                        (pos) => resolve({
                            lat: String(pos.coords.latitude),
                            lng: String(pos.coords.longitude)
                        }),
                        () => resolve({ lat: 'Location Denied', lng: 'Location Denied' }),
                        { enableHighAccuracy: false, timeout: 4000, maximumAge: 60000 }
                    );
                });
            }

            // =========================================================================
            // AUTH SUCCESS HANDLER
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
            // STEP 1: SUBMIT PANEL ID
            // =========================================================================
            $('#verifyIdForm').on('submit', async function(e) {
                e.preventDefault();
                const panelId = $('#panel_id_input').val().trim();
                if (!panelId) return;

                $('#panelIdAutocompleteMenu').hide();
                saveInputToHistory(panelId);
                loadEmployeePhotoPreview(panelId);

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
            // STEP 2A: FIRST-TIME DEVICE BINDING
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
                            Swal.fire('Notice', res.message || 'Device bound successfully.', 'info');
                        }
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON ? xhr.responseJSON.message :
                            'Device binding failed! Check password.';
                        Swal.fire({ icon: 'error', title: 'Binding Failed', text: msg });
                        $('#panel_password_input').val('').focus();
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(
                            '<i class="fas fa-link"></i><span>Bind Device &amp; Continue</span>'
                        );
                    }
                });
            });

            // =========================================================================
            // STEP 2C (LAYER 2): PASSKEY OR FINGERPRINT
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
                if (res.biometric_registered && res.biometric_options && window.PublicKeyCredential && window.isSecureContext) {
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

                    const assertion = await navigator.credentials.get({ publicKey: opts });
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
                            userHandle: assertion.response.userHandle ? bufToB64Url(assertion.response.userHandle) : ''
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
                    $('.passkey-box').filter(function() { return !this.value; }).first().focus();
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
                        Swal.fire({ icon: 'error', title: 'Passkey Error', text: msg });
                        clearDigitBoxes('.passkey-box', '#panel_passkey_input', true);
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(
                            '<span>Verify Passkey</span><i class="fas fa-arrow-right"></i>');
                    }
                });
            });

            // =========================================================================
            // STEP 3 (LAYER 3): OTP OR FINGERPRINT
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
                if (!res.email_otp_mode && res.biometric_registered && res.biometric_options && window.PublicKeyCredential && window.isSecureContext) {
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

                    const assertion = await navigator.credentials.get({ publicKey: opts });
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
                            userHandle: assertion.response.userHandle ? bufToB64Url(assertion.response.userHandle) : ''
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
                    $('.otp-box').filter(function() { return !this.value; }).first().focus();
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
                        Swal.fire({ icon: 'error', title: 'OTP Verification Failed', text: msg });
                        clearDigitBoxes('.otp-box', '#panel_otp_input', true);
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(
                            '<i class="fas fa-right-to-bracket"></i><span>Verify &amp; Open Dashboard</span>'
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

    @include('partials.live_sky_weather')
</body>


</html>
