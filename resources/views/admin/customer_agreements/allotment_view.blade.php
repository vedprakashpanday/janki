@extends('layout.app')

@section('title', 'Allotment Letter Preview')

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

        /* Exact A4 Sheet Styling (Identical to allotment_print.blade.php) */
        .allotment-doc-bundle {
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
            font-size: 11pt;
            line-height: 1.42;
            padding: 9mm 14mm 11mm 14mm;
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

        /* Keep PrintHeader component strictly desktop-A4 layout even on mobile screens */
        .allotment-header-slot {
            position: relative;
            z-index: 2;
            font-family: 'Inter', Arial, sans-serif;
        }

        .a4-sheet .header-wrap {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: flex-start !important;
            padding-bottom: 6px !important;
            margin-bottom: 8px !important;
            border-bottom: 2px solid #000 !important;
        }

        .a4-sheet .header-logo {
            width: 20% !important;
            flex: 0 0 20% !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
        }

        .a4-sheet .logo-image {
            display: block !important;
            width: 100% !important;
            max-height: 60px !important;
            object-fit: contain !important;
        }

        .a4-sheet .iso {
            display: block !important;
            font-size: 8px !important;
        }

        .a4-sheet .header-text {
            width: 80% !important;
            flex: 0 0 80% !important;
        }

        .a4-sheet .company-title {
            font-size: 20px !important;
            margin-bottom: 3px !important;
        }

        .a4-sheet .small-text {
            font-size: 10px !important;
            line-height: 1.3 !important;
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
            opacity: 0.11;
            object-fit: contain;
        }

        .a4-top-pageno {
            position: relative;
            z-index: 2;
            text-align: right;
            font-size: 9.5pt;
            font-weight: 700;
            margin-bottom: 1.5mm;
            color: #000000;
        }

        .a4-header {
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10.5pt;
            font-weight: 700;
            color: #000000;
            padding-bottom: 3mm;
            margin-bottom: 2.5mm;
        }

        .a4-content {
            position: relative;
            z-index: 2;
            color: #000000;
        }

        .a4-footer {
            position: absolute;
            bottom: 7mm;
            left: 14mm;
            right: 14mm;
            text-align: right;
            font-size: 10pt;
            font-weight: 700;
            color: #000000;
            z-index: 2;
        }

        /* Page 1 Specific */
        .al-page-1-content {
            font-size: 10.6pt;
            line-height: 1.38;
        }

        .al-ref-date-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10.5pt;
            margin-bottom: 3mm;
            color: #000000;
        }

        .al-main-title {
            text-align: center;
            font-size: 15pt;
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
            margin-bottom: 3.5mm;
            color: #000000;
        }

        .al-para-center {
            text-align: center;
            margin: 0 0 3.2mm 0;
            color: #000000;
        }

        .al-para-left {
            text-align: left;
            margin: 0 0 3.2mm 0;
            color: #000000;
        }

        .al-first-indent {
            text-indent: 14mm;
        }

        .al-party-center {
            text-align: center;
            font-weight: 700;
            font-size: 10.8pt;
            margin: 2.5mm 0 3mm 0;
            color: #000000;
        }

        .al-in-favour-title {
            text-align: center;
            font-weight: 900;
            font-size: 14pt;
            text-decoration: underline;
            text-underline-offset: 3px;
            -webkit-text-stroke: 0.3px #000000;
            margin: 2mm 0 2.5mm 0;
            color: #000000;
        }

        .al-vendee-left {
            text-align: left;
            text-indent: 14mm;
            font-weight: 700;
            margin: 0 0 2mm 0;
            color: #000000;
        }

        .al-vendee-party-left {
            text-align: left;
            text-indent: 14mm;
            font-weight: 700;
            margin: 0 0 3.5mm 0;
            color: #000000;
        }

        .al-para {
            text-align: justify;
            margin: 0 0 3.5mm 0;
            color: #000000;
        }

        .al-indent {
            text-indent: 10mm;
        }

        .al-full-bold {
            font-weight: 700;
            color: #000000;
        }

        /* Page 2 */
        .al-page-2-content {
            font-size: 10.2pt;
            line-height: 1.32;
        }

        .al-section-heading {
            font-weight: 700;
            font-size: 11pt;
            margin-top: 3mm;
            margin-bottom: 1.5mm;
            text-decoration: underline;
            color: #000000;
        }

        .al-sub-heading {
            font-weight: 700;
            font-size: 10.2pt;
            margin-top: 1.8mm;
            margin-bottom: 0.3mm;
            color: #000000;
        }

        .al-spec-line {
            padding-left: 5mm;
            margin-bottom: 0.3mm;
        }

        .al-compact-list {
            margin: 0 0 2.2mm 0;
            padding-left: 7mm;
        }

        .al-compact-list li {
            margin-bottom: 0.5mm;
        }

        /* Page 3 */
        .al-page-3-content {
            font-size: 10.4pt;
            line-height: 1.34;
        }

        .al-clauses-list {
            margin: 0 0 2.5mm 0;
            padding-left: 6.5mm;
            text-align: justify;
        }

        .al-clauses-list li {
            margin-bottom: 1.8mm;
        }

        /* Page 4 */
        .al-page-4-content {
            font-size: 10.8pt;
            line-height: 1.38;
        }

        .al-sig-row-four {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding: 0 2mm;
            margin-top: 22mm;
            margin-bottom: 14mm;
            font-weight: 700;
            font-size: 11.2pt;
            color: #000000;
        }

        .al-sig-row-four .al-sig-cell {
            text-align: center;
        }

        .al-customer-note-box {
            margin-top: 8mm;
        }

        .al-note-text {
            margin-bottom: 10mm;
            text-align: justify;
            font-size: 10.8pt;
            color: #000000;
        }

        .al-customer-sig-line {
            text-align: right;
            font-weight: 700;
            font-size: 11pt;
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
                    <div class="fw-bold text-dark small mb-0" id="stickyRefNo">Loading Allotment Letter...</div>
                    <span class="badge bg-info text-dark me-1" style="font-size: 10px;">Allotment Letter</span>
                    <span class="badge bg-secondary" id="stickyStatusBadge" style="font-size: 10px;">Preview</span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-outline-warning btn-sm text-dark fw-semibold d-none"
                    id="btnResetDefault" title="Discard manual inline edits and restore default template">
                    <i class="fas fa-undo me-1"></i> Reset Original
                </button>

                <button type="button" class="btn btn-primary btn-sm px-3 fw-semibold d-none" id="btnFinalizeTemplate"
                    title="Save this layout & formatting as the master template for all future allotment letters">
                    <i class="fas fa-star me-1"></i> Finalize Template
                </button>

                <button type="button" class="btn btn-success btn-sm px-3 fw-semibold d-none" id="btnSaveAllotment">
                    <i class="fas fa-save me-1"></i> <span id="btnSaveLabel">Save Allotment</span>
                </button>

                <button type="button" class="btn btn-dark btn-sm px-3 fw-semibold d-none" id="btnPrintAllotment">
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

        <!-- 4-PAGE A4 PREVIEW STAGE -->
        <div class="agreement-preview-stage">
            <div id="allotmentPagesContainer">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="fw-semibold text-dark">Generating 4-Page Allotment Letter Preview...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- FLOATING WORD-LIKE SELECTION TOOLBAR -->
    <div class="floating-format-toolbar" id="floatingFormatToolbar" role="toolbar" aria-label="Text Formatting">
        <div class="ft-group">
            <button type="button" class="ft-btn" id="ftFontDec" title="Decrease Font Size">A-</button>
            <span class="ft-val-badge" id="ftSizeVal">11pt</span>
            <button type="button" class="ft-btn" id="ftFontInc" title="Increase Font Size">A+</button>
        </div>

        <div class="ft-group">
            <button type="button" class="ft-btn" id="ftWeightDec" title="Lighter Font Weight">W-</button>
            <button type="button" class="ft-btn" id="ftBoldToggle" title="Toggle Bold"><strong>B</strong></button>
            <span class="ft-val-badge" id="ftWeightVal">400</span>
            <button type="button" class="ft-btn" id="ftWeightInc" title="Heavier Font Weight">W+</button>
        </div>

        <div class="ft-group">
            <label class="ft-color-wrap" title="Font Color">
                <span class="d-flex flex-column align-items-center lh-1">
                    <span style="font-size: 12px; font-weight: 700;">A</span>
                    <span class="ft-color-bar" id="ftTextColorBar" style="background: #000000;"></span>
                </span>
                <input type="color" id="ftTextColor" value="#000000">
            </label>
        </div>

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
            let savedAllotmentId = urlParams.get('id') ? Number(urlParams.get('id')) : null;
            const mode = urlParams.get('mode') || (savedAllotmentId ? 'saved' : 'draft');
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
                window.location.href = `/${portalPrefix}/customer-agreements?tab=allotments`;
            });

            function updateStatusPill(statusText, cls) {
                $('#stickyStatusBadge')
                    .removeClass('bg-secondary bg-success bg-warning bg-danger text-dark')
                    .addClass(cls)
                    .text(statusText);
            }

            // ========================================================
            // INLINE EDITING & DIRTY TRACKING
            // ========================================================
            function enableInlineEditing() {
                if (!canInlineEdit) return;
                $('#allotmentPagesContainer .a4-content').attr({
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

                if (savedAllotmentId) {
                    $('#btnSaveLabel').text('Update Allotment');
                    $('#btnSaveAllotment').removeClass('d-none');
                    updateStatusPill('Modified • Unsaved', 'bg-warning text-dark');
                } else if (editId || (currentPayload && currentPayload.edit_id)) {
                    $('#btnSaveLabel').text('Update Allotment');
                    $('#btnSaveAllotment').removeClass('d-none');
                }

                if (defaultTemplateHtml) {
                    $('#btnResetDefault').removeClass('d-none');
                }
            }

            function getCleanDocumentHtml() {
                const $clone = $('#allotmentPagesContainer .allotment-doc-bundle').first().clone();
                if ($clone.length === 0) return null;

                $clone.find('[contenteditable]').removeAttr('contenteditable');
                $clone.find('[spellcheck]').removeAttr('spellcheck');
                $clone.find('script').remove();
                return $clone.prop('outerHTML');
            }

            $(document).on('input', '#allotmentPagesContainer .a4-content', function() {
                markDocumentDirty();
            });

            // ========================================================
            // FLOATING WORD-LIKE TOOLBAR (MOUSE + TOUCH SELECTION)
            // ========================================================
            function isNodeInsideEditable(node) {
                if (!node) return false;
                const el = node.nodeType === 3 ? node.parentElement : node;
                return Boolean(el && el.closest && el.closest(
                    '#allotmentPagesContainer .a4-content[contenteditable="true"]'));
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

                const sizePx = parseFloat(cs.fontSize) || 15;
                const sizePt = Math.round((sizePx * 0.75) * 2) / 2;
                $('#ftSizeVal').text(sizePt + 'pt');

                const weightNum = parseInt(cs.fontWeight, 10) || 400;
                $('#ftWeightVal').text(weightNum);
                $('#ftBoldToggle').toggleClass('is-active', weightNum >= 700);
            }

            function positionAndShowToolbar(range) {
                syncToolbarReadouts(range);
                $toolbar.addClass('show');

                if (window.innerWidth < 768) return;

                const rect = range.getBoundingClientRect();
                const tbW = $toolbar.outerWidth() || 340;
                const tbH = $toolbar.outerHeight() || 44;

                let left = rect.left + (rect.width / 2) - (tbW / 2);
                left = Math.max(10, Math.min(left, window.innerWidth - tbW - 10));

                let top = rect.top - tbH - 10;
                if (top < 80) top = rect.bottom + 10;
                if (top + tbH > window.innerHeight - 10) top = window.innerHeight - tbH - 10;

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

            $(document).on('mouseup keyup', '#allotmentPagesContainer .a4-content', function() {
                setTimeout(handleSelectionUpdate, 20);
            });

            document.addEventListener('selectionchange', function() {
                if (!canInlineEdit || isInteractingWithToolbar) return;
                clearTimeout(selectionDebounce);
                selectionDebounce = setTimeout(handleSelectionUpdate, 110);
            });

            $(document).on('touchend', '#allotmentPagesContainer .a4-content', function() {
                setTimeout(handleSelectionUpdate, 160);
            });

            $(document).on('mousedown touchstart', function(e) {
                if ($(e.target).closest('#floatingFormatToolbar').length) {
                    isInteractingWithToolbar = true;
                    return;
                }
                isInteractingWithToolbar = false;
                if (!$(e.target).closest('#allotmentPagesContainer .a4-content').length) {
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

            function collectSelectedTextNodes(range) {
                const nodes = [];

                if (range.startContainer === range.endContainer && range.startContainer.nodeType === 3) {
                    let textNode = range.startContainer;
                    if (range.endOffset < textNode.length) textNode.splitText(range.endOffset);
                    if (range.startOffset > 0) textNode = textNode.splitText(range.startOffset);
                    if (textNode.nodeValue.length > 0) nodes.push(textNode);
                    return nodes;
                }

                const ancestor = range.commonAncestorContainer.nodeType === 3 ?
                    range.commonAncestorContainer.parentNode :
                    range.commonAncestorContainer;

                const walker = document.createTreeWalker(ancestor, NodeFilter.SHOW_TEXT, null, false);
                const intersecting = [];
                let cur;
                while ((cur = walker.nextNode())) {
                    if (range.intersectsNode(cur)) intersecting.push(cur);
                }

                const startNode = range.startContainer;
                const startOffset = range.startOffset;
                const endNode = range.endContainer;
                const endOffset = range.endOffset;

                intersecting.forEach(tNode => {
                    let target = tNode;
                    if (target === endNode) {
                        if (endOffset === 0) return;
                        if (endOffset < target.length) target.splitText(endOffset);
                    }
                    if (target === startNode) {
                        if (startOffset >= target.length) return;
                        if (startOffset > 0) target = target.splitText(startOffset);
                    }
                    if (target.nodeValue.trim().length > 0) nodes.push(target);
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

            $('#ftFontDec').on('click', function() {
                applyStyleToSavedRange((span, cs) => {
                    const currentPt = Math.round((parseFloat(cs.fontSize) * 0.75) * 2) / 2;
                    span.style.fontSize = Math.max(7, currentPt - 1) + 'pt';
                });
            });

            $('#ftFontInc').on('click', function() {
                applyStyleToSavedRange((span, cs) => {
                    const currentPt = Math.round((parseFloat(cs.fontSize) * 0.75) * 2) / 2;
                    span.style.fontSize = Math.min(32, currentPt + 1) + 'pt';
                });
            });

            function setVisualWeight(span, weight) {
                span.style.fontWeight = String(weight);
                if (weight >= 900) span.style.webkitTextStroke = '0.45px currentColor';
                else if (weight >= 800) span.style.webkitTextStroke = '0.25px currentColor';
                else span.style.webkitTextStroke = '0px';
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
                applyStyleToSavedRange((span) => setVisualWeight(span, makeNormal ? 400 : 700));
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
            // FINALIZE MASTER TEMPLATE (ALLOTMENT)
            // ========================================================
            function extractAllotmentTemplateHtmlWithTokens() {
                const $clone = $('#allotmentPagesContainer .allotment-doc-bundle').first().clone();
                if ($clone.length === 0) return null;

                $clone.find('[contenteditable]').removeAttr('contenteditable');
                $clone.find('[spellcheck]').removeAttr('spellcheck');
                $clone.find('script').remove();

                // Replace header component with dynamic token
                $clone.find('[data-al-header="1"]').each(function() {
                    this.textContent = '[[PRINT_HEADER]]';
                });

                // Replace dynamic fields with [[FIELD:key]] tokens preserving inline formatting
                $clone.find('[data-al-field]').each(function() {
                    const fieldKey = this.getAttribute('data-al-field');
                    if (!fieldKey) return;

                    const fmtSpan = this.querySelector('.ag-fmt');
                    if (fmtSpan) {
                        const styleProps = ['fontSize', 'fontWeight', 'color', 'backgroundColor',
                            'webkitTextStroke', 'padding'
                        ];
                        styleProps.forEach(prop => {
                            if (fmtSpan.style[prop]) this.style[prop] = fmtSpan.style[prop];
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

                const templateHtml = extractAllotmentTemplateHtmlWithTokens();
                if (!templateHtml) return Swal.fire('Error', 'Template content not ready.', 'error');

                Swal.fire({
                    title: 'Finalize Allotment Master Template?',
                    html: `
                <p class="small text-muted mb-2">
                    Iske baad jo bhi naye Allotment Letters generate honge, wo sab isi layout, font size, weight, color aur static text me aayenge.<br>
                    <strong>Header, Customer, Plot Dimensions, Charges, Type/Category aur Payment figures har allotment ke liye automatically dynamic rahenge.</strong>
                </p>
                <div class="text-start mt-3">
                    <label class="form-label small fw-bold">Apply Template For:</label>
                    <select id="swalAlTemplateScope" class="form-select form-select-sm">
                        <option value="global" selected>All Companies (Default for every new allotment)</option>
                        <option value="company">Only Selected Company</option>
                    </select>
                </div>
            `,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0d6efd',
                    confirmButtonText: '<i class="fas fa-star me-1"></i> Finalize & Save Template',
                    preConfirm: () => document.getElementById('swalAlTemplateScope').value
                }).then(result => {
                    if (!result.isConfirmed) return;

                    Swal.fire({
                        title: 'Finalizing Template...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    $.post('/api/v1/customer-allotments/finalize-template', {
                        template_html: templateHtml,
                        scope: result.value || 'global',
                        company_id: currentPayload.company_id || null
                    }, function(res) {
                        Swal.close();
                        if (res.status === 'success') Swal.fire('Template Finalized!', res
                            .message, 'success');
                        else Swal.fire('Error', res.message || 'Could not finalize template.',
                            'error');
                    }).fail(xhr => {
                        Swal.close();
                        Swal.fire('Error', xhr.responseJSON?.message ||
                            'Failed to finalize template.', 'error');
                    });
                });
            });

            $('#btnResetDefault').on('click', function() {
                if (!defaultTemplateHtml) return;
                Swal.fire({
                    title: 'Reset to Original Template?',
                    text: 'All manual inline edits will be discarded. Click Update Allotment afterwards to save.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Reset'
                }).then(result => {
                    if (!result.isConfirmed) return;
                    $('#allotmentPagesContainer').html(defaultTemplateHtml);
                    enableInlineEditing();
                    hasManualInlineChanges = false;
                    isDirty = true;
                    if (savedAllotmentId) {
                        $('#btnSaveLabel').text('Update Allotment');
                        $('#btnSaveAllotment').removeClass('d-none');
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
                        const rawDraft = sessionStorage.getItem('cust_allotment_draft');
                        if (!rawDraft) {
                            Swal.fire('No Draft Found', 'Please fill the form first.', 'warning').then(() => {
                                window.location.href =
                                    `/${portalPrefix}/customer-agreements?tab=allotments`;
                            });
                            return;
                        }

                        currentPayload = JSON.parse(rawDraft);
                        $('#stickyRefNo').text(currentPayload.ref_no || 'Draft Allotment Letter');
                        canInlineEdit = Boolean(userPerms.can_add_direct || userPerms.can_add_request ||
                            userPerms.can_edit);

                        if (editId || currentPayload.edit_id) {
                            updateStatusPill('Editing Draft', 'bg-warning text-dark');
                            $('#btnSaveLabel').text('Update Allotment');
                        } else if (currentPayload.save_mode === 'request') {
                            updateStatusPill('Unsaved Request', 'bg-warning text-dark');
                            $('#btnSaveLabel').text('Submit Request');
                        } else {
                            updateStatusPill('Unsaved Draft', 'bg-secondary');
                            $('#btnSaveLabel').text('Save Allotment');
                        }

                        $('#btnSaveAllotment').removeClass('d-none');
                        if (userPerms.can_print) $('#btnPrintAllotment').removeClass('d-none');

                        $.post('/api/v1/customer-allotments/preview-data', currentPayload, function(res) {
                            if (res.status === 'success' && res.html) {
                                defaultTemplateHtml = res.html;
                                $('#allotmentPagesContainer').html(res.html);
                                enableInlineEditing();
                            } else {
                                $('#allotmentPagesContainer').html(
                                    '<div class="alert alert-danger">Failed to render allotment preview.</div>'
                                );
                            }
                        }).fail(xhr => {
                            $('#allotmentPagesContainer').html(
                                `<div class="alert alert-danger">${xhr.responseJSON?.message || 'Error generating preview.'}</div>`
                            );
                        });
                    } else if (savedAllotmentId) {
                        $.get(`/api/v1/customer-allotments/${savedAllotmentId}`, function(res) {
                            if (res.status === 'success' && res.html) {
                                currentPayload = res.record;
                                defaultTemplateHtml = res.default_html || res.html;
                                hasManualInlineChanges = Boolean(res.has_custom_html);
                                canInlineEdit = Boolean(userPerms.can_edit);

                                $('#stickyRefNo').text(res.record.ref_no ||
                                    `Allotment #${savedAllotmentId}`);

                                if (res.record.status === 'active') updateStatusPill('Saved • Active',
                                    'bg-success');
                                else if (res.record.status === 'pending') updateStatusPill(
                                    'Saved • Pending', 'bg-warning text-dark');
                                else updateStatusPill('Saved • Inactive', 'bg-danger');

                                $('#allotmentPagesContainer').html(res.html);
                                enableInlineEditing();

                                if (hasManualInlineChanges && canInlineEdit) $('#btnResetDefault')
                                    .removeClass('d-none');
                                if (userPerms.can_print) $('#btnPrintAllotment').removeClass('d-none');
                            }
                        }).fail(xhr => {
                            $('#allotmentPagesContainer').html(
                                `<div class="alert alert-danger">${xhr.responseJSON?.message || 'Unable to load allotment letter.'}</div>`
                            );
                        });
                    }
                });
            }

            // ========================================================
            // SAVE / UPDATE & PRINT
            // ========================================================
            function saveOrUpdateAllotment(onSavedCallback = null) {
                if (!currentPayload) return;

                const targetEditId = editId || currentPayload.edit_id || savedAllotmentId;
                const isUpdate = Boolean(targetEditId);

                const payloadToSend = Object.assign({}, currentPayload, {
                    custom_html: hasManualInlineChanges ? getCleanDocumentHtml() : ''
                });

                Swal.fire({
                    title: isUpdate ? 'Updating Allotment Letter...' : 'Saving Allotment Letter...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: isUpdate ? `/api/v1/customer-allotments/${targetEditId}` :
                            '/api/v1/customer-allotments',
                        type: isUpdate ? 'PUT' : 'POST',
                        data: payloadToSend
                    })
                    .done(function(res) {
                        Swal.close();
                        if (res.status === 'success') {
                            savedAllotmentId = res.data?.id || targetEditId;
                            isDirty = false;
                            sessionStorage.removeItem('cust_allotment_draft');
                            hideToolbar();

                            const statusNow = res.data?.status || currentPayload.status || 'active';
                            if (statusNow === 'active') updateStatusPill('Saved • Active', 'bg-success');
                            else if (statusNow === 'pending') updateStatusPill('Saved • Pending',
                                'bg-warning text-dark');
                            else updateStatusPill('Saved • Inactive', 'bg-danger');

                            $('#btnSaveAllotment').addClass('d-none');
                            if (hasManualInlineChanges && canInlineEdit) $('#btnResetDefault').removeClass(
                                'd-none');

                            window.history.replaceState({}, '',
                                `/${portalPrefix}/customer-allotments/view?id=${savedAllotmentId}`);

                            if (typeof onSavedCallback === 'function') onSavedCallback(savedAllotmentId);
                            else Swal.fire('Success!', res.message || 'Allotment Letter saved successfully.',
                                'success');
                        } else {
                            Swal.fire('Error', res.message || 'Failed to save.', 'error');
                        }
                    })
                    .fail(function(xhr) {
                        Swal.close();
                        let errMsg = xhr.responseJSON?.message || 'Failed to save allotment letter.';
                        if (xhr.responseJSON?.errors) errMsg = Object.values(xhr.responseJSON.errors).flat().join(
                            '<br>');
                        Swal.fire({
                            icon: 'error',
                            title: 'Validation Error',
                            html: errMsg
                        });
                    });
            }

            $('#btnSaveAllotment').on('click', () => saveOrUpdateAllotment());

            $('#btnPrintAllotment').on('click', function() {
                const triggerPrint = function(idToPrint) {
                    const token = encodeURIComponent(getAuthToken());
                    window.open(`/${portalPrefix}/customer-allotments/print/${idToPrint}?token=${token}`,
                        '_blank');
                };

                if (savedAllotmentId && !isDirty && $('#btnSaveAllotment').hasClass('d-none')) {
                    triggerPrint(savedAllotmentId);
                } else {
                    Swal.fire({
                        title: savedAllotmentId ? 'Update & Print PDF?' : 'Save & Print PDF?',
                        text: 'Aapke latest changes pehle save/update honge, uske baad printable A4 PDF open hoga.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: savedAllotmentId ? 'Update & Print' : 'Save & Print'
                    }).then(result => {
                        if (result.isConfirmed) {
                            saveOrUpdateAllotment(newId => triggerPrint(newId));
                        }
                    });
                }
            });

            $(document).ready(loadContextAndDocument);
        })();
    </script>
@endpush
