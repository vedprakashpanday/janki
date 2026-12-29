@extends('layout.app')

@section('title', 'Executive Dashboard')

@section('content')
    <style>
        .exec-wrap {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            box-sizing: border-box;
            color: #0F172A;
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }

        /* ============================================================
               DESKTOP & TABLET: EXECUTIVE COMMAND HEADER (BLUE / GOLD / WHITE)
               ============================================================ */
        .exec-top-bar {
            background: #FFFFFF;
            color: #0F172A;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 12px 18px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }

        .exec-role-pill {
            background: rgba(214, 158, 46, 0.16);
            color: #975A16;
            border: 1px solid rgba(214, 158, 46, 0.35);
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.4px;
        }

        .exec-period-pill {
            background: #F1F5F9;
            color: #334155;
            border: 1px solid #E2E8F0;
            font-size: 11px;
            font-weight: 600;
        }

        .exec-title-main {
            color: #1A365D;
            font-size: 1.08rem;
            font-weight: 800;
            letter-spacing: -0.2px;
        }

        .exec-icon-btn {
            width: 34px;
            height: 34px;
            padding: 0 !important;
            border-radius: 9px !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
            border: 1px solid #E2E8F0 !important;
            background: #F8FAFC !important;
            color: #334155 !important;
            transition: all 0.15s ease;
        }

        .exec-icon-btn:hover {
            background: #EDF2F7 !important;
            color: #1A365D !important;
            transform: translateY(-1px);
        }

        .exec-new-btn {
            background: #1A365D !important;
            color: #FFFFFF !important;
            border: none !important;
            height: 34px;
            border-radius: 9px !important;
            font-size: 12.5px;
        }

        .exec-new-btn:hover {
            background: #142B4B !important;
        }

        .exec-export-btn {
            background: #FFFBEB !important;
            color: #975A16 !important;
            border: 1px solid rgba(214, 158, 46, 0.45) !important;
            height: 34px;
            border-radius: 9px !important;
            font-size: 12.5px;
        }

        .exec-export-btn:hover {
            background: #FEF3C7 !important;
        }

        /* Filter Panel */
        .exec-filter-panel {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 10px 14px;
            box-shadow: 0 1px 6px rgba(15, 23, 42, 0.03);
        }

        .exec-filter-panel .form-label {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748B;
            margin-bottom: 3px;
        }

        .exec-filter-panel .form-select-sm,
        .exec-filter-panel .form-control-sm {
            border-color: #CBD5E1;
            border-radius: 8px;
            font-size: 12.5px;
            color: #1E293B;
            background-color: #F8FAFC;
        }

        .exec-filter-panel .form-select-sm:focus,
        .exec-filter-panel .form-control-sm:focus {
            background-color: #FFFFFF;
            border-color: #1A365D;
            box-shadow: 0 0 0 2px rgba(26, 54, 93, 0.10);
        }

        .preset-btn {
            border-radius: 20px !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            padding: 2px 10px !important;
            border-color: #CBD5E1 !important;
            color: #475569 !important;
            background: #FFFFFF !important;
        }

        .preset-btn:hover {
            background: #F1F5F9 !important;
            color: #1A365D !important;
        }

        .preset-btn.active {
            background-color: #1A365D !important;
            color: #FFFFFF !important;
            border-color: #1A365D !important;
        }

        /* ============================================================
               EXECUTIVE KPI & DIRECTORY CARDS
               ============================================================ */
        .exec-kpi {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 14px 16px;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        }

        .exec-kpi:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(26, 54, 93, 0.08);
            border-color: #CBD5E1;
        }

        .exec-kpi:hover .kpi-drill-hint {
            opacity: 1;
            transform: translateX(2px);
        }

        .kpi-drill-hint {
            font-size: 11px;
            color: #94A3B8;
            opacity: 0.45;
            transition: all 0.15s ease;
        }

        .exec-kpi-lbl {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #64748B;
            line-height: 1.2;
        }

        .exec-kpi-val {
            font-size: 1.48rem;
            font-weight: 800;
            color: #0F172A;
            line-height: 1.18;
            letter-spacing: -0.4px;
            word-break: break-word;
        }

        .exec-kpi-icon {
            width: 40px;
            height: 40px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .exec-kpi-foot {
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1px solid #F1F5F9;
            font-size: 11.5px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
        }

        /* Attendance Range Stat Tiles */
        .att-stat-tile {
            border-radius: 11px;
            padding: 9px 10px;
            cursor: pointer;
            border: 1px solid transparent;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            text-align: center;
            height: 100%;
        }

        .att-stat-tile:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.08);
        }

        .att-stat-num {
            font-size: 1.28rem;
            font-weight: 800;
            line-height: 1.1;
        }

        .att-stat-lbl {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.35px;
            margin-top: 3px;
        }

        /* Company-Wise Live Punch Board */
        .punch-comp-box {
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            margin-bottom: 8px;
            overflow: hidden;
            background: #FFFFFF;
        }

        .punch-comp-head {
            background: #F8FAFC;
            padding: 7px 11px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            cursor: pointer;
            border-bottom: 1px solid #E2E8F0;
            user-select: none;
        }

        .punch-comp-head:hover {
            background: #EFF6FF;
        }

        .punch-row-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 6px 10px;
            border-bottom: 1px dashed #F1F5F9;
            font-size: 12px;
        }

        .punch-row-item:last-child {
            border-bottom: none;
        }

        .punch-time-chip {
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 6px;
            background: #F1F5F9;
            color: #1E293B;
            white-space: nowrap;
        }

        .punch-filter-btn {
            font-size: 10.5px !important;
            font-weight: 600 !important;
            padding: 2px 8px !important;
            border-radius: 16px !important;
        }

        .punch-filter-btn.active {
            background: #1A365D !important;
            color: #FFFFFF !important;
            border-color: #1A365D !important;
        }

        /* Occasions / Celebrations Feed */
        .occ-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 10px;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            background: #FFFFFF;
            margin-bottom: 6px;
            transition: background 0.14s ease, border-color 0.14s ease;
        }

        .occ-item:hover {
            background: #FAFCFF;
            border-color: #CBD5E1;
        }

        .occ-item.is-today {
            background: linear-gradient(135deg, #FFFDF5 0%, #FEF9E7 100%);
            border-color: #F6AD55;
        }

        .occ-icon-circle {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }

        /* Compact 6-Entity Directory Cards */
        .entity-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 11px 12px;
            cursor: pointer;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }

        .entity-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(26, 54, 93, 0.08);
            border-color: #94A3B8;
        }

        .entity-card-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
        }

        .entity-stat-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 4px;
            font-size: 11px;
            margin-top: 6px;
        }

        /* Clickable Pending Queue Tiles (11 Modules) */
        .pend-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 6px;
        }

        .pend-tile {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            padding: 6px 4px;
            text-align: center;
            cursor: pointer;
            transition: all 0.15s ease;
            user-select: none;
        }

        .pend-tile:hover {
            background: #EFF6FF;
            border-color: #93C5FD;
            transform: translateY(-1px);
        }

        .pend-tile.has-pending {
            background: #FFFBEB;
            border-color: #F59E0B;
            box-shadow: 0 2px 6px rgba(245, 158, 11, 0.12);
        }

        .pend-tile.has-pending:hover {
            background: #FEF3C7;
        }

        .pend-tile-num {
            font-size: 15px;
            font-weight: 800;
            line-height: 1.1;
            color: #64748B;
        }

        .pend-tile.has-pending .pend-tile-num {
            color: #B45309;
        }

        .pend-tile-lbl {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748B;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pend-tile.has-pending .pend-tile-lbl {
            color: #92400E;
        }

        /* Collapsible Bento Section Cards */
        .exec-sec-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
            overflow: hidden;
        }

        .exec-sec-head {
            background: #FFFFFF;
            padding: 11px 16px;
            border-bottom: 1px solid #F1F5F9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            cursor: pointer;
            user-select: none;
        }

        .exec-sec-head:hover {
            background: #FAFCFF;
        }

        .exec-toggle-pill {
            width: 24px;
            height: 24px;
            border-radius: 7px;
            background: #F1F5F9;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 10.5px;
            flex-shrink: 0;
        }

        .exec-sec-body {
            padding: 14px 16px;
        }

        .dash-loading-overlay.is-loading {
            opacity: 0.55;
            pointer-events: none;
            transition: opacity 0.15s ease;
        }

        /* Mode Split Legend & Expense Head Rows */
        .mode-legend-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 5px 8px;
            border-radius: 8px;
            background: #F8FAFC;
            margin-bottom: 5px;
            font-size: 12px;
        }

        .mode-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
        }

        .expense-head-row {
            cursor: pointer;
            border-radius: 10px;
            padding: 8px 10px;
            border: 1px solid transparent;
            transition: all 0.15s ease;
        }

        .expense-head-row:hover {
            background: #F8FAFC;
            border-color: #E2E8F0;
        }

        .company-row-clickable {
            cursor: pointer;
        }

        .company-row-clickable:hover {
            background: #F8FAFC !important;
        }

        /* Drilldown Modal High-Density Table + Mobile Expandable Cards */
        .dd-table {
            font-size: 12.2px;
            margin-bottom: 0;
        }

        .dd-table thead th {
            background: #F8FAFC;
            color: #1A365D;
            font-size: 10.8px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            white-space: nowrap;
            padding: 8px 9px;
            position: sticky;
            top: 0;
            z-index: 2;
        }

        .dd-table tbody td {
            padding: 7px 9px;
            vertical-align: middle;
        }

        .dd-table tfoot th {
            background: #F8FAFC;
            border-top: 2px solid #1A365D;
            font-weight: 800;
            padding: 8px 9px;
            position: sticky;
            bottom: 0;
            z-index: 2;
        }

        .dd-comp-sep td {
            background: #EDF2F7 !important;
            color: #1A365D !important;
            font-weight: 800 !important;
            font-size: 11.5px !important;
            padding: 6px 10px !important;
        }

        .dd-m-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            margin-bottom: 6px;
            overflow: hidden;
        }

        .dd-m-head {
            padding: 8px 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            background: #F8FAFC;
            cursor: pointer;
        }

        .dd-m-body {
            padding: 8px 10px;
            border-top: 1px solid #E2E8F0;
            display: none;
            font-size: 11.5px;
            background: #FFFFFF;
        }

        .dd-kv {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
            padding: 2.5px 0;
            border-bottom: 1px dashed #F1F5F9;
        }

        .dd-kv:last-child {
            border-bottom: none;
        }

        .dd-action-btn {
            width: 30px;
            height: 28px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 7px;
            font-size: 12px;
        }

        /* Site Visit Photo Thumbnails */
        .sv-thumb {
            width: 78px;
            height: 64px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #CBD5E1;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .sv-thumb:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18);
        }

        .sv-mini-thumb {
            width: 34px;
            height: 28px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid #CBD5E1;
            cursor: pointer;
        }

        /* ============================================================
               TABLET REFINEMENT (768px - 1199px)
               ============================================================ */
        @media (min-width: 768px) and (max-width: 1199.98px) {
            .exec-kpi-val {
                font-size: 1.24rem;
            }

            .exec-kpi {
                padding: 12px 13px;
            }

            .exec-kpi-icon {
                width: 34px;
                height: 34px;
                font-size: 14px;
            }
        }

        /* ============================================================
               MOBILE EDGE-TO-EDGE COMPACT EXPERIENCE (< 768px)
               ============================================================ */
        @media (max-width: 767.98px) {
            .app-main {
                padding: 68px 6px 76px 6px !important;
            }

            .exec-top-bar {
                background: linear-gradient(135deg, #1A365D 0%, #244678 70%, #2D558E 100%);
                color: #FFFFFF;
                border: none;
                padding: 8px 10px;
                border-radius: 10px;
            }

            .exec-title-main {
                color: #FFFFFF;
                font-size: 0.92rem;
            }

            .exec-role-pill {
                background: rgba(214, 158, 46, 0.24);
                color: #FBD38D;
                border: none;
                font-size: 9.5px;
            }

            .exec-period-pill {
                background: rgba(255, 255, 255, 0.14);
                color: #FFFFFF;
                border: none;
                font-size: 10px;
            }

            .exec-icon-btn {
                width: 31px;
                height: 31px;
                font-size: 12px;
                background: #FFFFFF !important;
                border: none !important;
            }

            .exec-new-btn {
                background: #D69E2E !important;
                color: #1A202C !important;
                height: 31px;
            }

            .exec-export-btn {
                background: #198754 !important;
                color: #FFFFFF !important;
                border: none !important;
                height: 31px;
            }

            .exec-kpi {
                padding: 9px 10px;
                border-radius: 10px;
                border-top: 3px solid var(--kpi-accent, #1A365D);
            }

            .exec-kpi-val {
                font-size: 1.05rem;
            }

            .exec-kpi-icon {
                width: 28px;
                height: 28px;
                font-size: 12px;
                border-radius: 7px;
            }

            .exec-kpi-lbl {
                font-size: 9.5px;
            }

            .exec-kpi-foot {
                margin-top: 6px;
                padding-top: 5px;
                font-size: 10.5px;
            }

            .entity-card {
                padding: 8px 9px;
                border-radius: 10px;
            }

            .pend-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 4px;
            }

            .pend-tile {
                padding: 5px 2px;
                border-radius: 8px;
            }

            .pend-tile-num {
                font-size: 13px;
            }

            .pend-tile-lbl {
                font-size: 8.5px;
            }

            .exec-sec-head {
                padding: 8px 10px;
                background: #F8FAFC;
            }

            .exec-sec-body {
                padding: 8px;
            }

            .exec-filter-panel {
                padding: 8px !important;
                border-radius: 10px;
            }
        }
    </style>

    <div class="exec-wrap" id="execDashboardRoot">

        <!-- 1. EXECUTIVE COMMAND HEADER -->
        <div class="exec-top-bar mb-2 mb-md-3">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div class="min-w-0 flex-grow-1">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h5 class="exec-title-main mb-0 text-truncate" id="dashScopeTitle">Company Overview</h5>
                        <span class="badge rounded-pill px-2 py-1 exec-role-pill" id="dashRoleBadge">EXECUTIVE</span>
                        <span class="badge rounded-pill px-2 py-1 exec-period-pill text-truncate" style="max-width: 210px;"
                            id="dashActivePeriodBadge">Loading...</span>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-1 gap-md-2 flex-shrink-0">
                    <button type="button" class="btn btn-sm exec-icon-btn d-md-none" id="btnMobileFilterToggle"
                        title="Filters">
                        <i class="fas fa-sliders-h"></i>
                    </button>

                    <!-- Quick Create / Shortcuts Dropdown -->
                    <div class="dropdown">
                        <button type="button"
                            class="btn btn-sm exec-new-btn fw-semibold shadow-sm px-2 px-md-3 d-inline-flex align-items-center gap-1"
                            data-bs-toggle="dropdown" title="Quick Actions">
                            <i class="fas fa-plus"></i>
                            <span class="d-none d-md-inline">Quick Create</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 p-1"
                            style="min-width: 225px; z-index: 1070;">
                            <li><a class="dropdown-item rounded py-2 small fw-semibold" id="quickCreateReceiptLink"
                                    href="#"><i class="fas fa-receipt text-success me-2"></i>New Receipt Voucher</a>
                            </li>
                            <li><a class="dropdown-item rounded py-2 small fw-semibold" id="quickCreateDvLink"
                                    href="#"><i class="fas fa-file-invoice-dollar text-danger me-2"></i>New Debit
                                    Voucher</a></li>
                            <li><a class="dropdown-item rounded py-2 small fw-semibold" id="quickCreateBookingLink"
                                    href="#"><i class="fas fa-building text-primary me-2"></i>New Property Booking</a>
                            </li>
                            <li>
                                <hr class="dropdown-divider my-1">
                            </li>
                            <li><a class="dropdown-item rounded py-2 small fw-semibold" id="quickCreateSiteVisitLink"
                                    href="#"><i class="fas fa-map-location-dot text-info me-2"></i>Site Visits
                                    Register</a></li>
                            <li><a class="dropdown-item rounded py-2 small fw-semibold" id="quickAttendanceLink"
                                    href="#"><i class="fas fa-calendar-check text-primary me-2"></i>Attendance
                                    Matrix</a></li>
                            <li><a class="dropdown-item rounded py-2 small fw-semibold" id="quickLeaveAppsLink"
                                    href="#"><i class="fas fa-calendar-minus text-warning me-2"></i>Leave
                                    Applications</a></li>
                        </ul>
                    </div>

                    <!-- Export CSV -->
                    <button type="button"
                        class="btn btn-sm exec-export-btn fw-semibold px-2 px-md-3 d-inline-flex align-items-center gap-1"
                        id="btnDashExportCsv" title="Export CSV Report">
                        <i class="fas fa-file-csv"></i>
                        <span class="d-none d-md-inline">Export CSV</span>
                    </button>

                    <!-- Expand / Collapse Sections -->
                    <button type="button" class="btn btn-sm exec-icon-btn" id="btnToggleAllDashSections" data-expanded="1"
                        title="Collapse / Expand Sections">
                        <i class="fas fa-compress-alt"></i>
                    </button>

                    <!-- CEO / Director Biometric Register Button (Hidden by default) -->
                    <button type="button" class="btn btn-sm exec-icon-btn d-none" id="btnBoardBiometric"
                        title="Setup Biometric Login">
                        <i class="fas fa-fingerprint" id="btnBoardBioIcon"></i>
                    </button>


                    <!-- Refresh -->
                    <button type="button" class="btn btn-sm exec-icon-btn" id="btnDashRefresh" title="Refresh Data">
                        <i class="fas fa-sync-alt text-primary"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- 2. COMPACT LIVE FILTER BAR -->
        <div id="dashFilterCollapse" class="d-none d-md-block mb-2 mb-md-3">
            <div class="exec-filter-panel">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-3">
                        <label class="form-label">Company</label>
                        <select id="dashCompanyFilter" class="form-select form-select-sm">
                            <option value="all">All Companies</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <label class="form-label">Branch</label>
                        <select id="dashBranchFilter" class="form-select form-select-sm">
                            <option value="all">All Branches</option>
                            <option value="HO">Head Office</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-2">
                        <label class="form-label">Range Type</label>
                        <div class="btn-group btn-group-sm w-100" role="group">
                            <input type="radio" class="btn-check" name="dashFilterMode" id="modeMonthRange"
                                value="month_range" checked>
                            <label class="btn btn-outline-primary fw-semibold" for="modeMonthRange">Month</label>

                            <input type="radio" class="btn-check" name="dashFilterMode" id="modeDateRange"
                                value="date_range">
                            <label class="btn btn-outline-primary fw-semibold" for="modeDateRange">Date</label>
                        </div>
                    </div>

                    <div class="col-6 col-md-2 dash-month-inputs">
                        <label class="form-label">From Month</label>
                        <input type="month" id="dashStartMonth" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-2 dash-month-inputs">
                        <label class="form-label">To Month</label>
                        <input type="month" id="dashEndMonth" class="form-control form-control-sm">
                    </div>

                    <div class="col-6 col-md-2 dash-date-inputs d-none">
                        <label class="form-label">Start Date</label>
                        <input type="date" id="dashStartDate" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-2 dash-date-inputs d-none">
                        <label class="form-label">End Date</label>
                        <input type="date" id="dashEndDate" class="form-control form-control-sm">
                    </div>

                    <div class="col-12 col-md-1 d-flex justify-content-end align-items-center">
                        <span class="badge bg-primary bg-opacity-10 text-primary w-100 py-2 d-none" id="dashSyncSpinner">
                            <i class="fas fa-spinner fa-spin"></i>
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2 pt-2 border-top">
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <span class="text-muted fw-semibold me-1" style="font-size: 11px;"><i
                                class="fas fa-bolt text-warning me-1"></i>Quick Range:</span>
                        <button type="button" class="btn btn-sm preset-btn active" data-preset="this_month">This
                            Month</button>
                        <button type="button" class="btn btn-sm preset-btn" data-preset="last_month">Last Month</button>
                        <button type="button" class="btn btn-sm preset-btn" data-preset="last_3_months">Last 3
                            Months</button>
                        <button type="button" class="btn btn-sm preset-btn" data-preset="this_fy">FY (Apr–Mar)</button>
                        <button type="button" class="btn btn-sm preset-btn" data-preset="today">Today</button>
                    </div>
                    <small class="text-muted d-none d-lg-inline" style="font-size: 11px;">
                        <i class="fas fa-hand-pointer text-primary me-1"></i>Click any metric, attendance pill or pending
                        tile to inspect details
                    </small>
                </div>
            </div>
        </div>

        <!-- MAIN METRICS CONTAINER -->
        <div id="dashMetricsContainer" class="dash-loading-overlay">

            <!-- 3. PRIMARY FINANCIAL & BOOKINGS KPI CARDS -->
            <div class="row g-2 g-md-3 mb-2 mb-md-3">
                <!-- Income -->
                <div class="col-6 col-md-6 col-xl-3">
                    <div class="exec-kpi" style="--kpi-accent: #198754;" onclick="openDashDrilldown('income')"
                        title="Click to view Active Receipt Vouchers">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <div class="exec-kpi-lbl d-flex align-items-center gap-1">
                                    <span>Total Income</span>
                                    <i class="fas fa-arrow-up-right-from-square kpi-drill-hint d-none d-md-inline"></i>
                                </div>
                                <div class="exec-kpi-val tabular-nums text-success mt-1" id="kpiIncome">₹0</div>
                            </div>
                            <div class="exec-kpi-icon bg-success bg-opacity-10 text-success">
                                <i class="fas fa-arrow-trend-up"></i>
                            </div>
                        </div>
                        <div class="exec-kpi-foot">
                            <span class="text-muted"><strong class="text-dark" id="kpiIncomeCount">0</strong>
                                Receipts</span>
                            <span id="kpiIncomeGrowth" class="badge rounded-pill bg-success bg-opacity-10 text-success"
                                style="font-size: 10.5px;">0%</span>
                        </div>
                    </div>
                </div>

                <!-- Expense -->
                <div class="col-6 col-md-6 col-xl-3">
                    <div class="exec-kpi" style="--kpi-accent: #DC3545;" onclick="openDashDrilldown('expense')"
                        title="Click to view Approved Debit Vouchers">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <div class="exec-kpi-lbl d-flex align-items-center gap-1">
                                    <span>Total Expense</span>
                                    <i class="fas fa-arrow-up-right-from-square kpi-drill-hint d-none d-md-inline"></i>
                                </div>
                                <div class="exec-kpi-val tabular-nums text-danger mt-1" id="kpiExpense">₹0</div>
                            </div>
                            <div class="exec-kpi-icon bg-danger bg-opacity-10 text-danger">
                                <i class="fas fa-file-invoice-dollar"></i>
                            </div>
                        </div>
                        <div class="exec-kpi-foot">
                            <span class="text-muted"><strong class="text-dark" id="kpiExpenseCount">0</strong> DVs</span>
                            <span id="kpiExpenseGrowth" class="badge rounded-pill bg-danger bg-opacity-10 text-danger"
                                style="font-size: 10.5px;">0%</span>
                        </div>
                    </div>
                </div>

                <!-- Net Profit / Loss -->
                <div class="col-6 col-md-6 col-xl-3">
                    <div class="exec-kpi" id="kpiProfitCard" style="--kpi-accent: #D69E2E;"
                        onclick="openDashDrilldown('income')" title="Click to inspect Income & Expense">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <div class="exec-kpi-lbl" id="kpiProfitLabel">Net Profit</div>
                                <div class="exec-kpi-val tabular-nums mt-1" id="kpiNetProfit">₹0</div>
                            </div>
                            <div class="exec-kpi-icon bg-warning bg-opacity-10 text-warning" id="kpiProfitIconBox">
                                <i class="fas fa-scale-balanced"></i>
                            </div>
                        </div>
                        <div class="exec-kpi-foot">
                            <span class="text-muted">Margin</span>
                            <span id="kpiMarginBadge" class="badge rounded-pill bg-primary bg-opacity-10 text-primary"
                                style="font-size: 10.5px;">0%</span>
                        </div>
                    </div>
                </div>

                <!-- Bookings -->
                <div class="col-6 col-md-6 col-xl-3">
                    <div class="exec-kpi" style="--kpi-accent: #1A365D;" onclick="openDashDrilldown('bookings')"
                        title="Click to view Property Bookings">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <div class="exec-kpi-lbl d-flex align-items-center gap-1">
                                    <span>Bookings</span>
                                    <i class="fas fa-arrow-up-right-from-square kpi-drill-hint d-none d-md-inline"></i>
                                </div>
                                <div class="exec-kpi-val tabular-nums text-primary mt-1" id="kpiBookingsCount">0</div>
                            </div>
                            <div class="exec-kpi-icon bg-primary bg-opacity-10 text-primary">
                                <i class="fas fa-building-circle-check"></i>
                            </div>
                        </div>
                        <div class="exec-kpi-foot">
                            <span class="text-dark fw-bold tabular-nums text-truncate" id="kpiBookingsValue">₹0</span>
                            <span class="badge rounded-pill bg-info bg-opacity-10 text-info" style="font-size: 10.5px;"
                                id="kpiBookingsArea">0 SqFt</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. ATTENDANCE LIVE BOARD (COMPANY-WISE) + OCCASIONS / CELEBRATIONS -->
            <div class="row g-2 g-md-3 mb-2 mb-md-3">
                <!-- LEFT: ATTENDANCE RANGE STATS + COMPANY-WISE LIVE PUNCH-IN / PUNCH-OUT / LATE -->
                <div class="col-12 col-lg-7">
                    <div class="exec-sec-card h-100">
                        <div class="exec-sec-head" onclick="toggleDashSection(this)">
                            <div class="min-w-0">
                                <div class="fw-bold text-dark d-flex align-items-center gap-2 flex-wrap"
                                    style="font-size: 13.5px;">
                                    <span><i class="fas fa-fingerprint text-primary me-2"></i>Staff Attendance &amp; Live
                                        Punch Board</span>
                                    <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary"
                                        style="font-size: 10px;" id="attEvalBadge">-</span>
                                </div>
                                <small class="text-muted d-none d-sm-block" style="font-size: 11px;">Range Present / Late
                                    / Absent / Leave + Company-wise Punch-In &amp; Punch-Out</small>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <a href="#" id="attMatrixBtn"
                                    class="btn btn-sm btn-outline-primary py-0 px-2 d-none d-sm-inline-flex align-items-center"
                                    style="font-size: 11px;" onclick="event.stopPropagation();"
                                    title="Open Full Attendance Matrix">
                                    <i class="fas fa-table me-1"></i>Matrix
                                </a>
                                <a href="#" id="attLeavesPageBtn"
                                    class="btn btn-sm btn-outline-warning text-dark py-0 px-2 d-none d-sm-inline-flex align-items-center"
                                    style="font-size: 11px;" onclick="event.stopPropagation();"
                                    title="Open Leave Applications">
                                    <i class="fas fa-calendar-minus me-1"></i>Leaves
                                </a>
                                <span class="exec-toggle-pill"><i class="fas fa-minus dash-acc-icon"></i></span>
                            </div>
                        </div>

                        <div class="exec-sec-body">
                            <!-- 4 Clickable Range Attendance KPIs -->
                            <div class="row g-2 mb-3">
                                <div class="col-3">
                                    <div class="att-stat-tile bg-success bg-opacity-10 border-success-subtle"
                                        onclick="openDashDrilldown('attendance_present')"
                                        title="Click to inspect Present Employees">
                                        <div class="att-stat-num text-success tabular-nums" id="attPresentEmp">0</div>
                                        <div class="att-stat-lbl text-success">Present</div>
                                        <div class="text-muted tabular-nums" style="font-size: 9.5px;"
                                            id="attPresentSub">0 days</div>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="att-stat-tile"
                                        style="background: rgba(234,88,12,0.10); border-color: rgba(234,88,12,0.28);"
                                        onclick="openDashDrilldown('attendance_late')"
                                        title="Click to inspect Late / Short-Hours Employees">
                                        <div class="att-stat-num tabular-nums" style="color: #C2410C;" id="attLateEmp">0
                                        </div>
                                        <div class="att-stat-lbl" style="color: #C2410C;">Late</div>
                                        <div class="text-muted tabular-nums" style="font-size: 9.5px;" id="attLateSub">0
                                            days</div>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="att-stat-tile bg-danger bg-opacity-10 border-danger-subtle"
                                        onclick="openDashDrilldown('attendance_absent')"
                                        title="Click to inspect Absent Employees">
                                        <div class="att-stat-num text-danger tabular-nums" id="attAbsentEmp">0</div>
                                        <div class="att-stat-lbl text-danger">Absent</div>
                                        <div class="text-muted tabular-nums" style="font-size: 9.5px;" id="attAbsentSub">
                                            0 days</div>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="att-stat-tile bg-warning bg-opacity-10 border-warning-subtle"
                                        onclick="openDashDrilldown('attendance_leave')"
                                        title="Click to inspect Employees on Approved Leave">
                                        <div class="att-stat-num text-warning-emphasis tabular-nums" id="attLeaveEmp">0
                                        </div>
                                        <div class="att-stat-lbl text-warning-emphasis">On Leave</div>
                                        <div class="text-muted tabular-nums" style="font-size: 9.5px;" id="attLeaveSub">0
                                            days</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Live Punch-In / Punch-Out / Late Board Filter Bar -->
                            <div
                                class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom">
                                <div class="d-flex align-items-center gap-1">
                                    <span class="badge bg-dark" style="font-size: 10px;"
                                        id="punchBoardDateBadge">Today</span>
                                    <span class="small fw-bold text-secondary">Company-Wise Punch Log</span>
                                </div>
                                <div class="d-flex flex-wrap gap-1" id="punchBoardFilterBar">
                                    <button type="button"
                                        class="btn btn-outline-secondary btn-sm punch-filter-btn active"
                                        data-pfilter="all">All</button>
                                    <button type="button"
                                        class="btn btn-outline-warning text-dark btn-sm punch-filter-btn"
                                        data-pfilter="LT">Late</button>
                                    <button type="button" class="btn btn-outline-success btn-sm punch-filter-btn"
                                        data-pfilter="P">Present</button>
                                    <button type="button" class="btn btn-outline-danger btn-sm punch-filter-btn"
                                        data-pfilter="A">Absent</button>
                                    <button type="button" class="btn btn-outline-info btn-sm punch-filter-btn"
                                        data-pfilter="L">Leave</button>
                                </div>
                            </div>

                            <!-- Company-Wise Scrollable Punch Container -->
                            <div id="todayPunchBoardContainer"
                                style="max-height: 295px; overflow-y: auto; padding-right: 2px;">
                                <div class="text-center text-muted small py-4">Loading attendance board...</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT: OCCASIONS & CELEBRATIONS (BIRTHDAY / WORK ANNIV / MARRIAGE ANNIV — ALL 8 ROLES) -->
                <div class="col-12 col-lg-5">
                    <div class="exec-sec-card h-100">
                        <div class="exec-sec-head" onclick="toggleDashSection(this)">
                            <div class="min-w-0">
                                <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 13.5px;">
                                    <span><i class="fas fa-cake-candles text-warning me-2"></i>Occasions &amp;
                                        Celebrations</span>
                                </div>
                                <small class="text-muted d-none d-sm-block" style="font-size: 11px;">Birthdays, Work &amp;
                                    Marriage Anniversaries (All Roles)</small>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2"
                                    style="font-size: 11px;"
                                    onclick="event.stopPropagation(); openDashDrilldown('occasions', { occasionScope: activeOccTab })">
                                    View All
                                </button>
                                <span class="exec-toggle-pill"><i class="fas fa-minus dash-acc-icon"></i></span>
                            </div>
                        </div>

                        <div class="exec-sec-body">
                            <!-- Today vs Selected Range Switch -->
                            <div
                                class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom">
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-primary active occ-tab-btn"
                                        data-occtab="today" style="font-size: 11px;">
                                        Today <span class="badge bg-warning text-dark ms-1"
                                            id="occTodayCountBadge">0</span>
                                    </button>
                                    <button type="button" class="btn btn-outline-primary occ-tab-btn"
                                        data-occtab="range" style="font-size: 11px;">
                                        Selected Range <span class="badge bg-secondary ms-1"
                                            id="occRangeCountBadge">0</span>
                                    </button>
                                </div>
                                <div class="d-flex gap-1" style="font-size: 10.5px;">
                                    <span class="badge bg-danger-subtle text-danger" title="Birthdays"><i
                                            class="fas fa-cake-candles me-1"></i><span id="occBdayCnt">0</span></span>
                                    <span class="badge bg-primary-subtle text-primary" title="Work Anniversaries"><i
                                            class="fas fa-award me-1"></i><span id="occWorkCnt">0</span></span>
                                    <span class="badge bg-warning-subtle text-warning-emphasis"
                                        title="Marriage Anniversaries"><i class="fas fa-ring me-1"></i><span
                                            id="occMarrCnt">0</span></span>
                                </div>
                            </div>

                            <!-- Occasions Feed List -->
                            <div id="occFeedContainer" style="max-height: 365px; overflow-y: auto; padding-right: 2px;">
                                <div class="text-center text-muted small py-4">Loading occasions...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. OPERATIONS STRIP: SITE VISITS + 11-MODULE CLICKABLE PENDING QUEUE -->
            <div class="row g-2 g-md-3 mb-2 mb-md-3">
                <!-- Site Visits Clickable Card -->
                <div class="col-12 col-lg-4">
                    <div class="exec-kpi" style="--kpi-accent: #0EA5E9;" onclick="openDashDrilldown('site_visits')"
                        title="Click to inspect Site Visits, Descriptions, Remarks & Photos">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <div class="exec-kpi-lbl d-flex align-items-center gap-1">
                                    <span>Site Visits (Selected Period)</span>
                                    <i class="fas fa-arrow-up-right-from-square kpi-drill-hint d-none d-md-inline"></i>
                                </div>
                                <div class="d-flex align-items-baseline gap-2 mt-1">
                                    <span class="exec-kpi-val tabular-nums" style="color: #0284C7;"
                                        id="kpiSvTotal">0</span>
                                    <span class="badge rounded-pill bg-info bg-opacity-10 text-info"
                                        style="font-size: 10.5px;">
                                        <i class="fas fa-camera me-1"></i><span id="kpiSvImagesCount">0</span> w/ Photos
                                    </span>
                                </div>
                            </div>
                            <div class="exec-kpi-icon" style="background: rgba(14,165,233,0.12); color: #0284C7;">
                                <i class="fas fa-map-location-dot"></i>
                            </div>
                        </div>
                        <div class="exec-kpi-foot flex-wrap">
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Appr: <strong
                                    id="kpiSvApproved">0</strong></span>
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Pend:
                                <strong id="kpiSvPending">0</strong></span>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Rej: <strong
                                    id="kpiSvRejected">0</strong></span>
                        </div>
                    </div>
                </div>

                <!-- 11-Module Clickable Pending Approvals Queue -->
                <div class="col-12 col-lg-8">
                    <div class="exec-kpi" style="--kpi-accent: #D69E2E; cursor: default;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="exec-kpi-lbl">
                                <i class="fas fa-clock text-warning me-1"></i>Pending Approvals Queue
                                <span class="text-muted fw-normal text-lowercase d-none d-sm-inline ms-1">(click any tile
                                    to review)</span>
                            </div>
                            <span class="badge rounded-pill bg-warning text-dark fw-bold px-2"
                                id="kpiPendingTotal">0</span>
                        </div>
                        <div class="pend-grid">
                            <div class="pend-tile" id="tilePendDv"
                                onclick="openDashDrilldown('expense', { onlyPending: true })"
                                title="View Pending Debit Vouchers">
                                <div class="pend-tile-num tabular-nums" id="pendDv">0</div>
                                <div class="pend-tile-lbl">DV</div>
                            </div>
                            <div class="pend-tile" id="tilePendRv"
                                onclick="openDashDrilldown('income', { onlyPending: true })"
                                title="View Pending Receipt Vouchers">
                                <div class="pend-tile-num tabular-nums" id="pendRv">0</div>
                                <div class="pend-tile-lbl">Recp</div>
                            </div>
                            <div class="pend-tile" id="tilePendBk"
                                onclick="openDashDrilldown('bookings', { onlyPending: true })"
                                title="View Pending Bookings">
                                <div class="pend-tile-num tabular-nums" id="pendBk">0</div>
                                <div class="pend-tile-lbl">Bkg</div>
                            </div>
                            <div class="pend-tile" id="tilePendSv"
                                onclick="openDashDrilldown('site_visits', { onlyPending: true })"
                                title="View Pending Site Visits">
                                <div class="pend-tile-num tabular-nums" id="pendSv">0</div>
                                <div class="pend-tile-lbl">Visits</div>
                            </div>
                            <div class="pend-tile" id="tilePendLv"
                                onclick="openDashDrilldown('leaves', { onlyPending: true })"
                                title="View Pending Leave Applications">
                                <div class="pend-tile-num tabular-nums" id="pendLv">0</div>
                                <div class="pend-tile-lbl">Leaves</div>
                            </div>
                            <div class="pend-tile" id="tilePendEmp"
                                onclick="openDashDrilldown('employees', { onlyPending: true })"
                                title="View Pending Employees">
                                <div class="pend-tile-num tabular-nums" id="pendEmp">0</div>
                                <div class="pend-tile-lbl">Staff</div>
                            </div>
                            <div class="pend-tile" id="tilePendMem"
                                onclick="openDashDrilldown('members', { onlyPending: true })"
                                title="View Pending Members">
                                <div class="pend-tile-num tabular-nums" id="pendMem">0</div>
                                <div class="pend-tile-lbl">Mem</div>
                            </div>
                            <div class="pend-tile" id="tilePendLo"
                                onclick="openDashDrilldown('landowners', { onlyPending: true })"
                                title="View Pending Landowners">
                                <div class="pend-tile-num tabular-nums" id="pendLo">0</div>
                                <div class="pend-tile-lbl">Land</div>
                            </div>
                            <div class="pend-tile" id="tilePendAg"
                                onclick="openDashDrilldown('agents', { onlyPending: true })" title="View Pending Agents">
                                <div class="pend-tile-num tabular-nums" id="pendAg">0</div>
                                <div class="pend-tile-lbl">Agent</div>
                            </div>
                            <div class="pend-tile" id="tilePendCust"
                                onclick="openDashDrilldown('customers', { onlyPending: true })"
                                title="View Pending Customers">
                                <div class="pend-tile-num tabular-nums" id="pendCust">0</div>
                                <div class="pend-tile-lbl">Cust</div>
                            </div>
                            <div class="pend-tile" id="tilePendVend"
                                onclick="openDashDrilldown('vendors', { onlyPending: true })"
                                title="View Pending Vendors">
                                <div class="pend-tile-num tabular-nums" id="pendVend">0</div>
                                <div class="pend-tile-lbl">Vend</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. DIRECTORY & NETWORK OVERVIEW (6 ENTITIES) -->
            <div class="exec-sec-card mb-2 mb-md-3">
                <div class="exec-sec-head" onclick="toggleDashSection(this)">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <i class="fas fa-address-book text-primary"></i>
                        <span class="fw-bold text-dark" style="font-size: 13px;">Stakeholders &amp; Network
                            Directory</span>
                        <small class="text-muted d-none d-md-inline" style="font-size: 11px;">(Active / Inactive / Pending
                            — Click any card for details)</small>
                    </div>
                    <span class="exec-toggle-pill"><i class="fas fa-minus dash-acc-icon"></i></span>
                </div>
                <div class="exec-sec-body py-2 py-md-3">
                    <div class="row g-2">
                        <div class="col-6 col-md-4 col-xl-2">
                            <div class="entity-card" onclick="openDashDrilldown('employees')">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="entity-card-icon bg-primary bg-opacity-10 text-primary"><i
                                                class="fas fa-users"></i></span>
                                        <span class="fw-bold text-dark small text-truncate">Staff</span>
                                    </div>
                                    <span class="badge rounded-pill bg-light text-dark border fw-bold tabular-nums"
                                        id="entEmpTotal">0</span>
                                </div>
                                <div class="entity-stat-line tabular-nums">
                                    <span class="text-success fw-bold" title="Active"><i class="fas fa-circle me-1"
                                            style="font-size:6px;"></i><span id="entEmpActive">0</span></span>
                                    <span class="text-secondary fw-semibold" title="Inactive">In: <span
                                            id="entEmpInactive">0</span></span>
                                    <span class="text-warning-emphasis fw-semibold" title="Pending">P: <span
                                            id="entEmpPending">0</span></span>
                                </div>
                                <div class="progress mt-2" style="height: 5px; background: #E2E8F0;">
                                    <div class="progress-bar bg-success" id="entEmpBar" style="width: 0%;"></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4 col-xl-2">
                            <div class="entity-card" onclick="openDashDrilldown('members')">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="entity-card-icon bg-warning bg-opacity-10 text-warning"><i
                                                class="fas fa-user-tie"></i></span>
                                        <span class="fw-bold text-dark small text-truncate">Members</span>
                                    </div>
                                    <span class="badge rounded-pill bg-light text-dark border fw-bold tabular-nums"
                                        id="entMemTotal">0</span>
                                </div>
                                <div class="entity-stat-line tabular-nums">
                                    <span class="text-success fw-bold" title="Active"><i class="fas fa-circle me-1"
                                            style="font-size:6px;"></i><span id="entMemActive">0</span></span>
                                    <span class="text-secondary fw-semibold" title="Inactive">In: <span
                                            id="entMemInactive">0</span></span>
                                    <span class="text-warning-emphasis fw-semibold" title="Pending">P: <span
                                            id="entMemPending">0</span></span>
                                </div>
                                <div class="progress mt-2" style="height: 5px; background: #E2E8F0;">
                                    <div class="progress-bar bg-primary" id="entMemBar" style="width: 0%;"></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4 col-xl-2">
                            <div class="entity-card" onclick="openDashDrilldown('customers')">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="entity-card-icon bg-success bg-opacity-10 text-success"><i
                                                class="fas fa-user-check"></i></span>
                                        <span class="fw-bold text-dark small text-truncate">Customers</span>
                                    </div>
                                    <span class="badge rounded-pill bg-light text-dark border fw-bold tabular-nums"
                                        id="entCustTotal">0</span>
                                </div>
                                <div class="entity-stat-line tabular-nums">
                                    <span class="text-success fw-bold" title="Active"><i class="fas fa-circle me-1"
                                            style="font-size:6px;"></i><span id="entCustActive">0</span></span>
                                    <span class="text-secondary fw-semibold" title="Inactive">In: <span
                                            id="entCustInactive">0</span></span>
                                    <span class="text-warning-emphasis fw-semibold" title="Pending">P: <span
                                            id="entCustPending">0</span></span>
                                </div>
                                <div class="progress mt-2" style="height: 5px; background: #E2E8F0;">
                                    <div class="progress-bar bg-success" id="entCustBar" style="width: 0%;"></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4 col-xl-2">
                            <div class="entity-card" onclick="openDashDrilldown('landowners')">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="entity-card-icon"
                                            style="background:rgba(139,92,246,0.12);color:#7C3AED;"><i
                                                class="fas fa-tractor"></i></span>
                                        <span class="fw-bold text-dark small text-truncate">Landowners</span>
                                    </div>
                                    <span class="badge rounded-pill bg-light text-dark border fw-bold tabular-nums"
                                        id="entLoTotal">0</span>
                                </div>
                                <div class="entity-stat-line tabular-nums">
                                    <span class="text-success fw-bold" title="Active"><i class="fas fa-circle me-1"
                                            style="font-size:6px;"></i><span id="entLoActive">0</span></span>
                                    <span class="text-secondary fw-semibold" title="Inactive">In: <span
                                            id="entLoInactive">0</span></span>
                                    <span class="text-warning-emphasis fw-semibold" title="Pending">P: <span
                                            id="entLoPending">0</span></span>
                                </div>
                                <div class="progress mt-2" style="height: 5px; background: #E2E8F0;">
                                    <div class="progress-bar" id="entLoBar" style="width: 0%; background:#7C3AED;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4 col-xl-2">
                            <div class="entity-card" onclick="openDashDrilldown('agents')">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="entity-card-icon bg-info bg-opacity-10 text-info"><i
                                                class="fas fa-handshake"></i></span>
                                        <span class="fw-bold text-dark small text-truncate">Agents</span>
                                    </div>
                                    <span class="badge rounded-pill bg-light text-dark border fw-bold tabular-nums"
                                        id="entAgTotal">0</span>
                                </div>
                                <div class="entity-stat-line tabular-nums">
                                    <span class="text-success fw-bold" title="Active"><i class="fas fa-circle me-1"
                                            style="font-size:6px;"></i><span id="entAgActive">0</span></span>
                                    <span class="text-secondary fw-semibold" title="Inactive">In: <span
                                            id="entAgInactive">0</span></span>
                                    <span class="text-warning-emphasis fw-semibold" title="Pending">P: <span
                                            id="entAgPending">0</span></span>
                                </div>
                                <div class="progress mt-2" style="height: 5px; background: #E2E8F0;">
                                    <div class="progress-bar bg-info" id="entAgBar" style="width: 0%;"></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4 col-xl-2">
                            <div class="entity-card" onclick="openDashDrilldown('vendors')">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="entity-card-icon bg-danger bg-opacity-10 text-danger"><i
                                                class="fas fa-truck-fast"></i></span>
                                        <span class="fw-bold text-dark small text-truncate">Vendors</span>
                                    </div>
                                    <span class="badge rounded-pill bg-light text-dark border fw-bold tabular-nums"
                                        id="entVendTotal">0</span>
                                </div>
                                <div class="entity-stat-line tabular-nums">
                                    <span class="text-success fw-bold" title="Active"><i class="fas fa-circle me-1"
                                            style="font-size:6px;"></i><span id="entVendActive">0</span></span>
                                    <span class="text-secondary fw-semibold" title="Inactive">In: <span
                                            id="entVendInactive">0</span></span>
                                    <span class="text-warning-emphasis fw-semibold" title="Pending">P: <span
                                            id="entVendPending">0</span></span>
                                </div>
                                <div class="progress mt-2" style="height: 5px; background: #E2E8F0;">
                                    <div class="progress-bar bg-danger" id="entVendBar" style="width: 0%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 7. BENTO CHARTS ROW 1 -->
            <div class="row g-2 g-md-3 mb-2 mb-md-3">
                <div class="col-12 col-lg-8">
                    <div class="exec-sec-card h-100">
                        <div class="exec-sec-head" onclick="toggleDashSection(this)">
                            <div class="min-w-0">
                                <div class="fw-bold text-dark" style="font-size: 13.5px;">
                                    <i class="fas fa-chart-column text-primary me-2"></i>Income vs Expense &amp; Net P/L
                                    Trend
                                </div>
                                <small class="text-muted d-none d-sm-block" style="font-size: 11px;"
                                    id="trendChartSubtitle">Period overview</small>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <span class="badge rounded-pill bg-light text-secondary border" style="font-size: 10.5px;"
                                    id="trendGranularityBadge">Monthly</span>
                                <span class="exec-toggle-pill"><i class="fas fa-minus dash-acc-icon"></i></span>
                            </div>
                        </div>
                        <div class="exec-sec-body">
                            <div style="position: relative; height: 280px;">
                                <canvas id="cashflowTrendChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-4">
                    <div class="exec-sec-card h-100">
                        <div class="exec-sec-head" onclick="toggleDashSection(this)">
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 13.5px;">
                                    <i class="fas fa-chart-pie text-warning me-2"></i>Income Mode Split
                                </div>
                                <small class="text-muted d-none d-sm-block" style="font-size: 11px;">Active Receipt
                                    Vouchers</small>
                            </div>
                            <span class="exec-toggle-pill"><i class="fas fa-minus dash-acc-icon"></i></span>
                        </div>
                        <div class="exec-sec-body d-flex flex-column justify-content-between">
                            <div style="position: relative; height: 170px;">
                                <canvas id="incomeModeChart"></canvas>
                            </div>
                            <div id="incomeModeEmpty" class="text-center text-muted small py-4 d-none">
                                No active receipts in selected period.
                            </div>
                            <div id="incomeModeLegendList" class="mt-2"></div>
                            <div id="incomeTypeBadges" class="d-flex flex-wrap gap-1 mt-2 pt-2 border-top"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 8. BENTO CHARTS ROW 2 -->
            <div class="row g-2 g-md-3 mb-2 mb-md-3">
                <div class="col-12 col-lg-6">
                    <div class="exec-sec-card h-100">
                        <div class="exec-sec-head" onclick="toggleDashSection(this)">
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 13.5px;">
                                    <i class="fas fa-layer-group text-danger me-2"></i>Top Expense Heads
                                </div>
                                <small class="text-muted d-none d-sm-block" style="font-size: 11px;">Click any head to
                                    view Debit Vouchers</small>
                            </div>
                            <span class="exec-toggle-pill"><i class="fas fa-minus dash-acc-icon"></i></span>
                        </div>
                        <div class="exec-sec-body" id="topExpenseHeadsList">
                            <div class="text-center text-muted small py-3">Loading...</div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="exec-sec-card h-100">
                        <div class="exec-sec-head" onclick="toggleDashSection(this)">
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 13.5px;">
                                    <i class="fas fa-house-chimney text-primary me-2"></i>Bookings &amp; Site Visits
                                    Activity
                                </div>
                                <small class="text-muted d-none d-sm-block" style="font-size: 11px;">Booking status &amp;
                                    field visit velocity</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary"
                                    style="font-size: 10.5px;" id="bkUnitsBadge">0 Units</span>
                                <span class="exec-toggle-pill"><i class="fas fa-minus dash-acc-icon"></i></span>
                            </div>
                        </div>
                        <div class="exec-sec-body">
                            <div class="row g-2 mb-3">
                                <div class="col-4">
                                    <div class="p-2 rounded-3 bg-success bg-opacity-10 text-center">
                                        <div class="fw-bold fs-5 text-success tabular-nums lh-1" id="bkConfirmedNum">0
                                        </div>
                                        <div class="text-muted fw-semibold mt-1" style="font-size: 10.5px;">Confirmed
                                        </div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2 rounded-3 bg-warning bg-opacity-10 text-center">
                                        <div class="fw-bold fs-5 text-warning tabular-nums lh-1" id="bkPendingNum">0</div>
                                        <div class="text-muted fw-semibold mt-1" style="font-size: 10.5px;">Pending</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2 rounded-3 bg-danger bg-opacity-10 text-center">
                                        <div class="fw-bold fs-5 text-danger tabular-nums lh-1" id="bkCancelledNum">0
                                        </div>
                                        <div class="text-muted fw-semibold mt-1" style="font-size: 10.5px;">Cancelled
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div style="position: relative; height: 155px;">
                                <canvas id="bookingTrendChart"></canvas>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top text-muted"
                                style="font-size: 11.5px;">
                                <span>Allotment: <strong class="text-dark" id="bkAllotmentNum">0</strong></span>
                                <span>Token: <strong class="text-dark" id="bkTokenNum">0</strong></span>
                                <span>Area: <strong class="text-dark" id="bkAreaFooter">0 SqFt</strong></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 9. COMPANY-WISE P&L BREAKDOWN -->
            <div class="exec-sec-card mb-3 d-none" id="companyBreakdownCard">
                <div class="exec-sec-head" onclick="toggleDashSection(this)">
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 13.5px;">
                            <i class="fas fa-sitemap text-primary me-2"></i>Company-Wise Profit, Loss &amp; Bookings
                        </div>
                        <small class="text-muted d-none d-sm-block" style="font-size: 11px;">Click any company row to
                            filter the entire dashboard</small>
                    </div>
                    <span class="exec-toggle-pill"><i class="fas fa-minus dash-acc-icon"></i></span>
                </div>
                <div class="exec-sec-body p-2 p-md-3">
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover align-middle mb-0 dd-table">
                            <thead>
                                <tr>
                                    <th>Company</th>
                                    <th class="text-end">Income (₹)</th>
                                    <th class="text-end">Expense (₹)</th>
                                    <th class="text-end">Net P / L (₹)</th>
                                    <th class="text-center">Bookings</th>
                                    <th class="text-end">Booking Value (₹)</th>
                                </tr>
                            </thead>
                            <tbody id="companyBreakdownBody"></tbody>
                        </table>
                    </div>
                    <div class="d-md-none" id="companyBreakdownMobile"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 1: UNIVERSAL INTERACTIVE DRILLDOWN MODAL (ALL 15 TYPES)             -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="dashDrilldownModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header py-2 px-3 text-white" style="background: #1A365D;">
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center gap-2">
                            <h6 class="modal-title fw-bold mb-0 text-truncate" id="ddModalTitle">Details</h6>
                            <span class="badge bg-warning text-dark d-none" style="font-size:10px;"
                                id="ddPendingBadge">PENDING ONLY</span>
                        </div>
                        <small class="text-white-50 d-block text-truncate" style="font-size: 11px;"
                            id="ddModalSubtitle">-</small>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0 ms-2">
                        <a href="#" id="ddQuickCreateBtn" class="btn btn-sm fw-bold px-2 py-1 d-none"
                            style="background:#D69E2E;color:#1A202C;" title="Open / Create">
                            <i class="fas fa-external-link-alt"></i><span class="d-none d-sm-inline ms-1"
                                id="ddQuickCreateText">Open</span>
                        </a>
                        <button type="button" class="btn-close btn-close-white shadow-none ms-1"
                            data-bs-dismiss="modal"></button>
                    </div>
                </div>

                <div
                    class="bg-light border-bottom px-2 px-md-3 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="input-group input-group-sm flex-grow-1" style="max-width: 340px;">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i
                                class="fas fa-search"></i></span>
                        <input type="text" id="ddSearchInput" class="form-control border-start-0 ps-0"
                            placeholder="Search inside list...">
                    </div>
                    <div class="btn-group btn-group-sm d-none" id="ddModeFilterGroup">
                        <button type="button" class="btn btn-outline-secondary active dd-mode-btn"
                            data-mode="all">All</button>
                        <button type="button" class="btn btn-outline-success dd-mode-btn" data-mode="cash">Cash</button>
                        <button type="button" class="btn btn-outline-primary dd-mode-btn" data-mode="bank">Bank</button>
                    </div>
                    <div class="btn-group btn-group-sm d-none" id="ddStatusFilterGroup">
                        <button type="button" class="btn btn-outline-secondary active dd-status-btn"
                            data-st="all">All</button>
                        <button type="button" class="btn btn-outline-success dd-status-btn"
                            data-st="active">Active</button>
                        <button type="button" class="btn btn-outline-warning dd-status-btn"
                            data-st="pending">Pending</button>
                        <button type="button" class="btn btn-outline-danger dd-status-btn"
                            data-st="inactive">Inactive</button>
                    </div>
                    <div class="btn-group btn-group-sm d-none" id="ddOccFilterGroup">
                        <button type="button" class="btn btn-outline-secondary active dd-occ-btn"
                            data-occ="all">All</button>
                        <button type="button" class="btn btn-outline-danger dd-occ-btn"
                            data-occ="birthday">Birthday</button>
                        <button type="button" class="btn btn-outline-primary dd-occ-btn"
                            data-occ="work_anniversary">Work</button>
                        <button type="button" class="btn btn-outline-warning text-dark dd-occ-btn"
                            data-occ="marriage_anniversary">Marriage</button>
                    </div>
                </div>

                <div class="modal-body p-2 p-md-3 bg-light" id="ddModalBody" style="min-height: 320px;">
                    <div class="text-center py-5 text-muted">
                        <div class="spinner-border text-primary mb-2"></div>
                        <div class="small">Loading records...</div>
                    </div>
                </div>

                <div
                    class="modal-footer bg-dark text-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2 small tabular-nums" id="ddFooterSummary">
                        <span class="badge bg-primary">0 Records</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-light fw-bold px-3"
                        data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 2: LEAVE APPLICATION DETAIL MODAL + DIRECT REDIRECT                 -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="dashLeaveDetailModal" tabindex="-1" aria-hidden="true" style="z-index: 1068;">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header py-2 px-3 text-white" style="background: #1A365D;">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-calendar-minus text-warning me-2"></i>Leave
                        Application Details</h6>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light p-3" id="lvDetailModalBody"></div>
                <div class="modal-footer bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                    <a href="#" id="lvRedirectPageBtn" class="btn btn-sm btn-primary fw-semibold">
                        <i class="fas fa-external-link-alt me-1"></i>Open Leave Applications Page
                    </a>
                    <button type="button" class="btn btn-sm btn-secondary fw-semibold px-3"
                        data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 3: SITE VISIT DETAIL + DESCRIPTION, REMARKS & PHOTO GALLERY         -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="dashSiteVisitDetailModal" tabindex="-1" aria-hidden="true" style="z-index: 1068;">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header py-2 px-3 text-white" style="background: #1A365D;">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-map-location-dot text-warning me-2"></i>Site
                        Visit Details</h6>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light p-3" id="svDetailModalBody"></div>
                <div class="modal-footer bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                    <a href="#" id="svOpenFullModuleLink" class="btn btn-sm btn-outline-primary fw-semibold">
                        <i class="fas fa-external-link-alt me-1"></i>Open Site Visits
                    </a>
                    <button type="button" class="btn btn-sm btn-secondary fw-semibold px-3"
                        data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 4: PHOTO LIGHTBOX MODAL                                             -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="dashImageLightboxModal" tabindex="-1" aria-hidden="true" style="z-index: 1080;">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-dark border-0 shadow-lg">
                <div class="modal-header border-secondary py-2 px-3 text-white">
                    <h6 class="modal-title small fw-bold mb-0"><i class="fas fa-image text-warning me-2"></i>Site Visit
                        Photo</h6>
                    <div class="d-flex align-items-center gap-2">
                        <a id="lightboxDownloadLink" href="#" target="_blank"
                            class="btn btn-sm btn-outline-light py-0 px-2" title="Open Original">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                        <button type="button" class="btn-close btn-close-white shadow-none"
                            data-bs-dismiss="modal"></button>
                    </div>
                </div>
                <div class="modal-body p-2 text-center bg-black">
                    <img id="lightboxImgEl" src="" alt="Site Visit Photo"
                        style="max-width: 100%; max-height: 78vh; border-radius: 6px; object-fit: contain;">
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 5: RECEIPT / DEBIT VOUCHER VIEW & PRINT PREVIEW IFRAME MODAL        -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="dashPreviewModal" tabindex="-1" aria-hidden="true" style="z-index: 1065;">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg overflow-hidden">
                <div class="modal-header bg-dark text-white py-2 px-3">
                    <h6 class="modal-title fw-bold mb-0 text-truncate" id="dashPreviewTitle">
                        <i class="fas fa-file-invoice me-2 text-warning"></i>Voucher Preview
                    </h6>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0 bg-light position-relative" style="height: 75vh; min-height: 400px;">
                    <div id="dashPreviewLoader"
                        class="position-absolute top-50 start-50 translate-middle text-center text-muted">
                        <div class="spinner-border text-primary mb-2"></div>
                        <div class="small fw-semibold">Loading preview...</div>
                    </div>
                    <iframe id="dashPreviewFrame" src="about:blank"
                        style="width:100%;height:100%;border:0;background:#fff;position:relative;z-index:1;"
                        onload="var el=document.getElementById('dashPreviewLoader');if(el)el.style.display='none';"></iframe>
                </div>
                <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                    <button type="button" id="btnPreviewPrint" class="btn btn-dark btn-sm fw-semibold"
                        onclick="printActivePreview()">
                        <i class="fas fa-print me-1"></i>Print
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" id="btnPreviewEdit"
                            class="btn btn-primary btn-sm fw-semibold px-3 d-none" onclick="editActivePreview()">
                            <i class="fas fa-edit me-1"></i>Edit
                        </button>
                        <button type="button" class="btn btn-secondary btn-sm fw-semibold px-3"
                            data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 6: INLINE EDIT RECEIPT MODAL                                        -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="dashEditReceiptModal" tabindex="-1" aria-hidden="true" style="z-index: 1070;">
        <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-primary border-2 shadow-lg">
                <form id="dashEditReceiptForm">
                    <div class="modal-header bg-primary text-white py-2 px-3">
                        <h6 class="modal-title fw-bold mb-0"><i class="fas fa-edit me-2"></i>Update Receipt Voucher</h6>
                        <button type="button" class="btn-close btn-close-white shadow-none"
                            data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body bg-light p-3">
                        <input type="hidden" id="der_id" name="receipt_id">
                        <div class="row g-2 mb-3 pb-2 border-bottom">
                            <div class="col-6 col-md-3"><label
                                    class="small fw-bold text-secondary">Company</label><input type="text"
                                    id="der_company" class="form-control form-control-sm bg-white" readonly></div>
                            <div class="col-6 col-md-3"><label
                                    class="small fw-bold text-secondary">Customer</label><input type="text"
                                    id="der_customer" class="form-control form-control-sm bg-white fw-bold text-primary"
                                    readonly></div>
                            <div class="col-6 col-md-3"><label class="small fw-bold text-secondary">Type</label><input
                                    type="text" id="der_type"
                                    class="form-control form-control-sm bg-white fw-bold" readonly></div>
                            <div class="col-6 col-md-3"><label class="small fw-bold text-secondary">Booking
                                    No</label><input type="text" id="der_booking"
                                    class="form-control form-control-sm bg-white" readonly></div>
                        </div>

                        <div class="row g-2">
                            <div class="col-6 col-md-3"><label class="small fw-bold text-success">Amount (₹)
                                    *</label><input type="number" id="der_amount" name="amount"
                                    class="form-control form-control-sm fw-bold border-success text-success"
                                    step="0.01" required></div>
                            <div class="col-6 col-md-3"><label class="small fw-bold text-info">Receipt No.</label><input
                                    type="number" id="der_receipt_no" name="receipt_no"
                                    class="form-control form-control-sm fw-bold border-info"></div>
                            <div class="col-6 col-md-3"><label class="small fw-bold text-info">Admission
                                    No.</label><input type="number" id="der_admission_no" name="admission_no"
                                    class="form-control form-control-sm fw-bold border-info"></div>
                            <div class="col-6 col-md-3"><label class="small fw-bold text-warning">Passbook
                                    No.</label><input type="text" id="der_passbook_no" name="passbook_no"
                                    class="form-control form-control-sm fw-bold border-warning"></div>
                            <div class="col-6 col-md-4"><label class="small fw-bold">Receipt Date *</label><input
                                    type="date" id="der_date" name="receipt_date"
                                    class="form-control form-control-sm fw-bold" required></div>
                            <div class="col-6 col-md-4">
                                <label class="small fw-bold">Payment Mode *</label>
                                <select id="der_mode" name="payment_mode" class="form-select form-select-sm fw-bold"
                                    required>
                                    <option value="Cash">Cash</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="NEFT">NEFT</option>
                                    <option value="RTGS">RTGS</option>
                                    <option value="IMPS">IMPS</option>
                                    <option value="UPI">UPI</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-4 der-bank-field d-none"><label class="small fw-bold">Sender
                                    Bank</label><input type="text" id="der_sender_bank" name="sender_bank"
                                    class="form-control form-control-sm"></div>
                            <div class="col-6 col-md-4 der-bank-field d-none"><label class="small fw-bold">Receiver
                                    Bank</label><input type="text" id="der_bank_name" name="bank_name"
                                    class="form-control form-control-sm" list="dash_ceo_banks_list"><datalist
                                    id="dash_ceo_banks_list"></datalist></div>
                            <div class="col-6 col-md-4 der-bank-field d-none"><label class="small fw-bold">Trxn / Cheque
                                    No.</label><input type="text" id="der_chq_no" name="chq_no"
                                    class="form-control form-control-sm"></div>
                            <div class="col-6 col-md-4 der-bank-field d-none"><label class="small fw-bold">Trxn
                                    Date</label><input type="date" id="der_chq_date" name="chq_date"
                                    class="form-control form-control-sm"></div>
                        </div>
                    </div>
                    <div class="modal-footer bg-white py-2 px-3">
                        <button type="button" class="btn btn-sm btn-outline-secondary fw-bold"
                            data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-sm btn-primary fw-bold px-4"
                            id="btnDashUpdateReceipt"><i class="fas fa-save me-1"></i>Update Receipt</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- EXACT DEBIT VOUCHER EDIT MODAL PARTIAL -->
    @include('admin.ledger_register.partials.exact_dv_edit_modal')
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function() {
            'use strict';

            const portal = window.location.pathname.split('/')[1] || 'admin';
            const apiToken = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || localStorage
                .getItem('token') || '';
            const reqHeaders = apiToken ? {
                'Authorization': 'Bearer ' + apiToken
            } : {};

            // PJAX-safe globals (never throws Identifier already declared)
            window.currentPortal = portal;
            window.token = apiToken;
            window.authHeaders = reqHeaders;
            window.activeOccTab = 'today';

            function ensureChartJs(cb) {
                if (typeof window.Chart !== 'undefined') {
                    cb();
                    return;
                }
                const existing = document.querySelector('script[data-exec-chartjs="1"]');
                if (existing) {
                    existing.addEventListener('load', cb, {
                        once: true
                    });
                    return;
                }
                const s = document.createElement('script');
                s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
                s.setAttribute('data-exec-chartjs', '1');
                s.onload = cb;
                document.head.appendChild(s);
            }

            function bootExecutiveDashboard($) {
                if (!$('#execDashboardRoot').length) return;

                const loginUrl = portal === 'ceo' ? '/ceo/login' : (portal === 'director' ? '/director/login' :
                    '/admin/login');
                if (!apiToken) {
                    window.location.href = loginUrl;
                    return;
                }

                $(document).off('.execDash');

                // Portal-scoped links
                $('#quickCreateReceiptLink').attr('href', `/${portal}/payments/collect`);
                $('#quickCreateDvLink').attr('href', `/${portal}/debit-vouchers`);
                $('#quickCreateBookingLink').attr('href', `/${portal}/bookings/create`);
                $('#quickCreateSiteVisitLink').attr('href', `/${portal}/site-visits`);
                $('#quickAttendanceLink, #attMatrixBtn').attr('href', `/${portal}/attendance`);
                $('#quickLeaveAppsLink, #attLeavesPageBtn').attr('href', `/${portal}/leave-applications`);
                $('#svOpenFullModuleLink').attr('href', `/${portal}/site-visits`);

                $.get('/api/v1/bank-details/ceo-banks?member_id=CEO-01', function(res) {
                    if (res && res.status === 'success' && Array.isArray(res.data)) {
                        $('#dash_ceo_banks_list').html(res.data.map(b => `<option value="${b.bank_name}">`)
                            .join(''));
                    }
                });

                let allBranchesCache = [];
                let activeXhr = null;
                let punchBoardCache = null;
                let activePunchFilter = 'all';
                let occasionsCache = null;
                let ddState = {
                    type: '',
                    headCode: '',
                    onlyPending: false,
                    occasionScope: 'range',
                    isSingleDay: false,
                    rows: [],
                    actions: {},
                    mode: 'all',
                    status: 'all',
                    occType: 'all'
                };
                let previewState = {
                    source: '',
                    id: null
                };

                window._dashCharts = window._dashCharts || {};

                const escHtml = (v) => $('<div>').text(v === null || v === undefined ? '' : String(v)).html();
                const escAttr = (v) => String(v === null || v === undefined ? '' : v).replace(/\\/g, '\\\\').replace(
                    /'/g, "\\'").replace(/"/g, '&quot;');
                const pad2 = (n) => String(n).padStart(2, '0');

                const fmtINR = (val) => {
                    const num = Number(val || 0);
                    const sign = num < 0 ? '-' : '';
                    const abs = Math.abs(num);
                    return sign + '₹' + abs.toLocaleString('en-IN', {
                        minimumFractionDigits: abs % 1 === 0 ? 0 : 2,
                        maximumFractionDigits: 2
                    });
                };

                const fmtCompactINR = (val) => {
                    const num = Number(val || 0);
                    const abs = Math.abs(num);
                    const sign = num < 0 ? '-' : '';
                    if (abs >= 10000000) return sign + '₹' + (abs / 10000000).toFixed(2) + ' Cr';
                    if (abs >= 100000) return sign + '₹' + (abs / 100000).toFixed(2) + ' L';
                    if (abs >= 1000) return sign + '₹' + (abs / 1000).toFixed(1) + ' K';
                    return sign + '₹' + abs.toFixed(0);
                };

                const statusBadge = (st) => {
                    const s = String(st || 'pending').toLowerCase();
                    if (['active', 'approved', 'confirmed'].includes(s)) {
                        return `<span class="badge bg-success-subtle text-success border border-success" style="font-size:10px;">${s.toUpperCase()}</span>`;
                    }
                    if (['cancelled', 'rejected', 'inactive', 'terminated', 'resigned', 'transferred'].includes(
                            s)) {
                        return `<span class="badge bg-danger-subtle text-danger border border-danger" style="font-size:10px;">${s.toUpperCase()}</span>`;
                    }
                    return `<span class="badge bg-warning-subtle text-warning border border-warning" style="font-size:10px;">${s.toUpperCase()}</span>`;
                };

                const attStatusBadge = (st) => {
                    const s = String(st || 'N/A').toUpperCase();
                    if (s === 'P' || s === 'ED')
                        return `<span class="badge bg-success" style="font-size:10px;">${s === 'ED' ? 'EXTRA' : 'PRESENT'}</span>`;
                    if (s === 'LT')
                        return `<span class="badge text-white" style="background:#EA580C;font-size:10px;">LATE</span>`;
                    if (s === 'A') return `<span class="badge bg-danger" style="font-size:10px;">ABSENT</span>`;
                    if (s === 'L' || s === 'SL')
                        return `<span class="badge bg-warning text-dark" style="font-size:10px;">${s === 'SL' ? 'SHORT LV' : 'LEAVE'}</span>`;
                    if (s === 'HD')
                        return `<span class="badge bg-info text-dark" style="font-size:10px;">HALF DAY</span>`;
                    if (s === 'OD') return `<span class="badge bg-primary" style="font-size:10px;">ON DUTY</span>`;
                    if (s === 'WO' || s === 'HO')
                        return `<span class="badge bg-secondary" style="font-size:10px;">${s}</span>`;
                    return `<span class="badge bg-light text-dark border" style="font-size:10px;">${escHtml(s)}</span>`;
                };

                const occStyleMeta = (key) => {
                    if (key === 'birthday') return {
                        icon: 'fa-cake-candles',
                        bg: 'rgba(220,38,38,0.12)',
                        color: '#DC2626',
                        badge: 'bg-danger-subtle text-danger border-danger-subtle'
                    };
                    if (key === 'work_anniversary') return {
                        icon: 'fa-award',
                        bg: 'rgba(37,99,235,0.12)',
                        color: '#1D4ED8',
                        badge: 'bg-primary-subtle text-primary border-primary-subtle'
                    };
                    return {
                        icon: 'fa-ring',
                        bg: 'rgba(217,119,6,0.14)',
                        color: '#B45309',
                        badge: 'bg-warning-subtle text-warning-emphasis border-warning-subtle'
                    };
                };

                const roleBadgeHtml = (role) => {
                    const map = {
                        Employee: 'bg-primary-subtle text-primary',
                        Member: 'bg-warning-subtle text-warning-emphasis',
                        Customer: 'bg-success-subtle text-success',
                        Landowner: 'bg-purple-subtle text-dark border',
                        Agent: 'bg-info-subtle text-info',
                        Vendor: 'bg-danger-subtle text-danger',
                        Director: 'bg-dark text-white',
                        CEO: 'bg-dark text-warning'
                    };
                    return `<span class="badge ${map[role] || 'bg-light text-dark border'}" style="font-size:9.5px;">${escHtml(role)}</span>`;
                };

                const destroyChart = (key) => {
                    if (window._dashCharts[key]) {
                        try {
                            window._dashCharts[key].destroy();
                        } catch (e) {}
                        window._dashCharts[key] = null;
                    }
                };

                // Expand / Collapse Helpers
                window.toggleDashSection = function(headEl) {
                    const $body = $(headEl).next('.exec-sec-body');
                    const $icon = $(headEl).find('.dash-acc-icon').first();
                    if ($body.is(':visible')) {
                        $body.slideUp(150);
                        $icon.removeClass('fa-minus').addClass('fa-plus');
                    } else {
                        $body.slideDown(150);
                        $icon.removeClass('fa-plus').addClass('fa-minus');
                    }
                };

                window.toggleDdCard = function(headEl) {
                    const $body = $(headEl).next('.dd-m-body');
                    const $icon = $(headEl).find('.dd-acc-icon').first();
                    if ($body.is(':visible')) {
                        $body.slideUp(140);
                        $icon.removeClass('fa-minus').addClass('fa-plus');
                    } else {
                        $body.slideDown(140);
                        $icon.removeClass('fa-plus').addClass('fa-minus');
                    }
                };

                window.togglePunchComp = function(headEl) {
                    const $body = $(headEl).next('.punch-comp-body');
                    const $icon = $(headEl).find('.pc-acc-icon').first();
                    if ($body.is(':visible')) {
                        $body.slideUp(140);
                        $icon.removeClass('fa-minus').addClass('fa-plus');
                    } else {
                        $body.slideDown(140);
                        $icon.removeClass('fa-plus').addClass('fa-minus');
                    }
                };

                $('#btnMobileFilterToggle').on('click', function() {
                    $('#dashFilterCollapse').toggleClass('d-none');
                    $(this).toggleClass('text-warning');
                });

                $('#btnToggleAllDashSections').on('click', function() {
                    const isExp = $(this).attr('data-expanded') === '1';
                    if (isExp) {
                        $('.exec-sec-body').slideUp(150);
                        $('.dash-acc-icon').removeClass('fa-minus').addClass('fa-plus');
                        $(this).attr('data-expanded', '0').html('<i class="fas fa-expand-alt"></i>');
                    } else {
                        $('.exec-sec-body').slideDown(150);
                        $('.dash-acc-icon').removeClass('fa-plus').addClass('fa-minus');
                        $(this).attr('data-expanded', '1').html('<i class="fas fa-compress-alt"></i>');
                    }
                });

                const populateBranches = (selectedCompanyId) => {
                    const $br = $('#dashBranchFilter');
                    const prevVal = $br.val();
                    let html = '<option value="all">All Branches</option><option value="HO">Head Office</option>';
                    const filtered = (selectedCompanyId && selectedCompanyId !== 'all') ?
                        allBranchesCache.filter(b => String(b.company_id) === String(selectedCompanyId)) :
                        allBranchesCache;
                    filtered.forEach(b => {
                        html += `<option value="${b.id}">${escHtml(b.branch_name)}</option>`;
                    });
                    $br.html(html);
                    $br.val($br.find(`option[value="${prevVal}"]`).length ? prevVal : 'all');
                };

                const buildFilterParams = () => ({
                    company_id: $('#dashCompanyFilter').val() || 'all',
                    branch_id: $('#dashBranchFilter').val() || 'all',
                    filter_mode: $('input[name="dashFilterMode"]:checked').val() || 'month_range',
                    start_month: $('#dashStartMonth').val() || '',
                    end_month: $('#dashEndMonth').val() || '',
                    start_date: $('#dashStartDate').val() || '',
                    end_date: $('#dashEndDate').val() || ''
                });

                const setEntityCard = (prefix, stats) => {
                    const s = stats || {
                        total: 0,
                        active: 0,
                        inactive: 0,
                        pending: 0
                    };
                    const pct = s.total > 0 ? Math.round((s.active / s.total) * 100) : 0;
                    $(`#ent${prefix}Total`).text(s.total);
                    $(`#ent${prefix}Active`).text(s.active);
                    $(`#ent${prefix}Inactive`).text(s.inactive);
                    $(`#ent${prefix}Pending`).text(s.pending);
                    $(`#ent${prefix}Bar`).css('width', pct + '%');
                };

                // ============================================================
                // COMPANY-WISE LIVE PUNCH-IN / PUNCH-OUT / LATE BOARD RENDERER
                // ============================================================
                const renderTodayPunchBoard = () => {
                    const $box = $('#todayPunchBoardContainer');
                    if (!punchBoardCache || !Array.isArray(punchBoardCache.companies) || punchBoardCache.companies
                        .length === 0) {
                        $box.html(
                            '<div class="text-center text-muted small py-4"><i class="fas fa-user-clock fa-lg mb-1 opacity-50 d-block"></i>No attendance records for this date.</div>'
                        );
                        return;
                    }

                    $('#punchBoardDateBadge').text((punchBoardCache.is_today ? 'Today • ' : '') + punchBoardCache
                        .date_label);

                    let renderedCount = 0;
                    const htmlParts = [];

                    punchBoardCache.companies.forEach((comp, cIdx) => {
                        const filteredRows = (comp.rows || []).filter(r => {
                            if (activePunchFilter === 'all') return true;
                            if (activePunchFilter === 'P') return ['P', 'LT', 'ED', 'OD'].includes(r
                                .status);
                            if (activePunchFilter === 'LT') return r.status === 'LT';
                            if (activePunchFilter === 'A') return r.status === 'A';
                            if (activePunchFilter === 'L') return ['L', 'SL'].includes(r.status);
                            return true;
                        });

                        if (filteredRows.length === 0) return;
                        renderedCount += filteredRows.length;

                        const isOpenByDefault = cIdx < 2 || activePunchFilter !== 'all';

                        const desktopRows = filteredRows.map(r => `
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark">${escHtml(r.name)}</div>
                            <small class="text-muted">${escHtml(r.code)} &bull; ${escHtml(r.branch_name)}</small>
                        </td>
                        <td class="text-center text-nowrap"><span class="punch-time-chip ${r.status === 'LT' ? 'bg-warning-subtle text-danger' : ''}">${escHtml(r.in_time)}</span></td>
                        <td class="text-center text-nowrap"><span class="punch-time-chip">${escHtml(r.out_time)}</span></td>
                        <td class="text-center text-nowrap">${attStatusBadge(r.status)}</td>
                        <td class="small text-muted">${escHtml(r.remark || '-')}</td>
                    </tr>`).join('');

                        const mobileRows = filteredRows.map(r => `
                    <div class="punch-row-item">
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold text-dark text-truncate">${escHtml(r.name)}</div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                <span class="punch-time-chip"><i class="fas fa-sign-in-alt text-success me-1"></i>${escHtml(r.in_time)}</span>
                                <span class="punch-time-chip"><i class="fas fa-sign-out-alt text-danger me-1"></i>${escHtml(r.out_time)}</span>
                                <small class="text-muted">${escHtml(r.branch_name)}</small>
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            ${attStatusBadge(r.status)}
                            ${r.remark ? `<div class="text-muted text-truncate" style="font-size:9.5px;max-width:95px;" title="${escHtml(r.remark)}">${escHtml(r.remark)}</div>` : ''}
                        </div>
                    </div>`).join('');

                        htmlParts.push(`
                    <div class="punch-comp-box">
                        <div class="punch-comp-head" onclick="togglePunchComp(this)">
                            <div class="min-w-0">
                                <span class="fw-bold text-dark" style="font-size:12px;">${escHtml(comp.company_name)}</span>
                                ${comp.company_code ? `<small class="text-muted ms-1">(${escHtml(comp.company_code)})</small>` : ''}
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <span class="badge bg-success-subtle text-success" style="font-size:9.5px;">P:${comp.present}</span>
                                ${comp.late > 0 ? `<span class="badge text-white" style="background:#EA580C;font-size:9.5px;">LT:${comp.late}</span>` : ''}
                                ${comp.absent > 0 ? `<span class="badge bg-danger-subtle text-danger" style="font-size:9.5px;">A:${comp.absent}</span>` : ''}
                                ${comp.leave > 0 ? `<span class="badge bg-warning-subtle text-warning-emphasis" style="font-size:9.5px;">L:${comp.leave}</span>` : ''}
                                <span class="exec-toggle-pill"><i class="fas fa-${isOpenByDefault ? 'minus' : 'plus'} pc-acc-icon"></i></span>
                            </div>
                        </div>
                        <div class="punch-comp-body" style="display:${isOpenByDefault ? 'block' : 'none'};">
                            <div class="table-responsive d-none d-sm-block">
                                <table class="table table-sm table-hover mb-0" style="font-size:11.5px;">
                                    <thead class="table-light">
                                        <tr><th>Employee</th><th class="text-center">Punch In</th><th class="text-center">Punch Out</th><th class="text-center">Status</th><th>Remark</th></tr>
                                    </thead>
                                    <tbody>${desktopRows}</tbody>
                                </table>
                            </div>
                            <div class="d-sm-none">${mobileRows}</div>
                        </div>
                    </div>`);
                    });

                    if (renderedCount === 0) {
                        $box.html(
                            '<div class="text-center text-muted small py-4">No employees match this filter.</div>'
                        );
                    } else {
                        $box.html(htmlParts.join(''));
                    }
                };

                // ============================================================
                // OCCASIONS / CELEBRATIONS FEED RENDERER
                // ============================================================
                const renderOccasionsFeed = () => {
                    const $box = $('#occFeedContainer');
                    if (!occasionsCache) {
                        $box.html('<div class="text-center text-muted small py-4">No occasions found.</div>');
                        return;
                    }

                    const items = (window.activeOccTab === 'today') ?
                        (occasionsCache.today_items || []) :
                        (occasionsCache.range_items || []);

                    if (items.length === 0) {
                        const msg = window.activeOccTab === 'today' ?
                            `No Birthdays or Anniversaries today (${escHtml(occasionsCache.today_label || '')}).` :
                            'No Birthdays or Anniversaries in selected date range.';
                        $box.html(
                            `<div class="text-center text-muted small py-4"><i class="fas fa-champagne-glasses fa-lg mb-2 opacity-50 d-block"></i>${msg}</div>`
                        );
                        return;
                    }

                    $box.html(items.map(it => {
                        const meta = occStyleMeta(it.occasion_key);
                        const yrTxt = it.years > 0 ? ` (${it.years} yr${it.years > 1 ? 's' : ''})` : '';
                        const cleanPhone = String(it.mobile || '').replace(/\D/g, '');
                        const phoneLink = cleanPhone.length >= 10 ?
                            `<a href="tel:${cleanPhone}" class="btn btn-light border btn-sm py-0 px-1 text-success" title="Call ${escHtml(it.mobile)}"><i class="fas fa-phone" style="font-size:10px;"></i></a>` :
                            '';

                        return `
                    <div class="occ-item ${it.is_today ? 'is-today' : ''}">
                        <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                            <span class="occ-icon-circle" style="background:${meta.bg};color:${meta.color};">
                                <i class="fas ${meta.icon}"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="fw-bold text-dark text-truncate" style="font-size:12px;">${escHtml(it.name)}</span>
                                    ${roleBadgeHtml(it.role)}
                                    ${it.is_today ? '<span class="badge bg-warning text-dark" style="font-size:9px;">TODAY</span>' : ''}
                                </div>
                                <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                    <span class="badge border ${meta.badge}" style="font-size:9.5px;">${escHtml(it.occasion)}${escHtml(yrTxt)}</span>
                                    <small class="text-muted" style="font-size:10.5px;">${escHtml(it.company_code || '')}</small>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
                            <span class="badge bg-light text-dark border fw-bold" style="font-size:10px;">${escHtml(it.date_label)}</span>
                            ${phoneLink}
                        </div>
                    </div>`;
                    }).join(''));
                };

                // ============================================================
                // CHARTS RENDERERS
                // ============================================================
                const renderTrendChart = (charts, granularity) => {
                    destroyChart('cashflow');
                    const ctx = document.getElementById('cashflowTrendChart');
                    if (!ctx || typeof window.Chart === 'undefined') return;
                    $('#trendGranularityBadge').text(granularity === 'daily' ? 'Daily' : 'Monthly');

                    window._dashCharts.cashflow = new window.Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: charts.labels || [],
                            datasets: [{
                                    label: 'Income',
                                    data: charts.income || [],
                                    backgroundColor: 'rgba(22, 163, 74, 0.82)',
                                    borderRadius: 6,
                                    maxBarThickness: 28,
                                    order: 2
                                },
                                {
                                    label: 'Expense',
                                    data: charts.expense || [],
                                    backgroundColor: 'rgba(220, 38, 38, 0.78)',
                                    borderRadius: 6,
                                    maxBarThickness: 28,
                                    order: 2
                                },
                                {
                                    type: 'line',
                                    label: 'Net P/L',
                                    data: charts.profit || [],
                                    borderColor: '#1A365D',
                                    backgroundColor: '#1A365D',
                                    borderWidth: 2.5,
                                    pointRadius: 3,
                                    pointHoverRadius: 5,
                                    tension: 0.32,
                                    fill: false,
                                    order: 1
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                mode: 'index',
                                intersect: false
                            },
                            plugins: {
                                legend: {
                                    position: 'top',
                                    align: 'end',
                                    labels: {
                                        usePointStyle: true,
                                        boxWidth: 8,
                                        font: {
                                            size: 11.5
                                        }
                                    }
                                },
                                tooltip: {
                                    padding: 10,
                                    callbacks: {
                                        label: (c) => `${c.dataset.label}: ${fmtINR(c.parsed.y)}`
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    border: {
                                        display: false
                                    },
                                    grid: {
                                        color: '#F1F5F9'
                                    },
                                    ticks: {
                                        font: {
                                            size: 11
                                        },
                                        color: '#64748B',
                                        callback: (v) => fmtCompactINR(v)
                                    }
                                },
                                x: {
                                    border: {
                                        display: false
                                    },
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        font: {
                                            size: 11
                                        },
                                        color: '#64748B'
                                    }
                                }
                            }
                        }
                    });
                };

                const renderIncomeModeChart = (modes, types) => {
                    destroyChart('incomeMode');
                    const ctx = document.getElementById('incomeModeChart');
                    const $empty = $('#incomeModeEmpty');
                    const $legend = $('#incomeModeLegendList');
                    const $typeBox = $('#incomeTypeBadges');

                    $typeBox.html((types || []).map(t =>
                        `<span class="badge bg-light text-dark border" style="font-size:10.5px;">${escHtml(t.type)}: <strong>${fmtCompactINR(t.total)}</strong></span>`
                    ).join(''));

                    if (!modes || modes.length === 0) {
                        $(ctx).addClass('d-none');
                        $empty.removeClass('d-none');
                        $legend.empty();
                        return;
                    }
                    $(ctx).removeClass('d-none');
                    $empty.addClass('d-none');

                    const palette = ['#1A365D', '#D69E2E', '#16A34A', '#2563EB', '#7C3AED', '#0D9488', '#EA580C'];
                    const totalSum = modes.reduce((acc, m) => acc + Number(m.total || 0), 0);

                    $legend.html(modes.slice(0, 5).map((m, i) => {
                        const pct = totalSum > 0 ? Math.round((Number(m.total || 0) / totalSum) * 100) :
                            0;
                        return `
                    <div class="mode-legend-row">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="mode-dot" style="background:${palette[i % palette.length]};"></span>
                            <span class="fw-semibold text-dark text-truncate">${escHtml(m.mode)}</span>
                            <small class="text-muted">(${m.count})</small>
                        </div>
                        <div class="text-end tabular-nums text-nowrap">
                            <strong class="text-dark">${fmtCompactINR(m.total)}</strong>
                            <small class="text-muted ms-1">${pct}%</small>
                        </div>
                    </div>`;
                    }).join(''));

                    window._dashCharts.incomeMode = new window.Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: modes.map(m => m.mode),
                            datasets: [{
                                data: modes.map(m => m.total),
                                backgroundColor: modes.map((_, i) => palette[i % palette.length]),
                                borderWidth: 3,
                                borderColor: '#FFFFFF'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '66%',
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    callbacks: {
                                        label: (c) => `${c.label}: ${fmtINR(c.parsed)}`
                                    }
                                }
                            }
                        }
                    });
                };

                const renderBookingChart = (charts) => {
                    destroyChart('bookings');
                    const ctx = document.getElementById('bookingTrendChart');
                    if (!ctx || typeof window.Chart === 'undefined') return;

                    window._dashCharts.bookings = new window.Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: charts.labels || [],
                            datasets: [{
                                    label: 'Bookings',
                                    data: charts.bookings || [],
                                    borderColor: '#D69E2E',
                                    backgroundColor: 'rgba(214, 158, 46, 0.14)',
                                    borderWidth: 2.2,
                                    pointRadius: 2.5,
                                    fill: true,
                                    tension: 0.35
                                },
                                {
                                    label: 'Site Visits',
                                    data: charts.site_visits || [],
                                    borderColor: '#0284C7',
                                    backgroundColor: 'rgba(2, 132, 199, 0.10)',
                                    borderWidth: 2,
                                    pointRadius: 2.5,
                                    fill: false,
                                    tension: 0.35
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                mode: 'index',
                                intersect: false
                            },
                            plugins: {
                                legend: {
                                    position: 'top',
                                    align: 'end',
                                    labels: {
                                        usePointStyle: true,
                                        boxWidth: 7,
                                        font: {
                                            size: 10.5
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    border: {
                                        display: false
                                    },
                                    ticks: {
                                        precision: 0,
                                        font: {
                                            size: 10.5
                                        },
                                        color: '#64748B'
                                    },
                                    grid: {
                                        color: '#F1F5F9'
                                    }
                                },
                                x: {
                                    border: {
                                        display: false
                                    },
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        maxTicksLimit: 8,
                                        font: {
                                            size: 10.5
                                        },
                                        color: '#64748B'
                                    }
                                }
                            }
                        }
                    });
                };

                const renderTopExpenseHeads = (heads, totalExpense) => {
                    const $box = $('#topExpenseHeadsList');
                    if (!heads || heads.length === 0) {
                        $box.html(
                            '<div class="text-center text-muted small py-4">No approved Debit Vouchers in selected period.</div>'
                        );
                        return;
                    }
                    $box.html(heads.map((h, idx) => {
                        const pct = totalExpense > 0 ? Math.min(100, Math.round((h.total /
                            totalExpense) * 100)) : 0;
                        return `
                    <div class="expense-head-row mb-1" onclick="openDashDrilldown('expense', { headCode: '${escAttr(h.code)}' })" title="Click to view ${escHtml(h.head)} vouchers">
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 12.5px;">
                            <span class="fw-semibold text-dark text-truncate me-2">
                                <span class="badge bg-light text-secondary border me-1" style="font-size:10px;">${idx + 1}</span>
                                ${escHtml(h.head)} <small class="text-muted fw-normal">(${h.count})</small>
                            </span>
                            <span class="fw-bold text-danger tabular-nums text-nowrap">${fmtINR(h.total)} <small class="text-muted fw-normal">(${pct}%)</small></span>
                        </div>
                        <div class="progress" style="height: 6px; border-radius: 6px; background: #F1F5F9;">
                            <div class="progress-bar" style="width: ${pct}%; border-radius: 6px; background: linear-gradient(90deg, #1A365D, #D69E2E);"></div>
                        </div>
                    </div>`;
                    }).join(''));
                };

                const renderCompanyBreakdown = (rows) => {
                    const $card = $('#companyBreakdownCard');
                    if (!rows || rows.length <= 1) {
                        $card.addClass('d-none');
                        return;
                    }
                    $card.removeClass('d-none');

                    $('#companyBreakdownBody').html(rows.map(r => `
                <tr class="company-row-clickable" data-cid="${r.company_id}">
                    <td><div class="fw-semibold text-dark">${escHtml(r.company_name)}</div><small class="text-muted">${escHtml(r.company_code || '')}</small></td>
                    <td class="text-end text-success fw-semibold tabular-nums">${fmtINR(r.income)}</td>
                    <td class="text-end text-danger fw-semibold tabular-nums">${fmtINR(r.expense)}</td>
                    <td class="text-end fw-bold tabular-nums ${r.net >= 0 ? 'text-success' : 'text-danger'}">${fmtINR(r.net)}</td>
                    <td class="text-center"><span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-2">${r.bookings_count}</span></td>
                    <td class="text-end fw-semibold text-dark tabular-nums">${fmtINR(r.bookings_value)}</td>
                </tr>`).join(''));

                    $('#companyBreakdownMobile').html(rows.map(r => `
                <div class="dd-m-card">
                    <div class="dd-m-head" onclick="toggleDdCard(this)">
                        <div class="min-w-0">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 12px;">${escHtml(r.company_name)}</div>
                            <small class="text-muted">${escHtml(r.company_code || '')} &bull; ${r.bookings_count} Bkg</small>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <span class="fw-bold ${r.net >= 0 ? 'text-success' : 'text-danger'}" style="font-size: 12px;">${fmtCompactINR(r.net)}</span>
                            <span class="exec-toggle-pill"><i class="fas fa-plus dd-acc-icon"></i></span>
                        </div>
                    </div>
                    <div class="dd-m-body">
                        <div class="dd-kv"><span class="text-muted">Income</span><strong class="text-success">${fmtINR(r.income)}</strong></div>
                        <div class="dd-kv"><span class="text-muted">Expense</span><strong class="text-danger">${fmtINR(r.expense)}</strong></div>
                        <div class="dd-kv"><span class="text-muted">Net P/L</span><strong class="${r.net >= 0 ? 'text-success' : 'text-danger'}">${fmtINR(r.net)}</strong></div>
                        <div class="dd-kv"><span class="text-muted">Booking Value</span><strong>${fmtINR(r.bookings_value)}</strong></div>
                        <div class="text-end mt-2">
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 company-row-clickable" data-cid="${r.company_id}" style="font-size:11px;">
                                <i class="fas fa-filter me-1"></i>Filter Company
                            </button>
                        </div>
                    </div>
                </div>`).join(''));
                };

                // ============================================================
                // LOAD MAIN DASHBOARD ANALYTICS
                // ============================================================
                window.loadDashboardData = function() {
                    if (activeXhr && activeXhr.readyState !== 4) activeXhr.abort();
                    $('#dashMetricsContainer').addClass('is-loading');
                    $('#dashSyncSpinner').removeClass('d-none');

                    activeXhr = $.ajax({
                        url: '/api/v1/dashboard-analytics/data',
                        type: 'GET',
                        data: buildFilterParams(),
                        headers: reqHeaders,
                        success: function(res) {
                            if (!res || res.status !== 'success') return;
                            const d = res.data;
                            const k = d.kpis;
                            const b = d.bookings;
                            const sv = d.site_visits || {};
                            const att = d.attendance || {};
                            const ent = d.entities || {};
                            const occ = d.occasions || {};
                            const isXs = window.innerWidth < 576;

                            $('#dashActivePeriodBadge').text(d.period.label);
                            $('#trendChartSubtitle').text('Period: ' + d.period.label);

                            // 1. Primary KPIs
                            $('#kpiIncome').text(isXs ? fmtCompactINR(k.total_income) : fmtINR(k
                                .total_income)).attr('title', fmtINR(k.total_income));
                            $('#kpiIncomeCount').text(k.income_count);
                            const incUp = k.income_growth >= 0;
                            $('#kpiIncomeGrowth')
                                .attr('class',
                                    `badge rounded-pill ${incUp ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger'}`
                                )
                                .html(
                                    `<i class="fas fa-arrow-${incUp ? 'up' : 'down'} me-1"></i>${Math.abs(k.income_growth)}%`
                                );

                            $('#kpiExpense').text(isXs ? fmtCompactINR(k.total_expense) : fmtINR(k
                                .total_expense)).attr('title', fmtINR(k.total_expense));
                            $('#kpiExpenseCount').text(k.expense_count);
                            const expUp = k.expense_growth >= 0;
                            $('#kpiExpenseGrowth')
                                .attr('class',
                                    `badge rounded-pill ${expUp ? 'bg-danger bg-opacity-10 text-danger' : 'bg-success bg-opacity-10 text-success'}`
                                )
                                .html(
                                    `<i class="fas fa-arrow-${expUp ? 'up' : 'down'} me-1"></i>${Math.abs(k.expense_growth)}%`
                                );

                            $('#kpiProfitLabel').text(k.is_profit ? 'Net Profit' : 'Net Loss');
                            $('#kpiNetProfit')
                                .text(isXs ? fmtCompactINR(k.net_profit) : fmtINR(k.net_profit))
                                .attr('title', fmtINR(k.net_profit))
                                .removeClass('text-success text-danger')
                                .addClass(k.is_profit ? 'text-success' : 'text-danger');
                            $('#kpiProfitIconBox').attr('class',
                                `exec-kpi-icon ${k.is_profit ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger'}`
                            );
                            $('#kpiProfitCard').css('--kpi-accent', k.is_profit ? '#198754' :
                                '#DC3545');
                            $('#kpiMarginBadge')
                                .attr('class',
                                    `badge rounded-pill ${k.is_profit ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger'}`
                                )
                                .text(`${k.margin_percent}%`);

                            $('#kpiBookingsCount').text(b.total_active);
                            $('#kpiBookingsValue').text(fmtCompactINR(b.total_value));
                            $('#kpiBookingsArea').text(
                                `${Number(b.total_area || 0).toLocaleString('en-IN')} SqFt`);
                            $('#bkConfirmedNum').text(b.confirmed);
                            $('#bkPendingNum').text(b.pending);
                            $('#bkCancelledNum').text(b.cancelled);
                            $('#bkAllotmentNum').text(b.allotment);
                            $('#bkTokenNum').text(b.token);
                            $('#bkUnitsBadge').text(`${b.units_count} Units`);
                            $('#bkAreaFooter').text(
                                `${Number(b.total_area || 0).toLocaleString('en-IN')} SqFt`);

                            // 2. Attendance Range Summary + Today's Company-Wise Punch Board
                            $('#attEvalBadge').text(att.evaluated_label || d.period.label);
                            $('#attPresentEmp').text(att.present_employees || 0);
                            $('#attPresentSub').text(att.is_single_day ?
                                `of ${att.total_employees || 0} staff` :
                                `${att.present_days || 0} emp-days`);
                            $('#attLateEmp').text(att.late_employees || 0);
                            $('#attLateSub').text(att.is_single_day ? 'late today' :
                                `${att.late_days || 0} late marks`);
                            $('#attAbsentEmp').text(att.absent_employees || 0);
                            $('#attAbsentSub').text(att.is_single_day ? 'absent' :
                                `${att.absent_days || 0} emp-days`);
                            $('#attLeaveEmp').text(att.leave_employees || 0);
                            $('#attLeaveSub').text(att.is_single_day ? 'on leave' :
                                `${att.leave_days || 0} leave days`);

                            punchBoardCache = d.today_punch_board || null;
                            renderTodayPunchBoard();

                            // 3. Occasions & Celebrations
                            occasionsCache = occ;
                            $('#occTodayCountBadge').text(occ.today_count || 0);
                            $('#occRangeCountBadge').text(occ.range_count || 0);
                            $('#occBdayCnt').text(occ.counts_by_type?.birthday || 0);
                            $('#occWorkCnt').text(occ.counts_by_type?.work_anniversary || 0);
                            $('#occMarrCnt').text(occ.counts_by_type?.marriage_anniversary || 0);

                            // Auto-switch to Range tab if Today has 0 occasions and Range has occasions (first load convenience)
                            if ((occ.today_count || 0) === 0 && (occ.range_count || 0) > 0 && window
                                .activeOccTab === 'today') {
                                window.activeOccTab = 'range';
                                $('.occ-tab-btn').removeClass('active').filter('[data-occtab="range"]')
                                    .addClass('active');
                            }
                            renderOccasionsFeed();

                            // 4. Site Visits
                            $('#kpiSvTotal').text(sv.total || 0);
                            $('#kpiSvApproved').text(sv.approved || 0);
                            $('#kpiSvPending').text(sv.pending || 0);
                            $('#kpiSvRejected').text(sv.rejected || 0);
                            $('#kpiSvImagesCount').text(sv.with_images || 0);

                            // 5. 11-Module Clickable Pending Queue
                            const pb = k.pending_breakdown || {};
                            $('#kpiPendingTotal').text(k.pending_total || 0);
                            const pendMap = [
                                ['Dv', pb.debit_vouchers || 0],
                                ['Rv', pb.receipt_vouchers || 0],
                                ['Bk', pb.bookings || 0],
                                ['Sv', pb.site_visits || 0],
                                ['Lv', pb.leaves || 0],
                                ['Emp', pb.employees || 0],
                                ['Mem', pb.members || 0],
                                ['Lo', pb.landowners || 0],
                                ['Ag', pb.agents || 0],
                                ['Cust', pb.customers || 0],
                                ['Vend', pb.vendors || 0]
                            ];
                            pendMap.forEach(([key, val]) => {
                                $(`#pend${key}`).text(val);
                                $(`#tilePend${key}`).toggleClass('has-pending', val > 0);
                            });

                            // 6. 6-Entity Directory Cards
                            setEntityCard('Emp', ent.employees);
                            setEntityCard('Mem', ent.members);
                            setEntityCard('Cust', ent.customers);
                            setEntityCard('Lo', ent.landowners);
                            setEntityCard('Ag', ent.agents);
                            setEntityCard('Vend', ent.vendors);

                            // 7. Charts & Breakdowns
                            ensureChartJs(() => {
                                renderTrendChart(d.charts, d.period.granularity);
                                renderIncomeModeChart(d.income_by_mode, d.income_by_type);
                                renderBookingChart(d.charts);
                            });

                            renderTopExpenseHeads(d.top_expense_heads, k.total_expense);
                            renderCompanyBreakdown(d.company_breakdown);
                        },
                        complete: function() {
                            $('#dashMetricsContainer').removeClass('is-loading');
                            $('#dashSyncSpinner').addClass('d-none');
                        }
                    });
                };

                // Punch board & Occasions tab switches
                $(document).on('click.execDash', '.punch-filter-btn', function() {
                    $('.punch-filter-btn').removeClass('active');
                    $(this).addClass('active');
                    activePunchFilter = $(this).data('pfilter');
                    renderTodayPunchBoard();
                });

                $(document).on('click.execDash', '.occ-tab-btn', function() {
                    $('.occ-tab-btn').removeClass('active');
                    $(this).addClass('active');
                    window.activeOccTab = $(this).data('occtab');
                    renderOccasionsFeed();
                });

                // ============================================================
                // INTERACTIVE DRILLDOWN MODAL ENGINE (ALL 15 TYPES)
                // ============================================================
                const renderDrilldownView = () => {
                    const q = ($('#ddSearchInput').val() || '').toLowerCase().trim();
                    const type = ddState.type;
                    const act = ddState.actions || {};

                    const rows = (ddState.rows || []).filter(r => {
                        if ((type === 'income' || type === 'expense') && ddState.mode !== 'all') {
                            if (ddState.mode === 'cash' && !r.is_cash) return false;
                            if (ddState.mode === 'bank' && r.is_cash) return false;
                        }
                        if (type === 'occasions' && ddState.occType !== 'all') {
                            if (r.occasion_key !== ddState.occType) return false;
                        }
                        if (!ddState.onlyPending && ['site_visits', 'employees', 'members', 'landowners',
                                'agents', 'customers', 'vendors'
                            ].includes(type) && ddState.status !== 'all') {
                            const st = String(r.status || '').toLowerCase();
                            if (ddState.status === 'active' && st !== 'active') return false;
                            if (ddState.status === 'pending' && st !== 'pending') return false;
                            if (ddState.status === 'inactive' && (st === 'active' || st === 'pending'))
                                return false;
                        }
                        if (!q) return true;
                        return Object.values(r).some(v => {
                            if (Array.isArray(v) || (v && typeof v === 'object')) return false;
                            return String(v || '').toLowerCase().includes(q);
                        });
                    });

                    if (rows.length === 0) {
                        $('#ddModalBody').html(
                            '<div class="text-center py-5 text-muted"><i class="fas fa-inbox fa-2x mb-2 opacity-50"></i><div>No matching records found.</div></div>'
                        );
                        $('#ddFooterSummary').html('<span class="badge bg-secondary">0 Records</span>');
                        return;
                    }

                    // A. ATTENDANCE: PRESENT / LATE / ABSENT (COMPANY-WISE GROUPED)
                    if (['attendance_present', 'attendance_late', 'attendance_absent'].includes(type)) {
                        const isLate = (type === 'attendance_late');
                        const isAbsent = (type === 'attendance_absent');
                        const metricKey = isLate ? 'late_days' : (isAbsent ? 'absent_days' : 'present_days');
                        const datesKey = isLate ? 'late_dates' : (isAbsent ? 'absent_dates' : 'present_dates');
                        const colLbl = isLate ? 'Late Days' : (isAbsent ? 'Absent Days' : 'Present Days');
                        const badgeCls = isLate ? 'text-white" style="background:#EA580C;' : (isAbsent ?
                            'bg-danger' : 'bg-success');

                        let totalDaysSum = 0;
                        let lastComp = null;
                        const desktopTrs = [];
                        const mobileCards = [];

                        rows.forEach((r, i) => {
                            totalDaysSum += Number(r[metricKey] || 0);
                            const compHdr =
                                `${r.company_name || 'Company'}${r.company_code ? ' (' + r.company_code + ')' : ''}`;
                            if (compHdr !== lastComp) {
                                lastComp = compHdr;
                                desktopTrs.push(
                                    `<tr class="dd-comp-sep"><td colspan="9"><i class="fas fa-building me-1"></i>${escHtml(compHdr)}</td></tr>`
                                );
                                mobileCards.push(
                                    `<div class="fw-bold text-primary small px-1 mt-2 mb-1"><i class="fas fa-building me-1"></i>${escHtml(compHdr)}</div>`
                                );
                            }

                            desktopTrs.push(`
                        <tr>
                            <td class="text-center">${i + 1}</td>
                            <td><div class="fw-semibold text-dark">${escHtml(r.name)}</div><small class="text-muted">${escHtml(r.code)} &bull; ${escHtml(r.designation)}</small></td>
                            <td class="text-nowrap">${escHtml(r.branch_name)}</td>
                            <td class="text-center text-nowrap"><span class="punch-time-chip">${escHtml(r.in_time)}</span></td>
                            <td class="text-center text-nowrap"><span class="punch-time-chip">${escHtml(r.out_time)}</span></td>
                            <td class="text-center"><span class="badge ${badgeCls}">${r[metricKey] || 0}</span></td>
                            <td class="text-center">${attStatusBadge(r.latest_status)}</td>
                            <td class="small text-muted" style="max-width:210px;">${escHtml(r[datesKey] || '-')}</td>
                            <td class="small text-muted">${escHtml(r.latest_remark || '-')}</td>
                        </tr>`);

                            mobileCards.push(`
                        <div class="dd-m-card">
                            <div class="dd-m-head" onclick="toggleDdCard(this)">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="fw-semibold text-dark text-truncate" style="font-size:12px;">${escHtml(r.name)}</div>
                                    <small class="text-muted">${escHtml(r.code)} &bull; In: <strong>${escHtml(r.in_time)}</strong> | Out: <strong>${escHtml(r.out_time)}</strong></small>
                                </div>
                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                    <span class="badge ${badgeCls}">${r[metricKey] || 0}d</span>
                                    <span class="exec-toggle-pill"><i class="fas fa-plus dd-acc-icon"></i></span>
                                </div>
                            </div>
                            <div class="dd-m-body">
                                <div class="dd-kv"><span class="text-muted">Designation / Branch</span><strong class="text-end">${escHtml(r.designation)} • ${escHtml(r.branch_name)}</strong></div>
                                <div class="dd-kv"><span class="text-muted">Latest Status</span>${attStatusBadge(r.latest_status)}</div>
                                <div class="dd-kv"><span class="text-muted">Dates</span><strong class="text-end">${escHtml(r[datesKey] || '-')}</strong></div>
                                <div class="dd-kv"><span class="text-muted">Remark</span><span class="text-end">${escHtml(r.latest_remark || '-')}</span></div>
                            </div>
                        </div>`);
                        });

                        $('#ddModalBody').html(`
                    <div class="table-responsive d-none d-md-block bg-white rounded border" style="max-height: 60vh;">
                        <table class="table table-bordered table-hover dd-table">
                            <thead><tr><th class="text-center">#</th><th>Employee</th><th>Branch</th><th class="text-center">In Time</th><th class="text-center">Out Time</th><th class="text-center">${escHtml(colLbl)}</th><th class="text-center">Latest</th><th>Dates</th><th>Remark</th></tr></thead>
                            <tbody>${desktopTrs.join('')}</tbody>
                        </table>
                    </div>
                    <div class="d-md-none">${mobileCards.join('')}</div>`);

                        $('#ddFooterSummary').html(`
                    <span class="badge bg-primary">${rows.length} Employees</span>
                    <span class="text-warning fw-bold">Total ${escHtml(colLbl)}: ${totalDaysSum}</span>`);
                        return;
                    }

                    // B. EMPLOYEES ON LEAVE / PENDING LEAVES (WITH VIEW DETAIL MODAL & REDIRECT)
                    if (type === 'attendance_leave' || type === 'leaves') {
                        const desktopTrs = rows.map((r, i) => {
                            const redirectUrl = r.user_type === 'member' ?
                                `/${portal}/member-leave-applications` : `/${portal}/leave-applications`;
                            const reasonShort = r.reason ? (r.reason.length > 70 ? r.reason.slice(0, 70) +
                                '...' : r.reason) : '-';
                            return `
                        <tr style="cursor:pointer;" onclick="openLeaveDetailModal(${i})">
                            <td class="text-center">${i + 1}</td>
                            <td>
                                <div class="fw-semibold text-dark">${escHtml(r.employee_name)}</div>
                                <small class="text-muted">${escHtml(r.employee_code)} &bull; ${escHtml(r.designation)}</small>
                            </td>
                            <td class="text-nowrap">${escHtml(r.company_code)} / ${escHtml(r.branch_name)}</td>
                            <td><span class="badge bg-light text-dark border" style="font-size:10px;">${escHtml(r.application_type)}</span></td>
                            <td class="text-nowrap fw-semibold text-primary">${escHtml(r.dates_label || '-')}</td>
                            <td class="text-center fw-bold">${escHtml(r.approved_duration)}</td>
                            <td class="small text-muted" style="max-width:220px;">${escHtml(reasonShort)}</td>
                            <td class="text-center">${statusBadge(r.status)}</td>
                            <td class="text-center text-nowrap">
                                <button type="button" class="btn btn-light border text-info dd-action-btn" onclick="event.stopPropagation(); openLeaveDetailModal(${i})" title="View Leave Application"><i class="fas fa-eye"></i></button>
                                <a href="${redirectUrl}" class="btn btn-light border text-primary dd-action-btn" onclick="event.stopPropagation();" title="Go to Leave Applications Page"><i class="fas fa-external-link-alt"></i></a>
                            </td>
                        </tr>`;
                        }).join('');

                        const mobileCards = rows.map((r, i) => {
                            const redirectUrl = r.user_type === 'member' ?
                                `/${portal}/member-leave-applications` : `/${portal}/leave-applications`;
                            return `
                        <div class="dd-m-card">
                            <div class="dd-m-head" onclick="toggleDdCard(this)">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="fw-semibold text-dark text-truncate" style="font-size:12px;">${escHtml(r.employee_name)}</div>
                                    <small class="text-primary fw-semibold">${escHtml(r.dates_label || '-')} &bull; ${escHtml(r.application_type)}</small>
                                </div>
                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                    ${statusBadge(r.status)}
                                    <span class="exec-toggle-pill"><i class="fas fa-plus dd-acc-icon"></i></span>
                                </div>
                            </div>
                            <div class="dd-m-body">
                                <div class="dd-kv"><span class="text-muted">ID / Designation</span><strong class="text-end">${escHtml(r.employee_code)} • ${escHtml(r.designation)}</strong></div>
                                <div class="dd-kv"><span class="text-muted">Company / Branch</span><strong>${escHtml(r.company_code)} / ${escHtml(r.branch_name)}</strong></div>
                                <div class="dd-kv"><span class="text-muted">Duration</span><strong>${escHtml(r.approved_duration)}</strong></div>
                                <div class="mt-2 p-2 rounded bg-light border small">${escHtml(r.reason || 'No reason recorded.')}</div>
                                <div class="d-flex justify-content-end gap-1 pt-2 mt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-outline-info py-0 px-2" style="font-size:11px;" onclick="openLeaveDetailModal(${i})"><i class="fas fa-eye me-1"></i>View</button>
                                    <a href="${redirectUrl}" class="btn btn-sm btn-primary py-0 px-2" style="font-size:11px;"><i class="fas fa-external-link-alt me-1"></i>Leaves Page</a>
                                </div>
                            </div>
                        </div>`;
                        }).join('');

                        ddState._renderedLeaveRows = rows;

                        $('#ddModalBody').html(`
                    <div class="table-responsive d-none d-md-block bg-white rounded border" style="max-height: 60vh;">
                        <table class="table table-bordered table-hover dd-table">
                            <thead><tr><th class="text-center">#</th><th>Employee / Member</th><th>Comp / Br</th><th>Type</th><th>Leave Dates</th><th class="text-center">Dur.</th><th>Reason</th><th class="text-center">Status</th><th class="text-center">Act</th></tr></thead>
                            <tbody>${desktopTrs}</tbody>
                        </table>
                    </div>
                    <div class="d-md-none">${mobileCards}</div>`);

                        $('#ddFooterSummary').html(
                            `<span class="badge bg-warning text-dark">${rows.length} Leave Records</span>`);
                        return;
                    }

                    // C. OCCASIONS & CELEBRATIONS DRILLDOWN
                    if (type === 'occasions') {
                        const desktopTrs = rows.map((r, i) => {
                            const meta = occStyleMeta(r.occasion_key);
                            const yrTxt = r.years > 0 ? `${r.years} yr${r.years > 1 ? 's' : ''}` : '-';
                            return `
                        <tr class="${r.is_today ? 'table-warning' : ''}">
                            <td class="text-center">${i + 1}</td>
                            <td class="text-nowrap fw-bold text-dark">${escHtml(r.date_label)} ${r.is_today ? '<span class="badge bg-warning text-dark ms-1" style="font-size:9px;">TODAY</span>' : ''}</td>
                            <td><div class="fw-semibold text-dark">${escHtml(r.name)}</div><small class="text-muted">${escHtml(r.code)}</small></td>
                            <td class="text-center">${roleBadgeHtml(r.role)}</td>
                            <td><span class="badge border ${meta.badge}"><i class="fas ${meta.icon} me-1"></i>${escHtml(r.occasion)}</span></td>
                            <td class="text-center fw-semibold">${escHtml(yrTxt)}</td>
                            <td class="text-nowrap">${escHtml(r.mobile)}</td>
                            <td class="text-nowrap">${escHtml(r.company_code || '-')} / ${escHtml(r.branch_name || 'HO')}</td>
                        </tr>`;
                        }).join('');

                        const mobileCards = rows.map(r => {
                            const meta = occStyleMeta(r.occasion_key);
                            return `
                        <div class="occ-item ${r.is_today ? 'is-today' : ''}">
                            <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                                <span class="occ-icon-circle" style="background:${meta.bg};color:${meta.color};"><i class="fas ${meta.icon}"></i></span>
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark text-truncate" style="font-size:12px;">${escHtml(r.name)} ${roleBadgeHtml(r.role)}</div>
                                    <div class="small text-muted">${escHtml(r.occasion)}${r.years > 0 ? ` (${r.years} yrs)` : ''} &bull; ${escHtml(r.mobile)}</div>
                                </div>
                            </div>
                            <span class="badge bg-light text-dark border fw-bold flex-shrink-0">${escHtml(r.date_label)}</span>
                        </div>`;
                        }).join('');

                        $('#ddModalBody').html(`
                    <div class="table-responsive d-none d-md-block bg-white rounded border" style="max-height: 60vh;">
                        <table class="table table-bordered table-hover dd-table">
                            <thead><tr><th class="text-center">#</th><th>Date</th><th>Name / ID</th><th class="text-center">Who</th><th>Occasion</th><th class="text-center">Years</th><th>Mobile</th><th>Comp / Br</th></tr></thead>
                            <tbody>${desktopTrs}</tbody>
                        </table>
                    </div>
                    <div class="d-md-none">${mobileCards}</div>`);

                        const bCnt = rows.filter(r => r.occasion_key === 'birthday').length;
                        const wCnt = rows.filter(r => r.occasion_key === 'work_anniversary').length;
                        const mCnt = rows.filter(r => r.occasion_key === 'marriage_anniversary').length;
                        $('#ddFooterSummary').html(`
                    <span class="badge bg-primary">${rows.length} Occasions</span>
                    <span class="text-danger fw-semibold">Birthdays: ${bCnt}</span>
                    <span class="text-info fw-semibold">Work: ${wCnt}</span>
                    <span class="text-warning fw-semibold">Marriage: ${mCnt}</span>`);
                        return;
                    }

                    // D. INCOME (RECEIPT VOUCHERS)
                    if (type === 'income') {
                        let sumAmt = 0,
                            sumCash = 0,
                            sumBank = 0;
                        rows.forEach(r => {
                            sumAmt += Number(r.amount || 0);
                            if (r.is_cash) sumCash += Number(r.amount || 0);
                            else sumBank += Number(r.amount || 0);
                        });

                        const desktopTrs = rows.map((r, i) => `
                    <tr>
                        <td class="text-center">${i + 1}</td>
                        <td class="text-nowrap">${escHtml(r.date)}</td>
                        <td class="fw-bold text-primary text-nowrap">${escHtml(r.ref_no)}</td>
                        <td class="text-nowrap">${escHtml(r.passbook_no)}</td>
                        <td><div class="fw-semibold">${escHtml(r.customer_name)}</div><small class="text-muted">${escHtml(r.customer_code)}</small></td>
                        <td><span class="badge bg-light text-dark border" style="font-size:10px;">${escHtml(r.receipt_type)}</span></td>
                        <td class="text-center"><span class="badge ${r.is_cash ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary'}" style="font-size:10px;">${escHtml(r.payment_mode)}</span></td>
                        <td class="text-end fw-bold text-success tabular-nums text-nowrap">${fmtINR(r.amount)}</td>
                        <td class="text-center">${statusBadge(r.status)}</td>
                        <td class="text-center text-nowrap">
                            <button type="button" class="btn btn-light border text-info dd-action-btn" onclick="openDashPreview('receipt', ${r.id}, '${escAttr(r.ref_no)}')" title="View"><i class="fas fa-eye"></i></button>
                            ${act.can_edit_receipt ? `<button type="button" class="btn btn-light border text-primary dd-action-btn" onclick="openDashEditReceipt(${r.id})" title="Edit"><i class="fas fa-edit"></i></button>` : ''}
                        </td>
                    </tr>`).join('');

                        const mobileCards = rows.map((r, i) => `
                    <div class="dd-m-card">
                        <div class="dd-m-head" onclick="toggleDdCard(this)">
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="badge bg-dark" style="font-size:9.5px;">#${i + 1}</span>
                                    <span class="fw-bold text-primary" style="font-size:11.5px;">${escHtml(r.ref_no)}</span>
                                    <small class="text-muted" style="font-size:10px;">${escHtml(r.date)}</small>
                                </div>
                                <div class="fw-semibold text-dark text-truncate mt-1" style="font-size:12px;">${escHtml(r.customer_name)}</div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <span class="fw-bold text-success tabular-nums" style="font-size:12.5px;">${fmtINR(r.amount)}</span>
                                <span class="exec-toggle-pill"><i class="fas fa-plus dd-acc-icon"></i></span>
                            </div>
                        </div>
                        <div class="dd-m-body">
                            <div class="dd-kv"><span class="text-muted">Passbook / Code</span><strong>${escHtml(r.passbook_no)} ${r.customer_code ? '(' + escHtml(r.customer_code) + ')' : ''}</strong></div>
                            <div class="dd-kv"><span class="text-muted">Type / Mode</span><strong>${escHtml(r.receipt_type)} &bull; ${escHtml(r.payment_mode)}</strong></div>
                            <div class="dd-kv"><span class="text-muted">Company / Branch</span><strong>${escHtml(r.company_code)} / ${escHtml(r.branch_name)}</strong></div>
                            <div class="d-flex justify-content-between align-items-center pt-2 mt-1 border-top">
                                ${statusBadge(r.status)}
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-light border text-info dd-action-btn" onclick="openDashPreview('receipt', ${r.id}, '${escAttr(r.ref_no)}')" title="View"><i class="fas fa-eye"></i></button>
                                    ${act.can_print ? `<button type="button" class="btn btn-light border text-dark dd-action-btn" onclick="window.open('/${portal}/payments/print/${r.id}?token=${encodeURIComponent(apiToken)}','_blank')" title="Print"><i class="fas fa-print"></i></button>` : ''}
                                    ${act.can_edit_receipt ? `<button type="button" class="btn btn-light border text-primary dd-action-btn" onclick="openDashEditReceipt(${r.id})" title="Edit"><i class="fas fa-edit"></i></button>` : ''}
                                </div>
                            </div>
                        </div>
                    </div>`).join('');

                        $('#ddModalBody').html(`
                    <div class="table-responsive d-none d-md-block bg-white rounded border" style="max-height: 60vh;">
                        <table class="table table-bordered table-hover dd-table">
                            <thead><tr><th class="text-center">#</th><th>Date</th><th>Receipt No</th><th>Passbook</th><th>Customer</th><th>Type</th><th class="text-center">Mode</th><th class="text-end">Amount</th><th class="text-center">Status</th><th class="text-center">Act</th></tr></thead>
                            <tbody>${desktopTrs}</tbody>
                            <tfoot><tr><th colspan="7" class="text-end">Total (${rows.length} Vouchers):</th><th class="text-end text-success tabular-nums">${fmtINR(sumAmt)}</th><th colspan="2"></th></tr></tfoot>
                        </table>
                    </div>
                    <div class="d-md-none">${mobileCards}</div>`);

                        $('#ddFooterSummary').html(`
                    <span class="badge bg-primary">${rows.length} Recp</span>
                    <span class="text-success fw-semibold">Cash: ${fmtINR(sumCash)}</span>
                    <span class="text-info fw-semibold">Bank: ${fmtINR(sumBank)}</span>
                    <span class="text-warning fw-bold fs-6">Total: ${fmtINR(sumAmt)}</span>`);
                        return;
                    }

                    // E. EXPENSE (DEBIT VOUCHERS)
                    if (type === 'expense') {
                        let sumAmt = 0,
                            sumCash = 0,
                            sumBank = 0;
                        rows.forEach(r => {
                            sumAmt += Number(r.amount || 0);
                            if (r.is_cash) sumCash += Number(r.amount || 0);
                            else sumBank += Number(r.amount || 0);
                        });

                        const desktopTrs = rows.map((r, i) => `
                    <tr>
                        <td class="text-center">${i + 1}</td>
                        <td class="text-nowrap">${escHtml(r.date)}</td>
                        <td class="fw-bold text-danger text-nowrap">#${escHtml(r.dv_no)}</td>
                        <td><div class="fw-semibold">${escHtml(r.head_of_account)}</div><small class="text-muted">${escHtml(r.ledger_name)}</small></td>
                        <td class="fw-semibold">${escHtml(r.paid_to_display)}</td>
                        <td class="text-center"><span class="badge ${r.is_cash ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary'}" style="font-size:10px;">${escHtml(r.payment_mode)}</span></td>
                        <td class="text-end fw-bold text-danger tabular-nums text-nowrap">${fmtINR(r.amount)}</td>
                        <td class="text-center">${statusBadge(r.status)}</td>
                        <td class="text-center text-nowrap">
                            <button type="button" class="btn btn-light border text-info dd-action-btn" onclick="openDashPreview('dv', ${r.id}, 'DV #${escAttr(r.dv_no)}')" title="View"><i class="fas fa-eye"></i></button>
                            ${act.can_edit_dv ? `<button type="button" class="btn btn-light border text-primary dd-action-btn" onclick="openDashEditDv(${r.id})" title="Edit"><i class="fas fa-edit"></i></button>` : ''}
                        </td>
                    </tr>`).join('');

                        const mobileCards = rows.map((r, i) => `
                    <div class="dd-m-card">
                        <div class="dd-m-head" onclick="toggleDdCard(this)">
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="badge bg-dark" style="font-size:9.5px;">#${i + 1}</span>
                                    <span class="fw-bold text-danger" style="font-size:11.5px;">DV #${escHtml(r.dv_no)}</span>
                                    <small class="text-muted" style="font-size:10px;">${escHtml(r.date)}</small>
                                </div>
                                <div class="fw-semibold text-dark text-truncate mt-1" style="font-size:12px;">${escHtml(r.paid_to_display)}</div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <span class="fw-bold text-danger tabular-nums" style="font-size:12.5px;">${fmtINR(r.amount)}</span>
                                <span class="exec-toggle-pill"><i class="fas fa-plus dd-acc-icon"></i></span>
                            </div>
                        </div>
                        <div class="dd-m-body">
                            <div class="dd-kv"><span class="text-muted">Head of A/c</span><strong class="text-end">${escHtml(r.head_of_account)}</strong></div>
                            <div class="dd-kv"><span class="text-muted">Ledger</span><strong class="text-end">${escHtml(r.ledger_name)}</strong></div>
                            <div class="dd-kv"><span class="text-muted">Mode / Branch</span><strong>${escHtml(r.payment_mode)} &bull; ${escHtml(r.company_code)}/${escHtml(r.branch_name)}</strong></div>
                            ${r.narration ? `<div class="text-muted mt-1" style="font-size:11px;">${escHtml(r.narration)}</div>` : ''}
                            <div class="d-flex justify-content-between align-items-center pt-2 mt-1 border-top">
                                ${statusBadge(r.status)}
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-light border text-info dd-action-btn" onclick="openDashPreview('dv', ${r.id}, 'DV #${escAttr(r.dv_no)}')" title="View"><i class="fas fa-eye"></i></button>
                                    ${act.can_print ? `<button type="button" class="btn btn-light border text-dark dd-action-btn" onclick="window.open('/${portal}/debit_vouchers/print/${r.id}?mode=print&token=${encodeURIComponent(apiToken)}','_blank')" title="Print"><i class="fas fa-print"></i></button>` : ''}
                                    ${act.can_edit_dv ? `<button type="button" class="btn btn-light border text-primary dd-action-btn" onclick="openDashEditDv(${r.id})" title="Edit"><i class="fas fa-edit"></i></button>` : ''}
                                </div>
                            </div>
                        </div>
                    </div>`).join('');

                        $('#ddModalBody').html(`
                    <div class="table-responsive d-none d-md-block bg-white rounded border" style="max-height: 60vh;">
                        <table class="table table-bordered table-hover dd-table">
                            <thead><tr><th class="text-center">#</th><th>Date</th><th>DV No</th><th>Head / Ledger</th><th>Paid To</th><th class="text-center">Mode</th><th class="text-end">Amount</th><th class="text-center">Status</th><th class="text-center">Act</th></tr></thead>
                            <tbody>${desktopTrs}</tbody>
                            <tfoot><tr><th colspan="6" class="text-end">Total (${rows.length} DVs):</th><th class="text-end text-danger tabular-nums">${fmtINR(sumAmt)}</th><th colspan="2"></th></tr></tfoot>
                        </table>
                    </div>
                    <div class="d-md-none">${mobileCards}</div>`);

                        $('#ddFooterSummary').html(`
                    <span class="badge bg-danger">${rows.length} DVs</span>
                    <span class="text-success fw-semibold">Cash: ${fmtINR(sumCash)}</span>
                    <span class="text-info fw-semibold">Bank: ${fmtINR(sumBank)}</span>
                    <span class="text-warning fw-bold fs-6">Total: ${fmtINR(sumAmt)}</span>`);
                        return;
                    }

                    // F. BOOKINGS
                    if (type === 'bookings') {
                        let sumVal = 0,
                            sumArea = 0;
                        rows.forEach(r => {
                            sumVal += Number(r.net_payable || 0);
                            sumArea += Number(r.total_area || 0);
                        });

                        const desktopTrs = rows.map((r, i) => `
                    <tr>
                        <td class="text-center">${i + 1}</td>
                        <td class="text-nowrap">${escHtml(r.date)}</td>
                        <td><div class="fw-bold text-primary">${escHtml(r.booking_number)}</div><small class="text-muted">PB: ${escHtml(r.passbook_no)}</small></td>
                        <td><div class="fw-semibold">${escHtml(r.customer_name)}</div><small class="text-muted">${escHtml(r.customer_code)}</small></td>
                        <td><div>${escHtml(r.project_phase)}</div><small class="text-primary fw-semibold">Plot: ${escHtml(r.plots)}</small></td>
                        <td class="text-end tabular-nums text-nowrap">${Number(r.total_area || 0).toLocaleString('en-IN')} SqFt</td>
                        <td class="text-end fw-bold text-dark tabular-nums text-nowrap">${r.net_payable > 0 ? fmtINR(r.net_payable) : '-'}</td>
                        <td class="text-center">${statusBadge(r.status)}</td>
                        <td class="text-center">
                            ${act.can_edit_booking ? `<a href="/${portal}/bookings/${r.id}/edit" class="btn btn-light border text-primary dd-action-btn" title="View / Edit Booking"><i class="fas fa-edit"></i></a>` : '-'}
                        </td>
                    </tr>`).join('');

                        const mobileCards = rows.map((r, i) => `
                    <div class="dd-m-card">
                        <div class="dd-m-head" onclick="toggleDdCard(this)">
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="badge bg-dark" style="font-size:9.5px;">#${i + 1}</span>
                                    <span class="fw-bold text-primary" style="font-size:11.5px;">PB ${escHtml(r.passbook_no)}</span>
                                    <small class="text-muted" style="font-size:10px;">${escHtml(r.date)}</small>
                                </div>
                                <div class="fw-semibold text-dark text-truncate mt-1" style="font-size:12px;">${escHtml(r.customer_name)}</div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <span class="fw-bold text-dark tabular-nums" style="font-size:12px;">${r.net_payable > 0 ? fmtCompactINR(r.net_payable) : r.total_area + ' SqFt'}</span>
                                <span class="exec-toggle-pill"><i class="fas fa-plus dd-acc-icon"></i></span>
                            </div>
                        </div>
                        <div class="dd-m-body">
                            <div class="dd-kv"><span class="text-muted">Booking No</span><strong>${escHtml(r.booking_number)}</strong></div>
                            <div class="dd-kv"><span class="text-muted">Project / Plots</span><strong class="text-end">${escHtml(r.project_phase)} (${escHtml(r.plots)})</strong></div>
                            <div class="dd-kv"><span class="text-muted">Area / Type</span><strong>${r.total_area} SqFt &bull; ${escHtml(r.booking_type)}</strong></div>
                            <div class="dd-kv"><span class="text-muted">Net Payable</span><strong class="text-success">${r.net_payable > 0 ? fmtINR(r.net_payable) : '-'}</strong></div>
                            <div class="d-flex justify-content-between align-items-center pt-2 mt-1 border-top">
                                ${statusBadge(r.status)}
                                ${act.can_edit_booking ? `<a href="/${portal}/bookings/${r.id}/edit" class="btn btn-sm btn-primary py-0 px-2" style="font-size:11px;"><i class="fas fa-edit me-1"></i>Edit</a>` : ''}
                            </div>
                        </div>
                    </div>`).join('');

                        $('#ddModalBody').html(`
                    <div class="table-responsive d-none d-md-block bg-white rounded border" style="max-height: 60vh;">
                        <table class="table table-bordered table-hover dd-table">
                            <thead><tr><th class="text-center">#</th><th>Date</th><th>Booking / PB</th><th>Customer</th><th>Project / Plots</th><th class="text-end">Area</th><th class="text-end">Net Payable</th><th class="text-center">Status</th><th class="text-center">Act</th></tr></thead>
                            <tbody>${desktopTrs}</tbody>
                            <tfoot><tr><th colspan="5" class="text-end">Total (${rows.length} Bookings):</th><th class="text-end tabular-nums">${sumArea.toLocaleString('en-IN')} SqFt</th><th class="text-end text-success tabular-nums">${fmtINR(sumVal)}</th><th colspan="2"></th></tr></tfoot>
                        </table>
                    </div>
                    <div class="d-md-none">${mobileCards}</div>`);

                        $('#ddFooterSummary').html(`
                    <span class="badge bg-primary">${rows.length} Bookings</span>
                    <span class="text-info fw-semibold">Area: ${sumArea.toLocaleString('en-IN')} SqFt</span>
                    <span class="text-warning fw-bold fs-6">Value: ${fmtINR(sumVal)}</span>`);
                        return;
                    }

                    // G. SITE VISITS (WITH DESCRIPTION, REMARKS & PHOTO GALLERY)
                    if (type === 'site_visits') {
                        const apprCnt = rows.filter(r => r.status === 'active').length;
                        const pendCnt = rows.filter(r => r.status === 'pending').length;
                        const rejCnt = rows.length - apprCnt - pendCnt;

                        const desktopTrs = rows.map((r, i) => {
                            const descShort = r.description ? (r.description.length > 75 ? r.description
                                .slice(0, 75) + '...' : r.description) : '-';
                            const remShort = r.remarks ?
                                `<div class="text-primary mt-1" style="font-size:11px;"><i class="fas fa-comment-dots me-1"></i>${escHtml(r.remarks.length > 55 ? r.remarks.slice(0, 55) + '...' : r.remarks)}</div>` :
                                '';
                            const photoHtml = (r.images && r.images.length > 0) ?
                                `<div class="d-flex align-items-center justify-content-center gap-1">
                               <img src="${escAttr(r.images[0].url)}" class="sv-mini-thumb" onclick="event.stopPropagation(); openDashLightbox('${escAttr(r.images[0].url)}')" alt="img">
                               ${r.images.length > 1 ? `<span class="badge bg-dark">+${r.images.length - 1}</span>` : ''}
                           </div>` :
                                '<span class="text-muted small">-</span>';

                            return `
                        <tr style="cursor:pointer;" onclick="openSiteVisitDetail(${r.id})">
                            <td class="text-center">${i + 1}</td>
                            <td class="text-nowrap"><div class="fw-semibold">${escHtml(r.visit_date)}</div><small class="text-muted">${escHtml(r.visit_time)}</small></td>
                            <td><div class="fw-semibold text-dark">${escHtml(r.customer_name)}</div><small class="text-muted">${escHtml(r.customer_contact_number)}</small></td>
                            <td><div class="fw-semibold text-primary">${escHtml(r.employee_name)}</div><small class="text-muted">${escHtml(r.phase_name)}</small></td>
                            <td style="max-width: 260px;"><div class="small text-dark">${escHtml(descShort)}</div>${remShort}</td>
                            <td class="text-center">${photoHtml}</td>
                            <td class="text-center">${statusBadge(r.status)}</td>
                            <td class="text-center"><button type="button" class="btn btn-light border text-info dd-action-btn" onclick="event.stopPropagation(); openSiteVisitDetail(${r.id})" title="View Full Visit"><i class="fas fa-eye"></i></button></td>
                        </tr>`;
                        }).join('');

                        const mobileCards = rows.map((r, i) => {
                            const thumbStrip = (r.images && r.images.length > 0) ?
                                `<div class="d-flex flex-wrap gap-1 mt-2">${r.images.map(img => `<img src="${escAttr(img.url)}" class="sv-thumb" onclick="event.stopPropagation(); openDashLightbox('${escAttr(img.url)}')" alt="Visit">`).join('')}</div>` :
                                '';
                            return `
                        <div class="dd-m-card">
                            <div class="dd-m-head" onclick="toggleDdCard(this)">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <span class="badge bg-dark" style="font-size:9.5px;">#${i + 1}</span>
                                        <span class="fw-bold text-primary" style="font-size:11px;">${escHtml(r.visit_date)}</span>
                                        <small class="text-muted" style="font-size:10px;">${escHtml(r.visit_time)}</small>
                                        ${r.images_count > 0 ? `<span class="badge bg-info bg-opacity-10 text-info" style="font-size:9.5px;"><i class="fas fa-camera me-1"></i>${r.images_count}</span>` : ''}
                                    </div>
                                    <div class="fw-semibold text-dark text-truncate mt-1" style="font-size:12px;">${escHtml(r.customer_name)}</div>
                                </div>
                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                    ${statusBadge(r.status)}
                                    <span class="exec-toggle-pill"><i class="fas fa-plus dd-acc-icon"></i></span>
                                </div>
                            </div>
                            <div class="dd-m-body">
                                <div class="dd-kv"><span class="text-muted">Contact</span><strong>${escHtml(r.customer_contact_number)}</strong></div>
                                <div class="dd-kv"><span class="text-muted">Employee</span><strong class="text-end">${escHtml(r.employee_name)} (${escHtml(r.designation)})</strong></div>
                                <div class="dd-kv"><span class="text-muted">Phase</span><strong>${escHtml(r.phase_name)}</strong></div>
                                <div class="mt-2 p-2 rounded bg-light border small"><div class="fw-bold text-secondary mb-1" style="font-size:10.5px;">DESCRIPTION</div><div class="text-dark">${escHtml(r.description || 'No description provided.')}</div></div>
                                ${r.remarks ? `<div class="mt-1 p-2 rounded bg-primary bg-opacity-10 small"><strong class="text-primary">Remarks:</strong> ${escHtml(r.remarks)}</div>` : ''}
                                ${thumbStrip}
                                <div class="text-end mt-2 pt-2 border-top"><button type="button" class="btn btn-sm btn-primary py-0 px-2" style="font-size:11px;" onclick="openSiteVisitDetail(${r.id})"><i class="fas fa-expand me-1"></i>Full Details</button></div>
                            </div>
                        </div>`;
                        }).join('');

                        $('#ddModalBody').html(`
                    <div class="table-responsive d-none d-md-block bg-white rounded border" style="max-height: 60vh;">
                        <table class="table table-bordered table-hover dd-table">
                            <thead><tr><th class="text-center">#</th><th>Date / Time</th><th>Customer</th><th>Employee / Phase</th><th>Description &amp; Remarks</th><th class="text-center">Photos</th><th class="text-center">Status</th><th class="text-center">View</th></tr></thead>
                            <tbody>${desktopTrs}</tbody>
                        </table>
                    </div>
                    <div class="d-md-none">${mobileCards}</div>`);

                        $('#ddFooterSummary').html(`
                    <span class="badge bg-info text-dark">${rows.length} Visits</span>
                    <span class="text-success fw-semibold">Approved: ${apprCnt}</span>
                    <span class="text-warning fw-semibold">Pending: ${pendCnt}</span>
                    <span class="text-danger fw-semibold">Rejected: ${rejCnt}</span>`);
                        return;
                    }

                    // H. ALL 6 ENTITIES (EMPLOYEES | MEMBERS | LANDOWNERS | AGENTS | CUSTOMERS | VENDORS)
                    const actCnt = rows.filter(r => r.status === 'active').length;
                    const pendCnt = rows.filter(r => r.status === 'pending').length;
                    const inactCnt = rows.length - actCnt - pendCnt;

                    const isLandowner = (type === 'landowners');
                    const isCustomer = (type === 'customers');
                    const subColTitle = {
                        employees: 'Designation',
                        members: 'Designation / Sponsor',
                        landowners: 'Phase / Mauza & Khesra',
                        agents: 'Phase',
                        customers: 'Team Head / Associate',
                        vendors: 'Vendor Type'
                    } [type] || 'Details';

                    let totalLandVal = 0;
                    const desktopTrs = rows.map((r, i) => {
                        if (isLandowner) totalLandVal += Number(r.total_value || 0);
                        const codeSub = isLandowner ? (r.land_id || '') : (isCustomer ? (r.customer_code ||
                            '') : '');
                        const detailSub = (r.extra && r.extra !== '-') ?
                            `<small class="text-muted d-block">${escHtml(r.extra)}</small>` : '';

                        return `
                    <tr>
                        <td class="text-center">${i + 1}</td>
                        <td class="text-nowrap"><div class="fw-bold text-primary">${escHtml(r.code)}</div>${codeSub ? `<small class="text-muted">${escHtml(codeSub)}</small>` : ''}</td>
                        <td class="fw-semibold">${escHtml(r.name)}</td>
                        <td><div>${escHtml(r.subtitle)}</div>${detailSub}</td>
                        <td class="text-nowrap">${escHtml(r.mobile)}</td>
                        ${isLandowner ? `<td class="text-end fw-bold text-dark tabular-nums text-nowrap">${fmtINR(r.total_value)}</td>` : ''}
                        <td class="text-nowrap">${escHtml(r.company_code)} / ${escHtml(r.branch_name)}</td>
                        <td class="text-nowrap">${escHtml(r.doj)}</td>
                        <td class="text-center">${statusBadge(r.status)}</td>
                    </tr>`;
                    }).join('');

                    const mobileCards = rows.map((r) => `
                <div class="dd-m-card">
                    <div class="dd-m-head" onclick="toggleDdCard(this)">
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold text-dark text-truncate" style="font-size:12px;">${escHtml(r.name)}</div>
                            <small class="text-muted">${escHtml(r.code)} &bull; ${escHtml(r.subtitle)}</small>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            ${statusBadge(r.status)}
                            <span class="exec-toggle-pill"><i class="fas fa-plus dd-acc-icon"></i></span>
                        </div>
                    </div>
                    <div class="dd-m-body">
                        ${isLandowner ? `<div class="dd-kv"><span class="text-muted">Land ID / Khesra</span><strong class="text-end">${escHtml(r.land_id)} (${escHtml(r.extra)})</strong></div>` : ''}
                        ${isLandowner ? `<div class="dd-kv"><span class="text-muted">Agent / Value</span><strong>${escHtml(r.agent_name)} &bull; ${fmtINR(r.total_value)}</strong></div>` : ''}
                        ${isCustomer ? `<div class="dd-kv"><span class="text-muted">Customer Code</span><strong>${escHtml(r.customer_code)}</strong></div>` : ''}
                        ${(!isLandowner && r.extra && r.extra !== '-') ? `<div class="dd-kv"><span class="text-muted">${type === 'members' ? 'Sponsor' : (isCustomer ? 'Associate' : 'Stage')}</span><strong class="text-end">${escHtml(r.extra)}</strong></div>` : ''}
                        <div class="dd-kv"><span class="text-muted">Mobile</span><strong>${escHtml(r.mobile)}</strong></div>
                        <div class="dd-kv"><span class="text-muted">Company / Branch</span><strong>${escHtml(r.company_code)} / ${escHtml(r.branch_name)}</strong></div>
                        <div class="dd-kv"><span class="text-muted">Date</span><strong>${escHtml(r.doj)}</strong></div>
                    </div>
                </div>`).join('');

                    const tfootHtml = isLandowner ?
                        `<tfoot><tr><th colspan="5" class="text-end">Total Land Value (${rows.length}):</th><th class="text-end text-success tabular-nums">${fmtINR(totalLandVal)}</th><th colspan="3"></th></tr></tfoot>` :
                        '';

                    $('#ddModalBody').html(`
                <div class="table-responsive d-none d-md-block bg-white rounded border" style="max-height: 60vh;">
                    <table class="table table-bordered table-hover dd-table">
                        <thead><tr><th class="text-center">#</th><th>ID</th><th>Name</th><th>${escHtml(subColTitle)}</th><th>Mobile</th>${isLandowner ? '<th class="text-end">Land Value</th>' : ''}<th>Company / Branch</th><th>Date</th><th class="text-center">Status</th></tr></thead>
                        <tbody>${desktopTrs}</tbody>
                        ${tfootHtml}
                    </table>
                </div>
                <div class="d-md-none">${mobileCards}</div>`);

                    $('#ddFooterSummary').html(`
                <span class="badge bg-primary">${rows.length} Total</span>
                <span class="text-success fw-semibold">Active: ${actCnt}</span>
                <span class="text-warning fw-semibold">Pending: ${pendCnt}</span>
                <span class="text-danger fw-semibold">Inactive: ${inactCnt}</span>
                ${isLandowner ? `<span class="text-info fw-bold">Value: ${fmtCompactINR(totalLandVal)}</span>` : ''}`);
                };

                window.loadDrilldownData = function() {
                    const params = buildFilterParams();
                    params.type = ddState.type;
                    if (ddState.headCode) params.head_code = ddState.headCode;
                    if (ddState.onlyPending) params.only_pending = 1;
                    if (ddState.type === 'occasions') params.occasion_scope = ddState.occasionScope || 'range';

                    $('#ddModalBody').html(
                        '<div class="text-center py-5 text-muted"><div class="spinner-border text-primary mb-2"></div><div class="small">Fetching records...</div></div>'
                    );

                    $.ajax({
                        url: '/api/v1/dashboard-analytics/drilldown',
                        type: 'GET',
                        data: params,
                        headers: reqHeaders,
                        success: function(res) {
                            if (!res || res.status !== 'success') return;
                            const d = res.data;
                            ddState.type = d.type || ddState.type;
                            ddState.rows = d.rows || [];
                            ddState.actions = d.actions || {};
                            ddState.isSingleDay = Boolean(d.is_single_day);

                            $('#ddModalTitle').text(d.title);
                            $('#ddModalSubtitle').text(d.period_label);
                            $('#ddPendingBadge').toggleClass('d-none', !ddState.onlyPending);

                            const isFin = (ddState.type === 'income' || ddState.type === 'expense');
                            const isOcc = (ddState.type === 'occasions');
                            const isStatusFilterable = !ddState.onlyPending && ['site_visits',
                                'employees', 'members', 'landowners', 'agents', 'customers',
                                'vendors'
                            ].includes(ddState.type);
                            $('#ddModeFilterGroup').toggleClass('d-none', !isFin);
                            $('#ddStatusFilterGroup').toggleClass('d-none', !isStatusFilterable);
                            $('#ddOccFilterGroup').toggleClass('d-none', !isOcc);

                            const $newBtn = $('#ddQuickCreateBtn');
                            const $newTxt = $('#ddQuickCreateText');
                            if (ddState.type === 'income' && ddState.actions.can_create_receipt) {
                                $newBtn.attr('href', `/${portal}/payments/collect`).removeClass(
                                    'd-none');
                                $newTxt.text('New Receipt');
                            } else if (ddState.type === 'expense' && ddState.actions.can_create_dv) {
                                $newBtn.attr('href', `/${portal}/debit-vouchers`).removeClass('d-none');
                                $newTxt.text('New DV');
                            } else if (ddState.type === 'bookings' && ddState.actions
                                .can_create_booking) {
                                $newBtn.attr('href', `/${portal}/bookings/create`).removeClass(
                                    'd-none');
                                $newTxt.text('New Booking');
                            } else if (ddState.type === 'site_visits') {
                                $newBtn.attr('href', `/${portal}/site-visits`).removeClass('d-none');
                                $newTxt.text('Site Visits');
                            } else if (['attendance_present', 'attendance_late', 'attendance_absent']
                                .includes(ddState.type)) {
                                $newBtn.attr('href', `/${portal}/attendance`).removeClass('d-none');
                                $newTxt.text('Full Matrix');
                            } else if (ddState.type === 'attendance_leave' || ddState.type ===
                                'leaves') {
                                $newBtn.attr('href', `/${portal}/leave-applications`).removeClass(
                                    'd-none');
                                $newTxt.text('Leaves Page');
                            } else {
                                $newBtn.addClass('d-none');
                            }

                            renderDrilldownView();
                        },
                        error: function(xhr) {
                            $('#ddModalBody').html(
                                `<div class="alert alert-danger m-2">${escHtml(xhr.responseJSON?.message || 'Failed to load drilldown data.')}</div>`
                            );
                        }
                    });
                };

                window.openDashDrilldown = function(type, opts) {
                    const cfg = (typeof opts === 'string') ? {
                        headCode: opts,
                        onlyPending: false
                    } : (opts || {});
                    ddState.type = type;
                    ddState.headCode = cfg.headCode || '';
                    ddState.onlyPending = Boolean(cfg.onlyPending);
                    ddState.occasionScope = cfg.occasionScope || 'range';
                    ddState.mode = 'all';
                    ddState.status = 'all';
                    ddState.occType = 'all';

                    $('#ddSearchInput').val('');
                    $('.dd-mode-btn').removeClass('active').filter('[data-mode="all"]').addClass('active');
                    $('.dd-status-btn').removeClass('active').filter('[data-st="all"]').addClass('active');
                    $('.dd-occ-btn').removeClass('active').filter('[data-occ="all"]').addClass('active');

                    $('#dashDrilldownModal').modal('show');
                    window.loadDrilldownData();
                };

                // ============================================================
                // LEAVE APPLICATION DETAIL MODAL
                // ============================================================
                window.openLeaveDetailModal = function(rowIdx) {
                    const lv = (ddState._renderedLeaveRows || [])[rowIdx];
                    if (!lv) return;

                    const redirectUrl = lv.user_type === 'member' ? `/${portal}/member-leave-applications` :
                        `/${portal}/leave-applications`;
                    $('#lvRedirectPageBtn').attr('href', redirectUrl);

                    $('#lvDetailModalBody').html(`
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0">${escHtml(lv.employee_name)}</h6>
                                <small class="text-muted">${escHtml(lv.employee_code)} &bull; ${escHtml(lv.designation)} (${escHtml(lv.department)})</small>
                            </div>
                            ${statusBadge(lv.status)}
                        </div>
                        <div class="row g-2 small">
                            <div class="col-6 col-md-4"><span class="text-muted d-block">Application Type</span><strong>${escHtml(lv.application_type)}</strong></div>
                            <div class="col-6 col-md-4"><span class="text-muted d-block">Leave Dates</span><strong class="text-primary">${escHtml(lv.dates_label || '-')}</strong></div>
                            <div class="col-6 col-md-4"><span class="text-muted d-block">Duration</span><strong>${escHtml(lv.approved_duration)}</strong></div>
                            <div class="col-6 col-md-4"><span class="text-muted d-block">Company / Branch</span><strong>${escHtml(lv.company_code)} / ${escHtml(lv.branch_name)}</strong></div>
                            <div class="col-6 col-md-4"><span class="text-muted d-block">Applied To</span><strong>${escHtml(lv.applied_to || '-')}</strong></div>
                            <div class="col-6 col-md-4"><span class="text-muted d-block">Contact</span><strong>${escHtml(lv.mobile || '-')}</strong></div>
                        </div>
                    </div>
                </div>
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body p-3">
                        <div class="small fw-bold text-uppercase text-secondary mb-1"><i class="fas fa-align-left text-primary me-1"></i>Reason</div>
                        <p class="mb-0 text-dark small" style="white-space: pre-line;">${escHtml(lv.reason || 'No reason provided.')}</p>
                    </div>
                </div>
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-3">
                        <div class="small fw-bold text-uppercase text-secondary mb-1"><i class="fas fa-comment-dots text-warning me-1"></i>Management / Approver Remarks</div>
                        <p class="mb-0 text-dark small" style="white-space: pre-line;">${escHtml(lv.remarks || 'No remarks yet.')}</p>
                    </div>
                </div>
            `);

                    $('#dashLeaveDetailModal').modal('show');
                };

                // ============================================================
                // SITE VISIT FULL DETAIL + PHOTO LIGHTBOX
                // ============================================================
                window.openSiteVisitDetail = function(visitId) {
                    const visit = (ddState.rows || []).find(r => Number(r.id) === Number(visitId));
                    if (!visit) return;

                    const galleryHtml = (visit.images && visit.images.length > 0) ?
                        `<div class="d-flex flex-wrap gap-2 mt-2">${visit.images.map(img => `<img src="${escAttr(img.url)}" class="sv-thumb" onclick="openDashLightbox('${escAttr(img.url)}')" alt="Site Visit Photo" title="Click to enlarge">`).join('')}</div>` :
                        '<div class="text-muted small fst-italic mt-1">No photos uploaded for this visit.</div>';

                    $('#svDetailModalBody').html(`
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2 pb-2 border-bottom">
                            <div><h6 class="fw-bold text-dark mb-0">${escHtml(visit.customer_name)}</h6><small class="text-muted"><i class="fas fa-phone me-1"></i>${escHtml(visit.customer_contact_number)}</small></div>
                            ${statusBadge(visit.status)}
                        </div>
                        <div class="row g-2 small">
                            <div class="col-6 col-md-4"><span class="text-muted d-block">Visit Date &amp; Time</span><strong>${escHtml(visit.visit_date)} • ${escHtml(visit.visit_time)}</strong></div>
                            <div class="col-6 col-md-4"><span class="text-muted d-block">Employee</span><strong>${escHtml(visit.employee_name)} ${visit.employee_code ? '(' + escHtml(visit.employee_code) + ')' : ''}</strong></div>
                            <div class="col-6 col-md-4"><span class="text-muted d-block">Designation</span><strong>${escHtml(visit.designation)}</strong></div>
                            <div class="col-6 col-md-4"><span class="text-muted d-block">Phase</span><strong>${escHtml(visit.phase_name)}</strong></div>
                            <div class="col-6 col-md-4"><span class="text-muted d-block">Company / Branch</span><strong>${escHtml(visit.company_code)} / ${escHtml(visit.branch_name)}</strong></div>
                            <div class="col-6 col-md-4"><span class="text-muted d-block">Approved By</span><strong>${escHtml(visit.approved_by || '-')}</strong></div>
                        </div>
                    </div>
                </div>
                <div class="card border-0 shadow-sm mb-3"><div class="card-body p-3"><div class="small fw-bold text-uppercase text-secondary mb-1"><i class="fas fa-align-left text-primary me-1"></i>Visit Description</div><p class="mb-0 text-dark small" style="white-space: pre-line;">${escHtml(visit.description || 'No description provided.')}</p></div></div>
                <div class="card border-0 shadow-sm mb-3"><div class="card-body p-3"><div class="small fw-bold text-uppercase text-secondary mb-1"><i class="fas fa-comment-dots text-warning me-1"></i>Checker / Approver Remarks</div><p class="mb-0 text-dark small" style="white-space: pre-line;">${escHtml(visit.remarks || 'No remarks added yet.')}</p></div></div>
                <div class="card border-0 shadow-sm"><div class="card-body p-3"><div class="small fw-bold text-uppercase text-secondary"><i class="fas fa-images text-info me-1"></i>Attached Photos (${visit.images_count || 0})</div>${galleryHtml}</div></div>
            `);

                    $('#dashSiteVisitDetailModal').modal('show');
                };

                window.openDashLightbox = function(imgUrl) {
                    if (!imgUrl) return;
                    $('#lightboxImgEl').attr('src', imgUrl);
                    $('#lightboxDownloadLink').attr('href', imgUrl);
                    $('#dashImageLightboxModal').modal('show');
                };

                $('#ddSearchInput').on('input', renderDrilldownView);

                $('.dd-mode-btn').on('click', function() {
                    $('.dd-mode-btn').removeClass('active');
                    $(this).addClass('active');
                    ddState.mode = $(this).data('mode');
                    renderDrilldownView();
                });

                $('.dd-status-btn').on('click', function() {
                    $('.dd-status-btn').removeClass('active');
                    $(this).addClass('active');
                    ddState.status = $(this).data('st');
                    renderDrilldownView();
                });

                $('.dd-occ-btn').on('click', function() {
                    $('.dd-occ-btn').removeClass('active');
                    $(this).addClass('active');
                    ddState.occType = $(this).data('occ');
                    renderDrilldownView();
                });

                // ============================================================
                // VIEW / PRINT / EDIT HOOKS (RECEIPT & DEBIT VOUCHER)
                // ============================================================
                window.openDashPreview = function(source, id, label) {
                    previewState = {
                        source: source,
                        id: Number(id)
                    };
                    $('#dashPreviewTitle').html(
                        `<i class="fas fa-file-invoice me-2 text-warning"></i>${escHtml(label)}`);
                    $('#dashPreviewLoader').show();

                    const url = source === 'receipt' ?
                        `/${portal}/payments/print/${id}?token=${encodeURIComponent(apiToken)}` :
                        `/${portal}/debit_vouchers/print/${id}?mode=view&token=${encodeURIComponent(apiToken)}`;

                    $('#dashPreviewFrame').attr('src', url);

                    const canEdit = source === 'receipt' ? Boolean(ddState.actions.can_edit_receipt) : Boolean(
                        ddState.actions.can_edit_dv);
                    $('#btnPreviewEdit').toggleClass('d-none', !canEdit);
                    $('#btnPreviewPrint').toggleClass('d-none', !ddState.actions.can_print);

                    $('#dashPreviewModal').modal('show');
                };

                window.printActivePreview = function() {
                    if (!previewState.id) return;
                    const url = previewState.source === 'receipt' ?
                        `/${portal}/payments/print/${previewState.id}?token=${encodeURIComponent(apiToken)}` :
                        `/${portal}/debit_vouchers/print/${previewState.id}?mode=print&token=${encodeURIComponent(apiToken)}`;
                    window.open(url, '_blank');
                };

                window.editActivePreview = function() {
                    if (!previewState.id) return;
                    const src = previewState.source;
                    const id = previewState.id;
                    $('#dashPreviewModal').modal('hide');
                    setTimeout(() => {
                        if (src === 'receipt') window.openDashEditReceipt(id);
                        else window.openDashEditDv(id);
                    }, 220);
                };

                $('#dashPreviewModal').on('hidden.bs.modal', function() {
                    $('#dashPreviewFrame').attr('src', 'about:blank');
                });

                window.openDashEditDv = function(id) {
                    if (typeof window.editVoucher === 'function') {
                        window.editVoucher(id);
                    } else {
                        window.location.href = `/${portal}/debit-vouchers-directory`;
                    }
                };

                window.loadLedgerReport = function() {
                    window.loadDashboardData();
                    if ($('#dashDrilldownModal').hasClass('show')) {
                        window.loadDrilldownData();
                    }
                };

                $('#der_mode').on('change', function() {
                    const isCash = $(this).val() === 'Cash';
                    $('.der-bank-field').toggleClass('d-none', isCash);
                    if (isCash) $('.der-bank-field input').val('');
                });

                window.openDashEditReceipt = function(id) {
                    $.ajax({
                        url: `/api/v1/payments/${id}`,
                        type: 'GET',
                        headers: reqHeaders,
                        success: function(res) {
                            if (res.status !== 'success' || !res.data) {
                                if (window.Swal) Swal.fire('Error', 'Unable to fetch receipt details.',
                                    'error');
                                return;
                            }
                            const d = res.data;
                            $('#der_id').val(d.id);
                            $('#der_company').val(d.company ? d.company.company_name : '-');
                            $('#der_customer').val(d.booking?.customer?.customer_name || d.customer
                                ?.customer_name || '-');
                            $('#der_type').val(d.receipt_type || '-');
                            $('#der_booking').val(d.booking ? d.booking.booking_number : 'Direct');
                            $('#der_amount').val(d.amount);
                            $('#der_receipt_no').val(d.receipt_no);
                            $('#der_admission_no').val(d.admission_no || '');
                            $('#der_passbook_no').val(d.passbook_no || d.booking?.passbook_no || '');
                            $('#der_date').val(d.receipt_date || '');
                            $('#der_mode').val(d.payment_mode || 'Cash').trigger('change');
                            setTimeout(() => {
                                $('#der_sender_bank').val(d.sender_bank || '');
                                $('#der_bank_name').val(d.bank_name || '');
                                $('#der_chq_no').val(d.chq_no || '');
                                $('#der_chq_date').val(d.chq_date || '');
                            }, 40);
                            $('#dashEditReceiptModal').modal('show');
                        }
                    });
                };

                $('#dashEditReceiptForm').on('submit', function(e) {
                    e.preventDefault();
                    const id = $('#der_id').val();
                    const $btn = $('#btnDashUpdateReceipt');
                    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Updating...');

                    $.ajax({
                        url: `/api/v1/payments/update/${id}`,
                        type: 'PUT',
                        headers: reqHeaders,
                        data: $(this).serialize(),
                        success: function(res) {
                            if (res.status === 'success') {
                                $('#dashEditReceiptModal').modal('hide');
                                if (window.Swal) Swal.fire('Updated!', res.message ||
                                    'Receipt updated.', 'success');
                                window.loadDashboardData();
                                if ($('#dashDrilldownModal').hasClass('show')) window
                                    .loadDrilldownData();
                            } else if (window.Swal) {
                                Swal.fire('Error', res.message || 'Update failed', 'error');
                            }
                        },
                        error: function(err) {
                            if (window.Swal) Swal.fire('Error', err.responseJSON?.message ||
                                'Update failed', 'error');
                        },
                        complete: function() {
                            $btn.prop('disabled', false).html(
                                '<i class="fas fa-save me-1"></i>Update Receipt');
                        }
                    });
                });

                // ============================================================
                // FILTER & PRESET EVENTS
                // ============================================================
                $('input[name="dashFilterMode"]').on('change', function() {
                    const isDate = $(this).val() === 'date_range';
                    $('.dash-month-inputs').toggleClass('d-none', isDate);
                    $('.dash-date-inputs').toggleClass('d-none', !isDate);
                    $('.preset-btn').removeClass('active');
                    window.loadDashboardData();
                });

                $('#dashCompanyFilter').on('change', function() {
                    populateBranches($(this).val());
                    window.loadDashboardData();
                });

                $('#dashBranchFilter, #dashStartMonth, #dashEndMonth, #dashStartDate, #dashEndDate').on('change',
                    function() {
                        if ($(this).is('#dashStartMonth, #dashEndMonth, #dashStartDate, #dashEndDate')) {
                            $('.preset-btn').removeClass('active');
                        }
                        window.loadDashboardData();
                    });

                $('.preset-btn').on('click', function() {
                    const preset = $(this).data('preset');
                    $('.preset-btn').removeClass('active');
                    $(this).addClass('active');

                    const now = new Date();
                    const y = now.getFullYear(),
                        m = now.getMonth() + 1,
                        d = now.getDate();

                    if (preset === 'today') {
                        const tStr = `${y}-${pad2(m)}-${pad2(d)}`;
                        $('#modeDateRange').prop('checked', true);
                        $('.dash-month-inputs').addClass('d-none');
                        $('.dash-date-inputs').removeClass('d-none');
                        $('#dashStartDate').val(tStr);
                        $('#dashEndDate').val(tStr);
                    } else {
                        $('#modeMonthRange').prop('checked', true);
                        $('.dash-month-inputs').removeClass('d-none');
                        $('.dash-date-inputs').addClass('d-none');
                        if (preset === 'this_month') {
                            const ym = `${y}-${pad2(m)}`;
                            $('#dashStartMonth').val(ym);
                            $('#dashEndMonth').val(ym);
                        } else if (preset === 'last_month') {
                            const prev = new Date(y, m - 2, 1);
                            const ym = `${prev.getFullYear()}-${pad2(prev.getMonth() + 1)}`;
                            $('#dashStartMonth').val(ym);
                            $('#dashEndMonth').val(ym);
                        } else if (preset === 'last_3_months') {
                            const st = new Date(y, m - 3, 1);
                            $('#dashStartMonth').val(`${st.getFullYear()}-${pad2(st.getMonth() + 1)}`);
                            $('#dashEndMonth').val(`${y}-${pad2(m)}`);
                        } else if (preset === 'this_fy') {
                            const fyY = m >= 4 ? y : (y - 1);
                            $('#dashStartMonth').val(`${fyY}-04`);
                            $('#dashEndMonth').val(`${fyY + 1}-03`);
                        }
                    }
                    window.loadDashboardData();
                });

                $(document).on('click.execDash', '.company-row-clickable', function() {
                    const cid = String($(this).data('cid'));
                    if ($('#dashCompanyFilter option[value="' + cid + '"]').length) {
                        $('#dashCompanyFilter').val(cid).trigger('change');
                    }
                });

                $('#btnDashRefresh').on('click', window.loadDashboardData);

                $('#btnDashExportCsv').on('click', function() {
                    const params = buildFilterParams();
                    params.token = apiToken;
                    window.open(`/${portal}/dashboard/export-csv?${$.param(params)}`, '_blank');
                });

                // ============================================================
                // CEO / DIRECTOR BIOMETRIC LOGIN REGISTRATION WIDGET
                // ============================================================
                function b64urlToBufDash(b64) {
                    const pad = '='.repeat((4 - b64.length % 4) % 4);
                    const bin = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
                    return Uint8Array.from(bin, c => c.charCodeAt(0));
                }

                function bufToB64urlDash(buf) {
                    const bytes = new Uint8Array(buf);
                    let str = '';
                    for (let i = 0; i < bytes.byteLength; i++) str += String.fromCharCode(bytes[i]);
                    return btoa(str).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
                }

                let boardBioStatus = {
                    eligible: false,
                    registered: false,
                    portal_type: portal,
                    identifier: '',
                    full_name: '',
                    last_used_at: null
                };

                function updateBoardBioButtonUI() {
                    const $btn = $('#btnBoardBiometric');
                    const $ico = $('#btnBoardBioIcon');
                    if (!boardBioStatus.eligible || !window.PublicKeyCredential) {
                        $btn.addClass('d-none');
                        return;
                    }
                    $btn.removeClass('d-none');
                    if (boardBioStatus.registered) {
                        $btn.attr('title', 'Biometric Login Active (Click to Re-register or Disable)')
                            .css({
                                background: '#DCFCE7',
                                borderColor: '#22C55E',
                                color: '#15803D'
                            });
                        $ico.attr('class', 'fas fa-fingerprint text-success');
                    } else {
                        $btn.attr('title', 'Register Fingerprint / Biometric Login')
                            .css({
                                background: '#FEF3C7',
                                borderColor: '#D69E2E',
                                color: '#975A16'
                            });
                        $ico.attr('class', 'fas fa-fingerprint text-warning');
                    }
                }

                function fetchBoardBioStatus() {
                    if (!window.PublicKeyCredential) return;
                    $.ajax({
                        url: '/api/v1/admin/auth/board/biometric/status',
                        type: 'GET',
                        headers: reqHeaders,
                        success: function(res) {
                            if (res && res.status === 'success' && res.eligible) {
                                boardBioStatus = res;
                                if (res.registered && res.identifier) {
                                    localStorage.setItem('board_bio_id_' + res.portal_type, res.identifier);
                                    localStorage.setItem('board_bio_name_' + res.portal_type, res
                                        .full_name || '');
                                }
                                updateBoardBioButtonUI();
                            }
                        }
                    });
                }

                async function captureAndRegisterBoardBiometric() {
                    try {
                        const optRes = await $.ajax({
                            url: '/api/v1/admin/auth/board/biometric/register-options',
                            type: 'POST',
                            headers: reqHeaders
                        });

                        if (!optRes || optRes.status !== 'success') {
                            if (window.Swal) Swal.fire('Error', optRes?.message || 'Challenge generate nahi hua.',
                                'error');
                            return;
                        }

                        const o = optRes.options;
                        const publicKey = {
                            challenge: b64urlToBufDash(o.challenge),
                            rp: o.rp,
                            user: {
                                id: b64urlToBufDash(o.user.id),
                                name: o.user.name,
                                displayName: o.user.displayName
                            },
                            pubKeyCredParams: o.pubKeyCredParams,
                            authenticatorSelection: o.authenticatorSelection,
                            timeout: o.timeout || 60000
                        };

                        const cred = await navigator.credentials.create({
                            publicKey: publicKey
                        });
                        if (!cred) return;

                        const saveRes = await $.ajax({
                            url: '/api/v1/admin/auth/board/biometric/register',
                            type: 'POST',
                            headers: reqHeaders,
                            data: {
                                credential_id: cred.id,
                                clientDataJSON: bufToB64urlDash(cred.response.clientDataJSON)
                            }
                        });

                        if (saveRes && saveRes.status === 'success') {
                            localStorage.setItem('board_bio_id_' + saveRes.portal_type, saveRes.identifier || '');
                            localStorage.setItem('board_bio_name_' + saveRes.portal_type, saveRes.full_name || '');
                            fetchBoardBioStatus();
                            if (window.Swal) {
                                Swal.fire('Enabled!', saveRes.message, 'success');
                            }
                        }
                    } catch (err) {
                        const msg = (err && err.responseJSON && err.responseJSON.message) ?
                            err.responseJSON.message :
                            (err && err.name === 'NotAllowedError' ?
                                'Biometric scan cancel ho gaya ya timeout ho gaya.' :
                                'Biometric register nahi ho paya. Ensure HTTPS aur device lock screen ON hai.');
                        if (window.Swal) Swal.fire('Biometric', msg, 'warning');
                    }
                }

                $('#btnBoardBiometric').on('click', function() {
                    if (!window.Swal) {
                        captureAndRegisterBoardBiometric();
                        return;
                    }

                    if (boardBioStatus.registered) {
                        Swal.fire({
                            title: 'Biometric Login Active',
                            html: `<div class="small text-muted mb-2">Last used: <strong>${escHtml(boardBioStatus.last_used_at || 'Just now')}</strong></div>
                           <div class="small">Kya aap is device par dubara fingerprint register karna chahte hain ya disable karna chahte hain?</div>`,
                            icon: 'success',
                            showCancelButton: true,
                            showDenyButton: true,
                            confirmButtonText: '<i class="fas fa-fingerprint me-1"></i>Re-register This Device',
                            denyButtonText: '<i class="fas fa-trash me-1"></i>Disable Biometric',
                            cancelButtonText: 'Close',
                            confirmButtonColor: '#1A365D',
                            denyButtonColor: '#DC3545'
                        }).then((r) => {
                            if (r.isConfirmed) {
                                captureAndRegisterBoardBiometric();
                            } else if (r.isDenied) {
                                $.ajax({
                                    url: '/api/v1/admin/auth/board/biometric/remove',
                                    type: 'DELETE',
                                    headers: reqHeaders,
                                    success: function(res) {
                                        localStorage.removeItem('board_bio_id_' +
                                            boardBioStatus.portal_type);
                                        localStorage.removeItem('board_bio_name_' +
                                            boardBioStatus.portal_type);
                                        fetchBoardBioStatus();
                                        Swal.fire('Disabled', res.message ||
                                            'Biometric removed.', 'info');
                                    }
                                });
                            }
                        });
                    } else {
                        Swal.fire({
                            title: 'Enable Biometric Login',
                            text: 'Apna Fingerprint / Face ID register karein taaki agli baar bina OTP ya Passkey ke seedha login ho sakein.',
                            icon: 'info',
                            showCancelButton: true,
                            confirmButtonText: '<i class="fas fa-fingerprint me-1"></i>Register Now',
                            confirmButtonColor: '#1A365D'
                        }).then((r) => {
                            if (r.isConfirmed) {
                                captureAndRegisterBoardBiometric();
                            }
                        });
                    }
                });


                // INIT CONTEXT
                $.ajax({
                    url: '/api/v1/dashboard-analytics/init-context',
                    type: 'GET',
                    headers: reqHeaders,
                    success: function(res) {
                        if (!res || res.status !== 'success') return;
                        const meta = res.data;
                        allBranchesCache = meta.branches || [];

                        const roleLabel = String(meta.role_level || 'Executive').replace('_', ' ')
                            .toUpperCase();
                        $('#dashRoleBadge').text(roleLabel);

                        if (!meta.can_export) $('#btnDashExportCsv').addClass('d-none');

                        const $comp = $('#dashCompanyFilter');
                        let compHtml = '';
                        if (meta.can_select_all_companies) {
                            compHtml += '<option value="all">All Companies (Group)</option>';
                        } else if (meta.is_multi_company_dir) {
                            compHtml += '<option value="all">All Assigned Companies</option>';
                        }
                        (meta.companies || []).forEach(c => {
                            compHtml +=
                                `<option value="${c.id}">${escHtml(c.company_name)} (${escHtml(c.company_code || '')})</option>`;
                        });
                        $comp.html(compHtml);

                        if (meta.locked_company_id) {
                            $comp.val(String(meta.locked_company_id)).prop('disabled', true);
                            $('#dashScopeTitle').text(meta.companies[0]?.company_name ||
                                'Company Overview');
                        } else if (meta.is_multi_company_dir) {
                            $comp.val('all').prop('disabled', false);
                            $('#dashScopeTitle').text('Assigned Companies Overview');
                        } else {
                            $comp.val('all').prop('disabled', false);
                            $('#dashScopeTitle').text('Group Financial Overview');
                        }

                        $('#dashStartMonth').val(meta.default_month);
                        $('#dashEndMonth').val(meta.default_month);
                        $('#dashStartDate').val(meta.default_start_date);
                        $('#dashEndDate').val(meta.default_end_date);

                        populateBranches($comp.val());
                        window.loadDashboardData();
                        fetchBoardBioStatus();

                    },
                    error: function(xhr) {
                        if (xhr.status === 403) {
                            $('#execDashboardRoot').html(
                                '<div class="alert alert-warning shadow-sm"><i class="fas fa-lock me-2"></i>You do not have access to the Executive Dashboard.</div>'
                            );
                        }
                    }
                });
            }

            if (window.jQuery) {
                window.jQuery(function($) {
                    bootExecutiveDashboard($);
                });
            } else {
                window.addEventListener('DOMContentLoaded', function() {
                    if (window.jQuery) window.jQuery(function($) {
                        bootExecutiveDashboard($);
                    });
                });
            }
        })();
    </script>
@endpush
