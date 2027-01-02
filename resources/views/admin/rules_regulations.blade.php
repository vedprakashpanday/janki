@extends('layout.app')

@section('content')
    <style>
        :root {
            --rr-bg: #f6f5f0;
            --rr-surface: #ffffff;
            --rr-border: #e5e1d5;
            --rr-ink: #1e293b;
            --rr-muted: #64748b;
            --rr-gold: #b8923a;
            --rr-gold-soft: #f5efe0;
            --rr-navy: #0f172a;
        }

        #rulesMainContainer {
            min-height: calc(100vh - 90px);
        }

        /* ================= ADMIN TOOLBAR & CARDS ================= */
        .rr-page-header {
            background: var(--rr-surface);
            border: 1px solid var(--rr-border);
            border-radius: 14px;
            padding: 16px 20px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }

        .rr-icon-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: var(--rr-gold-soft);
            color: var(--rr-gold);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .rr-admin-card {
            background: var(--rr-surface);
            border: 1px solid var(--rr-border);
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        .rr-filter-pill {
            border: 1px solid var(--rr-border);
            background: #fff;
            color: var(--rr-muted);
            border-radius: 999px;
            padding: 6px 14px;
            font-size: 0.82rem;
            font-weight: 600;
            transition: all 0.2s ease;
            cursor: pointer;
            white-space: nowrap;
        }

        .rr-filter-pill:hover {
            border-color: var(--rr-gold);
            color: var(--rr-ink);
        }

        .rr-filter-pill.active {
            background: var(--rr-navy);
            border-color: var(--rr-navy);
            color: #fff;
        }

        .rr-table thead th {
            background: #faf8f3;
            color: #475569;
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-bottom: 1px solid var(--rr-border);
            padding: 12px 14px;
            white-space: nowrap;
        }

        .rr-table tbody td {
            padding: 13px 14px;
            border-bottom: 1px solid #f1efe9;
            vertical-align: middle;
        }

        .rr-table tbody tr:last-child td {
            border-bottom: none;
        }

        .rr-table tbody tr:hover {
            background: #fcfbf7;
        }

        .rr-mobile-rule-card {
            background: #fff;
            border: 1px solid var(--rr-border);
            border-radius: 12px;
            padding: 13px;
            margin-bottom: 10px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }

        .rr-badge-emp {
            background: #e0f2fe;
            color: #0369a1;
            font-weight: 600;
            font-size: 0.72rem;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .rr-badge-mem {
            background: #fef3c7;
            color: #92400e;
            font-weight: 600;
            font-size: 0.72rem;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .rr-badge-active {
            background: #dcfce7;
            color: #166534;
            font-weight: 600;
            font-size: 0.72rem;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .rr-badge-inactive {
            background: #fee2e2;
            color: #991b1b;
            font-weight: 600;
            font-size: 0.72rem;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .rr-btn-action {
            width: 34px;
            height: 34px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #fff;
            transition: all 0.15s ease;
        }

        .rr-btn-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
        }

        /* ================= OFFICIAL DOCUMENT PAPER & WATERMARK ================= */
        .user-view-container {
            width: 100%;
            box-sizing: border-box;
        }

        .document-paper {
            position: relative;
            width: 100%;
            max-width: 1080px;
            margin: 6px auto 24px auto;
            background: var(--rr-surface);
            padding: 28px 42px 42px 42px;
            border: 1px solid var(--rr-border);
            border-top: 4px solid var(--rr-gold);
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(15, 23, 42, 0.06);
            color: var(--rr-ink);
            box-sizing: border-box;
            overflow: hidden;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        /* Watermark Layer (Header ke neeche se start hota hai taaki header crisp dikhe) */
        .watermark-layer {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1;
            pointer-events: none;
            user-select: none;
            -webkit-user-select: none;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
        }

        .watermark-band {
            width: 100%;
            height: 600px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .watermark-band img {
            max-width: 50%;
            max-height: 340px;
            width: auto;
            height: auto;
            object-fit: contain;
            opacity: 0.06;
            filter: grayscale(15%);
            transform: rotate(-18deg);
            pointer-events: none;
            user-select: none;
            -webkit-user-drag: none;
        }

        .document-content-inner {
            position: relative;
            z-index: 2;
        }

        /* Company Header Wrapper */
        .company-header-wrap {
            width: 100%;
            box-sizing: border-box;
            margin-bottom: 4px;
            background: transparent;
        }

        .company-header-wrap img {
            max-width: 100%;
            height: auto;
            -webkit-user-drag: none;
        }

        .rr-fallback-header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            text-align: left;
            padding: 4px 2px 8px 2px;
            flex-wrap: wrap;
        }

        .rr-fallback-header img {
            max-height: 64px;
            width: auto;
            object-fit: contain;
            -webkit-user-drag: none;
        }

        .rr-header-divider {
            height: 3px;
            border: none;
            border-top: 2px solid var(--rr-navy);
            border-bottom: 1px solid var(--rr-gold);
            opacity: 1;
            margin: 8px 0 18px 0;
        }

        /* ================= MOBILE CLEAN HEADER MODE (Real Mobile + Admin Mobile Preview) ================= */
        .company-header-wrap.rr-header-mobile-mode {
            padding: 2px 0 4px 0 !important;
            margin-bottom: 0 !important;
            text-align: center !important;
        }

        .company-header-wrap.rr-header-mobile-mode .rr-hdr-logo-col,
        .company-header-wrap.rr-header-mobile-mode .rr-hdr-logo-only,
        .company-header-wrap.rr-header-mobile-mode img,
        .company-header-wrap.rr-header-mobile-mode .rr-fallback-header img {
            display: none !important;
        }

        .company-header-wrap.rr-header-mobile-mode table,
        .company-header-wrap.rr-header-mobile-mode tbody,
        .company-header-wrap.rr-header-mobile-mode tr {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            box-sizing: border-box !important;
        }

        .company-header-wrap.rr-header-mobile-mode .rr-hdr-text-col,
        .company-header-wrap.rr-header-mobile-mode td.rr-hdr-text-col,
        .company-header-wrap.rr-header-mobile-mode th.rr-hdr-text-col,
        .company-header-wrap.rr-header-mobile-mode .rr-fallback-header {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            padding: 2px 0 4px 0 !important;
            margin: 0 auto !important;
            text-align: center !important;
            box-sizing: border-box !important;
        }

        .company-header-wrap.rr-header-mobile-mode .rr-hdr-company-name,
        .company-header-wrap.rr-header-mobile-mode .rr-fallback-header-name {
            display: block !important;
            width: 100% !important;
            margin: 0 auto 4px auto !important;
            padding: 0 !important;
            text-align: center !important;
            line-height: 1.2 !important;
            letter-spacing: 0 !important;
        }

        .company-header-wrap.rr-header-mobile-mode .rr-hdr-cin {
            display: inline-block !important;
            margin: 2px auto 6px auto !important;
            padding: 2px 9px !important;
            line-height: 1.35 !important;
            letter-spacing: 0.02em !important;
            border-radius: 999px !important;
            max-width: 100% !important;
        }

        .company-header-wrap.rr-header-mobile-mode .rr-hdr-info {
            text-align: center !important;
            margin: 2px auto !important;
            padding: 0 !important;
            line-height: 1.48 !important;
            word-break: break-word !important;
            overflow-wrap: break-word !important;
        }

        .company-header-wrap.rr-header-mobile-mode hr {
            margin: 8px 0 4px 0 !important;
            opacity: 1 !important;
        }

        /* Sleek Document Title & Clean Subtitle Line */
        .rr-doc-heading-wrap {
            text-align: center;
            margin: 12px 0 20px 0;
        }

        .rr-doc-title {
            font-weight: 800;
            font-size: 1.38rem;
            line-height: 1.3;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: var(--rr-navy);
            margin: 0;
        }

        .rr-title-accent {
            width: 56px;
            height: 2.5px;
            background: var(--rr-gold);
            margin: 8px auto 8px auto;
            border-radius: 99px;
        }

        .rr-doc-subtitle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 6px 8px;
            font-size: 0.74rem;
            line-height: 1.4;
            color: var(--rr-muted);
            letter-spacing: 0.02em;
        }

        .rr-sub-type {
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #926f24;
        }

        .rr-sub-dot {
            color: #cbd5e1;
            font-weight: 700;
        }

        .rr-sub-date {
            font-weight: 500;
            color: #64748b;
            white-space: nowrap;
        }

        .rr-sub-sec {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.68rem;
            font-weight: 600;
            color: #92400e;
            background: #fef3c7;
            padding: 1px 7px;
            border-radius: 999px;
            white-space: nowrap;
        }

        /* TinyMCE Rich Content Area */
        .rules-rich-content {
            font-size: 0.96rem;
            line-height: 1.8;
            color: #1e293b;
            text-align: justify;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        .rules-rich-content img {
            max-width: 100% !important;
            height: auto !important;
            border-radius: 6px;
            -webkit-user-drag: none;
        }

        .rules-rich-content h1,
        .rules-rich-content h2,
        .rules-rich-content h3,
        .rules-rich-content h4 {
            color: var(--rr-navy);
            margin-top: 1.2em;
            margin-bottom: 0.45em;
            font-weight: 700;
            text-align: left;
        }

        .rules-rich-content ul,
        .rules-rich-content ol {
            padding-left: 1.4rem;
            margin-bottom: 0.9rem;
        }

        .rules-rich-content li {
            margin-bottom: 0.35rem;
        }

        .rules-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin: 12px 0;
        }

        .rules-rich-content table {
            width: 100%;
            border-collapse: collapse;
            min-width: 460px;
        }

        .rules-rich-content table th,
        .rules-rich-content table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            vertical-align: top;
        }

        /* Admin Preview Modal Mobile Frame */
        #previewModalBody {
            background: #eef0f4;
        }

        #previewFrameWrapper {
            margin: 0 auto;
            width: 100%;
        }

        #previewFrameWrapper.preview-mobile-frame {
            max-width: 390px !important;
            border: 8px solid #1e293b;
            border-radius: 24px;
            padding: 0;
            background: #1e293b;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.25);
            overflow: hidden;
        }

        #previewFrameWrapper.preview-mobile-frame .document-paper {
            margin: 0 !important;
            border-radius: 16px;
            border-left: none;
            border-right: none;
            border-bottom: none;
            padding: 14px 12px 24px 12px !important;
            box-shadow: none;
        }

        #previewFrameWrapper.preview-mobile-frame .rr-doc-heading-wrap {
            margin: 10px 0 16px 0;
        }

        #previewFrameWrapper.preview-mobile-frame .rr-doc-title {
            font-size: 1.04rem;
        }

        #previewFrameWrapper.preview-mobile-frame .rr-doc-subtitle {
            font-size: 0.69rem;
        }

        #previewFrameWrapper.preview-mobile-frame .rules-rich-content {
            font-size: 0.89rem;
            line-height: 1.65;
            text-align: left;
        }

        #previewFrameWrapper.preview-mobile-frame .watermark-band {
            height: 440px;
        }

        #previewFrameWrapper.preview-mobile-frame .watermark-band img {
            max-width: 68%;
        }

        /* Hidden Print Mirror (Admin Only) */
        #printRuleContainer {
            display: none;
        }

        /* ================= STRICT SECURITY MODE & 0ms PRIVACY SHIELD ================= */
        .secure-mode,
        body.rr-reader-active #secureDocumentArea,
        body.rr-reader-active #secureDocumentArea * {
            -webkit-user-select: none !important;
            -moz-user-select: none !important;
            -ms-user-select: none !important;
            user-select: none !important;
            -webkit-touch-callout: none !important;
        }

        #securePrivacyShield {
            display: none;
            position: fixed;
            inset: 0;
            width: 100vw;
            height: 100vh;
            z-index: 2147483647;
            background: #0b1120;
            align-items: center;
            justify-content: center;
            padding: 20px;
            text-align: center;
            pointer-events: auto;
            transition: none !important;
        }

        #securePrivacyShield.active {
            display: flex !important;
        }

        .shield-box {
            max-width: 340px;
            width: 100%;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(184, 146, 58, 0.45);
            border-radius: 16px;
            padding: 26px 20px;
        }

        .shield-icon {
            width: 54px;
            height: 54px;
            margin: 0 auto 14px auto;
            border-radius: 50%;
            background: rgba(184, 146, 58, 0.18);
            color: #e6c26e;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        body.secure-locked #rulesMainContainer,
        body.secure-locked #secureDocumentArea {
            visibility: hidden !important;
            opacity: 0 !important;
            transition: none !important;
        }

        .security-shield-notice {
            font-size: 0.72rem;
            color: #94a3b8;
            text-align: center;
            margin-top: 22px;
            padding-top: 12px;
            border-top: 1px dashed #e2e8f0;
        }

        /* ================= PRINT RULES ================= */
        @media print {
            body.secure-print-block,
            body.secure-print-block * {
                display: none !important;
                visibility: hidden !important;
            }

            body.printing-rule-preview > *:not(#printRuleContainer) {
                display: none !important;
            }

            body.printing-rule-preview {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            body.printing-rule-preview #printRuleContainer {
                display: block !important;
                position: relative;
                width: 100%;
                background: #fff;
                color: #000;
                padding: 12mm 14mm;
                box-sizing: border-box;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            #printRuleContainer .print-fixed-watermark {
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%) rotate(-18deg);
                width: 340px;
                max-width: 65%;
                opacity: 0.08 !important;
                z-index: 0;
                pointer-events: none;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            #printRuleContainer .document-paper {
                border: none !important;
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
                overflow: visible !important;
                background: transparent !important;
            }

            #printRuleContainer .watermark-layer,
            #printRuleContainer .no-print {
                display: none !important;
            }

            #printRuleContainer .rules-table-scroll {
                overflow: visible !important;
            }

            #printRuleContainer .rules-rich-content table {
                min-width: 0 !important;
                width: 100% !important;
            }
        }

        /* ================= MOBILE & TABLET EDGE-TO-EDGE (LAYOUT TOP HEADER SAFE) ================= */
        @media (max-width: 991.98px) {
            .document-paper {
                padding: 24px 20px 32px 20px;
            }
        }

        @media (max-width: 767.98px) {
            /* Sirf LEFT/RIGHT padding hatayein — padding-top KO NAHI chhuna hai taaki layout.blade.php ka top navbar overlap na ho */
            body.rr-reader-active .app-main,
            body.rr-reader-active .main-content,
            body.rr-reader-active .content-wrapper,
            body.rr-reader-active .page-content,
            body.rr-reader-active main {
                padding-left: 0 !important;
                padding-right: 0 !important;
            }

            body.rr-reader-active #rulesMainContainer {
                padding-left: 0 !important;
                padding-right: 0 !important;
                padding-top: 8px !important;
                padding-bottom: 16px !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            #rulesMainContainer {
                padding-left: 6px !important;
                padding-right: 6px !important;
                padding-top: 8px !important;
            }

            .rr-page-header {
                padding: 12px;
                border-radius: 10px;
            }

            .rr-admin-card {
                background: transparent;
                border: none;
                box-shadow: none;
            }

            .rr-toolbar-wrap {
                background: #fff;
                border: 1px solid var(--rr-border);
                border-radius: 10px;
                padding: 10px !important;
                margin-bottom: 10px;
            }

            .document-paper {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 12px 10px 26px 10px !important;
                border-left: none !important;
                border-right: none !important;
                border-bottom: none !important;
                border-top: 3px solid var(--rr-gold) !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }

            .rr-header-divider {
                margin: 6px 0 10px 0;
            }

            .rr-doc-heading-wrap {
                margin: 10px 0 16px 0;
            }

            .rr-doc-title {
                font-size: 1.06rem;
                letter-spacing: 0.02em;
            }

            .rr-title-accent {
                width: 48px;
                margin: 7px auto 7px auto;
            }

            .rr-doc-subtitle {
                font-size: 0.7rem;
                gap: 4px 6px;
            }

            .rules-rich-content {
                font-size: 0.91rem;
                line-height: 1.66;
                text-align: left;
                padding: 0 2px;
            }

            .rules-rich-content ul,
            .rules-rich-content ol {
                padding-left: 1.2rem;
            }

            .rules-rich-content p,
            .rules-rich-content div,
            .rules-rich-content section,
            .rules-rich-content span {
                max-width: 100% !important;
                box-sizing: border-box !important;
                overflow-wrap: break-word !important;
                word-wrap: break-word !important;
            }

            .watermark-band {
                height: 440px;
            }

            .watermark-band img {
                max-width: 74%;
                max-height: 250px;
                opacity: 0.065;
            }

            #previewModalBody {
                padding: 0 !important;
            }
        }
    </style>

    <div class="container-fluid py-2 py-md-3" id="rulesMainContainer">

        {{-- INITIAL LOADING STATE --}}
        <div id="rulesInitialLoader" class="text-center py-5">
            <div class="spinner-border text-warning mb-3" role="status" style="width: 2.5rem; height: 2.5rem;"></div>
            <div class="text-muted fw-medium">Loading Rules &amp; Regulations...</div>
        </div>

        {{-- ================= ADMIN MANAGEMENT VIEW ================= --}}
        <div id="adminSection" style="display: none;">
            <div class="rr-page-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rr-icon-box">
                        <i class="fas fa-gavel"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h4 class="fw-bold mb-0 fs-5 fs-md-4" style="color: var(--rr-navy);">Rules &amp; Regulations</h4>
                            <span class="badge rounded-pill bg-dark bg-opacity-10 text-dark" id="rulesTotalCount">0 Rules</span>
                            <span class="badge rounded-pill bg-warning text-dark d-none" id="adminSecondaryBadge">
                                <i class="fas fa-lock me-1"></i> Read-Only (Secondary Device)
                            </span>
                        </div>
                        <small class="text-muted">Manage official policies and preview Employee / Member view on any screen</small>
                    </div>
                </div>

                <button type="button" class="btn btn-dark fw-medium px-3 px-md-4 rounded-3" id="btnAddRule"
                    onclick="openAddModal()" style="display: none;">
                    <i class="fas fa-plus-circle me-1"></i> Add New Rule
                </button>
            </div>

            <div class="rr-admin-card">
                {{-- Filter & Search Toolbar --}}
                <div class="rr-toolbar-wrap p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2"
                    style="border-color: var(--rr-border) !important;">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <button type="button" class="rr-filter-pill active" data-audience="all" onclick="setAudienceFilter('all', this)">
                            All
                        </button>
                        <button type="button" class="rr-filter-pill" data-audience="employee" onclick="setAudienceFilter('employee', this)">
                            <i class="fas fa-user-tie me-1"></i> Employees
                        </button>
                        <button type="button" class="rr-filter-pill" data-audience="member" onclick="setAudienceFilter('member', this)">
                            <i class="fas fa-users me-1"></i> Members
                        </button>

                        <select id="filterStatus" class="form-select form-select-sm ms-sm-2"
                            style="width: auto; min-width: 120px; border-radius: 999px;" onchange="renderAdminList()">
                            <option value="all">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    <div class="position-relative flex-grow-1 flex-md-grow-0" style="min-width: 220px; max-width: 320px;">
                        <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted" style="font-size: 0.85rem;"></i>
                        <input type="text" id="searchRuleInput" class="form-control form-control-sm ps-5 rounded-pill"
                            placeholder="Search title..." oninput="renderAdminList()">
                    </div>
                </div>

                {{-- Desktop Table --}}
                <div class="table-responsive d-none d-md-block">
                    <table class="table rr-table align-middle mb-0" id="rulesTable">
                        <thead>
                            <tr>
                                <th style="width: 75px;">ID</th>
                                <th>Title</th>
                                <th style="width: 150px;">Audience</th>
                                <th style="width: 120px;">Status</th>
                                <th style="width: 185px;">Last Updated</th>
                                <th style="width: 160px;" class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody id="rulesList"></tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="d-block d-md-none pt-1" id="rulesCardsList"></div>

                {{-- Empty State --}}
                <div id="adminEmptyState" class="text-center py-5 px-3" style="display: none;">
                    <i class="far fa-folder-open fa-2x text-muted mb-2"></i>
                    <div class="fw-semibold text-dark">No Rules &amp; Regulations found</div>
                    <small class="text-muted">Try changing filters or click "Add New Rule" to publish one.</small>
                </div>
            </div>
        </div>

        {{-- ================= EMPLOYEE / MEMBER READER VIEW ================= --}}
        <div class="user-view-container" id="readerSection" style="display: none;">
            <div class="document-paper" id="secureDocumentArea">
                <div class="watermark-layer" id="readerWatermarkLayer"></div>
                <div class="document-content-inner" id="userReadingContent"></div>
            </div>
        </div>

    </div>

    {{-- ================= 0ms PRIVACY SHIELD (EMPLOYEE & MEMBER ONLY) ================= --}}
    <div id="securePrivacyShield" class="no-print" aria-hidden="true">
        <div class="shield-box">
            <div class="shield-icon"><i class="fas fa-shield-alt"></i></div>
            <h5 class="fw-bold mb-2 text-white">Protected Document</h5>
            <p class="small mb-3" id="shieldReasonText" style="color: rgba(255, 255, 255, 0.78);">
                Content is temporarily hidden while switching windows or attempting screen capture.
            </p>
            <button type="button" class="btn btn-warning fw-semibold px-4 rounded-pill btn-sm" id="btnResumeReading">
                <i class="fas fa-eye me-1"></i> Continue Reading
            </button>
        </div>
    </div>

    {{-- ================= ADMIN PREVIEW MODAL (VIEW BUTTON) ================= --}}
    <div class="modal fade" id="previewRuleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-md-down">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header flex-wrap gap-2 py-2 px-3 bg-white border-bottom">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="fw-bold text-dark">
                            <i class="fas fa-eye text-warning me-1"></i> Official Preview
                        </span>
                        <span id="previewAudienceBadge" class="rr-badge-emp">EMPLOYEE VIEW</span>
                        <span id="previewStatusBadge" class="rr-badge-active">ACTIVE</span>
                    </div>

                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <div class="btn-group btn-group-sm d-none d-md-inline-flex" role="group">
                            <button type="button" class="btn btn-outline-secondary active" id="btnPreviewDesktop"
                                onclick="setPreviewDevice('desktop')" title="Desktop View">
                                <i class="fas fa-desktop me-1"></i> Desktop
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="btnPreviewMobile"
                                onclick="setPreviewDevice('mobile')" title="Mobile View">
                                <i class="fas fa-mobile-alt me-1"></i> Mobile
                            </button>
                        </div>

                        <button type="button" class="btn btn-dark btn-sm fw-medium" id="btnPrintPreview"
                            onclick="printPreviewDocument()" style="display: none;">
                            <i class="fas fa-print me-1"></i> Print
                        </button>

                        <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>

                <div class="modal-body p-0 p-md-4" id="previewModalBody">
                    <div id="previewFrameWrapper">
                        <div class="document-paper my-0" id="previewDocumentPaper">
                            <div class="watermark-layer" id="previewWatermarkLayer"></div>
                            <div class="document-content-inner" id="previewDocumentContent">
                                <div class="text-center py-5 text-muted">
                                    <div class="spinner-border text-warning mb-2"></div>
                                    <div>Loading preview...</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ================= ADD / EDIT MODAL ================= --}}
    <div class="modal fade" id="ruleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-md-down">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" id="modalTitle">Add Rules &amp; Regulations</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <form id="ruleForm" onsubmit="return false;">
                        <input type="hidden" id="ruleId">
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label class="fw-semibold mb-1" for="title">Title <span class="text-danger">*</span></label>
                                <input type="text" id="title" class="form-control" maxlength="255"
                                    placeholder="e.g. Company Code of Conduct &amp; Policies" required>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="fw-semibold mb-1" for="target_audience">Target Audience <span class="text-danger">*</span></label>
                                <select id="target_audience" class="form-select" required>
                                    <option value="employee">Employees</option>
                                    <option value="member">Members</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="fw-semibold mb-1" for="status">Status</label>
                                <select id="status" class="form-select">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="fw-semibold mb-1" for="tinymce-editor">Official Content <span class="text-danger">*</span></label>
                            <textarea id="tinymce-editor" class="form-control" name="content"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-dark px-4 fw-medium" id="btnSaveRule" onclick="saveRule()">
                        <i class="fas fa-save me-1"></i> Save Rules
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ================= PRINT MIRROR (ADMIN MULTI-PAGE PRINT) ================= --}}
    <div id="printRuleContainer"></div>
@endsection

@push('scripts')
    <script>
        const TINYMCE_SCRIPT_URL = "https://cdn.tiny.cloud/1/{{ env('TINYMCE_API_KEY', 'no-api-key') }}/tinymce/7/tinymce.min.js";

        let allRulesCache = [];
        let activeAudienceFilter = 'all';
        let isEditing = false;
        let isSecondaryDevice = false;
        let currentPerms = { can_add: false, can_edit: false, can_delete: false, can_print: false };

        let securityApplied = false;
        let isScreenLocked = false;
        let currentLockReason = '';
        let lastUnlockTime = 0;
        let focusPollTimer = null;

        let tinyLoaded = false;
        let tinyLoading = false;
        let editorReady = false;
        let pendingEditorContent = null;

        let lastReaderWatermark = { logoUrl: '', layerId: 'readerWatermarkLayer', contentId: 'userReadingContent' };
        let lastPreviewWatermark = { logoUrl: '', layerId: 'previewWatermarkLayer', contentId: 'previewDocumentContent' };
        let currentPreviewPayload = null;
        let currentPreviewDevice = 'desktop';
        let resizeTimer = null;

        // Bootstrap 5 modal focus fix for TinyMCE dialogs
        document.addEventListener('focusin', function (e) {
            if (e.target.closest('.tox-tinymce-aux, .moxman-window, .tam-assetmanager-root') !== null) {
                e.stopImmediatePropagation();
            }
        });

        // Portal-wise token helper (admin_token / emp_token / member)
        function getPortalType() {
            const path = (window.location.pathname || '').toLowerCase();
            if (path.startsWith('/member')) return 'member';
            if (path.startsWith('/employee')) return 'employee';
            if (path.startsWith('/ceo')) return 'ceo';
            if (path.startsWith('/director')) return 'director';
            return 'admin';
        }

        function getActiveAuthToken() {
            const portal = getPortalType();
            let raw = '';
            if (portal === 'member') {
                raw = localStorage.getItem('member') || localStorage.getItem('member_token') || '';
            } else if (portal === 'employee') {
                raw = localStorage.getItem('emp_token') || '';
            } else {
                raw = localStorage.getItem('admin_token') || '';
            }
            raw = String(raw || '').trim();
            if (raw === 'null' || raw === 'undefined') return '';
            return raw;
        }

        function getAuthHeaders() {
            const headers = { 'Accept': 'application/json' };
            const token = getActiveAuthToken();
            if (token) {
                headers['Authorization'] = 'Bearer ' + token;
            }
            return headers;
        }

        function escapeHtml(text) {
            return String(text ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatDateTime(dateStr) {
            if (!dateStr) return '—';
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) return String(dateStr);
            return d.toLocaleString('en-IN', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                hour12: true
            });
        }

        function formatShortDate(dateStr) {
            if (!dateStr) return '';
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) {
                return String(dateStr).split(',')[0].trim();
            }
            return d.toLocaleDateString('en-IN', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });
        }

        // Fixed layout.blade.php navbar overlap guard (Sirf tabhi margin add karta hai jab navbar actually overlap kare)
        function applyNavbarClearance() {
            const container = document.getElementById('rulesMainContainer');
            if (!container) return;

            container.style.marginTop = '';
            const containerRect = container.getBoundingClientRect();
            const navCandidates = document.querySelectorAll('header, nav, .navbar, .topbar, .app-header, .main-header');
            let maxHeaderBottom = 0;

            navCandidates.forEach(el => {
                if (el.id === 'securePrivacyShield' || container.contains(el)) return;
                const st = window.getComputedStyle(el);
                if (st.position !== 'fixed' || st.display === 'none' || st.visibility === 'hidden') return;
                const r = el.getBoundingClientRect();
                if (r.top <= 10 && r.height >= 28 && r.height <= 150 && r.width >= window.innerWidth * 0.5) {
                    if (r.bottom > maxHeaderBottom) maxHeaderBottom = r.bottom;
                }
            });

            if (maxHeaderBottom > 0) {
                const overlap = Math.ceil(maxHeaderBottom - containerRect.top);
                if (overlap > 0) {
                    container.style.marginTop = (overlap + 6) + 'px';
                }
            }
        }

        // Header ke original inline styles save/restore karne ke helpers (Desktop <-> Mobile lossless switch)
        function saveOrigStyle(el) {
            if (!el || el.dataset.rrOrigStyle !== undefined) return;
            const s = el.getAttribute('style');
            el.dataset.rrOrigStyle = (s === null) ? '__NONE__' : s;
        }

        function restoreOrigStyle(el) {
            if (!el || el.dataset.rrOrigStyle === undefined) return;
            if (el.dataset.rrOrigStyle === '__NONE__') {
                el.removeAttribute('style');
            } else {
                el.setAttribute('style', el.dataset.rrOrigStyle);
            }
        }

        // Duplicate horizontal line detection & semantic tagging inside components.print-header
        function tagCompanyHeader(containerEl) {
            if (!containerEl) return;
            const headerWrap = containerEl.querySelector('.company-header-wrap');
            if (!headerWrap) return;

            // 1. Check agar print-header ke andar already koi <hr> ya solid bottom border hai -> apna duplicate divider hide karein
            const extraDivider = containerEl.querySelector('.rr-header-divider');
            if (extraDivider) {
                let hasBuiltInDivider = Boolean(headerWrap.querySelector('hr'));
                if (!hasBuiltInDivider) {
                    const borderNodes = headerWrap.querySelectorAll('*');
                    const wrapWidth = headerWrap.clientWidth || 300;
                    for (let i = 0; i < borderNodes.length; i++) {
                        const node = borderNodes[i];
                        const cs = window.getComputedStyle(node);
                        const bw = parseFloat(cs.borderBottomWidth) || 0;
                        const bc = cs.borderBottomColor || '';
                        if (bw >= 1 && bc !== 'transparent' && bc !== 'rgba(0, 0, 0, 0)' && node.clientWidth >= wrapWidth * 0.55) {
                            const rect = node.getBoundingClientRect();
                            const wrapRect = headerWrap.getBoundingClientRect();
                            if (Math.abs(wrapRect.bottom - rect.bottom) <= 24) {
                                hasBuiltInDivider = true;
                                break;
                            }
                        }
                    }
                }
                if (hasBuiltInDivider) {
                    extraDivider.style.display = 'none';
                } else {
                    extraDivider.style.display = '';
                }
            }

            if (headerWrap.dataset.rrTagged === '1') return;
            headerWrap.dataset.rrTagged = '1';

            // 2. Fallback header check
            if (headerWrap.querySelector('.rr-fallback-header')) {
                const fbName = headerWrap.querySelector('.rr-fallback-header h5, .rr-fallback-header h4');
                if (fbName) fbName.classList.add('rr-fallback-header-name');
                const fbBranch = headerWrap.querySelector('.rr-fallback-header .text-muted');
                if (fbBranch) fbBranch.classList.add('rr-hdr-info');
                return;
            }

            // 3. Logo column / image detect karein
            const imgs = headerWrap.querySelectorAll('img');
            let logoColEl = null;
            const detailRegex = /\b(CIN|H\.O\.|B\.O\.|PVT|LTD|LIMITED|BUILDERS|DEVELOPERS|CONTACT|WHATSAPP|WEBSITE|ADDRESS|EMAIL)\b/i;

            imgs.forEach(img => {
                let candidateCell = null;
                let curr = img.parentElement;
                while (curr && curr !== headerWrap) {
                    const tag = curr.tagName;
                    const parentStyle = curr.parentElement ? window.getComputedStyle(curr.parentElement) : null;
                    const isTableCell = (tag === 'TD' || tag === 'TH');
                    const isFlexItem = parentStyle && (parentStyle.display.includes('flex') || parentStyle.display.includes('grid'));

                    if (isTableCell || isFlexItem) {
                        const strippedText = (curr.textContent || '')
                            .replace(/\(?\s*an\s+iso[\s\S]*?certified\s*\)?/gi, '')
                            .replace(/\s+/g, '')
                            .trim();
                        if (strippedText.length < 25 && !detailRegex.test(curr.textContent || '')) {
                            candidateCell = curr;
                            break;
                        }
                    }
                    curr = curr.parentElement;
                }

                if (candidateCell) {
                    candidateCell.classList.add('rr-hdr-logo-col');
                    logoColEl = candidateCell;
                } else {
                    img.classList.add('rr-hdr-logo-only');
                }
            });

            // 4. Right side text column detect karein
            let textRoot = headerWrap;
            if (logoColEl && logoColEl.parentElement) {
                const siblings = Array.from(logoColEl.parentElement.children).filter(el => el !== logoColEl);
                let bestSib = null;
                let bestLen = 0;
                siblings.forEach(sib => {
                    const len = (sib.textContent || '').trim().length;
                    if (len > bestLen) {
                        bestLen = len;
                        bestSib = sib;
                    }
                });
                if (bestSib && bestLen > 10) {
                    bestSib.classList.add('rr-hdr-text-col');
                    textRoot = bestSib;
                }
            }

            // 5. Company Name element detect karein (largest font size header line inside textRoot)
            const nameExcludeRegex = /\b(CIN|H\.O\.|B\.O\.|CONTACT|WHATSAPP|WEBSITE|ISO\s*9001|WWW\.|MOBILE|PHONE|EMAIL)\b/i;
            const candidates = textRoot.querySelectorAll('h1, h2, h3, h4, h5, div, p, strong, b, span');
            let bestNameEl = null;
            let bestFontSize = 0;

            candidates.forEach(el => {
                if (el.closest('.rr-hdr-logo-col')) return;
                const txt = (el.textContent || '').replace(/\s+/g, ' ').trim();
                if (txt.length < 5 || txt.length > 130) return;
                if (nameExcludeRegex.test(txt)) return;
                // Skip container elements that hold multiple block children
                if (el.querySelector('h1, h2, h3, h4, h5, table, div, p')) return;

                const fs = parseFloat(window.getComputedStyle(el).fontSize) || 0;
                if (fs > bestFontSize + 0.5) {
                    bestFontSize = fs;
                    bestNameEl = el;
                }
            });

            if (bestNameEl) {
                // Agar inline span/strong ke parent block me wahi exact text hai to parent ko target karein
                let targetName = bestNameEl;
                const normBest = (bestNameEl.textContent || '').replace(/\s+/g, ' ').trim();
                if (['SPAN', 'STRONG', 'B'].includes(targetName.tagName) && targetName.parentElement && targetName.parentElement !== textRoot) {
                    const pNorm = (targetName.parentElement.textContent || '').replace(/\s+/g, ' ').trim();
                    if (pNorm === normBest) {
                        targetName = targetName.parentElement;
                    }
                }
                targetName.classList.add('rr-hdr-company-name');
            }

            // 6. CIN badge detect karein
            const allTextEls = textRoot.querySelectorAll('span, div, p, b, strong, h5, h6');
            let cinEl = null;
            allTextEls.forEach(el => {
                if (el.closest('.rr-hdr-logo-col') || el.classList.contains('rr-hdr-company-name')) return;
                const txt = (el.textContent || '').replace(/\s+/g, ' ').trim();
                if (/^CIN\s*(NO\.?)?\s*[:\-]/i.test(txt) && txt.length <= 65) {
                    if (!cinEl || cinEl.contains(el)) {
                        cinEl = el;
                    }
                }
            });
            if (cinEl) {
                cinEl.classList.add('rr-hdr-cin');
            }

            // 7. Address / Contact / Website lines detect karein
            const infoRegex = /(H\.O\.|B\.O\.|BRANCH|FLOOR|ROAD|CHOWK|NAGAR|BIHAR|INDIA|CONTACT|WHATSAPP|MOBILE|PHONE|TEL|EMAIL|WEBSITE|WWW\.)/i;
            allTextEls.forEach(el => {
                if (el.closest('.rr-hdr-logo-col')) return;
                if (el.classList.contains('rr-hdr-company-name') || el.classList.contains('rr-hdr-cin')) return;
                if (el.closest('.rr-hdr-company-name') || el.closest('.rr-hdr-cin')) return;
                if (bestNameEl && el.contains(bestNameEl)) return;
                if (cinEl && el.contains(cinEl)) return;

                const txt = (el.textContent || '').replace(/\s+/g, ' ').trim();
                if (!infoRegex.test(txt)) return;

                // Sirf leaf-level block line ko mark karein taaki parent+child double style na ho
                const hasInfoChild = Array.from(el.children).some(ch =>
                    ['DIV', 'P'].includes(ch.tagName) && infoRegex.test(ch.textContent || '')
                );
                if (!hasInfoChild && ['DIV', 'P', 'SPAN'].includes(el.tagName)) {
                    el.classList.add('rr-hdr-info');
                }
            });
        }

        // Auto-fit Company Name (1 clean line) + CIN + Address/Contact for mobile view
        function autoFitCompanyHeader(containerEl, isMobileMode) {
            if (!containerEl) return;
            const headerWrap = containerEl.querySelector('.company-header-wrap');
            if (!headerWrap) return;

            tagCompanyHeader(containerEl);

            const affectedEls = headerWrap.querySelectorAll('.rr-hdr-company-name, .rr-fallback-header-name, .rr-hdr-cin, .rr-hdr-info');

            if (!isMobileMode) {
                headerWrap.classList.remove('rr-header-mobile-mode');
                affectedEls.forEach(restoreOrigStyle);
                return;
            }

            headerWrap.classList.add('rr-header-mobile-mode');

            const availableWidth = headerWrap.clientWidth || (headerWrap.parentElement ? headerWrap.parentElement.clientWidth : 0);
            if (availableWidth < 120) return;

            // A. Company Name -> Ek single line me auto-adjust
            const nameEl = headerWrap.querySelector('.rr-hdr-company-name, .rr-fallback-header-name');
            if (nameEl) {
                saveOrigStyle(nameEl);
                nameEl.style.setProperty('white-space', 'nowrap', 'important');
                nameEl.style.setProperty('display', 'block', 'important');
                nameEl.style.setProperty('width', '100%', 'important');
                nameEl.style.setProperty('text-align', 'center', 'important');

                let size = Math.min(18, Math.max(13, availableWidth * 0.049));
                nameEl.style.setProperty('font-size', size.toFixed(1) + 'px', 'important');

                while (nameEl.scrollWidth > (availableWidth - 4) && size > 9.5) {
                    size -= 0.5;
                    nameEl.style.setProperty('font-size', size.toFixed(1) + 'px', 'important');
                }

                // Agar name bahut hi lamba ho aur 9.5px par bhi overflow kare to hi clean wrap hone dein
                if (nameEl.scrollWidth > (availableWidth - 2)) {
                    nameEl.style.setProperty('white-space', 'normal', 'important');
                    nameEl.style.setProperty('font-size', '11.5px', 'important');
                    nameEl.style.setProperty('line-height', '1.25', 'important');
                }
            }

            // B. CIN Badge -> Compact centered pill
            const cinEl = headerWrap.querySelector('.rr-hdr-cin');
            if (cinEl) {
                saveOrigStyle(cinEl);
                let cinSize = Math.max(8.5, Math.min(10.5, availableWidth * 0.0275));
                cinEl.style.setProperty('font-size', cinSize.toFixed(1) + 'px', 'important');
                cinEl.style.setProperty('white-space', 'nowrap', 'important');
                cinEl.style.setProperty('padding', '2px 9px', 'important');
                while (cinEl.scrollWidth > (availableWidth - 10) && cinSize > 7.5) {
                    cinSize -= 0.5;
                    cinEl.style.setProperty('font-size', cinSize.toFixed(1) + 'px', 'important');
                }
            }

            // C. Address & Contact -> Screen width ke hisab se balanced readable font size
            const infoEls = headerWrap.querySelectorAll('.rr-hdr-info');
            const infoSize = Math.max(9.2, Math.min(11.0, availableWidth * 0.029));
            infoEls.forEach(el => {
                saveOrigStyle(el);
                el.style.setProperty('font-size', infoSize.toFixed(1) + 'px', 'important');
                el.style.setProperty('line-height', '1.46', 'important');
                el.style.setProperty('text-align', 'center', 'important');
            });
        }

        // Responsive wrapper for TinyMCE tables
        function enhanceRichTables(containerEl) {
            if (!containerEl) return;
            const tables = containerEl.querySelectorAll('.rules-rich-content table');
            tables.forEach(tbl => {
                if (tbl.parentElement && tbl.parentElement.classList.contains('rules-table-scroll')) return;
                const wrapper = document.createElement('div');
                wrapper.className = 'rules-table-scroll';
                tbl.parentNode.insertBefore(wrapper, tbl);
                wrapper.appendChild(tbl);
            });
        }

        // Repeating centered company logo watermark (Header ke neeche se clean start)
        function renderWatermarks(layerId, contentId, logoUrl) {
            const layer = document.getElementById(layerId);
            const content = document.getElementById(contentId);
            if (!layer || !content) return;

            layer.innerHTML = '';
            if (!logoUrl) return;

            const paper = layer.parentElement;
            let topOffset = 0;

            if (paper) {
                const paperRect = paper.getBoundingClientRect();
                const divider = content.querySelector('.rr-header-divider');
                const headerWrap = content.querySelector('.company-header-wrap');
                const anchorEl = (divider && window.getComputedStyle(divider).display !== 'none') ? divider : headerWrap;
                if (anchorEl && paperRect.height > 0) {
                    const aRect = anchorEl.getBoundingClientRect();
                    topOffset = Math.max(0, Math.round(aRect.bottom - paperRect.top) + 4);
                }
            }

            layer.style.top = topOffset + 'px';

            const bodyHeight = Math.max((content.scrollHeight || 0) - topOffset, (paper ? paper.clientHeight - topOffset : 0), 360);
            const isMobileWidth = (paper ? paper.clientWidth : window.innerWidth) < 520;
            const bandHeight = isMobileWidth ? 440 : 600;
            const bandCount = Math.max(1, Math.min(20, Math.ceil(bodyHeight / bandHeight)));

            const frag = document.createDocumentFragment();
            for (let i = 0; i < bandCount; i++) {
                const band = document.createElement('div');
                band.className = 'watermark-band';
                if (bandCount === 1) {
                    band.style.height = '100%';
                    band.style.minHeight = '280px';
                }

                const img = document.createElement('img');
                img.src = logoUrl;
                img.alt = '';
                img.setAttribute('draggable', 'false');
                img.setAttribute('aria-hidden', 'true');
                img.onerror = function () {
                    layer.innerHTML = '';
                };
                band.appendChild(img);
                frag.appendChild(band);
            }
            layer.appendChild(frag);
        }

        function refreshReaderLayout() {
            if (!$('#readerSection').is(':visible')) return;
            const isMobile = window.innerWidth < 768;
            autoFitCompanyHeader(document.getElementById('userReadingContent'), isMobile);
            if (lastReaderWatermark.logoUrl) {
                renderWatermarks(lastReaderWatermark.layerId, lastReaderWatermark.contentId, lastReaderWatermark.logoUrl);
            }
        }

        function refreshPreviewLayout() {
            if (!$('#previewRuleModal').hasClass('show')) return;
            const isMobile = (currentPreviewDevice === 'mobile') || (window.innerWidth < 768);
            autoFitCompanyHeader(document.getElementById('previewDocumentContent'), isMobile);
            if (lastPreviewWatermark.logoUrl) {
                renderWatermarks(lastPreviewWatermark.layerId, lastPreviewWatermark.contentId, lastPreviewWatermark.logoUrl);
            }
        }

        function refreshVisibleWatermarks() {
            refreshReaderLayout();
            refreshPreviewLayout();
        }

        // Build clean Official Document HTML (Shared by Reader & Admin Preview)
        function buildDocumentHtml(options) {
            const rule = options.rule || null;
            const headerHtml = (options.headerHtml || '').trim();
            const companyName = options.companyName || '';
            const branchName = options.branchName || '';
            const companyLogo = options.companyLogo || '';
            const audience = (rule && rule.target_audience) ? rule.target_audience : (options.audience || 'employee');
            const isSec = Boolean(options.isSecondary);
            const showSecurityNote = Boolean(options.showSecurityNote);

            let topHeaderBlock = '';
            if (headerHtml !== '') {
                topHeaderBlock = `<div class="company-header-wrap">${headerHtml}</div>`;
            } else if (companyName || companyLogo) {
                const logoTag = companyLogo ? `<img src="${escapeHtml(companyLogo)}" alt="${escapeHtml(companyName)}" draggable="false">` : '';
                const branchLine = branchName ? `<div class="text-muted small">${escapeHtml(branchName)}</div>` : '';
                topHeaderBlock = `
                    <div class="company-header-wrap">
                        <div class="rr-fallback-header">
                            ${logoTag}
                            <div>
                                <h5 class="fw-bold mb-0 text-uppercase rr-fallback-header-name" style="color: var(--rr-navy);">${escapeHtml(companyName)}</h5>
                                ${branchLine}
                            </div>
                        </div>
                    </div>
                `;
            }

            const divider = topHeaderBlock ? `<hr class="rr-header-divider">` : '';

            if (!rule) {
                return `
                    ${topHeaderBlock}
                    ${divider}
                    <div class="alert alert-warning text-center my-4 rounded-3 border-0 shadow-sm">
                        <i class="fas fa-info-circle me-2"></i>
                        No active Rules &amp; Regulations have been published for your profile yet.
                    </div>
                `;
            }

            const audienceLabel = audience === 'member' ? 'Member Policy' : 'Employee Policy';
            const fullUpdated = rule.updated_at_formatted || formatDateTime(rule.updated_at || rule.created_at);
            const shortUpdated = formatShortDate(rule.updated_at || rule.created_at) || String(fullUpdated).split(',')[0].trim();

            const secInline = isSec
                ? `<span class="rr-sub-dot">&bull;</span><span class="rr-sub-sec"><i class="fas fa-lock"></i> Read-Only</span>`
                : '';

            const securityNote = showSecurityNote
                ? `<div class="security-shield-notice">
                        <i class="fas fa-shield-alt me-1"></i>
                        Confidential official document &middot; Copy, print &amp; capture restricted.
                   </div>`
                : '';

            return `
                ${topHeaderBlock}
                ${divider}
                <div class="rr-doc-heading-wrap">
                    <h2 class="rr-doc-title">${escapeHtml(rule.title)}</h2>
                    <div class="rr-title-accent"></div>
                    <div class="rr-doc-subtitle" title="Last updated: ${escapeHtml(fullUpdated)}">
                        <span class="rr-sub-type">${escapeHtml(audienceLabel)}</span>
                        <span class="rr-sub-dot">&bull;</span>
                        <span class="rr-sub-date"><i class="far fa-calendar-alt me-1"></i>${escapeHtml(shortUpdated)}</span>
                        ${secInline}
                    </div>
                </div>
                <div class="rules-rich-content">${rule.content || ''}</div>
                ${securityNote}
            `;
        }

        // Lazy TinyMCE Loader (Only needed for Admin)
        function ensureTinyMceLoaded(callback) {
            if (tinyLoaded && typeof window.tinymce !== 'undefined') {
                initTinyMceEditor(callback);
                return;
            }
            if (tinyLoading) {
                const waitTimer = setInterval(() => {
                    if (tinyLoaded && typeof window.tinymce !== 'undefined') {
                        clearInterval(waitTimer);
                        initTinyMceEditor(callback);
                    }
                }, 100);
                return;
            }

            tinyLoading = true;
            const script = document.createElement('script');
            script.src = TINYMCE_SCRIPT_URL;
            script.referrerPolicy = 'origin';
            script.onload = function () {
                tinyLoaded = true;
                tinyLoading = false;
                initTinyMceEditor(callback);
            };
            script.onerror = function () {
                tinyLoading = false;
                Swal.fire('Editor Error', 'TinyMCE editor load nahi ho paya. Internet ya API key check karein.', 'error');
            };
            document.head.appendChild(script);
        }

        function initTinyMceEditor(callback) {
            const existing = window.tinymce ? window.tinymce.get('tinymce-editor') : null;
            if (existing) {
                if (typeof callback === 'function') callback(existing);
                return;
            }

            window.tinymce.init({
                selector: '#tinymce-editor',
                height: window.innerWidth < 768 ? 380 : 540,
                menubar: true,
                plugins: [
                    'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                    'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                    'insertdatetime', 'media', 'table', 'help', 'wordcount'
                ],
                toolbar: 'undo redo | blocks | bold italic forecolor backcolor | ' +
                    'alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | ' +
                    'table link image | removeformat | code fullscreen',
                content_style: 'body { font-family: "Georgia", serif; font-size: 15px; line-height: 1.7; color: #1e293b; } table { border-collapse: collapse; width: 100%; } table td, table th { border: 1px solid #cbd5e1; padding: 6px 8px; }',
                setup: function (editor) {
                    editor.on('init', function () {
                        editorReady = true;
                        if (pendingEditorContent !== null) {
                            editor.setContent(pendingEditorContent);
                            pendingEditorContent = null;
                        }
                        if (typeof callback === 'function') callback(editor);
                    });
                }
            });
        }

        function setEditorContentSafe(html) {
            const content = html || '';
            ensureTinyMceLoaded(function (editor) {
                if (editor && editorReady) {
                    editor.setContent(content);
                } else {
                    pendingEditorContent = content;
                }
            });
        }

        $(document).ready(function () {
            applyNavbarClearance();
            loadRules();

            $('#btnResumeReading').on('click', function (e) {
                e.stopPropagation();
                if (!document.hidden) {
                    unlockSecureScreen();
                }
            });

            $('#previewRuleModal').on('shown.bs.modal', function () {
                refreshPreviewLayout();
            });

            $(window).on('load', function () {
                applyNavbarClearance();
                refreshVisibleWatermarks();
            });

            $(window).on('resize', function () {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function () {
                    applyNavbarClearance();
                    refreshVisibleWatermarks();
                }, 150);
            });

            window.addEventListener('afterprint', function () {
                $('body').removeClass('printing-rule-preview');
                $('#printRuleContainer').empty();
            });
        });

        function loadRules() {
            $.ajax({
                url: '/api/v1/rules-regulations',
                type: 'GET',
                headers: getAuthHeaders(),
                success: function (res) {
                    $('#rulesInitialLoader').hide();

                    isSecondaryDevice = Boolean(res.is_secondary_device);
                    currentPerms = res.permissions || { can_add: false, can_edit: false, can_delete: false, can_print: false };

                    if (res.mode === 'admin') {
                        $('body').removeClass('rr-reader-active');
                        $('#readerSection').hide();
                        $('#adminSection').fadeIn(150);

                        if (isSecondaryDevice) {
                            $('#adminSecondaryBadge').removeClass('d-none');
                        } else {
                            $('#adminSecondaryBadge').addClass('d-none');
                        }

                        if (currentPerms.can_add && !isSecondaryDevice) {
                            $('#btnAddRule').show();
                        } else {
                            $('#btnAddRule').hide();
                        }

                        allRulesCache = Array.isArray(res.data) ? res.data : [];
                        renderAdminList();
                        setTimeout(applyNavbarClearance, 50);
                        return;
                    }

                    if (res.mode === 'restricted') {
                        $('body').addClass('rr-reader-active');
                        $('#adminSection').hide();
                        $('#readerSection').fadeIn(150);
                        $('#readerWatermarkLayer').empty();
                        $('#userReadingContent').html(
                            '<div class="alert alert-warning text-center my-4 rounded-3 border-0 shadow-sm">' +
                            '<i class="fas fa-ban me-2"></i> Rules &amp; Regulations are not available for this account type.</div>'
                        );
                        setTimeout(applyNavbarClearance, 50);
                        return;
                    }

                    // Employee / Member Read-Only Official View
                    $('body').addClass('rr-reader-active');
                    applySecurityMeasures();

                    $('#adminSection').hide();
                    $('#readerSection').show();
                    applyNavbarClearance();

                    const rule = (Array.isArray(res.data) && res.data.length > 0) ? res.data[0] : null;
                    const html = buildDocumentHtml({
                        rule: rule,
                        headerHtml: res.header_html || '',
                        companyName: res.company_name || '',
                        branchName: res.branch_name || '',
                        companyLogo: res.company_logo || '',
                        audience: res.audience || 'employee',
                        isSecondary: isSecondaryDevice,
                        showSecurityNote: Boolean(rule)
                    });

                    $('#userReadingContent').html(html);
                    enhanceRichTables(document.getElementById('userReadingContent'));

                    lastReaderWatermark = {
                        logoUrl: res.company_logo || '',
                        layerId: 'readerWatermarkLayer',
                        contentId: 'userReadingContent'
                    };

                    // First immediate fit + secondary pass after fonts/images settle
                    refreshReaderLayout();
                    setTimeout(function () {
                        applyNavbarClearance();
                        refreshReaderLayout();
                    }, 180);

                    if (document.fonts && document.fonts.ready) {
                        document.fonts.ready.then(refreshReaderLayout);
                    }

                    $('#userReadingContent img').on('load', function () {
                        refreshReaderLayout();
                    });
                },
                error: function (xhr) {
                    $('#rulesInitialLoader').hide();
                    $('body').addClass('rr-reader-active');
                    $('#adminSection').hide();
                    $('#readerSection').fadeIn(150);
                    applyNavbarClearance();
                    const msg = (xhr.status === 401)
                        ? 'Session expired. Please login again.'
                        : 'Could not load Rules & Regulations. Access Denied or Network Error.';
                    $('#userReadingContent').html(
                        `<div class="alert alert-danger text-center my-4 rounded-3 border-0 shadow-sm">
                            <i class="fas fa-exclamation-triangle me-2"></i> ${escapeHtml(msg)}
                         </div>`
                    );
                }
            });
        }

        function setAudienceFilter(audience, btnEl) {
            activeAudienceFilter = audience;
            $('.rr-filter-pill').removeClass('active');
            $(btnEl).addClass('active');
            renderAdminList();
        }

        function renderAdminList() {
            const statusFilter = $('#filterStatus').val() || 'all';
            const searchTerm = ($('#searchRuleInput').val() || '').trim().toLowerCase();

            const filtered = allRulesCache.filter(rule => {
                if (activeAudienceFilter !== 'all' && rule.target_audience !== activeAudienceFilter) return false;
                if (statusFilter !== 'all' && rule.status !== statusFilter) return false;
                if (searchTerm !== '' && !String(rule.title || '').toLowerCase().includes(searchTerm)) return false;
                return true;
            });

            $('#rulesTotalCount').text(`${filtered.length} ${filtered.length === 1 ? 'Rule' : 'Rules'}`);

            if (filtered.length === 0) {
                $('#rulesList').empty();
                $('#rulesCardsList').empty();
                $('#adminEmptyState').show();
                return;
            }
            $('#adminEmptyState').hide();

            const canEdit = Boolean(currentPerms.can_edit) && !isSecondaryDevice;
            const canDelete = Boolean(currentPerms.can_delete) && !isSecondaryDevice;

            let tableHtml = '';
            let cardsHtml = '';

            filtered.forEach(rule => {
                const isEmp = rule.target_audience === 'employee';
                const audBadge = isEmp
                    ? `<span class="rr-badge-emp"><i class="fas fa-user-tie me-1"></i> EMPLOYEE</span>`
                    : `<span class="rr-badge-mem"><i class="fas fa-users me-1"></i> MEMBER</span>`;
                const statusBadge = rule.status === 'active'
                    ? `<span class="rr-badge-active">ACTIVE</span>`
                    : `<span class="rr-badge-inactive">INACTIVE</span>`;
                const updatedText = rule.updated_at_formatted || formatDateTime(rule.updated_at || rule.created_at);
                const shortUpdated = formatShortDate(rule.updated_at || rule.created_at) || String(updatedText).split(',')[0].trim();
                const safeTitle = escapeHtml(rule.title);

                const editBtnTable = canEdit
                    ? `<button type="button" class="rr-btn-action text-primary" title="Edit" onclick="editRule(${rule.id})"><i class="fas fa-edit"></i></button>`
                    : '';
                const deleteBtnTable = canDelete
                    ? `<button type="button" class="rr-btn-action text-danger" title="Delete" onclick="deleteRule(${rule.id})"><i class="fas fa-trash"></i></button>`
                    : '';

                tableHtml += `
                    <tr>
                        <td><span class="fw-semibold text-muted">#${rule.id}</span></td>
                        <td><div class="fw-bold text-dark">${safeTitle}</div></td>
                        <td>${audBadge}</td>
                        <td>${statusBadge}</td>
                        <td class="text-muted small text-nowrap" title="${escapeHtml(updatedText)}">${escapeHtml(updatedText)}</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <button type="button" class="rr-btn-action text-dark" title="Preview (${isEmp ? 'Employee' : 'Member'} View)"
                                    onclick="previewRule(${rule.id})">
                                    <i class="fas fa-eye"></i>
                                </button>
                                ${editBtnTable}
                                ${deleteBtnTable}
                            </div>
                        </td>
                    </tr>
                `;

                const editBtnCard = canEdit
                    ? `<button type="button" class="btn btn-sm btn-outline-primary flex-grow-1" onclick="editRule(${rule.id})"><i class="fas fa-edit me-1"></i> Edit</button>`
                    : '';
                const deleteBtnCard = canDelete
                    ? `<button type="button" class="btn btn-sm btn-outline-danger flex-grow-1" onclick="deleteRule(${rule.id})"><i class="fas fa-trash me-1"></i> Delete</button>`
                    : '';

                cardsHtml += `
                    <div class="rr-mobile-rule-card">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2 flex-wrap">
                            <span class="badge bg-light text-dark border">#${rule.id}</span>
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                ${audBadge}
                                ${statusBadge}
                            </div>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">${safeTitle}</h6>
                        <div class="text-muted small mb-2" title="${escapeHtml(updatedText)}">
                            <i class="far fa-calendar-alt me-1"></i> ${escapeHtml(shortUpdated)}
                        </div>
                        <div class="d-flex gap-2 border-top pt-2 mt-2">
                            <button type="button" class="btn btn-sm btn-dark flex-grow-1" onclick="previewRule(${rule.id})">
                                <i class="fas fa-eye me-1"></i> View
                            </button>
                            ${editBtnCard}
                            ${deleteBtnCard}
                        </div>
                    </div>
                `;
            });

            $('#rulesList').html(tableHtml);
            $('#rulesCardsList').html(cardsHtml);
        }

        // ================= ADMIN PREVIEW (VIEW BUTTON) =================
        function previewRule(id) {
            currentPreviewPayload = null;
            currentPreviewDevice = 'desktop';
            $('#previewFrameWrapper').removeClass('preview-mobile-frame');
            $('#btnPreviewDesktop').addClass('active');
            $('#btnPreviewMobile').removeClass('active');
            $('#previewWatermarkLayer').empty();
            $('#btnPrintPreview').hide();
            $('#previewDocumentContent').html(
                '<div class="text-center py-5 text-muted">' +
                '<div class="spinner-border text-warning mb-2"></div><div>Loading official preview...</div></div>'
            );
            $('#previewRuleModal').modal('show');

            $.ajax({
                url: `/api/v1/rules-regulations/${id}?preview=1`,
                type: 'GET',
                headers: getAuthHeaders(),
                success: function (res) {
                    const rule = res.data;
                    currentPreviewPayload = res;

                    const isEmp = rule.target_audience === 'employee';
                    $('#previewAudienceBadge')
                        .attr('class', isEmp ? 'rr-badge-emp' : 'rr-badge-mem')
                        .html(isEmp ? '<i class="fas fa-user-tie me-1"></i> EMPLOYEE VIEW' : '<i class="fas fa-users me-1"></i> MEMBER VIEW');

                    $('#previewStatusBadge')
                        .attr('class', rule.status === 'active' ? 'rr-badge-active' : 'rr-badge-inactive')
                        .text(String(rule.status || '').toUpperCase());

                    if (res.can_print && !res.is_secondary_device) {
                        $('#btnPrintPreview').show();
                    } else {
                        $('#btnPrintPreview').hide();
                    }

                    const docHtml = buildDocumentHtml({
                        rule: rule,
                        headerHtml: res.header_html || '',
                        companyName: res.company_name || '',
                        branchName: res.branch_name || '',
                        companyLogo: res.company_logo || '',
                        audience: rule.target_audience,
                        isSecondary: Boolean(res.is_secondary_device),
                        showSecurityNote: false
                    });

                    $('#previewDocumentContent').html(docHtml);
                    enhanceRichTables(document.getElementById('previewDocumentContent'));

                    lastPreviewWatermark = {
                        logoUrl: res.company_logo || '',
                        layerId: 'previewWatermarkLayer',
                        contentId: 'previewDocumentContent'
                    };

                    refreshPreviewLayout();
                    setTimeout(refreshPreviewLayout, 180);

                    if (document.fonts && document.fonts.ready) {
                        document.fonts.ready.then(refreshPreviewLayout);
                    }

                    $('#previewDocumentContent img').on('load', function () {
                        refreshPreviewLayout();
                    });
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON?.message || 'Unable to load rule preview.';
                    $('#previewDocumentContent').html(
                        `<div class="alert alert-danger text-center my-4">
                            <i class="fas fa-exclamation-triangle me-2"></i> ${escapeHtml(msg)}
                         </div>`
                    );
                }
            });
        }

        function setPreviewDevice(device) {
            currentPreviewDevice = (device === 'mobile') ? 'mobile' : 'desktop';
            const wrapper = $('#previewFrameWrapper');

            if (currentPreviewDevice === 'mobile') {
                wrapper.addClass('preview-mobile-frame');
                $('#btnPreviewMobile').addClass('active');
                $('#btnPreviewDesktop').removeClass('active');
            } else {
                wrapper.removeClass('preview-mobile-frame');
                $('#btnPreviewDesktop').addClass('active');
                $('#btnPreviewMobile').removeClass('active');
            }

            // Force synchronous reflow taaki exact width measure ho aur name 1 line me auto-fit ho
            void wrapper[0].offsetWidth;
            refreshPreviewLayout();
            setTimeout(refreshPreviewLayout, 60);
        }

        function printPreviewDocument() {
            if (!currentPreviewPayload || isSecondaryDevice) return;

            // Print hamesha full Desktop header (with logo) me karein
            const previewContent = document.getElementById('previewDocumentContent');
            const wasMobile = (currentPreviewDevice === 'mobile');
            if (wasMobile) {
                autoFitCompanyHeader(previewContent, false);
            }

            const printArea = document.getElementById('printRuleContainer');
            const logoUrl = currentPreviewPayload.company_logo || '';
            const fixedWatermark = logoUrl
                ? `<img src="${escapeHtml(logoUrl)}" class="print-fixed-watermark" alt="">`
                : '';

            const innerHtml = $('#previewDocumentContent').html();
            printArea.innerHTML = `${fixedWatermark}<div class="document-paper"><div class="document-content-inner">${innerHtml}</div></div>`;

            if (wasMobile) {
                autoFitCompanyHeader(previewContent, true);
            }

            $('body').addClass('printing-rule-preview');
            setTimeout(() => {
                window.print();
            }, 120);
        }

        // ================= STRICT 0ms PRIVACY SHIELD (EMPLOYEE & MEMBER ONLY) =================
        function lockSecureScreen(reason, customMessage) {
            const priorityReasons = ['shortcut', 'blur', 'visibility', 'touch', 'print'];
            if (isScreenLocked && reason === 'mouseleave' && priorityReasons.includes(currentLockReason)) {
                return;
            }

            isScreenLocked = true;
            currentLockReason = reason;

            if (customMessage) {
                $('#shieldReasonText').text(customMessage);
            } else {
                $('#shieldReasonText').text('Content is temporarily hidden while switching windows or attempting screen capture.');
            }

            document.body.classList.add('secure-locked');
            const shield = document.getElementById('securePrivacyShield');
            if (shield) {
                shield.classList.add('active');
            }
        }

        function unlockSecureScreen() {
            isScreenLocked = false;
            currentLockReason = '';
            lastUnlockTime = Date.now();
            document.body.classList.remove('secure-locked');
            const shield = document.getElementById('securePrivacyShield');
            if (shield) {
                shield.classList.remove('active');
            }
        }

        function applySecurityMeasures() {
            $('body').addClass('secure-print-block');
            $('#secureDocumentArea').addClass('secure-mode');

            if (securityApplied) return;
            securityApplied = true;

            const clearClipboardSafe = () => {
                try {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText('').catch(() => {});
                    }
                } catch (err) {}
            };

            const clearSelectionSafe = () => {
                try {
                    if (window.getSelection) {
                        window.getSelection().removeAllRanges();
                    }
                } catch (err) {}
            };

            ['contextmenu', 'copy', 'cut', 'dragstart', 'selectstart'].forEach(evt => {
                document.addEventListener(evt, function (e) {
                    e.preventDefault();
                    if (evt === 'copy' || evt === 'cut') {
                        clearClipboardSafe();
                        clearSelectionSafe();
                    }
                });
            });

            const handleKeyBlock = function (e) {
                const key = String(e.key || '').toLowerCase();
                const code = String(e.code || '').toLowerCase();

                if (e.key === 'PrintScreen' || code === 'printscreen' || e.keyCode === 44) {
                    clearClipboardSafe();
                    lockSecureScreen('shortcut', 'Screen capture attempt detected. Content has been hidden.');
                    e.preventDefault();
                    return false;
                }

                if (e.key === 'Meta' || e.key === 'OS' || e.metaKey) {
                    clearClipboardSafe();
                    lockSecureScreen('shortcut', 'System shortcut detected. Content has been hidden for security.');
                    if (key === 'p' || key === 's' || key === 'c' || key === 'u' || key === 'a') {
                        e.preventDefault();
                    }
                    return false;
                }

                if (e.key === 'F12' || e.keyCode === 123) {
                    lockSecureScreen('shortcut', 'Developer tools shortcut is blocked on this document.');
                    e.preventDefault();
                    return false;
                }

                if (e.ctrlKey && e.shiftKey && ['i', 'j', 'c', 's'].includes(key)) {
                    clearClipboardSafe();
                    lockSecureScreen('shortcut', 'Screen capture / inspect shortcut is blocked.');
                    e.preventDefault();
                    return false;
                }

                if (e.ctrlKey && ['p', 's', 'u', 'c', 'a'].includes(key)) {
                    if (['p', 's', 'u'].includes(key)) {
                        lockSecureScreen('shortcut', 'Printing, saving, and source view are restricted.');
                    }
                    clearClipboardSafe();
                    clearSelectionSafe();
                    e.preventDefault();
                    return false;
                }
            };

            document.addEventListener('keydown', handleKeyBlock, true);
            document.addEventListener('keyup', function (e) {
                const code = String(e.code || '').toLowerCase();
                if (e.key === 'PrintScreen' || code === 'printscreen' || e.keyCode === 44) {
                    clearClipboardSafe();
                    lockSecureScreen('shortcut', 'Screen capture attempt detected. Content has been hidden.');
                    e.preventDefault();
                }
            }, true);

            window.addEventListener('blur', function () {
                lockSecureScreen('blur', 'Window lost focus. Tap Continue Reading to view the document.');
            });

            window.addEventListener('pagehide', function () {
                lockSecureScreen('visibility');
            });

            document.addEventListener('visibilitychange', function () {
                if (document.hidden) {
                    lockSecureScreen('visibility');
                }
            });

            window.addEventListener('beforeprint', function () {
                lockSecureScreen('print', 'Printing is disabled for this official document.');
            });

            const isFinePointer = window.matchMedia && window.matchMedia('(pointer: fine)').matches;
            if (isFinePointer) {
                document.addEventListener('mouseleave', function (e) {
                    if (
                        !e.relatedTarget &&
                        (e.clientY <= 2 || e.clientX <= 2 || e.clientX >= window.innerWidth - 2 || e.clientY >= window.innerHeight - 2)
                    ) {
                        lockSecureScreen('mouseleave', 'Cursor left the document area. Move back to continue reading.');
                    }
                });

                document.addEventListener('mouseenter', function () {
                    if (isScreenLocked && currentLockReason === 'mouseleave' && document.hasFocus() && !document.hidden) {
                        unlockSecureScreen();
                    }
                });
            }

            const handleMultiTouch = function (e) {
                if (e.touches && e.touches.length >= 3) {
                    lockSecureScreen('touch', 'Multi-finger capture gesture detected. Tap Continue Reading to resume.');
                }
            };
            document.addEventListener('touchstart', handleMultiTouch, { passive: true });
            document.addEventListener('touchmove', handleMultiTouch, { passive: true });

            if (focusPollTimer) clearInterval(focusPollTimer);
            focusPollTimer = setInterval(function () {
                if (Date.now() - lastUnlockTime < 300) return;
                if (!document.hasFocus() || document.hidden) {
                    lockSecureScreen('blur', 'Window is inactive. Tap Continue Reading to view the document.');
                }
            }, 150);
        }

        // ================= ADMIN CRUD =================
        function openAddModal() {
            isEditing = false;
            $('#ruleId').val('');
            $('#title').val('');
            $('#target_audience').val('employee');
            $('#status').val('active');
            $('#modalTitle').text('Add Rules & Regulations');
            $('#ruleModal').modal('show');
            setEditorContentSafe('');
        }

        function editRule(id) {
            $.ajax({
                url: `/api/v1/rules-regulations/${id}`,
                type: 'GET',
                headers: getAuthHeaders(),
                success: function (res) {
                    const r = res.data;
                    isEditing = true;
                    $('#ruleId').val(r.id);
                    $('#title').val(r.title);
                    $('#target_audience').val(r.target_audience);
                    $('#status').val(r.status);
                    $('#modalTitle').text('Edit Rules & Regulations');
                    $('#ruleModal').modal('show');
                    setEditorContentSafe(r.content || '');
                },
                error: function (xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Rule fetch nahi ho paya.', 'error');
                }
            });
        }

        function saveRule() {
            const title = ($('#title').val() || '').trim();
            const audience = $('#target_audience').val();
            const status = $('#status').val();
            const editor = (window.tinymce && window.tinymce.get('tinymce-editor')) ? window.tinymce.get('tinymce-editor') : null;
            const content = editor ? editor.getContent() : ($('#tinymce-editor').val() || '');

            if (!title) {
                Swal.fire('Required', 'Please enter a title.', 'warning');
                return;
            }
            if (!content.trim()) {
                Swal.fire('Required', 'Please enter Rules & Regulations content.', 'warning');
                return;
            }

            const payload = {
                title: title,
                target_audience: audience,
                content: content,
                status: status
            };

            const method = isEditing ? 'PUT' : 'POST';
            const url = isEditing ? `/api/v1/rules-regulations/${$('#ruleId').val()}` : '/api/v1/rules-regulations';
            const $btn = $('#btnSaveRule');

            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

            $.ajax({
                url: url,
                type: method,
                headers: getAuthHeaders(),
                data: payload,
                success: function (res) {
                    Swal.fire('Success', res.message || 'Saved successfully', 'success');
                    $('#ruleModal').modal('hide');
                    loadRules();
                },
                error: function (xhr) {
                    let msg = xhr.responseJSON?.message || 'Please fill all required fields properly!';
                    if (xhr.responseJSON?.errors) {
                        msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                    }
                    Swal.fire({ icon: 'error', title: 'Error', html: msg });
                },
                complete: function () {
                    $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Save Rules');
                }
            });
        }

        function deleteRule(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/api/v1/rules-regulations/${id}`,
                        type: 'DELETE',
                        headers: getAuthHeaders(),
                        success: function (res) {
                            Swal.fire('Deleted!', res.message || 'Deleted successfully', 'success');
                            loadRules();
                        },
                        error: function (xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Delete failed.', 'error');
                        }
                    });
                }
            });
        }
    </script>
@endpush