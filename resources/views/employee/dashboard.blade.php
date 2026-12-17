@extends('layout.app')

@section('content')
    <style>
        :root {
            --ws-navy: #142B4D;
            --ws-navy-mid: #1E3A63;
            --ws-gold: #C88A1E;
            --ws-gold-soft: #FEF8EC;
            --ws-surface: #FFFFFF;
            --ws-bg: #F4F7FB;
            --ws-border: #E2E8F0;
            --ws-text: #0F172A;
            --ws-muted: #64748B;
            --ws-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
            --ws-shadow-hover: 0 8px 24px rgba(15, 23, 42, 0.08);
        }

        .ws-wrapper {
            padding: 4px 0 18px 0;
        }

        /* 1. EXECUTIVE PROFILE HEADER */
        .ws-profile-card {
            background: linear-gradient(135deg, #FFFFFF 0%, #FAFBFD 100%);
            border: 1px solid var(--ws-border);
            border-radius: 14px;
            padding: 16px 20px;
            box-shadow: var(--ws-shadow);
            position: relative;
            overflow: hidden;
            margin-bottom: 14px;
        }

        .ws-profile-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, var(--ws-navy) 0%, var(--ws-gold) 100%);
        }

        .ws-avatar {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            border: 2px solid var(--ws-gold);
            background: #EFF6FF;
            color: var(--ws-navy);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 700;
            cursor: pointer;
            overflow: hidden;
            flex-shrink: 0;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .ws-avatar:hover {
            transform: scale(1.04);
            box-shadow: 0 4px 12px rgba(200, 138, 30, 0.25);
        }

        .ws-name-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-bottom: 3px;
        }

        .ws-emp-name {
            font-size: 17px;
            font-weight: 700;
            color: var(--ws-navy);
            text-transform: capitalize;
            margin: 0;
            line-height: 1.25;
        }

        .ws-id-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #EFF6FF;
            color: #1D4ED8;
            border: 1px solid #DBEAFE;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.2px;
            white-space: nowrap;
        }

        .ws-role-line {
            font-size: 12.5px;
            font-weight: 500;
            color: var(--ws-muted);
            margin: 0;
            line-height: 1.35;
            word-break: break-word;
        }

        .ws-profile-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .ws-profile-left {
            display: flex;
            align-items: center;
            gap: 14px;
            flex: 1 1 auto;
            min-width: 0;
        }

        .ws-profile-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 0 0 auto;
        }

        @media (max-width: 767.98px) {
            .ws-profile-flex {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }

            .ws-profile-actions {
                width: 100%;
            }

            .ws-profile-actions .ws-doc-btn {
                flex: 1 1 0;
                text-align: center;
            }
        }

        .ws-doc-btn {
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            padding: 6px 12px;
            white-space: nowrap;
        }

        /* 2. ATTENDANCE CONSOLE */
        .ws-console-card {
            background: var(--ws-surface);
            border: 1px solid var(--ws-border);
            border-radius: 14px;
            padding: 16px 20px;
            box-shadow: var(--ws-shadow);
            margin-bottom: 14px;
        }

        .ws-console-layout {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .ws-console-info {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 0;
        }

        .ws-console-title-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .ws-console-icon {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: #EFF6FF;
            color: #1D4ED8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }

        .ws-clock-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            color: var(--ws-navy);
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .ws-shift-pills {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }

        .ws-shift-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 7px;
            font-size: 11.5px;
            font-weight: 600;
            background: #F8FAFC;
            border: 1px solid var(--ws-border);
            color: #334155;
            white-space: nowrap;
        }

        .ws-shift-chip.early-off {
            background: #FEF3C7;
            border-color: #F59E0B;
            color: #92400E;
            font-weight: 700;
        }

        .ws-console-actions {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
            flex-shrink: 0;
        }

        .ws-time-input-box {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-radius: 9px;
            padding: 4px 10px;
        }

        .ws-btn-group {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }

        .ws-action-btn {
            height: 40px;
            min-width: 175px;
            padding: 0 18px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            white-space: nowrap;
            transition: all 0.18s ease;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
        }

        .ws-action-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 14px rgba(15, 23, 42, 0.14);
        }

        .ws-btn-in {
            background: linear-gradient(135deg, #1D4ED8 0%, #2563EB 100%);
            color: #FFFFFF;
        }

        .ws-btn-od {
            background: linear-gradient(135deg, #D97706 0%, #EA580C 100%);
            color: #FFFFFF;
        }

        .ws-btn-out {
            background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
            color: #FFFFFF;
        }

        /* 3. TODAY'S ATTENDANCE SUMMARY CARD */
        .ws-today-card {
            background: var(--ws-surface);
            border: 1px solid var(--ws-border);
            border-radius: 14px;
            padding: 14px 20px;
            box-shadow: var(--ws-shadow);
            margin-bottom: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .ws-today-card:hover {
            border-color: #CBD5E1;
            box-shadow: var(--ws-shadow-hover);
        }

        .ws-today-layout {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .ws-today-badge {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 800;
            flex-shrink: 0;
        }

        .ws-today-chips {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .ws-punch-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 5px 11px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .ws-cal-trigger {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 11px;
            border-radius: 8px;
            font-size: 11.5px;
            font-weight: 600;
            background: #EFF6FF;
            color: #1D4ED8;
            border: 1px solid #DBEAFE;
            white-space: nowrap;
        }

        /* 4. 7-CARD UNIFORM MONTHLY STATS STRIP */
        .ws-stats-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            margin-bottom: 12px;
        }

        .ws-kpi-card {
            background: var(--ws-surface);
            border: 1px solid var(--ws-border);
            border-top-width: 3px;
            border-radius: 12px;
            padding: 12px 12px;
            box-shadow: var(--ws-shadow);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            min-width: 0;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .ws-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--ws-shadow-hover);
        }

        .ws-kpi-label {
            font-size: 11px;
            font-weight: 600;
            color: var(--ws-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 3px;
        }

        .ws-kpi-val {
            font-size: 17px;
            font-weight: 800;
            line-height: 1.15;
            margin: 0;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .ws-kpi-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }

        /* Calendar Styling */
        .calendar-wrapper {
            background: #fff;
            border-radius: 12px;
            padding: 10px;
        }

        .cal-header {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            text-align: center;
            font-weight: 700;
            font-size: 12px;
            color: #64748b;
            margin-bottom: 10px;
        }

        .cal-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 8px;
        }

        .cal-day {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px;
            min-height: 100px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #f8fafc;
            transition: 0.2s;
        }

        .cal-day.empty {
            background: transparent;
            border: none;
        }

        .cal-date {
            font-weight: 700;
            font-size: 13px;
            color: #334155;
            margin-bottom: 4px;
        }

        .status-box {
            font-size: 11px;
            padding: 4px 6px;
            border-radius: 6px;
            text-align: center;
            font-weight: 700;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
        }

        .day-present {
            border-color: #bbf7d0;
            background: #f0fdf4;
        }

        .day-present .status-box {
            background: #dcfce7;
            color: #166534;
        }

        .day-absent {
            border-color: #fecaca;
            background: #fef2f2;
        }

        .day-absent .status-box {
            background: #fee2e2;
            color: #991b1b;
        }

        .day-halfday {
            border-color: #fca5a5;
            background: #fff1f2;
        }

        .day-halfday .status-box {
            background: #fecaca;
            color: #b91c1c;
        }

        .day-ed {
            border-color: #94a3b8;
            background: #f1f5f9;
        }

        .day-ed .status-box {
            background: #475569;
            color: #ffffff;
        }

        .day-late {
            border-color: #fbd38d;
            background: #fffaf0;
        }

        .day-late .status-box {
            background: #feebc8;
            color: #dd6b20;
        }

        .day-cl {
            border-color: #bfdbfe;
            background: #f0f9ff;
        }

        .day-cl .status-box {
            background: #dbeafe;
            color: #0369a1;
        }

        .day-holiday {
            border-color: #fde047;
            background: #fefce8;
        }

        .day-holiday .status-box {
            background: #fef08a;
            color: #854d0e;
        }

        .day-off {
            border-color: #e2e8f0;
            background: #f1f5f9;
            opacity: 0.75;
        }

        .day-off .status-box {
            background: #e2e8f0;
            color: #475569;
        }

        .day-future {
            opacity: 0.55;
        }

        .bg-NA {
            background: #f8f9fa !important;
            color: #adb5bd !important;
            border: 1px dashed #adb5bd !important;
        }

        .day-sl {
            border-color: #c7d2fe;
            background: #eef2ff;
        }

        .day-sl .status-box {
            background: #e0e7ff;
            color: #312e81;
        }

        /* Pulse animation for active biometric scanner */
        @keyframes bioPulse {
            0% {
                box-shadow: 0 0 0 0 rgba(29, 78, 216, 0.35);
            }

            70% {
                box-shadow: 0 0 0 14px rgba(29, 78, 216, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(29, 78, 216, 0);
            }
        }

        .bio-pulse-ring {
            animation: bioPulse 1.6s infinite;
        }

        /* TABLET BREAKPOINT */
        @media (max-width: 1199.98px) {
            .ws-stats-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        /* MOBILE OPTIMIZATION */
        @media (max-width: 767.98px) {
            .ws-wrapper {
                padding: 0 0 12px 0;
            }

            .ws-profile-card,
            .ws-console-card,
            .ws-today-card {
                padding: 11px 12px;
                border-radius: 12px;
                margin-bottom: 10px;
            }

            .ws-avatar {
                width: 44px;
                height: 44px;
                font-size: 17px;
            }

            .ws-emp-name {
                font-size: 15px;
            }

            .ws-id-badge {
                font-size: 10px;
                padding: 2px 7px;
            }

            .ws-role-line {
                font-size: 11.5px;
            }

            .ws-console-layout {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }

            .ws-console-title-row {
                justify-content: space-between;
            }

            .ws-clock-pill {
                font-size: 10.5px;
                padding: 2px 8px;
            }

            .ws-shift-pills {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 6px;
                width: 100%;
            }

            .ws-shift-pills.single-pill {
                grid-template-columns: 1fr;
            }

            .ws-shift-chip {
                justify-content: center;
                font-size: 10.5px;
                padding: 4px 6px;
                width: 100%;
            }

            .ws-console-actions {
                align-items: stretch;
                width: 100%;
            }

            .ws-time-input-box {
                justify-content: space-between;
                width: 100%;
            }

            .ws-btn-group {
                display: grid;
                grid-template-columns: 1fr;
                gap: 8px;
                width: 100%;
            }

            .ws-btn-group.has-2-btns {
                grid-template-columns: 1fr 1fr;
            }

            .ws-btn-group.has-3-btns {
                grid-template-columns: 1fr 1fr;
            }

            .ws-btn-group.has-3-btns .ws-action-btn:not(.d-none):last-of-type {
                grid-column: 1 / -1;
            }

            .ws-action-btn {
                min-width: 0;
                width: 100%;
                height: 38px;
                font-size: 12.5px;
                padding: 0 10px;
            }

            .ws-today-layout {
                flex-direction: column;
                align-items: stretch;
                gap: 9px;
            }

            .ws-today-badge {
                width: 38px;
                height: 38px;
                font-size: 14px;
                border-radius: 10px;
            }

            .ws-today-chips {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 7px;
                width: 100%;
            }

            .ws-punch-chip {
                width: 100%;
                font-size: 11px;
                padding: 5px 8px;
            }

            .ws-cal-trigger {
                font-size: 10.5px;
                padding: 3px 8px;
            }

            .ws-stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
            }

            .ws-stats-grid .ws-kpi-card:last-child {
                grid-column: 1 / -1;
            }

            .ws-kpi-card {
                padding: 10px 11px;
                border-radius: 10px;
            }

            .ws-kpi-val {
                font-size: 16px;
            }

            .ws-kpi-icon {
                width: 30px;
                height: 30px;
                font-size: 13px;
            }

            .cal-day {
                padding: 4px;
                min-height: 76px;
            }

            .cal-date {
                font-size: 11px;
                text-align: center;
            }

            .status-box {
                font-size: 11px !important;
                padding: 2px;
            }
        }
    </style>

    <div class="container-fluid ws-wrapper">
        <!-- 1. EXECUTIVE WORKSPACE HEADER -->
        <div class="ws-profile-card">
            <div class="ws-profile-flex">
                <div class="ws-profile-left">
                    <div class="ws-avatar shadow-sm" id="profileWrapper" onclick="openProfileModal()" title="View Profile">
                        <div id="profileInitial"><i class="fas fa-user"></i></div>
                    </div>
                    <div style="flex: 1 1 auto; min-width: 0;">
                        <div class="ws-name-row">
                            <h5 class="ws-emp-name" id="empNameDisplay">Workspace User</h5>
                            <span class="ws-id-badge">
                                <i class="fas fa-id-badge"></i>
                                <span id="empIdDisplay">--</span>
                            </span>
                        </div>
                        <p class="ws-role-line" id="empRoleDisplay" style="word-break: normal; overflow-wrap: break-word;">
                            Staff Member</p>
                    </div>
                </div>

                <!-- Document Buttons -->
                <div class="ws-profile-actions" id="employeeDocButtons" style="display: none;">
                    <button class="btn btn-outline-primary ws-doc-btn" id="btnAppointmentLetter" style="display: none;"
                        onclick="openDocPreview('appointment')">
                        <i class="fas fa-file-pdf me-1"></i> Appointment
                    </button>
                    <button class="btn btn-outline-dark ws-doc-btn" id="btnInvitationLetter" style="display: none;"
                        onclick="openDocPreview('invitation')">
                        <i class="fas fa-file-pdf me-1"></i> Invitation
                    </button>
                </div>
            </div>
        </div>

        <!-- 2. COMPACT ATTENDANCE CONSOLE -->
        <div class="ws-console-card" id="attendancePanel" style="display: none;">
            <div class="ws-console-layout">
                <!-- Left: Title, Live IST Clock & Separate Non-Wrapping Shift Pills -->
                <div class="ws-console-info">
                    <div class="ws-console-title-row">
                        <div class="d-flex align-items-center gap-2">
                            <span class="ws-console-icon">
                                <i class="fas fa-fingerprint"></i>
                            </span>
                            <div>
                                <h6 class="fw-bold mb-0" style="color: var(--ws-navy); font-size: 14px;">Attendance Console
                                </h6>
                                <span class="text-muted d-none d-sm-inline" style="font-size: 11px;">Strict IST Shift
                                    Window</span>
                            </div>
                        </div>
                        <span class="ws-clock-pill" id="liveIstClockPill">
                            <i class="far fa-clock text-primary"></i>
                            <span id="liveIstClockText">--:--:-- IST</span>
                        </span>
                    </div>

                    <div class="ws-shift-pills" id="activeWindowDisplay">
                        <span class="ws-shift-chip"><i class="fas fa-circle-notch fa-spin text-primary"></i> Loading
                            Shift...</span>
                    </div>

                    <!-- Mobile Biometric Status / Quick Register Bar -->
                    <div id="mobileBioBar" class="d-none mt-1">
                        <button type="button" id="btnConsoleSetupBiometric"
                            class="btn btn-sm btn-outline-primary fw-bold w-100 d-flex align-items-center justify-content-center gap-2"
                            style="border-radius: 8px; font-size: 12px;">
                            <i class="fas fa-fingerprint"></i>
                            <span id="consoleBioBtnText">Setup Mobile Fingerprint</span>
                        </button>
                    </div>
                </div>

                <!-- Right: Time Input (Only when Punch-In open) + Balanced Action Buttons -->
                <div class="ws-console-actions">
                    <div class="ws-time-input-box d-none" id="punchInTimeWrapper">
                        <span class="small fw-semibold text-dark text-nowrap">
                            <i class="fas fa-clock text-primary me-1"></i>In Time:
                        </span>
                        <input type="time" id="claimedTime" class="form-control form-control-sm fw-bold border-primary"
                            style="width: 125px;">
                    </div>

                    <div class="ws-btn-group" id="attendanceButtonGrid">
                        <button type="button" class="ws-action-btn ws-btn-in d-none" id="btnInitiatePunch">
                            <i class="fas fa-sign-in-alt"></i>
                            <span>Punch In</span>
                        </button>

                        <button type="button" class="ws-action-btn ws-btn-od" id="btnOpenOnDutyModal"
                            title="Outside Office / Other Branch">
                            <i class="fas fa-briefcase"></i>
                            <span>Mark On Duty (OD)</span>
                        </button>

                        <button type="button" class="ws-action-btn ws-btn-out d-none" id="btnPunchOut">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Punch Out</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Alert Banner (Missed Punch Out / Completed) -->
            <div id="consoleStatusBanner" class="d-none mt-2 pt-2 border-top"></div>
        </div>

        <!-- 3. TODAY'S ATTENDANCE STRIP -->
        <div class="ws-today-card" data-bs-toggle="modal" data-bs-target="#calendarModal">
            <div class="ws-today-layout">
                <div class="d-flex align-items-center justify-content-between gap-2 w-100">
                    <div class="d-flex align-items-center gap-2 gap-sm-3">
                        <div id="todayStatusIcon" class="ws-today-badge bg-secondary bg-opacity-10 text-secondary">
                            -
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="fw-bold mb-0" style="color: var(--ws-navy); font-size: 14px;">Today's Attendance
                                </h6>
                            </div>
                            <div class="text-muted" style="font-size: 12px;">
                                {{ now()->format('d M, Y') }}
                                <span id="todayStatusText" class="ms-1 fw-bold text-secondary">Checking...</span>
                            </div>
                        </div>
                    </div>

                    <span class="ws-cal-trigger d-md-none">
                        <i class="far fa-calendar-alt"></i> Calendar
                    </span>
                </div>

                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <span class="ws-cal-trigger d-none d-md-inline-flex">
                        <i class="far fa-calendar-alt"></i> Full Calendar
                    </span>

                    <div class="ws-today-chips" id="todayTimeBox" style="display: none !important;">
                        <span
                            class="ws-punch-chip bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                            <i class="fas fa-sign-in-alt"></i> In: <strong id="todayInTime">--:--</strong>
                        </span>
                        <span
                            class="ws-punch-chip bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                            <i class="fas fa-sign-out-alt"></i> Out: <strong id="todayOutTime">--:--</strong>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. MONTHLY STATS KPI STRIP -->
        <div class="ws-stats-grid">
            <div class="ws-kpi-card" style="border-top-color: #16A34A;">
                <div style="min-width: 0;">
                    <div class="ws-kpi-label">Present</div>
                    <h4 class="ws-kpi-val text-success" id="statPresent">0</h4>
                </div>
                <div class="ws-kpi-icon bg-success bg-opacity-10 text-success">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>

            <div class="ws-kpi-card" style="border-top-color: #DC2626;">
                <div style="min-width: 0;">
                    <div class="ws-kpi-label">Absent</div>
                    <h4 class="ws-kpi-val text-danger" id="statAbsent">0</h4>
                </div>
                <div class="ws-kpi-icon bg-danger bg-opacity-10 text-danger">
                    <i class="fas fa-times-circle"></i>
                </div>
            </div>

            <div class="ws-kpi-card" style="border-top-color: #EAB308;">
                <div style="min-width: 0;">
                    <div class="ws-kpi-label">Half Days</div>
                    <h4 class="ws-kpi-val text-warning" id="statHalfDay">0</h4>
                </div>
                <div class="ws-kpi-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-adjust"></i>
                </div>
            </div>

            <div class="ws-kpi-card" style="border-top-color: #2563EB;">
                <div style="min-width: 0;">
                    <div class="ws-kpi-label">Extra Hrs</div>
                    <h4 class="ws-kpi-val text-primary" id="statExtraHrs">0h 0m</h4>
                </div>
                <div class="ws-kpi-icon bg-primary bg-opacity-10 text-primary">
                    <i class="fas fa-stopwatch"></i>
                </div>
            </div>

            <div class="ws-kpi-card" style="border-top-color: #EA580C;">
                <div style="min-width: 0;">
                    <div class="ws-kpi-label">Late Marks</div>
                    <h4 class="ws-kpi-val" style="color: #EA580C;" id="statLate">0</h4>
                </div>
                <div class="ws-kpi-icon" style="background: #FFF7ED; color: #EA580C;">
                    <i class="fas fa-clock"></i>
                </div>
            </div>

            <div class="ws-kpi-card" style="border-top-color: #0284C7;">
                <div style="min-width: 0;">
                    <div class="ws-kpi-label">Total Leave</div>
                    <h4 class="ws-kpi-val text-info" id="statLeaves">0</h4>
                </div>
                <div class="ws-kpi-icon bg-info bg-opacity-10 text-info">
                    <i class="fas fa-plane-departure"></i>
                </div>
            </div>

            <div class="ws-kpi-card" style="border-top-color: #B91C1C;">
                <div style="min-width: 0;">
                    <div class="ws-kpi-label">Fine (Month)</div>
                    <h4 class="ws-kpi-val text-danger">₹ <span id="statFine">0.00</span></h4>
                </div>
                <div class="ws-kpi-icon bg-danger bg-opacity-10 text-danger">
                    <i class="fas fa-rupee-sign"></i>
                </div>
            </div>
        </div>

        <!-- CALENDAR MODAL -->
        <div class="modal fade" id="calendarModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
                    <div class="modal-header bg-light" style="border-radius: 14px 14px 0 0;">
                        <h5 class="modal-title fw-bold" style="color: var(--ws-navy);">
                            <i class="fas fa-calendar-alt text-primary me-2"></i> Monthly Attendance Record
                        </h5>
                        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-3 bg-light">
                        <div class="calendar-wrapper border-0 shadow-none m-0 p-0" style="background: transparent;">
                            <div
                                class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                                <div class="small text-muted fw-bold">
                                    <i class="fas fa-info-circle me-1 text-primary"></i> Check your exact P / A / HD / L /
                                    LT status
                                </div>
                                <input type="month" id="monthSelector"
                                    class="form-control form-control-sm border-primary fw-bold" style="width: auto;">
                            </div>
                            <div class="cal-header">
                                <div class="text-danger">SUN</div>
                                <div>MON</div>
                                <div>TUE</div>
                                <div>WED</div>
                                <div>THU</div>
                                <div>FRI</div>
                                <div>SAT</div>
                            </div>
                            <div class="cal-grid" id="calendarGrid">
                                <div class="text-center py-5 text-muted" style="grid-column: span 7;">
                                    <i class="fas fa-spinner fa-spin me-2"></i> Loading Backend Data...
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PROOF DISCREPANCY MODAL -->
        <div class="modal fade" id="proofModal" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
                    <div class="modal-header bg-danger text-white" style="border-radius: 14px 14px 0 0;">
                        <h6 class="modal-title fw-bold">
                            <i class="fas fa-exclamation-triangle me-2"></i> Discrepancy Detected
                        </h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-3 bg-light">
                        <form id="proofForm">
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-secondary">Reason *</label>
                                <textarea id="punchReason" class="form-control form-control-sm border-secondary" rows="2"
                                    placeholder="Enter reason for time difference..." required></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-secondary">Upload Proof Image(s) *</label>
                                <input type="file" id="proofImages"
                                    class="form-control form-control-sm border-secondary" multiple accept="image/*"
                                    required>
                            </div>
                            <div id="imagePreviewContainer" class="d-flex flex-wrap gap-2 mb-3"></div>
                            <button type="submit" class="btn btn-danger btn-sm w-100 fw-bold py-2 shadow-sm"
                                id="btnSubmitProof">
                                <i class="fas fa-upload me-1"></i> Submit with Proof
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- ON DUTY (OD) MODAL -->
        <div class="modal fade" id="onDutyModal" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
                    <div class="modal-header bg-warning text-dark" style="border-radius: 14px 14px 0 0;">
                        <h6 class="modal-title fw-bold"><i class="fas fa-briefcase me-2"></i> Mark On Duty (OD)</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-3 bg-light">
                        <form id="onDutyForm">
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-secondary">Duty Description / Location Details
                                    *</label>
                                <textarea id="odReason" class="form-control form-control-sm border-warning" rows="3"
                                    placeholder="e.g. Visiting Jhanjharpur Branch / Bank / Site Visit..." required></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-secondary">Attach Proof Photo(s) *</label>
                                <input type="file" id="odProofImages"
                                    class="form-control form-control-sm border-warning" multiple accept="image/*"
                                    required>
                                <small class="text-muted">Live photo / branch selfie / document proof upload
                                    karein.</small>
                            </div>
                            <button type="submit" class="btn btn-warning text-dark btn-sm w-100 fw-bold py-2 shadow-sm"
                                id="btnSubmitOD">
                                <i class="fas fa-paper-plane me-1"></i> Submit On Duty Request
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- PROFILE MODAL -->
    <div class="modal fade" id="profilePhotoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
                <div class="modal-header bg-light">
                    <h6 class="modal-title fw-bold text-primary"><i class="fas fa-user-circle me-2"></i> User Profile</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4 bg-white">
                    <img id="zoomedProfilePhoto" src="" alt="Profile"
                        class="img-fluid rounded-circle shadow mb-3 d-none"
                        style="width: 110px; height: 110px; object-fit: cover; border: 3px solid var(--ws-gold);">
                    <div id="zoomedProfileInitial"
                        class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center mx-auto mb-3 fw-bold shadow d-none"
                        style="width: 110px; height: 110px; font-size: 42px; border: 3px solid var(--ws-gold);">
                    </div>
                    <h5 class="fw-bold text-dark text-capitalize mb-1" id="modalEmpName"></h5>
                    <p class="text-muted small mb-3" id="modalEmpRole"></p>

                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-secondary btn-sm fw-bold px-3"
                            data-bs-dismiss="modal">Close</button>
                        <a href="/employee/my-profile" class="btn btn-primary btn-sm fw-bold px-3">
                            <i class="fas fa-user-edit me-1"></i> My Profile
                        </a>
                    </div>

                    <div id="profileBioWrapper" class="mt-2 d-none">
                        <button type="button" id="btnEnableBiometric"
                            class="btn btn-outline-success btn-sm fw-bold w-100">
                            <i class="fas fa-fingerprint me-1"></i> <span id="profileBioBtnText">Enable Mobile
                                Fingerprint</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DOCUMENT PREVIEW MODAL -->
    <div class="modal fade" id="docPreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
                <div class="modal-header bg-dark text-white" style="border-radius: 14px 14px 0 0;">
                    <h6 class="modal-title fw-bold" id="docPreviewTitle"><i class="fas fa-file-alt me-2"></i> Document
                        Preview</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0 bg-light">
                    <iframe id="docPreviewIframe" src=""
                        style="width: 100%; height: 75vh; border: none;"></iframe>
                </div>
            </div>
        </div>
    </div>

    <!-- MOBILE BIOMETRIC AUTO-PUNCH & REGISTRATION MODAL -->
    <div class="modal fade" id="biometricPunchModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm mx-auto" style="max-width: 340px;">
            <div class="modal-content border-0 shadow-lg text-center" style="border-radius: 18px;">
                <div class="modal-header border-0 justify-content-end pb-0">
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 pt-1 pb-4">
                    <div id="bioIconCircle"
                        class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle shadow-sm bio-pulse-ring"
                        style="width: 74px; height: 74px; background: #EFF6FF; color: #1D4ED8; font-size: 34px; cursor: pointer; border: 2px solid #BFDBFE;">
                        <i class="fas fa-fingerprint"></i>
                    </div>
                    <h5 class="fw-bold mb-1" style="color: #142B4D;" id="bioModalTitle">Punch-In Active</h5>
                    <p class="text-muted small mb-3" id="bioModalSubtitle">
                        Fingerprint sensor par finger lagayein, Punch-In apne aap mark ho jayega.
                    </p>
                    <button type="button" id="btnTriggerBiometricPunch"
                        class="btn btn-outline-primary btn-sm w-100 fw-bold py-2 mb-2" style="border-radius: 10px;">
                        <i class="fas fa-fingerprint me-1"></i> Retry Fingerprint Scan
                    </button>
                    <button type="button" class="btn btn-link btn-sm text-muted text-decoration-none"
                        data-bs-dismiss="modal">
                        Manual Punch Karein
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(document).ready(function() {
            let empToken = localStorage.getItem('emp_token');
            let currentPanelId = localStorage.getItem('emp_panel_id');
            if (!empToken) {
                window.location.href = '/employee/login';
                return;
            }

            let today = new Date();
            $('#monthSelector').val(`${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}`);

            // Helper: Convert ANY time string ("9:30", "09:30:00", "2026-12-15 09:30:00", "04:00 PM") -> integer minutes
            function parseTimeToMinutes(timeStr) {
                if (!timeStr) return null;
                let clean = String(timeStr).trim();
                if (/^\d{4}-\d{2}-\d{2}\s+/.test(clean)) {
                    clean = clean.replace(/^\d{4}-\d{2}-\d{2}\s+/, '');
                }
                let isPM = /pm/i.test(clean);
                let isAM = /am/i.test(clean);
                clean = clean.replace(/am|pm/gi, '').trim();
                let parts = clean.split(':');
                if (parts.length < 2) return null;
                let h = parseInt(parts[0], 10);
                let m = parseInt(parts[1], 10);
                if (isNaN(h) || isNaN(m)) return null;
                if (isPM && h < 12) h += 12;
                if (isAM && h === 12) h = 0;
                if (h === 24) h = 0;
                return (h * 60) + m;
            }

            // Helper: Format HH:MM(:SS) -> 12-hr AM/PM
            function formatTo12Hr(timeStr) {
                if (!timeStr) return '--:--';
                let clean = String(timeStr).trim();
                if (/^\d{4}-\d{2}-\d{2}\s+/.test(clean)) {
                    clean = clean.replace(/^\d{4}-\d{2}-\d{2}\s+/, '');
                }
                let parts = clean.split(':');
                let h = parseInt(parts[0], 10);
                let m = String(parts[1] || '00').padStart(2, '0');
                let ampm = h >= 12 ? 'PM' : 'AM';
                h = h % 12;
                h = h ? h : 12;
                return `${String(h).padStart(2, '0')}:${m} ${ampm}`;
            }

            // Helper: Get Current IST HH:MM string & minutes reliably
            let serverOffsetMs = 0;
            let lastCheckedIstMinute = null;

            function getNowIST() {
                let adjusted = new Date(Date.now() + serverOffsetMs);
                let istStr = adjusted.toLocaleTimeString('en-GB', {
                    timeZone: 'Asia/Kolkata',
                    hour12: false,
                    hour: '2-digit',
                    minute: '2-digit'
                });
                let parts = istStr.split(':');
                let h = parseInt(parts[0], 10);
                let m = parseInt(parts[1], 10);
                if (h === 24) h = 0;
                let normalizedHhmm = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;

                let istDisplay = adjusted.toLocaleTimeString('en-IN', {
                    timeZone: 'Asia/Kolkata',
                    hour12: true,
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                }).toUpperCase();

                return {
                    hhmm: normalizedHhmm,
                    minutes: (h * 60) + m,
                    display: istDisplay
                };
            }

            // Live IST Clock Ticker + Exact Minute Transition Button Auto-Hide
            setInterval(function() {
                let ist = getNowIST();
                $('#liveIstClockText').text(ist.display + ' IST');

                if (lastCheckedIstMinute !== null && ist.minutes !== lastCheckedIstMinute) {
                    if (typeof checkTimeWindowAndToggleUI === 'function') {
                        checkTimeWindowAndToggleUI();
                    }
                }
                lastCheckedIstMinute = ist.minutes;
            }, 1000);

            let isOfficeDevice = false;

            // Helper: Populate Profile Header
            function populateUserProfile(raw) {
                let d = (raw && raw.data) ? raw.data : (raw || {});
                isOfficeDevice = Boolean(d.is_office_device === true);
                let empName = d.name || d.full_name || d.employee_name || d.username || localStorage.getItem(
                    'emp_name') || 'Team Member';
                let empCode = d.member_id || d.emp_code || d.employee_code || d.user_id || d.id || 'N/A';

                let desig = d.designation_name || (typeof d.designation === 'object' && d.designation ? d
                    .designation.name : d.designation) || d.role_name || d.role || 'Staff Member';
                let dept = d.department_name || (typeof d.department === 'object' && d.department ? d.department
                    .name : d.department) || d.branch_name || 'General Dept';
                let roleString = `${desig}  •  ${dept}`;

                $('#empNameDisplay').text(empName);
                $('#empIdDisplay').text(empCode);
                $('#empRoleDisplay').text(roleString);

                $('#modalEmpName').text(empName);
                $('#modalEmpRole').text(roleString);

                let photoUrl = d.passport_photo || d.profile_photo || d.photo || d.avatar;
                if (photoUrl) {
                    let cleanUrl = photoUrl.startsWith('http') || photoUrl.startsWith('/') ? photoUrl : '/' +
                        photoUrl;
                    $('#profileInitial').html(
                        `<img src="${cleanUrl}" style="width: 100%; height: 100%; object-fit: cover;">`);
                    $('#zoomedProfilePhoto').attr('src', cleanUrl).removeClass('d-none');
                    $('#zoomedProfileInitial').addClass('d-none');
                } else if (empName) {
                    let initial = empName.charAt(0).toUpperCase();
                    $('#profileInitial').html('<b>' + initial + '</b>');
                    $('#zoomedProfileInitial').html(initial).removeClass('d-none');
                    $('#zoomedProfilePhoto').addClass('d-none');
                }

                let hasDocs = false;
                if (d.appointment_letter) {
                    $('#btnAppointmentLetter').show().data('file-path', '/' + d.appointment_letter.replace(/^\/+/,
                        ''));
                    hasDocs = true;
                }
                if (d.invitation_letter) {
                    $('#btnInvitationLetter').show().data('file-path', '/' + d.invitation_letter.replace(/^\/+/,
                        ''));
                    hasDocs = true;
                }
                if (hasDocs) {
                    $('#employeeDocButtons').css('display', 'flex');
                }
            }

            // Fetch Profile Details
            $.ajax({
                url: '/api/v1/employee/auth/me',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + empToken
                },
                success: function(res) {
                    populateUserProfile(res);
                },
                error: function() {
                    populateUserProfile({});
                }
            });

            window.openProfileModal = function() {
                $('#profilePhotoModal').modal('show');
            };

            let globalTimeWindow = null;
            let globalEarlyOffActive = false;
            let globalWindowState = null;

            function fetchDashboardData(month, year) {
                $('#calendarGrid').html(
                    '<div class="text-center py-5 text-muted" style="grid-column: span 7;"><i class="fas fa-spinner fa-spin me-2"></i> Fetching Live Records...</div>'
                );
                $.ajax({
                    url: `/api/v1/employee/dashboard-data?month=${month}&year=${year}`,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + empToken
                    },
                    success: function(res) {
                        if (res && res.stats) {
                            updateStats(res.stats);
                            renderCalendar(res.month, res.year, res.daily_data);

                            globalEarlyOffActive = Boolean(res.is_early_off);
                            globalTimeWindow = res.time_window || null;
                            globalWindowState = res.window_state || null;

                            if (globalWindowState && globalWindowState.server_ist_ms) {
                                serverOffsetMs = globalWindowState.server_ist_ms - Date.now();
                            }

                            checkTimeWindowAndToggleUI();
                        }
                    }
                });
            }

            function updateStats(stats) {
                if (!stats) return;
                $('#statPresent').text(stats.present || 0);
                $('#statAbsent').text(stats.absent || 0);
                $('#statHalfDay').text(stats.half_day || 0);
                $('#statLate').text(stats.late || 0);
                $('#statLeaves').text(stats.total_leave || 0);
                $('#statExtraHrs').text(stats.extra_hours_str || '0h 0m');
                $('#statFine').text(stats.fine_amount ? parseFloat(stats.fine_amount).toFixed(2) : "0.00");
            }

            window.openDocPreview = function(docType) {
                let filePath = docType === 'appointment' ?
                    $('#btnAppointmentLetter').data('file-path') :
                    $('#btnInvitationLetter').data('file-path');
                let title = docType === 'appointment' ? 'Appointment Letter' : 'Invitation Letter';

                if (filePath) {
                    $('#docPreviewTitle').html(`<i class="fas fa-file-pdf me-2"></i> ${title}`);
                    $('#docPreviewIframe').attr('src', filePath);
                    $('#docPreviewModal').modal('show');
                }
            };

            $('#docPreviewModal').on('hidden.bs.modal', function() {
                $('#docPreviewIframe').attr('src', '');
            });

            window.showDayDetails = function(dateStr, inTime, outTime, status, remark, workedTime, extraTime) {
                let displayDate = new Date(dateStr).toLocaleString('en-IN', {
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric'
                });

                let statusBadgeColor = 'bg-secondary';
                if (status === 'present') statusBadgeColor = 'bg-success';
                else if (status === 'absent') statusBadgeColor = 'bg-danger';
                else if (status === 'half_day') statusBadgeColor = 'bg-warning text-dark';
                else if (status === 'lt') statusBadgeColor = 'bg-warning text-dark';
                else if (status === 'leave' || status === 'cl') statusBadgeColor = 'bg-info text-dark';

                let cleanStatus = status === 'lt' ? 'LATE IN (LT)' : status.replace('_', ' ').toUpperCase();

                Swal.fire({
                    title: `<strong class="text-primary">${displayDate}</strong>`,
                    html: `
                        <div class="text-start mt-3" style="font-size: 14px;">
                            <div class="d-flex justify-content-between border-bottom pb-2 mb-2">
                                <span class="fw-bold text-muted">System Status:</span>
                                <span class="badge ${statusBadgeColor} border">${cleanStatus}</span>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6"><div class="p-2 border rounded bg-success bg-opacity-10 text-success text-center"><i class="fas fa-sign-in-alt"></i><br>In: <strong>${inTime}</strong></div></div>
                                <div class="col-6"><div class="p-2 border rounded bg-danger bg-opacity-10 text-danger text-center"><i class="fas fa-sign-out-alt"></i><br>Out: <strong>${outTime}</strong></div></div>
                                <div class="col-6"><div class="p-2 border rounded bg-primary bg-opacity-10 text-primary text-center"><i class="fas fa-briefcase"></i><br>Total: <strong>${workedTime}</strong></div></div>
                                <div class="col-6"><div class="p-2 border rounded bg-info bg-opacity-10 text-info text-center"><i class="fas fa-stopwatch"></i><br>Extra: <strong>${extraTime}</strong></div></div>
                            </div>
                            <div class="p-3 bg-light border rounded">
                                <p class="mb-1 text-muted small fw-bold"><i class="fas fa-info-circle text-primary"></i> Reason / System Note:</p>
                                <div class="fw-bold text-dark">${remark}</div>
                            </div>
                        </div>
                    `,
                    icon: 'info',
                    confirmButtonText: 'Close Details',
                    confirmButtonColor: '#142B4D',
                    width: '400px'
                });
            };

            function renderCalendar(month, year, dailyData) {
                let mIndex = parseInt(month) - 1;
                let yIndex = parseInt(year);
                let firstDay = new Date(yIndex, mIndex, 1).getDay();
                let daysInMonth = new Date(yIndex, mIndex + 1, 0).getDate();
                let calHtml = '';

                for (let i = 0; i < firstDay; i++) {
                    calHtml += `<div class="cal-day empty"></div>`;
                }

                for (let day = 1; day <= daysInMonth; day++) {
                    let dateStr =
                        `${yIndex}-${String(mIndex + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                    let record = dailyData[dateStr] || {
                        status: 'future'
                    };
                    let boxClass = 'day-future';
                    let statusHtml = '';
                    let safeRemark = (record.remark || 'No specific note.').replace(/'/g, "\\'").replace(/"/g,
                        "&quot;");

                    let infoBtn = '';
                    if (record.remark && !['future', 'n_a', 'off', 'holiday'].includes(record.status)) {
                        infoBtn =
                            `<div class="mt-1 text-center"><button class="btn btn-sm btn-outline-primary py-0 px-1 w-100" style="font-size:10px; border-radius:5px;" onclick="showDayDetails('${dateStr}', '${record.login_time || '--:--'}', '${record.logout_time || '--:--'}', '${record.status}', '${safeRemark}', '${record.worked_time || '--:--'}', '${record.extra_time || '0h 0m'}')"><i class="fas fa-eye"></i><span class="d-none d-md-inline"> Details</span></button></div>`;
                    } else if (record.status === 'off' || record.status === 'holiday') {
                        infoBtn =
                            `<div class="mt-1 text-center text-muted" style="font-size:9px; font-weight:bold;">${record.remark}</div>`;
                    }

                    if (record.status === 'n_a') {
                        boxClass = 'day-off';
                        statusHtml =
                            `<div class="status-box bg-NA border"><span class="d-none d-md-inline">- (Before Join)</span><span class="d-inline d-md-none fw-bold">-</span></div>`;
                    } else if (record.status === 'future') {
                        boxClass = 'day-future day-off';
                        statusHtml =
                            `<div class="status-box bg-NA border"><span class="d-none d-md-inline">${record.remark || '-'}</span><span class="d-inline d-md-none fw-bold">-</span></div>`;
                    } else if (record.status === 'off') {
                        boxClass = 'day-off';
                        statusHtml =
                            `<div class="status-box"><span class="d-none d-md-inline"><i class="fas fa-bed"></i> Weekly Off</span><span class="d-inline d-md-none fw-bold">WO</span></div>`;
                    } else if (record.status === 'present') {
                        boxClass = 'day-present';
                        statusHtml =
                            `<div class="status-box"><span class="d-none d-md-inline"><i class="fas fa-check-square"></i> Present</span><span class="d-inline d-md-none fw-bold">P</span></div>`;
                    } else if (record.status === 'extra_day') {
                        boxClass = 'day-ed';
                        statusHtml =
                            `<div class="status-box bg-dark text-white"><span class="d-none d-md-inline"><i class="fas fa-briefcase"></i> Extra Day</span><span class="d-inline d-md-none fw-bold">ED</span></div>`;
                    } else if (record.status === 'sl') {
                        boxClass = 'day-sl';
                        statusHtml =
                            `<div class="status-box"><span class="d-none d-md-inline"><i class="fas fa-user-clock"></i> Short Leave</span><span class="d-inline d-md-none fw-bold">SL</span></div>`;
                    } else if (record.status === 'lt') {
                        boxClass = 'day-late';
                        statusHtml =
                            `<div class="status-box"><span class="d-none d-md-inline"><i class="fas fa-clock"></i> Late In</span><span class="d-inline d-md-none fw-bold">LT</span></div>`;
                    } else if (record.status === 'half_day') {
                        boxClass = 'day-halfday';
                        statusHtml =
                            `<div class="status-box"><span class="d-none d-md-inline"><i class="fas fa-adjust"></i> Half Day</span><span class="d-inline d-md-none fw-bold">HD</span></div>`;
                    } else if (record.status === 'cl' || record.status === 'leave') {
                        boxClass = 'day-cl';
                        statusHtml =
                            `<div class="status-box"><span class="d-none d-md-inline"><i class="fas fa-umbrella-beach"></i> ${record.status === 'cl' ? 'CL Taken' : 'On Leave'}</span><span class="d-inline d-md-none fw-bold">${record.status === 'cl' ? 'CL' : 'L'}</span></div>`;
                    } else if (record.status === 'holiday') {
                        boxClass = 'day-holiday';
                        statusHtml =
                            `<div class="status-box"><span class="d-none d-md-inline"><i class="fas fa-star"></i> Holiday</span><span class="d-inline d-md-none fw-bold">HO</span></div>`;
                    } else if (record.status === 'absent') {
                        boxClass = 'day-absent';
                        statusHtml =
                            `<div class="status-box"><span class="d-none d-md-inline"><i class="fas fa-times-square"></i> Absent</span><span class="d-inline d-md-none fw-bold">A</span></div>`;
                    }

                    let isToday = (dateStr ===
                            `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`
                        ) ?
                        'border: 2px solid var(--ws-navy); box-shadow: 0 0 10px rgba(20,43,77,0.15);' :
                        '';
                    calHtml +=
                        `<div class="cal-day ${boxClass}" style="${isToday}"><div><div class="cal-date">${day}</div>${statusHtml}</div>${infoBtn}</div>`;
                }

                $('#calendarGrid').html(calHtml);

                let todayStr =
                    `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
                let todayRec = dailyData[todayStr];

                if (todayRec) {
                    if (todayRec.status === 'present') {
                        $('#todayStatusIcon').attr('class', 'ws-today-badge bg-success text-white shadow-sm').text(
                            'P');
                        $('#todayStatusText').attr('class', 'ms-1 fw-bold text-success').text('(Present)');
                        $('#todayInTime').text(todayRec.login_time || '--:--');
                        $('#todayOutTime').text(todayRec.logout_time || '--:--');
                        $('#todayTimeBox').attr('style', '');
                    } else if (todayRec.status === 'lt') {
                        $('#todayStatusIcon').attr('class', 'ws-today-badge text-white shadow-sm').css('background',
                            '#EA580C').text('LT');
                        $('#todayStatusText').attr('class', 'ms-1 fw-bold').css('color', '#EA580C').text(
                            '(Late In)');
                        $('#todayInTime').text(todayRec.login_time || '--:--');
                        $('#todayOutTime').text(todayRec.logout_time || '--:--');
                        $('#todayTimeBox').attr('style', '');
                    } else if (todayRec.status === 'half_day') {
                        $('#todayStatusIcon').attr('class', 'ws-today-badge bg-warning text-dark shadow-sm').text(
                            'HD');
                        $('#todayStatusText').attr('class', 'ms-1 fw-bold text-warning').text('(Half Day)');
                        $('#todayInTime').text(todayRec.login_time || '--:--');
                        $('#todayOutTime').text(todayRec.logout_time || '--:--');
                        $('#todayTimeBox').attr('style', '');
                    } else {
                        $('#todayStatusIcon').attr('class',
                            'ws-today-badge bg-secondary bg-opacity-10 text-secondary').text('-');
                        $('#todayStatusText').attr('class', 'ms-1 fw-bold text-secondary').text(
                            '(Not Punched Yet)');
                        $('#todayTimeBox').attr('style', 'display: none !important;');
                    }
                }
            }

            // =====================================================================
            // STRICT TIME WINDOW UI CONTROLLER (NUMERIC MINUTES + SERVER SYNC)
            // =====================================================================
            function checkTimeWindowAndToggleUI() {
                $('#attendancePanel').show();

                let ist = getNowIST();
                let currentMins = ist.minutes;
                lastCheckedIstMinute = currentMins;

                let todayInVal = $('#todayInTime').text().trim();
                let todayOutVal = $('#todayOutTime').text().trim();

                let hasPunchedIn = Boolean(globalWindowState && globalWindowState.has_punched_in) ||
                    (todayInVal !== '--:--' && todayInVal !== '--' && todayInVal !== '' && todayInVal !==
                        '00:00:00');
                let hasPunchedOut = Boolean(globalWindowState && globalWindowState.has_punched_out) ||
                    (todayOutVal !== '--:--' && todayOutVal !== '--' && todayOutVal !== '' && todayOutVal !==
                        '00:00:00');

                let showPunchIn = false;
                let showPunchOut = false;
                let bannerHtml = '';

                if (globalTimeWindow && globalTimeWindow.login_start && globalTimeWindow.login_end) {
                    let loginStartMins = (globalWindowState && globalWindowState.login_start_mins !== null &&
                            globalWindowState.login_start_mins !== undefined) ?
                        Number(globalWindowState.login_start_mins) :
                        parseTimeToMinutes(globalTimeWindow.login_start);
                    let loginEndMins = (globalWindowState && globalWindowState.login_end_mins !== null &&
                            globalWindowState.login_end_mins !== undefined) ?
                        Number(globalWindowState.login_end_mins) :
                        parseTimeToMinutes(globalTimeWindow.login_end);

                    let logoutStartMins = (globalWindowState && globalWindowState.logout_start_mins !== null &&
                            globalWindowState.logout_start_mins !== undefined) ?
                        Number(globalWindowState.logout_start_mins) :
                        parseTimeToMinutes(globalTimeWindow.logout_start);
                    let logoutEndMins = (globalWindowState && globalWindowState.logout_end_mins !== null &&
                            globalWindowState.logout_end_mins !== undefined) ?
                        Number(globalWindowState.logout_end_mins) :
                        (globalTimeWindow.logout_end ? parseTimeToMinutes(globalTimeWindow.logout_end) : 1439);

                    if (globalEarlyOffActive) {
                        $('#activeWindowDisplay')
                            .addClass('single-pill')
                            .html(
                                '<span class="ws-shift-chip early-off"><i class="fas fa-bolt"></i> EARLY DUTY OFF ACTIVE</span>'
                                );
                    } else {
                        $('#activeWindowDisplay')
                            .removeClass('single-pill')
                            .html(`
                                <span class="ws-shift-chip"><i class="fas fa-sign-in-alt text-success"></i> In: <b>${formatTo12Hr(globalTimeWindow.login_start)} - ${formatTo12Hr(globalTimeWindow.login_end)}</b></span>
                                <span class="ws-shift-chip"><i class="fas fa-sign-out-alt text-danger"></i> Out: <b>${formatTo12Hr(globalTimeWindow.logout_start)} - ${formatTo12Hr(globalTimeWindow.logout_end || '23:59')}</b></span>
                            `);
                    }

                    // 1. STRICT PUNCH-IN RULE: Sirf login_start se login_end ke beech hi dikhega
                    let withinLoginWindow = (loginStartMins !== null && loginEndMins !== null &&
                        currentMins >= loginStartMins && currentMins <= loginEndMins);

                    if (!globalEarlyOffActive && !hasPunchedIn && !hasPunchedOut && withinLoginWindow) {
                        showPunchIn = true;
                    } else if (!globalEarlyOffActive && !hasPunchedIn && !hasPunchedOut && loginStartMins !==
                        null && loginEndMins !== null) {
                        if (currentMins < loginStartMins) {
                            bannerHtml = `<div class="text-primary small fw-semibold d-flex align-items-center gap-2">
                                <i class="fas fa-clock"></i>
                                <span>Punch-In window <b>${formatTo12Hr(globalTimeWindow.login_start)}</b> par start hoga.</span>
                            </div>`;
                        } else if (currentMins > loginEndMins) {
                            bannerHtml = `<div class="text-danger small fw-semibold d-flex align-items-center gap-2">
                                <i class="fas fa-lock"></i>
                                <span>Punch-In time window (<b>${formatTo12Hr(globalTimeWindow.login_start)} - ${formatTo12Hr(globalTimeWindow.login_end)}</b>) samapt ho chuka hai. Field duty ke liye <b>Mark On Duty (OD)</b> use karein.</span>
                            </div>`;
                        }
                    }

                    // 2. STRICT PUNCH-OUT RULE
                    if (!hasPunchedOut) {
                        let withinLogout = (logoutStartMins !== null && logoutEndMins !== null &&
                            currentMins >= logoutStartMins && currentMins <= logoutEndMins);

                        if (globalEarlyOffActive || withinLogout) {
                            showPunchOut = true;
                        } else if (hasPunchedIn && logoutEndMins !== null && currentMins > logoutEndMins) {
                            bannerHtml = `<div class="text-danger small fw-semibold d-flex align-items-center gap-2">
                                <i class="fas fa-times-circle"></i>
                                <span>Punch-Out time window (${formatTo12Hr(globalTimeWindow.logout_start)} - ${formatTo12Hr(globalTimeWindow.logout_end)}) samapt ho chuka hai.</span>
                            </div>`;
                        }
                    } else {
                        bannerHtml = `<div class="text-success small fw-semibold d-flex align-items-center gap-2">
                            <i class="fas fa-check-circle"></i>
                            <span>Aaj ki Punch-In aur Punch-Out attendance complete ho chuki hai.</span>
                        </div>`;
                    }
                } else {
                    $('#activeWindowDisplay')
                        .addClass('single-pill')
                        .html(
                            '<span class="ws-shift-chip"><i class="fas fa-info-circle text-muted"></i> No Shift Window Set</span>'
                            );
                    if (globalEarlyOffActive && !hasPunchedOut) {
                        showPunchOut = true;
                    }
                }

                if (showPunchIn) {
                    $('#punchInTimeWrapper').removeClass('d-none');
                    $('#claimedTime').prop('disabled', false);
                    if (!$('#claimedTime').val()) $('#claimedTime').val(ist.hhmm);
                    $('#btnInitiatePunch').removeClass('d-none');
                } else {
                    $('#punchInTimeWrapper').addClass('d-none');
                    $('#claimedTime').prop('disabled', true).val('');
                    $('#btnInitiatePunch').addClass('d-none');
                }

                if (showPunchOut) {
                    $('#btnPunchOut').removeClass('d-none');
                } else {
                    $('#btnPunchOut').addClass('d-none');
                }

                $('#btnOpenOnDutyModal').removeClass('d-none');

                let visibleBtnCount = $('#attendanceButtonGrid .ws-action-btn:not(.d-none)').length;
                $('#attendanceButtonGrid')
                    .removeClass('has-1-btns has-2-btns has-3-btns')
                    .addClass(`has-${visibleBtnCount}-btns`);

                if (bannerHtml) {
                    $('#consoleStatusBanner').html(bannerHtml).removeClass('d-none');
                } else {
                    $('#consoleStatusBanner').empty().addClass('d-none');
                }

                if (typeof checkAndPromptMobileBiometric === 'function') {
                    checkAndPromptMobileBiometric(showPunchIn, showPunchOut);
                }
            }
            setInterval(checkTimeWindowAndToggleUI, 15000);
            // =====================================================================
            // PUNCH OUT HANDLER
            // =====================================================================
            $('#btnPunchOut').click(function(e) {
                e.preventDefault();

                let punchInTimeStr = $('#todayInTime').text().trim();
                let hasPunchIn = punchInTimeStr !== '--:--' && punchInTimeStr !== '';

                if (!hasPunchIn || globalEarlyOffActive) {
                    return proceedWithPunchOutLocation();
                }

                let requiredHours = globalTimeWindow ? globalTimeWindow.min_working_hours : 8.25;
                if (typeof requiredHours === 'string' && requiredHours.includes(':')) {
                    let parts = requiredHours.split(':');
                    requiredHours = parseFloat(parts[0]) + (parseFloat(parts[1]) / 60);
                }

                let now = new Date(Date.now() + serverOffsetMs);
                let punchInDate = new Date(now.getTime());

                let isPM = punchInTimeStr.toLowerCase().includes('pm');
                let isAM = punchInTimeStr.toLowerCase().includes('am');
                let cleanTimeStr = punchInTimeStr.replace(/AM|PM/i, '').trim();
                let timeParts = cleanTimeStr.split(':');

                let hours = parseInt(timeParts[0], 10);
                if (isPM && hours < 12) hours += 12;
                if (isAM && hours === 12) hours = 0;

                punchInDate.setHours(hours, parseInt(timeParts[1] || 0, 10), 0);

                let workedMs = now - punchInDate;
                let requiredMs = requiredHours * 60 * 60 * 1000;

                if (workedMs < requiredMs) {
                    let remainingMs = requiredMs - workedMs;
                    let remHours = Math.floor(remainingMs / (1000 * 60 * 60));
                    let remMins = Math.floor((remainingMs % (1000 * 60 * 60)) / (1000 * 60));
                    let formattedTime = `${remHours}h ${remMins.toString().padStart(2, '0')}m`;

                    Swal.fire({
                        title: 'Working Hours Incomplete!',
                        html: `Aapka aaj ka working hour abhi pura nahi hua hai.<br><br>
                               <span class="badge bg-danger fs-6 mb-3 p-2">Remaining Time: ${formattedTime}</span><br>
                               Agar aap abhi punch out karte hain, toh <b>Late (LT)</b> mark ho jayega.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#198754',
                        cancelButtonColor: '#dc3545',
                        confirmButtonText: '<i class="fas fa-briefcase me-1"></i> Continue Work',
                        cancelButtonText: 'Punch Out Anyway <i class="fas fa-sign-out-alt ms-1"></i>',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.isDismissed && result.dismiss === Swal.DismissReason.cancel) {
                            proceedWithPunchOutLocation();
                        }
                    });
                } else {
                    proceedWithPunchOutLocation();
                }
            });

            function proceedWithPunchOutLocation() {
                // Kewal verified Office Device par location bypass hoga
                if (isOfficeDevice) {
                    Swal.fire({
                        title: 'Punching Out...',
                        text: 'Office Device verified — recording punch out...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    return executePunchOut(null, null);
                }

                Swal.fire({
                    title: 'Punching Out...',
                    text: 'Fetching GPS location...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                let geoOptions = {
                    enableHighAccuracy: true,
                    timeout: 7000,
                    maximumAge: 0
                };

                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        function(pos) {
                            executePunchOut(pos.coords.latitude, pos.coords.longitude);
                        },
                        function() {
                            Swal.fire('Location Error',
                                'Punch Out ke liye Location permission allow karna zaroori hai!', 'error');
                        },
                        geoOptions
                    );
                } else {
                    Swal.fire('Error', 'Aapka browser location support nahi karta.', 'error');
                }
            }

            function executePunchOut(lat, lng) {
                let payload = {
                    panel_id: currentPanelId
                };
                if (lat && lng) {
                    payload.latitude = lat;
                    payload.longitude = lng;
                }

                $.ajax({
                    url: '/api/v1/employee/punch-out',
                    type: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + empToken
                    },
                    data: payload,
                    success: function(res) {
                        Swal.fire('Success', res.message || 'Punched Out Recorded!', 'success');
                        if (typeof window.loadDatabaseNotifications === 'function') {
                            window.loadDatabaseNotifications();
                        }
                        let curMonth = $('#monthSelector').val().split('-');
                        fetchDashboardData(curMonth[1], curMonth[0]);
                    },
                    error: function(xhr) {
                        let msg = xhr.responseJSON ? xhr.responseJSON.message : 'Punch Out Failed';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }

            // =====================================================================
            // PUNCH IN HANDLER
            // =====================================================================
            $('#btnInitiatePunch').click(function() {
                let claimedVal = $('#claimedTime').val();
                if (!claimedVal) return Swal.fire('Warning', 'Please select Punch-In time.', 'warning');

                let now = new Date(Date.now() + serverOffsetMs);
                let claimedDate = new Date(now.getTime());
                let parts = claimedVal.split(':');
                claimedDate.setHours(parts[0], parts[1], 0);

                if (Math.abs((now - claimedDate) / 1000 / 60) > 5) {
                    $('#proofModal').modal('show');
                } else {
                    executePunchAPI(claimedVal);
                }
            });

            $('#proofForm').submit(function(e) {
                e.preventDefault();
                let reason = $('#punchReason').val().trim();
                executePunchAPI($('#claimedTime').val(), reason, Array.from(document.getElementById(
                    'proofImages').files));
                $('#proofModal').modal('hide');
            });

            function executePunchAPI(claimedTimeStr, reason = null, files = []) {
                let formData = new FormData();
                formData.append('panel_id', currentPanelId);
                formData.append('claimed_time', claimedTimeStr);
                if (reason) formData.append('reason', reason);
                files.forEach((file) => formData.append('proof_images[]', file));

                // Kewal verified Office Device par location bypass hoga
                if (isOfficeDevice) {
                    Swal.fire({
                        title: 'Recording Punch In...',
                        text: 'Office Device verified — recording punch in...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    return sendData(formData);
                }

                Swal.fire({
                    title: 'Recording Punch In...',
                    text: 'Fetching GPS location...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                let geoOptions = {
                    enableHighAccuracy: true,
                    timeout: 7000,
                    maximumAge: 0
                };
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        function(pos) {
                            formData.append('latitude', pos.coords.latitude);
                            formData.append('longitude', pos.coords.longitude);
                            sendData(formData);
                        },
                        function() {
                            sendData(formData);
                        },
                        geoOptions
                    );
                } else {
                    sendData(formData);
                }
            }

            function sendData(formData) {
                $.ajax({
                    url: '/api/v1/employee/mark-attendance',
                    type: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + empToken
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        Swal.fire('Success!', res.message, 'success');
                        let curMonth = $('#monthSelector').val().split('-');
                        fetchDashboardData(curMonth[1], curMonth[0]);
                    },
                    error: function(xhr) {
                        let msg = xhr.responseJSON ? xhr.responseJSON.message : 'Punch Failed';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }

            // =====================================================================
            // ON DUTY (OD) HANDLER
            // =====================================================================
            $('#btnOpenOnDutyModal').click(function() {
                $('#onDutyForm')[0].reset();
                $('#onDutyModal').modal('show');
            });

            $('#onDutyForm').submit(function(e) {
                e.preventDefault();
                let reason = $('#odReason').val().trim();
                let files = Array.from(document.getElementById('odProofImages').files);

                if (!reason || files.length === 0) {
                    return Swal.fire('Warning',
                        'Duty description aur kam se kam 1 proof photo zaroori hai.', 'warning');
                }

                Swal.fire({
                    title: 'Submitting On Duty...',
                    text: 'Fetching GPS location & uploading proof...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                let geoOptions = {
                    enableHighAccuracy: true,
                    timeout: 8000,
                    maximumAge: 0
                };

                if (!navigator.geolocation) {
                    return Swal.fire('Error', 'Aapka browser GPS location support nahi karta.', 'error');
                }

                navigator.geolocation.getCurrentPosition(
                    function(pos) {
                        let formData = new FormData();
                        formData.append('panel_id', currentPanelId);
                        formData.append('reason', reason);
                        formData.append('latitude', pos.coords.latitude);
                        formData.append('longitude', pos.coords.longitude);
                        files.forEach(file => formData.append('proof_images[]', file));

                        $.ajax({
                            url: '/api/v1/employee/mark-on-duty',
                            type: 'POST',
                            headers: {
                                'Authorization': 'Bearer ' + empToken
                            },
                            data: formData,
                            processData: false,
                            contentType: false,
                            success: function(res) {
                                $('#onDutyModal').modal('hide');
                                Swal.fire('Submitted!', res.message, 'success');
                                let curMonth = $('#monthSelector').val().split('-');
                                fetchDashboardData(curMonth[1], curMonth[0]);
                            },
                            error: function(xhr) {
                                let msg = xhr.responseJSON ? xhr.responseJSON.message :
                                    'On Duty Submit Failed';
                                Swal.fire('Error', msg, 'error');
                            }
                        });
                    },
                    function() {
                        Swal.fire('Location Error',
                            'On Duty (OD) submit karne ke liye GPS Location ON karna zaroori hai!',
                            'error');
                    },
                    geoOptions
                );
            });

            $('#monthSelector').on('change', function() {
                let val = $(this).val();
                if (val) {
                    let parts = val.split('-');
                    fetchDashboardData(parts[1], parts[0]);
                }
            });

            // Initial Dashboard Load
            fetchDashboardData(String(today.getMonth() + 1).padStart(2, '0'), today.getFullYear());

            // Single-Device Force Logout Listener
            $(document).ajaxError(function(event, jqxhr) {
                if (jqxhr.status === 401) {
                    localStorage.removeItem('emp_token');
                    window.location.href = '/employee/login';
                }
            });

            // =====================================================================
            // MOBILE BIOMETRIC REGISTRATION & TOUCH-FREE AUTO-PUNCH SYSTEM
            // =====================================================================
            function isMobileDevice() {
                let uaMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Mobile/i.test(
                    navigator.userAgent);
                let touchMobile = (navigator.maxTouchPoints && navigator.maxTouchPoints > 1 && window.innerWidth <=
                    1024);
                return uaMobile || touchMobile || window.innerWidth <= 767;
            }

            function b64UrlToBuffer(base64url) {
                let base64 = base64url.replace(/-/g, '+').replace(/_/g, '/');
                let pad = base64.length % 4;
                if (pad) base64 += '='.repeat(4 - pad);
                let binary = atob(base64);
                let bytes = new Uint8Array(binary.length);
                for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
                return bytes.buffer;
            }

            function bufferToB64Url(buffer) {
                let bytes = new Uint8Array(buffer);
                let binary = '';
                for (let i = 0; i < bytes.byteLength; i++) binary += String.fromCharCode(bytes[i]);
                return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
            }

            let activeBiometricMode = null; // 'register' | 'in' | 'out'
            let bioPromptedForIn = false;
            let bioPromptedForOut = false;
            let isBioScanInProgress = false;

            function updateBiometricUIState(registered) {
                if (!isMobileDevice()) return;

                $('#mobileBioBar').removeClass('d-none');
                $('#profileBioWrapper').removeClass('d-none');

                if (registered) {
                    $('#btnConsoleSetupBiometric')
                        .attr('class',
                            'btn btn-sm btn-outline-success fw-bold w-100 d-flex align-items-center justify-content-center gap-2'
                        );
                    $('#consoleBioBtnText').text('Fingerprint Active (Tap to Re-register)');
                    $('#btnEnableBiometric')
                        .attr('class', 'btn btn-outline-success btn-sm fw-bold w-100');
                    $('#profileBioBtnText').text('Re-register Mobile Fingerprint');
                } else {
                    $('#btnConsoleSetupBiometric')
                        .attr('class',
                            'btn btn-sm btn-primary fw-bold w-100 d-flex align-items-center justify-content-center gap-2'
                        );
                    $('#consoleBioBtnText').text('Setup Mobile Fingerprint');
                    $('#btnEnableBiometric')
                        .attr('class', 'btn btn-success btn-sm fw-bold w-100');
                    $('#profileBioBtnText').text('Enable Mobile Fingerprint');
                }
            }

            // Fingerprint Registration Function
            async function registerMobileFingerprint() {
                if (!isMobileDevice()) {
                    return Swal.fire('Mobile Only', 'Yeh feature sirf mobile phone browser par supported hai.',
                        'info');
                }
                if (!window.isSecureContext || !window.PublicKeyCredential) {
                    return Swal.fire('HTTPS / Browser Required',
                        'Fingerprint setup ke liye site HTTPS par khuli honi chahiye aur updated Chrome/Safari browser hona chahiye.',
                        'warning');
                }

                try {
                    Swal.fire({
                        title: 'Initializing Fingerprint...',
                        text: 'Apna mobile fingerprint sensor ready rakhein',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    let optRes = await $.ajax({
                        url: '/api/v1/employee/biometric/register-options',
                        type: 'GET',
                        headers: {
                            'Authorization': 'Bearer ' + empToken
                        }
                    });

                    if (!optRes || !optRes.options) {
                        Swal.close();
                        return Swal.fire('Error', 'Server se biometric options nahi mile.', 'error');
                    }

                    let opts = optRes.options;
                    opts.challenge = b64UrlToBuffer(opts.challenge);
                    opts.user.id = b64UrlToBuffer(opts.user.id);

                    Swal.close();

                    let credential = await navigator.credentials.create({
                        publicKey: opts
                    });

                    Swal.fire({
                        title: 'Saving Fingerprint...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    let regRes = await $.ajax({
                        url: '/api/v1/employee/biometric/register',
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + empToken
                        },
                        data: {
                            credential_id: credential.id,
                            clientDataJSON: bufferToB64Url(credential.response.clientDataJSON)
                        }
                    });

                    $('#profilePhotoModal').modal('hide');
                    $('#biometricPunchModal').modal('hide');
                    updateBiometricUIState(true);
                    Swal.fire('Enabled!', regRes.message || 'Mobile Fingerprint register ho gaya!', 'success');
                } catch (err) {
                    Swal.close();
                    let errMsg = (err && err.responseJSON && err.responseJSON.message) ?
                        err.responseJSON.message :
                        (err && err.message ? err.message : 'Fingerprint setup cancel ya fail ho gaya.');
                    Swal.fire('Fingerprint Setup', errMsg, 'warning');
                }
            }

            $('#btnEnableBiometric, #btnConsoleSetupBiometric').on('click', function() {
                registerMobileFingerprint();
            });

            // Check Biometric Status on Page Load
            async function initMobileBiometricStatus() {
                if (!isMobileDevice()) return;
                $('#mobileBioBar').removeClass('d-none');
                $('#profileBioWrapper').removeClass('d-none');

                try {
                    let res = await $.ajax({
                        url: '/api/v1/employee/biometric/verify-options',
                        type: 'GET',
                        headers: {
                            'Authorization': 'Bearer ' + empToken
                        }
                    });

                    if (res && res.registered) {
                        updateBiometricUIState(true);
                        window.cachedBioVerifyOptions = res.options;
                    } else {
                        updateBiometricUIState(false);
                        if (!sessionStorage.getItem('bio_reg_prompted')) {
                            sessionStorage.setItem('bio_reg_prompted', '1');
                            activeBiometricMode = 'register';
                            $('#bioModalTitle').text('Enable Fingerprint Login & Punch');
                            $('#bioModalSubtitle').text(
                                'Apne phone ka fingerprint register karein taaki bina OTP ke login aur touch-free attendance mark ho sake.'
                            );
                            $('#bioIconCircle').css({
                                background: '#ECFDF5',
                                color: '#059669',
                                borderColor: '#A7F3D0'
                            });
                            $('#btnTriggerBiometricPunch')
                                .attr('class', 'btn btn-success w-100 fw-bold py-2 mb-2')
                                .html('<i class="fas fa-fingerprint me-1"></i> Register Fingerprint Now');
                            $('#biometricPunchModal').modal('show');
                        }
                    }
                } catch (e) {
                    updateBiometricUIState(false);
                }
            }

            initMobileBiometricStatus();

            // Native OS Fingerprint Scanner Execution (Bina screen touch kiye direct sensor kholega)
            async function triggerNativeBiometricScan() {
                if (activeBiometricMode === 'register') {
                    return registerMobileFingerprint();
                }

                if (!window.cachedBioVerifyOptions || !activeBiometricMode || isBioScanInProgress) return;
                isBioScanInProgress = true;

                try {
                    let opts = JSON.parse(JSON.stringify(window.cachedBioVerifyOptions));
                    opts.challenge = b64UrlToBuffer(opts.challenge);
                    opts.allowCredentials = opts.allowCredentials.map(c => ({
                        ...c,
                        id: b64UrlToBuffer(c.id)
                    }));

                    // Direct OS Fingerprint Prompt
                    let assertion = await navigator.credentials.get({
                        publicKey: opts
                    });

                    let verifyRes = await $.ajax({
                        url: '/api/v1/employee/biometric/verify',
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + empToken
                        },
                        data: {
                            credential_id: assertion.id,
                            clientDataJSON: bufferToB64Url(assertion.response.clientDataJSON),
                            authenticatorData: bufferToB64Url(assertion.response.authenticatorData)
                        }
                    });

                    if (verifyRes && verifyRes.status === 'success') {
                        $('#biometricPunchModal').modal('hide');
                        if (activeBiometricMode === 'in') {
                            executePunchAPI(getNowIST().hhmm);
                        } else if (activeBiometricMode === 'out') {
                            proceedWithPunchOutLocation();
                        }
                    }
                } catch (err) {
                    // Agar user ne sensor dismiss kiya, toh modal par fallback message dikhayein
                    $('#bioModalSubtitle').text(
                        'Fingerprint scan cancel hua. Retry button dabayein ya Manual Punch karein.');
                } finally {
                    isBioScanInProgress = false;
                }
            }

            // Auto-Popup Modal + Direct Native Fingerprint Scanner on Mobile during Punch Window
            window.checkAndPromptMobileBiometric = async function(canIn, canOut) {
                if (!isMobileDevice() || !window.PublicKeyCredential || !window.isSecureContext) return;
                if (!canIn && !canOut) return;
                if (canIn && bioPromptedForIn) return;
                if (!canIn && canOut && bioPromptedForOut) return;

                try {
                    let res = await $.ajax({
                        url: '/api/v1/employee/biometric/verify-options',
                        type: 'GET',
                        headers: {
                            'Authorization': 'Bearer ' + empToken
                        }
                    });

                    if (!res || !res.registered) {
                        updateBiometricUIState(false);
                        return;
                    }

                    updateBiometricUIState(true);
                    window.cachedBioVerifyOptions = res.options;

                    if (canIn) {
                        bioPromptedForIn = true;
                        activeBiometricMode = 'in';
                        $('#bioModalTitle').text('Punch-In Window Active');
                        $('#bioModalSubtitle').text(
                            'Apne phone ke fingerprint sensor par finger lagayein — Punch-In apne aap mark ho jayega.'
                        );
                        $('#bioIconCircle').css({
                            background: '#EFF6FF',
                            color: '#1D4ED8',
                            borderColor: '#BFDBFE'
                        });
                        $('#btnTriggerBiometricPunch')
                            .attr('class', 'btn btn-outline-primary btn-sm w-100 fw-bold py-2 mb-2')
                            .html('<i class="fas fa-fingerprint me-1"></i> Retry Fingerprint Scan');
                    } else if (canOut) {
                        bioPromptedForOut = true;
                        activeBiometricMode = 'out';
                        $('#bioModalTitle').text('Punch-Out Window Active');
                        $('#bioModalSubtitle').text(
                            'Apne phone ke fingerprint sensor par finger lagayein — Punch-Out apne aap mark ho jayega.'
                        );
                        $('#bioIconCircle').css({
                            background: '#FEF2F2',
                            color: '#DC2626',
                            borderColor: '#FECACA'
                        });
                        $('#btnTriggerBiometricPunch')
                            .attr('class', 'btn btn-outline-danger btn-sm w-100 fw-bold py-2 mb-2')
                            .html('<i class="fas fa-fingerprint me-1"></i> Retry Fingerprint Scan');
                    }

                    $('#biometricPunchModal').modal('show');
                    // Bina screen touch kiye direct fingerprint scanner popup kholein
                    await triggerNativeBiometricScan();
                } catch (e) {}
            };

            // Retry button / icon click (only if user dismissed auto-prompt)
            $('#btnTriggerBiometricPunch, #bioIconCircle').click(function() {
                triggerNativeBiometricScan();
            });

            // Poll Early Duty Off Status every 60 seconds
            setInterval(function() {
                $.ajax({
                    url: '/api/v1/employee/check-early-off-status',
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + empToken
                    },
                    success: function(res) {
                        if (res && res.status === 'success') {
                            globalEarlyOffActive = Boolean(res.is_early_off);
                            checkTimeWindowAndToggleUI();
                        }
                    }
                });
            }, 60000);
        });
    </script>
@endpush
