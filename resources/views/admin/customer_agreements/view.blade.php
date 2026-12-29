@extends('layout.app')

@section('title', 'Agreement Preview')

@section('content')
    <link href="https://fonts.googleapis.com/css2?family=Caladea:ital,wght@0,400;0,700;1,400;1,700&display=swap"
        rel="stylesheet">
    <style>
        .agreement-sticky-bar {
            position: sticky;
            top: 76px;
            z-index: 1015;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(8px);
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 16px;
            margin-bottom: 16px;
            box-shadow: 0 6px 20px rgba(26, 54, 93, 0.10);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .agreement-edit-hint {
            font-size: 12px;
            color: #475569;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 7px 12px;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }

        /* Word-like Floating Formatting Toolbar */
        .floating-format-toolbar {
            position: fixed;
            z-index: 1080;
            background: #1e293b;
            color: #ffffff;
            border-radius: 10px;
            padding: 6px 8px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.35);
            display: none;
            align-items: center;
            gap: 4px;
            flex-wrap: wrap;
            user-select: none;
            -webkit-user-select: none;
            border: 1px solid rgba(255, 255, 255, 0.12);
            max-width: calc(100vw - 16px);
        }

        .floating-format-toolbar.show {
            display: flex;
            animation: popToolbar 0.14s ease-out;
        }

        @keyframes popToolbar {
            from {
                opacity: 0;
                transform: translateY(4px) scale(0.98);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .ft-group {
            display: inline-flex;
            align-items: center;
            gap: 2px;
            padding: 0 4px;
            border-right: 1px solid rgba(255, 255, 255, 0.18);
        }

        .ft-group:last-child {
            border-right: none;
            padding-right: 0;
        }

        .ft-btn {
            background: transparent;
            color: #f8fafc;
            border: 1px solid transparent;
            border-radius: 6px;
            min-width: 28px;
            height: 28px;
            padding: 0 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background 0.12s ease;
        }

        .ft-btn:hover,
        .ft-btn:active {
            background: rgba(255, 255, 255, 0.16);
        }

        .ft-btn.is-active {
            background: #D69E2E;
            color: #111827;
        }

        .ft-val-badge {
            font-size: 11px;
            color: #cbd5e1;
            min-width: 34px;
            text-align: center;
            font-family: 'Inter', sans-serif;
            font-weight: 600;
        }

        .ft-color-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 28px;
            border-radius: 6px;
            cursor: pointer;
        }

        .ft-color-wrap:hover {
            background: rgba(255, 255, 255, 0.16);
        }

        .ft-color-wrap input[type="color"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
            border: none;
            padding: 0;
        }

        .ft-color-bar {
            display: block;
            width: 16px;
            height: 3px;
            border-radius: 2px;
            margin-top: 1px;
        }

        /* Editable A4 highlight on focus */
        .a4-content[contenteditable="true"] {
            outline: none;
            cursor: text;
        }

        .a4-content[contenteditable="true"]:focus {
            box-shadow: inset 0 0 0 1px rgba(13, 110, 253, 0.25);
            border-radius: 3px;
        }

        .agreement-preview-stage {
            background: #cbd5e1;
            padding: 24px 12px 40px;
            border-radius: 10px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            touch-action: pan-x pan-y;
        }

        /* Exact A4 Sheet Styling (Identical to print.blade.php) */
        .agreement-doc-bundle {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: max-content;
            min-width: 100%;
            gap: 24px;
        }

        .a4-sheet {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            height: 297mm;
            background: #ffffff;
            color: #000000;
            font-family: 'Cambria', 'Caladea', 'Liberation Serif', Georgia, serif;
            font-size: 12pt;
            line-height: 1.48;
            padding: 5mm 14mm 30mm 14mm;
            box-sizing: border-box;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.20);
            overflow: hidden;
            flex-shrink: 0;
            -webkit-font-smoothing: antialiased;
        }

        .a4-sheet strong,
        .a4-sheet b {
            font-weight: 700;
            color: #000000;
        }

        .a4-watermark {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 0;
        }

        .a4-watermark img {
            width: 88%;
            max-height: 48%;
            opacity: 0.12;
            object-fit: contain;
        }

        .a4-header {
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 11pt;
            font-weight: 700;
            color: #000000;
            padding: 0;
            margin: 0 -9mm 2mm -9mm;
            /* 14mm - 9mm = left/right 5mm */
        }

        .a4-content {
            position: relative;
            z-index: 2;
            color: #000000;
        }

        .a4-footer {
            position: absolute;
            bottom: 6mm;
            left: 5mm;
            right: 5mm;
            padding-top: 2mm;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 5mm;
            font-size: 11pt;
            font-weight: 900;
            color: #000000;
            z-index: 2;
        }

        .a4-footer:not(:has(.footer-sig-item)) {
            justify-content: flex-end;
        }

        .footer-sig-item {
            min-width: 40mm;
            border-top: 1px solid #000000;
            padding-top: 1mm;
            text-align: center;
            font-size: 11pt;
            font-weight: 900;
            line-height: 1.1;
            color: #000000;
        }

        .footer-page-no {
            white-space: nowrap;
            font-size: 10pt;
            font-weight: 700;
            line-height: 1.1;
            color: #000000;
        }

        /* Page 1: Rs. 100 Notary Stamp Paper Exact Proportions */
        .notary-stamp-gap {
            height: 122mm;
        }

        .page-1-content {
            font-size: 12.5pt;
            line-height: 1.54;
        }

        .agreement-main-title {
            text-align: center;
            font-size: 18pt;
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
            letter-spacing: 0.2px;
            margin-bottom: 2.5mm;
            color: #000000;
        }

        .ag-para-center {
            text-align: center;
            margin: 0 0 6mm 0;
            color: #000000;
        }

        .ag-para-left {
            text-align: justify;
            margin: 0 0 6mm 0;
            color: #000000;
        }

        .ag-first-indent {
            text-indent: 14mm;
        }

        .ag-p1-intro {
            font-weight: 400;
            margin-bottom: 6mm;
        }

        .ag-para {
            text-align: justify;
            margin: 0 0 4.5mm 0;
            color: #000000;
        }

        .ag-indent {
            text-indent: 10mm;
        }

        .ag-full-bold {
            font-weight: 700;
            color: #000000;
        }

        .vendors-gap {
            height: 12mm;
        }

        .party-label-center {
            text-align: center;
            font-weight: 700;
            font-size: 12.5pt;
            color: #000000;
        }

        /* Page 2 */
        .page-2-content {
            font-size: 12pt;
            line-height: 1.46;
        }

        .in-favour-title {
            text-align: center;
            font-weight: 900;
            font-size: 16pt;
            text-decoration: underline;
            text-underline-offset: 3px;
            letter-spacing: 0.3px;
            -webkit-text-stroke: 0.35px #000000;
            margin-bottom: 4.5mm;
            color: #000000;
        }

        .vendee-details-left {
            text-align: left;
            text-indent: 14mm;
            font-weight: 700;
            font-size: 12pt;
            line-height: 1.46;
            margin: 0 0 3.5mm 0;
            color: #000000;
        }

        .vendee-party-left {
            text-align: left;
            text-indent: 14mm;
            font-weight: 700;
            font-size: 12pt;
            color: #000000;
        }

        /* Page 3 Static Villa Schedules */
        .page-3-content {
            font-size: 9.5pt;
            line-height: 1.24;
        }

        .section-heading {
            font-weight: 700;
            font-size: 10.2pt;
            margin-top: 2mm;
            margin-bottom: 1mm;
            color: #000000;
        }

        .sub-heading {
            font-weight: 700;
            font-size: 9.5pt;
            margin-top: 1.2mm;
            margin-bottom: 0.2mm;
            color: #000000;
        }

        .spec-line {
            padding-left: 5mm;
            margin-bottom: 0.25mm;
        }

        .compact-list {
            margin: 0 0 1.8mm 0;
            padding-left: 7mm;
        }

        .compact-list li {
            margin-bottom: 0.35mm;
        }

        /* Page 4 Clauses 1 to 12 */
        .page-4-content {
            font-size: 10.4pt;
            line-height: 1.32;
        }

        .page-4-content .ag-para {
            margin-bottom: 3mm;
        }

        .clauses-list {
            margin: 0;
            padding-left: 6.5mm;
            text-align: justify;
        }

        .clauses-list li {
            margin-bottom: 2.4mm;
        }

        .page-4-content .clauses-list li {
            margin-bottom: 1.7mm;
        }

        /* Page 5 Schedule, Boundaries & Signatures */
        .page-5-content {
            font-size: 11.8pt;
            line-height: 1.46;
        }

        .schedule-title {
            text-align: center;
            font-weight: 700;
            font-size: 13pt;
            text-decoration: underline;
            text-underline-offset: 2px;
            margin: 6.5mm 0 4mm;
            color: #000000;
        }

        .boundary-table {
            width: 100%;
            border-collapse: collapse;
            margin: 4mm 0 6mm;
        }

        .boundary-table td.b-pair {
            width: 50%;
            padding: 2mm 4mm 2mm 0;
            font-weight: 700;
            font-size: 11.8pt;
            vertical-align: top;
            color: #000000;
        }

        .sig-row-three {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding: 0 4mm;
            margin-top: 18mm;
            margin-bottom: 20mm;
            font-weight: 700;
            font-size: 12pt;
            color: #000000;
        }

        .sig-row-three .sig-cell {
            text-align: center;
        }

        .witness-row-two {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 38mm;
            margin-top: 0;
            margin-bottom: 16mm;
            color: #000000;
        }

        .witness-row-two .witness-cell {
            font-weight: 400;
            font-size: 11.8pt;
        }

        .party-row-two {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 18mm;
            margin-top: 0;
            margin-bottom: 12mm;
            color: #000000;
        }

        .party-row-two .party-cell {
            font-weight: 700;
            font-size: 12pt;
        }

        .customer-note-box {
            margin-top: 10mm;
            padding-top: 2mm;
        }

        .note-text {
            margin-bottom: 10mm;
            text-align: justify;
            font-size: 11.5pt;
            color: #000000;
        }

        .customer-sig-line {
            text-align: right;
            font-weight: 700;
            font-size: 11.5pt;
            color: #000000;
        }

        /* Word-style Line Split Formatting */
        .ag-split-first {
            margin-bottom: 0 !important;
        }

        .ag-split-justify {
            text-align-last: justify !important;
        }

        .ag-split-cont {
            text-indent: 0 !important;
            margin-top: 0 !important;
        }

        .ag-split-li-cont {
            list-style: none !important;
            counter-increment: none !important;
        }

        @media (max-width: 767.98px) {
            .agreement-sticky-bar {
                top: 64px;
                padding: 8px 10px;
            }

            .agreement-preview-stage {
                padding: 12px 6px 24px;
            }

            .floating-format-toolbar {
                left: 50% !important;
                transform: translateX(-50%);
                top: auto !important;
                bottom: 76px;
                justify-content: center;
                padding: 7px 8px;
            }
        }
    </style>

    <div class="container-fluid px-0 px-md-2">
        <!-- TOP STICKY ACTION TOOLBAR -->
        <div class="agreement-sticky-bar">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnBackToList">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </button>
                <div>
                    <div class="fw-bold text-dark small mb-0" id="stickyAgreeNo">Loading Agreement...</div>
                    <span class="badge bg-secondary" id="stickyStatusBadge" style="font-size: 10px;">Preview</span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-outline-warning btn-sm text-dark fw-semibold d-none"
                    id="btnResetDefault" title="Discard manual inline edits and restore default template">
                    <i class="fas fa-undo me-1"></i> Reset Original
                </button>

                <button type="button" class="btn btn-outline-info btn-sm text-dark fw-semibold d-none"
                    id="btnApplyLatestFormat" title="Latest code changes apply karein aur apni formatting barkarar rakhein">
                    <i class="fas fa-sync-alt me-1"></i> Apply Latest Format
                </button>

                <button type="button" class="btn btn-primary btn-sm px-3 fw-semibold d-none" id="btnFinalizeTemplate"
                    title="Save this layout & formatting as the master template for all future agreements">
                    <i class="fas fa-star me-1"></i> Finalize Template
                </button>

                <button type="button" class="btn btn-success btn-sm px-3 fw-semibold d-none" id="btnSaveAgreement">
                    <i class="fas fa-save me-1"></i> <span id="btnSaveLabel">Save Agreement</span>
                </button>

                <button type="button" class="btn btn-dark btn-sm px-3 fw-semibold d-none" id="btnPrintAgreement">
                    <i class="fas fa-print me-1"></i> Print PDF
                </button>
            </div>
        </div>

        <!-- INLINE EDITING QUICK GUIDE -->
        <div class="agreement-edit-hint d-none" id="inlineEditHint">
            <div>
                <i class="fas fa-pen-nib text-primary me-1"></i>
                <strong>Direct Edit Enabled:</strong> Kisi bhi line par click/tap karke text edit kar sakte hain, aur text
                select (mouse ya long-press) karke floating toolbar se font size, weight, color aur highlight badal sakte
                hain. Overflowing text apne aap next page par adjust hoga.
            </div>
        </div>

        <!-- 5-PAGE A4 PREVIEW STAGE -->
        <div class="agreement-preview-stage">
            <div id="agreementPagesContainer">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="fw-semibold text-dark">Generating 5-Page Agreement Preview...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- FLOATING WORD-LIKE SELECTION TOOLBAR -->
    <div class="floating-format-toolbar" id="floatingFormatToolbar" role="toolbar" aria-label="Text Formatting">
        <!-- Font Size -->
        <div class="ft-group">
            <button type="button" class="ft-btn" id="ftFontDec" title="Decrease Font Size">A-</button>
            <span class="ft-val-badge" id="ftSizeVal">12pt</span>
            <button type="button" class="ft-btn" id="ftFontInc" title="Increase Font Size">A+</button>
        </div>

        <!-- Font Weight -->
        <div class="ft-group">
            <button type="button" class="ft-btn" id="ftWeightDec" title="Lighter Font Weight">W-</button>
            <button type="button" class="ft-btn" id="ftBoldToggle" title="Toggle Bold"><strong>B</strong></button>
            <span class="ft-val-badge" id="ftWeightVal">400</span>
            <button type="button" class="ft-btn" id="ftWeightInc" title="Heavier Font Weight">W+</button>
        </div>

        <!-- Text Color -->
        <div class="ft-group">
            <label class="ft-color-wrap" title="Font Color">
                <span class="d-flex flex-column align-items-center lh-1">
                    <span style="font-size: 12px; font-weight: 700;">A</span>
                    <span class="ft-color-bar" id="ftTextColorBar" style="background: #000000;"></span>
                </span>
                <input type="color" id="ftTextColor" value="#000000">
            </label>
        </div>

        <!-- Background Highlight Color -->
        <div class="ft-group">
            <label class="ft-color-wrap" title="Font Background Color">
                <span class="d-flex flex-column align-items-center lh-1">
                    <i class="fas fa-highlighter" style="font-size: 11px;"></i>
                    <span class="ft-color-bar" id="ftBgColorBar" style="background: #fff59d;"></span>
                </span>
                <input type="color" id="ftBgColor" value="#fff59d">
            </label>
            <button type="button" class="ft-btn" id="ftBgClear" title="Remove Background Highlight">
                <i class="fas fa-eraser" style="font-size: 11px;"></i>
            </button>
        </div>

        <!-- Close -->
        <div class="ft-group">
            <button type="button" class="ft-btn" id="ftCloseBar" title="Hide Toolbar">
                <i class="fas fa-times" style="font-size: 11px;"></i>
            </button>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            const pathParts = window.location.pathname.split('/').filter(Boolean);
            const portalPrefix = ['admin', 'employee', 'ceo', 'director', 'member'].includes(pathParts[0]) ? pathParts[
                0] : 'admin';

            function getAuthToken() {
                const tokenMap = {
                    admin: 'admin_token',
                    employee: 'emp_token',
                    member: 'mem_token',
                    ceo: 'ceo_token',
                    director: 'directors_token'
                };
                const primaryKey = tokenMap[portalPrefix] || 'admin_token';
                return localStorage.getItem(primaryKey) ||
                    localStorage.getItem('admin_token') ||
                    localStorage.getItem('emp_token') ||
                    localStorage.getItem('mem_token') ||
                    localStorage.getItem('ceo_token') ||
                    localStorage.getItem('directors_token') ||
                    localStorage.getItem('token') ||
                    '';
            }

            const activeToken = getAuthToken();
            if (activeToken) {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Authorization': 'Bearer ' + activeToken
                    }
                });
            }

            const urlParams = new URLSearchParams(window.location.search);
            let savedAgreementId = urlParams.get('id') ? Number(urlParams.get('id')) : null;
            const mode = urlParams.get('mode') || (savedAgreementId ? 'saved' : 'draft');
            const editId = urlParams.get('edit_id') ? Number(urlParams.get('edit_id')) : null;

            let currentPayload = null;
            let userPerms = {};
            let defaultTemplateHtml = null;

            let systemDefaultHtml = null;
            const SESSION_PREFIX = 'cust_agree_edit_session_';

            function getActiveEditRecordId() {
                return savedAgreementId || editId || (currentPayload && currentPayload.edit_id ? Number(currentPayload
                    .edit_id) : null);
            }

            function isEditModeContext() {
                return Boolean(getActiveEditRecordId());
            }

            function getEditSessionKey() {
                const recId = getActiveEditRecordId();
                return recId ? (SESSION_PREFIX + recId) : null;
            }

            function cleanupStaleEditSessions() {
                const curToken = getAuthToken();
                for (let i = sessionStorage.length - 1; i >= 0; i--) {
                    const k = sessionStorage.key(i);
                    if (!k || !k.startsWith(SESSION_PREFIX)) continue;
                    try {
                        const parsed = JSON.parse(sessionStorage.getItem(k) || 'null');
                        if (!curToken || !parsed || parsed.token !== curToken) {
                            sessionStorage.removeItem(k);
                        }
                    } catch (e) {
                        sessionStorage.removeItem(k);
                    }
                }
            }

            function saveEditSessionHtml(html) {
                const key = getEditSessionKey();
                const curToken = getAuthToken();
                if (!key || !curToken || !html) return;
                try {
                    sessionStorage.setItem(key, JSON.stringify({
                        token: curToken,
                        html: html,
                        ts: Date.now()
                    }));
                } catch (e) {}
            }

            function loadEditSessionHtml() {
                const key = getEditSessionKey();
                const curToken = getAuthToken();
                if (!key || !curToken) return null;
                try {
                    const raw = sessionStorage.getItem(key);
                    if (!raw) return null;
                    const parsed = JSON.parse(raw);
                    if (parsed && parsed.token === curToken && parsed.html) {
                        return parsed.html;
                    }
                    sessionStorage.removeItem(key);
                } catch (e) {
                    sessionStorage.removeItem(key);
                }
                return null;
            }

            function clearEditSessionHtml() {
                const key = getEditSessionKey();
                if (key) sessionStorage.removeItem(key);
            }

            function syncApplyLatestButton() {
                if (canInlineEdit && isEditModeContext() && systemDefaultHtml) {
                    $('#btnApplyLatestFormat').removeClass('d-none');
                } else {
                    $('#btnApplyLatestFormat').addClass('d-none');
                }
            }

            function mergeFormattingIntoLatestFormat(currentHtml, latestCodeHtml, fieldAttr) {
                if (!latestCodeHtml) return currentHtml;
                if (!currentHtml) return latestCodeHtml;

                const curWrap = document.createElement('div');
                curWrap.innerHTML = currentHtml;

                const newWrap = document.createElement('div');
                newWrap.innerHTML = latestCodeHtml;

                const styleProps = ['fontSize', 'fontWeight', 'color', 'backgroundColor', 'webkitTextStroke',
                    'padding'
                ];

                // 1. Dynamic fields par user ki formatting preserve karo (value latest code/DB se aayegi)
                const fieldStyles = {};
                curWrap.querySelectorAll(`[${fieldAttr}]`).forEach(el => {
                    const key = el.getAttribute(fieldAttr);
                    if (!key || fieldStyles[key]) return;
                    const fmt = el.querySelector('.ag-fmt');
                    const src = fmt || el;
                    const captured = {};
                    let hasAny = false;
                    styleProps.forEach(p => {
                        if (src.style && src.style[p]) {
                            captured[p] = src.style[p];
                            hasAny = true;
                        }
                    });
                    if (hasAny) fieldStyles[key] = captured;
                });

                newWrap.querySelectorAll(`[${fieldAttr}]`).forEach(el => {
                    const key = el.getAttribute(fieldAttr);
                    if (!key || !fieldStyles[key]) return;
                    Object.entries(fieldStyles[key]).forEach(([p, val]) => {
                        el.style[p] = val;
                    });
                });

                // 2. Static text par lagi .ag-fmt formatting ko latest layout par carry-forward karo
                const curSheets = Array.from(curWrap.querySelectorAll('.a4-sheet'));
                const newSheets = Array.from(newWrap.querySelectorAll('.a4-sheet'));

                const applyTextSnippetStyle = (container, snippetText, styleAttr) => {
                    if (!snippetText || !styleAttr) return false;
                    const walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT, null, false);
                    let targetNode = null;
                    let n;
                    while ((n = walker.nextNode())) {
                        if (n.parentElement && n.parentElement.closest(`[${fieldAttr}]`)) continue;
                        if (n.parentElement && n.parentElement.classList.contains('ag-fmt')) continue;
                        if (n.nodeValue && n.nodeValue.includes(snippetText)) {
                            targetNode = n;
                            break;
                        }
                    }
                    if (!targetNode) return false;
                    const idx = targetNode.nodeValue.indexOf(snippetText);
                    if (idx === -1) return false;

                    let matchNode = targetNode;
                    if (idx > 0) matchNode = matchNode.splitText(idx);
                    if (snippetText.length < matchNode.nodeValue.length) {
                        matchNode.splitText(snippetText.length);
                    }
                    const span = document.createElement('span');
                    span.className = 'ag-fmt';
                    span.setAttribute('style', styleAttr);
                    matchNode.parentNode.insertBefore(span, matchNode);
                    span.appendChild(matchNode);
                    return true;
                };

                curSheets.forEach((curSheet, sIdx) => {
                    const curContent = curSheet.querySelector('.a4-content');
                    const newSheet = newSheets[sIdx];
                    const newContent = newSheet ? newSheet.querySelector('.a4-content') : null;
                    if (!curContent || !newContent) return;

                    styleProps.forEach(p => {
                        if (curContent.style && curContent.style[p]) {
                            newContent.style[p] = curContent.style[p];
                        }
                    });

                    curContent.querySelectorAll('.ag-fmt').forEach(fmtEl => {
                        if (fmtEl.closest(`[${fieldAttr}]`)) return;
                        const styleAttr = (fmtEl.getAttribute('style') || '').trim();
                        const txt = fmtEl.textContent || '';
                        if (!styleAttr || txt.trim().length === 0) return;

                        if (!applyTextSnippetStyle(newContent, txt, styleAttr)) {
                            for (let j = 0; j < newSheets.length; j++) {
                                if (j === sIdx) continue;
                                const altContent = newSheets[j].querySelector('.a4-content');
                                if (altContent && applyTextSnippetStyle(altContent, txt, styleAttr))
                                    break;
                            }
                        }
                    });
                });

                return newWrap.innerHTML;
            }
            let canInlineEdit = false;
            let isDirty = false;
            let hasManualInlineChanges = false;

            const $toolbar = $('#floatingFormatToolbar');
            let savedRange = null;
            let selectionDebounce = null;
            let isInteractingWithToolbar = false;

            $('#btnBackToList').on('click', function() {
                window.location.href = `/${portalPrefix}/customer-agreements`;
            });

            function updateStatusPill(statusText, cls) {
                $('#stickyStatusBadge')
                    .removeClass('bg-secondary bg-success bg-warning bg-danger text-dark')
                    .addClass(cls)
                    .text(statusText);
            }

            // ========================================================
            // ENABLE INLINE EDITING ON A4 CONTENT AREAS
            // ========================================================
            function enableInlineEditing() {
                if (!canInlineEdit) return;
                $('#agreementPagesContainer .a4-content').attr({
                    contenteditable: 'true',
                    spellcheck: 'false'
                });
                $('#inlineEditHint').removeClass('d-none');
                $('#btnFinalizeTemplate').removeClass('d-none');
            }

            function markDocumentDirty() {
                if (!canInlineEdit) return;
                isDirty = true;
                hasManualInlineChanges = true;

                if (savedAgreementId) {
                    $('#btnSaveLabel').text('Update Agreement');
                    $('#btnSaveAgreement').removeClass('d-none');
                    updateStatusPill('Modified • Unsaved', 'bg-warning text-dark');
                } else if (editId || (currentPayload && currentPayload.edit_id)) {
                    $('#btnSaveLabel').text('Update Agreement');
                    $('#btnSaveAgreement').removeClass('d-none');
                }

                if (defaultTemplateHtml) {
                    $('#btnResetDefault').removeClass('d-none');
                }

                const latestCleanHtml = getCleanDocumentHtml();
                if (isEditModeContext()) {
                    saveEditSessionHtml(latestCleanHtml);
                }
                if (mode === 'draft' && !savedAgreementId && currentPayload) {
                    currentPayload.draft_custom_html = latestCleanHtml;
                    sessionStorage.setItem('cust_agreement_draft', JSON.stringify(currentPayload));
                }
            }

            function getCleanDocumentHtml() {
                const $clone = $('#agreementPagesContainer .agreement-doc-bundle').first().clone();
                if ($clone.length === 0) return null;

                $clone.find('[contenteditable]').removeAttr('contenteditable');
                $clone.find('[spellcheck]').removeAttr('spellcheck');
                $clone.find('script').remove();
                return $clone.prop('outerHTML');
            }

            // ========================================================
            // WORD-LIKE LINE-BY-LINE AUTO PAGE REFLOW
            // (OVERFLOW -> NEXT LINE/PAGE, SHRINK -> PULL LINES UP)
            // ========================================================
            let reflowTimer = null;
            let isReflowing = false;
            let splitListSeq = 1;
            let splitParaSeq = 1;

            const ATOMIC_BLOCK_CLASSES = [
                'notary-stamp-gap', 'agreement-main-title', 'ag-para-center',
                'vendors-gap', 'party-label-center', 'in-favour-title',
                'vendee-party-left', 'schedule-title', 'boundary-table',
                'sig-row-three', 'witness-row-two', 'party-row-two',
                'customer-note-box', 'customer-sig-line', 'spec-line'
            ];

            function getRenderableChildren(container) {
                return Array.from(container.children).filter(el => el.tagName !== 'SCRIPT' && el.tagName !== 'STYLE');
            }

            function getSafeBottomPx(sheet) {
                const footer = sheet.querySelector('.a4-footer');
                if (footer) {
                    return footer.getBoundingClientRect().top - 52;
                }
                return sheet.getBoundingClientRect().bottom - 115;
            }

            function isSheetOverflowing(sheet) {
                const content = sheet.querySelector('.a4-content');
                if (!content) return false;
                const safeBottom = getSafeBottomPx(sheet);
                const kids = getRenderableChildren(content);
                if (kids.length === 0) return false;
                const last = kids[kids.length - 1];
                if ((last.tagName === 'OL' || last.tagName === 'UL') && last.lastElementChild) {
                    return last.lastElementChild.getBoundingClientRect().bottom > safeBottom;
                }
                return last.getBoundingClientRect().bottom > safeBottom;
            }

            function isHeadingElement(el) {
                if (!el) return false;
                return el.classList.contains('in-favour-title') ||
                    el.classList.contains('section-heading') ||
                    el.classList.contains('sub-heading') ||
                    el.classList.contains('schedule-title');
            }

            function isSplittableTextBlock(el) {
                if (!el || el.nodeType !== 1) return false;
                if (!['P', 'DIV', 'LI'].includes(el.tagName)) return false;
                if (isHeadingElement(el)) return false;
                if (ATOMIC_BLOCK_CLASSES.some(cls => el.classList.contains(cls))) return false;
                if (el.querySelector('table, img, div, p, ol, ul')) return false;
                const align = window.getComputedStyle(el).textAlign;
                if (align === 'center' || align === 'right') return false;
                return el.textContent.trim().length > 1;
            }

            function ensureSplitGroupId(olEl) {
                if (!olEl.dataset.splitList) {
                    if (olEl.classList.contains('clauses-list')) {
                        olEl.dataset.splitList = 'clauses_chain';
                    } else {
                        olEl.dataset.splitList = 'list_' + Date.now().toString(36) + '_' + (splitListSeq++);
                    }
                }
                return olEl.dataset.splitList;
            }

            function ensureSplitParaId(el) {
                if (!el.dataset.splitId) {
                    el.dataset.splitId = 'sp_' + Date.now().toString(36) + '_' + (splitParaSeq++);
                    return {
                        id: el.dataset.splitId,
                        created: true
                    };
                }
                return {
                    id: el.dataset.splitId,
                    created: false
                };
            }

            function pruneEmptyInlineNodes(container) {
                let removed = true;
                while (removed) {
                    removed = false;
                    container.querySelectorAll('span, strong, b, em, i, u, font').forEach(node => {
                        if (node.querySelector('img, br')) return;
                        if (node.textContent === '') {
                            node.remove();
                            removed = true;
                        }
                    });
                }
            }

            function mergeAdjacentIdenticalInline(el) {
                const inlineTags = new Set(['STRONG', 'B', 'EM', 'I', 'U', 'SPAN']);
                let node = el.firstChild;
                while (node) {
                    if (node.nodeType === 1 && inlineTags.has(node.tagName)) {
                        mergeAdjacentIdenticalInline(node);
                        const next = node.nextSibling;
                        if (
                            next && next.nodeType === 1 &&
                            next.tagName === node.tagName &&
                            next.className === node.className &&
                            (next.getAttribute('style') || '') === (node.getAttribute('style') || '') &&
                            (next.getAttribute('data-ag-field') || '') === (node.getAttribute('data-ag-field') || '')
                        ) {
                            while (next.firstChild) node.appendChild(next.firstChild);
                            next.remove();
                            node.normalize();
                            continue;
                        }
                    }
                    node = node.nextSibling;
                }
            }

            function buildBreakPoints(el) {
                const segs = [];
                const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT, {
                    acceptNode: (node) => {
                        if (node.nodeType === 3) return NodeFilter.FILTER_ACCEPT;
                        if (node.tagName === 'BR') return NodeFilter.FILTER_ACCEPT;
                        return NodeFilter.FILTER_SKIP;
                    }
                });
                let n;
                while ((n = walker.nextNode())) segs.push(n);

                const breaks = [];
                let lastNonSpace = null;
                let prevWasSpaceOrBr = false;
                let firstTextSeen = false;

                for (const seg of segs) {
                    if (seg.nodeType === 1 && seg.tagName === 'BR') {
                        if (lastNonSpace) {
                            breaks.push({
                                cutNode: seg,
                                cutOffset: 0,
                                isBr: true,
                                measureNode: lastNonSpace.node,
                                measureOffset: lastNonSpace.offset
                            });
                        }
                        prevWasSpaceOrBr = true;
                        continue;
                    }

                    const text = seg.nodeValue || '';
                    for (let i = 0; i < text.length; i++) {
                        if (/\s/.test(text[i])) {
                            prevWasSpaceOrBr = true;
                        } else {
                            if (firstTextSeen && prevWasSpaceOrBr && lastNonSpace) {
                                breaks.push({
                                    cutNode: seg,
                                    cutOffset: i,
                                    isBr: false,
                                    measureNode: lastNonSpace.node,
                                    measureOffset: lastNonSpace.offset
                                });
                            }
                            firstTextSeen = true;
                            prevWasSpaceOrBr = false;
                            lastNonSpace = {
                                node: seg,
                                offset: i + 1
                            };
                        }
                    }
                }
                return breaks;
            }

            function measureBreakBottom(el, bp) {
                const r = document.createRange();
                r.setStart(el, 0);
                r.setEnd(bp.measureNode, bp.measureOffset);
                const rects = r.getClientRects();
                let maxBottom = -Infinity;
                for (let i = 0; i < rects.length; i++) {
                    if (rects[i].height > 0 && rects[i].width > 0 && rects[i].bottom > maxBottom) {
                        maxBottom = rects[i].bottom;
                    }
                }
                if (maxBottom === -Infinity) {
                    maxBottom = r.getBoundingClientRect().bottom;
                }
                return maxBottom;
            }

            function findMaxFittingBreakIndex(el, breaks, safeBottom) {
                let lo = 0;
                let hi = breaks.length - 1;
                let best = -1;
                while (lo <= hi) {
                    const mid = (lo + hi) >> 1;
                    if (measureBreakBottom(el, breaks[mid]) <= safeBottom) {
                        best = mid;
                        lo = mid + 1;
                    } else {
                        hi = mid - 1;
                    }
                }
                return best;
            }

            function executeDomSplit(el, bp, wasJustified) {
                const {
                    id: splitId
                } = ensureSplitParaId(el);

                const splitRange = document.createRange();
                if (bp.isBr) {
                    splitRange.setStartBefore(bp.cutNode);
                } else {
                    splitRange.setStart(bp.cutNode, bp.cutOffset);
                }
                splitRange.setEnd(el, el.childNodes.length);

                const tailFrag = splitRange.extractContents();

                if (bp.isBr) {
                    const firstBr = tailFrag.querySelector('br');
                    if (firstBr) {
                        const checkR = document.createRange();
                        checkR.setStart(tailFrag, 0);
                        checkR.setEndBefore(firstBr);
                        if (checkR.toString() === '') {
                            firstBr.remove();
                        }
                    }
                }

                pruneEmptyInlineNodes(el);
                pruneEmptyInlineNodes(tailFrag);

                const contEl = el.cloneNode(false);
                contEl.removeAttribute('id');
                contEl.removeAttribute('data-split-cont');
                contEl.removeAttribute('data-br-split');
                contEl.classList.remove('ag-split-first', 'ag-split-justify');
                contEl.dataset.splitId = splitId;
                contEl.dataset.splitCont = '1';
                if (bp.isBr) contEl.dataset.brSplit = '1';
                if (el.dataset.reflowTrack === '1') contEl.dataset.reflowTrack = '1';

                contEl.classList.add('ag-split-cont');
                if (el.tagName === 'LI') {
                    contEl.classList.add('ag-split-li-cont');
                }
                contEl.appendChild(tailFrag);

                if (!contEl.textContent.trim() && !contEl.querySelector('br, img')) {
                    if (bp.isBr) el.appendChild(document.createElement('br'));
                    while (contEl.firstChild) el.appendChild(contEl.firstChild);
                    el.normalize();
                    mergeAdjacentIdenticalInline(el);
                    return null;
                }

                el.classList.add('ag-split-first');
                if (wasJustified) {
                    el.classList.add('ag-split-justify');
                }

                return contEl;
            }

            function undoDomSplit(el, contEl, hadSplitIdBefore) {
                if (contEl.dataset.brSplit === '1') {
                    el.appendChild(document.createElement('br'));
                }
                while (contEl.firstChild) el.appendChild(contEl.firstChild);
                el.normalize();
                mergeAdjacentIdenticalInline(el);
                el.classList.remove('ag-split-first', 'ag-split-justify');
                if (!hadSplitIdBefore) {
                    el.removeAttribute('data-split-id');
                }
            }

            function splitBlockAtY(el, safeBottom) {
                if (!isSplittableTextBlock(el)) return null;

                const cs = window.getComputedStyle(el);
                const wasJustified = cs.textAlign === 'justify';
                const hadSplitIdBefore = Boolean(el.dataset.splitId);

                let breaks = buildBreakPoints(el);
                if (breaks.length === 0) return null;

                let bestIdx = findMaxFittingBreakIndex(el, breaks, safeBottom);
                if (bestIdx === -1) return null;

                let targetBottom = measureBreakBottom(el, breaks[bestIdx]);
                let contEl = executeDomSplit(el, breaks[bestIdx], wasJustified);
                if (!contEl) return null;

                // Post-split verification: ensure border-box truly fits above safeBottom
                let attempts = 0;
                while (attempts < 4 && el.getBoundingClientRect().bottom > safeBottom + 0.5) {
                    attempts++;
                    undoDomSplit(el, contEl, hadSplitIdBefore);
                    breaks = buildBreakPoints(el);
                    if (breaks.length === 0) return null;

                    bestIdx = findMaxFittingBreakIndex(el, breaks, targetBottom - 2);
                    if (bestIdx === -1) return null;

                    targetBottom = measureBreakBottom(el, breaks[bestIdx]);
                    contEl = executeDomSplit(el, breaks[bestIdx], wasJustified);
                    if (!contEl) return null;
                }

                if (el.getBoundingClientRect().bottom > safeBottom + 0.5) {
                    undoDomSplit(el, contEl, hadSplitIdBefore);
                    return null;
                }

                return contEl;
            }

            function mergeAllSplitFragments($bundle) {
                const seen = new Set();
                const splitEls = Array.from($bundle.find('[data-split-id]'));

                splitEls.forEach(el => {
                    const sid = el.getAttribute('data-split-id');
                    if (!sid || seen.has(sid)) return;
                    seen.add(sid);

                    const chain = Array.from($bundle.find(`[data-split-id="${sid}"]`));
                    if (chain.length === 0) return;

                    const primary = chain[0];
                    for (let i = 1; i < chain.length; i++) {
                        const part = chain[i];
                        const partParent = part.parentElement;

                        if (part.dataset.brSplit === '1') {
                            primary.appendChild(document.createElement('br'));
                        }
                        while (part.firstChild) {
                            primary.appendChild(part.firstChild);
                        }
                        part.remove();

                        if (partParent && (partParent.tagName === 'OL' || partParent.tagName === 'UL') &&
                            partParent.children.length === 0) {
                            partParent.remove();
                        }
                    }

                    primary.classList.remove('ag-split-first', 'ag-split-justify', 'ag-split-cont',
                        'ag-split-li-cont');
                    primary.removeAttribute('data-split-id');
                    primary.removeAttribute('data-split-cont');
                    primary.removeAttribute('data-br-split');
                    primary.normalize();
                    mergeAdjacentIdenticalInline(primary);
                });
            }

            function getOwningBlock(node) {
                const el = node.nodeType === 3 ? node.parentElement : node;
                if (!el) return null;
                const li = el.closest('li');
                if (li && li.closest('#agreementPagesContainer .a4-content')) return li;
                let cur = el;
                while (cur && cur.parentElement) {
                    if (cur.parentElement.classList && cur.parentElement.classList.contains('a4-content')) {
                        return cur;
                    }
                    cur = cur.parentElement;
                }
                return null;
            }

            function getOffsetWithinChain(chainEls, targetNode, targetOffset) {
                let total = 0;
                for (const el of chainEls) {
                    if (el === targetNode || el.contains(targetNode)) {
                        const r = document.createRange();
                        r.setStart(el, 0);
                        try {
                            r.setEnd(targetNode, targetOffset);
                            return total + r.toString().length;
                        } catch (e) {
                            return total;
                        }
                    }
                    total += el.textContent.length;
                }
                return null;
            }

            function resolveChainPoint(chainEls, targetOffset) {
                let remaining = Math.max(0, targetOffset);
                let lastNode = null;
                for (const el of chainEls) {
                    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null, false);
                    let tn;
                    while ((tn = walker.nextNode())) {
                        lastNode = tn;
                        if (remaining <= tn.nodeValue.length) {
                            return {
                                node: tn,
                                offset: remaining
                            };
                        }
                        remaining -= tn.nodeValue.length;
                    }
                }
                if (lastNode) return {
                    node: lastNode,
                    offset: lastNode.nodeValue.length
                };
                const lastEl = chainEls[chainEls.length - 1];
                return {
                    node: lastEl,
                    offset: lastEl.childNodes.length
                };
            }

            function captureSelectionState($bundle) {
                const sel = window.getSelection();
                if (!sel || sel.rangeCount === 0) return null;
                const range = sel.getRangeAt(0);
                if (!isNodeInsideEditable(range.startContainer) || !isNodeInsideEditable(range.endContainer))
                    return null;

                const ownerStart = getOwningBlock(range.startContainer);
                const ownerEnd = getOwningBlock(range.endContainer);
                if (!ownerStart || !ownerEnd) return null;

                const sidStart = ownerStart.dataset.splitId || null;
                const sidEnd = ownerEnd.dataset.splitId || null;
                const sameChain = (ownerStart === ownerEnd) || (sidStart && sidStart === sidEnd);
                if (!sameChain) return null;

                const chainEls = sidStart ?
                    Array.from($bundle.find(`[data-split-id="${sidStart}"]`)) : [ownerStart];

                const startOff = getOffsetWithinChain(chainEls, range.startContainer, range.startOffset);
                const endOff = range.isCollapsed ?
                    startOff :
                    getOffsetWithinChain(chainEls, range.endContainer, range.endOffset);
                if (startOff === null || endOff === null) return null;

                chainEls.forEach(el => {
                    el.dataset.reflowTrack = '1';
                });
                return {
                    startOff,
                    endOff,
                    isCollapsed: range.isCollapsed
                };
            }

            function restoreSelectionState($bundle, state) {
                if (!state) return;
                const chainEls = Array.from($bundle.find('[data-reflow-track="1"]'));
                if (chainEls.length === 0) return;

                try {
                    const pStart = resolveChainPoint(chainEls, state.startOff);
                    const pEnd = state.isCollapsed ? pStart : resolveChainPoint(chainEls, state.endOff);
                    const newRange = document.createRange();
                    newRange.setStart(pStart.node, pStart.offset);
                    newRange.setEnd(pEnd.node, pEnd.offset);

                    const sel = window.getSelection();
                    sel.removeAllRanges();
                    sel.addRange(newRange);

                    if (!state.isCollapsed) {
                        savedRange = newRange.cloneRange();
                        syncToolbarReadouts(savedRange);
                    }
                } catch (e) {}

                chainEls.forEach(el => {
                    delete el.dataset.reflowTrack;
                });
            }

            function createContinuationSheet(templateSheet) {
                const clone = templateSheet.cloneNode(true);
                const content = clone.querySelector('.a4-content');
                if (content) {
                    content.innerHTML = '';
                    if (canInlineEdit) {
                        content.setAttribute('contenteditable', 'true');
                        content.setAttribute('spellcheck', 'false');
                    }
                }
                clone.dataset.autoPage = '1';
                return clone;
            }

            function updateSheetNumbersAndLists($bundle) {
                const sheets = Array.from($bundle.find('> .a4-sheet'));
                const total = sheets.length;

                sheets.forEach((sheet, idx) => {
                    const num = idx + 1;
                    const hdrRight = sheet.querySelector('.a4-header-right');
                    if (hdrRight) hdrRight.textContent = `Page ${num} of ${total}`;
                    const ftrNo = sheet.querySelector('.footer-page-no');
                    if (ftrNo) ftrNo.textContent = `${num} | Page`;
                });

                const groupCounts = {};
                $bundle.find('ol.clauses-list, ol[data-split-list]').each(function() {
                    const gKey = this.dataset.splitList || (this.classList.contains('clauses-list') ?
                        'clauses_chain' : null);
                    if (!gKey) return;
                    this.dataset.splitList = gKey;

                    let countBefore = groupCounts[gKey] || 0;
                    const lis = Array.from(this.querySelectorAll(':scope > li'));
                    let firstRealAssigned = false;

                    lis.forEach(li => {
                        if (li.dataset.splitCont === '1') {
                            li.removeAttribute('value');
                        } else {
                            countBefore++;
                            if (!firstRealAssigned) {
                                this.setAttribute('start', String(countBefore));
                                firstRealAssigned = true;
                            }
                            li.setAttribute('value', String(countBefore));
                        }
                    });

                    if (!firstRealAssigned) {
                        this.removeAttribute('start');
                    }
                    groupCounts[gKey] = countBefore;
                });
            }

            function reflowAllPages(allowPullBack = false, activeEl = null) {
                if (isReflowing) return;
                const $bundle = $('#agreementPagesContainer .agreement-doc-bundle').first();
                if ($bundle.length === 0) return;

                isReflowing = true;
                let changed = false;
                const selState = captureSelectionState($bundle);

                try {
                    const activeSheet = activeEl && activeEl.closest ? activeEl.closest('.a4-sheet') : null;
                    let sheets = Array.from($bundle.find('> .a4-sheet'));
                    const startPullIdx = activeSheet ? Math.max(0, sheets.indexOf(activeSheet)) : 0;

                    // PRE-PASS: Re-merge previously split paragraphs/clauses so reflow recalculates cleanly
                    if ($bundle.find('[data-split-id]').length > 0) {
                        mergeAllSplitFragments($bundle);
                        changed = true;
                    }

                    // PASS 1: PUSH OVERFLOWING LINES/BLOCKS FORWARD
                    sheets = Array.from($bundle.find('> .a4-sheet'));
                    for (let i = 0; i < sheets.length; i++) {
                        const sheet = sheets[i];
                        const content = sheet.querySelector('.a4-content');
                        if (!content) continue;

                        const safeBottom = getSafeBottomPx(sheet);
                        let guard = 0;
                        while (isSheetOverflowing(sheet) && guard < 60) {
                            guard++;
                            const kids = getRenderableChildren(content);
                            if (kids.length === 0) break;

                            const lastEl = kids[kids.length - 1];
                            let nextSheet = sheets[i + 1];
                            if (!nextSheet) {
                                nextSheet = createContinuationSheet(sheet);
                                sheet.after(nextSheet);
                                sheets = Array.from($bundle.find('> .a4-sheet'));
                            }
                            const nextContent = nextSheet.querySelector('.a4-content');
                            if (!nextContent) break;

                            if (lastEl.tagName === 'OL' || lastEl.tagName === 'UL') {
                                const groupId = ensureSplitGroupId(lastEl);
                                const lastLi = lastEl.lastElementChild;
                                if (!lastLi) break;

                                const getOrPrependNextList = () => {
                                    const nextFirst = nextContent.firstElementChild;
                                    if (nextFirst && nextFirst.tagName === lastEl.tagName && ensureSplitGroupId(
                                            nextFirst) === groupId) {
                                        return nextFirst;
                                    }
                                    const newList = document.createElement(lastEl.tagName);
                                    newList.className = lastEl.className;
                                    newList.dataset.splitList = groupId;
                                    nextContent.insertBefore(newList, nextContent.firstChild);
                                    return newList;
                                };

                                if (isSplittableTextBlock(lastLi)) {
                                    const contLi = splitBlockAtY(lastLi, safeBottom);
                                    if (contLi) {
                                        const targetNextList = getOrPrependNextList();
                                        targetNextList.insertBefore(contLi, targetNextList.firstChild);
                                        changed = true;
                                        continue;
                                    }
                                }

                                if (kids.length === 1 && lastEl.children.length === 1) break;

                                const targetNextList = getOrPrependNextList();
                                targetNextList.insertBefore(lastLi, targetNextList.firstChild);
                                if (lastEl.children.length === 0) lastEl.remove();
                                changed = true;
                            } else {
                                if (isSplittableTextBlock(lastEl)) {
                                    const contEl = splitBlockAtY(lastEl, safeBottom);
                                    if (contEl) {
                                        nextContent.insertBefore(contEl, nextContent.firstChild);
                                        changed = true;
                                        continue;
                                    }
                                }

                                if (kids.length === 1) break;
                                nextContent.insertBefore(lastEl, nextContent.firstChild);
                                changed = true;

                                const remainingKids = getRenderableChildren(content);
                                if (remainingKids.length > 1 && isHeadingElement(remainingKids[remainingKids.length -
                                        1])) {
                                    nextContent.insertBefore(remainingKids[remainingKids.length - 1], nextContent
                                        .firstChild);
                                }
                            }
                        }
                    }

                    // PASS 2: PULL LINES/BLOCKS UP FROM NEXT PAGE WHEN SPACE OPENS
                    if (allowPullBack) {
                        sheets = Array.from($bundle.find('> .a4-sheet'));
                        for (let i = startPullIdx; i < sheets.length - 1; i++) {
                            const sheet = sheets[i];
                            const nextSheet = sheets[i + 1];
                            const content = sheet.querySelector('.a4-content');
                            const nextContent = nextSheet ? nextSheet.querySelector('.a4-content') : null;
                            if (!content || !nextContent) continue;

                            const safeBottom = getSafeBottomPx(sheet);
                            let guard = 0;
                            while (!isSheetOverflowing(sheet) && guard < 40) {
                                guard++;
                                const nextKids = getRenderableChildren(nextContent);
                                if (nextKids.length === 0) break;

                                const firstNext = nextKids[0];

                                if (firstNext.tagName === 'OL' || firstNext.tagName === 'UL') {
                                    const firstLi = firstNext.firstElementChild;
                                    if (!firstLi) {
                                        firstNext.remove();
                                        continue;
                                    }

                                    const groupId = ensureSplitGroupId(firstNext);
                                    const curLast = content.lastElementChild;
                                    let targetList = null;
                                    let createdTempList = false;

                                    if (curLast && curLast.tagName === firstNext.tagName && ensureSplitGroupId(
                                            curLast) === groupId) {
                                        targetList = curLast;
                                    } else {
                                        targetList = document.createElement(firstNext.tagName);
                                        targetList.className = firstNext.className;
                                        targetList.dataset.splitList = groupId;
                                        content.appendChild(targetList);
                                        createdTempList = true;
                                    }

                                    targetList.appendChild(firstLi);

                                    if (isSheetOverflowing(sheet)) {
                                        if (isSplittableTextBlock(firstLi)) {
                                            const contLi = splitBlockAtY(firstLi, safeBottom);
                                            if (contLi) {
                                                firstNext.insertBefore(contLi, firstNext.firstChild);
                                                changed = true;
                                                break;
                                            }
                                        }
                                        firstNext.insertBefore(firstLi, firstNext.firstChild);
                                        if (createdTempList) targetList.remove();
                                        break;
                                    }

                                    if (firstNext.children.length === 0) firstNext.remove();
                                    changed = true;
                                } else if (isHeadingElement(firstNext) && nextKids.length > 1) {
                                    const pairedEl = nextKids[1];
                                    content.appendChild(firstNext);

                                    if (pairedEl.tagName === 'OL' || pairedEl.tagName === 'UL') {
                                        const firstLi = pairedEl.firstElementChild;
                                        if (!firstLi) {
                                            pairedEl.remove();
                                            changed = true;
                                            continue;
                                        }
                                        const groupId = ensureSplitGroupId(pairedEl);
                                        const tempList = document.createElement(pairedEl.tagName);
                                        tempList.className = pairedEl.className;
                                        tempList.dataset.splitList = groupId;
                                        tempList.appendChild(firstLi);
                                        content.appendChild(tempList);

                                        if (isSheetOverflowing(sheet)) {
                                            if (isSplittableTextBlock(firstLi)) {
                                                const contLi = splitBlockAtY(firstLi, safeBottom);
                                                if (contLi) {
                                                    pairedEl.insertBefore(contLi, pairedEl.firstChild);
                                                    changed = true;
                                                    break;
                                                }
                                            }
                                            pairedEl.insertBefore(firstLi, pairedEl.firstChild);
                                            tempList.remove();
                                            nextContent.insertBefore(firstNext, nextContent.firstChild);
                                            break;
                                        }
                                        if (pairedEl.children.length === 0) pairedEl.remove();
                                        changed = true;
                                    } else {
                                        content.appendChild(pairedEl);
                                        if (isSheetOverflowing(sheet)) {
                                            if (isSplittableTextBlock(pairedEl)) {
                                                const contPaired = splitBlockAtY(pairedEl, safeBottom);
                                                if (contPaired) {
                                                    nextContent.insertBefore(contPaired, nextContent.firstChild);
                                                    changed = true;
                                                    break;
                                                }
                                            }
                                            nextContent.insertBefore(pairedEl, nextContent.firstChild);
                                            nextContent.insertBefore(firstNext, nextContent.firstChild);
                                            break;
                                        }
                                        changed = true;
                                    }
                                } else {
                                    content.appendChild(firstNext);
                                    if (isSheetOverflowing(sheet)) {
                                        if (isSplittableTextBlock(firstNext)) {
                                            const contEl = splitBlockAtY(firstNext, safeBottom);
                                            if (contEl) {
                                                nextContent.insertBefore(contEl, nextContent.firstChild);
                                                changed = true;
                                                break;
                                            }
                                        }
                                        nextContent.insertBefore(firstNext, nextContent.firstChild);
                                        break;
                                    }
                                    changed = true;
                                }
                            }
                        }

                        // Remove empty trailing pages
                        sheets = Array.from($bundle.find('> .a4-sheet'));
                        for (let i = sheets.length - 1; i >= 1; i--) {
                            const c = sheets[i].querySelector('.a4-content');
                            if (c && c.textContent.trim() === '' && c.querySelectorAll('table, img').length === 0) {
                                sheets[i].remove();
                                changed = true;
                            } else {
                                break;
                            }
                        }
                    }

                    if (changed) {
                        updateSheetNumbersAndLists($bundle);
                    }
                    return changed;
                } finally {
                    restoreSelectionState($bundle, selState);
                    isReflowing = false;
                }
            }

            function enforceInitialSignatureGap() {
                const run = () => {
                    const moved = reflowAllPages(false);
                    if (moved && canInlineEdit) {
                        hasManualInlineChanges = true;
                        if (savedAgreementId) {
                            isDirty = true;
                            $('#btnSaveLabel').text('Update Agreement');
                            $('#btnSaveAgreement').removeClass('d-none');
                        }
                    }
                };
                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(() => setTimeout(run, 80));
                } else {
                    setTimeout(run, 150);
                }
            }

            function schedulePageReflow(allowPullBack = true, activeEl = null) {
                clearTimeout(reflowTimer);
                reflowTimer = setTimeout(() => {
                    reflowAllPages(allowPullBack, activeEl);
                    const reflowHtml = getCleanDocumentHtml();
                    if (isEditModeContext()) {
                        saveEditSessionHtml(reflowHtml);
                    }
                    if (mode === 'draft' && !savedAgreementId && currentPayload) {
                        currentPayload.draft_custom_html = reflowHtml;
                        sessionStorage.setItem('cust_agreement_draft', JSON.stringify(currentPayload));
                    }
                }, 180);
            }


            $(document).on('input', '#agreementPagesContainer .a4-content', function() {
                markDocumentDirty();
                schedulePageReflow(true, this);
            });

            // ========================================================
            // FLOATING WORD-LIKE TOOLBAR (INSTANT READOUTS + TOUCH)
            // ========================================================
            function isNodeInsideEditable(node) {
                if (!node) return false;
                const el = node.nodeType === 3 ? node.parentElement : node;
                return Boolean(el && el.closest && el.closest(
                    '#agreementPagesContainer .a4-content[contenteditable="true"]'));
            }

            function getValidEditableRange() {
                const sel = window.getSelection();
                if (!sel || sel.rangeCount === 0 || sel.isCollapsed) return null;
                const range = sel.getRangeAt(0);
                if (!range || range.toString().trim() === '') return null;
                if (!isNodeInsideEditable(range.startContainer) || !isNodeInsideEditable(range.endContainer)) {
                    return null;
                }
                return range;
            }

            function getActiveStyleElement(range) {
                if (!range) return null;
                let node = range.startContainer;
                if (node.nodeType === 3) return node.parentElement;
                if (node.nodeType === 1) {
                    const child = node.childNodes[range.startOffset];
                    if (child) {
                        if (child.nodeType === 1) return child.querySelector('.ag-fmt') || child;
                        if (child.nodeType === 3) return child.parentElement;
                    }
                    return node;
                }
                return null;
            }

            function rgbToHex(rgb) {
                if (!rgb || rgb === 'transparent' || rgb === 'rgba(0, 0, 0, 0)') return null;
                const m = rgb.match(/\d+/g);
                if (!m || m.length < 3) return null;
                return '#' + m.slice(0, 3).map(x => Number(x).toString(16).padStart(2, '0')).join('');
            }

            function syncToolbarReadouts(range, explicitEl = null) {
                const node = explicitEl || getActiveStyleElement(range);
                if (!node) return;
                const cs = window.getComputedStyle(node);

                const sizePx = parseFloat(cs.fontSize) || 16;
                const sizePt = Math.round((sizePx * 0.75) * 2) / 2;
                $('#ftSizeVal').text(sizePt + 'pt');

                const weightNum = parseInt(cs.fontWeight, 10) || 400;
                $('#ftWeightVal').text(weightNum);
                $('#ftBoldToggle').toggleClass('is-active', weightNum >= 700);

                const txtHex = rgbToHex(cs.color);
                if (txtHex) {
                    $('#ftTextColorBar').css('background', txtHex);
                    $('#ftTextColor').val(txtHex);
                }
                const bgHex = rgbToHex(cs.backgroundColor);
                if (bgHex) {
                    $('#ftBgColorBar').css('background', bgHex);
                    $('#ftBgColor').val(bgHex);
                }
            }

            function positionAndShowToolbar(range) {
                syncToolbarReadouts(range);
                $toolbar.addClass('show');

                if (window.innerWidth < 768) {
                    return;
                }

                const rect = range.getBoundingClientRect();
                const tbW = $toolbar.outerWidth() || 340;
                const tbH = $toolbar.outerHeight() || 44;

                let left = rect.left + (rect.width / 2) - (tbW / 2);
                left = Math.max(10, Math.min(left, window.innerWidth - tbW - 10));

                let top = rect.top - tbH - 10;
                if (top < 80) {
                    top = rect.bottom + 10;
                }
                if (top + tbH > window.innerHeight - 10) {
                    top = window.innerHeight - tbH - 10;
                }

                $toolbar.css({
                    left: left + 'px',
                    top: top + 'px',
                    transform: 'none'
                });
            }

            function hideToolbar() {
                $toolbar.removeClass('show');
            }

            function handleSelectionUpdate() {
                if (!canInlineEdit || isInteractingWithToolbar) return;

                const range = getValidEditableRange();
                if (!range) {
                    hideToolbar();
                    return;
                }

                savedRange = range.cloneRange();
                positionAndShowToolbar(savedRange);
            }

            $(document).on('mouseup keyup', '#agreementPagesContainer .a4-content', function() {
                setTimeout(handleSelectionUpdate, 20);
            });

            document.addEventListener('selectionchange', function() {
                if (!canInlineEdit || isInteractingWithToolbar) return;
                clearTimeout(selectionDebounce);
                selectionDebounce = setTimeout(handleSelectionUpdate, 110);
            });

            $(document).on('touchend', '#agreementPagesContainer .a4-content', function() {
                setTimeout(handleSelectionUpdate, 160);
            });

            $(document).on('mousedown touchstart', function(e) {
                if ($(e.target).closest('#floatingFormatToolbar').length) {
                    isInteractingWithToolbar = true;
                    return;
                }
                isInteractingWithToolbar = false;
                if (!$(e.target).closest('#agreementPagesContainer .a4-content').length) {
                    hideToolbar();
                }
            });

            $toolbar.on('mousedown', 'button', function(e) {
                e.preventDefault();
            });

            $('#ftCloseBar').on('click', function() {
                isInteractingWithToolbar = false;
                hideToolbar();
            });

            // ========================================================
            // MULTI-LINE / PARTIAL / FULL-PARAGRAPH STYLE ENGINE
            // ========================================================
            function collectSelectedTextNodes(range) {
                const nodes = [];

                if (range.startContainer === range.endContainer && range.startContainer.nodeType === 3) {
                    let textNode = range.startContainer;
                    if (range.endOffset < textNode.length) {
                        textNode.splitText(range.endOffset);
                    }
                    if (range.startOffset > 0) {
                        textNode = textNode.splitText(range.startOffset);
                    }
                    if (textNode.nodeValue.length > 0) {
                        nodes.push(textNode);
                    }
                    return nodes;
                }

                const ancestor = range.commonAncestorContainer.nodeType === 3 ?
                    range.commonAncestorContainer.parentNode :
                    range.commonAncestorContainer;

                const walker = document.createTreeWalker(ancestor, NodeFilter.SHOW_TEXT, null, false);
                const intersecting = [];
                let cur;
                while ((cur = walker.nextNode())) {
                    if (range.intersectsNode(cur)) {
                        intersecting.push(cur);
                    }
                }

                const startNode = range.startContainer;
                const startOffset = range.startOffset;
                const endNode = range.endContainer;
                const endOffset = range.endOffset;

                intersecting.forEach(tNode => {
                    let target = tNode;

                    if (target === endNode) {
                        if (endOffset === 0) return;
                        if (endOffset < target.length) {
                            target.splitText(endOffset);
                        }
                    }

                    if (target === startNode) {
                        if (startOffset >= target.length) return;
                        if (startOffset > 0) {
                            target = target.splitText(startOffset);
                        }
                    }

                    if (target.nodeValue.trim().length > 0) {
                        nodes.push(target);
                    }
                });

                return nodes;
            }

            function applyStyleToSavedRange(updaterFn) {
                if (!savedRange) return;

                const sel = window.getSelection();
                try {
                    sel.removeAllRanges();
                    sel.addRange(savedRange);
                } catch (err) {
                    return;
                }

                const textNodes = collectSelectedTextNodes(savedRange);
                if (textNodes.length === 0) return;

                const touchedSpans = [];

                textNodes.forEach(tNode => {
                    const parent = tNode.parentElement;
                    if (!parent) return;

                    const computed = window.getComputedStyle(parent);
                    let spanEl;

                    if (parent.tagName === 'SPAN' && parent.childNodes.length === 1 && parent.classList
                        .contains('ag-fmt')) {
                        spanEl = parent;
                    } else {
                        spanEl = document.createElement('span');
                        spanEl.className = 'ag-fmt';
                        parent.insertBefore(spanEl, tNode);
                        spanEl.appendChild(tNode);
                    }

                    updaterFn(spanEl, computed);
                    touchedSpans.push(spanEl);
                });

                if (touchedSpans.length > 0) {
                    const firstSpan = touchedSpans[0];
                    const lastSpan = touchedSpans[touchedSpans.length - 1];
                    const newRange = document.createRange();
                    if (firstSpan.firstChild) {
                        newRange.setStart(firstSpan.firstChild, 0);
                    } else {
                        newRange.setStart(firstSpan, 0);
                    }
                    if (lastSpan.lastChild && lastSpan.lastChild.nodeType === 3) {
                        newRange.setEnd(lastSpan.lastChild, lastSpan.lastChild.nodeValue.length);
                    } else {
                        newRange.setEndAfter(lastSpan);
                    }
                    sel.removeAllRanges();
                    sel.addRange(newRange);
                    savedRange = newRange.cloneRange();
                    syncToolbarReadouts(savedRange, firstSpan);
                }

                schedulePageReflow(true, touchedSpans[0]);
                markDocumentDirty();
                setTimeout(() => {
                    isInteractingWithToolbar = false;
                }, 80);
            }

            $('#ftFontDec').on('click', function() {
                applyStyleToSavedRange((span, cs) => {
                    const currentPt = Math.round((parseFloat(cs.fontSize) * 0.75) * 2) / 2;
                    span.style.fontSize = Math.max(7, currentPt - 0.5) + 'pt';
                });
            });

            $('#ftFontInc').on('click', function() {
                applyStyleToSavedRange((span, cs) => {
                    const currentPt = Math.round((parseFloat(cs.fontSize) * 0.75) * 2) / 2;
                    span.style.fontSize = Math.min(32, currentPt + 0.5) + 'pt';
                });
            });

            function setVisualWeight(span, weight) {
                span.style.fontWeight = String(weight);
                if (weight >= 900) {
                    span.style.webkitTextStroke = '0.45px currentColor';
                } else if (weight >= 800) {
                    span.style.webkitTextStroke = '0.25px currentColor';
                } else {
                    span.style.webkitTextStroke = '0px';
                }
            }

            $('#ftWeightDec').on('click', function() {
                applyStyleToSavedRange((span, cs) => {
                    const cur = parseInt(cs.fontWeight, 10) || 400;
                    setVisualWeight(span, Math.max(300, Math.floor((cur - 1) / 100) * 100));
                });
            });

            $('#ftWeightInc').on('click', function() {
                applyStyleToSavedRange((span, cs) => {
                    const cur = parseInt(cs.fontWeight, 10) || 400;
                    setVisualWeight(span, Math.min(900, Math.ceil((cur + 1) / 100) * 100));
                });
            });

            $('#ftBoldToggle').on('click', function() {
                const makeNormal = $(this).hasClass('is-active');
                applyStyleToSavedRange((span) => {
                    setVisualWeight(span, makeNormal ? 400 : 700);
                });
            });

            $('#ftTextColor').on('input change', function() {
                const colorVal = $(this).val();
                $('#ftTextColorBar').css('background', colorVal);
                applyStyleToSavedRange((span) => {
                    span.style.color = colorVal;
                });
            });

            $('#ftBgColor').on('input change', function() {
                const bgVal = $(this).val();
                $('#ftBgColorBar').css('background', bgVal);
                applyStyleToSavedRange((span) => {
                    span.style.backgroundColor = bgVal;
                    span.style.padding = '0 1px';
                });
            });

            $('#ftBgClear').on('click', function() {
                applyStyleToSavedRange((span) => {
                    span.style.backgroundColor = 'transparent';
                    span.style.padding = '0';
                });
            });

            // ========================================================
            // FINALIZE TEMPLATE (CONVERT DYNAMIC FIELDS TO TOKENS)
            // ========================================================
            function extractTemplateHtmlWithTokens() {
                const $clone = $('#agreementPagesContainer .agreement-doc-bundle').first().clone();
                if ($clone.length === 0) return null;

                $clone.find('[contenteditable]').removeAttr('contenteditable');
                $clone.find('[spellcheck]').removeAttr('spellcheck');
                $clone.find('script').remove();

                $clone.find('[data-ag-field]').each(function() {
                    const fieldKey = this.getAttribute('data-ag-field');
                    if (!fieldKey) return;

                    const fmtSpan = this.querySelector('.ag-fmt');
                    if (fmtSpan) {
                        const styleProps = ['fontSize', 'fontWeight', 'color', 'backgroundColor',
                            'webkitTextStroke', 'padding'
                        ];
                        styleProps.forEach(prop => {
                            if (fmtSpan.style[prop]) {
                                this.style[prop] = fmtSpan.style[prop];
                            }
                        });
                    }

                    this.textContent = `[[FIELD:${fieldKey}]]`;
                });

                $clone.find('.a4-watermark img').each(function() {
                    this.setAttribute('src', '[[WATERMARK_LOGO]]');
                });

                return $clone.prop('outerHTML');
            }

            $('#btnFinalizeTemplate').on('click', function() {
                if (!currentPayload) return;

                const templateHtml = extractTemplateHtmlWithTokens();
                if (!templateHtml) {
                    return Swal.fire('Error', 'Template content not ready.', 'error');
                }

                Swal.fire({
                    title: 'Finalize Master Template?',
                    html: `
                        <p class="small text-muted mb-2">
                            Iske baad jo bhi naye agreements generate honge, wo sab isi layout, font size, weight, color aur static text me aayenge.<br>
                            <strong>Customer, Plot, Company, Payments aur Boundaries har agreement ke liye automatically dynamic rahenge.</strong>
                        </p>
                        <div class="text-start mt-3">
                            <label class="form-label small fw-bold">Apply Template For:</label>
                            <select id="swalTemplateScope" class="form-select form-select-sm">
                                <option value="global" selected>All Companies (Default for every new agreement)</option>
                                <option value="company">Only Selected Company</option>
                            </select>
                        </div>
                    `,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0d6efd',
                    confirmButtonText: '<i class="fas fa-star me-1"></i> Finalize & Save Template',
                    preConfirm: () => document.getElementById('swalTemplateScope').value
                }).then(result => {
                    if (!result.isConfirmed) return;

                    const chosenScope = result.value || 'global';
                    Swal.fire({
                        title: 'Finalizing Template...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    $.post('/api/v1/customer-agreements/finalize-template', {
                        template_html: templateHtml,
                        scope: chosenScope,
                        company_id: currentPayload.company_id || null
                    }, function(res) {
                        Swal.close();
                        if (res.status === 'success') {
                            Swal.fire('Template Finalized!', res.message, 'success');
                        } else {
                            Swal.fire('Error', res.message || 'Could not finalize template.',
                                'error');
                        }
                    }).fail(function(xhr) {
                        Swal.close();
                        Swal.fire('Error', xhr.responseJSON?.message ||
                            'Failed to finalize template.', 'error');
                    });
                });
            });

            // Apply Latest Code Format (Keep Current Inline Formatting)
            $('#btnApplyLatestFormat').on('click', function() {
                if (!systemDefaultHtml) {
                    return Swal.fire('Info', 'Latest format not available right now.', 'info');
                }
                Swal.fire({
                    title: 'Apply Latest Format?',
                    text: 'Code me kiye gaye saare naye changes apply ho jayenge aur aapki font/color formatting barkarar rahegi. Reload par bhi yahi rahega.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0dcaf0',
                    confirmButtonText: '<i class="fas fa-sync-alt me-1"></i> Apply Latest Format'
                }).then(result => {
                    if (!result.isConfirmed) return;

                    const currentHtml = getCleanDocumentHtml();
                    const mergedHtml = mergeFormattingIntoLatestFormat(currentHtml, systemDefaultHtml,
                        'data-ag-field');

                    $('#agreementPagesContainer').html(mergedHtml);
                    enableInlineEditing();
                    markDocumentDirty();
                    schedulePageReflow(true);

                    Swal.fire({
                        icon: 'success',
                        title: 'Latest Format Applied!',
                        text: 'Code updates apply ho gaye hain. Permanent save karne ke liye Update Agreement click karein.',
                        timer: 2200,
                        showConfirmButton: false
                    });
                });
            });

            // Reset Original Template
            $('#btnResetDefault').on('click', function() {
                if (!defaultTemplateHtml) return;
                Swal.fire({
                    title: 'Reset to Original Template?',
                    text: 'All manual inline text & formatting edits will be discarded. Click Update Agreement afterwards to save the reset.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Reset'
                }).then(result => {
                    if (!result.isConfirmed) return;
                    $('#agreementPagesContainer').html(defaultTemplateHtml);
                    enableInlineEditing();
                    hasManualInlineChanges = false;
                    clearEditSessionHtml();
                    if (mode === 'draft' && currentPayload && currentPayload.draft_custom_html) {
                        delete currentPayload.draft_custom_html;
                        sessionStorage.setItem('cust_agreement_draft', JSON.stringify(currentPayload));
                    }
                    isDirty = true;
                    if (savedAgreementId) {
                        $('#btnSaveLabel').text('Update Agreement');
                        $('#btnSaveAgreement').removeClass('d-none');
                        updateStatusPill('Reset • Click Update', 'bg-warning text-dark');
                    }
                    $('#btnResetDefault').addClass('d-none');
                });
            });

            // ========================================================
            // LOAD CONTEXT & DOCUMENT
            // ========================================================
            function loadContextAndDocument() {
                cleanupStaleEditSessions();
                $.get('/api/v1/customer-agreements/init-context', function(ctxRes) {
                    if (ctxRes.status === 'success') {
                        userPerms = ctxRes.data.permissions || {};
                    }

                    if (mode === 'draft') {
                        const rawDraft = sessionStorage.getItem('cust_agreement_draft');
                        if (!rawDraft) {
                            Swal.fire('No Draft Found', 'Please fill the agreement form first.', 'warning')
                                .then(() => {
                                    window.location.href = `/${portalPrefix}/customer-agreements`;
                                });
                            return;
                        }

                        currentPayload = JSON.parse(rawDraft);
                        $('#stickyAgreeNo').text(currentPayload.agreement_no || 'Draft Agreement');
                        canInlineEdit = Boolean(userPerms.can_add_direct || userPerms.can_add_request ||
                            userPerms.can_edit);

                        if (editId || currentPayload.edit_id) {
                            updateStatusPill('Editing Draft', 'bg-warning text-dark');
                            $('#btnSaveLabel').text('Update Agreement');
                        } else if (currentPayload.save_mode === 'request') {
                            updateStatusPill('Unsaved Request', 'bg-warning text-dark');
                            $('#btnSaveLabel').text('Submit Request');
                        } else {
                            updateStatusPill('Unsaved Draft', 'bg-secondary');
                            $('#btnSaveLabel').text('Save Agreement');
                        }

                        $('#btnSaveAgreement').removeClass('d-none');
                        if (userPerms.can_print) {
                            $('#btnPrintAgreement').removeClass('d-none');
                        }

                        if (editId && !currentPayload.edit_id) {
                            currentPayload.edit_id = editId;
                        }
                        const previewReqPayload = Object.assign({}, currentPayload);
                        delete previewReqPayload.draft_custom_html;

                        $.post('/api/v1/customer-agreements/preview-data', previewReqPayload, function(res) {
                            if (res.status === 'success' && res.html) {
                                defaultTemplateHtml = res.default_html || res.html;
                                systemDefaultHtml = res.system_default_html || null;

                                const sessionHtml = loadEditSessionHtml();
                                if (sessionHtml) {
                                    hasManualInlineChanges = true;
                                    isDirty = true;
                                    $('#agreementPagesContainer').html(sessionHtml);
                                } else if (currentPayload.draft_custom_html) {
                                    hasManualInlineChanges = true;
                                    isDirty = true;
                                    $('#agreementPagesContainer').html(currentPayload
                                        .draft_custom_html);
                                } else {
                                    hasManualInlineChanges = Boolean(res.has_custom_html);
                                    $('#agreementPagesContainer').html(res.html);
                                }

                                enableInlineEditing();
                                syncApplyLatestButton();
                                enforceInitialSignatureGap();

                                if (hasManualInlineChanges && canInlineEdit) {
                                    $('#btnResetDefault').removeClass('d-none');
                                }
                            } else {
                                $('#agreementPagesContainer').html(
                                    '<div class="alert alert-danger">Failed to render agreement preview.</div>'
                                );
                            }
                        }).fail(function(xhr) {
                            const msg = xhr.responseJSON?.message || 'Error generating preview.';
                            $('#agreementPagesContainer').html(
                                `<div class="alert alert-danger">${msg}</div>`);
                        });
                    } else if (savedAgreementId) {
                        $.get(`/api/v1/customer-agreements/${savedAgreementId}`, function(res) {
                            if (res.status === 'success' && res.html) {
                                currentPayload = res.record;
                                defaultTemplateHtml = res.default_html || res.html;
                                systemDefaultHtml = res.system_default_html || null;
                                hasManualInlineChanges = Boolean(res.has_custom_html);
                                canInlineEdit = Boolean(userPerms.can_edit);

                                $('#stickyAgreeNo').text(res.record.agreement_no ||
                                    `Agreement #${savedAgreementId}`);

                                const sessionHtml = canInlineEdit ? loadEditSessionHtml() : null;

                                if (sessionHtml) {
                                    hasManualInlineChanges = true;
                                    isDirty = true;
                                    $('#agreementPagesContainer').html(sessionHtml);
                                    $('#btnSaveLabel').text('Update Agreement');
                                    $('#btnSaveAgreement').removeClass('d-none');
                                    updateStatusPill('Session Draft • Unsaved', 'bg-warning text-dark');
                                } else {
                                    if (res.record.status === 'active') updateStatusPill(
                                        'Saved • Active', 'bg-success');
                                    else if (res.record.status === 'pending') updateStatusPill(
                                        'Saved • Pending', 'bg-warning text-dark');
                                    else updateStatusPill('Saved • Inactive', 'bg-danger');

                                    $('#agreementPagesContainer').html(res.html);
                                }

                                enableInlineEditing();
                                syncApplyLatestButton();
                                enforceInitialSignatureGap();

                                if (hasManualInlineChanges && canInlineEdit) {
                                    $('#btnResetDefault').removeClass('d-none');
                                }

                                if (userPerms.can_print) {
                                    $('#btnPrintAgreement').removeClass('d-none');
                                }
                            }
                        }).fail(function(xhr) {
                            const msg = xhr.responseJSON?.message || 'Unable to load saved agreement.';
                            $('#agreementPagesContainer').html(
                                `<div class="alert alert-danger">${msg}</div>`);
                        });
                    }
                });
            }

            // ========================================================
            // SAVE / UPDATE AGREEMENT (WITH CUSTOM INLINE HTML)
            // ========================================================
            function saveOrUpdateAgreement(onSavedCallback = null) {
                if (!currentPayload) return;

                const targetEditId = editId || currentPayload.edit_id || savedAgreementId;
                const isUpdate = Boolean(targetEditId);

                const payloadToSend = Object.assign({}, currentPayload, {
                    custom_html: hasManualInlineChanges ? getCleanDocumentHtml() : ''
                });
                delete payloadToSend.draft_custom_html;

                const ajaxOpts = {
                    url: isUpdate ? `/api/v1/customer-agreements/${targetEditId}` : '/api/v1/customer-agreements',
                    type: isUpdate ? 'PUT' : 'POST',
                    data: payloadToSend
                };

                Swal.fire({
                    title: isUpdate ? 'Updating Agreement...' : 'Saving Agreement...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax(ajaxOpts)
                    .done(function(res) {
                        Swal.close();
                        if (res.status === 'success') {
                            savedAgreementId = res.data?.id || targetEditId;
                            isDirty = false;
                            sessionStorage.removeItem('cust_agreement_draft');
                            clearEditSessionHtml();
                            syncApplyLatestButton();
                            hideToolbar();

                            const statusNow = res.data?.status || currentPayload.status || 'active';
                            if (statusNow === 'active') updateStatusPill('Saved • Active', 'bg-success');
                            else if (statusNow === 'pending') updateStatusPill('Saved • Pending',
                                'bg-warning text-dark');
                            else updateStatusPill('Saved • Inactive', 'bg-danger');

                            $('#btnSaveAgreement').addClass('d-none');

                            if (hasManualInlineChanges && canInlineEdit) {
                                $('#btnResetDefault').removeClass('d-none');
                            }

                            const cleanUrl = `/${portalPrefix}/customer-agreements/view?id=${savedAgreementId}`;
                            window.history.replaceState({}, '', cleanUrl);

                            if (typeof onSavedCallback === 'function') {
                                onSavedCallback(savedAgreementId);
                            } else {
                                Swal.fire('Success!', res.message || 'Agreement updated successfully.', 'success');
                            }
                        } else {
                            Swal.fire('Error', res.message || 'Failed to save agreement.', 'error');
                        }
                    })
                    .fail(function(xhr) {
                        Swal.close();
                        let errMsg = xhr.responseJSON?.message || 'Failed to save agreement.';
                        if (xhr.responseJSON?.errors) {
                            errMsg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Validation Error',
                            html: errMsg
                        });
                    });
            }

            $('#btnSaveAgreement').on('click', function() {
                saveOrUpdateAgreement();
            });

            $('#btnPrintAgreement').on('click', function() {
                const triggerPrint = function(idToPrint) {
                    const token = encodeURIComponent(getAuthToken());
                    window.open(`/${portalPrefix}/customer-agreements/print/${idToPrint}?token=${token}`,
                        '_blank');
                };

                if (savedAgreementId && !isDirty && $('#btnSaveAgreement').hasClass('d-none')) {
                    triggerPrint(savedAgreementId);
                } else {
                    Swal.fire({
                        title: savedAgreementId ? 'Update & Print PDF?' : 'Save & Print PDF?',
                        text: 'Aapke latest changes pehle save/update honge, uske baad printable A4 PDF open hoga.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: savedAgreementId ? 'Update & Print' : 'Save & Print'
                    }).then(result => {
                        if (result.isConfirmed) {
                            saveOrUpdateAgreement(function(newId) {
                                triggerPrint(newId);
                            });
                        }
                    });
                }
            });

            $(document).ready(loadContextAndDocument);
        })();
    </script>
@endpush
