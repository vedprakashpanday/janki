@extends('layout.app')

@section('title', 'Customer Payment Ledger View')

@section('content')
    <style>
        /* Sticky Action Bar */
        .cp-sticky-bar {
            position: sticky;
            top: 76px;
            z-index: 1015;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(8px);
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 14px;
            margin-bottom: 14px;
            box-shadow: 0 6px 20px rgba(26, 54, 93, 0.10);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        /* Mobile-Safe Full Left-to-Right Scroll Stage */
        .cp-preview-stage {
            background: #cbd5e1;
            padding: 20px 12px 36px;
            border-radius: 10px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            touch-action: pan-x pan-y;
        }

        .cp-doc-bundle {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: max-content;
            min-width: 100%;
            gap: 20px;
        }

        /* ============================================================
               NEW FORMAT A4 PASSBOOK LEDGER STYLING (IDENTICAL TO PRINT)
               ============================================================ */
        .cp-a4-sheet {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            background: linear-gradient(180deg, #dff3ff 0%, #eef9ff 14%, #f8fdff 55%, #e6f6ff 100%);
            color: #0f172a;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            padding: 6mm 7mm 7mm 7mm;
            box-sizing: border-box;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.22);
            border: 1px solid #94a3b8;
            flex-shrink: 0;
            overflow: hidden;
            -webkit-font-smoothing: antialiased;
        }

        .cp-watermark {
            position: absolute;
            top: 0;
            right: 0;
            left: 0;
            height: 297mm;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 50;
        }

        .cp-watermark img {
            width: 78%;
            max-height: 46%;
            opacity: 0.13;
            object-fit: contain;
            mix-blend-mode: multiply;
        }

        .cp-sheet-inner {
            position: relative;
            z-index: 2;
        }

        /* PrintHeader Component Overrides */
        .cp-header-slot {
            margin-bottom: 4px;
        }

        .cp-a4-sheet .header-wrap {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: flex-start !important;
            padding-bottom: 5px !important;
            margin-bottom: 5px !important;
            border-bottom: 2px solid #1e3a8a !important;
        }

        .cp-a4-sheet .header-logo {
            width: 18% !important;
            flex: 0 0 18% !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
        }

        .cp-a4-sheet .logo-image {
            display: block !important;
            width: 100% !important;
            max-height: 52px !important;
            object-fit: contain !important;
        }

        .cp-a4-sheet .iso {
            display: block !important;
            font-size: 7.5px !important;
        }

        .cp-a4-sheet .header-text {
            width: 82% !important;
            flex: 0 0 82% !important;
        }

        .cp-a4-sheet .company-title {
            font-size: 19px !important;
            margin-bottom: 2px !important;
        }

        .cp-a4-sheet .small-text {
            font-size: 9.5px !important;
            line-height: 1.25 !important;
        }

        /* Sub-Header: Customer ID (Left) + Project Details (Right) */
        .cp-top-id-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 6px;
        }

        .cp-top-id-group {
            display: flex;
            align-items: center;
            gap: 6px;
            flex: 0 0 42%;
        }

        .cp-top-proj-group {
            flex: 1 1 56%;
            justify-content: flex-end;
        }

        .cp-top-id-lbl {
            font-size: 9.2px;
            font-weight: 800;
            color: #1e3a8a;
            white-space: nowrap;
        }

        .cp-top-id-box {
            flex: 1 1 auto;
            background: #ffffff;
            border: 1.2px solid #64748b;
            border-radius: 4px;
            padding: 3px 8px;
            min-height: 22px;
            font-size: 9.5px;
            font-weight: 800;
            color: #0f172a;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* 5-Column Property Matrix (Rows 1 & 2) */
        .cp-matrix-5 {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 5px;
            margin-bottom: 6px;
        }

        .cp-cell {
            border: 1px solid #64748b;
            border-radius: 4px;
            background: rgba(255, 255, 255, 0.94);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .cp-cell-lbl {
            background: #dcebf7;
            color: #1e3a8a;
            font-size: 7.8px;
            font-weight: 800;
            text-align: center;
            padding: 2.5px 3px;
            border-bottom: 1px solid #94a3b8;
            line-height: 1.15;
        }

        .cp-cell-val {
            font-size: 8.8px;
            font-weight: 600;
            color: #0f172a;
            text-align: center;
            padding: 3.5px 3px;
            min-height: 21px;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1.2;
            word-break: break-word;
        }

        .cp-val-bold {
            font-weight: 700;
        }

        .cp-val-accent {
            font-weight: 800;
            color: #1e3a8a;
            font-size: 9.2px;
        }

        /* Middle Split: Left (80% Area Row 3 + Customer Info) | Right (20% Booking Details) */
        .cp-middle-split {
            display: flex;
            gap: 6px;
            margin-bottom: 6px;
            align-items: stretch;
        }

        .cp-left-col {
            flex: 1 1 80%;
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 0;
        }

        .cp-area-row-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 5px;
        }

        .cp-customer-card {
            flex: 1 1 auto;
            border: 1.2px solid #64748b;
            border-radius: 5px;
            background: rgba(255, 255, 255, 0.94);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .cp-cust-card-hdr {
            background: #dcebf7;
            color: #1e3a8a;
            font-size: 9.2px;
            font-weight: 800;
            text-align: center;
            letter-spacing: 0.6px;
            padding: 3.5px 6px;
            border-bottom: 1px solid #94a3b8;
        }

        .cp-cust-card-body {
            padding: 5px 9px 6px 9px;
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .cp-info-line {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 6px;
            padding: 3.5px 0;
            border-bottom: 1px solid #cbd5e1;
            font-size: 9px;
            line-height: 1.3;
        }

        .cp-info-line.cp-no-border {
            border-bottom: none;
            padding-bottom: 1px;
        }

        .cp-line-3 .cp-field-pair {
            flex: 1 1 30%;
            display: flex;
            gap: 4px;
            min-width: 0;
        }

        .cp-lbl {
            color: #1e3a8a;
            font-weight: 700;
            white-space: nowrap;
            font-size: 8.6px;
        }

        .cp-val {
            color: #0f172a;
            font-weight: 600;
            word-break: break-word;
        }

        .cp-val-lg {
            font-size: 10px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.15px;
        }

        /* Dynamic Parsed Communication Address Grid */
        .cp-address-box {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 3px 8px;
            padding: 4px 0;
            border-bottom: 1px solid #cbd5e1;
        }

        .cp-addr-item {
            font-size: 8.4px;
            line-height: 1.25;
            display: flex;
            gap: 3px;
            align-items: baseline;
        }

        .cp-addr-lbl {
            color: #1e3a8a;
            font-weight: 700;
            white-space: nowrap;
        }

        .cp-addr-val {
            color: #0f172a;
            font-weight: 600;
            word-break: break-word;
        }

        /* Right Column: BOOKING DETAILS Rail */
        .cp-right-rail {
            flex: 0 0 20%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 4px;
        }

        .cp-rail-banner {
            background: #1e1b4b;
            color: #ffffff;
            font-size: 9px;
            font-weight: 800;
            text-align: center;
            letter-spacing: 0.5px;
            padding: 4.5px 4px;
            border-radius: 4px;
        }

        .cp-rail-box {
            border: 1px solid #64748b;
            border-radius: 4px;
            background: rgba(255, 255, 255, 0.94);
            overflow: hidden;
        }

        .cp-rail-box.cp-rail-highlight {
            border-color: #1e3a8a;
        }

        .cp-rail-lbl {
            background: #dcebf7;
            color: #1e3a8a;
            font-size: 7.7px;
            font-weight: 800;
            text-align: center;
            padding: 2.2px 3px;
            border-bottom: 1px solid #94a3b8;
        }

        .cp-rail-highlight .cp-rail-lbl {
            background: #1e3a8a;
            color: #ffffff;
            border-bottom-color: #1e3a8a;
        }

        .cp-rail-val {
            font-size: 9px;
            font-weight: 600;
            color: #0f172a;
            text-align: center;
            padding: 3.5px 4px;
            min-height: 21px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cp-val-cost {
            font-size: 9.8px;
            font-weight: 800;
            color: #1e3a8a;
        }

        /* 11-Column Designation Hierarchy Table */
        .cp-hierarchy-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 6px;
            background: rgba(255, 255, 255, 0.94);
        }

        .cp-hierarchy-table th {
            background: #0284c7;
            color: #ffffff;
            font-size: 8px;
            font-weight: 800;
            text-align: center;
            padding: 4px 2px;
            border: 1px solid #0369a1;
            letter-spacing: 0.2px;
        }

        .cp-hierarchy-table td {
            border: 1px solid #64748b;
            text-align: center;
            vertical-align: top;
            padding: 3.5px 2px;
            min-height: 30px;
            height: 32px;
            word-break: break-word;
        }

        .cp-hier-name {
            font-size: 7.3px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.15;
        }

        .cp-hier-id {
            font-size: 6.5px;
            font-weight: 600;
            color: #1d4ed8;
            line-height: 1.15;
            margin-top: 1px;
        }

        .cp-hier-sep {
            border-top: 1px dashed #cbd5e1;
            margin: 2px 0;
        }

        .cp-hier-empty {
            font-size: 8px;
            color: #94a3b8;
        }

        /* Customer Payment Details Red Pill Banner */
        .cp-ledger-banner-wrap {
            text-align: center;
            margin: 3px 0 5px 0;
        }

        .cp-ledger-banner {
            display: inline-block;
            background: linear-gradient(90deg, #b91c1c, #dc2626);
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 1px;
            padding: 3px 22px;
            border-radius: 999px;
            box-shadow: 0 2px 6px rgba(185, 28, 28, 0.25);
        }

        /* 8-Column Payment Ledger Table */
        .cp-ledger-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            background: rgba(255, 255, 255, 0.95);
            margin-bottom: 6px;
        }

        .cp-ledger-table thead th {
            background: #0284c7;
            color: #ffffff;
            font-size: 8.4px;
            font-weight: 800;
            text-align: center;
            vertical-align: middle;
            padding: 5px 3px;
            border: 1px solid #0369a1;
            line-height: 1.18;
        }

        .cp-ledger-table tbody td {
            border: 1px solid #64748b;
            padding: 4px 4px;
            font-size: 8.6px;
            color: #0f172a;
            vertical-align: middle;
            height: 22px;
            line-height: 1.2;
            word-break: break-word;
        }

        .cp-ledger-table tbody tr:nth-child(even) {
            background: rgba(240, 249, 255, 0.6);
        }

        .cp-ledger-table tbody tr.cp-row-debit {
            background: rgba(254, 242, 242, 0.88);
        }

        .cp-ledger-table tbody tr.cp-row-penalty {
            background: #fee2e2 !important;
        }

        .cp-ledger-table tbody tr.cp-row-penalty td.cp-penalty-val {
            color: #dc2626 !important;
            font-weight: 800 !important;
            border-color: #ef4444 !important;
        }

        .cp-tc {
            text-align: center;
        }

        .cp-tr {
            text-align: right;
        }

        .cp-fw-600 {
            font-weight: 700;
        }

        .cp-tx-cell {
            font-size: 8px !important;
            color: #334155 !important;
        }

        .cp-credit-val {
            font-weight: 700;
            color: #065f46 !important;
        }

        .cp-debit-val {
            font-weight: 700;
            color: #b91c1c !important;
        }

        .cp-bal-val {
            font-weight: 800;
            color: #1e3a8a !important;
        }

        /* Clickable Receipt / DV No Link (Admin/CEO/Director/Privileged Only) */
        .cp-voucher-edit-link {
            display: inline-block;
            text-decoration: underline;
            font-weight: 800;
            cursor: pointer;
            padding: 1px 4px;
            border-radius: 3px;
            transition: background 0.15s ease;
        }

        .cp-voucher-edit-link.cp-link-rv {
            color: #1d4ed8 !important;
        }

        .cp-voucher-edit-link.cp-link-rv:hover {
            background: #dbeafe;
        }

        .cp-voucher-edit-link.cp-link-dv {
            color: #b91c1c !important;
        }

        .cp-voucher-edit-link.cp-link-dv:hover {
            background: #fee2e2;
        }

        /* Verified By Approver Signature & Name */
        .cp-verified-cell {
            padding: 2px 3px !important;
        }

        .cp-approver-sig-img {
            max-height: 18px;
            max-width: 100%;
            object-fit: contain;
            display: block;
            margin: 0 auto 1px auto;
        }

        .cp-approver-name {
            font-size: 7.4px;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.1;
        }

        /* Totals Row */
        .cp-ledger-table tfoot tr.cp-total-row td {
            background: #dcebf7;
            border: 1.2px solid #0369a1;
            font-weight: 800;
            font-size: 8.8px;
            padding: 5px 4px;
            color: #0f172a;
        }

        .cp-total-lbl {
            color: #1e3a8a !important;
            letter-spacing: 0.3px;
            padding-right: 6px !important;
        }

        .cp-tx-count {
            font-size: 7.8px !important;
            color: #334155 !important;
            font-weight: 700 !important;
        }

        .cp-net-bal {
            color: #1e3a8a !important;
            font-size: 9.2px !important;
        }

        /* Executive Summary Strip */
        .cp-summary-strip {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid #64748b;
            border-radius: 5px;
            padding: 5px 10px;
            font-size: 8.6px;
        }

        .cp-sum-item {
            display: inline-flex;
            align-items: baseline;
            gap: 4px;
        }

        .cp-sum-lbl {
            color: #475569;
            font-weight: 600;
        }

        .cp-sum-val {
            font-weight: 800;
            color: #0f172a;
        }

        .cp-text-green {
            color: #047857;
        }

        .cp-text-red {
            color: #b91c1c;
        }

        .cp-text-navy {
            color: #1e3a8a;
        }

        /* Select2 & Ledger Tooltip styling for Debit Voucher Edit Modal */
        .dv-select2-wrap {
            position: relative;
        }

        #voucherModal .select2-container {
            width: 100% !important;
        }

        #voucherModal .select2-container .select2-selection--single {
            height: 38px !important;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            display: flex;
            align-items: center;
        }

        #voucherModal .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
            padding-right: 28px;
            font-size: 13.5px;
        }

        #voucherModal .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }

        .select2-container--open .select2-dropdown {
            z-index: 1095 !important;
        }

        .dv-ledger-desc-box {
            margin-top: 6px;
            padding: 6px 10px;
            font-size: 12.5px;
            line-height: 1.45;
            color: #1e293b;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 3px solid #2563eb;
            border-radius: 6px;
            word-break: break-word;
        }

        .dv-ledger-desc-box.child-desc {
            background: #f0f9ff;
            border-color: #bae6fd;
            border-left-color: #0284c7;
        }

        .dv-ledger-hover-tooltip {
            position: fixed;
            z-index: 2050;
            display: none;
            max-width: 320px;
            padding: 8px 11px;
            font-size: 12.5px;
            line-height: 1.45;
            color: #0f172a;
            background: #ffffff;
            border: 1px solid #93c5fd;
            border-left: 4px solid #2563eb;
            border-radius: 8px;
            box-shadow: 0 10px 26px rgba(15, 23, 42, 0.18);
            pointer-events: none;
            word-break: break-word;
        }

        /* ============================================================
               DIRECT BROWSER PRINT BLOCKING (SECURITY LAYER)
               ============================================================ */
        .cp-print-blocked-banner {
            display: none;
        }

        @media print {
            body * {
                visibility: hidden !important;
            }

            .cp-print-blocked-banner,
            .cp-print-blocked-banner * {
                visibility: visible !important;
            }

            .cp-print-blocked-banner {
                display: flex !important;
                position: fixed !important;
                inset: 0 !important;
                background: #fef2f2 !important;
                color: #991b1b !important;
                border: 4px solid #dc2626 !important;
                align-items: center !important;
                justify-content: center !important;
                flex-direction: column !important;
                text-align: center !important;
                padding: 30px !important;
                z-index: 999999 !important;
            }
        }

        @media (max-width: 767.98px) {
            .cp-sticky-bar {
                top: 64px;
                padding: 8px 10px;
            }

            .cp-preview-stage {
                padding: 12px 6px 24px;
            }
        }
    </style>

    <!-- Fallback Red Print Restriction Banner if Browser Menu Print is Forced -->
    <div class="cp-print-blocked-banner">
        <h1 style="font-size: 28px; font-weight: 900; margin-bottom: 10px;">PRINTING RESTRICTED!</h1>
        <p style="font-size: 16px; font-weight: 600; max-width: 520px;">
            Direct browser printing (Ctrl+P / Win+P) is strictly disabled on this view page.
            Please use the authorized "Print PDF" button with valid permissions.
        </p>
    </div>

    <div class="container-fluid px-0 px-md-2">
        <!-- TOP STICKY ACTION TOOLBAR -->
        <div class="cp-sticky-bar">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnBackToCustPay">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </button>
                <div>
                    <div class="fw-bold text-dark small mb-0" id="stickyCustTitle">Loading Customer Payment Sheet...</div>
                    <span class="badge bg-primary" id="stickyPbBadge" style="font-size: 10px;">Passbook</span>
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger ms-1"
                        style="font-size: 10px;">
                        <i class="fas fa-shield-alt me-1"></i>Ctrl+P Protected
                    </span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-success btn-sm px-3 fw-semibold d-none" id="btnSaveCustPay">
                    <i class="fas fa-save me-1"></i> Save Payment Sheet
                </button>

                <button type="button" class="btn btn-dark btn-sm px-3 fw-semibold d-none" id="btnPrintCustPay">
                    <i class="fas fa-print me-1"></i> Print PDF
                </button>
            </div>
        </div>

        <!-- A4 PREVIEW STAGE -->
        <div class="cp-preview-stage">
            <div id="custPaySheetContainer">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="fw-semibold text-dark">Loading Customer Payment Ledger...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================
             1. EXACT RECEIPT VOUCHER EDIT MODAL (FROM collect.blade.php)
             ============================================================ -->
    <datalist id="ceo_banks_list"></datalist>
    <div class="modal fade" id="editReceiptModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-primary border-3">
                <form id="editReceiptForm">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Update Receipt / Payment Record</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body bg-light">
                        <input type="hidden" id="edit_receipt_id" name="receipt_id">

                        <!-- Read-Only Info -->
                        <div class="row g-3 mb-3 pb-3 border-bottom">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-secondary">Company / Branch</label>
                                <input type="text" id="edit_company_name" class="form-control bg-white" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-secondary">Customer</label>
                                <input type="text" id="edit_customer_name"
                                    class="form-control bg-white fw-bold text-primary" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-secondary">Receipt Type</label>
                                <input type="text" id="edit_receipt_type" class="form-control bg-white fw-bold" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-secondary">Booking Number</label>
                                <input type="text" id="edit_booking_no" class="form-control bg-white" readonly>
                            </div>
                        </div>

                        <!-- Editable Fields -->
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-success">Amount Received (₹) <span
                                        class="text-danger">*</span></label>
                                <input type="number" id="edit_amount" name="amount"
                                    class="form-control fs-5 fw-bold border-success text-success" step="0.01" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-info">Receipt No.</label>
                                <input type="number" id="edit_receipt_no" name="receipt_no"
                                    class="form-control fw-bold border-info">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-info">Admission No.</label>
                                <input type="number" id="edit_admission_no" name="admission_no"
                                    class="form-control fw-bold border-info">
                            </div>
                            <div class="col-md-3" id="edit_passbook_container">
                                <label class="form-label small fw-bold text-warning">Passbook No.</label>
                                <input type="text" id="edit_passbook_no" name="passbook_no"
                                    class="form-control fw-bold border-warning">
                            </div>

                            <div class="col-md-3 mt-4">
                                <label class="form-label small fw-bold">Receipt Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" id="edit_receipt_date" name="receipt_date"
                                    class="form-control fw-bold" required>
                            </div>

                            <div class="col-md-3 mt-4">
                                <label class="form-label small fw-bold">Payment Mode <span
                                        class="text-danger">*</span></label>
                                <select id="edit_payment_mode" name="payment_mode"
                                    class="form-select fw-bold border-dark" required>
                                    <option value="Cash">Cash</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="NEFT">NEFT</option>
                                    <option value="RTGS">RTGS</option>
                                    <option value="IMPS">IMPS</option>
                                    <option value="UPI">UPI</option>
                                </select>
                            </div>

                            <div class="col-md-3 mt-4 sender-bank-details-edit d-none">
                                <label class="form-label small fw-bold" id="lbl_edit_sender_bank">Sender's Bank</label>
                                <input type="text" id="edit_sender_bank" name="sender_bank" class="form-control"
                                    autocomplete="off">
                            </div>

                            <div class="col-md-3 mt-4 bank-details-edit d-none">
                                <label class="form-label small fw-bold" id="lbl_edit_receiver_bank">Receiver's
                                    Bank</label>
                                <input type="text" id="edit_bank_name" name="bank_name" class="form-control"
                                    list="ceo_banks_list">
                            </div>

                            <div class="col-md-3 mt-4 bank-details-edit d-none">
                                <label class="form-label small fw-bold" id="lbl_edit_chq_no">Trxn / Cheque No.</label>
                                <input type="text" id="edit_chq_no" name="chq_no" class="form-control">
                            </div>
                            <div class="col-md-3 mt-4 bank-details-edit d-none">
                                <label class="form-label small fw-bold">Trxn Date</label>
                                <input type="date" id="edit_chq_date" name="chq_date" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-white border-top">
                        <button type="button" class="btn btn-outline-secondary fw-bold px-4"
                            data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary fw-bold px-5 shadow-sm" id="btnUpdateReceipt">
                            <i class="fas fa-save me-2"></i> Update Receipt Details
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ============================================================
             2. EXACT DEBIT VOUCHER EDIT MODAL (FROM dv_directory.blade.php)
             ============================================================ -->
    <div class="modal fade" id="voucherModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light border-bottom py-3">
                    <h5 class="modal-title fw-bold text-primary mb-0" id="modalTitle">
                        <i class="fas fa-edit me-2"></i>Edit Debit Voucher
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <form id="voucherForm" enctype="multipart/form-data" class="d-flex flex-column overflow-hidden">
                    @csrf
                    <div class="modal-body p-3 p-md-4" style="overflow-y: auto; position: relative;">
                        <input type="hidden" id="v_id" name="id">
                        <div class="row g-3">

                            <!-- Company -->
                            <div class="col-12 col-md-6 dv-select2-wrap">
                                <label class="small fw-bold text-secondary mb-1">Select Company *</label>
                                <select class="form-select select2-company" id="m_company_id" name="company_id"
                                    style="width: 100%;" required>
                                    <option value="">Select Company...</option>
                                </select>
                                <input type="hidden" id="hidden_company_id">
                            </div>

                            <!-- Branch -->
                            <div class="col-12 col-md-6">
                                <label class="small fw-bold text-secondary mb-1">Select Branch *</label>
                                <select class="form-select" id="m_branch_id" name="branch_id" disabled required>
                                    <option value="">Select Branch...</option>
                                </select>
                                <input type="hidden" id="hidden_branch_id">
                            </div>

                            <div class="col-6 col-md-3">
                                <label class="small fw-bold text-secondary mb-1">DV No *</label>
                                <input type="text" class="form-control fw-bold text-primary" id="m_dv_no"
                                    name="dv_no" required>
                                <small id="dv_no_error" class="text-danger fw-bold mt-1" style="display:none;"><i
                                        class="fas fa-times-circle"></i> Already Taken</small>
                                <small id="dv_no_success" class="text-success fw-bold mt-1" style="display:none;"><i
                                        class="fas fa-check-circle"></i> Available</small>
                            </div>

                            <div class="col-6 col-md-3">
                                <label class="small fw-bold text-secondary mb-1">Date *</label>
                                <input type="date" class="form-control" id="m_voucher_date" name="voucher_date"
                                    required>
                            </div>

                            <!-- Head of Account -->
                            <div class="col-12 col-md-6 dv-select2-wrap">
                                <label class="small fw-bold text-secondary mb-1">Head of Account *</label>
                                <select class="form-select select2-head-account" id="m_head_of_account"
                                    name="head_of_account" style="width: 100%;" required>
                                    <option value="">Select Head of Account...</option>
                                </select>
                                <div id="hoaDescriptionBox" class="dv-ledger-desc-box" style="display: none;"></div>
                            </div>

                            <!-- Child Ledger -->
                            <div class="col-12 col-md-6 dv-select2-wrap" id="childLedgerSection" style="display: none;">
                                <label class="small fw-bold text-info mb-1">Select Specific Ledger *</label>
                                <select class="form-select select2-child-ledger" id="m_tbl_ledger_id"
                                    name="tbl_ledger_id" style="width: 100%;">
                                    <option value="">Select Ledger...</option>
                                </select>
                                <div id="childLedgerDescriptionBox" class="dv-ledger-desc-box child-desc"
                                    style="display: none;"></div>
                            </div>

                            <!-- Paid To -->
                            <div class="col-12 col-md-6">
                                <label class="small fw-bold text-secondary mb-1">Paid To *</label>
                                <input list="paidToList" class="form-control" id="m_paid_to" name="paid_to"
                                    placeholder="Search Name..." autocomplete="off" required>
                                <datalist id="paidToList"></datalist>
                            </div>

                            <!-- Treated As -->
                            <div id="treatedAsSection" class="col-12 mt-1" style="display: none;">
                                <div class="p-2 px-3 bg-light border rounded-3">
                                    <label class="small fw-bold text-secondary d-block mb-2">
                                        <i class="fas fa-user-tag text-primary me-1"></i> This person should be treated as:
                                    </label>
                                    <div class="d-flex flex-wrap gap-1">
                                        @php
                                            $treatRoles = [
                                                'employee' => 'Employee',
                                                'member' => 'Member',
                                                'vendor' => 'Vendor',
                                                'landowner' => 'Landowner',
                                                'agent' => 'Agent',
                                                'customer' => 'Customer',
                                                'ceo' => 'CEO',
                                                'director' => 'Director',
                                            ];
                                        @endphp
                                        @foreach ($treatRoles as $rKey => $rLabel)
                                            <input type="radio" class="btn-check treated-as-radio" name="treated_as"
                                                id="treat_{{ $rKey }}" value="{{ $rKey }}"
                                                autocomplete="off">
                                            <label
                                                class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold"
                                                for="treat_{{ $rKey }}"
                                                style="font-size: 12px;">{{ $rLabel }}</label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <!-- Landowner & Agent Khesra Section -->
                            <div id="khesraSection" class="col-12 mb-1 bg-light p-3 rounded-3 border border-secondary"
                                style="display: none;">
                                <h6 class="fw-bold text-secondary mb-2" id="khesraSectionTitle"><i
                                        class="fas fa-map me-1"></i>Land Details</h6>
                                <input type="hidden" id="hidden_land_record_id" name="land_record_id">
                                <div class="row g-2">
                                    <div class="col-12 col-md-6" id="agentLandownerWrap" style="display: none;">
                                        <label class="small fw-bold text-primary">Select Landowner *</label>
                                        <select class="form-select form-select-sm" id="m_agent_landowner"
                                            name="agent_landowner_select">
                                            <option value="">Select Landowner...</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="small fw-bold">Select Khesra No. (New / Old)</label>
                                        <select class="form-select form-select-sm" id="m_khesra_no" name="khesra_no">
                                            <option value="">Select Khesra...</option>
                                        </select>
                                    </div>
                                </div>
                                <div id="landPaymentSummaryBox"
                                    class="row text-center mt-3 bg-white rounded-3 shadow-sm p-2 border mx-0"
                                    style="display: none;">
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block" id="landTotalLabel">Total Value</small>
                                        <span class="fw-bold text-dark small" id="disp_land_total">₹0.00</span>
                                    </div>
                                    <div class="col-4 border-start border-end">
                                        <small class="text-muted fw-bold d-block">Paid</small>
                                        <span class="fw-bold text-success small" id="disp_land_paid">₹0.00</span>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Remaining</small>
                                        <span class="fw-bold text-danger small" id="disp_land_remaining">₹0.00</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Vendor Section -->
                            <div id="vendorBillSection" class="col-12 mb-1 bg-light p-3 rounded-3 border border-warning"
                                style="display: none;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-warning-emphasis mb-0">
                                        <i class="fas fa-file-invoice-dollar me-1"></i> Vendor Bill &amp; Payment
                                    </h6>
                                    <small class="text-muted">FIFO Auto</small>
                                </div>
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-md-6">
                                        <label class="small fw-bold text-dark">New Bill / Payable Amount (₹)</label>
                                        <input type="number" step="0.01" min="0"
                                            class="form-control form-control-sm border-warning" id="m_vendor_new_bill"
                                            name="vendor_new_bill_amount" placeholder="Optional">
                                    </div>
                                </div>
                                <div id="vendorPaymentSummaryBox"
                                    class="row text-center mt-3 bg-white rounded-3 shadow-sm p-2 border mx-0">
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Total Bill</small>
                                        <span class="fw-bold text-dark small" id="disp_vendor_bill">₹0.00</span>
                                    </div>
                                    <div class="col-4 border-start border-end">
                                        <small class="text-muted fw-bold d-block">Paid</small>
                                        <span class="fw-bold text-success small" id="disp_vendor_paid">₹0.00</span>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Remaining</small>
                                        <span class="fw-bold text-danger small" id="disp_vendor_remaining">₹0.00</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Member Section -->
                            <div id="memberPaymentSection"
                                class="col-12 mb-1 bg-light p-3 rounded-3 border border-success" style="display: none;">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <h6 class="fw-bold text-success mb-0">
                                        <i class="fas fa-users me-1"></i> Associate Member Payment
                                    </h6>
                                    <div class="btn-group btn-group-sm" role="group" id="memberCommAdvToggle">
                                        <input type="radio" class="btn-check member-mode-radio"
                                            name="member_payment_mode_ui" id="mm_commission" value="commission"
                                            autocomplete="off">
                                        <label class="btn btn-outline-success fw-bold"
                                            for="mm_commission">Commission</label>
                                        <input type="radio" class="btn-check member-mode-radio"
                                            name="member_payment_mode_ui" id="mm_advance" value="advance"
                                            autocomplete="off">
                                        <label class="btn btn-outline-danger fw-bold" for="mm_advance">Advance</label>
                                    </div>
                                    <span class="badge bg-info text-dark fw-bold" id="memberSvBadge"
                                        style="display: none;">Site Visit (No TDS)</span>
                                    <span class="badge bg-warning text-dark fw-bold" id="memberTdsBadge"
                                        style="display: none;">TDS Payment</span>
                                </div>
                                <input type="hidden" id="m_member_payment_mode" name="member_payment_mode"
                                    value="">
                                <div class="row text-center bg-white rounded-3 shadow-sm p-2 border mx-0 mb-2"
                                    id="memberCommSummaryBox">
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Total Comm.</small>
                                        <span class="fw-bold text-dark small" id="disp_mem_comm_earned">₹0.00</span>
                                    </div>
                                    <div class="col-4 border-start border-end">
                                        <small class="text-muted fw-bold d-block">Paid</small>
                                        <span class="fw-bold text-success small" id="disp_mem_comm_paid">₹0.00</span>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Remaining</small>
                                        <span class="fw-bold text-primary small" id="disp_mem_comm_rem">₹0.00</span>
                                    </div>
                                </div>
                                <div class="row text-center bg-white rounded-3 shadow-sm p-2 border mx-0 mb-2"
                                    id="memberAdvSummaryBox">
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Advance</small>
                                        <span class="fw-bold text-dark small" id="disp_mem_adv_total">₹0.00</span>
                                    </div>
                                    <div class="col-4 border-start border-end">
                                        <small class="text-muted fw-bold d-block">Repaid</small>
                                        <span class="fw-bold text-success small" id="disp_mem_adv_paid">₹0.00</span>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Remaining</small>
                                        <span class="fw-bold text-danger small" id="disp_mem_adv_rem">₹0.00</span>
                                    </div>
                                </div>
                                <div id="memberCommissionInputs" class="row g-2 align-items-end mt-1"
                                    style="display: none;">
                                    <div class="col-12 col-md-5">
                                        <label class="small fw-bold text-danger">Advance Cut (₹)</label>
                                        <input type="number" step="0.01" min="0"
                                            class="form-control form-control-sm border-danger text-danger fw-bold"
                                            id="m_member_advance_cut" name="member_advance_cut" placeholder="0.00">
                                    </div>
                                    <div class="col-12 col-md-7">
                                        <div
                                            class="bg-white border rounded-2 px-2 py-1 small d-flex flex-wrap justify-content-between gap-2">
                                            <span>Settled: <strong class="text-primary"
                                                    id="disp_mem_settled">₹0.00</strong></span>
                                            <span>TDS (<span id="disp_mem_tds_pct">0</span>%): <strong
                                                    class="text-warning-emphasis"
                                                    id="disp_mem_tds_amt">₹0.00</strong></span>
                                            <span>Gross: <strong class="text-dark"
                                                    id="disp_mem_gross">₹0.00</strong></span>
                                        </div>
                                    </div>
                                </div>
                                <div id="memberAdvanceTdsPreview" class="mt-1" style="display: none;">
                                    <div
                                        class="bg-white border border-danger-subtle rounded-2 px-2 py-1 small d-flex flex-wrap justify-content-between gap-2">
                                        <span>Advance Paid: <strong class="text-danger"
                                                id="disp_mem_adv_paid_now">₹0.00</strong></span>
                                        <span>TDS (<span id="disp_mem_adv_tds_pct">0</span>%): <strong
                                                class="text-warning-emphasis"
                                                id="disp_mem_adv_tds_amt">₹0.00</strong></span>
                                        <span>Gross: <strong class="text-dark"
                                                id="disp_mem_adv_gross">₹0.00</strong></span>
                                    </div>
                                </div>
                                <div id="memberSiteVisitBox"
                                    class="row text-center bg-white rounded-3 shadow-sm p-2 border border-info mx-0"
                                    style="display: none;">
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Visits (<span
                                                id="disp_mem_sv_elig">0</span>)</small>
                                        <span class="fw-bold text-dark small" id="disp_mem_sv_total">₹0.00</span>
                                    </div>
                                    <div class="col-4 border-start border-end">
                                        <small class="text-muted fw-bold d-block">Paid</small>
                                        <span class="fw-bold text-success small" id="disp_mem_sv_paid_amt">₹0.00</span>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Remaining</small>
                                        <span class="fw-bold text-info small" id="disp_mem_sv_rem">₹0.00</span>
                                    </div>
                                </div>
                                <div id="memberTdsBox"
                                    class="row text-center bg-white rounded-3 shadow-sm p-2 border border-warning mx-0"
                                    style="display: none;">
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Total TDS</small>
                                        <span class="fw-bold text-dark small" id="disp_mem_tds_total">₹0.00</span>
                                    </div>
                                    <div class="col-4 border-start border-end">
                                        <small class="text-muted fw-bold d-block">Paid TDS</small>
                                        <span class="fw-bold text-success small" id="disp_mem_tds_paid">₹0.00</span>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Remaining TDS</small>
                                        <span class="fw-bold text-danger small" id="disp_mem_tds_rem">₹0.00</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Employee Section -->
                            <div id="employeePaymentSection"
                                class="col-12 mb-2 bg-light p-3 rounded-3 border border-primary" style="display: none;">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <h6 class="fw-bold text-primary mb-0">
                                        <i class="fas fa-user-tie me-1"></i> Employee Payment
                                    </h6>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <input type="radio" class="btn-check emp-mode-radio"
                                            name="employee_payment_mode_ui" id="em_salary" value="salary"
                                            autocomplete="off">
                                        <label class="btn btn-outline-warning text-dark fw-bold"
                                            for="em_salary">Salary</label>
                                        <input type="radio" class="btn-check emp-mode-radio"
                                            name="employee_payment_mode_ui" id="em_advance" value="advance"
                                            autocomplete="off">
                                        <label class="btn btn-outline-info text-dark fw-bold" for="em_advance">Advance /
                                            Loan</label>
                                        <input type="radio" class="btn-check emp-mode-radio"
                                            name="employee_payment_mode_ui" id="em_incentive" value="incentive"
                                            autocomplete="off">
                                        <label class="btn btn-outline-success fw-bold"
                                            for="em_incentive">Incentive</label>
                                    </div>
                                </div>
                                <input type="hidden" id="m_employee_payment_mode" name="employee_payment_mode"
                                    value="">
                                <div id="empLoanSummaryBox"
                                    class="row text-center mb-2 bg-white rounded-3 shadow-sm p-2 border mx-0 loanStatsBox">
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Total Loan</small>
                                        <span class="fw-bold text-dark small disp_total_loan">₹0.00</span>
                                    </div>
                                    <div class="col-4 border-start border-end">
                                        <small class="text-muted fw-bold d-block">Paid</small>
                                        <span class="fw-bold text-success small disp_paid_loan">₹0.00</span>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Remaining</small>
                                        <span class="fw-bold text-danger small disp_left_loan">₹0.00</span>
                                    </div>
                                </div>
                                <div id="empIncentiveSummaryBox"
                                    class="row text-center mb-2 bg-white rounded-3 shadow-sm p-2 border border-success mx-0"
                                    style="display: none;">
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Total Incentive</small>
                                        <span class="fw-bold text-dark small" id="disp_emp_inc_total">₹0.00</span>
                                    </div>
                                    <div class="col-4 border-start border-end">
                                        <small class="text-muted fw-bold d-block">Paid</small>
                                        <span class="fw-bold text-success small" id="disp_emp_inc_paid">₹0.00</span>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-muted fw-bold d-block">Remaining</small>
                                        <span class="fw-bold text-primary small" id="disp_emp_inc_rem">₹0.00</span>
                                    </div>
                                </div>
                                <div id="empSalaryPanel" style="display: none;">
                                    <div class="d-flex justify-content-end mb-2">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="toggle_old_salary"
                                                name="is_old_salary_entry" value="1">
                                            <label class="form-check-label small fw-bold text-dark"
                                                for="toggle_old_salary">Is it Old / Manual Entry?</label>
                                        </div>
                                    </div>
                                    <div class="row g-2" id="oldSalaryFields" style="display: none;">
                                        <div class="col-6 col-md-3">
                                            <label class="small fw-bold text-secondary">Salary Month *</label>
                                            <input type="month" class="form-control form-control-sm"
                                                id="m_salary_month" name="salary_month">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="small fw-bold text-secondary">Payable Salary (₹)</label>
                                            <input type="number" step="0.01" min="0"
                                                class="form-control form-control-sm border-success text-success fw-bold"
                                                id="m_payable_salary" name="payable_salary" placeholder="0.00">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="small fw-bold text-secondary">Loan / Adv Cut (₹)</label>
                                            <input type="number" step="0.01" min="0"
                                                class="form-control form-control-sm border-danger text-danger fw-bold"
                                                id="m_salary_cut_amount" name="salary_cut_amount" placeholder="0.00">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="small fw-bold text-success">Incentive Incl. (₹)</label>
                                            <input type="number" step="0.01" min="0"
                                                class="form-control form-control-sm border-success text-primary fw-bold"
                                                id="m_emp_salary_incentive" name="employee_salary_incentive_amount"
                                                placeholder="Optional">
                                        </div>
                                    </div>
                                    <div class="row g-2" id="defaultSalaryFields">
                                        <div class="col-6">
                                            <label class="small fw-bold">Select Month *</label>
                                            <input type="month" class="form-control form-control-sm"
                                                id="def_salary_month" name="salary_month_default">
                                        </div>
                                        <div class="col-6">
                                            <label class="small fw-bold">Left Amount (₹)</label>
                                            <input type="text" class="form-control form-control-sm text-danger fw-bold"
                                                id="def_salary_left_amount" readonly placeholder="0.00">
                                            <input type="hidden" id="hidden_salary_id" name="salary_id">
                                        </div>
                                    </div>
                                </div>
                                <div id="empIncentivePanel" class="row g-2 align-items-end mt-1" style="display: none;">
                                    <div class="col-12 col-md-6">
                                        <label class="small fw-bold text-dark">New Incentive Amount (₹)</label>
                                        <input type="number" step="0.01" min="0"
                                            class="form-control form-control-sm border-success" id="m_emp_new_incentive"
                                            name="employee_new_incentive_amount" placeholder="Optional">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="small fw-bold text-dark">Incentive Type</label>
                                        <select class="form-select form-select-sm border-success"
                                            id="m_emp_incentive_type_id" name="employee_incentive_type_id">
                                            <option value="1">General / Default</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- CUSTOMER PAYMENT REFUND PENALTY / FINE SECTION -->
                            <input type="hidden" name="refund_penalty_submitted" value="1">
                            <div id="customerRefundPenaltySection"
                                class="col-12 mb-1 bg-light p-3 rounded-3 border border-danger"
                                style="display: none;">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <h6 class="fw-bold text-danger mb-0">
                                        <i class="fas fa-exclamation-triangle me-1"></i> Customer Refund Penalty / Fine
                                    </h6>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="toggle_refund_penalty"
                                            name="has_refund_penalty" value="1">
                                        <label class="form-check-label small fw-bold text-dark"
                                            for="toggle_refund_penalty">Any Penalty / Fine?</label>
                                    </div>
                                </div>

                                <div id="refundPenaltyFields" class="row g-2 mt-2" style="display: none;">
                                    <div class="col-6">
                                        <label class="small fw-bold text-secondary mb-1">Penalty (%)</label>
                                        <input type="number" step="0.01" min="0" max="100"
                                            class="form-control form-control-sm border-danger"
                                            id="m_penalty_percent" name="penalty_percent"
                                            placeholder="Enter Penalty %">
                                    </div>
                                    <div class="col-6">
                                        <label class="small fw-bold text-secondary mb-1">Penalty Amount (₹)</label>
                                        <input type="number" step="0.01" min="0"
                                            class="form-control form-control-sm border-danger fw-bold text-danger"
                                            id="m_penalty_amount" name="penalty_amount"
                                            placeholder="Enter Penalty Amount">
                                    </div>
                                </div>
                            </div>

                            <!-- Amount & Words -->
                            <div class="col-12 col-md-4">
                                <label class="small fw-bold text-secondary mb-1">Amount</label>
                                <input type="number" step="0.01" class="form-control fw-bold" id="m_amount"
                                    name="amount" oninput="convertToWords(this.value)">
                            </div>
                            <div class="col-12 col-md-8">
                                <label class="small fw-bold text-secondary mb-1">Amount in Words</label>
                                <input type="text" class="form-control bg-light" id="m_amount_words"
                                    name="amount_words" readonly>
                            </div>

                            <!-- Payment Mode -->
                            <div class="col-12">
                                <label class="small fw-bold text-secondary mb-1">Payment Mode</label>
                                <select class="form-select border-primary fw-bold" id="m_payment_mode"
                                    name="payment_mode" onchange="togglePaymentFields()">
                                    <option value="Cash">Cash</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                </select>
                            </div>

                            <!-- Bank Transfer Details -->
                            <div id="bankTransferSection" style="display: none;"
                                class="col-12 mt-2 bg-info-subtle p-3 rounded-3 border border-info">
                                <h6 class="fw-bold text-primary mb-2"><i class="fas fa-university me-1"></i> Receiver's
                                    Bank Details</h6>
                                <div class="row g-2">
                                    <div class="col-12 mb-1">
                                        <label class="small fw-bold text-primary">Select Receiver's Bank (Last 4
                                            Digits)</label>
                                        <select class="form-select form-select-sm border-primary"
                                            id="bt_receiver_bank_select">
                                            <option value="">-- Select Bank Account --</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="small fw-bold">Bank Name</label>
                                        <input type="text" class="form-control form-control-sm bg-white"
                                            id="bt_bank_name" name="bank_name">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="small fw-bold">Account No.</label>
                                        <input type="text" class="form-control form-control-sm bg-white"
                                            id="bt_account_no" name="account_no">
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <label class="small fw-bold">IFSC Code</label>
                                        <input type="text" class="form-control form-control-sm bg-white"
                                            id="bt_ifsc_code" name="ifsc_code">
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <label class="small fw-bold">Branch</label>
                                        <input type="text" class="form-control form-control-sm bg-white"
                                            id="bt_branch" name="bank_branch">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="small fw-bold">A/c Type</label>
                                        <input type="text" class="form-control form-control-sm bg-white"
                                            id="bt_account_type" name="account_type">
                                    </div>
                                </div>
                                <hr class="my-2 border-info">
                                <h6 class="fw-bold text-primary mb-2 mt-0"><i class="fas fa-exchange-alt me-1"></i>
                                    Transaction Details</h6>
                                <div class="row g-2">
                                    <div class="col-12 col-md-6">
                                        <label class="small fw-bold">Sender's Bank (Company Bank)</label>
                                        <input list="senderBankList" class="form-control form-control-sm"
                                            id="bt_sender_bank" name="sender_bank" placeholder="Select Company Bank..."
                                            autocomplete="off">
                                        <datalist id="senderBankList"></datalist>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="small fw-bold">Tr. Type</label>
                                        <select class="form-select form-select-sm" id="bt_type" name="type">
                                            <option value="NEFT/RTGS">NEFT/RTGS</option>
                                            <option value="IMPS/UPI">IMPS/UPI</option>
                                            <option value="DEMAND DRAFT(DD)">DEMAND DRAFT(DD)</option>
                                            <option value="CHEQUE">CHEQUE</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="small fw-bold" id="lbl_bt_tr_id">Tr. ID / UTR No.</label>
                                        <input type="text" class="form-control form-control-sm" id="bt_utr"
                                            name="transaction_id" placeholder="Enter Tr. ID / UTR No.">
                                    </div>
                                    <div class="col-6">
                                        <label class="small fw-bold" id="lbl_bt_tr_date">Tr. Date</label>
                                        <input type="date" class="form-control form-control-sm" id="bt_date"
                                            name="bank_date">
                                    </div>
                                </div>
                            </div>

                            <!-- Narration -->
                            <div class="col-12 mt-2">
                                <label class="form-label small fw-bold text-secondary mb-1">Narration / Detailed
                                    Description <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="m_narration" name="narration" rows="3"
                                    placeholder="Write description here..." required></textarea>
                                <div class="d-flex justify-content-end mt-1">
                                    <small class="fw-bold text-muted" style="font-size: 11px;">
                                        Characters: <span id="char_count" class="text-primary">0</span>
                                    </small>
                                </div>
                            </div>

                            <!-- Signatories -->
                            <div class="col-12 col-md-6 dv-sig-wrap">
                                <label class="small fw-bold text-secondary mb-1">Approved By *</label>
                                <select class="form-select" id="m_approved_by" name="approved_by" required>
                                    <option value="">Select Approver...</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6 dv-sig-wrap">
                                <label class="small fw-bold text-secondary mb-1">Authorized Signatory *</label>
                                <select class="form-select" id="m_authorized_signatory" name="authorized_signatory"
                                    required>
                                    <option value="">Select Signatory...</option>
                                </select>
                            </div>

                            <!-- Proofs -->
                            <div class="col-12 mt-2">
                                <label class="small fw-bold text-secondary mb-1 d-block">
                                    <i class="fas fa-paperclip me-1"></i> Attach Proof (Optional - Image, PDF, DOCX, XLSX)
                                </label>
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold"
                                        onclick="$('#m_proofs').click()">
                                        <i class="fas fa-folder-open me-1"></i> Choose Files
                                    </button>
                                    <input type="file" class="d-none" id="m_proofs" multiple
                                        accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.csv">

                                    <button type="button" class="btn btn-sm btn-outline-success fw-semibold"
                                        onclick="openDirectCameraModal()">
                                        <i class="fas fa-camera me-1"></i> Take Photo
                                    </button>
                                    <input type="file" class="d-none" id="m_proof_camera" accept="image/*"
                                        capture="environment">
                                </div>
                                <div id="proofPreviewContainer" class="d-flex flex-wrap gap-2 mt-2"></div>
                            </div>

                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top py-2 px-3">
                        <button type="button" class="btn btn-secondary btn-sm px-3 fw-semibold"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold" id="saveBtn">Update
                            Voucher</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- DIRECT LIVE CAMERA MODAL FOR DV PROOFS -->
    <div class="modal fade" id="dvCameraModal" tabindex="-1" data-bs-backdrop="static" style="z-index: 1085;">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg bg-dark">
                <div class="modal-header bg-dark text-white py-2 border-secondary">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-camera me-2"></i>Take Photo</h6>
                    <button type="button" class="btn-close btn-close-white" onclick="closeDirectCameraModal()"></button>
                </div>
                <div class="modal-body p-2 bg-black text-center d-flex align-items-center justify-content-center">
                    <video id="dvCameraVideo" autoplay playsinline muted
                        style="width: 100%; max-height: 70vh; border-radius: 8px; background: #000; object-fit: cover;"></video>
                    <canvas id="dvCameraCanvas" class="d-none"></canvas>
                </div>
                <div class="modal-footer justify-content-between py-2 bg-dark border-top border-secondary">
                    <button type="button" class="btn btn-sm btn-outline-light" id="btnSwitchDvCamera"
                        onclick="switchDirectCamera()">
                        <i class="fas fa-sync-alt me-1"></i> Switch
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-secondary"
                            onclick="closeDirectCameraModal()">Cancel</button>
                        <button type="button" class="btn btn-sm btn-success fw-bold px-3"
                            onclick="captureDirectCameraPhoto()">
                            <i class="fas fa-camera me-1"></i> Capture
                        </button>
                    </div>
                </div>
            </div>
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

            function debounce(func, delay = 400) {
                let timer;
                return function(...args) {
                    clearTimeout(timer);
                    timer = setTimeout(() => func.apply(this, args), delay);
                };
            }

            // ========================================================
            // STRICT PRINT RESTRICTION (Ctrl+P / Win+P / Cmd+P -> RED ALERT)
            // ========================================================
            let printAlertOpen = false;

            function triggerPrintBlockedRedAlert() {
                if (printAlertOpen) return;
                printAlertOpen = true;

                Swal.fire({
                    icon: 'error',
                    title: '<span class="text-danger fw-bold">Print Restricted!</span>',
                    html: `
                        <div class="alert alert-danger border-danger mb-0 text-start small">
                            <strong><i class="fas fa-ban me-1"></i>Direct Printing Blocked (Ctrl+P / Win+P):</strong><br>
                            Is view page par browser shortcut se direct print karna strictly restricted hai.
                            Agar aapke paas print permission hai, toh kripya upar diye gaye <strong>Print PDF</strong> button ka hi use karein.
                        </div>
                    `,
                    confirmButtonColor: '#dc2626',
                    confirmButtonText: 'Understood',
                    allowOutsideClick: false
                }).then(() => {
                    printAlertOpen = false;
                });
            }

            window.addEventListener('keydown', function(e) {
                const keyLower = (e.key || '').toLowerCase();
                const isPrintCombo = (keyLower === 'p' || e.keyCode === 80) && (e.ctrlKey || e.metaKey);

                if (isPrintCombo) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    triggerPrintBlockedRedAlert();
                    return false;
                }
            }, true);

            window.print = function() {
                triggerPrintBlockedRedAlert();
            };

            window.addEventListener('beforeprint', function(e) {
                e.preventDefault();
                triggerPrintBlockedRedAlert();
            });

            // ========================================================
            // LOAD & REFRESH PAYMENT SHEET (SAVED OR DRAFT)
            // ========================================================
            const urlParams = new URLSearchParams(window.location.search);
            let savedRecordId = urlParams.get('id') ? Number(urlParams.get('id')) : null;
            const mode = urlParams.get('mode') || (savedRecordId ? 'saved' : 'draft');

            let currentPayload = null;
            let userPerms = {};

            $('#btnBackToCustPay').on('click', function() {
                window.location.href = `/${portalPrefix}/cust-pay`;
            });

            function renderCurrentSheet() {
                if (!userPerms.can_view) {
                    $('#custPaySheetContainer').html(
                        '<div class="alert alert-danger">Unauthorized! You do not have permission to view Customer Payment Sheets.</div>'
                    );
                    return;
                }

                if (savedRecordId) {
                    $.get(`/api/v1/cust-pay/${savedRecordId}`, function(res) {
                        if (res.status === 'success' && res.html) {
                            currentPayload = res.record;
                            const doc = res.document || {};
                            $('#stickyCustTitle').text(doc.customer?.name || `Payment Sheet #${savedRecordId}`);
                            $('#stickyPbBadge').text('PB: ' + (doc.property?.passbook_no || '-'));
                            $('#custPaySheetContainer').html(res.html);

                            if (userPerms.can_print) {
                                $('#btnPrintCustPay').removeClass('d-none');
                            }
                        }
                    }).fail(xhr => {
                        $('#custPaySheetContainer').html(
                            `<div class="alert alert-danger">${xhr.responseJSON?.message || 'Unable to load payment sheet.'}</div>`
                        );
                    });
                } else if (mode === 'draft') {
                    const rawDraft = sessionStorage.getItem('cust_pay_draft');
                    if (!rawDraft) {
                        Swal.fire('No Selection Found', 'Please select a customer first.', 'warning').then(() => {
                            window.location.href = `/${portalPrefix}/cust-pay`;
                        });
                        return;
                    }

                    currentPayload = JSON.parse(rawDraft);
                    $('#btnSaveCustPay').removeClass('d-none');
                    if (userPerms.can_print) {
                        $('#btnPrintCustPay').removeClass('d-none');
                    }

                    $.post('/api/v1/cust-pay/preview-data', currentPayload, function(res) {
                        if (res.status === 'success' && res.html) {
                            const doc = res.data || {};
                            $('#stickyCustTitle').text(doc.customer?.name || 'Customer Payment Sheet');
                            $('#stickyPbBadge').text('PB: ' + (doc.property?.passbook_no || '-'));
                            $('#custPaySheetContainer').html(res.html);
                        } else {
                            $('#custPaySheetContainer').html(
                                '<div class="alert alert-danger">Failed to load payment sheet preview.</div>'
                            );
                        }
                    }).fail(xhr => {
                        $('#custPaySheetContainer').html(
                            `<div class="alert alert-danger">${xhr.responseJSON?.message || 'Error generating preview.'}</div>`
                        );
                    });
                }
            }

            function loadContextAndSheet() {
                $.get('/api/v1/cust-pay/init-context', function(ctxRes) {
                    if (ctxRes.status === 'success') {
                        userPerms = ctxRes.data.permissions || {};
                    }
                    renderCurrentSheet();

                    if (userPerms.can_edit_vouchers) {
                        initVoucherEditModalsOnce();
                    }
                });
            }

            function saveSheet(onSaved = null) {
                if (!currentPayload) return;

                Swal.fire({
                    title: 'Saving Payment Sheet...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.post('/api/v1/cust-pay', currentPayload, function(res) {
                    Swal.close();
                    if (res.status === 'success') {
                        savedRecordId = res.data?.id || savedRecordId;
                        sessionStorage.removeItem('cust_pay_draft');
                        $('#btnSaveCustPay').addClass('d-none');

                        window.history.replaceState({}, '',
                            `/${portalPrefix}/cust-pay/view?id=${savedRecordId}`);

                        if (typeof onSaved === 'function') {
                            onSaved(savedRecordId);
                        } else {
                            Swal.fire('Saved!', res.message || 'Customer Payment Sheet saved.', 'success');
                        }
                    } else {
                        Swal.fire('Error', res.message || 'Failed to save.', 'error');
                    }
                }).fail(xhr => {
                    Swal.close();
                    Swal.fire('Error', xhr.responseJSON?.message || 'Save failed.', 'error');
                });
            }

            $('#btnSaveCustPay').on('click', () => saveSheet());

            $('#btnPrintCustPay').on('click', function() {
                const triggerPrint = function(idToPrint) {
                    const token = encodeURIComponent(getAuthToken());
                    window.open(`/${portalPrefix}/cust-pay/print/${idToPrint}?token=${token}`, '_blank');
                };

                if (savedRecordId && $('#btnSaveCustPay').hasClass('d-none')) {
                    triggerPrint(savedRecordId);
                } else {
                    saveSheet(newId => triggerPrint(newId));
                }
            });

            // ========================================================
            // CLICK HANDLER ON RECEIPT NO / DV NO IN LEDGER TABLE
            // ========================================================
            $(document).on('click', '.cp-voucher-edit-link', function() {
                if (!userPerms.can_edit_vouchers) {
                    return Swal.fire('Unauthorized',
                        'Only Admin, CEO, Directors or Privileged Employees can edit vouchers.', 'error');
                }
                const vType = $(this).data('voucher-type');
                const vId = Number($(this).data('voucher-id'));
                if (!vId) return;

                initVoucherEditModalsOnce();

                if (vType === 'debit') {
                    window.editVoucher(vId);
                } else {
                    window.editReceipt(vId);
                }
            });

            // ========================================================
            // EXACT RECEIPT & DEBIT VOUCHER EDIT MODALS ENGINE
            // ========================================================
            let editModalsInitialized = false;

            function initVoucherEditModalsOnce() {
                if (editModalsInitialized) return;
                editModalsInitialized = true;

                // 1. Load CEO Banks for Receipt Edit Modal
                $.get('/api/v1/bank-details/ceo-banks?member_id=CEO-01', function(res) {
                    if (res && res.status === 'success' && Array.isArray(res.data)) {
                        let options = '';
                        res.data.forEach(b => {
                            options += `<option value="${b.bank_name}">`;
                        });
                        $('#ceo_banks_list').html(options);
                    }
                });

                // 2. Load Active Companies & Incentive Types for DV Edit Modal
                $.get('/api/v1/get-active-companies', function(res) {
                    let opts = '<option value="">Select Company...</option>';
                    if (res && res.data) {
                        res.data.forEach(c => {
                            opts += `<option value="${c.id}">${c.company_name}</option>`;
                        });
                    }
                    $('#m_company_id').html(opts);
                });

                $.get('/api/v1/incentive-types/active', function(res) {
                    if (res && res.status === 'success' && Array.isArray(res.data) && res.data.length > 0) {
                        let opts = '';
                        res.data.forEach(t => {
                            opts += `<option value="${t.id}">${t.name}</option>`;
                        });
                        $('#m_emp_incentive_type_id').html(opts);
                    }
                });

                // 3. Init Select2 inside #voucherModal
                const $modalBodyParent = $('#voucherModal .modal-body');
                window.dvHoaDescMap = {};
                window.dvChildDescMap = {};

                window.renderLedgerDescBox = function(selector, desc) {
                    let text = (desc || '').trim();
                    let $box = $(selector);
                    if (!text) {
                        $box.hide().empty();
                        return;
                    }
                    $box.html('<i class="fas fa-info-circle me-1 text-primary"></i><span></span>');
                    $box.find('span').text(text);
                    $box.stop(true, true).fadeIn(120);
                };

                function formatLedgerOptionWithDesc(item) {
                    if (!item.id) return item.text;
                    let desc = item.description;
                    if (desc === undefined && item.element) {
                        desc = $(item.element).attr('data-desc') || '';
                    }
                    desc = (desc || '').trim();
                    let $el = $('<div class="dv-s2-opt"></div>').text(item.text);
                    if (desc) $el.attr('data-desc', desc);
                    return $el;
                }

                if (!$('#dvLedgerHoverTooltip').length) {
                    $('body').append('<div id="dvLedgerHoverTooltip" class="dv-ledger-hover-tooltip"></div>');
                }

                function positionLedgerHoverTooltip(e) {
                    let $tip = $('#dvLedgerHoverTooltip');
                    if (!$tip.is(':visible')) return;
                    let pad = 14;
                    let left = e.clientX + pad;
                    let top = e.clientY + pad;
                    if (left + $tip.outerWidth() > $(window).width() - 10) left = Math.max(10, e.clientX - $tip
                        .outerWidth() - pad);
                    if (top + $tip.outerHeight() > $(window).height() - 10) top = Math.max(10, e.clientY - $tip
                        .outerHeight() - pad);
                    $tip.css({
                        left: left + 'px',
                        top: top + 'px'
                    });
                }

                $(document)
                    .on('mouseenter', '.select2-results__option', function(e) {
                        let desc = ($(this).find('.dv-s2-opt').attr('data-desc') || '').trim();
                        if (!desc) return $('#dvLedgerHoverTooltip').hide();
                        let $tip = $('#dvLedgerHoverTooltip');
                        $tip.html(
                            '<div class="fw-bold text-primary mb-1" style="font-size:11px; text-transform:uppercase;"><i class="fas fa-info-circle me-1"></i>Description</div><div></div>'
                            );
                        $tip.find('div:last').text(desc);
                        $tip.show();
                        positionLedgerHoverTooltip(e);
                    })
                    .on('mousemove', '.select2-results__option', positionLedgerHoverTooltip)
                    .on('mouseleave', '.select2-results__option', () => $('#dvLedgerHoverTooltip').hide());

                $(document).on('select2:close select2:select', '#m_head_of_account, #m_tbl_ledger_id', () => $(
                    '#dvLedgerHoverTooltip').hide());

                if ($.fn.select2) {
                    $('.select2-company').select2({
                        dropdownParent: $modalBodyParent,
                        placeholder: 'Select Company...',
                        allowClear: true,
                        width: '100%'
                    });

                    $('.select2-child-ledger').select2({
                        dropdownParent: $modalBodyParent,
                        placeholder: 'Select Ledger...',
                        allowClear: true,
                        width: '100%',
                        templateResult: formatLedgerOptionWithDesc
                    });

                    $('.select2-head-account').select2({
                        dropdownParent: $modalBodyParent,
                        placeholder: 'Select Head of Account...',
                        allowClear: true,
                        width: '100%',
                        minimumInputLength: 0,
                        templateResult: formatLedgerOptionWithDesc,
                        ajax: {
                            url: '/api/v1/debit_vouchers/search-ledgers',
                            dataType: 'json',
                            delay: 200,
                            data: ({
                                term = ''
                            }) => ({
                                q: term.trim(),
                                branch_id: $('#hidden_branch_id').val(),
                                company_id: $('#hidden_company_id').val()
                            }),
                            processResults: ({
                                data = []
                            }) => ({
                                results: data.map(({
                                    ledger_name,
                                    ledger_code,
                                    description
                                }) => {
                                    const label = `${ledger_name} (${ledger_code})`;
                                    const desc = (description || '').trim();
                                    window.dvHoaDescMap[label] = desc;
                                    return {
                                        id: label,
                                        text: label,
                                        description: desc
                                    };
                                })
                            }),
                            cache: true
                        }
                    });
                }
            }

            // ========================================================
            // A. RECEIPT VOUCHER EDIT MODAL HANDLERS (EXACT MATCH)
            // ========================================================
            window.editReceipt = function(id) {
                $.get(`/api/v1/payments/${id}`, function(res) {
                    if (res.status === 'success' && res.data) {
                        let d = res.data;

                        $('#edit_receipt_id').val(d.id);
                        $('#edit_company_name').val(d.company ? d.company.company_name : 'N/A');
                        $('#edit_customer_name').val(d.booking?.customer?.customer_name || d.customer
                            ?.customer_name || 'N/A');
                        $('#edit_receipt_type').val(d.receipt_type || 'N/A');
                        $('#edit_booking_no').val(d.booking ? d.booking.booking_number : 'N/A');

                        $('#edit_amount').val(d.amount);
                        $('#edit_receipt_no').val(d.receipt_no);
                        $('#edit_admission_no').val(d.admission_no);
                        $('#edit_receipt_date').val(d.receipt_date);

                        $('#edit_passbook_container').show();
                        $('#edit_passbook_no').val(d.passbook_no || d.booking?.passbook_no || '');

                        $('#edit_payment_mode').val(d.payment_mode).trigger('change');

                        setTimeout(() => {
                            $('#edit_sender_bank').val(d.sender_bank || '');
                            $('#edit_bank_name').val(d.bank_name || '');
                            $('#edit_chq_no').val(d.chq_no || '');
                            $('#edit_chq_date').val(d.chq_date || '');
                        }, 50);

                        bootstrap.Modal.getOrCreateInstance(document.getElementById('editReceiptModal'))
                            .show();
                    } else {
                        Swal.fire('Error', 'Unable to fetch receipt data.', 'error');
                    }
                }).fail(xhr => {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Unable to load receipt.', 'error');
                });
            };

            $(document).on('change', '#edit_payment_mode', function() {
                let modeVal = $(this).val();
                if (modeVal === 'Cash') {
                    $('.bank-details-edit, .sender-bank-details-edit').addClass('d-none').hide();
                    $('.bank-details-edit input, .sender-bank-details-edit input').prop('required', false).val(
                        '');
                } else {
                    $('.bank-details-edit, .sender-bank-details-edit').removeClass('d-none').show();
                    if (modeVal === 'Cheque') {
                        $('#lbl_edit_sender_bank').text("Cheque's Bank");
                        $('#lbl_edit_chq_no').text('Cheque No.');
                    } else {
                        $('#lbl_edit_sender_bank').text("Sender's Bank");
                        $('#lbl_edit_chq_no').text('Trxn No.');
                    }
                }
            });

            $('#editReceiptForm').on('submit', function(e) {
                e.preventDefault();
                let id = $('#edit_receipt_id').val();
                let btn = $('#btnUpdateReceipt');
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Updating...');

                $.ajax({
                    url: `/api/v1/payments/update/${id}`,
                    type: 'PUT',
                    data: $(this).serialize(),
                    success: function(res) {
                        if (res.status === 'success') {
                            bootstrap.Modal.getOrCreateInstance(document.getElementById(
                                'editReceiptModal')).hide();
                            Swal.fire('Updated!', res.message, 'success');
                            renderCurrentSheet();
                        } else {
                            Swal.fire('Error', res.message || 'Update failed.', 'error');
                        }
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON?.message || 'Update failed.', 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(
                            '<i class="fas fa-save me-2"></i> Update Receipt Details');
                    }
                });
            });

            // ========================================================
            // B. DEBIT VOUCHER EDIT MODAL HANDLERS (EXACT MATCH)
            // ========================================================
            window.currentKhesraList = [];
            window.agentLandownersList = [];
            window.selectedProofFiles = [];
            let receiverBanksCache = [];

            window.fetchSignatories = function(compId, branchId, selectedAppr = '', selectedAuth = '') {
                let url =
                    `/api/v1/signatory-master/hierarchies?module=debit_voucher&company_id=${compId}&branch_id=${branchId || 'HO'}`;

                $.get(url, function(hierarchyRes) {
                    let apprOptions = '<option value="">Select Approver...</option>';
                    let authOptions = '<option value="">Select Signatory...</option>';
                    let addedAppr = new Set();
                    let addedAuth = new Set();

                    (hierarchyRes.data || []).forEach(m => {
                        if (m.target_role === 'approved_by' && !addedAppr.has(m.target_person_id)) {
                            apprOptions +=
                                `<option value="${m.target_person_id}">${m.target_person_name} (${m.target_person_id})</option>`;
                            addedAppr.add(m.target_person_id);
                        } else if (m.target_role === 'authorized_signatory' && !addedAuth.has(m
                                .target_person_id)) {
                            authOptions +=
                                `<option value="${m.target_person_id}">${m.target_person_name} (${m.target_person_id})</option>`;
                            addedAuth.add(m.target_person_id);
                        }
                    });

                    let $appr = $('#m_approved_by');
                    let $auth = $('#m_authorized_signatory');
                    let $apprWrap = $appr.closest('.dv-sig-wrap');
                    let $authWrap = $auth.closest('.dv-sig-wrap');

                    $appr.html(apprOptions);
                    $auth.html(authOptions);

                    if (selectedAppr) {
                        if ($appr.find(`option[value='${selectedAppr}']`).length === 0) {
                            $appr.append(`<option value="${selectedAppr}">${selectedAppr}</option>`);
                            addedAppr.add(selectedAppr);
                        }
                        $appr.val(selectedAppr);
                    }
                    if (selectedAuth) {
                        if ($auth.find(`option[value='${selectedAuth}']`).length === 0) {
                            $auth.append(`<option value="${selectedAuth}">${selectedAuth}</option>`);
                            addedAuth.add(selectedAuth);
                        }
                        $auth.val(selectedAuth);
                    }

                    if (addedAppr.size === 1) {
                        $appr.val(Array.from(addedAppr)[0]).prop('required', false);
                        $apprWrap.addClass('d-none');
                    } else {
                        $apprWrap.removeClass('d-none');
                        $appr.prop('required', true);
                    }

                    if (addedAuth.size === 1) {
                        $auth.val(Array.from(addedAuth)[0]).prop('required', false);
                        $authWrap.addClass('d-none');
                    } else {
                        $authWrap.removeClass('d-none');
                        $auth.prop('required', true);
                    }
                });
            };

            window.clearBankDetails = function() {
                receiverBanksCache = [];
                $('#bt_receiver_bank_select').html('<option value="">-- Select Bank Account --</option>');
                $('#bt_bank_name, #bt_account_no, #bt_ifsc_code, #bt_branch, #bt_account_type').val('');
            };

            window.fetchReceiverBankDetails = function(memberId) {
                $.get(`/api/v1/get-member-bank?member_id=${encodeURIComponent(memberId)}`, function(res) {
                    receiverBanksCache = [];
                    if (res.status === 'success' && Array.isArray(res.data) && res.data.length > 0) {
                        receiverBanksCache = res.data;
                        let opts = '<option value="">-- Select Bank Account --</option>';
                        res.data.forEach((b, idx) => {
                            let cleanAcc = (b.account_no || '').replace(/\s+/g, '');
                            let last4 = cleanAcc.length >= 4 ? cleanAcc.slice(-4) : cleanAcc;
                            opts += `<option value="${idx}">****${last4}</option>`;
                        });
                        $('#bt_receiver_bank_select').html(opts);
                        if (res.data.length === 1) $('#bt_receiver_bank_select').val('0').trigger('change');
                    } else {
                        clearBankDetails();
                    }
                }).fail(() => clearBankDetails());
            };

            $(document).on('change', '#bt_receiver_bank_select', function() {
                let idx = $(this).val();
                if (idx !== '' && receiverBanksCache[idx]) {
                    let b = receiverBanksCache[idx];
                    $('#bt_bank_name').val(b.bank_name || '');
                    $('#bt_account_no').val(b.account_no || '');
                    $('#bt_ifsc_code').val(b.ifsc_code || '');
                    $('#bt_branch').val(b.branch || '');
                    $('#bt_account_type').val(b.account_type || '');
                }
            });

            window.fetchSenderBank = function() {
                $.get('/api/v1/get-sender-bank', function(res) {
                    if (res.status === 'success' && Array.isArray(res.data)) {
                        let options = '';
                        res.data.forEach(item => {
                            options +=
                                `<option value="${item.display_name}" data-acc="${item.full_account_no}">`;
                        });
                        $('#senderBankList').html(options);
                    }
                });
            };

            window.togglePaymentFields = function() {
                let pm = $('#m_payment_mode').val();
                $('#bankTransferSection').hide();
                $('#bankTransferSection input, #bankTransferSection select').prop('disabled', true);
                if (pm === 'Bank Transfer') {
                    $('#bankTransferSection').show();
                    $('#bankTransferSection input, #bankTransferSection select').prop('disabled', false);
                    fetchSenderBank();
                }
            };

            function updateBankTrTypeLabels() {
                let trType = ($('#bt_type').val() || '').toUpperCase();
                if (trType === 'CHEQUE') {
                    $('#lbl_bt_tr_id').text('Cheque No.');
                    $('#lbl_bt_tr_date').text('Cheque Date');
                    $('#bt_utr').attr('placeholder', 'Enter Cheque No.');
                } else {
                    $('#lbl_bt_tr_id').text('Tr. ID / UTR No.');
                    $('#lbl_bt_tr_date').text('Tr. Date');
                    $('#bt_utr').attr('placeholder', 'Enter Tr. ID / UTR No.');
                }
            }
            $(document).on('change', '#bt_type', updateBankTrTypeLabels);

            window.convertToWords = function(amount) {
                if (!amount || amount == 0) {
                    $('#m_amount_words').val('');
                    return;
                }
                const a = ['', 'One ', 'Two ', 'Three ', 'Four ', 'Five ', 'Six ', 'Seven ', 'Eight ', 'Nine ',
                    'Ten ',
                    'Eleven ', 'Twelve ', 'Thirteen ', 'Fourteen ', 'Fifteen ', 'Sixteen ', 'Seventeen ',
                    'Eighteen ', 'Nineteen '
                ];
                const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
                const inWords = (num) => {
                    if ((num = num.toString()).length > 9) return 'overflow';
                    let n = ('000000000' + num).substr(-9).match(/^(\d{2})(\d{2})(\d{2})(\d{1})(\d{2})$/);
                    if (!n) return '';
                    let str = '';
                    str += (n[1] != 0) ? (a[Number(n[1])] || b[n[1][0]] + ' ' + a[n[1][1]]) + 'Crore ' : '';
                    str += (n[2] != 0) ? (a[Number(n[2])] || b[n[2][0]] + ' ' + a[n[2][1]]) + 'Lakh ' : '';
                    str += (n[3] != 0) ? (a[Number(n[3])] || b[n[3][0]] + ' ' + a[n[3][1]]) + 'Thousand ' : '';
                    str += (n[4] != 0) ? (a[Number(n[4])] || b[n[4][0]] + ' ' + a[n[4][1]]) + 'Hundred ' : '';
                    str += (n[5] != 0) ? ((str != '') ? 'and ' : '') + (a[Number(n[5])] || b[n[5][0]] + ' ' + a[
                        n[5][1]]) : '';
                    return str + 'Rupees Only';
                };
                $('#m_amount_words').val(inWords(Math.floor(amount)));
            };

            function resetLandSummary() {
                $('#hidden_land_record_id').val('');
                $('#landPaymentSummaryBox').hide().data({
                    'base-total': 0,
                    'base-paid': 0,
                    'base-rem': 0
                });
                $('#disp_land_total, #disp_land_paid, #disp_land_remaining').text('₹0.00');
            }

            window.updateLiveLandMath = function() {
                if (!$('#landPaymentSummaryBox').is(':visible')) return;
                let baseTotal = parseFloat($('#landPaymentSummaryBox').data('base-total')) || 0;
                let basePaid = parseFloat($('#landPaymentSummaryBox').data('base-paid')) || 0;
                let baseRem = parseFloat($('#landPaymentSummaryBox').data('base-rem')) || 0;
                let amount = parseFloat($('#m_amount').val()) || 0;
                $('#disp_land_total').text('₹' + baseTotal.toFixed(2));
                $('#disp_land_paid').text('₹' + (basePaid + amount).toFixed(2));
                $('#disp_land_remaining').text('₹' + Math.max(0, baseRem - amount).toFixed(2));
            };

            window.updateLiveVendorMath = function() {
                if (!$('#vendorBillSection').is(':visible')) return;
                let baseBill = parseFloat($('#vendorPaymentSummaryBox').data('base-bill')) || 0;
                let basePaid = parseFloat($('#vendorPaymentSummaryBox').data('base-paid')) || 0;
                let baseRem = parseFloat($('#vendorPaymentSummaryBox').data('base-rem')) || 0;
                let newBill = parseFloat($('#m_vendor_new_bill').val()) || 0;
                let amount = parseFloat($('#m_amount').val()) || 0;
                $('#disp_vendor_bill').text('₹' + (baseBill + newBill).toFixed(2));
                $('#disp_vendor_paid').text('₹' + (basePaid + amount).toFixed(2));
                $('#disp_vendor_remaining').text('₹' + Math.max(0, (baseRem + newBill) - amount).toFixed(2));
            };

            function updateLiveLoanMath() {
                if (!$('#employeePaymentSection').is(':visible')) return;
                let s = $('#employeePaymentSection').data('stats') || {};
                let emode = $('#m_employee_payment_mode').val() || 'salary';
                let amount = parseFloat($('#m_amount').val()) || 0;
                let baseLoanTotal = parseFloat(s.loan_total) || 0;
                let baseLoanPaid = parseFloat(s.loan_paid) || 0;
                let baseLoanLeft = parseFloat(s.loan_left) || 0;
                let baseIncTotal = parseFloat(s.inc_total) || 0;
                let baseIncPaid = parseFloat(s.inc_paid) || 0;
                let baseIncRem = parseFloat(s.inc_rem) || 0;

                if (emode === 'advance') {
                    $('.disp_total_loan').text('₹' + (baseLoanTotal + amount).toFixed(2));
                    $('.disp_paid_loan').text('₹' + baseLoanPaid.toFixed(2));
                    $('.disp_left_loan').text('₹' + (baseLoanLeft + amount).toFixed(2));
                } else if (emode === 'salary' && $('#toggle_old_salary').is(':checked')) {
                    let cut = parseFloat($('#m_salary_cut_amount').val()) || 0;
                    $('.disp_total_loan').text('₹' + baseLoanTotal.toFixed(2));
                    $('.disp_paid_loan').text('₹' + (baseLoanPaid + cut).toFixed(2));
                    $('.disp_left_loan').text('₹' + Math.max(0, baseLoanLeft - cut).toFixed(2));
                } else {
                    $('.disp_total_loan').text('₹' + baseLoanTotal.toFixed(2));
                    $('.disp_paid_loan').text('₹' + baseLoanPaid.toFixed(2));
                    $('.disp_left_loan').text('₹' + baseLoanLeft.toFixed(2));
                }

                if (emode === 'incentive') {
                    let newInc = parseFloat($('#m_emp_new_incentive').val()) || 0;
                    $('#disp_emp_inc_total').text('₹' + (baseIncTotal + newInc).toFixed(2));
                    $('#disp_emp_inc_paid').text('₹' + (baseIncPaid + amount).toFixed(2));
                    $('#disp_emp_inc_rem').text('₹' + Math.max(0, (baseIncRem + newInc) - amount).toFixed(2));
                } else if (emode === 'salary' && $('#toggle_old_salary').is(':checked')) {
                    let salInc = parseFloat($('#m_emp_salary_incentive').val()) || 0;
                    $('#disp_emp_inc_total').text('₹' + baseIncTotal.toFixed(2));
                    $('#disp_emp_inc_paid').text('₹' + (baseIncPaid + salInc).toFixed(2));
                    $('#disp_emp_inc_rem').text('₹' + Math.max(0, baseIncRem - salInc).toFixed(2));
                } else {
                    $('#disp_emp_inc_total').text('₹' + baseIncTotal.toFixed(2));
                    $('#disp_emp_inc_paid').text('₹' + baseIncPaid.toFixed(2));
                    $('#disp_emp_inc_rem').text('₹' + baseIncRem.toFixed(2));
                }
            }

            window.fetchLoanStatsForUI = function(force = false) {
                let paidTo = $('#m_paid_to').val() || '';
                if (!paidTo) return;
                let vDate = $('#m_voucher_date').val() || '';
                let empCacheKey = paidTo + '|' + vDate;
                if (!force && $('#employeePaymentSection').data('last-emp-key') === empCacheKey) return;
                $('#employeePaymentSection').data('last-emp-key', empCacheKey);

                $.get('/api/v1/debit_vouchers/get-loan-stats', {
                    q: paidTo,
                    voucher_date: vDate
                }, function(res) {
                    if (res.status === 'success' && res.data) {
                        let d = res.data;
                        $('#employeePaymentSection').data('stats', {
                            loan_total: parseFloat(d.total_amount) || 0,
                            loan_paid: parseFloat(d.paid_amount) || 0,
                            loan_left: parseFloat(d.remaining_amount) || 0,
                            inc_total: parseFloat(d.incentive_total) || 0,
                            inc_paid: parseFloat(d.incentive_paid) || 0,
                            inc_rem: parseFloat(d.incentive_remaining) || 0
                        });
                        updateLiveLoanMath();
                    }
                });
            };

            window.applyEmployeeModeUI = function(emode) {
                $('#m_employee_payment_mode').val(emode);
                $(`input[name="employee_payment_mode_ui"][value="${emode}"]`).prop('checked', true);
                let isOldSal = $('#toggle_old_salary').is(':checked');
                $('#empSalaryPanel').toggle(emode === 'salary');
                $('#empIncentivePanel').toggle(emode === 'incentive');
                $('#empLoanSummaryBox').toggle(emode === 'salary' || emode === 'advance');
                $('#empIncentiveSummaryBox').toggle(emode === 'incentive' || (emode === 'salary' && isOldSal));
                updateLiveLoanMath();
            };

            window.updateLiveMemberMath = function() {
                if (!$('#memberPaymentSection').is(':visible')) return;
                let s = $('#memberPaymentSection').data('stats') || {};
                let mmode = $('#m_member_payment_mode').val() || '';
                let amount = parseFloat($('#m_amount').val()) || 0;
                let advCut = parseFloat($('#m_member_advance_cut').val()) || 0;
                let tdsPct = parseFloat(s.tds_percent) || 0;
                let pre = window.dvEditPreselect;

                if (mmode === 'site_visit') {
                    let svTotal = parseFloat(s.site_visit_total_amt) || 0;
                    let svPaid = (parseFloat(s.site_visit_paid_amt) || 0) + amount;
                    $('#disp_mem_sv_elig').text(s.site_visit_eligible || 0);
                    $('#disp_mem_sv_total').text('₹' + svTotal.toFixed(2));
                    $('#disp_mem_sv_paid_amt').text('₹' + svPaid.toFixed(2));
                    $('#disp_mem_sv_rem').text('₹' + (svTotal - svPaid).toFixed(2));
                    return;
                }
                if (mmode === 'tds') {
                    let tdsTotal = parseFloat(s.tds_total) || 0;
                    let baseTdsPaid = parseFloat(s.tds_paid) || 0;
                    if (pre && pre.is_edit && pre.member_payment_mode === 'tds') baseTdsPaid = Math.max(0,
                        baseTdsPaid - (pre.amount || 0));
                    let newTdsPaid = baseTdsPaid + amount;
                    $('#disp_mem_tds_total').text('₹' + tdsTotal.toFixed(2));
                    $('#disp_mem_tds_paid').text('₹' + newTdsPaid.toFixed(2));
                    $('#disp_mem_tds_rem').text('₹' + (tdsTotal - newTdsPaid).toFixed(2));
                    return;
                }

                let baseCommEarned = parseFloat(s.commission_earned) || 0;
                let baseCommPaid = parseFloat(s.commission_paid) || 0;
                let baseCommRem = parseFloat(s.commission_remaining) || 0;
                let baseAdvTotal = parseFloat(s.advance_total) || 0;
                let baseAdvPaid = parseFloat(s.advance_repaid) || 0;
                let baseAdvRem = parseFloat(s.advance_remaining) || 0;

                if (pre && pre.is_edit) {
                    if (pre.member_payment_mode === 'advance') {
                        baseAdvTotal = Math.max(0, baseAdvTotal - (pre.amount || 0));
                        baseAdvRem = Math.max(0, baseAdvRem - (pre.amount || 0));
                    } else if (pre.member_payment_mode === 'commission') {
                        let oldSettled = (pre.amount || 0) + (pre.advance_cut || 0);
                        baseCommPaid = Math.max(0, baseCommPaid - oldSettled);
                        baseCommRem = baseCommRem + oldSettled;
                    }
                }

                let gross = (tdsPct > 0 && tdsPct < 100 && amount > 0) ? (amount * 100) / (100 - tdsPct) : amount;
                let tdsAmt = gross - amount;

                if (mmode === 'advance') {
                    $('#disp_mem_adv_paid_now').text('₹' + amount.toFixed(2));
                    $('#disp_mem_adv_tds_pct').text(tdsPct);
                    $('#disp_mem_adv_tds_amt').text('₹' + tdsAmt.toFixed(2));
                    $('#disp_mem_adv_gross').text('₹' + gross.toFixed(2));
                    $('#disp_mem_adv_total').text('₹' + (baseAdvTotal + amount).toFixed(2));
                    $('#disp_mem_adv_rem').text('₹' + (baseAdvRem + amount).toFixed(2));
                } else {
                    let settled = amount + advCut;
                    $('#disp_mem_settled').text('₹' + settled.toFixed(2));
                    $('#disp_mem_tds_pct').text(tdsPct);
                    $('#disp_mem_tds_amt').text('₹' + tdsAmt.toFixed(2));
                    $('#disp_mem_gross').text('₹' + gross.toFixed(2));
                    $('#disp_mem_comm_paid').text('₹' + (baseCommPaid + settled).toFixed(2));
                    $('#disp_mem_comm_rem').text('₹' + (baseCommRem - settled).toFixed(2));
                    $('#disp_mem_adv_paid').text('₹' + (baseAdvPaid + advCut).toFixed(2));
                    $('#disp_mem_adv_rem').text('₹' + (baseAdvRem - advCut).toFixed(2));
                }
                $('#disp_mem_comm_earned').text('₹' + baseCommEarned.toFixed(2));
            };

            window.checkSalaryAndKhesra = function() {
                let parentLedger = $('#m_head_of_account').val() || '';
                let childLedger = $('#m_tbl_ledger_id option:selected').text() || '';
                if (childLedger === 'Select Ledger...') childLedger = '';
                let paidTo = $('#m_paid_to').val() || '';
                let combinedLedger = (parentLedger + ' ' + childLedger).toLowerCase();

                let paidToTagMatch = paidTo.match(/\[(.*?)\]/);
                let defaultTag = paidToTagMatch ? paidToTagMatch[1].toLowerCase().trim() : '';

                if (paidTo) {
                    $('#treatedAsSection').slideDown(150);
                    if ($('#treatedAsSection').data('last-paid-to') !== paidTo) {
                        $('#treatedAsSection').data('last-paid-to', paidTo);
                        let targetTag = defaultTag || $('input[name="treated_as"]:checked').val() || 'customer';
                        $(`input[name="treated_as"][value="${targetTag}"]`).prop('checked', true);
                    }
                } else {
                    $('#treatedAsSection').hide().data('last-paid-to', '');
                    $('input[name="treated_as"]').prop('checked', false);
                }

                let treatedAs = $('input[name="treated_as"]:checked').val() || defaultTag;
                let cacheKey = treatedAs + '|' + paidTo;

                // Employee
                if (paidTo && treatedAs === 'employee') {
                    let wasHidden = !$('#employeePaymentSection').is(':visible');
                    let lastEmp = $('#employeePaymentSection').data('last-paid-to') || '';
                    $('#employeePaymentSection').fadeIn();
                    if (wasHidden || lastEmp !== paidTo) {
                        $('#employeePaymentSection').data('last-paid-to', paidTo);
                        let autoMode = combinedLedger.includes('incentive') ? 'incentive' : ((combinedLedger
                            .includes('loan') || combinedLedger.includes('advance')) ? 'advance' : 'salary');
                        applyEmployeeModeUI(autoMode);
                    }
                    fetchLoanStatsForUI();
                } else {
                    $('#employeePaymentSection').hide().data('last-paid-to', '').data('last-emp-key', '');
                }

                // Landowner / Agent
                if (paidTo && treatedAs === 'landowner') {
                    $('#khesraSection').fadeIn();
                    $('#khesraSectionTitle').html('<i class="fas fa-map me-1"></i> Landowner Khesra Payment');
                    $('#landTotalLabel').text('Total Land Value');
                    $('#agentLandownerWrap').hide();
                    if ($('#khesraSection').data('last-paid-to') !== cacheKey) {
                        $('#khesraSection').data('last-paid-to', cacheKey);
                        resetLandSummary();
                        $.get('/api/v1/debit_vouchers/get-khesra?paid_to=' + encodeURIComponent(paidTo), function(
                            res) {
                            window.currentKhesraList = (res.status === 'success' && Array.isArray(res
                                .data)) ? res.data : [];
                            let kOpts = window.currentKhesraList.length ?
                                '<option value="">Select Khesra...</option>' :
                                '<option value="">No unpaid khesra found</option>';
                            window.currentKhesraList.forEach((item, idx) => {
                                kOpts +=
                                    `<option value="${item.khesra_label}" data-idx="${idx}" data-rec-id="${item.land_record_id}">${item.khesra_label} (${item.land_id || ''})</option>`;
                            });
                            $('#m_khesra_no').html(kOpts);
                        });
                    }
                } else if (paidTo && treatedAs === 'agent') {
                    $('#khesraSection').fadeIn();
                    $('#khesraSectionTitle').html(
                        '<i class="fas fa-handshake me-1"></i> Agent Land Commission Payment');
                    $('#landTotalLabel').text('Agent Total Land Value');
                    $('#agentLandownerWrap').show();
                    if ($('#khesraSection').data('last-paid-to') !== cacheKey) {
                        $('#khesraSection').data('last-paid-to', cacheKey);
                        resetLandSummary();
                        $.get('/api/v1/debit_vouchers/get-agent-landowners?paid_to=' + encodeURIComponent(paidTo),
                            function(res) {
                                window.agentLandownersList = (res.status === 'success' && Array.isArray(res
                                    .data)) ? res.data : [];
                                let loOpts = window.agentLandownersList.length ?
                                    '<option value="">Select Landowner...</option>' :
                                    '<option value="">No unpaid landowner found</option>';
                                window.agentLandownersList.forEach((lo, idx) => {
                                    loOpts +=
                                        `<option value="${idx}" data-lo-id="${lo.land_owner_id}">${lo.land_owner_name} (${lo.land_owner_id})</option>`;
                                });
                                $('#m_agent_landowner').html(loOpts);
                            });
                    }
                } else {
                    $('#khesraSection').hide().data('last-paid-to', '');
                    resetLandSummary();
                }

                // Vendor
                if (paidTo && treatedAs === 'vendor') {
                    $('#vendorBillSection').fadeIn();
                    if ($('#vendorBillSection').data('last-vendor') !== cacheKey) {
                        $('#vendorBillSection').data('last-vendor', cacheKey);
                        $.get('/api/v1/debit_vouchers/get-vendor-stats?q=' + encodeURIComponent(paidTo), function(
                            res) {
                            let baseBill = (res.status === 'success' && res.data) ? (parseFloat(res.data
                                .total_bill) || 0) : 0;
                            let basePaid = (res.status === 'success' && res.data) ? (parseFloat(res.data
                                .total_paid) || 0) : 0;
                            let baseRem = (res.status === 'success' && res.data) ? (parseFloat(res.data
                                .remaining) || 0) : 0;
                            let pre = window.dvEditPreselect;
                            if (pre && pre.is_edit) {
                                baseBill = Math.max(0, baseBill - (pre.vendor_new_bill || 0));
                                basePaid = Math.max(0, basePaid - (pre.amount || 0));
                                baseRem = Math.max(0, baseBill - basePaid);
                                if (pre.vendor_new_bill > 0) $('#m_vendor_new_bill').val(pre
                                    .vendor_new_bill);
                            }
                            $('#vendorPaymentSummaryBox').data({
                                'base-bill': baseBill,
                                'base-paid': basePaid,
                                'base-rem': baseRem
                            });
                            updateLiveVendorMath();
                        });
                    }
                } else {
                    $('#vendorBillSection').hide().data('last-vendor', '');
                }

                // Member
                if (paidTo && treatedAs === 'member') {
                    let pre = window.dvEditPreselect;
                    let memMode = (pre && pre.is_edit && pre.member_payment_mode) ? pre.member_payment_mode :
                        (combinedLedger.includes('tds') ? 'tds' :
                            (combinedLedger.includes('site visit') ? 'site_visit' :
                                ((combinedLedger.includes('advance') || combinedLedger.includes('loan')) ?
                                    'advance' :
                                    (combinedLedger.includes('commission') ? 'commission' : ''))));

                    if (memMode) {
                        $('#memberPaymentSection').fadeIn();
                        $('#m_member_payment_mode').val(memMode);
                        $('#memberTdsBadge, #memberTdsBox').toggle(memMode === 'tds');
                        $('#memberSvBadge, #memberSiteVisitBox').toggle(memMode === 'site_visit');
                        $('#memberCommAdvToggle, #memberCommSummaryBox, #memberAdvSummaryBox').toggle(memMode ===
                            'commission' || memMode === 'advance');
                        $('#memberCommissionInputs').toggle(memMode === 'commission');
                        $('#memberAdvanceTdsPreview').toggle(memMode === 'advance');
                        if (memMode === 'commission' || memMode === 'advance') {
                            $(`input[name="member_payment_mode_ui"][value="${memMode}"]`).prop('checked', true);
                        }
                        let memCacheKey = paidTo + '|' + ($('#m_voucher_date').val() || '');
                        if ($('#memberPaymentSection').data('last-member') !== memCacheKey) {
                            $('#memberPaymentSection').data('last-member', memCacheKey);
                            $.get('/api/v1/debit_vouchers/get-member-stats', {
                                q: paidTo,
                                voucher_date: $('#m_voucher_date').val() || ''
                            }, function(res) {
                                if (res.status === 'success' && res.data) {
                                    $('#memberPaymentSection').data('stats', res.data);
                                    updateLiveMemberMath();
                                }
                            });
                        } else {
                            updateLiveMemberMath();
                        }
                    } else {
                        $('#memberPaymentSection').hide();
                    }
                } else {
                    $('#memberPaymentSection').hide().data('last-member', '');
                }

                // Customer Payment Refund Penalty / Fine Section
                let isRefundLedger = combinedLedger.includes('refund');
                let hasSavedPenalty = Boolean(
                    window.dvEditPreselect &&
                    window.dvEditPreselect.is_edit &&
                    ((parseFloat(window.dvEditPreselect.penalty_percent) || 0) > 0 ||
                        (parseFloat(window.dvEditPreselect.penalty_amount) || 0) > 0)
                );
                let showRefundPenalty = Boolean(
                    (isRefundLedger && (!paidTo || treatedAs === 'customer')) ||
                    (hasSavedPenalty && (!paidTo || treatedAs === 'customer'))
                );

                if (showRefundPenalty) {
                    if (!$('#customerRefundPenaltySection').is(':visible')) {
                        $('#customerRefundPenaltySection').fadeIn(150);
                    }
                } else {
                    $('#customerRefundPenaltySection').hide();
                    $('#toggle_refund_penalty').prop('checked', false);
                    $('#refundPenaltyFields').hide();
                    $('#m_penalty_percent, #m_penalty_amount').val('');
                }
            };

            // DV Modal Input & Dropdown Listeners
            $(document).on('change', '#m_company_id', function() {
                let val = $(this).val();
                let compName = $(this).find('option:selected').text();
                if (!val) return;
                $('#hidden_company_id').val(val);
                $.get(`/api/v1/debit_vouchers/search-branches?q=&company_id=${val}`, function(res) {
                    let options = `<option value="HO" data-id="HO">Head Office (${compName})</option>`;
                    (res.data || []).forEach(b => {
                        options +=
                            `<option value="${b.id}" data-id="${b.id}">${b.branch_name}</option>`;
                    });
                    $('#m_branch_id').html(options).prop('disabled', false).trigger('change');
                });
            });

            $(document).on('change', '#m_branch_id', function() {
                let val = $(this).val();
                if (!val) return;
                $('#hidden_branch_id').val(val === 'HO' ? 'HO' : val);
                fetchSignatories($('#hidden_company_id').val(), val);
            });

            $(document).on('change select2:select', '#m_head_of_account', function(e) {
                let ledger = $(this).val() || '';
                let hoaDesc = (e.params && e.params.data && e.params.data.description !== undefined) ?
                    e.params.data.description :
                    ((window.dvHoaDescMap && window.dvHoaDescMap[ledger]) || $(this).find('option:selected')
                        .attr('data-desc') || '');
                if (typeof window.renderLedgerDescBox === 'function') window.renderLedgerDescBox(
                    '#hoaDescriptionBox', ledger ? hoaDesc : '');

                if (ledger) {
                    let match = ledger.match(/\(([^()]+)\)$/);
                    let parentCode = match ? match[1].trim() : ledger;
                    if (parentCode && $('#childLedgerSection').data('fetched-code') !== parentCode) {
                        if (typeof window.renderLedgerDescBox === 'function') window.renderLedgerDescBox(
                            '#childLedgerDescriptionBox', '');
                        $.get('/api/v1/debit_vouchers/get-child-ledgers', {
                            parent_code: parentCode
                        }, function(res) {
                            window.dvChildDescMap = {};
                            let opts = '<option value="">Select Ledger...</option>';
                            if (res.status === 'success' && res.data.length > 0) {
                                res.data.forEach(c => {
                                    let cDesc = (c.description || '').trim();
                                    window.dvChildDescMap[String(c.id)] = cDesc;
                                    let safeDesc = $('<div>').text(cDesc).html().replace(/"/g,
                                        '&quot;');
                                    opts +=
                                        `<option value="${c.id}" data-desc="${safeDesc}">${c.ledger_name} (${c.ledger_code})</option>`;
                                });
                                $('#childLedgerSection').fadeIn().data('fetched-code', parentCode);
                                $('#m_tbl_ledger_id').html(opts).val('').trigger('change.select2').prop(
                                    'required', true);
                            } else {
                                $('#childLedgerSection').fadeOut().data('fetched-code', '');
                                $('#m_tbl_ledger_id').html(opts).val('').trigger('change.select2').prop(
                                    'required', false);
                            }
                            checkSalaryAndKhesra();
                        });
                    } else {
                        checkSalaryAndKhesra();
                    }
                } else {
                    $('#childLedgerSection').fadeOut().data('fetched-code', '');
                    $('#m_tbl_ledger_id').html('<option value="">Select Ledger...</option>').val('').trigger(
                        'change.select2').prop('required', false);
                    checkSalaryAndKhesra();
                }
            });

            $(document).on('change select2:select', '#m_tbl_ledger_id', function() {
                let childId = String($(this).val() || '');
                let childDesc = childId ? ((window.dvChildDescMap && window.dvChildDescMap[childId]) || $(this)
                    .find('option:selected').attr('data-desc') || '') : '';
                if (typeof window.renderLedgerDescBox === 'function') window.renderLedgerDescBox(
                    '#childLedgerDescriptionBox', childDesc);
                checkSalaryAndKhesra();
            });

            $(document).on('keyup', '#m_paid_to', debounce(function() {
                let q = $(this).val();
                let tblLedgerId = $('#m_tbl_ledger_id').val() || '';
                if (q.length >= 3) {
                    $.get('/api/v1/debit_vouchers/search-paid-to', {
                        q: q,
                        tbl_ledger_id: tblLedgerId
                    }, function(res) {
                        let options = '';
                        (res.data || []).forEach(p => {
                            options += `<option value="${p.name} - ${p.id} [${p.type}]">`;
                        });
                        $('#paidToList').html(options);
                    });
                }
            }, 300));

            $(document).on('input change', '#m_paid_to', function() {
                let q = $(this).val() || '';
                let idMatch = q.match(/-\s*(.*?)\s*\[/);
                if (idMatch && idMatch[1]) fetchReceiverBankDetails(idMatch[1].trim());
                else clearBankDetails();
                checkSalaryAndKhesra();
            });

            $(document).on('change', '.treated-as-radio', checkSalaryAndKhesra);
            $(document).on('change', '.emp-mode-radio', function() {
                applyEmployeeModeUI($(this).val());
            });
            $(document).on('change', '.member-mode-radio', function() {
                let mm = $(this).val();
                $('#m_member_payment_mode').val(mm);
                $('#memberCommissionInputs').toggle(mm === 'commission');
                $('#memberAdvanceTdsPreview').toggle(mm === 'advance');
                updateLiveMemberMath();
            });
            $(document).on('change', '#m_voucher_date', function() {
                $('#memberPaymentSection').data('last-member', '');
                $('#employeePaymentSection').data('last-emp-key', '');
                checkSalaryAndKhesra();
            });
            $(document).on('input', '#m_amount', function() {
                updateLiveLoanMath();
                updateLiveVendorMath();
                updateLiveLandMath();
                updateLiveMemberMath();
            });
            $(document).on('input', '#m_vendor_new_bill', updateLiveVendorMath);
            $(document).on('input', '#m_member_advance_cut', updateLiveMemberMath);
            $(document).on('input', '#m_emp_new_incentive, #m_emp_salary_incentive', updateLiveLoanMath);
            $(document).on('input', '#m_narration', function() {
                $('#char_count').text($(this).val().length);
            });

            $(document).on('change', '#toggle_refund_penalty', function() {
                if ($(this).is(':checked')) {
                    $('#refundPenaltyFields').slideDown(150);
                } else {
                    $('#refundPenaltyFields').slideUp(150);
                    $('#m_penalty_percent, #m_penalty_amount').val('');
                }
            });


            $(document).on('change', '#toggle_old_salary', function() {
                let on = $(this).is(':checked');
                $('#oldSalaryFields').toggle(on);
                $('#defaultSalaryFields').toggle(!on);
                $('#empIncentiveSummaryBox').toggle(on);
                updateLiveLoanMath();
            });
            $(document).on('input', '#m_payable_salary, #m_salary_cut_amount', function() {
                if ($('#toggle_old_salary').is(':checked')) {
                    let finalAmt = Math.max(0, (parseFloat($('#m_payable_salary').val()) || 0) - (parseFloat($(
                        '#m_salary_cut_amount').val()) || 0));
                    $('#m_amount').val(finalAmt);
                    convertToWords(finalAmt);
                    updateLiveLoanMath();
                }
            });

            $(document).on('keyup change', '#m_dv_no', debounce(function() {
                let dvNo = $('#m_dv_no').val();
                let compId = $('#hidden_company_id').val();
                let branchId = $('#hidden_branch_id').val() || 'HO';
                let vId = $('#v_id').val();
                $('#dv_no_error, #dv_no_success').hide();
                if (dvNo && compId) {
                    $.get(`/api/v1/check-dv-no?dv_no=${encodeURIComponent(dvNo)}&company_id=${compId}&branch_id=${branchId}&exclude_id=${vId}`,
                        function(res) {
                            if (res.exists) {
                                $('#dv_no_error').show();
                                $('#saveBtn').prop('disabled', true);
                            } else {
                                $('#dv_no_success').show();
                                $('#saveBtn').prop('disabled', false);
                            }
                        });
                }
            }, 300));

            // Proof Files & Live Camera
            function renderProofPreviews() {
                let container = $('#proofPreviewContainer');
                container.empty();
                window.selectedProofFiles.forEach((file, idx) => {
                    let ext = (file.name.split('.').pop() || '').toLowerCase();
                    let isImg = file.type.startsWith('image/') || ['jpg', 'jpeg', 'png', 'webp', 'gif']
                        .includes(ext);
                    let thumbHtml = isImg ?
                        `<img src="${URL.createObjectURL(file)}" style="width: 68px; height: 54px; object-fit: cover; border-radius: 4px;">` :
                        `<div class="d-flex align-items-center justify-content-center bg-light rounded" style="width: 68px; height: 54px;"><i class="fas fa-file-alt text-secondary fa-2x"></i></div>`;

                    container.append(`
                        <div class="position-relative border rounded p-1 bg-white shadow-sm text-center" style="width: 82px;">
                            <button type="button" class="btn btn-danger rounded-circle position-absolute top-0 end-0 remove-proof-file-btn"
                                data-idx="${idx}" style="width: 20px; height: 20px; padding: 0; font-size: 10px; line-height: 1; transform: translate(35%, -35%);">
                                <i class="fas fa-times"></i>
                            </button>
                            ${thumbHtml}
                            <div class="text-truncate mt-1" style="font-size: 10px; max-width: 74px;">${file.name}</div>
                        </div>
                    `);
                });
            }

            $(document).on('change', '#m_proofs, #m_proof_camera', function() {
                Array.from(this.files || []).forEach(f => window.selectedProofFiles.push(f));
                $(this).val('');
                renderProofPreviews();
            });
            $(document).on('click', '.remove-proof-file-btn', function() {
                let idx = parseInt($(this).data('idx'), 10);
                if (!isNaN(idx)) {
                    window.selectedProofFiles.splice(idx, 1);
                    renderProofPreviews();
                }
            });

            let dvCameraStream = null;
            let dvCameraFacing = 'environment';

            function stopDvCameraStream() {
                if (dvCameraStream) {
                    dvCameraStream.getTracks().forEach(t => {
                        try {
                            t.stop();
                        } catch (e) {}
                    });
                    dvCameraStream = null;
                }
                let v = document.getElementById('dvCameraVideo');
                if (v) {
                    v.pause();
                    v.srcObject = null;
                }
            }
            async function startDvCameraStream(facing) {
                stopDvCameraStream();
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    $('#m_proof_camera').click();
                    return false;
                }
                try {
                    dvCameraStream = await navigator.mediaDevices.getUserMedia({
                        video: {
                            facingMode: {
                                ideal: facing
                            }
                        },
                        audio: false
                    });
                    let v = document.getElementById('dvCameraVideo');
                    v.srcObject = dvCameraStream;
                    await v.play().catch(() => {});
                    dvCameraFacing = facing;
                    return true;
                } catch (e) {
                    Swal.fire('Camera Unavailable', 'Camera access nahi mila.', 'warning');
                    return false;
                }
            }
            window.openDirectCameraModal = async function() {
                if (await startDvCameraStream('environment')) $('#dvCameraModal').modal('show');
            };
            window.switchDirectCamera = async function() {
                await startDvCameraStream(dvCameraFacing === 'environment' ? 'user' : 'environment');
            };
            window.closeDirectCameraModal = function() {
                stopDvCameraStream();
                $('#dvCameraModal').modal('hide');
            };
            window.captureDirectCameraPhoto = function() {
                let v = document.getElementById('dvCameraVideo');
                let c = document.getElementById('dvCameraCanvas');
                if (!v || !v.videoWidth) return;
                c.width = v.videoWidth;
                c.height = v.videoHeight;
                c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
                c.toBlob(blob => {
                    if (!blob) return;
                    window.selectedProofFiles.push(new File([blob], 'camera_' + Date.now() + '.jpg', {
                        type: 'image/jpeg'
                    }));
                    renderProofPreviews();
                    closeDirectCameraModal();
                }, 'image/jpeg', 0.9);
            };
            $('#dvCameraModal').on('hidden.bs.modal', function() {
                stopDvCameraStream();
                if ($('#voucherModal').hasClass('show')) $('body').addClass('modal-open');
            });

            // Open Exact Debit Voucher Edit Modal
            window.editVoucher = function(id) {
                $('#voucherForm')[0].reset();
                $('#v_id').val('');
                $('#dv_no_error, #dv_no_success').hide();
                $('#bankTransferSection, #khesraSection, #vendorBillSection, #memberPaymentSection, #employeePaymentSection, #treatedAsSection, #childLedgerSection')
                    .hide();
                $('#employeePaymentSection').data('last-paid-to', '').data('last-emp-key', '').data('stats', {});
                $('#memberPaymentSection').data('last-member', '').data('stats', {});
                $('#vendorBillSection').data('last-vendor', '');
                $('#khesraSection').data('last-paid-to', '');
                $('#treatedAsSection').data('last-paid-to', '');
                $('#childLedgerSection').data('fetched-code', '');
                $('#customerRefundPenaltySection, #refundPenaltyFields').hide();
                $('#toggle_refund_penalty').prop('checked', false);
                $('#m_penalty_percent, #m_penalty_amount').val('');
                window.selectedProofFiles = [];
                $('#proofPreviewContainer').empty();
                clearBankDetails();

                $.get(`/api/v1/debit_vouchers/${id}`, function(res) {
                    let data = res.data;
                    $('#v_id').val(data.id);
                    $('#m_dv_no').val(data.dv_no);
                    $('#m_voucher_date').val(data.voucher_date);
                    $('#hidden_company_id').val(data.company_id);

                    if ($(`#m_company_id option[value='${data.company_id}']`).length === 0) {
                        $('#m_company_id').append(
                            `<option value="${data.company_id}">${data.company ? data.company.company_name : ''}</option>`
                            );
                    }
                    $('#m_company_id').prop('disabled', false).val(data.company_id).trigger(
                        'change.select2');

                    $.get(`/api/v1/debit_vouchers/search-branches?q=&company_id=${data.company_id}`,
                        function(branchRes) {
                            let compName = data.company ? data.company.company_name : 'Head Office';
                            let options =
                                `<option value="HO" data-id="HO">Head Office (${compName})</option>`;
                            (branchRes.data || []).forEach(b => {
                                options +=
                                    `<option value="${b.id}" data-id="${b.id}">${b.branch_name}</option>`;
                            });
                            $('#m_branch_id').html(options).prop('disabled', false);
                            let branchVal = data.branch_id || 'HO';
                            $('#hidden_branch_id').val(branchVal);
                            $('#m_branch_id').val(branchVal);
                        });

                    let hoaVal = data.head_of_account_label || data.head_of_account || '';
                    let hoaDesc = (data.head_of_account_description || '').trim();
                    if (typeof window.renderLedgerDescBox === 'function') {
                        window.renderLedgerDescBox('#hoaDescriptionBox', '');
                        window.renderLedgerDescBox('#childLedgerDescriptionBox', '');
                    }
                    if (hoaVal) {
                        window.dvHoaDescMap[hoaVal] = hoaDesc;
                        let $hoaOpt = new Option(hoaVal, hoaVal, true, true);
                        $($hoaOpt).attr('data-desc', hoaDesc);
                        $('#m_head_of_account').empty().append($hoaOpt).prop('disabled', false).trigger(
                            'change.select2');
                        if (typeof window.renderLedgerDescBox === 'function') window.renderLedgerDescBox(
                            '#hoaDescriptionBox', hoaDesc);
                    }

                    window.dvChildDescMap = {};
                    let childList = Array.isArray(data.child_ledgers) ? data.child_ledgers : [];
                    if (childList.length > 0) {
                        let opts = '<option value="">Select Ledger...</option>';
                        childList.forEach(c => {
                            let cDesc = (c.description || '').trim();
                            window.dvChildDescMap[String(c.id)] = cDesc;
                            let safeDesc = $('<div>').text(cDesc).html().replace(/"/g, '&quot;');
                            opts +=
                                `<option value="${c.id}" data-desc="${safeDesc}">${c.ledger_name} (${c.ledger_code})</option>`;
                        });
                        $('#childLedgerSection').show().data('fetched-code', data.head_of_account_code ||
                            '');
                        let selChildId = data.tbl_ledger_id ? String(data.tbl_ledger_id) : '';
                        $('#m_tbl_ledger_id').html(opts).prop('disabled', false).prop('required', true).val(
                            selChildId).trigger('change.select2');
                        if (typeof window.renderLedgerDescBox === 'function') window.renderLedgerDescBox(
                            '#childLedgerDescriptionBox', window.dvChildDescMap[selChildId] || '');
                    } else {
                        $('#childLedgerSection').hide().data('fetched-code', '');
                        $('#m_tbl_ledger_id').html('<option value="">Select Ledger...</option>').val('')
                            .trigger('change.select2').prop('required', false);
                    }

                    let paidToVal = data.paid_to_formatted || data.paid_to || '';
                    $('#m_paid_to').val(paidToVal);
                    if (data.treated_as) {
                        $('#treatedAsSection').show().data('last-paid-to', paidToVal);
                        $(`input[name="treated_as"][value="${data.treated_as.toLowerCase()}"]`).prop(
                            'checked', true);
                    }

                    $('#m_amount').val(data.amount);
                    $('#m_payment_mode').val(data.payment_mode || 'Cash');
                    convertToWords(data.amount);
                    togglePaymentFields();

                    $('#bt_bank_name').val(data.bank_name || '');
                    $('#bt_account_no').val(data.account_no || '');
                    $('#bt_ifsc_code').val(data.ifsc_code || '');
                    $('#bt_branch').val(data.bank_branch || '');
                    $('#bt_account_type').val(data.account_type || '');

                    if (data.payment_mode === 'Bank Transfer') {
                        $('#bt_sender_bank').val(data.sender_bank || '');
                        $('#bt_type').val(data.type || 'NEFT/RTGS').trigger('change');
                        $('#bt_utr').val(data.transaction_id || '');
                        $('#bt_date').val(data.bank_date || '');
                    }

                    fetchSignatories(data.company_id, data.branch_id || 'HO', data.approved_by, data
                        .authorized_signatory);
                    $('#m_narration').val(data.narration || '').trigger('input');

                    window.dvEditPreselect = {
                        is_edit: true,
                        amount: parseFloat(data.amount) || 0,
                        vendor_new_bill: parseFloat(data.vendor_new_bill_amount) || 0,
                        land_record_id: data.land_record_id ? String(data.land_record_id) : '',
                        khesra_no: data.khesra_no || '',
                        land_owner_id: data.land_owner_id || '',
                        land_owner_name: data.land_owner_name || '',
                        member_payment_mode: data.member_payment_mode || '',
                        penalty_percent: data.penalty_percent ?? '',
                        penalty_amount: data.penalty_amount ?? ''
                    };

                    checkSalaryAndKhesra();

                    // Customer Refund Penalty Saved Values Pre-fill
                    if ((parseFloat(data.penalty_percent) || 0) > 0 || (parseFloat(data.penalty_amount) || 0) > 0) {
                        $('#customerRefundPenaltySection').show();
                        $('#toggle_refund_penalty').prop('checked', true);
                        $('#refundPenaltyFields').show();
                        $('#m_penalty_percent').val((parseFloat(data.penalty_percent) || 0) > 0 ? data.penalty_percent : '');
                        $('#m_penalty_amount').val((parseFloat(data.penalty_amount) || 0) > 0 ? data.penalty_amount : '');
                    }

                    checkSalaryAndKhesra();

                    if ((data.treated_as || '').toLowerCase() === 'employee') {
                        applyEmployeeModeUI((data.is_employee_loan == 1) ? 'advance' : 'salary');
                        if (data.is_old_salary_entry == 1) {
                            $('#toggle_old_salary').prop('checked', true).trigger('change');
                            $('#m_salary_month').val(data.salary_month || '');
                            $('#m_payable_salary').val(data.payable_salary || '');
                            $('#m_salary_cut_amount').val(data.salary_cut_amount || '');
                        }
                    }

                    if (data.khesra_no) {
                        $('#khesraSection').show();
                        if ($(`#m_khesra_no option[value="${data.khesra_no}"]`).length === 0) {
                            $('#m_khesra_no').append(
                                `<option value="${data.khesra_no}">${data.khesra_no}</option>`);
                        }
                        $('#m_khesra_no').val(data.khesra_no);
                        $('#hidden_land_record_id').val(data.land_record_id || '');
                    }

                    $('#modalTitle').html('<i class="fas fa-edit me-2"></i>Edit Debit Voucher');
                    $('#saveBtn').prop('disabled', false).html('Update Voucher');
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('voucherModal')).show();
                }).fail(xhr => {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Unable to load Debit Voucher.',
                        'error');
                });
            };

            $('#voucherForm').on('submit', function(e) {
                e.preventDefault();
                let id = $('#v_id').val();
                if (!id) return;

                let formData = new FormData(this);
                formData.delete('proofs[]');
                if (Array.isArray(window.selectedProofFiles) && window.selectedProofFiles.length > 0) {
                    window.selectedProofFiles.forEach(file => formData.append('proofs[]', file));
                }
                formData.set('company_id', $('#hidden_company_id').val());
                formData.set('branch_id', $('#hidden_branch_id').val());
                formData.append('_method', 'PUT');

                let btn = $('#saveBtn');
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm"></span> Updating...');

                $.ajax({
                    url: `/api/v1/debit_vouchers/${id}`,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('voucherModal'))
                            .hide();
                        Swal.fire('Success', res.message || 'Debit Voucher Updated Successfully!',
                            'success');
                        renderCurrentSheet();
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON?.message || 'Something went wrong',
                            'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html('Update Voucher');
                    }
                });
            });

            $(document).ready(loadContextAndSheet);
        })();
    </script>
@endpush
