@extends('layout.app')

@section('content')
    <style>
        .min-w-0 {
            min-width: 0 !important;
        }

        .lr-view-wrap {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            box-sizing: border-box;
            color: #0f172a;
            padding: 4px 6px;
        }

        .lr-view-wrap *,
        .lr-view-wrap *::before,
        .lr-view-wrap *::after {
            box-sizing: border-box;
        }

        /* Sticky Compact Header Bar */
        .lr-top-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 8px 10px;
            margin-bottom: 8px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
            position: sticky;
            top: 4px;
            z-index: 1020;
            overflow: hidden;
        }

        .lr-top-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: nowrap;
        }

        .lr-title-text {
            font-size: 0.94rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.25;
            margin: 0;
            word-break: break-word;
        }

        .lr-subtitle-text {
            font-size: 11px;
            color: #64748b;
            line-height: 1.3;
            margin-top: 3px;
            word-break: break-word;
        }

        /* Crisp Icon-Only Action Buttons */
        .lr-icon-btn {
            width: 32px;
            height: 32px;
            padding: 0 !important;
            border-radius: 8px !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }

        .lr-icon-btn:hover {
            transform: translateY(-1px);
        }

        /* Clickable DV Link */
        .lr-dv-link {
            text-decoration: none;
            cursor: pointer;
            border-bottom: 1px dashed currentColor;
            padding-bottom: 1px;
            transition: opacity 0.15s ease;
        }

        .lr-dv-link:hover {
            opacity: 0.78;
        }

        /* Company Accordion Sheet */
        .lr-company-sheet {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            box-shadow: 0 1px 6px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            margin-bottom: 8px;
        }

        .lr-company-banner {
            background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
            border-bottom: 1px solid #cbd5e1;
            padding: 8px 10px;
            cursor: pointer;
            user-select: none;
            transition: background 0.15s ease;
        }

        .lr-company-banner:hover {
            background: linear-gradient(135deg, #f1f5f9 0%, #e0edff 100%);
        }

        .lr-company-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: nowrap;
        }

        .lr-company-name {
            font-size: 0.88rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.25;
            word-break: break-word;
        }

        .lr-company-logo {
            width: 34px;
            height: 34px;
            object-fit: contain;
            border-radius: 7px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            padding: 2px;
            flex-shrink: 0;
        }

        .lr-summary-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            margin-top: 6px;
        }

        .lr-summary-chip {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 2px 7px;
            border-radius: 16px;
            font-size: 11px;
            font-weight: 700;
            background: #ffffff;
            border: 1px solid #dbeafe;
            white-space: nowrap;
        }

        .lr-company-body {
            padding: 8px;
        }

        /* Sub-Group / Section Accordion */
        .lr-sub-block {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 6px;
            background: #ffffff;
        }

        .lr-sub-block:last-child {
            margin-bottom: 0;
        }

        .lr-sub-header {
            background: #f8fafc;
            padding: 7px 9px;
            cursor: pointer;
            user-select: none;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: nowrap;
            justify-content: space-between;
            align-items: center;
            gap: 6px;
        }

        .lr-sub-header:hover {
            background: #f1f5f9;
        }

        .lr-sub-body {
            padding: 6px;
        }

        /* Desktop / Tablet High-Density Clean Table */
        .lr-table {
            font-size: 12px;
            margin-bottom: 0;
            width: 100%;
        }

        .lr-table thead th {
            background: #f1f5f9;
            color: #0f2a52;
            font-weight: 700;
            font-size: 10.8px;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            vertical-align: middle;
            border-color: #cbd5e1;
            padding: 5px 6px;
            white-space: nowrap;
        }

        .lr-table tbody td {
            vertical-align: middle;
            border-color: #e2e8f0;
            padding: 5px 6px;
        }

        .lr-table tbody tr:hover {
            background-color: #f8fafc;
        }

        .lr-table tfoot th {
            background: #f8fafc;
            border-top: 2px solid #0f2a52;
            font-weight: 800;
            color: #0f172a;
            padding: 5px 6px;
            font-size: 11.5px;
        }

        /* Profile Accordion (Landowner / Agent / Commission / TDS / Customer) */
        .lr-profile-card {
            border: 1.5px solid #0f2a52;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 7px;
            background: #ffffff;
        }

        .lr-profile-head {
            background: #0f2a52;
            color: #ffffff;
            padding: 6px 9px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 6px;
            flex-wrap: nowrap;
        }

        .lr-profile-body {
            padding: 7px 9px;
            background: #fdfefe;
        }

        .lr-land-field {
            font-size: 11.5px;
            border-bottom: 1px dotted #cbd5e1;
            padding: 2.5px 0;
        }

        .lr-land-lbl {
            font-weight: 700;
            color: #475569;
            margin-right: 4px;
        }

        .lr-land-val {
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            word-break: break-word;
        }

        .lr-rakwa-chip {
            display: inline-flex;
            align-items: center;
            gap: 2px;
            border: 1px solid #94a3b8;
            border-radius: 4px;
            padding: 1px 5px;
            margin-right: 3px;
            background: #f8fafc;
            font-size: 10.5px;
            font-weight: 800;
            color: #0f172a;
        }

        .lr-rakwa-chip small {
            font-size: 9px;
            color: #64748b;
            font-weight: 700;
        }

        /* 2-Side Bottom Summary Box (Left: Commission | Right: TDS) */
        .lr-dual-summary-card {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            overflow: hidden;
            height: 100%;
        }

        .lr-dual-summary-head {
            background: #0f2a52;
            color: #ffffff;
            padding: 5px 10px;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .lr-dual-summary-body {
            padding: 7px 10px;
            font-size: 11.5px;
        }

        .lr-dual-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            padding: 3px 0;
            border-bottom: 1px dashed #e2e8f0;
        }

        .lr-dual-row:last-child {
            border-bottom: none;
        }

        /* Mobile Collapsible Row Cards */
        .lr-row-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 5px;
            overflow: hidden;
        }

        .lr-row-card:last-child {
            margin-bottom: 0;
        }

        .lr-row-card-head {
            padding: 7px 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 6px;
            flex-wrap: nowrap;
            cursor: pointer;
            background: #f8fafc;
        }

        .lr-row-card-body {
            padding: 6px 8px;
            border-top: 1px solid #e2e8f0;
            background: #ffffff;
            display: none;
            font-size: 11.5px;
        }

        .lr-row-kv {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 6px;
            padding: 2.5px 0;
            border-bottom: 1px dashed #f1f5f9;
        }

        .lr-row-kv:last-child {
            border-bottom: none;
        }

        .lr-row-excluded {
            opacity: 0.6;
            background-color: #fef2f2 !important;
        }

        .lr-row-excluded .lr-amt-val {
            text-decoration: line-through;
        }

        .lr-toggle-badge {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            background: #e2e8f0;
            color: #0f2a52;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            flex-shrink: 0;
        }

        .lr-footer-bar {
            background: #0f172a;
            color: #ffffff;
            border-radius: 7px;
            padding: 6px 8px;
            font-size: 11px;
            font-weight: 700;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 6px;
            margin-top: 6px;
        }

        /* Mobile Tight Edge-to-Edge Optimization */
        @media (max-width: 767.98px) {

            main,
            .main-content,
            .content-wrapper,
            .page-content,
            .app-content {
                padding-left: 5px !important;
                padding-right: 5px !important;
                padding-top: 5px !important;
            }

            .lr-view-wrap {
                padding: 0 !important;
            }

            .lr-top-bar {
                padding: 6px 7px;
                margin-bottom: 6px;
                border-radius: 8px;
            }

            .lr-title-text {
                font-size: 0.84rem;
            }

            .lr-subtitle-text {
                font-size: 10.5px;
            }

            .lr-icon-btn {
                width: 29px;
                height: 29px;
                font-size: 12px;
                border-radius: 7px !important;
            }

            .lr-company-sheet {
                margin-bottom: 6px;
                border-radius: 8px;
            }

            .lr-company-banner {
                padding: 7px 7px;
            }

            .lr-company-logo {
                width: 28px;
                height: 28px;
            }

            .lr-company-name {
                font-size: 0.82rem;
            }

            .lr-summary-chip {
                font-size: 10px;
                padding: 1.5px 6px;
            }

            .lr-company-body {
                padding: 5px;
            }

            .lr-sub-block {
                margin-bottom: 5px;
                border-radius: 7px;
            }

            .lr-sub-header {
                padding: 6px 7px;
            }

            .lr-sub-body {
                padding: 4px;
            }

            .lr-toggle-badge {
                width: 22px;
                height: 22px;
                font-size: 10px;
            }
        }
    </style>

    <div class="lr-view-wrap">
        <!-- STICKY COMPACT TOP BAR (ZERO CLIPPING, ALL ICONS VISIBLE) -->
        <div class="lr-top-bar">
            <div class="lr-top-row">
                <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">
                    <a href="javascript:void(0)" id="btnBackToGenerate" class="btn btn-light border text-dark lr-icon-btn"
                        title="Back to Generate Filters">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <h6 class="lr-title-text text-truncate min-w-0" id="lrReportTitle">Loading Register...</h6>
                </div>

                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <button type="button" id="btnToggleAllSections" class="btn btn-outline-secondary lr-icon-btn"
                        data-expanded="0" onclick="toggleAllAccordions()" title="Expand All">
                        <i class="fas fa-expand-alt"></i>
                    </button>
                    <button type="button" class="btn btn-outline-primary lr-icon-btn" onclick="loadLedgerReport()"
                        title="Refresh Data">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                    <button type="button" id="btnPrintRegister" class="btn btn-dark lr-icon-btn shadow-sm d-none"
                        onclick="openPrintRegister()" title="Print Register">
                        <i class="fas fa-print"></i>
                    </button>
                </div>
            </div>
            <div class="lr-subtitle-text" id="lrReportSubtitle"></div>
        </div>

        <!-- MAIN REPORT CONTAINER -->
        <div id="lrReportContainer">
            <div class="text-center py-5 bg-white rounded-3 border shadow-sm">
                <div class="spinner-border text-primary mb-2" role="status"></div>
                <div class="text-muted small fw-semibold">Generating ledger &amp; register data...</div>
            </div>
        </div>
    </div>

    <!-- DEBIT VOUCHER / RECEIPT VIEW POPUP MODAL (Click on any DV No.) -->
    <div class="modal fade" id="lrDvViewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg" style="overflow: hidden;">
                <div class="modal-header bg-dark text-white py-2 px-3">
                    <h6 class="modal-title fw-bold mb-0 text-truncate" id="lrDvViewTitle">
                        <i class="fas fa-file-invoice me-2 text-warning"></i>Debit Voucher
                    </h6>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-0 bg-light position-relative" style="height: 75vh; min-height: 420px;">
                    <div id="lrDvViewLoader"
                        class="position-absolute top-50 start-50 translate-middle text-center text-muted">
                        <div class="spinner-border text-primary mb-2" role="status"></div>
                        <div class="small fw-semibold">Loading voucher preview...</div>
                    </div>
                    <iframe id="lrDvViewFrame" src="about:blank"
                        style="width: 100%; height: 100%; border: 0; background: #ffffff; position: relative; z-index: 1;"
                        onload="jQuery('#lrDvViewLoader').hide()"></iframe>
                </div>
                <div class="modal-footer bg-light border-top py-2 px-3 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" id="btnDvViewPrint" class="btn btn-dark btn-sm fw-semibold d-none"
                            onclick="openDvPrintFromPopup()">
                            <i class="fas fa-print me-1"></i>Print
                        </button>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" id="btnDvViewEdit" class="btn btn-primary btn-sm fw-semibold px-3 d-none"
                            onclick="openDvEditFromPopup()">
                            <i class="fas fa-edit me-1"></i>Edit Voucher
                        </button>
                        <button type="button" class="btn btn-secondary btn-sm fw-semibold px-3"
                            data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- EXACT DEBIT VOUCHER EDIT MODAL PARTIAL -->
    @include('admin.ledger_register.partials.exact_dv_edit_modal')
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        var currentPortal = window.location.pathname.split('/')[1] || 'admin';
        var token = localStorage.getItem('admin_token') ||
            localStorage.getItem('emp_token') ||
            localStorage.getItem('token') ||
            sessionStorage.getItem('token') ||
            '';
        var authHeaders = token ? {
            'Authorization': 'Bearer ' + token
        } : {};

        window.lrCanEditDv = false;
        window.lrCanPrint = false;
        window.lrActiveViewId = null;
        window.lrActiveViewSource = 'debit_voucher';

        jQuery('#btnBackToGenerate').attr('href', '/' + currentPortal + '/ledger-register/generate');

        function escHtml(val) {
            return jQuery('<div>').text(val === null || val === undefined ? '' : String(val)).html();
        }

        function escAttr(val) {
            return String(val === null || val === undefined ? '' : val)
                .replace(/\\/g, '\\\\')
                .replace(/'/g, "\\'")
                .replace(/"/g, '&quot;');
        }

        function fmtMoney(val) {
            var num = Number(val || 0);
            return '₹' + num.toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function fmtCellMoney(val) {
            var num = Number(val || 0);
            return num > 0 ? fmtMoney(num) : '<span class="text-muted">-</span>';
        }

        function statusBadge(st) {
            var s = (st || 'pending').toLowerCase();
            if (s === 'approved' || s === 'active') {
                return '<span class="badge bg-success-subtle text-success border border-success" style="font-size:10px;">' +
                    s.toUpperCase() + '</span>';
            }
            if (s === 'rejected') {
                return '<span class="badge bg-danger-subtle text-danger border border-danger" style="font-size:10px;">REJECTED</span>';
            }
            if (s === 'cancelled') {
                return '<span class="badge bg-secondary-subtle text-secondary border border-secondary" style="font-size:10px;">CANCELLED</span>';
            }
            return '<span class="badge bg-warning-subtle text-warning border border-warning" style="font-size:10px;">' +
                s.toUpperCase() + '</span>';
        }

        // Clickable DV No. Link -> Opens View Popup Modal (+ Edit Button inside)
        function dvNoLink(dvId, dvNo, colorCls) {
            var lbl = (dvNo === null || dvNo === undefined || String(dvNo).trim() === '') ? '-' : String(dvNo).trim();
            if (!dvId || lbl === '-') {
                return '<span class="text-muted">' + escHtml(lbl) + '</span>';
            }
            return '<a href="javascript:void(0)" class="fw-bold lr-dv-link ' + (colorCls || 'text-primary') +
                ' text-nowrap" onclick="event.stopPropagation(); openDvViewPopup(' + Number(dvId) + ', \'' +
                escAttr(lbl) + '\')" title="Click to View Debit Voucher">' + escHtml(lbl) + '</a>';
        }

        // Clickable Receipt No. Link (Customer Ledger)
        function receiptNoLink(rvId, rvNo) {
            var lbl = (rvNo === null || rvNo === undefined || String(rvNo).trim() === '') ? '-' : String(rvNo).trim();
            if (!rvId || lbl === '-') {
                return '<span class="text-muted">' + escHtml(lbl) + '</span>';
            }
            return '<a href="javascript:void(0)" class="fw-bold lr-dv-link text-success text-nowrap" ' +
                'onclick="event.stopPropagation(); openReceiptViewPopup(' + Number(rvId) + ', \'' +
                escAttr(lbl) + '\')" title="Click to View Receipt">' + escHtml(lbl) + '</a>';
        }

        window.openDvViewPopup = function(dvId, dvNo) {
            if (!dvId) return;
            window.lrActiveViewId = Number(dvId);
            window.lrActiveViewSource = 'debit_voucher';

            jQuery('#lrDvViewTitle').html('<i class="fas fa-file-invoice me-2 text-warning"></i>Debit Voucher #' +
                escHtml(dvNo || dvId));
            jQuery('#lrDvViewLoader').show();

            var viewUrl = '/' + currentPortal + '/debit_vouchers/print/' + dvId + '?mode=view' +
                (token ? '&token=' + encodeURIComponent(token) : '');
            jQuery('#lrDvViewFrame').attr('src', viewUrl);

            // Strict Permission Gates: Print & Edit
            jQuery('#btnDvViewPrint').toggleClass('d-none', !window.lrCanPrint);
            jQuery('#btnDvViewEdit').toggleClass('d-none', !window.lrCanEditDv);

            jQuery('#lrDvViewModal').modal('show');
        };

        window.openReceiptViewPopup = function(rvId, rvNo) {
            if (!rvId) return;
            window.lrActiveViewId = Number(rvId);
            window.lrActiveViewSource = 'receipt';

            jQuery('#lrDvViewTitle').html('<i class="fas fa-receipt me-2 text-success"></i>' + escHtml(rvNo || (
                'Receipt #' + rvId)));
            jQuery('#lrDvViewLoader').show();

            var viewUrl = '/' + currentPortal + '/payments/print/' + rvId +
                (token ? '?token=' + encodeURIComponent(token) : '');
            jQuery('#lrDvViewFrame').attr('src', viewUrl);

            jQuery('#btnDvViewPrint').toggleClass('d-none', !window.lrCanPrint);
            jQuery('#btnDvViewEdit').addClass('d-none');

            jQuery('#lrDvViewModal').modal('show');
        };

        window.openDvPrintFromPopup = function() {
            if (!window.lrCanPrint || !window.lrActiveViewId) return;
            var url = '';
            if (window.lrActiveViewSource === 'receipt') {
                url = '/' + currentPortal + '/payments/print/' + window.lrActiveViewId +
                    (token ? '?token=' + encodeURIComponent(token) : '');
            } else {
                url = '/' + currentPortal + '/debit_vouchers/print/' + window.lrActiveViewId + '?mode=print' +
                    (token ? '&token=' + encodeURIComponent(token) : '');
            }
            window.open(url, '_blank');
        };

        window.openDvEditFromPopup = function() {
            if (!window.lrCanEditDv || !window.lrActiveViewId || window.lrActiveViewSource !== 'debit_voucher') return;
            var targetId = window.lrActiveViewId;
            jQuery('#lrDvViewModal').modal('hide');
            setTimeout(function() {
                if (typeof window.editVoucher === 'function') {
                    window.editVoucher(targetId);
                } else {
                    Swal.fire('Error', 'Edit modal load nahi hua. Page refresh karke try karein.', 'error');
                }
            }, 220);
        };

        jQuery('#lrDvViewModal').on('hidden.bs.modal', function() {
            jQuery('#lrDvViewFrame').attr('src', 'about:blank');
        });

        // ============================================================
        // UNIFIED EXPAND / COLLAPSE ENGINE
        // ============================================================
        window.toggleAccordionEl = function(headerEl, bodySelector) {
            var body = jQuery(headerEl).next(bodySelector);
            var icon = jQuery(headerEl).find('.lr-acc-icon').first();
            if (body.is(':visible')) {
                body.slideUp(150);
                icon.removeClass('fa-minus').addClass('fa-plus');
            } else {
                body.slideDown(150);
                icon.removeClass('fa-plus').addClass('fa-minus');
            }
        };

        window.toggleAllAccordions = function() {
            var btn = jQuery('#btnToggleAllSections');
            var isExpanded = btn.attr('data-expanded') === '1';

            if (isExpanded) {
                jQuery('.lr-company-body, .lr-sub-body, .lr-profile-body, .lr-row-card-body').slideUp(150);
                jQuery('.lr-acc-icon').removeClass('fa-minus').addClass('fa-plus');
                btn.attr('data-expanded', '0').attr('title', 'Expand All')
                    .html('<i class="fas fa-expand-alt"></i>');
            } else {
                jQuery('.lr-company-body, .lr-sub-body, .lr-profile-body, .lr-row-card-body').slideDown(150);
                jQuery('.lr-acc-icon').removeClass('fa-plus').addClass('fa-minus');
                btn.attr('data-expanded', '1').attr('title', 'Collapse All')
                    .html('<i class="fas fa-compress-alt"></i>');
            }
        };

        function companySheetWrapper(comp, meta, chipsHtml, bodyHtml, isOpen) {
            var logoHtml = comp.company_logo ?
                '<img src="' + comp.company_logo + '" alt="Logo" class="lr-company-logo">' :
                '<div class="lr-company-logo d-flex align-items-center justify-content-center text-primary"><i class="fas fa-building"></i></div>';

            var iconClass = isOpen ? 'fa-minus' : 'fa-plus';
            var bodyStyle = isOpen ? '' : 'style="display:none;"';

            return '<div class="lr-company-sheet">' +
                '<div class="lr-company-banner" onclick="toggleAccordionEl(this, \'.lr-company-body\')">' +
                '<div class="lr-company-top">' +
                '<div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">' +
                logoHtml +
                '<div class="lr-company-name min-w-0">' + escHtml(comp.company_name) + '</div>' +
                '</div>' +
                '<span class="lr-toggle-badge" title="Expand / Collapse"><i class="fas ' + iconClass +
                ' lr-acc-icon"></i></span>' +
                '</div>' +
                '<div class="lr-summary-chips">' + chipsHtml + '</div>' +
                '</div>' +
                '<div class="lr-company-body" ' + bodyStyle + '>' + bodyHtml + '</div>' +
                '</div>';
        }

        // ============================================================
        // 1. ALL EXPENSE REGISTER RENDERER (No Act Column)
        // ============================================================
        function renderAllExpense(blocks, meta) {
            return blocks.map(function(blk, idx) {
                var isOpen = (blocks.length === 1 || idx === 0);
                var desktopRows = (blk.rows || []).map(function(r) {
                    return '<tr class="' + (r.is_excluded ? 'lr-row-excluded' : '') + '">' +
                        '<td class="text-center fw-semibold">' + r.sl_no + '</td>' +
                        '<td class="text-nowrap">' + dvNoLink(r.id, r.dv_no) + '</td>' +
                        '<td class="text-nowrap">' + escHtml(r.voucher_date) + '</td>' +
                        '<td class="fw-semibold">' + escHtml(r.receiver_name) + '</td>' +
                        '<td>' + escHtml(r.head_of_account) + '</td>' +
                        '<td>' + escHtml(r.ledger_name) + '</td>' +
                        '<td class="text-end fw-semibold text-success lr-amt-val text-nowrap">' +
                        fmtCellMoney(r.cash_amount) + '</td>' +
                        '<td class="text-end fw-semibold text-primary lr-amt-val text-nowrap">' +
                        fmtCellMoney(r.bank_amount) + '</td>' +
                        '<td class="small">' + escHtml(r.approver_name) + '</td>' +
                        '<td class="text-center">' + statusBadge(r.status) + '</td>' +
                        '</tr>';
                }).join('');

                var mobileCards = (blk.rows || []).map(function(r) {
                    var amtColor = r.cash_amount > 0 ? 'text-success' : 'text-primary';
                    return '<div class="lr-row-card ' + (r.is_excluded ? 'lr-row-excluded' : '') + '">' +
                        '<div class="lr-row-card-head" onclick="toggleAccordionEl(this, \'.lr-row-card-body\')">' +
                        '<div class="min-w-0 flex-grow-1">' +
                        '<div class="d-flex align-items-center gap-1 flex-wrap">' +
                        '<span class="badge bg-dark" style="font-size:9.5px;">#' + r.sl_no + '</span>' +
                        '<span style="font-size:11.5px;">DV ' + dvNoLink(r.id, r.dv_no) + '</span>' +
                        '<small class="text-muted text-nowrap" style="font-size:10px;">' + escHtml(r
                            .voucher_date) + '</small>' +
                        '</div>' +
                        '<div class="fw-semibold text-dark text-truncate mt-1" style="font-size:12px;">' +
                        escHtml(r.receiver_name) + '</div>' +
                        '</div>' +
                        '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                        '<span class="fw-bold lr-amt-val ' + amtColor + '" style="font-size:12px;">' +
                        fmtMoney(r.amount) + '</span>' +
                        '<span class="lr-toggle-badge"><i class="fas fa-plus lr-acc-icon"></i></span>' +
                        '</div>' +
                        '</div>' +
                        '<div class="lr-row-card-body">' +
                        '<div class="lr-row-kv"><span class="text-muted">Head of A/c</span><span class="fw-semibold text-end">' +
                        escHtml(r.head_of_account) + '</span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">Ledger</span><span class="fw-semibold text-end">' +
                        escHtml(r.ledger_name) + '</span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">Cash / Bank</span><span class="text-end"><strong class="text-success">' +
                        fmtCellMoney(r.cash_amount) + '</strong> / <strong class="text-primary">' +
                        fmtCellMoney(r.bank_amount) + '</strong></span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">Auth Sign</span><span class="fw-semibold text-end">' +
                        escHtml(r.approver_name) + '</span></div>' +
                        '<div class="d-flex justify-content-between align-items-center pt-1 mt-1 border-top">' +
                        '<span class="text-muted small">Tap DV No. to View</span>' + statusBadge(r.status) +
                        '</div>' +
                        '</div>' +
                        '</div>';
                }).join('');

                var chipsHtml = '<span class="lr-summary-chip text-dark">' + (blk.totals.count || 0) +
                    ' DV</span>' +
                    '<span class="lr-summary-chip text-success">Cash: ' + fmtMoney(blk.totals.cash) + '</span>' +
                    '<span class="lr-summary-chip text-primary">Bank: ' + fmtMoney(blk.totals.bank) + '</span>' +
                    '<span class="lr-summary-chip bg-dark text-warning border-dark">Total: ' + fmtMoney(blk.totals
                        .total) + '</span>';

                var bodyHtml = '<div class="table-responsive d-none d-md-block">' +
                    '<table class="table table-bordered table-hover lr-table">' +
                    '<thead><tr>' +
                    '<th rowspan="2" class="text-center">Sl</th>' +
                    '<th rowspan="2">DV No</th>' +
                    '<th rowspan="2">Date</th>' +
                    '<th rowspan="2">Receiver Name</th>' +
                    '<th rowspan="2">Head of Account</th>' +
                    '<th rowspan="2">Ledger</th>' +
                    '<th colspan="2" class="text-center">Expense</th>' +
                    '<th rowspan="2">Auth Sign</th>' +
                    '<th rowspan="2" class="text-center">Status</th>' +
                    '</tr><tr>' +
                    '<th class="text-end">Cash</th>' +
                    '<th class="text-end">Bank</th>' +
                    '</tr></thead>' +
                    '<tbody>' + desktopRows + '</tbody>' +
                    '<tfoot><tr>' +
                    '<th colspan="6" class="text-end">Company Total (Active):</th>' +
                    '<th class="text-end text-success text-nowrap">' + fmtMoney(blk.totals.cash) + '</th>' +
                    '<th class="text-end text-primary text-nowrap">' + fmtMoney(blk.totals.bank) + '</th>' +
                    '<th colspan="2" class="text-end text-dark text-nowrap">Grand: ' + fmtMoney(blk.totals.total) +
                    '</th>' +
                    '</tr></tfoot>' +
                    '</table></div>' +
                    '<div class="d-md-none">' + mobileCards +
                    '<div class="lr-footer-bar">' +
                    '<span class="text-success">Cash: ' + fmtMoney(blk.totals.cash) + '</span>' +
                    '<span class="text-info">Bank: ' + fmtMoney(blk.totals.bank) + '</span>' +
                    '<span class="text-warning">Total: ' + fmtMoney(blk.totals.total) + '</span>' +
                    '</div></div>';

                return companySheetWrapper(blk.company, meta, chipsHtml, bodyHtml, isOpen);
            }).join('');
        }

        // ============================================================
        // 2. STANDARD TABLE + MOBILE COLLAPSIBLE CARDS (No Act Column)
        // ============================================================
        function renderStandardTable(rows, totals, opts) {
            opts = opts || {};
            var showHoa = Boolean(opts.showHoa);
            var showLedger = Boolean(opts.showLedger);
            var showReceiver = opts.showReceiver !== false;
            var showCutCols = Boolean(opts.showCutCols);
            var actualLbl = opts.actualLbl || 'Actual';

            var desktopRows = (rows || []).map(function(r) {
                return '<tr class="' + (r.is_excluded ? 'lr-row-excluded' : '') + '">' +
                    '<td class="text-center fw-semibold">' + r.sl_no + '</td>' +
                    '<td class="text-nowrap">' + dvNoLink(r.id, r.dv_no) + '</td>' +
                    '<td class="text-nowrap">' + escHtml(r.voucher_date) + '</td>' +
                    (showHoa ? '<td>' + escHtml(r.head_of_account) + '</td>' : '') +
                    (showLedger ? '<td>' + escHtml(r.ledger_name) + '</td>' : '') +
                    (showReceiver ? '<td class="fw-semibold">' + escHtml(r.receiver_name) + '</td>' : '') +
                    (showCutCols ? '<td class="text-end text-nowrap">' + fmtMoney(r.actual_amount) +
                        '</td><td class="text-end text-danger text-nowrap">' + fmtMoney(r.cut_amount) + '</td>' :
                        '') +
                    '<td class="text-end fw-semibold text-success lr-amt-val text-nowrap">' + fmtCellMoney(r
                        .cash_amount) + '</td>' +
                    '<td class="text-end fw-semibold text-primary lr-amt-val text-nowrap">' + fmtCellMoney(r
                        .bank_amount) + '</td>' +
                    '<td class="text-center">' + statusBadge(r.status) + '</td>' +
                    '<td class="small">' + escHtml(r.approver_name) + '</td>' +
                    '</tr>';
            }).join('');

            var leftColspan = 3 + (showHoa ? 1 : 0) + (showLedger ? 1 : 0) + (showReceiver ? 1 : 0) + (showCutCols ? 2 :
                0);

            var mobileCards = (rows || []).map(function(r) {
                var amtColor = r.cash_amount > 0 ? 'text-success' : 'text-primary';
                var primaryTitle = showReceiver ? r.receiver_name : (showLedger ? r.ledger_name : r
                    .head_of_account);
                return '<div class="lr-row-card ' + (r.is_excluded ? 'lr-row-excluded' : '') + '">' +
                    '<div class="lr-row-card-head" onclick="toggleAccordionEl(this, \'.lr-row-card-body\')">' +
                    '<div class="min-w-0 flex-grow-1">' +
                    '<div class="d-flex align-items-center gap-1 flex-wrap">' +
                    '<span class="badge bg-dark" style="font-size:9.5px;">#' + r.sl_no + '</span>' +
                    '<span style="font-size:11.5px;">DV ' + dvNoLink(r.id, r.dv_no) + '</span>' +
                    '<small class="text-muted text-nowrap" style="font-size:10px;">' + escHtml(r.voucher_date) +
                    '</small>' +
                    '</div>' +
                    '<div class="fw-semibold text-dark text-truncate mt-1" style="font-size:12px;">' + escHtml(
                        primaryTitle) + '</div>' +
                    '</div>' +
                    '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                    '<span class="fw-bold lr-amt-val ' + amtColor + '" style="font-size:12px;">' + fmtMoney(r
                        .amount) + '</span>' +
                    '<span class="lr-toggle-badge"><i class="fas fa-plus lr-acc-icon"></i></span>' +
                    '</div>' +
                    '</div>' +
                    '<div class="lr-row-card-body">' +
                    (showHoa ?
                        '<div class="lr-row-kv"><span class="text-muted">Head of A/c</span><span class="fw-semibold text-end">' +
                        escHtml(r.head_of_account) + '</span></div>' : '') +
                    (showLedger ?
                        '<div class="lr-row-kv"><span class="text-muted">Ledger</span><span class="fw-semibold text-end">' +
                        escHtml(r.ledger_name) + '</span></div>' : '') +
                    (showCutCols ? '<div class="lr-row-kv"><span class="text-muted">' + actualLbl +
                        ' / Cut</span><span class="text-end"><strong>' + fmtMoney(r.actual_amount) +
                        '</strong> / <strong class="text-danger">' + fmtMoney(r.cut_amount) +
                        '</strong></span></div>' : '') +
                    '<div class="lr-row-kv"><span class="text-muted">Cash / Bank</span><span class="text-end"><strong class="text-success">' +
                    fmtCellMoney(r.cash_amount) + '</strong> / <strong class="text-primary">' + fmtCellMoney(r
                        .bank_amount) + '</strong></span></div>' +
                    '<div class="lr-row-kv"><span class="text-muted">Approved By</span><span class="fw-semibold text-end">' +
                    escHtml(r.approver_name) + '</span></div>' +
                    '<div class="d-flex justify-content-between align-items-center pt-1 mt-1 border-top">' +
                    '<span class="text-muted small">Tap DV No. to View</span>' + statusBadge(r.status) +
                    '</div>' +
                    '</div>' +
                    '</div>';
            }).join('');

            return '<div class="table-responsive d-none d-md-block">' +
                '<table class="table table-bordered table-hover lr-table">' +
                '<thead><tr>' +
                '<th rowspan="2" class="text-center">Sl</th>' +
                '<th rowspan="2">DV No</th>' +
                '<th rowspan="2">Date</th>' +
                (showHoa ? '<th rowspan="2">Head of Account</th>' : '') +
                (showLedger ? '<th rowspan="2">Ledger</th>' : '') +
                (showReceiver ? '<th rowspan="2">Paid To</th>' : '') +
                (showCutCols ? '<th rowspan="2" class="text-end">' + actualLbl +
                    '</th><th rowspan="2" class="text-end text-danger">Cut</th>' : '') +
                '<th colspan="2" class="text-center">Amount Paid</th>' +
                '<th rowspan="2" class="text-center">Status</th>' +
                '<th rowspan="2">Approver</th>' +
                '</tr><tr>' +
                '<th class="text-end">Cash</th>' +
                '<th class="text-end">Bank</th>' +
                '</tr></thead>' +
                '<tbody>' + desktopRows + '</tbody>' +
                '<tfoot><tr>' +
                '<th colspan="' + leftColspan + '" class="text-end">Total (Active):</th>' +
                '<th class="text-end text-success text-nowrap">' + fmtMoney(totals.cash) + '</th>' +
                '<th class="text-end text-primary text-nowrap">' + fmtMoney(totals.bank) + '</th>' +
                '<th colspan="2" class="text-end text-dark text-nowrap">Grand: ' + fmtMoney(totals.total) + '</th>' +
                '</tr></tfoot>' +
                '</table></div>' +
                '<div class="d-md-none">' + mobileCards +
                '<div class="lr-footer-bar bg-light text-dark border">' +
                '<span class="text-success">Cash: ' + fmtMoney(totals.cash) + '</span>' +
                '<span class="text-primary">Bank: ' + fmtMoney(totals.bank) + '</span>' +
                '<span class="text-dark">Total: ' + fmtMoney(totals.total) + '</span>' +
                '</div></div>';
        }

        function renderHeadOfAccount(blocks, meta) {
            return blocks.map(function(blk, bIdx) {
                var isOpen = (blocks.length === 1 || bIdx === 0);
                var ledgers = blk.ledgers || [];

                var groupsHtml = ledgers.map(function(led, lIdx) {
                    var subOpen = (ledgers.length === 1 || lIdx === 0);
                    var subIcon = subOpen ? 'fa-minus' : 'fa-plus';
                    var subStyle = subOpen ? '' : 'style="display:none;"';

                    return '<div class="lr-sub-block">' +
                        '<div class="lr-sub-header" onclick="toggleAccordionEl(this, \'.lr-sub-body\')">' +
                        '<div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">' +
                        '<i class="fas fa-book text-primary flex-shrink-0"></i>' +
                        '<span class="fw-bold text-dark text-truncate" style="font-size:12px;">' + escHtml(
                            led.ledger_name) +
                        (led.ledger_code ? ' <small class="text-muted">(' + escHtml(led.ledger_code) +
                            ')</small>' : '') + '</span>' +
                        '</div>' +
                        '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                        '<span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:10px;">' +
                        (led.totals.count || 0) + '</span>' +
                        '<span class="badge bg-dark text-warning" style="font-size:10.5px;">' + fmtMoney(led
                            .totals.total) + '</span>' +
                        '<span class="lr-toggle-badge"><i class="fas ' + subIcon +
                        ' lr-acc-icon"></i></span>' +
                        '</div>' +
                        '</div>' +
                        '<div class="lr-sub-body" ' + subStyle + '>' +
                        renderStandardTable(led.rows, led.totals, {
                            showReceiver: true
                        }) +
                        '</div>' +
                        '</div>';
                }).join('');

                var chipsHtml = '<span class="lr-summary-chip text-dark">' + ledgers.length + ' Ledgers</span>' +
                    '<span class="lr-summary-chip text-success">Cash: ' + fmtMoney(blk.totals.cash) + '</span>' +
                    '<span class="lr-summary-chip text-primary">Bank: ' + fmtMoney(blk.totals.bank) + '</span>' +
                    '<span class="lr-summary-chip bg-dark text-warning border-dark">Total: ' + fmtMoney(blk.totals
                        .total) + '</span>';

                return companySheetWrapper(blk.company, meta, chipsHtml, groupsHtml, isOpen);
            }).join('');
        }

        function renderChildLedger(blocks, meta) {
            return blocks.map(function(blk, idx) {
                var isOpen = (blocks.length === 1 || idx === 0);
                var chipsHtml = '<span class="lr-summary-chip text-dark">' + (blk.totals.count || 0) +
                    ' DV</span>' +
                    '<span class="lr-summary-chip text-success">Cash: ' + fmtMoney(blk.totals.cash) + '</span>' +
                    '<span class="lr-summary-chip text-primary">Bank: ' + fmtMoney(blk.totals.bank) + '</span>' +
                    '<span class="lr-summary-chip bg-dark text-warning border-dark">Total: ' + fmtMoney(blk.totals
                        .total) + '</span>';
                var bodyHtml = renderStandardTable(blk.rows, blk.totals, {
                    showReceiver: true
                });
                return companySheetWrapper(blk.company, meta, chipsHtml, bodyHtml, isOpen);
            }).join('');
        }

        function renderGeneralPerson(blocks, meta) {
            return blocks.map(function(blk, bIdx) {
                var isOpen = (blocks.length === 1 || bIdx === 0);
                var sections = blk.sections || [];

                var secHtml = sections.map(function(sec, sIdx) {
                    var subOpen = (sections.length === 1 || sIdx === 0);
                    var subIcon = subOpen ? 'fa-minus' : 'fa-plus';
                    var subStyle = subOpen ? '' : 'style="display:none;"';

                    return '<div class="lr-sub-block">' +
                        '<div class="lr-sub-header" onclick="toggleAccordionEl(this, \'.lr-sub-body\')">' +
                        '<div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">' +
                        '<i class="fas fa-folder-open text-primary flex-shrink-0"></i>' +
                        '<span class="fw-bold text-dark text-truncate" style="font-size:12px;">' + escHtml(
                            sec.title) + '</span>' +
                        '</div>' +
                        '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                        '<span class="badge bg-secondary-subtle text-dark border" style="font-size:10px;">' +
                        (sec.totals.count || 0) + '</span>' +
                        '<span class="badge bg-dark text-warning" style="font-size:10.5px;">' + fmtMoney(sec
                            .totals.total) + '</span>' +
                        '<span class="lr-toggle-badge"><i class="fas ' + subIcon +
                        ' lr-acc-icon"></i></span>' +
                        '</div>' +
                        '</div>' +
                        '<div class="lr-sub-body" ' + subStyle + '>' +
                        renderStandardTable(sec.rows, sec.totals, {
                            showHoa: true,
                            showLedger: true,
                            showReceiver: false,
                            showCutCols: (sec.type === 'salary' || sec.type === 'commission'),
                            actualLbl: sec.type === 'salary' ? 'Actual Sal.' : 'Actual Comm.'
                        }) +
                        '</div>' +
                        '</div>';
                }).join('');

                var chipsHtml = '<span class="lr-summary-chip text-dark">' + sections.length + ' Sections</span>' +
                    '<span class="lr-summary-chip text-success">Cash: ' + fmtMoney(blk.totals.cash) + '</span>' +
                    '<span class="lr-summary-chip text-primary">Bank: ' + fmtMoney(blk.totals.bank) + '</span>' +
                    '<span class="lr-summary-chip bg-dark text-warning border-dark">Total: ' + fmtMoney(blk.totals
                        .total) + '</span>';

                return companySheetWrapper(blk.company, meta, chipsHtml, secHtml, isOpen);
            }).join('');
        }

        // ============================================================
        // SHARED FIFO TDS LINKS + 2-SIDE SUMMARY (COMMISSION | TDS)
        // ============================================================
        function formatTdsDvLinksHtml(r) {
            var refs = r.tds_dv_refs || [];
            if (!refs.length) {
                return r.tds_status === 'unpaid' ?
                    '<span class="badge bg-light text-muted border" style="font-size:9.5px;">Unpaid</span>' :
                    '<span class="text-muted">-</span>';
            }
            var links = refs.map(function(ref) {
                return dvNoLink(ref.id, ref.dv_no, 'text-danger');
            }).join(', ');

            if (r.tds_status === 'partial') {
                return links + '<div class="text-warning fw-bold" style="font-size:9.5px;">Part: ' + fmtMoney(r
                    .tds_paid_part) + '</div>';
            }
            return links;
        }

        function renderCommTdsTwoSideSummary(totals, tdsVouchers, isTdsPage) {
            totals = totals || {};
            var commCash = Number(totals.net_cash !== undefined ? totals.net_cash : (totals.comm_cash || 0));
            var commBank = Number(totals.net_bank !== undefined ? totals.net_bank : (totals.comm_bank || 0));
            var commNet = Number(totals.net_commission !== undefined ? totals.net_commission : (totals.gross_commission ||
                0));
            var advCut = Number(totals.advance_cut || 0);
            var commGross = isTdsPage ?
                Number(totals.actual_gross !== undefined ? totals.actual_gross : (commNet + Number(totals.tds_deducted ||
                    0))) :
                Number(totals.gross_commission || 0);

            var tdsGen = Number(totals.total_tds !== undefined ? totals.total_tds : (totals.gross_tds || 0));
            var tdsPaidCash = Number(totals.tds_paid_cash || 0);
            var tdsPaidBank = Number(totals.tds_paid_bank || 0);
            var tdsPaid = Number(totals.tds_paid || 0);
            var tdsUnpaid = Number(totals.tds_unpaid !== undefined ? totals.tds_unpaid : (tdsGen - tdsPaid));
            var unpaidCls = tdsUnpaid > 0.01 ? 'text-danger' : 'text-success';

            var list = tdsVouchers || [];
            var dvBadges = list.length ?
                list.map(function(v) {
                    var modeTag = v.mode ? ' [' + escHtml(v.mode) + ']' : '';
                    return '<a href="javascript:void(0)" onclick="openDvViewPopup(' + Number(v.id) + ', \'' +
                        escAttr(v.dv_no) + '\')" ' +
                        'class="badge bg-success-subtle text-success border border-success text-decoration-none me-1 mb-1" style="font-size:10px;">' +
                        'DV #' + escHtml(v.dv_no) + ' (' + escHtml(v.voucher_date) + ')' + modeTag + ': ' +
                        fmtMoney(v.amount) + '</a>';
                }).join('') :
                '<span class="text-muted small">No TDS Debit Voucher paid yet.</span>';

            return '<div class="row g-2 mt-2">' +
                '<div class="col-12 col-lg-6">' +
                '<div class="lr-dual-summary-card">' +
                '<div class="lr-dual-summary-head"><i class="fas fa-coins text-warning me-1"></i>Commission Summary</div>' +
                '<div class="lr-dual-summary-body">' +
                '<div class="lr-dual-row"><span class="text-muted fw-semibold">Paid Commission (Cash)</span><strong class="text-success">' +
                fmtMoney(commCash) + '</strong></div>' +
                '<div class="lr-dual-row"><span class="text-muted fw-semibold">Paid Commission (Bank)</span><strong class="text-primary">' +
                fmtMoney(commBank) + '</strong></div>' +
                '<div class="lr-dual-row"><span class="text-dark fw-bold">Total Net Commission Paid</span><strong class="text-dark">' +
                fmtMoney(commNet) + '</strong></div>' +
                (advCut > 0 ?
                    '<div class="lr-dual-row"><span class="text-muted fw-semibold">Advance Cut Adjusted</span><strong class="text-danger">' +
                    fmtMoney(advCut) + '</strong></div>' : '') +
                '<div class="lr-dual-row"><span class="text-muted fw-semibold">Gross Commission (With TDS)</span><strong class="text-primary">' +
                fmtMoney(commGross) + '</strong></div>' +
                '</div></div></div>' +
                '<div class="col-12 col-lg-6">' +
                '<div class="lr-dual-summary-card">' +
                '<div class="lr-dual-summary-head"><i class="fas fa-percentage text-warning me-1"></i>T.D.S. Summary</div>' +
                '<div class="lr-dual-summary-body">' +
                '<div class="lr-dual-row"><span class="text-muted fw-semibold">Total T.D.S. Generated</span><strong class="text-dark">' +
                fmtMoney(tdsGen) + '</strong></div>' +
                '<div class="lr-dual-row"><span class="text-muted fw-semibold">T.D.S. Paid (Cash / Bank)</span><span><strong class="text-success">' +
                fmtMoney(tdsPaidCash) + '</strong> / <strong class="text-primary">' + fmtMoney(tdsPaidBank) +
                '</strong></span></div>' +
                '<div class="lr-dual-row"><span class="text-muted fw-semibold">Total T.D.S. Paid</span><strong class="text-success">' +
                fmtMoney(tdsPaid) + '</strong></div>' +
                '<div class="lr-dual-row"><span class="text-dark fw-bold">Unpaid / Balance T.D.S.</span><strong class="' +
                unpaidCls + '">' + fmtMoney(tdsUnpaid) + '</strong></div>' +
                '<div class="pt-1 mt-1 border-top"><span class="text-muted fw-semibold me-1">Paid TDS DVs:</span>' +
                dvBadges + '</div>' +
                '</div></div></div>' +
                '</div>';
        }

        // ============================================================
        // 3. COMMISSION REGISTER RENDERER (Cash | Bank, No Act / Sign)
        // ============================================================
        function renderCommissionRegister(blocks, meta) {
            return blocks.map(function(blk, bIdx) {
                var isOpen = (blocks.length === 1 || bIdx === 0);
                var p = blk.profile || {};

                var desktopRows = (blk.rows && blk.rows.length) ?
                    blk.rows.map(function(r) {
                        var cutTag = (Number(r.advance_cut || 0) > 0) ?
                            '<div class="text-danger" style="font-size:10px;">Adv Cut: ' + fmtMoney(r
                                .advance_cut) + '</div>' :
                            '';

                        return '<tr class="' + (r.is_excluded ? 'lr-row-excluded' : '') + '">' +
                            '<td class="text-center fw-semibold">' + r.sl_no + '</td>' +
                            '<td class="text-nowrap">' + escHtml(r.voucher_date) + '</td>' +
                            '<td class="text-nowrap">' + dvNoLink(r.id, r.dv_no) + '</td>' +
                            '<td class="text-end fw-semibold text-success lr-amt-val text-nowrap">' +
                            fmtCellMoney(r.net_cash) + (Number(r.net_cash || 0) > 0 ? cutTag : '') + '</td>' +
                            '<td class="text-end fw-semibold text-primary lr-amt-val text-nowrap">' +
                            fmtCellMoney(r.net_bank) + (Number(r.net_cash || 0) <= 0 ? cutTag : '') + '</td>' +
                            '<td class="text-end fw-semibold text-dark lr-amt-val text-nowrap">' +
                            fmtCellMoney(r.gross_commission) + '</td>' +
                            '<td class="text-center text-nowrap">' + formatTdsDvLinksHtml(r) + '</td>' +
                            '<td class="text-end fw-semibold text-danger lr-amt-val text-nowrap">' +
                            fmtCellMoney(r.tds_deducted) + '</td>' +
                            '<td class="text-end fw-semibold text-success text-nowrap">' +
                            fmtCellMoney(r.tds_paid_cash) + '</td>' +
                            '<td class="text-end fw-semibold text-primary text-nowrap">' +
                            fmtCellMoney(r.tds_paid_bank) + '</td>' +
                            '<td class="text-end fw-bold text-dark text-nowrap">' + fmtMoney(r.total_tds) +
                            '</td>' +
                            '<td class="text-center">' + statusBadge(r.status) + '</td>' +
                            '</tr>';
                    }).join('') :
                    '<tr><td colspan="12" class="text-center text-muted py-3">No commission entries found in this period.</td></tr>';

                var mobileCards = (blk.rows || []).map(function(r) {
                    var amtCls = Number(r.net_cash || 0) > 0 ? 'text-success' : 'text-primary';
                    return '<div class="lr-row-card ' + (r.is_excluded ? 'lr-row-excluded' : '') + '">' +
                        '<div class="lr-row-card-head" onclick="toggleAccordionEl(this, \'.lr-row-card-body\')">' +
                        '<div class="min-w-0 flex-grow-1">' +
                        '<div class="d-flex align-items-center gap-1 flex-wrap">' +
                        '<span class="badge bg-dark" style="font-size:9.5px;">#' + r.sl_no + '</span>' +
                        '<span style="font-size:11.5px;">DV ' + dvNoLink(r.id, r.dv_no) + '</span>' +
                        '<small class="text-muted text-nowrap" style="font-size:10px;">' + escHtml(r
                            .voucher_date) + '</small>' +
                        '</div>' +
                        '<div class="text-muted mt-1" style="font-size:11px;">Gross: <strong class="text-dark">' +
                        fmtCellMoney(r.gross_commission) +
                        '</strong> &bull; Cumul. TDS: <strong class="text-danger">' + fmtMoney(r
                        .total_tds) +
                        '</strong></div>' +
                        '</div>' +
                        '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                        '<span class="fw-bold lr-amt-val ' + amtCls + '" style="font-size:12px;">' +
                        fmtMoney(r.net_commission) + '</span>' +
                        '<span class="lr-toggle-badge"><i class="fas fa-plus lr-acc-icon"></i></span>' +
                        '</div>' +
                        '</div>' +
                        '<div class="lr-row-card-body">' +
                        '<div class="lr-row-kv"><span class="text-muted">Net Comm (Cash / Bank)</span><span class="text-end"><strong class="text-success">' +
                        fmtCellMoney(r.net_cash) + '</strong> / <strong class="text-primary">' +
                        fmtCellMoney(r.net_bank) + '</strong></span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">Gross Commission</span><span class="fw-bold text-dark">' +
                        fmtCellMoney(r.gross_commission) + '</span></div>' +
                        (Number(r.advance_cut || 0) > 0 ?
                            '<div class="lr-row-kv"><span class="text-muted">Advance Cut</span><span class="fw-bold text-danger">' +
                            fmtMoney(r.advance_cut) + '</span></div>' : '') +
                        '<div class="lr-row-kv"><span class="text-muted">T.D.S. D.V. No.</span><span class="text-end">' +
                        formatTdsDvLinksHtml(r) + '</span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">T.D.S. Deducted</span><span class="fw-bold text-danger">' +
                        fmtCellMoney(r.tds_deducted) + '</span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">T.D.S. Paid (Cash / Bank)</span><span class="text-end"><strong class="text-success">' +
                        fmtCellMoney(r.tds_paid_cash) + '</strong> / <strong class="text-primary">' +
                        fmtCellMoney(r.tds_paid_bank) + '</strong></span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">Total T.D.S. (Cumul.)</span><span class="fw-bold text-dark">' +
                        fmtMoney(r.total_tds) + '</span></div>' +
                        '<div class="d-flex justify-content-between align-items-center pt-1 mt-1 border-top">' +
                        '<span class="text-muted small">Tap DV No. to View</span>' + statusBadge(r.status) +
                        '</div>' +
                        '</div>' +
                        '</div>';
                }).join('');

                var profileHtml = '<div class="lr-profile-card">' +
                    '<div class="lr-profile-head" onclick="toggleAccordionEl(this, \'.lr-profile-body\')">' +
                    '<div class="fw-bold text-uppercase text-truncate min-w-0" style="font-size:11.5px;">' +
                    '<i class="fas fa-award text-warning me-1"></i>COMMISSION REGISTER — ' + escHtml(p.name) +
                    ' (' + escHtml(p.person_code) + ')' +
                    '</div>' +
                    '<span class="lr-toggle-badge bg-white text-dark"><i class="fas fa-minus lr-acc-icon"></i></span>' +
                    '</div>' +
                    '<div class="lr-profile-body">' +
                    '<div class="row g-1">' +
                    '<div class="col-12 col-md-6 lr-land-field"><span class="lr-land-lbl">Associate Name/ID:</span><span class="lr-land-val">' +
                    escHtml(p.name) + ' (' + escHtml(p.person_code) + ')</span></div>' +
                    '<div class="col-12 col-md-6 lr-land-field"><span class="lr-land-lbl">Designation:</span><span class="lr-land-val text-primary">' +
                    escHtml(p.designation || '-') + '</span></div>' +
                    '<div class="col-12 col-md-6 lr-land-field"><span class="lr-land-lbl">Father\'s / Husband:</span><span class="lr-land-val">' +
                    escHtml(p.father_spouse) + '</span></div>' +
                    '<div class="col-12 col-md-6 lr-land-field"><span class="lr-land-lbl">Moh./Vill.:</span><span class="lr-land-val">' +
                    escHtml(p.moh_vill) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Ward:</span><span class="lr-land-val">' +
                    escHtml(p.ward) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Panchayat:</span><span class="lr-land-val">' +
                    escHtml(p.panchayat) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">P.O.:</span><span class="lr-land-val">' +
                    escHtml(p.po) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">P.S.:</span><span class="lr-land-val">' +
                    escHtml(p.ps) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Block/Circle:</span><span class="lr-land-val">' +
                    escHtml(p.block_circle) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">District:</span><span class="lr-land-val">' +
                    escHtml(p.district) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">State / Pin:</span><span class="lr-land-val">' +
                    escHtml(p.state) + ' - ' + escHtml(p.pin) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Cont. No.:</span><span class="lr-land-val">' +
                    escHtml(p.contact_no) + '</span></div>' +
                    '</div></div></div>';

                var chipsHtml = '<span class="lr-summary-chip text-dark">' + (blk.totals.count || 0) +
                    ' Entries</span>' +
                    '<span class="lr-summary-chip text-success">Net: ' + fmtMoney(blk.totals.net_commission) +
                    '</span>' +
                    '<span class="lr-summary-chip text-primary">Gross: ' + fmtMoney(blk.totals.gross_commission) +
                    '</span>' +
                    '<span class="lr-summary-chip bg-dark text-warning border-dark">TDS Gen: ' + fmtMoney(blk.totals
                        .total_tds) + '</span>' +
                    '<span class="lr-summary-chip text-success">Paid: ' + fmtMoney(blk.totals.tds_paid || 0) +
                    '</span>' +
                    '<span class="lr-summary-chip text-danger">Bal: ' + fmtMoney(blk.totals.tds_unpaid !==
                        undefined ? blk.totals.tds_unpaid : blk.totals.total_tds) + '</span>';

                var bodyHtml = profileHtml +
                    '<div class="table-responsive d-none d-md-block">' +
                    '<table class="table table-bordered table-hover lr-table">' +
                    '<thead><tr>' +
                    '<th rowspan="2" class="text-center">S.No</th>' +
                    '<th rowspan="2">Date</th>' +
                    '<th rowspan="2">D.V. No.</th>' +
                    '<th colspan="2" class="text-center">Net Commission</th>' +
                    '<th rowspan="2" class="text-end">Gross Comm.</th>' +
                    '<th rowspan="2" class="text-center">T.D.S. D.V. No.</th>' +
                    '<th rowspan="2" class="text-end">T.D.S. Deducted</th>' +
                    '<th colspan="2" class="text-center">T.D.S. Paid</th>' +
                    '<th rowspan="2" class="text-end">Total T.D.S.</th>' +
                    '<th rowspan="2" class="text-center">Status</th>' +
                    '</tr><tr>' +
                    '<th class="text-end">Cash</th>' +
                    '<th class="text-end">Bank</th>' +
                    '<th class="text-end">Cash</th>' +
                    '<th class="text-end">Bank</th>' +
                    '</tr></thead>' +
                    '<tbody>' + desktopRows + '</tbody>' +
                    '<tfoot><tr>' +
                    '<th colspan="3" class="text-end">Total (Active):</th>' +
                    '<th class="text-end text-success text-nowrap">' + fmtMoney(blk.totals.net_cash || 0) +
                    '</th>' +
                    '<th class="text-end text-primary text-nowrap">' + fmtMoney(blk.totals.net_bank || 0) +
                    '</th>' +
                    '<th class="text-end text-dark text-nowrap">' + fmtMoney(blk.totals.gross_commission) +
                    '</th>' +
                    '<th></th>' +
                    '<th class="text-end text-danger text-nowrap">' + fmtMoney(blk.totals.tds_deducted) + '</th>' +
                    '<th class="text-end text-success text-nowrap">' + fmtMoney(blk.totals.tds_paid_cash || 0) +
                    '</th>' +
                    '<th class="text-end text-primary text-nowrap">' + fmtMoney(blk.totals.tds_paid_bank || 0) +
                    '</th>' +
                    '<th class="text-end text-dark text-nowrap">' + fmtMoney(blk.totals.total_tds) + '</th>' +
                    '<th></th>' +
                    '</tr></tfoot>' +
                    '</table></div>' +
                    '<div class="d-md-none">' +
                    (mobileCards ||
                        '<p class="text-center text-muted small py-2 mb-0">No commission entries found.</p>') +
                    '<div class="lr-footer-bar">' +
                    '<span class="text-success">Net: ' + fmtMoney(blk.totals.net_commission) + '</span>' +
                    '<span class="text-info">Gross: ' + fmtMoney(blk.totals.gross_commission) + '</span>' +
                    '<span class="text-warning">TDS: ' + fmtMoney(blk.totals.total_tds) + '</span>' +
                    '</div></div>' +
                    renderCommTdsTwoSideSummary(blk.totals, blk.tds_vouchers, false);

                return companySheetWrapper(blk.company, meta, chipsHtml, bodyHtml, isOpen);
            }).join('');
        }

        // ============================================================
        // 3B. T.D.S REGISTER RENDERER (Cash | Bank, No Act / Sign)
        // ============================================================
        function renderTdsRegister(blocks, meta) {
            return blocks.map(function(blk, bIdx) {
                var isOpen = (blocks.length === 1 || bIdx === 0);
                var p = blk.profile || {};

                var desktopRows = (blk.rows && blk.rows.length) ?
                    blk.rows.map(function(r) {
                        var rateStr = Number(r.tds_rate || 0) > 0 ? Number(r.tds_rate).toFixed(2) + '%' : '-';
                        return '<tr class="' + (r.is_excluded ? 'lr-row-excluded' : '') + '">' +
                            '<td class="text-center fw-semibold">' + r.sl_no + '</td>' +
                            '<td class="text-nowrap">' + escHtml(r.voucher_date) + '</td>' +
                            '<td class="text-nowrap">' + dvNoLink(r.id, r.dv_no) + '</td>' +
                            '<td class="text-nowrap">' + escHtml(r.month_year) + '</td>' +
                            '<td class="text-end fw-semibold text-success lr-amt-val text-nowrap">' +
                            fmtCellMoney(r.comm_cash) + '</td>' +
                            '<td class="text-end fw-semibold text-primary lr-amt-val text-nowrap">' +
                            fmtCellMoney(r.comm_bank) + '</td>' +
                            '<td class="text-center fw-semibold text-nowrap">' + rateStr + '</td>' +
                            '<td class="text-end fw-semibold text-danger lr-amt-val text-nowrap">' +
                            fmtCellMoney(r.tds_deducted) +
                            '<div style="font-size:9.5px;">' + formatTdsDvLinksHtml(r) + '</div></td>' +
                            '<td class="text-end fw-semibold text-success text-nowrap">' +
                            fmtCellMoney(r.tds_paid_cash) + '</td>' +
                            '<td class="text-end fw-semibold text-primary text-nowrap">' +
                            fmtCellMoney(r.tds_paid_bank) + '</td>' +
                            '<td class="text-end fw-bold text-dark text-nowrap">' + fmtMoney(r.gross_tds) +
                            '</td>' +
                            '<td class="small">' + escHtml(r.verified_by || '-') + '</td>' +
                            '<td class="text-center">' + statusBadge(r.status) + '</td>' +
                            '</tr>';
                    }).join('') :
                    '<tr><td colspan="13" class="text-center text-muted py-3">No TDS entries found in this period.</td></tr>';

                var mobileCards = (blk.rows || []).map(function(r) {
                    var rateStr = Number(r.tds_rate || 0) > 0 ? Number(r.tds_rate).toFixed(2) + '%' : '-';
                    return '<div class="lr-row-card ' + (r.is_excluded ? 'lr-row-excluded' : '') + '">' +
                        '<div class="lr-row-card-head" onclick="toggleAccordionEl(this, \'.lr-row-card-body\')">' +
                        '<div class="min-w-0 flex-grow-1">' +
                        '<div class="d-flex align-items-center gap-1 flex-wrap">' +
                        '<span class="badge bg-dark" style="font-size:9.5px;">#' + r.sl_no + '</span>' +
                        '<span style="font-size:11.5px;">DV ' + dvNoLink(r.id, r.dv_no) + '</span>' +
                        '<small class="text-muted text-nowrap" style="font-size:10px;">' + escHtml(r
                            .voucher_date) + '</small>' +
                        '</div>' +
                        '<div class="text-muted mt-1" style="font-size:11px;">' + escHtml(r.month_year) +
                        ' &bull; Gross TDS: <strong class="text-dark">' + fmtMoney(r.gross_tds) +
                        '</strong></div>' +
                        '</div>' +
                        '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                        '<span class="fw-bold text-danger lr-amt-val" style="font-size:12px;">' + fmtMoney(r
                            .tds_deducted) + '</span>' +
                        '<span class="lr-toggle-badge"><i class="fas fa-plus lr-acc-icon"></i></span>' +
                        '</div>' +
                        '</div>' +
                        '<div class="lr-row-card-body">' +
                        '<div class="lr-row-kv"><span class="text-muted">Paid Comm (Cash / Bank)</span><span class="text-end"><strong class="text-success">' +
                        fmtCellMoney(r.comm_cash) + '</strong> / <strong class="text-primary">' +
                        fmtCellMoney(r.comm_bank) + '</strong></span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">T.D.S. Rate (%)</span><span class="fw-semibold">' +
                        rateStr + '</span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">T.D.S. Deducted</span><span class="fw-bold text-danger">' +
                        fmtCellMoney(r.tds_deducted) + '</span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">T.D.S. D.V. No.</span><span class="text-end">' +
                        formatTdsDvLinksHtml(r) + '</span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">T.D.S. Paid (Cash / Bank)</span><span class="text-end"><strong class="text-success">' +
                        fmtCellMoney(r.tds_paid_cash) + '</strong> / <strong class="text-primary">' +
                        fmtCellMoney(r.tds_paid_bank) + '</strong></span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">Gross T.D.S. (Cumul.)</span><span class="fw-bold text-dark">' +
                        fmtMoney(r.gross_tds) + '</span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">Verified By</span><span class="fw-semibold text-end">' +
                        escHtml(r.verified_by || '-') + '</span></div>' +
                        '<div class="d-flex justify-content-between align-items-center pt-1 mt-1 border-top">' +
                        '<span class="text-muted small">Tap DV No. to View</span>' + statusBadge(r.status) +
                        '</div>' +
                        '</div>' +
                        '</div>';
                }).join('');

                var profileHtml = '<div class="lr-profile-card">' +
                    '<div class="lr-profile-head" onclick="toggleAccordionEl(this, \'.lr-profile-body\')">' +
                    '<div class="fw-bold text-uppercase text-truncate min-w-0" style="font-size:11.5px;">' +
                    '<i class="fas fa-percentage text-warning me-1"></i>T.D.S REGISTER — ' + escHtml(p.name) +
                    ' (' + escHtml(p.person_code) + ')' +
                    '</div>' +
                    '<span class="lr-toggle-badge bg-white text-dark"><i class="fas fa-minus lr-acc-icon"></i></span>' +
                    '</div>' +
                    '<div class="lr-profile-body">' +
                    '<div class="row g-1">' +
                    '<div class="col-12 col-md-6 lr-land-field"><span class="lr-land-lbl">Associate Name &amp; ID:</span><span class="lr-land-val">' +
                    escHtml(p.name) + ' (' + escHtml(p.person_code) + ')</span></div>' +
                    '<div class="col-12 col-md-6 lr-land-field"><span class="lr-land-lbl">Designation:</span><span class="lr-land-val text-primary">' +
                    escHtml(p.designation || '-') + '</span></div>' +
                    '<div class="col-12 col-md-6 lr-land-field"><span class="lr-land-lbl">Father\'s / Husband:</span><span class="lr-land-val">' +
                    escHtml(p.father_spouse) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">DOB:</span><span class="lr-land-val">' +
                    escHtml(p.dob || '-') + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Moh./Vill.:</span><span class="lr-land-val">' +
                    escHtml(p.moh_vill) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Ward:</span><span class="lr-land-val">' +
                    escHtml(p.ward) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Halka/Panchayat:</span><span class="lr-land-val">' +
                    escHtml(p.panchayat) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">P.O.:</span><span class="lr-land-val">' +
                    escHtml(p.po) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">P.S.:</span><span class="lr-land-val">' +
                    escHtml(p.ps) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Block/Circle:</span><span class="lr-land-val">' +
                    escHtml(p.block_circle) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">District:</span><span class="lr-land-val">' +
                    escHtml(p.district) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">State / Pin:</span><span class="lr-land-val">' +
                    escHtml(p.state) + ' - ' + escHtml(p.pin) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Cont. No.:</span><span class="lr-land-val">' +
                    escHtml(p.contact_no) + '</span></div>' +
                    '<div class="col-12 col-md-4 lr-land-field"><span class="lr-land-lbl">Email ID:</span><span class="lr-land-val text-lowercase">' +
                    escHtml(p.email || '-') + '</span></div>' +
                    '<div class="col-6 col-md-4 lr-land-field"><span class="lr-land-lbl">PAN:</span><span class="lr-land-val">' +
                    escHtml(p.pan_no || '-') + '</span></div>' +
                    '<div class="col-6 col-md-4 lr-land-field"><span class="lr-land-lbl">Aadhaar No.:</span><span class="lr-land-val">' +
                    escHtml(p.aadhaar_no || '-') + '</span></div>' +
                    '</div></div></div>';

                var chipsHtml = '<span class="lr-summary-chip text-dark">' + (blk.totals.count || 0) +
                    ' Entries</span>' +
                    '<span class="lr-summary-chip text-primary">Paid Comm: ' + fmtMoney(blk.totals
                        .gross_commission) + '</span>' +
                    '<span class="lr-summary-chip bg-dark text-warning border-dark">TDS Gen: ' + fmtMoney(blk.totals
                        .gross_tds) + '</span>' +
                    '<span class="lr-summary-chip text-success">Paid: ' + fmtMoney(blk.totals.tds_paid || 0) +
                    '</span>' +
                    '<span class="lr-summary-chip text-danger">Bal: ' + fmtMoney(blk.totals.tds_unpaid !==
                        undefined ? blk.totals.tds_unpaid : blk.totals.gross_tds) + '</span>';

                var bodyHtml = profileHtml +
                    '<div class="table-responsive d-none d-md-block">' +
                    '<table class="table table-bordered table-hover lr-table">' +
                    '<thead><tr>' +
                    '<th rowspan="2" class="text-center">S.No</th>' +
                    '<th rowspan="2">Date</th>' +
                    '<th rowspan="2">D.V. No.</th>' +
                    '<th rowspan="2">Month/Year</th>' +
                    '<th colspan="2" class="text-center">Paid Commission</th>' +
                    '<th rowspan="2" class="text-center">T.D.S. (%)</th>' +
                    '<th rowspan="2" class="text-end">T.D.S. Deducted</th>' +
                    '<th colspan="2" class="text-center">T.D.S. Paid</th>' +
                    '<th rowspan="2" class="text-end">Gross T.D.S.</th>' +
                    '<th rowspan="2">Verified By</th>' +
                    '<th rowspan="2" class="text-center">Status</th>' +
                    '</tr><tr>' +
                    '<th class="text-end">Cash</th>' +
                    '<th class="text-end">Bank</th>' +
                    '<th class="text-end">Cash</th>' +
                    '<th class="text-end">Bank</th>' +
                    '</tr></thead>' +
                    '<tbody>' + desktopRows + '</tbody>' +
                    '<tfoot><tr>' +
                    '<th colspan="4" class="text-end">Total (Active):</th>' +
                    '<th class="text-end text-success text-nowrap">' + fmtMoney(blk.totals.comm_cash || 0) +
                    '</th>' +
                    '<th class="text-end text-primary text-nowrap">' + fmtMoney(blk.totals.comm_bank || 0) +
                    '</th>' +
                    '<th></th>' +
                    '<th class="text-end text-danger text-nowrap">' + fmtMoney(blk.totals.tds_deducted) + '</th>' +
                    '<th class="text-end text-success text-nowrap">' + fmtMoney(blk.totals.tds_paid_cash || 0) +
                    '</th>' +
                    '<th class="text-end text-primary text-nowrap">' + fmtMoney(blk.totals.tds_paid_bank || 0) +
                    '</th>' +
                    '<th class="text-end text-dark text-nowrap">' + fmtMoney(blk.totals.gross_tds) + '</th>' +
                    '<th colspan="2"></th>' +
                    '</tr></tfoot>' +
                    '</table></div>' +
                    '<div class="d-md-none">' +
                    (mobileCards || '<p class="text-center text-muted small py-2 mb-0">No TDS entries found.</p>') +
                    '<div class="lr-footer-bar">' +
                    '<span class="text-info">Paid Comm: ' + fmtMoney(blk.totals.gross_commission) + '</span>' +
                    '<span class="text-warning">Gross TDS: ' + fmtMoney(blk.totals.gross_tds) + '</span>' +
                    '</div></div>' +
                    renderCommTdsTwoSideSummary(blk.totals, blk.tds_vouchers, true);

                return companySheetWrapper(blk.company, meta, chipsHtml, bodyHtml, isOpen);
            }).join('');
        }

        // ============================================================
        // 4. LAND OWNER LEDGER & AGENT LEDGER (Cash | Bank Debit, No Act)
        // ============================================================
        function renderLandownerOrAgent(blocks, meta) {
            return blocks.map(function(blk, bIdx) {
                var isOpen = (blocks.length === 1 || bIdx === 0);
                var p = blk.profile || {};

                var desktopRows = (blk.rows && blk.rows.length) ?
                    blk.rows.map(function(r) {
                        var dCash = r.debit_cash !== undefined ? r.debit_cash : (r.is_cash ? r.debit_amount :
                        0);
                        var dBank = r.debit_bank !== undefined ? r.debit_bank : (!r.is_cash ? r.debit_amount :
                            0);
                        return '<tr class="' + (r.is_excluded ? 'lr-row-excluded' : '') + '">' +
                            '<td class="text-center fw-semibold">' + r.sl_no + '</td>' +
                            '<td class="text-nowrap">' + escHtml(r.voucher_date) + '</td>' +
                            '<td class="text-nowrap fw-semibold">' + escHtml(r.payment_mode || '-') + '</td>' +
                            '<td class="text-nowrap">' + escHtml(r.transaction_no || '-') + '</td>' +
                            '<td class="text-nowrap">' + dvNoLink(r.id, r.dv_no) + '</td>' +
                            '<td class="text-end text-success fw-semibold lr-amt-val text-nowrap">' +
                            fmtCellMoney(r.credit_amount) + '</td>' +
                            '<td class="text-end text-success fw-semibold lr-amt-val text-nowrap">' +
                            fmtCellMoney(dCash) + '</td>' +
                            '<td class="text-end text-primary fw-semibold lr-amt-val text-nowrap">' +
                            fmtCellMoney(dBank) + '</td>' +
                            '<td class="text-end fw-bold text-dark text-nowrap">' + fmtMoney(r.total_amount) +
                            '</td>' +
                            '<td class="small">' + escHtml(r.verified_by || '-') + '</td>' +
                            '<td class="text-center">' + statusBadge(r.status) + '</td>' +
                            '</tr>';
                    }).join('') :
                    '<tr><td colspan="11" class="text-center text-muted py-3">No transactions recorded in this period.</td></tr>';

                var mobileCards = (blk.rows || []).map(function(r) {
                    var dCash = r.debit_cash !== undefined ? r.debit_cash : (r.is_cash ? r.debit_amount :
                    0);
                    var dBank = r.debit_bank !== undefined ? r.debit_bank : (!r.is_cash ? r.debit_amount :
                        0);
                    var rowAmt = r.debit_amount > 0 ? r.debit_amount : r.credit_amount;
                    return '<div class="lr-row-card ' + (r.is_excluded ? 'lr-row-excluded' : '') + '">' +
                        '<div class="lr-row-card-head" onclick="toggleAccordionEl(this, \'.lr-row-card-body\')">' +
                        '<div class="min-w-0 flex-grow-1">' +
                        '<div class="d-flex align-items-center gap-1 flex-wrap">' +
                        '<span class="badge bg-dark" style="font-size:9.5px;">#' + r.sl_no + '</span>' +
                        '<span style="font-size:11.5px;">DV ' + dvNoLink(r.id, r.dv_no) + '</span>' +
                        '<small class="text-muted text-nowrap" style="font-size:10px;">' + escHtml(r
                            .voucher_date) + '</small>' +
                        '</div>' +
                        '<div class="text-muted mt-1" style="font-size:11px;">' + escHtml(r.payment_mode ||
                            '-') + ' &bull; Total: <strong class="text-dark">' + fmtMoney(r.total_amount) +
                        '</strong></div>' +
                        '</div>' +
                        '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                        '<span class="fw-bold text-danger lr-amt-val" style="font-size:12px;">' + fmtMoney(
                            rowAmt) + '</span>' +
                        '<span class="lr-toggle-badge"><i class="fas fa-plus lr-acc-icon"></i></span>' +
                        '</div>' +
                        '</div>' +
                        '<div class="lr-row-card-body">' +
                        '<div class="lr-row-kv"><span class="text-muted">Tx / Cheque No.</span><span class="fw-semibold text-end">' +
                        escHtml(r.transaction_no || '-') + '</span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">Credit Amount</span><span class="fw-semibold text-success">' +
                        fmtCellMoney(r.credit_amount) + '</span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">Debit (Cash / Bank)</span><span class="text-end"><strong class="text-success">' +
                        fmtCellMoney(dCash) + '</strong> / <strong class="text-primary">' +
                        fmtCellMoney(dBank) + '</strong></span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">Total Amount</span><span class="fw-bold text-dark">' +
                        fmtMoney(r.total_amount) + '</span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">Verified By</span><span class="fw-semibold text-end">' +
                        escHtml(r.verified_by || '-') + '</span></div>' +
                        '<div class="d-flex justify-content-between align-items-center pt-1 mt-1 border-top">' +
                        '<span class="text-muted small">Tap DV No. to View</span>' + statusBadge(r.status) +
                        '</div>' +
                        '</div>' +
                        '</div>';
                }).join('');

                var rakwaBadges =
                    '<span class="lr-rakwa-chip"><small>B</small> ' + escHtml(p.rakwa_bigha || '0') + '</span>' +
                    '<span class="lr-rakwa-chip"><small>K</small> ' + escHtml(p.rakwa_kattha || '0') + '</span>' +
                    '<span class="lr-rakwa-chip"><small>D</small> ' + escHtml(p.rakwa_dhoor || '0') + '</span>' +
                    '<span class="lr-rakwa-chip"><small>Kn</small> ' + escHtml(p.rakwa_kanma || '0') + '</span>';

                var profileHtml = '<div class="lr-profile-card">' +
                    '<div class="lr-profile-head" onclick="toggleAccordionEl(this, \'.lr-profile-body\')">' +
                    '<div class="fw-bold text-uppercase text-truncate min-w-0" style="font-size:11.5px;">' +
                    '<i class="fas fa-map-marked-alt text-warning me-1"></i>' + escHtml(p.title ||
                        'LAND OWNER LEDGER') +
                    (p.khesra_new && p.khesra_new !== '-' ? ' — Khesra: ' + escHtml(p.khesra_new) : '') +
                    '</div>' +
                    '<span class="lr-toggle-badge bg-white text-dark"><i class="fas fa-minus lr-acc-icon"></i></span>' +
                    '</div>' +
                    '<div class="lr-profile-body">' +
                    '<div class="row g-1 pb-2 mb-2 border-bottom border-dark">' +
                    '<div class="col-12 col-md-6 lr-land-field"><span class="lr-land-lbl">' + escHtml(p
                        .name_label || 'Name & ID') + ':</span><span class="lr-land-val">' + escHtml(p.name) +
                    ' (' + escHtml(p.person_code) + ')</span></div>' +
                    '<div class="col-12 col-md-6 lr-land-field"><span class="lr-land-lbl">Father\'s / Husband:</span><span class="lr-land-val">' +
                    escHtml(p.father_spouse) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Moh./Vill.:</span><span class="lr-land-val">' +
                    escHtml(p.moh_vill) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Ward:</span><span class="lr-land-val">' +
                    escHtml(p.ward) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Panchayat:</span><span class="lr-land-val">' +
                    escHtml(p.panchayat) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">P.O.:</span><span class="lr-land-val">' +
                    escHtml(p.po) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">P.S.:</span><span class="lr-land-val">' +
                    escHtml(p.ps) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Block/Circle:</span><span class="lr-land-val">' +
                    escHtml(p.block_circle) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">District:</span><span class="lr-land-val">' +
                    escHtml(p.district) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">State / Pin:</span><span class="lr-land-val">' +
                    escHtml(p.state) + ' - ' + escHtml(p.pin) + '</span></div>' +
                    '<div class="col-12 col-md-6 lr-land-field"><span class="lr-land-lbl">Cont. No.:</span><span class="lr-land-val">' +
                    escHtml(p.contact_no) + '</span></div>' +
                    (p.landowner_ref ?
                        '<div class="col-12 col-md-6 lr-land-field"><span class="lr-land-lbl">Linked Landowner:</span><span class="lr-land-val text-primary">' +
                        escHtml(p.landowner_ref) + (p.land_id ? ' [' + escHtml(p.land_id) + ']' : '') +
                        '</span></div>' : '') +
                    '</div>' +
                    '<div class="row g-1">' +
                    '<div class="col-6 col-md-4 lr-land-field"><span class="lr-land-lbl">Dist.:</span><span class="lr-land-val">' +
                    escHtml(p.land_dist) + '</span></div>' +
                    '<div class="col-6 col-md-4 lr-land-field"><span class="lr-land-lbl">Circle Block:</span><span class="lr-land-val">' +
                    escHtml(p.land_block) + '</span></div>' +
                    '<div class="col-12 col-md-4 lr-land-field"><span class="lr-land-lbl">Halka/Panchayat:</span><span class="lr-land-val">' +
                    escHtml(p.halka_panchayat) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Revenue Vill.:</span><span class="lr-land-val">' +
                    escHtml(p.revenue_village) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Thana No.:</span><span class="lr-land-val">' +
                    escHtml(p.thana_no) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Khata New:</span><span class="lr-land-val">' +
                    escHtml(p.khata_new) + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Khesra New:</span><span class="lr-land-val">' +
                    escHtml(p.khesra_new) + '</span></div>' +
                    '<div class="col-12 col-md-6 lr-land-field"><span class="lr-land-lbl">Rakwa:</span>' +
                    rakwaBadges + '</div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Decimal:</span><span class="lr-land-val">' +
                    escHtml(p.rakwa_decimal || '0') + '</span></div>' +
                    '<div class="col-6 col-md-3 lr-land-field"><span class="lr-land-lbl">Sq.Ft.:</span><span class="lr-land-val">' +
                    escHtml(p.rakwa_sqft || '0') + '</span></div>' +
                    '<div class="col-6 col-md-6 lr-land-field"><span class="lr-land-lbl">Jamabandi No. (Old):</span><span class="lr-land-val">' +
                    escHtml(p.jamabandi_old || '-') + '</span></div>' +
                    '<div class="col-6 col-md-6 lr-land-field"><span class="lr-land-lbl">Jamabandi (Computerized):</span><span class="lr-land-val">' +
                    escHtml(p.jamabandi_computerized || '-') + '</span></div>' +
                    '<div class="col-6 col-md-6 lr-land-field"><span class="lr-land-lbl">Rate (Per Katha):</span><span class="lr-land-val text-primary">' +
                    fmtMoney(p.rate_per_katha) + '</span></div>' +
                    '<div class="col-6 col-md-6 lr-land-field"><span class="lr-land-lbl">Total Land Value:</span><span class="lr-land-val text-success">' +
                    fmtMoney(p.total_land_value) + '</span></div>' +
                    '</div></div></div>';

                var chipsHtml = '<span class="lr-summary-chip text-dark">' + (blk.totals.count || 0) +
                    ' DV</span>' +
                    '<span class="lr-summary-chip text-success">Val: ' + fmtMoney(p.total_land_value) + '</span>' +
                    '<span class="lr-summary-chip text-danger">Paid: ' + fmtMoney(blk.totals.cumulative_total) +
                    '</span>' +
                    '<span class="lr-summary-chip bg-dark text-warning border-dark">Bal: ' + fmtMoney(blk.totals
                        .remaining_value) + '</span>';

                var totDebitCash = blk.totals.debit_cash !== undefined ? blk.totals.debit_cash : 0;
                var totDebitBank = blk.totals.debit_bank !== undefined ? blk.totals.debit_bank : (blk.totals
                    .debit ||
                    0);

                var bodyHtml = profileHtml +
                    '<div class="table-responsive d-none d-md-block">' +
                    '<table class="table table-bordered table-hover lr-table">' +
                    '<thead><tr>' +
                    '<th rowspan="2" class="text-center">S.No.</th>' +
                    '<th rowspan="2">Date</th>' +
                    '<th rowspan="2">Payment Mode</th>' +
                    '<th rowspan="2">Transaction / Cheque No.</th>' +
                    '<th rowspan="2">D.V.No.</th>' +
                    '<th rowspan="2" class="text-end">Credit Amt</th>' +
                    '<th colspan="2" class="text-center">Debit Amount</th>' +
                    '<th rowspan="2" class="text-end">Total Amt</th>' +
                    '<th rowspan="2">Verified By</th>' +
                    '<th rowspan="2" class="text-center">Status</th>' +
                    '</tr><tr>' +
                    '<th class="text-end">Cash</th>' +
                    '<th class="text-end">Bank</th>' +
                    '</tr></thead>' +
                    '<tbody>' + desktopRows + '</tbody>' +
                    '<tfoot><tr>' +
                    '<th colspan="5" class="text-end">Summary (Active):</th>' +
                    '<th class="text-end text-success">' + fmtMoney(blk.totals.credit) + '</th>' +
                    '<th class="text-end text-success">' + fmtMoney(totDebitCash) + '</th>' +
                    '<th class="text-end text-primary">' + fmtMoney(totDebitBank) + '</th>' +
                    '<th class="text-end text-dark">' + fmtMoney(blk.totals.cumulative_total) + '</th>' +
                    '<th colspan="2" class="text-end text-primary">Bal: ' + fmtMoney(blk.totals.remaining_value) +
                    '</th>' +
                    '</tr></tfoot>' +
                    '</table></div>' +
                    '<div class="d-md-none">' +
                    (mobileCards ||
                        '<p class="text-center text-muted small py-2 mb-0">No transactions found.</p>') +
                    '<div class="lr-footer-bar">' +
                    '<span class="text-warning">Paid: ' + fmtMoney(blk.totals.cumulative_total) + '</span>' +
                    '<span class="text-info">Bal: ' + fmtMoney(blk.totals.remaining_value) + '</span>' +
                    '</div></div>';

                return companySheetWrapper(blk.company, meta, chipsHtml, bodyHtml, isOpen);
            }).join('');
        }

        // ============================================================
        // 5. CUSTOMER LEDGER RENDERER (No Act Column)
        // ============================================================
        function renderCustomerLedger(blocks, meta) {
            return blocks.map(function(blk, bIdx) {
                var isOpen = (blocks.length === 1 || bIdx === 0);
                var c = blk.customer || {};

                var bkgHtml = (blk.bookings && blk.bookings.length) ?
                    '<div class="row g-1 mt-2">' + blk.bookings.map(function(b) {
                        return '<div class="col-12 col-md-4">' +
                            '<div class="p-2 border rounded-2 bg-light small">' +
                            '<div class="d-flex justify-content-between"><strong class="text-primary">PB #' +
                            escHtml(b.passbook_no) + '</strong><span class="badge bg-secondary">' + escHtml(b
                                .status) + '</span></div>' +
                            '<div class="text-muted" style="font-size:10.5px;">' + escHtml(b.booking_number) +
                            '</div>' +
                            '<div style="font-size:11px;">Area: <strong>' + b.total_area +
                            ' Sqft</strong> &bull; Val: <strong>' + fmtMoney(b.total_price) +
                            '</strong></div>' +
                            '</div></div>';
                    }).join('') + '</div>' :
                    '';

                var profileHtml = '<div class="lr-profile-card">' +
                    '<div class="lr-profile-head" onclick="toggleAccordionEl(this, \'.lr-profile-body\')">' +
                    '<div class="fw-bold text-uppercase text-truncate min-w-0" style="font-size:11.5px;">' +
                    '<i class="fas fa-user text-warning me-1"></i>' + escHtml(c.name) + ' (' + escHtml(c
                        .customer_id) + ')' +
                    '</div>' +
                    '<span class="lr-toggle-badge bg-white text-dark"><i class="fas fa-minus lr-acc-icon"></i></span>' +
                    '</div>' +
                    '<div class="lr-profile-body">' +
                    '<div class="row g-1">' +
                    '<div class="col-12 col-md-4 lr-land-field"><span class="lr-land-lbl">S/o, W/o:</span><span class="lr-land-val">' +
                    escHtml(c.father_spouse) + '</span></div>' +
                    '<div class="col-12 col-md-4 lr-land-field"><span class="lr-land-lbl">Mobile:</span><span class="lr-land-val">' +
                    escHtml(c.mobile1) + (c.mobile2 && c.mobile2 !== '-' ? ' / ' + escHtml(c.mobile2) : '') +
                    '</span></div>' +
                    '<div class="col-12 col-md-4 lr-land-field"><span class="lr-land-lbl">Code:</span><span class="lr-land-val">' +
                    escHtml(c.customer_code) + '</span></div>' +
                    '<div class="col-12 lr-land-field"><span class="lr-land-lbl">Address:</span><span class="lr-land-val">' +
                    escHtml(c.address) + '</span></div>' +
                    '</div>' + bkgHtml +
                    '</div></div>';

                var desktopRows = (blk.rows && blk.rows.length) ?
                    blk.rows.map(function(r) {
                        var refLink = r.source === 'debit_voucher' ?
                            dvNoLink(r.id, r.voucher_no, 'text-danger') :
                            receiptNoLink(r.id, r.voucher_no);
                        return '<tr class="' + (r.is_excluded ? 'lr-row-excluded' : '') + '">' +
                            '<td class="text-center fw-semibold">' + r.sl_no + '</td>' +
                            '<td class="text-nowrap">' + escHtml(r.date_display) + '</td>' +
                            '<td class="text-nowrap">' + refLink + '</td>' +
                            '<td>' + escHtml(r.particular) + '</td>' +
                            '<td class="text-end text-success lr-amt-val text-nowrap">' + fmtCellMoney(r
                                .cash_amount) + '</td>' +
                            '<td class="text-end text-primary lr-amt-val text-nowrap">' + fmtCellMoney(r
                                .bank_amount) + '</td>' +
                            '<td class="text-end fw-semibold text-success lr-amt-val text-nowrap">' +
                            fmtCellMoney(r.credit_amount) + '</td>' +
                            '<td class="text-end fw-semibold text-danger lr-amt-val text-nowrap">' +
                            fmtCellMoney(r.debit_amount) + '</td>' +
                            '<td class="text-end fw-bold text-dark text-nowrap">' + fmtMoney(r.running_total) +
                            '</td>' +
                            '<td class="text-center">' + statusBadge(r.status) + '</td>' +
                            '</tr>';
                    }).join('') :
                    '<tr><td colspan="10" class="text-center text-muted py-3">No transactions found.</td></tr>';

                var mobileCards = (blk.rows || []).map(function(r) {
                    var isRec = r.source === 'receipt';
                    var rowAmt = isRec ? r.credit_amount : r.debit_amount;
                    var refLink = !isRec ?
                        dvNoLink(r.id, r.voucher_no, 'text-danger') :
                        receiptNoLink(r.id, r.voucher_no);
                    return '<div class="lr-row-card ' + (r.is_excluded ? 'lr-row-excluded' : '') + '">' +
                        '<div class="lr-row-card-head" onclick="toggleAccordionEl(this, \'.lr-row-card-body\')">' +
                        '<div class="min-w-0 flex-grow-1">' +
                        '<div class="d-flex align-items-center gap-1 flex-wrap">' +
                        '<span class="badge bg-dark" style="font-size:9.5px;">#' + r.sl_no + '</span>' +
                        '<span style="font-size:11.5px;">' + refLink + '</span>' +
                        '<small class="text-muted text-nowrap" style="font-size:10px;">' + escHtml(r
                            .date_display) + '</small>' +
                        '</div>' +
                        '<div class="text-dark text-truncate mt-1" style="font-size:11.5px;">' + escHtml(r
                            .particular) + '</div>' +
                        '</div>' +
                        '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                        '<span class="fw-bold lr-amt-val ' + (isRec ? 'text-success' : 'text-danger') +
                        '" style="font-size:12px;">' + fmtMoney(rowAmt) + '</span>' +
                        '<span class="lr-toggle-badge"><i class="fas fa-plus lr-acc-icon"></i></span>' +
                        '</div>' +
                        '</div>' +
                        '<div class="lr-row-card-body">' +
                        '<div class="lr-row-kv"><span class="text-muted">Cash / Bank</span><span class="text-end"><strong class="text-success">' +
                        fmtCellMoney(r.cash_amount) + '</strong> / <strong class="text-primary">' +
                        fmtCellMoney(r.bank_amount) + '</strong></span></div>' +
                        '<div class="lr-row-kv"><span class="text-muted">Net Deposited</span><span class="fw-bold text-dark">' +
                        fmtMoney(r.running_total) + '</span></div>' +
                        '<div class="d-flex justify-content-between align-items-center pt-1 mt-1 border-top">' +
                        '<span class="text-muted small">Tap Ref No. to View</span>' + statusBadge(r
                        .status) +
                        '</div>' +
                        '</div>' +
                        '</div>';
                }).join('');

                var chipsHtml = '<span class="lr-summary-chip text-dark">' + (blk.totals.count || 0) +
                    ' Entries</span>' +
                    '<span class="lr-summary-chip text-success">Recd: ' + fmtMoney(blk.totals.credit) + '</span>' +
                    '<span class="lr-summary-chip text-danger">Refund: ' + fmtMoney(blk.totals.debit) + '</span>' +
                    '<span class="lr-summary-chip bg-dark text-warning border-dark">Net: ' + fmtMoney(blk.totals
                        .net) + '</span>';

                var bodyHtml = profileHtml +
                    '<div class="table-responsive d-none d-md-block">' +
                    '<table class="table table-bordered table-hover lr-table">' +
                    '<thead><tr>' +
                    '<th rowspan="2" class="text-center">Sl</th>' +
                    '<th rowspan="2">Date</th>' +
                    '<th rowspan="2">Ref No.</th>' +
                    '<th rowspan="2">Particular</th>' +
                    '<th colspan="2" class="text-center">Mode Amt</th>' +
                    '<th rowspan="2" class="text-end">Credit</th>' +
                    '<th rowspan="2" class="text-end">Debit</th>' +
                    '<th rowspan="2" class="text-end">Net Dep.</th>' +
                    '<th rowspan="2" class="text-center">Status</th>' +
                    '</tr><tr>' +
                    '<th class="text-end">Cash</th>' +
                    '<th class="text-end">Bank</th>' +
                    '</tr></thead>' +
                    '<tbody>' + desktopRows + '</tbody>' +
                    '<tfoot><tr>' +
                    '<th colspan="4" class="text-end">Total (Active):</th>' +
                    '<th class="text-end text-success">' + fmtMoney(blk.totals.cash) + '</th>' +
                    '<th class="text-end text-primary">' + fmtMoney(blk.totals.bank) + '</th>' +
                    '<th class="text-end text-success">' + fmtMoney(blk.totals.credit) + '</th>' +
                    '<th class="text-end text-danger">' + fmtMoney(blk.totals.debit) + '</th>' +
                    '<th class="text-end text-dark">' + fmtMoney(blk.totals.net) + '</th>' +
                    '<th></th>' +
                    '</tr></tfoot>' +
                    '</table></div>' +
                    '<div class="d-md-none">' +
                    (mobileCards ||
                        '<p class="text-center text-muted small py-2 mb-0">No transactions found.</p>') +
                    '<div class="lr-footer-bar">' +
                    '<span class="text-success">Recd: ' + fmtMoney(blk.totals.credit) + '</span>' +
                    '<span class="text-warning">Net: ' + fmtMoney(blk.totals.net) + '</span>' +
                    '</div></div>';

                return companySheetWrapper(blk.company, meta, chipsHtml, bodyHtml, isOpen);
            }).join('');
        }

        // ============================================================
        // LOAD REPORT FROM API
        // ============================================================
        window.loadLedgerReport = function() {
            var qs = window.location.search;
            jQuery('#lrReportContainer').html(
                '<div class="text-center py-5 bg-white rounded-3 border shadow-sm">' +
                '<div class="spinner-border text-primary mb-2" role="status"></div>' +
                '<div class="text-muted small fw-semibold">Loading register...</div>' +
                '</div>'
            );

            jQuery.ajax({
                url: '/api/v1/ledger-register/generate' + qs,
                type: 'GET',
                headers: authHeaders,
                success: function(res) {
                    if (res.status !== 'success' || !res.data) {
                        jQuery('#lrReportContainer').html(
                            '<div class="alert alert-danger">Failed to load report.</div>');
                        return;
                    }
                    var report = res.data;
                    var meta = report.meta || {};
                    var blocks = report.blocks || [];
                    var periodLbl = (meta.period && meta.period.period_label) ? meta.period.period_label :
                        'All Time';

                    // Store Permissions Globally
                    window.lrCanEditDv = Boolean(meta.can_edit_dv);
                    window.lrCanPrint = Boolean(meta.can_print);

                    jQuery('#lrReportTitle').text(meta.report_title || 'Ledger Register');
                    var subParts = [];
                    if (meta.subtitle) subParts.push(meta.subtitle);
                    if (meta.ledger_label) subParts.push(meta.ledger_label);
                    subParts.push(periodLbl);
                    jQuery('#lrReportSubtitle').text(subParts.join(' • '));

                    // Strict Print Permission Check
                    jQuery('#btnPrintRegister').toggleClass('d-none', !window.lrCanPrint);

                    jQuery('#btnToggleAllSections').attr('data-expanded', '0')
                        .attr('title', 'Expand All')
                        .html('<i class="fas fa-expand-alt"></i>');

                    if (!blocks.length) {
                        jQuery('#lrReportContainer').html(
                            '<div class="text-center py-5 bg-white rounded-3 border shadow-sm text-muted">' +
                            '<i class="fas fa-folder-open fa-3x mb-2 opacity-50"></i>' +
                            '<h6 class="fw-bold">No Transactions Found</h6>' +
                            '<p class="small mb-0">Try changing your company, ledger, person or date filters.</p>' +
                            '</div>'
                        );
                        return;
                    }

                    var html = '';
                    if (meta.report_type === 'all_expense') {
                        html = renderAllExpense(blocks, meta);
                    } else if (meta.report_type === 'head_of_account') {
                        html = renderHeadOfAccount(blocks, meta);
                    } else if (meta.report_type === 'child_ledger') {
                        html = renderChildLedger(blocks, meta);
                    } else if (meta.report_type === 'commission_register') {
                        html = renderCommissionRegister(blocks, meta);
                    } else if (meta.report_type === 'tds_register') {
                        html = renderTdsRegister(blocks, meta);
                    } else if (meta.report_type === 'landowner' || meta.report_type === 'agent') {
                        html = renderLandownerOrAgent(blocks, meta);
                    } else if (meta.report_type === 'customer') {
                        html = renderCustomerLedger(blocks, meta);
                    } else {
                        html = renderGeneralPerson(blocks, meta);
                    }

                    jQuery('#lrReportContainer').html(html);
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
                        'Unable to generate report.';
                    jQuery('#lrReportContainer').html('<div class="alert alert-danger shadow-sm">' +
                        escHtml(msg) + '</div>');
                }
            });
        };

        window.openPrintRegister = function() {
            if (!window.lrCanPrint) {
                Swal.fire('Unauthorized', 'Aapko is register ko print karne ka permission nahi hai.', 'warning');
                return;
            }
            var params = new URLSearchParams(window.location.search);
            if (token) params.set('token', token);
            window.open('/' + currentPortal + '/ledger-register/print?' + params.toString(), '_blank');
        };

        jQuery(document).ready(function() {
            loadLedgerReport();
        });
    </script>
@endpush
