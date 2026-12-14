@extends('layout.app')

@section('title', 'Founder Member Commission Sheet')

@section('content')
    <style>
        .exec-page-wrap {
            padding: 8px 6px;
            font-size: 14px;
        }

        @media (min-width: 768px) {
            .exec-page-wrap {
                padding: 12px 14px;
            }
        }

        .exec-top-bar {
            background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 100%);
            color: #fff;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 12px;
        }

        .exec-top-bar h5 {
            font-size: 1.08rem;
        }

        .exec-company-sheet {
            position: relative;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            box-shadow: 0 3px 14px rgba(15, 23, 42, 0.06);
            overflow: hidden;
            margin-bottom: 16px;
        }

        .exec-watermark-bg {
            position: absolute;
            inset: 0;
            background-repeat: no-repeat;
            background-position: center center;
            background-size: 280px auto;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
        }

        .exec-sheet-inner {
            position: relative;
            z-index: 1;
        }

        .exec-company-header {
            background: #f8fafc;
            border-bottom: 1px solid #cbd5e1;
            padding: 11px 15px;
        }

        .exec-company-body {
            padding: 12px 15px;
        }

        .exec-data-table {
            font-size: 13.5px;
        }

        .exec-data-table thead th {
            font-size: 13px;
            font-weight: 700;
            padding: 9px 10px;
            white-space: nowrap;
        }

        .exec-data-table tbody td {
            padding: 8px 10px;
        }

        .exec-data-table tfoot td {
            padding: 9px 10px;
            font-size: 14px;
        }

        .exec-month-item {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            margin-bottom: 10px;
            background: #fff;
            overflow: hidden;
        }

        .exec-month-toggle {
            width: 100%;
            border: none;
            background: #f1f5f9;
            padding: 10px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            text-align: left;
            font-weight: 700;
            font-size: 14px;
            color: #0f172a;
        }

        .exec-month-toggle:hover {
            background: #e2e8f0;
        }

        .exec-month-body {
            padding: 10px 12px;
            background: #fff;
        }

        .exec-rv-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 8px;
            font-size: 13.5px;
        }

        .exec-amt-link {
            color: #1d4ed8;
            font-weight: 700;
            text-decoration: none !important;
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
            font-size: inherit;
        }

        .exec-amt-link:hover {
            color: #0f766e;
            text-decoration: underline !important;
        }

        .exec-stmt-table {
            font-size: 13.5px;
            margin-bottom: 0;
            background: #fff;
        }

        .exec-stmt-table th {
            background: #0f172a;
            color: #fff;
            font-weight: 700;
            text-align: center;
            padding: 9px 10px;
            border-color: #334155;
            font-size: 13.5px;
        }

        .exec-stmt-table td {
            padding: 9px 11px;
            vertical-align: top;
            border-color: #cbd5e1;
            width: 33.33%;
        }

        .exec-stmt-cell {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }

        .exec-stmt-label {
            color: #334155;
            font-weight: 600;
            font-size: 13px;
        }

        .exec-stmt-val {
            font-weight: 700;
            white-space: nowrap;
            font-size: 13.5px;
        }

        .exec-stmt-hr {
            margin: 7px 0;
            border-top: 1px dashed #94a3b8;
            opacity: 1;
        }

        .exec-tds-split {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            font-size: 13px;
        }

        .exec-summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.42rem 0;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 13.5px;
            gap: 8px;
        }

        .exec-summary-row:last-child {
            border-bottom: none;
        }

        .receipt-preview-iframe-wrap {
            background: #e2e8f0;
            padding: 8px;
            border-radius: 8px;
        }

        #receiptPreviewIframe {
            width: 100%;
            height: 68vh;
            min-height: 460px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #ffffff;
            display: block;
        }
    </style>

    <div class="container-fluid exec-page-wrap">
        <div class="exec-top-bar d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div style="min-width: 0;">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="mb-0 fw-bold">
                        <i class="fa-solid fa-crown me-1"></i>Founder Member Commission Sheet
                    </h5>
                    <span id="execDesigBadge" class="badge bg-warning text-dark d-none" style="font-size: 0.78rem;"></span>
                </div>
                <div id="execHeaderMeta" class="opacity-90 text-truncate mt-1" style="font-size: 0.86rem;">
                    Loading executive sheet details...
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="#" id="btnExecBack" class="btn btn-outline-light btn-sm fw-semibold py-1 px-3"
                    style="font-size: 0.85rem;">
                    <i class="fa-solid fa-arrow-left me-1"></i>Back
                </a>
                <button type="button" id="btnExecExportCsv" class="btn btn-success btn-sm fw-semibold py-1 px-3 d-none"
                    style="font-size: 0.85rem;">
                    <i class="fa-solid fa-file-csv me-1"></i>CSV
                </button>
                <button type="button" id="btnExecPrint"
                    class="btn btn-warning btn-sm fw-semibold text-dark py-1 px-3 d-none" style="font-size: 0.85rem;">
                    <i class="fa-solid fa-print me-1"></i>Print
                </button>
            </div>
        </div>

        <div id="execSheetLoader" class="card border-0 shadow-sm rounded-3 p-4 text-center">
            <div class="spinner-border text-primary mx-auto" role="status"></div>
            <div class="mt-2 text-muted fw-semibold" style="font-size: 14px;">Calculating Founder Member commission sheet...
            </div>
        </div>

        <div id="execSheetError" class="alert alert-danger d-none py-2 px-3 rounded-3" style="font-size: 14px;"
            role="alert"></div>
        <div id="execSheetsContainer" class="d-none"></div>
    </div>

    {{-- Receipt Print Preview Modal (Isolated Iframe so exact print layout renders cleanly) --}}
    <div class="modal fade" id="receiptPreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg rounded-3">
                <div class="modal-header bg-dark text-white py-2 px-3">
                    <h6 class="modal-title fw-bold mb-0" id="receiptPreviewTitle" style="font-size: 1rem;">
                        <i class="fa-solid fa-receipt me-1"></i>Receipt Print Preview
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-2 p-md-3">
                    <div id="receiptPreviewLoader" class="text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <div class="mt-2 text-muted" style="font-size: 14px;">Loading receipt print view...</div>
                    </div>
                    <div id="receiptPreviewError" class="alert alert-danger d-none py-2 px-3" style="font-size: 14px;">
                    </div>
                    <div id="receiptPreviewBody" class="receipt-preview-iframe-wrap d-none">
                        <iframe id="receiptPreviewIframe" title="Receipt Print Preview"></iframe>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-2 px-3 d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm px-4 fw-semibold"
                        data-bs-dismiss="modal">Close</button>
                    <button type="button" id="btnOpenEditFromReceiptModal"
                        class="btn btn-primary btn-sm fw-bold px-4 d-none" data-receipt-id="">
                        <i class="fa-solid fa-pen-to-square me-1"></i>Edit
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Exact Receipt Voucher Update Modal (Same Fields & Endpoint as collect.blade.php) --}}
    <div class="modal fade" id="execUpdateReceiptModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content border-primary border-3">
                <form id="execUpdateReceiptForm">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Update Receipt / Payment Record</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body bg-light">
                        <input type="hidden" id="exec_edit_recp_id" name="receipt_id">

                        <div class="row g-3 mb-3 pb-3 border-bottom">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-secondary">Company / Branch</label>
                                <input type="text" id="exec_edit_company_name" class="form-control bg-white" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-secondary">Customer</label>
                                <input type="text" id="exec_edit_customer_name"
                                    class="form-control bg-white fw-bold text-primary" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-secondary">Receipt Type</label>
                                <input type="text" id="exec_edit_receipt_type" class="form-control bg-white fw-bold"
                                    readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-secondary">Booking Number</label>
                                <input type="text" id="exec_edit_booking_no" class="form-control bg-white" readonly>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-success">Amount Received (₹) <span
                                        class="text-danger">*</span></label>
                                <input type="number" id="exec_edit_amount" name="amount"
                                    class="form-control fs-5 fw-bold border-success text-success" step="0.01" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-info">Receipt No.</label>
                                <input type="number" id="exec_edit_receipt_no" name="receipt_no"
                                    class="form-control fw-bold border-info">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-info">Admission No.</label>
                                <input type="number" id="exec_edit_admission_no" name="admission_no"
                                    class="form-control fw-bold border-info">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-warning">Passbook No.</label>
                                <input type="text" id="exec_edit_passbook_no" name="passbook_no"
                                    class="form-control fw-bold border-warning">
                            </div>

                            <div class="col-md-3 mt-4">
                                <label class="form-label small fw-bold">Receipt Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" id="exec_edit_receipt_date" name="receipt_date"
                                    class="form-control fw-bold" required>
                            </div>

                            <div class="col-md-3 mt-4">
                                <label class="form-label small fw-bold">Payment Mode <span
                                        class="text-danger">*</span></label>
                                <select id="exec_edit_payment_mode" name="payment_mode"
                                    class="form-select fw-bold border-dark" required>
                                    <option value="Cash">Cash</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="NEFT">NEFT</option>
                                    <option value="RTGS">RTGS</option>
                                    <option value="IMPS">IMPS</option>
                                    <option value="UPI">UPI</option>
                                </select>
                            </div>

                            <div class="col-md-3 mt-4 exec-sender-bank-edit d-none">
                                <label class="form-label small fw-bold" id="lbl_exec_edit_sender_bank">Sender's
                                    Bank</label>
                                <input type="text" id="exec_edit_sender_bank" name="sender_bank" class="form-control"
                                    autocomplete="off">
                            </div>

                            <div class="col-md-3 mt-4 exec-bank-edit d-none">
                                <label class="form-label small fw-bold">Receiver's Bank</label>
                                <input type="text" id="exec_edit_bank_name" name="bank_name" class="form-control"
                                    autocomplete="off">
                            </div>

                            <div class="col-md-3 mt-4 exec-bank-edit d-none">
                                <label class="form-label small fw-bold" id="lbl_exec_edit_chq_no">Trxn / Cheque
                                    No.</label>
                                <input type="text" id="exec_edit_chq_no" name="chq_no" class="form-control">
                            </div>
                            <div class="col-md-3 mt-4 exec-bank-edit d-none">
                                <label class="form-label small fw-bold">Trxn Date</label>
                                <input type="date" id="exec_edit_chq_date" name="chq_date" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-white border-top">
                        <button type="button" class="btn btn-outline-secondary fw-bold px-4"
                            data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary fw-bold px-5 shadow-sm"
                            id="btnExecUpdateReceiptSubmit">
                            <i class="fas fa-save me-2"></i> Update Receipt Details
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- DV Drilldown Modal --}}
    <div class="modal fade" id="execDvModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg rounded-3">
                <div class="modal-header bg-dark text-white py-2 px-3">
                    <div style="min-width: 0;">
                        <h6 class="modal-title fw-bold mb-0" id="execDvModalTitle" style="font-size: 0.98rem;">Debit
                            Vouchers</h6>
                        <div class="small opacity-75 text-truncate" id="execDvModalSubtitle" style="font-size: 0.8rem;">
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-2 p-md-3">
                    <div id="execDvModalLoader" class="text-center py-4">
                        <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                        <div class="mt-2 text-muted" style="font-size: 13.5px;">Loading debit vouchers...</div>
                    </div>
                    <div id="execDvModalError" class="alert alert-danger d-none py-2 px-3" style="font-size: 13.5px;">
                    </div>
                    <div id="execDvModalContent" class="d-none">
                        <div class="d-none d-md-block table-responsive">
                            <table class="table table-sm table-bordered table-hover align-middle mb-0 exec-data-table">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 55px;">Sl No</th>
                                        <th>DV No</th>
                                        <th class="text-end">Amount (₹)</th>
                                        <th class="text-center" style="width: 130px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="execDvTableBody"></tbody>
                                <tfoot class="table-light fw-bold" id="execDvTableFoot"></tfoot>
                            </table>
                        </div>
                        <div class="d-md-none" id="execDvMobileCards"></div>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 border-top">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Exact Debit Voucher Edit Modal --}}
    @include('admin.debit_vouchers.partials.dv_edit_modal')


    {{-- Full-Screen Red Unauthorized Print Blocker --}}
    <div id="execUnauthorizedOverlay" class="d-none"
        style="position:fixed;inset:0;z-index:99999;background:#dc2626;color:#fff;display:flex;align-items:center;justify-content:center;text-align:center;padding:24px;">
        <div style="max-width:480px;">
            <div style="font-size:54px;line-height:1;margin-bottom:14px;">&#9888;</div>
            <h2 class="fw-bold mb-2">Unauthorized Access</h2>
            <p class="mb-4" style="font-size:16px;">You do not have permission to print this Commission Sheet.</p>
            <button type="button" id="btnCloseUnauthorizedOverlay"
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
                $('#btnExecBack').remove();
            } else {
                $('#btnExecBack').attr('href', `/${portalPrefix}/executive-commission-sheet/generate`);
            }


            let currentReport = null;
            let lastDvFilter = null;

            function fmtMoney(val) {
                const num = Number(val || 0);
                const absStr = Math.abs(num).toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                return (num < 0 ? '-₹' : '₹') + absStr;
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

            // Member View: Passbook-wise Table + Mobile Expand/Collapse Cards + data-pb Search
            function renderPassbookWiseView(sheet, sheetIdx) {
                const pbs = sheet.passbooks || [];
                if (pbs.length === 0) {
                    return `<div class="alert alert-light border text-center text-muted py-3 mb-0" style="font-size:14px;">No records found in this period.</div>`;
                }

                let dRows = '';
                let mCards = '';
                let computedGrandDeposit = 0;
                const mobileGrpId = `execPbMobileGrp_${sheetIdx}`;

                pbs.forEach(function(pb, idx) {
                    const isCanc = !!pb.is_cancelled;
                    const rowDeposit = isCanc ?
                        0 : (pb.deposit_amount !== undefined ?
                            Number(pb.deposit_amount || 0) :
                            Number(pb.total_collection || 0));


                    if (!isCanc) {
                        computedGrandDeposit += rowDeposit;
                    }

                    const pbSearchVal = normalizePbSearch(pb.passbook_raw || pb.pb_no || '');
                    const colId = `execPbCol_${sheetIdx}_${idx}`;
                    const isOpen = idx === 0;

                    const statusBadge = isCanc ?
                        `<span class="badge bg-danger">CANCELLED</span>` :
                        `<span class="badge bg-success-subtle text-success">${escapeHtml(pb.status_of_booking || 'ACTIVE')}</span>`;

                    dRows += `
                        <tr class="exec-searchable-row ${isCanc ? 'table-danger bg-opacity-25' : ''}" data-pb="${escapeHtml(pbSearchVal)}">
                            <td class="text-center text-muted">${idx + 1}</td>
                            <td class="fw-semibold">${escapeHtml(pb.pb_no || '-')}</td>
                            <td class="text-center">${escapeHtml(pb.date_of_booking || '-')}</td>
                            <td class="text-center">${Number(pb.rate_percent || 0).toFixed(2)}%</td>
                            <td class="text-center">${statusBadge}</td>
                            <td class="text-end fw-semibold ${isCanc ? 'text-danger' : ''}">${fmtMoney(pb.total_collection)}</td>
                            <td class="text-end fw-semibold ${isCanc ? 'text-danger' : 'text-primary'}">${fmtMoney(rowDeposit)}</td>
                            <td class="text-end fw-bold ${isCanc ? 'text-danger' : 'text-success'}">${fmtMoney(pb.total_commission)}</td>
                        </tr>
                    `;

                    mCards += `
                        <div class="exec-month-item exec-searchable-row ${isCanc ? 'border-danger' : ''}" data-pb="${escapeHtml(pbSearchVal)}">
                            <button type="button" class="exec-month-toggle" data-bs-toggle="collapse" data-bs-target="#${colId}" aria-expanded="${isOpen ? 'true' : 'false'}">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold text-primary">${escapeHtml(pb.pb_no || '-')}</span>
                                    ${statusBadge}
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold ${isCanc ? 'text-danger' : 'text-success'}" style="font-size:13px;">${fmtMoney(pb.total_commission)}</span>
                                    <i class="fa-solid fa-chevron-down text-muted small"></i>
                                </div>
                            </button>
                            <div id="${colId}" class="collapse ${isOpen ? 'show' : ''}">
                                <div class="exec-month-body" style="font-size:13.5px;">
                                    <div class="exec-summary-row"><span>Date of Booking</span><strong>${escapeHtml(pb.date_of_booking || '-')}</strong></div>
                                    <div class="exec-summary-row"><span>Rate</span><strong>${Number(pb.rate_percent || 0).toFixed(2)}%</strong></div>
                                    <div class="exec-summary-row"><span>Total Collection</span><strong>${fmtMoney(pb.total_collection)}</strong></div>
                                    <div class="exec-summary-row"><span>Deposit</span><strong class="text-primary">${fmtMoney(rowDeposit)}</strong></div>
                                    <div class="exec-summary-row"><span>Total Commission</span><strong class="${isCanc ? 'text-danger' : 'text-success'}">${fmtMoney(pb.total_commission)}</strong></div>
                                </div>
                            </div>
                        </div>
                    `;
                });

                const finalGrandDeposit = sheet.totals.grand_total_deposit !== undefined ?
                    Number(sheet.totals.grand_total_deposit || 0) :
                    computedGrandDeposit;

                return `
                    <div class="d-none d-md-block table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0 exec-data-table">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width:52px;">Sl No</th>
                                    <th>PB No</th>
                                    <th class="text-center">Date of Booking</th>
                                    <th class="text-center">Rate</th>
                                    <th class="text-center">Status of Booking</th>
                                    <th class="text-end">Total Collection</th>
                                    <th class="text-end">Deposit</th>
                                    <th class="text-end">Total Commission</th>
                                </tr>
                            </thead>
                            <tbody>${dRows}</tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="5" class="text-end text-uppercase">Grand Total</td>
                                    <td class="text-end text-dark">${fmtMoney(sheet.totals.grand_total_collection)}</td>
                                    <td class="text-end text-primary">${fmtMoney(finalGrandDeposit)}</td>
                                    <td class="text-end text-success fs-6">${fmtMoney(sheet.totals.grand_total_commission)}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="d-md-none">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold text-muted" style="font-size:13px;">${pbs.length} Passbook(s)</span>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 btn-toggle-months fw-semibold"
                                style="font-size:12.5px;" data-target="#${mobileGrpId}" data-expanded="false">
                                Expand All
                            </button>
                        </div>
                        <div id="${mobileGrpId}">${mCards}</div>
                        <div class="exec-rv-card bg-light border-dark mt-2">
                            <div class="exec-summary-row"><span>Grand Total Collection</span><strong>${fmtMoney(sheet.totals.grand_total_collection)}</strong></div>
                            <div class="exec-summary-row"><span>Grand Total Deposit</span><strong class="text-primary">${fmtMoney(finalGrandDeposit)}</strong></div>
                            <div class="exec-summary-row"><span>Grand Total Commission</span><strong class="text-success fs-6">${fmtMoney(sheet.totals.grand_total_commission)}</strong></div>
                        </div>
                    </div>
                `;
            }


            // Admin / Employee with Admin Power Screen View: Month-wise Receipt-wise + Deposit + Grand Total Deposit + PB Search
            function renderAdminReceiptWiseView(sheet, canDrilldown, sheetIdx) {
                const months = sheet.months || [];
                if (months.length === 0) {
                    return `<div class="alert alert-light border text-center text-muted py-3 mb-0" style="font-size:14px;">No active collection receipts found in this period.</div>`;
                }

                const grpId = `execMonthsGrp_${sheetIdx}`;
                let computedGrandDeposit = 0;

                let html = `
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold text-muted" style="font-size:13.5px;">${months.length} Month(s) | ${sheet.totals.total_receipts} Receipt(s)</span>
                        <button type="button" class="btn btn-outline-primary btn-sm py-1 px-3 btn-toggle-months fw-semibold"
                            style="font-size:13px;" data-target="#${grpId}" data-expanded="true">
                            Collapse All
                        </button>
                    </div>
                    <div id="${grpId}">
                `;

                months.forEach(function(m, mIdx) {
                    const collapseId = `execMonthCol_${sheetIdx}_${mIdx}`;
                    const isOpen = mIdx === 0;

                    let desktopRows = '';
                    let mobileCards = '';
                    let monthDeposit = 0;

                    (m.receipts || []).forEach(function(rv, rIdx) {
                        const isCanc = !!rv.is_cancelled;
                        const rowDep = isCanc ? 0 : Number(rv.deposit_amount ?? rv.amount ?? 0);
                        if (!isCanc) {
                            monthDeposit += rowDep;
                            computedGrandDeposit += rowDep;
                        }

                        const rvPbSearchVal = normalizePbSearch(rv.passbook_no || '');

                        const recNoCell = canDrilldown && rv.id ?
                            `<button type="button" class="exec-amt-link btn-open-receipt-preview" data-receipt-id="${rv.id}" data-receipt-no="${escapeHtml(rv.receipt_no)}">#${escapeHtml(rv.receipt_no)}</button>` :
                            `<span class="fw-semibold text-primary">#${escapeHtml(rv.receipt_no)}</span>`;

                        const statusBadge = isCanc ?
                            `<span class="badge bg-danger ms-1">CANCELLED</span>` :
                            `<span class="badge bg-light text-dark border">${escapeHtml(rv.receipt_type)}</span>`;

                        desktopRows += `
                            <tr class="exec-searchable-row ${isCanc ? 'table-danger bg-opacity-25' : ''}" data-pb="${escapeHtml(rvPbSearchVal)}">
                                <td class="text-center text-muted">${rIdx + 1}</td>
                                <td>${escapeHtml(rv.receipt_date)}</td>
                                <td class="text-center">${recNoCell}</td>
                                <td>PB #${escapeHtml(rv.passbook_no)} <small class="text-muted">/ ${escapeHtml(rv.booking_number)}</small></td>
                                <td>${statusBadge}</td>
                                <td class="text-center">${escapeHtml(rv.rate_percent)}%</td>
                                <td class="text-end fw-semibold ${isCanc ? 'text-danger' : ''}">${fmtMoney(rv.amount)}</td>
                                <td class="text-end fw-semibold ${isCanc ? 'text-danger' : 'text-primary'}">${fmtMoney(rowDep)}</td>
                                <td class="text-end fw-bold ${isCanc ? 'text-danger' : 'text-success'}">${fmtMoney(rv.commission)}</td>
                            </tr>
                        `;

                        mobileCards += `
                            <div class="exec-rv-card exec-searchable-row ${isCanc ? 'border-danger' : ''}" data-pb="${escapeHtml(rvPbSearchVal)}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>${recNoCell} <span class="text-muted" style="font-size:12.5px;">(${escapeHtml(rv.receipt_date)})</span></span>
                                    <span class="fw-bold ${isCanc ? 'text-danger' : 'text-success'}" style="font-size:14px;">Comm: ${fmtMoney(rv.commission)}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center text-muted mt-1" style="font-size:13px;">
                                    <span>PB #${escapeHtml(rv.passbook_no)} | ${statusBadge}</span>
                                    <span>Rate: <strong>${escapeHtml(rv.rate_percent)}%</strong></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top" style="font-size:13px;">
                                    <span>Collection: <strong>${fmtMoney(rv.amount)}</strong></span>
                                    <span>Deposit: <strong class="text-primary">${fmtMoney(rowDep)}</strong></span>
                                </div>
                            </div>
                        `;
                    });

                    html += `
                        <div class="exec-month-item">
                            <button type="button" class="exec-month-toggle" data-bs-toggle="collapse" data-bs-target="#${collapseId}" aria-expanded="${isOpen ? 'true' : 'false'}">
                                <div>
                                    <i class="fa-regular fa-calendar me-1 text-primary"></i>
                                    <span>${escapeHtml(m.month_label)}</span>
                                    <span class="badge bg-secondary-subtle text-dark ms-1" style="font-size:12px;">${m.receipt_count} Rcpt</span>
                                </div>
                                <div class="text-end d-flex flex-wrap align-items-center justify-content-end gap-2">
                                    <span class="text-muted" style="font-size:13px;">Coll: <strong>${fmtMoney(m.total_collection)}</strong></span>
                                    <span class="text-primary" style="font-size:13px;">Dep: <strong>${fmtMoney(monthDeposit)}</strong></span>
                                    <span class="badge bg-success-subtle text-success px-2 py-1" style="font-size:13px;">Comm: ${fmtMoney(m.commission_earned)}</span>
                                    <i class="fa-solid fa-chevron-down ms-1 text-muted small"></i>
                                </div>
                            </button>
                            <div id="${collapseId}" class="collapse ${isOpen ? 'show' : ''}">
                                <div class="exec-month-body">
                                    <div class="d-none d-md-block table-responsive">
                                        <table class="table table-bordered table-hover align-middle mb-0 exec-data-table">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="text-center" style="width:44px;">#</th>
                                                    <th>Date</th>
                                                    <th class="text-center">Receipt No</th>
                                                    <th>Passbook / Booking</th>
                                                    <th>Type / Status</th>
                                                    <th class="text-center">Rate</th>
                                                    <th class="text-end">Collection</th>
                                                    <th class="text-end">Deposit</th>
                                                    <th class="text-end">Commission</th>
                                                </tr>
                                            </thead>
                                            <tbody>${desktopRows}</tbody>
                                        </table>
                                    </div>
                                    <div class="d-md-none">${mobileCards}</div>
                                </div>
                            </div>
                        </div>
                    `;
                });

                const finalGrandDeposit = sheet.totals.grand_total_deposit !== undefined ?
                    Number(sheet.totals.grand_total_deposit || 0) :
                    computedGrandDeposit;

                html += `
                    <div class="card border-dark mt-2">
                        <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light" style="font-size:14px;">
                            <span class="fw-bold text-uppercase">Grand Total (${sheet.totals.total_receipts} Receipt(s))</span>
                            <div class="d-flex flex-wrap gap-3">
                                <span class="fw-semibold">Grand Total Collection: <strong class="text-dark">${fmtMoney(sheet.totals.grand_total_collection)}</strong></span>
                                <span class="fw-semibold">Grand Total Deposit: <strong class="text-primary">${fmtMoney(finalGrandDeposit)}</strong></span>
                                <span class="fw-bold">Grand Total Commission: <strong class="text-success fs-6">${fmtMoney(sheet.totals.grand_total_commission)}</strong></span>
                            </div>
                        </div>
                    </div>
                </div>`;

                return html;
            }


            function renderStatementSummary(sheet, canDrilldown) {
                const ss = sheet.statement_summary;
                if (!ss) return '';

                const tdsPct = Number(ss.tds_percent || 0);
                const valCls = (v, posCls = 'text-dark') => Number(v || 0) < 0 ? 'text-danger' : posCls;

                const paidCommEl = canDrilldown ?
                    `<button type="button" class="exec-amt-link btn-open-exec-dvs"
                    data-company-id="${sheet.company_id}" data-member-id="${escapeHtml(sheet.member.member_id)}"
                    data-member-name="${escapeHtml(sheet.member.member_name)}" data-payout-type="commission">
                    ${fmtMoney(ss.paid_commission)}
               </button>` :
                    `<span class="exec-stmt-val ${valCls(ss.paid_commission)}">${fmtMoney(ss.paid_commission)}</span>`;

                const tdsPaidEl = canDrilldown ?
                    `<button type="button" class="exec-amt-link btn-open-exec-dvs"
                    data-company-id="${sheet.company_id}" data-member-id="${escapeHtml(sheet.member.member_id)}"
                    data-member-name="${escapeHtml(sheet.member.member_name)}" data-payout-type="tds">
                    ${fmtMoney(ss.tds_paid)}
               </button>` :
                    `<span class="fw-bold ${valCls(ss.tds_paid, 'text-success')}">${fmtMoney(ss.tds_paid)}</span>`;

                const desktopHtml = `
                    <div class="d-none d-md-block mt-3">
                        <div class="table-responsive">
                            <table class="table table-bordered exec-stmt-table">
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
                                            <div class="exec-stmt-cell">
                                                <span class="exec-stmt-label">Total Generated Commission</span>
                                                <span class="exec-stmt-val ${valCls(ss.total_generated_commission, 'text-primary')}">${fmtMoney(ss.total_generated_commission)}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="exec-stmt-cell">
                                                <span class="exec-stmt-label">Paid Commission</span>
                                                <span>${paidCommEl}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="exec-stmt-cell">
                                                <span class="exec-stmt-label">Eligibility Commission</span>
                                                <span class="exec-stmt-val ${valCls(ss.eligibility_commission, 'text-primary')}">${fmtMoney(ss.eligibility_commission)}</span>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="exec-stmt-cell">
                                                <span class="exec-stmt-label">TDS on Total Generated Comm. (${tdsPct}%)</span>
                                                <span class="exec-stmt-val ${valCls(ss.tds_on_generated)}">${fmtMoney(ss.tds_on_generated)}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="exec-stmt-cell">
                                                <span class="exec-stmt-label">Paid Comm. (Without TDS Deduction)</span>
                                                <span class="exec-stmt-val ${valCls(ss.paid_comm_without_tds)}">${fmtMoney(ss.paid_comm_without_tds)}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="exec-stmt-cell">
                                                <span class="exec-stmt-label">TDS on Remaining Balance (${tdsPct}%)</span>
                                                <span class="exec-stmt-val ${valCls(ss.tds_on_remaining)}">${fmtMoney(ss.tds_on_remaining)}</span>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="bg-light">
                                            <div class="exec-stmt-cell">
                                                <span class="exec-stmt-label text-dark fw-bold">After TDS Total Commission</span>
                                                <span class="exec-stmt-val ${valCls(ss.after_tds_total_commission, 'text-success')}">${fmtMoney(ss.after_tds_total_commission)}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="exec-stmt-cell">
                                                <span class="exec-stmt-label">Total TDS Gen (On Paid Amt.)</span>
                                                <span class="exec-stmt-val ${valCls(ss.total_tds_gen_on_paid)}">${fmtMoney(ss.total_tds_gen_on_paid)}</span>
                                            </div>
                                            <hr class="exec-stmt-hr">
                                            <div class="exec-tds-split">
                                                <div><span class="text-muted fw-semibold">T.D.S Paid:</span> ${tdsPaidEl}</div>
                                                <div><span class="text-muted fw-semibold">Unpaid:</span> <strong class="${valCls(ss.tds_unpaid, 'text-warning-emphasis')}">${fmtMoney(ss.tds_unpaid)}</strong></div>
                                            </div>
                                        </td>
                                        <td class="bg-light">
                                            <div class="exec-stmt-cell">
                                                <span class="exec-stmt-label text-dark fw-bold">Net Eligibility Commission</span>
                                                <span class="exec-stmt-val fs-6 ${valCls(ss.net_eligibility_commission, 'text-success')}">${fmtMoney(ss.net_eligibility_commission)}</span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                `;

                const mobileHtml = `
                    <div class="d-md-none mt-2">
                        <div class="card border shadow-sm rounded-3 mb-2">
                            <div class="card-header bg-dark text-white py-2 px-3 fw-bold" style="font-size:13.5px;">1. Generated Commission</div>
                            <div class="card-body p-2">
                                <div class="exec-summary-row"><span>Total Generated Commission</span><strong class="${valCls(ss.total_generated_commission, 'text-primary')}">${fmtMoney(ss.total_generated_commission)}</strong></div>
                                <div class="exec-summary-row"><span>TDS on Total Generated (${tdsPct}%)</span><strong class="${valCls(ss.tds_on_generated)}">${fmtMoney(ss.tds_on_generated)}</strong></div>
                                <div class="exec-summary-row bg-light px-2 rounded"><span class="fw-bold">After TDS Total Commission</span><strong class="${valCls(ss.after_tds_total_commission, 'text-success')}">${fmtMoney(ss.after_tds_total_commission)}</strong></div>
                            </div>
                        </div>
                        <div class="card border shadow-sm rounded-3 mb-2">
                            <div class="card-header bg-primary text-white py-2 px-3 fw-bold" style="font-size:13.5px;">2. Paid Commission &amp; TDS Paid</div>
                            <div class="card-body p-2">
                                <div class="exec-summary-row"><span>Paid Commission</span><span>${paidCommEl}</span></div>
                                <div class="exec-summary-row"><span>Paid Comm. (Without TDS)</span><strong class="${valCls(ss.paid_comm_without_tds)}">${fmtMoney(ss.paid_comm_without_tds)}</strong></div>
                                <div class="exec-summary-row"><span>Total TDS Gen (On Paid)</span><strong class="${valCls(ss.total_tds_gen_on_paid)}">${fmtMoney(ss.total_tds_gen_on_paid)}</strong></div>
                                <hr class="exec-stmt-hr">
                                <div class="exec-tds-split">
                                    <div><span class="text-muted fw-semibold">T.D.S Paid:</span> ${tdsPaidEl}</div>
                                    <div><span class="text-muted fw-semibold">Unpaid:</span> <strong class="${valCls(ss.tds_unpaid, 'text-warning-emphasis')}">${fmtMoney(ss.tds_unpaid)}</strong></div>
                                </div>
                            </div>
                        </div>
                        <div class="card border shadow-sm rounded-3">
                            <div class="card-header bg-success text-white py-2 px-3 fw-bold" style="font-size:13.5px;">3. Eligibility &amp; Remaining Balance</div>
                            <div class="card-body p-2">
                                <div class="exec-summary-row"><span>Eligibility Commission</span><strong class="${valCls(ss.eligibility_commission, 'text-primary')}">${fmtMoney(ss.eligibility_commission)}</strong></div>
                                <div class="exec-summary-row"><span>TDS on Remaining (${tdsPct}%)</span><strong class="${valCls(ss.tds_on_remaining)}">${fmtMoney(ss.tds_on_remaining)}</strong></div>
                                <div class="exec-summary-row bg-light px-2 rounded"><span class="fw-bold">Net Eligibility Commission</span><strong class="${valCls(ss.net_eligibility_commission, 'text-success')}">${fmtMoney(ss.net_eligibility_commission)}</strong></div>
                            </div>
                        </div>
                    </div>
                `;

                return desktopHtml + mobileHtml;
            }

            function renderAll(report) {
                currentReport = report;
                const sheets = report.sheets || [];
                const pm = report.meta.primary_member || {};
                const canDrilldown = !!(report.meta && report.meta.can_drilldown_payouts);
                const isMemberView = portalPrefix === 'member';

                $('#execDesigBadge').text(pm.designation_name || 'Executive').removeClass('d-none');
                $('#execHeaderMeta').html(
                    `<strong>${escapeHtml(pm.member_name)} (${escapeHtml(pm.member_id)})</strong> | ` +
                    `${escapeHtml(report.meta.period.period_label)} | ` +
                    `Companies: <strong>${report.meta.total_companies}</strong>`
                );

                const $container = $('#execSheetsContainer');
                $container.empty();

                sheets.forEach(function(sheet, sheetIdx) {
                    const watermarkStyle = sheet.company.company_logo ?
                        `background-image: url('${escapeHtml(sheet.company.company_logo)}');` :
                        '';

                    const receiptCountLabel = `${sheet.totals.total_receipts} Receipt(s)`;
                    const pbCountLabel = `${sheet.totals.total_passbooks || 0} Passbook(s)`;

                    const mainSectionHtml = isMemberView ?
                        renderPassbookWiseView(sheet, sheetIdx) :
                        `
                            <div class="exec-view-pane exec-view-receipt">
                                ${renderAdminReceiptWiseView(sheet, canDrilldown, sheetIdx)}
                            </div>
                            <div class="exec-view-pane exec-view-passbook d-none">
                                ${renderPassbookWiseView(sheet, sheetIdx)}
                            </div>
                        `;

                    const viewSwitchHtml = !isMemberView ? `
                        <div class="btn-group btn-group-sm exec-view-switch" role="group" aria-label="Switch View">
                            <button type="button" class="btn btn-primary fw-semibold active btn-switch-exec-view"
                                data-view="receipt" data-count-label="${escapeHtml(receiptCountLabel)}">
                                Receipt
                            </button>
                            <button type="button" class="btn btn-outline-primary fw-semibold btn-switch-exec-view"
                                data-view="passbook" data-count-label="${escapeHtml(pbCountLabel)}">
                                Passbook No
                            </button>
                        </div>
                    ` : '';

                    const bodyHtml = mainSectionHtml + renderStatementSummary(sheet, canDrilldown);
                    const rateInfo =
                        `Plot: <strong>${sheet.member.plot_commission}%</strong> | Const: <strong>${sheet.member.construction_commission}%</strong>`;

                    $container.append(`
                        <div class="exec-company-sheet">
                            <div class="exec-watermark-bg" style="${watermarkStyle}"></div>
                            <div class="exec-sheet-inner">
                                <div class="exec-company-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size:15.5px;">
                                            <i class="fa-solid fa-building me-1 text-primary"></i>${escapeHtml(sheet.company.company_name)}
                                        </div>
                                        <div class="text-muted mt-1" style="font-size:13.5px;">
                                            Designation: <strong>${escapeHtml(sheet.member.designation_name)}</strong> | ${rateInfo}
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        ${viewSwitchHtml}
                                        <span class="badge bg-primary-subtle text-primary px-3 py-2 exec-count-badge" style="font-size:13px;">
                                            ${isMemberView ? pbCountLabel : receiptCountLabel}
                                        </span>
                                        <div class="input-group input-group-sm" style="width: 190px;">
                                            <span class="input-group-text bg-white text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                                            <input type="text" class="form-control exec-pb-search" placeholder="Search PB No (177)" autocomplete="off">
                                        </div>
                                    </div>
                                </div>
                                <div class="exec-company-body">${bodyHtml}</div>
                            </div>
                        </div>
                    `);
                });



                $container.removeClass('d-none');
                $('#btnExecPrint').toggleClass('d-none', !report.meta.can_print);
                $('#btnExecExportCsv').toggleClass('d-none', !report.meta.can_export);
            }

            $(document).on('click', '.btn-toggle-months', function() {
                const $btn = $(this);
                const target = $btn.data('target');
                const expanded = $btn.attr('data-expanded') === 'true';
                $(target).find('.collapse').each(function() {
                    const inst = bootstrap.Collapse.getOrCreateInstance(this, {
                        toggle: false
                    });
                    if (expanded) inst.hide();
                    else inst.show();
                });
                $btn.attr('data-expanded', expanded ? 'false' : 'true').text(expanded ? 'Expand All' :
                    'Collapse All');
            });

            // Admin / Privileged View Switch: Receipt | Passbook No
            $(document).on('click', '.btn-switch-exec-view', function() {
                const $btn = $(this);
                const viewMode = $btn.data('view');
                const countLabel = $btn.data('count-label');
                const $sheet = $btn.closest('.exec-company-sheet');
                const $grp = $btn.closest('.exec-view-switch');

                $grp.find('.btn-switch-exec-view')
                    .removeClass('btn-primary active')
                    .addClass('btn-outline-primary');
                $btn.removeClass('btn-outline-primary').addClass('btn-primary active');

                if (countLabel) {
                    $sheet.find('.exec-count-badge').text(countLabel);
                }

                $sheet.find('.exec-view-receipt').toggleClass('d-none', viewMode !== 'receipt');
                $sheet.find('.exec-view-passbook').toggleClass('d-none', viewMode !== 'passbook');
            });

            // Passbook No. Search (User types 177 -> matches PB #177)
            $(document).on('input', '.exec-pb-search', function() {

                const q = normalizePbSearch($(this).val() || '');
                const $sheet = $(this).closest('.exec-company-sheet');

                $sheet.find('.exec-searchable-row').each(function() {
                    const pbVal = String($(this).attr('data-pb') || '');
                    $(this).toggleClass('d-none', q !== '' && !pbVal.includes(q));
                });

                // Admin month-wise accordion: hide empty months & auto-expand matched months
                $sheet.find('.exec-month-item').each(function() {
                    const $item = $(this);
                    if ($item.hasClass('exec-searchable-row')) return;

                    const visibleRows = $item.find('.exec-searchable-row:not(.d-none)').length;
                    $item.toggleClass('d-none', q !== '' && visibleRows === 0);

                    const $col = $item.find('.collapse').first();
                    if ($col.length && q !== '' && visibleRows > 0) {
                        bootstrap.Collapse.getOrCreateInstance($col[0], {
                            toggle: false
                        }).show();
                    }
                });
            });

            // Receipt Print Preview Modal (Isolated Iframe for exact print layout)


            // Receipt Print Preview Modal (Isolated Iframe for exact print layout)
            $(document).on('click', '.btn-open-receipt-preview', function() {
                const receiptId = $(this).data('receipt-id');
                const receiptNo = $(this).data('receipt-no');
                if (!receiptId) return;

                $('#receiptPreviewTitle').html(
                    `<i class="fa-solid fa-receipt me-1"></i>Receipt Print Preview (#${escapeHtml(receiptNo)})`
                );
                $('#receiptPreviewLoader').removeClass('d-none');
                $('#receiptPreviewError').addClass('d-none').text('');
                $('#receiptPreviewBody').addClass('d-none');
                $('#receiptPreviewIframe').attr('srcdoc', '');
                $('#btnOpenEditFromReceiptModal').attr('data-receipt-id', receiptId).addClass('d-none');

                bootstrap.Modal.getOrCreateInstance(document.getElementById('receiptPreviewModal')).show();

                $.ajax({
                    url: `/api/v1/executive-commission-sheet/receipt-preview/${receiptId}`,
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        $('#receiptPreviewLoader').addClass('d-none');
                        if (!res || res.status !== 'success' || !res.html) {
                            $('#receiptPreviewError').text((res && res.message) ||
                                'Failed to load receipt print view.').removeClass('d-none');
                            return;
                        }
                        $('#receiptPreviewIframe').attr('srcdoc', res.html);
                        $('#receiptPreviewBody').removeClass('d-none');
                        const canEdit = !!(currentReport && currentReport.meta && currentReport.meta
                            .can_edit);
                        $('#btnOpenEditFromReceiptModal').toggleClass('d-none', !canEdit);

                    },
                    error: function(xhr) {
                        $('#receiptPreviewLoader').addClass('d-none');
                        $('#receiptPreviewError').text((xhr.responseJSON && xhr.responseJSON
                            .message) || 'Unauthorized or failed to load receipt.').removeClass(
                            'd-none');
                    }
                });
            });

            // Edit Button inside Receipt Print Preview Modal -> Exact Receipt Voucher Update Modal
            $(document).on('click', '#btnOpenEditFromReceiptModal', function() {
                const receiptId = $(this).attr('data-receipt-id');
                if (!receiptId) return;

                bootstrap.Modal.getOrCreateInstance(document.getElementById('receiptPreviewModal')).hide();

                $.ajax({
                    url: `/api/v1/payments/${receiptId}`,
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        if (!res || res.status !== 'success' || !res.data) {
                            Swal.fire('Error', 'Unable to fetch receipt details.', 'error');
                            return;
                        }
                        const d = res.data;
                        $('#exec_edit_recp_id').val(d.id);
                        $('#exec_edit_company_name').val(d.company ? d.company.company_name :
                            'N/A');
                        $('#exec_edit_customer_name').val(d.booking?.customer?.customer_name || d
                            .customer?.customer_name || 'N/A');
                        $('#exec_edit_receipt_type').val(d.receipt_type || 'N/A');
                        $('#exec_edit_booking_no').val(d.booking ? d.booking.booking_number :
                            'N/A');

                        $('#exec_edit_amount').val(d.amount);
                        $('#exec_edit_receipt_no').val(d.receipt_no);
                        $('#exec_edit_admission_no').val(d.admission_no);
                        $('#exec_edit_passbook_no').val(d.passbook_no || d.booking?.passbook_no ||
                            '');
                        $('#exec_edit_receipt_date').val(d.receipt_date ? String(d.receipt_date)
                            .substring(0, 10) : '');
                        $('#exec_edit_payment_mode').val(d.payment_mode || 'Cash').trigger(
                            'change');

                        setTimeout(function() {
                            $('#exec_edit_sender_bank').val(d.sender_bank || '');
                            $('#exec_edit_bank_name').val(d.bank_name || '');
                            $('#exec_edit_chq_no').val(d.chq_no || '');
                            $('#exec_edit_chq_date').val(d.chq_date ? String(d.chq_date)
                                .substring(0, 10) : '');
                        }, 40);

                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'execUpdateReceiptModal')).show();
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message ||
                            'Unauthorized or failed to load receipt.', 'error');
                    }
                });
            });

            $(document).on('change', '#exec_edit_payment_mode', function() {
                const modeVal = $(this).val();
                if (modeVal === 'Cash') {
                    $('.exec-bank-edit, .exec-sender-bank-edit').addClass('d-none');
                    $('.exec-bank-edit input, .exec-sender-bank-edit input').val('');
                } else {
                    $('.exec-bank-edit, .exec-sender-bank-edit').removeClass('d-none');
                    if (modeVal === 'Cheque') {
                        $('#lbl_exec_edit_sender_bank').text("Cheque's Bank");
                        $('#lbl_exec_edit_chq_no').text("Cheque No.");
                    } else {
                        $('#lbl_exec_edit_sender_bank').text("Sender's Bank");
                        $('#lbl_exec_edit_chq_no').text("Trxn No.");
                    }
                }
            });

            $('#execUpdateReceiptForm').on('submit', function(e) {
                e.preventDefault();
                const id = $('#exec_edit_recp_id').val();
                const $btn = $('#btnExecUpdateReceiptSubmit');
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Updating...');

                $.ajax({
                    url: `/api/v1/payments/update/${id}`,
                    type: 'PUT',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    data: $(this).serialize(),
                    success: function(res) {
                        if (res && res.status === 'success') {
                            Swal.fire('Updated!', res.message || 'Receipt updated.', 'success');
                            bootstrap.Modal.getOrCreateInstance(document.getElementById(
                                'execUpdateReceiptModal')).hide();
                            loadExecSheet(true);
                        } else {
                            Swal.fire('Error', (res && res.message) || 'Update failed.', 'error');
                        }
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON?.message || 'Update failed.', 'error');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html(
                            '<i class="fas fa-save me-2"></i> Update Receipt Details');
                    }
                });
            });

            // DV Drilldown & Inline DV Edit
            function fetchAndRenderExecDvs(filter) {
                lastDvFilter = filter;
                $('#execDvModalTitle').text(filter.payout_type === 'tds' ? 'T.D.S Paid — Debit Vouchers' :
                    'Paid Commission — Debit Vouchers');
                $('#execDvModalSubtitle').text(`${filter.member_name} (${filter.member_id})`);
                $('#execDvModalLoader').removeClass('d-none');
                $('#execDvModalError').addClass('d-none').text('');
                $('#execDvModalContent').addClass('d-none');

                const qs = new URLSearchParams({
                    company_id: filter.company_id,
                    member_id: filter.member_id,
                    payout_type: filter.payout_type,
                    date_from: filter.date_from || '',
                    date_to: filter.date_to || ''
                });

                $.ajax({
                    url: '/api/v1/executive-commission-sheet/member-dvs?' + qs.toString(),
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        $('#execDvModalLoader').addClass('d-none');
                        if (!res || res.status !== 'success') {
                            $('#execDvModalError').text((res && res.message) ||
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
                                `<div class="text-center text-muted py-3" style="font-size:13.5px;">No debit vouchers found for this period.</div>`;
                        } else {
                            rows.forEach(function(r, idx) {
                                const viewUrl = r.dv_id ?
                                    `/${portalPrefix}/debit_vouchers/print/${r.dv_id}?mode=view&token=${encodeURIComponent(authToken)}` :
                                    '#';
                                const btns = r.dv_id ?
                                    `<a href="${viewUrl}" target="_blank" class="btn btn-outline-info btn-sm py-0 px-2 me-1" title="View DV"><i class="fa-solid fa-eye"></i></a>
                               <button type="button" class="btn btn-outline-warning btn-sm py-0 px-2 btn-exec-edit-dv" data-id="${r.dv_id}" title="Edit DV"><i class="fa-solid fa-pen"></i></button>` :
                                    `<span class="text-muted small">-</span>`;

                                tBody += `<tr>
                                    <td class="text-center">${idx + 1}</td>
                                    <td class="fw-semibold">${escapeHtml(r.dv_no)} <small class="text-muted">(${escapeHtml(r.voucher_date)})</small></td>
                                    <td class="text-end fw-bold">${fmtMoney(r.amount)}</td>
                                    <td class="text-center">${btns}</td>
                                </tr>`;

                                mCards += `<div class="exec-rv-card">
                                    <div class="d-flex justify-content-between">
                                        <span class="fw-bold text-primary">DV #${escapeHtml(r.dv_no)}</span>
                                        <span class="fw-bold">${fmtMoney(r.amount)}</span>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size:13px;">Date: <strong>${escapeHtml(r.voucher_date)}</strong></div>
                                    ${r.dv_id ? `<div class="d-flex justify-content-end gap-1 mt-2">
                                                                        <a href="${viewUrl}" target="_blank" class="btn btn-outline-info btn-sm py-0 px-2" style="font-size:13px;"><i class="fa-solid fa-eye me-1"></i>View</a>
                                                                        <button type="button" class="btn btn-outline-warning btn-sm py-0 px-2 btn-exec-edit-dv" data-id="${r.dv_id}" style="font-size:13px;"><i class="fa-solid fa-pen me-1"></i>Edit</button>
                                                                    </div>` : ''}
                                </div>`;
                            });
                            mCards +=
                                `<div class="exec-rv-card bg-light border-primary"><div class="d-flex justify-content-between fw-bold"><span>Total Sum</span><span class="text-success">${fmtMoney(totalSum)}</span></div></div>`;
                        }

                        $('#execDvTableBody').html(tBody);
                        $('#execDvTableFoot').html(
                            `<tr><td colspan="2" class="text-end">Total Sum</td><td class="text-end text-success">${fmtMoney(totalSum)}</td><td></td></tr>`
                        );
                        $('#execDvMobileCards').html(mCards);
                        $('#execDvModalContent').removeClass('d-none');
                    },
                    error: function(xhr) {
                        $('#execDvModalLoader').addClass('d-none');
                        $('#execDvModalError').text((xhr.responseJSON && xhr.responseJSON.message) ||
                            'Error loading DVs.').removeClass('d-none');
                    }
                });
            }

            $(document).on('click', '.btn-open-exec-dvs', function() {
                const period = (currentReport && currentReport.meta && currentReport.meta.period) || {};
                fetchAndRenderExecDvs({
                    company_id: $(this).data('company-id'),
                    member_id: $(this).data('member-id'),
                    member_name: $(this).data('member-name'),
                    payout_type: $(this).data('payout-type'),
                    date_from: period.is_all_time ? '' : (period.date_from || ''),
                    date_to: period.is_all_time ? '' : (period.date_to || '')
                });
                bootstrap.Modal.getOrCreateInstance(document.getElementById('execDvModal')).show();
            });

            $(document).on('click', '.btn-exec-edit-dv', function() {
                const dvId = $(this).data('id');
                if (!dvId) return;
                window.openFullDvEditModal(dvId, function() {
                    if (lastDvFilter) fetchAndRenderExecDvs(lastDvFilter);
                    loadExecSheet(true);
                });
            });


            function buildExecUrl(endpoint) {
                const p = new URLSearchParams(window.location.search);
                p.set('token', authToken);
                return `/${portalPrefix}/executive-commission-sheet/${endpoint}?${p.toString()}`;
            }

            function showRedUnauthorizedScreen() {
                $('#execUnauthorizedOverlay').removeClass('d-none');
            }

            $(document).on('click', '#btnCloseUnauthorizedOverlay', function() {
                $('#execUnauthorizedOverlay').addClass('d-none');
            });

            const nativeWindowPrint = window.print.bind(window);
            window.print = function() {
                if (!currentReport || !currentReport.meta || !currentReport.meta.can_print) {
                    showRedUnauthorizedScreen();
                    return;
                }
                nativeWindowPrint();
            };

            window.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
                    if (!currentReport || !currentReport.meta || !currentReport.meta.can_print) {
                        e.preventDefault();
                        e.stopPropagation();
                        showRedUnauthorizedScreen();
                    }
                }
            }, true);


            $('#btnExecPrint').on('click', function() {
                window.open(buildExecUrl('print'), '_blank');
            });
            $('#btnExecExportCsv').on('click', function() {
                window.location.href = buildExecUrl('export-csv');
            });

            function loadExecSheet(isSilent) {
                if (!authToken) {
                    $('#execSheetLoader').addClass('d-none');
                    $('#execSheetError').text('Session token missing. Please login again.').removeClass('d-none');
                    return;
                }
                if (!isSilent) {
                    $('#execSheetLoader').removeClass('d-none');
                    $('#execSheetsContainer').addClass('d-none');
                }
                $.ajax({
                    url: '/api/v1/executive-commission-sheet/generate?' + urlParams.toString(),
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        $('#execSheetLoader').addClass('d-none');
                        if (!res || res.status !== 'success') {
                            $('#execSheetError').text((res && res.message) || 'Failed to generate sheet.')
                                .removeClass('d-none');
                            return;
                        }
                        renderAll(res.data);
                    },
                    error: function(xhr) {
                        $('#execSheetLoader').addClass('d-none');
                        $('#execSheetError').text((xhr.responseJSON && xhr.responseJSON.message) ||
                            'Error generating sheet.').removeClass('d-none');
                    }
                });
            }

            $(document).ready(function() {
                loadExecSheet(false);
            });
        })(jQuery);
    </script>
@endpush
