@extends('layout.app')

@section('title', 'Customer Payments Ledger')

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

        .select2-container--default .select2-selection--single {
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

        /* All-Device Scrollable Modals */
        #custPayModal {
            z-index: 1065;
        }

        #custPayModal .modal-dialog {
            max-width: 820px;
            width: calc(100% - 20px);
            margin: 10px auto;
            height: auto;
            max-height: calc(100dvh - 20px);
        }

        #custPayModal .modal-content {
            max-height: calc(100dvh - 20px);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        #custPayModal .modal-header,
        #custPayModal .modal-footer {
            flex-shrink: 0;
        }

        #custPayModal .modal-body {
            flex: 1 1 auto;
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            padding: 12px 14px;
        }

        #custPayModal .form-label {
            margin-bottom: 3px;
            font-size: 12.5px;
        }

        #custPayModal .form-control,
        #custPayModal .form-select {
            min-height: 36px;
            padding: 5px 10px;
            font-size: 13.5px;
        }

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
        .mobile-cp-card {
            border: 1px solid #e2e8f0;
            border-left: 4px solid #0284c7;
            border-radius: 8px;
            background: #ffffff;
            margin-bottom: 8px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }

        .mobile-cp-card.is-selected {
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

        /* Compact DataTable Cells */
        #custPayTable th,
        #custPayTable td {
            padding: 7px 8px;
            font-size: 13px;
        }

        @media (max-width: 767.98px) {

            /* Edge-to-edge full height scrollable modal on mobile */
            #custPayModal .modal-dialog {
                width: 100vw;
                max-width: 100vw;
                height: 100dvh;
                max-height: 100dvh;
                margin: 0;
            }

            #custPayModal .modal-content {
                height: 100dvh;
                max-height: 100dvh;
                border-radius: 0;
            }

            #custPayModal .modal-header {
                padding: 10px 12px !important;
            }

            #custPayModal .modal-title {
                font-size: 15px;
            }

            #custPayModal .modal-body {
                padding: 10px !important;
            }

            #custPayModal .modal-footer {
                padding: 8px 10px !important;
                padding-bottom: calc(8px + env(safe-area-inset-bottom)) !important;
            }

            #custPayModal .modal-footer .btn {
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
        <!-- Top Header & Generate Button -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-book-open text-primary me-1"></i>Customer Payment Ledgers
                </h5>
                <small class="text-muted d-none d-sm-inline">Generate, view, manage and print Customer Payment Passbook
                    Sheets</small>
            </div>
            <div class="d-flex flex-wrap gap-1">
                <button type="button" class="btn btn-primary btn-sm d-none shadow-sm fw-semibold" id="btnOpenGenerateModal">
                    <i class="fas fa-plus-circle me-1"></i> Generate Payment Sheet
                </button>
            </div>
        </div>

        <!-- Compact Cascading Filters Card -->
        <div class="card border-0 shadow-sm mb-2">
            <div class="card-body p-2">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label small fw-semibold mb-0 text-muted">Company</label>
                        <select id="filterCompany" class="form-select form-select-sm">
                            <option value="">All Companies</option>
                        </select>
                    </div>
                    <div class="col-6 col-sm-6 col-lg-2">
                        <label class="form-label small fw-semibold mb-0 text-muted">Branch</label>
                        <select id="filterBranch" class="form-select form-select-sm">
                            <option value="">All Branches</option>
                        </select>
                    </div>
                    <div class="col-6 col-sm-6 col-lg-2">
                        <label class="form-label small fw-semibold mb-0 text-muted">Project</label>
                        <select id="filterProject" class="form-select form-select-sm">
                            <option value="">All Projects</option>
                        </select>
                    </div>
                    <div class="col-6 col-sm-6 col-lg-2">
                        <label class="form-label small fw-semibold mb-0 text-muted">Phase</label>
                        <select id="filterPhase" class="form-select form-select-sm">
                            <option value="">All Phases</option>
                        </select>
                    </div>
                    <div class="col-6 col-sm-12 col-lg-3 d-flex justify-content-end gap-1">
                        <button type="button" class="btn btn-outline-secondary btn-sm flex-fill flex-lg-grow-0"
                            id="btnResetFilters">
                            <i class="fas fa-rotate-left me-1"></i> Reset
                        </button>
                        <button type="button" class="btn btn-dark btn-sm flex-fill flex-lg-grow-0" id="btnApplyFilters">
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
                    <table id="custPayTable" class="table table-hover align-middle w-100 mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 34px;" class="text-center">
                                    <input type="checkbox" class="form-check-input" id="chkSelectAllDesktop"
                                        title="Select All">
                                </th>
                                <th>Customer</th>
                                <th>Passbook / Plot</th>
                                <th>Project / Phase</th>
                                <th>Company / Branch</th>
                                <th>Payment Summary</th>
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
                    placeholder="Search customer, code, passbook, project...">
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

    <!-- GENERATE / ADMIN EDIT MODAL (ALL-DEVICE RESPONSIVE & SCROLLABLE) -->
    <div class="modal fade" id="custPayModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form id="custPayForm" class="modal-content border-0 shadow-lg" autocomplete="off">
                <div class="modal-header bg-primary text-white py-2 px-3">
                    <h5 class="modal-title fw-bold mb-0" id="custPayModalTitle">
                        <i class="fas fa-book-open me-2"></i>Generate Customer Payment Sheet
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="cp_edit_id" value="">

                    <div class="row g-2">
                        <!-- 1. Company -->
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Select Company <span
                                    class="text-danger">*</span></label>
                            <select id="cp_company_id" class="form-select" required>
                                <option value="">-- Select Company --</option>
                            </select>
                        </div>

                        <!-- 2. Branch -->
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Select Branch <span class="text-danger">*</span></label>
                            <select id="cp_branch_id" class="form-select" required>
                                <option value="HO">Head Office</option>
                            </select>
                        </div>

                        <!-- 3. Project -->
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Select Project <span
                                    class="text-danger">*</span></label>
                            <select id="cp_project_id" class="form-select" required>
                                <option value="">-- Select Branch First --</option>
                            </select>
                        </div>

                        <!-- 4. Phase -->
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Select Phase <span class="text-danger">*</span></label>
                            <select id="cp_phase_id" class="form-select" required>
                                <option value="">-- Select Project First --</option>
                            </select>
                        </div>

                        <!-- 5. Customer (Matched from receipt_vouchers -> customers) -->
                        <div class="col-12">
                            <label class="form-label fw-semibold">
                                Select Customer <span class="text-danger">*</span>
                                <small class="text-muted fw-normal">(Name (Code - Passbook No.))</small>
                            </label>
                            <select id="cp_customer_key" class="form-select" required>
                                <option value="">-- Select Phase First --</option>
                            </select>
                        </div>
                    </div>

                    <!-- Optional Registry / Remarks Section (Shown to Admins in Edit Mode) -->
                    <div id="adminOptionalFieldsWrap" class="mt-3 pt-2 border-top d-none">
                        <div class="small fw-bold text-primary mb-2">
                            <i class="fas fa-edit me-1"></i>Optional Land &amp; Registry Details (Blank = "-")
                        </div>
                        <div class="row g-2">
                            <div class="col-6 col-sm-4">
                                <label class="form-label fw-semibold">Rakwa</label>
                                <input type="text" id="cp_rakwa" class="form-control" placeholder="-">
                            </div>
                            <div class="col-6 col-sm-4">
                                <label class="form-label fw-semibold">Date of Registry</label>
                                <input type="date" id="cp_date_of_registry" class="form-control">
                            </div>
                            <div class="col-6 col-sm-4">
                                <label class="form-label fw-semibold">Dispatch Date</label>
                                <input type="date" id="cp_dispatch_date" class="form-control">
                            </div>
                            <div class="col-6 col-sm-6">
                                <label class="form-label fw-semibold">Deed No.</label>
                                <input type="text" id="cp_deed_no" class="form-control" placeholder="-">
                            </div>
                            <div class="col-6 col-sm-6">
                                <label class="form-label fw-semibold">Link Deed No.</label>
                                <input type="text" id="cp_link_deed_no" class="form-control" placeholder="-">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Remarks</label>
                                <input type="text" id="cp_remarks" class="form-control" placeholder="-">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-between gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold" id="btnSubmitCustPayModal">
                        <i class="fas fa-eye me-1"></i> Generate &amp; View Sheet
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
                        <i class="fas fa-history me-2 text-warning"></i>Payment Sheet Audit Log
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

            function parseCustomerOptionKey(rawKey) {
                const parts = String(rawKey || '').split('|');
                const customerId = parts[0] ? Number(parts[0]) : null;
                const bookingId = parts[1] && Number(parts[1]) > 0 ? Number(parts[1]) : null;
                const passbookNo = parts.length > 2 ? parts.slice(2).join('|').trim() : '';
                return {
                    customerId,
                    bookingId,
                    passbookNo
                };
            }

            let initState = {
                is_admin_power: false,
                can_select_all_companies: false,
                default_company_id: null,
                default_branch_id: null,
                companies: [],
                permissions: {}
            };

            let desktopTable = null;
            let selectedIds = new Set();
            let visibleRowIds = [];
            let rowsMap = new Map();
            let mobilePage = 1;
            let mobileSearchTimer = null;
            let isPopulatingEdit = false;

            const $modal = $('#custPayModal');

            // ========================================================
            // 1. INIT CONTEXT
            // ========================================================
            function loadInitContext() {
                return $.get('/api/v1/cust-pay/init-context', function(res) {
                    if (res.status !== 'success') return;
                    initState = res.data;
                    const perms = initState.permissions || {};

                    if (perms.can_view) $('#btnOpenGenerateModal').removeClass('d-none');
                    if (perms.can_print) $('#btnFloatPrintSelected').removeClass('d-none');
                    if (perms.can_delete) $('#btnFloatDeleteSelected').removeClass('d-none');
                    if (perms.can_force_delete || initState.is_admin_power) $('#btnFloatDeletePermanent')
                        .removeClass('d-none');

                    let filterOpts = '<option value="">All Companies</option>';
                    let modalCompOpts = '<option value="">-- Select Company --</option>';

                    (initState.companies || []).forEach(c => {
                        const label = `${escHtml(c.company_name)} (${escHtml(c.company_code)})`;
                        filterOpts += `<option value="${c.id}">${label}</option>`;
                        modalCompOpts += `<option value="${c.id}">${label}</option>`;
                    });

                    $('#filterCompany').html(filterOpts);
                    $('#cp_company_id').html(modalCompOpts);

                    initModalSelect2();
                    if (perms.can_view) {
                        initDesktopDataTable();
                        loadMobileCards(true);
                    } else {
                        $('#mobileCardsContainer').html(
                            '<div class="alert alert-danger small">Unauthorized! View permission required.</div>'
                            );
                    }
                });
            }

            // ========================================================
            // 2. FILTER STRIP CASCADING
            // ========================================================
            $('#filterCompany').on('change', function() {
                const cId = $(this).val();
                $('#filterBranch').html('<option value="">All Branches</option>');
                $('#filterProject').html('<option value="">All Projects</option>');
                $('#filterPhase').html('<option value="">All Phases</option>');
                if (!cId) return;

                $.get('/api/v1/cust-pay/branches', {
                    company_id: cId
                }, function(res) {
                    let html = '<option value="">All Branches</option>';
                    (res.data || []).forEach(b => {
                        html += `<option value="${escHtml(b.id)}">${escHtml(b.text)}</option>`;
                    });
                    $('#filterBranch').html(html);
                });
            });

            $('#filterBranch').on('change', function() {
                const cId = $('#filterCompany').val();
                const bId = $(this).val();
                $('#filterProject').html('<option value="">All Projects</option>');
                $('#filterPhase').html('<option value="">All Phases</option>');
                if (!cId) return;

                const params = {
                    company_id: cId
                };
                if (bId !== '') params.branch_id = bId;

                $.get('/api/v1/cust-pay/projects', params, function(res) {
                    let html = '<option value="">All Projects</option>';
                    (res.data || []).forEach(p => {
                        html += `<option value="${escHtml(p.id)}">${escHtml(p.text)}</option>`;
                    });
                    $('#filterProject').html(html);
                });
            });

            $('#filterProject').on('change', function() {
                const pId = $(this).val();
                $('#filterPhase').html('<option value="">All Phases</option>');
                if (!pId) return;

                $.get('/api/v1/cust-pay/phases', {
                    project_id: pId
                }, function(res) {
                    let html = '<option value="">All Phases</option>';
                    (res.data || []).forEach(ph => {
                        html +=
                        `<option value="${escHtml(ph.id)}">${escHtml(ph.text)}</option>`;
                    });
                    $('#filterPhase').html(html);
                });
            });

            $('#btnApplyFilters').on('click', function() {
                clearSelection();
                if (desktopTable) desktopTable.ajax.reload();
                loadMobileCards(true);
            });

            $('#btnResetFilters').on('click', function() {
                $('#filterCompany').val('');
                $('#filterBranch').html('<option value="">All Branches</option>');
                $('#filterProject').html('<option value="">All Projects</option>');
                $('#filterPhase').html('<option value="">All Phases</option>');
                $('#mobileSearchInput').val('');
                clearSelection();
                if (desktopTable) desktopTable.ajax.reload();
                loadMobileCards(true);
            });

            // ========================================================
            // 3. MODAL SELECT2 & CASCADING LOADERS
            // ========================================================
            function initModalSelect2() {
                $('#cp_company_id').select2({
                    dropdownParent: $modal,
                    placeholder: '-- Select Company --',
                    allowClear: initState.can_select_all_companies
                });

                $('#cp_branch_id').select2({
                    dropdownParent: $modal,
                    placeholder: '-- Select Branch --'
                });

                $('#cp_project_id').select2({
                    dropdownParent: $modal,
                    placeholder: '-- Select Project --',
                    allowClear: true
                });

                $('#cp_phase_id').select2({
                    dropdownParent: $modal,
                    placeholder: '-- Select Phase --',
                    allowClear: true
                });

                $('#cp_customer_key').select2({
                    dropdownParent: $modal,
                    placeholder: 'Search Customer Name, Code or Passbook...',
                    allowClear: true,
                    ajax: {
                        url: '/api/v1/cust-pay/customers',
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                q: params.term || '',
                                company_id: $('#cp_company_id').val(),
                                branch_id: $('#cp_branch_id').val() || 'HO',
                                project_id: $('#cp_project_id').val() || '',
                                phase_id: $('#cp_phase_id').val() || ''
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
            }

            function loadModalBranches(companyId, preselect = 'HO') {
                const $el = $('#cp_branch_id');
                $el.html('<option value="HO">Loading...</option>').trigger('change.select2');
                if (!companyId) {
                    $el.html('<option value="HO">Head Office</option>').trigger('change.select2');
                    return $.Deferred().resolve().promise();
                }

                return $.get('/api/v1/cust-pay/branches', {
                    company_id: companyId
                }, function(res) {
                    let html = '';
                    (res.data || []).forEach(b => {
                        html += `<option value="${escHtml(b.id)}">${escHtml(b.text)}</option>`;
                    });
                    if (!html) html = '<option value="HO">Head Office</option>';
                    $el.html(html);
                    const target = (preselect !== null && preselect !== undefined && preselect !== '') ? String(
                        preselect) : 'HO';
                    $el.val(target).trigger('change.select2');
                });
            }

            function loadModalProjects(companyId, branchId, preselect = null) {
                const $el = $('#cp_project_id');
                $el.html('<option value="">Loading projects...</option>').trigger('change.select2');
                if (!companyId) {
                    $el.html('<option value="">-- Select Company First --</option>').trigger('change.select2');
                    return $.Deferred().resolve().promise();
                }

                return $.get('/api/v1/cust-pay/projects', {
                    company_id: companyId,
                    branch_id: branchId || 'HO'
                }, function(res) {
                    const rows = res.data || [];
                    let html = '<option value="">-- Select Project --</option>';
                    rows.forEach(p => {
                        html += `<option value="${escHtml(p.id)}">${escHtml(p.text)}</option>`;
                    });
                    $el.html(html);

                    if (preselect) {
                        $el.val(String(preselect)).trigger('change.select2');
                    } else if (rows.length === 1 && !isPopulatingEdit) {
                        $el.val(String(rows[0].id)).trigger('change');
                    } else {
                        $el.val('').trigger('change.select2');
                    }
                });
            }

            function loadModalPhases(projectId, preselect = null) {
                const $el = $('#cp_phase_id');
                $el.html('<option value="">Loading phases...</option>').trigger('change.select2');
                if (!projectId) {
                    $el.html('<option value="">-- Select Project First --</option>').trigger('change.select2');
                    return $.Deferred().resolve().promise();
                }

                return $.get('/api/v1/cust-pay/phases', {
                    project_id: projectId
                }, function(res) {
                    const rows = res.data || [];
                    let html = '<option value="">-- Select Phase --</option>';
                    rows.forEach(ph => {
                        html += `<option value="${escHtml(ph.id)}">${escHtml(ph.text)}</option>`;
                    });
                    $el.html(html);

                    if (preselect) {
                        $el.val(String(preselect)).trigger('change.select2');
                    } else if (rows.length === 1 && !isPopulatingEdit) {
                        $el.val(String(rows[0].id)).trigger('change');
                    } else {
                        $el.val('').trigger('change.select2');
                    }
                });
            }

            // Modal Cascade Change Events
            $('#cp_company_id').on('change', function() {
                if (isPopulatingEdit) return;
                const cId = $(this).val();
                $('#cp_project_id').html('<option value="">-- Select Branch First --</option>').trigger(
                    'change.select2');
                $('#cp_phase_id').html('<option value="">-- Select Project First --</option>').trigger(
                    'change.select2');
                $('#cp_customer_key').val(null).empty().trigger('change.select2');

                loadModalBranches(cId, 'HO').done(function() {
                    if (cId) {
                        loadModalProjects(cId, $('#cp_branch_id').val() || 'HO', null);
                    }
                });
            });

            $('#cp_branch_id').on('change', function() {
                if (isPopulatingEdit) return;
                const cId = $('#cp_company_id').val();
                const bId = $(this).val() || 'HO';
                $('#cp_phase_id').html('<option value="">-- Select Project First --</option>').trigger(
                    'change.select2');
                $('#cp_customer_key').val(null).empty().trigger('change.select2');
                loadModalProjects(cId, bId, null);
            });

            $('#cp_project_id').on('change', function() {
                if (isPopulatingEdit) return;
                $('#cp_customer_key').val(null).empty().trigger('change.select2');
                loadModalPhases($(this).val(), null);
            });

            $('#cp_phase_id').on('change', function() {
                if (isPopulatingEdit) return;
                $('#cp_customer_key').val(null).empty().trigger('change.select2');
            });

            // ========================================================
            // 4. OPEN GENERATE / ADMIN EDIT MODAL
            // ========================================================
            $('#btnOpenGenerateModal').on('click', function() {
                isPopulatingEdit = false;
                $('#custPayForm')[0].reset();
                $('#cp_edit_id').val('');
                $('#adminOptionalFieldsWrap').addClass('d-none');
                $('#custPayModalTitle').html(
                    '<i class="fas fa-book-open me-2"></i>Generate Customer Payment Sheet');
                $('#btnSubmitCustPayModal').html('<i class="fas fa-eye me-1"></i> Generate &amp; View Sheet');

                $('#cp_project_id').html('<option value="">-- Select Branch First --</option>').trigger(
                    'change.select2');
                $('#cp_phase_id').html('<option value="">-- Select Project First --</option>').trigger(
                    'change.select2');
                $('#cp_customer_key').val(null).empty().trigger('change.select2');

                const companies = initState.companies || [];
                let defaultCompId = '';
                if (!initState.can_select_all_companies && companies.length > 0) {
                    defaultCompId = String(companies[0].id);
                    $('#cp_company_id').prop('disabled', true);
                } else {
                    $('#cp_company_id').prop('disabled', false);
                    if (initState.default_company_id && companies.some(c => String(c.id) === String(initState
                            .default_company_id))) {
                        defaultCompId = String(initState.default_company_id);
                    } else if (companies.length === 1) {
                        defaultCompId = String(companies[0].id);
                    }
                }

                $('#cp_company_id').val(defaultCompId).trigger('change');
                $modal.find('.modal-body').scrollTop(0);
                $modal.modal('show');
            });

            window.openEditCustPayModal = function(id) {
                Swal.fire({
                    title: 'Loading details...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.get(`/api/v1/cust-pay/${id}`, function(res) {
                    Swal.close();
                    if (res.status !== 'success' || !res.record) {
                        return Swal.fire('Error', 'Unable to load payment sheet details.', 'error');
                    }

                    const rec = res.record;
                    const doc = res.document || {};
                    const cached = rowsMap.get(Number(id));

                    isPopulatingEdit = true;
                    $('#cp_edit_id').val(rec.id);
                    $('#adminOptionalFieldsWrap').removeClass('d-none');
                    $('#custPayModalTitle').html(
                        '<i class="fas fa-edit me-2"></i>Edit Customer Payment Sheet');
                    $('#btnSubmitCustPayModal').html(
                        '<i class="fas fa-save me-1"></i> Update Payment Sheet');

                    $('#cp_rakwa').val(rec.rakwa || '');
                    $('#cp_remarks').val(rec.remarks || '');
                    $('#cp_date_of_registry').val(rec.date_of_registry || '');
                    $('#cp_deed_no').val(rec.deed_no || '');
                    $('#cp_link_deed_no').val(rec.link_deed_no || '');
                    $('#cp_dispatch_date').val(rec.dispatch_date || '');

                    $('#cp_company_id').prop('disabled', !initState.can_select_all_companies);
                    $('#cp_company_id').val(String(rec.company_id)).trigger('change.select2');

                    const pbVal = rec.passbook_no || '';
                    const optVal = `${rec.customer_id}|${rec.booking_id || 0}|${pbVal}`;
                    const cName = doc.customer?.name || cached?.customer_name || 'Customer';
                    const cCode = doc.customer?.code || cached?.customer_code || rec.customer_id;
                    const optLabel = `${cName} (${cCode}${pbVal ? '-' + pbVal : ''})`;
                    $('#cp_customer_key').empty().append(new Option(optLabel, optVal, true, true)).trigger(
                        'change.select2');

                    $.when(
                        loadModalBranches(rec.company_id, rec.branch_id || 'HO'),
                        loadModalProjects(rec.company_id, rec.branch_id || 'HO', rec.project_id),
                        loadModalPhases(rec.project_id, rec.phase_id)
                    ).always(function() {
                        isPopulatingEdit = false;
                        $modal.find('.modal-body').scrollTop(0);
                        $modal.modal('show');
                    });
                }).fail(xhr => {
                    Swal.close();
                    Swal.fire('Error', xhr.responseJSON?.message || 'Failed to load record.', 'error');
                });
            };

            // Form Submit: Generate (View Draft) OR Admin Update
            $('#custPayForm').on('submit', function(e) {
                e.preventDefault();

                const editId = $('#cp_edit_id').val();
                const companyId = $('#cp_company_id').val();
                const branchId = $('#cp_branch_id').val() || 'HO';
                const projectId = $('#cp_project_id').val();
                const phaseId = $('#cp_phase_id').val();
                const custRaw = $('#cp_customer_key').val();

                if (!companyId || !projectId || !phaseId || !custRaw) {
                    return Swal.fire('Missing Fields',
                        'Please select Company, Branch, Project, Phase and Customer.', 'warning');
                }

                const parsed = parseCustomerOptionKey(custRaw);
                if (!parsed.customerId) {
                    return Swal.fire('Invalid Customer', 'Please re-select a valid customer.', 'warning');
                }

                const payload = {
                    company_id: companyId,
                    branch_id: branchId,
                    project_id: projectId,
                    phase_id: phaseId,
                    customer_id: parsed.customerId,
                    booking_id: parsed.bookingId,
                    passbook_no: parsed.passbookNo || null
                };

                if (editId) {
                    payload.rakwa = ($('#cp_rakwa').val() || '').trim() || null;
                    payload.remarks = ($('#cp_remarks').val() || '').trim() || null;
                    payload.date_of_registry = $('#cp_date_of_registry').val() || null;
                    payload.deed_no = ($('#cp_deed_no').val() || '').trim() || null;
                    payload.link_deed_no = ($('#cp_link_deed_no').val() || '').trim() || null;
                    payload.dispatch_date = $('#cp_dispatch_date').val() || null;

                    Swal.fire({
                        title: 'Updating Payment Sheet...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    $.ajax({
                        url: `/api/v1/cust-pay/${editId}`,
                        type: 'PUT',
                        data: payload
                    }).done(res => {
                        Swal.close();
                        if (res.status === 'success') {
                            $modal.modal('hide');
                            Swal.fire('Updated!', res.message || 'Record updated successfully.',
                                'success');
                            reloadAllViews();
                        } else {
                            Swal.fire('Error', res.message || 'Update failed.', 'error');
                        }
                    }).fail(xhr => {
                        Swal.close();
                        Swal.fire('Error', xhr.responseJSON?.message || 'Update failed.', 'error');
                    });
                } else {
                    sessionStorage.setItem('cust_pay_draft', JSON.stringify(payload));
                    window.location.href = `/${portalPrefix}/cust-pay/view?mode=draft`;
                }
            });

            // ========================================================
            // 5. SHARED RENDERERS (AUDIT CHIP + ROW ACTIONS)
            // ========================================================
            function renderAuditChip(row) {
                const creator = row.created_audit ? escHtml(row.created_audit.display) : '-';
                const printBadge = row.print_count > 0 ?
                    `<span class="badge bg-info text-dark ms-1"><i class="fas fa-print me-1"></i>${row.print_count}</span>` :
                    `<span class="badge bg-light text-muted border ms-1">0 prints</span>`;

                return `
                    <div class="audit-chip d-inline-block" onclick="openAuditModal(${row.id})" title="Click to view Created & Printed History">
                        <div class="small fw-semibold text-primary text-truncate" style="max-width: 165px;">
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
                const viewUrl = `/${portalPrefix}/cust-pay/view?id=${row.id}`;

                let html = '<div class="d-inline-flex gap-1 flex-wrap justify-content-end">';

                if (perms.can_view) {
                    html +=
                        `<a href="${viewUrl}" class="${btnCls} btn-outline-primary" title="View Payment Sheet"><i class="fas fa-eye"></i></a>`;
                }

                if (perms.can_edit) {
                    html +=
                        `<button type="button" class="${btnCls} btn-outline-secondary" onclick="openEditCustPayModal(${row.id})" title="Edit (Admin)"><i class="fas fa-edit"></i></button>`;
                }

                if (perms.can_print) {
                    html +=
                        `<button type="button" class="${btnCls} btn-outline-dark" onclick="printSingleCustPay(${row.id})" title="Print PDF"><i class="fas fa-print"></i></button>`;
                }

                if (perms.can_delete) {
                    html +=
                        `<button type="button" class="${btnCls} btn-outline-danger" onclick="deleteSingleCustPay(${row.id})" title="Delete (Admin)"><i class="fas fa-trash"></i></button>`;
                }

                html += '</div>';
                return html;
            }

            window.openAuditModal = function(id) {
                const row = rowsMap.get(Number(id));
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

                $('#auditModalBody').html(`
                    <div class="mb-3 pb-2 border-bottom">
                        <div class="small text-muted">Customer &amp; Passbook</div>
                        <div class="fw-bold text-primary">${escHtml(row.customer_name)} (${escHtml(row.customer_code)})</div>
                        <div class="small text-muted">Passbook No: <strong>${escHtml(row.passbook_no)}</strong></div>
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
            // 6. DESKTOP DATATABLE
            // ========================================================
            function initDesktopDataTable() {
                if (desktopTable) {
                    desktopTable.ajax.reload();
                    return;
                }

                desktopTable = $('#custPayTable').DataTable({
                    processing: true,
                    serverSide: true,
                    ordering: false,
                    pageLength: 10,
                    ajax: {
                        url: '/api/v1/cust-pay',
                        type: 'GET',
                        data: function(d) {
                            d.company_id = $('#filterCompany').val();
                            d.branch_id = $('#filterBranch').val();
                            d.project_id = $('#filterProject').val();
                            d.phase_id = $('#filterPhase').val();
                        },
                        dataSrc: function(json) {
                            const rows = json.data || [];
                            visibleRowIds = rows.map(r => Number(r.id));
                            rows.forEach(r => rowsMap.set(Number(r.id), r));
                            return rows;
                        }
                    },
                    columns: [{
                            data: 'id',
                            className: 'text-center',
                            render: id => {
                                const checked = selectedIds.has(Number(id)) ? 'checked' : '';
                                return `<input type="checkbox" class="form-check-input row-cp-chk" data-id="${id}" ${checked}>`;
                            }
                        },
                        {
                            data: 'customer_name',
                            render: (val, _, row) => `
                                <div class="fw-bold text-dark">${escHtml(val)}</div>
                                <small class="text-muted">${escHtml(row.customer_code)} | ${escHtml(row.customer_mobile)}</small>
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
                            data: 'project_name',
                            render: (val, _, row) => `
                                <div class="small fw-semibold">${escHtml(val)}</div>
                                <small class="text-muted">${escHtml(row.phase_name)}</small>
                            `
                        },
                        {
                            data: 'company_code',
                            render: (val, _, row) => `
                                <div class="small fw-semibold">${escHtml(val)}</div>
                                <small class="text-muted">${escHtml(row.branch_name)}</small>
                            `
                        },
                        {
                            data: null,
                            render: (_, __, row) => `
                                <div class="small fw-bold text-success">Cr: ₹${escHtml(row.total_credit)}</div>
                                <div class="small text-danger">Dr: ₹${escHtml(row.total_debit)}</div>
                                <div class="small fw-bold text-primary">Bal: ₹${escHtml(row.net_balance)}</div>
                            `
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
            // 7. MOBILE COLLAPSIBLE CARDS
            // ========================================================
            function loadMobileCards(reset = false) {
                if (reset) {
                    mobilePage = 1;
                    $('#mobileCardsContainer').html(
                        '<div class="text-center py-4 text-muted small">Loading records...</div>');
                }

                $.get('/api/v1/cust-pay', {
                    is_mobile: 'true',
                    page: mobilePage,
                    limit: 10,
                    mobile_search: ($('#mobileSearchInput').val() || '').trim(),
                    company_id: $('#filterCompany').val(),
                    branch_id: $('#filterBranch').val(),
                    project_id: $('#filterProject').val(),
                    phase_id: $('#filterPhase').val()
                }, function(res) {
                    const rows = res.data || [];

                    if (reset) {
                        $('#mobileCardsContainer').empty();
                        visibleRowIds = [];
                    }

                    if (reset && rows.length === 0) {
                        $('#mobileCardsContainer').html(`
                            <div class="text-center py-5 text-muted">
                                <i class="fas fa-book-open fs-2 mb-2 opacity-50 d-block"></i>
                                No customer payment sheets found.
                            </div>
                        `);
                        $('#mobileLoadMoreWrap').addClass('d-none');
                        syncHeaderAndFloatingBar();
                        return;
                    }

                    let html = '';
                    rows.forEach(row => {
                        const idNum = Number(row.id);
                        rowsMap.set(idNum, row);
                        if (!visibleRowIds.includes(idNum)) visibleRowIds.push(idNum);

                        const isSel = selectedIds.has(idNum);
                        const collapseId = `mCpCard_${idNum}`;

                        html += `
                            <div class="mobile-cp-card ${isSel ? 'is-selected' : ''}" data-card-id="${idNum}">
                                <div class="p-2">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="d-flex align-items-start gap-2 overflow-hidden">
                                            <input type="checkbox" class="form-check-input mt-1 row-cp-chk" data-id="${idNum}" ${isSel ? 'checked' : ''}>
                                            <div class="overflow-hidden">
                                                <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">${escHtml(row.customer_name)}</div>
                                                <div class="small text-primary fw-semibold">${escHtml(row.customer_code)} | PB: ${escHtml(row.passbook_no)}</div>
                                                <div class="small text-muted text-truncate">${escHtml(row.project_name)} (${escHtml(row.phase_name)})</div>
                                            </div>
                                        </div>
                                        <div class="text-end flex-shrink-0">
                                            <span class="badge bg-primary">₹${escHtml(row.net_balance)}</span>
                                            <button type="button" class="btn btn-sm btn-light border mt-1 d-block ms-auto py-0 px-2"
                                                data-bs-toggle="collapse" data-bs-target="#${collapseId}">
                                                <i class="fas fa-chevron-down small"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="collapse mt-2 pt-2 border-top" id="${collapseId}">
                                        <div class="row g-1 small mb-2">
                                            <div class="col-6"><span class="text-muted">Plot(s):</span> <strong>${escHtml(row.plot_numbers)}</strong></div>
                                            <div class="col-6"><span class="text-muted">Company:</span> <strong>${escHtml(row.company_code)}</strong></div>
                                            <div class="col-6"><span class="text-muted">Credit:</span> <strong class="text-success">₹${escHtml(row.total_credit)}</strong></div>
                                            <div class="col-6"><span class="text-muted">Debit:</span> <strong class="text-danger">₹${escHtml(row.total_debit)}</strong></div>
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

            // ========================================================
            // 8. SELECTION & FLOATING BULK ACTIONS
            // ========================================================
            function clearSelection() {
                selectedIds.clear();
                $('.row-cp-chk').prop('checked', false);
                $('.mobile-cp-card').removeClass('is-selected');
                $('#chkSelectAllDesktop').prop('checked', false);
                syncHeaderAndFloatingBar();
            }

            function syncHeaderAndFloatingBar() {
                const count = selectedIds.size;
                $('#selectedCountBadge').text(`${count} Selected`);
                $('#floatingBulkBar').toggleClass('show', count > 0);

                const allVisibleSelected = visibleRowIds.length > 0 && visibleRowIds.every(id => selectedIds.has(id));
                $('#chkSelectAllDesktop').prop('checked', allVisibleSelected);

                $('#btnFloatSelectAll').html(
                    allVisibleSelected ?
                    '<i class="fas fa-times-circle me-1"></i> Deselect All' :
                    '<i class="fas fa-check-double me-1"></i> Select All'
                );
            }

            $(document).on('change', '.row-cp-chk', function() {
                const id = Number($(this).data('id'));
                const checked = $(this).is(':checked');
                if (checked) selectedIds.add(id);
                else selectedIds.delete(id);

                $(`.row-cp-chk[data-id="${id}"]`).prop('checked', checked);
                $(`.mobile-cp-card[data-card-id="${id}"]`).toggleClass('is-selected', checked);
                syncHeaderAndFloatingBar();
            });

            function toggleSelectAllVisible() {
                const allVisibleSelected = visibleRowIds.length > 0 && visibleRowIds.every(id => selectedIds.has(id));
                if (allVisibleSelected) {
                    visibleRowIds.forEach(id => selectedIds.delete(id));
                    $('.row-cp-chk').prop('checked', false);
                    $('.mobile-cp-card').removeClass('is-selected');
                } else {
                    visibleRowIds.forEach(id => selectedIds.add(id));
                    $('.row-cp-chk').prop('checked', true);
                    $('.mobile-cp-card').addClass('is-selected');
                }
                syncHeaderAndFloatingBar();
            }

            $('#chkSelectAllDesktop').on('change', toggleSelectAllVisible);
            $('#btnFloatSelectAll').on('click', toggleSelectAllVisible);

            function reloadAllViews() {
                clearSelection();
                if (desktopTable) desktopTable.ajax.reload(null, false);
                loadMobileCards(true);
            }

            window.printSingleCustPay = function(id) {
                const token = encodeURIComponent(getAuthToken());
                window.open(`/${portalPrefix}/cust-pay/print/${id}?token=${token}`, '_blank');
                setTimeout(() => {
                    if (desktopTable) desktopTable.ajax.reload(null, false);
                    loadMobileCards(true);
                }, 2500);
            };

            $('#btnFloatPrintSelected').on('click', function() {
                if (selectedIds.size === 0) return;
                const token = encodeURIComponent(getAuthToken());
                const idsStr = Array.from(selectedIds).join(',');
                window.open(`/${portalPrefix}/cust-pay/print-bulk?ids=${idsStr}&token=${token}`, '_blank');
                setTimeout(() => {
                    if (desktopTable) desktopTable.ajax.reload(null, false);
                    loadMobileCards(true);
                }, 3000);
            });

            window.deleteSingleCustPay = function(id) {
                Swal.fire({
                    title: 'Delete Payment Sheet?',
                    text: 'This record will be moved to trash.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Yes, Delete'
                }).then(result => {
                    if (!result.isConfirmed) return;
                    $.ajax({
                        url: `/api/v1/cust-pay/${id}`,
                        type: 'DELETE',
                        success: res => {
                            Swal.fire('Deleted!', res.message, 'success');
                            reloadAllViews();
                        },
                        error: xhr => Swal.fire('Error', xhr.responseJSON?.message ||
                            'Delete failed.', 'error')
                    });
                });
            };

            $('#btnFloatDeleteSelected').on('click', function() {
                if (selectedIds.size === 0) return;
                Swal.fire({
                    title: `Delete ${selectedIds.size} Selected Sheet(s)?`,
                    text: 'Selected records will be soft deleted.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Yes, Delete Selected'
                }).then(result => {
                    if (!result.isConfirmed) return;
                    $.post('/api/v1/cust-pay/bulk-delete', {
                        ids: Array.from(selectedIds)
                    }, function(res) {
                        Swal.fire('Deleted!', res.message, 'success');
                        reloadAllViews();
                    }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message ||
                        'Bulk delete failed.', 'error'));
                });
            });

            $('#btnFloatDeletePermanent').on('click', function() {
                if (selectedIds.size === 0) return;
                Swal.fire({
                    title: `Permanently Delete ${selectedIds.size} Sheet(s)?`,
                    text: 'Warning: This cannot be undone and will permanently remove records from the database!',
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#b91c1c',
                    confirmButtonText: 'Yes, Delete Permanently'
                }).then(result => {
                    if (!result.isConfirmed) return;
                    $.post('/api/v1/cust-pay/bulk-force-delete', {
                        ids: Array.from(selectedIds)
                    }, function(res) {
                        Swal.fire('Permanently Deleted!', res.message, 'success');
                        reloadAllViews();
                    }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message ||
                        'Permanent delete failed.', 'error'));
                });
            });

            $(document).ready(function() {
                loadInitContext();
            });
        })();
    </script>
@endpush
