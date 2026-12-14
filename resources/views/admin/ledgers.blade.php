@extends('layout.app')

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <style>
        /* Modern Clean Palette & Layout */
        .ledger-page-wrap {
            color: #1e293b;
        }

        .ledger-header-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 22px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            margin-bottom: 18px;
        }

        .ledger-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--sidebar-bg, #0f172a);
            letter-spacing: -0.01em;
        }

        .ledger-subtitle {
            font-size: 0.82rem;
            color: #64748b;
        }

        /* Action Buttons - Cohesive & Calm */
        .action-btn-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }

        .btn-ledger {
            font-size: 0.82rem;
            font-weight: 600;
            padding: 8px 14px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.18s ease;
            white-space: nowrap;
        }

        .btn-ledger-primary {
            background-color: var(--brand-primary, #2563eb);
            color: #fff;
            border: 1px solid transparent;
        }

        .btn-ledger-primary:hover {
            filter: brightness(0.92);
            color: #fff;
            transform: translateY(-1px);
        }

        /* Mobile Collapsible Child Ledger Cards (View Modal) */
        .view-child-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            margin-bottom: 8px;
            overflow: hidden;
        }

        .view-child-card-header {
            padding: 11px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            background: #f8fafc;
        }

        .view-child-card-body {
            padding: 10px 14px;
            border-top: 1px solid #f1f5f9;
            background: #ffffff;
            display: none;
        }

        .view-toggle-icon {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            background: #e2e8f0;
            color: #334155;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            flex-shrink: 0;
        }

        .btn-ledger-soft-teal {
            background-color: #f0fdfa;
            color: #0f766e;
            border: 1px solid #99f6e4;
        }

        .btn-ledger-soft-teal:hover {
            background-color: #0f766e;
            color: #fff;
            border-color: #0f766e;
        }

        .btn-ledger-soft-indigo {
            background-color: #eef2ff;
            color: #4338ca;
            border: 1px solid #c7d2fe;
        }

        .btn-ledger-soft-indigo:hover {
            background-color: #4338ca;
            color: #fff;
            border-color: #4338ca;
        }

        .btn-ledger-soft-amber {
            background-color: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .btn-ledger-soft-amber:hover {
            background-color: #d97706;
            color: #fff;
            border-color: #d97706;
        }

        /* Floating Bulk Action Bar */
        #bulkActions {
            display: none;
            position: fixed;
            bottom: 24px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1055;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(8px);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 50px;
            padding: 10px 18px;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.35);
            max-width: 95vw;
            width: max-content;
        }

        #bulkActions .btn {
            border-radius: 30px;
            font-size: 0.8rem;
            padding: 6px 14px;
            white-space: nowrap;
        }

        @media (max-width: 767.98px) {
            #bulkActions {
                bottom: 72px;
                /* Mobile bottom navigation bar ke upar */
                width: auto;
                max-width: 92vw;
                border-radius: 50px;
                padding: 8px 14px;
            }

            #bulkActions .btn {
                width: 38px;
                height: 38px;
                padding: 0;
                border-radius: 50%;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 0.9rem;
            }
        }

        /* Main Table Card */
        .ledger-table-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        .table-custom {
            margin-bottom: 0 !important;
        }

        .table-custom thead th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 13px 16px;
            border-bottom: 1px solid #e2e8f0 !important;
            border-top: none !important;
        }

        .table-custom tbody td {
            font-size: 13.5px;
            vertical-align: middle;
            padding: 13px 16px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
        }

        .table-custom tbody tr:hover {
            background-color: #f8fafc;
        }

        /* Soft Badges */
        .badge-code {
            background: #eff6ff;
            color: #1d4ed8;
            font-weight: 600;
            font-size: 12px;
            padding: 5px 10px;
            border-radius: 6px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        .badge-child-btn {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
            font-weight: 600;
            font-size: 12px;
            padding: 5px 11px;
            border-radius: 20px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s ease;
        }

        .badge-child-btn:hover {
            background: #e2e8f0;
            color: #0f172a;
            border-color: #94a3b8;
        }

        .status-pill {
            font-size: 11.5px;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .status-pill::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-active {
            background: #ecfdf5;
            color: #047857;
        }

        .status-active::before {
            background: #10b981;
        }

        .status-pending {
            background: #fffbeb;
            color: #b45309;
        }

        .status-pending::before {
            background: #f59e0b;
        }

        .status-inactive {
            background: #fef2f2;
            color: #b91c1c;
        }

        .status-inactive::before {
            background: #ef4444;
        }

        /* Icon Action Buttons in Table */
        .tbl-icon-btn {
            width: 32px;
            height: 32px;
            padding: 0;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #e2e8f0;
            background: #fff;
            transition: all 0.15s ease;
        }

        .tbl-icon-btn:hover {
            background: #f1f5f9;
            transform: translateY(-1px);
        }

        /* Mobile Cards */
        .mobile-item {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            padding: 15px;
            margin-bottom: 12px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }

        /* Modals Clean Styling */
        .modal-content {
            border-radius: 16px;
            overflow: hidden;
        }

        .modal-header {
            padding: 16px 22px;
        }

        .copy-parent-block {
            background: #f8fafc;
            border: 1px solid #e2e8f0 !important;
            border-radius: 10px !important;
            transition: border-color 0.15s ease;
        }

        .copy-parent-block:hover {
            border-color: #cbd5e1 !important;
        }

        /* DataTables Polish */
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 13px;
        }

        .dt-buttons .btn {
            border-radius: 8px !important;
            font-size: 12.5px;
            font-weight: 600;
            padding: 6px 12px;
        }

        /* Mobile Responsive Grid for Header Buttons */
        @media (max-width: 767.98px) {
            .ledger-header-card {
                padding: 14px 16px;
            }

            .action-btn-group {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
                width: 100%;
                margin-top: 12px;
            }

            .btn-ledger {
                width: 100%;
                padding: 9px 10px;
                font-size: 0.78rem;
            }
        }
    </style>

    <div class="container-fluid p-0 ledger-page-wrap">
        <!-- CLEAN RESPONSIVE HEADER -->
        <div class="ledger-header-card">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
                <div>
                    <h4 class="ledger-title mb-0">Ledger Management</h4>
                    <p class="ledger-subtitle mb-0">Manage Head of Accounts, child ledgers & cross-company copies</p>
                </div>

                <div class="action-btn-group">
                    <button type="button" class="btn btn-ledger btn-ledger-soft-teal secured-item"
                        data-permission="ledger_add_direct" onclick="openCopyModal('direct')">
                        <i class="fas fa-copy"></i> <span>Copy Direct</span>
                    </button>

                    <button type="button" class="btn btn-ledger btn-ledger-primary secured-item"
                        data-permission="ledger_add_direct" onclick="openModal('add')">
                        <i class="fas fa-plus-circle"></i> <span>Add Ledger</span>
                    </button>

                    <button type="button" class="btn btn-ledger btn-ledger-soft-indigo secured-item"
                        data-permission="ledger_add_request" onclick="openCopyModal('request')">
                        <i class="fas fa-copy"></i> <span>Copy Request</span>
                    </button>

                    <button type="button" class="btn btn-ledger btn-ledger-soft-amber secured-item"
                        data-permission="ledger_add_request" onclick="openModal('add')">
                        <i class="fas fa-hand-paper"></i> <span>Request Ledger</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- FLOATING BULK ACTION BAR -->
        <div id="bulkActions">
            <div class="d-flex align-items-center justify-content-between gap-3 bulk-inner">
                <span class="fw-semibold small text-white d-flex align-items-center gap-1 text-nowrap">
                    <i class="fas fa-check-circle text-info"></i>
                    <span id="selectedCountText">0</span>
                    <span class="d-none d-md-inline">Selected</span>
                </span>

                <div class="d-flex align-items-center gap-2 bulk-btn-group">
                    <button type="button" class="btn btn-sm btn-light fw-semibold" title="Select All"
                        onclick="selectAllCheckboxes()">
                        <i class="fas fa-check-double"></i>
                        <span class="d-none d-md-inline ms-1">Select All</span>
                    </button>

                    <button type="button" class="btn btn-sm btn-warning text-dark fw-semibold secured-item"
                        data-permission="ledger_delete" title="Delete Selected" onclick="deleteSelected()">
                        <i class="fas fa-trash"></i>
                        <span class="d-none d-md-inline ms-1">Delete Selected</span>
                    </button>

                    <button type="button" id="btnForceDeleteSelected" class="btn btn-sm btn-danger fw-semibold d-none"
                        title="Delete Permanently" onclick="forceDeleteSelected()">
                        <i class="fas fa-fire"></i>
                        <span class="d-none d-md-inline ms-1">Delete Permanently</span>
                    </button>
                </div>
            </div>
        </div>

        @php
            $printCompany = \App\Models\Company::find(1);
            $watermarkLogo =
                $printCompany && !empty($printCompany->company_logo)
                    ? asset($printCompany->company_logo)
                    : 'https://ui-avatars.com/api/?name=' .
                        urlencode($printCompany->company_name ?? 'AB') .
                        '&color=7F9CF5&background=EBF4FF';
        @endphp
        <div id="printHeaderContainer" class="d-none">
            <x-print-header :company="$printCompany" :branch="null" />
        </div>

        <!-- MOBILE SEARCH & EXPORT BAR -->
        <div class="d-flex d-md-none gap-2 mb-3">
            <div class="input-group shadow-sm">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                <input type="text" id="mobileSearch" class="form-control border-start-0 ps-0"
                    placeholder="Search ledgers or codes...">
            </div>
            <button type="button" class="btn btn-success shadow-sm secured-item px-3" data-permission="ledger_export"
                title="Export Excel" onclick="$('.buttons-excel').click()">
                <i class="fas fa-file-excel"></i>
            </button>
            <button type="button" class="btn btn-info text-white shadow-sm secured-item px-3"
                data-permission="ledger_print" title="Print" onclick="$('.buttons-print').click()">
                <i class="fas fa-print"></i>
            </button>
        </div>

        <!-- DESKTOP TABLE -->
        <div class="ledger-table-card mb-4 d-none d-md-block secured-item" data-permission="ledger_view">
            <div class="p-3 p-lg-4 table-responsive">
                <table id="ledgerTable" class="table table-custom w-100">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Ledger Code</th>
                            <th>Ledger Name (Head of Account)</th>
                            <th>Total Child Ledgers</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <!-- MOBILE CARDS -->
        <div id="mobileCardsContainer" class="d-block d-md-none secured-item" data-permission="ledger_view"></div>
    </div>

    <!-- ADD / EDIT MODAL -->
    <div class="modal fade" id="ledgerModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fw-bold" id="modalTitle" style="color: var(--sidebar-bg);">Manage Ledger (Head
                        of
                        Account)</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="ledgerForm">
                        <input type="hidden" id="edit_id">

                        <div class="row g-3 mb-4 border-bottom pb-4">
                            <!-- Company & Branch Selection -->
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-secondary">Select Company <span
                                        class="text-danger">*</span></label>
                                <select name="company_id" id="f_company_id" class="form-select" required>
                                    <option value="">-- Select Company --</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-secondary">Select Branch</label>
                                <select name="branch_id" id="f_branch_id" class="form-select">
                                    <option value="">Head Office (Whole Company)</option>
                                </select>
                            </div>

                            <!-- Phase Toggle -->
                            <div class="col-12 mt-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="addPhaseToggle"
                                        name="add_phase_toggle" value="1">
                                    <label class="form-check-label fw-semibold text-primary" for="addPhaseToggle">Enable
                                        Specific Phase</label>
                                </div>
                            </div>

                            <!-- Phase Search & Company Inputs -->
                            <div class="col-md-6 phase-section" style="display: none; position: relative;">
                                <label class="form-label small fw-bold text-secondary">Search Phase (Min 3 chars)</label>
                                <input type="text" id="phase_search_input" class="form-control"
                                    placeholder="Type to search phase..." autocomplete="off">
                                <ul id="phase_suggestions" class="list-group position-absolute w-100 shadow-sm"
                                    style="z-index: 1050; display: none; max-height: 200px; overflow-y: auto;"></ul>
                                <input type="hidden" name="phase_id" id="hidden_phase_id">
                            </div>

                            <div class="col-md-6 phase-section" style="display: none;">
                                <label class="form-label small fw-bold text-secondary">Phase Company</label>
                                <input type="text" id="company_display_input" class="form-control bg-light" readonly
                                    placeholder="Auto-filled">
                                <input type="hidden" id="hidden_company_id">
                            </div>

                            <div class="col-md-5">
                                <label class="form-label small fw-bold text-secondary">Head of Account Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="ledger_name" id="f_name_input" class="form-control"
                                    placeholder="e.g. Sales Account" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-secondary">Head of Account Code <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="ledger_code" id="f_code_input" class="form-control bg-light"
                                    required readonly>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-secondary">Status</label>
                                <select name="status" id="f_status_input" class="form-select">
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-secondary">Short Description (Head of
                                    Account)</label>
                                <input type="text" name="description" id="f_description_input"
                                    class="form-control form-control-sm"
                                    placeholder="e.g. Office kitchen, tea, snacks & staff food expenses">
                            </div>

                            <div class="col-md-6 d-none">
                                <label class="form-label small fw-bold text-secondary">From Date</label>
                                <input type="date" name="from_date" id="f_from_input" class="form-control">
                            </div>
                            <div class="col-md-6 d-none">
                                <label class="form-label small fw-bold text-secondary">To Date</label>
                                <input type="date" name="to_date" id="f_to_input" class="form-control">
                            </div>
                        </div>

                        <!-- DYNAMIC CHILD ROWS SECTION -->
                        <div class="mb-2 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold text-dark mb-0"><i class="fas fa-list-ul text-primary me-1"></i> Child
                                Ledgers</h6>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold"
                                onclick="addChildRow()">
                                <i class="fas fa-plus me-1"></i> Add Row
                            </button>
                        </div>
                        <div class="bg-light p-3 rounded-3 border">
                            <div id="childRowsContainer"></div>
                        </div>

                        <div class="col-12 text-end mt-4 pt-3 border-top">
                            <button type="button" class="btn btn-light border px-4 me-2"
                                data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn text-white px-4 shadow-sm fw-semibold"
                                style="background-color: var(--brand-primary);" id="saveBtn">Save Record</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- VIEW MODAL -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fw-bold" style="color: var(--sidebar-bg);"><i
                            class="fas fa-eye me-2 text-primary"></i> Head of Account Details</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <div
                                class="p-3 border rounded-3 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="small text-muted fw-semibold text-uppercase">Master Ledger Name</span>
                                    <p class="mb-0 fs-5 fw-bold text-dark" id="v_name"></p>
                                </div>
                                <div class="text-sm-end">
                                    <span class="small text-muted fw-semibold text-uppercase d-block">Ledger Code</span>
                                    <span class="badge-code fs-6" id="v_code"></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mt-2 mb-2">
                                <h6 class="fw-bold text-secondary mb-0">
                                    Child Ledgers <span class="badge bg-secondary-subtle text-dark ms-1"
                                        id="v_child_count">0</span>
                                </h6>
                                <button type="button" class="btn btn-sm btn-outline-secondary d-md-none py-0 px-2"
                                    id="btnToggleAllViewCards" style="font-size: 11.5px;">
                                    Expand All
                                </button>
                            </div>

                            <!-- Desktop Table View -->
                            <div class="table-responsive border rounded-3 d-none d-md-block">
                                <table class="table table-sm table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3 py-2">Ledger Name</th>
                                            <th class="py-2">Ledger Code</th>
                                            <th class="py-2">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="v_child_list"></tbody>
                                </table>
                            </div>

                            <!-- Mobile Collapsible Cards View -->
                            <div id="v_child_cards" class="d-block d-md-none"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- COPY LEDGER MODAL -->
    <div class="modal fade" id="copyLedgerModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fw-bold" id="copyModalTitle" style="color: var(--sidebar-bg);">
                        <i class="fas fa-copy me-2 text-primary"></i> Copy Ledgers
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" id="copy_mode" value="direct">

                    <!-- Source & Destination Selection -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-light h-100">
                                <h6 class="fw-bold text-primary mb-3"><i class="fas fa-file-export me-1"></i> Copy From
                                    (Source)</h6>
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-bold text-secondary">Select Company <span
                                                class="text-danger">*</span></label>
                                        <select id="copy_from_company" class="form-select form-select-sm">
                                            <option value="">-- Select Company --</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-bold text-secondary">Select Branch</label>
                                        <select id="copy_from_branch" class="form-select form-select-sm">
                                            <option value="">Head Office</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-light h-100">
                                <h6 class="fw-bold text-success mb-3"><i class="fas fa-file-import me-1"></i> Paste Into
                                    (Destination)</h6>
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-bold text-secondary">Select Company <span
                                                class="text-danger">*</span></label>
                                        <select id="copy_to_company" class="form-select form-select-sm">
                                            <option value="">-- Select Company --</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-bold text-secondary">Select Branch</label>
                                        <select id="copy_to_branch" class="form-select form-select-sm">
                                            <option value="">Head Office (Whole Company)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Optional Override: Applicable For (Child Ledgers) -->
                    <div class="row g-3 mb-3">
                        <div class="col-12">
                            <div class="p-3 border rounded-3 bg-light">
                                <label class="form-label small fw-bold text-secondary mb-1">
                                    Override "Ledger is For" for Copied Child Ledgers <span
                                        class="text-muted fw-normal">(Optional — leave blank to keep each child ledger's
                                        original setting)</span>
                                </label>
                                <select id="copy_applicable_for" class="form-select select2-multi-copy"
                                    multiple="multiple" style="width: 100%;">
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
                    </div>

                    <!-- Tree Controls -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="copySelectAll">
                            <label class="form-check-label fw-bold text-dark small" for="copySelectAll">
                                Select All Head of Accounts & Child Ledgers
                            </label>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnExpandAll"><i
                                    class="fas fa-plus-square me-1"></i> Expand All</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCollapseAll"><i
                                    class="fas fa-minus-square me-1"></i> Collapse All</button>
                        </div>
                    </div>

                    <!-- Head of Accounts & Child Ledgers Tree -->
                    <div id="copyLedgersTreeContainer" class="border rounded-3 p-3 bg-white"
                        style="min-height: 220px; max-height: 360px; overflow-y: auto;">
                        <p class="text-center text-muted my-5">Select a Source Company to load Head of Accounts & Child
                            Ledgers.</p>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn text-white px-4 fw-semibold shadow-sm"
                        style="background-color: var(--brand-primary);" id="btnCopyLedgersSubmit">
                        <i class="fas fa-copy me-1"></i> Copy Ledgers
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MOVE CHILD LEDGER MODAL -->
    <div class="modal fade" id="moveChildModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fw-bold" style="color: var(--sidebar-bg);">
                        <i class="fas fa-exchange-alt me-2 text-primary"></i> Move Child Ledger
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" id="move_child_id">
                    <input type="hidden" id="move_current_parent_id">

                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <small class="text-muted d-block">Moving Child Ledger</small>
                        <strong class="text-dark d-block" id="move_child_name"></strong>
                        <small class="text-secondary">From: <span id="move_from_parent_name"
                                class="fw-semibold"></span></small>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold text-secondary">Select Target Head of Account <span
                                class="text-danger">*</span></label>
                        <select id="move_target_head_id" class="form-select" style="width: 100%;">
                            <option value="">-- Select Target Head of Account --</option>
                        </select>
                        <small class="text-muted d-block mt-1">
                            <i class="fas fa-shield-alt text-success me-1"></i> All existing vouchers linked to this ledger
                            will stay intact and auto-sync.
                        </small>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary px-4 fw-semibold" id="btnConfirmMoveChild">
                        <i class="fas fa-exchange-alt me-1"></i> Move Ledger
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            let mode = 'add';
            let childCounter = 1;
            let canMoveChild = false;
            // Select2 Init for Copy Modal Override
            $('#copy_applicable_for').select2({
                dropdownParent: $('#copyLedgerModal'),
                placeholder: 'Leave blank to keep original, or select to override...',
                allowClear: true,
                width: '100%'
            });

            // =========================================================================
            // CHILD LEDGER MULTI-SELECT QUICK ACTIONS (Select All | Remove All | Same for Rest)
            // =========================================================================
            $(document).on('click', '.child-btn-select-all', function() {
                let $select = $(this).closest('.child-row').find('.c-applicable-for');
                let allVals = $select.find('option').map(function() {
                    return $(this).val();
                }).get();
                $select.val(allVals).trigger('change');
            });

            $(document).on('click', '.child-btn-remove-all', function() {
                let $select = $(this).closest('.child-row').find('.c-applicable-for');
                $select.val(null).trigger('change');
            });

            $(document).on('click', '.child-btn-same-rest', function() {
                let $currentRow = $(this).closest('.child-row');
                let currentVals = $currentRow.find('.c-applicable-for').val() || [];
                let $nextRows = $currentRow.nextAll('.child-row');

                if ($nextRows.length === 0) {
                    return Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'info',
                        title: 'Iske neeche koi aur child ledger row nahi hai.',
                        showConfirmButton: false,
                        timer: 2000
                    });
                }

                $nextRows.each(function() {
                    $(this).find('.c-applicable-for').val(currentVals).trigger('change');
                });

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: `Neeche ke ${$nextRows.length} child ledger(s) me same selection apply ho gaya!`,
                    showConfirmButton: false,
                    timer: 2000
                });
            });

            function syncBulkBar() {
                let checkedCount = $('.row-checkbox:visible:checked').length;
                $('#selectedCountText').text(checkedCount);
                if (checkedCount > 0) {
                    $('#bulkActions').fadeIn(150);
                } else {
                    $('#bulkActions').fadeOut(150);
                }
            }

            window.forceDeleteSelected = function() {
                let ids = [];
                $('.row-checkbox:visible:checked').each(function() {
                    if (!ids.includes($(this).val())) {
                        ids.push($(this).val());
                    }
                });

                if (ids.length === 0) return Swal.fire('Oops', "Please select at least one item.", 'info');

                Swal.fire({
                    title: `Permanently Delete ${ids.length} Records?`,
                    text: "Warning: This will permanently erase these Head of Accounts & all their Child Ledgers from the database. This CANNOT be undone!",
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    confirmButtonText: 'Yes, Delete Permanently!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('/api/v1/ledgers/bulk-force-delete', {
                            ids: ids,
                            _method: 'POST'
                        }, function(res) {
                            Swal.fire('Permanently Deleted', res.message, 'success');
                            $('#bulkActions').fadeOut(150);
                            table.ajax.reload(null, false);
                        }).fail(function(err) {
                            Swal.fire('Error', (err.responseJSON && err.responseJSON.message) ||
                                "Unauthorized!", 'error');
                        });
                    }
                });
            };

            $(document).on('change', '.row-checkbox', function() {
                syncBulkBar();
            });

            // Toggle Logic
            $('#addPhaseToggle').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.phase-section').fadeIn();
                } else {
                    $('.phase-section').fadeOut();
                    $('#phase_search_input, #company_display_input, #hidden_phase_id, #hidden_company_id')
                        .val('');
                }
            });

            // Phase Search AJAX
            let searchTimeout;
            $('#phase_search_input').on('keyup', function() {
                let query = $(this).val();
                let suggestionsBox = $('#phase_suggestions');

                clearTimeout(searchTimeout);

                if (query.length >= 3) {
                    searchTimeout = setTimeout(function() {
                        $.get('/api/v1/phases/search-dynamic-list?q=' + query, function(res) {
                            suggestionsBox.empty();
                            if (res.length > 0) {
                                res.forEach(item => {
                                    suggestionsBox.append(`
                                        <li class="list-group-item list-group-item-action cursor-pointer phase-option"
                                            data-id="${item.id}"
                                            data-name="${item.name}"
                                            data-company-id="${item.company_id}"
                                            data-company-name="${item.company_name}">
                                            <strong>${item.name}</strong> <br>
                                            <small class="text-muted">(${item.company_name})</small>
                                        </li>
                                    `);
                                });
                                suggestionsBox.show();
                            } else {
                                suggestionsBox.html(
                                    '<li class="list-group-item text-danger">No phases found</li>'
                                ).show();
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
                $('#hidden_company_id').val($(this).data('company-id'));
                $('#phase_suggestions').hide();
            });

            $(document).on('click', function(e) {
                if (!$(e.target).closest('.phase-section').length) {
                    $('#phase_suggestions').hide();
                }
            });

            // DataTables Setup
            let table = $('#ledgerTable').DataTable({
                language: {
                    infoFiltered: ""
                },
                ajax: {
                    url: '/api/v1/ledgers',
                    dataSrc: function(json) {
                        canMoveChild = !!json.can_force_delete;
                        if (json.can_force_delete) {
                            $('#btnForceDeleteSelected').removeClass('d-none');
                        } else {
                            $('#btnForceDeleteSelected').addClass('d-none');
                        }
                        renderMobileCards(json.data);
                        return json.data;
                    }
                },
                dom: '<"row align-items-center mb-3"<"col-md-6"B><"col-md-6"f>>rt<"row align-items-center mt-3"<"col-md-6"i><"col-md-6"p>>',
                buttons: [{
                        extend: 'excelHtml5',
                        text: '<i class="fas fa-file-excel me-1"></i> Export Excel',
                        className: 'btn btn-outline-success btn-sm secured-item',
                        attr: {
                            'data-permission': 'ledger_export'
                        },
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4],
                            format: {
                                header: function(data, column) {
                                    if (column === 0) return 'SL No.';
                                    if (column === 3) return 'Child Ledgers';
                                    return data.replace(/<[^>]*>?/gm, '').trim();
                                },
                                body: function(data, row, column, node) {
                                    if (column === 0) return row + 1;
                                    if (column === 3) {
                                        let rowData = table.row($(node).closest('tr')).data();
                                        let children = (rowData && rowData.child_ledgers) ? rowData
                                            .child_ledgers : [];
                                        if (children.length === 0) return '0 Ledgers';
                                        return children.map((c, idx) =>
                                            `${idx + 1}. ${c.ledger_name}`).join('\n');
                                    }
                                    return $(node).text().trim();
                                }
                            }
                        }
                    },
                    {
                        extend: 'print',
                        text: '<i class="fas fa-print me-1"></i> Print',
                        className: 'btn btn-outline-secondary btn-sm secured-item ms-2',
                        attr: {
                            'data-permission': 'ledger_print'
                        },
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4],
                            stripHtml: false,
                            format: {
                                header: function(data, column) {
                                    if (column === 0) return 'SL No.';
                                    if (column === 3) return 'Child Ledgers';
                                    return data.replace(/<[^>]*>?/gm, '').trim();
                                },
                                body: function(data, row, column, node) {
                                    if (column === 0) return row + 1;
                                    if (column === 3) {
                                        let rowData = table.row($(node).closest('tr')).data();
                                        let children = (rowData && rowData.child_ledgers) ? rowData
                                            .child_ledgers : [];
                                        if (children.length === 0)
                                            return '<span style="color:#666;">0 Ledgers</span>';
                                        let listHtml = children.map((c, idx) =>
                                            `<div>${idx + 1}. ${c.ledger_name}</div>`).join('');
                                        return `<div style="line-height: 1.4;">${listHtml}</div>`;
                                    }
                                    return $(node).text().trim();
                                }
                            }
                        },
                        customize: function(win) {
                            $(win.document.body).find('h1').first().remove();

                            // Print color & transparency force karein
                            $(win.document.head).append(`
                                <style>
                                    @media print {
                                        body {
                                            -webkit-print-color-adjust: exact !important;
                                            print-color-adjust: exact !important;
                                        }
                                        table, th, td {
                                            background-color: transparent !important;
                                        }
                                    }
                                    .print-watermark {
                                        position: fixed;
                                        top: 50%;
                                        left: 50%;
                                        transform: translate(-50%, -50%);
                                        opacity: 0.08;
                                        z-index: 9999;
                                        pointer-events: none;
                                    }
                                </style>
                            `);

                            let printHeader = $('#printHeaderContainer').html();
                            $(win.document.body).prepend(printHeader);

                            let watermark = '<div class="print-watermark">' +
                                '<img src="{{ $watermarkLogo }}" style="width: 350px; max-width: 75vw;">' +
                                '</div>';
                            $(win.document.body).append(watermark);

                            $(win.document.body).find('table')
                                .removeClass('table-hover')
                                .addClass('table-bordered')
                                .css({
                                    'font-size': '12px',
                                    'margin-top': '15px',
                                    'width': '100%',
                                    'border-collapse': 'collapse',
                                    'position': 'relative',
                                    'z-index': '1',
                                    'background': 'transparent'
                                });

                            $(win.document.body).find('table th, table td').css({
                                'border': '1px solid #000',
                                'padding': '8px',
                                'vertical-align': 'top',
                                'background': 'transparent'
                            });
                        }
                    }
                ],
                columns: [{
                        data: 'id',
                        orderable: false,
                        render: d =>
                            `<input type="checkbox" class="form-check-input row-checkbox" value="${d}">`
                    },
                    {
                        data: 'ledger_code',
                        render: d => `<span class="badge-code">${d}</span>`
                    },
                    {
                        data: 'ledger_name',
                        render: d => `<span class="fw-semibold text-dark">${d}</span>`
                    },
                    {
                        data: 'child_ledger_count',
                        render: (d, t, row) =>
                            `<span class="badge-child-btn" title="Click to view child ledgers" onclick="openViewModal(${row.id})"><i class="fas fa-layer-group text-primary"></i> ${d} Ledgers</span>`
                    },
                    {
                        data: 'status',
                        render: d => {
                            if (d === 'Active')
                                return `<span class="status-pill status-active">Active</span>`;
                            if (d === 'Pending')
                                return `<span class="status-pill status-pending">Pending</span>`;
                            return `<span class="status-pill status-inactive">Inactive</span>`;
                        }
                    },
                    {
                        data: 'id',
                        orderable: false,
                        className: 'text-end text-nowrap',
                        render: (d) => `
                            <div class="d-flex justify-content-end flex-nowrap gap-1">
                                <button class="tbl-icon-btn text-info secured-item" data-permission="ledger_view" title="View" onclick="openViewModal(${d})"><i class="fas fa-eye"></i></button>
                                <button class="tbl-icon-btn text-success secured-item" data-permission="ledger_appr" title="Approve" onclick="updateStatus(${d}, 'approve')"><i class="fas fa-check"></i></button>
                                <button class="tbl-icon-btn text-danger secured-item" data-permission="ledger_rej" title="Reject" onclick="updateStatus(${d}, 'reject')"><i class="fas fa-times"></i></button>
                                <button class="tbl-icon-btn text-primary secured-item" data-permission="ledger_edit" title="Edit" onclick="openModal('edit', ${d})"><i class="fas fa-pen"></i></button>
                            </div>`
                    }
                ],
                drawCallback: function() {
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();
                }
            });

            function renderMobileCards(data) {
                let html = '';
                data.forEach(item => {
                    let stBadge = '';
                    if (item.status === 'Active') stBadge =
                        `<span class="status-pill status-active">Active</span>`;
                    else if (item.status === 'Pending') stBadge =
                        `<span class="status-pill status-pending">Pending</span>`;
                    else stBadge = `<span class="status-pill status-inactive">Inactive</span>`;

                    html += `
                    <div class="mobile-item ledger-card">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="d-flex align-items-start gap-2">
                                <input type="checkbox" class="form-check-input row-checkbox mt-1" value="${item.id}">
                                <div>
                                    <h6 class="fw-bold text-dark mb-1" style="font-size: 0.92rem;">${item.ledger_name}</h6>
                                    <span class="badge-code">${item.ledger_code}</span>
                                </div>
                            </div>
                            ${stBadge}
                        </div>
                        <div class="mt-2 mb-3">
                            <span class="badge-child-btn" title="Click to view child ledgers" onclick="openViewModal(${item.id})">
                                <i class="fas fa-layer-group text-primary"></i> ${item.child_ledger_count} Ledgers
                            </span>
                        </div>
                        <div class="pt-2 border-top d-flex gap-2">
                            <button class="btn btn-sm btn-light border text-info fw-semibold flex-fill secured-item" data-permission="ledger_view" onclick="openViewModal(${item.id})"><i class="fas fa-eye me-1"></i> View</button>
                            <button class="btn btn-sm btn-light border text-success fw-semibold secured-item px-3" data-permission="ledger_appr" onclick="updateStatus(${item.id}, 'approve')"><i class="fas fa-check"></i></button>
                            <button class="btn btn-sm btn-light border text-danger fw-semibold secured-item px-3" data-permission="ledger_rej" onclick="updateStatus(${item.id}, 'reject')"><i class="fas fa-times"></i></button>
                            <button class="btn btn-sm btn-light border text-primary fw-semibold flex-fill secured-item" data-permission="ledger_edit" onclick="openModal('edit', ${item.id})"><i class="fas fa-pen me-1"></i> Edit</button>
                        </div>
                    </div>`;
                });
                $('#mobileCardsContainer').html(html ||
                    '<p class="text-center text-muted py-4">No Ledgers found.</p>');
                if (typeof window.applyPermissions === 'function') window.applyPermissions();
            }

            $('#mobileSearch').on('keyup', function() {
                let value = $(this).val().toLowerCase();
                $(".ledger-card").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            // DYNAMIC CHILD ROWS LOGIC (WITH PER-CHILD MULTI-SELECT + QUICK ACTIONS)
            window.addChildRow = function(id = '', name = '', code = '', status = 'active', applicableFor = [],
                description = '') {
                let parentCode = $('#f_code_input').val();
                let displayCode = code ? code : `${parentCode}-${childCounter}`;
                childCounter++;

                let statusSelect = `
                    <select class="form-select form-select-sm c-status">
                        <option value="active" ${status.toLowerCase() === 'active' ? 'selected' : ''}>Active</option>
                        <option value="inactive" ${status.toLowerCase() === 'inactive' ? 'selected' : ''}>Inactive</option>
                        <option value="pending" ${status.toLowerCase() === 'pending' ? 'selected' : ''}>Pending</option>
                    </select>`;

                let rowHtml = `
                    <div class="p-2 border rounded-3 mb-2 child-row bg-white">
                        <div class="row g-2 align-items-center">
                            <input type="hidden" class="c-id" value="${id}">
                            <div class="col-12 col-md-5">
                                <input type="text" class="form-control form-control-sm c-name" placeholder="Child Ledger Name" value="${name}" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <input type="text" class="form-control form-control-sm text-uppercase c-code bg-light" placeholder="CODE" value="${displayCode}" required readonly>
                            </div>
                            <div class="col-4 col-md-3">${statusSelect}</div>
                            <div class="col-2 col-md-1 text-end">
                                <button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="$(this).closest('.child-row').remove()"><i class="fas fa-trash-alt"></i></button>
                            </div>
                            <div class="col-12 mt-1">
                                <input type="text" class="form-control form-control-sm c-description" placeholder="Short description (optional) — e.g. Used for daily tea & snacks bills" value="${description || ''}">
                            </div>
                            <div class="col-12 mt-2">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                                    <small class="text-muted fw-semibold" style="font-size: 11.5px;">This Ledger is For</small>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold text-primary child-btn-select-all" style="font-size: 11px;">Select All</button>
                                        <span class="text-muted" style="font-size: 11px;">|</span>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold text-danger child-btn-remove-all" style="font-size: 11px;">Remove All</button>
                                        <span class="text-muted" style="font-size: 11px;">|</span>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold text-success child-btn-same-rest" style="font-size: 11px;">Same for Rest</button>
                                    </div>
                                </div>
                                <select class="form-select form-select-sm c-applicable-for" multiple="multiple" style="width: 100%;">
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
                $('#childRowsContainer').append($row);

                let $select = $row.find('.c-applicable-for');
                $select.select2({
                    dropdownParent: $('#ledgerModal'),
                    placeholder: 'This Ledger is for (e.g. Employee, Vendors...)',
                    allowClear: true,
                    width: '100%'
                });

                if (Array.isArray(applicableFor) && applicableFor.length > 0) {
                    $select.val(applicableFor).trigger('change');
                }
            };

            function loadFormBranches(companyId, selectedBranchId = '') {
                $('#f_branch_id').html('<option value="">Head Office (Whole Company)</option>');
                if (!companyId) return;

                $.get('/api/v1/ledgers/copy-branches', {
                    company_id: companyId
                }, function(res) {
                    let opts = '<option value="">Head Office (Whole Company)</option>';
                    if (res.data && res.data.length > 0) {
                        res.data.forEach(b => {
                            let sel = String(b.id) === String(selectedBranchId) ? 'selected' : '';
                            opts += `<option value="${b.id}" ${sel}>${b.branch_name}</option>`;
                        });
                    }
                    $('#f_branch_id').html(opts);
                });
            }

            // Company change hone par Branch load + Add mode me dynamic ledger_code update
            $('#f_company_id').on('change', function() {
                let companyId = $(this).val();
                loadFormBranches(companyId, '');

                if (mode === 'add') {
                    if (!companyId) {
                        $('#f_code_input').val('');
                        return;
                    }
                    $.get('/api/v1/ledgers/generate-code', {
                        company_id: companyId
                    }, function(res) {
                        $('#f_code_input').val(res.code);
                        // Existing child preview codes ko bhi naye company prefix se sync karein
                        let seq = 1;
                        $('#childRowsContainer .child-row').each(function() {
                            $(this).find('.c-code').val(`${res.code}-${seq}`);
                            seq++;
                        });
                        childCounter = seq;
                    });
                }
            });

            window.openModal = function(type, id = null) {
                mode = type;
                $('#ledgerForm')[0].reset();
                $('#modalTitle').text(type === 'add' ? 'Add Head of Account' : 'Edit Head of Account');
                $('#edit_id').val('');

                $('#addPhaseToggle').prop('checked', false).trigger('change');
                $('#hidden_phase_id, #hidden_company_id, #company_display_input, #f_code_input').val('');
                $('#f_company_id').html('<option value="">Loading...</option>');
                $('#f_branch_id').html('<option value="">Head Office (Whole Company)</option>');
                $('#childRowsContainer').empty();

                // Active companies load karein
                $.get('/api/v1/ledgers/copy-companies', function(compRes) {
                    let opts = '<option value="">-- Select Company --</option>';
                    if (compRes.data && compRes.data.length > 0) {
                        compRes.data.forEach(c => {
                            opts +=
                                `<option value="${c.id}">${c.company_name} (${c.company_code})</option>`;
                        });
                    }
                    $('#f_company_id').html(opts);

                    if (type === 'add') {
                        childCounter = 1;
                        addChildRow();
                    } else if (type === 'edit') {
                        $.get(`/api/v1/ledgers/${id}`, function(res) {
                            let d = res.data;
                            $('#edit_id').val(d.id);
                            $('#f_name_input').val(d.ledger_name);
                            $('#f_code_input').val(d.ledger_code);
                            $('#f_status_input').val(d.status);
                            $('#f_description_input').val(d.description || '');

                            // Saved Company & Branch pre-select karein
                            if (d.company_id) {
                                $('#f_company_id').val(d.company_id);
                                loadFormBranches(d.company_id, d.branch_id || '');
                            }

                            if (d.phase_id) {
                                $('#addPhaseToggle').prop('checked', true).trigger('change');
                                $('#hidden_phase_id').val(d.phase_id);
                                $('#hidden_company_id').val(d.company_id);

                                if (d.phase) $('#phase_search_input').val(d.phase.phase_name);
                                if (d.company) $('#company_display_input').val(d.company
                                    .company_name);
                            }

                            let maxSeq = 0;
                            if (d.child_ledgers && d.child_ledgers.length > 0) {
                                d.child_ledgers.forEach(c => {
                                    let m = (c.ledger_code || '').match(/-(\d+)$/);
                                    if (m) maxSeq = Math.max(maxSeq, parseInt(m[1],
                                        10));
                                    addChildRow(c.id, c.ledger_name, c.ledger_code, c
                                        .status, c.applicable_for || [], c
                                        .description || '');
                                });
                                childCounter = maxSeq + 1;
                            } else {
                                childCounter = 1;
                                addChildRow();
                            }
                        });
                    }
                });

                $('#ledgerModal').modal('show');
            };

            window.openViewModal = function(id) {
                $.get(`/api/v1/ledgers/${id}`, function(res) {
                    let d = res.data;
                    $('#v_code').text(d.ledger_code);
                    $('#v_name').text(d.ledger_name);

                    let children = d.child_ledgers || [];
                    $('#v_child_count').text(children.length);
                    $('#btnToggleAllViewCards').text('Expand All').data('expanded', false).toggle(
                        children.length > 0);

                    let tbody = '';
                    let cardsHtml = '';

                    if (children.length > 0) {
                        children.forEach((c, idx) => {
                            let stClass = c.status.toLowerCase() === 'active' ?
                                'status-active' :
                                (c.status.toLowerCase() === 'pending' ? 'status-pending' :
                                    'status-inactive');

                            let safeChildName = (c.ledger_name || '').replace(/'/g, "\\'");
                            let safeParentName = (d.ledger_name || '').replace(/'/g, "\\'");

                            let moveBtn = canMoveChild ?
                                `<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 ms-2" title="Move to another Head of Account" onclick="openMoveChildModal(${c.id}, '${safeChildName}', ${d.id}, '${safeParentName}')"><i class="fas fa-exchange-alt"></i> Move</button>` :
                                '';

                            let mobileMoveBtn = canMoveChild ?
                                `<div class="mt-2 pt-2 border-top text-end">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3" onclick="openMoveChildModal(${c.id}, '${safeChildName}', ${d.id}, '${safeParentName}')">
                                            <i class="fas fa-exchange-alt me-1"></i> Move Ledger
                                        </button>
                                   </div>` :
                                '';

                            // Desktop Row
                            tbody += `<tr>
                                <td class="ps-3 fw-medium">${c.ledger_name}</td>
                                <td><span class="badge-code">${c.ledger_code}</span></td>
                                <td><span class="status-pill ${stClass}">${c.status.toUpperCase()}</span> ${moveBtn}</td>
                            </tr>`;

                            // Mobile Collapsible Card
                            cardsHtml += `
                                <div class="view-child-card">
                                    <div class="view-child-card-header" onclick="toggleViewChildCard(this)">
                                        <span class="fw-semibold text-dark small">${idx + 1}. ${c.ledger_name}</span>
                                        <span class="view-toggle-icon"><i class="fas fa-plus"></i></span>
                                    </div>
                                    <div class="view-child-card-body">
                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <div>
                                                <small class="text-muted d-block" style="font-size: 11px;">Ledger Code</small>
                                                <span class="badge-code">${c.ledger_code}</span>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted d-block" style="font-size: 11px;">Status</small>
                                                <span class="status-pill ${stClass}">${c.status.toUpperCase()}</span>
                                            </div>
                                        </div>
                                        ${mobileMoveBtn}
                                    </div>
                                </div>`;
                        });
                    } else {
                        tbody =
                            '<tr><td colspan="3" class="text-center text-muted py-3">No child ledgers available</td></tr>';
                        cardsHtml =
                            '<p class="text-center text-muted small py-3 mb-0 border rounded-3 bg-light">No child ledgers available</p>';
                    }

                    $('#v_child_list').html(tbody);
                    $('#v_child_cards').html(cardsHtml);
                    $('#viewModal').modal('show');
                }).fail(function() {
                    Swal.fire('Error', 'Failed to fetch ledger details.', 'error');
                });
            };

            window.toggleViewChildCard = function(headerEl) {
                let body = $(headerEl).next('.view-child-card-body');
                let icon = $(headerEl).find('.view-toggle-icon i');
                if (body.is(':visible')) {
                    body.slideUp(150);
                    icon.removeClass('fa-minus').addClass('fa-plus');
                } else {
                    body.slideDown(150);
                    icon.removeClass('fa-plus').addClass('fa-minus');
                }
            };

            $('#btnToggleAllViewCards').on('click', function() {
                let isExpanded = $(this).data('expanded');
                if (isExpanded) {
                    $('#v_child_cards .view-child-card-body').slideUp(150);
                    $('#v_child_cards .view-toggle-icon i').removeClass('fa-minus').addClass('fa-plus');
                    $(this).text('Expand All').data('expanded', false);
                } else {
                    $('#v_child_cards .view-child-card-body').slideDown(150);
                    $('#v_child_cards .view-toggle-icon i').removeClass('fa-plus').addClass('fa-minus');
                    $(this).text('Collapse All').data('expanded', true);
                }
            });

            $('#ledgerForm').submit(function(e) {
                e.preventDefault();

                let childLedgersList = [];
                $('.child-row').each(function() {
                    let cName = $(this).find('.c-name').val().trim(),
                        cCode = $(this).find('.c-code').val().trim(),
                        cStatus = $(this).find('.c-status').val(),
                        cId = $(this).find('.c-id').val(),
                        cApplicable = $(this).find('.c-applicable-for').val() || [];
                    cDesc = $(this).find('.c-description').val().trim();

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

                let formData = $(this).serializeArray();
                formData.push({
                    name: 'child_ledgers',
                    value: JSON.stringify(childLedgersList)
                });

                let id = $('#edit_id').val();
                let url = mode === 'add' ? '/api/v1/ledgers' : `/api/v1/ledgers/${id}`;
                let type = mode === 'add' ? 'POST' : 'PUT';
                if (mode === 'edit') formData.push({
                    name: '_method',
                    value: 'PUT'
                });

                let btn = $('#saveBtn');
                btn.prop('disabled', true).text('Saving...');

                $.ajax({
                    url: url,
                    type: type,
                    data: formData,
                    success: function(res) {
                        Swal.fire('Success', res.message, 'success');
                        $('#ledgerModal').modal('hide');
                        table.ajax.reload(null, false);
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON.message || "Error occurred",
                            'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).text('Save Record');
                    }
                });
            });

            window.updateStatus = function(id, action) {
                Swal.fire({
                    title: `Are you sure?`,
                    text: `You want to ${action} this ledger master!`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: `Yes, ${action} it!`
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post(`/api/v1/ledgers/${id}/status`, {
                            action: action,
                            _method: 'POST'
                        }, function(res) {
                            Swal.fire('Done!', res.message, 'success');
                            table.ajax.reload(null, false);
                        }).fail(function(err) {
                            Swal.fire('Error', err.responseJSON.message || "Unauthorized!",
                                'error');
                        });
                    }
                });
            };

            window.selectAllCheckboxes = function() {
                let visibleCbs = $('.row-checkbox:visible');
                let allChecked = visibleCbs.length > 0 && visibleCbs.length === visibleCbs.filter(':checked')
                    .length;
                visibleCbs.prop('checked', !allChecked);
                syncBulkBar();
            };

            window.deleteSelected = function() {
                let ids = [];
                $('.row-checkbox:checked').each(function() {
                    if (!ids.includes($(this).val())) {
                        ids.push($(this).val());
                    }
                });

                if (ids.length === 0) return Swal.fire('Oops', "Please select at least one item.", 'info');

                Swal.fire({
                    title: `Delete ${ids.length} Records?`,
                    text: "This action cannot be undone!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, Delete!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('/api/v1/ledgers/bulk-delete', {
                            ids: ids,
                            _method: 'POST'
                        }, function(res) {
                            Swal.fire('Deleted', res.message, 'success');
                            $('#bulkActions').hide();
                            table.ajax.reload(null, false);
                        });
                    }
                });
            };

            // =========================================================================
            // COPY LEDGER MODAL LOGIC
            // =========================================================================
            window.openCopyModal = function(copyMode) {
                $('#copy_mode').val(copyMode);
                let titleHtml = copyMode === 'direct' ?
                    '<i class="fas fa-copy me-2 text-success"></i> Copy Ledger Direct' :
                    '<i class="fas fa-copy me-2 text-warning"></i> Copy Ledger Request (Pending Approval)';
                $('#copyModalTitle').html(titleHtml);

                $('#copy_from_company, #copy_to_company').html('<option value="">Loading...</option>');
                $('#copy_from_branch').html('<option value="">Head Office</option>');
                $('#copy_to_branch').html('<option value="">Head Office (Whole Company)</option>');
                $('#copy_applicable_for').val(null).trigger('change');
                $('#copySelectAll').prop('checked', false);
                $('#copyLedgersTreeContainer').html(
                    '<p class="text-center text-muted my-5">Select a Source Company to load Head of Accounts & Child Ledgers.</p>'
                );

                $.get('/api/v1/ledgers/copy-companies', function(res) {
                    let opts = '<option value="">-- Select Company --</option>';
                    if (res.data && res.data.length > 0) {
                        res.data.forEach(c => {
                            opts +=
                                `<option value="${c.id}">${c.company_name} (${c.company_code})</option>`;
                        });
                    }
                    $('#copy_from_company, #copy_to_company').html(opts);
                });

                $('#copyLedgerModal').modal('show');
            };

            $('#copy_from_company').on('change', function() {
                let companyId = $(this).val();
                $('#copy_from_branch').html('<option value="">Head Office</option>');

                if (!companyId) {
                    $('#copyLedgersTreeContainer').html(
                        '<p class="text-center text-muted my-5">Select a Source Company to load Head of Accounts & Child Ledgers.</p>'
                    );
                    return;
                }

                $.get('/api/v1/ledgers/copy-branches', {
                    company_id: companyId
                }, function(res) {
                    let opts = '<option value="">Head Office</option>';
                    if (res.data && res.data.length > 0) {
                        res.data.forEach(b => {
                            opts += `<option value="${b.id}">${b.branch_name}</option>`;
                        });
                    }
                    $('#copy_from_branch').html(opts);
                });

                fetchCopySourceLedgers();
            });

            $('#copy_from_branch').on('change', function() {
                if ($('#copy_from_company').val()) {
                    fetchCopySourceLedgers();
                }
            });

            $('#copy_to_company').on('change', function() {
                let companyId = $(this).val();
                $('#copy_to_branch').html('<option value="">Head Office (Whole Company)</option>');

                if (!companyId) return;

                $.get('/api/v1/ledgers/copy-branches', {
                    company_id: companyId
                }, function(res) {
                    let opts = '<option value="">Head Office (Whole Company)</option>';
                    if (res.data && res.data.length > 0) {
                        res.data.forEach(b => {
                            opts += `<option value="${b.id}">${b.branch_name}</option>`;
                        });
                    }
                    $('#copy_to_branch').html(opts);
                });
            });

            function fetchCopySourceLedgers() {
                let companyId = $('#copy_from_company').val();
                let branchId = $('#copy_from_branch').val();

                $('#copySelectAll').prop('checked', false);
                $('#copyLedgersTreeContainer').html(
                    '<p class="text-center text-primary my-5"><i class="fas fa-spinner fa-spin me-2"></i> Loading Ledgers...</p>'
                );

                $.get('/api/v1/ledgers/copy-source', {
                    company_id: companyId,
                    branch_id: branchId
                }, function(res) {
                    let data = res.data || [];
                    if (data.length === 0) {
                        $('#copyLedgersTreeContainer').html(
                            '<p class="text-center text-danger my-5">No Head of Accounts found for this Company / Branch.</p>'
                        );
                        return;
                    }

                    let html = '';
                    data.forEach(parent => {
                        let children = parent.child_ledgers || [];
                        let childCount = children.length;
                        let toggleBtn = childCount > 0 ?
                            `<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 me-2 toggle-child-btn" data-target="#child_group_${parent.id}" style="font-weight:bold; width:28px;">+</button>` :
                            `<span class="d-inline-block me-2" style="width:28px;"></span>`;

                        let childHtml = '';
                        if (childCount > 0) {
                            childHtml +=
                                `<div id="child_group_${parent.id}" class="copy-child-group ms-4 ms-md-5 mt-2 ps-3 border-start" style="display:none;">`;
                            children.forEach(child => {
                                childHtml += `
                                    <div class="form-check mb-1">
                                        <input class="form-check-input copy-child-cb" type="checkbox" value="${child.id}" data-parent-id="${parent.id}" id="copy_child_${child.id}">
                                        <label class="form-check-label small text-dark" for="copy_child_${child.id}">
                                            ${child.ledger_name} <span class="text-muted">(${child.ledger_code})</span>
                                        </label>
                                    </div>`;
                            });
                            childHtml += `</div>`;
                        }

                        html += `
                            <div class="p-2 mb-2 copy-parent-block">
                                <div class="d-flex align-items-center">
                                    ${toggleBtn}
                                    <div class="form-check mb-0 flex-grow-1">
                                        <input class="form-check-input copy-parent-cb" type="checkbox" value="${parent.id}" id="copy_parent_${parent.id}">
                                        <label class="form-check-label fw-semibold text-dark d-flex flex-wrap align-items-center gap-1" for="copy_parent_${parent.id}">
                                            <span>${parent.ledger_name}</span>
                                            <span class="badge-code">${parent.ledger_code}</span>
                                            <span class="badge bg-secondary-subtle text-dark border">${childCount} Ledgers</span>
                                        </label>
                                    </div>
                                </div>
                                ${childHtml}
                            </div>`;
                    });

                    $('#copyLedgersTreeContainer').html(html);
                }).fail(function() {
                    $('#copyLedgersTreeContainer').html(
                        '<p class="text-center text-danger my-5">Failed to load ledgers.</p>');
                });
            }

            $(document).on('click', '.toggle-child-btn', function() {
                let target = $($(this).data('target'));
                if (target.is(':visible')) {
                    target.slideUp(150);
                    $(this).text('+');
                } else {
                    target.slideDown(150);
                    $(this).text('-');
                }
            });

            $('#btnExpandAll').on('click', function() {
                $('.copy-child-group').slideDown(150);
                $('.toggle-child-btn').text('-');
            });
            $('#btnCollapseAll').on('click', function() {
                $('.copy-child-group').slideUp(150);
                $('.toggle-child-btn').text('+');
            });

            $('#copySelectAll').on('change', function() {
                let checked = $(this).is(':checked');
                $('.copy-parent-cb, .copy-child-cb').prop('checked', checked);
            });

            $(document).on('change', '.copy-parent-cb', function() {
                let parentId = $(this).val();
                let checked = $(this).is(':checked');
                $(`.copy-child-cb[data-parent-id="${parentId}"]`).prop('checked', checked);
                syncMasterCopySelectAll();
            });

            $(document).on('change', '.copy-child-cb', function() {
                let parentId = $(this).data('parent-id');
                let anyChecked = $(`.copy-child-cb[data-parent-id="${parentId}"]:checked`).length > 0;
                $(`#copy_parent_${parentId}`).prop('checked', anyChecked);
                syncMasterCopySelectAll();
            });

            function syncMasterCopySelectAll() {
                let total = $('.copy-parent-cb').length;
                let checked = $('.copy-parent-cb:checked').length;
                $('#copySelectAll').prop('checked', total > 0 && total === checked);
            }

            $('#btnCopyLedgersSubmit').on('click', function() {
                let targetCompanyId = $('#copy_to_company').val();
                let targetBranchId = $('#copy_to_branch').val();
                let copyMode = $('#copy_mode').val();

                if (!targetCompanyId) {
                    return Swal.fire('Required', 'Please select Destination Company (Paste Into).',
                        'warning');
                }

                let items = [];
                $('.copy-parent-cb:checked').each(function() {
                    let parentId = $(this).val();
                    let childIds = [];
                    $(`.copy-child-cb[data-parent-id="${parentId}"]:checked`).each(function() {
                        childIds.push($(this).val());
                    });
                    items.push({
                        id: parentId,
                        child_ids: childIds
                    });
                });

                if (items.length === 0) {
                    return Swal.fire('Required', 'Please select at least one Head of Account to copy.',
                        'warning');
                }

                let btn = $(this);
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Copying...');

                $.ajax({
                    url: '/api/v1/ledgers/copy-store',
                    type: 'POST',
                    data: {
                        target_company_id: targetCompanyId,
                        target_branch_id: targetBranchId,
                        mode: copyMode,
                        applicable_for: $('#copy_applicable_for').val() || [],
                        items: items
                    },
                    success: function(res) {
                        Swal.fire('Success', res.message, 'success');
                        $('#copyLedgerModal').modal('hide');
                        table.ajax.reload(null, false);
                    },
                    error: function(err) {
                        let msg = (err.responseJSON && err.responseJSON.message) ? err
                            .responseJSON.message : 'Failed to copy ledgers.';
                        Swal.fire('Error', msg, 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(
                            '<i class="fas fa-copy me-1"></i> Copy Ledgers');
                    }
                });
            });

            $('#move_target_head_id').select2({
                dropdownParent: $('#moveChildModal'),
                placeholder: 'Search & select target Head of Account...',
                width: '100%'
            });

            window.openMoveChildModal = function(childId, childName, currentParentId, currentParentName) {
                $('#move_child_id').val(childId);
                $('#move_current_parent_id').val(currentParentId);
                $('#move_child_name').text(childName);
                $('#move_from_parent_name').text(currentParentName);
                $('#move_target_head_id').html('<option value="">Loading...</option>').trigger('change');

                $.get('/api/v1/ledgers/move-targets', {
                    exclude_id: currentParentId
                }, function(res) {
                    let opts = '<option value="">-- Select Target Head of Account --</option>';
                    if (res.data && res.data.length > 0) {
                        res.data.forEach(item => {
                            let comp = item.company ? ` [${item.company.company_code}]` : '';
                            opts +=
                                `<option value="${item.id}">${item.ledger_name} (${item.ledger_code})${comp}</option>`;
                        });
                    }
                    $('#move_target_head_id').html(opts).val('').trigger('change');
                });

                $('#viewModal').modal('hide');
                $('#moveChildModal').modal('show');
            };

            $('#btnConfirmMoveChild').on('click', function() {
                let childId = $('#move_child_id').val();
                let targetHeadId = $('#move_target_head_id').val();

                if (!targetHeadId) {
                    return Swal.fire('Required', 'Please select Target Head of Account.', 'warning');
                }

                let btn = $(this);
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Moving...');

                $.post('/api/v1/ledgers/move-child', {
                    child_ledger_id: childId,
                    target_head_id: targetHeadId
                }, function(res) {
                    Swal.fire('Moved!', res.message, 'success');
                    $('#moveChildModal').modal('hide');
                    table.ajax.reload(null, false);
                }).fail(function(err) {
                    let msg = (err.responseJSON && err.responseJSON.message) ? err.responseJSON
                        .message : 'Failed to move child ledger.';
                    Swal.fire('Error', msg, 'error');
                }).always(function() {
                    btn.prop('disabled', false).html(
                        '<i class="fas fa-exchange-alt me-1"></i> Move Ledger');
                });
            });

        });
    </script>
@endpush
