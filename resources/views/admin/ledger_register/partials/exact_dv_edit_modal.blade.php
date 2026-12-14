@php
    $prefix = $prefix ?? 'dv_';
@endphp

<!-- Select2 CSS for Exact Debit Voucher Edit Modal -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .dv-select2-wrap {
        position: relative;
    }

    #voucherModal .select2-container,
    #quickLedgerModal .select2-container {
        width: 100% !important;
        max-width: 100% !important;
    }

    #voucherModal .select2-container .select2-selection--single,
    #quickLedgerModal .select2-container .select2-selection--single {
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
        z-index: 1085 !important;
        border-color: #cbd5e1;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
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

    @media (max-width: 767.98px) {
        #voucherModal .modal-body {
            padding: 12px !important;
        }
    }
</style>

<!-- EXACT DEBIT VOUCHER ADD / EDIT MODAL (100% Synced with Debit Vouchers Module) -->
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

                        <!-- Select2 for Company -->
                        <div class="col-12 col-md-6 dv-select2-wrap">
                            <label class="small fw-bold text-secondary mb-1">Select Company *</label>
                            <select class="form-select select2-company" id="m_company_id" name="company_id"
                                style="width: 100%;" required>
                                <option value="">Select Company...</option>
                            </select>
                            <input type="hidden" id="hidden_company_id">
                        </div>

                        <!-- Select for Branch -->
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
                                name="dv_no" disabled>
                            <small id="dv_no_error" class="text-danger fw-bold mt-1" style="display:none;"><i
                                    class="fas fa-times-circle"></i> Already Taken</small>
                            <small id="dv_no_success" class="text-success fw-bold mt-1" style="display:none;"><i
                                    class="fas fa-check-circle"></i> Available</small>
                        </div>

                        <div class="col-6 col-md-3">
                            <label class="small fw-bold text-secondary mb-1">Date *</label>
                            <input type="date" class="form-control" id="m_voucher_date" name="voucher_date" required
                                disabled>
                        </div>

                        <!-- Parent Head of Account (Select2 with 200ms Debounce) -->
                        <div class="col-12 col-md-6 dv-select2-wrap">
                            <label class="small fw-bold text-secondary mb-1">Head of Account *</label>
                            <div class="d-flex gap-1 align-items-center">
                                <div class="flex-grow-1 position-relative" style="min-width: 0;">
                                    <select class="form-select select2-head-account" id="m_head_of_account"
                                        name="head_of_account" style="width: 100%;" disabled required>
                                        <option value="">Select Head of Account...</option>
                                    </select>
                                </div>
                                <button type="button" class="btn btn-primary shadow-none flex-shrink-0"
                                    id="btnQuickAddLedger" onclick="openQuickLedgerModal()"
                                    style="display: none; height: 38px;" disabled title="Add New Master & Ledgers">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <div id="hoaDescriptionBox" class="dv-ledger-desc-box" style="display: none;"></div>
                        </div>

                        <!-- Child Ledger Selection (Select2) -->
                        <div class="col-12 col-md-6 dv-select2-wrap" id="childLedgerSection" style="display: none;">
                            <label class="small fw-bold text-info mb-1">Select Specific Ledger *</label>
                            <select class="form-select select2-child-ledger" id="m_tbl_ledger_id" name="tbl_ledger_id"
                                style="width: 100%;" required>
                                <option value="">Select Ledger...</option>
                            </select>
                            <div id="childLedgerDescriptionBox" class="dv-ledger-desc-box child-desc"
                                style="display: none;"></div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="small fw-bold text-secondary mb-1">Paid To *</label>
                            <div class="input-group">
                                <input list="paidToList" class="form-control" id="m_paid_to" name="paid_to"
                                    placeholder="Search Name..." autocomplete="off" disabled required>
                                <button type="button" class="btn btn-primary shadow-none"
                                    id="btnQuickRegisterPaidTo" onclick="openQuickRegisterModal()"
                                    style="display: none;" disabled title="Quick Register Person / Entity">
                                    <i class="fas fa-plus"></i>
                                </button>
                                <button type="button" class="btn btn-info text-white fw-bold px-3 shadow-none"
                                    id="btnViewAdvance" style="display: none;" onclick="openAdvanceModal()"
                                    title="View Advance History">
                                    <i class="fas fa-wallet"></i>
                                    <span class="d-none d-sm-inline ms-1">Advance</span>
                                </button>
                            </div>
                            <datalist id="paidToList"></datalist>
                        </div>

                        <!-- ROLE TREATMENT SELECTOR -->
                        <div id="treatedAsSection" class="col-12 mt-1" style="display: none;">
                            <div class="p-2 px-3 bg-light border rounded-3">
                                <label class="small fw-bold text-secondary d-block mb-2">
                                    <i class="fas fa-user-tag text-primary me-1"></i> This person should be treated
                                    as:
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

                        <!-- LANDOWNER & AGENT KHESRA PAYMENT SECTION -->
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

                        <!-- VENDOR RUNNING BILL & PARTIAL PAYMENT SECTION -->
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
                                    <label class="small fw-bold text-dark">New Bill / Payable Amount (₹) <span
                                            class="text-muted fw-normal">(Optional)</span></label>
                                    <input type="number" step="0.01" min="0"
                                        class="form-control form-control-sm border-warning" id="m_vendor_new_bill"
                                        name="vendor_new_bill_amount" placeholder="Enter new bill amount if any">
                                </div>
                                <div class="col-12 col-md-6">
                                    <small class="text-muted d-block" style="font-size: 11px;">
                                        <i class="fas fa-info-circle text-warning me-1"></i>
                                        Naya bill aaya ho toh yahan dalein. Sirf purana baki chuka rahe hain toh khali
                                        chhodein.
                                    </small>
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

                        <!-- MEMBER COMMISSION / ADVANCE / SITE VISIT / TDS SECTION -->
                        <div id="memberPaymentSection"
                            class="col-12 mb-1 bg-light p-3 rounded-3 border border-success" style="display: none;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <h6 class="fw-bold text-success mb-0" id="memberSectionTitle">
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
                                    style="display: none;">
                                    Site Visit (No TDS)
                                </span>
                                <span class="badge bg-warning text-dark fw-bold" id="memberTdsBadge"
                                    style="display: none;">
                                    TDS Payment
                                </span>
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
                                    <label class="small fw-bold text-danger">Advance Cut (₹) <span
                                            class="text-muted fw-normal">(No TDS)</span></label>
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

                        <!-- UNIFIED EMPLOYEE PAYMENT SECTION (Salary | Advance/Loan | Incentive) -->
                        <div id="employeePaymentSection"
                            class="col-12 mb-2 bg-light p-3 rounded-3 border border-primary" style="display: none;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <h6 class="fw-bold text-primary mb-0">
                                    <i class="fas fa-user-tie me-1"></i> Employee Payment
                                </h6>
                                <div class="btn-group btn-group-sm" role="group" id="empModeToggleGroup">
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
                                    <label class="small fw-bold text-dark">New Incentive Amount (₹) <span
                                            class="text-muted fw-normal">(Optional)</span></label>
                                    <input type="number" step="0.01" min="0"
                                        class="form-control form-control-sm border-success" id="m_emp_new_incentive"
                                        name="employee_new_incentive_amount" placeholder="Enter new incentive if any">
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

                        <div class="col-12">
                            <label class="small fw-bold text-secondary mb-1">Payment Mode</label>
                            <select class="form-select border-primary fw-bold" id="m_payment_mode"
                                name="payment_mode" onchange="togglePaymentFields()">
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>

                        <div id="bankTransferSection" style="display: none;"
                            class="col-12 mt-2 bg-info-subtle p-3 rounded-3 border border-info">
                            <h6 class="fw-bold text-primary mb-2"><i class="fas fa-university me-1"></i>
                                Receiver's Bank Details</h6>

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

                        <div class="col-12 col-md-6 secured-item" data-permission="{{ $prefix }}appr_by">
                            <label class="small fw-bold text-secondary mb-1">Approved By *</label>
                            <select class="form-select" id="m_approved_by" name="approved_by" required>
                                <option value="">Select Approver...</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6 secured-item" data-permission="{{ $prefix }}auth_sign">
                            <label class="small fw-bold text-secondary mb-1">Authorized Signatory *</label>
                            <select class="form-select" id="m_authorized_signatory" name="authorized_signatory"
                                required>
                                <option value="">Select Signatory...</option>
                            </select>
                        </div>

                        <div class="col-12 mt-2">
                            <label class="small fw-bold text-secondary mb-1 d-block">
                                <i class="fas fa-paperclip me-1"></i> Attach Proof (Optional - Image, PDF, DOCX, XLSX)
                            </label>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold"
                                    onclick="jQuery('#m_proofs').click()" title="Choose Files">
                                    <i class="fas fa-folder-open"></i>
                                    <span class="d-none d-sm-inline ms-1">Choose Files</span>
                                </button>
                                <input type="file" class="d-none" id="m_proofs" multiple
                                    accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.csv">

                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold"
                                    onclick="openDirectCameraModal()" title="Take Photo">
                                    <i class="fas fa-camera"></i>
                                    <span class="d-none d-sm-inline ms-1">Take Photo</span>
                                </button>
                                <input type="file" class="d-none" id="m_proof_camera" accept="image/*"
                                    capture="environment">

                                <small class="text-muted" style="font-size: 11px;">
                                    Multiple files &amp; camera shots allowed.
                                </small>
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

<!-- DIRECT LIVE CAMERA MODAL -->
<div class="modal fade" id="dvCameraModal" tabindex="-1" data-bs-backdrop="static" style="z-index: 1065;">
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
                    onclick="switchDirectCamera()" title="Switch Camera">
                    <i class="fas fa-sync-alt"></i>
                    <span class="d-none d-sm-inline ms-1">Switch</span>
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-secondary" onclick="closeDirectCameraModal()"
                        title="Cancel">
                        <i class="fas fa-times d-sm-none"></i>
                        <span class="d-none d-sm-inline">Cancel</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-success fw-bold px-3"
                        onclick="captureDirectCameraPhoto()" title="Capture Photo">
                        <i class="fas fa-camera"></i>
                        <span class="d-none d-sm-inline ms-1">Capture</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- QUICK ADD / EDIT LEDGER MODAL -->
<div class="modal fade" id="quickLedgerModal" data-bs-backdrop="static" tabindex="-1" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-light border-bottom">
                <h5 class="modal-title fw-bold" style="color: var(--sidebar-bg, #0f172a);">
                    <i class="fas fa-sitemap me-2 text-primary"></i>Add Head of Account &amp; Ledgers
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <form id="quickLedgerForm">
                    @csrf
                    <input type="hidden" id="ql_edit_id" value="">
                    <div class="row g-3 mb-4 border-bottom pb-4">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold text-secondary">Select Company <span
                                    class="text-danger">*</span></label>
                            <select name="company_id" id="ql_company_id" class="form-select" required>
                                <option value="">-- Select Company --</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold text-secondary">Select Branch</label>
                            <select name="branch_id" id="ql_branch_id" class="form-select">
                                <option value="">Head Office (Whole Company)</option>
                            </select>
                        </div>

                        <div class="col-12 mt-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="addPhaseToggle"
                                    name="add_phase_toggle" value="1">
                                <label class="form-check-label fw-semibold text-primary" for="addPhaseToggle">Enable
                                    Specific Phase</label>
                            </div>
                        </div>

                        <div class="col-12 col-md-6 phase-section" style="display: none; position: relative;">
                            <label class="form-label small fw-bold text-secondary">Search Phase (Min 3 chars)</label>
                            <input type="text" id="phase_search_input" class="form-control"
                                placeholder="Type to search phase..." autocomplete="off">
                            <ul id="phase_suggestions" class="list-group position-absolute w-100 shadow-sm"
                                style="z-index: 1070; display: none; max-height: 200px; overflow-y: auto;"></ul>
                            <input type="hidden" name="phase_id" id="hidden_phase_id">
                        </div>

                        <div class="col-12 col-md-6 phase-section" style="display: none;">
                            <label class="form-label small fw-bold text-secondary">Phase Company</label>
                            <input type="text" id="company_display_input" class="form-control bg-light" readonly
                                placeholder="Auto-filled">
                            <input type="hidden" id="hidden_ledger_company_id">
                        </div>

                        <div class="col-12 col-md-5">
                            <label class="form-label small fw-bold text-secondary">Head of Account Name <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="ledger_name" id="f_name_input" class="form-control"
                                placeholder="e.g. Indirect Expenses" required>
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label small fw-bold text-secondary">Head of Account Code <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="ledger_code" id="f_code_input" class="form-control bg-light"
                                required readonly>
                        </div>

                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-bold text-secondary">Status</label>
                            <select name="status" id="ql_status_input" class="form-select">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold text-secondary">Short Description (Head of
                                Account)</label>
                            <input type="text" name="description" id="ql_description_input"
                                class="form-control form-control-sm"
                                placeholder="e.g. Office kitchen, tea, snacks & staff food expenses">
                        </div>
                    </div>

                    <div class="mb-2 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-dark mb-0"><i class="fas fa-list-ul text-primary me-1"></i> Child
                            Ledgers</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold"
                            onclick="addChildLedgerRow()" title="Add Row">
                            <i class="fas fa-plus"></i>
                            <span class="d-none d-sm-inline ms-1">Add Row</span>
                        </button>
                    </div>
                    <div class="bg-light p-2 p-md-3 rounded-3 border">
                        <div id="childLedgerRowsContainer"></div>
                    </div>

                    <div class="col-12 text-end mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-light border px-4 me-2"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn text-white px-4 shadow-sm fw-semibold"
                            style="background-color: var(--brand-primary, #2563eb);" id="quickLedgerSaveBtn">Save
                            Complete Ledger</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- ADVANCE HISTORY MODAL -->
<div class="modal fade" id="advanceHistoryModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-info text-white border-bottom-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-wallet me-2"></i>Salary Advance History</h5>
                <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4 bg-light">
                <div class="row text-center mb-3 bg-white rounded-3 p-2 border mx-0">
                    <div class="col-4">
                        <h6 class="text-muted small mb-1">Total Taken</h6>
                        <h5 class="fw-bold text-dark mb-0" id="advTotal">₹0</h5>
                    </div>
                    <div class="col-4 border-start border-end">
                        <h6 class="text-muted small mb-1">Repaid</h6>
                        <h5 class="fw-bold text-success mb-0" id="advRepaid">₹0</h5>
                    </div>
                    <div class="col-4">
                        <h6 class="text-muted small mb-1">Remaining</h6>
                        <h5 class="fw-bold text-danger mb-0" id="advRemaining" data-val="0">₹0</h5>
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
                <div class="table-responsive" style="max-height: 220px; overflow-y: auto;">
                    <table class="table table-sm table-bordered table-striped align-middle mb-0 bg-white"
                        style="font-size: 12px;">
                        <thead class="table-dark sticky-top">
                            <tr>
                                <th>Month</th>
                                <th>Deducted On</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody id="advHistoryTable"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@includeIf('admin.debit_vouchers.partials.quick_register_paid_to')

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        (function($) {
            let dvPortal = window.location.pathname.split('/')[1] || 'admin';
            let u_company_id = "";
            let u_company_name = "";
            let u_branch_id = "";
            let u_branch_name = "";
            let u_member_id = "";
            let u_is_executive = false;
            let childLedgerCounter = 1;
            let receiverBanksCache = [];

            function getDvAuthToken() {
                return localStorage.getItem('admin_token') ||
                    localStorage.getItem('emp_token') ||
                    localStorage.getItem('token') ||
                    sessionStorage.getItem('token') ||
                    '';
            }

            function getDvAuthHeaders() {
                let t = getDvAuthToken();
                return t ? {
                    'Authorization': 'Bearer ' + t
                } : {};
            }

            function dvDebounce(func, delay = 300) {
                let timer;
                return function(...args) {
                    clearTimeout(timer);
                    timer = setTimeout(() => func.apply(this, args), delay);
                };
            }

            $(document).ready(function() {
                let $modalBodyParent = $('#voucherModal .modal-body');

                $('.select2-company').select2({
                    dropdownParent: $modalBodyParent,
                    placeholder: "Select Company...",
                    allowClear: true,
                    width: '100%'
                });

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
                    let tipW = $tip.outerWidth();
                    let tipH = $tip.outerHeight();
                    let winW = $(window).width();
                    let winH = $(window).height();
                    let left = e.clientX + pad;
                    let top = e.clientY + pad;
                    if (left + tipW > winW - 10) left = Math.max(10, e.clientX - tipW - pad);
                    if (top + tipH > winH - 10) top = Math.max(10, e.clientY - tipH - pad);
                    $tip.css({
                        left: left + 'px',
                        top: top + 'px'
                    });
                }

                function showLedgerHoverTooltip(desc, e) {
                    let text = (desc || '').trim();
                    if (!text) {
                        $('#dvLedgerHoverTooltip').hide();
                        return;
                    }
                    let $tip = $('#dvLedgerHoverTooltip');
                    $tip.html(
                        '<div class="fw-bold text-primary mb-1" style="font-size:11px; text-transform:uppercase; letter-spacing:0.4px;"><i class="fas fa-info-circle me-1"></i>Description</div><div></div>'
                    );
                    $tip.find('div:last').text(text);
                    $tip.show();
                    positionLedgerHoverTooltip(e);
                }

                $(document)
                    .on('mouseenter', '.select2-results__option', function(e) {
                        let desc = $(this).find('.dv-s2-opt').attr('data-desc') || '';
                        showLedgerHoverTooltip(desc, e);
                    })
                    .on('mousemove', '.select2-results__option', function(e) {
                        positionLedgerHoverTooltip(e);
                    })
                    .on('mouseleave', '.select2-results__option', function() {
                        $('#dvLedgerHoverTooltip').hide();
                    });

                $(document).on('select2:close select2:select', '#m_head_of_account, #m_tbl_ledger_id',
                    function() {
                        $('#dvLedgerHoverTooltip').hide();
                    });

                $('.select2-child-ledger').select2({
                    dropdownParent: $modalBodyParent,
                    placeholder: "Select Ledger...",
                    allowClear: true,
                    width: '100%',
                    templateResult: formatLedgerOptionWithDesc
                });

                $('.select2-head-account').select2({
                    dropdownParent: $modalBodyParent,
                    placeholder: "Select Head of Account...",
                    allowClear: true,
                    width: '100%',
                    minimumInputLength: 0,
                    templateResult: formatLedgerOptionWithDesc,
                    ajax: {
                        url: '/api/v1/debit_vouchers/search-ledgers',
                        dataType: 'json',
                        delay: 200,
                        headers: getDvAuthHeaders(),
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

                // Load Active Companies
                $.ajax({
                    url: '/api/v1/get-active-companies',
                    type: 'GET',
                    headers: getDvAuthHeaders(),
                    success: function(res) {
                        let opts = '<option value="">Select Company...</option>';
                        if (res.data) {
                            res.data.forEach(c => {
                                opts +=
                                    `<option value="${c.id}">${c.company_name}</option>`;
                            });
                        }
                        $('#m_company_id').html(opts);
                    }
                });

                // Fetch User Info for Signatories Scoping
                $.ajax({
                    url: `/api/v1/${dvPortal}/auth/me`,
                    type: 'GET',
                    headers: getDvAuthHeaders(),
                    success: function(res) {
                        if (res && res.data) {
                            let u = res.data;
                            u_company_id = u.company_id ? u.company_id.toString() : "1";
                            u_company_name = u.company_name || "";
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
                        }
                    }
                });

                // Context for Quick '+' Buttons
                $.ajax({
                    url: '/api/v1/context',
                    type: 'GET',
                    headers: getDvAuthHeaders(),
                    success: function(ctx) {
                        let roleLvl = (ctx.role_level || '').toLowerCase();
                        let canUseQuickAdd = Boolean(
                            ctx.is_god ||
                            ctx.is_privileged || ['admin', 'ceo', 'developer',
                                'delegated_admin',
                                'scoped_admin'
                            ].includes(roleLvl)
                        );
                        if (canUseQuickAdd) {
                            $('#btnQuickAddLedger, #btnQuickRegisterPaidTo').show();
                        } else {
                            $('#btnQuickAddLedger, #btnQuickRegisterPaidTo').hide();
                        }
                    }
                });

                // Load Active Incentive Types
                $.ajax({
                    url: '/api/v1/incentive-types/active',
                    type: 'GET',
                    headers: getDvAuthHeaders(),
                    success: function(res) {
                        if (res && res.status === 'success' && Array.isArray(res.data) && res.data
                            .length >
                            0) {
                            let opts = '';
                            res.data.forEach(t => {
                                opts += `<option value="${t.id}">${t.name}</option>`;
                            });
                            $('#m_emp_incentive_type_id').html(opts);
                        }
                    }
                });

                // Dynamic Signatory Fetcher
                window.fetchSignatories = function(compId, branchId, selectedAppr = '', selectedAuth = '') {
                    let url =
                        `/api/v1/signatory-master/hierarchies?module=debit_voucher&company_id=${compId}&branch_id=${branchId || 'HO'}`;
                    if (!u_is_executive && u_member_id) {
                        url += `&base_person_id=${u_member_id}`;
                    }

                    $.ajax({
                        url: url,
                        type: 'GET',
                        headers: getDvAuthHeaders(),
                        success: function(hierarchyRes) {
                            let apprOptions = '<option value="">Select Approver...</option>';
                            let authOptions = '<option value="">Select Signatory...</option>';
                            let addedAppr = new Set();
                            let addedAuth = new Set();

                            (hierarchyRes.data || []).forEach(m => {
                                if (u_is_executive || !u_member_id || m
                                    .base_person_id ===
                                    u_member_id) {
                                    if (m.target_role === 'approved_by' && !addedAppr
                                        .has(m
                                            .target_person_id)) {
                                        apprOptions +=
                                            `<option value="${m.target_person_id}">${m.target_person_name} (${m.target_person_id})</option>`;
                                        addedAppr.add(m.target_person_id);
                                    } else if (m.target_role ===
                                        'authorized_signatory' && !
                                        addedAuth.has(m.target_person_id)) {
                                        authOptions +=
                                            `<option value="${m.target_person_id}">${m.target_person_name} (${m.target_person_id})</option>`;
                                        addedAuth.add(m.target_person_id);
                                    }
                                }
                            });

                            let $appr = $('#m_approved_by');
                            let $auth = $('#m_authorized_signatory');
                            let $apprWrap = $appr.closest('.secured-item');
                            let $authWrap = $auth.closest('.secured-item');

                            $appr.html(apprOptions);
                            $auth.html(authOptions);

                            if (selectedAppr) {
                                if ($appr.find(`option[value='${selectedAppr}']`).length ===
                                    0) {
                                    $appr.append(
                                        `<option value="${selectedAppr}">${selectedAppr}</option>`
                                    );
                                    addedAppr.add(selectedAppr);
                                }
                                $appr.val(selectedAppr);
                            }
                            if (selectedAuth) {
                                if ($auth.find(`option[value='${selectedAuth}']`).length ===
                                    0) {
                                    $auth.append(
                                        `<option value="${selectedAuth}">${selectedAuth}</option>`
                                    );
                                    addedAuth.add(selectedAuth);
                                }
                                $auth.val(selectedAuth);
                            }

                            if (!selectedAppr && addedAppr.size === 1) {
                                $appr.val(Array.from(addedAppr)[0]);
                            }
                            $apprWrap.removeClass('d-none');
                            $appr.prop('required', $apprWrap.css('display') !== 'none');

                            if (!selectedAuth && addedAuth.size === 1) {
                                $auth.val(Array.from(addedAuth)[0]);
                            }
                            $authWrap.removeClass('d-none');
                            $auth.prop('required', $authWrap.css('display') !== 'none');
                        }
                    });
                };

                // Company & Branch Change Listeners
                $('#m_company_id').on('change', function() {
                    let val = $(this).val();
                    let compName = $(this).find("option:selected").text();
                    if (val) {
                        $('#hidden_company_id').val(val);
                        $.ajax({
                            url: `/api/v1/debit_vouchers/search-branches?q=&company_id=${val}`,
                            type: 'GET',
                            headers: getDvAuthHeaders(),
                            success: function(res) {
                                let options =
                                    `<option value="HO" data-id="HO">Head Office (${compName})</option>`;
                                if (res.data) {
                                    res.data.forEach(b => {
                                        options +=
                                            `<option value="${b.id}" data-id="${b.id}">${b.branch_name}</option>`;
                                    });
                                }
                                $('#m_branch_id').html(options).prop('disabled', false)
                                    .trigger(
                                        'change');
                            }
                        });
                    } else {
                        $('#hidden_company_id').val('');
                        $('#m_branch_id').html('<option value="">Select Branch...</option>').prop(
                            'disabled',
                            true);
                    }
                });

                $('#m_branch_id').on('change', function() {
                    let val = $(this).val();
                    if (val) {
                        let actualId = (val === 'HO') ? 'HO' : val;
                        $('#hidden_branch_id').val(actualId);
                        $('#m_dv_no, #m_voucher_date, #m_head_of_account, #m_paid_to, #btnQuickAddLedger, #btnQuickRegisterPaidTo')
                            .prop('disabled', false);
                        if (!$('#v_id').val()) {
                            fetchNextDvNo();
                        }
                        let compId = $('#hidden_company_id').val();
                        if (compId) fetchSignatories(compId, actualId);
                    }
                });

                $('#m_narration').on('input', function() {
                    $('#char_count').text($(this).val().length);
                });

                // Employee Loan + Incentive Stats
                window.fetchLoanStatsForUI = function(force = false) {
                    let paidTo = $('#m_paid_to').val() || '';
                    if (!paidTo) return;
                    let vDate = $('#m_voucher_date').val() || '';
                    let empCacheKey = paidTo + '|' + vDate;
                    if (!force && $('#employeePaymentSection').data('last-emp-key') === empCacheKey) return;
                    $('#employeePaymentSection').data('last-emp-key', empCacheKey);

                    $.ajax({
                        url: '/api/v1/debit_vouchers/get-loan-stats',
                        type: 'GET',
                        headers: getDvAuthHeaders(),
                        data: {
                            q: paidTo,
                            voucher_date: vDate
                        },
                        success: function(res) {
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
                        }
                    });
                };

                function updateLiveLoanMath() {
                    if (!$('#employeePaymentSection').is(':visible')) return;
                    let s = $('#employeePaymentSection').data('stats') || {};
                    let mode = $('#m_employee_payment_mode').val() || 'salary';
                    let amount = parseFloat($('#m_amount').val()) || 0;

                    let baseLoanTotal = parseFloat(s.loan_total) || 0;
                    let baseLoanPaid = parseFloat(s.loan_paid) || 0;
                    let baseLoanLeft = parseFloat(s.loan_left) || 0;
                    let baseIncTotal = parseFloat(s.inc_total) || 0;
                    let baseIncPaid = parseFloat(s.inc_paid) || 0;
                    let baseIncRem = parseFloat(s.inc_rem) || 0;

                    if (mode === 'advance') {
                        $('.disp_total_loan').text('₹' + (baseLoanTotal + amount).toFixed(2)).addClass(
                                'text-danger')
                            .removeClass('text-dark');
                        $('.disp_paid_loan').text('₹' + baseLoanPaid.toFixed(2));
                        $('.disp_left_loan').text('₹' + (baseLoanLeft + amount).toFixed(2));
                    } else if (mode === 'salary' && $('#toggle_old_salary').is(':checked')) {
                        let cut = parseFloat($('#m_salary_cut_amount').val()) || 0;
                        $('.disp_total_loan').text('₹' + baseLoanTotal.toFixed(2)).removeClass('text-danger')
                            .addClass('text-dark');
                        $('.disp_paid_loan').text('₹' + (baseLoanPaid + cut).toFixed(2));
                        $('.disp_left_loan').text('₹' + Math.max(0, baseLoanLeft - cut).toFixed(2));
                    } else {
                        $('.disp_total_loan').text('₹' + baseLoanTotal.toFixed(2)).removeClass('text-danger')
                            .addClass('text-dark');
                        $('.disp_paid_loan').text('₹' + baseLoanPaid.toFixed(2));
                        $('.disp_left_loan').text('₹' + baseLoanLeft.toFixed(2));
                    }

                    if (mode === 'incentive') {
                        let newInc = parseFloat($('#m_emp_new_incentive').val()) || 0;
                        $('#disp_emp_inc_total').text('₹' + (baseIncTotal + newInc).toFixed(2));
                        $('#disp_emp_inc_paid').text('₹' + (baseIncPaid + amount).toFixed(2));
                        $('#disp_emp_inc_rem').text('₹' + Math.max(0, (baseIncRem + newInc) - amount).toFixed(
                            2));
                    } else if (mode === 'salary' && $('#toggle_old_salary').is(':checked')) {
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

                window.applyEmployeeModeUI = function(mode) {
                    $('#m_employee_payment_mode').val(mode);
                    $(`input[name="employee_payment_mode_ui"][value="${mode}"]`).prop('checked', true);

                    let isOldSal = $('#toggle_old_salary').is(':checked');
                    $('#empSalaryPanel').toggle(mode === 'salary');
                    $('#empIncentivePanel').toggle(mode === 'incentive');
                    $('#empLoanSummaryBox').toggle(mode === 'salary' || mode === 'advance');
                    $('#empIncentiveSummaryBox').toggle(mode === 'incentive' || (mode === 'salary' &&
                        isOldSal));

                    if (mode !== 'incentive') $('#m_emp_new_incentive').val('');
                    if (mode !== 'salary') {
                        $('#toggle_old_salary').prop('checked', false);
                        $('#oldSalaryFields').hide();
                        $('#defaultSalaryFields').show();
                        $('#m_payable_salary, #m_salary_cut_amount, #m_emp_salary_incentive, #m_salary_month, #def_salary_month')
                            .val('');
                    }
                    updateLiveLoanMath();
                };

                $(document).on('change', '.emp-mode-radio', function() {
                    applyEmployeeModeUI($(this).val());
                });

                $(document).on('input', '#m_emp_new_incentive, #m_emp_salary_incentive', updateLiveLoanMath);

                window.currentKhesraList = [];
                window.agentLandownersList = [];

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
                    $('#disp_vendor_remaining').text('₹' + Math.max(0, (baseRem + newBill) - amount)
                        .toFixed(2));
                };

                window.updateLiveMemberMath = function() {
                    if (!$('#memberPaymentSection').is(':visible')) return;

                    let s = $('#memberPaymentSection').data('stats') || {};
                    let mode = $('#m_member_payment_mode').val() || '';
                    let amount = parseFloat($('#m_amount').val()) || 0;
                    let advCut = parseFloat($('#m_member_advance_cut').val()) || 0;
                    let tdsPct = parseFloat(s.tds_percent) || 0;

                    if (mode === 'site_visit') {
                        let svTotal = parseFloat(s.site_visit_total_amt) || 0;
                        let svPaid = (parseFloat(s.site_visit_paid_amt) || 0) + amount;
                        let svRem = svTotal - svPaid;
                        $('#disp_mem_sv_elig').text(s.site_visit_eligible || 0);
                        $('#disp_mem_sv_total').text('₹' + svTotal.toFixed(2));
                        $('#disp_mem_sv_paid_amt').text('₹' + svPaid.toFixed(2));
                        $('#disp_mem_sv_rem').text('₹' + svRem.toFixed(2))
                            .toggleClass('text-danger', svRem < 0)
                            .toggleClass('text-info', svRem >= 0);
                        return;
                    }

                    if (mode === 'tds') {
                        let tdsTotal = parseFloat(s.tds_total) || 0;
                        let baseTdsPaid = parseFloat(s.tds_paid) || 0;
                        let pre = window.dvEditPreselect;
                        if (pre && pre.is_edit && pre.member_payment_mode === 'tds') {
                            baseTdsPaid = Math.max(0, baseTdsPaid - (pre.amount || 0));
                        }
                        let newTdsPaid = baseTdsPaid + amount;
                        let newTdsRem = tdsTotal - newTdsPaid;
                        $('#disp_mem_tds_total').text('₹' + tdsTotal.toFixed(2));
                        $('#disp_mem_tds_paid').text('₹' + newTdsPaid.toFixed(2));
                        $('#disp_mem_tds_rem').text('₹' + newTdsRem.toFixed(2))
                            .toggleClass('text-danger', newTdsRem < 0)
                            .toggleClass('text-primary', newTdsRem >= 0);
                        return;
                    }

                    let baseCommEarned = parseFloat(s.commission_earned) || 0;
                    let baseCommPaid = parseFloat(s.commission_paid) || 0;
                    let baseCommRem = parseFloat(s.commission_remaining) || 0;
                    let baseAdvTotal = parseFloat(s.advance_total) || 0;
                    let baseAdvPaid = parseFloat(s.advance_repaid) || 0;
                    let baseAdvRem = parseFloat(s.advance_remaining) || 0;

                    let pre = window.dvEditPreselect;
                    if (pre && pre.is_edit) {
                        if (pre.member_payment_mode === 'advance') {
                            baseAdvTotal = Math.max(0, baseAdvTotal - (pre.amount || 0));
                            baseAdvRem = Math.max(0, baseAdvRem - (pre.amount || 0));
                        } else if (pre.member_payment_mode === 'commission') {
                            let oldSettled = (pre.amount || 0) + (pre.advance_cut || 0);
                            baseCommPaid = Math.max(0, baseCommPaid - oldSettled);
                            baseCommRem = baseCommRem + oldSettled;
                            baseAdvPaid = Math.max(0, baseAdvPaid - (pre.advance_cut || 0));
                            baseAdvRem = baseAdvRem + (pre.advance_cut || 0);
                        }
                    }

                    let newCommPaid = baseCommPaid;
                    let newCommRem = baseCommRem;
                    let newAdvTotal = baseAdvTotal;
                    let newAdvPaid = baseAdvPaid;
                    let newAdvRem = baseAdvRem;

                    let gross = (tdsPct > 0 && tdsPct < 100 && amount > 0) ? (amount * 100) / (100 -
                        tdsPct) : amount;
                    let tdsAmt = gross - amount;

                    if (mode === 'advance') {
                        newAdvTotal = baseAdvTotal + amount;
                        newAdvRem = baseAdvRem + amount;
                        $('#disp_mem_adv_paid_now').text('₹' + amount.toFixed(2));
                        $('#disp_mem_adv_tds_pct').text(tdsPct);
                        $('#disp_mem_adv_tds_amt').text('₹' + tdsAmt.toFixed(2));
                        $('#disp_mem_adv_gross').text('₹' + gross.toFixed(2));
                    } else if (mode === 'commission') {
                        let settled = amount + advCut;
                        newCommPaid = baseCommPaid + settled;
                        newCommRem = baseCommRem - settled;
                        newAdvPaid = baseAdvPaid + advCut;
                        newAdvRem = baseAdvRem - advCut;
                        $('#disp_mem_settled').text('₹' + settled.toFixed(2));
                        $('#disp_mem_tds_pct').text(tdsPct);
                        $('#disp_mem_tds_amt').text('₹' + tdsAmt.toFixed(2));
                        $('#disp_mem_gross').text('₹' + gross.toFixed(2));
                    }

                    $('#disp_mem_comm_earned').text('₹' + baseCommEarned.toFixed(2));
                    $('#disp_mem_comm_paid').text('₹' + newCommPaid.toFixed(2));
                    $('#disp_mem_comm_rem').text('₹' + newCommRem.toFixed(2))
                        .toggleClass('text-danger', newCommRem < 0)
                        .toggleClass('text-primary', newCommRem >= 0);

                    $('#disp_mem_adv_total').text('₹' + newAdvTotal.toFixed(2));
                    $('#disp_mem_adv_paid').text('₹' + newAdvPaid.toFixed(2));
                    $('#disp_mem_adv_rem').text('₹' + newAdvRem.toFixed(2));
                };

                $(document).on('change', '#m_voucher_date', function() {
                    if ($('#memberPaymentSection').is(':visible')) $('#memberPaymentSection').data(
                        'last-member', '');
                    if ($('#employeePaymentSection').is(':visible')) $('#employeePaymentSection').data(
                        'last-emp-key', '');
                    if (typeof window.checkSalaryAndKhesra === 'function') window
                        .checkSalaryAndKhesra();
                });

                $(document).on('input', '#m_member_advance_cut', () => window.updateLiveMemberMath());
                $(document).on('input', '#m_vendor_new_bill', () => window.updateLiveVendorMath());
                $(document).on('change', '.treated-as-radio', () => window.checkSalaryAndKhesra());

                $(document).on('change', '.member-mode-radio', function() {
                    let mode = $(this).val();
                    $('#m_member_payment_mode').val(mode);
                    $('#memberCommissionInputs').toggle(mode === 'commission');
                    $('#memberAdvanceTdsPreview').toggle(mode === 'advance');
                    $('#memberSiteVisitBox').toggle(mode === 'site_visit');
                    if (mode !== 'commission') $('#m_member_advance_cut').val('');
                    window.updateLiveMemberMath();
                });

                $(document).on('change', '#m_agent_landowner', function() {
                    let loIdx = $(this).val();
                    resetLandSummary();
                    if (loIdx !== '' && window.agentLandownersList[loIdx]) {
                        window.currentKhesraList = window.agentLandownersList[loIdx].khesras || [];
                        let kOpts = '<option value="">Select Khesra...</option>';
                        window.currentKhesraList.forEach((item, idx) => {
                            kOpts +=
                                `<option value="${item.khesra_label}" data-idx="${idx}" data-rec-id="${item.land_record_id}">${item.khesra_label} (${item.land_id || ''})</option>`;
                        });
                        $('#m_khesra_no').html(kOpts);
                    } else {
                        window.currentKhesraList = [];
                        $('#m_khesra_no').html('<option value="">Select Khesra...</option>');
                    }
                });

                $(document).on('change', '#m_khesra_no', function() {
                    let idx = $(this).find('option:selected').data('idx');
                    if (idx !== undefined && window.currentKhesraList[idx]) {
                        let item = window.currentKhesraList[idx];
                        $('#hidden_land_record_id').val(item.land_record_id);
                        $('#landPaymentSummaryBox')
                            .data('base-total', parseFloat(item.total_value) || 0)
                            .data('base-paid', parseFloat(item.total_paid) || 0)
                            .data('base-rem', parseFloat(item.remaining) || 0)
                            .slideDown();
                        window.updateLiveLandMath();
                    } else {
                        resetLandSummary();
                    }
                });

                // MAIN UI TRIGGER FUNCTION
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
                            let targetTag = defaultTag || $('input[name="treated_as"]:checked').val() ||
                                'employee';
                            $(`input[name="treated_as"][value="${targetTag}"]`).prop('checked', true);
                        }
                    } else {
                        $('#treatedAsSection').hide().data('last-paid-to', '');
                        $('input[name="treated_as"]').prop('checked', false);
                    }

                    let treatedAs = $('input[name="treated_as"]:checked').val() || defaultTag;
                    let cacheKey = treatedAs + '|' + paidTo;

                    // Employee Logic
                    if (paidTo && treatedAs === 'employee') {
                        let wasHidden = !$('#employeePaymentSection').is(':visible');
                        let lastEmpPaidTo = $('#employeePaymentSection').data('last-paid-to') || '';
                        $('#employeePaymentSection').fadeIn();

                        if (wasHidden || lastEmpPaidTo !== paidTo) {
                            $('#employeePaymentSection').data('last-paid-to', paidTo);
                            let autoMode = 'salary';
                            if (combinedLedger.includes('incentive')) autoMode = 'incentive';
                            else if (combinedLedger.includes('loan') || combinedLedger.includes('advance'))
                                autoMode = 'advance';
                            applyEmployeeModeUI(autoMode);
                        }
                        window.fetchLoanStatsForUI();
                    } else {
                        $('#employeePaymentSection').hide().data('last-paid-to', '').data('last-emp-key',
                            '').data(
                            'stats', {});
                        $('#m_employee_payment_mode').val('');
                        $('input[name="employee_payment_mode_ui"]').prop('checked', false);
                        $('#toggle_old_salary').prop('checked', false);
                        $('#oldSalaryFields').hide();
                        $('#defaultSalaryFields').show();
                        $('#m_payable_salary, #m_salary_cut_amount, #m_emp_salary_incentive, #m_emp_new_incentive, #m_salary_month, #def_salary_month')
                            .val('');
                    }

                    // Landowner & Agent Logic
                    if (paidTo && treatedAs === 'landowner') {
                        $('#khesraSection').fadeIn();
                        $('#khesraSectionTitle').html(
                            '<i class="fas fa-map me-1"></i> Landowner Khesra Payment');
                        $('#landTotalLabel').text('Total Land Value');
                        $('#agentLandownerWrap').hide();

                        if ($('#khesraSection').data('last-paid-to') !== cacheKey) {
                            $('#khesraSection').data('last-paid-to', cacheKey);
                            resetLandSummary();

                            $.ajax({
                                url: '/api/v1/debit_vouchers/get-khesra?paid_to=' +
                                    encodeURIComponent(paidTo),
                                type: 'GET',
                                headers: getDvAuthHeaders(),
                                success: function(res) {
                                    window.currentKhesraList = (res.status === 'success' &&
                                        Array.isArray(
                                            res.data)) ? res.data : [];
                                    let kOpts = window.currentKhesraList.length ?
                                        '<option value="">Select Khesra...</option>' :
                                        '<option value="">No unpaid khesra found</option>';
                                    window.currentKhesraList.forEach((item, idx) => {
                                        kOpts +=
                                            `<option value="${item.khesra_label}" data-idx="${idx}" data-rec-id="${item.land_record_id}">${item.khesra_label} (${item.land_id || ''})</option>`;
                                    });
                                    $('#m_khesra_no').html(kOpts);

                                    let pre = window.dvEditPreselect;
                                    if (pre && (pre.land_record_id || pre.khesra_no)) {
                                        let $opt = pre.land_record_id ? $(
                                            `#m_khesra_no option[data-rec-id="${pre.land_record_id}"]`
                                        ) : $();
                                        if ($opt.length) {
                                            $('#m_khesra_no').val($opt.val()).trigger('change');
                                        } else if (pre.khesra_no) {
                                            if ($(
                                                    `#m_khesra_no option[value="${pre.khesra_no}"]`
                                                )
                                                .length ===
                                                0) {
                                                $('#m_khesra_no').append(
                                                    `<option value="${pre.khesra_no}">${pre.khesra_no}</option>`
                                                );
                                            }
                                            $('#m_khesra_no').val(pre.khesra_no);
                                            $('#hidden_land_record_id').val(pre
                                                .land_record_id || '');
                                        }
                                    }
                                }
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
                            $('#m_khesra_no').html('<option value="">Select Khesra...</option>');

                            $.ajax({
                                url: '/api/v1/debit_vouchers/get-agent-landowners?paid_to=' +
                                    encodeURIComponent(paidTo),
                                type: 'GET',
                                headers: getDvAuthHeaders(),
                                success: function(res) {
                                    window.agentLandownersList = (res.status === 'success' &&
                                        Array.isArray(
                                            res.data)) ? res.data : [];
                                    let loOpts = window.agentLandownersList.length ?
                                        '<option value="">Select Landowner...</option>' :
                                        '<option value="">No unpaid landowner found for this agent</option>';
                                    window.agentLandownersList.forEach((lo, idx) => {
                                        loOpts +=
                                            `<option value="${idx}" data-lo-id="${lo.land_owner_id}">${lo.land_owner_name} (${lo.land_owner_id})</option>`;
                                    });
                                    $('#m_agent_landowner').html(loOpts);

                                    let pre = window.dvEditPreselect;
                                    if (pre && (pre.land_owner_id || pre.khesra_no)) {
                                        let $loOpt = pre.land_owner_id ? $(
                                            `#m_agent_landowner option[data-lo-id="${pre.land_owner_id}"]`
                                        ) : $();
                                        if ($loOpt.length) {
                                            $('#m_agent_landowner').val($loOpt.val()).trigger(
                                                'change');
                                            setTimeout(() => {
                                                let $kOpt = pre.land_record_id ? $(
                                                    `#m_khesra_no option[data-rec-id="${pre.land_record_id}"]`
                                                ) : $();
                                                if ($kOpt.length) {
                                                    $('#m_khesra_no').val($kOpt.val())
                                                        .trigger(
                                                            'change');
                                                } else if (pre.khesra_no) {
                                                    if ($(
                                                            `#m_khesra_no option[value="${pre.khesra_no}"]`
                                                        )
                                                        .length === 0) {
                                                        $('#m_khesra_no').append(
                                                            `<option value="${pre.khesra_no}">${pre.khesra_no}</option>`
                                                        );
                                                    }
                                                    $('#m_khesra_no').val(pre
                                                        .khesra_no);
                                                    $('#hidden_land_record_id').val(pre
                                                        .land_record_id || '');
                                                }
                                            }, 50);
                                        } else if (pre.khesra_no) {
                                            if (pre.land_owner_name) {
                                                $('#m_agent_landowner').append(
                                                    `<option value="saved" selected>${pre.land_owner_name} (${pre.land_owner_id || ''})</option>`
                                                );
                                            }
                                            $('#m_khesra_no').html(
                                                `<option value="${pre.khesra_no}" selected>${pre.khesra_no}</option>`
                                            );
                                            $('#hidden_land_record_id').val(pre
                                                .land_record_id || '');
                                        }
                                    }
                                }
                            });
                        }
                    } else {
                        $('#khesraSection').hide().data('last-paid-to', '');
                        $('#agentLandownerWrap').hide();
                        $('#m_agent_landowner').html('<option value="">Select Landowner...</option>');
                        $('#m_khesra_no').html('<option value="">Select Khesra...</option>');
                        resetLandSummary();
                    }

                    // Vendor Logic
                    if (paidTo && treatedAs === 'vendor') {
                        $('#vendorBillSection').fadeIn();
                        if ($('#vendorBillSection').data('last-vendor') !== cacheKey) {
                            $('#vendorBillSection').data('last-vendor', cacheKey);
                            $('#m_vendor_new_bill').val('');
                            $('#vendorPaymentSummaryBox').data({
                                'base-bill': 0,
                                'base-paid': 0,
                                'base-rem': 0
                            });

                            $.ajax({
                                url: '/api/v1/debit_vouchers/get-vendor-stats?q=' +
                                    encodeURIComponent(
                                        paidTo),
                                type: 'GET',
                                headers: getDvAuthHeaders(),
                                success: function(res) {
                                    let baseBill = (res.status === 'success' && res.data) ? (
                                        parseFloat(res
                                            .data.total_bill) || 0) : 0;
                                    let basePaid = (res.status === 'success' && res.data) ? (
                                        parseFloat(res
                                            .data.total_paid) || 0) : 0;
                                    let baseRem = (res.status === 'success' && res.data) ? (
                                        parseFloat(res
                                            .data.remaining) || 0) : 0;

                                    let pre = window.dvEditPreselect;
                                    if (pre && pre.is_edit) {
                                        baseBill = Math.max(0, baseBill - (pre
                                            .vendor_new_bill || 0));
                                        basePaid = Math.max(0, basePaid - (pre.amount || 0));
                                        baseRem = Math.max(0, baseBill - basePaid);
                                        if (pre.vendor_new_bill > 0) {
                                            $('#m_vendor_new_bill').val(pre.vendor_new_bill);
                                        }
                                    }

                                    $('#vendorPaymentSummaryBox')
                                        .data('base-bill', baseBill)
                                        .data('base-paid', basePaid)
                                        .data('base-rem', baseRem);
                                    window.updateLiveVendorMath();
                                }
                            });
                        }
                    } else {
                        $('#vendorBillSection').hide().data('last-vendor', '');
                        $('#m_vendor_new_bill').val('');
                        $('#vendorPaymentSummaryBox').data({
                            'base-bill': 0,
                            'base-paid': 0,
                            'base-rem': 0
                        });
                    }

                    // Member Commission / Advance / Site Visit / TDS Logic
                    if (paidTo && treatedAs === 'member') {
                        let memMode = '';
                        let pre = window.dvEditPreselect;

                        if (pre && pre.is_edit && pre.member_payment_mode) {
                            memMode = pre.member_payment_mode;
                        } else if (combinedLedger.includes('tds')) {
                            memMode = 'tds';
                        } else if (combinedLedger.includes('site visit')) {
                            memMode = 'site_visit';
                        } else if (combinedLedger.includes('advance') || combinedLedger.includes('loan')) {
                            memMode = 'advance';
                        } else if (combinedLedger.includes('commission')) {
                            memMode = 'commission';
                        }

                        if (memMode) {
                            $('#memberPaymentSection').fadeIn();

                            if (memMode === 'tds') {
                                $('#m_member_payment_mode').val('tds');
                                $('#memberCommAdvToggle,#memberAdvanceTdsPreview, #memberCommSummaryBox, #memberAdvSummaryBox, #memberCommissionInputs, #memberSvBadge, #memberSiteVisitBox')
                                    .hide();
                                $('#memberTdsBadge, #memberTdsBox').show();
                                $('#m_member_advance_cut').val('');
                            } else if (memMode === 'site_visit') {
                                $('#m_member_payment_mode').val('site_visit');
                                $('#memberCommAdvToggle,#memberAdvanceTdsPreview, #memberCommSummaryBox, #memberAdvSummaryBox, #memberCommissionInputs, #memberTdsBadge, #memberTdsBox')
                                    .hide();
                                $('#memberSvBadge, #memberSiteVisitBox').show();
                                $('#m_member_advance_cut').val('');
                            } else {
                                $('#memberSvBadge, #memberSiteVisitBox, #memberTdsBadge, #memberTdsBox')
                                    .hide();
                                $('#memberCommAdvToggle, #memberCommSummaryBox, #memberAdvSummaryBox')
                                    .show();

                                let curMode = $('#m_member_payment_mode').val();
                                if (!curMode || curMode === 'site_visit' || curMode === 'tds') {
                                    $('#m_member_payment_mode').val(memMode);
                                    $(`input[name="member_payment_mode_ui"][value="${memMode}"]`).prop(
                                        'checked',
                                        true);
                                }
                                $('#memberCommissionInputs').toggle($('#m_member_payment_mode').val() ===
                                    'commission');
                                $('#memberAdvanceTdsPreview').toggle($('#m_member_payment_mode').val() ===
                                    'advance');
                            }

                            let memCacheKey = paidTo + '|' + ($('#m_voucher_date').val() || '');
                            if ($('#memberPaymentSection').data('last-member') !== memCacheKey) {
                                $('#memberPaymentSection').data('last-member', memCacheKey);
                                $.ajax({
                                    url: '/api/v1/debit_vouchers/get-member-stats',
                                    type: 'GET',
                                    headers: getDvAuthHeaders(),
                                    data: {
                                        q: paidTo,
                                        voucher_date: $('#m_voucher_date').val() || ''
                                    },
                                    success: function(res) {
                                        if (res.status === 'success' && res.data) {
                                            $('#memberPaymentSection').data('stats', res.data);
                                            window.updateLiveMemberMath();
                                        }
                                    }
                                });
                            } else {
                                window.updateLiveMemberMath();
                            }
                        } else {
                            $('#memberPaymentSection').hide();
                            $('#m_member_payment_mode').val('');
                        }
                    } else {
                        $('#memberPaymentSection').hide().data('last-member', '').data('stats', {});
                        $('#m_member_payment_mode').val('');
                        $('#m_member_advance_cut').val('');
                    }
                };

                // HOA & Child Ledger Change Listeners
                $('#m_head_of_account').on('input change select2:select', function(e) {
                    let ledger = $(this).val() || '';
                    let hoaDesc = (e.params && e.params.data && e.params.data.description !==
                            undefined) ?
                        e.params.data.description :
                        (window.dvHoaDescMap[ledger] || $(this).find('option:selected').attr(
                            'data-desc') || '');
                    window.renderLedgerDescBox('#hoaDescriptionBox', ledger ? hoaDesc : '');

                    if (ledger) {
                        let match = ledger.match(/\(([^()]+)\)$/);
                        let parentCode = match ? match[1].trim() : ledger;
                        if (parentCode) {
                            let currentFetchedCode = $('#childLedgerSection').data('fetched-code');
                            if (currentFetchedCode !== parentCode) {
                                window.renderLedgerDescBox('#childLedgerDescriptionBox', '');
                                $.ajax({
                                    url: '/api/v1/debit_vouchers/get-child-ledgers',
                                    type: 'GET',
                                    headers: getDvAuthHeaders(),
                                    data: {
                                        parent_code: parentCode
                                    },
                                    success: function(res) {
                                        window.dvChildDescMap = {};
                                        let opts =
                                            '<option value="">Select Ledger...</option>';
                                        if (res.status === 'success' && res.data.length >
                                            0) {
                                            res.data.forEach(c => {
                                                let cDesc = (c.description || '')
                                                    .trim();
                                                window.dvChildDescMap[String(c
                                                    .id)] = cDesc;
                                                let safeDesc = $('<div>').text(
                                                        cDesc).html()
                                                    .replace(/"/g, '&quot;');
                                                opts +=
                                                    `<option value="${c.id}" data-desc="${safeDesc}">${c.ledger_name} (${c.ledger_code})</option>`;
                                            });
                                            $('#childLedgerSection').fadeIn().data(
                                                'fetched-code',
                                                parentCode);
                                            $('#m_tbl_ledger_id').html(opts).val('')
                                                .trigger(
                                                    'change.select2').prop('required',
                                                    true);
                                        } else {
                                            $('#childLedgerSection').fadeOut().data(
                                                'fetched-code',
                                                '');
                                            $('#m_tbl_ledger_id').html(opts).val('')
                                                .trigger(
                                                    'change.select2').prop('required',
                                                    false);
                                        }
                                        window.checkSalaryAndKhesra();
                                    }
                                });
                            } else {
                                window.checkSalaryAndKhesra();
                            }
                        }
                    } else {
                        window.dvChildDescMap = {};
                        window.renderLedgerDescBox('#childLedgerDescriptionBox', '');
                        $('#childLedgerSection').fadeOut().data('fetched-code', '');
                        $('#m_tbl_ledger_id').html('<option value="">Select Ledger...</option>').val('')
                            .trigger(
                                'change.select2').prop('required', false);
                        window.checkSalaryAndKhesra();
                    }
                });

                $('#m_tbl_ledger_id').on('change select2:select', function() {
                    let childId = String($(this).val() || '');
                    let childDesc = childId ? (window.dvChildDescMap[childId] || $(this).find(
                            'option:selected')
                        .attr('data-desc') || '') : '';
                    window.renderLedgerDescBox('#childLedgerDescriptionBox', childDesc);
                    $('#m_paid_to').val('');
                    $('#paidToList').html('');
                    clearBankDetails();
                    window.checkSalaryAndKhesra();
                });

                $('#m_paid_to').on('keyup', dvDebounce(function() {
                    let q = $(this).val();
                    let tblLedgerId = $('#m_tbl_ledger_id').val() || '';
                    if (q.length >= 3) {
                        $.ajax({
                            url: '/api/v1/debit_vouchers/search-paid-to',
                            type: 'GET',
                            headers: getDvAuthHeaders(),
                            data: {
                                q: q,
                                tbl_ledger_id: tblLedgerId
                            },
                            success: function(res) {
                                let options = '';
                                if (res.data) {
                                    res.data.forEach(p => {
                                        options +=
                                            `<option value="${p.name} - ${p.id} [${p.type}]">`;
                                    });
                                }
                                $('#paidToList').html(options);
                            }
                        });
                    }
                }, 300));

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

                $('#toggle_old_salary').on('change', function() {
                    if ($(this).is(':checked')) {
                        $('#oldSalaryFields').slideDown();
                        $('#defaultSalaryFields').slideUp();
                        $('#empIncentiveSummaryBox').slideDown();
                        updateLiveLoanMath();
                    } else {
                        $('#oldSalaryFields').slideUp();
                        $('#defaultSalaryFields').slideDown();
                        $('#empIncentiveSummaryBox').slideUp();
                        $('#m_payable_salary, #m_salary_cut_amount, #m_emp_salary_incentive').val('');
                        window.fetchLoanStatsForUI(true);
                    }
                });

                $('#def_salary_month').on('change', function() {
                    let month = $(this).val();
                    let paidTo = $('#m_paid_to').val() || '';
                    if (month && paidTo.includes('[employee]')) {
                        $('#def_salary_left_amount').val('Loading...');
                        $.ajax({
                            url: '/api/v1/debit_vouchers/get-salary-details',
                            type: 'GET',
                            headers: getDvAuthHeaders(),
                            data: {
                                month: month,
                                employee: paidTo
                            },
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

                $('#m_amount').on('input', function() {
                    let amount = parseFloat($(this).val()) || 0;
                    let remaining = parseFloat($('#advRemaining').attr('data-val')) || 0;
                    $('#advToday').text('₹' + amount.toFixed(2));
                    $('#advProjected').text('₹' + (remaining + amount).toFixed(2));
                    updateLiveLoanMath();
                    if (typeof window.updateLiveVendorMath === 'function') window
                        .updateLiveVendorMath();
                    if (typeof window.updateLiveLandMath === 'function') window.updateLiveLandMath();
                    if (typeof window.updateLiveMemberMath === 'function') window
                        .updateLiveMemberMath();
                });

                $('#m_dv_no').on('keyup change', dvDebounce(function() {
                    checkDvNo();
                }, 300));

                // EXACT FORM SUBMIT -> RELOAD LEDGER REGISTER ON SUCCESS
                $('#voucherForm').off('submit').on('submit', function(e) {
                    e.preventDefault();
                    let id = $('#v_id').val();
                    let url = id ? `/api/v1/debit_vouchers/${id}` : '/api/v1/debit_vouchers';

                    let formData = new FormData(this);
                    formData.delete('proofs[]');
                    if (Array.isArray(window.selectedProofFiles) && window.selectedProofFiles.length >
                        0) {
                        window.selectedProofFiles.forEach(file => formData.append('proofs[]', file));
                    }
                    formData.set('company_id', $('#hidden_company_id').val());
                    formData.set('branch_id', $('#hidden_branch_id').val());
                    if (id) formData.append('_method', 'PUT');

                    let btn = $('#saveBtn');
                    let origTxt = btn.text();
                    btn.prop('disabled', true).html(
                        '<span class="spinner-border spinner-border-sm"></span> Saving...');

                    $.ajax({
                        url: url,
                        type: 'POST',
                        headers: getDvAuthHeaders(),
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(res) {
                            $('#voucherModal').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: res.message,
                                timer: 1400,
                                showConfirmButton: false
                            });
                            if (typeof window.loadLedgerReport === 'function') {
                                window.loadLedgerReport();
                            }
                        },
                        error: function(err) {
                            Swal.fire('Error', err.responseJSON?.message ||
                                'Something went wrong',
                                'error');
                        },
                        complete: function() {
                            btn.prop('disabled', false).text(origTxt);
                        }
                    });
                });
            });

            function updateQuickLedgerBtnUI() {
                let hasVal = Boolean($('#m_head_of_account').val());
                let $btn = $('#btnQuickAddLedger');
                if (hasVal) {
                    $btn.removeClass('btn-primary').addClass('btn-warning text-dark')
                        .attr('title', 'Edit Selected Head of Account & Child Ledgers')
                        .html('<i class="fas fa-edit"></i>');
                } else {
                    $btn.removeClass('btn-warning text-dark').addClass('btn-primary')
                        .attr('title', 'Add New Master & Ledgers')
                        .html('<i class="fas fa-plus"></i>');
                }
            }
            $(document).on('change', '#m_head_of_account', updateQuickLedgerBtnUI);

            window.openQuickLedgerModal = function() {
                $('#quickLedgerForm')[0].reset();
                $('#ql_edit_id').val('');
                $('#addPhaseToggle').prop('checked', false).trigger('change');
                $('#childLedgerRowsContainer').empty();
                $('#f_code_input').val('');
                $('#ql_company_id').html('<option value="">Loading...</option>');
                $('#ql_branch_id').html('<option value="">Head Office (Whole Company)</option>');
                childLedgerCounter = 1;

                let selectedHoa = $('#m_head_of_account').val() || '';
                let preselectedComp = $('#hidden_company_id').val() || '';

                if (selectedHoa) {
                    let match = selectedHoa.match(/\(([^()]+)\)$/);
                    let parentCode = match ? match[1].trim() : selectedHoa.trim();

                    $('#quickLedgerModal .modal-title').html(
                        '<i class="fas fa-edit me-2"></i>Edit Head of Account & Child Ledgers');
                    $('#quickLedgerSaveBtn').text('Update Complete Ledger');
                    $('#quickLedgerModal').modal('show');

                    $.ajax({
                        url: '/api/v1/debit_vouchers/ledger-details',
                        type: 'GET',
                        headers: getDvAuthHeaders(),
                        data: {
                            ledger_code: parentCode
                        },
                        success: function(res) {
                            if (res.status !== 'success' || !res.data) {
                                Swal.fire('Error', 'Head of Account details nahi mili.', 'error');
                                $('#quickLedgerModal').modal('hide');
                                return;
                            }
                            let d = res.data;
                            $('#ql_edit_id').val(d.id);
                            $('#f_name_input').val(d.ledger_name || '');
                            $('#f_code_input').val(d.ledger_code || '');
                            $('#ql_status_input').val(d.status || 'Active');
                            $('#ql_description_input').val(d.description || '');

                            $.ajax({
                                url: '/api/v1/ledgers/copy-companies',
                                type: 'GET',
                                headers: getDvAuthHeaders(),
                                success: function(compRes) {
                                    let opts =
                                        '<option value="">-- Select Company --</option>';
                                    (compRes.data || []).forEach(c => {
                                        let sel = String(c.id) === String(d
                                            .company_id ||
                                            preselectedComp) ? 'selected' : '';
                                        opts +=
                                            `<option value="${c.id}" ${sel}>${c.company_name} (${c.company_code})</option>`;
                                    });
                                    $('#ql_company_id').html(opts);

                                    let targetComp = d.company_id || preselectedComp;
                                    if (targetComp) {
                                        $.ajax({
                                            url: '/api/v1/ledgers/copy-branches',
                                            type: 'GET',
                                            headers: getDvAuthHeaders(),
                                            data: {
                                                company_id: targetComp
                                            },
                                            success: function(bRes) {
                                                let bOpts =
                                                    '<option value="">Head Office (Whole Company)</option>';
                                                (bRes.data || []).forEach(b => {
                                                    let bSel = String(b
                                                            .id) ===
                                                        String(d
                                                            .branch_id ||
                                                            '') ?
                                                        'selected' : '';
                                                    bOpts +=
                                                        `<option value="${b.id}" ${bSel}>${b.branch_name}</option>`;
                                                });
                                                $('#ql_branch_id').html(bOpts);
                                            }
                                        });
                                    }
                                }
                            });

                            let maxSeq = 0;
                            let children = Array.isArray(d.children) ? d.children : [];
                            if (children.length > 0) {
                                children.forEach(c => {
                                    let seqMatch = (c.ledger_code || '').match(/-(\d+)$/);
                                    if (seqMatch) maxSeq = Math.max(maxSeq, parseInt(seqMatch[
                                        1], 10));
                                    addChildLedgerRow(c.id, c.ledger_name, c.ledger_code, c
                                        .status ||
                                        'active', c.applicable_for || [], c.description ||
                                        '');
                                });
                                childLedgerCounter = maxSeq + 1;
                            } else {
                                childLedgerCounter = 1;
                                addChildLedgerRow();
                            }
                        },
                        error: function() {
                            Swal.fire('Error', 'Failed to load Head of Account details.', 'error');
                            $('#quickLedgerModal').modal('hide');
                        }
                    });
                    return;
                }

                $('#quickLedgerModal .modal-title').html(
                    '<i class="fas fa-sitemap me-2"></i>Add Head of Account & Ledgers');
                $('#quickLedgerSaveBtn').text('Save Complete Ledger');

                $.ajax({
                    url: '/api/v1/ledgers/copy-companies',
                    type: 'GET',
                    headers: getDvAuthHeaders(),
                    success: function(compRes) {
                        let opts = '<option value="">-- Select Company --</option>';
                        if (compRes.data && compRes.data.length > 0) {
                            compRes.data.forEach(c => {
                                let sel = String(c.id) === String(preselectedComp) ?
                                    'selected' : '';
                                opts +=
                                    `<option value="${c.id}" ${sel}>${c.company_name} (${c.company_code})</option>`;
                            });
                        }
                        $('#ql_company_id').html(opts);
                        addChildLedgerRow();
                        if (preselectedComp) $('#ql_company_id').trigger('change');
                    }
                });

                $('#quickLedgerModal').modal('show');
            };

            $('#ql_company_id').on('change', function() {
                let companyId = $(this).val();
                let isEdit = Boolean($('#ql_edit_id').val());
                $('#ql_branch_id').html('<option value="">Head Office (Whole Company)</option>');

                if (!companyId) {
                    if (!isEdit) $('#f_code_input').val('');
                    return;
                }

                $.ajax({
                    url: '/api/v1/ledgers/copy-branches',
                    type: 'GET',
                    headers: getDvAuthHeaders(),
                    data: {
                        company_id: companyId
                    },
                    success: function(res) {
                        let opts = '<option value="">Head Office (Whole Company)</option>';
                        if (res.data && res.data.length > 0) {
                            res.data.forEach(b => {
                                opts += `<option value="${b.id}">${b.branch_name}</option>`;
                            });
                        }
                        $('#ql_branch_id').html(opts);
                    }
                });

                if (isEdit) return;

                $.ajax({
                    url: '/api/v1/ledgers/generate-code',
                    type: 'GET',
                    headers: getDvAuthHeaders(),
                    data: {
                        company_id: companyId
                    },
                    success: function(res) {
                        $('#f_code_input').val(res.code);
                        let seq = 1;
                        $('#childLedgerRowsContainer .child-ledger-row').each(function() {
                            $(this).find('.cl-code').val(`${res.code}-${seq}`);
                            seq++;
                        });
                        childLedgerCounter = seq;
                    }
                });
            });

            window.addChildLedgerRow = function(id = '', name = '', code = '', status = 'active', applicableFor = [],
                description = '') {
                let parentCode = $('#f_code_input').val();
                let displayCode = code ? code : (parentCode ? `${parentCode}-${childLedgerCounter}` : '');
                childLedgerCounter++;

                let safeName = $('<div>').text(name || '').html().replace(/"/g, '&quot;');
                let safeDesc = $('<div>').text(description || '').html().replace(/"/g, '&quot;');

                let statusSelect = `
                <select class="form-select form-select-sm cl-status">
                    <option value="active" ${status.toLowerCase() === 'active' ? 'selected' : ''}>Active</option>
                    <option value="inactive" ${status.toLowerCase() === 'inactive' ? 'selected' : ''}>Inactive</option>
                    <option value="pending" ${status.toLowerCase() === 'pending' ? 'selected' : ''}>Pending</option>
                </select>`;

                let rowHtml = `
                <div class="p-2 border rounded-3 mb-2 child-ledger-row bg-white">
                    <div class="row g-2 align-items-center">
                        <input type="hidden" class="cl-id" value="${id}">
                        <div class="col-12 col-md-5">
                            <input type="text" class="form-control form-control-sm cl-name" placeholder="Child Ledger Name" value="${safeName}" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <input type="text" class="form-control form-control-sm text-uppercase cl-code bg-light" placeholder="CODE" value="${displayCode}" required readonly>
                        </div>
                        <div class="col-4 col-md-3">${statusSelect}</div>
                        <div class="col-2 col-md-1 text-end">
                            <button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="jQuery(this).closest('.child-ledger-row').remove()"><i class="fas fa-trash-alt"></i></button>
                        </div>
                        <div class="col-12 mt-1">
                            <input type="text" class="form-control form-control-sm cl-description" placeholder="Short description (optional)" value="${safeDesc}">
                        </div>
                        <div class="col-12 mt-2">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                                <small class="text-muted fw-semibold" style="font-size: 11.5px;">This Ledger is For</small>
                                <div class="d-flex flex-wrap align-items-center gap-1">
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold text-primary ql-btn-select-all" style="font-size: 11px;">Select All</button>
                                    <span class="text-muted" style="font-size: 11px;">|</span>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold text-danger ql-btn-remove-all" style="font-size: 11px;">Remove All</button>
                                    <span class="text-muted" style="font-size: 11px;">|</span>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold text-success ql-btn-same-rest" style="font-size: 11px;">Same for Rest</button>
                                </div>
                            </div>
                            <select class="form-select form-select-sm cl-applicable-for" multiple="multiple" style="width: 100%;">
                                <option value="employee">Employee</option>
                                <option value="members">Members</option>
                                <option value="customers">Customers</option>
                                <option value="vendors">Vendors</option>
                                <option value="landowners">Landowners</option>
                                <option value="agents">Agents</option>
                                <option value="ceo">CEO</option>
                                <option value="directors">Directors</option>
                                <option value="company">Company</option>
                                <option value="branches">Branches</option>
                            </select>
                        </div>
                    </div>
                </div>`;

                let $row = $(rowHtml);
                $('#childLedgerRowsContainer').append($row);

                let $select = $row.find('.cl-applicable-for');
                $select.select2({
                    dropdownParent: $('#quickLedgerModal .modal-body'),
                    placeholder: 'This Ledger is for (e.g. Employee, Vendors...)',
                    allowClear: true,
                    width: '100%'
                });
                if (Array.isArray(applicableFor) && applicableFor.length > 0) {
                    $select.val(applicableFor).trigger('change');
                }
            };

            $(document).on('click', '.ql-btn-select-all', function() {
                let $sel = $(this).closest('.child-ledger-row').find('.cl-applicable-for');
                $sel.val($sel.find('option').map(function() {
                    return $(this).val();
                }).get()).trigger('change');
            });
            $(document).on('click', '.ql-btn-remove-all', function() {
                $(this).closest('.child-ledger-row').find('.cl-applicable-for').val(null).trigger('change');
            });
            $(document).on('click', '.ql-btn-same-rest', function() {
                let $row = $(this).closest('.child-ledger-row');
                let vals = $row.find('.cl-applicable-for').val() || [];
                $row.nextAll('.child-ledger-row').each(function() {
                    $(this).find('.cl-applicable-for').val(vals).trigger('change');
                });
            });

            $('#quickLedgerForm').off('submit').on('submit', function(e) {
                e.preventDefault();
                let childLedgersList = [];
                $('.child-ledger-row').each(function() {
                    let cName = $(this).find('.cl-name').val().trim(),
                        cCode = $(this).find('.cl-code').val().trim(),
                        cStatus = $(this).find('.cl-status').val(),
                        cId = $(this).find('.cl-id').val(),
                        cDesc = $(this).find('.cl-description').val().trim(),
                        cApplicable = $(this).find('.cl-applicable-for').val() || [];
                    if (cName && cCode) {
                        childLedgersList.push({
                            id: cId,
                            name: cName,
                            code: cCode,
                            status: cStatus,
                            description: cDesc,
                            applicable_for: cApplicable
                        });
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
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm"></span> Processing...');

                let editId = $('#ql_edit_id').val();
                let submitUrl = editId ? `/api/v1/debit_vouchers/ledger-quick-update/${editId}` :
                    '/api/v1/ledgers';

                $.ajax({
                    url: submitUrl,
                    type: 'POST',
                    data: formData,
                    headers: getDvAuthHeaders(),
                    success: function(res) {
                        Swal.fire('Success', res.message, 'success');
                        $('#quickLedgerModal').modal('hide');
                        if (res.data) {
                            const {
                                ledger_name,
                                ledger_code,
                                description
                            } = res.data;
                            const optVal = `${ledger_name} (${ledger_code})`;
                            const descVal = (description !== undefined ? description : $(
                                '#ql_description_input').val() || '').trim();
                            window.dvHoaDescMap[optVal] = descVal;

                            let $opt = new Option(optVal, optVal, true, true);
                            $($opt).attr('data-desc', descVal);
                            $('#childLedgerSection').data('fetched-code', '');
                            $('#m_head_of_account').empty().append($opt).trigger('change');
                            updateQuickLedgerBtnUI();
                        }
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON?.message || 'Error saving ledger',
                            'error');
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
                    headers: getDvAuthHeaders(),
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
                                    '<tr><td colspan="3" class="text-center text-muted">No repayment history found.</td></tr>'
                                );
                            }
                        }
                    }
                });
            };

            window.fetchNextDvNo = function() {
                let compId = $('#hidden_company_id').val();
                let branchId = $('#hidden_branch_id').val() || 'HO';
                if (!compId) return;
                $.ajax({
                    url: `/api/v1/get-next-dv-no?company_id=${compId}&branch_id=${branchId}`,
                    type: 'GET',
                    headers: getDvAuthHeaders(),
                    success: function(res) {
                        $('#m_dv_no').val(res.next_dv);
                        checkDvNo();
                    }
                });
            };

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
                        headers: getDvAuthHeaders(),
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
            };

            // EXACT EDIT VOUCHER FUNCTION (100% Identical to Debit Vouchers Module)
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
                window.selectedProofFiles = [];
                $('#proofPreviewContainer').empty();
                clearBankDetails();

                $.ajax({
                    url: `/api/v1/debit_vouchers/${id}`,
                    type: 'GET',
                    headers: getDvAuthHeaders(),
                    success: function(res) {
                        if (!res || !res.data) {
                            Swal.fire('Error', 'Unable to load debit voucher details.', 'error');
                            return;
                        }
                        let data = res.data;
                        $('#v_id').val(data.id);
                        $('#m_dv_no').val(data.dv_no);
                        $('#m_voucher_date').val(data.voucher_date);
                        $('#hidden_company_id').val(data.company_id);

                        // 1. Company & Branch
                        if ($(`#m_company_id option[value='${data.company_id}']`).length === 0) {
                            $('#m_company_id').append(
                                `<option value="${data.company_id}">${data.company ? data.company.company_name : ''}</option>`
                            );
                        }
                        $('#m_company_id').prop('disabled', false).val(data.company_id).trigger(
                            'change.select2');

                        $.ajax({
                            url: `/api/v1/debit_vouchers/search-branches?q=&company_id=${data.company_id}`,
                            type: 'GET',
                            headers: getDvAuthHeaders(),
                            success: function(branchRes) {
                                let compName = data.company ? data.company.company_name :
                                    'Head Office';
                                let options =
                                    `<option value="HO" data-id="HO">Head Office (${compName})</option>`;
                                if (branchRes.data) {
                                    branchRes.data.forEach(b => {
                                        options +=
                                            `<option value="${b.id}" data-id="${b.id}">${b.branch_name}</option>`;
                                    });
                                }
                                $('#m_branch_id').html(options).prop('disabled', false);

                                let branchVal = data.branch_id || 'HO';
                                $('#hidden_branch_id').val(branchVal);
                                $('#m_branch_id').val(branchVal);
                                $('#m_dv_no, #m_voucher_date, #m_head_of_account, #m_paid_to, #btnQuickAddLedger, #btnQuickRegisterPaidTo')
                                    .prop('disabled', false);
                            }
                        });

                        // 2. Head of Account + Child Ledger
                        let hoaVal = data.head_of_account_label || data.head_of_account || '';
                        let hoaDesc = (data.head_of_account_description || '').trim();
                        window.renderLedgerDescBox('#hoaDescriptionBox', '');
                        window.renderLedgerDescBox('#childLedgerDescriptionBox', '');

                        if (hoaVal) {
                            window.dvHoaDescMap[hoaVal] = hoaDesc;
                            let $hoaOpt = new Option(hoaVal, hoaVal, true, true);
                            $($hoaOpt).attr('data-desc', hoaDesc);
                            $('#m_head_of_account').empty()
                                .append($hoaOpt)
                                .prop('disabled', false)
                                .trigger('change.select2');
                            window.renderLedgerDescBox('#hoaDescriptionBox', hoaDesc);
                        }

                        window.dvChildDescMap = {};
                        let childList = Array.isArray(data.child_ledgers) ? data.child_ledgers : [];
                        if (childList.length > 0) {
                            let opts = '<option value="">Select Ledger...</option>';
                            childList.forEach(c => {
                                let cDesc = (c.description || '').trim();
                                window.dvChildDescMap[String(c.id)] = cDesc;
                                let safeDesc = $('<div>').text(cDesc).html().replace(/"/g,
                                    '&quot;');
                                opts +=
                                    `<option value="${c.id}" data-desc="${safeDesc}">${c.ledger_name} (${c.ledger_code})</option>`;
                            });
                            $('#childLedgerSection').show().data('fetched-code', data
                                .head_of_account_code ||
                                '');
                            let selChildId = data.tbl_ledger_id ? String(data.tbl_ledger_id) : '';
                            $('#m_tbl_ledger_id')
                                .html(opts)
                                .prop('disabled', false)
                                .prop('required', true)
                                .val(selChildId)
                                .trigger('change.select2');
                            window.renderLedgerDescBox('#childLedgerDescriptionBox', window
                                .dvChildDescMap[
                                    selChildId] || '');
                        } else {
                            $('#childLedgerSection').hide().data('fetched-code', '');
                            $('#m_tbl_ledger_id').html('<option value="">Select Ledger...</option>')
                                .val('')
                                .trigger('change.select2').prop('required', false);
                        }
                        updateQuickLedgerBtnUI();

                        // 3. Paid To + Treated As
                        let paidToVal = data.paid_to_formatted || data.paid_to || '';
                        $('#m_paid_to').val(paidToVal);

                        if (data.treated_as) {
                            $('#treatedAsSection').show().data('last-paid-to', paidToVal);
                            $(`input[name="treated_as"][value="${data.treated_as.toLowerCase()}"]`)
                                .prop(
                                    'checked', true);
                        }

                        // 4. Amount, Words & Payment Mode
                        $('#m_amount').val(data.amount);
                        $('#m_payment_mode').val(data.payment_mode || 'Cash');
                        convertToWords(data.amount);
                        togglePaymentFields();

                        // 5. Bank Details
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

                        // 6. Signatories & Narration
                        fetchSignatories(data.company_id, data.branch_id || 'HO', data.approved_by, data
                            .authorized_signatory);
                        $('#m_narration').val(data.narration || '').trigger('input');

                        let savedAdvCut = parseFloat(data.commission_cut_amount || data
                                .member_advance_cut || 0) ||
                            0;
                        window.dvEditPreselect = {
                            is_edit: true,
                            amount: parseFloat(data.amount) || 0,
                            advance_cut: savedAdvCut,
                            vendor_new_bill: parseFloat(data.vendor_new_bill_amount) || 0,
                            land_record_id: data.land_record_id ? String(data.land_record_id) : '',
                            khesra_no: data.khesra_no || '',
                            land_owner_id: data.land_owner_id || '',
                            land_owner_name: data.land_owner_name || '',
                            member_payment_mode: data.member_payment_mode || ''
                        };

                        if (savedAdvCut > 0) {
                            $('#m_member_advance_cut').val(savedAdvCut);
                        }

                        // 7. Trigger Treated-As Tabs + Summary Box
                        if (typeof window.checkSalaryAndKhesra === 'function') {
                            window.checkSalaryAndKhesra();
                        }

                        // Employee Saved Fields Pre-fill
                        if ((data.treated_as || '').toLowerCase() === 'employee') {
                            let eMode = (data.is_employee_loan == 1) ? 'advance' : 'salary';
                            if (typeof window.applyEmployeeModeUI === 'function') window
                                .applyEmployeeModeUI(
                                    eMode);
                            if (data.is_old_salary_entry == 1) {
                                $('#toggle_old_salary').prop('checked', true).trigger('change');
                                $('#m_salary_month').val(data.salary_month || '');
                                $('#m_payable_salary').val(data.payable_salary || '');
                                $('#m_salary_cut_amount').val(data.salary_cut_amount || '');
                            }
                        }

                        // Khesra Saved Value Pre-fill
                        if (data.khesra_no) {
                            $('#khesraSection').show();
                            if ($(`#m_khesra_no option[value="${data.khesra_no}"]`).length === 0) {
                                $('#m_khesra_no').append(
                                    `<option value="${data.khesra_no}">${data.khesra_no}</option>`);
                            }
                            $('#m_khesra_no').val(data.khesra_no);
                            $('#hidden_land_record_id').val(data.land_record_id || '');
                        }

                        $('#modalTitle').html(
                            '<i class="fas fa-edit me-2"></i>Edit Debit Voucher (DV #' + (data
                                .dv_no || data.id) + ')');
                        $('#saveBtn').prop('disabled', false).html('Update Voucher');
                        $('#voucherModal').modal('show');
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Unable to fetch voucher.',
                            'error');
                    }
                });
            };

            // Receiver & Sender Bank Helpers
            window.fetchReceiverBankDetails = function(memberId) {
                $.ajax({
                    url: `/api/v1/get-member-bank?member_id=${encodeURIComponent(memberId)}`,
                    type: 'GET',
                    headers: getDvAuthHeaders(),
                    success: function(res) {
                        receiverBanksCache = [];
                        if (res.status === 'success' && Array.isArray(res.data) && res.data.length >
                            0) {
                            receiverBanksCache = res.data;
                            let opts = '<option value="">-- Select Bank Account --</option>';
                            res.data.forEach((b, idx) => {
                                let cleanAcc = (b.account_no || '').replace(/\s+/g, '');
                                let last4 = cleanAcc.length >= 4 ? cleanAcc.slice(-4) :
                                    cleanAcc;
                                opts += `<option value="${idx}">****${last4}</option>`;
                            });
                            $('#bt_receiver_bank_select').html(opts);
                            if (res.data.length === 1) {
                                $('#bt_receiver_bank_select').val('0').trigger('change');
                            } else {
                                $('#bt_bank_name, #bt_account_no, #bt_ifsc_code, #bt_branch, #bt_account_type')
                                    .val('');
                            }
                        } else {
                            clearBankDetails();
                        }
                    },
                    error: () => clearBankDetails()
                });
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
                } else {
                    $('#bt_bank_name, #bt_account_no, #bt_ifsc_code, #bt_branch, #bt_account_type').val('');
                }
            });

            window.clearBankDetails = function() {
                receiverBanksCache = [];
                $('#bt_receiver_bank_select').html('<option value="">-- Select Bank Account --</option>');
                $('#bt_bank_name, #bt_account_no, #bt_ifsc_code, #bt_branch, #bt_account_type').val('');
            };

            window.fetchSenderBank = function() {
                $.ajax({
                    url: '/api/v1/get-sender-bank',
                    type: 'GET',
                    headers: getDvAuthHeaders(),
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
            };

            window.togglePaymentFields = function() {
                let mode = $('#m_payment_mode').val();
                $('#bankTransferSection').hide();
                $('#bankTransferSection input, #bankTransferSection select').prop('disabled', true);
                if (mode === 'Bank Transfer') {
                    $('#bankTransferSection').show();
                    $('#bankTransferSection input, #bankTransferSection select').prop('disabled', false);
                    fetchSenderBank();
                }
            };

            window.convertToWords = function(amount) {
                if (!amount || amount == 0) {
                    $('#m_amount_words').val("");
                    return;
                }
                const a = ['', 'One ', 'Two ', 'Three ', 'Four ', 'Five ', 'Six ', 'Seven ', 'Eight ', 'Nine ',
                    'Ten ',
                    'Eleven ', 'Twelve ', 'Thirteen ', 'Fourteen ', 'Fifteen ', 'Sixteen ', 'Seventeen ',
                    'Eighteen ',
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
                    str += (n[5] != 0) ? ((str != '') ? 'and ' : '') + (a[Number(n[5])] || b[n[5][0]] + ' ' + a[
                        n[5][
                            1
                        ]]) : '';
                    return str + 'Rupees Only';
                };
                $('#m_amount_words').val(inWords(Math.floor(amount)));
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

            // Proofs & Live Camera
            window.selectedProofFiles = [];

            function renderProofPreviews() {
                let container = $('#proofPreviewContainer');
                container.empty();
                window.selectedProofFiles.forEach((file, idx) => {
                    let ext = (file.name.split('.').pop() || '').toLowerCase();
                    let isImg = file.type.startsWith('image/') || ['jpg', 'jpeg', 'png', 'webp', 'gif']
                        .includes(
                            ext);
                    let iconClass = 'fa-file-alt text-secondary';
                    if (ext === 'pdf') iconClass = 'fa-file-pdf text-danger';
                    else if (['doc', 'docx'].includes(ext)) iconClass = 'fa-file-word text-primary';
                    else if (['xls', 'xlsx', 'csv'].includes(ext)) iconClass = 'fa-file-excel text-success';

                    let thumbHtml = isImg ?
                        `<img src="${URL.createObjectURL(file)}" style="width: 68px; height: 54px; object-fit: cover; border-radius: 4px;">` :
                        `<div class="d-flex align-items-center justify-content-center bg-light rounded" style="width: 68px; height: 54px;"><i class="fas ${iconClass} fa-2x"></i></div>`;

                    container.append(`
                    <div class="position-relative border rounded p-1 bg-white shadow-sm text-center" style="width: 82px;">
                        <button type="button" class="btn btn-danger rounded-circle position-absolute top-0 end-0 remove-proof-file-btn"
                            data-idx="${idx}" title="Remove"
                            style="width: 20px; height: 20px; padding: 0; font-size: 10px; line-height: 1; transform: translate(35%, -35%);">
                            <i class="fas fa-times"></i>
                        </button>
                        ${thumbHtml}
                        <div class="text-truncate mt-1" style="font-size: 10px; max-width: 74px;" title="${file.name}">${file.name}</div>
                    </div>`);
                });
            }

            let dvCameraStream = null;
            let dvCameraFacing = 'environment';
            let dvCameraSwitching = false;

            function stopDvCameraStream() {
                if (dvCameraStream) {
                    dvCameraStream.getTracks().forEach(track => {
                        try {
                            track.stop();
                        } catch (e) {}
                    });
                    dvCameraStream = null;
                }
                let videoEl = document.getElementById('dvCameraVideo');
                if (videoEl) {
                    videoEl.pause();
                    videoEl.srcObject = null;
                }
            }

            async function findTargetDeviceId(wantFacing) {
                try {
                    let devices = await navigator.mediaDevices.enumerateDevices();
                    let cams = devices.filter(d => d.kind === 'videoinput');
                    $('#btnSwitchDvCamera').toggle(cams.length > 1);
                    if (cams.length <= 1) return null;
                    let isFront = (wantFacing === 'user');
                    let matched = cams.find(d => {
                        let lbl = (d.label || '').toLowerCase();
                        if (isFront) return lbl.includes('front') || lbl.includes('user') || lbl.includes(
                            'selfie');
                        return lbl.includes('back') || lbl.includes('rear') || lbl.includes('environment');
                    });
                    return matched ? matched.deviceId : null;
                } catch (e) {
                    return null;
                }
            }

            async function startDvCameraStream(targetFacing) {
                if (dvCameraSwitching) return false;
                dvCameraSwitching = true;
                $('#btnSwitchDvCamera').prop('disabled', true);
                try {
                    stopDvCameraStream();
                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                        $('#m_proof_camera').click();
                        return false;
                    }
                    await new Promise(r => setTimeout(r, 200));
                    let matchedDeviceId = await findTargetDeviceId(targetFacing);
                    let attempts = [{
                        video: {
                            facingMode: {
                                exact: targetFacing
                            }
                        },
                        audio: false
                    }];
                    if (matchedDeviceId) attempts.push({
                        video: {
                            deviceId: {
                                exact: matchedDeviceId
                            }
                        },
                        audio: false
                    });
                    attempts.push({
                        video: {
                            facingMode: {
                                ideal: targetFacing
                            }
                        },
                        audio: false
                    }, {
                        video: true,
                        audio: false
                    });

                    for (let constraints of attempts) {
                        try {
                            dvCameraStream = await navigator.mediaDevices.getUserMedia(constraints);
                            let videoEl = document.getElementById('dvCameraVideo');
                            videoEl.srcObject = dvCameraStream;
                            await videoEl.play().catch(() => {});
                            let track = dvCameraStream.getVideoTracks()[0];
                            let settings = (track && track.getSettings) ? track.getSettings() : {};
                            dvCameraFacing = (settings.facingMode === 'user' || settings.facingMode ===
                                    'environment') ?
                                settings.facingMode : targetFacing;
                            await findTargetDeviceId(dvCameraFacing);
                            return true;
                        } catch (err) {
                            continue;
                        }
                    }
                    Swal.fire('Camera Unavailable', 'Camera access nahi mila.', 'warning');
                    return false;
                } finally {
                    dvCameraSwitching = false;
                    $('#btnSwitchDvCamera').prop('disabled', false);
                }
            }

            window.openDirectCameraModal = async function() {
                dvCameraFacing = 'environment';
                if (await startDvCameraStream('environment')) $('#dvCameraModal').modal('show');
            };
            window.switchDirectCamera = async function() {
                if (dvCameraSwitching) return;
                await startDvCameraStream(dvCameraFacing === 'environment' ? 'user' : 'environment');
            };
            window.closeDirectCameraModal = function() {
                stopDvCameraStream();
                $('#dvCameraModal').modal('hide');
            };
            window.captureDirectCameraPhoto = function() {
                let video = document.getElementById('dvCameraVideo');
                let canvas = document.getElementById('dvCameraCanvas');
                if (!video || !video.videoWidth) return;
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                canvas.toBlob(function(blob) {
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
        })(jQuery);
    </script>
@endpush
