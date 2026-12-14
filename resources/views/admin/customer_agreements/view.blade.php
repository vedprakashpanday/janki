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
            padding: 5mm 14mm 12mm 14mm;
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
            margin: 0 0 2mm 0;
            /* 14mm - 9mm = left/right 5mm padding */
        }

        .a4-content {
            position: relative;
            z-index: 2;
            color: #000000;
        }

        .a4-footer {
            position: absolute;
            bottom: 8mm;
            left: 14mm;
            right: 14mm;
            text-align: right;
            font-size: 10.5pt;
            font-weight: 700;
            color: #000000;
            z-index: 2;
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
            text-align: left;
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
                hain.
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

        <!-- Clear & Close -->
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
            }

            function getCleanDocumentHtml() {
                const $clone = $('#agreementPagesContainer .agreement-doc-bundle').first().clone();
                if ($clone.length === 0) return null;

                $clone.find('[contenteditable]').removeAttr('contenteditable');
                $clone.find('[spellcheck]').removeAttr('spellcheck');
                return $clone.prop('outerHTML');
            }

            // Listen to direct keyboard/paste typing inside any editable page
            $(document).on('input', '#agreementPagesContainer .a4-content', function() {
                markDocumentDirty();
            });

            // ========================================================
            // FLOATING WORD-LIKE TOOLBAR (MOUSE + TOUCH SELECTION)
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

            function syncToolbarReadouts(range) {
                const node = range.startContainer.nodeType === 3 ? range.startContainer.parentElement : range
                    .startContainer;
                if (!node) return;
                const cs = window.getComputedStyle(node);

                const sizePx = parseFloat(cs.fontSize) || 16;
                const sizePt = Math.round((sizePx * 0.75) * 2) / 2;
                $('#ftSizeVal').text(sizePt + 'pt');

                const weightNum = parseInt(cs.fontWeight, 10) || 400;
                $('#ftWeightVal').text(weightNum);
                $('#ftBoldToggle').toggleClass('is-active', weightNum >= 700);
            }

            function positionAndShowToolbar(range) {
                syncToolbarReadouts(range);
                $toolbar.addClass('show');

                // Mobile / touch small screens -> pinned cleanly at bottom via CSS media query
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

            // Desktop mouse + keyboard selection
            $(document).on('mouseup keyup', '#agreementPagesContainer .a4-content', function() {
                setTimeout(handleSelectionUpdate, 20);
            });

            // Touch devices (mobile/tablet/notebook long-press & handle drag)
            document.addEventListener('selectionchange', function() {
                if (!canInlineEdit || isInteractingWithToolbar) return;
                clearTimeout(selectionDebounce);
                selectionDebounce = setTimeout(handleSelectionUpdate, 110);
            });

            $(document).on('touchend', '#agreementPagesContainer .a4-content', function() {
                setTimeout(handleSelectionUpdate, 160);
            });

            // Hide toolbar when clicking outside editable area & toolbar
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

            // Prevent toolbar buttons from stealing text focus/selection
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

                // Collect all text nodes intersecting the range first (avoid mutating during TreeWalker)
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

                    // Reuse existing formatting span if it wraps only this text node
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

                // Re-select formatted region so user can press A+ / A- / W+ / W- continuously
                if (touchedSpans.length > 0) {
                    const newRange = document.createRange();
                    newRange.setStartBefore(touchedSpans[0]);
                    newRange.setEndAfter(touchedSpans[touchedSpans.length - 1]);
                    sel.removeAllRanges();
                    sel.addRange(newRange);
                    savedRange = newRange.cloneRange();
                    syncToolbarReadouts(savedRange);
                }

                markDocumentDirty();
                setTimeout(() => {
                    isInteractingWithToolbar = false;
                }, 80);
            }

            // Font Size Decrease / Increase (1pt step, clamped 7pt - 32pt)
            $('#ftFontDec').on('click', function() {
                applyStyleToSavedRange((span, cs) => {
                    const currentPt = Math.round((parseFloat(cs.fontSize) * 0.75) * 2) / 2;
                    const nextPt = Math.max(7, currentPt - 1);
                    span.style.fontSize = nextPt + 'pt';
                });
            });

            $('#ftFontInc').on('click', function() {
                applyStyleToSavedRange((span, cs) => {
                    const currentPt = Math.round((parseFloat(cs.fontSize) * 0.75) * 2) / 2;
                    const nextPt = Math.min(32, currentPt + 1);
                    span.style.fontSize = nextPt + 'pt';
                });
            });

            // Helper for Cambria/Caladea visual weight beyond 700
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

            // Font Weight Decrease / Increase (300..900)
            $('#ftWeightDec').on('click', function() {
                applyStyleToSavedRange((span, cs) => {
                    const cur = parseInt(cs.fontWeight, 10) || 400;
                    const next = Math.max(300, Math.floor((cur - 1) / 100) * 100);
                    setVisualWeight(span, next);
                });
            });

            $('#ftWeightInc').on('click', function() {
                applyStyleToSavedRange((span, cs) => {
                    const cur = parseInt(cs.fontWeight, 10) || 400;
                    const next = Math.min(900, Math.ceil((cur + 1) / 100) * 100);
                    setVisualWeight(span, next);
                });
            });

            // Quick Bold Toggle (400 <-> 700)
            $('#ftBoldToggle').on('click', function() {
                const makeNormal = $(this).hasClass('is-active');
                applyStyleToSavedRange((span) => {
                    setVisualWeight(span, makeNormal ? 400 : 700);
                });
            });

            // Text Color
            $('#ftTextColor').on('input change', function() {
                const colorVal = $(this).val();
                $('#ftTextColorBar').css('background', colorVal);
                applyStyleToSavedRange((span) => {
                    span.style.color = colorVal;
                });
            });

            // Background Color (Highlight)
            $('#ftBgColor').on('input change', function() {
                const bgVal = $(this).val();
                $('#ftBgColorBar').css('background', bgVal);
                applyStyleToSavedRange((span) => {
                    span.style.backgroundColor = bgVal;
                    span.style.padding = '0 1px';
                });
            });

            // Clear Background Highlight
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

                // Har dynamic field ke text ko [[FIELD:key]] token me badlein aur uspar lagi inline formatting preserve karein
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

                // Har page ke watermark logo ko dynamic token bana dein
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
                    preConfirm: () => {
                        return document.getElementById('swalTemplateScope').value;
                    }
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

                        $.post('/api/v1/customer-agreements/preview-data', currentPayload, function(res) {
                            if (res.status === 'success' && res.html) {
                                defaultTemplateHtml = res.html;
                                $('#agreementPagesContainer').html(res.html);
                                enableInlineEditing();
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
                                hasManualInlineChanges = Boolean(res.has_custom_html);
                                canInlineEdit = Boolean(userPerms.can_edit);

                                $('#stickyAgreeNo').text(res.record.agreement_no ||
                                    `Agreement #${savedAgreementId}`);

                                if (res.record.status === 'active') updateStatusPill('Saved • Active',
                                    'bg-success');
                                else if (res.record.status === 'pending') updateStatusPill(
                                    'Saved • Pending', 'bg-warning text-dark');
                                else updateStatusPill('Saved • Inactive', 'bg-danger');

                                $('#agreementPagesContainer').html(res.html);
                                enableInlineEditing();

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
