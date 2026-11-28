
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">

    <title>Under Maintenance | Amitabh Builders & Developers Pvt. Ltd.</title>

    <style>
        :root {
            --gold: #c49a50;
            --gold-light: #efd49a;
            --dark: #171b1e;
            --text: #272c30;
            --muted: #777d80;
            --cream: #f7f6f2;
            --white: #fff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: var(--cream);
            color: var(--text);
            min-height: 100vh;
            overflow-x: hidden;
        }

        .page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* HEADER */

        .header {
            position: relative;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 16px 6%;
            background: rgba(255, 255, 255, .97);
            border-bottom: 1px solid #e8e3d8;
            box-shadow: 0 4px 22px #171b1e06;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
            color: var(--dark);
            min-width: 0;
        }

        .brand-logo {
            width: 76px;
            height: 66px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3px;
            background: white;
            border-radius: 7px;
            overflow: hidden;
        }

        .brand-logo img {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
            transition: transform .4s ease;
        }

        .brand:hover .brand-logo img {
            transform: scale(1.06);
        }

        .brand-name {
            font-size: 16px;
            font-weight: 800;
            line-height: 1.5;
            letter-spacing: .5px;
        }

        .brand-name span {
            display: block;
            color: #9b752f;
            font-size: 10px;
            letter-spacing: 2px;
        }

        .status {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 10px;
            font-weight: 600;
            color: #777d80;
            letter-spacing: 1.1px;
            text-transform: uppercase;
        }

        .status-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            flex-shrink: 0;
            background: #d2a24f;
            box-shadow: 0 0 0 4px #d2a24f20;
            animation: pulse 1.7s infinite;
        }

        /* MAIN CONTENT */

        .main {
            flex: 1;
            width: 100%;
            max-width: 1550px;
            margin: auto;
            padding: 36px 6% 30px;
            display: grid;
            grid-template-columns: .9fr 1.1fr;
            align-items: center;
            gap: 38px;
        }

        .content {
            position: relative;
            z-index: 2;
            animation: fadeUp .9s ease both;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
            color: #9a742e;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .eyebrow::before {
            content: "";
            width: 28px;
            height: 2px;
            background: var(--gold);
        }

        h1 {
            margin-bottom: 22px;
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(43px, 4.5vw, 70px);
            font-weight: 500;
            line-height: 1.07;
            letter-spacing: -2px;
        }

        h1 em {
            color: #ad8238;
            font-weight: 400;
        }

        .description {
            max-width: 460px;
            margin-bottom: 26px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.9;
        }

        /* LIVE WORK TIMER */

        .timer-card {
            max-width: 440px;
            margin: 25px 0 24px;
            padding: 19px 18px 17px;
            background: #fff;
            border: 1px solid #e9e3d7;
            border-left: 3px solid var(--gold);
            box-shadow: 0 10px 32px #25201508;
        }

        .timer-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 16px;
        }

        .timer-heading strong {
            font-size: 10px;
            letter-spacing: 1.8px;
            line-height: 1.6;
        }

        .live-label {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #66825d;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .live-label span {
            width: 6px;
            height: 6px;
            background: #75a26b;
            border-radius: 50%;
            animation: pulse 1.5s infinite;
        }

        .timer {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .timer-unit {
            min-width: 0;
            padding: 13px 4px 11px;
            text-align: center;
            background: #f8f6f1;
            border: 1px solid #eee9df;
        }

        .timer-value {
            display: block;
            color: #202528;
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(26px, 3vw, 38px);
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
            transition: color .2s ease;
        }

        .timer-unit:last-child .timer-value {
            color: #ad8238;
        }

        .timer-label {
            display: block;
            margin-top: 7px;
            color: #8b8981;
            font-size: 9px;
            letter-spacing: 1.8px;
        }

        .timer-caption {
            margin-top: 13px;
            color: #898b87;
            font-size: 10px;
            line-height: 1.7;
        }

        .timer-caption strong {
            color: #5f625e;
            font-weight: 600;
        }

        /* PROGRESS */

        .progress-area {
            max-width: 440px;
            margin-bottom: 23px;
        }

        .progress-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 10px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .progress-title span:last-child {
            color: #a17b37;
        }

        .progress-track {
            height: 4px;
            background: #e5e0d6;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            width: 0;
            background: linear-gradient(90deg, #ad8238, #efd49a);
            animation: progressGlow 4s ease-in-out infinite alternate;
        }

        .note {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            max-width: 420px;
            color: #858984;
            font-size: 11px;
            line-height: 1.8;
        }

        .note-icon {
            color: #ae853d;
            font-size: 19px;
        }

        .note strong {
            color: #4b504d;
            font-weight: 600;
        }

        /* CONSTRUCTION SCENE */

        .scene {
            position: relative;
            isolation: isolate;
            height: 480px;
            min-width: 0;
            overflow: hidden;
            background: linear-gradient(
                180deg,
                #dfe8e9 0%,
                #f0eee6 70%,
                #d3cabb 100%
            );
            border: 1px solid #e0dbd0;
            box-shadow: 0 18px 50px #2520150c;
        }

        .scene::before {
            content: "";
            position: absolute;
            inset: 0;
            opacity: .24;
            background-image:
                linear-gradient(#777d7d25 1px, transparent 1px),
                linear-gradient(90deg, #777d7d25 1px, transparent 1px);
            background-size: 32px 32px;
        }

        .scene-number {
            position: absolute;
            top: 18px;
            left: 19px;
            z-index: 5;
            color: #606b6b;
            font-family: Georgia, serif;
            font-size: 24px;
            opacity: .7;
        }

        .sun {
            position: absolute;
            top: 40px;
            right: 65px;
            width: 57px;
            height: 57px;
            border-radius: 50%;
            background: #ead09a;
            box-shadow: 0 0 55px #e7cb8a99;
            animation: sunGlow 4s ease-in-out infinite alternate;
        }

        .cloud {
            position: absolute;
            top: 100px;
            left: -130px;
            width: 95px;
            height: 23px;
            border-radius: 30px;
            background: #fff9;
            animation: cloudMove 24s linear infinite;
        }

        .cloud::before,
        .cloud::after {
            content: "";
            position: absolute;
            bottom: 8px;
            border-radius: 50%;
            background: inherit;
        }

        .cloud::before {
            left: 14px;
            width: 34px;
            height: 34px;
        }

        .cloud::after {
            left: 42px;
            width: 28px;
            height: 28px;
        }

        .cloud-two {
            top: 155px;
            transform: scale(.7);
            opacity: .6;
            animation-delay: -12s;
        }

        /* BACKGROUND BUILDINGS */

        .city-building {
            position: absolute;
            bottom: 45px;
            background: #c4c9c5;
            border: 2px solid #a8afaa;
            opacity: .65;
        }

        .city-one {
            left: 3%;
            width: 18%;
            height: 150px;
        }

        .city-two {
            left: 16%;
            width: 13%;
            height: 200px;
        }

        .city-building::after {
            content: "";
            position: absolute;
            inset: 10px;
            background-image:
                linear-gradient(90deg, #e8e7dc 45%, transparent 45%),
                linear-gradient(#e8e7dc 45%, transparent 45%);
            background-size: 21px 24px;
        }

        /* MAIN BUILDING */

        .building {
            position: absolute;
            z-index: 2;
            bottom: 45px;
            right: 12%;
            width: 48%;
            height: 320px;
            background: #c7ccca;
            border: 5px solid #737e7e;
            border-bottom: 0;
            box-shadow: 10px 0 0 #aab1af;
        }

        .building::before {
            content: "";
            position: absolute;
            top: -9px;
            left: -7px;
            right: -12px;
            height: 9px;
            background: #6f7979;
        }

        .floor {
            position: relative;
            height: 20%;
            display: flex;
            align-items: stretch;
            justify-content: space-evenly;
            overflow: hidden;
            border-bottom: 5px solid #727d7c;
            transform-origin: bottom;
            animation: buildFloor 12s ease-in-out infinite;
        }

        .floor:nth-child(1) { animation-delay: 0s; }
        .floor:nth-child(2) { animation-delay: .5s; }
        .floor:nth-child(3) { animation-delay: 1s; }
        .floor:nth-child(4) { animation-delay: 1.5s; }
        .floor:nth-child(5) {
            border-bottom: 0;
            background: #ded9cd;
            animation-delay: 2s;
        }

        .floor::before {
            content: "";
            position: absolute;
            z-index: 1;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: #909997;
        }

        .window {
            position: relative;
            top: 7px;
            width: 25%;
            height: calc(100% - 12px);
            border: 3px solid #738180;
            background: #bfd0d0;
            overflow: hidden;
        }

        .window::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(
                115deg,
                transparent 30%,
                #fff9 47%,
                transparent 65%
            );
            transform: translateX(-120%);
            animation: glassShine 4s ease-in-out infinite;
        }

        .floor:nth-child(5) .window {
            background: transparent;
            border-style: dashed;
            border-color: #92948b;
        }

        /* TOWER CRANE */

        .crane {
            position: absolute;
            z-index: 4;
            top: 23px;
            right: 4%;
            width: 77%;
            height: 255px;
            transform-origin: 78% 0;
            animation: craneSway 5s ease-in-out infinite alternate;
        }

        .crane-mast {
            position: absolute;
            top: 0;
            right: 17%;
            width: 7px;
            height: 245px;
            background: repeating-linear-gradient(
                180deg,
                #c69a4c 0 13px,
                #454c4d 13px 19px
            );
        }

        .crane-mast::before {
            content: "";
            position: absolute;
            top: 0;
            left: -10px;
            width: 27px;
            height: 8px;
            background: #c69a4c;
        }

        .crane-arm {
            position: absolute;
            top: 7px;
            right: 17%;
            width: 79%;
            height: 7px;
            background: #c69a4c;
        }

        .crane-arm::before {
            content: "";
            position: absolute;
            top: -4px;
            right: 0;
            width: 15px;
            height: 15px;
            border-top: 4px solid #4b5151;
            border-right: 4px solid #4b5151;
        }

        .crane-support {
            position: absolute;
            top: 12px;
            right: 17%;
            width: 130px;
            height: 55px;
            border-top: 2px solid #5d6463;
            border-right: 2px solid #5d6463;
            transform: skewY(-22deg);
            transform-origin: right top;
        }

        .crane-cable {
            position: absolute;
            top: 12px;
            right: 41%;
            width: 2px;
            height: 100px;
            background: #454c4d;
            transform-origin: top;
            animation: cableMove 3s ease-in-out infinite alternate;
        }

        .hook {
            position: absolute;
            left: -5px;
            bottom: -7px;
            width: 12px;
            height: 13px;
            border: 3px solid #454c4d;
            border-top: 0;
            border-radius: 0 0 10px 10px;
        }

        .load {
            position: absolute;
            left: -22px;
            bottom: -47px;
            width: 46px;
            height: 38px;
            border: 2px solid #96713a;
            background: repeating-linear-gradient(
                0deg,
                #c69a4c 0 8px,
                #e0c18a 8px 13px
            );
            animation: liftLoad 3s ease-in-out infinite alternate;
        }

        /* WORKERS */

        .worker {
            position: absolute;
            z-index: 5;
            bottom: 44px;
            left: 21%;
            width: 12px;
            height: 32px;
            border-radius: 6px 6px 2px 2px;
            background: #b78a3f;
            animation: workerMove 2.5s ease-in-out infinite alternate;
        }

        .worker::before {
            content: "";
            position: absolute;
            top: -10px;
            left: -3px;
            width: 18px;
            height: 8px;
            border-radius: 5px 5px 0 0;
            background: #d5aa58;
            box-shadow: 0 -4px 0 -1px #4c5351;
        }

        .worker::after {
            content: "";
            position: absolute;
            top: 15px;
            left: -5px;
            width: 22px;
            height: 4px;
            background: #4c5351;
            transform: rotate(-20deg);
        }

        .worker-two {
            left: 78%;
            transform: scale(.8);
            animation-delay: -1s;
        }

        .ground {
            position: absolute;
            bottom: 0;
            width: 100%;
            height: 45px;
            background: #b7af9f;
            border-top: 5px solid #918a7d;
        }

        .ground::after {
            content: "";
            position: absolute;
            inset: 12px 0 0;
            background: repeating-linear-gradient(
                90deg,
                transparent 0 40px,
                #938b7d 40px 42px
            );
        }

        .scene-label {
            position: absolute;
            z-index: 6;
            bottom: 13px;
            left: 14px;
            padding: 11px 14px;
            color: white;
            background: #202629;
            font-size: 9px;
            letter-spacing: 1.8px;
            text-transform: uppercase;
        }

        .scene-label span {
            color: var(--gold-light);
            margin-right: 5px;
        }

        .scene-tag {
            position: absolute;
            z-index: 6;
            top: 19px;
            right: 16px;
            padding: 8px 10px;
            border: 1px solid #ffffff80;
            background: #ffffff60;
            color: #505957;
            font-size: 9px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* FOOTER */

        .footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 17px 6%;
            background: var(--dark);
            color: #aeb4b4;
            font-size: 10px;
            line-height: 1.8;
        }

        .footer strong {
            color: var(--gold-light);
            font-weight: 500;
        }

        .footer-right {
            text-align: right;
        }

        /* ANIMATIONS */

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(22px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0%, 100% {
                box-shadow: 0 0 0 0 #c49a5040;
            }
            50% {
                box-shadow: 0 0 0 7px #c49a5000;
            }
        }

        @keyframes progressGlow {
            from { width: 22%; }
            to { width: 78%; }
        }

        @keyframes sunGlow {
            from { box-shadow: 0 0 25px #e7cb8a60; }
            to { box-shadow: 0 0 65px #e7cb8ab0; }
        }

        @keyframes cloudMove {
            from { left: -130px; }
            to { left: 115%; }
        }

        @keyframes craneSway {
            from { transform: rotate(-1deg); }
            to { transform: rotate(1deg); }
        }

        @keyframes cableMove {
            from { height: 70px; }
            to { height: 125px; }
        }

        @keyframes liftLoad {
            from { transform: translateY(0); }
            to { transform: translateY(-32px); }
        }

        @keyframes workerMove {
            from { translate: 0 0; }
            to { translate: 11px 0; }
        }

        @keyframes glassShine {
            0%, 35% { transform: translateX(-120%); }
            75%, 100% { transform: translateX(120%); }
        }

        @keyframes buildFloor {
            0%, 8% {
                opacity: .35;
                transform: scaleY(.1);
            }
            22%, 85% {
                opacity: 1;
                transform: scaleY(1);
            }
            100% {
                opacity: .65;
                transform: scaleY(.96);
            }
        }

        /* RESPONSIVE */

        @media (max-width: 950px) {
            .main {
                grid-template-columns: 1fr;
                gap: 32px;
                padding-top: 38px;
            }

            .content {
                max-width: 650px;
            }

            .scene {
                height: 440px;
            }

            .building {
                height: 290px;
            }

            h1 {
                font-size: clamp(44px, 8vw, 64px);
            }
        }

        @media (max-width: 600px) {
            .header {
                padding: 12px 4%;
                gap: 8px;
            }

            .brand {
                gap: 8px;
            }

            .brand-logo {
                width: 48px;
                height: 46px;
            }

            .brand-name {
                font-size: 10px;
                letter-spacing: 0;
            }

            .brand-name span {
                font-size: 7px;
                letter-spacing: .6px;
            }

            .status {
                max-width: 105px;
                font-size: 8px;
                line-height: 1.6;
                letter-spacing: 0;
                gap: 7px;
            }

            .status-dot {
                width: 7px;
                height: 7px;
            }

            .main {
                padding: 33px 5% 25px;
                gap: 27px;
            }

            .eyebrow {
                font-size: 9px;
                letter-spacing: 2px;
                margin-bottom: 17px;
            }

            h1 {
                font-size: 46px;
                letter-spacing: -1.5px;
                margin-bottom: 17px;
            }

            .description {
                font-size: 13px;
                line-height: 1.85;
                margin-bottom: 20px;
            }

            .timer-card {
                padding: 15px 12px;
                margin: 20px 0;
            }

            .timer-heading strong {
                font-size: 9px;
                letter-spacing: 1px;
            }

            .timer {
                gap: 6px;
            }

            .timer-unit {
                padding: 12px 2px 10px;
            }

            .timer-value {
                font-size: 29px;
            }

            .timer-label {
                font-size: 8px;
                letter-spacing: 1px;
            }

            .scene {
                height: 350px;
            }

            .building {
                right: 9%;
                width: 53%;
                height: 235px;
                bottom: 40px;
            }

            .crane {
                top: 16px;
                right: -1%;
                width: 85%;
                transform-origin: 80% 0;
            }

            .sun {
                right: 28px;
                width: 43px;
                height: 43px;
            }

            .city-one {
                height: 115px;
            }

            .city-two {
                height: 150px;
            }

            .ground {
                height: 40px;
            }

            .worker {
                bottom: 39px;
            }

            .scene-number {
                font-size: 18px;
                left: 12px;
                top: 13px;
            }

            .scene-tag {
                top: 12px;
                right: 10px;
                font-size: 7px;
                padding: 6px;
            }

            .scene-label {
                font-size: 8px;
                left: 9px;
                bottom: 9px;
                padding: 9px;
            }

            .footer {
                flex-direction: column;
                align-items: flex-start;
                padding: 16px 5%;
                gap: 3px;
                font-size: 9px;
            }

            .footer-right {
                text-align: left;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
</head>

<body>
<div class="page">

    <!-- COMPANY HEADER -->
    <header class="header">

        <a href="{{ url('/') }}" class="brand">
            <div class="brand-logo">
                <img
                    src="{{ asset('company_logos/NMAH/1777923446_harihomes1-logo.png') }}"
                    alt="Amitabh Builders & Developers Pvt. Ltd."
                >
            </div>

            <div class="brand-name">
                AMITABH BUILDERS
                <span>& DEVELOPERS PVT. LTD.</span>
            </div>
        </a>

        <div class="status">
            <span class="status-dot"></span>
            <span>Website Improvement In Progress</span>
        </div>

    </header>

    <!-- MAIN CONTENT -->
    <main class="main">

        <section class="content">

            <div class="eyebrow">Building Better Futures</div>

            <h1>
                Great things<br>
                are <em>under</em><br>
                construction.
            </h1>

            <p class="description">
                We're creating a better experience for you.
                Just like every great building, excellence takes
                time, dedication and attention to every detail.
                We're working behind the scenes and will be
                back soon with something worth the wait.
            </p>

            <!-- LIVE WORKING TIMER -->
            <div class="timer-card">

                <div class="timer-heading">
                    <strong>WE HAVE BEEN WORKING FOR</strong>

                    <div class="live-label">
                        <span></span>
                        LIVE TIMER
                    </div>
                </div>

                <div class="timer">

                    <div class="timer-unit">
                        <span class="timer-value" id="hours">00</span>
                        <span class="timer-label">HOURS</span>
                    </div>

                    <div class="timer-unit">
                        <span class="timer-value" id="minutes">00</span>
                        <span class="timer-label">MINUTES</span>
                    </div>

                    <div class="timer-unit">
                        <span class="timer-value" id="seconds">00</span>
                        <span class="timer-label">SECONDS</span>
                    </div>

                </div>

                <p class="timer-caption">
                    Every second counts. <strong>We're working to
                    make your experience better.</strong>
                </p>

            </div>

            <!-- DECORATIVE PROGRESS ANIMATION -->
            <div class="progress-area">

                <div class="progress-title">
                    <span>Our work is in progress</span>
                    <span>Coming Soon</span>
                </div>

                <div class="progress-track">
                    <div class="progress-bar"></div>
                </div>

            </div>

            <div class="note">
                <span class="note-icon">✦</span>
                <p>
                    Thank you for your patience and trust.<br>
                    <strong>Building on trust. Creating for tomorrow.</strong>
                </p>
            </div>

        </section>

        <!-- ANIMATED CONSTRUCTION SCENE -->
        <section class="scene"
                 aria-label="Animated building construction site">

            <div class="scene-number">01 / THE NEXT CHAPTER</div>

            <div class="scene-tag">Construction in progress</div>

            <div class="sun"></div>
            <div class="cloud"></div>
            <div class="cloud cloud-two"></div>

            <!-- Background buildings -->
            <div class="city-building city-one"></div>
            <div class="city-building city-two"></div>

            <!-- Tower crane -->
            <div class="crane">

                <div class="crane-arm"></div>
                <div class="crane-support"></div>
                <div class="crane-mast"></div>

                <div class="crane-cable">
                    <div class="hook"></div>
                    <div class="load"></div>
                </div>

            </div>

            <!-- Building floors -->
            <div class="building">

                <div class="floor">
                    <div class="window"></div>
                    <div class="window"></div>
                    <div class="window"></div>
                </div>

                <div class="floor">
                    <div class="window"></div>
                    <div class="window"></div>
                    <div class="window"></div>
                </div>

                <div class="floor">
                    <div class="window"></div>
                    <div class="window"></div>
                    <div class="window"></div>
                </div>

                <div class="floor">
                    <div class="window"></div>
                    <div class="window"></div>
                    <div class="window"></div>
                </div>

                <div class="floor">
                    <div class="window"></div>
                    <div class="window"></div>
                    <div class="window"></div>
                </div>

            </div>

            <!-- Construction workers -->
            <div class="worker"></div>
            <div class="worker worker-two"></div>

            <div class="ground"></div>

            <div class="scene-label">
                <span>●</span> Shaping the future
            </div>

        </section>

    </main>

    <!-- FOOTER -->
    <footer class="footer">

        <div>
            &copy; <span id="year"></span>
            <strong>Amitabh Builders & Developers Pvt. Ltd.</strong>
        </div>

        <div class="footer-right">
            Built on Trust. Designed for Tomorrow.
        </div>

    </footer>

</div>


<script>
    // Maintenance start: 29 October 2026, 12:15 AM IST
    const maintenanceStart = new Date(
        '2026-10-29T00:15:00+05:30'
    ).getTime();

    const hoursElement = document.getElementById('hours');
    const minutesElement = document.getElementById('minutes');
    const secondsElement = document.getElementById('seconds');

    function updateMaintenanceTimer() {
        const now = Date.now();

        // Total elapsed time since maintenance started
        const elapsed = Math.max(
            0,
            Math.floor((now - maintenanceStart) / 1000)
        );

        const hours = Math.floor(elapsed / 3600);
        const minutes = Math.floor((elapsed % 3600) / 60);
        const seconds = elapsed % 60;

        hoursElement.textContent = String(hours).padStart(2, '0');
        minutesElement.textContent = String(minutes).padStart(2, '0');
        secondsElement.textContent = String(seconds).padStart(2, '0');
    }

    // Update immediately when the page opens
    updateMaintenanceTimer();

    // Keep updating every second
    setInterval(updateMaintenanceTimer, 1000);

    // Automatic footer year
    document.getElementById('year').textContent =
        new Date().getFullYear();
</script>
</body>
</html>

