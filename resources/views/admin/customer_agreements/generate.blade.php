@extends('layout.app')

@section('title', 'Customer Agreements & Allotments')

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        /* Max screen utilization on this page */
        .app-main {
            padding: 12px !important;
        }

        @media (max-width: 767.98px) {
            .app-main {
                padding: 68px 8px 82px 8px !important;
            }
        }

        /* Compact Select2 */
        .select2-container {
            width: 100% !important;
        }

        .select2-container--open {
            z-index: 1085 !important;
        }

        .select2-container--default .select2-selection--single,
        .select2-container--default .select2-selection--multiple {
            min-height: 36px;
            border: 1px solid #cbd5e1;
            border-radius: 0.375rem;
            padding: 2px 6px;
            font-size: 13.5px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 30px;
            padding-left: 2px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 34px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            margin-top: 3px;
            margin-bottom: 2px;
            font-size: 12px;
        }

        /* Listing Switch Tabs Styling */
        .doc-switch-tabs {
            display: inline-flex;
            background: #e2e8f0;
            padding: 3px;
            border-radius: 8px;
            gap: 3px;
        }

        .doc-switch-tabs .doc-tab-btn {
            border: none;
            background: transparent;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
            padding: 5px 14px;
            border-radius: 6px;
            transition: all 0.16s ease;
            cursor: pointer;
            white-space: nowrap;
        }

        .doc-switch-tabs .doc-tab-btn:hover {
            color: #0f172a;
        }

        .doc-switch-tabs .doc-tab-btn.active {
            background: #1A365D;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(26, 54, 93, 0.25);
        }

        /* Choose Document Type Modal */
        #chooseDocTypeModal {
            z-index: 1065;
        }

        .doc-choice-btn {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px 14px;
            background: #ffffff;
            transition: all 0.18s ease;
            text-align: center;
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .doc-choice-btn.choice-agreement:hover {
            border-color: #1A365D;
            background: #f0f5ff;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(26, 54, 93, 0.14);
        }

        .doc-choice-btn.choice-allotment:hover {
            border-color: #0284c7;
            background: #f0f9ff;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(2, 132, 199, 0.14);
        }

        .doc-choice-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        /* Compact Form Controls inside Modal */
        #agreementModal {
            z-index: 1065;
        }

        #agreementModal .modal-dialog {
            max-width: 920px;
            width: calc(100% - 20px);
            margin: 10px auto;
            height: auto;
            max-height: calc(100dvh - 20px);
        }

        #agreementModal .modal-content {
            max-height: calc(100dvh - 20px);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        #agreementModal .modal-header,
        #agreementModal .modal-footer {
            flex-shrink: 0;
        }

        #agreementModal .modal-body {
            flex: 1 1 auto;
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            padding: 12px 14px;
        }

        #agreementModal .form-label {
            margin-bottom: 3px;
            font-size: 12.5px;
        }

        #agreementModal .form-control,
        #agreementModal .form-select {
            min-height: 36px;
            padding: 5px 10px;
            font-size: 13.5px;
        }

        /* Audit Modal Responsive Scroll */
        #auditInfoModal {
            z-index: 1065;
        }

        #auditInfoModal .modal-dialog {
            width: calc(100% - 16px);
            margin: 8px auto;
            max-height: calc(100dvh - 16px);
        }

        #auditInfoModal .modal-content {
            max-height: calc(100dvh - 16px);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        #auditInfoModal .modal-body {
            flex: 1 1 auto;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* Bottom Floating Action Bar */
        .floating-bulk-bar {
            position: fixed;
            bottom: 14px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1055;
            background: #1A365D;
            color: #ffffff;
            padding: 8px 14px;
            border-radius: 50px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.28);
            display: none;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            justify-content: center;
            max-width: 96vw;
        }

        .floating-bulk-bar.show {
            display: flex;
            animation: slideUpBar 0.2s ease-out;
        }

        @keyframes slideUpBar {
            from {
                opacity: 0;
                transform: translate(-50%, 16px);
            }

            to {
                opacity: 1;
                transform: translate(-50%, 0);
            }
        }

        /* Mobile Card Styling */
        .mobile-agree-card {
            border: 1px solid #e2e8f0;
            border-left: 4px solid #1A365D;
            border-radius: 8px;
            background: #ffffff;
            margin-bottom: 8px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }

        .mobile-agree-card.is-allotment-card {
            border-left-color: #0ea5e9;
        }

        .mobile-agree-card.is-selected {
            border-color: #0d6efd;
            background-color: #f4f8ff;
        }

        .audit-chip {
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .audit-chip:hover {
            opacity: 0.85;
            transform: translateY(-1px);
        }

        /* Compact DataTable cells */
        #agreementsTable th,
        #agreementsTable td {
            padding: 7px 8px;
            font-size: 13px;
        }

        /* Mobile & Small Tablet Full-Screen Utilization */
        @media (max-width: 767.98px) {
            .doc-switch-tabs {
                width: 100%;
                display: flex;
            }

            .doc-switch-tabs .doc-tab-btn {
                flex: 1;
                padding: 6px 6px;
                font-size: 12px;
            }

            /* Edge-to-edge full height scrollable modal on mobile */
            #agreementModal .modal-dialog {
                width: 100vw;
                max-width: 100vw;
                height: 100dvh;
                max-height: 100dvh;
                margin: 0;
            }

            #agreementModal .modal-content {
                height: 100dvh;
                max-height: 100dvh;
                border-radius: 0;
            }

            #agreementModal .modal-header {
                padding: 10px 12px !important;
            }

            #agreementModal .modal-title {
                font-size: 15px;
            }

            #agreementModal .modal-body {
                padding: 10px !important;
            }

            #agreementModal .modal-footer {
                padding: 8px 10px !important;
                padding-bottom: calc(8px + env(safe-area-inset-bottom)) !important;
            }

            #agreementModal .modal-footer .btn {
                flex: 1 1 auto;
                padding: 8px 10px;
                font-size: 13px;
            }

            .floating-bulk-bar {
                bottom: 72px;
                border-radius: 12px;
                width: calc(100% - 14px);
                padding: 8px;
                gap: 5px;
            }

            .floating-bulk-bar .btn {
                font-size: 11.5px;
                padding: 5px 8px;
            }

            .mobile-icon-btn {
                width: 32px;
                height: 32px;
                padding: 0;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
        }
    </style>

    <div class="container-fluid px-0">
        <!-- Top Header & Action Buttons -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-file-contract text-primary me-1"></i>Customer Agreements &amp; Allotments
                </h5>
                <small class="text-muted d-none d-sm-inline">Generate, manage, approve and print A4 Sale Agreements &amp;
                    Allotment Letters</small>
            </div>
            <div class="d-flex flex-wrap gap-1" id="topActionButtons">
                <button type="button" class="btn btn-primary btn-sm d-none shadow-sm" id="btnAddDirectAgreement">
                    <i class="fas fa-plus-circle me-1"></i> Add Agreement / Allotment
                </button>
                <button type="button" class="btn btn-warning btn-sm text-dark fw-semibold d-none shadow-sm"
                    id="btnAddRequestAgreement">
                    <i class="fas fa-paper-plane me-1"></i> Request Agreement / Allotment
                </button>
            </div>
        </div>

        <!-- Tabs + Compact Filters Row -->
        <div class="card border-0 shadow-sm mb-2">
            <div class="card-body p-2">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-lg-4">
                        <div class="doc-switch-tabs" id="docTypeTabs" role="tablist">
                            <button type="button" class="doc-tab-btn active" data-tab="agreements">
                                <i class="fas fa-file-signature me-1"></i> Agreements
                            </button>
                            <button type="button" class="doc-tab-btn" data-tab="allotments">
                                <i class="fas fa-file-invoice me-1"></i> Allotments
                            </button>
                            <button type="button" class="doc-tab-btn" data-tab="all">
                                <i class="fas fa-layer-group me-1"></i> All
                            </button>
                        </div>
                    </div>

                    <div class="col-12 col-sm-5 col-lg-3">
                        <label class="form-label small fw-semibold mb-0 text-muted">Company</label>
                        <select id="filterCompany" class="form-select form-select-sm">
                            <option value="">All Companies</option>
                        </select>
                    </div>

                    <div class="col-6 col-sm-4 col-lg-2">
                        <label class="form-label small fw-semibold mb-0 text-muted">Status</label>
                        <select id="filterStatus" class="form-select form-select-sm">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="pending">Pending</option>
                            <option value="inactive">Inactive / Rejected</option>
                        </select>
                    </div>

                    <div class="col-6 col-sm-3 col-lg-3 d-flex justify-content-end gap-1">
                        <button type="button" class="btn btn-outline-secondary btn-sm flex-fill flex-sm-grow-0"
                            id="btnResetFilters">
                            <i class="fas fa-rotate-left me-1"></i> Reset
                        </button>
                        <button type="button" class="btn btn-dark btn-sm flex-fill flex-sm-grow-0" id="btnApplyFilters">
                            <i class="fas fa-filter me-1"></i> Apply
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- DESKTOP DATATABLE VIEW -->
        <div class="card border-0 shadow-sm d-none d-md-block">
            <div class="card-body p-2">
                <div class="table-responsive">
                    <table id="agreementsTable" class="table table-hover align-middle w-100 mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 34px;" class="text-center">
                                    <input type="checkbox" class="form-check-input" id="chkSelectAllDesktop"
                                        title="Select All">
                                </th>
                                <th>Type</th>
                                <th id="thDocNoLabel">Agreement No.</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Passbook / Plot</th>
                                <th>Company / Branch</th>
                                <th>Status</th>
                                <th>Created / Printed</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MOBILE CARD VIEW -->
        <div class="d-block d-md-none">
            <div class="input-group input-group-sm mb-2 shadow-sm">
                <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="mobileSearchInput" class="form-control border-start-0"
                    placeholder="Search number, customer, passbook...">
                <button class="btn btn-outline-secondary" type="button" id="btnMobileSearchClear"><i
                        class="fas fa-times"></i></button>
            </div>

            <div id="mobileCardsContainer">
                <div class="text-center py-4 text-muted small">Loading records...</div>
            </div>

            <div class="text-center my-2 d-none" id="mobileLoadMoreWrap">
                <button type="button" class="btn btn-outline-primary btn-sm px-4 rounded-pill" id="btnMobileLoadMore">
                    <i class="fas fa-chevron-down me-1"></i> Load More
                </button>
            </div>
        </div>
    </div>

    <!-- BOTTOM FLOATING BULK ACTION BAR -->
    <div class="floating-bulk-bar" id="floatingBulkBar">
        <span class="badge bg-warning text-dark rounded-pill px-2 py-1" id="selectedCountBadge">0 Selected</span>

        <button type="button" class="btn btn-light btn-sm fw-semibold" id="btnFloatSelectAll">
            <i class="fas fa-check-double me-1"></i> Select All
        </button>

        <button type="button" class="btn btn-info btn-sm text-white fw-semibold d-none" id="btnFloatPrintSelected">
            <i class="fas fa-print me-1"></i> Print All
        </button>

        <button type="button" class="btn btn-danger btn-sm fw-semibold d-none" id="btnFloatDeleteSelected">
            <i class="fas fa-trash me-1"></i> Delete Selected
        </button>

        <button type="button" class="btn btn-outline-danger bg-white text-danger btn-sm fw-bold d-none"
            id="btnFloatDeletePermanent">
            <i class="fas fa-skull-crossbones me-1"></i> Delete Selected Permanently
        </button>
    </div>

    <!-- STEP 1: CHOOSE DOCUMENT TYPE POPUP (CUSTOMER AGREEMENT OR CUSTOMER ALLOTMENT LETTER) -->
    <div class="modal fade" id="chooseDocTypeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white py-2 px-3">
                    <h6 class="modal-title fw-bold mb-0" id="chooseDocTypeTitle">
                        <i class="fas fa-file-contract me-2 text-warning"></i>Select Document Type
                    </h6>
                    <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-sm-4">
                    <p class="text-center text-muted fw-semibold mb-3" id="chooseDocTypeSubtitle">
                        Aap kya banana chahte hain? Niche se select karein:
                    </p>
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <button type="button" class="doc-choice-btn choice-agreement" id="btnChooseAgreement">
                                <span class="doc-choice-icon bg-primary bg-opacity-10 text-primary">
                                    <i class="fas fa-file-signature"></i>
                                </span>
                                <span class="fw-bold text-dark">Customer Agreement</span>
                                <small class="text-muted" style="font-size: 11.5px;">Sale Agreement (5-Page A4)</small>
                            </button>
                        </div>
                        <div class="col-12 col-sm-6">
                            <button type="button" class="doc-choice-btn choice-allotment" id="btnChooseAllotment">
                                <span class="doc-choice-icon bg-info bg-opacity-10 text-info">
                                    <i class="fas fa-file-invoice"></i>
                                </span>
                                <span class="fw-bold text-dark">Customer Allotment Letter</span>
                                <small class="text-muted" style="font-size: 11.5px;">Allotment Letter (4-Page A4)</small>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm"
                        data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- STEP 2: DEDICATED ADD / REQUEST / EDIT MODAL (NO SWITCH TABS) -->
    <div class="modal fade" id="agreementModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form id="agreementForm" class="modal-content border-0 shadow-lg" autocomplete="off">
                <div class="modal-header bg-primary text-white py-2 px-3" id="agreementModalHeader">
                    <h5 class="modal-title fw-bold mb-0" id="agreementModalTitle">
                        <i class="fas fa-file-signature me-2"></i>Add Customer Agreement
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="ag_edit_id" value="">
                    <input type="hidden" id="ag_edit_type" value="">
                    <input type="hidden" id="ag_save_mode" value="direct">

                    <div class="row g-2">
                        <!-- Date -->
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold" id="lblAgDate">Agreement Date <span
                                    class="text-danger">*</span></label>
                            <input type="date" id="ag_date" class="form-control" required>
                        </div>

                        <!-- Agreement Number (Editable, Separate Series) -->
                        <div class="col-12 col-sm-6" id="wrapAgNumber">
                            <label class="form-label fw-semibold">
                                Agreement No. <span class="text-danger">*</span> <small
                                    class="text-muted fw-normal">(Editable)</small>
                            </label>
                            <div class="input-group input-group-sm">
                                <input type="text" id="ag_number" class="form-control fw-semibold"
                                    placeholder="Auto-fetched">
                                <button type="button" class="btn btn-outline-secondary" id="btnRefreshAgreeNo"
                                    title="Refresh Next Agreement Series">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Allotment Ref Number (Editable, Separate Series) -->
                        <div class="col-12 col-sm-6 d-none" id="wrapAlRefNumber">
                            <label class="form-label fw-semibold">
                                Allotment Ref No. <span class="text-danger">*</span> <small
                                    class="text-muted fw-normal">(Editable)</small>
                            </label>
                            <div class="input-group input-group-sm">
                                <input type="text" id="al_ref_number" class="form-control fw-semibold"
                                    placeholder="Auto-fetched">
                                <button type="button" class="btn btn-outline-secondary" id="btnRefreshRefNo"
                                    title="Refresh Next Allotment Series">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Company -->
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Select Company <span
                                    class="text-danger">*</span></label>
                            <select id="ag_company_id" class="form-select" required>
                                <option value="">-- Select Company --</option>
                            </select>
                        </div>

                        <!-- Branch -->
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Select Branch</label>
                            <select id="ag_branch_id" class="form-select">
                                <option value="HO">Head Office</option>
                            </select>
                        </div>

                        <!-- Multiple Directors / CEOs -->
                        <div class="col-12">
                            <label class="form-label fw-semibold">
                                Select Director / CEO <span class="text-danger">*</span>
                                <small class="text-muted fw-normal">(Multiple allowed)</small>
                            </label>
                            <select id="ag_signatories" class="form-select" multiple="multiple" required></select>
                        </div>

                        <!-- Customer -->
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Select Customer <span
                                    class="text-danger">*</span></label>
                            <select id="ag_customer_id" class="form-select" required>
                                <option value="">-- Select Customer --</option>
                            </select>
                        </div>

                        <!-- Booking / Passbook -->
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Select Passbook / Booking <span
                                    class="text-danger">*</span></label>
                            <select id="ag_booking_id" class="form-select" required>
                                <option value="">-- Select Customer First --</option>
                            </select>
                        </div>

                        <!-- Khata No -->
                        <div class="col-6">
                            <label class="form-label fw-semibold">Khata No. <span class="text-danger">*</span></label>
                            <input type="text" id="ag_khata_no" class="form-control" placeholder="e.g. 451" required>
                        </div>

                        <!-- Khesra No -->
                        <div class="col-6">
                            <label class="form-label fw-semibold">Khesra No. <span class="text-danger">*</span></label>
                            <input type="text" id="ag_khesra_no" class="form-control" placeholder="e.g. 1531"
                                required>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-between gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm px-3 fw-semibold"
                        id="btnGenerateAgreementLetter">
                        <i class="fas fa-file-signature me-1"></i> Generate Agreement Letter
                    </button>
                    <button type="button" class="btn btn-info btn-sm text-white px-3 fw-semibold d-none"
                        id="btnGenerateAllotmentLetter">
                        <i class="fas fa-file-invoice me-1"></i> Generate Allotment Letter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- AUDIT LOG MODAL (CREATED BY & PRINTED BY HISTORY) -->
    <div class="modal fade" id="auditInfoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white py-2 px-3">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fas fa-history me-2 text-warning"></i>Document Audit Log
                    </h6>
                    <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3" id="auditModalBody"></div>
                <div class="modal-footer py-2 px-3">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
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

            function escHtml(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            let initState = {
                is_admin_power: false,
                can_select_all_companies: false,
                default_company_id: null,
                default_branch_id: null,
                companies: [],
                permissions: {}
            };

            const initialTabParam = new URLSearchParams(window.location.search).get('tab');
            let activeTab = ['agreements', 'allotments', 'all'].includes(initialTabParam) ? initialTabParam :
                'agreements';

            let desktopTable = null;
            let selectedItems = new Map();
            let visibleRowUids = [];
            let rowsMap = new Map();
            let mobilePage = 1;
            let mobileSearchTimer = null;
            let isPopulatingEdit = false;

            const $chooseModal = $('#chooseDocTypeModal');
            const $modal = $('#agreementModal');

            let pendingCreateSaveMode = 'direct';
            let pendingCreateDocType = null;
            let modalDocType = 'agreement';

            function getListApiUrl() {
                if (activeTab === 'allotments') return '/api/v1/customer-allotments';
                if (activeTab === 'all') return '/api/v1/customer-allotments/combined-list';
                return '/api/v1/customer-agreements';
            }

            function normalizeRow(row) {
                const type = row.record_type || (activeTab === 'allotments' ? 'allotment' : 'agreement');
                const uid = row.uid || `${type}_${row.id}`;
                return Object.assign({}, row, {
                    record_type: type,
                    uid: uid,
                    doc_no: row.agreement_no || row.ref_no || '-'
                });
            }

            function syncTabUi() {
                $('#docTypeTabs .doc-tab-btn').removeClass('active');
                $(`#docTypeTabs .doc-tab-btn[data-tab="${activeTab}"]`).addClass('active');

                if (activeTab === 'allotments') {
                    $('#thDocNoLabel').text('Ref No.');
                } else if (activeTab === 'all') {
                    $('#thDocNoLabel').text('Agreement / Ref No.');
                } else {
                    $('#thDocNoLabel').text('Agreement No.');
                }

                if (desktopTable) {
                    desktopTable.column(1).visible(activeTab === 'all');
                }
            }

            // ========================================================
            // INITIALIZE CONTEXT & UI
            // ========================================================
            function loadInitContext() {
                return $.get('/api/v1/customer-agreements/init-context', function(res) {
                    if (res.status !== 'success') return;
                    initState = res.data;

                    const perms = initState.permissions || {};

                    if (perms.can_add_direct) $('#btnAddDirectAgreement').removeClass('d-none');
                    if (perms.can_add_request) $('#btnAddRequestAgreement').removeClass('d-none');

                    if (perms.can_print) $('#btnFloatPrintSelected').removeClass('d-none');
                    if (perms.can_delete) $('#btnFloatDeleteSelected').removeClass('d-none');
                    if (initState.is_admin_power) $('#btnFloatDeletePermanent').removeClass('d-none');

                    let filterOpts = '<option value="">All Companies</option>';
                    let modalCompOpts = '<option value="">-- Select Company --</option>';

                    (initState.companies || []).forEach(c => {
                        const label = `${escHtml(c.company_name)} (${escHtml(c.company_code)})`;
                        filterOpts += `<option value="${c.id}">${label}</option>`;
                        modalCompOpts += `<option value="${c.id}">${label}</option>`;
                    });

                    $('#filterCompany').html(filterOpts);
                    $('#ag_company_id').html(modalCompOpts);

                    syncTabUi();
                    initModalSelect2();
                    initDesktopDataTable();
                    loadMobileCards(true);
                });
            }

            $('#docTypeTabs').on('click', '.doc-tab-btn', function() {
                const nextTab = $(this).data('tab');
                if (!nextTab || nextTab === activeTab) return;

                activeTab = nextTab;
                clearSelection();
                syncTabUi();

                const newUrl = new URL(window.location.href);
                newUrl.searchParams.set('tab', activeTab);
                window.history.replaceState({}, '', newUrl.toString());

                if (desktopTable) {
                    desktopTable.ajax.url(getListApiUrl()).load();
                }
                loadMobileCards(true);
            });

            // ========================================================
            // SELECT2 INITIALIZATION INSIDE MODAL
            // ========================================================
            function initModalSelect2() {
                $('#ag_company_id').select2({
                    dropdownParent: $modal,
                    placeholder: '-- Select Company --',
                    allowClear: initState.can_select_all_companies
                });

                $('#ag_branch_id').select2({
                    dropdownParent: $modal,
                    placeholder: '-- Select Branch --'
                });

                $('#ag_signatories').select2({
                    dropdownParent: $modal,
                    placeholder: 'Select Director / CEO (Multiple allowed)',
                    closeOnSelect: false
                });

                $('#ag_customer_id').select2({
                    dropdownParent: $modal,
                    placeholder: 'Search Customer Name or ID...',
                    allowClear: true,
                    ajax: {
                        url: '/api/v1/customer-agreements/customers',
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                q: params.term || '',
                                company_id: $('#ag_company_id').val(),
                                branch_id: $('#ag_branch_id').val() || 'HO'
                            };
                        },
                        processResults: function(res) {
                            return {
                                results: (res && res.data) ? res.data : []
                            };
                        },
                        cache: false
                    }
                });

                $('#ag_booking_id').select2({
                    dropdownParent: $modal,
                    placeholder: '-- Select Passbook / Booking --',
                    allowClear: true
                });
            }

            // ========================================================
            // CASCADING DROPDOWN LOADERS
            // ========================================================
            function loadBranchesForCompany(companyId, preselectBranch = 'HO') {
                const $branch = $('#ag_branch_id');
                $branch.html('<option value="HO">Loading...</option>').trigger('change.select2');

                if (!companyId) {
                    $branch.html('<option value="HO">Head Office</option>').trigger('change.select2');
                    return $.Deferred().resolve().promise();
                }

                return $.get('/api/v1/customer-agreements/branches', {
                    company_id: companyId
                }, function(res) {
                    let html = '';
                    (res.data || []).forEach(b => {
                        html += `<option value="${escHtml(b.id)}">${escHtml(b.text)}</option>`;
                    });
                    if (!html) html = '<option value="HO">Head Office</option>';
                    $branch.html(html);
                    const targetVal = (preselectBranch !== null && preselectBranch !== '' && preselectBranch !==
                            undefined) ?
                        String(preselectBranch) :
                        'HO';
                    $branch.val(targetVal).trigger('change.select2');
                });
            }

            function loadBoardMembersForCompany(companyId, preselectValues = []) {
                const $sig = $('#ag_signatories');
                $sig.empty().trigger('change.select2');

                if (!companyId) return $.Deferred().resolve().promise();

                return $.get('/api/v1/customer-agreements/board-members', {
                    company_id: companyId
                }, function(res) {
                    let html = '';
                    (res.data || []).forEach(item => {
                        html += `<option value="${escHtml(item.id)}">${escHtml(item.text)}</option>`;
                    });
                    $sig.html(html);
                    if (Array.isArray(preselectValues) && preselectValues.length > 0) {
                        $sig.val(preselectValues).trigger('change.select2');
                    } else {
                        $sig.trigger('change.select2');
                    }
                });
            }

            function loadBookingsForCustomer(companyId, branchId, customerId, preselectBookingId = null) {
                const $bkg = $('#ag_booking_id');
                $bkg.html('<option value="">Loading bookings...</option>').trigger('change.select2');

                if (!companyId || !customerId) {
                    $bkg.html('<option value="">-- Select Customer First --</option>').trigger('change.select2');
                    return $.Deferred().resolve().promise();
                }

                return $.get('/api/v1/customer-agreements/customer-bookings', {
                    company_id: companyId,
                    branch_id: branchId || 'HO',
                    customer_id: customerId
                }, function(res) {
                    let html = '<option value="">-- Select Passbook / Booking --</option>';
                    const rows = res.data || [];
                    rows.forEach(b => {
                        html += `<option value="${b.id}">${escHtml(b.text)}</option>`;
                    });
                    $bkg.html(html);

                    if (preselectBookingId) {
                        $bkg.val(String(preselectBookingId)).trigger('change.select2');
                    } else if (rows.length === 1) {
                        $bkg.val(String(rows[0].id)).trigger('change');
                    } else {
                        $bkg.val('').trigger('change.select2');
                    }
                });
            }

            function fetchNextAgreementNumber(force = false) {
                if (isPopulatingEdit && !force) return;
                const editId = $('#ag_edit_id').val();
                if (editId && !force) return;

                const companyId = $('#ag_company_id').val();
                const bookingId = $('#ag_booking_id').val();
                const agreeDate = $('#ag_date').val();
                if (!companyId || !agreeDate) return;

                $.get('/api/v1/customer-agreements/next-agreement-no', {
                    company_id: companyId,
                    booking_id: bookingId,
                    agreement_date: agreeDate
                }, function(res) {
                    if (res.status === 'success' && res.agreement_no) {
                        $('#ag_number').val(res.agreement_no);
                    }
                });
            }

            function fetchNextAllotmentRefNumber(force = false) {
                if (isPopulatingEdit && !force) return;
                const editId = $('#ag_edit_id').val();
                if (editId && !force) return;

                const companyId = $('#ag_company_id').val();
                const bookingId = $('#ag_booking_id').val();
                const allotDate = $('#ag_date').val();
                if (!companyId || !allotDate) return;

                $.get('/api/v1/customer-allotments/next-ref-no', {
                    company_id: companyId,
                    booking_id: bookingId,
                    allotment_date: allotDate
                }, function(res) {
                    if (res.status === 'success' && res.ref_no) {
                        $('#al_ref_number').val(res.ref_no);
                    }
                });
            }

            function fetchActiveDocSeries(force = false) {
                if (modalDocType === 'allotment') {
                    fetchNextAllotmentRefNumber(force);
                } else {
                    fetchNextAgreementNumber(force);
                }
            }

            // Modal Cascade Events
            $('#ag_company_id').on('change', function() {
                if (isPopulatingEdit) return;
                const cId = $(this).val();
                $('#ag_customer_id').val(null).empty().trigger('change.select2');
                $('#ag_booking_id').html('<option value="">-- Select Customer First --</option>').trigger(
                    'change.select2');

                loadBranchesForCompany(cId, 'HO');
                loadBoardMembersForCompany(cId, []);
                fetchActiveDocSeries();
            });

            $('#ag_branch_id').on('change', function() {
                if (isPopulatingEdit) return;
                $('#ag_customer_id').val(null).empty().trigger('change.select2');
                $('#ag_booking_id').html('<option value="">-- Select Customer First --</option>').trigger(
                    'change.select2');
            });

            $('#ag_customer_id').on('change', function() {
                if (isPopulatingEdit) return;
                loadBookingsForCustomer($('#ag_company_id').val(), $('#ag_branch_id').val() || 'HO', $(this)
                    .val(), null);
            });

            $('#ag_booking_id, #ag_date').on('change', function() {
                if (isPopulatingEdit) return;
                fetchActiveDocSeries();
            });

            $('#btnRefreshAgreeNo').on('click', () => fetchNextAgreementNumber(true));
            $('#btnRefreshRefNo').on('click', () => fetchNextAllotmentRefNumber(true));

            // ========================================================
            // STEP 1: CHOOSE POPUP -> STEP 2: DEDICATED MODAL
            // ========================================================
            function setModalDocType(docType, isEdit = false) {
                modalDocType = (docType === 'allotment') ? 'allotment' : 'agreement';
                const saveMode = $('#ag_save_mode').val() || 'direct';

                if (modalDocType === 'allotment') {
                    $('#agreementModalHeader').removeClass('bg-primary').css('background-color', '#0284c7');
                    $('#lblAgDate').html('Allotment Date <span class="text-danger">*</span>');
                    $('#wrapAgNumber').addClass('d-none');
                    $('#wrapAlRefNumber').removeClass('d-none');
                    $('#btnGenerateAgreementLetter').addClass('d-none');
                    $('#btnGenerateAllotmentLetter').removeClass('d-none');

                    if (!isEdit) {
                        $('#agreementModalTitle').html(
                            saveMode === 'request' ?
                            '<i class="fas fa-paper-plane me-2"></i>Request Customer Allotment Letter' :
                            '<i class="fas fa-file-invoice me-2"></i>Add Customer Allotment Letter'
                        );
                    }
                } else {
                    $('#agreementModalHeader').css('background-color', '').addClass('bg-primary');
                    $('#lblAgDate').html('Agreement Date <span class="text-danger">*</span>');
                    $('#wrapAgNumber').removeClass('d-none');
                    $('#wrapAlRefNumber').addClass('d-none');
                    $('#btnGenerateAgreementLetter').removeClass('d-none');
                    $('#btnGenerateAllotmentLetter').addClass('d-none');

                    if (!isEdit) {
                        $('#agreementModalTitle').html(
                            saveMode === 'request' ?
                            '<i class="fas fa-paper-plane me-2"></i>Request Customer Agreement' :
                            '<i class="fas fa-file-signature me-2"></i>Add Customer Agreement'
                        );
                    }
                }
            }

            function openDocTypeChooser(saveMode) {
                pendingCreateSaveMode = saveMode;
                pendingCreateDocType = null;

                if (saveMode === 'request') {
                    $('#chooseDocTypeTitle').html(
                        '<i class="fas fa-paper-plane me-2 text-warning"></i>Request Document');
                    $('#chooseDocTypeSubtitle').text('Aap kya request karna chahte hain? Niche se select karein:');
                } else {
                    $('#chooseDocTypeTitle').html(
                        '<i class="fas fa-plus-circle me-2 text-warning"></i>Create New Document');
                    $('#chooseDocTypeSubtitle').text('Aap kya banana chahte hain? Niche se select karein:');
                }

                $chooseModal.modal('show');
            }

            $('#btnChooseAgreement').on('click', function() {
                pendingCreateDocType = 'agreement';
                $chooseModal.modal('hide');
            });

            $('#btnChooseAllotment').on('click', function() {
                pendingCreateDocType = 'allotment';
                $chooseModal.modal('hide');
            });

            $chooseModal.on('hidden.bs.modal', function() {
                if (pendingCreateDocType) {
                    const chosenType = pendingCreateDocType;
                    pendingCreateDocType = null;
                    openCreateModal(pendingCreateSaveMode, chosenType);
                }
            });

            function openCreateModal(saveMode, chosenDocType) {
                isPopulatingEdit = false;
                $('#agreementForm')[0].reset();
                $('#ag_edit_id').val('');
                $('#ag_edit_type').val('');
                $('#ag_save_mode').val(saveMode);

                const today = new Date().toISOString().split('T')[0];
                $('#ag_date').val(today);
                $('#ag_number').val('');
                $('#al_ref_number').val('');

                setModalDocType(chosenDocType, false);

                $('#ag_customer_id').val(null).empty().trigger('change.select2');
                $('#ag_booking_id').html('<option value="">-- Select Customer First --</option>').trigger(
                    'change.select2');

                const companies = initState.companies || [];
                let defaultCompId = '';
                if (!initState.can_select_all_companies && companies.length > 0) {
                    defaultCompId = String(companies[0].id);
                    $('#ag_company_id').prop('disabled', true);
                } else {
                    $('#ag_company_id').prop('disabled', false);
                    if (initState.default_company_id && companies.some(c => String(c.id) === String(initState
                            .default_company_id))) {
                        defaultCompId = String(initState.default_company_id);
                    } else if (companies.length === 1) {
                        defaultCompId = String(companies[0].id);
                    }
                }

                $('#ag_company_id').val(defaultCompId).trigger('change');
                $modal.find('.modal-body').scrollTop(0);
                $modal.modal('show');
            }

            $('#btnAddDirectAgreement').on('click', () => openDocTypeChooser('direct'));
            $('#btnAddRequestAgreement').on('click', () => openDocTypeChooser('request'));

            window.openEditDocumentModal = function(id, type) {
                const isAllotment = (type === 'allotment');
                const endpoint = isAllotment ? `/api/v1/customer-allotments/${id}` :
                    `/api/v1/customer-agreements/${id}`;
                const uid = `${type}_${id}`;

                Swal.fire({
                    title: 'Loading details...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.get(endpoint, function(res) {
                    Swal.close();
                    if (res.status !== 'success' || !res.record) {
                        return Swal.fire('Error', 'Unable to load record details.', 'error');
                    }

                    const rec = res.record;
                    const doc = res.document || {};

                    isPopulatingEdit = true;
                    $('#ag_edit_id').val(rec.id);
                    $('#ag_edit_type').val(type);
                    $('#ag_save_mode').val(rec.status === 'pending' ? 'request' : 'direct');

                    if (isAllotment) {
                        setModalDocType('allotment', true);
                        $('#agreementModalTitle').html(
                            '<i class="fas fa-edit me-2"></i>Edit Customer Allotment Letter');
                        $('#ag_date').val(rec.allotment_date);
                        $('#al_ref_number').val(rec.ref_no);
                    } else {
                        setModalDocType('agreement', true);
                        $('#agreementModalTitle').html(
                            '<i class="fas fa-edit me-2"></i>Edit Customer Agreement');
                        $('#ag_date').val(rec.agreement_date);
                        $('#ag_number').val(rec.agreement_no);
                    }

                    $('#ag_khata_no').val(rec.khata_no);
                    $('#ag_khesra_no').val(rec.khesra_no);

                    $('#ag_company_id').prop('disabled', !initState.can_select_all_companies);
                    $('#ag_company_id').val(String(rec.company_id)).trigger('change.select2');

                    const cachedRow = rowsMap.get(uid);
                    const custLabel =
                        `${doc.customer?.name || cachedRow?.customer_name || 'Customer'} (${cachedRow?.customer_id_code || rec.customer_id})`;
                    $('#ag_customer_id').empty().append(new Option(custLabel, rec.customer_id, true, true))
                        .trigger('change.select2');

                    $.when(
                        loadBranchesForCompany(rec.company_id, rec.branch_id || 'HO'),
                        loadBoardMembersForCompany(rec.company_id, rec.signatories || []),
                        loadBookingsForCustomer(rec.company_id, rec.branch_id || 'HO', rec.customer_id,
                            rec.booking_id)
                    ).always(function() {
                        isPopulatingEdit = false;
                        $modal.find('.modal-body').scrollTop(0);
                        $modal.modal('show');
                    });
                }).fail(function(xhr) {
                    Swal.close();
                    Swal.fire('Error', xhr.responseJSON?.message || 'Failed to load details.', 'error');
                });
            };

            // ========================================================
            // GENERATE BUTTONS (AGREEMENT VS ALLOTMENT)
            // ========================================================
            function collectCommonFormValues() {
                return {
                    edit_id: $('#ag_edit_id').val() || null,
                    save_mode: $('#ag_save_mode').val() || 'direct',
                    doc_date: $('#ag_date').val(),
                    company_id: $('#ag_company_id').val(),
                    branch_id: $('#ag_branch_id').val() || 'HO',
                    signatories: $('#ag_signatories').val() || [],
                    customer_id: $('#ag_customer_id').val(),
                    booking_id: $('#ag_booking_id').val(),
                    khata_no: ($('#ag_khata_no').val() || '').trim(),
                    khesra_no: ($('#ag_khesra_no').val() || '').trim()
                };
            }

            $('#btnGenerateAgreementLetter').on('click', function() {
                const v = collectCommonFormValues();
                const agreementNo = ($('#ag_number').val() || '').trim();

                if (!v.doc_date || !agreementNo || !v.company_id || v.signatories.length === 0 || !v
                    .customer_id || !v.booking_id || !v.khata_no || !v.khesra_no) {
                    return Swal.fire('Missing Fields',
                        'Please fill Agreement Date, Agreement No., Company, Director/CEO, Customer, Booking, Khata No. and Khesra No.',
                        'warning');
                }

                const draftPayload = {
                    edit_id: v.edit_id,
                    save_mode: v.save_mode,
                    agreement_no: agreementNo,
                    agreement_date: v.doc_date,
                    company_id: v.company_id,
                    branch_id: v.branch_id,
                    signatories: v.signatories,
                    customer_id: v.customer_id,
                    booking_id: v.booking_id,
                    khata_no: v.khata_no,
                    khesra_no: v.khesra_no
                };

                sessionStorage.setItem('cust_agreement_draft', JSON.stringify(draftPayload));

                const targetUrl = draftPayload.edit_id ?
                    `/${portalPrefix}/customer-agreements/view?mode=draft&edit_id=${draftPayload.edit_id}` :
                    `/${portalPrefix}/customer-agreements/view?mode=draft`;

                window.location.href = targetUrl;
            });

            $('#btnGenerateAllotmentLetter').on('click', function() {
                const v = collectCommonFormValues();
                const refNo = ($('#al_ref_number').val() || '').trim();

                if (!v.doc_date || !refNo || !v.company_id || v.signatories.length === 0 || !v.customer_id || !v
                    .booking_id || !v.khata_no || !v.khesra_no) {
                    return Swal.fire('Missing Fields',
                        'Please fill Allotment Date, Allotment Ref No., Company, Director/CEO, Customer, Booking, Khata No. and Khesra No.',
                        'warning');
                }

                const draftPayload = {
                    edit_id: v.edit_id,
                    save_mode: v.save_mode,
                    ref_no: refNo,
                    allotment_date: v.doc_date,
                    company_id: v.company_id,
                    branch_id: v.branch_id,
                    signatories: v.signatories,
                    customer_id: v.customer_id,
                    booking_id: v.booking_id,
                    khata_no: v.khata_no,
                    khesra_no: v.khesra_no
                };

                sessionStorage.setItem('cust_allotment_draft', JSON.stringify(draftPayload));

                const targetUrl = draftPayload.edit_id ?
                    `/${portalPrefix}/customer-allotments/view?mode=draft&edit_id=${draftPayload.edit_id}` :
                    `/${portalPrefix}/customer-allotments/view?mode=draft`;

                window.location.href = targetUrl;
            });

            $('#agreementForm').on('submit', function(e) {
                e.preventDefault();
                if (modalDocType === 'allotment') {
                    $('#btnGenerateAllotmentLetter').trigger('click');
                } else {
                    $('#btnGenerateAgreementLetter').trigger('click');
                }
            });

            // ========================================================
            // SHARED BADGES, AUDIT CHIP & ACTION BUTTONS RENDERER
            // ========================================================
            function renderTypeBadge(type) {
                if (type === 'allotment') {
                    return '<span class="badge bg-info text-dark">Allotment</span>';
                }
                return '<span class="badge bg-primary">Agreement</span>';
            }

            function renderStatusBadge(status) {
                if (status === 'active') return '<span class="badge bg-success">Active</span>';
                if (status === 'pending') return '<span class="badge bg-warning text-dark">Pending</span>';
                return '<span class="badge bg-danger">Inactive</span>';
            }

            function renderAuditChip(row) {
                const creator = row.created_audit ? escHtml(row.created_audit.display) : '-';
                const printBadge = row.print_count > 0 ?
                    `<span class="badge bg-info text-dark ms-1"><i class="fas fa-print me-1"></i>${row.print_count}</span>` :
                    `<span class="badge bg-light text-muted border ms-1">0 prints</span>`;

                return `
                    <div class="audit-chip d-inline-block" onclick="openAuditModal('${escHtml(row.uid)}')" title="Click to view Created & Printed History">
                        <div class="small fw-semibold text-primary text-truncate" style="max-width: 170px;">
                            <i class="fas fa-user-clock me-1"></i>${creator}
                        </div>
                        <div class="mt-1">
                            <span class="small text-muted">${escHtml(row.created_audit?.formatted_dt || '-')}</span>
                            ${printBadge}
                        </div>
                    </div>
                `;
            }

            function renderRowActions(row, isMobile = false) {
                const perms = initState.permissions || {};
                const btnCls = isMobile ? 'btn btn-sm mobile-icon-btn' : 'btn btn-sm py-1 px-2';
                const viewUrl = row.record_type === 'allotment' ?
                    `/${portalPrefix}/customer-allotments/view?id=${row.id}` :
                    `/${portalPrefix}/customer-agreements/view?id=${row.id}`;

                let html = '<div class="d-inline-flex gap-1 flex-wrap justify-content-end">';

                html +=
                    `<a href="${viewUrl}" class="${btnCls} btn-outline-primary" title="View Document"><i class="fas fa-eye"></i></a>`;

                if (perms.can_edit) {
                    html +=
                        `<button type="button" class="${btnCls} btn-outline-secondary" onclick="openEditDocumentModal(${row.id}, '${row.record_type}')" title="Edit"><i class="fas fa-edit"></i></button>`;
                }

                if (perms.can_print) {
                    html +=
                        `<button type="button" class="${btnCls} btn-outline-dark" onclick="printSingleDocument(${row.id}, '${row.record_type}')" title="Print PDF"><i class="fas fa-print"></i></button>`;
                }

                if (row.status === 'pending') {
                    if (perms.can_appr) {
                        html +=
                            `<button type="button" class="${btnCls} btn-outline-success" onclick="approveDocument(${row.id}, '${row.record_type}')" title="Approve"><i class="fas fa-check"></i></button>`;
                    }
                    if (perms.can_rej) {
                        html +=
                            `<button type="button" class="${btnCls} btn-outline-warning" onclick="rejectDocument(${row.id}, '${row.record_type}')" title="Reject"><i class="fas fa-ban"></i></button>`;
                    }
                }

                if (perms.can_delete) {
                    html +=
                        `<button type="button" class="${btnCls} btn-outline-danger" onclick="deleteSingleDocument(${row.id}, '${row.record_type}')" title="Delete"><i class="fas fa-trash"></i></button>`;
                }

                html += '</div>';
                return html;
            }

            // ========================================================
            // AUDIT HISTORY MODAL
            // ========================================================
            window.openAuditModal = function(uid) {
                const row = rowsMap.get(String(uid));
                if (!row) return;

                let createdHtml = '<span class="text-muted small">No creation info recorded</span>';
                if (row.created_audit) {
                    createdHtml = `
                        <div class="d-flex justify-content-between align-items-center bg-light border rounded p-2">
                            <div>
                                <div class="fw-bold text-dark">${escHtml(row.created_audit.display)}</div>
                                <div class="small text-muted"><i class="far fa-clock me-1"></i>${escHtml(row.created_audit.formatted_dt)}</div>
                            </div>
                            <span class="badge bg-primary">Created</span>
                        </div>
                    `;
                }

                let printedHtml = '<div class="text-muted small fst-italic py-2">Not printed yet.</div>';
                if (Array.isArray(row.print_history) && row.print_history.length > 0) {
                    printedHtml = '<ul class="list-group list-group-flush">';
                    row.print_history.forEach((p, idx) => {
                        printedHtml += `
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold text-dark">${escHtml(p.display)}</div>
                                    <div class="small text-muted"><i class="far fa-clock me-1"></i>${escHtml(p.formatted_dt)}</div>
                                </div>
                                <span class="badge bg-light text-dark border">#${row.print_history.length - idx}</span>
                            </li>
                        `;
                    });
                    printedHtml += '</ul>';
                }

                const labelText = row.record_type === 'allotment' ? 'Allotment Ref Number' : 'Agreement Number';

                $('#auditModalBody').html(`
                    <div class="mb-3 pb-2 border-bottom d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-muted">${labelText}</div>
                            <div class="fw-bold text-primary">${escHtml(row.doc_no)}</div>
                        </div>
                        <div>${renderTypeBadge(row.record_type)}</div>
                    </div>
                    <div class="mb-3">
                        <div class="small fw-bold text-uppercase text-muted mb-2">Created By</div>
                        ${createdHtml}
                    </div>
                    <div>
                        <div class="small fw-bold text-uppercase text-muted mb-1">Printed History (${row.print_count})</div>
                        ${printedHtml}
                    </div>
                `);

                $('#auditInfoModal').modal('show');
            };

            // ========================================================
            // DESKTOP DATATABLE
            // ========================================================
            function initDesktopDataTable() {
                if (desktopTable) {
                    desktopTable.ajax.url(getListApiUrl()).load();
                    return;
                }

                desktopTable = $('#agreementsTable').DataTable({
                    processing: true,
                    serverSide: true,
                    ordering: false,
                    pageLength: 10,
                    ajax: {
                        url: getListApiUrl(),
                        type: 'GET',
                        data: function(d) {
                            d.company_id = $('#filterCompany').val();
                            d.status = $('#filterStatus').val();
                        },
                        dataSrc: function(json) {
                            const rows = (json.data || []).map(normalizeRow);
                            visibleRowUids = rows.map(r => r.uid);
                            rows.forEach(r => rowsMap.set(r.uid, r));
                            return rows;
                        }
                    },
                    columns: [{
                            data: 'uid',
                            className: 'text-center',
                            render: function(uid, _, row) {
                                const checked = selectedItems.has(uid) ? 'checked' : '';
                                return `<input type="checkbox" class="form-check-input row-agree-chk" data-uid="${escHtml(uid)}" data-id="${row.id}" data-type="${row.record_type}" ${checked}>`;
                            }
                        },
                        {
                            data: 'record_type',
                            visible: activeTab === 'all',
                            render: val => renderTypeBadge(val)
                        },
                        {
                            data: 'doc_no',
                            render: (val, _, row) => `
                                <div class="fw-bold text-dark">${escHtml(val)}</div>
                                <small class="text-muted">Khata: ${escHtml(row.khata_no)} | Khesra: ${escHtml(row.khesra_no)}</small>
                            `
                        },
                        {
                            data: 'agreement_date',
                            render: val => `<span class="fw-medium">${escHtml(val)}</span>`
                        },
                        {
                            data: 'customer_name',
                            render: (val, _, row) => `
                                <div class="fw-semibold">${escHtml(val)}</div>
                                <small class="text-muted">${escHtml(row.customer_id_code)}</small>
                            `
                        },
                        {
                            data: 'passbook_no',
                            render: (val, _, row) => `
                                <div><span class="badge bg-light text-dark border">PB: ${escHtml(val)}</span></div>
                                <small class="text-muted">Plot: ${escHtml(row.plot_numbers)}</small>
                            `
                        },
                        {
                            data: 'company_name',
                            render: (val, _, row) => `
                                <div class="small fw-semibold">${escHtml(row.company_code)}</div>
                                <small class="text-muted">${escHtml(row.branch_name)}</small>
                            `
                        },
                        {
                            data: 'status',
                            render: val => renderStatusBadge(val)
                        },
                        {
                            data: null,
                            render: (_, __, row) => renderAuditChip(row)
                        },
                        {
                            data: null,
                            className: 'text-end',
                            render: (_, __, row) => renderRowActions(row, false)
                        }
                    ],
                    drawCallback: function() {
                        syncHeaderAndFloatingBar();
                    }
                });
            }

            // ========================================================
            // MOBILE COLLAPSIBLE CARDS (AJAX PAGINATION)
            // ========================================================
            function loadMobileCards(reset = false) {
                if (reset) {
                    mobilePage = 1;
                    $('#mobileCardsContainer').html(
                        '<div class="text-center py-4 text-muted small">Loading records...</div>');
                }

                $.get(getListApiUrl(), {
                    is_mobile: 'true',
                    page: mobilePage,
                    limit: 10,
                    mobile_search: ($('#mobileSearchInput').val() || '').trim(),
                    company_id: $('#filterCompany').val(),
                    status: $('#filterStatus').val()
                }, function(res) {
                    const rows = (res.data || []).map(normalizeRow);

                    if (reset) {
                        $('#mobileCardsContainer').empty();
                        visibleRowUids = [];
                    }

                    if (reset && rows.length === 0) {
                        $('#mobileCardsContainer').html(`
                            <div class="text-center py-5 text-muted">
                                <i class="fas fa-file-contract fs-2 mb-2 opacity-50 d-block"></i>
                                No records found.
                            </div>
                        `);
                        $('#mobileLoadMoreWrap').addClass('d-none');
                        syncHeaderAndFloatingBar();
                        return;
                    }

                    let html = '';
                    rows.forEach(row => {
                        rowsMap.set(row.uid, row);
                        if (!visibleRowUids.includes(row.uid)) visibleRowUids.push(row.uid);

                        const isSel = selectedItems.has(row.uid);
                        const isAl = row.record_type === 'allotment';
                        const safeCollapseId = `mCardBody_${row.uid}`;

                        html += `
                            <div class="mobile-agree-card ${isAl ? 'is-allotment-card' : ''} ${isSel ? 'is-selected' : ''}" data-card-uid="${escHtml(row.uid)}">
                                <div class="p-2">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="d-flex align-items-start gap-2 overflow-hidden">
                                            <input type="checkbox" class="form-check-input mt-1 row-agree-chk"
                                                data-uid="${escHtml(row.uid)}" data-id="${row.id}" data-type="${row.record_type}" ${isSel ? 'checked' : ''}>
                                            <div class="overflow-hidden">
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    ${activeTab === 'all' ? renderTypeBadge(row.record_type) : ''}
                                                    <span class="fw-bold text-dark text-truncate" style="font-size: 13px;">${escHtml(row.doc_no)}</span>
                                                </div>
                                                <div class="small fw-semibold text-primary text-truncate">${escHtml(row.customer_name)} (${escHtml(row.customer_id_code)})</div>
                                                <div class="small text-muted">Date: ${escHtml(row.agreement_date)} | PB: ${escHtml(row.passbook_no)}</div>
                                            </div>
                                        </div>
                                        <div class="text-end flex-shrink-0">
                                            ${renderStatusBadge(row.status)}
                                            <button type="button" class="btn btn-sm btn-light border mt-1 d-block ms-auto py-0 px-2"
                                                data-bs-toggle="collapse" data-bs-target="#${safeCollapseId}">
                                                <i class="fas fa-chevron-down small"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="collapse mt-2 pt-2 border-top" id="${safeCollapseId}">
                                        <div class="row g-1 small mb-2">
                                            <div class="col-6"><span class="text-muted">Plot(s):</span> <strong>${escHtml(row.plot_numbers)}</strong></div>
                                            <div class="col-6"><span class="text-muted">Company:</span> <strong>${escHtml(row.company_code)}</strong></div>
                                            <div class="col-6"><span class="text-muted">Khata:</span> <strong>${escHtml(row.khata_no)}</strong></div>
                                            <div class="col-6"><span class="text-muted">Khesra:</span> <strong>${escHtml(row.khesra_no)}</strong></div>
                                            <div class="col-12"><span class="text-muted">Branch:</span> ${escHtml(row.branch_name)}</div>
                                        </div>

                                        <div class="bg-light rounded p-2 mb-2 border">
                                            ${renderAuditChip(row)}
                                        </div>

                                        <div class="d-flex justify-content-end pt-1">
                                            ${renderRowActions(row, true)}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    });

                    $('#mobileCardsContainer').append(html);
                    $('#mobileLoadMoreWrap').toggleClass('d-none', !res.has_more);
                    syncHeaderAndFloatingBar();
                });
            }

            $('#btnMobileLoadMore').on('click', function() {
                mobilePage++;
                loadMobileCards(false);
            });

            $('#mobileSearchInput').on('input', function() {
                clearTimeout(mobileSearchTimer);
                mobileSearchTimer = setTimeout(() => loadMobileCards(true), 350);
            });

            $('#btnMobileSearchClear').on('click', function() {
                $('#mobileSearchInput').val('');
                loadMobileCards(true);
            });

            $('#btnApplyFilters').on('click', function() {
                clearSelection();
                if (desktopTable) desktopTable.ajax.reload();
                loadMobileCards(true);
            });

            $('#btnResetFilters').on('click', function() {
                $('#filterCompany').val('');
                $('#filterStatus').val('');
                $('#mobileSearchInput').val('');
                clearSelection();
                if (desktopTable) desktopTable.ajax.reload();
                loadMobileCards(true);
            });

            // ========================================================
            // SELECTION & BOTTOM FLOATING ACTION BAR LOGIC
            // ========================================================
            function clearSelection() {
                selectedItems.clear();
                $('.row-agree-chk').prop('checked', false);
                $('.mobile-agree-card').removeClass('is-selected');
                $('#chkSelectAllDesktop').prop('checked', false);
                syncHeaderAndFloatingBar();
            }

            function syncHeaderAndFloatingBar() {
                const count = selectedItems.size;
                $('#selectedCountBadge').text(`${count} Selected`);
                $('#floatingBulkBar').toggleClass('show', count > 0);

                const allVisibleSelected = visibleRowUids.length > 0 && visibleRowUids.every(u => selectedItems.has(u));
                $('#chkSelectAllDesktop').prop('checked', allVisibleSelected);

                $('#btnFloatSelectAll').html(
                    allVisibleSelected ?
                    '<i class="fas fa-times-circle me-1"></i> Deselect All' :
                    '<i class="fas fa-check-double me-1"></i> Select All'
                );
            }

            $(document).on('change', '.row-agree-chk', function() {
                const uid = String($(this).data('uid'));
                const id = Number($(this).data('id'));
                const type = String($(this).data('type'));
                const checked = $(this).is(':checked');

                if (checked) {
                    selectedItems.set(uid, {
                        id,
                        type
                    });
                } else {
                    selectedItems.delete(uid);
                }

                $(`.row-agree-chk[data-uid="${uid}"]`).prop('checked', checked);
                $(`.mobile-agree-card[data-card-uid="${uid}"]`).toggleClass('is-selected', checked);
                syncHeaderAndFloatingBar();
            });

            function toggleSelectAllVisible() {
                const allVisibleSelected = visibleRowUids.length > 0 && visibleRowUids.every(u => selectedItems.has(u));
                if (allVisibleSelected) {
                    visibleRowUids.forEach(uid => selectedItems.delete(uid));
                    $('.row-agree-chk').prop('checked', false);
                    $('.mobile-agree-card').removeClass('is-selected');
                } else {
                    visibleRowUids.forEach(uid => {
                        const row = rowsMap.get(uid);
                        if (row) selectedItems.set(uid, {
                            id: Number(row.id),
                            type: row.record_type
                        });
                    });
                    $('.row-agree-chk').prop('checked', true);
                    $('.mobile-agree-card').addClass('is-selected');
                }
                syncHeaderAndFloatingBar();
            }

            $('#chkSelectAllDesktop').on('change', toggleSelectAllVisible);
            $('#btnFloatSelectAll').on('click', toggleSelectAllVisible);

            function splitSelectedByType() {
                const agreementIds = [];
                const allotmentIds = [];
                selectedItems.forEach(item => {
                    if (item.type === 'allotment') allotmentIds.push(item.id);
                    else agreementIds.push(item.id);
                });
                return {
                    agreementIds,
                    allotmentIds
                };
            }

            // ========================================================
            // ROW & BULK ACTIONS (AGREEMENT + ALLOTMENT)
            // ========================================================
            function reloadAllViews() {
                clearSelection();
                if (desktopTable) desktopTable.ajax.reload(null, false);
                loadMobileCards(true);
            }

            window.printSingleDocument = function(id, type) {
                const token = encodeURIComponent(getAuthToken());
                const path = type === 'allotment' ? 'customer-allotments' : 'customer-agreements';
                window.open(`/${portalPrefix}/${path}/print/${id}?token=${token}`, '_blank');
                setTimeout(() => {
                    if (desktopTable) desktopTable.ajax.reload(null, false);
                    loadMobileCards(true);
                }, 2500);
            };

            $('#btnFloatPrintSelected').on('click', function() {
                if (selectedItems.size === 0) return;
                const {
                    agreementIds,
                    allotmentIds
                } = splitSelectedByType();
                const token = encodeURIComponent(getAuthToken());

                if (agreementIds.length > 0) {
                    window.open(
                        `/${portalPrefix}/customer-agreements/print-bulk?ids=${agreementIds.join(',')}&token=${token}`,
                        '_blank');
                }
                if (allotmentIds.length > 0) {
                    window.open(
                        `/${portalPrefix}/customer-allotments/print-bulk?ids=${allotmentIds.join(',')}&token=${token}`,
                        '_blank');
                }

                setTimeout(() => {
                    if (desktopTable) desktopTable.ajax.reload(null, false);
                    loadMobileCards(true);
                }, 3000);
            });

            window.approveDocument = function(id, type) {
                const apiBase = type === 'allotment' ? 'customer-allotments' : 'customer-agreements';
                const label = type === 'allotment' ? 'Allotment Letter' : 'Agreement';

                Swal.fire({
                    title: `Approve ${label}?`,
                    text: 'Status will change from Pending to Active.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#198754',
                    confirmButtonText: 'Yes, Approve'
                }).then(result => {
                    if (!result.isConfirmed) return;
                    $.post(`/api/v1/${apiBase}/${id}/approve`, function(res) {
                        Swal.fire('Approved!', res.message, 'success');
                        reloadAllViews();
                    }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Action failed.',
                        'error'));
                });
            };

            window.rejectDocument = function(id, type) {
                const apiBase = type === 'allotment' ? 'customer-allotments' : 'customer-agreements';
                const label = type === 'allotment' ? 'Allotment Letter' : 'Agreement';

                Swal.fire({
                    title: `Reject ${label}?`,
                    text: 'Status will change from Pending to Inactive.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Yes, Reject'
                }).then(result => {
                    if (!result.isConfirmed) return;
                    $.post(`/api/v1/${apiBase}/${id}/reject`, function(res) {
                        Swal.fire('Rejected!', res.message, 'success');
                        reloadAllViews();
                    }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Action failed.',
                        'error'));
                });
            };

            window.deleteSingleDocument = function(id, type) {
                const apiBase = type === 'allotment' ? 'customer-allotments' : 'customer-agreements';
                const label = type === 'allotment' ? 'Allotment Letter' : 'Agreement';

                Swal.fire({
                    title: `Delete ${label}?`,
                    text: 'This record will be moved to trash.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Yes, Delete'
                }).then(result => {
                    if (!result.isConfirmed) return;
                    $.ajax({
                        url: `/api/v1/${apiBase}/${id}`,
                        type: 'DELETE',
                        success: function(res) {
                            Swal.fire('Deleted!', res.message, 'success');
                            reloadAllViews();
                        },
                        error: xhr => Swal.fire('Error', xhr.responseJSON?.message ||
                            'Failed to delete.', 'error')
                    });
                });
            };

            $('#btnFloatDeleteSelected').on('click', function() {
                if (selectedItems.size === 0) return;
                const {
                    agreementIds,
                    allotmentIds
                } = splitSelectedByType();

                Swal.fire({
                    title: `Delete ${selectedItems.size} Selected Record(s)?`,
                    text: 'Selected records will be soft deleted.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Yes, Delete Selected'
                }).then(result => {
                    if (!result.isConfirmed) return;

                    const reqs = [];
                    if (agreementIds.length > 0) reqs.push($.post(
                        '/api/v1/customer-agreements/bulk-delete', {
                            ids: agreementIds
                        }));
                    if (allotmentIds.length > 0) reqs.push($.post(
                        '/api/v1/customer-allotments/bulk-delete', {
                            ids: allotmentIds
                        }));

                    $.when.apply($, reqs)
                        .done(() => {
                            Swal.fire('Deleted!', 'Selected records deleted successfully.',
                                'success');
                            reloadAllViews();
                        })
                        .fail(xhr => Swal.fire('Error', xhr?.responseJSON?.message ||
                            'Bulk delete failed.', 'error'));
                });
            });

            $('#btnFloatDeletePermanent').on('click', function() {
                if (selectedItems.size === 0) return;
                const {
                    agreementIds,
                    allotmentIds
                } = splitSelectedByType();

                Swal.fire({
                    title: `Permanently Delete ${selectedItems.size} Record(s)?`,
                    text: 'Warning: This cannot be undone and will permanently remove records from the database!',
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#b91c1c',
                    confirmButtonText: 'Yes, Delete Permanently'
                }).then(result => {
                    if (!result.isConfirmed) return;

                    const reqs = [];
                    if (agreementIds.length > 0) reqs.push($.post(
                        '/api/v1/customer-agreements/bulk-force-delete', {
                            ids: agreementIds
                        }));
                    if (allotmentIds.length > 0) reqs.push($.post(
                        '/api/v1/customer-allotments/bulk-force-delete', {
                            ids: allotmentIds
                        }));

                    $.when.apply($, reqs)
                        .done(() => {
                            Swal.fire('Permanently Deleted!',
                                'Selected records permanently removed.', 'success');
                            reloadAllViews();
                        })
                        .fail(xhr => Swal.fire('Error', xhr?.responseJSON?.message ||
                            'Permanent delete failed.', 'error'));
                });
            });

            $(document).ready(function() {
                loadInitContext();
            });
        })();
    </script>
@endpush
