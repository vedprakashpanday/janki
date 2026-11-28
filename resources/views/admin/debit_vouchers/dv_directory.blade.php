@extends('layout.app')

@section('content')
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container .select2-selection--single {
            height: 38px !important;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            display: flex; 
            align-items: center;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>

    <!-- 🛡️ View Permission Check -->
    <div class="secured-item" data-permission="{{ $prefix }}view">
        <div class="container-fluid px-1 px-md-3 py-2">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0 text-primary">
                    <i class="fas fa-list-ul me-2"></i>
                    {{ $source === 'index' ? 'Debit Vouchers (Today)' : 'Debit Vouchers Directory' }}
                </h5>

                <!-- 🛡️ Add / Request Button Logic -->
                <div class="d-flex gap-2">
                    <button class="btn btn-primary btn-sm shadow-sm secured-item"
                        data-permission="{{ $prefix }}add_direct" onclick="openAddModal()">
                        <i class="fas fa-plus-circle me-1"></i> New Voucher
                    </button>
                    <button class="btn btn-warning btn-sm shadow-sm secured-item"
                        data-permission="{{ $prefix }}add_request" onclick="openAddModal()">
                        <i class="fas fa-paper-plane me-1"></i> Request Voucher
                    </button>
                </div>
            </div>

            <div class="row align-items-center mb-3 bg-white p-2 rounded shadow-sm">
                <!-- Date Filters -->
                <div class="col-md-3">
                    <label class="small fw-bold text-muted">Start Date</label>
                    <input type="date" id="filter_start_date" class="form-control form-control-sm border-primary">
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold text-muted">End Date</label>
                    <input type="date" id="filter_end_date" class="form-control form-control-sm border-primary">
                </div>
                <div class="col-md-2 mt-4">
                    <button class="btn btn-sm btn-primary w-100 fw-bold" onclick="table.ajax.reload()"><i
                            class="fas fa-filter"></i> Apply</button>
                </div>

                <div class="col-md-4 mt-4 text-end">
                    <button class="btn btn-success btn-sm shadow-sm fw-bold secured-item"
                        data-permission="{{ $prefix }}export" id="btnExportExcel">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </button>
                </div>
            </div>

            <div class="card border-0 shadow-sm d-none d-md-block">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="dvDataTable" style="width: 100%;">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-3">DV No</th>
                                    <th>Date</th>
                                    <th>Head of Account</th>
                                    <th>Amount</th>
                                    <th>Mode</th>
                                    <th>Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3 d-md-none">
                <div class="card-body p-2 p-md-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-8 col-md-9">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i
                                        class="fas fa-search"></i></span>
                                <input type="text" id="customSearch" class="form-control border-start-0 ps-0"
                                    placeholder="Search DV No or Account...">
                            </div>
                        </div>
                        <div class="col-4 col-md-3 text-end">
                            <button class="btn btn-success btn-sm w-100 shadow-sm fw-bold" id="btnExportExcel">
                                <i class="fas fa-file-excel me-1"></i> <span class="d-none d-md-inline">Export
                                    Excel</span><span class="d-md-none">Excel</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-md-none" id="mobileCardsContainer">
                <div class="text-center py-5" id="mobileLoader">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 text-muted small">Loading vouchers...</p>
                </div>
            </div>
        </div>

        <div class="modal fade" id="voucherModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-lg">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-light border-bottom-0">
                        <h5 class="modal-title fw-bold text-primary" id="modalTitle"><i
                                class="fas fa-plus-circle me-2"></i>Add
                            Debit Voucher</h5>
                        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <form id="voucherForm">
                        @csrf
                        <div class="modal-body p-4">
                            <input type="hidden" id="v_id" name="id">
                            <div class="row g-3">

                                <!-- 🔥 NAYA UPDATE: Select2 for Company -->
                                <div class="col-md-6">
                                    <label class="small fw-bold">Select Company *</label>
                                    <select class="form-select select2-company" id="m_company_id" name="company_id" style="width: 100%;" required>
                                        <option value="">Select Company...</option>
                                    </select>
                                    <input type="hidden" id="hidden_company_id">
                                </div>

                                <!-- 🔥 NAYA UPDATE: Select for Branch -->
                                <div class="col-md-6">
                                    <label class="small fw-bold">Select Branch *</label>
                                    <select class="form-select" id="m_branch_id" name="branch_id" disabled required>
                                        <option value="">Select Branch...</option>
                                    </select>
                                    <input type="hidden" id="hidden_branch_id">
                                </div>

                                <div class="col-md-4">
                                    <label class="small fw-bold">DV No *</label>
                                    <input type="text" class="form-control fw-bold text-primary" id="m_dv_no"
                                        name="dv_no" disabled>
                                    <small id="dv_no_error" class="text-danger fw-bold mt-1" style="display:none;"><i
                                            class="fas fa-times-circle"></i> Already Taken</small>
                                    <small id="dv_no_success" class="text-success fw-bold mt-1" style="display:none;"><i
                                            class="fas fa-check-circle"></i> Available</small>
                                </div>

                                <div class="col-md-4">
                                    <label class="small fw-bold">Date *</label>
                                    <input type="date" class="form-control" id="m_voucher_date" name="voucher_date"
                                        required disabled>
                                </div>

                                <!-- 🔥 UPDATED: Parent Head of Account -->
                                <div class="col-md-4">
                                    <label class="small fw-bold text-secondary">Head of Account *</label>
                                    <div class="input-group">
                                        <input list="ledgerList" class="form-control border-primary" id="m_head_of_account" name="head_of_account" placeholder="Search Parent Account..." autocomplete="off" disabled required>
                                        <button type="button" class="btn btn-primary shadow-none secured-item" data-permission="ledger_add_direct, ledger_add_request" id="btnQuickAddLedger" onclick="openQuickLedgerModal()" disabled title="Add New Master & Ledgers">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                    <datalist id="ledgerList"></datalist>
                                </div>

                                <!-- 🔥 NAYA: Child Ledger Selection (Select2) -->
                                <div class="col-md-4" id="childLedgerSection" style="display: none;">
                                    <label class="small fw-bold text-info">Select Specific Ledger *</label>
                                    <select class="form-select select2-child-ledger" id="m_tbl_ledger_id" name="tbl_ledger_id" style="width: 100%;" required>
                                        <option value="">Select Ledger...</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="small fw-bold">Paid To *</label>
                                    <div class="input-group">
                                        <input list="paidToList" class="form-control" id="m_paid_to" name="paid_to"
                                            placeholder="Search Name..." autocomplete="off" disabled required>
                                        <button type="button" class="btn btn-info text-white fw-bold px-3 shadow-none"
                                            id="btnViewAdvance" style="display: none;" onclick="openAdvanceModal()"
                                            title="View Advance History">
                                            <i class="fas fa-wallet me-1"></i> Advance
                                        </button>
                                    </div>
                                    <datalist id="paidToList"></datalist>
                                </div>

                                <div id="khesraSection" class="col-md-12 mb-2 bg-light p-3 rounded border border-secondary" style="display: none;">
                                    <h6 class="fw-bold text-secondary mb-2"><i class="fas fa-map me-1"></i>Land Details</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label class="small fw-bold">Select Khesra No.</label>
                                            <select class="form-select" id="m_khesra_no" name="khesra_no">
                                                <option value="">Select Khesra (Optional)...</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                              <!-- 🔥 NAYA: Employee Loan Issuance Section -->
                                <div id="employeeLoanSection" class="col-md-12 mb-2 bg-info-subtle p-3 rounded border border-info" style="display: none;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="fw-bold text-info mb-0"><i class="fas fa-hand-holding-usd me-1"></i> Employee Loan / Advance</h6>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="toggle_employee_loan" name="is_employee_loan" value="1">
                                            <label class="form-check-label small fw-bold text-dark" for="toggle_employee_loan">Enable Loan Tracker</label>
                                        </div>
                                    </div>
                                    <div class="row text-center mt-2 bg-white rounded shadow-sm p-2 border mx-0 loanStatsBox">
                                        <div class="col-4">
                                            <small class="text-muted fw-bold d-block">Total Loan Taken</small>
                                            <span class="fs-6 fw-bold text-dark disp_total_loan">₹0.00</span>
                                        </div>
                                        <div class="col-4 border-start border-end">
                                            <small class="text-muted fw-bold d-block">Total Paid</small>
                                            <span class="fs-6 fw-bold text-success disp_paid_loan">₹0.00</span>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted fw-bold d-block">Total Left</small>
                                            <span class="fs-6 fw-bold text-danger disp_left_loan">₹0.00</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- 🔥 NAYA: Salary Payment & Deduction Section -->
                                <div id="salaryPaymentSection" class="col-md-12 mb-3 bg-warning-subtle p-3 rounded border border-warning" style="display: none;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="fw-bold text-warning mb-0"><i class="fas fa-money-check-alt me-1"></i> Salary Payment Details</h6>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="toggle_old_salary" name="is_old_salary_entry" value="1">
                                            <label class="form-check-label small fw-bold text-dark" for="toggle_old_salary">Is it Old Entry?</label>
                                        </div>
                                    </div>

                                    <!-- 🔥 Loan Summary Box (Always visible in Salary Section) -->
                                    <div class="row text-center mb-3 bg-white rounded shadow-sm p-2 border mx-0 loanStatsBox">
                                        <div class="col-4">
                                            <small class="text-muted fw-bold d-block">Total Loan Taken</small>
                                            <span class="fs-6 fw-bold text-dark disp_total_loan">₹0.00</span>
                                        </div>
                                        <div class="col-4 border-start border-end">
                                            <small class="text-muted fw-bold d-block">Total Paid</small>
                                            <span class="fs-6 fw-bold text-success disp_paid_loan">₹0.00</span>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted fw-bold d-block">Total Left</small>
                                            <span class="fs-6 fw-bold text-danger disp_left_loan">₹0.00</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Manual Old Entry Fields (Toggle ON hone par) -->
                                    <div class="row g-2" id="oldSalaryFields" style="display: none;">
                                        <div class="col-md-4">
                                            <label class="small fw-bold text-secondary">Salary Month *</label>
                                            <input type="month" class="form-control form-control-sm" id="m_salary_month" name="salary_month">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="small fw-bold text-secondary">Payable Salary (₹)</label>
                                            <input type="number" class="form-control form-control-sm border-success text-success fw-bold" id="m_payable_salary" name="payable_salary" placeholder="0.00">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="small fw-bold text-secondary">Salary Cut / Loan EMI (₹)</label>
                                            <input type="number" class="form-control form-control-sm border-danger text-danger fw-bold" id="m_salary_cut_amount" name="salary_cut_amount" placeholder="0.00">
                                        </div>
                                    </div>

                                    <!-- Default System Fields (Toggle OFF hone par) -->
                                    <div class="row g-2" id="defaultSalaryFields">
                                        <div class="col-md-6">
                                            <label class="small fw-bold">Select Month *</label>
                                            <input type="month" class="form-control form-control-sm" id="def_salary_month" name="salary_month_default">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="small fw-bold">Left Amount (₹)</label>
                                            <input type="text" class="form-control form-control-sm text-danger fw-bold" id="def_salary_left_amount" readonly placeholder="0.00">
                                            <input type="hidden" id="hidden_salary_id" name="salary_id">
                                        </div>
                                    </div>
                                </div>


                                <div class="col-md-4">
                                    <label class="small fw-bold">Amount</label>
                                    <input type="number" class="form-control" id="m_amount" name="amount"
                                        oninput="convertToWords(this.value)">
                                </div>
                                <div class="col-md-8">
                                    <label class="small fw-bold">Amount in Words</label>
                                    <input type="text" class="form-control bg-light" id="m_amount_words"
                                        name="amount_words" readonly>
                                </div>

                                <div class="col-md-12">
                                    <label class="small fw-bold">Payment Mode</label>
                                    <select class="form-select border-primary fw-bold" id="m_payment_mode"
                                        name="payment_mode" onchange="togglePaymentFields()">
                                        <option value="Cash">Cash</option>
                                        <option value="Bank Transfer">Bank Transfer (NEFT/IMPS)</option>
                                        <option value="Cheque">Cheque</option>
                                        <option value="UPI">UPI</option>
                                    </select>
                                </div>

                                <div id="bankTransferSection" style="display: none;"
                                    class="row g-2 mt-2 bg-info-subtle p-3 rounded border border-info">
                                    <h6 class="fw-bold text-primary mb-1"><i class="fas fa-university"></i> Receiver's
                                        Bank Details</h6>
                                    
                                    <!-- 🔥 NAYA UPDATE: Readonly removed from all bank fields -->
                                    <div class="col-md-6">
                                        <label class="small fw-bold">Bank Name</label>
                                        <input type="text" class="form-control bg-white" id="bt_bank_name" name="bank_name">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="small fw-bold">Account No.</label>
                                        <input type="text" class="form-control bg-white" id="bt_account_no" name="account_no">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="small fw-bold">IFSC Code</label>
                                        <input type="text" class="form-control bg-white" id="bt_ifsc_code" name="ifsc_code">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="small fw-bold">Branch</label>
                                        <input type="text" class="form-control bg-white" id="bt_branch" name="bank_branch">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="small fw-bold">A/c Type</label>
                                        <input type="text" class="form-control bg-white" id="bt_account_type" name="account_type">
                                    </div>

                                    <hr class="my-2 border-info">

                                    <h6 class="fw-bold text-primary mb-1 mt-0"><i class="fas fa-exchange-alt"></i>
                                        Transaction Details</h6>
                                    <div class="col-md-4">
                                        <label class="small fw-bold">Sender's Bank *</label>
                                        <input list="senderBankList" class="form-control" id="bt_sender_bank"
                                            name="sender_bank" placeholder="Type to search..." autocomplete="off">
                                        <datalist id="senderBankList"></datalist>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small fw-bold">Tr. Type</label>
                                        <select class="form-select" id="bt_type" name="type">
                                            <option value="NEFT">NEFT</option>
                                            <option value="IMPS">IMPS</option>
                                            <option value="RTGS">RTGS</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="small fw-bold">Tr. ID / UTR</label>
                                        <input type="text" class="form-control" id="bt_transaction_id"
                                            name="transaction_id">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="small fw-bold">Tr. Date</label>
                                        <input type="date" class="form-control" id="bt_bank_date" name="bank_date">
                                    </div>
                                </div>

                                <div id="upiSection" style="display: none;"
                                    class="row g-2 mt-1 bg-success-subtle p-2 rounded border border-success">
                                    <h6 class="fw-bold text-success mb-1 mt-0"><i class="fas fa-mobile-alt"></i> UPI
                                        Details</h6>
                                    <div class="col-md-6">
                                        <label class="small fw-bold">UPI / UTR Number</label>
                                        <input type="text" class="form-control" id="upi_transaction_id"
                                            name="pay_upi">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="small fw-bold">Transaction Date</label>
                                        <input type="date" class="form-control" id="upi_bank_date" name="bank_date">
                                    </div>
                                </div>

                                <div id="chequeSection" style="display: none;"
                                    class="row g-2 mt-1 bg-light p-2 rounded border">
                                    <div class="col-md-6">
                                        <label class="small fw-bold">Bank Name</label>
                                        <input type="text" class="form-control" id="cq_bank_name" name="bank_name">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="small fw-bold">Cheque Date</label>
                                        <input type="date" class="form-control" id="cq_bank_date" name="bank_date">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="small fw-bold">Cheque No</label>
                                        <input type="text" class="form-control" id="cq_transaction_id"
                                            name="transaction_id">
                                    </div>
                                </div>

                                <div class="col-12 mt-3">
                                    <label class="form-label small fw-bold">Narration / Detailed Description <span
                                            class="text-danger">*</span></label>
                                    <textarea class="form-control" id="m_narration" name="narration" rows="3"
                                        placeholder="Write detailed description here (minimum 300 characters)..." minlength="300" required></textarea>
                                    <div class="d-flex justify-content-between mt-1">
                                        <small class="text-muted" style="font-size: 11px;"><i
                                                class="fas fa-info-circle"></i>
                                            Minimum 300 characters are required for audit.</small>
                                        <small class="fw-bold" style="font-size: 11px;">
                                            <span id="char_count" class="text-danger">0</span> <span class="text-muted">/
                                                300
                                                min</span>
                                        </small>
                                    </div>
                                </div>

                                <div class="col-md-6 secured-item" data-permission="{{ $prefix }}appr_by">
                                    <label class="small fw-bold">Approved By *</label>
                                    <select class="form-select" id="m_approved_by" name="approved_by" required>
                                        <option value="">Select Approver...</option>
                                    </select>
                                </div>
                                <div class="col-md-6 secured-item" data-permission="{{ $prefix }}auth_sign">
                                    <label class="small fw-bold">Authorized Signatory *</label>
                                    <select class="form-select" id="m_authorized_signatory" name="authorized_signatory"
                                        required>
                                        <option value="">Select Signatory...</option>
                                    </select>
                                </div>

                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top-0">
                            <button type="button" class="btn btn-secondary fw-bold"
                                data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary fw-bold" id="saveBtn">Save Voucher</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- 📒 NAYA UPDATE: ADVANCED QUICK ADD LEDGER MODAL (Parent + Child Rows) -->
        <div class="modal fade" id="quickLedgerModal" data-bs-backdrop="static" tabindex="-1" style="z-index: 1060;">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-light border-bottom-0 pb-0">
                        <h5 class="modal-title fw-bold text-primary"><i class="fas fa-sitemap me-2"></i>Add Head of Account & Ledgers</h5>
                        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <form id="quickLedgerForm" class="row g-3">
                            @csrf
                            <input type="hidden" name="status" value="Active">
                            <div class="row g-3 mb-4 border-bottom pb-4">
                                <div class="col-12 mt-2">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="addPhaseToggle" name="add_phase_toggle" value="1">
                                        <label class="form-check-label fw-bold text-primary" for="addPhaseToggle">Enable Specific Phase/Company</label>
                                    </div>
                                </div>

                                <div class="col-md-6 phase-section" style="display: none; position: relative;">
                                    <label class="form-label small fw-bold">Search Phase (Min 3 chars)</label>
                                    <input type="text" id="phase_search_input" class="form-control" placeholder="Type to search phase..." autocomplete="off">
                                    <ul id="phase_suggestions" class="list-group position-absolute w-100 shadow-sm" style="z-index: 1070; display: none; max-height: 200px; overflow-y: auto;"></ul>
                                    <input type="hidden" name="phase_id" id="hidden_phase_id">
                                </div>

                                <div class="col-md-6 phase-section" style="display: none;">
                                    <label class="form-label small fw-bold">Company Name</label>
                                    <input type="text" id="company_display_input" class="form-control bg-light" readonly placeholder="Auto-filled">
                                    <input type="hidden" name="company_id" id="hidden_ledger_company_id">
                                </div>

                                <div class="col-md-7">
                                    <label class="form-label small fw-bold text-secondary">Head of Account Name (Master) <span class="text-danger">*</span></label>
                                    <input type="text" name="ledger_name" id="f_name_input" class="form-control border-primary" placeholder="e.g. Indirect Expenses" required>
                                </div>

                                <div class="col-md-5">
                                    <label class="form-label small fw-bold text-secondary">Master Code <span class="text-danger">*</span></label>
                                    <input type="text" name="ledger_code" id="f_code_input" class="form-control" required readonly>
                                </div>
                            </div>

                            <!-- 🔥 DYNAMIC CHILD ROWS SECTION -->
                            <div class="mb-2 d-flex justify-content-between align-items-center">
                                <h6 class="fw-bold text-primary mb-0"><i class="fas fa-list me-1"></i> Add Specific Ledgers</h6>
                                <button type="button" class="btn btn-sm btn-outline-primary fw-bold" onclick="addChildLedgerRow()">
                                    <i class="fas fa-plus me-1"></i> Add Row
                                </button>
                            </div>
                            <div class="bg-light p-3 rounded border">
                                <div id="childLedgerRowsContainer"></div>
                            </div>

                            <div class="col-12 text-end mt-4 pt-3 border-top">
                                <button type="button" class="btn btn-secondary px-4 me-2" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary px-5 shadow-sm fw-bold" id="quickLedgerSaveBtn">Save Complete Ledger</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="advanceHistoryModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
            <div class="modal-dialog">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-info text-white border-bottom-0">
                        <h5 class="modal-title fw-bold"><i class="fas fa-wallet me-2"></i>Salary Advance History</h5>
                        <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4 bg-light">
                        <div class="row text-center mb-3">
                            <div class="col-4">
                                <h6 class="text-muted small mb-1">Total Taken</h6>
                                <h5 class="fw-bold text-dark" id="advTotal">₹0</h5>
                            </div>
                            <div class="col-4 border-start border-end">
                                <h6 class="text-muted small mb-1">Repaid</h6>
                                <h5 class="fw-bold text-success" id="advRepaid">₹0</h5>
                            </div>
                            <div class="col-4">
                                <h6 class="text-muted small mb-1">Remaining</h6>
                                <h5 class="fw-bold text-danger" id="advRemaining" data-val="0">₹0</h5>
                            </div>
                        </div>

                        <div class="card border-info mb-3">
                            <div class="card-body p-2">
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-1 mb-1">
                                    <span class="small fw-bold text-muted">Advance Taking Today:</span>
                                    <span class="fw-bold text-primary" id="advToday">₹0</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="small fw-bold text-muted">Projected Total Remaining:</span>
                                    <span class="fw-bold text-danger" id="advProjected">₹0</span>
                                </div>
                            </div>
                        </div>

                        <h6 class="fw-bold text-secondary mb-2"><i class="fas fa-history me-1"></i>Repayment History
                            (Deductions)</h6>
                        <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                            <table class="table table-sm table-bordered table-striped align-middle mb-0"
                                style="font-size: 12px;">
                                <thead class="table-dark sticky-top">
                                    <tr>
                                        <th>Month</th>
                                        <th>Deducted On</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody id="advHistoryTable">
                                    <!-- Dynamic rows aayengi -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css">

        <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.bootstrap5.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <script>
            // Blade Variables for Context & Scoping
            const prefix = "{{ $prefix ?? 'dv_' }}";
            const pageSource = "{{ $source ?? 'directory' }}";
            let currentPortal = window.location.pathname.split('/')[1] || 'admin';

            let u_company_id = "";
            let u_company_name = "";
            let u_branch_id = "";
            let u_branch_name = "";
            let u_is_executive = false;
            let u_is_director = false;

            function hasPerm(action) {
                let permClass = prefix + action;
                return true;
            }

            function debounce(func, delay = 600) {
                let timer;
                return function(...args) {
                    clearTimeout(timer);
                    timer = setTimeout(() => {
                        func.apply(this, args);
                    }, delay);
                };
            }

            let table;

            document.addEventListener('contextmenu', event => event.preventDefault());
            document.addEventListener('keyup', (e) => {
                if (e.key == 'PrintScreen') {
                    navigator.clipboard.writeText('');
                    Swal.fire('Security Alert', 'Screenshots are disabled on this portal for security reasons.',
                        'error');
                }
            });

            $(document).ready(function() {
                let token = localStorage.getItem('token') || sessionStorage.getItem('token');
                let u_member_id = "";

                // 🔥 Select2 Init & Load Companies
                $('.select2-company').select2({
                    dropdownParent: $('#voucherModal'),
                    placeholder: "Select Company...",
                    allowClear: true
                });

                // Init Select2 for Child Ledgers
                $('.select2-child-ledger').select2({
                    dropdownParent: $('#voucherModal'),
                    placeholder: "Select Ledger...",
                    allowClear: true
                });

                $.get('/api/v1/get-active-companies', function(res) {
                    let opts = '<option value="">Select Company...</option>';
                    if(res.data) {
                        res.data.forEach(c => {
                            opts += `<option value="${c.id}">${c.company_name}</option>`;
                        });
                    }
                    $('#m_company_id').html(opts);
                });

                // 🔥 Fetch User Info
                $.ajax({
                    url: `/api/v1/${currentPortal}/auth/me`,
                    type: 'GET',
                    headers: token ? {
                        'Authorization': 'Bearer ' + token
                    } : {},
                    success: function(res) {
                        if (res && res.data) {
                            let u = res.data;
                            u_company_id = u.company_id ? u.company_id.toString() : "1";
                            u_company_name = u.company_name || "AMITABH BUILDERS & DEVELOPERS PVT.LTD.";
                            u_branch_id = u.branch_id ? u.branch_id.toString() : "";
                            u_branch_name = u.branch_name || "Head Office";
                            u_member_id = u.member_id || u.id.toString();

                            let email = u.email || "";
                            let designation = (u.designation_name || "").toLowerCase();

                            u_is_executive = ['admin@jankivilla.com', 'superadmin@example.com',
                                    'vedprakash@infoera.in'
                                ].includes(email) ||
                                designation.includes('ceo') ||
                                designation.includes('super admin');
                            u_is_director = designation.includes('director');
                        }
                    }
                });

                // 🔥 Dynamic Signatory Fetcher Function
                window.fetchSignatories = function(compId, branchId, selectedAppr = '', selectedAuth = '') {
                    let token = localStorage.getItem('token') || sessionStorage.getItem('token');
                    let url = `/api/v1/signatory-master/hierarchies?module=debit_voucher&company_id=${compId}&branch_id=${branchId || 'HO'}`;
                    
                    if (!u_is_executive) {
                        url += `&base_person_id=${u_member_id}`;
                    }

                    $.ajax({
                        url: url,
                        type: 'GET',
                        headers: token ? { 'Authorization': 'Bearer ' + token } : {},
                        success: function(hierarchyRes) {
                            let apprOptions = '<option value="">Select Approver...</option>';
                            let authOptions = '<option value="">Select Signatory...</option>';
                            
                            let addedAppr = new Set();
                            let addedAuth = new Set();
                            
                            hierarchyRes.data.forEach(m => {
                                if (u_is_executive || m.base_person_id === u_member_id) {
                                    if (m.target_role === 'approved_by' && !addedAppr.has(m.target_person_id)) {
                                        apprOptions += `<option value="${m.target_person_id}">${m.target_person_name} (${m.target_person_id})</option>`;
                                        addedAppr.add(m.target_person_id);
                                    } else if (m.target_role === 'authorized_signatory' && !addedAuth.has(m.target_person_id)) {
                                        authOptions += `<option value="${m.target_person_id}">${m.target_person_name} (${m.target_person_id})</option>`;
                                        addedAuth.add(m.target_person_id);
                                    }
                                }
                            });

                            $('#m_approved_by').html(apprOptions);
                            $('#m_authorized_signatory').html(authOptions);

                            if (selectedAppr) {
                                if ($(`#m_approved_by option[value='${selectedAppr}']`).length === 0) {
                                    $('#m_approved_by').append(`<option value="${selectedAppr}">${selectedAppr}</option>`);
                                }
                                $('#m_approved_by').val(selectedAppr);
                            }
                            if (selectedAuth) {
                                if ($(`#m_authorized_signatory option[value='${selectedAuth}']`).length === 0) {
                                    $('#m_authorized_signatory').append(`<option value="${selectedAuth}">${selectedAuth}</option>`);
                                }
                                $('#m_authorized_signatory').val(selectedAuth);
                            }
                        }
                    });
                };

                table = $('#dvDataTable').DataTable({
                    language: {
                        infoFiltered: ""
                    },
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: '/api/v1/debit_vouchers',
                        type: 'GET',
                        data: function(d) {
                            d.source = pageSource;
                            d.start_date = $('#filter_start_date').val();
                            d.end_date = $('#filter_end_date').val();
                        }
                    },
                    columns: [{
                            data: 'dv_no',
                            className: 'ps-3 fw-bold text-primary'
                        },
                        {
                            data: 'voucher_date'
                        },
                        {
                            data: 'head_of_account'
                        },
                        {
                            data: 'amount',
                            render: $.fn.dataTable.render.number(',', '.', 2, '₹')
                        },
                        {
                            data: 'payment_mode'
                        },
                        {
                            data: 'status',
                            render: function(d) {
                                if (!d) return '';
                                let statusStr = d.toLowerCase();
                                if (statusStr === 'approved')
                                return `<span class="badge bg-success-subtle text-success border border-success"><i class="fas fa-check-circle"></i> Approved</span>`;
                                if (statusStr === 'rejected')
                                return `<span class="badge bg-danger-subtle text-danger border border-danger"><i class="fas fa-times-circle"></i> Rejected</span>`;
                                if (statusStr === 'cancelled')
                                return `<span class="badge bg-secondary-subtle text-secondary border border-secondary"><i class="fas fa-ban"></i> Cancelled</span>`;
                                return `<span class="badge bg-warning-subtle text-warning border border-warning"><i class="fas fa-clock"></i> Pending</span>`;
                            }
                        },
                        {
                            data: 'id',
                            orderable: false,
                            searchable: false,
                            className: 'text-center text-nowrap',
                            render: function(d, type, row) {
                                let buttons = `<div class="d-flex justify-content-center gap-1">`;
                                let statusStr = row.status ? row.status.toLowerCase() : '';
                                let isDeleted = row.deleted_at !== null;

                                buttons +=
                                    `<a href="/${currentPortal}/debit_vouchers/print/${d}?mode=view" target="_blank" class="btn btn-sm btn-light border text-info" title="View"><i class="fas fa-eye"></i></a>`;
                                if (hasPerm('print')) buttons +=
                                    `<a href="/${currentPortal}/debit_vouchers/print/${d}?mode=print" target="_blank" class="btn btn-sm btn-light border text-dark" title="Print"><i class="fas fa-print"></i></a>`;

                                if (isDeleted) {
                                    if (hasPerm('restore')) buttons +=
                                        `<button onclick="actionVoucher(${d}, 'restore')" class="btn btn-sm btn-light border text-success" title="Restore"><i class="fas fa-undo"></i></button>`;
                                } else {
                                    if (hasPerm('edit')) buttons +=
                                        `<button onclick="editVoucher(${d})" class="btn btn-sm btn-light border text-primary" title="Edit"><i class="fas fa-edit"></i></button>`;

                                    if (statusStr !== 'rejected' && statusStr !== 'cancelled' &&
                                        hasPerm('cancel')) {
                                        buttons +=
                                            `<button onclick="actionVoucher(${d}, 'cancel')" class="btn btn-sm btn-light border text-warning" title="Cancel"><i class="fas fa-ban"></i></button>`;
                                    }

                                    if (hasPerm('delete')) buttons +=
                                        `<button onclick="actionVoucher(${d}, 'delete')" class="btn btn-sm btn-light border text-danger" title="Delete"><i class="fas fa-trash"></i></button>`;
                                }
                                buttons += `</div>`;
                                return buttons;
                            }
                        }
                    ],
                    dom: "<'row align-items-center mb-2'<'col-md-6'l><'col-md-6'f>>" +
                        "<'row'<'col-sm-12'tr>>" +
                        "<'row align-items-center mt-3'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                    drawCallback: function(settings) {
                        renderMobileCards(settings.json.data);
                        if (typeof window.applyPermissions === 'function') window.applyPermissions();
                    }
                });

                // 🔥 NAYA UPDATE 2: Company Select2 Change Event
                $('#m_company_id').on('change', function() {
                    let val = $(this).val();
                    let compName = $(this).find("option:selected").text();
                    
                    if (val) {
                        $('#hidden_company_id').val(val);
                        
                        $.get(`/api/v1/debit_vouchers/search-branches?q=&company_id=${val}`, function(res) {
                            let options = `<option value="HO" data-id="HO">Head Office (${compName})</option>`;
                            if(res.data) {
                                res.data.forEach(b => {
                                    options += `<option value="${b.id}" data-id="${b.id}">${b.branch_name}</option>`;
                                });
                            }
                            $('#m_branch_id').html(options).prop('disabled', false);
                            
                            // 🚀 HO ko automatically trigger karega aur signatories load karega
                            $('#m_branch_id').trigger('change');
                        });
                    } else {
                        $('#hidden_company_id').val('');
                        $('#m_branch_id').html('<option value="">Select Branch...</option>').prop('disabled', true);
                        $('#m_dv_no, #m_voucher_date, #m_head_of_account, #m_paid_to, #btnQuickAddLedger').prop('disabled', true);
                    }
                });

                // 🔥 NAYA UPDATE: Branch Select Change Event
                $('#m_branch_id').on('change', function() {
                    let val = $(this).val();
                    if (val) {
                        let actualId = (val === 'HO') ? 'HO' : val;
                        $('#hidden_branch_id').val(actualId);
                        
                        $('#m_dv_no, #m_voucher_date, #m_head_of_account, #m_paid_to, #btnQuickAddLedger').prop('disabled', false);
                        fetchNextDvNo();
                        
                        let compId = $('#hidden_company_id').val();
                        fetchSignatories(compId, actualId);
                    }
                });

                // 3. Ledger Search
                $('#m_head_of_account').on('keyup', debounce(function() {
                    let q = $(this).val();
                    let branchId = $('#hidden_branch_id').val();
                    let companyId = $('#hidden_company_id').val();
                    if (q.length >= 3) {
                        $.get(`/api/v1/debit_vouchers/search-ledgers?q=${q}&branch_id=${branchId}&company_id=${companyId}`,
                            function(res) {
                                let options = '';
                                res.data.forEach(l => {
                                    options +=
                                        `<option value="${l.ledger_name} (${l.ledger_code})">`;
                                });
                                $('#ledgerList').html(options);
                            });
                    }
                }));

                

                // 5. Sender Bank Search 
                $('#bt_drawn_on').on('keyup', debounce(function() {
                    let q = $(this).val();
                    if (q.length >= 1) { 
                        $.ajax({
                            url: `/api/v1/get-sender-bank?q=${q}`,
                            type: 'GET',
                            success: function(res) {
                                if (res.status === 'success') {
                                    let options = '';
                                    res.data.forEach(item => {
                                        options +=
                                            `<option value="${item.display_name}" data-acc="${item.full_account_no}">`;
                                    });
                                    $('#senderBankList').html(options);
                                } else {
                                    $('#senderBankList').html('');
                                }
                            }
                        });
                    }
                }, 300));

                $('#m_narration').on('input', function() {
                    let currentLength = $(this).val().length;
                    $('#char_count').text(currentLength);
                    if (currentLength < 300) {
                        $('#char_count').removeClass('text-success').addClass('text-danger');
                    } else {
                        $('#char_count').removeClass('text-danger').addClass('text-success');
                    }
                });

        // ==========================================
                // 🔥 1. FETCH LOAN STATS HELPER
                // ==========================================
                window.fetchLoanStatsForUI = function(force = false) {
                    let paidTo = $('#m_paid_to').val() || '';
                    if (!paidTo.toLowerCase().includes('[employee]')) return;

                    let lastEmp = $('#voucherModal').data('last-loan-emp');
                    if (!force && lastEmp === paidTo) return; // Same employee ke liye bar-bar API call roko

                    $('#voucherModal').data('last-loan-emp', paidTo);

                    $.get('/api/v1/debit_vouchers/get-loan-stats?q=' + encodeURIComponent(paidTo), function(res) {
                        if (res.status === 'success' && res.data) {
                            let tl = parseFloat(res.data.total_amount) || 0;
                            let pl = parseFloat(res.data.paid_amount) || 0;
                            let ll = parseFloat(res.data.remaining_amount) || 0;

                            $('.loanStatsBox').data('base-total', tl);
                            $('.loanStatsBox').data('base-paid', pl);
                            $('.loanStatsBox').data('base-left', ll);

                            $('.disp_total_loan').text('₹' + tl.toFixed(2)).removeClass('text-danger').addClass('text-dark');
                            $('.disp_paid_loan').text('₹' + pl.toFixed(2));
                            $('.disp_left_loan').text('₹' + ll.toFixed(2));

                            // Agar user ne pehle hi amount ya cut daal rakha hai toh live math update karo
                            updateLiveLoanMath();
                        }
                    });
                };

                // ==========================================
                // 🔥 2. LIVE MATH HELPER (Loan + Salary Cut)
                // ==========================================
                function updateLiveLoanMath() {
                    let baseTotal = parseFloat($('.loanStatsBox').first().data('base-total')) || 0;
                    let basePaid  = parseFloat($('.loanStatsBox').first().data('base-paid')) || 0;
                    let baseLeft  = parseFloat($('.loanStatsBox').first().data('base-left')) || 0;

                    // Case A: Loan Issuance Live Preview
                    if ($('#employeeLoanSection').is(':visible') && $('#toggle_employee_loan').is(':checked')) {
                        let amount = parseFloat($('#m_amount').val()) || 0;
                        $('#employeeLoanSection .disp_total_loan').text('₹' + (baseTotal + amount).toFixed(2)).addClass('text-danger');
                        $('#employeeLoanSection .disp_paid_loan').text('₹' + basePaid.toFixed(2));
                        $('#employeeLoanSection .disp_left_loan').text('₹' + (baseLeft + amount).toFixed(2));
                    }

                    // Case B: Old Salary Cut Live Preview
                    if ($('#salaryPaymentSection').is(':visible') && $('#toggle_old_salary').is(':checked')) {
                        let cut = parseFloat($('#m_salary_cut_amount').val()) || 0;
                        let newPaid = basePaid + cut;
                        let newLeft = Math.max(0, baseLeft - cut);

                        $('#salaryPaymentSection .disp_total_loan').text('₹' + baseTotal.toFixed(2));
                        $('#salaryPaymentSection .disp_paid_loan').text('₹' + newPaid.toFixed(2));
                        $('#salaryPaymentSection .disp_left_loan').text('₹' + newLeft.toFixed(2));
                    }
                }

                // ==========================================
                // 🔥 3. MAIN UI TRIGGER FUNCTION
                // ==========================================
                window.checkSalaryAndKhesra = function() {
                    let parentLedger = $('#m_head_of_account').val() || '';
                    let childLedger  = $('#m_tbl_ledger_id option:selected').text() || '';
                    if (childLedger === 'Select Ledger...') childLedger = '';
                    let paidTo       = $('#m_paid_to').val() || '';

                    let combinedLedger = (parentLedger + ' ' + childLedger).toLowerCase();
                    let isEmployee     = paidTo.toLowerCase().includes('[employee]');

                    // 1. LOAN LOGIC
                    if (combinedLedger.includes('loan') && isEmployee) {
                        if (!$('#employeeLoanSection').is(':visible')) {
                            $('#employeeLoanSection').fadeIn();
                            $('#toggle_employee_loan').prop('checked', true);
                            $('#employeeLoanSection .loanStatsBox').show();
                        }
                        window.fetchLoanStatsForUI();
                    } else {
                        $('#employeeLoanSection').hide();
                        $('#toggle_employee_loan').prop('checked', false);
                    }

                    // 2. SALARY LOGIC
                    if ((combinedLedger.includes('salary') || combinedLedger.includes('063')) && isEmployee) {
                        if (!$('#salaryPaymentSection').is(':visible')) {
                            $('#salaryPaymentSection').fadeIn();
                            $('#salaryPaymentSection .loanStatsBox').show();
                        }
                        window.fetchLoanStatsForUI();
                    } else {
                        $('#salaryPaymentSection').hide();
                        $('#toggle_old_salary').prop('checked', false);
                        $('#oldSalaryFields').hide();
                        $('#defaultSalaryFields').show();
                        $('#m_payable_salary, #m_salary_cut_amount, #m_salary_month, #def_salary_month').val('');
                    }

                    // 3. KHESRA LOGIC
                    if (combinedLedger.includes('land') || combinedLedger.includes('purchase')) {
                        $('#khesraSection').fadeIn();
                        if (paidTo.toLowerCase().includes('[landowner]')) {
                            $.get('/api/v1/debit_vouchers/get-khesra?paid_to=' + encodeURIComponent(paidTo), function(res) {
                                let kOpts = '<option value="">Select Khesra (Optional)...</option>';
                                if (res.status === 'success' && res.data) {
                                    res.data.forEach(k => { kOpts += `<option value="${k}">${k}</option>`; });
                                }
                                $('#m_khesra_no').html(kOpts);
                            });
                        }
                    } else {
                        $('#khesraSection').hide();
                        $('#m_khesra_no').html('<option value="">Select Khesra (Optional)...</option>').val('');
                    }
                };

                // ==========================================
                // 🔥 4. SEPARATED EVENT LISTENERS (NO CONFLICTS)
                // ==========================================

                // A. Head of Account (Parent) Change
                $('#m_head_of_account').on('input change', function() {
                    let ledger = $(this).val() || '';

                    if (ledger) {
                        let match = ledger.match(/\((.*?)\)$/);
                        let parentCode = match ? match[1].trim() : ledger;

                        if (parentCode) {
                            let currentFetchedCode = $('#childLedgerSection').data('fetched-code');
                            if (currentFetchedCode !== parentCode) {
                                $.ajax({
                                    url: '/api/v1/debit_vouchers/get-child-ledgers',
                                    type: 'GET',
                                    data: { parent_code: parentCode },
                                    success: function(res) {
                                        let opts = '<option value="">Select Ledger...</option>';
                                        if (res.status === 'success' && res.data.length > 0) {
                                            res.data.forEach(c => {
                                                opts += `<option value="${c.id}">${c.ledger_name} (${c.ledger_code})</option>`;
                                            });
                                            $('#childLedgerSection').fadeIn().data('fetched-code', parentCode);
                                            $('#m_tbl_ledger_id').html(opts).val('').trigger('change.select2').prop('required', true);
                                        } else {
                                            $('#childLedgerSection').fadeOut().data('fetched-code', '');
                                            $('#m_tbl_ledger_id').html(opts).val('').trigger('change.select2').prop('required', false);
                                        }
                                        window.checkSalaryAndKhesra();
                                    }
                                });
                            } else {
                                window.checkSalaryAndKhesra();
                            }
                        }
                    } else {
                        $('#childLedgerSection').fadeOut().data('fetched-code', '');
                        $('#m_tbl_ledger_id').html('<option value="">Select Ledger...</option>').val('').trigger('change.select2').prop('required', false);
                        window.checkSalaryAndKhesra();
                    }
                });

                // B. Specific Ledger (Child Select2) Change
                $('#m_tbl_ledger_id').on('change select2:select', function() {
                    window.checkSalaryAndKhesra();
                });

                // C. Paid To Search (Debounced - sirf API search ke liye)
                $('#m_paid_to').on('keyup', debounce(function() {
                    let q = $(this).val();
                    if (q.length >= 3) {
                        $.get(`/api/v1/debit_vouchers/search-paid-to?q=${q}`, function(res) {
                            let options = '';
                            res.data.forEach(p => {
                                options += `<option value="${p.name} - ${p.id} [${p.type}]">`;
                            });
                            $('#paidToList').html(options);
                        });
                    }
                }, 300));

                // D. Paid To Selection (Instant - bina debounce ke)
                $('#m_paid_to').on('input change', function() {
                    let q = $(this).val() || '';
                    let idMatch = q.match(/-\s*(.*?)\s*\[/);
                    if (idMatch && idMatch[1]) {
                        fetchReceiverBankDetails(idMatch[1].trim());
                    } else {
                        clearBankDetails();
                    }
                    window.checkSalaryAndKhesra();
                });

                // E. TOGGLE: Employee Loan Tracker
                $('#toggle_employee_loan').on('change', function() {
                    if ($(this).is(':checked')) {
                        $('#employeeLoanSection .loanStatsBox').slideDown();
                        window.fetchLoanStatsForUI(true);
                    } else {
                        $('#employeeLoanSection .loanStatsBox').slideUp();
                    }
                });

                // F. TOGGLE: Is it Old Entry? (Salary)
                $('#toggle_old_salary').on('change', function() {
                    if ($(this).is(':checked')) {
                        $('#oldSalaryFields').slideDown();
                        $('#defaultSalaryFields').slideUp();
                        updateLiveLoanMath();
                    } else {
                        $('#oldSalaryFields').slideUp();
                        $('#defaultSalaryFields').slideDown();
                        $('#m_payable_salary, #m_salary_cut_amount').val('');
                        // Reset displayed stats to base values
                        window.fetchLoanStatsForUI(true);
                    }
                });

                // G. Default Salary Month (New System - Toggle OFF)
                $('#def_salary_month').on('change', function() {
                    let month = $(this).val();
                    let paidTo = $('#m_paid_to').val() || '';
                    let token = localStorage.getItem('token') || sessionStorage.getItem('token');

                    if (month && paidTo.includes('[employee]')) {
                        $('#def_salary_left_amount').val('Loading...');
                        $.ajax({
                            url: '/api/v1/debit_vouchers/get-salary-details',
                            type: 'GET',
                            data: { month: month, employee: paidTo },
                            headers: token ? { 'Authorization': 'Bearer ' + token } : {},
                            success: function(res) {
                                if (res.status === 'success') {
                                    $('#def_salary_left_amount').val(res.data.left_amount);
                                    $('#hidden_salary_id').val(res.data.salary_id);
                                } else {
                                    $('#def_salary_left_amount').val('0.00');
                                    $('#hidden_salary_id').val('');
                                    alert(res.message);
                                }
                            },
                            error: function() {
                                $('#def_salary_left_amount').val('0.00');
                            }
                        });
                    }
                });

                // H. LIVE MATH: Payable - Cut = Amount Auto-fill + Loan Preview
                $('#m_payable_salary, #m_salary_cut_amount').on('input', function() {
                    if ($('#toggle_old_salary').is(':checked')) {
                        let payable = parseFloat($('#m_payable_salary').val()) || 0;
                        let cut = parseFloat($('#m_salary_cut_amount').val()) || 0;
                        let finalAmount = Math.max(0, payable - cut);

                        $('#m_amount').val(finalAmount);
                        convertToWords(finalAmount);
                        updateLiveLoanMath();
                    }
                });

                // I. LIVE MATH: Main Amount Input
                $('#m_amount').on('input', function() {
                    let amount = parseFloat($(this).val()) || 0;
                    
                    // Advance Modal Preview
                    let remaining = parseFloat($('#advRemaining').attr('data-val')) || 0;
                    $('#advToday').text('₹' + amount.toFixed(2));
                    $('#advProjected').text('₹' + (remaining + amount).toFixed(2));

                    // Loan Issuance Live Preview
                    updateLiveLoanMath();
                });
                
                $('#voucherForm').off('submit').on('submit', function(e) {
                    e.preventDefault();
                    let narrationText = $('#m_narration').val().trim();
                    if (narrationText.length < 300) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Narration Too Short',
                            text: `Minimum 300 characters are required.`
                        });
                        return;
                    }

                    let id = $('#v_id').val();
                    let url = id ? `/api/v1/debit_vouchers/${id}` : '/api/v1/debit_vouchers';
                    let method = id ? 'PUT' : 'POST';

                    let formData = $(this).serializeArray();
                    formData.push({
                        name: 'company_id',
                        value: $('#hidden_company_id').val()
                    });
                    formData.push({
                        name: 'branch_id',
                        value: $('#hidden_branch_id').val()
                    });

                    let btn = $('#saveBtn');
                    btn.prop('disabled', true).html(
                        '<span class="spinner-border spinner-border-sm"></span> Saving...');

                    $.ajax({
                        url: url,
                        type: method,
                        data: $.param(formData),
                        success: function(res) {
                            $('#voucherModal').modal('hide');
                            Swal.fire('Success', res.message, 'success');
                            table.ajax.reload(null, false);
                        },
                        error: function(err) {
                            Swal.fire('Error', err.responseJSON?.message || 'Something went wrong',
                                'error');
                        },
                        complete: function() {
                            btn.prop('disabled', false).html('Save Voucher');
                        }
                    });
                });

                $('#m_dv_no').on('keyup change', debounce(function() {
                    checkDvNo();
                }, 300));
            });

           let childLedgerCounter = 1; // Counter for numbering child ledgers

            window.openQuickLedgerModal = function() {
                $('#quickLedgerForm')[0].reset();
                $('#addPhaseToggle').prop('checked', false).trigger('change');
                
                // Reset Child Rows
                $('#childLedgerRowsContainer').empty();
                childLedgerCounter = 1;

                let token = localStorage.getItem('token') || sessionStorage.getItem('token');
                $.ajax({
                    url: '/api/v1/ledgers/generate-code',
                    type: 'GET',
                    headers: token ? { 'Authorization': 'Bearer ' + token } : {},
                    success: function(res) {
                        $('#f_code_input').val(res.code);
                        addChildLedgerRow(); // Generate pehli blank row
                    }
                });

                $('#quickLedgerSaveBtn').text('Save Complete Ledger');
                $('#quickLedgerModal').modal('show');
            };

            // 🔥 NAYA: Dynamic Child Row Generator
            window.addChildLedgerRow = function(id = '', name = '', code = '', status = 'active') {
                let parentCode = $('#f_code_input').val();
                let displayCode = code ? code : `${parentCode}-${childLedgerCounter}`;
                childLedgerCounter++;

                let statusSelect = `
                    <select class="form-select form-select-sm cl-status">
                        <option value="active" ${status.toLowerCase() === 'active' ? 'selected' : ''}>Active</option>
                        <option value="inactive" ${status.toLowerCase() === 'inactive' ? 'selected' : ''}>Inactive</option>
                        <option value="pending" ${status.toLowerCase() === 'pending' ? 'selected' : ''}>Pending</option>
                    </select>`;

                let rowHtml = `
                    <div class="p-2 border rounded mb-2 child-ledger-row bg-white shadow-sm">
                        <div class="row g-2 align-items-center">
                            <input type="hidden" class="cl-id" value="${id}">
                            <div class="col-12 col-md-5 mb-2 mb-md-0">
                                <input type="text" class="form-control form-control-sm cl-name" placeholder="Specific Ledger Name" value="${name}" required>
                            </div>
                            <div class="col-7 col-md-3">
                                <input type="text" class="form-control form-control-sm text-uppercase cl-code bg-light" placeholder="CODE" value="${displayCode}" required readonly>
                            </div>
                            <div class="col-3 col-md-3">${statusSelect}</div>
                            <div class="col-2 col-md-1 text-end">
                                <button type="button" class="btn btn-danger btn-sm w-100" onclick="$(this).closest('.child-ledger-row').remove()"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                    </div>`;
                
                $('#childLedgerRowsContainer').append(rowHtml);
            };

            $('#addPhaseToggle').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.phase-section').fadeIn();
                } else {
                    $('.phase-section').fadeOut();
                    $('#phase_search_input, #company_display_input, #hidden_phase_id, #hidden_ledger_company_id').val(
                        '');
                }
            });

            let phaseSearchTimeout;
            $('#phase_search_input').on('keyup', function() {
                let query = $(this).val();
                let suggestionsBox = $('#phase_suggestions');
                clearTimeout(phaseSearchTimeout);

                if (query.length >= 3) {
                    phaseSearchTimeout = setTimeout(function() {
                        $.get('/api/v1/phases/search-dynamic-list?q=' + query, function(res) {
                            suggestionsBox.empty();
                            if (res.length > 0) {
                                res.forEach(item => {
                                    suggestionsBox.append(`
                                        <li class="list-group-item list-group-item-action cursor-pointer phase-option" 
                                            data-id="${item.id}" data-name="${item.name}" 
                                            data-company-id="${item.company_id}" data-company-name="${item.company_name}">
                                            <strong>${item.name}</strong> <br>
                                            <small class="text-muted">(${item.company_name})</small>
                                        </li>
                                    `);
                                });
                                suggestionsBox.show();
                            } else {
                                suggestionsBox.html(
                                        '<li class="list-group-item text-danger">No phases found</li>')
                                    .show();
                            }
                        });
                    }, 400);
                } else {
                    suggestionsBox.hide();
                }
            });

            $(document).on('click', '.phase-option', function() {
                $('#phase_search_input').val($(this).data('name'));
                $('#hidden_phase_id').val($(this).data('id'));
                $('#company_display_input').val($(this).data('company-name'));
                $('#hidden_ledger_company_id').val($(this).data('company-id'));
                $('#phase_suggestions').hide();
            });

            $(document).on('click', function(e) {
                if (!$(e.target).closest('.phase-section').length) {
                    $('#phase_suggestions').hide();
                }
            });

           $('#quickLedgerForm').off('submit').on('submit', function(e) {
                e.preventDefault();
                
                // Child ledgers ka array banayein
                let childLedgersList = [];
                $('.child-ledger-row').each(function() {
                    let cName = $(this).find('.cl-name').val().trim(),
                        cCode = $(this).find('.cl-code').val().trim(),
                        cStatus = $(this).find('.cl-status').val(),
                        cId = $(this).find('.cl-id').val();

                    if (cName && cCode) {
                        childLedgersList.push({ id: cId, name: cName, code: cCode, status: cStatus });
                    }
                });

                if (childLedgersList.length === 0) {
                    Swal.fire('Warning', 'Please add at least one specific child ledger!', 'warning');
                    return;
                }

                let formData = $(this).serializeArray();
                formData.push({
                    name: 'child_ledgers',
                    value: JSON.stringify(childLedgersList)
                });

                let btn = $('#quickLedgerSaveBtn');
                let originalText = btn.text();
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Processing...');

                let token = localStorage.getItem('token') || sessionStorage.getItem('token');

                $.ajax({
                    url: '/api/v1/ledgers',
                    type: 'POST',
                    data: formData,
                    headers: token ? { 'Authorization': 'Bearer ' + token } : {},
                    success: function(res) {
                        Swal.fire('Success', res.message, 'success');
                        $('#quickLedgerModal').modal('hide');

                        if (res.data) {
                            let optVal = `${res.data.ledger_name} (${res.data.ledger_code})`;
                            $('#ledgerList').append(`<option value="${optVal}">`);
                            $('#m_head_of_account').val(optVal).trigger('change');
                        }
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON?.message || 'Error adding ledger', 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).text(originalText);
                    }
                });
            });
            window.openAdvanceModal = function() {
                let paidTo = $('#m_paid_to').val();
                let todayAmount = parseFloat($('#m_amount').val()) || 0;

                $('#advHistoryTable').html(
                    '<tr><td colspan="3" class="text-center"><span class="spinner-border spinner-border-sm text-info"></span> Loading history...</td></tr>'
                );
                $('#advanceHistoryModal').modal('show');

                $.ajax({
                    url: '/api/v1/debit_vouchers/get-advance-history?q=' + encodeURIComponent(paidTo),
                    type: 'GET',
                    success: function(res) {
                        if (res.status === 'success') {
                            let d = res.data;
                            let remaining = parseFloat(d.remaining_amount) || 0;

                            $('#advTotal').text('₹' + (d.total_amount || 0));
                            $('#advRepaid').text('₹' + (d.paid_amount || 0));
                            $('#advRemaining').text('₹' + remaining).attr('data-val', remaining);

                            $('#advToday').text('₹' + todayAmount);
                            $('#advProjected').text('₹' + (remaining + todayAmount));

                            if (d.repayments && d.repayments.length > 0) {
                                let rows = '';
                                d.repayments.forEach(r => {
                                    rows += `<tr>
                                    <td><span class="badge bg-secondary">${r.month}</span></td>
                                    <td>${r.date}</td>
                                    <td class="text-end text-success fw-bold">₹${parseFloat(r.amount).toFixed(2)}</td>
                                </tr>`;
                                });
                                $('#advHistoryTable').html(rows);
                            } else {
                                $('#advHistoryTable').html(
                                    '<tr><td colspan="3" class="text-center text-muted"><i class="fas fa-info-circle"></i> No repayment history found.</td></tr>'
                                );
                            }
                        }
                    }
                });
            }

            // 🔥 FIX: Modal opening logic handles Select2 directly without conflicts
            window.openAddModal = function() {
                $('#voucherForm')[0].reset();
                $('#v_id').val('');
                $('#hidden_company_id, #hidden_branch_id').val('');

                $('#modalTitle').html('<i class="fas fa-plus-circle me-2"></i>Add Debit Voucher');
                $('#m_voucher_date').val(new Date().toISOString().split('T')[0]);
                $('#char_count').text('0').removeClass('text-success').addClass('text-danger');
              $('#bankTransferSection, #chequeSection, #upiSection, #khesraSection').hide();
                $('#dv_no_error, #dv_no_success').hide();
                // Reset New Loan & Salary Toggles/Fields
                $('#employeeLoanSection, #salaryPaymentSection').hide();
                $('#m_payable_salary, #m_salary_cut_amount, #m_salary_month, #def_salary_month').val('');
                $('#toggle_employee_loan, #toggle_old_salary').prop('checked', false);
                
                // Naya Child Ledger field hide aur reset karein
                $('#childLedgerSection').hide().data('fetched-code', '');
                $('#m_tbl_ledger_id').html('<option value="">Select Ledger...</option>').val('').trigger('change.select2').prop('required', false);
                $('#m_branch_id, #m_dv_no, #m_voucher_date, #m_head_of_account, #m_paid_to, #btnQuickAddLedger').prop('disabled', true);

                let hasBranch = (u_branch_id !== '' && u_branch_id !== 'null' && u_branch_id !== null && u_branch_id !== '0');
                let isMasterCompany = (u_company_id === '1');

                if (hasBranch) {
                    $('#m_company_id').val(u_company_id).trigger('change.select2').prop('disabled', true);
                    $('#hidden_company_id').val(u_company_id);

                    $('#m_branch_id').html(`<option value="${u_branch_id}">${u_branch_name}</option>`).val(u_branch_id).prop('disabled', true);
                    $('#hidden_branch_id').val(u_branch_id);

                    $('#m_dv_no, #m_voucher_date, #m_head_of_account, #m_paid_to, #btnQuickAddLedger').prop('disabled', false);
                    fetchNextDvNo();
                    fetchSignatories(u_company_id, u_branch_id);
                } else if (isMasterCompany || u_is_executive) {
                    $('#m_company_id').val('').trigger('change.select2').prop('disabled', false);
                    $('#m_branch_id').html('<option value="">Select Branch...</option>').prop('disabled', true);
                } else {
                    $('#m_company_id').val(u_company_id).trigger('change.select2').prop('disabled', true);
                    $('#hidden_company_id').val(u_company_id);

                    $.get(`/api/v1/debit_vouchers/search-branches?q=&company_id=${u_company_id}`, function(res) {
                        let options = `<option value="HO" data-id="HO">Head Office (${u_company_name})</option>`;
                        if (res.data) {
                            res.data.forEach(b => {
                                options += `<option value="${b.id}" data-id="${b.id}">${b.branch_name}</option>`;
                            });
                        }
                        $('#m_branch_id').html(options).prop('disabled', false);
                    });
                }

                $('#voucherModal').modal('show');
            }

            window.fetchNextDvNo = function() {
                let compId = $('#hidden_company_id').val();
                let branchId = $('#hidden_branch_id').val() || 'HO';

                if (!compId) return;

                $.ajax({
                    url: `/api/v1/get-next-dv-no?company_id=${compId}&branch_id=${branchId}`,
                    type: 'GET',
                    success: function(res) {
                        $('#m_dv_no').val(res.next_dv);
                        checkDvNo();
                    }
                });
            }

            window.checkDvNo = function() {
                let dvNo = $('#m_dv_no').val();
                let compId = $('#hidden_company_id').val();
                let branchId = $('#hidden_branch_id').val() || 'HO';
                let v_id = $('#v_id').val();

                $('#dv_no_error, #dv_no_success').hide();

                if (dvNo && dvNo.length > 0 && compId) {
                    $.ajax({
                        url: `/api/v1/check-dv-no?dv_no=${dvNo}&company_id=${compId}&branch_id=${branchId}&exclude_id=${v_id}`,
                        type: 'GET',
                        success: function(res) {
                            if (res.exists) {
                                $('#dv_no_error').show();
                                $('#saveBtn').prop('disabled', true);
                            } else {
                                $('#dv_no_success').show();
                                $('#saveBtn').prop('disabled', false);
                            }
                        }
                    });
                }
            }

            window.editVoucher = function(id) {
                $.ajax({
                    url: `/api/v1/debit_vouchers/${id}`,
                    type: 'GET',
                    success: function(res) {
                        let data = res.data;
                        $('#v_id').val(data.id);
                        $('#m_dv_no').val(data.dv_no);
                        $('#m_voucher_date').val(data.voucher_date);

                        $('#hidden_company_id').val(data.company_id);
                        
                        // 🔥 FIX: Company set ki aur branch manual load kar li bina loop fasaye
                        if ($(`#m_company_id option[value='${data.company_id}']`).length === 0) {
                            $('#m_company_id').append(`<option value="${data.company_id}">${data.company ? data.company.company_name : ''}</option>`);
                        }
                        $('#m_company_id').val(data.company_id).trigger('change.select2');

                        $.get(`/api/v1/debit_vouchers/search-branches?q=&company_id=${data.company_id}`, function(branchRes) {
                            let compName = data.company ? data.company.company_name : 'Head Office';
                            let options = `<option value="HO" data-id="HO">Head Office (${compName})</option>`;
                            if (branchRes.data) {
                                branchRes.data.forEach(b => {
                                    options += `<option value="${b.id}" data-id="${b.id}">${b.branch_name}</option>`;
                                });
                            }
                            $('#m_branch_id').html(options).prop('disabled', false);
                            
                            let branchVal = data.branch_id || 'HO';
                            $('#hidden_branch_id').val(branchVal);
                            $('#m_branch_id').val(branchVal);
                            
                            $('#m_dv_no, #m_voucher_date, #m_head_of_account, #m_paid_to, #btnQuickAddLedger').prop('disabled', false);
                        });

                        $('#m_head_of_account').val(data.head_of_account);
                        $('#m_paid_to').val(data.paid_to);
                        $('#m_amount').val(data.amount);
                        $('#m_payment_mode').val(data.payment_mode);
                        
                        fetchSignatories(data.company_id, data.branch_id || 'HO', data.approved_by, data.authorized_signatory);

                        // Banks Fields
                        $('#bt_bank_name').val(data.bank_name);
                        $('#bt_account_no').val(data.account_no);
                        $('#bt_ifsc_code').val(data.ifsc_code);
                        $('#bt_branch').val(data.bank_branch);
                        $('#bt_account_type').val(data.account_type);

                        if (data.payment_mode === 'Bank Transfer') {
                            $('#bt_sender_bank').val(data.sender_bank);
                            $('#bt_type').val(data.type);
                            $('#bt_transaction_id').val(data.transaction_id);
                            $('#bt_bank_date').val(data.bank_date);
                        } else if (data.payment_mode === 'UPI') {
                            $('#upi_transaction_id').val(data.pay_upi);
                            $('#upi_bank_date').val(data.bank_date);
                        } else if (data.payment_mode === 'Cheque') {
                            $('#cq_bank_name').val(data.bank_name);
                            $('#cq_bank_date').val(data.bank_date);
                            $('#cq_transaction_id').val(data.transaction_id);
                        }

                        if (data.khesra_no) {
                            $('#khesraSection').show();
                            $('#m_khesra_no').html(
                                `<option value="${data.khesra_no}">${data.khesra_no}</option>`).val(data
                                .khesra_no);
                        } else {
                            $('#khesraSection').hide();
                        }

                        $('#m_narration').val(data.narration).trigger('input');
                        togglePaymentFields();
                        convertToWords(data.amount);

                        $('#modalTitle').html('<i class="fas fa-edit me-2"></i>Edit Debit Voucher');
                        $('#voucherModal').modal('show');
                    }
                });
            }

            window.actionVoucher = function(id, actionType) {
                let textMap = {
                    'cancel': 'cancel this voucher?',
                    'restore': 'restore this deleted voucher?',
                    'delete': 'delete this voucher?'
                };

                let method = actionType === 'delete' ? 'DELETE' : 'POST';
                let url = actionType === 'delete' ? `/api/v1/debit_vouchers/${id}` :
                    `/api/v1/debit_vouchers/${id}/${actionType}`;

                Swal.fire({
                    title: 'Are you sure?',
                    text: `Do you want to ${textMap[actionType]}`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: `Yes, ${actionType} it!`
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: url,
                            type: method,
                            success: function(res) {
                                Swal.fire('Success!', res.message, 'success');
                                table.ajax.reload(null, false);
                            },
                            error: function(err) {
                                Swal.fire('Error', err.responseJSON?.message || 'Action failed',
                                    'error');
                            }
                        });
                    }
                });
            }

            window.renderMobileCards = function(data) {
                $('#mobileLoader').hide();
                let html = '';
                if (!data || data.length === 0) {
                    html = '<div class="text-center p-4 bg-white rounded shadow-sm">No vouchers found.</div>';
                } else {
                    data.forEach(row => {
                        let statusStr = row.status ? row.status.toLowerCase() : '';
                        let isDeleted = row.deleted_at !== null;
                        let statusBadge = '';

                        if (statusStr === 'approved') statusBadge =
                            `<span class="badge bg-success-subtle text-success border border-success"><i class="fas fa-check-circle"></i> Approved</span>`;
                        else if (statusStr === 'rejected') statusBadge =
                            `<span class="badge bg-danger-subtle text-danger border border-danger"><i class="fas fa-times-circle"></i> Rejected</span>`;
                        else if (statusStr === 'cancelled') statusBadge =
                            `<span class="badge bg-secondary-subtle text-secondary border border-secondary"><i class="fas fa-ban"></i> Cancelled</span>`;
                        else statusBadge =
                            `<span class="badge bg-warning-subtle text-warning border border-warning"><i class="fas fa-clock"></i> Pending</span>`;

                        let buttons = `<div class="d-flex gap-1">`;

                        buttons +=
                            `<a href="/${currentPortal}/debit_vouchers/print/${row.id}?mode=view" target="_blank" class="btn btn-sm btn-light border text-info"><i class="fas fa-eye"></i></a>`;
                        if (hasPerm('print')) buttons +=
                            `<a href="/${currentPortal}/debit_vouchers/print/${row.id}?mode=print" target="_blank" class="btn btn-sm btn-light border text-dark"><i class="fas fa-print"></i></a>`;

                        if (isDeleted) {
                            if (hasPerm('restore')) buttons +=
                                `<button onclick="actionVoucher(${row.id}, 'restore')" class="btn btn-sm btn-light border text-success"><i class="fas fa-undo"></i></button>`;
                        } else {
                            if (hasPerm('edit')) buttons +=
                                `<button onclick="editVoucher(${row.id})" class="btn btn-sm btn-light border text-primary"><i class="fas fa-edit"></i></button>`;

                            if (statusStr !== 'rejected' && statusStr !== 'cancelled' && hasPerm('cancel')) {
                                buttons +=
                                    `<button onclick="actionVoucher(${row.id}, 'cancel')" class="btn btn-sm btn-light border text-warning"><i class="fas fa-ban"></i></button>`;
                            }
                            if (hasPerm('delete')) buttons +=
                                `<button onclick="actionVoucher(${row.id}, 'delete')" class="btn btn-sm btn-light border text-danger"><i class="fas fa-trash"></i></button>`;
                        }
                        buttons += `</div>`;

                        html += `
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-1">DV NO. - ${row.dv_no}</span>
                                    <h6 class="fw-bold mb-0">${row.head_of_account}</h6>
                                </div>
                                <div class="text-end">
                                    <h6 class="fw-bold text-dark mb-0">₹${row.amount || 0}</h6>
                                    <small class="badge bg-light text-secondary border">${row.payment_mode}</small>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <small class="text-muted"><i class="far fa-calendar-alt me-1"></i> ${row.voucher_date} <br> ${statusBadge}</small>
                                ${buttons}
                            </div>
                        </div>
                    </div>`;
                    });
                }
                $('#mobileCardsContainer').html(html);
            }

            $('#customSearch').on('keyup', function() {
                table.search(this.value).draw();
            });
            $('#btnExportExcel').on('click', function() {
                table.button('.buttons-excel').trigger();
            });

           

            window.fetchReceiverBankDetails = function(memberId) {
                $.ajax({
                    url: `/api/v1/get-member-bank?member_id=${memberId}`,
                    type: 'GET',
                    success: function(res) {
                        if (res.status === 'success' && res.data) {
                            $('#bt_bank_name').val(res.data.bank_name);
                            $('#bt_account_no').val(res.data.account_no);
                            $('#bt_ifsc_code').val(res.data.ifsc_code);
                            $('#bt_branch').val(res.data.branch);
                            $('#bt_account_type').val(res.data.account_type);
                        } else {
                            clearBankDetails();
                        }
                    },
                    error: function() {
                        clearBankDetails();
                    }
                });
            }

            window.clearBankDetails = function() {
                $('#bt_bank_name, #bt_account_no, #bt_ifsc_code, #bt_branch, #bt_account_type').val('');
            }

            window.fetchSenderBank = function() {
                $.ajax({
                    url: '/api/v1/get-sender-bank',
                    type: 'GET',
                    success: function(res) {
                        if (res.status === 'success') {
                            let options = '';
                            res.data.forEach(item => {
                                options +=
                                    `<option value="${item.display_name}" data-acc="${item.full_account_no}">`;
                            });
                            $('#senderBankList').html(options);
                        }
                    }
                });
            }

            window.togglePaymentFields = function() {
                let mode = $('#m_payment_mode').val();
                $('#bankTransferSection, #chequeSection, #upiSection').hide();
                $('#bankTransferSection input, #bankTransferSection select, #chequeSection input, #upiSection input').prop(
                    'disabled', true);

                if (mode === 'Bank Transfer') {
                    $('#bankTransferSection').show();
                    $('#bankTransferSection input, #bankTransferSection select').prop('disabled', false);
                    fetchSenderBank();
                } else if (mode === 'Cheque') {
                    $('#chequeSection').show();
                    $('#chequeSection input').prop('disabled', false);
                } else if (mode === 'UPI') {
                    $('#upiSection').show();
                    $('#upiSection input').prop('disabled', false);
                }
            }

            window.convertToWords = function(amount) {
                if (!amount || amount == 0) {
                    $('#m_amount_words').val("");
                    return;
                }
                const a = ['', 'One ', 'Two ', 'Three ', 'Four ', 'Five ', 'Six ', 'Seven ', 'Eight ', 'Nine ', 'Ten ',
                    'Eleven ', 'Twelve ', 'Thirteen ', 'Fourteen ', 'Fifteen ', 'Sixteen ', 'Seventeen ', 'Eighteen ',
                    'Nineteen '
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
                    str += (n[5] != 0) ? ((str != '') ? 'and ' : '') + (a[Number(n[5])] || b[n[5][0]] + ' ' + a[n[5][
                            1]]) :
                        '';
                    return str + 'Rupees Only';
                };
                $('#m_amount_words').val(inWords(Math.floor(amount)));
            }
        </script>
        <style>
            body {
                -webkit-user-select: none;
                -moz-user-select: none;
                -ms-user-select: none;
                user-select: none;
            }

            .dataTables_paginate .pagination .page-item.active .page-link {
                background-color: var(--brand-primary);
                border-color: var(--brand-primary);
            }

            .table thead th {
                font-size: 12px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #718096;
                padding: 12px 10px;
            }

            .table tbody td {
                font-size: 13.5px;
                color: #2D3748;
                padding: 12px 10px;
                border-bottom: 1px solid #F1F5F9;
            }

            div.dataTables_length select {
                width: 70px;
                display: inline-block;
            }
        </style>
    @endpush