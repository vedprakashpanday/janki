@extends('layout.app')

@section('content')
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        /* Strict Zero-Overflow & All-Device Responsiveness */
        .dv-page-wrap {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            box-sizing: border-box;
        }

        .dv-page-wrap *,
        .dv-page-wrap *::before,
        .dv-page-wrap *::after {
            box-sizing: border-box;
        }

        .dv-header-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 12px 16px;
        }

        .dv-filter-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
        }

        .dv-table-card {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;
        }

        /* Modern Mobile Card UI */
        .dv-mobile-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .dv-mobile-card:active {
            transform: scale(0.995);
        }

        .dv-mobile-card .dv-mc-top {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 10px 14px;
            border-bottom: 1px solid #e2e8f0;
        }

        .dv-mobile-card .dv-mc-body {
            padding: 12px 14px;
        }

        .dv-mobile-card .dv-mc-actions {
            background: #f8fafc;
            padding: 8px 12px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
        }

        .dv-mobile-card .dv-mc-actions .btn {
            width: 36px;
            height: 34px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
        }

        /* Paid To Clean Stacked Link (No Underline) */
        .ph-open-link {
            text-decoration: none !important;
            display: inline-block;
            line-height: 1.25;
            word-break: break-word;
            transition: opacity 0.15s ease;
        }

        .ph-open-link:hover {
            opacity: 0.8;
            text-decoration: none !important;
        }

        /* Select2 Positioning & Height Fix inside Modals */
        .dv-select2-wrap,
        #voucherModal .dv-select2-wrap,
        #quickLedgerModal .child-ledger-row .col-12 {
            position: relative;
        }

        /* Sirf inline Select2 box par 100% width lagao, floating dropdown par NAHI */
        .select2.select2-container {
            width: 100% !important;
            max-width: 100% !important;
        }

        .select2.select2-container .select2-selection--single {
            height: 38px !important;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            display: flex;
            align-items: center;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
            padding-right: 28px;
            font-size: 13.5px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }

        .select2-container.select2-container--open {
            z-index: 1095 !important;
        }

       .select2-container--open .select2-dropdown {
            z-index: 1095 !important;
            border-color: #cbd5e1;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.14);
        }

        .select2-container--open .select2-dropdown--below {
            margin-top: 2px;
        }

        /* Floating Bulk Action Bar Responsive */
        #dvFloatingBar {
            max-width: calc(100vw - 24px);
            flex-wrap: nowrap;
            justify-content: center;
        }

        /* Ledger Description (Input ke neeche readable box + Select2 Hover Tooltip) */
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

        /* Strict Summary Guard: Normal employees aur non-DV privileged staff ke liye saari summaries hide */
        #voucherModal.dv-no-summary .dv-summary-restricted {
            display: none !important;
        }

        .tds-member-row .select2-container .select2-selection--single {
            height: 31px !important;
        }

        .tds-member-row .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 29px !important;
            font-size: 12.5px !important;
        }

        .tds-member-row .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 29px !important;
        }

        @media (max-width: 767.98px) {
            .dv-header-card {
                padding: 10px 12px;
            }

            .dv-icon-btn-mobile {
                width: 36px;
                height: 36px;
                padding: 0 !important;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border-radius: 10px !important;
            }

            #voucherModal .modal-body {
                padding: 12px !important;
            }

            #dvFloatingBar {
                padding: 8px 12px !important;
                gap: 8px !important;
            }
        }
    </style>

    <!-- 🛡️ View Permission Check -->
    <div class="dv-page-wrap" data-permission="{{ $prefix }}view">
        <div class="container-fluid px-2 px-md-3 py-2">

            <!-- 🔥 HEADER BAR (Mobile: Icons Only | Desktop: Icon + Text) -->
            <div class="dv-header-card shadow-sm mb-3 d-flex justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                        style="width: 38px; height: 38px;">
                        <i class="fas fa-file-invoice-dollar fs-5"></i>
                    </div>
                    <div class="min-w-0">
                        <h5 class="fw-bold mb-0 text-dark text-truncate" style="font-size: 1rem;">
                            {{ $source === 'index' ? 'Debit Vouchers (Today)' : 'Debit Vouchers Directory' }}
                        </h5>
                        <small class="text-muted d-none d-sm-block" style="font-size: 11.5px;">
                            Manage, filter &amp; audit all payment vouchers
                        </small>
                    </div>
                </div>

                <!-- 🛡️ Add / Request Button Logic -->
                <div class="d-flex gap-2 flex-shrink-0">
                    <button
                        class="btn btn-primary btn-sm px-md-3 rounded-pill shadow-sm fw-semibold dv-icon-btn-mobile secured-item"
                        data-permission="{{ $prefix }}add_direct" onclick="openAddModal()" title="New Voucher">
                        <i class="fas fa-plus-circle"></i>
                        <span class="d-none d-md-inline ms-1">New Voucher</span>
                    </button>
                    <button
                        class="btn btn-warning btn-sm px-md-3 rounded-pill shadow-sm fw-semibold text-dark dv-icon-btn-mobile secured-item"
                        data-permission="{{ $prefix }}add_request" onclick="openAddModal()" title="Request Voucher">
                        <i class="fas fa-paper-plane"></i>
                        <span class="d-none d-md-inline ms-1">Request Voucher</span>
                    </button>
                </div>
            </div>

            <!-- 🔥 DATE FILTER BAR -->
            <div class="dv-filter-card shadow-sm p-2 p-md-3 mb-3">
                <div class="row g-2 align-items-end">
                    <div class="col-5 col-sm-5 col-md-3">
                        <label class="small fw-bold text-secondary mb-1">Start Date</label>
                        <input type="date" id="filter_start_date" class="form-control form-control-sm">
                    </div>
                    <div class="col-5 col-sm-5 col-md-3">
                        <label class="small fw-bold text-secondary mb-1">End Date</label>
                        <input type="date" id="filter_end_date" class="form-control form-control-sm">
                    </div>
                    <div class="col-2 col-sm-2 col-md-2">
                        <button class="btn btn-sm btn-primary w-100 fw-semibold rounded-2" onclick="table.ajax.reload()"
                            title="Apply Date Filter" style="height: 31px;">
                            <i class="fas fa-filter"></i>
                            <span class="d-none d-md-inline ms-1">Apply</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 🔥 TOP FILTER BAR (Admin, Privileged Employee, Director & CEO) -->
            <div id="dvTopFilterBar" class="dv-filter-card shadow-sm mb-3" style="display: none;">
                <div class="p-2 p-md-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-md-4">
                            <label class="small fw-bold text-secondary mb-1">Company</label>
                            <select id="filter_company_id" class="form-select form-select-sm">
                                <option value="">All Companies</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="small fw-bold text-secondary mb-1">Branch</label>
                            <select id="filter_branch_id" class="form-select form-select-sm" disabled>
                                <option value="">All Branches</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 d-flex gap-2 justify-content-end mt-2 mt-md-0">
                            <button type="button"
                                class="btn btn-sm btn-outline-secondary fw-semibold flex-fill flex-md-grow-0"
                                id="btnResetDvFilters" title="Reset Filters">
                                <i class="fas fa-undo"></i>
                                <span class="d-none d-md-inline ms-1">Reset</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-success fw-semibold flex-fill flex-md-grow-0"
                                onclick="exportFilteredDvExcel()" title="Export Excel">
                                <i class="fas fa-file-excel"></i>
                                <span class="d-none d-md-inline ms-1">Excel</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-dark fw-semibold flex-fill flex-md-grow-0"
                                onclick="printFilteredDvList()" title="Print List">
                                <i class="fas fa-print"></i>
                                <span class="d-none d-md-inline ms-1">Print</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 💻 DESKTOP & TABLET DATATABLE -->
            <div class="card dv-table-card shadow-sm d-none d-md-block">
                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="dvDataTable" style="width: 100%;">
                            <thead class="bg-light">
                                <tr>
                                    <th class="text-center" style="width: 36px;">
                                        <input type="checkbox" class="form-check-input" id="dvSelectAllCheckbox"
                                            title="Select All">
                                    </th>
                                    <th class="ps-3">DV No</th>
                                    <th>Date</th>
                                    <th>Head of Account</th>
                                    <th>Ledger</th>
                                    <th>Paid To</th>
                                    <th>Amount Paid</th>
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

            <!-- 📱 MOBILE SEARCH BAR -->
            <div class="dv-filter-card shadow-sm mb-3 p-2 d-md-none">
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm flex-grow-1">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i
                                class="fas fa-search"></i></span>
                        <input type="text" id="customSearch" class="form-control border-start-0 ps-0"
                            placeholder="Search DV No, Account, Paid To...">
                    </div>
                    <button class="btn btn-success btn-sm shadow-sm flex-shrink-0" id="btnExportExcel"
                        onclick="exportFilteredDvExcel()" title="Export Excel" style="width: 36px; height: 31px;">
                        <i class="fas fa-file-excel"></i>
                    </button>
                </div>
            </div>

            <!-- 📱 MOBILE CARDS CONTAINER -->
            <div class="d-md-none pb-5" id="mobileCardsContainer">
                <div class="text-center py-5" id="mobileLoader">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 text-muted small">Loading vouchers...</p>
                </div>
            </div>
        </div>

        <!-- 🔥 ADD / EDIT VOUCHER MODAL (Full-screen on Mobile, Scrollable on Desktop) -->
       <div class="modal fade dv-no-summary" id="voucherModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-light border-bottom py-3">
                        <h5 class="modal-title fw-bold text-primary mb-0" id="modalTitle">
                            <i class="fas fa-plus-circle me-2"></i>Add Debit Voucher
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
                                    <input type="date" class="form-control" id="m_voucher_date" name="voucher_date"
                                        required disabled>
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
                                            style="display: none; height: 38px;" disabled
                                            title="Add New Master & Ledgers">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                    <div id="hoaDescriptionBox" class="dv-ledger-desc-box" style="display: none;"></div>
                                </div>

                                <!-- Child Ledger Selection (Select2) -->
                                <div class="col-12 col-md-6 dv-select2-wrap" id="childLedgerSection"
                                    style="display: none;">
                                    <label class="small fw-bold text-info mb-1">Select Specific Ledger *</label>
                                    <select class="form-select select2-child-ledger" id="m_tbl_ledger_id"
                                        name="tbl_ledger_id" style="width: 100%;" required>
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
                                        <button type="button" class="btn btn-info text-white fw-bold px-3 shadow-none dv-summary-restricted"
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
                                                <input type="radio" class="btn-check treated-as-radio"
                                                    name="treated_as" id="treat_{{ $rKey }}"
                                                    value="{{ $rKey }}" autocomplete="off">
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
    class="row text-center mt-3 bg-white rounded-3 shadow-sm p-2 border mx-0 dv-summary-restricted"
                                        style="display: none;">
                                        <div class="col-4">
                                            <small class="text-muted fw-bold d-block" id="landTotalLabel">Total
                                                Value</small>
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
                                <div id="vendorBillSection"
                                    class="col-12 mb-1 bg-light p-3 rounded-3 border border-warning"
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
                                                Naya bill aaya ho toh yahan dalein. Sirf purana baki chuka rahe hain toh
                                                khali chhodein.
                                            </small>
                                        </div>
                                    </div>

                                    <div id="vendorPaymentSummaryBox"
    class="row text-center mt-3 bg-white rounded-3 shadow-sm p-2 border mx-0 dv-summary-restricted">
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
                                            <span class="fw-bold text-danger small"
                                                id="disp_vendor_remaining">₹0.00</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- MEMBER COMMISSION / ADVANCE / SITE VISIT SECTION -->
                                <div id="memberPaymentSection"
                                    class="col-12 mb-1 bg-light p-3 rounded-3 border border-success"
                                    style="display: none;">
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

                                    <div class="row text-center bg-white rounded-3 shadow-sm p-2 border mx-0 mb-2 dv-summary-restricted"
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

                                   <div class="row text-center bg-white rounded-3 shadow-sm p-2 border mx-0 mb-2 dv-summary-restricted"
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
    class="row text-center bg-white rounded-3 shadow-sm p-2 border border-info mx-0 dv-summary-restricted"
                                        style="display: none;">
                                        <div class="col-4">
                                            <small class="text-muted fw-bold d-block">Visits (<span
                                                    id="disp_mem_sv_elig">0</span>)</small>
                                            <span class="fw-bold text-dark small" id="disp_mem_sv_total">₹0.00</span>
                                        </div>
                                        <div class="col-4 border-start border-end">
                                            <small class="text-muted fw-bold d-block">Paid</small>
                                            <span class="fw-bold text-success small"
                                                id="disp_mem_sv_paid_amt">₹0.00</span>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted fw-bold d-block">Remaining</small>
                                            <span class="fw-bold text-info small" id="disp_mem_sv_rem">₹0.00</span>
                                        </div>
                                    </div>

                                    <div id="memberTdsBox"
    class="row text-center bg-white rounded-3 shadow-sm p-2 border border-warning mx-0 dv-summary-restricted"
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

                                <!-- VENDOR / NON-MEMBER TDS MULTI-MEMBER DISTRIBUTION SECTION -->
                                <input type="hidden" id="paid_tds_member_submitted" name="paid_tds_member_submitted" value="0" disabled>
                                <div id="tdsMemberSplitSection"
                                    class="col-12 mb-1 bg-light p-3 rounded-3 border border-warning"
                                    style="display: none;">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <h6 class="fw-bold text-warning-emphasis mb-0">
                                            <i class="fas fa-percentage me-1"></i> Member-wise TDS Paid Split
                                        </h6>
                                        <div class="d-flex align-items-center gap-2 small">
                                            <span class="badge bg-dark text-warning" id="tdsSplitTotalBadge">Split Total: ₹0.00</span>
                                            <span class="badge bg-secondary-subtle text-dark border" id="tdsSplitMatchBadge" style="display: none;"></span>
                                        </div>
                                    </div>
                                    <div id="tdsMemberRowsContainer"></div>
                                    <small class="text-muted d-block mt-1" style="font-size: 11px;">
                                        <i class="fas fa-info-circle text-warning me-1"></i>
                                        Ek baar select kiya hua member agli row mein dobara nahi dikhega.
                                    </small>
                                </div>

                                <!-- 🔥 UNIFIED EMPLOYEE PAYMENT SECTION (Salary | Advance/Loan | Incentive) -->
                                <div id="employeePaymentSection"
                                    class="col-12 mb-2 bg-light p-3 rounded-3 border border-primary"
                                    style="display: none;">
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
                                            <label class="btn btn-outline-info text-dark fw-bold" for="em_advance">Advance
                                                / Loan</label>

                                            <input type="radio" class="btn-check emp-mode-radio"
                                                name="employee_payment_mode_ui" id="em_incentive" value="incentive"
                                                autocomplete="off">
                                            <label class="btn btn-outline-success fw-bold"
                                                for="em_incentive">Incentive</label>
                                        </div>
                                    </div>

                                    <input type="hidden" id="m_employee_payment_mode" name="employee_payment_mode"
                                        value="">

                                    <!-- 📊 LOAN / ADVANCE LIVE SUMMARY BOX (Visible in Salary & Advance Modes) -->
                                    <div id="empLoanSummaryBox"
    class="row text-center mb-2 bg-white rounded-3 shadow-sm p-2 border mx-0 loanStatsBox dv-summary-restricted">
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

                                    <!-- 📊 INCENTIVE LIVE SUMMARY BOX (Visible in Incentive Mode & Salary Old Entry) -->
                                    <div id="empIncentiveSummaryBox"
    class="row text-center mb-2 bg-white rounded-3 shadow-sm p-2 border border-success mx-0 dv-summary-restricted"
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

                                    <!-- 1️⃣ SALARY MODE PANEL -->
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
                                            <div class="col-6 dv-summary-restricted">
    <label class="small fw-bold">Left Amount (₹)</label>
    <input type="text"
        class="form-control form-control-sm text-danger fw-bold"
        id="def_salary_left_amount" readonly placeholder="0.00">
    <input type="hidden" id="hidden_salary_id" name="salary_id">
</div>
                                        </div>
                                    </div>

                                    <!-- 2️⃣ INCENTIVE MODE PANEL (Vendor New Bill Jaisa) -->
                                    <div id="empIncentivePanel" class="row g-2 align-items-end mt-1"
                                        style="display: none;">
                                        <div class="col-12 col-md-6">
                                            <label class="small fw-bold text-dark">New Incentive Amount (₹) <span
                                                    class="text-muted fw-normal">(Optional)</span></label>
                                            <input type="number" step="0.01" min="0"
                                                class="form-control form-control-sm border-success"
                                                id="m_emp_new_incentive" name="employee_new_incentive_amount"
                                                placeholder="Enter new incentive if any">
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
                                                id="bt_sender_bank" name="sender_bank"
                                                placeholder="Select Company Bank..." autocomplete="off">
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
                                        <i class="fas fa-paperclip me-1"></i> Attach Proof (Optional - Image, PDF, DOCX,
                                        XLSX)
                                    </label>
                                    <div class="d-flex flex-wrap gap-2 align-items-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold"
                                            onclick="$('#m_proofs').click()" title="Choose Files">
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
                            <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold" id="saveBtn">Save
                                Voucher</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- 🔥 DIRECT LIVE CAMERA MODAL -->
        <div class="modal fade" id="dvCameraModal" tabindex="-1" data-bs-backdrop="static" style="z-index: 1065;">
            <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow-lg bg-dark">
                    <div class="modal-header bg-dark text-white py-2 border-secondary">
                        <h6 class="modal-title fw-bold mb-0"><i class="fas fa-camera me-2"></i>Take Photo</h6>
                        <button type="button" class="btn-close btn-close-white"
                            onclick="closeDirectCameraModal()"></button>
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

        <!-- 🔥 360° PERSON PAYMENT HISTORY MODAL -->
        <div class="modal fade" id="personHistoryModal" tabindex="-1" aria-hidden="true" style="z-index: 1080;">
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow-lg">
                    <div
                        class="modal-header bg-primary text-white py-2 px-3 d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0 flex-grow-1">
                            <h6 class="modal-title fw-bold mb-0 text-truncate">
                                <i class="fas fa-history me-2"></i><span id="phPersonTitle">-</span>
                            </h6>
                            <small class="opacity-75 d-none d-sm-block" style="font-size: 11px;">Company-wise &amp;
                                Module-wise Complete Debit Voucher Ledger</small>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <button type="button" class="btn btn-sm btn-warning text-dark fw-bold px-2 py-1"
                                onclick="printHistoryModal('person')" title="Print History">
                                <i class="fas fa-print"></i><span class="d-none d-sm-inline ms-1">Print</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-light text-dark fw-bold px-2 py-1"
                                data-bs-dismiss="modal" aria-label="Close" title="Close">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="modal-body bg-light p-2 p-md-3" id="personHistoryBody">
                        <div class="text-center py-5 text-muted">
                            <div class="spinner-border text-primary mb-2" role="status"></div>
                            <div>Loading payment history...</div>
                        </div>
                    </div>
                    <div class="modal-footer py-2 bg-white border-top d-md-none">
                        <button type="button" class="btn btn-secondary btn-sm w-100 fw-bold" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Close
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🔥 LEDGER-WISE PAYMENT HISTORY MODAL -->
        <div class="modal fade" id="ledgerHistoryModal" tabindex="-1" aria-hidden="true" style="z-index: 1080;">
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow-lg">
                    <div
                        class="modal-header bg-dark text-white py-2 px-3 d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0 flex-grow-1">
                            <h6 class="modal-title fw-bold mb-0 text-truncate">
                                <i class="fas fa-book me-2 text-info"></i>Ledger History: <span
                                    id="lhLedgerTitle">-</span>
                            </h6>
                            <small class="opacity-75 d-none d-sm-block" style="font-size: 11px;">Company-wise Debit
                                Vouchers with Bank/Cash Split &amp; Grand Sum</small>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <button type="button" class="btn btn-sm btn-warning text-dark fw-bold px-2 py-1"
                                onclick="printHistoryModal('ledger')" title="Print History">
                                <i class="fas fa-print"></i><span class="d-none d-sm-inline ms-1">Print</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-light text-dark fw-bold px-2 py-1"
                                data-bs-dismiss="modal" aria-label="Close" title="Close">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="modal-body bg-light p-2 p-md-3" id="ledgerHistoryBody">
                        <div class="text-center py-5 text-muted">
                            <div class="spinner-border text-primary mb-2" role="status"></div>
                            <div>Loading ledger history...</div>
                        </div>
                    </div>
                    <div class="modal-footer py-2 bg-white border-top d-md-none">
                        <button type="button" class="btn btn-secondary btn-sm w-100 fw-bold" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Close
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🔥 HEAD OF ACCOUNT HISTORY MODAL (Company -> Ledgers -> Vouchers) -->
        <div class="modal fade" id="hoaHistoryModal" tabindex="-1" aria-hidden="true" style="z-index: 1080;">
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-indigo text-white py-2 px-3 d-flex align-items-center justify-content-between gap-2"
                        style="background: #1e3a8a;">
                        <div class="min-w-0 flex-grow-1">
                            <h6 class="modal-title fw-bold mb-0 text-truncate">
                                <i class="fas fa-sitemap me-2 text-warning"></i>Head of Account: <span
                                    id="hoaHistoryTitle">-</span>
                            </h6>
                            <small class="opacity-75 d-none d-sm-block" style="font-size: 11px;">Company-wise &amp;
                                Child Ledger-wise Debit Vouchers</small>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <button type="button" class="btn btn-sm btn-warning text-dark fw-bold px-2 py-1"
                                onclick="printHistoryModal('hoa')" title="Print History">
                                <i class="fas fa-print"></i><span class="d-none d-sm-inline ms-1">Print</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-light text-dark fw-bold px-2 py-1"
                                data-bs-dismiss="modal" aria-label="Close" title="Close">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="modal-body bg-light p-2 p-md-3" id="hoaHistoryBody">
                        <div class="text-center py-5 text-muted">
                            <div class="spinner-border text-primary mb-2" role="status"></div>
                            <div>Loading Head of Account history...</div>
                        </div>
                    </div>
                    <div class="modal-footer py-2 bg-white border-top d-md-none">
                        <button type="button" class="btn btn-secondary btn-sm w-100 fw-bold" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Close
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 📒 QUICK ADD / EDIT LEDGER MODAL (Synced with New Ledger Design) -->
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
                                    <input type="text" id="company_display_input" class="form-control bg-light"
                                        readonly placeholder="Auto-filled">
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
                                    <input type="text" name="ledger_code" id="f_code_input"
                                        class="form-control bg-light" required readonly>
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
                                    style="background-color: var(--brand-primary, #2563eb);"
                                    id="quickLedgerSaveBtn">Save Complete Ledger</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- 💰 Advance History Modal -->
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

        @include('admin.debit_vouchers.partials.quick_register_paid_to')

        <!-- 🔥 FLOATING BULK ACTION BAR (Mobile: Icons Only | Desktop: Icon + Text) -->
        <div id="dvFloatingBar"
            class="position-fixed bottom-0 start-50 translate-middle-x mb-3 px-3 py-2 bg-dark text-white rounded-pill shadow-lg align-items-center gap-2"
            style="display: none; z-index: 1055;">
            <span class="badge bg-primary rounded-pill px-2 py-1" id="dvSelectedCount">0</span>

            <button type="button" class="btn btn-sm btn-outline-light rounded-pill fw-semibold"
                id="btnFloatSelectAll" onclick="toggleSelectAllDv()" title="Select All">
                <i class="fas fa-check-double"></i>
                <span class="d-none d-md-inline ms-1">Select All</span>
            </button>

            <button type="button" class="btn btn-sm btn-warning text-dark rounded-pill fw-semibold"
                id="btnFloatSoftDelete" style="display: none;" onclick="bulkDeleteDv(false)"
                title="Delete Selected">
                <i class="fas fa-trash"></i>
                <span class="d-none d-md-inline ms-1">Delete</span>
            </button>

            <button type="button" class="btn btn-sm btn-danger rounded-pill fw-semibold" id="btnFloatHardDelete"
                style="display: none;" onclick="bulkDeleteDv(true)" title="Delete Permanently">
                <i class="fas fa-fire"></i>
                <span class="d-none d-md-inline ms-1">Permanent</span>
            </button>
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
        const pageSource = "{{ $source ?? 'index' }}";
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

        // Helper: Paid To ko "Name" (upar) aur "ID" (neeche) mein clean format karega (No underline)
        function formatPaidToStackedHtml(displayStr, rawStr, isClickable) {
            let label = (displayStr || rawStr || '').trim();
            if (!label || label === 'N/A') return '<span class="text-muted">N/A</span>';

            let namePart = label;
            let idPart = '';
            let match = label.match(/^(.*?)\s*\(([^()]+)\)$/);
            if (match) {
                namePart = match[1].trim();
                idPart = match[2].trim();
            }

            let safeName = $('<div>').text(namePart).html();
            let safeId = $('<div>').text(idPart).html();
            let safeRaw = $('<div>').text(rawStr || label).html();
            let safeFull = $('<div>').text(label).html();

            let inner = `<div class="fw-semibold ${isClickable ? 'text-primary' : 'text-dark'}">${safeName}</div>` +
                (safeId ? `<small class="text-muted d-block" style="font-size: 11.5px;">${safeId}</small>` : '');

            if (isClickable) {
                return `<a href="javascript:void(0)" class="ph-open-link" data-paid-to="${safeRaw.replace(/"/g, '&quot;')}" data-paid-to-label="${safeFull.replace(/"/g, '&quot;')}" title="Click to view full payment history">${inner}</a>`;
            }
            return inner;
        }

        // Strict Summary Visibility (Fail-Closed until API confirms)
        window.dvCanViewSummary = false;

        function dvGetAnyAuthToken() {
            return localStorage.getItem('admin_token') ||
                localStorage.getItem('emp_token') ||
                localStorage.getItem('token') ||
                sessionStorage.getItem('token') ||
                '';
        }

        function dvGetAnyAuthHeaders() {
            let t = dvGetAnyAuthToken();
            return t ? { 'Authorization': 'Bearer ' + t } : {};
        }

        window.setDvSummaryVisibility = function(canView) {
            window.dvCanViewSummary = Boolean(canView);
            $('#voucherModal').toggleClass('dv-no-summary', !window.dvCanViewSummary);
        };

        window.fetchDvSummaryPermission = function() {
            $.ajax({
                url: '/api/v1/debit_vouchers/summary-permission',
                type: 'GET',
                headers: dvGetAnyAuthHeaders(),
                success: function(res) {
                    window.setDvSummaryVisibility(Boolean(res && res.can_view_summary));
                },
                error: function() {
                    window.setDvSummaryVisibility(false);
                }
            });
        };

        // ============================================================
        // VENDOR / NON-MEMBER TDS MULTI-MEMBER SELECT2 ENGINE
        // ============================================================
        window.updateTdsMemberSplitTotal = function() {
            let sum = 0;
            $('#tdsMemberRowsContainer .tds-member-amount').each(function() {
                let v = parseFloat($(this).val()) || 0;
                if (v > 0) sum += v;
            });
            $('#tdsSplitTotalBadge').text('Split Total: ₹' + sum.toFixed(2));

            let dvAmt = parseFloat($('#m_amount').val()) || 0;
            let $match = $('#tdsSplitMatchBadge');
            if (dvAmt > 0 && sum > 0) {
                let diff = dvAmt - sum;
                if (Math.abs(diff) <= 0.01) {
                    $match.attr('class', 'badge bg-success-subtle text-success border border-success')
                        .text('Matches DV Amt').show();
                } else {
                    $match.attr('class', 'badge bg-danger-subtle text-danger border border-danger')
                        .text('Diff: ₹' + diff.toFixed(2)).show();
                }
            } else {
                $match.hide();
            }
        };

        window.refreshTdsMemberRowButtons = function() {
            let $rows = $('#tdsMemberRowsContainer .tds-member-row');
            $rows.each(function(idx) {
                let $btnWrap = $(this).find('.tds-row-actions');
                if (idx === 0) {
                    $btnWrap.html(
                        '<button type="button" class="btn btn-sm btn-success btn-add-tds-member px-2" title="Add Member Row">' +
                        '<i class="fas fa-plus"></i></button>'
                    );
                } else {
                    $btnWrap.html(
                        '<button type="button" class="btn btn-sm btn-success btn-add-tds-member px-2" title="Add Member Row">' +
                        '<i class="fas fa-plus"></i></button>' +
                        '<button type="button" class="btn btn-sm btn-danger btn-remove-tds-member px-2" title="Remove Row">' +
                        '<i class="fas fa-minus"></i></button>'
                    );
                }
            });
        };

        window.clearTdsMemberRows = function() {
            $('#tdsMemberRowsContainer .tds-member-select').each(function() {
                if ($(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2('destroy');
                }
            });
            $('#tdsMemberRowsContainer').empty();
            window.updateTdsMemberSplitTotal();
        };

        window.addTdsMemberRow = function(memberId = '', memberText = '', tdsAmount = '') {
            let safeAmt = (tdsAmount !== '' && tdsAmount !== null && tdsAmount !== undefined && Number(tdsAmount) > 0)
                ? Number(tdsAmount)
                : '';

            let $row = $(`
                <div class="row g-2 align-items-center mb-2 tds-member-row">
                    <div class="col-12 col-md-6 dv-select2-wrap">
                        <select class="form-select form-select-sm tds-member-select" name="tds_member_ids[]" style="width: 100%;">
                            <option value=""></option>
                        </select>
                    </div>
                    <div class="col-8 col-md-4">
                        <input type="number" step="0.01" min="0"
                            class="form-control form-control-sm tds-member-amount"
                            name="tds_member_amounts[]"
                            placeholder="Enter TDS Amount"
                            value="${safeAmt}">
                    </div>
                    <div class="col-4 col-md-2 d-flex justify-content-end gap-1 tds-row-actions"></div>
                </div>
            `);

            $('#tdsMemberRowsContainer').append($row);
            window.refreshTdsMemberRowButtons();

            let $select = $row.find('.tds-member-select');
            $select.select2({
                dropdownParent: $select.parent().css('position', 'relative'),
                placeholder: 'Search Member (Name / ID)...',
                allowClear: true,
                width: '100%',
                ajax: {
                    url: '/api/v1/debit_vouchers/search-tds-members',
                    dataType: 'json',
                    delay: 250,
                    headers: dvGetAnyAuthHeaders(),
                    cache: false,
                    data: function(params) {
                        let excludeIds = [];
                        $('#tdsMemberRowsContainer .tds-member-select').each(function() {
                            if (this !== $select[0]) {
                                let v = $(this).val();
                                if (v) excludeIds.push(String(v).trim());
                            }
                        });
                        return {
                            q: (params.term || '').trim(),
                            company_id: $('#hidden_company_id').val() || '',
                            exclude_ids: excludeIds.join(',')
                        };
                    },
                    processResults: function(res) {
                        return {
                            results: (res && Array.isArray(res.results)) ? res.results : []
                        };
                    }
                }
            });

            if (memberId) {
                let opt = new Option(memberText || memberId, memberId, true, true);
                $select.append(opt).trigger('change');
            }

            $select.on('select2:select', function(e) {
                let picked = String((e.params && e.params.data && e.params.data.id) || '').trim();
                if (!picked) return;
                let duplicateFound = false;
                $('#tdsMemberRowsContainer .tds-member-select').each(function() {
                    if (this !== $select[0] && String($(this).val() || '').trim() === picked) {
                        duplicateFound = true;
                    }
                });
                if (duplicateFound) {
                    $select.val(null).trigger('change');
                    Swal.fire('Duplicate Member', 'Ye member pehle hi select ho chuka hai.', 'warning');
                }
            });

            window.updateTdsMemberSplitTotal();
        };

        $(document).on('click', '.btn-add-tds-member', function() {
            window.addTdsMemberRow();
        });

        $(document).on('click', '.btn-remove-tds-member', function() {
            let $row = $(this).closest('.tds-member-row');
            let $sel = $row.find('.tds-member-select');
            if ($sel.hasClass('select2-hidden-accessible')) {
                $sel.select2('destroy');
            }
            $row.remove();
            window.refreshTdsMemberRowButtons();
            window.updateTdsMemberSplitTotal();
        });

        $(document).on('input', '.tds-member-amount', function() {
            window.updateTdsMemberSplitTotal();
        });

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
    window.fetchDvSummaryPermission();
            let u_member_id = "";
            // Helper: Har Select2 ko uske exact input ke theek neeche pin rakhne ke liye
            // Helper: Har Select2 ko uske exact input ke theek neeche pin rakhne ke liye (v4.1 safe)
            window.pinSelect2BelowInput = function($select) {
                let inst = $select.data('select2');
                if (!inst || !inst.$container) return;

                let $box = inst.$container;
                let $ddCont = (inst.dropdown && inst.dropdown.$dropdownContainer)
                    ? inst.dropdown.$dropdownContainer
                    : $select.parent().children('.select2-container--open').not($box).first();
                let $dd = (inst.dropdown && inst.dropdown.$dropdown)
                    ? inst.dropdown.$dropdown
                    : $ddCont.find('.select2-dropdown').first();

                if (!$ddCont.length || !$dd.length) return;

                let pos = $box.position();
                let boxW = Math.round($box.outerWidth());
                let boxH = Math.round($box.outerHeight());

                $ddCont.css({
                    position: 'absolute',
                    top: Math.round(pos.top + boxH) + 'px',
                    left: Math.round(pos.left) + 'px',
                    width: boxW + 'px',
                    zIndex: 1095
                });

                $dd.removeClass('select2-dropdown--above')
                    .addClass('select2-dropdown--below')
                    .css({
                        width: boxW + 'px',
                        minWidth: boxW + 'px'
                    });
            };

            $(document).on('select2:open', 'select', function() {
                let $sel = $(this);
                let inst = $sel.data('select2');
                $sel.parent().css('z-index', 1090);

                // Select2 jab bhi scroll/resize/AJAX par reposition kare, neeche hi pin rahe
                if (inst && inst.dropdown && typeof inst.dropdown._positionDropdown === 'function' && !inst._dvPinPatched) {
                    inst._dvPinPatched = true;
                    let origPos = inst.dropdown._positionDropdown.bind(inst.dropdown);
                    inst.dropdown._positionDropdown = function() {
                        origPos();
                        window.pinSelect2BelowInput($sel);
                    };
                }

                window.pinSelect2BelowInput($sel);
                setTimeout(() => window.pinSelect2BelowInput($sel), 0);
            }).on('select2:close', 'select', function() {
                $(this).parent().css('z-index', '');
            });

            // Select2 Init (Anchored to its own immediate parent so scroll never breaks position)
            $('.select2-company').each(function() {
                let $p = $(this).parent().css('position', 'relative');
                $(this).select2({
                    dropdownParent: $p,
                    placeholder: "Select Company...",
                    allowClear: true,
                    width: '100%'
                });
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
                if (desc) {
                    $el.attr('data-desc', desc);
                }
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

                if (left + tipW > winW - 10) {
                    left = Math.max(10, e.clientX - tipW - pad);
                }
                if (top + tipH > winH - 10) {
                    top = Math.max(10, e.clientY - tipH - pad);
                }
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

            $(document).on('select2:close select2:select', '#m_head_of_account, #m_tbl_ledger_id', function() {
                $('#dvLedgerHoverTooltip').hide();
            });

           $('.select2-child-ledger').each(function() {
                let $p = $(this).parent().css('position', 'relative');
                $(this).select2({
                    dropdownParent: $p,
                    placeholder: "Select Ledger...",
                    allowClear: true,
                    width: '100%',
                    templateResult: formatLedgerOptionWithDesc
                });
            });

            $('.select2-head-account').select2({
                dropdownParent: $('.select2-head-account').parent().css('position', 'relative'),
                placeholder: "Select Head of Account...",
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

            $.get('/api/v1/get-active-companies', function(res) {
                let opts = '<option value="">Select Company...</option>';
                if (res.data) {
                    res.data.forEach(c => {
                        opts += `<option value="${c.id}">${c.company_name}</option>`;
                    });
                }
                $('#m_company_id').html(opts);
            });

            // Fetch User Info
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

            // Quick '+' Buttons & Top Filter Bar Permissions
            $.ajax({
                url: '/api/v1/context',
                type: 'GET',
                headers: token ? {
                    'Authorization': 'Bearer ' + token
                } : {},
                success: function(ctx) {
                                      let roleLvl = (ctx.role_level || '').toLowerCase();
                    let canUseQuickAdd = Boolean(
                        ctx.is_god ||
                        ctx.is_director ||
                        ctx.is_privileged || ['admin', 'ceo', 'director', 'developer', 'delegated_admin',
                            'scoped_admin'
                        ].includes(roleLvl)
                    );

                    if (canUseQuickAdd) {
                        $('#btnQuickAddLedger, #btnQuickRegisterPaidTo').show();
                    } else {
                        $('#btnQuickAddLedger, #btnQuickRegisterPaidTo').hide();
                    }

                                       window.dvIsExecutive = Boolean(
                        ctx.is_god ||
                        ctx.is_director ||
                        ctx.is_privileged || ['admin', 'ceo', 'director', 'developer', 'delegated_admin',
                            'scoped_admin'
                        ].includes(roleLvl)
                    );

                    window.dvIsDirectorOrCeo = Boolean(ctx.is_director || roleLvl === 'ceo');
                    window.dvCanViewHistory = Boolean(window.dvIsExecutive || window.dvIsDirectorOrCeo);
                    window.dvCanSoftDelete = window.dvIsExecutive || (Array.isArray(ctx.permissions) &&
                        (
                            ctx.permissions.includes('dv_delete') || ctx.permissions.includes(
                                'dv_dir_delete')
                        ));

                    if (window.dvIsExecutive || window.dvIsDirectorOrCeo) {
                        $('#dvTopFilterBar').show();
                        initDvCompanyBranchFilter(ctx);
                    }
                    if (window.dvCanViewHistory && window.voucherTable) {
                        window.voucherTable.rows().invalidate('data').draw(false);
                    }
                }
            });

            // Dynamic Signatory Fetcher Function (Auto-Select & Hide if Single Option)
                             window.fetchSignatories = function(compId, branchId, selectedAppr = '', selectedAuth = '') {
                let token = localStorage.getItem('token') || sessionStorage.getItem('token') || localStorage.getItem('admin_token');
                let isExec = Boolean(u_is_executive || window.dvIsExecutive);
                let url =
                    `/api/v1/signatory-master/hierarchies?module=debit_voucher&company_id=${compId}&branch_id=${branchId || 'HO'}`;

                if (!isExec) {
                    url += `&base_person_id=${u_member_id}`;
                }

                const finalizeAuthDropdown = function($auth, $authWrap, addedAuth) {
                    if (selectedAuth) {
                        if ($auth.find(`option[value='${selectedAuth}']`).length === 0) {
                            $auth.append(`<option value="${selectedAuth}">${selectedAuth}</option>`);
                            addedAuth.add(selectedAuth);
                        }
                        $auth.val(selectedAuth);
                    }

                    if (addedAuth.size === 1) {
                        $auth.val(Array.from(addedAuth)[0]).prop('required', false);
                        $authWrap.addClass('d-none');
                    } else if (addedAuth.size > 1) {
                        $authWrap.removeClass('d-none');
                        $auth.prop('required', $authWrap.css('display') !== 'none');
                    } else {
                        $authWrap.removeClass('d-none');
                        $auth.prop('required', $authWrap.css('display') !== 'none');
                    }
                };

                $.ajax({
                    url: url,
                    type: 'GET',
                    headers: token ? { 'Authorization': 'Bearer ' + token } : {},
                    success: function(hierarchyRes) {
                        let allRows = hierarchyRes.data || [];
                        // 1. Pehle logged-in user ke khud ke mapped rows check karo
                        let myRows = u_member_id
                            ? allRows.filter(m => String(m.base_person_id) === String(u_member_id))
                            : [];

                        // Agar khud ka mapping mila toh wahi use karo; warna Executive ke liye company+branch ke rows
                        let rowsToUse = myRows.length > 0 ? myRows : (isExec ? allRows : []);

                        let apprOptions = '<option value="">Select Approver...</option>';
                        let authOptions = '<option value="">Select Signatory...</option>';

                        let addedAppr = new Set();
                        let addedAuth = new Set();

                        rowsToUse.forEach(m => {
                            let role = String(m.target_role || '').toLowerCase().trim();
                            if (role === 'approved_by' && !addedAppr.has(m.target_person_id)) {
                                apprOptions += `<option value="${m.target_person_id}">${m.target_person_name} (${m.target_person_id})</option>`;
                                addedAppr.add(m.target_person_id);
                            } else if ((role === 'authorized_signatory' || role === 'authorized signatory') && !addedAuth.has(m.target_person_id)) {
                                authOptions += `<option value="${m.target_person_id}">${m.target_person_name} (${m.target_person_id})</option>`;
                                addedAuth.add(m.target_person_id);
                            }
                        });

                        let $appr = $('#m_approved_by');
                        let $auth = $('#m_authorized_signatory');
                        let $apprWrap = $appr.closest('.secured-item');
                        let $authWrap = $auth.closest('.secured-item');

                        $appr.html(apprOptions);
                        $auth.html(authOptions);

                        if (selectedAppr) {
                            if ($appr.find(`option[value='${selectedAppr}']`).length === 0) {
                                $appr.append(`<option value="${selectedAppr}">${selectedAppr}</option>`);
                                addedAppr.add(selectedAppr);
                            }
                            $appr.val(selectedAppr);
                        }

                        // Approved By:
                        // - 1 mapped -> auto-select & hide
                        // - 0 mapped & Executive (Admin/CEO/Director/Privileged) -> bypass & hide (backend khud self set karega)
                        // - >1 mapped -> show dropdown
                        if (addedAppr.size === 1) {
                            $appr.val(Array.from(addedAppr)[0]).prop('required', false);
                            $apprWrap.addClass('d-none');
                        } else if (addedAppr.size === 0 && isExec) {
                            $appr.val('').prop('required', false);
                            $apprWrap.addClass('d-none');
                        } else {
                            $apprWrap.removeClass('d-none');
                            $appr.prop('required', $apprWrap.css('display') !== 'none');
                        }

                        // Authorized Signatory:
                        // Agar Executive ke liye 0 mapped aaye, toh fallback authorized-signatories API se load karo
                        if (addedAuth.size === 0 && isExec) {
                            $.ajax({
                                url: '/api/v1/debit_vouchers/authorized-signatories',
                                type: 'GET',
                                headers: token ? { 'Authorization': 'Bearer ' + token } : {},
                                success: function(res) {
                                    (res.data || []).forEach(s => {
                                        if (!addedAuth.has(s.id)) {
                                            $auth.append(`<option value="${s.id}">${s.name}</option>`);
                                            addedAuth.add(s.id);
                                        }
                                    });
                                    finalizeAuthDropdown($auth, $authWrap, addedAuth);
                                },
                                error: function() {
                                    finalizeAuthDropdown($auth, $authWrap, addedAuth);
                                }
                            });
                        } else {
                            finalizeAuthDropdown($auth, $authWrap, addedAuth);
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
                        d.company_id = $('#filter_company_id').val() || '';
                        d.branch_id = $('#filter_branch_id').val() || '';
                    }
                },
                columns: [{
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: function(id) {
                            return `<input type="checkbox" class="form-check-input dv-row-checkbox" value="${id}">`;
                        }
                    },
                    {
                        data: 'dv_no',
                        className: 'ps-3 fw-bold text-primary text-nowrap'
                    },
                    {
                        data: 'voucher_date',
                        className: 'text-nowrap'
                    },
                    {
                        data: 'head_of_account',
                        render: function(d) {
                            let safeHoa = $('<div>').text(d || '').html();
                            if (!safeHoa) return '<span class="text-muted small">-</span>';
                            if (window.dvCanViewHistory) {
                                return `<a href="javascript:void(0)" class="text-decoration-none fw-semibold text-primary hoa-open-link" data-hoa="${safeHoa.replace(/"/g, '&quot;')}" title="Click to view Head of Account history">${safeHoa}</a>`;
                            }
                            return `<span class="fw-semibold text-dark">${safeHoa}</span>`;
                        }
                    },
                    {
                        data: 'child_ledger_name',
                        orderable: false,
                        render: function(d, type, row) {
                            if (!d && !row.child_ledger_code)
                                return '<span class="text-muted small">-</span>';
                            let safeName = $('<div>').text(d || '').html();
                            let safeCode = $('<div>').text(row.child_ledger_code || '').html();
                            if (window.dvCanViewHistory) {
                                return `<a href="javascript:void(0)" class="text-decoration-none lh-open-link" data-ledger-id="${row.tbl_ledger_id || ''}" data-ledger-name="${safeName.replace(/"/g, '&quot;')}" title="Click to view ledger history">
                                            <div class="fw-semibold text-primary">${safeName}</div>
                                            ${safeCode ? `<small class="text-muted">${safeCode}</small>` : ''}
                                        </a>`;
                            }
                            return `<div class="fw-semibold text-dark">${safeName}</div>${safeCode ? `<small class="text-muted">${safeCode}</small>` : ''}`;
                        }
                    },
                    {
                        data: 'paid_to',
                        render: function(d, type, row) {
                            let clickable = Boolean(window.dvCanViewHistory && d && d !== 'N/A');
                            return formatPaidToStackedHtml(row.paid_to_display || d, d, clickable);
                        }
                    },
                    {
                        data: 'amount',
                        className: 'fw-bold text-dark text-nowrap',
                        render: $.fn.dataTable.render.number(',', '.', 2, '₹')
                    },
                    {
                        data: 'payment_mode',
                        render: d =>
                            `<span class="badge bg-light text-secondary border">${$('<div>').text(d || '').html()}</span>`
                    },
                    {
                        data: 'status',
                        render: function(d) {
                            if (!d) return '';
                            let statusStr = d.toLowerCase();
                            if (statusStr === 'approved')
                                return `<span class="badge bg-success-subtle text-success border border-success"><i class="fas fa-check-circle me-1"></i>Approved</span>`;
                            if (statusStr === 'rejected')
                                return `<span class="badge bg-danger-subtle text-danger border border-danger"><i class="fas fa-times-circle me-1"></i>Rejected</span>`;
                            if (statusStr === 'cancelled')
                                return `<span class="badge bg-secondary-subtle text-secondary border border-secondary"><i class="fas fa-ban me-1"></i>Cancelled</span>`;
                            return `<span class="badge bg-warning-subtle text-warning border border-warning"><i class="fas fa-clock me-1"></i>Pending</span>`;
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
    if (settings.json && typeof settings.json.can_view_summary === 'boolean') {
        window.setDvSummaryVisibility(settings.json.can_view_summary);
    }
    renderMobileCards(settings.json ? settings.json.data : []);
                    $('#dvSelectAllCheckbox').prop('checked', false);
                    if (typeof updateDvFloatingBar === 'function') updateDvFloatingBar();
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();
                }
            });

            window.voucherTable = table;

            // Mobile Search Wire-up
            $('#customSearch').on('keyup', debounce(function() {
                if (window.voucherTable) {
                    window.voucherTable.search($(this).val()).draw();
                }
            }, 350));

            // Company Select2 Change Event
            $('#m_company_id').on('change', function() {
    if (!$('#v_id').val() && typeof window.clearTdsMemberRows === 'function') {
        window.clearTdsMemberRows();
    }
    let val = $(this).val();
                let compName = $(this).find("option:selected").text();

                if (val) {
                    $('#hidden_company_id').val(val);

                    $.get(`/api/v1/debit_vouchers/search-branches?q=&company_id=${val}`, function(res) {
                        let options =
                            `<option value="HO" data-id="HO">Head Office (${compName})</option>`;
                        if (res.data) {
                            res.data.forEach(b => {
                                options +=
                                    `<option value="${b.id}" data-id="${b.id}">${b.branch_name}</option>`;
                            });
                        }
                        $('#m_branch_id').html(options).prop('disabled', false);
                        $('#m_branch_id').trigger('change');
                    });
                } else {
                    $('#hidden_company_id').val('');
                    $('#m_branch_id').html('<option value="">Select Branch...</option>').prop('disabled',
                        true);
                    $('#m_dv_no, #m_voucher_date, #m_head_of_account, #m_paid_to, #btnQuickAddLedger, #btnQuickRegisterPaidTo')
                        .prop('disabled', false);
                }
            });

            // Branch Select Change Event
            $('#m_branch_id').on('change', function() {
                let val = $(this).val();
                if (val) {
                    let actualId = (val === 'HO') ? 'HO' : val;
                    $('#hidden_branch_id').val(actualId);

                    $('#m_dv_no, #m_voucher_date, #m_head_of_account, #m_paid_to, #btnQuickAddLedger, #btnQuickRegisterPaidTo')
                        .prop('disabled', false);
                    fetchNextDvNo();

                   let compId = $('#hidden_company_id').val();
                    fetchSignatories(compId, actualId);
                    if (!$('#v_id').val()) {
                        $('#bt_sender_bank').val('');
                    }
                    $('#senderBankList').html('');
                    if ($('#m_payment_mode').val() === 'Bank Transfer') {
                        fetchSenderBank();
                    }
                }
            });

            window.restoreVoucher = function(id) {
                Swal.fire({
                    title: 'Restore Voucher?',
                    text: 'Ye voucher wapas active list mein aa jayega.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#198754',
                    confirmButtonText: 'Yes, Restore'
                }).then((res) => {
                    if (!res.isConfirmed) return;
                    let token = localStorage.getItem('admin_token') || localStorage.getItem(
                        'emp_token') || '';
                    $.ajax({
                        url: `/api/v1/debit_vouchers/${id}/restore`,
                        type: 'POST',
                        headers: token ? {
                            'Authorization': 'Bearer ' + token
                        } : {},
                        success: function(r) {
                            Swal.fire('Restored!', r.message, 'success');
                            if (window.voucherTable) window.voucherTable.ajax.reload(null,
                                false);
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message ||
                                'Restore failed', 'error');
                        }
                    });
                });
            };

            // Sender Bank Search (Company + Branch scoped)
            $('#bt_sender_bank').on('keyup', debounce(function() {
                fetchSenderBank($(this).val());
            }, 300));

            $('#m_narration').on('input', function() {
                $('#char_count').text($(this).val().length);
            });

            // Load Active Incentive Types once for Employee Incentive Mode
            $.get('/api/v1/incentive-types/active', function(res) {
                if (res && res.status === 'success' && Array.isArray(res.data) && res.data.length > 0) {
                    let opts = '';
                    res.data.forEach(t => {
                        opts += `<option value="${t.id}">${t.name}</option>`;
                    });
                    $('#m_emp_incentive_type_id').html(opts);
                }
            });

            // 1. FETCH EMPLOYEE LOAN + INCENTIVE STATS (As-Of Voucher Date)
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

            // 2. LIVE MATH HELPER (Employee Loan + Salary Cut + Incentive)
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

                // A. Loan Live Math
                if (mode === 'advance') {
                    $('.disp_total_loan').text('₹' + (baseLoanTotal + amount).toFixed(2)).addClass('text-danger')
                        .removeClass('text-dark');
                    $('.disp_paid_loan').text('₹' + baseLoanPaid.toFixed(2));
                    $('.disp_left_loan').text('₹' + (baseLoanLeft + amount).toFixed(2));
                } else if (mode === 'salary' && $('#toggle_old_salary').is(':checked')) {
                    let cut = parseFloat($('#m_salary_cut_amount').val()) || 0;
                    $('.disp_total_loan').text('₹' + baseLoanTotal.toFixed(2)).removeClass('text-danger').addClass(
                        'text-dark');
                    $('.disp_paid_loan').text('₹' + (baseLoanPaid + cut).toFixed(2));
                    $('.disp_left_loan').text('₹' + Math.max(0, baseLoanLeft - cut).toFixed(2));
                } else {
                    $('.disp_total_loan').text('₹' + baseLoanTotal.toFixed(2)).removeClass('text-danger').addClass(
                        'text-dark');
                    $('.disp_paid_loan').text('₹' + baseLoanPaid.toFixed(2));
                    $('.disp_left_loan').text('₹' + baseLoanLeft.toFixed(2));
                }

                // B. Incentive Live Math
                if (mode === 'incentive') {
                    let newInc = parseFloat($('#m_emp_new_incentive').val()) || 0;
                    $('#disp_emp_inc_total').text('₹' + (baseIncTotal + newInc).toFixed(2));
                    $('#disp_emp_inc_paid').text('₹' + (baseIncPaid + amount).toFixed(2));
                    $('#disp_emp_inc_rem').text('₹' + Math.max(0, (baseIncRem + newInc) - amount).toFixed(2));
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
                $('#empIncentiveSummaryBox').toggle(mode === 'incentive' || (mode === 'salary' && isOldSal));

                if (mode !== 'incentive') $('#m_emp_new_incentive').val('');
                if (mode !== 'salary') {
                    $('#toggle_old_salary').prop('checked', false);
                    $('#oldSalaryFields').hide();
                    $('#defaultSalaryFields').show();
                    $('#m_payable_salary, #m_salary_cut_amount, #m_emp_salary_incentive, #m_salary_month, #def_salary_month')
                        .val('');
                }
                updateLiveLoanMath();
            }

            $(document).on('change', '.emp-mode-radio', function() {
                applyEmployeeModeUI($(this).val());
            });

            $(document).on('input', '#m_emp_new_incentive, #m_emp_salary_incentive', function() {
                updateLiveLoanMath();
            });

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
                $('#disp_vendor_remaining').text('₹' + Math.max(0, (baseRem + newBill) - amount).toFixed(2));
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

                    // Edit mode me double-counting rokein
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

                let newCommPaid = baseCommPaid;
                let newCommRem = baseCommRem;
                let newAdvTotal = baseAdvTotal;
                let newAdvPaid = baseAdvPaid;
                let newAdvRem = baseAdvRem;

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

                let gross = (tdsPct > 0 && tdsPct < 100 && amount > 0) ?
                    (amount * 100) / (100 - tdsPct) :
                    amount;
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
                if ($('#memberPaymentSection').is(':visible')) {
                    $('#memberPaymentSection').data('last-member', '');
                }
                if ($('#employeePaymentSection').is(':visible')) {
                    $('#employeePaymentSection').data('last-emp-key', '');
                }
                if (typeof window.checkSalaryAndKhesra === 'function') {
                    window.checkSalaryAndKhesra();
                }
            });
            $(document).on('change', '#m_voucher_date', function() {
                if ($('#memberPaymentSection').is(':visible')) {
                    $('#memberPaymentSection').data('last-member', '');
                }
                if ($('#employeePaymentSection').is(':visible')) {
                    $('#employeePaymentSection').data('last-emp-key', '');
                }
                if (typeof window.checkSalaryAndKhesra === 'function') {
                    window.checkSalaryAndKhesra();
                }
            });

            $(document).on('input', '#m_member_advance_cut', function() {
                window.updateLiveMemberMath();
            });

            $(document).on('change', '.member-mode-radio', function() {
                let mode = $(this).val();
                $('#m_member_payment_mode').val(mode);
                $('#memberCommissionInputs').toggle(mode === 'commission');
                $('#memberAdvanceTdsPreview').toggle(mode === 'advance');
                $('#memberSiteVisitBox').toggle(mode === 'site_visit');
                if (mode !== 'commission') $('#m_member_advance_cut').val('');
                window.updateLiveMemberMath();
            });

            $(document).on('input', '#m_vendor_new_bill', function() {
                window.updateLiveVendorMath();
            });

            $(document).on('change', '.treated-as-radio', function() {
                checkSalaryAndKhesra();
            });

            $(document).on('change', '#m_agent_landowner', function() {
                let loIdx = $(this).val();
                resetLandSummary();
                if (loIdx !== '' && window.agentLandownersList[loIdx]) {
                    window.currentKhesraList = window.agentLandownersList[loIdx].khesras || [];
                    let kOpts = '<option value="">Select Khesra...</option>';
                    window.currentKhesraList.forEach((item, idx) => {
                        kOpts +=
                            `<option value="${item.khesra_label}" data-idx="${idx}">${item.khesra_label} (${item.land_id || ''})</option>`;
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

            // 3. MAIN UI TRIGGER FUNCTION
            window.checkSalaryAndKhesra = function() {
                let parentLedger = $('#m_head_of_account').val() || '';
                let childLedger = $('#m_tbl_ledger_id option:selected').text() || '';
                if (childLedger === 'Select Ledger...') childLedger = '';
                let paidTo = $('#m_paid_to').val() || '';

                let combinedLedger = (parentLedger + ' ' + childLedger).toLowerCase();
                let isEmployee = paidTo.toLowerCase().includes('[employee]');



                // 3. AUTO-SELECT 'TREATED AS' RADIO ON NEW PAID TO
                let paidToTagMatch = paidTo.match(/\[(.*?)\]/);
                let defaultTag = paidToTagMatch ? paidToTagMatch[1].toLowerCase().trim() : '';

                if (paidTo) {
                    $('#treatedAsSection').slideDown(150);
                    if ($('#treatedAsSection').data('last-paid-to') !== paidTo) {
                        $('#treatedAsSection').data('last-paid-to', paidTo);
                        let targetTag = defaultTag || $('input[name="treated_as"]:checked').val() || 'employee';
                        $(`input[name="treated_as"][value="${targetTag}"]`).prop('checked', true);
                    }
                } else {
                    $('#treatedAsSection').hide().data('last-paid-to', '');
                    $('input[name="treated_as"]').prop('checked', false);
                }

                let treatedAs = $('input[name="treated_as"]:checked').val() || defaultTag;
                let cacheKey = treatedAs + '|' + paidTo;

                // 1 & 2. UNIFIED EMPLOYEE LOGIC (Selection-Based: Salary | Advance | Incentive)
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
                    $('#employeePaymentSection').hide().data('last-paid-to', '').data('last-emp-key', '').data(
                        'stats', {});
                    $('#m_employee_payment_mode').val('');
                    $('input[name="employee_payment_mode_ui"]').prop('checked', false);
                    $('#toggle_old_salary').prop('checked', false);
                    $('#oldSalaryFields').hide();
                    $('#defaultSalaryFields').show();
                    $('#m_payable_salary, #m_salary_cut_amount, #m_emp_salary_incentive, #m_emp_new_incentive, #m_salary_month, #def_salary_month')
                        .val('');
                }

                // 4. LANDOWNER & AGENT KHESRA LOGIC
                if (paidTo && treatedAs === 'landowner') {
                    $('#khesraSection').fadeIn();
                    $('#khesraSectionTitle').html('<i class="fas fa-map me-1"></i> Landowner Khesra Payment');
                    $('#landTotalLabel').text('Total Land Value');
                    $('#agentLandownerWrap').hide();

                    if ($('#khesraSection').data('last-paid-to') !== cacheKey) {
                        $('#khesraSection').data('last-paid-to', cacheKey);
                        resetLandSummary();

                        $.get('/api/v1/debit_vouchers/get-khesra?paid_to=' + encodeURIComponent(paidTo),
                            function(res) {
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

                                // Edit Mode Auto-Select Khesra
                                let pre = window.dvEditPreselect;
                                if (pre && (pre.land_record_id || pre.khesra_no)) {
                                    let $opt = pre.land_record_id ? $(
                                            `#m_khesra_no option[data-rec-id="${pre.land_record_id}"]`) :
                                        $();
                                    if ($opt.length) {
                                        $('#m_khesra_no').val($opt.val()).trigger('change');
                                    } else if (pre.khesra_no) {
                                        if ($(`#m_khesra_no option[value="${pre.khesra_no}"]`).length ===
                                            0) {
                                            $('#m_khesra_no').append(
                                                `<option value="${pre.khesra_no}">${pre.khesra_no}</option>`
                                            );
                                        }
                                        $('#m_khesra_no').val(pre.khesra_no);
                                        $('#hidden_land_record_id').val(pre.land_record_id || '');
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

                        $.get('/api/v1/debit_vouchers/get-agent-landowners?paid_to=' + encodeURIComponent(
                                paidTo),
                            function(res) {
                                window.agentLandownersList = (res.status === 'success' && Array.isArray(res
                                    .data)) ? res.data : [];
                                let loOpts = window.agentLandownersList.length ?
                                    '<option value="">Select Landowner...</option>' :
                                    '<option value="">No unpaid landowner found for this agent</option>';
                                window.agentLandownersList.forEach((lo, idx) => {
                                    loOpts +=
                                        `<option value="${idx}" data-lo-id="${lo.land_owner_id}">${lo.land_owner_name} (${lo.land_owner_id})</option>`;
                                });
                                $('#m_agent_landowner').html(loOpts);

                                // Edit Mode Auto-Select Landowner + Khesra
                                let pre = window.dvEditPreselect;
                                if (pre && (pre.land_owner_id || pre.khesra_no)) {
                                    let $loOpt = pre.land_owner_id ? $(
                                        `#m_agent_landowner option[data-lo-id="${pre.land_owner_id}"]`
                                    ) : $();
                                    if ($loOpt.length) {
                                        $('#m_agent_landowner').val($loOpt.val()).trigger('change');
                                        setTimeout(() => {
                                            let $kOpt = pre.land_record_id ? $(
                                                `#m_khesra_no option[data-rec-id="${pre.land_record_id}"]`
                                            ) : $();
                                            if ($kOpt.length) {
                                                $('#m_khesra_no').val($kOpt.val()).trigger(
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
                                                $('#m_khesra_no').val(pre.khesra_no);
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
                                        $('#hidden_land_record_id').val(pre.land_record_id || '');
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

                // 5. VENDOR RUNNING BILL & PARTIAL PAYMENT LOGIC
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

                        $.get('/api/v1/debit_vouchers/get-vendor-stats?q=' + encodeURIComponent(paidTo),
                            function(res) {
                                let baseBill = (res.status === 'success' && res.data) ? (parseFloat(res.data
                                    .total_bill) || 0) : 0;
                                let basePaid = (res.status === 'success' && res.data) ? (parseFloat(res.data
                                    .total_paid) || 0) : 0;
                                let baseRem = (res.status === 'success' && res.data) ? (parseFloat(res.data
                                    .remaining) || 0) : 0;

                                let pre = window.dvEditPreselect;
                                if (pre && pre.is_edit) {
                                    // Edit mode me double-counting rokein aur saved New Bill autofill karein
                                    baseBill = Math.max(0, baseBill - (pre.vendor_new_bill || 0));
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

                // 6. MEMBER COMMISSION / ADVANCE / SITE VISIT / TDS LOGIC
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
                            $('#memberSvBadge, #memberSiteVisitBox, #memberTdsBadge, #memberTdsBox').hide();
                            $('#memberCommAdvToggle, #memberCommSummaryBox, #memberAdvSummaryBox').show();

                            let curMode = $('#m_member_payment_mode').val();
                            if (!curMode || curMode === 'site_visit' || curMode === 'tds') {
                                $('#m_member_payment_mode').val(memMode);
                                $(`input[name="member_payment_mode_ui"][value="${memMode}"]`).prop('checked',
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

                            $.get('/api/v1/debit_vouchers/get-member-stats', {
                                q: paidTo,
                                voucher_date: $('#m_voucher_date').val() || ''
                            }, function(res) {
                                if (res.status === 'success' && res.data) {
                                    $('#memberPaymentSection').data('stats', res.data);
                                    window.updateLiveMemberMath();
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

           // 7. VENDOR / NON-MEMBER TDS MULTI-MEMBER SPLIT SECTION
           let isTdsLedgerSelected = combinedLedger.includes('tds') || combinedLedger.includes('t.d.s');
           let hadSavedTdsRows = Boolean(
               window.dvEditPreselect &&
               Array.isArray(window.dvEditPreselect.paid_tds_member_rows) &&
               window.dvEditPreselect.paid_tds_member_rows.length > 0
           );
           let showTdsMemberSplit = Boolean(paidTo && isTdsLedgerSelected && treatedAs !== 'member');

           if (showTdsMemberSplit) {
               $('#paid_tds_member_submitted').val('1').prop('disabled', false);
               if (!$('#tdsMemberSplitSection').is(':visible')) {
                   $('#tdsMemberSplitSection').fadeIn(150);
               }
               if ($('#tdsMemberRowsContainer .tds-member-row').length === 0) {
                   let preRows = hadSavedTdsRows ? window.dvEditPreselect.paid_tds_member_rows : [];
                   if (preRows.length > 0) {
                       preRows.forEach(r => window.addTdsMemberRow(r.member_id, r.member_text, r.tds_amount));
                   } else {
                       window.addTdsMemberRow();
                   }
               }
               window.updateTdsMemberSplitTotal();
           } else {
               $('#tdsMemberSplitSection').hide();
               if ((treatedAs === 'member' && isTdsLedgerSelected) || hadSavedTdsRows) {
                   $('#paid_tds_member_submitted').val('1').prop('disabled', false);
               } else {
                   $('#paid_tds_member_submitted').val('0').prop('disabled', true);
               }
              if (typeof window.clearTdsMemberRows === 'function') {
                   window.clearTdsMemberRows();
               }
           }

           // 8. CUSTOMER PAYMENT REFUND PENALTY / FINE SECTION
           let isRefundLedger = combinedLedger.includes('refund');
           let hasSavedPenalty = Boolean(
               window.dvEditPreselect &&
               window.dvEditPreselect.is_edit &&
               ((window.dvEditPreselect.penalty_percent !== null && window.dvEditPreselect.penalty_percent !== '') ||
                   (window.dvEditPreselect.penalty_amount !== null && window.dvEditPreselect.penalty_amount !== ''))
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

            // 4. SEPARATED EVENT LISTENERS
          $('#m_head_of_account').on('input change select2:select', function(e) {
                let ledger = $(this).val() || '';
                let hoaDesc = (e.params && e.params.data && e.params.data.description !== undefined)
                    ? e.params.data.description
                    : (window.dvHoaDescMap[ledger] || $(this).find('option:selected').attr('data-desc') || '');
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
                                            let cDesc = (c.description || '').trim();
                                            window.dvChildDescMap[String(c.id)] = cDesc;
                                            let safeDesc = $('<div>').text(cDesc).html().replace(/"/g, '&quot;');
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
                        .trigger('change.select2').prop('required', false);
                    window.checkSalaryAndKhesra();
                }
            });

            $('#m_tbl_ledger_id').on('change select2:select', function() {
                let childId = String($(this).val() || '');
                let childDesc = childId
                    ? (window.dvChildDescMap[childId] || $(this).find('option:selected').attr('data-desc') || '')
                    : '';
                window.renderLedgerDescBox('#childLedgerDescriptionBox', childDesc);

                $('#m_paid_to').val('');
                $('#paidToList').html('');
                clearBankDetails();
                window.checkSalaryAndKhesra();
            });


            $('#m_paid_to').on('keyup', debounce(function() {
                let q = $(this).val();
                let tblLedgerId = $('#m_tbl_ledger_id').val() || '';
                if (q.length >= 3) {
                    $.get(`/api/v1/debit_vouchers/search-paid-to`, {
                        q: q,
                        tbl_ledger_id: tblLedgerId
                    }, function(res) {
                        let options = '';
                        if (res.data) {
                            res.data.forEach(p => {
                                options +=
                                    `<option value="${p.name} - ${p.id} [${p.type}]">`;
                            });
                        }
                        $('#paidToList').html(options);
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

            $('#toggle_employee_loan').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#employeeLoanSection .loanStatsBox').slideDown();
                    window.fetchLoanStatsForUI(true);
                } else {
                    $('#employeeLoanSection .loanStatsBox').slideUp();
                }
            });

            $('#toggle_refund_penalty').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#refundPenaltyFields').slideDown(150);
                } else {
                    $('#refundPenaltyFields').slideUp(150);
                    $('#m_penalty_percent, #m_penalty_amount').val('');
                }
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
                let token = localStorage.getItem('token') || sessionStorage.getItem('token');

                if (month && paidTo.includes('[employee]')) {
                    $('#def_salary_left_amount').val('Loading...');
                    $.ajax({
                        url: '/api/v1/debit_vouchers/get-salary-details',
                        type: 'GET',
                        data: {
                            month: month,
                            employee: paidTo
                        },
                        headers: token ? {
                            'Authorization': 'Bearer ' + token
                        } : {},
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
                if (typeof window.updateLiveVendorMath === 'function') window.updateLiveVendorMath();
                if (typeof window.updateLiveLandMath === 'function') window.updateLiveLandMath();
                if (typeof window.updateLiveMemberMath === 'function') window.updateLiveMemberMath();
                if (typeof window.updateTdsMemberSplitTotal === 'function') window.updateTdsMemberSplitTotal();
            });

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
                if (id) {
                    formData.append('_method', 'PUT');
                }

                let btn = $('#saveBtn');
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm"></span> Saving...');

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        $('#voucherModal').modal('hide');
                        Swal.fire('Success', res.message, 'success');
                        table.ajax.reload(null, false);
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON?.message ||
                            'Something went wrong',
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

        let childLedgerCounter = 1;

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

                $.get('/api/v1/debit_vouchers/ledger-details', {
                    ledger_code: parentCode
                }, function(res) {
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

                    $.get('/api/v1/ledgers/copy-companies', function(compRes) {
                        let opts = '<option value="">-- Select Company --</option>';
                        (compRes.data || []).forEach(c => {
                            let sel = String(c.id) === String(d.company_id || preselectedComp) ?
                                'selected' : '';
                            opts +=
                                `<option value="${c.id}" ${sel}>${c.company_name} (${c.company_code})</option>`;
                        });
                        $('#ql_company_id').html(opts);

                        let targetComp = d.company_id || preselectedComp;
                        if (targetComp) {
                            $.get('/api/v1/ledgers/copy-branches', {
                                company_id: targetComp
                            }, function(bRes) {
                                let bOpts =
                                    '<option value="">Head Office (Whole Company)</option>';
                                (bRes.data || []).forEach(b => {
                                    let bSel = String(b.id) === String(d.branch_id ||
                                        '') ? 'selected' : '';
                                    bOpts +=
                                        `<option value="${b.id}" ${bSel}>${b.branch_name}</option>`;
                                });
                                $('#ql_branch_id').html(bOpts);
                            });
                        }
                    });

                    let maxSeq = 0;
                    let children = Array.isArray(d.children) ? d.children : [];
                    if (children.length > 0) {
                        children.forEach(c => {
                            let seqMatch = (c.ledger_code || '').match(/-(\d+)$/);
                            if (seqMatch) maxSeq = Math.max(maxSeq, parseInt(seqMatch[1], 10));
                            addChildLedgerRow(c.id, c.ledger_name, c.ledger_code, c.status || 'active',
                                c.applicable_for || [], c.description || '');
                        });
                        childLedgerCounter = maxSeq + 1;
                    } else {
                        childLedgerCounter = 1;
                        addChildLedgerRow();
                    }
                }).fail(function() {
                    Swal.fire('Error', 'Failed to load Head of Account details.', 'error');
                    $('#quickLedgerModal').modal('hide');
                });
                return;
            }

            $('#quickLedgerModal .modal-title').html(
                '<i class="fas fa-sitemap me-2"></i>Add Head of Account & Ledgers');
            $('#quickLedgerSaveBtn').text('Save Complete Ledger');

            $.get('/api/v1/ledgers/copy-companies', function(compRes) {
                let opts = '<option value="">-- Select Company --</option>';
                if (compRes.data && compRes.data.length > 0) {
                    compRes.data.forEach(c => {
                        let sel = String(c.id) === String(preselectedComp) ? 'selected' : '';
                        opts +=
                            `<option value="${c.id}" ${sel}>${c.company_name} (${c.company_code})</option>`;
                    });
                }
                $('#ql_company_id').html(opts);
                addChildLedgerRow();
                if (preselectedComp) {
                    $('#ql_company_id').trigger('change');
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

            $.get('/api/v1/ledgers/copy-branches', {
                company_id: companyId
            }, function(res) {
                let opts = '<option value="">Head Office (Whole Company)</option>';
                if (res.data && res.data.length > 0) {
                    res.data.forEach(b => {
                        opts += `<option value="${b.id}">${b.branch_name}</option>`;
                    });
                }
                $('#ql_branch_id').html(opts);
            });

            if (isEdit) return;

            $.get('/api/v1/ledgers/generate-code', {
                company_id: companyId
            }, function(res) {
                $('#f_code_input').val(res.code);
                let seq = 1;
                $('#childLedgerRowsContainer .child-ledger-row').each(function() {
                    $(this).find('.cl-code').val(`${res.code}-${seq}`);
                    seq++;
                });
                childLedgerCounter = seq;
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
                                <button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="$(this).closest('.child-ledger-row').remove()"><i class="fas fa-trash-alt"></i></button>
                            </div>
                            <div class="col-12 mt-1">
                                <input type="text" class="form-control form-control-sm cl-description" placeholder="Short description (optional) — e.g. Used for daily tea & snacks bills" value="${safeDesc}">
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
                dropdownParent: $select.parent().css('position', 'relative'),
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
            let allVals = $sel.find('option').map(function() {
                return $(this).val();
            }).get();
            $sel.val(allVals).trigger('change');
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
            let submitUrl = editId ? `/api/v1/debit_vouchers/ledger-quick-update/${editId}` : '/api/v1/ledgers';
            let token = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || localStorage
                .getItem('token') || sessionStorage.getItem('token');

            $.ajax({
                url: submitUrl,
                type: 'POST',
                data: formData,
                headers: token ? {
                    'Authorization': 'Bearer ' + token
                } : {},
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
                        const descVal = (description !== undefined ? description : $('#ql_description_input').val() || '').trim();
                        window.dvHoaDescMap[optVal] = descVal;

                        let $opt = new Option(optVal, optVal, true, true);
                        $($opt).attr('data-desc', descVal);
                        $('#childLedgerSection').data('fetched-code', '');
                        $('#m_head_of_account').empty()
                            .append($opt)
                            .trigger('change');
                        updateQuickLedgerBtnUI();
                    }
                },
                error: function(err) {
                    Swal.fire('Error', err.responseJSON?.message || 'Error saving ledger', 'error');
                },
                complete: function() {
                    btn.prop('disabled', false).text(originalText);
                }
            });
        });

        window.openAdvanceModal = function() {
    if (!window.dvCanViewSummary) return;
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

        window.openAddModal = function() {
            $('#voucherForm')[0].reset();
            $('#v_id').val('');
            window.dvEditPreselect = null;
            $('#hidden_company_id, #hidden_branch_id').val('');
            updateBankTrTypeLabels();

            $('#modalTitle').html('<i class="fas fa-plus-circle me-2"></i>Add Debit Voucher');
            $('#m_voucher_date').val(new Date().toISOString().split('T')[0]);
            $('#char_count').text('0').removeClass('text-success').addClass('text-danger');
            $('#bankTransferSection, #chequeSection, #upiSection, #khesraSection').hide();
            $('#dv_no_error, #dv_no_success').hide();
            $('#employeePaymentSection').hide().data('last-paid-to', '').data('last-emp-key', '').data('stats', {});
            $('#m_employee_payment_mode, #m_emp_new_incentive, #m_emp_salary_incentive').val('');
            $('input[name="employee_payment_mode_ui"]').prop('checked', false);
            $('#m_payable_salary, #m_salary_cut_amount, #m_salary_month, #def_salary_month').val('');
            $('#toggle_employee_loan, #toggle_old_salary').prop('checked', false);
            $('#voucherModal').data('last-loan-emp', '');
            $('#m_proofs').val('');
            window.selectedProofFiles = [];
            $('#proofPreviewContainer').empty();
            $('#khesraSection').hide().data('last-paid-to', '');
            $('#vendorBillSection').hide().data('last-vendor', '');
            $('#memberPaymentSection').hide().data('last-member', '').data('stats', {});
            $('#m_member_payment_mode, #m_member_advance_cut').val('');
            $('#tdsMemberSplitSection').hide();
            $('#paid_tds_member_submitted').val('0').prop('disabled', true);
            if (typeof window.clearTdsMemberRows === 'function') window.clearTdsMemberRows();
            $('#customerRefundPenaltySection, #refundPenaltyFields').hide();
            $('#toggle_refund_penalty').prop('checked', false);
            $('#m_penalty_percent, #m_penalty_amount').val('');
            $('#treatedAsSection').hide().data('last-paid-to', '');
            $('input[name="treated_as"]').prop('checked', false);
            $('#m_vendor_new_bill').val('');
            $('#agentLandownerWrap, #landPaymentSummaryBox').hide();
            $('#hidden_land_record_id').val('');
            clearBankDetails();

            $('#m_head_of_account').empty().append('<option value="">Select Head of Account...</option>').val(null)
                .trigger('change.select2');
            updateQuickLedgerBtnUI();
            window.dvChildDescMap = {};
            window.renderLedgerDescBox('#hoaDescriptionBox', '');
            window.renderLedgerDescBox('#childLedgerDescriptionBox', '');
            $('#dvLedgerHoverTooltip').hide();

            $('#childLedgerSection').hide().data('fetched-code', '');
            $('#m_tbl_ledger_id').html('<option value="">Select Ledger...</option>').val('').trigger(
                'change.select2').prop('required', false);

            $('#m_branch_id, #m_dv_no, #m_voucher_date, #m_head_of_account, #m_paid_to, #btnQuickAddLedger').prop(
                'disabled', true);

            let hasBranch = (u_branch_id !== '' && u_branch_id !== 'null' && u_branch_id !== null && u_branch_id !==
                '0');
            let isMasterCompany = (u_company_id === '1');

            if (hasBranch) {
                $('#m_company_id').val(u_company_id).trigger('change.select2').prop('disabled', true);
                $('#hidden_company_id').val(u_company_id);

                $('#m_branch_id').html(`<option value="${u_branch_id}">${u_branch_name}</option>`).val(u_branch_id)
                    .prop('disabled', true);
                $('#hidden_branch_id').val(u_branch_id);

                $('#m_dv_no, #m_voucher_date, #m_head_of_account, #m_paid_to, #btnQuickAddLedger, #btnQuickRegisterPaidTo')
                    .prop('disabled', false);
                fetchNextDvNo();
                fetchSignatories(u_company_id, u_branch_id);
            } else if (isMasterCompany || u_is_executive) {
                $('#m_company_id').val('').trigger('change.select2').prop('disabled', false);
                $('#m_branch_id').html('<option value="">Select Branch...</option>').prop('disabled', true);
            } else {
                $('#m_company_id').val(u_company_id).trigger('change.select2').prop('disabled', true);
                $('#hidden_company_id').val(u_company_id);

                $.get(`/api/v1/debit_vouchers/search-branches?q=&company_id=${u_company_id}`, function(res) {
                    let options =
                        `<option value="HO" data-id="HO">Head Office (${u_company_name})</option>`;
                    if (res.data) {
                        res.data.forEach(b => {
                            options +=
                                `<option value="${b.id}" data-id="${b.id}">${b.branch_name}</option>`;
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
            // 1. Clean Reset (Add Modal jaisa)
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
            $('#tdsMemberSplitSection').hide();
$('#paid_tds_member_submitted').val('0').prop('disabled', true);
if (typeof window.clearTdsMemberRows === 'function') window.clearTdsMemberRows();
$('#customerRefundPenaltySection, #refundPenaltyFields').hide();
            $('#toggle_refund_penalty').prop('checked', false);
            $('#m_penalty_percent, #m_penalty_amount').val('');
            window.selectedProofFiles = [];
            $('#proofPreviewContainer').empty();
            clearBankDetails();

            $.ajax({
                url: `/api/v1/debit_vouchers/${id}`,
                type: 'GET',
                success: function(res) {
                    let data = res.data;
                    $('#v_id').val(data.id);
                    $('#m_dv_no').val(data.dv_no);
                    $('#m_voucher_date').val(data.voucher_date);
                    $('#hidden_company_id').val(data.company_id);
                    $('#hidden_branch_id').val(data.branch_id || 'HO');

                    // 2. Company & Branch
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
                        });

                   // 3. Head of Account + Child Ledger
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
                            let safeDesc = $('<div>').text(cDesc).html().replace(/"/g, '&quot;');
                            opts += `<option value="${c.id}" data-desc="${safeDesc}">${c.ledger_name} (${c.ledger_code})</option>`;
                        });
                        $('#childLedgerSection').show().data('fetched-code', data.head_of_account_code || '');
                        let selChildId = data.tbl_ledger_id ? String(data.tbl_ledger_id) : '';
                        $('#m_tbl_ledger_id')
                            .html(opts)
                            .prop('disabled', false)
                            .prop('required', true)
                            .val(selChildId)
                            .trigger('change.select2');
                        window.renderLedgerDescBox('#childLedgerDescriptionBox', window.dvChildDescMap[selChildId] || '');
                    } else {
                        $('#childLedgerSection').hide().data('fetched-code', '');
                        $('#m_tbl_ledger_id').html('<option value="">Select Ledger...</option>').val('')
                            .trigger('change.select2').prop('required', false);
                    }
                    updateQuickLedgerBtnUI();

                    // 4. Paid To + Treated As
                    let paidToVal = data.paid_to_formatted || data.paid_to || '';
                    $('#m_paid_to').val(paidToVal);

                    if (data.treated_as) {
                        $('#treatedAsSection').show().data('last-paid-to', paidToVal);
                        $(`input[name="treated_as"][value="${data.treated_as.toLowerCase()}"]`).prop(
                            'checked', true);
                    }

                    // 5. Amount, Words & Payment Mode
                    $('#m_amount').val(data.amount);
                    $('#m_payment_mode').val(data.payment_mode || 'Cash');
                    convertToWords(data.amount);
                    togglePaymentFields();

                    // 6. Bank Details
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

                    // 7. Signatories & Narration
                    fetchSignatories(data.company_id, data.branch_id || 'HO', data.approved_by, data
                        .authorized_signatory);
                    $('#m_narration').val(data.narration || '').trigger('input');

                   if (typeof data.can_view_summary === 'boolean') {
                   window.setDvSummaryVisibility(data.can_view_summary);
               }

               window.dvEditPreselect = {
                   is_edit: true,
                   amount: parseFloat(data.amount) || 0,
                   vendor_new_bill: parseFloat(data.vendor_new_bill_amount) || 0,
                   land_record_id: data.land_record_id ? String(data.land_record_id) : '',
                   khesra_no: data.khesra_no || '',
                   land_owner_id: data.land_owner_id || '',
                   land_owner_name: data.land_owner_name || '',
                   member_payment_mode: data.member_payment_mode || '',
                   paid_tds_member_rows: Array.isArray(data.paid_tds_member_rows) ? data.paid_tds_member_rows : [],
                   penalty_percent: data.penalty_percent ?? '',
                   penalty_amount: data.penalty_amount ?? ''
               };

                    // 8. Trigger Treated-As Tabs + Summary Box (Employee / Member / Vendor / Landowner)
                    if (typeof window.checkSalaryAndKhesra === 'function') {
                        window.checkSalaryAndKhesra();
                    }

                    // Customer Refund Penalty Saved Values Pre-fill
                    if ((data.penalty_percent !== null && data.penalty_percent !== undefined && data.penalty_percent !== '') ||
                        (data.penalty_amount !== null && data.penalty_amount !== undefined && data.penalty_amount !== '')) {
                        $('#customerRefundPenaltySection').show();
                        $('#toggle_refund_penalty').prop('checked', true);
                        $('#refundPenaltyFields').show();
                        $('#m_penalty_percent').val(data.penalty_percent ?? '');
                        $('#m_penalty_amount').val(data.penalty_amount ?? '');
                    }
                    // Employee Saved Fields Pre-fill
                    if ((data.treated_as || '').toLowerCase() === 'employee') {
                        let eMode = (data.is_employee_loan == 1) ? 'advance' : 'salary';
                        if (typeof window.applyEmployeeModeUI === 'function') window.applyEmployeeModeUI(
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

                    $('#modalTitle').html('<i class="fas fa-edit me-2"></i>Edit Debit Voucher');
                    $('#saveBtn').prop('disabled', false).html('Update Voucher');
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

        // 📱 ATTRACTIVE ZERO-OVERFLOW MOBILE CARDS (Icons-Only Actions)
        window.renderMobileCards = function(data) {
            $('#mobileLoader').hide();
            let html = '';
            if (!data || data.length === 0) {
                html =
                    '<div class="text-center p-4 bg-white rounded-4 border shadow-sm text-muted"><i class="fas fa-inbox fa-2x mb-2 opacity-50"></i><div>No vouchers found.</div></div>';
            } else {
                data.forEach(row => {
                    let statusStr = row.status ? row.status.toLowerCase() : '';
                    let isDeleted = row.deleted_at !== null;
                    let statusBadge = '';

                    if (statusStr === 'approved') statusBadge =
                        `<span class="badge rounded-pill bg-success-subtle text-success border border-success" style="font-size: 10.5px;"><i class="fas fa-check-circle me-1"></i>Approved</span>`;
                    else if (statusStr === 'rejected') statusBadge =
                        `<span class="badge rounded-pill bg-danger-subtle text-danger border border-danger" style="font-size: 10.5px;"><i class="fas fa-times-circle me-1"></i>Rejected</span>`;
                    else if (statusStr === 'cancelled') statusBadge =
                        `<span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary" style="font-size: 10.5px;"><i class="fas fa-ban me-1"></i>Cancelled</span>`;
                    else statusBadge =
                        `<span class="badge rounded-pill bg-warning-subtle text-warning border border-warning" style="font-size: 10.5px;"><i class="fas fa-clock me-1"></i>Pending</span>`;

                    let buttons = `<div class="d-flex align-items-center gap-1 flex-wrap justify-content-end">`;
                    buttons +=
                        `<a href="/${currentPortal}/debit_vouchers/print/${row.id}?mode=view" target="_blank" class="btn btn-light border text-info" title="View"><i class="fas fa-eye"></i></a>`;
                    if (hasPerm('print')) buttons +=
                        `<a href="/${currentPortal}/debit_vouchers/print/${row.id}?mode=print" target="_blank" class="btn btn-light border text-dark" title="Print"><i class="fas fa-print"></i></a>`;

                    if (isDeleted) {
                        if (hasPerm('restore')) buttons +=
                            `<button onclick="actionVoucher(${row.id}, 'restore')" class="btn btn-light border text-success" title="Restore"><i class="fas fa-undo"></i></button>`;
                    } else {
                        if (hasPerm('edit')) buttons +=
                            `<button onclick="editVoucher(${row.id})" class="btn btn-light border text-primary" title="Edit"><i class="fas fa-edit"></i></button>`;

                        if (statusStr !== 'rejected' && statusStr !== 'cancelled' && hasPerm('cancel')) {
                            buttons +=
                                `<button onclick="actionVoucher(${row.id}, 'cancel')" class="btn btn-light border text-warning" title="Cancel"><i class="fas fa-ban"></i></button>`;
                        }
                        if (hasPerm('delete')) buttons +=
                            `<button onclick="actionVoucher(${row.id}, 'delete')" class="btn btn-light border text-danger" title="Delete"><i class="fas fa-trash"></i></button>`;
                    }
                    buttons += `</div>`;

                    let clickable = Boolean(window.dvCanViewHistory && row.paid_to && row.paid_to !== 'N/A');
                    let paidToHtml = formatPaidToStackedHtml(row.paid_to_display || row.paid_to, row.paid_to,
                        clickable);

                    let safeChildName = $('<div>').text(row.child_ledger_name || '').html();
                    let safeChildCode = $('<div>').text(row.child_ledger_code || '').html();
                    let childLedgerHtml = '';
                    if (row.child_ledger_name || row.child_ledger_code) {
                        if (window.dvCanViewHistory) {
                            childLedgerHtml = `<a href="javascript:void(0)" class="d-block text-decoration-none lh-open-link mt-2 px-2 py-1 bg-light rounded-2 border-start border-3 border-info" data-ledger-id="${row.tbl_ledger_id || ''}" data-ledger-name="${safeChildName.replace(/"/g, '&quot;')}">
                                <div class="fw-semibold text-primary" style="font-size: 12px;">${safeChildName}</div>
                                ${safeChildCode ? `<small class="text-muted" style="font-size: 10.5px;">${safeChildCode}</small>` : ''}
                            </a>`;
                        } else {
                            childLedgerHtml = `<div class="mt-2 px-2 py-1 bg-light rounded-2 border-start border-3 border-secondary">
                                <div class="fw-semibold text-dark" style="font-size: 12px;">${safeChildName}</div>
                                ${safeChildCode ? `<small class="text-muted" style="font-size: 10.5px;">${safeChildCode}</small>` : ''}
                            </div>`;
                        }
                    }

                    let amtFormatted = Number(row.amount || 0).toLocaleString('en-IN', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });

                    html += `
                    <div class="dv-mobile-card mb-3">
                        <div class="dv-mc-top d-flex justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <input type="checkbox" class="form-check-input dv-row-checkbox m-0 flex-shrink-0" value="${row.id}">
                                <span class="fw-bold text-primary small text-nowrap">DV #${row.dv_no}</span>
                                ${statusBadge}
                            </div>
                            <span class="badge bg-white text-secondary border flex-shrink-0" style="font-size: 10.5px;">${$('<div>').text(row.payment_mode || '').html()}</span>
                        </div>
                        <div class="dv-mc-body">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="min-w-0">
                                    ${window.dvCanViewHistory
                                        ? `<a href="javascript:void(0)" class="text-decoration-none fw-bold text-primary hoa-open-link d-block" style="font-size: 13.5px; word-break: break-word;" data-hoa="${$('<div>').text(row.head_of_account || '').html().replace(/"/g, '&quot;')}">${$('<div>').text(row.head_of_account || '').html()}</a>`
                                        : `<div class="fw-bold text-dark" style="font-size: 13.5px; word-break: break-word;">${$('<div>').text(row.head_of_account || '').html()}</div>`
                                    }
                                    ${childLedgerHtml}
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <div class="fw-bold text-success" style="font-size: 15px;">₹${amtFormatted}</div>
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center gap-2">
                                <div class="min-w-0">
                                    <small class="text-muted d-block" style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.4px;">Paid To</small>
                                    ${paidToHtml}
                                </div>
                            </div>
                        </div>
                        <div class="dv-mc-actions">
                            <small class="text-muted fw-medium text-nowrap" style="font-size: 11px;">
                                <i class="far fa-calendar-alt me-1"></i>${row.voucher_date}
                            </small>
                            ${buttons}
                        </div>
                    </div>`;
                });
            }
            $('#mobileCardsContainer').html(html);
        }

        let receiverBanksCache = [];

        window.fetchReceiverBankDetails = function(memberId) {
            $.ajax({
                url: `/api/v1/get-member-bank?member_id=${encodeURIComponent(memberId)}`,
                type: 'GET',
                success: function(res) {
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
                error: function() {
                    clearBankDetails();
                }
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

        window.fetchSenderBank = function(q = '') {
            let companyId = $('#hidden_company_id').val() || $('#m_company_id').val() || '';
            let branchId = $('#hidden_branch_id').val() || $('#m_branch_id').val() || 'HO';

            if (!companyId) {
                $('#senderBankList').html('');
                return;
            }

            $.ajax({
                url: '/api/v1/get-sender-bank',
                type: 'GET',
                data: {
                    q: (q || '').trim(),
                    company_id: companyId,
                    branch_id: branchId
                },
                success: function(res) {
                    if (res.status === 'success' && Array.isArray(res.data)) {
                        let options = '';
                        res.data.forEach(item => {
                            options +=
                                `<option value="${item.display_name}" data-acc="${item.full_account_no}">`;
                        });
                        $('#senderBankList').html(options);
                    } else {
                        $('#senderBankList').html('');
                    }
                },
                error: function() {
                    $('#senderBankList').html('');
                }
            });
        }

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
            const a = ['', 'One ', 'Two ', 'Three ', 'Four ', 'Five ', 'Six ', 'Seven ', 'Eight ', 'Nine ', 'Ten ',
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
                str += (n[5] != 0) ? ((str != '') ? 'and ' : '') + (a[Number(n[5])] || b[n[5][0]] + ' ' + a[n[5]
                    [1]]) : '';
                return str + 'Rupees Only';
            };
            $('#m_amount_words').val(inWords(Math.floor(amount)));
        }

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

        window.selectedProofFiles = [];

        function renderProofPreviews() {
            let container = $('#proofPreviewContainer');
            container.empty();

            window.selectedProofFiles.forEach((file, idx) => {
                let ext = (file.name.split('.').pop() || '').toLowerCase();
                let isImg = file.type.startsWith('image/') || ['jpg', 'jpeg', 'png', 'webp', 'gif']
                    .includes(ext);

                let iconClass = 'fa-file-alt text-secondary';
                if (ext === 'pdf') iconClass = 'fa-file-pdf text-danger';
                else if (['doc', 'docx'].includes(ext)) iconClass = 'fa-file-word text-primary';
                else if (['xls', 'xlsx', 'csv'].includes(ext)) iconClass = 'fa-file-excel text-success';

                let thumbHtml = isImg ?
                    `<img src="${URL.createObjectURL(file)}" style="width: 68px; height: 54px; object-fit: cover; border-radius: 4px;">` :
                    `<div class="d-flex align-items-center justify-content-center bg-light rounded" style="width: 68px; height: 54px;"><i class="fas ${iconClass} fa-2x"></i></div>`;

                let cardHtml = `
                        <div class="position-relative border rounded p-1 bg-white shadow-sm text-center" style="width: 82px;">
                            <button type="button" class="btn btn-danger rounded-circle position-absolute top-0 end-0 remove-proof-file-btn"
                                data-idx="${idx}" title="Remove"
                                style="width: 20px; height: 20px; padding: 0; font-size: 10px; line-height: 1; transform: translate(35%, -35%);">
                                <i class="fas fa-times"></i>
                            </button>
                            ${thumbHtml}
                            <div class="text-truncate mt-1" style="font-size: 10px; max-width: 74px;" title="${file.name}">${file.name}</div>
                        </div>`;

                container.append(cardHtml);
            });
        }

        // 🔥 BULLETPROOF CAMERA ENGINE (1-Tap Front ↔ Back Switch on All Phones)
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
                    if (isFront) return lbl.includes('front') || lbl.includes('user') || lbl.includes('selfie');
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

                // Hardware ko previous camera track release karne ke liye 200ms ka time dein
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
                if (matchedDeviceId) {
                    attempts.push({
                        video: {
                            deviceId: {
                                exact: matchedDeviceId
                            }
                        },
                        audio: false
                    });
                }
                attempts.push({
                    video: {
                        facingMode: {
                            ideal: targetFacing
                        }
                    },
                    audio: false
                });
                attempts.push({
                    video: true,
                    audio: false
                });

                for (let constraints of attempts) {
                    try {
                        dvCameraStream = await navigator.mediaDevices.getUserMedia(constraints);
                        let videoEl = document.getElementById('dvCameraVideo');
                        videoEl.srcObject = dvCameraStream;
                        await videoEl.play().catch(() => {});

                        // Actual active facing detect karo taaki agla tap hamesha opposite side jaye
                        let track = dvCameraStream.getVideoTracks()[0];
                        let settings = (track && track.getSettings) ? track.getSettings() : {};
                        if (settings.facingMode === 'user' || settings.facingMode === 'environment') {
                            dvCameraFacing = settings.facingMode;
                        } else {
                            dvCameraFacing = targetFacing;
                        }

                        await findTargetDeviceId(dvCameraFacing);
                        return true;
                    } catch (err) {
                        continue;
                    }
                }

                Swal.fire('Camera Unavailable', 'Camera access nahi mila. Kripya browser permission allow karein.',
                    'warning');
                return false;
            } finally {
                dvCameraSwitching = false;
                $('#btnSwitchDvCamera').prop('disabled', false);
            }
        }

        window.openDirectCameraModal = async function() {
            dvCameraFacing = 'environment';
            let started = await startDvCameraStream('environment');
            if (started) {
                $('#dvCameraModal').modal('show');
            }
        };

        window.switchDirectCamera = async function() {
            if (dvCameraSwitching) return;
            let nextFacing = (dvCameraFacing === 'environment') ? 'user' : 'environment';
            await startDvCameraStream(nextFacing);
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
                let fileName = 'camera_' + Date.now() + '.jpg';
                let file = new File([blob], fileName, {
                    type: 'image/jpeg'
                });
                window.selectedProofFiles.push(file);
                renderProofPreviews();
                closeDirectCameraModal();
            }, 'image/jpeg', 0.9);
        };

        $('#dvCameraModal').on('hidden.bs.modal', function() {
            stopDvCameraStream();
            if ($('#voucherModal').hasClass('show')) {
                $('body').addClass('modal-open');
            }
        });

        $(document).on('change', '#m_proofs, #m_proof_camera', function() {
            let files = Array.from(this.files || []);
            files.forEach(f => window.selectedProofFiles.push(f));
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

        function initDvCompanyBranchFilter(ctx) {
            let token = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || '';
            let headers = token ? {
                'Authorization': 'Bearer ' + token
            } : {};

            $.ajax({
                url: '/api/v1/get-active-companies',
                type: 'GET',
                headers: headers,
                success: function(res) {
                    let list = res.data || res || [];
                    let opts = '<option value="">All Companies</option>';
                    list.forEach(c => {
                        opts += `<option value="${c.id}">${c.company_name}</option>`;
                    });
                    $('#filter_company_id').html(opts);

                    if (window.dvIsDirectorOrCeo && !ctx.is_god && !ctx.is_privileged && ctx.company_id) {
                        $('#filter_company_id').val(ctx.company_id).prop('disabled', true);
                        loadDvFilterBranches(ctx.company_id);
                    }
                }
            });
        }

        function loadDvFilterBranches(companyId) {
            let $branch = $('#filter_branch_id');
            if (!companyId) {
                $branch.html('<option value="">All Branches</option>').prop('disabled', true);
                return;
            }
            let token = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || '';
            $.ajax({
                url: `/api/v1/debit_vouchers/search-branches?company_id=${companyId}`,
                type: 'GET',
                headers: token ? {
                    'Authorization': 'Bearer ' + token
                } : {},
                success: function(res) {
                    let list = res.data || [];
                    let opts = '<option value="">All Branches</option><option value="HO">Head Office</option>';
                    list.forEach(b => {
                        opts += `<option value="${b.id}">${b.branch_name}</option>`;
                    });
                    $branch.html(opts).prop('disabled', false);
                }
            });
        }

        $(document).on('change', '#filter_company_id', function() {
            loadDvFilterBranches($(this).val());
            $('#filter_branch_id').val('');
            if (window.voucherTable) window.voucherTable.ajax.reload();
        });

        $(document).on('change', '#filter_branch_id', function() {
            if (window.voucherTable) window.voucherTable.ajax.reload();
        });

        $(document).on('click', '#btnResetDvFilters', function() {
            if (!$('#filter_company_id').prop('disabled')) {
                $('#filter_company_id').val('');
                $('#filter_branch_id').html('<option value="">All Branches</option>').prop('disabled', true);
            } else {
                $('#filter_branch_id').val('');
            }
            if (window.voucherTable) window.voucherTable.ajax.reload();
        });

        function getSelectedDvIds() {
            let ids = new Set();
            $('.dv-row-checkbox:checked').each(function() {
                ids.add($(this).val());
            });
            return Array.from(ids);
        }

        function updateDvFloatingBar() {
            let ids = getSelectedDvIds();
            let count = ids.length;

            if (count > 0 && window.dvCanSoftDelete) {
                $('#dvSelectedCount').text(count);
                $('#btnFloatSoftDelete').show();

                if (window.dvIsExecutive) {
                    $('#btnFloatHardDelete').show();
                } else {
                    $('#btnFloatHardDelete').hide();
                }
                $('#dvFloatingBar').css('display', 'flex');
            } else {
                $('#dvFloatingBar').hide();
            }

            let totalBoxes = $('.dv-row-checkbox').length;
            $('#dvSelectAllCheckbox').prop('checked', totalBoxes > 0 && count === totalBoxes);
        }

        $(document).on('change', '.dv-row-checkbox', function() {
            let val = $(this).val();
            let checked = $(this).is(':checked');
            $(`.dv-row-checkbox[value="${val}"]`).prop('checked', checked);
            updateDvFloatingBar();
        });

        $(document).on('change', '#dvSelectAllCheckbox', function() {
            $('.dv-row-checkbox').prop('checked', $(this).is(':checked'));
            updateDvFloatingBar();
        });

        window.toggleSelectAllDv = function() {
            let allChecked = $('.dv-row-checkbox').length === $('.dv-row-checkbox:checked').length;
            $('.dv-row-checkbox, #dvSelectAllCheckbox').prop('checked', !allChecked);
            updateDvFloatingBar();
        };

        window.bulkDeleteDv = function(isPermanent) {
            let ids = getSelectedDvIds();
            if (!ids.length) return;

            Swal.fire({
                title: isPermanent ? 'Delete Permanently?' : 'Move to Trash?',
                text: isPermanent ?
                    `${ids.length} voucher(s) hamesha ke liye delete ho jayenge!` :
                    `${ids.length} voucher(s) soft delete honge (baad mein restore kar sakte hain).`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: isPermanent ? '#dc3545' : '#f59e0b',
                confirmButtonText: isPermanent ? 'Yes, Delete Permanently' : 'Yes, Delete'
            }).then((res) => {
                if (!res.isConfirmed) return;

                let url = isPermanent ?
                    '/api/v1/debit_vouchers/bulk-delete-permanent' :
                    '/api/v1/debit_vouchers/bulk-delete';
                let token = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || '';

                $.ajax({
                    url: url,
                    type: 'POST',
                    headers: token ? {
                        'Authorization': 'Bearer ' + token
                    } : {},
                    data: {
                        ids: ids
                    },
                    success: function(r) {
                        Swal.fire('Done!', r.message, 'success');
                        $('#dvSelectAllCheckbox').prop('checked', false);
                        $('#dvFloatingBar').hide();
                        if (window.voucherTable) window.voucherTable.ajax.reload(null, false);
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Delete failed', 'error');
                    }
                });
            });
        };

        function buildDvFilterQuery() {
            let token = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || '';
            let source = window.location.pathname.includes('directory') ? 'directory' : 'index';
            let params = new URLSearchParams({
                token: token,
                source: source,
                company_id: $('#filter_company_id').val() || '',
                branch_id: $('#filter_branch_id').val() || ''
            });
            let ids = getSelectedDvIds();
            if (ids.length > 0) params.set('ids', ids.join(','));
            return params.toString();
        }

        window.exportFilteredDvExcel = function() {
            let portal = window.location.pathname.split('/')[1] || 'admin';
            window.location.href = `/${portal}/debit_vouchers/export-excel?` + buildDvFilterQuery();
        };

        window.printFilteredDvList = function() {
            let portal = window.location.pathname.split('/')[1] || 'admin';
            window.open(`/${portal}/debit_vouchers/print-list?` + buildDvFilterQuery(), '_blank');
        };

        window.personHistoryData = [];

        $(document).on('click', '.ph-open-link', function() {
            let paidTo = $(this).data('paid-to');
            let label = $(this).data('paid-to-label') || paidTo;
            if (paidTo) openPersonHistoryModal(paidTo, label);
        });

        function getPhStatusBadge(status) {
            let s = (status || 'pending').toLowerCase();
            if (s === 'approved')
                return '<span class="badge bg-success-subtle text-success border border-success">Approved</span>';
            if (s === 'rejected')
                return '<span class="badge bg-danger-subtle text-danger border border-danger">Rejected</span>';
            if (s === 'cancelled')
                return '<span class="badge bg-secondary-subtle text-secondary border border-secondary">Cancelled</span>';
            return '<span class="badge bg-warning-subtle text-warning border border-warning">Pending</span>';
        }

        function filterVouchersByDate(vouchers, fromDate, toDate) {
            if (!fromDate && !toDate) return vouchers;
            let todayStr = new Date().toISOString().split('T')[0];
            let effFrom = fromDate || '';
            let effTo = toDate || (fromDate ? todayStr : '');

            return vouchers.filter(v => {
                let d = v.voucher_date_raw || '';
                if (!d) return false;
                if (effFrom && d < effFrom) return false;
                if (effTo && d > effTo) return false;
                return true;
            });
        }

        function buildSectionRowsHtml(sec, filteredVouchers) {
            let portal = window.location.pathname.split('/')[1] || 'admin';
            let isSalary = sec.type === 'salary';
            let isComm = sec.type === 'commission';
            let hasCutCols = isSalary || isComm;
            let actualLabel = isSalary ? 'Actual Salary' : 'Actual Commission';

            if (!filteredVouchers.length) {
                return `<div class="text-center text-muted py-3 small">No vouchers found for selected date range.</div>`;
            }

            let thExtra = hasCutCols ?
                `<th class="text-end">${actualLabel}</th><th class="text-end text-danger">Cut</th>` :
                '';

            let desktopRows = filteredVouchers.map(v => {
                let tdExtra = hasCutCols ?
                    `<td class="text-end">₹${Number(v.actual_amount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</td>
                               <td class="text-end text-danger">₹${Number(v.cut_amount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</td>` :
                    '';

                return `
                            <tr>
                                <td class="fw-bold text-primary text-nowrap">${v.dv_no}</td>
                                <td>${v.head_of_account}</td>
                                <td>${v.ledger_name || '-'}</td>
                                <td class="text-nowrap">${v.voucher_date}</td>
                                ${tdExtra}
                                <td class="text-end fw-bold text-success text-nowrap">₹${Number(v.amount_paid).toLocaleString('en-IN', {minimumFractionDigits: 2})}</td>
                                <td>${getPhStatusBadge(v.status)}</td>
                                <td class="text-center">
                                    <a href="/${portal}/debit_vouchers/print/${v.id}?mode=view" target="_blank" class="btn btn-sm btn-light border text-info py-0 px-2" title="View DV">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            ${hasPerm('edit') ? `<button type="button" onclick="openEditFromHistoryModal(${v.id})" class="btn btn-sm btn-light border text-primary py-0 px-2" title="Edit DV"><i class="fas fa-edit"></i></button>` : ''}
                                </td>
                                <td class="small text-muted">${v.prepared_by || '-'}</td>
                            </tr>`;
            }).join('');

            let desktopHtml = `
                        <div class="table-responsive d-none d-md-block">
                            <table class="table table-sm table-bordered table-hover align-middle mb-0 bg-white" style="font-size: 12px;">
                                <thead class="table-light">
                                    <tr>
                                        <th>DV No</th>
                                        <th>Head of Account</th>
                                        <th>Ledger</th>
                                        <th>Date</th>
                                        ${thExtra}
                                        <th class="text-end">Amount Paid</th>
                                        <th>Status</th>
                                        <th class="text-center">View</th>
                                        <th>Prepared By</th>
                                    </tr>
                                </thead>
                                <tbody>${desktopRows}</tbody>
                            </table>
                        </div>`;

            let mobileCards = filteredVouchers.map(v => {
                let moneyGrid = hasCutCols ?
                    `<div class="row g-1 text-center bg-light rounded p-2 mt-2 border mx-0" style="font-size: 11px;">
                                    <div class="col-4">
                                        <div class="text-muted">${actualLabel}</div>
                                        <div class="fw-bold text-dark">₹${Number(v.actual_amount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
                                    </div>
                                    <div class="col-4 border-start border-end">
                                        <div class="text-muted">Cut</div>
                                        <div class="fw-bold text-danger">₹${Number(v.cut_amount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-muted">Amount Paid</div>
                                        <div class="fw-bold text-success">₹${Number(v.amount_paid).toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
                                    </div>
                               </div>` :
                    `<div class="d-flex justify-content-between align-items-center bg-light rounded px-2 py-1 mt-2 border" style="font-size: 12px;">
                                    <span class="text-muted fw-semibold">Amount Paid</span>
                                    <span class="fw-bold text-success">₹${Number(v.amount_paid).toLocaleString('en-IN', {minimumFractionDigits: 2})}</span>
                               </div>`;


                return `
                            <div class="card border shadow-sm mb-2">
                                <div class="card-body p-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-primary small">${v.dv_no}</span>
                                        <div class="d-flex align-items-center gap-1">
                                            ${getPhStatusBadge(v.status)}
                                            <a href="/${portal}/debit_vouchers/print/${v.id}?mode=view" target="_blank" class="btn btn-sm btn-light border text-info py-0 px-2" title="View DV">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            ${hasPerm('edit') ? `<button type="button" onclick="openEditFromHistoryModal(${v.id})" class="btn btn-sm btn-light border text-primary py-0 px-2" title="Edit DV"><i class="fas fa-edit"></i></button>` : ''}
                                        </div>
                                    </div>
                                    <div class="small text-dark fw-semibold mt-1">${v.head_of_account}</div>
                                    ${v.ledger_name && v.ledger_name !== '-' ? `<div class="text-primary fw-semibold" style="font-size: 11px;">${v.ledger_name}</div>` : ''}
                                    <div class="text-muted" style="font-size: 11px;"><i class="far fa-calendar-alt me-1"></i>${v.voucher_date}</div>
                                    ${moneyGrid}
                                    <div class="text-muted mt-1" style="font-size: 10.5px;"><i class="fas fa-user-edit me-1"></i>Prepared By: <strong>${v.prepared_by || '-'}</strong></div>
                                </div>
                            </div>`;
            }).join('');

            return desktopHtml + `<div class="d-block d-md-none">${mobileCards}</div>`;
        }

        function refreshPhSection(cIdx, sIdx) {
            let comp = window.personHistoryData[cIdx];
            if (!comp || !comp.sections[sIdx]) return;
            let sec = comp.sections[sIdx];

            let compFrom = $(`#ph_comp_from_${cIdx}`).val() || '';
            let compTo = $(`#ph_comp_to_${cIdx}`).val() || '';
            let secFrom = $(`#ph_sec_from_${cIdx}_${sIdx}`).val() || '';
            let secTo = $(`#ph_sec_to_${cIdx}_${sIdx}`).val() || '';

            let effFrom = (secFrom || secTo) ? secFrom : compFrom;
            let effTo = (secFrom || secTo) ? secTo : compTo;

            let filtered = filterVouchersByDate(sec.vouchers, effFrom, effTo);
            $(`#ph_sec_count_${cIdx}_${sIdx}`).text(filtered.length);
            $(`#ph_sec_body_${cIdx}_${sIdx}`).html(buildSectionRowsHtml(sec, filtered));
        }

        window.openEditFromHistoryModal = function(id) {
            $('#personHistoryModal, #ledgerHistoryModal, #hoaHistoryModal').modal('hide');
            setTimeout(() => {
                if (typeof window.editVoucher === 'function') {
                    window.editVoucher(id);
                }
            }, 220);
        };

        window.openPersonHistoryModal = function(paidTo, displayLabel = '') {
            window.currentPhParams = {
                paid_to: paidTo,
                label: displayLabel || paidTo
            };
            $('#phPersonTitle').text(displayLabel || paidTo);
            $('#personHistoryBody').html(`
                        <div class="text-center py-5 text-muted">
                            <div class="spinner-border text-primary mb-2" role="status"></div>
                            <div>Loading payment history...</div>
                        </div>
                    `);
            $('#personHistoryModal').modal('show');

            let token = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || '';
            $.ajax({
                url: '/api/v1/debit_vouchers/person-history',
                type: 'GET',
                headers: token ? {
                    'Authorization': 'Bearer ' + token
                } : {},
                data: {
                    paid_to: paidTo
                },
                success: function(res) {
                    if (res.status !== 'success' || !Array.isArray(res.companies) || res.companies
                        .length === 0) {
                        $('#personHistoryBody').html(
                            '<div class="alert alert-info mb-0 text-center">No Debit Voucher history found for this person.</div>'
                        );
                        return;
                    }

                    window.personHistoryData = res.companies;
                    let html = '';

                    res.companies.forEach((comp, cIdx) => {
                        let sectionsHtml = '';
                        comp.sections.forEach((sec, sIdx) => {
                            sectionsHtml += `
                                        <div class="card border mb-2 shadow-sm">
                                            <div class="card-header bg-white py-2 px-2 px-md-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                <div class="fw-bold text-dark small d-flex align-items-center gap-2">
                                                    <span>${sec.title}</span>
                                                    <span class="badge bg-secondary rounded-pill" id="ph_sec_count_${cIdx}_${sIdx}">${sec.vouchers.length}</span>
                                                </div>
                                                <div class="d-flex flex-wrap align-items-center gap-1 ms-auto">
                                                    <input type="date" class="form-control form-control-sm ph-sec-date" id="ph_sec_from_${cIdx}_${sIdx}" data-cidx="${cIdx}" data-sidx="${sIdx}" title="From Date" style="width: 120px; font-size: 11px;">
                                                    <input type="date" class="form-control form-control-sm ph-sec-date" id="ph_sec_to_${cIdx}_${sIdx}" data-cidx="${cIdx}" data-sidx="${sIdx}" title="To Date" style="width: 120px; font-size: 11px;">
                                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 fw-bold ph-toggle-btn" data-target="#ph_sec_wrap_${cIdx}_${sIdx}">+</button>
                                                </div>
                                            </div>
                                            <div id="ph_sec_wrap_${cIdx}_${sIdx}" class="card-body p-2 bg-light" style="display: none;">
                                                <div id="ph_sec_body_${cIdx}_${sIdx}">
                                                    ${buildSectionRowsHtml(sec, sec.vouchers)}
                                                </div>
                                            </div>
                                        </div>`;
                        });

                        html += `
                                    <div class="card border-primary border-opacity-25 mb-3 shadow-sm">
                                        <div class="card-header bg-primary bg-opacity-10 py-2 px-2 px-md-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                            <div class="fw-bold text-primary d-flex align-items-center gap-2">
                                                <i class="fas fa-building"></i>
                                                <span>${comp.company_name}</span>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center gap-1 ms-auto">
                                                <input type="date" class="form-control form-control-sm ph-comp-date" id="ph_comp_from_${cIdx}" data-cidx="${cIdx}" title="Company From Date" style="width: 125px; font-size: 11px;">
                                                <input type="date" class="form-control form-control-sm ph-comp-date" id="ph_comp_to_${cIdx}" data-cidx="${cIdx}" title="Company To Date" style="width: 125px; font-size: 11px;">
                                                <button type="button" class="btn btn-sm btn-primary py-0 px-2 fw-bold ph-toggle-btn" data-target="#ph_comp_wrap_${cIdx}">+</button>
                                            </div>
                                        </div>
                                        <div id="ph_comp_wrap_${cIdx}" class="card-body p-2 p-md-3 bg-white" style="display: none;">
                                            ${sectionsHtml}
                                        </div>
                                    </div>`;
                    });

                    $('#personHistoryBody').html(html);
                },
                error: function(xhr) {
                    $('#personHistoryBody').html(
                        `<div class="alert alert-danger mb-0">${xhr.responseJSON?.message || 'Failed to load payment history.'}</div>`
                    );
                }
            });
        };

        $(document).on('click', '.ph-toggle-btn', function() {
            let target = $(this).data('target');
            let $el = $(target);
            if ($el.is(':visible')) {
                $el.slideUp(150);
                $(this).text('+');
            } else {
                $el.slideDown(150);
                $(this).text('−');
            }
        });

        $(document).on('change', '.ph-comp-date', function() {
            let cIdx = parseInt($(this).data('cidx'), 10);
            let comp = window.personHistoryData[cIdx];
            if (!comp) return;
            comp.sections.forEach((_, sIdx) => refreshPhSection(cIdx, sIdx));
        });

        $(document).on('change', '.ph-sec-date', function() {
            let cIdx = parseInt($(this).data('cidx'), 10);
            let sIdx = parseInt($(this).data('sidx'), 10);
            refreshPhSection(cIdx, sIdx);
        });

        // ============================================================
        // 🔥 LEDGER-WISE PAYMENT HISTORY MODAL LOGIC
        // ============================================================
        window.ledgerHistoryData = [];

        $(document).on('click', '.lh-open-link', function() {
            if (!window.dvCanViewHistory) return;
            let ledgerId = $(this).data('ledger-id') || '';
            let ledgerName = $(this).data('ledger-name') || '';
            if (ledgerId || ledgerName) openLedgerHistoryModal(ledgerId, ledgerName);
        });

        function buildLedgerRowsHtml(filteredVouchers) {
            let portal = window.location.pathname.split('/')[1] || 'admin';

            if (!filteredVouchers.length) {
                return `<div class="text-center text-muted py-3 small">No vouchers found for selected date range.</div>`;
            }

            let grandSum = 0;

            // 1. DESKTOP TABLE (Sl No, DV No, Paid To, Payment Mode [Bank | Cash], Status, Amount, Action)
            let desktopRows = filteredVouchers.map((v, idx) => {
                let stLower = (v.status || '').toLowerCase();
                let isExcluded = (stLower === 'cancelled' || stLower === 'rejected');
                if (!isExcluded) grandSum += Number(v.amount || 0);

                let isCash = (v.payment_mode || '').toUpperCase() === 'CASH';
                let bankTick = !isCash ? '<i class="fas fa-check text-primary fw-bold"></i>' :
                    '<span class="text-muted">-</span>';
                let cashTick = isCash ? '<i class="fas fa-check text-success fw-bold"></i>' :
                    '<span class="text-muted">-</span>';
                let paidToHtml = formatPaidToStackedHtml(v.paid_to_display || v.paid_to, v.paid_to, false);

                return `
                    <tr class="${isExcluded ? 'opacity-50' : ''}">
                        <td class="text-center fw-semibold">${idx + 1}</td>
                        <td class="fw-bold text-primary text-nowrap">${v.dv_no}<br><small class="text-muted fw-normal" style="font-size:10.5px;">${v.voucher_date}</small></td>
                        <td>${paidToHtml}</td>
                        <td class="text-center">${bankTick}</td>
                        <td class="text-center">${cashTick}</td>
                        <td class="text-center">${getPhStatusBadge(v.status)}</td>
                        <td class="text-end fw-bold ${isExcluded ? 'text-decoration-line-through text-muted' : 'text-dark'} text-nowrap">₹${Number(v.amount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</td>
                        <td class="text-center text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <a href="/${portal}/debit_vouchers/print/${v.id}?mode=view" target="_blank" class="btn btn-xs btn-sm btn-light border text-info py-0 px-2" title="View DV">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        ${hasPerm('edit') ? `<button type="button" onclick="openEditFromHistoryModal(${v.id})" class="btn btn-xs btn-sm btn-light border text-primary py-0 px-2" title="Edit DV"><i class="fas fa-edit"></i></button>` : ''}
                                    </div>
                                </td>
                             <td class="small text-muted">${v.prepared_by || '-'}</td>   
                    </tr>`;
            }).join('');

            let grandSumFmt = grandSum.toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });

            let desktopHtml = `
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-sm table-bordered table-hover align-middle mb-0 bg-white" style="font-size: 12px;">
                        <thead class="table-light text-center align-middle">
                            <tr>
                                <th rowspan="2" style="width: 48px;">Sl No</th>
                                <th rowspan="2">DV No</th>
                                <th rowspan="2" class="text-start">Paid To</th>
                                <th colspan="2" class="py-1">Payment Mode</th>
                                <th rowspan="2">Status</th>
                                <th rowspan="2" class="text-end">Amount</th>
                                <th rowspan="2" style="width: 58px;">Action</th>
                                <th rowspan="2">Prepared By</th>
                            </tr>
                            <tr>
                                <th class="py-1" style="width: 65px;">Bank</th>
                                <th class="py-1" style="width: 65px;">Cash</th>
                            </tr>
                        </thead>
                        <tbody>${desktopRows}</tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="6" class="text-end fw-bold text-dark">Grand Total (Active Vouchers):</th>
                                <th class="text-end fw-bold text-success fs-6 text-nowrap">₹${grandSumFmt}</th>
                                <th></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>`;

            // 2. MOBILE CARD VIEW
            let mobileCards = filteredVouchers.map((v, idx) => {
                let stLower = (v.status || '').toLowerCase();
                let isExcluded = (stLower === 'cancelled' || stLower === 'rejected');
                let isCash = (v.payment_mode || '').toUpperCase() === 'CASH';
                let paidToHtml = formatPaidToStackedHtml(v.paid_to_display || v.paid_to, v.paid_to, false);

                return `
                    <div class="card border shadow-sm mb-2 ${isExcluded ? 'opacity-50' : ''}">
                        <div class="card-body p-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-dark rounded-pill">#${idx + 1}</span>
                                    <span class="fw-bold text-primary small">DV #${v.dv_no}</span>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    ${getPhStatusBadge(v.status)}
                                   <a href="/${portal}/debit_vouchers/print/${v.id}?mode=view" target="_blank" class="btn btn-sm btn-light border text-info py-0 px-2" title="View PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    ${hasPerm('edit') ? `<button type="button" onclick="openEditFromHistoryModal(${v.id})" class="btn btn-sm btn-light border text-primary py-0 px-2" title="Edit DV"><i class="fas fa-edit"></i></button>` : ''}
                                </div>
                            </div>
                            <div class="mb-2">${paidToHtml}</div>
                            <div class="row g-1 text-center bg-light rounded p-1 border mx-0" style="font-size: 11px;">
                                <div class="col-4">
                                    <div class="text-muted">Bank</div>
                                    <div>${!isCash ? '<i class="fas fa-check text-primary fw-bold"></i>' : '-'}</div>
                                </div>
                                <div class="col-4 border-start border-end">
                                    <div class="text-muted">Cash</div>
                                    <div>${isCash ? '<i class="fas fa-check text-success fw-bold"></i>' : '-'}</div>
                                </div>
                                <div class="col-4">
                                    <div class="text-muted">Amount</div>
                                    <div class="fw-bold ${isExcluded ? 'text-decoration-line-through text-muted' : 'text-dark'}">₹${Number(v.amount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
                                </div>
                            </div>
                            <div class="text-muted mt-1" style="font-size: 10.5px;"><i class="far fa-calendar-alt me-1"></i>${v.voucher_date}</div>
                            <div class="text-muted mt-1" style="font-size: 10.5px;"><i class="fas fa-user-edit me-1"></i>Prepared By: <strong>${v.prepared_by || '-'}</strong></div>
                        </div>
                    </div>`;
            }).join('');

            let mobileGrandBar = `
                <div class="d-flex justify-content-between align-items-center bg-dark text-white rounded-3 px-3 py-2 mt-2">
                    <span class="small fw-semibold">Grand Total</span>
                    <span class="fw-bold text-warning">₹${grandSumFmt}</span>
                </div>`;

            return desktopHtml + `<div class="d-block d-md-none">${mobileCards}${mobileGrandBar}</div>`;
        }

        function refreshLhCompany(cIdx) {
            let comp = window.ledgerHistoryData[cIdx];
            if (!comp) return;

            let compFrom = $(`#lh_comp_from_${cIdx}`).val() || '';
            let compTo = $(`#lh_comp_to_${cIdx}`).val() || '';
            let ledFrom = $(`#lh_led_from_${cIdx}`).val() || '';
            let ledTo = $(`#lh_led_to_${cIdx}`).val() || '';

            // Ledger-level date overrides company-level if filled; otherwise inherits company-level
            let effFrom = (ledFrom || ledTo) ? ledFrom : compFrom;
            let effTo = (ledFrom || ledTo) ? ledTo : compTo;

            let filtered = filterVouchersByDate(comp.vouchers, effFrom, effTo);
            $(`#lh_comp_count_${cIdx}`).text(filtered.length);
            $(`#lh_comp_body_${cIdx}`).html(buildLedgerRowsHtml(filtered));
        }

        window.openLedgerHistoryModal = function(ledgerId, ledgerName) {
            window.currentLhParams = {
                tbl_ledger_id: ledgerId || '',
                ledger_name: ledgerName || ''
            };
            $('#lhLedgerTitle').text(ledgerName || 'Ledger');
            $('#ledgerHistoryBody').html(`
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div>Loading ledger history...</div>
                </div>
            `);
            $('#ledgerHistoryModal').modal('show');

            let token = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || '';
            $.ajax({
                url: '/api/v1/debit_vouchers/ledger-history',
                type: 'GET',
                headers: token ? {
                    'Authorization': 'Bearer ' + token
                } : {},
                data: {
                    tbl_ledger_id: ledgerId,
                    ledger_name: ledgerName
                },
                success: function(res) {
                    if (res.status !== 'success' || !Array.isArray(res.companies) || res.companies
                        .length === 0) {
                        $('#ledgerHistoryBody').html(
                            '<div class="alert alert-info mb-0 text-center">No Debit Vouchers found for this ledger.</div>'
                        );
                        return;
                    }

                    window.ledgerHistoryData = res.companies;
                    let html = '';

                    res.companies.forEach((comp, cIdx) => {
                        html += `
                            <div class="card border-primary border-opacity-25 mb-3 shadow-sm">
                                <div class="card-header bg-primary bg-opacity-10 py-2 px-2 px-md-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div class="fw-bold text-primary d-flex align-items-center gap-2">
                                        <i class="fas fa-building"></i>
                                        <span>${comp.company_name}</span>
                                        <span class="badge bg-primary rounded-pill" id="lh_comp_count_${cIdx}">${comp.vouchers.length}</span>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-1 ms-auto">
                                        <input type="date" class="form-control form-control-sm lh-comp-date" id="lh_comp_from_${cIdx}" data-cidx="${cIdx}" title="Company From Date" style="width: 125px; font-size: 11px;">
                                        <input type="date" class="form-control form-control-sm lh-comp-date" id="lh_comp_to_${cIdx}" data-cidx="${cIdx}" title="Company To Date" style="width: 125px; font-size: 11px;">
                                        <button type="button" class="btn btn-sm btn-primary py-0 px-2 fw-bold ph-toggle-btn" data-target="#lh_comp_wrap_${cIdx}">+</button>
                                    </div>
                                </div>
                                <div id="lh_comp_wrap_${cIdx}" class="card-body p-2 p-md-3 bg-white" style="display: none;">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                                        <span class="small fw-bold text-secondary"><i class="fas fa-filter me-1"></i>Ledger Date Range</span>
                                        <div class="d-flex align-items-center gap-1">
                                            <input type="date" class="form-control form-control-sm lh-led-date" id="lh_led_from_${cIdx}" data-cidx="${cIdx}" title="Ledger From Date" style="width: 125px; font-size: 11px;">
                                            <input type="date" class="form-control form-control-sm lh-led-date" id="lh_led_to_${cIdx}" data-cidx="${cIdx}" title="Ledger To Date" style="width: 125px; font-size: 11px;">
                                        </div>
                                    </div>
                                    <div id="lh_comp_body_${cIdx}">
                                        ${buildLedgerRowsHtml(comp.vouchers)}
                                    </div>
                                </div>
                            </div>`;
                    });

                    $('#ledgerHistoryBody').html(html);
                },
                error: function(xhr) {
                    $('#ledgerHistoryBody').html(
                        `<div class="alert alert-danger mb-0">${xhr.responseJSON?.message || 'Failed to load ledger history.'}</div>`
                    );
                }
            });
        };

        $(document).on('change', '.lh-comp-date, .lh-led-date', function() {
            let cIdx = parseInt($(this).data('cidx'), 10);
            refreshLhCompany(cIdx);
        });

        // ============================================================
        // 🔥 HEAD OF ACCOUNT HISTORY MODAL LOGIC (Company -> Ledgers -> Vouchers)
        // ============================================================
        window.hoaHistoryData = [];

        $(document).on('click', '.hoa-open-link', function() {
            if (!window.dvCanViewHistory) return;
            let hoa = $(this).data('hoa') || '';
            if (hoa) openHoaHistoryModal(hoa);
        });

        function refreshHoaLedger(cIdx, lIdx) {
            let comp = window.hoaHistoryData[cIdx];
            if (!comp || !comp.ledgers[lIdx]) return;
            let led = comp.ledgers[lIdx];

            let compFrom = $(`#hoa_comp_from_${cIdx}`).val() || '';
            let compTo = $(`#hoa_comp_to_${cIdx}`).val() || '';
            let ledFrom = $(`#hoa_led_from_${cIdx}_${lIdx}`).val() || '';
            let ledTo = $(`#hoa_led_to_${cIdx}_${lIdx}`).val() || '';

            let effFrom = (ledFrom || ledTo) ? ledFrom : compFrom;
            let effTo = (ledFrom || ledTo) ? ledTo : compTo;

            let filtered = filterVouchersByDate(led.vouchers, effFrom, effTo);
            $(`#hoa_led_count_${cIdx}_${lIdx}`).text(filtered.length);
            $(`#hoa_led_body_${cIdx}_${lIdx}`).html(buildLedgerRowsHtml(filtered));
        }

        window.openHoaHistoryModal = function(hoaName) {
            window.currentHoaParams = {
                head_of_account: hoaName || ''
            };
            $('#hoaHistoryTitle').text(hoaName || 'Head of Account');
            $('#hoaHistoryBody').html(`
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div>Loading Head of Account history...</div>
                </div>
            `);
            $('#hoaHistoryModal').modal('show');

            let token = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || '';
            $.ajax({
                url: '/api/v1/debit_vouchers/hoa-history',
                type: 'GET',
                headers: token ? {
                    'Authorization': 'Bearer ' + token
                } : {},
                data: {
                    head_of_account: hoaName
                },
                success: function(res) {
                    if (res.status !== 'success' || !Array.isArray(res.companies) || res.companies
                        .length === 0) {
                        $('#hoaHistoryBody').html(
                            '<div class="alert alert-info mb-0 text-center">No Debit Vouchers found for this Head of Account.</div>'
                        );
                        return;
                    }

                    window.hoaHistoryData = res.companies;
                    let html = '';

                    res.companies.forEach((comp, cIdx) => {
                        let ledgersHtml = '';
                        comp.ledgers.forEach((led, lIdx) => {
                            let ledCodeTag = led.ledger_code ?
                                `<small class="text-muted fw-normal">(${led.ledger_code})</small>` :
                                '';
                            ledgersHtml += `
                                <div class="card border mb-2 shadow-sm">
                                    <div class="card-header bg-white py-2 px-2 px-md-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div class="fw-bold text-dark small d-flex align-items-center gap-2 flex-wrap">
                                            <i class="fas fa-book text-info"></i>
                                            <span>${led.ledger_name}</span> ${ledCodeTag}
                                            <span class="badge bg-secondary rounded-pill" id="hoa_led_count_${cIdx}_${lIdx}">${led.vouchers.length}</span>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center gap-1 ms-auto">
                                            <input type="date" class="form-control form-control-sm hoa-led-date" id="hoa_led_from_${cIdx}_${lIdx}" data-cidx="${cIdx}" data-lidx="${lIdx}" title="Ledger From Date" style="width: 120px; font-size: 11px;">
                                            <input type="date" class="form-control form-control-sm hoa-led-date" id="hoa_led_to_${cIdx}_${lIdx}" data-cidx="${cIdx}" data-lidx="${lIdx}" title="Ledger To Date" style="width: 120px; font-size: 11px;">
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 fw-bold ph-toggle-btn" data-target="#hoa_led_wrap_${cIdx}_${lIdx}">+</button>
                                        </div>
                                    </div>
                                    <div id="hoa_led_wrap_${cIdx}_${lIdx}" class="card-body p-2 bg-light" style="display: none;">
                                        <div id="hoa_led_body_${cIdx}_${lIdx}">
                                            ${buildLedgerRowsHtml(led.vouchers)}
                                        </div>
                                    </div>
                                </div>`;
                        });

                        html += `
                            <div class="card border-primary border-opacity-25 mb-3 shadow-sm">
                                <div class="card-header bg-primary bg-opacity-10 py-2 px-2 px-md-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div class="fw-bold text-primary d-flex align-items-center gap-2">
                                        <i class="fas fa-building"></i>
                                        <span>${comp.company_name}</span>
                                        <span class="badge bg-primary rounded-pill">${comp.ledgers.length} Ledger(s)</span>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-1 ms-auto">
                                        <input type="date" class="form-control form-control-sm hoa-comp-date" id="hoa_comp_from_${cIdx}" data-cidx="${cIdx}" title="Company From Date" style="width: 125px; font-size: 11px;">
                                        <input type="date" class="form-control form-control-sm hoa-comp-date" id="hoa_comp_to_${cIdx}" data-cidx="${cIdx}" title="Company To Date" style="width: 125px; font-size: 11px;">
                                        <button type="button" class="btn btn-sm btn-primary py-0 px-2 fw-bold ph-toggle-btn" data-target="#hoa_comp_wrap_${cIdx}">+</button>
                                    </div>
                                </div>
                                <div id="hoa_comp_wrap_${cIdx}" class="card-body p-2 p-md-3 bg-white" style="display: none;">
                                    ${ledgersHtml}
                                </div>
                            </div>`;
                    });

                    $('#hoaHistoryBody').html(html);
                },
                error: function(xhr) {
                    $('#hoaHistoryBody').html(
                        `<div class="alert alert-danger mb-0">${xhr.responseJSON?.message || 'Failed to load Head of Account history.'}</div>`
                    );
                }
            });
        };

        $(document).on('change', '.hoa-comp-date', function() {
            let cIdx = parseInt($(this).data('cidx'), 10);
            let comp = window.hoaHistoryData[cIdx];
            if (!comp) return;
            comp.ledgers.forEach((_, lIdx) => refreshHoaLedger(cIdx, lIdx));
        });

        $(document).on('change', '.hoa-led-date', function() {
            let cIdx = parseInt($(this).data('cidx'), 10);
            let lIdx = parseInt($(this).data('lidx'), 10);
            refreshHoaLedger(cIdx, lIdx);
        });

        window.printHistoryModal = function(type) {
            let portal = window.location.pathname.split('/')[1] || 'admin';
            let token = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') ||
                localStorage.getItem('token') || sessionStorage.getItem('token') || '';

            let params = new URLSearchParams({
                type: type,
                token: token
            });

            function pickFirstVal(selector) {
                return $(selector).filter(function() {
                    return $(this).val();
                }).first().val() || '';
            }

            if (type === 'person' && window.currentPhParams) {
                params.set('paid_to', window.currentPhParams.paid_to || '');
                params.set('label', window.currentPhParams.label || '');
                let f = pickFirstVal('#personHistoryBody .ph-sec-date[id^="ph_sec_from_"]') ||
                    pickFirstVal('#personHistoryBody .ph-comp-date[id^="ph_comp_from_"]');
                let t = pickFirstVal('#personHistoryBody .ph-sec-date[id^="ph_sec_to_"]') ||
                    pickFirstVal('#personHistoryBody .ph-comp-date[id^="ph_comp_to_"]');
                if (f) params.set('from_date', f);
                if (t) params.set('to_date', t);
            } else if (type === 'ledger' && window.currentLhParams) {
                params.set('tbl_ledger_id', window.currentLhParams.tbl_ledger_id || '');
                params.set('ledger_name', window.currentLhParams.ledger_name || '');
                let f = pickFirstVal('#ledgerHistoryBody .lh-led-date[id^="lh_led_from_"]') ||
                    pickFirstVal('#ledgerHistoryBody .lh-comp-date[id^="lh_comp_from_"]');
                let t = pickFirstVal('#ledgerHistoryBody .lh-led-date[id^="lh_led_to_"]') ||
                    pickFirstVal('#ledgerHistoryBody .lh-comp-date[id^="lh_comp_to_"]');
                if (f) params.set('from_date', f);
                if (t) params.set('to_date', t);
            } else if (type === 'hoa' && window.currentHoaParams) {
                params.set('head_of_account', window.currentHoaParams.head_of_account || '');
                let f = pickFirstVal('#hoaHistoryBody .hoa-led-date[id^="hoa_led_from_"]') ||
                    pickFirstVal('#hoaHistoryBody .hoa-comp-date[id^="hoa_comp_from_"]');
                let t = pickFirstVal('#hoaHistoryBody .hoa-led-date[id^="hoa_led_to_"]') ||
                    pickFirstVal('#hoaHistoryBody .hoa-comp-date[id^="hoa_comp_to_"]');
                if (f) params.set('from_date', f);
                if (t) params.set('to_date', t);
            }

            window.open(`/${portal}/debit_vouchers/print-history?` + params.toString(), '_blank');
        };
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
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            padding: 12px 10px;
            white-space: nowrap;
        }

        .table tbody td {
            font-size: 13.5px;
            color: #1e293b;
            padding: 11px 10px;
            border-bottom: 1px solid #f1f5f9;
        }

        div.dataTables_length select {
            width: 70px;
            display: inline-block;
        }
    </style>
@endpush
