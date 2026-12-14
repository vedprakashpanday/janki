@extends('layout.app')

@section('title', 'Associate Member Commission Sheet')

@section('content')
    <style>
        .cs-page-wrap {
            padding: 6px 4px;
        }

        @media (min-width: 768px) {
            .cs-page-wrap {
                padding: 10px 10px;
            }
        }

        .cs-top-bar {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #fff;
            border-radius: 10px;
            padding: 9px 10px;
            margin-bottom: 8px;
        }

        @media (min-width: 768px) {
            .cs-top-bar {
                padding: 12px 16px;
                margin-bottom: 12px;
            }
        }

        .cs-company-sheet {
            position: relative;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 3px 14px rgba(15, 23, 42, 0.05);
            overflow: hidden;
            margin-bottom: 10px;
        }

        .cs-watermark-bg {
            position: absolute;
            inset: 0;
            background-repeat: no-repeat;
            background-position: center center;
            background-size: 240px auto;
            opacity: 0.055;
            pointer-events: none;
            z-index: 0;
        }

        .cs-sheet-inner {
            position: relative;
            z-index: 1;
        }

        .cs-company-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 8px 10px;
        }

        .cs-company-body {
            padding: 8px;
        }

        @media (min-width: 768px) {
            .cs-company-header {
                padding: 10px 14px;
            }

            .cs-company-body {
                padding: 10px 12px;
            }
        }

        .cs-pill-btn {
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.22rem 0.55rem;
            border-radius: 999px;
        }

        .cs-amt-link {
            color: #1d4ed8;
            font-weight: 700;
            text-decoration: none !important;
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
            transition: color 0.15s ease;
        }

        .cs-amt-link:hover {
            color: #0f766e;
        }

        .cs-amt-link.mon-dip-link {
            color: #0369a1;
        }

        .cs-amt-link.mon-dip-link:hover {
            color: #0c4a6e;
        }

        .cs-matrix-table {
            font-size: 0.78rem;
            white-space: nowrap;
        }

        .cs-matrix-table th,
        .cs-matrix-table td {
            padding: 5px 6px;
            vertical-align: middle;
        }

        .cs-matrix-table thead th {
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 700;
            text-align: center;
            border-color: #cbd5e1;
        }

        .cs-matrix-table thead tr.cadre-subhead th {
            background: #e2e8f0;
            font-size: 0.74rem;
            border-top: 2px solid #64748b;
        }

        .cs-matrix-table tfoot td {
            background: #f8fafc;
            font-weight: 700;
            border-top: 2px solid #334155;
        }

        .cs-summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.36rem 0;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 0.85rem;
            gap: 8px;
        }

        .cs-summary-row:last-child {
            border-bottom: none;
        }

        .cs-pb-accordion .accordion-item {
            border: 1px solid #cbd5e1;
            border-radius: 8px !important;
            margin-bottom: 6px;
            overflow: hidden;
        }

        .cs-pb-accordion .accordion-button {
            padding: 8px 10px;
            background-color: #fff;
            font-size: 0.84rem;
        }

        .cs-pb-accordion .accordion-button::after {
            width: 0.9rem;
            height: 0.9rem;
            background-size: 0.9rem;
            margin-left: 6px;
        }

        .cs-pb-accordion .accordion-button:not(.collapsed) {
            background-color: #eff6ff;
            color: #0f172a;
            box-shadow: none;
        }

        .cs-pb-accordion .accordion-body {
            padding: 8px;
            background: #f8fafc;
        }

        .cs-metric-box {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 6px 8px;
        }

        .cs-sv-card-item,
        .cs-cadre-card,
        .cs-rv-card {
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 8px 10px;
            margin-bottom: 6px;
        }

        .cs-stmt-table {
            font-size: 0.82rem;
            margin-bottom: 0;
            background: #fff;
        }

        .cs-stmt-table th {
            background: #0f172a;
            color: #fff;
            font-weight: 700;
            text-align: center;
            padding: 7px 8px;
            border-color: #334155;
        }

        .cs-stmt-table td {
            padding: 7px 9px;
            vertical-align: top;
            border-color: #cbd5e1;
            width: 33.33%;
        }

        .cs-stmt-cell {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 6px;
        }

        .cs-stmt-label {
            color: #475569;
            font-weight: 600;
            font-size: 0.78rem;
        }

        .cs-stmt-val {
            font-weight: 700;
            white-space: nowrap;
        }

        .cs-stmt-hr {
            margin: 6px 0;
            border-top: 1px dashed #94a3b8;
            opacity: 1;
        }

        .cs-tds-split {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            font-size: 0.78rem;
        }
    </style>

    <div class="container-fluid cs-page-wrap">

        {{-- Top Action Bar --}}
        <div class="cs-top-bar d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div style="min-width: 0;">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="mb-0 fw-bold">
                        <i class="fa-solid fa-file-invoice-dollar me-1"></i>Commission Sheet
                    </h6>
                    <span id="sheetTypeBadge" class="badge bg-warning text-dark d-none" style="font-size: 0.7rem;"></span>
                </div>
                <div id="sheetHeaderMeta" class="small opacity-75 text-truncate" style="font-size: 0.76rem;">
                    Loading sheet details...
                </div>
            </div>
            <div class="d-flex flex-wrap gap-1">
                <a href="#" id="btnBackToFilter" class="btn btn-outline-light btn-sm fw-semibold py-1 px-2"
                    style="font-size: 0.78rem;">
                    <i class="fa-solid fa-arrow-left me-1"></i>Back
                </a>
                <button type="button" id="btnExportCsv" class="btn btn-success btn-sm fw-semibold py-1 px-2 d-none"
                    style="font-size: 0.78rem;">
                    <i class="fa-solid fa-file-csv me-1"></i>CSV
                </button>
                <button type="button" id="btnPrintSheet"
                    class="btn btn-warning btn-sm fw-semibold text-dark py-1 px-2 d-none" style="font-size: 0.78rem;">
                    <i class="fa-solid fa-print me-1"></i>Print
                </button>
            </div>
        </div>

        {{-- Loading State --}}
        <div id="sheetLoader" class="card border-0 shadow-sm rounded-3 p-4 text-center">
            <div class="spinner-border spinner-border-sm text-primary mx-auto" role="status"></div>
            <div class="mt-2 text-muted small fw-semibold">Calculating commission sheet...</div>
        </div>

        {{-- Error Alert --}}
        <div id="sheetErrorAlert" class="alert alert-danger d-none py-2 px-3 rounded-3 small" role="alert"></div>

        {{-- Dynamic Company Sheets Container --}}
        <div id="sheetsContainer" class="d-none"></div>

    </div>

    {{-- Modal 1: Cadre-Wise Drilldown Modal (Combined Sheet) --}}
    <div class="modal fade" id="cadreDrilldownModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg rounded-3">
                <div class="modal-header bg-dark text-white py-2 px-3">
                    <div style="min-width: 0;">
                        <h6 class="modal-title fw-bold mb-0" id="cadreModalTitle" style="font-size: 0.92rem;">Cadre-Wise
                            Breakdown</h6>
                        <div class="small opacity-75 text-truncate" id="cadreModalSubtitle" style="font-size: 0.74rem;">
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-2 p-md-0">
                    <div class="d-none d-md-block table-responsive">
                        <table class="table table-sm table-hover table-striped align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Designation Name (Code)</th>
                                    <th class="text-center">Pos</th>
                                    <th class="text-end" id="cadrePctColHeader">Rate (%)</th>
                                    <th class="text-end">Collection (₹)</th>
                                    <th class="text-end">Commission (₹)</th>
                                </tr>
                            </thead>
                            <tbody id="cadreModalBody"></tbody>
                            <tfoot class="table-light fw-bold" id="cadreModalFoot"></tfoot>
                        </table>
                    </div>
                    <div class="d-md-none" id="cadreModalMobileCards"></div>
                </div>
                <div class="modal-footer py-2 px-3 border-top">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal 2: Passbook Receipts Drilldown Modal (Admin / Privileged Employee ONLY) --}}
    <div class="modal fade" id="passbookReceiptsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg rounded-3">
                <div class="modal-header bg-primary text-white py-2 px-3">
                    <div style="min-width: 0;">
                        <h6 class="modal-title fw-bold mb-0" id="rvModalTitle" style="font-size: 0.92rem;">Receipt Vouchers
                        </h6>
                        <div class="small opacity-75 text-truncate" id="rvModalSubtitle" style="font-size: 0.74rem;"></div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-2 p-md-3">
                    <div id="rvModalLoader" class="text-center py-4">
                        <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                        <div class="mt-2 small text-muted">Loading receipts...</div>
                    </div>
                    <div id="rvModalError" class="alert alert-danger d-none py-2 px-3 small"></div>

                    <div id="rvModalContent" class="d-none">
                        {{-- Desktop Table --}}
                        <div class="d-none d-md-block table-responsive">
                            <table class="table table-sm table-bordered table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 45px;">Sl No</th>
                                        <th>Receipt Date</th>
                                        <th>Receipt No</th>
                                        <th class="text-end">Amount (₹)</th>
                                        <th>Approved By</th>
                                        <th class="text-center" style="width: 130px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="rvModalTableBody"></tbody>
                                <tfoot class="table-light fw-bold" id="rvModalTableFoot"></tfoot>
                            </table>
                        </div>

                        {{-- Mobile Cards (Zero Table on Mobile) --}}
                        <div class="d-md-none" id="rvModalMobileCards"></div>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 border-top">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal 3: Exact Collect.blade.php Edit Receipt Modal --}}
    <datalist id="ceo_banks_list"></datalist>

    <div class="modal fade" id="editReceiptModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-primary border-3">
                <form id="editReceiptForm">
                    <div class="modal-header bg-primary text-white py-2 px-3">
                        <h6 class="modal-title fw-bold mb-0"><i class="fa-solid fa-pen-to-square me-2"></i>Update Receipt
                            / Payment Record</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body bg-light p-3">
                        <div id="editRvLoader" class="text-center py-3 d-none">
                            <div class="spinner-border spinner-border-sm text-primary"></div>
                        </div>
                        <div id="editRvError" class="alert alert-danger d-none py-2 px-3 small"></div>

                        <input type="hidden" id="edit_receipt_id" name="receipt_id">

                        {{-- Read-Only Info --}}
                        <div class="row g-2 mb-3 pb-2 border-bottom">
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-secondary mb-1">Company / Branch</label>
                                <input type="text" id="edit_company_name"
                                    class="form-control form-control-sm bg-white" readonly>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-secondary mb-1">Customer</label>
                                <input type="text" id="edit_customer_name"
                                    class="form-control form-control-sm bg-white fw-bold text-primary" readonly>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-secondary mb-1">Receipt Type</label>
                                <input type="text" id="edit_receipt_type"
                                    class="form-control form-control-sm bg-white fw-bold" readonly>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-secondary mb-1">Booking Number</label>
                                <input type="text" id="edit_booking_no" class="form-control form-control-sm bg-white"
                                    readonly>
                            </div>
                        </div>

                        {{-- Editable Fields --}}
                        <div class="row g-2">
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-success mb-1">Amount Received (₹) <span
                                        class="text-danger">*</span></label>
                                <input type="number" id="edit_amount" name="amount"
                                    class="form-control fw-bold border-success text-success" step="0.01" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-info mb-1">Receipt No.</label>
                                <input type="number" id="edit_receipt_no" name="receipt_no"
                                    class="form-control fw-bold border-info">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-info mb-1">Admission No.</label>
                                <input type="number" id="edit_admission_no" name="admission_no"
                                    class="form-control fw-bold border-info">
                            </div>
                            <div class="col-6 col-md-3" id="edit_passbook_container">
                                <label class="form-label small fw-bold text-warning mb-1">Passbook No.</label>
                                <input type="text" id="edit_passbook_no" name="passbook_no"
                                    class="form-control fw-bold border-warning">
                            </div>

                            <div class="col-6 col-md-3 mt-2">
                                <label class="form-label small fw-bold mb-1">Receipt Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" id="edit_receipt_date" name="receipt_date"
                                    class="form-control fw-bold" required>
                            </div>

                            <div class="col-6 col-md-3 mt-2">
                                <label class="form-label small fw-bold mb-1">Payment Mode <span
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

                            <div class="col-6 col-md-3 mt-2 sender-bank-details-edit d-none">
                                <label class="form-label small fw-bold mb-1" id="lbl_edit_sender_bank">Sender's
                                    Bank</label>
                                <input type="text" id="edit_sender_bank" name="sender_bank" class="form-control"
                                    autocomplete="off">
                            </div>

                            <div class="col-6 col-md-3 mt-2 bank-details-edit d-none">
                                <label class="form-label small fw-bold mb-1" id="lbl_edit_receiver_bank">Receiver's
                                    Bank</label>
                                <input type="text" id="edit_bank_name" name="bank_name" class="form-control"
                                    list="ceo_banks_list">
                            </div>

                            <div class="col-6 col-md-3 mt-2 bank-details-edit d-none">
                                <label class="form-label small fw-bold mb-1" id="lbl_edit_chq_no">Trxn / Cheque
                                    No.</label>
                                <input type="text" id="edit_chq_no" name="chq_no" class="form-control">
                            </div>
                            <div class="col-6 col-md-3 mt-2 bank-details-edit d-none">
                                <label class="form-label small fw-bold mb-1">Trxn Date</label>
                                <input type="date" id="edit_chq_date" name="chq_date" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-white border-top py-2 px-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm fw-bold px-3"
                            data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-bold px-4 shadow-sm"
                            id="btnUpdateReceipt">
                            <i class="fa-solid fa-floppy-disk me-1"></i>Update Receipt Details
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal 4: Member Debit Vouchers Drilldown Modal (Paid Commission / T.D.S Paid) --}}
    <div class="modal fade" id="memberDvsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg rounded-3">
                <div class="modal-header bg-dark text-white py-2 px-3">
                    <div style="min-width: 0;">
                        <h6 class="modal-title fw-bold mb-0" id="dvModalTitle" style="font-size: 0.92rem;">Debit Vouchers
                        </h6>
                        <div class="small opacity-75 text-truncate" id="dvModalSubtitle" style="font-size: 0.74rem;">
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-2 p-md-3">
                    <div id="dvModalLoader" class="text-center py-4">
                        <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                        <div class="mt-2 small text-muted">Loading debit vouchers...</div>
                    </div>
                    <div id="dvModalError" class="alert alert-danger d-none py-2 px-3 small"></div>

                    <div id="dvModalContent" class="d-none">
                        {{-- Desktop Table --}}
                        <div class="d-none d-md-block table-responsive">
                            <table class="table table-sm table-bordered table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 55px;">Sl No</th>
                                        <th>DV No</th>
                                        <th class="text-end">Amount (₹)</th>
                                        <th class="text-center" style="width: 130px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="dvModalTableBody"></tbody>
                                <tfoot class="table-light fw-bold" id="dvModalTableFoot"></tfoot>
                            </table>
                        </div>

                        {{-- Mobile Cards (Zero Table on Mobile) --}}
                        <div class="d-md-none" id="dvModalMobileCards"></div>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 border-top">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal 5: Inline Debit Voucher Edit Modal --}}
    <div class="modal fade" id="editDvModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md">
            <div class="modal-content border-primary border-2 shadow-lg rounded-3">
                <form id="editDvForm">
                    <div class="modal-header bg-primary text-white py-2 px-3">
                        <h6 class="modal-title fw-bold mb-0" style="font-size: 0.92rem;">
                            <i class="fa-solid fa-pen-to-square me-1"></i>Edit Debit Voucher
                        </h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body bg-light p-3">
                        <div id="editDvLoader" class="text-center py-3 d-none">
                            <div class="spinner-border spinner-border-sm text-primary"></div>
                        </div>
                        <div id="editDvError" class="alert alert-danger d-none py-2 px-3 small"></div>

                        <input type="hidden" id="edit_dv_id">
                        <input type="hidden" id="edit_dv_company_id" name="company_id">
                        <input type="hidden" id="edit_dv_branch_id" name="branch_id">
                        <input type="hidden" id="edit_dv_head_of_account" name="head_of_account">
                        <input type="hidden" id="edit_dv_paid_to" name="paid_to">
                        <input type="hidden" id="edit_dv_treated_as" name="treated_as">

                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label small fw-bold text-secondary mb-1">Head of Account</label>
                                <input type="text" id="edit_dv_hoa_label"
                                    class="form-control form-control-sm bg-white" readonly>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold mb-1">DV No <span
                                        class="text-danger">*</span></label>
                                <input type="text" id="edit_dv_no" name="dv_no"
                                    class="form-control form-control-sm fw-bold" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold mb-1">Voucher Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" id="edit_dv_date" name="voucher_date"
                                    class="form-control form-control-sm fw-bold" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold text-success mb-1">Amount (₹) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" id="edit_dv_amount" name="amount"
                                    class="form-control form-control-sm fw-bold border-success text-success" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold mb-1">Payment Mode</label>
                                <select id="edit_dv_payment_mode" name="payment_mode"
                                    class="form-select form-select-sm fw-bold">
                                    <option value="Cash">Cash</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="NEFT">NEFT</option>
                                    <option value="RTGS">RTGS</option>
                                    <option value="IMPS">IMPS</option>
                                    <option value="UPI">UPI</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold mb-1">Narration</label>
                                <textarea id="edit_dv_narration" name="narration" rows="2" class="form-control form-control-sm"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-white border-top py-2 px-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm fw-bold"
                            data-bs-dismiss="modal">Close</button>
                        <button type="submit" id="btnSaveDvEdit" class="btn btn-primary btn-sm fw-bold px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i>Update DV
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Full-Screen Red Unauthorized Print Blocker --}}
    <div id="commUnauthorizedOverlay" class="d-none"
        style="position:fixed;inset:0;z-index:99999;background:#dc2626;color:#fff;display:flex;align-items:center;justify-content:center;text-align:center;padding:24px;">
        <div style="max-width:480px;">
            <div style="font-size:54px;line-height:1;margin-bottom:14px;">&#9888;</div>
            <h2 class="fw-bold mb-2">Unauthorized Access</h2>
            <p class="mb-4" style="font-size:16px;">You do not have permission to print this Commission Sheet.</p>
            <button type="button" id="btnCloseCommUnauthorized"
                class="btn btn-light text-danger fw-bold px-4 py-2 rounded-pill">
                Close
            </button>
        </div>
    </div>


@endsection

@push('scripts')
    <script>
        (function($) {
            'use strict';

            function getPortalPrefix() {
                const path = window.location.pathname.toLowerCase();
                if (path.startsWith('/member/')) return 'member';
                if (path.startsWith('/employee/')) return 'employee';
                if (path.startsWith('/ceo/')) return 'ceo';
                return 'admin';
            }

            function getAuthToken() {
                const portal = getPortalPrefix();
                if (portal === 'member') return localStorage.getItem('mem_token') || localStorage.getItem(
                    'member_token') || '';
                if (portal === 'employee') return localStorage.getItem('emp_token') || localStorage.getItem(
                    'admin_token') || '';
                return localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || localStorage.getItem(
                    'mem_token') || localStorage.getItem('member_token') || '';
            }



            const portalPrefix = getPortalPrefix();
            const authToken = getAuthToken();
            const urlParams = new URLSearchParams(window.location.search);

            if (portalPrefix === 'member') {
                $('#btnBackToFilter').remove();
            } else {
                $('#btnBackToFilter').attr('href', `/${portalPrefix}/commission-sheet/generate`);
            }


            function fmtMoney(val) {
                const num = Number(val || 0);
                const absStr = Math.abs(num).toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                return (num < 0 ? '-₹' : '₹') + absStr;
            }

            function fmtNum(val) {
                const num = Number(val || 0);
                const absStr = Math.abs(num).toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                return (num < 0 ? '-' : '') + absStr;
            }

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function normalizePbSearch(val) {
                return String(val ?? '')
                    .toLowerCase()
                    .replace(/pb\s*#?/gi, '')
                    .replace(/#/g, '')
                    .trim();
            }


            let currentReport = null;
            let loadedSheets = [];
            let lastReceiptFilter = null; // For refreshing Modal 1 after inline edit
            let lastDvFilter = null;

            // =========================================================================
            // A. COMBINED SHEET RENDERERS (Existing)
            // =========================================================================
            function renderPassbookMobileAccordion(sheet, sIdx) {
                if (!sheet.passbooks || sheet.passbooks.length === 0) {
                    return `<div class="alert alert-light border text-center text-muted small py-2 mb-0">No commissionable passbooks found for this period.</div>`;
                }

                const accId = `pbAcc_${sIdx}`;
                let html = `
            <div class="d-flex justify-content-between align-items-center mb-1 px-1">
                <span class="small fw-semibold text-muted" style="font-size: 0.78rem;">${sheet.passbooks.length} Passbook(s)</span>
                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 btn-toggle-all-pb"
                    style="font-size: 0.75rem;" data-target="#${accId}" data-expanded="false">
                    Expand All
                </button>
            </div>
            <div class="accordion cs-pb-accordion" id="${accId}">
        `;

                sheet.passbooks.forEach(function(pb, pIdx) {
                    const itemId = `pbItem_${sIdx}_${pIdx}`;
                    const netCls = pb.net_payable_commission < 0 ? 'text-danger' : 'text-success';
                    const pbSearchVal = normalizePbSearch(pb.passbook_no);

                    html += `
                <div class="accordion-item comm-searchable-row" data-pb="${escapeHtml(pbSearchVal)}">

                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#${itemId}">
                            <div class="w-100 pe-1" style="min-width: 0;">
                                <div class="d-flex justify-content-between align-items-center gap-1">
                                    <span class="fw-bold text-primary">PB #${escapeHtml(pb.passbook_no)}</span>
                                    <span class="fw-bold ${netCls}">${fmtMoney(pb.net_payable_commission)}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center text-muted mt-1 gap-2" style="font-size: 0.76rem;">
                                    <span class="text-truncate">${escapeHtml(pb.customer_name)}</span>
                                    <span class="text-nowrap">Coll: ${fmtMoney(pb.commissionable_collection)}</span>
                                </div>
                            </div>
                        </button>
                    </h2>
                    <div id="${itemId}" class="accordion-collapse collapse">
                        <div class="accordion-body">
                            <div class="row g-1">
                                <div class="col-6">
                                    <div class="cs-metric-box h-100">
                                        <div class="text-muted mb-1" style="font-size: 0.72rem;">Plot Commission</div>
                                        <button type="button" class="btn btn-primary cs-pill-btn w-100 btn-open-cadre"
                                            data-sidx="${sIdx}" data-pidx="${pIdx}" data-type="plot">
                                            ${fmtMoney(pb.plot_commission_total)} <i class="fa-solid fa-eye ms-1"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="cs-metric-box h-100">
                                        <div class="text-muted mb-1" style="font-size: 0.72rem;">Construction Comm.</div>
                                        <button type="button" class="btn btn-info text-white cs-pill-btn w-100 btn-open-cadre"
                                            data-sidx="${sIdx}" data-pidx="${pIdx}" data-type="construction">
                                            ${fmtMoney(pb.construction_commission_total)} <i class="fa-solid fa-eye ms-1"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="cs-metric-box">
                                        <div class="text-muted" style="font-size: 0.72rem;">Cadre Sacrifice</div>
                                        <div class="fw-bold text-danger" style="font-size: 0.85rem;">
                                            ${pb.cadre_sacrifice_total > 0 ? '-' + fmtMoney(pb.cadre_sacrifice_total) : '₹0.00'}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="cs-metric-box">
                                        <div class="text-muted" style="font-size: 0.72rem;">Net Payable</div>
                                        <div class="fw-bold ${netCls}" style="font-size: 0.85rem;">${fmtMoney(pb.net_payable_commission)}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
                });

                html += `</div>`;
                return html;
            }

            function renderPassbookDesktopTable(sheet, sIdx) {
                if (!sheet.passbooks || sheet.passbooks.length === 0) {
                    return `<div class="alert alert-light border text-center text-muted small py-2 mb-0">No commissionable passbooks found for this period.</div>`;
                }

                let rowsHtml = '';
                sheet.passbooks.forEach(function(pb, pIdx) {
                    const netCls = pb.net_payable_commission < 0 ? 'text-danger' : 'text-success';
                    const pbSearchVal = normalizePbSearch(pb.passbook_no);
                    rowsHtml += `
                <tr class="comm-searchable-row" data-pb="${escapeHtml(pbSearchVal)}">

                    <td class="text-center text-muted">${pIdx + 1}</td>
                    <td class="fw-bold text-primary">PB #${escapeHtml(pb.passbook_no)}</td>
                    <td>${escapeHtml(pb.customer_name)}</td>
                    <td class="text-end fw-semibold">${fmtMoney(pb.commissionable_collection)}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-outline-primary cs-pill-btn btn-open-cadre"
                            data-sidx="${sIdx}" data-pidx="${pIdx}" data-type="plot">
                            ${fmtMoney(pb.plot_commission_total)}
                            <span class="badge bg-primary-subtle text-primary ms-1">${pb.plot_percent_total}%</span>
                        </button>
                    </td>
                    <td class="text-end">
                        <button type="button" class="btn btn-outline-info cs-pill-btn btn-open-cadre"
                            data-sidx="${sIdx}" data-pidx="${pIdx}" data-type="construction">
                            ${fmtMoney(pb.construction_commission_total)}
                            <span class="badge bg-info-subtle text-info ms-1">${pb.construction_percent_total}%</span>
                        </button>
                    </td>
                    <td class="text-end text-danger fw-semibold">
                        ${pb.cadre_sacrifice_total > 0 ? '-' + fmtMoney(pb.cadre_sacrifice_total) : '₹0.00'}
                    </td>
                    <td class="text-end fw-bold ${netCls}">${fmtMoney(pb.net_payable_commission)}</td>
                </tr>
            `;
                });

                return `
            <div class="table-responsive">
                <table class="table table-sm table-hover table-bordered align-middle mb-0 bg-white">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width:42px;">#</th>
                            <th>Passbook No</th>
                            <th>Customer Name</th>
                            <th class="text-end">Commissionable Collection</th>
                            <th class="text-end">Plot Commission</th>
                            <th class="text-end">Construction Comm.</th>
                            <th class="text-end">Cadre Sacrifice</th>
                            <th class="text-end">Net Payable</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
            </div>
        `;
            }

            function renderCommissionSummaryCard(sheet) {
                const cs = sheet.commission_summary;
                const balCls = cs.final_net_balance < 0 ? 'text-danger' : 'text-success';
                const advRemCls = cs.remaining_advance > 0 ? 'text-danger' : 'text-dark';

                return `
            <div class="card border shadow-sm rounded-3 mt-2">
                <div class="card-header bg-dark text-white fw-bold py-2 px-2 px-md-3" style="font-size: 0.86rem;">
                    <i class="fa-solid fa-calculator me-1"></i>Commission Summary — ${escapeHtml(sheet.company.company_name)}
                </div>
                <div class="card-body p-2 p-md-3">
                    <div class="row g-2 g-md-3">
                        <div class="col-12 col-lg-6">
                            <div class="cs-summary-row"><span class="text-muted">Grand Total Collection</span><span class="fw-semibold">${fmtMoney(cs.grand_total_collection)}</span></div>
                            <div class="cs-summary-row"><span class="text-muted">Grand Total Plot Comm.</span><span class="fw-semibold text-primary">${fmtMoney(cs.grand_total_plot_commission)}</span></div>
                            <div class="cs-summary-row"><span class="text-muted">Grand Total Const. Comm.</span><span class="fw-semibold text-info">${fmtMoney(cs.grand_total_construction_commission)}</span></div>
                            <div class="cs-summary-row"><span class="text-muted">Grand Total Cadre Sacrifice</span><span class="fw-semibold text-danger">-${fmtMoney(cs.grand_total_cadre_sacrifice)}</span></div>
                            <div class="cs-summary-row bg-light px-2 rounded"><span class="fw-bold">Grand Total Net Payable</span><span class="fw-bold text-primary">${fmtMoney(cs.grand_total_net_payable)}</span></div>
                            <div class="cs-summary-row"><span class="text-muted">Net Comm. (Reverse Gross-up)</span><span class="fw-semibold">${fmtMoney(cs.grand_total_net_commission)}</span></div>
                            <div class="cs-summary-row"><span class="text-muted">TDS (${cs.tds_percent}%)</span><span class="fw-semibold text-warning-emphasis">${fmtMoney(cs.total_tds_amount)}</span></div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="cs-summary-row"><span class="text-muted">Total Advance Taken</span><span class="fw-semibold">${fmtMoney(cs.total_advance_taken)}</span></div>
                            <div class="cs-summary-row"><span class="text-muted">Advance Repaid</span><span class="fw-semibold text-success">${fmtMoney(cs.advance_repaid)}</span></div>
                            <div class="cs-summary-row"><span class="text-muted">Remaining Advance</span><span class="fw-bold ${advRemCls}">${fmtMoney(cs.remaining_advance)}</span></div>
                            <div class="cs-summary-row"><span class="text-muted">Commission Already Paid</span><span class="fw-semibold">${fmtMoney(cs.commission_already_paid)}</span></div>
                            <div class="cs-summary-row mt-1 p-2 rounded ${cs.final_net_balance < 0 ? 'bg-danger-subtle' : 'bg-success-subtle'}">
                                <span class="fw-bold">Final Net Balance</span>
                                <span class="fw-bold fs-6 ${balCls}">${fmtMoney(cs.final_net_balance)}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
            }

            function renderSiteVisitCard(sheet, sIdx) {
                const sv = sheet.site_visit_summary;
                const svRemCls = sv.remaining_site_visit_balance < 0 ? 'text-danger' : 'text-info-emphasis';
                const svCollapseId = `svList_${sIdx}`;

                let desktopRowsHtml = '';
                let mobileCardsHtml = '';

                if (sv.items && sv.items.length > 0) {
                    sv.items.forEach(function(item, idx) {
                        desktopRowsHtml += `
                    <tr>
                        <td class="text-center">${idx + 1}</td>
                        <td class="fw-semibold">PB #${escapeHtml(item.passbook_no)}</td>
                        <td>${escapeHtml(item.customer_name)}</td>
                        <td class="text-center">${escapeHtml(item.milestone_date)}</td>
                        <td class="text-end fw-semibold">${fmtMoney(item.site_visit_amount)}</td>
                    </tr>
                `;
                        mobileCardsHtml += `
                    <div class="cs-sv-card-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-primary" style="font-size: 0.84rem;">PB #${escapeHtml(item.passbook_no)}</span>
                            <span class="fw-bold text-dark" style="font-size: 0.86rem;">${fmtMoney(item.site_visit_amount)}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center text-muted mt-1" style="font-size: 0.75rem;">
                            <span class="text-truncate me-2">${escapeHtml(item.customer_name)}</span>
                            <span class="text-nowrap"><i class="fa-regular fa-calendar me-1"></i>${escapeHtml(item.milestone_date)}</span>
                        </div>
                    </div>
                `;
                    });
                } else {
                    desktopRowsHtml =
                        `<tr><td colspan="5" class="text-center text-muted small py-2">No eligible site visits in this period.</td></tr>`;
                    mobileCardsHtml =
                        `<div class="text-center text-muted small py-2">No eligible site visits in this period.</div>`;
                }

                return `
            <div class="card border-info border-2 shadow-sm rounded-3 mt-2">
                <div class="card-header bg-info-subtle text-info-emphasis d-flex flex-wrap justify-content-between align-items-center gap-1 py-2 px-2 px-md-3">
                    <div class="fw-bold" style="font-size: 0.84rem;">
                        <i class="fa-solid fa-location-dot me-1"></i>Site Visit Summary
                        <span class="badge bg-info text-dark ms-1" style="font-size: 0.68rem;">Excl. Comm &amp; TDS</span>
                    </div>
                    <button class="btn btn-sm btn-outline-info text-dark fw-semibold py-0 px-2" style="font-size: 0.76rem;"
                        type="button" data-bs-toggle="collapse" data-bs-target="#${svCollapseId}">
                        Passbooks (${sv.total_eligible_site_visits})
                    </button>
                </div>
                <div class="card-body p-2 p-md-3">
                    <div class="row g-1 g-md-2 text-center">
                        <div class="col-6 col-md-3"><div class="cs-metric-box"><div class="text-muted" style="font-size: 0.72rem;">Eligible Visits</div><div class="fw-bold">${sv.total_eligible_site_visits}</div></div></div>
                        <div class="col-6 col-md-3"><div class="cs-metric-box"><div class="text-muted" style="font-size: 0.72rem;">Total SV Amount</div><div class="fw-bold text-primary">${fmtMoney(sv.total_site_visit_amount)}</div></div></div>
                        <div class="col-6 col-md-3"><div class="cs-metric-box"><div class="text-muted" style="font-size: 0.72rem;">Already Paid</div><div class="fw-bold text-success">${fmtMoney(sv.already_paid)}</div></div></div>
                        <div class="col-6 col-md-3"><div class="cs-metric-box"><div class="text-muted" style="font-size: 0.72rem;">Remaining Bal.</div><div class="fw-bold ${svRemCls}">${fmtMoney(sv.remaining_site_visit_balance)}</div></div></div>
                    </div>
                    <div class="collapse mt-2" id="${svCollapseId}">
                        <div class="d-none d-md-block table-responsive">
                            <table class="table table-sm table-bordered table-hover align-middle mb-0 bg-white">
                                <thead class="table-light">
                                    <tr><th class="text-center" style="width:42px;">#</th><th>Passbook No</th><th>Customer Name</th><th class="text-center">Milestone Date</th><th class="text-end">Site Visit Amount</th></tr>
                                </thead>
                                <tbody>${desktopRowsHtml}</tbody>
                            </table>
                        </div>
                        <div class="d-md-none">${mobileCardsHtml}</div>
                    </div>
                </div>
            </div>
        `;
            }

            // =========================================================================
            // B. PLOT / CONSTRUCTION MATRIX RENDERERS (Desktop Table + Mobile Cards)
            // =========================================================================
            function renderMatrixDesktopTable(sheet, matrixCadres, canDrilldown) {
                if (!sheet.passbooks || sheet.passbooks.length === 0) {
                    return `<div class="alert alert-light border text-center text-muted small py-2 mb-0">No commissionable passbooks found for this sheet type &amp; period.</div>`;
                }

                const cadreSubHeaders = matrixCadres
                    .map(c => `<th>${c.designation_code ? escapeHtml(c.designation_code) : '&nbsp;'}</th>`)
                    .join('');
                let bodyHtml = '';

                sheet.passbooks.forEach(function(pb, idx) {
                    const pbDisplay = `PB #${escapeHtml(pb.passbook_no)}` +
                        (pb.booking_number ?
                            `<div class="text-muted" style="font-size:0.68rem;">${escapeHtml(pb.booking_number)}</div>` :
                            '');

                    const plotHtml = pb.is_booking_cancelled ?
                        `<span class="badge bg-danger">Cancelled</span>` :
                        escapeHtml(pb.plot_no || '-');

                    const totalAmtHtml = canDrilldown ?
                        `<button type="button" class="cs-amt-link btn-open-receipts"
                        data-company-id="${sheet.company_id}" data-pb="${escapeHtml(pb.passbook_no)}"
                        data-customer="${escapeHtml(pb.customer_name)}" data-mode="total_amt">
                        ${fmtNum(pb.total_amt)}
                   </button>` :
                        fmtNum(pb.total_amt);

                    const depositAmtHtml = canDrilldown ?
                        `<button type="button" class="cs-amt-link btn-open-receipts"
                        data-company-id="${sheet.company_id}" data-pb="${escapeHtml(pb.passbook_no)}"
                        data-customer="${escapeHtml(pb.customer_name)}" data-mode="deposit_amt">
                        ${fmtNum(pb.deposit_amt)}
                   </button>` :
                        fmtNum(pb.deposit_amt);

                    let cadreCells = '';
                    matrixCadres.forEach(function(c) {
                        const val = pb.cadre_amounts ? pb.cadre_amounts[c.position] : null;
                        if (val === null || val === undefined) {
                            cadreCells += `<td class="text-center text-muted">-</td>`;
                        } else {
                            const cls = Number(val) < 0 ? 'text-danger fw-bold' : '';
                            cadreCells += `<td class="text-end ${cls}">${fmtNum(val)}</td>`;
                        }
                    });

                    const commCls = Number(pb.matrix_total_comm) < 0 ? 'text-danger' : 'text-success';
                    const monCls = Number(pb.mon_dip) < 0 ? 'text-danger' : 'text-dark';

                    const monDipHtml = canDrilldown ?
                        `<button type="button" class="cs-amt-link mon-dip-link btn-open-receipts"
                        data-company-id="${sheet.company_id}" data-pb="${escapeHtml(pb.passbook_no)}"
                        data-customer="${escapeHtml(pb.customer_name)}" data-mode="mon_dip">
                        ${fmtNum(pb.mon_dip)}
                   </button>` :
                        fmtNum(pb.mon_dip);

                    const pbSearchVal = normalizePbSearch(pb.passbook_no);
                    bodyHtml += `
                <tr class="comm-searchable-row" data-pb="${escapeHtml(pbSearchVal)}">
                    <td class="text-center">${idx + 1}</td>
                    <td class="fw-semibold">${pbDisplay}</td>

                    <td class="text-center">${plotHtml}</td>
                    <td class="text-end">${Number(pb.area_sqft || 0) > 0 ? Number(pb.area_sqft).toFixed(2) : '-'}</td>
                    <td class="text-center fw-semibold">${escapeHtml(pb.cadre_range_label || '-')}</td>
                    <td class="text-end">${totalAmtHtml}</td>
                    <td class="text-end">${depositAmtHtml}</td>
                    ${cadreCells}
                    <td class="text-end fw-bold ${commCls}">${fmtNum(pb.matrix_total_comm)}</td>
                    <td class="text-end fw-semibold ${monCls}">${monDipHtml}</td>
                </tr>
            `;
                });

                // Bottom Total Row (Total Amt. to Mon Dip, negative allowed)
                const mt = sheet.matrix_totals || {};
                let cadreTotalCells = '';
                matrixCadres.forEach(function(c) {
                    const tv = (mt.cadre_totals && mt.cadre_totals[c.position] !== undefined) ? Number(mt
                        .cadre_totals[c.position]) : 0;
                    cadreTotalCells += `<td class="text-end ${tv < 0 ? 'text-danger' : ''}">${fmtNum(tv)}</td>`;
                });

                const footHtml = `
            <tr>
                <td colspan="5" class="text-end text-uppercase">Total</td>
                <td class="text-end ${Number(mt.total_amt) < 0 ? 'text-danger' : ''}">${fmtNum(mt.total_amt)}</td>
                <td class="text-end ${Number(mt.deposit_amt) < 0 ? 'text-danger' : ''}">${fmtNum(mt.deposit_amt)}</td>
                ${cadreTotalCells}
                <td class="text-end ${Number(mt.total_comm) < 0 ? 'text-danger' : 'text-success'}">${fmtNum(mt.total_comm)}</td>
                <td class="text-end ${Number(mt.mon_dip) < 0 ? 'text-danger' : ''}">${fmtNum(mt.mon_dip)}</td>
            </tr>
        `;

                return `
            <div class="table-responsive">
                <table class="table table-bordered table-hover cs-matrix-table mb-0 bg-white">
                    <thead>
                        <tr>
                            <th rowspan="2">Sl No</th>
                            <th rowspan="2">PB No. / Booking ID</th>
                            <th rowspan="2">Plot No.</th>
                            <th rowspan="2">Area (Sqft)</th>
                            <th rowspan="2">Cadre</th>
                            <th rowspan="2">Total Amt.</th>
                            <th rowspan="2">Deposit Amt.</th>
                            <th colspan="${matrixCadres.length}">Cadre</th>
                            <th rowspan="2">Total Comm</th>
                            <th rowspan="2">Mon Dip</th>
                        </tr>
                        <tr class="cadre-subhead">
                            ${cadreSubHeaders}
                        </tr>
                    </thead>
                    <tbody>${bodyHtml}</tbody>
                    <tfoot>${footHtml}</tfoot>
                </table>
            </div>
        `;
            }

            function renderMatrixMobileCards(sheet, sIdx, matrixCadres, canDrilldown) {
                if (!sheet.passbooks || sheet.passbooks.length === 0) {
                    return `<div class="alert alert-light border text-center text-muted small py-2 mb-0">No commissionable passbooks found for this sheet type &amp; period.</div>`;
                }

                const accId = `mxAcc_${sIdx}`;
                let html = `
            <div class="d-flex justify-content-between align-items-center mb-1 px-1">
                <span class="small fw-semibold text-muted" style="font-size: 0.78rem;">${sheet.passbooks.length} Passbook(s)</span>
                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 btn-toggle-all-pb"
                    style="font-size: 0.75rem;" data-target="#${accId}" data-expanded="false">
                    Expand All
                </button>
            </div>
            <div class="accordion cs-pb-accordion" id="${accId}">
        `;

                sheet.passbooks.forEach(function(pb, pIdx) {
                    const itemId = `mxItem_${sIdx}_${pIdx}`;
                    const commCls = Number(pb.matrix_total_comm) < 0 ? 'text-danger' : 'text-success';
                    const plotBadge = pb.is_booking_cancelled ?
                        `<span class="badge bg-danger">Cancelled</span>` :
                        `<span class="badge bg-secondary-subtle text-dark">Plot: ${escapeHtml(pb.plot_no || '-')}</span>`;

                    const totalAmtEl = canDrilldown ?
                        `<button type="button" class="cs-amt-link btn-open-receipts" style="font-size:0.84rem;"
                        data-company-id="${sheet.company_id}" data-pb="${escapeHtml(pb.passbook_no)}"
                        data-customer="${escapeHtml(pb.customer_name)}" data-mode="total_amt">
                        ${fmtMoney(pb.total_amt)} <i class="fa-solid fa-up-right-from-square ms-1" style="font-size:0.68rem;"></i>
                   </button>` :
                        `<span class="fw-bold">${fmtMoney(pb.total_amt)}</span>`;

                    const depAmtEl = canDrilldown ?
                        `<button type="button" class="cs-amt-link btn-open-receipts" style="font-size:0.84rem;"
                        data-company-id="${sheet.company_id}" data-pb="${escapeHtml(pb.passbook_no)}"
                        data-customer="${escapeHtml(pb.customer_name)}" data-mode="deposit_amt">
                        ${fmtMoney(pb.deposit_amt)} <i class="fa-solid fa-up-right-from-square ms-1" style="font-size:0.68rem;"></i>
                   </button>` :
                        `<span class="fw-bold">${fmtMoney(pb.deposit_amt)}</span>`;

                    const monDipEl = canDrilldown ?
                        `<button type="button" class="cs-amt-link mon-dip-link btn-open-receipts" style="font-size:0.84rem;"
                        data-company-id="${sheet.company_id}" data-pb="${escapeHtml(pb.passbook_no)}"
                        data-customer="${escapeHtml(pb.customer_name)}" data-mode="mon_dip">
                        ${fmtMoney(pb.mon_dip)} <i class="fa-solid fa-up-right-from-square ms-1" style="font-size:0.68rem;"></i>
                   </button>` :
                        `<span class="fw-bold ${Number(pb.mon_dip) < 0 ? 'text-danger' : 'text-dark'}" style="font-size:0.84rem;">${fmtMoney(pb.mon_dip)}</span>`;

                    let cadreChips = '';
                    matrixCadres.forEach(function(c) {
                        const val = pb.cadre_amounts ? pb.cadre_amounts[c.position] : null;
                        if (val !== null && val !== undefined) {
                            cadreChips += `
                        <span class="badge bg-white text-dark border px-2 py-1" style="font-size:0.74rem;">
                            ${escapeHtml(c.designation_code)}: <strong class="text-primary">${fmtNum(val)}</strong>
                        </span>
                    `;
                        }
                    });

                    const pbSearchVal = normalizePbSearch(pb.passbook_no);
                    html += `
                <div class="accordion-item comm-searchable-row" data-pb="${escapeHtml(pbSearchVal)}">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#${itemId}">
                            <div class="w-100 pe-1" style="min-width: 0;">
                                <div class="d-flex justify-content-between align-items-center gap-1">
                                    <span class="fw-bold text-primary">PB #${escapeHtml(pb.passbook_no)}</span>

                                    <span class="fw-bold ${commCls}">${fmtMoney(pb.matrix_total_comm)}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center text-muted mt-1 gap-1" style="font-size: 0.74rem;">
                                    <span>${plotBadge} &nbsp; ${Number(pb.area_sqft || 0) > 0 ? Number(pb.area_sqft).toFixed(0) + ' sqft' : ''}</span>
                                    <span class="fw-semibold text-dark">${escapeHtml(pb.cadre_range_label || '-')}</span>
                                </div>
                            </div>
                        </button>
                    </h2>
                    <div id="${itemId}" class="accordion-collapse collapse">
                        <div class="accordion-body">
                            <div class="row g-1 mb-2">
                                <div class="col-6">
                                    <div class="cs-metric-box">
                                        <div class="text-muted" style="font-size:0.7rem;">Total Amt.</div>
                                        <div>${totalAmtEl}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="cs-metric-box">
                                        <div class="text-muted" style="font-size:0.7rem;">Deposit Amt.</div>
                                        <div>${depAmtEl}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="cs-metric-box">
                                        <div class="text-muted" style="font-size:0.7rem;">Total Comm</div>
                                        <div class="fw-bold ${commCls}" style="font-size:0.84rem;">${fmtMoney(pb.matrix_total_comm)}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="cs-metric-box">
                                        <div class="text-muted" style="font-size:0.7rem;">Mon Dip</div>
                                        <div>${monDipEl}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                ${cadreChips || '<span class="text-muted small">No cadres</span>'}
                            </div>
                        </div>
                    </div>
                </div>
            `;
                });

                html += `</div>`;

                // Mobile Bottom Totals Card
                const mt = sheet.matrix_totals || {};
                html += `
            <div class="card border-dark mt-2">
                <div class="card-header bg-dark text-white py-1 px-2 fw-bold" style="font-size:0.8rem;">Totals</div>
                <div class="card-body p-2">
                    <div class="cs-summary-row"><span>Total Amt.</span><strong>${fmtMoney(mt.total_amt)}</strong></div>
                    <div class="cs-summary-row"><span>Deposit Amt.</span><strong>${fmtMoney(mt.deposit_amt)}</strong></div>
                    <div class="cs-summary-row"><span>Total Comm</span><strong class="${Number(mt.total_comm) < 0 ? 'text-danger' : 'text-success'}">${fmtMoney(mt.total_comm)}</strong></div>
                    <div class="cs-summary-row"><span>Mon Dip</span><strong class="${Number(mt.mon_dip) < 0 ? 'text-danger' : ''}">${fmtMoney(mt.mon_dip)}</strong></div>
                </div>
            </div>
        `;

                return html;
            }

            // =========================================================================
            // STATEMENT SUMMARY (3 Columns × 3 Rows — Desktop Table + Mobile Cards)
            // =========================================================================
            function renderStatementSummary(sheet, canDrilldown) {
                const ss = sheet.statement_summary;
                if (!ss) return '';

                const tdsPct = Number(ss.tds_percent || 0);
                const valCls = (v, posCls = 'text-dark') => Number(v || 0) < 0 ? 'text-danger' : posCls;

                const paidCommEl = canDrilldown ?
                    `<button type="button" class="cs-amt-link btn-open-member-dvs"
                    data-company-id="${sheet.company_id}" data-member-id="${escapeHtml(sheet.member.member_id)}"
                    data-member-name="${escapeHtml(sheet.member.member_name)}" data-payout-type="commission">
                    ${fmtMoney(ss.paid_commission)}
               </button>` :
                    `<span class="cs-stmt-val ${valCls(ss.paid_commission)}">${fmtMoney(ss.paid_commission)}</span>`;

                const tdsPaidEl = canDrilldown ?
                    `<button type="button" class="cs-amt-link btn-open-member-dvs"
                    data-company-id="${sheet.company_id}" data-member-id="${escapeHtml(sheet.member.member_id)}"
                    data-member-name="${escapeHtml(sheet.member.member_name)}" data-payout-type="tds">
                    ${fmtMoney(ss.tds_paid)}
               </button>` :
                    `<span class="fw-bold ${valCls(ss.tds_paid, 'text-success')}">${fmtMoney(ss.tds_paid)}</span>`;

                // Desktop: 3 Columns × 3 Rows Bordered Table
                const desktopHtml = `
            <div class="d-none d-md-block mt-3">
                <div class="table-responsive">
                    <table class="table table-bordered cs-stmt-table">
                        <thead>
                            <tr>
                                <th>Generated Commission</th>
                                <th>Paid Commission &amp; TDS Paid</th>
                                <th>Eligibility &amp; Remaining Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="cs-stmt-cell">
                                        <span class="cs-stmt-label">Total Generated Commission</span>
                                        <span class="cs-stmt-val ${valCls(ss.total_generated_commission, 'text-primary')}">${fmtMoney(ss.total_generated_commission)}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="cs-stmt-cell">
                                        <span class="cs-stmt-label">Paid Commission</span>
                                        <span>${paidCommEl}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="cs-stmt-cell">
                                        <span class="cs-stmt-label">Eligibility Commission</span>
                                        <span class="cs-stmt-val ${valCls(ss.eligibility_commission, 'text-primary')}">${fmtMoney(ss.eligibility_commission)}</span>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="cs-stmt-cell">
                                        <span class="cs-stmt-label">TDS on Total Generated Comm. (${tdsPct}%)</span>
                                        <span class="cs-stmt-val ${valCls(ss.tds_on_generated)}">${fmtMoney(ss.tds_on_generated)}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="cs-stmt-cell">
                                        <span class="cs-stmt-label">Paid Comm. (Without TDS Deduction)</span>
                                        <span class="cs-stmt-val ${valCls(ss.paid_comm_without_tds)}">${fmtMoney(ss.paid_comm_without_tds)}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="cs-stmt-cell">
                                        <span class="cs-stmt-label">TDS on Remaining Balance (${tdsPct}%)</span>
                                        <span class="cs-stmt-val ${valCls(ss.tds_on_remaining)}">${fmtMoney(ss.tds_on_remaining)}</span>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="bg-light">
                                    <div class="cs-stmt-cell">
                                        <span class="cs-stmt-label text-dark">After TDS Total Commission</span>
                                        <span class="cs-stmt-val ${valCls(ss.after_tds_total_commission, 'text-success')}">${fmtMoney(ss.after_tds_total_commission)}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="cs-stmt-cell">
                                        <span class="cs-stmt-label">Total TDS Gen (On Paid Amt.)</span>
                                        <span class="cs-stmt-val ${valCls(ss.total_tds_gen_on_paid)}">${fmtMoney(ss.total_tds_gen_on_paid)}</span>
                                    </div>
                                    <hr class="cs-stmt-hr">
                                    <div class="cs-tds-split">
                                        <div><span class="text-muted fw-semibold">T.D.S Paid:</span> ${tdsPaidEl}</div>
                                        <div><span class="text-muted fw-semibold">Unpaid:</span> <strong class="${valCls(ss.tds_unpaid, 'text-warning-emphasis')}">${fmtMoney(ss.tds_unpaid)}</strong></div>
                                    </div>
                                </td>
                                <td class="bg-light">
                                    <div class="cs-stmt-cell">
                                        <span class="cs-stmt-label text-dark">Net Eligibility Commission</span>
                                        <span class="cs-stmt-val fs-6 ${valCls(ss.net_eligibility_commission, 'text-success')}">${fmtMoney(ss.net_eligibility_commission)}</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        `;

                // Mobile: 3 Stacked Cards (Zero Table on Mobile)
                const mobileHtml = `
            <div class="d-md-none mt-2">
                <div class="card border shadow-sm rounded-3 mb-2">
                    <div class="card-header bg-dark text-white py-1 px-2 fw-bold" style="font-size:0.8rem;">1. Generated Commission</div>
                    <div class="card-body p-2">
                        <div class="cs-summary-row"><span>Total Generated Commission</span><strong class="${valCls(ss.total_generated_commission, 'text-primary')}">${fmtMoney(ss.total_generated_commission)}</strong></div>
                        <div class="cs-summary-row"><span>TDS on Total Generated (${tdsPct}%)</span><strong class="${valCls(ss.tds_on_generated)}">${fmtMoney(ss.tds_on_generated)}</strong></div>
                        <div class="cs-summary-row bg-light px-2 rounded"><span class="fw-bold">After TDS Total Commission</span><strong class="${valCls(ss.after_tds_total_commission, 'text-success')}">${fmtMoney(ss.after_tds_total_commission)}</strong></div>
                    </div>
                </div>

                <div class="card border shadow-sm rounded-3 mb-2">
                    <div class="card-header bg-primary text-white py-1 px-2 fw-bold" style="font-size:0.8rem;">2. Paid Commission &amp; TDS Paid</div>
                    <div class="card-body p-2">
                        <div class="cs-summary-row"><span>Paid Commission</span><span>${paidCommEl}</span></div>
                        <div class="cs-summary-row"><span>Paid Comm. (Without TDS)</span><strong class="${valCls(ss.paid_comm_without_tds)}">${fmtMoney(ss.paid_comm_without_tds)}</strong></div>
                        <div class="cs-summary-row"><span>Total TDS Gen (On Paid)</span><strong class="${valCls(ss.total_tds_gen_on_paid)}">${fmtMoney(ss.total_tds_gen_on_paid)}</strong></div>
                        <hr class="cs-stmt-hr">
                        <div class="cs-tds-split">
                            <div><span class="text-muted fw-semibold">T.D.S Paid:</span> ${tdsPaidEl}</div>
                            <div><span class="text-muted fw-semibold">Unpaid:</span> <strong class="${valCls(ss.tds_unpaid, 'text-warning-emphasis')}">${fmtMoney(ss.tds_unpaid)}</strong></div>
                        </div>
                    </div>
                </div>

                <div class="card border shadow-sm rounded-3">
                    <div class="card-header bg-success text-white py-1 px-2 fw-bold" style="font-size:0.8rem;">3. Eligibility &amp; Remaining Balance</div>
                    <div class="card-body p-2">
                        <div class="cs-summary-row"><span>Eligibility Commission</span><strong class="${valCls(ss.eligibility_commission, 'text-primary')}">${fmtMoney(ss.eligibility_commission)}</strong></div>
                        <div class="cs-summary-row"><span>TDS on Remaining (${tdsPct}%)</span><strong class="${valCls(ss.tds_on_remaining)}">${fmtMoney(ss.tds_on_remaining)}</strong></div>
                        <div class="cs-summary-row bg-light px-2 rounded"><span class="fw-bold">Net Eligibility Commission</span><strong class="${valCls(ss.net_eligibility_commission, 'text-success')}">${fmtMoney(ss.net_eligibility_commission)}</strong></div>
                    </div>
                </div>
            </div>
        `;

                return desktopHtml + mobileHtml;
            }

            // =========================================================================
            // C. MAIN RENDERER
            // =========================================================================
            function renderAllSheets(report) {
                currentReport = report;
                loadedSheets = report.sheets || [];
                const sheetType = (report.meta && report.meta.sheet_type) || 'combined';
                const isMatrix = (sheetType === 'plot' || sheetType === 'construction');
                const isMultiCompany = !!(report.meta && report.meta.is_multi_company);
                const matrixCadres = (report.meta && report.meta.matrix_cadres) || [];
                const canDrilldown = !!(report.meta && report.meta.can_drilldown_receipts);

                const $container = $('#sheetsContainer');
                $container.empty();

                $('#sheetTypeBadge').text(sheetType.toUpperCase()).removeClass('d-none');

                const pm = report.meta.primary_member;
                $('#sheetHeaderMeta').html(
                    `<strong>${escapeHtml(pm.member_name)} (${escapeHtml(pm.member_id)})</strong> | ` +
                    `${escapeHtml(report.meta.period.period_label)} | ` +
                    `Companies: <strong>${report.meta.total_companies}</strong>`
                );

                loadedSheets.forEach(function(sheet, sIdx) {
                    const sheetCadres = (sheet.matrix_cadres && sheet.matrix_cadres.length) ?
                        sheet.matrix_cadres :
                        matrixCadres;

                    const watermarkStyle = sheet.company.company_logo ?
                        `background-image: url('${escapeHtml(sheet.company.company_logo)}');` :
                        '';

                    let bodyInnerHtml = '';
                    if (isMatrix) {
                        bodyInnerHtml = `
                    <div class="d-none d-md-block">
                        ${renderMatrixDesktopTable(sheet, sheetCadres, canDrilldown)}
                    </div>
                    <div class="d-md-none">
                        ${renderMatrixMobileCards(sheet, sIdx, sheetCadres, canDrilldown)}
                    </div>
                    ${renderStatementSummary(sheet, canDrilldown)}
                `;
                    } else {
                        bodyInnerHtml = `
                    <div class="d-none d-md-block">
                        ${renderPassbookDesktopTable(sheet, sIdx)}
                    </div>
                    <div class="d-md-none">
                        ${renderPassbookMobileAccordion(sheet, sIdx)}
                    </div>
                    ${renderStatementSummary(sheet, canDrilldown)}
                    ${renderCommissionSummaryCard(sheet)}
                    ${renderSiteVisitCard(sheet, sIdx)}
                `;
                    }

                    const headerTotalVal = isMatrix ?
                        (sheet.matrix_totals ? sheet.matrix_totals.total_comm : 0) :
                        sheet.commission_summary.grand_total_net_payable;

                    if (isMultiCompany) {
                        const compCollapseId = `compSheet_${sIdx}`;
                        const isFirst = sIdx === 0;
                        $container.append(`
                    <div class="cs-company-sheet">
                        <div class="cs-watermark-bg" style="${watermarkStyle}"></div>
                        <div class="cs-sheet-inner">
                            <div class="cs-company-header d-flex flex-wrap justify-content-between align-items-center gap-1"
                                 role="button" data-bs-toggle="collapse" data-bs-target="#${compCollapseId}"
                                 aria-expanded="${isFirst ? 'true' : 'false'}">
                                <div style="min-width: 0;">
                                    <div class="fw-bold text-dark text-truncate" style="font-size: 0.9rem;">
                                        <i class="fa-solid fa-building me-1 text-primary"></i>${escapeHtml(sheet.company.company_name)}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        ID: <strong>${escapeHtml(sheet.member.member_id)}</strong>
                                        ${sheet.member.designation_name ? ' | ' + escapeHtml(sheet.member.designation_name) : ''}
                                        | PBs: <strong>${sheet.commission_summary.total_passbooks}</strong>
                                    </div>
                                </div>
                                                             <div class="d-flex flex-wrap align-items-center gap-2">
                                    <div class="input-group input-group-sm" style="width: 185px;" onclick="event.stopPropagation();">
                                        <span class="input-group-text bg-white text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                                        <input type="text" class="form-control comm-pb-search" placeholder="Search PB No (177)" autocomplete="off">
                                    </div>
                                    <span class="badge bg-primary-subtle text-primary px-2 py-1" style="font-size: 0.8rem;">
                                        ${fmtMoney(headerTotalVal)}
                                    </span>
                                    <i class="fa-solid fa-chevron-down text-muted small"></i>
                                </div>
                            </div>
                            <div id="${compCollapseId}" class="collapse ${isFirst ? 'show' : ''}">
                                <div class="cs-company-body">${bodyInnerHtml}</div>
                            </div>
                        </div>
                    </div>
                `);
                    } else {
                        $container.append(`
                    <div class="cs-company-sheet">
                        <div class="cs-watermark-bg" style="${watermarkStyle}"></div>
                        <div class="cs-sheet-inner">
                            <div class="cs-company-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div style="min-width: 0;">
                                    <div class="fw-bold text-dark text-truncate" style="font-size: 0.92rem;">
                                        <i class="fa-solid fa-building me-1 text-primary"></i>${escapeHtml(sheet.company.company_name)}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.76rem;">
                                        Member ID: <strong>${escapeHtml(sheet.member.member_id)}</strong>
                                        ${sheet.member.designation_name ? ' | ' + escapeHtml(sheet.member.designation_name) : ''}
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge bg-primary-subtle text-primary px-2 py-1" style="font-size: 0.78rem;">
                                        ${sheet.commission_summary.total_passbooks} Passbook(s)
                                    </span>
                                    <div class="input-group input-group-sm" style="width: 185px;">
                                        <span class="input-group-text bg-white text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                                        <input type="text" class="form-control comm-pb-search" placeholder="Search PB No (177)" autocomplete="off">
                                    </div>
                                </div>
                            </div>

                            <div class="cs-company-body">${bodyInnerHtml}</div>
                        </div>
                    </div>
                `);
                    }
                });

                $container.removeClass('d-none');

                const canPrint = !!(report.meta && report.meta.can_print);
                const canExport = !!(report.meta && report.meta.can_export);
                $('#btnPrintSheet').toggleClass('d-none', !canPrint);
                $('#btnExportCsv').toggleClass('d-none', !canExport);
            }

            // =========================================================================
            // D. INTERACTIONS: ACCORDION, CADRE MODAL, RECEIPT MODAL & INLINE EDIT
            // =========================================================================
            $(document).on('click', '.btn-toggle-all-pb', function() {
                const $btn = $(this);
                const target = $btn.data('target');
                const expanded = $btn.attr('data-expanded') === 'true';

                $(target).find('.accordion-collapse').each(function() {
                    const inst = bootstrap.Collapse.getOrCreateInstance(this, {
                        toggle: false
                    });
                    if (expanded) inst.hide();
                    else inst.show();
                });

                $btn.attr('data-expanded', expanded ? 'false' : 'true');
                $btn.text(expanded ? 'Expand All' : 'Collapse All');
            });

            // Passbook No. Search (User types 177 -> matches PB #177)
            $(document).on('input', '.comm-pb-search', function() {
                const q = normalizePbSearch($(this).val() || '');
                const $sheet = $(this).closest('.cs-company-sheet');

                $sheet.find('.comm-searchable-row').each(function() {
                    const pbVal = String($(this).attr('data-pb') || '');
                    $(this).toggleClass('d-none', q !== '' && !pbVal.includes(q));
                });
            });

            // Combined Sheet: Cadre Drilldown Modal


            // Combined Sheet: Cadre Drilldown Modal
            $(document).on('click', '.btn-open-cadre', function() {
                const sIdx = Number($(this).data('sidx'));
                const pIdx = Number($(this).data('pidx'));
                const type = $(this).data('type');

                const sheet = loadedSheets[sIdx];
                if (!sheet || !sheet.passbooks[pIdx]) return;

                const pb = sheet.passbooks[pIdx];
                const isPlot = type === 'plot';
                const cadres = isPlot ? (pb.plot_cadres || []) : (pb.construction_cadres || []);
                const totalAmt = isPlot ? pb.plot_commission_total : pb.construction_commission_total;
                const totalPct = isPlot ? pb.plot_percent_total : pb.construction_percent_total;

                $('#cadreModalTitle').text(isPlot ? 'Plot Commission — Cadre Breakdown' :
                    'Construction Commission — Cadre Breakdown');
                $('#cadreModalSubtitle').text(
                    `PB #${pb.passbook_no} | ${pb.customer_name} | ${sheet.company.company_name}`);
                $('#cadrePctColHeader').text(isPlot ? 'Plot %' : 'Const. %');

                let desktopBody = '';
                let mobileCards = '';

                if (cadres.length === 0) {
                    desktopBody =
                        `<tr><td colspan="5" class="text-center text-muted py-3">No cadres assigned for this commission type.</td></tr>`;
                    mobileCards =
                        `<div class="text-center text-muted small py-3">No cadres assigned for this commission type.</div>`;
                } else {
                    cadres.forEach(function(c) {
                        desktopBody += `
                    <tr>
                        <td class="fw-semibold">${escapeHtml(c.designation_name)} <span class="text-muted">(${escapeHtml(c.designation_code)})</span></td>
                        <td class="text-center"><span class="badge bg-secondary">${c.position}</span></td>
                        <td class="text-end">${Number(c.percent).toFixed(2)}%</td>
                        <td class="text-end">${fmtMoney(c.collection)}</td>
                        <td class="text-end fw-bold text-primary">${fmtMoney(c.amount)}</td>
                    </tr>
                `;
                        mobileCards += `
                    <div class="cs-cadre-card">
                        <div class="d-flex justify-content-between align-items-center gap-1">
                            <span class="fw-bold text-dark" style="font-size: 0.84rem;">${escapeHtml(c.designation_name)} <span class="text-muted">(${escapeHtml(c.designation_code)})</span></span>
                            <span class="badge bg-secondary" style="font-size: 0.7rem;">Pos ${c.position}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1" style="font-size: 0.8rem;">
                            <span class="text-muted">${isPlot ? 'Plot' : 'Const.'}: <strong>${Number(c.percent).toFixed(2)}%</strong></span>
                            <span class="text-muted">Coll: ${fmtMoney(c.collection)}</span>
                            <span class="fw-bold text-primary">${fmtMoney(c.amount)}</span>
                        </div>
                    </div>
                `;
                    });
                    mobileCards += `
                <div class="cs-cadre-card bg-light border-primary mt-2">
                    <div class="d-flex justify-content-between align-items-center fw-bold" style="font-size: 0.86rem;">
                        <span>Total (${Number(totalPct).toFixed(2)}%)</span>
                        <span class="text-success">${fmtMoney(totalAmt)}</span>
                    </div>
                </div>
            `;
                }

                $('#cadreModalBody').html(desktopBody);
                $('#cadreModalFoot').html(`
            <tr>
                <td colspan="2" class="text-end">Total</td>
                <td class="text-end">${Number(totalPct).toFixed(2)}%</td>
                <td class="text-end">${fmtMoney(pb.commissionable_collection)}</td>
                <td class="text-end text-success">${fmtMoney(totalAmt)}</td>
            </tr>
        `);
                $('#cadreModalMobileCards').html(mobileCards);

                bootstrap.Modal.getOrCreateInstance(document.getElementById('cadreDrilldownModal')).show();
            });

            // Matrix Sheet: Open Passbook Receipts Modal (Total Amt. / Deposit Amt.)
            function fetchAndRenderPassbookReceipts(filter) {
                lastReceiptFilter = filter;

                const modeLabel = filter.mode === 'deposit_amt' ?
                    'Deposit Amt. Receipts (Excl. Admission & ₹15,000 Enrollment)' :
                    'Total Amt. Receipts (Excl. Admission)';

                $('#rvModalTitle').text(modeLabel);
                $('#rvModalSubtitle').text(`PB #${filter.passbook_no} | ${filter.customer_name}`);
                $('#rvModalLoader').removeClass('d-none');
                $('#rvModalError').addClass('d-none').text('');
                $('#rvModalContent').addClass('d-none');

                const qs = new URLSearchParams({
                    company_id: filter.company_id,
                    passbook_no: filter.passbook_no,
                    mode: filter.mode,
                    date_from: filter.date_from || '',
                    date_to: filter.date_to || ''
                });

                $.ajax({
                    url: '/api/v1/commission-sheet/passbook-receipts?' + qs.toString(),
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        $('#rvModalLoader').addClass('d-none');
                        if (!res || res.status !== 'success') {
                            $('#rvModalError').text((res && res.message) || 'Failed to load receipts.')
                                .removeClass('d-none');
                            return;
                        }

                        const rows = res.data.rows || [];
                        const totalSum = Number(res.data.total_sum || 0);

                        let tBody = '';
                        let mCards = '';

                        if (rows.length === 0) {
                            tBody =
                                `<tr><td colspan="6" class="text-center text-muted py-3">No receipts found.</td></tr>`;
                            mCards =
                                `<div class="text-center text-muted small py-3">No receipts found.</div>`;
                        } else {
                            const canEdit = !!(currentReport && currentReport.meta && currentReport.meta
                                .can_edit);
                            rows.forEach(function(r, idx) {
                                const viewUrl =
                                    `/${portalPrefix}/payments/print/${r.id}?token=${encodeURIComponent(authToken)}`;
                                const editRvDesktop = canEdit ?
                                    `${editRvDesktop}` :
                                    '';
                                const editRvMobile = canEdit ?
                                    `${editRvMobile}` :
                                    '';

                                const deductNote = Number(r.enrollment_deducted) > 0 ?
                                    `<div class="text-muted" style="font-size:0.68rem;">(Orig: ${fmtMoney(r.original_amount)} - Enr: ${fmtMoney(r.enrollment_deducted)})</div>` :
                                    '';

                                tBody += `
                            <tr>
                                <td class="text-center">${idx + 1}</td>
                                <td>${escapeHtml(r.receipt_date)}</td>
                                <td class="fw-semibold">${escapeHtml(r.receipt_no)}</td>
                                <td class="text-end fw-bold">${fmtMoney(r.amount)}${deductNote}</td>
                                <td>${escapeHtml(r.approved_by)}</td>
                                <td class="text-center">
                                    <a href="${viewUrl}" target="_blank" class="btn btn-outline-info btn-sm py-0 px-2 me-1" title="View Receipt">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                   ${editRvDesktop}
                                </td>
                            </tr>
                        `;

                                mCards += `
                            <div class="cs-rv-card">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-primary">Rcpt #${escapeHtml(r.receipt_no)}</span>
                                    <span class="fw-bold text-dark">${fmtMoney(r.amount)}</span>
                                </div>
                                ${deductNote}
                                <div class="small text-muted mt-1" style="font-size:0.74rem;">
                                    Date: <strong>${escapeHtml(r.receipt_date)}</strong> | By: ${escapeHtml(r.approved_by)}
                                </div>
                                <div class="d-flex justify-content-end gap-1 mt-2">
                                    <a href="${viewUrl}" target="_blank" class="btn btn-outline-info btn-sm py-0 px-2" style="font-size:0.75rem;">
                                        <i class="fa-solid fa-eye me-1"></i>View
                                    </a>
                                    ${editRvMobile}
                                </div>
                            </div>
                        `;
                            });

                            mCards += `
                        <div class="cs-rv-card bg-light border-primary">
                            <div class="d-flex justify-content-between fw-bold">
                                <span>Total Sum</span>
                                <span class="text-success">${fmtMoney(totalSum)}</span>
                            </div>
                        </div>
                    `;
                        }

                        $('#rvModalTableBody').html(tBody);
                        $('#rvModalTableFoot').html(`
                    <tr>
                        <td colspan="3" class="text-end">Total Sum</td>
                        <td class="text-end text-success">${fmtMoney(totalSum)}</td>
                        <td colspan="2"></td>
                    </tr>
                `);
                        $('#rvModalMobileCards').html(mCards);
                        $('#rvModalContent').removeClass('d-none');
                    },
                    error: function(xhr) {
                        $('#rvModalLoader').addClass('d-none');
                        const msg = (xhr.responseJSON && xhr.responseJSON.message) ||
                            'Unable to fetch receipts.';
                        $('#rvModalError').text(msg).removeClass('d-none');
                    }
                });
            }

            $(document).on('click', '.btn-open-receipts', function() {
                const period = (currentReport && currentReport.meta && currentReport.meta.period) || {};

                fetchAndRenderPassbookReceipts({
                    company_id: $(this).data('company-id'),
                    passbook_no: $(this).data('pb'),
                    customer_name: $(this).data('customer'),
                    mode: $(this).data('mode'),
                    date_from: period.date_from || urlParams.get('date_from') || '',
                    date_to: period.date_to || urlParams.get('date_to') || ''
                });

                bootstrap.Modal.getOrCreateInstance(document.getElementById('passbookReceiptsModal')).show();
            });

            let ceoBanksLoaded = false;

            function loadCeoBanksForEdit() {
                if (ceoBanksLoaded) return;
                ceoBanksLoaded = true;
                $.ajax({
                    url: '/api/v1/bank-details/ceo-banks?member_id=CEO-01',
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken
                    },
                    success: function(res) {
                        if (res && res.status === 'success' && res.data) {
                            let opts = '';
                            res.data.forEach(b => opts += `<option value="${escapeHtml(b.bank_name)}">`);
                            $('#ceo_banks_list').html(opts);
                        }
                    }
                });
            }

            $(document).off('change', '#edit_payment_mode').on('change', '#edit_payment_mode', function() {
                const mode = $(this).val();
                if (mode === 'Cash') {
                    $('.bank-details-edit, .sender-bank-details-edit').addClass('d-none').hide();
                    $('.bank-details-edit input, .sender-bank-details-edit input').val('');
                } else {
                    $('.bank-details-edit, .sender-bank-details-edit').removeClass('d-none').show();
                    if (mode === 'Cheque') {
                        $('#lbl_edit_sender_bank').text("Cheque's Bank");
                        $('#lbl_edit_chq_no').text("Cheque No.");
                    } else {
                        $('#lbl_edit_sender_bank').text("Sender's Bank");
                        $('#lbl_edit_chq_no').text("Trxn No.");
                    }
                }
            });

            $(document).on('click', '.btn-edit-rv', function() {
                const rvId = $(this).data('id');
                loadCeoBanksForEdit();
                $('#editRvError').addClass('d-none').text('');
                $('#editRvLoader').removeClass('d-none');

                bootstrap.Modal.getOrCreateInstance(document.getElementById('editReceiptModal')).show();

                $.ajax({
                    url: `/api/v1/payments/${rvId}`,
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        $('#editRvLoader').addClass('d-none');
                        if (!res || res.status !== 'success' || !res.data) {
                            $('#editRvError').text('Unable to fetch receipt data.').removeClass(
                                'd-none');
                            return;
                        }
                        const d = res.data;
                        $('#edit_receipt_id').val(d.id);
                        $('#edit_company_name').val(d.company ? d.company.company_name : 'N/A');
                        $('#edit_customer_name').val((d.booking && d.booking.customer ? d.booking
                            .customer.customer_name : null) || (d.customer ? d.customer
                            .customer_name : 'N/A'));
                        $('#edit_receipt_type').val(d.receipt_type || 'N/A');
                        $('#edit_booking_no').val(d.booking ? d.booking.booking_number : 'N/A');

                        $('#edit_amount').val(d.amount);
                        $('#edit_receipt_no').val(d.receipt_no || '');
                        $('#edit_admission_no').val(d.admission_no || '');
                        $('#edit_receipt_date').val(d.receipt_date ? String(d.receipt_date)
                            .substring(0, 10) : '');
                        $('#edit_passbook_no').val(d.passbook_no || (d.booking ? d.booking
                            .passbook_no : '') || '');

                        $('#edit_payment_mode').val(d.payment_mode || 'Cash').trigger('change');
                        setTimeout(function() {
                            $('#edit_sender_bank').val(d.sender_bank || '');
                            $('#edit_bank_name').val(d.bank_name || '');
                            $('#edit_chq_no').val(d.chq_no || '');
                            $('#edit_chq_date').val(d.chq_date ? String(d.chq_date)
                                .substring(0, 10) : '');
                        }, 50);
                    },
                    error: function(xhr) {
                        $('#editRvLoader').addClass('d-none');
                        $('#editRvError').text((xhr.responseJSON && xhr.responseJSON.message) ||
                            'Error loading receipt.').removeClass('d-none');
                    }
                });
            });

            $('#editReceiptForm').on('submit', function(e) {
                e.preventDefault();
                const rvId = $('#edit_receipt_id').val();
                const $btn = $('#btnUpdateReceipt');
                $('#editRvError').addClass('d-none').text('');
                $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>Updating...');

                $.ajax({
                    url: `/api/v1/payments/update/${rvId}`,
                    method: 'PUT',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    data: $(this).serialize(),
                    success: function(res) {
                        if (res && res.status === 'success') {
                            bootstrap.Modal.getOrCreateInstance(document.getElementById(
                                'editReceiptModal')).hide();
                            if (lastReceiptFilter) fetchAndRenderPassbookReceipts(
                                lastReceiptFilter);
                            loadCommissionSheet(true);
                        } else {
                            $('#editRvError').text((res && res.message) || 'Update failed.')
                                .removeClass('d-none');
                        }
                    },
                    error: function(xhr) {
                        $('#editRvError').text((xhr.responseJSON && xhr.responseJSON.message) ||
                            'Failed to update receipt.').removeClass('d-none');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html(
                            '<i class="fa-solid fa-floppy-disk me-1"></i>Update Receipt Details'
                        );
                    }
                });
            });

            // =========================================================================
            // MEMBER DEBIT VOUCHERS DRILLDOWN & INLINE EDIT
            // =========================================================================
            function fetchAndRenderMemberDvs(filter) {
                lastDvFilter = filter;

                const title = filter.payout_type === 'tds' ?
                    'T.D.S Paid — Debit Vouchers' :
                    'Paid Commission — Debit Vouchers';

                $('#dvModalTitle').text(title);
                $('#dvModalSubtitle').text(`${filter.member_name} (${filter.member_id})`);
                $('#dvModalLoader').removeClass('d-none');
                $('#dvModalError').addClass('d-none').text('');
                $('#dvModalContent').addClass('d-none');

                const qs = new URLSearchParams({
                    company_id: filter.company_id,
                    member_id: filter.member_id,
                    payout_type: filter.payout_type,
                    date_from: filter.date_from || '',
                    date_to: filter.date_to || ''
                });

                $.ajax({
                    url: '/api/v1/commission-sheet/member-dvs?' + qs.toString(),
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        $('#dvModalLoader').addClass('d-none');
                        if (!res || res.status !== 'success') {
                            $('#dvModalError').text((res && res.message) ||
                                'Failed to load debit vouchers.').removeClass('d-none');
                            return;
                        }

                        const rows = res.data.rows || [];
                        const totalSum = Number(res.data.total_sum || 0);

                        let tBody = '';
                        let mCards = '';

                        if (rows.length === 0) {
                            tBody =
                                `<tr><td colspan="4" class="text-center text-muted py-3">No debit vouchers found for this period.</td></tr>`;
                            mCards =
                                `<div class="text-center text-muted small py-3">No debit vouchers found for this period.</div>`;
                        } else {
                            const canEdit = !!(currentReport && currentReport.meta && currentReport.meta
                                .can_edit);
                            rows.forEach(function(r, idx) {
                                const viewUrl = r.dv_id ?
                                    `/${portalPrefix}/debit_vouchers/print/${r.dv_id}?mode=view&token=${encodeURIComponent(authToken)}` :
                                    '#';

                                const editDvDesktop = canEdit ?
                                    `<button type="button" class="btn btn-outline-warning btn-sm py-0 px-2 btn-edit-dv" data-id="${r.dv_id}" title="Edit DV"><i class="fa-solid fa-pen"></i></button>` :
                                    '';
                                const editDvMobile = canEdit ?
                                    `<button type="button" class="btn btn-outline-warning btn-sm py-0 px-2 btn-edit-dv" data-id="${r.dv_id}" style="font-size:0.75rem;"><i class="fa-solid fa-pen me-1"></i>Edit</button>` :
                                    '';

                                const actionBtns = r.dv_id ?
                                    `<a href="${viewUrl}" target="_blank" class="btn btn-outline-info btn-sm py-0 px-2 me-1" title="View DV">
                                   <i class="fa-solid fa-eye"></i>
                               </a>${editDvDesktop}` :
                                    `<span class="text-muted small">-</span>`;


                                tBody += `
                            <tr>
                                <td class="text-center">${idx + 1}</td>
                                <td class="fw-semibold">${escapeHtml(r.dv_no)} <small class="text-muted">(${escapeHtml(r.voucher_date)})</small></td>
                                <td class="text-end fw-bold">${fmtMoney(r.amount)}</td>
                                <td class="text-center">${actionBtns}</td>
                            </tr>
                        `;

                                mCards += `
                            <div class="cs-rv-card">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-primary">DV #${escapeHtml(r.dv_no)}</span>
                                    <span class="fw-bold text-dark">${fmtMoney(r.amount)}</span>
                                </div>
                                <div class="small text-muted mt-1" style="font-size:0.74rem;">
                                    Date: <strong>${escapeHtml(r.voucher_date)}</strong> ${r.payment_mode ? '| ' + escapeHtml(r.payment_mode) : ''}
                                </div>
                                ${r.dv_id ? `
                                                                                        <div class="d-flex justify-content-end gap-1 mt-2">
                                                                                            <a href="${viewUrl}" target="_blank" class="btn btn-outline-info btn-sm py-0 px-2" style="font-size:0.75rem;">
                                                                                                <i class="fa-solid fa-eye me-1"></i>View
                                                                                            </a>
                                                                                            ${editDvMobile}
                                                                                        </div>
                                                                                    ` : ''}
                            </div>
                        `;
                            });

                            mCards += `
                        <div class="cs-rv-card bg-light border-primary">
                            <div class="d-flex justify-content-between fw-bold">
                                <span>Total Sum</span>
                                <span class="text-success">${fmtMoney(totalSum)}</span>
                            </div>
                        </div>
                    `;
                        }

                        $('#dvModalTableBody').html(tBody);
                        $('#dvModalTableFoot').html(`
                    <tr>
                        <td colspan="2" class="text-end">Total Sum</td>
                        <td class="text-end text-success">${fmtMoney(totalSum)}</td>
                        <td></td>
                    </tr>
                `);
                        $('#dvModalMobileCards').html(mCards);
                        $('#dvModalContent').removeClass('d-none');
                    },
                    error: function(xhr) {
                        $('#dvModalLoader').addClass('d-none');
                        $('#dvModalError').text((xhr.responseJSON && xhr.responseJSON.message) ||
                            'Unable to load debit vouchers.').removeClass('d-none');
                    }
                });
            }

            $(document).on('click', '.btn-open-member-dvs', function() {
                const period = (currentReport && currentReport.meta && currentReport.meta.period) || {};

                fetchAndRenderMemberDvs({
                    company_id: $(this).data('company-id'),
                    member_id: $(this).data('member-id'),
                    member_name: $(this).data('member-name'),
                    payout_type: $(this).data('payout-type'),
                    date_from: period.is_all_time ? '' : (period.date_from || ''),
                    date_to: period.is_all_time ? '' : (period.date_to || '')
                });

                bootstrap.Modal.getOrCreateInstance(document.getElementById('memberDvsModal')).show();
            });

            // Inline DV Edit: Open & Pre-fill
            $(document).on('click', '.btn-edit-dv', function() {
                const dvId = $(this).data('id');
                $('#editDvError').addClass('d-none').text('');
                $('#editDvLoader').removeClass('d-none');
                $('#edit_dv_id').val(dvId);

                bootstrap.Modal.getOrCreateInstance(document.getElementById('editDvModal')).show();

                $.ajax({
                    url: `/api/v1/debit_vouchers/${dvId}`,
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        $('#editDvLoader').addClass('d-none');
                        if (!res || res.status !== 'success' || !res.data) {
                            $('#editDvError').text('Failed to load Debit Voucher details.')
                                .removeClass('d-none');
                            return;
                        }
                        const d = res.data;
                        $('#edit_dv_company_id').val(d.company_id || '');
                        $('#edit_dv_branch_id').val(d.branch_id === null || d.branch_id === '' ?
                            'HO' : d.branch_id);
                        $('#edit_dv_head_of_account').val(d.head_of_account_code || d
                            .head_of_account || '');
                        $('#edit_dv_hoa_label').val(d.head_of_account_label || d.head_of_account ||
                            '');
                        $('#edit_dv_paid_to').val(d.paid_to || '');
                        $('#edit_dv_treated_as').val(d.treated_as || '');
                        $('#edit_dv_no').val(d.dv_no || '');
                        $('#edit_dv_date').val(d.voucher_date ? String(d.voucher_date).substring(0,
                            10) : '');
                        $('#edit_dv_amount').val(d.amount || 0);
                        $('#edit_dv_payment_mode').val(d.payment_mode || 'Cash');
                        $('#edit_dv_narration').val(d.narration || '');
                    },
                    error: function(xhr) {
                        $('#editDvLoader').addClass('d-none');
                        $('#editDvError').text((xhr.responseJSON && xhr.responseJSON.message) ||
                            'Error loading Debit Voucher.').removeClass('d-none');
                    }
                });
            });

            // Inline DV Edit: Submit -> Refresh DV Modal + Commission Sheet
            $('#editDvForm').on('submit', function(e) {
                e.preventDefault();
                const dvId = $('#edit_dv_id').val();
                const $btn = $('#btnSaveDvEdit');
                $('#editDvError').addClass('d-none').text('');
                $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>Updating...');

                $.ajax({
                    url: `/api/v1/debit_vouchers/${dvId}`,
                    method: 'PUT',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    data: $(this).serialize(),
                    success: function(res) {
                        if (res && res.status === 'success') {
                            bootstrap.Modal.getOrCreateInstance(document.getElementById(
                                'editDvModal')).hide();
                            if (lastDvFilter) fetchAndRenderMemberDvs(lastDvFilter);
                            loadCommissionSheet(true);
                        } else {
                            $('#editDvError').text((res && res.message) || 'Update failed.')
                                .removeClass('d-none');
                        }
                    },
                    error: function(xhr) {
                        $('#editDvError').text((xhr.responseJSON && xhr.responseJSON.message) ||
                            'Failed to update Debit Voucher.').removeClass('d-none');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html(
                            '<i class="fa-solid fa-floppy-disk me-1"></i>Update DV');
                    }
                });
            });

            // Print & Export CSV
            function buildActionUrl(endpoint) {
                const p = new URLSearchParams(window.location.search);
                p.set('token', authToken);
                return `/${portalPrefix}/commission-sheet/${endpoint}?${p.toString()}`;
            }

            $('#btnPrintSheet').on('click', function() {
                window.open(buildActionUrl('print'), '_blank');
            });

            $('#btnExportCsv').on('click', function() {
                window.location.href = buildActionUrl('export-csv');
            });

            function loadCommissionSheet(isSilentRefresh) {
                if (!authToken) {
                    $('#sheetLoader').addClass('d-none');
                    $('#sheetErrorAlert').text('Session token missing. Please login again.').removeClass('d-none');
                    return;
                }

                if (!isSilentRefresh) {
                    $('#sheetLoader').removeClass('d-none');
                    $('#sheetsContainer').addClass('d-none');
                }

                $.ajax({
                    url: '/api/v1/commission-sheet/generate?' + urlParams.toString(),
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        $('#sheetLoader').addClass('d-none');
                        if (!res || res.status !== 'success') {
                            $('#sheetErrorAlert').text((res && res.message) ||
                                'Failed to generate commission sheet.').removeClass('d-none');
                            return;
                        }
                        renderAllSheets(res.data);
                    },
                    error: function(xhr) {
                        $('#sheetLoader').addClass('d-none');
                        const msg = (xhr.responseJSON && xhr.responseJSON.message) ||
                            'Error generating commission sheet.';
                        $('#sheetErrorAlert').text(msg).removeClass('d-none');
                    }
                });
            }

            function showCommUnauthorizedScreen() {
                $('#commUnauthorizedOverlay').removeClass('d-none');
            }

            $(document).on('click', '#btnCloseCommUnauthorized', function() {
                $('#commUnauthorizedOverlay').addClass('d-none');
            });

            const nativeWindowPrint = window.print.bind(window);
            window.print = function() {
                if (!currentReport || !currentReport.meta || !currentReport.meta.can_print) {
                    showCommUnauthorizedScreen();
                    return;
                }
                nativeWindowPrint();
            };

            window.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
                    if (!currentReport || !currentReport.meta || !currentReport.meta.can_print) {
                        e.preventDefault();
                        e.stopPropagation();
                        showCommUnauthorizedScreen();
                    }
                }
            }, true);








            $(document).ready(function() {
                loadCommissionSheet(false);
            });



        })(jQuery);
    </script>
@endpush
