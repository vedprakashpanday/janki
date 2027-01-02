@extends('layout.app')

@section('content')
    @php
        $prefix = $view_type === 'directory' ? 'recp_dir_' : 'recp_';
    @endphp
    <style>
    .select2-container--bootstrap-5 .select2-dropdown .select2-results__options,
    .select2-results__options {
        max-height: 250px !important;
        overflow-y: auto !important;
    }

    #receiptsTable th,
    #receiptsTable td {
        text-align: center !important;
        vertical-align: middle !important;
    }
    #floatingBulkBar {
        position: fixed;
        bottom: 20px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 1050;
        background: #212529;
        color: #fff;
        padding: 10px 18px;
        border-radius: 50px;
        box-shadow: 0 6px 24px rgba(0, 0, 0, 0.35);
        display: none;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        justify-content: center;
        max-width: 95vw;
    }
/* 🔥 CLEAN SELECT2 BOOTSTRAP-5 UI FIX 🔥 */
    .select2-container {
        width: 100% !important;
    }
    .select2-container .select2-selection--single {
        height: 38px !important;
        border: 1px solid #ced4da !important;
        border-radius: 0.375rem !important;
        padding: 4px 10px !important;
        background-color: #fff !important;
        display: flex !important;
        align-items: center !important;
    }
    .select2-container .select2-selection--single .select2-selection__rendered {
        color: #212529 !important;
        line-height: 28px !important;
        padding-left: 0 !important;
    }
    .select2-container .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
        right: 8px !important;
    }
    .select2-container .select2-selection--multiple {
        min-height: 42px !important;
        border: 1px solid #f0ad4e !important;
        border-radius: 0.375rem !important;
        padding: 4px 8px !important;
        background-color: #fff !important;
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 6px !important;
    }
    .select2-container .select2-selection--multiple .select2-selection__rendered {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 6px !important;
        padding: 0 !important;
        margin: 0 !important;
        list-style: none !important;
    }
    .select2-container .select2-selection--multiple .select2-selection__choice {
        background-color: #0d6efd !important;
        color: #fff !important;
        border: none !important;
        border-radius: 20px !important;
        padding: 3px 10px 3px 24px !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        margin: 0 !important;
        position: relative !important;
        display: inline-flex !important;
        align-items: center !important;
    }
    .select2-container .select2-selection--multiple .select2-selection__choice__remove {
        position: absolute !important;
        left: 7px !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        background: transparent !important;
        border: none !important;
        color: #fff !important;
        font-size: 14px !important;
        font-weight: bold !important;
        padding: 0 !important;
        margin: 0 !important;
        cursor: pointer !important;
        line-height: 1 !important;
    }
    .select2-container .select2-selection--multiple .select2-selection__choice__remove:hover {
        color: #ffc107 !important;
    }
    .select2-container .select2-search--inline .select2-search__field {
        margin: 2px 0 !important;
        height: 26px !important;
        min-width: 180px !important;
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
        font-size: 13px !important;
    }
    .select2-dropdown {
        border: 1px solid #ced4da !important;
        border-radius: 0.375rem !important;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.12) !important;
        z-index: 1065 !important;
        background: #fff !important;
        overflow: hidden !important;
    }
    .select2-search--dropdown {
        padding: 8px !important;
        background: #f8f9fa !important;
        border-bottom: 1px solid #e9ecef !important;
    }
    .select2-search--dropdown .select2-search__field {
        border: 1px solid #ced4da !important;
        border-radius: 0.375rem !important;
        padding: 6px 10px !important;
        width: 100% !important;
        outline: none !important;
    }
    .select2-results__option {
        padding: 8px 12px !important;
        font-size: 13px !important;
        cursor: pointer !important;
    }
    .select2-results__option--highlighted,
    .select2-results__option:hover {
        background-color: #e7f1ff !important;
        color: #0d6efd !important;
    }

</style>

    <div class="container-fluid">
        <div class="row mb-3 align-items-center">
            <div class="col-md-6">
                <h4 class="mb-0"><i class="fas fa-file-invoice-dollar text-brand-primary"></i> Receipt Vouchers
                    {{ $view_type === 'directory' ? '(All Time)' : '(Today)' }}</h4>
            </div>
            <div class="col-md-6 text-md-end mt-2 mt-md-0 d-flex justify-content-md-end gap-2 flex-wrap">
                <button id="btnExportReceipts" class="btn btn-success shadow-sm" style="display:none;" onclick="exportReceiptsExcel()" title="Export to Excel">
                    <i class="fas fa-file-excel"></i><span class="d-none d-md-inline ms-1">Export</span>
                </button>
                <button id="btnPrintReceipts" class="btn btn-secondary shadow-sm" style="display:none;" onclick="printReceiptsList()" title="Print List">
                    <i class="fas fa-print"></i><span class="d-none d-md-inline ms-1">Print</span>
                </button>
                <button id="btnNewReceipt" class="btn btn-primary shadow-sm" style="display:none;" onclick="toggleForm()">
                    <i class="fas fa-plus"></i> New Receipt Voucher
                </button>
            </div>
        </div>

        <div id="paymentFormContainer" style="display: none;">
            <div class="card shadow-sm border-0 border-top border-primary border-4">
                <div class="card-header bg-white pb-0">
                    <h5 class="mb-0 fw-bold text-primary"><i class="fas fa-file-invoice-dollar me-2"></i> Collect Payment &
                        Generate Receipt</h5>
                </div>
                <div class="card-body">
                    <form id="paymentForm">
                        <!-- STEP 1: Identification -->
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Company <span class="text-danger">*</span></label>
                                <select id="company_id" name="company_id" class="form-select" required>
                                    <option value="">Loading...</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Branch</label>
                                <select id="branch_id" name="branch_id" class="form-select">
                                    <option value="">Select Company First</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Select Customer <span class="text-danger">*</span></label>
                                <select id="booking_id" class="form-select select2" required disabled>
                                    <option value="">Select Company/Branch First</option>
                                </select>
                                <!-- 🔥 NAYE HIDDEN INPUTS (Two-Way Sync) 🔥 -->
                                <input type="hidden" id="real_booking_id" name="booking_id" value="">
                                <input type="hidden" id="real_customer_id" name="customer_id" value="">
                            </div>
                        </div>

                        <!-- 🔥 DIRECT CUSTOMER: PROJECT & PHASE SELECTION 🔥 -->
                            <div id="directProjectPhaseContainer" class="row g-3 mt-2 p-3 bg-light border border-primary rounded" style="display: none;">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-primary">Select Project <span class="text-danger">*</span></label>
                                    <select id="direct_project_id" name="project_id" class="form-select border-primary">
                                        <option value="">Select Project</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-primary">Select Phase <span class="text-danger">*</span></label>
                                    <select id="direct_phase_id" name="phase_id" class="form-select border-primary">
                                        <option value="">Select Project First</option>
                                    </select>
                                </div>
                            </div>

                        <!-- STEP 2: Smart Booking Summary -->
                        <div id="bookingSummaryBox" class="mt-4 p-3 bg-light border rounded shadow-sm"
                            style="display:none;">
                            <h6 class="fw-bold text-secondary border-bottom pb-2"><i class="fas fa-info-circle"></i> Booking
                                Summary & Adjustments</h6>

                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <p class="mb-1"><strong>Phase:</strong> <span id="summary_phase"
                                            class="text-primary"></span> | <strong>Plots:</strong> <span id="summary_plots"
                                            class="text-primary"></span></p>
                                    <p class="mb-0">
                                        <strong>Net Payable:</strong> <span id="summary_net" class="text-dark"></span> |
                                        <strong>Total Paid (Principal):</strong> <span id="summary_paid" class="text-success"></span> |
                                        <strong>Balance:</strong> <span id="summary_balance" class="text-danger fw-bold"></span>
                                        
                                        <!-- 🔥 NAYA EMI BUTTON YAHAN AAYEGA 🔥 -->
                                        <button type="button" class="btn btn-sm btn-outline-info ms-3 fw-bold shadow-sm" id="btnViewEmi" style="display: none;">
                                            <i class="fas fa-calendar-alt"></i> View EMI Schedule
                                        </button>
                                    </p>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-danger">Pending Penalty (₹) <i
                                            class="fas fa-edit ms-1"></i></label>
                                    <input type="number" step="0.01" id="display_pending_penalty"
                                        name="custom_penalty_amount" class="form-control text-danger fw-bold border-danger"
                                        value="0">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-success">Unclaimed Cashback/Offer (₹)</label>
                                    <div class="input-group">
                                        <input type="text" id="display_unclaimed_offer"
                                            class="form-control bg-light text-success fw-bold" readonly value="0">
                                        <div class="input-group-text bg-white">
                                            <input class="form-check-input mt-0" type="checkbox" id="apply_offer"
                                                name="apply_offer" value="1">
                                            <label class="form-check-label small ms-1" for="apply_offer">Apply</label>
                                        </div>
                                    </div>
                                    <input type="hidden" id="offer_amount" name="offer_amount" value="0">
                                </div>
                                
                            </div>
                        </div>

                        <!-- STEP 3: Payment Details -->
                        <div class="row g-3 mt-3">
                            <!-- 🔥 MULTIPLE PASSBOOK TOGGLE & DYNAMIC ROWS (ADD FORM) 🔥 -->
                            <div class="col-12" id="multiPassbookToggleWrap" style="display: none;">
                                <div class="d-flex align-items-center justify-content-between p-2 bg-warning bg-opacity-10 border border-warning rounded">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="multiPassbookToggle">
                                        <label class="form-check-label fw-bold text-dark" for="multiPassbookToggle">
                                            <i class="fas fa-layer-group text-warning me-1"></i> Multiple Passbook Payment
                                        </label>
                                    </div>
                                    <small class="text-muted">Ek hi Receipt No. par multiple passbooks ki entry ke liye ON karein</small>
                                </div>
                                <input type="hidden" id="is_multi_passbook" name="is_multi_passbook" value="0">

                                <div id="multiPassbookWrapper" class="mt-2 p-3 bg-light border border-warning rounded" style="display: none;">
                                    <label class="form-label small fw-bold text-dark">Select Passbooks <span class="text-danger">*</span></label>
                                    <select id="multi_passbook_select" class="form-select" multiple="multiple"></select>
                                    <div id="multiPassbookRows" class="mt-3"></div>
                                </div>
                            </div>
                           <div class="col-md-3" id="admission_no_container" style="display: none;">
                                <label class="form-label small fw-bold text-info">Adm No.</label>
                                <input type="number" id="manual_admission_no" name="manual_admission_no" class="form-control fw-bold border-info" placeholder="Auto-generated if empty">
                                <small class="text-muted" style="font-size: 10px;">Leave empty for Auto</small>
                                <span id="err_admission_no" class="text-danger small fw-bold d-block mt-1" style="display: none !important;"></span>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-info">Receipt No.</label>
                                <input type="number" id="manual_receipt_no" name="manual_receipt_no" class="form-control fw-bold border-info" placeholder="Auto-generated if empty">
                                <small class="text-muted" style="font-size: 10px;">Leave empty for Auto</small>
                                <span id="err_receipt_no" class="text-danger small fw-bold d-block mt-1" style="display: none !important;"></span>
                            </div>

                            <div class="col-md-3" id="passbook_container" style="display:none;">
                                <label class="form-label small fw-bold text-warning">Passbook No. <small class="text-muted">(Optional)</small></label>
                                <input type="text" id="passbook_no" name="passbook_no" class="form-control border-warning fw-bold" placeholder="Enter Passbook No.">
                                <span id="err_passbook_no" class="text-danger small fw-bold d-block mt-1" style="display: none !important;"></span>
                            </div>
                           

                          <div class="col-md-3" id="single_amount_container">
    <label class="form-label small fw-bold">Amount Received (₹) <span class="text-danger">*</span></label>
                            <!-- 🔥 FIX: step="0.01" aur min="0" lagaya floating aur badi values ke liye 🔥 -->
                            <input type="number" id="amount_received"
                                class="form-control fs-5 fw-bold override-calc" step="0.01" min="0" required>
                            
                            <!-- 🔥 DOWNPAYMENT WARNING SPAN 🔥 -->
                            <span id="dp_warning" class="text-danger small fw-bold mt-1" style="display: none;">
                                Amount should be >= <span id="dp_min_val">0</span>
                            </span>
                        </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-primary">Effective Receipt Amount (₹)</label>
                                <input type="text" id="effective_amount" name="amount"
                                    class="form-control fs-5 fw-bold bg-white text-primary" readonly value="0">
                            </div>

                            <div class="col-md-6 d-flex align-items-end">
                                <div id="amount_words_display" class="alert alert-light border border-success w-100 mb-0 py-2 d-none">
                                    <small class="text-muted fw-bold d-block">Amount in Words (INR):</small>
                                    <span id="amount_words_text" class="fw-bold text-success small"></span>
                                </div>
                            </div>

                            <div class="col-md-3 d-flex align-items-end">
                                <div id="split_display" class="alert alert-info w-100 mb-0 py-2 d-none border-info">
                                    <strong>Auto-Split Preview:</strong> <br><span id="split_details_html"></span>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Receipt Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="receipt_date" class="form-control"
                                    value="{{ date('Y-m-d') }}" required>
                            </div>

                           <div class="col-md-3">
                                <label class="form-label small fw-bold">Payment Mode <span class="text-danger">*</span></label>
                                <select id="payment_mode" name="payment_mode" class="form-select" required>
                                    <option value="Cash">Cash</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="NEFT">NEFT</option>
                                    <option value="RTGS">RTGS</option>
                                    <option value="IMPS">IMPS</option>
                                    <option value="UPI">UPI</option>
                                </select>
                            </div>
                            
                            <!-- Sender Bank (Naya Field) -->
                            <div class="col-md-3 sender-bank-details d-none">
                                <label class="form-label small fw-bold" id="lbl_sender_bank">Sender's Bank</label>
                                <input type="text" name="sender_bank" id="sender_bank" class="form-control" placeholder="Enter bank name manually" autocomplete="off">
                            </div>

                            <!-- Receiver Bank (Purana bank_name auto-suggest ke sath) -->
                           <div class="col-md-3 bank-details d-none">
                                <label class="form-label small fw-bold" id="lbl_receiver_bank">Receiver's Bank</label>
                                <input type="text" name="bank_name" id="bank_name" class="form-control" list="ceo_banks_list" placeholder="Type or select bank..." autocomplete="off">
                                <datalist id="ceo_banks_list"></datalist>
                            </div>
                            
                            <div class="col-md-3 bank-details d-none">
                                <label class="form-label small fw-bold" id="lbl_chq_no">Trxn / Cheque No.</label>
                                <input type="text" name="chq_no" id="chq_no" class="form-control">
                            </div>
                            <div class="col-md-3 bank-details d-none">
                                <label class="form-label small fw-bold">Trxn Date</label>
                                <input type="date" name="chq_date" class="form-control">
                            </div>

                            <!-- CASH OTP SECTION -->
                            <div class="col-12 mt-3" id="cashOtpSection" style="display: none;">
                                <div class="p-3 bg-white border border-danger rounded shadow-sm cash-box">
                                    <label class="form-label small fw-bold text-danger"><i class="fas fa-shield-alt"></i> Cash Verification OTP</label>
                                    <div class="input-group">
                                        <input type="number" id="cash_otp" name="cash_otp" class="form-control border-danger fw-bold" placeholder="Enter 6-digit OTP">
                                        <button type="button" class="btn btn-outline-danger fw-bold" id="btnSendOtp">Send OTP</button>
                                        <button type="button" class="btn btn-danger fw-bold" id="btnVerifyOtp" disabled>Verify</button>
                                    </div>
                                    <small class="text-muted d-block mt-1">OTP will be sent to Admin/Accounts email for cash approval.</small>
                                    <input type="hidden" id="is_cash_verified" value="0">
                                </div>
                            </div>
                        </div>

                       <!-- STEP 4: Signatories -->
                        <div class="row g-3 mt-3 border-top pt-3">
                            <div class="col-md-6" id="created_by_wrapper">
                                <label class="form-label small fw-bold text-info">Prepared By (Initiator) <span class="text-danger">*</span></label>
                                <!-- Admin dropdown -->
                                <select id="created_by_employee" class="form-select border-info" style="display:none;"></select>
                                <!-- Regular user readonly -->
                                <input type="text" id="created_by_readonly" class="form-control bg-light text-secondary fw-bold" readonly style="display:none;">
                                <input type="hidden" id="hidden_created_by" name="created_by">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-success">Authorised Signatory (Checker) <span class="text-danger">*</span></label>
                                <select id="auth_signatory_id" name="auth_signatory_id" class="form-select border-success" required>
                                    <option value="">Select Initiator First</option>
                                </select>
                            </div>
                        </div>

                        <div class="text-end mt-4">
                            <button type="submit" id="btnProcessMain" class="btn btn-success px-5 fw-bold shadow-sm" disabled><i
                                    class="fas fa-save me-2"></i> Process Payment</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- 🔍 FILTER BAR (Company & Branch) -->
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body py-2">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold mb-1">Filter by Company</label>
                        <select id="filter_company_id" class="form-select form-select-sm">
                            <option value="">All Companies</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold mb-1">Filter by Branch</label>
                        <select id="filter_branch_id" class="form-select form-select-sm" disabled>
                            <option value="">All Branches</option>
                        </select>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="resetListFilters()">
                            <i class="fas fa-sync-alt me-1"></i> Reset Filter
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🖥️ DESKTOP DATATABLES -->
        <div class="card shadow-sm border-0 d-none d-md-block mt-3">
            <div class="card-body">
                <button class="btn btn-danger btn-sm mb-3" id="bulkDeleteBtn" style="display:none;">
    <i class="fas fa-trash"></i> Delete Selected
</button>  
                <table class="table table-hover table-bordered w-100" id="receiptsTable">
                  <thead class="table-light">
                        <tr>
                            <th width="5%"><input type="checkbox" id="selectAll"></th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Receipt No.</th>
                            <th>Passbook No.</th>
                            <th>Customer Name<br><small class="text-muted">Customer Code</small></th>
                            <th>Amount (₹)</th>
                          <th>Created By /<br><small class="text-muted">Updated By / Printed By</small></th>
                            <th>Status</th>
                            <th>Booking Status</th>
                            <th width="15%">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <!-- 📱 MOBILE LIVE SEARCH -->
        <div class="d-md-none mt-3">
            <div class="input-group shadow-sm">
                <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="mobileSearchInput" class="form-control border-start-0"
                    placeholder="Search Receipt, Adm No, Passbook or Name...">
            </div>
        </div>

        <!-- 📱 MOBILE CARDS CONTAINER -->
        <div class="d-md-none mt-3" id="mobileCardsContainer"></div>
        <div class="text-center d-md-none mt-2">
            <button id="loadMoreBtn" class="btn btn-outline-primary rounded-pill px-4" style="display: none;"
                onclick="loadMobileData()">Load More</button>
        </div>
    </div>


    <!-- 🔥 EMI SCHEDULE MODAL 🔥 -->
<div class="modal fade" id="emiScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-info border-2">
            <div class="modal-header bg-info text-dark">
                <h5 class="modal-title fw-bold"><i class="fas fa-list-ol me-2"></i> EMI Payment Schedule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-hover table-striped mb-0 text-center">
                        <thead class="table-light" style="position: sticky; top: 0; z-index: 1;">
                            <tr>
                                <th>Inst. No.</th>
                                <th>EMI Date</th>
                                <th>Total EMI (₹)</th>
                                <th>Paid (₹)</th>
                                <th>Balance (₹)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="emiTableBody">
                            <!-- JS se row auto-fill hogi -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 🔥 PASSBOOK SUMMARY MODAL (Admin / Approver Only) 🔥 -->
<div class="modal fade" id="passbookSummaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-warning border-2">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-book me-2"></i> Passbook Ledger: <span id="pb_modal_title"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                    <table class="table table-bordered table-hover table-sm text-center align-middle mb-0">
                        <thead class="table-light" style="position: sticky; top: 0; z-index: 1;">
                            <tr>
                                <th>Sl. No.</th>
                                <th>Receipt No.</th>
                                <th>Admission No.</th>
                                <th>Receipt Date</th>
                                <th>Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody id="pbTableBody"></tbody>
                        <tfoot class="table-secondary fw-bold">
                            <tr>
                                <td colspan="4" class="text-end pe-3">Grand Total</td>
                                <td class="text-success" id="pb_grand_total">₹0.00</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- 🔥 YAHAN PASTE KARNA HAI (modal-body ke andar) 🔥 -->
                <div id="pbEmiSection" class="mt-3" style="display: none;">
                    <h6 class="fw-bold text-info border-bottom pb-1 mb-2">
                        <i class="fas fa-list-ol me-1"></i> EMI Payment Schedule
                    </h6>
                    <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                        <table class="table table-bordered table-hover table-striped table-sm text-center align-middle mb-0">
                            <thead class="table-light" style="position: sticky; top: 0; z-index: 1;">
                                <tr>
                                    <th>Inst. No.</th>
                                    <th>EMI Date</th>
                                    <th>Total EMI (₹)</th>
                                    <th>Paid (₹)</th>
                                    <th>Balance (₹)</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="pbEmiTableBody"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Financials Summary -->
                <div class="row g-2 mt-3 text-center">
                    <div class="col-md-4">
                        <div class="p-2 bg-light border rounded">
                            <small class="text-muted fw-bold d-block">Net Amount</small>
                            <span class="fs-6 fw-bold text-dark" id="pb_net_amount">₹0.00</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-2 bg-light border rounded">
                            <small class="text-muted fw-bold d-block">Paid Amount</small>
                            <span class="fs-6 fw-bold text-success" id="pb_paid_amount">₹0.00</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-2 bg-light border rounded">
                            <small class="text-muted fw-bold d-block">Left Amount</small>
                            <span class="fs-6 fw-bold text-danger" id="pb_left_amount">₹0.00</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 🔥 ACTIVITY LOG MODAL (Created / Updated / Printed By) 🔥 -->
<div class="modal fade" id="activityLogModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-dark border-2">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-history me-2"></i> Activity History: <span id="act_modal_title"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body bg-light">
                <!-- TOP: CREATED BY (Single Entry) -->
                <div class="card border-primary mb-3 shadow-sm">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <span class="badge bg-primary me-2">CREATED BY</span>
                            <strong id="act_created_name" class="text-dark">-</strong>
                        </div>
                        <small class="text-muted fw-bold">
                            <i class="far fa-clock me-1"></i> <span id="act_created_at">-</span>
                        </small>
                    </div>
                </div>

                <!-- FILTER BAR (Type Dropdown + Date Selector) -->
                <div class="row g-2 mb-3 align-items-end bg-white p-2 rounded border">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold mb-1">Show Activity</label>
                        <select id="act_filter_type" class="form-select form-select-sm fw-bold">
                            <option value="both">Both (Updated By & Printed By)</option>
                            <option value="updated_by">Updated By Only</option>
                            <option value="printed_by">Printed By Only</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold mb-1">Filter by Date</label>
                        <input type="date" id="act_filter_date" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary w-100" id="btnActClearDate">
                            All Dates
                        </button>
                    </div>
                </div>

                <!-- BOTTOM: UPDATED BY & PRINTED BY (Alag-Alag Sections) -->
                <div class="row g-3">
                    <div class="col-md-6" id="act_updated_col">
                        <div class="card border-warning h-100 shadow-sm">
                            <div class="card-header bg-warning bg-opacity-25 fw-bold text-dark py-2">
                                <i class="fas fa-edit me-1"></i> Updated By (<span id="act_updated_count">0</span>)
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                                    <table class="table table-sm table-striped mb-0 text-center align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>#</th>
                                                <th>Name (ID)</th>
                                                <th>Date & Time</th>
                                            </tr>
                                        </thead>
                                        <tbody id="act_updated_tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6" id="act_printed_col">
                        <div class="card border-info h-100 shadow-sm">
                            <div class="card-header bg-info bg-opacity-25 fw-bold text-dark py-2">
                                <i class="fas fa-print me-1"></i> Printed By (<span id="act_printed_count">0</span>)
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                                    <table class="table table-sm table-striped mb-0 text-center align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>#</th>
                                                <th>Name (ID)</th>
                                                <th>Date & Time</th>
                                            </tr>
                                        </thead>
                                        <tbody id="act_printed_tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white">
                <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 🔥 ADVANCED EDIT RECEIPT MODAL 🔥 -->
<div class="modal fade" id="editReceiptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content border-primary border-3">
            <form id="editReceiptForm">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Update Receipt / Payment Record</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-light">
                    <input type="hidden" id="edit_receipt_id" name="receipt_id">
                    <input type="hidden" id="edit_customer_id_hidden">
                    <input type="hidden" id="edit_company_id_hidden">
                    <input type="hidden" id="edit_is_multi_passbook" name="is_multi_passbook" value="0">
                    
                    <!-- Read-Only Info -->
                    <div class="row g-3 mb-3 pb-3 border-bottom">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-secondary">Company / Branch</label>
                            <input type="text" id="edit_company_name" class="form-control bg-white" readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-secondary">Customer</label>
                            <input type="text" id="edit_customer_name" class="form-control bg-white fw-bold text-primary" readonly>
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

                    <!-- 🔥 MULTIPLE PASSBOOK TOGGLE (EDIT MODAL) 🔥 -->
                    <div class="mb-3" id="editMultiPassbookToggleWrap">
                        <div class="d-flex align-items-center justify-content-between p-2 bg-warning bg-opacity-10 border border-warning rounded">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="editMultiPassbookToggle">
                                <label class="form-check-label fw-bold text-dark" for="editMultiPassbookToggle">
                                    <i class="fas fa-layer-group text-warning me-1"></i> Multiple Passbook Mode
                                </label>
                            </div>
                            <span class="badge bg-success fs-6" id="edit_multi_total_badge" style="display:none;">Total: ₹0.00</span>
                        </div>

                        <div id="editMultiPassbookWrapper" class="mt-2 p-3 bg-white border border-warning rounded" style="display: none;">
                            <label class="form-label small fw-bold text-dark">Select Passbooks <span class="text-danger">*</span></label>
                            <select id="edit_multi_passbook_select" class="form-select" multiple="multiple"></select>
                            <div id="editMultiPassbookRows" class="mt-3"></div>
                        </div>
                    </div>

                    <!-- Editable Fields -->
                    <div class="row g-3">
                        <div class="col-md-3" id="edit_single_amount_container">
                            <label class="form-label small fw-bold text-success">Amount Received (₹) <span class="text-danger">*</span></label>
                            <input type="number" id="edit_amount" name="amount" class="form-control fs-5 fw-bold border-success text-success" step="0.01" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-info">Receipt No.</label>
                            <input type="number" id="edit_receipt_no" name="receipt_no" class="form-control fw-bold border-info">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-info">Admission No.</label>
                            <input type="number" id="edit_admission_no" name="admission_no" class="form-control fw-bold border-info">
                        </div>
                        <!-- 🔥 NAYA: Passbook Field Added in Edit Modal 🔥 -->
                        <div class="col-md-3" id="edit_passbook_container">
                            <label class="form-label small fw-bold text-warning">Passbook No.</label>
                            <input type="text" id="edit_passbook_no" name="passbook_no" class="form-control fw-bold border-warning">
                        </div>

                        <div class="col-md-3 mt-4">
                            <label class="form-label small fw-bold">Receipt Date <span class="text-danger">*</span></label>
                            <input type="date" id="edit_receipt_date" name="receipt_date" class="form-control fw-bold" required>
                        </div>
                        
                        <div class="col-md-3 mt-4">
                            <label class="form-label small fw-bold">Payment Mode <span class="text-danger">*</span></label>
                            <select id="edit_payment_mode" name="payment_mode" class="form-select fw-bold border-dark" required>
                                <option value="Cash">Cash</option>
                                <option value="Cheque">Cheque</option>
                                <option value="NEFT">NEFT</option>
                                <option value="RTGS">RTGS</option>
                                <option value="IMPS">IMPS</option>
                                <option value="UPI">UPI</option>
                            </select>
                        </div>

                        <!-- 🔥 NAYA: Sender's Bank Field Added in Edit Modal 🔥 -->
                        <div class="col-md-3 mt-4 sender-bank-details-edit d-none">
                            <label class="form-label small fw-bold" id="lbl_edit_sender_bank">Sender's Bank</label>
                            <input type="text" id="edit_sender_bank" name="sender_bank" class="form-control" autocomplete="off">
                        </div>
                        
                        <div class="col-md-3 mt-4 bank-details-edit d-none">
                            <label class="form-label small fw-bold" id="lbl_edit_receiver_bank">Receiver's Bank</label>
                            <input type="text" id="edit_bank_name" name="bank_name" class="form-control" list="ceo_banks_list">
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
                    <button type="button" class="btn btn-outline-secondary fw-bold px-4" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary fw-bold px-5 shadow-sm" id="btnUpdateReceipt"><i class="fas fa-save me-2"></i> Update Receipt Details</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 🔥 FLOATING BULK ACTION BAR 🔥 -->
<div id="floatingBulkBar">
    <span class="badge bg-primary rounded-pill px-3 py-2" id="floatingSelectedCount">0 Selected</span>
    <button type="button" class="btn btn-sm btn-outline-light rounded-pill fw-bold" id="btnFloatingSelectAll">
        <i class="fas fa-check-double me-1"></i> Select All
    </button>
    <button type="button" class="btn btn-sm btn-warning text-dark rounded-pill fw-bold" id="bulkDeleteBtn">
        <i class="fas fa-trash me-1"></i> Delete Selected
    </button>
    <button type="button" class="btn btn-sm btn-danger rounded-pill fw-bold" id="bulkForceDeleteBtn" style="display: none;">
        <i class="fas fa-skull-crossbones me-1"></i> Delete Permanently
    </button>
</div>

@endsection
@push('scripts')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        let table;
        let mobilePage = 1;
        const viewType = "{{ $view_type }}";
        const pfx = "{{ $prefix }}";

        let currentPortal = window.location.pathname.split('/')[1];
        let tokenKey = (currentPortal === 'employee' || currentPortal === 'emp') ? 'emp_token'
                     : (currentPortal === 'member' || currentPortal === 'mem') ? 'mem_token'
                     : 'admin_token';

        const apiToken = localStorage.getItem(tokenKey) || localStorage.getItem('api_token');
        if (!apiToken) {
            window.location.replace('/login');
        } else {
            $.ajaxSetup({ headers: { 'Authorization': `Bearer ${apiToken}` } });
        }

        // Global Math Variables
        window.bookingTotalPaidAll = 0;
        window.bookingTotalPaidPrincipal = 0;
        window.bookingNetPayable = 0;
        window.bookingPendingPenalty = 0;
        window.bookingHasAdmission = false;
        window.bookingCurrentPassbook = null;
        window.bookingIsFirstPayment = false; // 🔥 NAYA
        window.bookingDownpaymentAmount = 0;  // 🔥 NAYA

        // 🔥 Global Permission Helper (Supports recp_*, receipt_voucher_*, recp_dir_*, and is_god) 🔥
       function hasPerm(action) {
            if (window.userGodMode || window.isReceiptPrivileged) return true;
            let perms = window.userPerms || [];
            return perms.includes(`recp_${action}`)
                || perms.includes(`receipt_voucher_${action}`)
                || perms.includes(`recp_dir_${action}`);
        }

        window.approveReceipt = function(id) {
            Swal.fire({ title: 'Approve Receipt?', icon: 'question', showCancelButton: true, confirmButtonText: 'Yes, Approve' }).then((res) => {
                if (res.isConfirmed) {
                    $.post(`/api/v1/payments/approve/${id}`, function(r) {
                        Swal.fire('Approved!', r.message, 'success');
                        if (table) table.ajax.reload(null, false);
                    });
                }
            });
        };

        window.rejectReceipt = function(id) {
            Swal.fire({ title: 'Reject Receipt?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Yes, Reject' }).then((res) => {
                if (res.isConfirmed) {
                    $.post(`/api/v1/payments/reject/${id}`, function(r) {
                        Swal.fire('Rejected!', r.message, 'success');
                        if (table) table.ajax.reload(null, false);
                    });
                }
            });
        };

        $(document).ready(function() 
        {
            // 🔥 Pehle live permissions fetch karein, tab DataTable & Mobile Cards load karein 🔥
         $.get('/api/v1/context', function(ctx) {
                window.userGodMode = ctx.is_god || false;
                window.userPerms = ctx.permissions || [];
                let privMods = ctx.privileged_modules || [];
                window.isReceiptPrivileged = ctx.is_privileged && (
                    privMods.includes('*') || privMods.includes('recp') || privMods.includes('recp_dir') || privMods.includes('receipt_voucher')
                );

                // Add Direct ya Add Request button show karein
                if (hasPerm('add_direct')) {
                    $('#btnNewReceipt').html('<i class="fas fa-plus"></i> New Receipt Voucher').show();
                } else if (hasPerm('add_request')) {
                    $('#btnNewReceipt').html('<i class="fas fa-paper-plane"></i> Request Receipt Voucher').show();
                }
                if (hasPerm('export')) $('#btnExportReceipts').show();
                if (hasPerm('print')) $('#btnPrintReceipts').show();

                initReceiptsTable();
                if (window.innerWidth < 768) loadMobileData();
            }).fail(function() {
                initReceiptsTable();
                if (window.innerWidth < 768) loadMobileData();
            });

            function initReceiptsTable() {
                table = $('#receiptsTable').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: `/api/v1/payments`,
                        type: 'GET',
                        data: function(d) {
                            d.view_type  = viewType;
                            d.company_id = $('#filter_company_id').val() || '';
                            d.branch_id  = $('#filter_branch_id').val() || '';
                        }
                    },
                    order: [ [1, 'desc'] ],
                    columns: [
                        { data: 'id', orderable: false, render: data => `<input type="checkbox" class="row-checkbox" value="${data}">` },
                       {
                            data: 'receipt_date',
                            render: (data, type, row) => {
                                let d = data || row.created_at;
                                return d ? new Date(d).toLocaleDateString('en-IN') : '-';
                            }
                        },
                        { 
                            // 🔥 NAYA: Receipt Type Formatting (Print jaisa) 🔥
                            data: 'receipt_type',
                            render: function(data, type, row) {
                                if(!data) return '-';
                                let rawType = data;
                                let formattedLabel = '';
                                if (rawType.toUpperCase() === 'ADMISSION') {
                                    formattedLabel = 'ADMISSION AMOUNT';
                                } else {
                                    let typesArray = rawType.split('+').map(t => t.trim()).filter(t => t);
                                    if (typesArray.length > 1) {
                                        formattedLabel = typesArray.map(t => t.toUpperCase() + ' AMT.').join('<br>+ ');
                                    } else {
                                        formattedLabel = rawType.toUpperCase() + ' AMOUNT';
                                    }
                                }
                                return `<span class="badge bg-info text-dark" style="font-size:10px; line-height: 1.2;">${formattedLabel}</span>`;
                            }
                        },
                        // { 
                        //     data: null, 
                        //     orderable: false,
                        //     render: (data, type, row) => {
                        //         let uCode = row.customer?.customer_code || row.booking?.customer?.customer_code || '';
                        //         return uCode ? `<span class="badge bg-light text-dark border fw-bold">${uCode}</span>` : '<span class="text-muted">-</span>';
                        //     }
                        // },
                        { 
                            data: null, 
                            render: function(data, type, row) {
                                let recNo = (row.receipt_no && row.receipt_no != 0) ? row.receipt_no : '-';
                                let admNo = (row.admission_no) ? `<br><small class="text-secondary fw-bold">Adm: ${row.admission_no}</small>` : '';
                                return `<span class="fw-bold text-primary">${recNo}</span>${admNo}`;
                            } 
                        },
                       { 
                            data: 'passbook_no', 
                            render: (data, type, row) => {
                                let pbList = (Array.isArray(row.passbook_list) && row.passbook_list.length > 0)
                                    ? row.passbook_list
                                    : (data ? String(data).split('&').map(s => s.trim()).filter(Boolean) : (row.booking?.passbook_no ? [String(row.booking.passbook_no)] : []));
                                if (pbList.length === 0) return '<span class="text-muted">-</span>';
                                let canOpen = (window.userGodMode || window.isReceiptPrivileged || hasPerm('appr'));
                                return pbList.map(pb => canOpen
                                    ? `<a href="javascript:void(0)" class="fw-bold text-primary text-decoration-none" onclick="openPassbookModal('${pb}')" title="View Passbook ${pb} Ledger">${pb}</a>`
                                    : `<span class="fw-bold text-dark">${pb}</span>`
                                ).join(' <span class="text-muted fw-bold">&amp;</span> ');
                            }
                        },
                        { 
                            data: null, 
                            orderable: false,
                            render: (data, type, row) => {
                                let cName = row.customer?.customer_name || row.booking?.customer?.customer_name || '-';
                                let uCode = row.customer?.customer_code || row.booking?.customer?.customer_code || '-';
                                return `<div class="fw-bold text-dark">${cName}</div><small class="badge bg-light text-secondary border">${uCode}</small>`;
                            }
                        },
                      {
                            data: 'amount',
                            render: (data, type, row) => {
                                let html = `<span class="fw-bold text-success">₹${data}</span>`;
                                if (row.is_multi_passbook && Array.isArray(row.passbook_items) && row.passbook_items.length > 1) {
                                    let parts = row.passbook_items.map(it => `PB ${it.passbook_no}: ₹${parseFloat(it.amount || 0).toFixed(0)}`).join(' | ');
                                    html += `<br><small class="text-muted" style="font-size:10px;">${parts}</small>`;
                                }
                                return html;
                            }
                        },
                       {
                            data: 'latest_activity_display',
                            orderable: false,
                            render: (data, type, row) => {
                                let actType = row.latest_activity_type || 'Created';
                                let disp = data || row.created_by_display || '-';
                                let badgeCls = actType === 'Updated'
                                    ? 'bg-warning text-dark'
                                    : (actType === 'Printed' ? 'bg-info text-dark' : 'bg-secondary text-white');
                                return `<a href="javascript:void(0)" class="text-decoration-none d-inline-block" onclick="openActivityModal(${row.id})" title="Click to view full activity log">
                                    <span class="badge ${badgeCls} mb-1" style="font-size: 9px;">${actType.toUpperCase()}</span><br>
                                    <span class="small fw-semibold text-primary">${disp}</span>
                                </a>`;
                            }
                        },
                       {
                            data: 'status',
                            render: (data, type, row) => {
                                if (row.deleted_at) {
                                    return `<span class="badge bg-dark text-uppercase">DELETED</span>`;
                                }
                                let c = data === 'active' ? 'success' : (data === 'cancelled' ? 'danger' : 'warning');
                                return `<span class="badge bg-${c} text-uppercase">${data}</span>`;
                            }
                        },
                        {
                            data: null,
                            orderable: false,
                            render: (data, type, row) => {
                                if (!row.booking_id || !row.booking) {
                                    return '<span class="badge bg-secondary">DIRECT</span>';
                                }
                                let st = (row.booking.status || '').toLowerCase();
                                let cls = st === 'cancelled' ? 'danger' : (st === 'confirmed' || st === 'active' ? 'success' : 'warning text-dark');
                                return `<span class="badge bg-${cls} text-uppercase">${st || '-'}</span>`;
                            }
                        },
                        {
                            data: null,
                            orderable: false,
                            render: function(data, type, row) {
                                let btns = '';

                                if (row.status === 'pending' && hasPerm('appr')) {
                                    btns += `<button type="button" class="btn btn-sm btn-outline-success me-1" onclick="approveReceipt(${row.id})" title="Approve"><i class="fas fa-check"></i></button>`;
                                }
                                if (row.status === 'pending' && hasPerm('rej')) {
                                    btns += `<button type="button" class="btn btn-sm btn-outline-warning me-1" onclick="rejectReceipt(${row.id})" title="Reject"><i class="fas fa-times"></i></button>`;
                                }
                                if (hasPerm('edit')) {
                                    btns += `<button type="button" class="btn btn-sm btn-outline-primary me-1" onclick="editReceipt(${row.id})" title="Edit"><i class="fas fa-edit"></i></button>`;
                                }
                                if (hasPerm('print')) {
                                    btns += `<button type="button" class="btn btn-sm btn-outline-secondary me-1" onclick="printReceipt(${row.id})" title="Print"><i class="fas fa-print"></i></button>`;
                                }
                                if (!row.deleted_at && row.status !== 'cancelled' && hasPerm('cancel')) {
                                    btns += `<button type="button" class="btn btn-sm btn-outline-danger me-1" onclick="cancelReceipt(${row.id})" title="Cancel"><i class="fas fa-ban"></i></button>`;
                                }
                                if ((row.status === 'cancelled' || row.deleted_at) && hasPerm('restore')) {
                                    btns += `<button type="button" class="btn btn-sm btn-outline-info me-1" onclick="restoreReceipt(${row.id})" title="Restore"><i class="fas fa-undo"></i></button>`;
                                }
                                return btns;
                            }
                        }
                    ]
                });
            }

            $('#company_id').on('change', function() {
                let companyId = $(this).val();
                $('#branch_id').html('<option value="">Loading...</option>');
                $('#booking_id').html('<option value="">Select Branch First</option>').prop('disabled', true);
                if (!companyId) return;
                loadCompanyBanks(companyId);
                $.post('/api/v1/get-branches-by-companies', { company_ids: [companyId] }, function(res) {
                    let opts = '<option value="">Head Office (No Branch)</option>';
                    if (res.data) res.data.forEach(b => opts += `<option value="${b.id}">${b.branch_name}</option>`);
                    $('#branch_id').html(opts); loadPendingCustomers();
                });
            });

            $('#branch_id').on('change', function() { loadPendingCustomers(); });

            $('#direct_project_id').on('change', function() {
    let projectId = $(this).val();
    $('#direct_phase_id').html('<option value="">Loading Phases...</option>');
    if (!projectId) {
        $('#direct_phase_id').html('<option value="">Select Project First</option>');
        return;
    }
    $.get(`/api/v1/phases/get-by-project/${projectId}`, function(res) {
        let opts = '<option value="">Select Phase</option>';
        if (res.data) {
            res.data.forEach(p => opts += `<option value="${p.id}">${p.phase_name}</option>`);
        }
        $('#direct_phase_id').html(opts);
    });
});

            $('#booking_id').on('change', function() {
                let bookingId = $(this).val();
                let companyId = $('#company_id').val();
                let branchId = $('#branch_id').val() || '';
                if (!bookingId) {
                    $('#real_booking_id, #real_customer_id').val('');
                    return;
                }

                // 🔥 FIX 1: attr() use karein (Select2 me .data() se zyada reliable hai)
                let selData = $(this).select2('data')[0] || {};
                $('#real_booking_id').val(selData.booking_id || '');
                $('#real_customer_id').val(selData.customer_id || '');

                $.get(`/api/v1/payments/form-dependencies?company_id=${companyId}&branch_id=${branchId}`, function(res) {
                    if (res.status === 'success') {
                        // Initiator Logic
                        if (res.data.is_god) {
                            $('#created_by_readonly').hide();
                            $('#created_by_employee').show().prop('required', true);
                            
                            let empOpts = '<option value="">Select Prepared By (Initiator)</option>';
                            res.data.initiators.forEach(emp => { 
                                empOpts += `<option value="${emp.id}">${emp.display}</option>`; 
                            });
                            $('#created_by_employee').html(empOpts);
                            $('#hidden_created_by').val('');
                            $('#auth_signatory_id').html('<option value="">Select Initiator First</option>');
                        } else {
                            $('#created_by_employee').hide().prop('required', false);
                            $('#created_by_readonly').show().val(res.data.profile_name + " (" + res.data.profile_id + ")");
                            $('#hidden_created_by').val(res.data.profile_id);
                            
                            // Auto fetch signatory for locked user
                            fetchMappedSignatory(res.data.profile_id, companyId, branchId);
                        }
                    }
                });

                // Dropdown change hone par Signatory lana (Admin ke liye)
                $('#created_by_employee').off('change').on('change', function() {
                    let val = $(this).val();
                    $('#hidden_created_by').val(val);
                    if(val) fetchMappedSignatory(val, companyId, branchId);
                    else $('#auth_signatory_id').html('<option value="">Select Initiator First</option>');
                });

                // Helper Function
                function fetchMappedSignatory(empId, compId, branchId) {
                    $.get(`/api/v1/payments/get-signatory?employee_id=${empId}&company_id=${compId}&branch_id=${branchId}`, function(res) {
                        if(res.status === 'success' && res.data.mapped_auth_signatory) {
                            let sig = res.data.mapped_auth_signatory;
                            $('#auth_signatory_id').html(`<option value="${sig.id}">${sig.name}</option>`);
                        } else {
                            $('#auth_signatory_id').html('<option value="">No Signatory Mapped!</option>');
                        }
                    });
                }

                $.get(`/api/v1/payments/booking-details/${bookingId}`, function(res) {
                    if (res.status === 'success') {
                        let d = res.data;
                        // 🔥 FIX 2: Backend response se bhi direct hidden inputs sync karein
                        $('#real_booking_id').val(d.booking_id || '');
                        $('#real_customer_id').val(d.customer_id || '');
                        window.bookingTotalPaidAll = parseFloat(d.total_paid_all || 0);
                        window.bookingTotalPaidPrincipal = parseFloat(d.total_paid_principal || 0);
                        window.bookingNetPayable = parseFloat(d.net_payable || 0);
                        window.bookingPendingPenalty = parseFloat(d.pending_penalty || 0);
                        window.bookingHasAdmission = d.has_admission;
                        window.bookingCurrentPassbook = d.current_passbook_no;
                        
                        // 🔥 NAYA: First Payment Flags 🔥
                        window.bookingIsFirstPayment = d.is_first_payment || false;
                        window.bookingDownpaymentAmount = parseFloat(d.downpayment_amount || 0);

                        $('#summary_phase').text(d.phase_name);
                        $('#summary_plots').text(d.plot_details);
                        $('#summary_net').text('₹' + window.bookingNetPayable.toFixed(2));
                        $('#summary_paid').text('₹' + window.bookingTotalPaidPrincipal.toFixed(2));
                        $('#summary_balance').text('₹' + parseFloat(d.balance || 0).toFixed(2));
                        $('#display_pending_penalty').val(window.bookingPendingPenalty.toFixed(2));
                        $('#passbook_container').hide();
                        $('#passbook_no').val('').prop('required', false);
                       window.bookingHasBooking = d.has_booking || false;
                            if (d.has_booking) {
                                $('#bookingSummaryBox').slideDown();
                                $('#directProjectPhaseContainer').hide();
                                $('#direct_project_id, #direct_phase_id').prop('required', false).val('');
                            } else {
                                $('#bookingSummaryBox').hide();
                                $('#directProjectPhaseContainer').slideDown();
                                $('#direct_project_id, #direct_phase_id').prop('required', true);
                                loadDirectProjects(companyId, branchId);
                            }

                        // 🔥 NAYA: Populate Manual Numbers
                        $('#manual_receipt_no').val(d.suggested_receipt_no);
                        if (!d.has_admission) {
                            $('#admission_no_container').show();
                            $('#manual_admission_no').val(d.suggested_admission_no);
                        } else {
                            $('#admission_no_container').hide();
                            $('#manual_admission_no').val('');
                        }

                        // 🔥 NAYA: EMI TABLE POPULATE ENGINE 🔥
                        if (d.emis && d.emis.length > 0) {
                            $('#btnViewEmi').show();
                            let emiHtml = '';
                            d.emis.forEach(emi => {
                                let badge = emi.status === 'paid' ? 'success' : (emi.status === 'pending' ? 'warning' : 'danger');
                                let emiDate = new Date(emi.emi_date).toLocaleDateString('en-IN');
                                emiHtml += `
                                <tr>
                                    <td class="fw-bold">${emi.installment_no}</td>
                                    <td>${emiDate}</td>
                                    <td class="fw-bold">₹${parseFloat(emi.emi_amount).toFixed(2)}</td>
                                    <td class="text-success fw-bold">₹${parseFloat(emi.amount_paid).toFixed(2)}</td>
                                    <td class="text-danger fw-bold">₹${parseFloat(emi.amount_left).toFixed(2)}</td>
                                    <td><span class="badge bg-${badge} text-uppercase">${emi.status}</span></td>
                                </tr>`;
                            });
                            $('#emiTableBody').html(emiHtml);
                        } else {
                            $('#btnViewEmi').hide();
                            $('#emiTableBody').html('<tr><td colspan="6" class="text-muted fw-bold py-3">No EMI Schedule Found</td></tr>');
                        }
                        
                        // Amount reset
                        $('#amount_received').val('').trigger('input');
                        $('#apply_offer').prop('checked', false);

                        resetAddMultiPassbookUI();
                        if (d.customer_id) {
                            $('#multiPassbookToggleWrap').show();
                        }

                        // Trigger Payment Mode
                        $('#payment_mode').val('Cash').trigger('change');
                    }
                });

                // 🔥 NAYA: EMI Button Click Event (Isse block se bahar, document ready me kahin bhi daal do) 🔥
                $('#btnViewEmi').off('click').on('click', function() {
                    let emiModal = new bootstrap.Modal(document.getElementById('emiScheduleModal'));
                    emiModal.show();
                });
            });

            $('#amount_received, #display_pending_penalty').on('input', function() {
                let amount = parseFloat($('#amount_received').val()) || 0;
                $('#effective_amount').val(amount.toFixed(2));

                if (amount > 0) {
                    $('#amount_words_text').text(numberToIndianWords(amount));
                    $('#amount_words_display').removeClass('d-none');
                } else {
                    $('#amount_words_display').addClass('d-none');
                    $('#amount_words_text').text('');
                }

                // 🔥 1. Downpayment UI Validation (Only on First Payment) 🔥
                if (window.bookingIsFirstPayment && window.bookingDownpaymentAmount > 0) {
                    if (amount > 0 && amount < window.bookingDownpaymentAmount) {
                        $('#dp_min_val').text('₹' + window.bookingDownpaymentAmount);
                        $('#dp_warning').slideDown(200);
                    } else {
                        $('#dp_warning').slideUp(200);
                    }
                } else {
                    $('#dp_warning').hide();
                }

                // 2. 1100 Passbook Threshold Check (Always show on >= 1100, autofill if exists)
                if (amount > 0) {
                    let predictedTotal = window.bookingTotalPaidAll + amount;
                    if (predictedTotal >= 1100) {
                        $('#passbook_container').slideDown();
                        if (window.bookingCurrentPassbook && !$('#passbook_no').val()) {
                            $('#passbook_no').val(window.bookingCurrentPassbook);
                        }
                    } else {
                        $('#passbook_container').slideUp();
                        $('#passbook_no').val('');
                    }
                } else {
                    $('#passbook_container').slideUp();
                }
                let currentPaid = window.bookingTotalPaidPrincipal;
                let netPayable = window.bookingNetPayable;
                let pendingPenalty = parseFloat($('#display_pending_penalty').val()) || 0;
                let displayHtml = '';
                let rem = amount;

                if (pendingPenalty > 0 && rem > 0) {
                    let pDeduct = Math.min(rem, pendingPenalty);
                    displayHtml += `<span class="badge bg-danger me-1 mb-1">Penalty: ₹${pDeduct.toFixed(2)}</span>`;
                    rem -= pDeduct;
                }

                let allotmentCap = Math.max(0, (netPayable * 0.25) - 16100);
                let buckets = [];
                if (!window.bookingHasAdmission) buckets.push({ name: 'Admission', cap: 1100, color: 'primary' });
                buckets.push({ name: 'Enrollment', cap: 15000, color: 'info text-dark' });
                buckets.push({ name: 'Allotment', cap: allotmentCap, color: 'warning text-dark' });

                buckets.forEach(b => {
                    if (rem <= 0) return;
                    let alreadyFilled = Math.min(currentPaid, b.cap);
                    let spaceLeft = b.cap - alreadyFilled;
                    currentPaid -= alreadyFilled;
                    if (spaceLeft > 0) {
                        let fill = Math.min(rem, spaceLeft);
                        displayHtml += `<span class="badge bg-${b.color} me-1 mb-1">${b.name}: ₹${fill.toFixed(2)}</span>`;
                        rem -= fill;
                    }
                });

                if (rem > 0) displayHtml += `<span class="badge bg-success mb-1">Premium: ₹${rem.toFixed(2)}</span>`;
                if (amount > 0) { $('#split_details_html').html(displayHtml); $('#split_display').removeClass('d-none'); } else { $('#split_display').addClass('d-none'); }
            });

            // 1. Payment Mode Dropdown Logic
            $(document).off('change', '#payment_mode').on('change', '#payment_mode', function() {
                let mode = $(this).val();
                if (mode === 'Cash') {
                    $('.bank-details, .sender-bank-details').addClass('d-none').hide(); 
                    $('.bank-details input, .sender-bank-details input').val('');
                    
                    $('#cashOtpSection').removeClass('d-none').show(); 
                    $('#is_cash_verified').val('0'); 
                    $('#btnProcessMain').prop('disabled', true);
                } else {
                    $('.bank-details, .sender-bank-details').removeClass('d-none').show(); 
                    $('input[name="chq_no"], input[name="chq_date"], input[name="bank_name"], input[name="sender_bank"]');
                    
                    $('#cashOtpSection').addClass('d-none').hide(); 
                    $('#is_cash_verified').val('1'); 
                    $('#btnProcessMain').prop('disabled', false);
                    
                    if (mode === 'Cheque') {
                        $('#lbl_sender_bank').text("Cheque's Bank");
                        $('#lbl_chq_no').text("Cheque No.");
                    } else {
                        $('#lbl_sender_bank').text("Sender's Bank");
                        $('#lbl_chq_no').text("Trxn No.");
                    }
                }
            });

            $('#btnSendOtp').click(function() {
                let btn = $(this);
                let authId = $('#auth_signatory_id').val();
                let companyId = $('#company_id').val();
                let customerId = $('#real_customer_id').val(); // 🔥 FIX
                if (!authId || !customerId) return Swal.fire('Error', 'Please select customer and creator first.', 'error');

                btn.prop('disabled', true).text('Sending...');
                $.post('/api/v1/payments/send-cash-otp', {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    amount: $('#effective_amount').val(),
                    auth_signatory_id: authId,
                    company_id: companyId,
                    customer_id: customerId // 🔥 FIX
                }, function(res) {
                    if (res.status === 'success') {
                        Swal.fire({
                            title: 'OTP Sent!',
                            html: `OTP sent to Authorised Signatory.<br><br><span class="fs-4 fw-bold text-primary">OTP: ${res.otp}</span>`,
                            icon: 'success'
                        });
                        $('#btnVerifyOtp, #cash_otp').prop('disabled', false);
                        btn.text('Resend OTP').prop('disabled', false);
                    }
                    else { Swal.fire('Error', res.message, 'error'); btn.text('Send OTP').prop('disabled', false); }
                }).fail(function() { Swal.fire('Error', 'Failed to send OTP.', 'error'); btn.prop('disabled', false).text('Send OTP'); });
            });

            $('#btnVerifyOtp').click(function() {
                let otp = $('#cash_otp').val();
                let customerId = $('#real_customer_id').val(); // 🔥 FIX
                if (!otp) return Swal.fire('Error', 'Please enter 6-digit OTP', 'error');
                let btn = $(this); btn.prop('disabled', true).text('Verifying...');
                $.post('/api/v1/payments/verify-cash-otp', {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    otp: otp,
                    customer_id: customerId // 🔥 FIX
                }, function(res) {
                    if (res.status === 'success') {
                        $('#is_cash_verified').val('1'); $('#btnProcessMain').prop('disabled', false);
                        $('.cash-box').removeClass('border-danger').addClass('border-success bg-success bg-opacity-10');
                        btn.text('Verified!').removeClass('btn-danger').addClass('btn-success');
                        $('#cash_otp, #btnSendOtp').prop('disabled', true);
                    } else { Swal.fire('Error', 'Invalid OTP', 'error'); btn.prop('disabled', false).text('Verify'); $('#cash_otp').val(''); }
                }).fail(function() { Swal.fire('Error', 'Verification Failed.', 'error'); btn.prop('disabled', false).text('Verify'); });
            });

            $('#paymentForm').on('submit', function(e) {
                e.preventDefault();
               let paymentMode = $('#payment_mode').val();
                let isVerified = $('#is_cash_verified').val();
                let isMulti = $('#is_multi_passbook').val() === '1';
                let amount = isMulti
                    ? (parseFloat($('#effective_amount').val()) || 0)
                    : (parseFloat($('#amount_received').val()) || 0);

                if (isMulti) {
                    let rowCount = $('#multiPassbookRows .multi-pb-amount').length;
                    if (rowCount === 0) {
                        Swal.fire('Select Passbooks', 'Please select at least one passbook.', 'warning');
                        return false;
                    }
                    let hasInvalidAmt = false;
                    $('#multiPassbookRows .multi-pb-amount').each(function() {
                        if ((parseFloat($(this).val()) || 0) <= 0) hasInvalidAmt = true;
                    });
                    if (hasInvalidAmt || amount <= 0) {
                        Swal.fire('Invalid Amount', 'Please enter a valid amount (> 0) for every selected passbook.', 'warning');
                        return false;
                    }
                    if (window.duplicateFlags.receipt_no) {
                        Swal.fire('Duplicate Entry!', 'This Receipt No. already exists for this company.', 'error');
                        return false;
                    }
                } else {
                    if (window.duplicateFlags.admission_no || window.duplicateFlags.receipt_no || window.duplicateFlags.passbook_no) {
                        Swal.fire('Duplicate Entry!', 'Please fix duplicate Admission No., Receipt No., or Passbook No. before submitting.', 'error');
                        return false;
                    }
                    // 🔥 Downpayment Backend Block (Strict Check) 🔥
                    if (window.bookingIsFirstPayment && window.bookingDownpaymentAmount > 0 && amount < window.bookingDownpaymentAmount) {
                        Swal.fire('Wait!', `First payment amount must be at least ₹${window.bookingDownpaymentAmount} (Downpayment Amount).`, 'warning');
                        return false;
                    }
                }

                // 🔥 Downpayment Backend Block (Strict Check) 🔥
                if (window.bookingIsFirstPayment && window.bookingDownpaymentAmount > 0 && amount < window.bookingDownpaymentAmount) {
                    Swal.fire('Wait!', `First payment amount must be at least ₹${window.bookingDownpaymentAmount} (Downpayment Amount).`, 'warning');
                    return false;
                }

                if (paymentMode === 'Cash' && isVerified !== '1') {
                    Swal.fire('Wait!', 'Please verify Cash Payment via OTP first.', 'warning');
                    return false;
                }

                let submitBtn = $('#btnProcessMain');
                submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');

                $.ajax({
                    url: '/api/v1/payments/store', type: 'POST', data: $(this).serialize(),
                    success: function(res) {
                        if (res.status === 'success') {
                            Swal.fire('Success', res.message, 'success');
                            $('#paymentForm')[0].reset(); resetCashOtpUI();  $('#bookingSummaryBox, #split_display, #cashOtpSection').hide(); $('#booking_id').val(null).trigger('change'); table.ajax.reload(null, false); toggleForm();
                            $('#directProjectPhaseContainer').hide();
                            resetAddMultiPassbookUI();
                            $('#multiPassbookToggleWrap').hide();
                        } else { Swal.fire('Error', res.message, 'error'); }
                    },
                    error: function(err) { Swal.fire('Error', err.responseJSON?.message || 'Something went wrong', 'error'); },
                    complete: function() { submitBtn.prop('disabled', false).html('<i class="fas fa-save me-2"></i> Process Payment'); }
                });
            });

            // ==========================================
            // ✏️ EDIT RECEIPT LOGIC
            // ==========================================
            window.editReceipt = function(id) {
                $.get(`/api/v1/payments/${id}`, function(res) {
                    if (res.status === 'success' && res.data) {
                        let d = res.data;
                        
                        // Populate Hidden ID & Read-Only
                        $('#edit_receipt_id').val(d.id);
                        $('#edit_company_name').val(d.company ? d.company.company_name : 'N/A');
                        loadCompanyBanks(d.company_id);
                        $('#edit_customer_name').val(d.booking?.customer?.customer_name || d.customer?.customer_name || 'N/A');
                        $('#edit_receipt_type').val(d.receipt_type || 'N/A');
                        $('#edit_booking_no').val(d.booking ? d.booking.booking_number : 'N/A');
                        
                        // Fields Population
                        $('#edit_amount').val(d.amount);
                        $('#edit_receipt_no').val(d.receipt_no);
                        $('#edit_admission_no').val(d.admission_no);
                        $('#edit_receipt_date').val(d.receipt_date);
                        
                        // 🔥 Passbook Field hamesha show karega (Edit ya naya allot karne ke liye) 🔥
                        $('#edit_passbook_container').show();
                        $('#edit_passbook_no').val(d.passbook_no || d.booking?.passbook_no || '');

                        // Fields fill karne ke baad dropdown change trigger karo taaki labels set ho jayein
                        $('#edit_payment_mode').val(d.payment_mode).trigger('change');
                        
                        // Trigger ke baad data set karna zaroori hai, taaki blank na ho jaye
                        setTimeout(() => {
                            $('#edit_sender_bank').val(d.sender_bank || '');
                            $('#edit_bank_name').val(d.bank_name || '');
                            $('#edit_chq_no').val(d.chq_no || '');
                            $('#edit_chq_date').val(d.chq_date || '');
                        }, 50);

                        let custId = d.customer_id || d.booking?.customer_id || '';
                        $('#edit_customer_id_hidden').val(custId);
                        $('#edit_company_id_hidden').val(d.company_id || '');
                        resetEditMultiPassbookUI();

                        // Admission receipt me multi-passbook toggle hide rakhein
                        let isAdmOnly = ((d.receipt_type || '').toUpperCase() === 'ADMISSION' || !d.receipt_no || d.receipt_no == 0);
                        if (isAdmOnly || !custId) {
                            $('#editMultiPassbookToggleWrap').hide();
                        } else {
                            $('#editMultiPassbookToggleWrap').show();
                            if (d.is_multi_passbook && Array.isArray(d.sibling_passbooks) && d.sibling_passbooks.length > 1) {
                                $('#editMultiPassbookToggle').prop('checked', true);
                                enableEditMultiPassbook(custId, d.company_id, d.sibling_passbooks);
                            }
                        }

                        let editModal = new bootstrap.Modal(document.getElementById('editReceiptModal'));
                        editModal.show();
                    } else {
                        Swal.fire('Error', 'Unable to fetch data.', 'error');
                    }
                });
            }

            // Edit form me payment mode change hone par bank field hide/show aur labels update
            $(document).off('change', '#edit_payment_mode').on('change', '#edit_payment_mode', function() {
                let mode = $(this).val();
                if (mode === 'Cash') {
                    $('.bank-details-edit, .sender-bank-details-edit').addClass('d-none').hide(); 
                    $('.bank-details-edit input, .sender-bank-details-edit input').prop('required', false).val('');
                } else {
                    $('.bank-details-edit, .sender-bank-details-edit').removeClass('d-none').show(); 
                    $('#edit_sender_bank, #edit_bank_name, #edit_chq_no, #edit_chq_date');
                    
                    // Labels Update
                    if (mode === 'Cheque') {
                        $('#lbl_edit_sender_bank').text("Cheque's Bank");
                        $('#lbl_edit_chq_no').text("Cheque No.");
                    } else {
                        $('#lbl_edit_sender_bank').text("Sender's Bank");
                        $('#lbl_edit_chq_no').text("Trxn No.");
                    }
                }
            });

            // Edit Form Submit Logic (Includes passbook update)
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
                            Swal.fire('Updated!', res.message, 'success');
                            bootstrap.Modal.getInstance(document.getElementById('editReceiptModal')).hide();
                            table.ajax.reload(null, false);
                        } else { Swal.fire('Error', res.message, 'error'); }
                    },
                    error: function(err) { Swal.fire('Error', err.responseJSON?.message || 'Update failed', 'error'); },
                    complete: function() { btn.prop('disabled', false).html('<i class="fas fa-save me-2"></i> Update Receipt Details'); }
                });
            });

            // ==========================================
            // 🗑️ FLOATING BULK DELETE & PERMANENT DELETE LOGIC
            // ==========================================
            $(document).on('change', '.row-checkbox', function() { toggleBulkDeleteBtn(); });

            $('#selectAll').on('change', function() {
                $('.row-checkbox').prop('checked', $(this).prop('checked'));
                toggleBulkDeleteBtn();
            });

            // Floating bar ka Select All / Deselect All toggle
            $('#btnFloatingSelectAll').on('click', function() {
                let allBoxes = $('.row-checkbox');
                let allChecked = allBoxes.length > 0 && allBoxes.length === $('.row-checkbox:checked').length;
                allBoxes.prop('checked', !allChecked);
                $('#selectAll').prop('checked', !allChecked);
                toggleBulkDeleteBtn();
            });

            function reloadAfterBulkAction() {
                if (table) table.ajax.reload(null, false);
                if (window.innerWidth < 768) {
                    mobilePage = 1;
                    $('#mobileCardsContainer').empty();
                    loadMobileData();
                }
                $('#selectAll').prop('checked', false);
                toggleBulkDeleteBtn();
            }

            // 1. Soft Delete Selected
            $('#bulkDeleteBtn').on('click', function() {
                let ids = $('.row-checkbox:checked').map(function() { return $(this).val(); }).get();
                if (ids.length === 0) return;

                Swal.fire({
                    title: 'Delete Selected?',
                    text: `${ids.length} receipt(s) will be soft-deleted (can be restored later).`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Delete'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('/api/v1/payments/bulk-delete', {
                            _token: $('meta[name="csrf-token"]').attr('content'),
                            ids: ids
                        }, function(res) {
                            if (res.status === 'success' || res.success) {
                                Swal.fire('Deleted!', res.message || 'Receipts deleted.', 'success');
                                reloadAfterBulkAction();
                            }
                        });
                    }
                });
            });

            // 2. Permanent Delete Selected (Admin / Privileged Only)
            $('#bulkForceDeleteBtn').on('click', function() {
                let ids = $('.row-checkbox:checked').map(function() { return $(this).val(); }).get();
                if (ids.length === 0) return;

                Swal.fire({
                    title: 'Permanently Delete?',
                    text: `${ids.length} receipt(s) will be PERMANENTLY removed from the database. This cannot be undone!`,
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, Delete Permanently'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('/api/v1/payments/bulk-force-delete', {
                            _token: $('meta[name="csrf-token"]').attr('content'),
                            ids: ids
                        }, function(res) {
                            if (res.status === 'success') {
                                Swal.fire('Permanently Deleted!', res.message, 'success');
                                reloadAfterBulkAction();
                            } else {
                                Swal.fire('Error', res.message || 'Permanent delete failed.', 'error');
                            }
                        }).fail(function(err) {
                            Swal.fire('Error', err.responseJSON?.message || 'Unauthorized or failed.', 'error');
                        });
                    }
                });
            });

            window.duplicateFlags = { admission_no: false, receipt_no: false, passbook_no: false };
            let uniqueCheckTimers = {};

            function checkFieldUnique(inputSelector, fieldName, errorSelector) {
                $(document).on('input blur', inputSelector, function() {
                    let val = $(this).val().trim();
                    let companyId = $('#company_id').val();
                    let $err = $(errorSelector);
                    let $input = $(this);

                    clearTimeout(uniqueCheckTimers[fieldName]);

                    if (!val || !companyId) {
                        window.duplicateFlags[fieldName] = false;
                        $err.text('').attr('style', 'display: none !important;');
                        $input.removeClass('is-invalid');
                        return;
                    }

                    uniqueCheckTimers[fieldName] = setTimeout(() => {
                       $.get('/api/v1/payments/check-unique', {
                            company_id: companyId,
                            field: fieldName,
                            value: val,
                            booking_id: $('#real_booking_id').val() || '',
                            customer_id: $('#real_customer_id').val() || ''
                        }, function(res) {
                            if (res.exists) {
                                window.duplicateFlags[fieldName] = true;
                                $err.text('Already exists for this company!').attr('style', 'display: block !important;');
                                $input.addClass('is-invalid');
                            } else {
                                window.duplicateFlags[fieldName] = false;
                                $err.text('').attr('style', 'display: none !important;');
                                $input.removeClass('is-invalid');
                            }
                        });
                    }, 350);
                });
            }

            checkFieldUnique('#manual_admission_no', 'admission_no', '#err_admission_no');
            checkFieldUnique('#manual_receipt_no', 'receipt_no', '#err_receipt_no');
            checkFieldUnique('#passbook_no', 'passbook_no', '#err_passbook_no');


           // 🔥 Filter Companies Load 🔥
            $.get('/api/v1/get-active-companies', function(res) {
                let opts = '<option value="">All Companies</option>';
                if (res.data) res.data.forEach(c => opts += `<option value="${c.id}">${c.company_name}</option>`);
                $('#filter_company_id').html(opts);
            });

            function reloadFilteredList() {
                if (table) table.ajax.reload();
                if (window.innerWidth < 768) {
                    mobilePage = 1;
                    $('#mobileCardsContainer').empty();
                    loadMobileData();
                }
            }

            $('#filter_company_id').on('change', function() {
                let cid = $(this).val();
                if (!cid) {
                    $('#filter_branch_id').html('<option value="">All Branches</option>').prop('disabled', true);
                    reloadFilteredList();
                    return;
                }
                $('#filter_branch_id').html('<option value="">Loading...</option>').prop('disabled', true);
                $.post('/api/v1/get-branches-by-companies', { company_ids: [cid] }, function(res) {
                    let opts = '<option value="">All Branches</option><option value="HO">Head Office</option>';
                    if (res.data) res.data.forEach(b => opts += `<option value="${b.id}">${b.branch_name}</option>`);
                    $('#filter_branch_id').html(opts).prop('disabled', false);
                    reloadFilteredList();
                });
            });

            $('#filter_branch_id').on('change', function() {
                reloadFilteredList();
            });

            window.resetListFilters = function() {
                $('#filter_company_id').val('');
                $('#filter_branch_id').html('<option value="">All Branches</option>').prop('disabled', true);
                reloadFilteredList();
            }; 




        });

        // 🔥 Selected Company ke Banks Fetch Karke Auto-Suggest (Datalist) Me Daalna 🔥
        function loadCompanyBanks(companyId) {
            $('#ceo_banks_list').empty();
            if (!companyId) return;

            $.get(`/api/v1/bank-details/ceo-banks?company_id=${companyId}`, function(res) {
                if (res.status === 'success' && res.data) {
                    let options = '';
                    res.data.forEach(b => {
                        let acc = (b.account_no || '').trim();
                        let bName = (b.bank_name || '').trim();
                        let label = acc && bName ? `${acc} (${bName})` : (bName || acc);
                        if (label) {
                            options += `<option value="${label}">`;
                        }
                    });
                    $('#ceo_banks_list').html(options);
                }
            }).fail(function() {
                console.log("Failed to load company bank suggestions.");
            });
        }

        function loadPendingCustomers() {
            let cid = $('#company_id').val();
            let bid = $('#branch_id').val() || '';
            if (!cid) return;

            if ($('#booking_id').hasClass('select2-hidden-accessible')) {
                $('#booking_id').select2('destroy');
            }

            $('#booking_id').html('<option value="">Search by Name, ID or Passbook No...</option>').prop('disabled', false);

            $('#booking_id').select2({
               
                width: '100%',
                dropdownParent: $('#paymentFormContainer'),
                placeholder: 'Search by Name, Customer ID or Passbook No...',
                allowClear: true,
                ajax: {
                    url: '/api/v1/payments/pending-customers',
                    dataType: 'json',
                    delay: 300,
                    headers: { 'Authorization': `Bearer ${apiToken}` },
                    data: function (params) {
                        return {
                            company_id: cid,
                            branch_id: bid,
                            q: params.term || '' // Khali hone par latest 20, type karne par live search
                        };
                    },
                    processResults: function (res) {
                        return {
                            results: res.data || []
                        };
                    },
                    cache: true
                }
            });
        }

        window.formMastersLoaded = false;

        function toggleForm() {
            $('#paymentFormContainer').slideToggle(function() {
                if ($('#paymentFormContainer').is(':visible')) {
                    resetCashOtpUI();
                    $('#payment_mode').val('Cash').trigger('change');

                    // 🔥 Sirf pehli baar form kholne par Companies & Banks load honge
                    if (!window.formMastersLoaded) {
                        window.formMastersLoaded = true;
                        
                        $.get('/api/v1/get-active-companies', function(res) {
                            let opts = '<option value="">Select Company</option>';
                            if (res.data) res.data.forEach(c => opts += `<option value="${c.id}">${c.company_name}</option>`);
                            $('#company_id').html(opts);
                        });
                    }
                }
            });
        }

        function toggleBulkDeleteBtn() {
            let count = $('.row-checkbox:checked').length;
            let total = $('.row-checkbox').length;
            let canDelete = hasPerm('delete');
            let isAdminOrPriv = !!(window.userGodMode || window.isReceiptPrivileged);

            if (canDelete && count > 0) {
                $('#floatingSelectedCount').text(`${count} Selected`);
                $('#btnFloatingSelectAll').html(
                    (count === total && total > 0)
                        ? '<i class="fas fa-times me-1"></i> Deselect All'
                        : '<i class="fas fa-check-double me-1"></i> Select All'
                );
                $('#bulkForceDeleteBtn').toggle(isAdminOrPriv);
                $('#floatingBulkBar').css('display', 'flex');
            } else {
                $('#floatingBulkBar').hide();
            }
        }

        function loadDirectProjects(companyId, branchId) {
    let bParam = branchId ? branchId : 'null';
    $('#direct_project_id').html('<option value="">Loading Projects...</option>');
    $('#direct_phase_id').html('<option value="">Select Project First</option>');

    $.get(`/api/v1/projects/get-by-branch/${bParam}?company_id=${companyId}`, function(res) {
        let opts = '<option value="">Select Project</option>';
        if (res.data) {
            res.data.forEach(p => opts += `<option value="${p.id}">${p.project_name}</option>`);
        }
        $('#direct_project_id').html(opts);
    });
}

        window.cancelReceipt = function(id) {
            Swal.fire({ title: 'Cancel Receipt?', text: "Permanent Cancellation", icon: 'warning', showCancelButton: true }).then((result) => {
                if (result.isConfirmed) {
                    $.post(`/api/v1/payments/cancel/${id}`, function(res) { Swal.fire('Cancelled!', res.message, 'success'); table.ajax.reload(null, false); });
                }
            });
        }

        window.printReceipt = function(id) { window.open(`/${window.location.pathname.split('/')[1]}/payments/print/${id}?token=${apiToken}`, '_blank'); }

        window.restoreReceipt = function(id) {
            Swal.fire({
                title: 'Restore Receipt?',
                text: 'This will restore the receipt and re-sync EMIs, Passbook & Booking status.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, Restore'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post(`/api/v1/payments/restore/${id}`, function(res) {
                        if (res.status === 'success') {
                            Swal.fire('Restored!', res.message, 'success');
                            if (table) table.ajax.reload(null, false);
                            if (window.innerWidth < 768) {
                                mobilePage = 1;
                                $('#mobileCardsContainer').empty();
                                loadMobileData();
                            }
                        } else {
                            Swal.fire('Error', res.message || 'Restore failed', 'error');
                        }
                    }).fail(function(err) {
                        Swal.fire('Error', err.responseJSON?.message || 'Restore failed', 'error');
                    });
                }
            });
        };

        window.exportReceiptsExcel = function() {
            let cid = $('#filter_company_id').val() || '';
            let bid = $('#filter_branch_id').val() || '';
            window.location.href = `/${currentPortal}/payments/export-excel?view_type=${viewType}&company_id=${cid}&branch_id=${bid}&token=${apiToken}`;
        };

        window.printReceiptsList = function() {
            let cid = $('#filter_company_id').val() || '';
            let bid = $('#filter_branch_id').val() || '';
            window.open(`/${currentPortal}/payments/print-list?view_type=${viewType}&company_id=${cid}&branch_id=${bid}&token=${apiToken}`, '_blank');
        };

        let mobileSearchTimer;
        $(document).on('input', '#mobileSearchInput', function() {
            clearTimeout(mobileSearchTimer);
            mobileSearchTimer = setTimeout(function() {
                mobilePage = 1;
                $('#mobileCardsContainer').empty();
                loadMobileData();
            }, 350);
        });

        function loadMobileData() {
            let searchVal = $('#mobileSearchInput').val() ? $('#mobileSearchInput').val().trim() : '';
            $.ajax({
                url: `/api/v1/payments`,
                data: {
                    view_type: viewType,
                    is_mobile: 'true',
                    page: mobilePage,
                    mobile_search: searchVal,
                    company_id: $('#filter_company_id').val() || '',
                    branch_id: $('#filter_branch_id').val() || ''
                },
                success: function(res) {
                    let html = '';

                    if (mobilePage === 1 && (!res.data || res.data.length === 0)) {
                        $('#mobileCardsContainer').html('<div class="text-center text-muted py-4">No receipts found.</div>');
                        $('#loadMoreBtn').hide();
                        return;
                    }

                    res.data.forEach(row => {
                        let isDeleted = !!row.deleted_at;
                        let sc = isDeleted ? 'dark' : (row.status === 'active' ? 'success' : (row.status === 'cancelled' ? 'danger' : 'warning'));
                        let statusText = isDeleted ? 'DELETED' : row.status.toUpperCase();
                        let recNo = (row.receipt_no && row.receipt_no != 0) ? row.receipt_no : '-';
                        let admNo = (row.admission_no) ? ` | Adm: ${row.admission_no}` : '';
                        let displayNo = `${recNo}${admNo}`;
                       let pbVal = row.passbook_no || row.booking?.passbook_no || '-';
                        let cName = row.customer?.customer_name || row.booking?.customer?.customer_name || '-';
                        let uCode = row.customer?.customer_code || row.booking?.customer?.customer_code || '-';
                        let bkgStatusHtml = (!row.booking_id || !row.booking)
                            ? '<span class="badge bg-secondary">DIRECT</span>'
                            : `<span class="badge bg-${row.booking.status === 'cancelled' ? 'danger' : (row.booking.status === 'confirmed' ? 'success' : 'warning text-dark')} text-uppercase">${row.booking.status}</span>`;
                        let createdBy = row.created_by_display || '-';
                        let actType = row.latest_activity_type || 'Created';
                        let actDisp = row.latest_activity_display || createdBy;
                        let actBadgeCls = actType === 'Updated' ? 'bg-warning text-dark' : (actType === 'Printed' ? 'bg-info text-dark' : 'bg-secondary');

                       let pbList = (Array.isArray(row.passbook_list) && row.passbook_list.length > 0)
                            ? row.passbook_list
                            : (pbVal !== '-' ? String(pbVal).split('&').map(s => s.trim()).filter(Boolean) : []);
                        let canOpenPb = (window.userGodMode || window.isReceiptPrivileged || hasPerm('appr'));
                        let pbHtml = pbList.length > 0
                            ? pbList.map(pb => canOpenPb
                                ? `<a href="javascript:void(0)" class="fw-bold text-primary text-decoration-underline" onclick="openPassbookModal('${pb}')">${pb}</a>`
                                : `<b>${pb}</b>`
                            ).join(' &amp; ')
                            : '<b>-</b>';

                        let actionBtns = '';
                        if (row.status === 'pending' && hasPerm('appr'))
                            actionBtns += `<button type="button" class="btn btn-sm btn-outline-success me-1" onclick="approveReceipt(${row.id})"><i class="fas fa-check"></i></button>`;
                        if (row.status === 'pending' && hasPerm('rej'))
                            actionBtns += `<button type="button" class="btn btn-sm btn-outline-warning me-1" onclick="rejectReceipt(${row.id})"><i class="fas fa-times"></i></button>`;
                        if (hasPerm('edit'))
                            actionBtns += `<button type="button" class="btn btn-sm btn-outline-primary me-1" onclick="editReceipt(${row.id})"><i class="fas fa-edit"></i> Edit</button>`;
                        if (hasPerm('print'))
                            actionBtns += `<button type="button" class="btn btn-sm btn-outline-secondary me-1" onclick="printReceipt(${row.id})"><i class="fas fa-print"></i> Print</button>`;
                        if (!isDeleted && row.status !== 'cancelled' && hasPerm('cancel'))
                            actionBtns += `<button type="button" class="btn btn-sm btn-outline-danger me-1" onclick="cancelReceipt(${row.id})"><i class="fas fa-ban"></i> Cancel</button>`;
                        if ((row.status === 'cancelled' || isDeleted) && hasPerm('restore'))
                            actionBtns += `<button type="button" class="btn btn-sm btn-outline-info" onclick="restoreReceipt(${row.id})"><i class="fas fa-undo"></i> Restore</button>`;

                        html += `
                        <div class="card shadow-sm border-0 mb-3 border-start border-${sc} border-4">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="fw-bold mb-1 text-primary">${displayNo}</h6>
                                        <small class="text-muted">${(row.receipt_date || row.created_at) ? new Date(row.receipt_date || row.created_at).toLocaleDateString('en-IN') : '-'}</small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-${sc}">${statusText}</span><br>
                                        <strong class="text-success">₹${row.amount}</strong>
                                    </div>
                                </div>
                                <div class="bg-light p-2 mt-2 rounded small">
                                    <div class="d-flex justify-content-between">
                                        <span><b>Customer:</b> ${cName}</span>
                                        <span class="badge bg-white text-dark border">${uCode}</span>
                                    </div>
                                    <div class="d-flex justify-content-between mt-1">
                                        <span><b>Passbook:</b> ${pbHtml}</span>
                                        <span>
                                            <a href="javascript:void(0)" class="text-decoration-none" onclick="openActivityModal(${row.id})">
                                                <span class="badge ${actBadgeCls}" style="font-size:9px;">${actType}</span>
                                                <span class="text-primary fw-semibold">${actDisp}</span>
                                            </a>
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between mt-1">
                                        <span><b>Booking:</b> ${bkgStatusHtml}</span>
                                    </div>
                                </div>
                                <div class="mt-2 text-end">${actionBtns}</div>
                            </div>
                        </div>`;
                    });
                    $('#mobileCardsContainer').append(html);
                    if (res.has_more) { $('#loadMoreBtn').show(); mobilePage++; } else { $('#loadMoreBtn').hide(); }
                }
            });
        }

        // 🔥 NAYA: Cash OTP UI ko bilkul fresh reset karne ka function 🔥
        function resetCashOtpUI() {
            $('#is_cash_verified').val('0');
            $('#cash_otp').val('').prop('disabled', false);
            $('#btnSendOtp').text('Send OTP').prop('disabled', false);
            $('#btnVerifyOtp').text('Verify').removeClass('btn-success').addClass('btn-danger').prop('disabled', true);
            $('.cash-box').removeClass('border-success bg-success bg-opacity-10').addClass('border-danger');
        }

        // 🔥 Indian Amount in Words Converter 🔥
        function numberToIndianWords(num) {
            num = parseFloat(num);
            if (isNaN(num) || num <= 0) return '';

            const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
                'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
            const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

            function convertBelowThousand(n) {
                let str = '';
                if (n >= 100) {
                    str += ones[Math.floor(n / 100)] + ' Hundred ';
                    n %= 100;
                }
                if (n >= 20) {
                    str += tens[Math.floor(n / 10)] + ' ';
                    n %= 10;
                }
                if (n > 0) {
                    str += ones[n] + ' ';
                }
                return str.trim();
            }

            let whole = Math.floor(num);
            let paise = Math.round((num - whole) * 100);
            let words = '';

            if (whole >= 10000000) {
                words += convertBelowThousand(Math.floor(whole / 10000000)) + ' Crore ';
                whole %= 10000000;
            }
            if (whole >= 100000) {
                words += convertBelowThousand(Math.floor(whole / 100000)) + ' Lakh ';
                whole %= 100000;
            }
            if (whole >= 1000) {
                words += convertBelowThousand(Math.floor(whole / 1000)) + ' Thousand ';
                whole %= 1000;
            }
            if (whole > 0) {
                words += convertBelowThousand(whole);
            }

            words = words.trim() + ' Rupees';
            if (paise > 0) {
                words += ' and ' + convertBelowThousand(paise) + ' Paise';
            }
            return words + ' Only';
        }

       // 🔥 Passbook Ledger Popup Modal 🔥
        window.openPassbookModal = function(passbookNo) {
            $('#pb_modal_title').text(passbookNo);
            $('#pbTableBody').html('<tr><td colspan="5" class="py-3 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Loading...</td></tr>');
            $('#pbEmiSection').hide();
            $('#pbEmiTableBody').empty();
            $('#pb_grand_total, #pb_net_amount, #pb_paid_amount, #pb_left_amount').text('₹0.00');

            let modal = new bootstrap.Modal(document.getElementById('passbookSummaryModal'));
            modal.show();

            $.get(`/api/v1/payments/passbook-data/${encodeURIComponent(passbookNo)}`, function(res) {
                if (res.status === 'success' && res.data) {
                    let rows = res.data.receipts || [];
                    let fin = res.data.financials || {};
                    let emis = res.data.emis || [];
                    let html = '';
                    let grandTotal = 0;

                    if (rows.length === 0) {
                        html = '<tr><td colspan="5" class="py-3 text-muted">No active receipts found.</td></tr>';
                    } else {
                        rows.forEach((r, idx) => {
                            let amt = parseFloat(r.amount || 0);
                            let rType = (r.receipt_type || '').toUpperCase();

                            // 🔥 Admission fee ko Grand Total me add nahi karna 🔥
                            if (rType !== 'ADMISSION') {
                                grandTotal += amt;
                            }

                            let recNo = (r.receipt_no && r.receipt_no != 0) ? r.receipt_no : '-';
                            let admNo = r.admission_no ? r.admission_no : '-';
                            let rDate = r.receipt_date ? new Date(r.receipt_date).toLocaleDateString('en-IN') : '-';
                            html += `
                            <tr>
                                <td>${idx + 1}</td>
                                <td class="fw-bold text-primary">${recNo}</td>
                                <td class="fw-bold text-secondary">${admNo}</td>
                                <td>${rDate}</td>
                                <td class="fw-bold text-success">₹${amt.toFixed(2)}</td>
                            </tr>`;
                        });
                    }

                    $('#pbTableBody').html(html);
                    $('#pb_grand_total').text('₹' + grandTotal.toFixed(2));
                    $('#pb_net_amount').text('₹' + parseFloat(fin.net_payable || 0).toFixed(2));
                    $('#pb_paid_amount').text('₹' + parseFloat(fin.total_paid || 0).toFixed(2));
                    $('#pb_left_amount').text('₹' + parseFloat(fin.balance || 0).toFixed(2));

                    // 🔥 EMI Table Populate (Sirf agar EMI ho) 🔥
                    if (emis.length > 0) {
                        let emiHtml = '';
                        emis.forEach(emi => {
                            let badge = emi.status === 'paid' ? 'success' : (emi.status === 'pending' ? 'warning' : 'danger');
                            let emiDate = emi.emi_date ? new Date(emi.emi_date).toLocaleDateString('en-IN') : '-';
                            emiHtml += `
                            <tr>
                                <td class="fw-bold">${emi.installment_no}</td>
                                <td>${emiDate}</td>
                                <td class="fw-bold">₹${parseFloat(emi.emi_amount || 0).toFixed(2)}</td>
                                <td class="text-success fw-bold">₹${parseFloat(emi.amount_paid || 0).toFixed(2)}</td>
                                <td class="text-danger fw-bold">₹${parseFloat(emi.amount_left || 0).toFixed(2)}</td>
                                <td><span class="badge bg-${badge} text-uppercase">${emi.status}</span></td>
                            </tr>`;
                        });
                        $('#pbEmiTableBody').html(emiHtml);
                        $('#pbEmiSection').show();
                    } else {
                        $('#pbEmiSection').hide();
                    }
                } else {
                    $('#pbTableBody').html(`<tr><td colspan="5" class="py-3 text-danger">${res.message || 'Data not found'}</td></tr>`);
                }
            }).fail(function() {
                $('#pbTableBody').html('<tr><td colspan="5" class="py-3 text-danger">Failed to load passbook details.</td></tr>');
            });
        };

        // 🔥 ACTIVITY HISTORY MODAL ENGINE 🔥
        window.currentActivityData = { updated_by: [], printed_by: [] };

        window.openActivityModal = function(receiptId) {
            $('#act_modal_title').text('Loading...');
            $('#act_created_name').text('Loading...');
            $('#act_created_at').text('-');
            $('#act_filter_type').val('both');
            $('#act_filter_date').val('');
            $('#act_updated_tbody, #act_printed_tbody').html('<tr><td colspan="3" class="py-3 text-muted"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>');

            let modal = new bootstrap.Modal(document.getElementById('activityLogModal'));
            modal.show();

            $.get(`/api/v1/payments/activity-logs/${receiptId}`, function(res) {
                if (res.status === 'success' && res.data) {
                    let d = res.data;
                    $('#act_modal_title').text(d.receipt_label || ('#' + receiptId));
                    $('#act_created_name').text(d.created_by?.display || '-');
                    $('#act_created_at').text(d.created_by?.display_at || '-');
                    window.currentActivityData = {
                        updated_by: d.updated_by || [],
                        printed_by: d.printed_by || []
                    };
                    renderActivityLogs();
                } else {
                    $('#act_updated_tbody, #act_printed_tbody').html('<tr><td colspan="3" class="py-3 text-danger">Failed to load logs.</td></tr>');
                }
            }).fail(function() {
                $('#act_updated_tbody, #act_printed_tbody').html('<tr><td colspan="3" class="py-3 text-danger">Failed to fetch activity logs.</td></tr>');
            });
        };

        function renderActivityLogs() {
            let filterType = $('#act_filter_type').val() || 'both';
            let filterDate = $('#act_filter_date').val() || '';

            let updList = (window.currentActivityData.updated_by || []).filter(item => !filterDate || item.date === filterDate);
            let prtList = (window.currentActivityData.printed_by || []).filter(item => !filterDate || item.date === filterDate);

            // Layout adjust (Both = col-md-6 each, Single = col-md-12)
            if (filterType === 'both') {
                $('#act_updated_col').removeClass('col-md-12').addClass('col-md-6').show();
                $('#act_printed_col').removeClass('col-md-12').addClass('col-md-6').show();
            } else if (filterType === 'updated_by') {
                $('#act_updated_col').removeClass('col-md-6').addClass('col-md-12').show();
                $('#act_printed_col').hide();
            } else {
                $('#act_updated_col').hide();
                $('#act_printed_col').removeClass('col-md-6').addClass('col-md-12').show();
            }

            $('#act_updated_count').text(updList.length);
            $('#act_printed_count').text(prtList.length);

            $('#act_updated_tbody').html(
                updList.length
                    ? updList.map((r, i) => `<tr><td>${i + 1}</td><td class="fw-semibold">${r.display || r.by_id || '-'}</td><td><small>${r.display_at || r.at || '-'}</small></td></tr>`).join('')
                    : '<tr><td colspan="3" class="py-3 text-muted">No update logs found.</td></tr>'
            );

            $('#act_printed_tbody').html(
                prtList.length
                    ? prtList.map((r, i) => `<tr><td>${i + 1}</td><td class="fw-semibold">${r.display || r.by_id || '-'}</td><td><small>${r.display_at || r.at || '-'}</small></td></tr>`).join('')
                    : '<tr><td colspan="3" class="py-3 text-muted">No print logs found.</td></tr>'
            );
        }

        $(document).on('change', '#act_filter_type, #act_filter_date', function() {
            renderActivityLogs();
        });

        $(document).on('click', '#btnActClearDate', function() {
            $('#act_filter_date').val('');
            renderActivityLogs();
        });

        // ============================================================
        // 🔥 MULTIPLE PASSBOOK ENGINE (ADD FORM + EDIT MODAL) 🔥
        // ============================================================
        window.addMultiPbDataMap = {};
        window.editMultiPbDataMap = {};

        function resetAddMultiPassbookUI() {
            $('#multiPassbookToggle').prop('checked', false);
            $('#is_multi_passbook').val('0');
            $('#multiPassbookWrapper').hide();
            if ($('#multi_passbook_select').hasClass('select2-hidden-accessible')) {
                $('#multi_passbook_select').select2('destroy');
            }
            $('#multi_passbook_select').empty();
            $('#multiPassbookRows').empty();
            $('#single_amount_container').show();
            $('#amount_received').prop('required', true);
            window.addMultiPbDataMap = {};
        }

        function recalcAddMultiTotal() {
            let total = 0;
            $('#multiPassbookRows .multi-pb-amount').each(function() {
                total += parseFloat($(this).val()) || 0;
            });
            $('#effective_amount').val(total.toFixed(2));
            if (total > 0) {
                $('#amount_words_text').text(numberToIndianWords(total));
                $('#amount_words_display').removeClass('d-none');
            } else {
                $('#amount_words_display').addClass('d-none');
                $('#amount_words_text').text('');
            }
        }

        function renderAddMultiPassbookRows() {
            let selectedPbs = $('#multi_passbook_select').val() || [];
            // Pehle se bhare gaye amounts preserve karein
            let prevAmounts = {};
            $('#multiPassbookRows .multi-pb-amount').each(function() {
                prevAmounts[$(this).data('pb')] = $(this).val();
            });

            if (selectedPbs.length === 0) {
                $('#multiPassbookRows').html('<div class="text-muted small">Select passbooks above to enter individual amounts.</div>');
                recalcAddMultiTotal();
                return;
            }

            let html = '<div class="row g-2">';
            selectedPbs.forEach((pb, idx) => {
                let meta = window.addMultiPbDataMap[pb] || { booking_id: '', booking_number: 'Direct', phase_name: '' };
                let savedVal = prevAmounts[pb] !== undefined ? prevAmounts[pb] : '';
                html += `
                <div class="col-md-6">
                    <div class="p-2 bg-white border border-warning rounded shadow-sm d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <span class="badge bg-warning text-dark fw-bold">PB: ${pb}</span>
                            <small class="text-muted d-block" style="font-size:10px;">${meta.booking_number || 'Direct'}${meta.phase_name && meta.phase_name !== 'Direct' ? ' - ' + meta.phase_name : ''}</small>
                            <input type="hidden" name="multi_passbooks[${idx}][passbook_no]" value="${pb}">
                            <input type="hidden" name="multi_passbooks[${idx}][booking_id]" value="${meta.booking_id || ''}">
                            <input type="hidden" name="multi_passbooks[${idx}][customer_id]" value="${meta.customer_id || ''}">
                        </div>
                        <div style="width: 170px;">
                            <input type="number" step="0.01" min="1" name="multi_passbooks[${idx}][amount]"
                                class="form-control form-control-sm fw-bold text-success multi-pb-amount"
                                data-pb="${pb}" value="${savedVal}" placeholder="Amount (₹)" required>
                        </div>
                    </div>
                </div>`;
            });
            html += '</div>';
            $('#multiPassbookRows').html(html);
            recalcAddMultiTotal();
        }

        $(document).on('change', '#multiPassbookToggle', function() {
            if ($(this).is(':checked')) {
                let custId = $('#real_customer_id').val();
                let compId = $('#company_id').val();
                if (!custId) {
                    $(this).prop('checked', false);
                    return Swal.fire('Select Customer', 'Pehle Customer select karein.', 'warning');
                }

                $('#is_multi_passbook').val('1');
                $('#single_amount_container, #passbook_container, #split_display, #dp_warning').hide();
                $('#amount_received').prop('required', false).val('');
                $('#multiPassbookWrapper').slideDown();
                $('#multiPassbookRows').html('<div class="text-muted small"><i class="fas fa-spinner fa-spin me-1"></i> Loading customer passbooks...</div>');

                $.get(`/api/v1/payments/customer-passbooks/${custId}?company_id=${compId || ''}`, function(res) {
                    if ($('#multi_passbook_select').hasClass('select2-hidden-accessible')) {
                        $('#multi_passbook_select').select2('destroy');
                    }
                    let opts = '';
                    window.addMultiPbDataMap = {};
                    let list = (res.status === 'success' && Array.isArray(res.data)) ? res.data : [];

                    list.forEach(item => {
                        window.addMultiPbDataMap[item.passbook_no] = item;
                        opts += `<option value="${item.passbook_no}">${item.text}</option>`;
                    });

                  $('#multi_passbook_select').html(opts).select2({
                        width: '100%',
                        dropdownParent: $('#paymentFormContainer'),
                        placeholder: 'Search & select passbooks (e.g. 170, 171)...',
                        closeOnSelect: false,
                        minimumInputLength: 0,
                        ajax: {
                            url: `/api/v1/payments/customer-passbooks/${custId}`,
                            dataType: 'json',
                            delay: 250,
                            headers: { 'Authorization': `Bearer ${apiToken}` },
                            data: function(params) {
                                return { company_id: compId || '', q: params.term || '' };
                            },
                            processResults: function(resp) {
                                let arr = (resp.status === 'success' && Array.isArray(resp.data)) ? resp.data : [];
                                arr.forEach(it => { window.addMultiPbDataMap[it.passbook_no] = it; });
                                return { results: arr };
                            },
                            cache: false
                        }
                    });

                    // Current booking ka passbook pre-select kar dein (agar hai)
                    if (window.bookingCurrentPassbook && window.addMultiPbDataMap[String(window.bookingCurrentPassbook)]) {
                        $('#multi_passbook_select').val([String(window.bookingCurrentPassbook)]).trigger('change');
                    } else {
                        renderAddMultiPassbookRows();
                    }
                }).fail(function() {
                    Swal.fire('Error', 'Failed to load customer passbooks.', 'error');
                    resetAddMultiPassbookUI();
                });
            } else {
                resetAddMultiPassbookUI();
                $('#amount_received').trigger('input');
            }
        });

        $(document).on('change', '#multi_passbook_select', function() {
            renderAddMultiPassbookRows();
        });

        $(document).on('input', '#multiPassbookRows .multi-pb-amount', function() {
            recalcAddMultiTotal();
        });

        // ---------------- EDIT MODAL MULTI-PASSBOOK ----------------
        function resetEditMultiPassbookUI() {
            $('#editMultiPassbookToggle').prop('checked', false);
            $('#edit_is_multi_passbook').val('0');
            $('#editMultiPassbookWrapper, #edit_multi_total_badge').hide();
            if ($('#edit_multi_passbook_select').hasClass('select2-hidden-accessible')) {
                $('#edit_multi_passbook_select').select2('destroy');
            }
            $('#edit_multi_passbook_select').empty();
            $('#editMultiPassbookRows').empty();
            $('#edit_single_amount_container, #edit_passbook_container').show();
            $('#edit_amount').prop('required', true);
            window.editMultiPbDataMap = {};
        }

        function recalcEditMultiTotal() {
            let total = 0;
            $('#editMultiPassbookRows .edit-multi-pb-amount').each(function() {
                total += parseFloat($(this).val()) || 0;
            });
            $('#edit_multi_total_badge').text('Total: ₹' + total.toFixed(2)).show();
        }

        function renderEditMultiPassbookRows(prefillAmounts = null) {
            let selectedPbs = $('#edit_multi_passbook_select').val() || [];
            let prevAmounts = prefillAmounts || {};
            if (!prefillAmounts) {
                $('#editMultiPassbookRows .edit-multi-pb-amount').each(function() {
                    prevAmounts[$(this).data('pb')] = $(this).val();
                });
            }

            if (selectedPbs.length === 0) {
                $('#editMultiPassbookRows').html('<div class="text-muted small">Select passbooks above to set amounts.</div>');
                recalcEditMultiTotal();
                return;
            }

            let html = '<div class="row g-2">';
            selectedPbs.forEach((pb, idx) => {
                let meta = window.editMultiPbDataMap[pb] || { booking_id: '', booking_number: 'Direct', phase_name: '' };
                let savedVal = prevAmounts[pb] !== undefined ? prevAmounts[pb] : '';
                html += `
                <div class="col-md-6">
                    <div class="p-2 bg-light border border-warning rounded d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <span class="badge bg-warning text-dark fw-bold">PB: ${pb}</span>
                            <small class="text-muted d-block" style="font-size:10px;">${meta.booking_number || 'Direct'}</small>
                            <input type="hidden" name="multi_passbooks[${idx}][passbook_no]" value="${pb}">
                            <input type="hidden" name="multi_passbooks[${idx}][booking_id]" value="${meta.booking_id || ''}">
                            <input type="hidden" name="multi_passbooks[${idx}][customer_id]" value="${meta.customer_id || ''}">
                        </div>
                        <div style="width: 170px;">
                            <input type="number" step="0.01" min="1" name="multi_passbooks[${idx}][amount]"
                                class="form-control form-control-sm fw-bold text-success edit-multi-pb-amount"
                                data-pb="${pb}" value="${savedVal}" placeholder="Amount (₹)" required>
                        </div>
                    </div>
                </div>`;
            });
            html += '</div>';
            $('#editMultiPassbookRows').html(html);
            recalcEditMultiTotal();
        }

        function enableEditMultiPassbook(custId, compId, prefillSiblings = null) {
            $('#edit_is_multi_passbook').val('1');
            $('#edit_single_amount_container, #edit_passbook_container').hide();
            $('#edit_amount').prop('required', false);
            $('#editMultiPassbookWrapper').slideDown();
            $('#editMultiPassbookRows').html('<div class="text-muted small"><i class="fas fa-spinner fa-spin me-1"></i> Loading passbooks...</div>');

            $.get(`/api/v1/payments/customer-passbooks/${custId}?company_id=${compId || ''}`, function(res) {
                if ($('#edit_multi_passbook_select').hasClass('select2-hidden-accessible')) {
                    $('#edit_multi_passbook_select').select2('destroy');
                }
                let opts = '';
                window.editMultiPbDataMap = {};
                let list = (res.status === 'success' && Array.isArray(res.data)) ? res.data : [];

                list.forEach(item => {
                    window.editMultiPbDataMap[item.passbook_no] = item;
                    opts += `<option value="${item.passbook_no}">${item.text}</option>`;
                });

                // Agar koi sibling passbook list me na ho (e.g. legacy), use bhi option me add karein
                let preSelectPbs = [];
                let prefillMap = {};
                if (Array.isArray(prefillSiblings) && prefillSiblings.length > 0) {
                    prefillSiblings.forEach(s => {
                        let pb = String(s.passbook_no || '').trim();
                        if (!pb) return;
                        if (!window.editMultiPbDataMap[pb]) {
                            window.editMultiPbDataMap[pb] = { passbook_no: pb, booking_id: s.booking_id || '', booking_number: 'Linked' };
                            opts += `<option value="${pb}">PB: ${pb}</option>`;
                        }
                        preSelectPbs.push(pb);
                        prefillMap[pb] = s.amount;
                    });
                } else {
                    let curPb = ($('#edit_passbook_no').val() || '').trim();
                    let curAmt = $('#edit_amount').val() || '';
                    if (curPb) {
                        if (!window.editMultiPbDataMap[curPb]) {
                            window.editMultiPbDataMap[curPb] = { passbook_no: curPb, booking_id: '', booking_number: 'Current' };
                            opts += `<option value="${curPb}">PB: ${curPb}</option>`;
                        }
                        preSelectPbs.push(curPb);
                        prefillMap[curPb] = curAmt;
                    }
                }

               $('#edit_multi_passbook_select').html(opts).select2({
                    width: '100%',
                    dropdownParent: $('#editReceiptModal'),
                    placeholder: 'Search & select passbooks...',
                    closeOnSelect: false,
                    minimumInputLength: 0,
                    ajax: {
                        url: `/api/v1/payments/customer-passbooks/${custId}`,
                        dataType: 'json',
                        delay: 250,
                        headers: { 'Authorization': `Bearer ${apiToken}` },
                        data: function(params) {
                            return { company_id: compId || '', q: params.term || '' };
                        },
                        processResults: function(resp) {
                            let arr = (resp.status === 'success' && Array.isArray(resp.data)) ? resp.data : [];
                            arr.forEach(it => { window.editMultiPbDataMap[it.passbook_no] = it; });
                            return { results: arr };
                        },
                        cache: false
                    }
                });

                $('#edit_multi_passbook_select').val(preSelectPbs).trigger('change.select2');
                renderEditMultiPassbookRows(prefillMap);
            }).fail(function() {
                Swal.fire('Error', 'Failed to load customer passbooks.', 'error');
                resetEditMultiPassbookUI();
            });
        }

        $(document).on('change', '#editMultiPassbookToggle', function() {
            if ($(this).is(':checked')) {
                let custId = $('#edit_customer_id_hidden').val();
                let compId = $('#edit_company_id_hidden').val();
                if (!custId) {
                    $(this).prop('checked', false);
                    return Swal.fire('Error', 'Customer ID not found for this receipt.', 'error');
                }
                enableEditMultiPassbook(custId, compId, null);
            } else {
                resetEditMultiPassbookUI();
            }
        });

        $(document).on('change', '#edit_multi_passbook_select', function() {
            renderEditMultiPassbookRows();
        });

        $(document).on('input', '#editMultiPassbookRows .edit-multi-pb-amount', function() {
            recalcEditMultiTotal();
        });




    </script>
@endpush