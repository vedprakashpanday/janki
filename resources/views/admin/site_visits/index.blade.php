@extends('layout.app')

@section('content')
    <style>
        .mobile-card {
            border-left: 4px solid var(--brand-primary, #0d6efd);
            border-radius: 10px;
        }

        .floating-action-bar {
            position: fixed;
            bottom: 72px;
            left: 50%;
            transform: translateX(-50%);
            background: #fff;
            padding: 8px 16px;
            border-radius: 30px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            z-index: 1050;
            display: none;
            white-space: nowrap;
        }

        .select2-container {
            width: 100% !important;
            max-width: 100% !important;
        }

        .select2-container--default .select2-selection--single {
            width: 100% !important;
            height: 38px;
            border-color: #ced4da;
        }

        .select2-selection__rendered {
            line-height: 36px !important;
        }

        .select2-selection__arrow {
            height: 36px !important;
        }

        .preview-item {
            width: 60px;
            height: 60px;
        }

        .preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .remove-img,
        .remove-existing-img {
            width: 18px;
            height: 18px;
            font-size: 10px;
            line-height: 1;
            top: -5px;
            right: -5px;
            padding: 0;
            z-index: 10;
        }

        /* Modal Scroll Fix for All Devices (Mobile + Desktop) */
        .modal-dialog-scrollable {
            height: calc(100% - 1rem);
            max-height: calc(100dvh - 1rem);
        }

        .modal-dialog-scrollable .modal-content {
            max-height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .modal-dialog-scrollable .modal-body {
            overflow-y: auto !important;
            -webkit-overflow-scrolling: touch;
            flex: 1 1 auto;
            min-height: 0;
        }

        .modal-dialog-scrollable .modal-header,
        .modal-dialog-scrollable .modal-footer {
            flex-shrink: 0;
        }

        #printHeaderContainer {
            display: none;
        }

        /* Mobile Max-Screen Utilization */
        @media (max-width: 767.98px) {
            .sv-container {
                padding-left: 6px !important;
                padding-right: 6px !important;
            }
            .sv-header-bar {
                gap: 6px !important;
                margin-bottom: 10px !important;
            }
            .sv-header-title {
                font-size: 1rem !important;
            }
            .sv-icon-btn {
                width: 34px;
                height: 34px;
                padding: 0 !important;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            #global_month_filter {
                max-width: 125px !important;
                font-size: 12px !important;
                padding: 2px 6px !important;
            }
            .stats-panel .card-body {
                padding: 10px !important;
            }
            .mobile-card {
                padding: 10px !important;
                margin-bottom: 8px !important;
            }
            .modal-dialog {
                margin: 0.5rem !important;
                width: auto !important;
            }
        }

        @media print {
            body * {
                visibility: hidden;
            }

            .print-area,
            .print-area * {
                visibility: visible;
            }

            .print-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }

            .btn,
            .floating-action-bar,
            .modal,
            .stats-panel,
            .row-checkbox,
            th:first-child,
            td:first-child,
            th:last-child,
            td:last-child {
                display: none !important;
            }
        }
    </style>

    <div class="container-fluid sv-container px-1 px-md-3">
        <div id="printHeaderContainer">
            <x-print-header />
        </div>

        <!-- Top Header Bar -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 sv-header-bar">
            <h4 class="mb-0 text-dark fw-bold sv-header-title">
                <i class="fas fa-map-marked-alt text-primary me-1 me-md-2"></i> Site Visits
            </h4>
            <div class="d-flex gap-1 gap-md-2 align-items-center">
                <!-- Global Month Filter -->
                <input type="month" id="global_month_filter" class="form-control form-control-sm border-primary shadow-sm"
                    value="{{ date('Y-m') }}" style="max-width: 160px; height: 34px;" title="Filter by Month">

                <button class="btn btn-sm btn-outline-success sv-icon-btn secured-item" data-permission="sv_export"
                    onclick="exportExcel()" title="Export Excel">
                    <i class="fas fa-file-excel"></i><span class="d-none d-md-inline ms-1">Export</span>
                </button>
                <button class="btn btn-sm btn-outline-info sv-icon-btn secured-item" data-permission="sv_print"
                    onclick="printReport()" title="Print Report">
                    <i class="fas fa-print"></i><span class="d-none d-md-inline ms-1">Print</span>
                </button>

                <button class="btn btn-sm btn-primary sv-icon-btn" id="addSiteVisitBtnDirect" style="display: none;"
                    onclick="openAddModal()" title="Add Site Visit">
                    <i class="fas fa-plus"></i><span class="d-none d-md-inline ms-1">Add Site Visit</span>
                </button>
                <button class="btn btn-sm btn-warning text-dark sv-icon-btn" id="addSiteVisitBtnRequest"
                    style="display: none;" onclick="openAddModal()" title="Request Site Visit">
                    <i class="fas fa-paper-plane"></i><span class="d-none d-md-inline ms-1">Request Site Visit</span>
                </button>
            </div>
        </div>

        <!-- Admin / Approver Filter Panel -->
        <div class="card shadow-sm border-0 mb-3 bg-light stats-panel" id="admin_only_filter_section" style="display: none;">
            <div class="card-body p-2 p-md-3">
                <div class="row g-2 mb-2">
                    <div class="col-6 col-md-3">
                        <label class="small fw-bold mb-1">Company</label>
                        <select class="form-control filter-select" id="filter_company_id"></select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="small fw-bold mb-1">Branch</label>
                        <select class="form-control filter-select" id="filter_branch_id" disabled></select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="small fw-bold mb-1">Department</label>
                        <select class="form-control filter-select" id="filter_department_id" disabled></select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="small fw-bold mb-1">Designation</label>
                        <select class="form-control filter-select" id="filter_designation_id" disabled></select>
                    </div>
                </div>
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3">
                        <label class="small fw-bold mb-1">Employee</label>
                        <select class="form-control" id="filter_employee_id" disabled></select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="small fw-bold mb-1">Start Date</label>
                        <input type="date" class="form-control form-control-sm" id="filter_start_date" style="height:38px;">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="small fw-bold mb-1">End Date</label>
                        <input type="date" class="form-control form-control-sm" id="filter_end_date" style="height:38px;">
                    </div>
                    <div class="col-6 col-md-2">
                        <button class="btn btn-dark w-100 fw-bold" id="apply_filter_btn" style="height:38px;" title="Apply Filter">
                            <i class="fas fa-filter"></i><span class="d-none d-md-inline ms-1">Apply Filter</span>
                        </button>
                    </div>
                    <div class="col-6 col-md-3">
                        <button class="btn btn-info text-white w-100 fw-bold" id="generate_report_btn"
                            style="display: none; height:38px;" title="Generate Report">
                            <i class="fas fa-file-invoice"></i><span class="d-none d-md-inline ms-1">Generate Report</span>
                        </button>
                    </div>
                </div>

                <!-- Stats Container -->
                <div class="row g-2 mt-2 text-center" id="stats_container" style="display: none;">
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <small class="text-muted d-block">Total Visits</small>
                            <h5 class="mb-0 text-dark fw-bold" id="stat_total_visits">0</h5>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <small class="text-muted d-block">Approved Visits</small>
                            <h5 class="mb-0 text-success fw-bold" id="stat_approved_visits">0</h5>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <small class="text-muted d-block">Total Amount</small>
                            <h5 class="mb-0 text-dark fw-bold" id="stat_total_amount">₹0</h5>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <small class="text-muted d-block">Approved Amount</small>
                            <h5 class="mb-0 text-success fw-bold" id="stat_approved_amount">₹0</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Data Card -->
        <div class="card shadow-sm border-0 print-area">
            <div class="card-body p-0">
                <div class="d-none d-print-block mb-3">
                    <x-print-header />
                    <h4 class="text-center mt-2 border-bottom pb-2 fw-bold text-uppercase">Site Visits Report</h4>
                </div>

                <!-- Desktop Table -->
                <div class="d-none d-md-block table-responsive p-3">
                    <table class="table table-hover align-middle w-100" id="desktopTable">
                        <thead class="bg-light text-secondary" style="font-size: 12px; text-transform: uppercase;">
                            <tr>
                                <th><input type="checkbox" id="selectAllDesktop"></th>
                                <th>Date & Time</th>
                                <th>Employee</th>
                                <th>Project & Phase</th>
                                <th>Customer Name</th>
                                <th>Contact</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <!-- Mobile Cards -->
                <div class="d-block d-md-none p-1 bg-light">
                    <div class="d-flex justify-content-between align-items-center px-2 py-1">
                        <div>
                            <input type="checkbox" id="selectAllMobile" class="form-check-input">
                            <label for="selectAllMobile" class="small fw-bold ms-1">Select All</label>
                        </div>
                    </div>
                    <div id="mobileCardsContainer"></div>
                    <div class="text-center mt-2 mb-3">
                        <button class="btn btn-outline-primary btn-sm rounded-pill px-4" id="loadMoreBtn"
                            style="display:none;">Load More</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Bulk Action Bar -->
    <div class="floating-action-bar" id="bulkActionBar">
        <span class="fw-bold me-2 text-dark small"><span id="selectedCount">0</span> Selected</span>
        <button class="btn btn-danger btn-sm rounded-pill secured-item" data-permission="sv_delete"
            onclick="bulkDelete()" title="Delete Selected">
            <i class="fas fa-trash"></i><span class="d-none d-md-inline ms-1">Delete Selected</span>
        </button>
    </div>

    <!-- Add / Edit Modal (Form directly as .modal-content for 100% smooth mobile scroll) -->
    <div class="modal fade" id="siteVisitModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form id="siteVisitForm" class="modal-content border-0 shadow" enctype="multipart/form-data">
                <input type="hidden" id="edit_visit_id" name="edit_visit_id">
                <input type="hidden" id="form_method" name="_method" value="POST" disabled>

                <div class="modal-header bg-light border-0 py-2 py-md-3">
                    <h5 class="modal-title fw-bold" id="modalTitle">Add Site Visit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-2 p-md-3">
                    <div class="row g-2 g-md-3">
                        <!-- Company -->
                        <div class="col-12 col-md-6">
                            <label class="small fw-bold mb-1">Company <span class="text-danger">*</span></label>
                            <select name="company_id" id="company_id" class="form-control" required></select>
                        </div>

                        <!-- Branch -->
                        <div class="col-12 col-md-6" id="modal_branch_wrap" style="display: none;">
                            <label class="small fw-bold mb-1">Branch</label>
                            <select name="branch_id" id="branch_id" class="form-control"></select>
                        </div>

                        <!-- Department -->
                        <div class="col-12 col-md-6" id="modal_dept_wrap" style="display: none;">
                            <label class="small fw-bold mb-1">Department <span class="text-danger">*</span></label>
                            <select name="department_id" id="department_id" class="form-control" required></select>
                        </div>

                        <!-- Designation -->
                        <div class="col-12 col-md-6" id="modal_desig_wrap" style="display: none;">
                            <label class="small fw-bold mb-1">Designation <span class="text-danger">*</span></label>
                            <select name="designation_id" id="designation_id" class="form-control" required></select>
                        </div>

                        <!-- Employee -->
                        <div class="col-12" id="modal_emp_wrap" style="display: none;">
                            <label class="small fw-bold mb-1">Employee <span class="text-danger">*</span></label>
                            <select name="employee_id" id="employee_id" class="form-control" required></select>
                        </div>

                        <!-- Project -->
                        <div class="col-12 col-md-6">
                            <label class="small fw-bold mb-1">Project <span class="text-danger">*</span></label>
                            <select name="project_id" id="project_id" class="form-control" required></select>
                        </div>

                        <!-- Phase -->
                        <div class="col-12 col-md-6">
                            <label class="small fw-bold mb-1">Phase <span class="text-danger">*</span></label>
                            <select name="phase_id" id="phase_id" class="form-control" required disabled></select>
                        </div>

                        <div class="col-6">
                            <label class="small fw-bold mb-1">Visit Date <span class="text-danger">*</span></label>
                            <input type="date" name="visit_date" id="visit_date" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="small fw-bold mb-1">Visit Time <span class="text-danger">*</span></label>
                            <input type="time" name="visit_time" id="visit_time" class="form-control" required>
                        </div>

                        <!-- Customer Name with Datalist -->
                        <div class="col-12 col-md-6">
                            <label class="small fw-bold mb-1">Customer Name <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" id="customer_name" class="form-control"
                                list="scheduled_customers_list" autocomplete="off" required>
                            <datalist id="scheduled_customers_list"></datalist>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="small fw-bold mb-1">Customer Contact <span class="text-danger">*</span></label>
                            <input type="text" name="customer_contact_number" id="customer_contact_number"
                                class="form-control" required>
                        </div>

                        <div class="col-12">
                            <label class="small fw-bold mb-1">Images (Any Format)</label>
                            <input type="file" id="image_upload" name="images[]" class="form-control" multiple
                                accept="image/*,.pdf">
                            <div id="existing_image_previews" class="mt-2 d-flex flex-wrap gap-2"></div>
                            <div id="image_previews" class="mt-2 d-flex flex-wrap gap-2"></div>
                            <small class="text-muted edit-image-note" style="display:none;">Uploading new images will
                                append to existing ones.</small>
                        </div>

                        <div class="col-12 pb-2">
                            <label class="small fw-bold mb-1">Description</label>
                            <textarea name="description" id="description" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-white p-2 p-md-3">
                    <button type="submit" class="btn btn-primary w-100 fw-bold" id="saveSubmitBtn">Save Visit</button>
                </div>
            </form>
        </div>
    </div>

    <!-- VIEW Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-0 py-2 py-md-3">
                    <h5 class="modal-title fw-bold">Site Visit Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-md-4"><small class="text-muted d-block">Employee</small><strong id="v_emp"></strong></div>
                        <div class="col-6 col-md-4"><small class="text-muted d-block">Project</small><strong id="v_project"></strong></div>
                        <div class="col-6 col-md-4"><small class="text-muted d-block">Phase / Site</small><strong id="v_phase"></strong></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6 col-md-4"><small class="text-muted d-block">Date & Time</small><strong id="v_datetime"></strong></div>
                        <div class="col-6 col-md-4"><small class="text-muted d-block">Customer & Contact</small><strong id="v_contact"></strong></div>
                        <div class="col-12 col-md-4"><small class="text-muted d-block">Status</small><strong id="v_status"></strong></div>
                    </div>
                    <div class="mb-3"><small class="text-muted d-block">Description</small><span id="v_desc"></span></div>
                    <div class="mb-3 bg-light p-2 rounded border">
                        <small class="text-muted d-block">Admin Remarks</small>
                        <strong id="v_remarks" class="text-danger"></strong>
                    </div>

                    <h6 class="fw-bold border-bottom pb-2 mt-3">Attached Images/Files</h6>
                    <div class="d-flex flex-wrap gap-2" id="v_images"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Approve/Reject Modal -->
    <div class="modal fade" id="actionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-0 py-2 py-md-3">
                    <h5 class="modal-title fw-bold" id="actionModalTitle">Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="bg-light p-2 rounded mb-3">
                        <label class="small text-muted fw-bold">Employee Description:</label>
                        <p id="emp_desc_display" class="mb-0 small"></p>
                    </div>
                    <input type="hidden" id="action_visit_id">
                    <input type="hidden" id="action_type">
                    <label class="small fw-bold mb-1">Remarks <span class="text-danger">*</span></label>
                    <textarea id="action_remarks" class="form-control" rows="3" required
                        placeholder="Enter reason for approval/rejection..."></textarea>
                </div>
                <div class="modal-footer border-0 p-2 p-md-3">
                    <button type="button" class="btn btn-dark w-100 fw-bold" onclick="submitAction()">Update Status</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Viewer Modal -->
    <div class="modal fade" id="reportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white border-0 py-2 py-md-3">
                    <h5 class="modal-title fw-bold"><i class="fas fa-chart-line me-2"></i> Employee Site Visit Report</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-2 p-md-4" id="reportModalBody"></div>
            </div>
        </div>
    </div>

    <!-- Date Details Click Modal -->
    <div class="modal fade" id="reportDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-0 py-2 py-md-3">
                    <h6 class="modal-title fw-bold"><i class="fas fa-info-circle text-primary me-2"></i> Entry Details</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="small text-muted d-block fw-bold border-bottom pb-1 mb-2">Employee Description</label>
                        <p class="mb-0 small text-dark" id="detail_emp_desc"></p>
                    </div>
                    <div class="p-3 bg-light rounded border border-danger">
                        <label class="small text-danger d-block fw-bold border-bottom border-danger pb-1 mb-2">Admin Remarks</label>
                        <p class="mb-0 small text-dark fw-bold" id="detail_admin_remark"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    const currentPath = window.location.pathname;
    const currentPortal = currentPath.startsWith('/employee') ? 'employee' : (currentPath.startsWith('/member') ? 'member' : 'admin');
    const isEmployee = (currentPortal === 'employee');

    $(document).ready(function() {
        let dataTable;
        let mobileData = [];
        let mobilePage = 0;
        const mobileLimit = 10;
        let scheduledCustomersData = [];
        let isProgrammaticChange = false;

        // ============================================================
        // 1. PERMISSIONS & UI INIT
        // ============================================================
        function applyUIPermissions() {
            if (typeof window.userPerms !== 'undefined' && typeof window.userGodMode !== 'undefined') {
                let perms = window.userPerms;
                let isGod = window.userGodMode;

                let hasDirect = isGod || perms.includes('sv_add_direct') || perms.includes('sv_add') || perms.includes('sv__add_direct');
                let hasRequest = isGod || perms.includes('sv_add_request') || perms.includes('sv__add_request');
                let canApproveReject = isGod || perms.includes('sv_appr') || perms.includes('sv_rej');

                if (hasDirect) {
                    $('#addSiteVisitBtnDirect').show();
                    $('#addSiteVisitBtnRequest').hide();
                } else if (hasRequest) {
                    $('#addSiteVisitBtnRequest').show();
                    $('#addSiteVisitBtnDirect').hide();
                } else {
                    $('#addSiteVisitBtnDirect').hide();
                    $('#addSiteVisitBtnRequest').hide();
                }

                if (!isEmployee || canApproveReject) {
                    $('#admin_only_filter_section').show();
                    initFilterDropdowns();
                } else {
                    $('#admin_only_filter_section').hide();
                }

                if (canApproveReject) {
                    $('#generate_report_btn').show();
                } else {
                    $('#generate_report_btn').hide();
                }
            } else {
                setTimeout(applyUIPermissions, 150);
            }
        }
        applyUIPermissions();

        // ============================================================
        // 2. HELPER: POPULATE SELECT2 WITHOUT TYPING
        // ============================================================
        function fillSelect($el, items, valueKey, textKey, placeholder, selectedVal = null) {
            $el.empty().append(new Option(placeholder, '', false, false));
            if (Array.isArray(items)) {
                items.forEach(item => {
                    let isSel = (selectedVal !== null && String(item[valueKey]) === String(selectedVal));
                    $el.append(new Option(item[textKey], item[valueKey], isSel, isSel));
                });
            }
            $el.trigger('change.select2');
        }

                let filtersInitialized = false;

        function initFilterDropdowns() {
            if (filtersInitialized) return;
            filtersInitialized = true;

            $('#filter_company_id').select2({ placeholder: 'All Companies', allowClear: true });
            $('#filter_branch_id').select2({ placeholder: 'All Branches', allowClear: true });
            $('#filter_department_id').select2({ placeholder: 'All Departments', allowClear: true });
            $('#filter_designation_id').select2({ placeholder: 'All Designations', allowClear: true });
            $('#filter_employee_id').select2({ placeholder: 'All Employees', allowClear: true });

            $.get('/api/v1/site-visits/search-company', function(res) {
                fillSelect($('#filter_company_id'), res.data || [], 'id', 'company_name', '');
            });

            $('#filter_company_id').off('change.svFilter').on('change.svFilter', function() {
                let compId = $(this).val();
                $('#filter_branch_id, #filter_department_id, #filter_designation_id, #filter_employee_id')
                    .empty().val('').prop('disabled', true).trigger('change.select2');
                if (!compId) return;

                $('#filter_branch_id').prop('disabled', false);
                $.get('/api/v1/site-visits/search-branch', { company_id: compId }, function(res) {
                    fillSelect($('#filter_branch_id'), res.data || [], 'id', 'branch_name', '');
                });
            });

            $('#filter_branch_id').off('change.svFilter').on('change.svFilter', function() {
                let compId = $('#filter_company_id').val();
                let branchId = $(this).val();
                $('#filter_department_id, #filter_designation_id, #filter_employee_id')
                    .empty().val('').prop('disabled', true).trigger('change.select2');
                if (!compId || !branchId) return;

                $('#filter_department_id').prop('disabled', false);
                $.get('/api/v1/site-visits/search-department', { company_id: compId, branch_id: branchId }, function(res) {
                    fillSelect($('#filter_department_id'), res.data || [], 'id', 'department_name', '');
                });
            });

            $('#filter_department_id').off('change.svFilter').on('change.svFilter', function() {
                let deptId = $(this).val();
                $('#filter_designation_id, #filter_employee_id')
                    .empty().val('').prop('disabled', true).trigger('change.select2');
                if (!deptId) return;

                $('#filter_designation_id').prop('disabled', false);
                $.get('/api/v1/site-visits/search-designation', { department_id: deptId }, function(res) {
                    fillSelect($('#filter_designation_id'), res.data || [], 'id', 'designation_name', '');
                });
            });

            $('#filter_designation_id').off('change.svFilter').on('change.svFilter', function() {
                let compId = $('#filter_company_id').val();
                let branchId = $('#filter_branch_id').val();
                let deptId = $('#filter_department_id').val();
                let desigId = $(this).val();
                $('#filter_employee_id').empty().val('').prop('disabled', true).trigger('change.select2');
                if (!desigId) return;

                $('#filter_employee_id').prop('disabled', false);
                $.get('/api/v1/site-visits/search-employee', {
                    company_id: compId,
                    branch_id: branchId,
                    department_id: deptId,
                    designation_id: desigId
                }, function(res) {
                    fillSelect($('#filter_employee_id'), res.data || [], 'id', 'full_name', '');
                });
            });
        }

        // ============================================================
        // 4. MODAL DROPDOWNS (STEP-BY-STEP CASCADING, NO TYPING)
        // ============================================================
        function initModalDropdowns() {
            const modalParent = $('#siteVisitModal');
            $('#company_id').select2({ dropdownParent: modalParent, placeholder: 'Select Company' });
            $('#branch_id').select2({ dropdownParent: modalParent, placeholder: 'Select Branch' });
            $('#department_id').select2({ dropdownParent: modalParent, placeholder: 'Select Department' });
            $('#designation_id').select2({ dropdownParent: modalParent, placeholder: 'Select Designation' });
            $('#employee_id').select2({ dropdownParent: modalParent, placeholder: 'Select Employee' });
            $('#project_id').select2({ dropdownParent: modalParent, placeholder: 'Select Project' });
            $('#phase_id').select2({ dropdownParent: modalParent, placeholder: 'Select Phase' });

            // Company Change -> Show Branch & Load Projects
            $('#company_id').on('change', function() {
                if (isProgrammaticChange) return;
                let compId = $(this).val();

                $('#branch_id, #department_id, #designation_id, #employee_id, #project_id, #phase_id').empty().trigger('change.select2');
                $('#phase_id').prop('disabled', true);

                if (!compId) {
                    $('#modal_branch_wrap, #modal_dept_wrap, #modal_desig_wrap, #modal_emp_wrap').hide();
                    return;
                }

                loadProjectsForModal(compId, null);

                $('#modal_branch_wrap').show();
                $('#modal_dept_wrap, #modal_desig_wrap, #modal_emp_wrap').hide();
                $.get('/api/v1/site-visits/search-branch', { company_id: compId }, function(res) {
                    fillSelect($('#branch_id'), res.data || [], 'id', 'branch_name', 'Select Branch');
                });
            });

            // Branch Change -> Show Department & Refresh Projects
            $('#branch_id').on('change', function() {
                if (isProgrammaticChange) return;
                let compId = $('#company_id').val();
                let branchId = $(this).val();

                $('#department_id, #designation_id, #employee_id').empty().trigger('change.select2');
                if (!compId || !branchId) {
                    $('#modal_dept_wrap, #modal_desig_wrap, #modal_emp_wrap').hide();
                    return;
                }

                loadProjectsForModal(compId, branchId);

                $('#modal_dept_wrap').show();
                $('#modal_desig_wrap, #modal_emp_wrap').hide();
                $.get('/api/v1/site-visits/search-department', { company_id: compId, branch_id: branchId }, function(res) {
                    fillSelect($('#department_id'), res.data || [], 'id', 'department_name', 'Select Department');
                });
            });

            // Department Change -> Show Designation
            $('#department_id').on('change', function() {
                if (isProgrammaticChange) return;
                let deptId = $(this).val();

                $('#designation_id, #employee_id').empty().trigger('change.select2');
                if (!deptId) {
                    $('#modal_desig_wrap, #modal_emp_wrap').hide();
                    return;
                }

                $('#modal_desig_wrap').show();
                $('#modal_emp_wrap').hide();
                $.get('/api/v1/site-visits/search-designation', { department_id: deptId }, function(res) {
                    fillSelect($('#designation_id'), res.data || [], 'id', 'designation_name', 'Select Designation');
                });
            });

            // Designation Change -> Show Employee
            $('#designation_id').on('change', function() {
                if (isProgrammaticChange) return;
                let compId = $('#company_id').val();
                let branchId = $('#branch_id').val();
                let deptId = $('#department_id').val();
                let desigId = $(this).val();

                $('#employee_id').empty().trigger('change.select2');
                if (!desigId) {
                    $('#modal_emp_wrap').hide();
                    return;
                }

                $('#modal_emp_wrap').show();
                $.get('/api/v1/site-visits/search-employee', {
                    company_id: compId,
                    branch_id: branchId,
                    department_id: deptId,
                    designation_id: desigId
                }, function(res) {
                    fillSelect($('#employee_id'), res.data || [], 'id', 'full_name', 'Select Employee');
                });
            });

            // Project Change -> Load Phases of that Project
            $('#project_id').on('change', function() {
                if (isProgrammaticChange) return;
                let projectId = $(this).val();
                $('#phase_id').empty().prop('disabled', true).trigger('change.select2');
                if (!projectId) return;

                loadPhasesForProject(projectId);
            });
        }
        initModalDropdowns();

        function loadProjectsForModal(companyId, branchId, selectedProjectId = null) {
            if (!companyId) return;
            $.get('/api/v1/site-visits/search-project', { company_id: companyId, branch_id: branchId }, function(res) {
                fillSelect($('#project_id'), res.data || [], 'id', 'project_name', 'Select Project', selectedProjectId);
            });
        }

        function loadPhasesForProject(projectId, selectedPhaseId = null) {
            if (!projectId) return;
            $('#phase_id').prop('disabled', false);
            $.get('/api/v1/site-visits/search-phase', { project_id: projectId }, function(res) {
                fillSelect($('#phase_id'), res.data || [], 'id', 'phase_name', 'Select Phase', selectedPhaseId);
            });
        }

        // ============================================================
        // 5. MONTH FILTER & REPORT GENERATION
        // ============================================================
        $('#global_month_filter').on('change', function() {
            if (dataTable) {
                dataTable.ajax.reload();
            } else {
                loadData();
            }
        });

        $('#generate_report_btn').click(function() {
            let btn = $(this);
            let originalText = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

            let payload = {
                filter_company_id: $('#filter_company_id').val(),
                filter_branch_id: $('#filter_branch_id').val(),
                filter_department_id: $('#filter_department_id').val(),
                filter_designation_id: $('#filter_designation_id').val(),
                filter_employee_id: $('#filter_employee_id').val(),
                filter_start_date: $('#filter_start_date').val(),
                filter_end_date: $('#filter_end_date').val(),
                filter_month: $('#global_month_filter').val()
            };

            $.post('/api/v1/site-visits/generate-report', payload, function(res) {
                if (res.success) {
                    $('#reportModalBody').html(res.html);
                    $('#reportModal').modal('show');
                } else {
                    Swal.fire('Error', res.message || 'Error generating report', 'error');
                }
            }).fail(function() {
                Swal.fire('Error', 'Server error generating report', 'error');
            }).always(function() {
                btn.prop('disabled', false).html(originalText);
            });
        });

        $(document).on('click', '.view-report-detail', function() {
            $('#detail_emp_desc').text($(this).data('desc'));
            $('#detail_admin_remark').text($(this).data('remark'));
            $('#reportDetailModal').modal('show');
        });

        // ============================================================
        // 6. SCHEDULED CUSTOMERS & DATE VALIDATION
        // ============================================================
        function fetchScheduledCustomersForDate() {
            let vDate = $('#visit_date').val();
            let empId = $('#employee_id').val() || window.userId;

            $('#scheduled_customers_list').empty();
            scheduledCustomersData = [];

            if (vDate && empId) {
                let editId = $('#edit_visit_id').val();
                if (!editId) {
                    $.post('/api/v1/site-visits/validate-date', { visit_date: vDate, employee_id: empId }, function(validateRes) {
                        if (!validateRes.valid) {
                            Swal.fire('Not Allowed', validateRes.message, 'warning');
                            $('#visit_date').val('');
                            return;
                        }
                        fetchCustomersAjax(vDate, empId);
                    });
                } else {
                    fetchCustomersAjax(vDate, empId);
                }
            }
        }

        function fetchCustomersAjax(dateVal, empVal) {
            $.post('/api/v1/site-visits/fetch-scheduled-customers', {
                visit_date: dateVal,
                employee_id: empVal
            }, function(res) {
                if (res.status === 'success' && res.data.length > 0) {
                    scheduledCustomersData = res.data;
                    let listHtml = '';
                    res.data.forEach(c => { listHtml += `<option value="${c.cust_name}">`; });
                    $('#scheduled_customers_list').html(listHtml);
                }
            });
        }

        $('#visit_date').on('change', fetchScheduledCustomersForDate);
        $('#employee_id').on('change', function() {
            if ($('#visit_date').val()) fetchScheduledCustomersForDate();
        });

        $('#customer_name').on('input change', function() {
            let selectedName = $(this).val();
            let matchedCustomer = scheduledCustomersData.find(c => c.cust_name === selectedName);
            if (matchedCustomer && matchedCustomer.mobile) {
                $('#customer_contact_number').val(matchedCustomer.mobile);
            }
        });

        // ============================================================
        // 7. IMAGE UPLOAD PREVIEW & DELETE
        // ============================================================
        let selectedFiles = new DataTransfer();
        $('#image_upload').on('change', function(e) {
            let files = e.target.files;
            for (let i = 0; i < files.length; i++) {
                selectedFiles.items.add(files[i]);
                let reader = new FileReader();
                reader.onload = function(event) {
                    let isPdf = files[i].type.includes('pdf');
                    let src = isPdf ? 'https://upload.wikimedia.org/wikipedia/commons/8/87/PDF_file_icon.svg' : event.target.result;
                    $('#image_previews').append(`
                        <div class="position-relative d-inline-block me-2 mb-2 preview-item" data-name="${files[i].name}">
                            <img src="${src}" class="rounded border bg-white p-1 shadow-sm">
                            <button type="button" class="btn btn-danger position-absolute rounded-circle remove-img" data-name="${files[i].name}"><i class="fas fa-times"></i></button>
                        </div>
                    `);
                };
                reader.readAsDataURL(files[i]);
            }
            this.files = selectedFiles.files;
        });

        $(document).on('click', '.remove-img', function() {
            let name = $(this).data('name');
            let newDt = new DataTransfer();
            for (let i = 0; i < selectedFiles.files.length; i++) {
                if (selectedFiles.files[i].name !== name) newDt.items.add(selectedFiles.files[i]);
            }
            selectedFiles = newDt;
            $('#image_upload')[0].files = selectedFiles.files;
            $(this).closest('.preview-item').remove();
        });

        $(document).on('click', '.remove-existing-img', function() {
            let imageId = $(this).data('id');
            let elementToRemove = $(this).closest('.preview-item');

            Swal.fire({
                title: 'Delete Image?',
                text: "Are you sure you want to delete this existing image?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#E53E3E',
                confirmButtonText: 'Yes, delete!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/api/v1/site-visits/image/${imageId}`,
                        type: 'DELETE',
                        success: function() { elementToRemove.remove(); },
                        error: function() { Swal.fire('Error', 'Failed to delete image', 'error'); }
                    });
                }
            });
        });

        // ============================================================
        // 8. DATATABLE & MOBILE CARDS
        // ============================================================
        function loadData() {
            if (window.innerWidth >= 768) {
                if (dataTable) dataTable.destroy();
                dataTable = $('#desktopTable').DataTable({
                    language: { infoFiltered: "" },
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: '/api/v1/site-visits',
                        data: function(d) {
                            if (!isEmployee || (window.userPerms && (window.userPerms.includes('sv_appr') || window.userPerms.includes('sv_rej')))) {
                                d.company_id = $('#filter_company_id').val();
                                d.branch_id = $('#filter_branch_id').val();
                                d.department_id = $('#filter_department_id').val();
                                d.designation_id = $('#filter_designation_id').val();
                            }
                            d.employee_id = $('#filter_employee_id').val();
                            d.month_start = $('#filter_start_date').val();
                            d.month_end = $('#filter_end_date').val();
                            d.filter_month = $('#global_month_filter').val();
                        }
                    },
                    columns: [
                        { data: null, render: d => `<input type="checkbox" class="row-checkbox form-check-input" value="${d.id}">`, orderable: false },
                        { data: null, render: d => `${d.visit_date} <br><small class="text-muted">${d.visit_time || ''}</small>` },
                        { data: null, render: d => d.employee ? d.employee.full_name : '<span class="text-danger">N/A</span>' },
                        {
                            data: null,
                            render: d => {
                                let proj = d.project ? `<div class="fw-bold text-primary small">${d.project.project_name}</div>` : '';
                                let phase = d.phase ? d.phase.phase_name : '<span class="text-danger">N/A</span>';
                                return proj + phase;
                            }
                        },
                        { data: 'customer_name', render: d => d ? d : 'N/A' },
                        { data: 'customer_contact_number' },
                        {
                            data: 'status',
                            render: d => {
                                let c = d === 'active' ? 'success' : (d === 'pending' ? 'warning' : 'danger');
                                return `<span class="badge bg-${c}">${d.toUpperCase()}</span>`;
                            }
                        },
                        { data: null, className: 'text-end', render: d => getActionButtons(d), orderable: false }
                    ],
                    drawCallback: function() {
                        if (typeof window.applyPermissions === 'function') window.applyPermissions();
                    }
                });
            } else {
                let params = {
                    length: -1,
                    filter_month: $('#global_month_filter').val(),
                    month_start: $('#filter_start_date').val(),
                    month_end: $('#filter_end_date').val(),
                    employee_id: $('#filter_employee_id').val()
                };
                if (!isEmployee || (window.userPerms && (window.userPerms.includes('sv_appr') || window.userPerms.includes('sv_rej')))) {
                    params.company_id = $('#filter_company_id').val();
                    params.branch_id = $('#filter_branch_id').val();
                    params.department_id = $('#filter_department_id').val();
                    params.designation_id = $('#filter_designation_id').val();
                }
                $.get('/api/v1/site-visits', params, function(res) {
                    mobileData = res.data || [];
                    mobilePage = 0;
                    $('#mobileCardsContainer').empty();
                    renderMobileCards();
                });
            }
        }

        function renderMobileCards() {
            let start = mobilePage * mobileLimit;
            let end = start + mobileLimit;
            let items = mobileData.slice(start, end);

            if (mobilePage === 0 && items.length === 0) {
                $('#mobileCardsContainer').html('<div class="text-center py-4 text-muted small">No site visits found.</div>');
                $('#loadMoreBtn').hide();
                return;
            }

            items.forEach(d => {
                let c = d.status === 'active' ? 'success' : (d.status === 'pending' ? 'warning' : 'danger');
                let custName = d.customer_name ? d.customer_name : 'N/A';
                let projName = d.project ? d.project.project_name + ' - ' : '';
                let phaseName = d.phase ? d.phase.phase_name : 'N/A';

                let html = `
                    <div class="card border-0 shadow-sm mobile-card">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div class="text-truncate pe-2">
                                <input type="checkbox" class="row-checkbox form-check-input me-1" value="${d.id}">
                                <span class="fw-bold small">${d.employee ? d.employee.full_name : 'Unknown'}</span>
                            </div>
                            <span class="badge bg-${c}" style="font-size:10px;">${d.status.toUpperCase()}</span>
                        </div>
                        <div class="small text-muted mb-1">
                            <i class="fas fa-map-marker-alt text-danger me-1"></i><strong>${projName}${phaseName}</strong>
                        </div>
                        <div class="small text-dark mb-1">
                            <i class="fas fa-user text-secondary me-1"></i>${custName}
                            <span class="mx-1">|</span>
                            <a href="tel:${d.customer_contact_number}" class="text-decoration-none"><i class="fas fa-phone text-success me-1"></i>${d.customer_contact_number}</a>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1 border-top pt-1">
                            <small class="text-muted"><i class="fas fa-calendar-alt me-1"></i>${d.visit_date} ${d.visit_time || ''}</small>
                            <div>${getActionButtons(d)}</div>
                        </div>
                    </div>
                `;
                $('#mobileCardsContainer').append(html);
            });

            if (end < mobileData.length) $('#loadMoreBtn').show();
            else $('#loadMoreBtn').hide();
            mobilePage++;
            if (typeof window.applyPermissions === 'function') window.applyPermissions();
        }

        $('#loadMoreBtn').click(renderMobileCards);
        setTimeout(() => { loadData(); }, 400);

        function getActionButtons(data) {
            let desc = data.description ? data.description.replace(/\\/g, "\\\\").replace(/'/g, "\\'").replace(/"/g, "&quot;").replace(/\n/g, '\\n').replace(/\r/g, '') : '';
            let remarks = data.remarks ? data.remarks.replace(/\\/g, "\\\\").replace(/'/g, "\\'").replace(/"/g, "&quot;").replace(/\n/g, '\\n').replace(/\r/g, '') : '';

            let btnAppr = `<button class="btn btn-sm ${data.status === 'active' ? 'btn-success text-white' : 'btn-outline-success'} secured-item" data-permission="sv_appr" title="Approve / Remarks" onclick="openActionModal(${data.id}, 'approve', '${desc}', '${remarks}')"><i class="fas fa-check-double"></i></button>`;
            let btnRej = `<button class="btn btn-sm ${data.status === 'inactive' ? 'btn-danger text-white' : 'btn-outline-danger'} secured-item" data-permission="sv_rej" title="Reject / Remarks" onclick="openActionModal(${data.id}, 'reject', '${desc}', '${remarks}')"><i class="fas fa-times-circle"></i></button>`;

            return `<div class="d-flex justify-content-end gap-1">
                <button class="btn btn-sm btn-info text-white" onclick="viewVisit(${data.id})" title="View"><i class="fas fa-eye"></i></button>
                <button class="btn btn-sm btn-secondary secured-item" data-permission="sv_edit" onclick="editVisit(${data.id})" title="Edit"><i class="fas fa-pen"></i></button>
                ${btnAppr} ${btnRej}
            </div>`;
        }

        // ============================================================
        // 9. VIEW, ADD, EDIT & SUBMIT
        // ============================================================
        window.viewVisit = function(id) {
            $.get(`/api/v1/site-visits/${id}`, function(res) {
                let d = res.data;
                $('#v_emp').text(d.employee ? d.employee.full_name : 'N/A');
                $('#v_project').text(d.project ? d.project.project_name : 'N/A');
                $('#v_phase').text(d.phase ? d.phase.phase_name : 'N/A');
                $('#v_datetime').text(`${d.visit_date} ${d.visit_time || ''}`);
                $('#v_contact').html((d.customer_name ? d.customer_name : 'N/A') + '<br><small>' + d.customer_contact_number + '</small>');
                $('#v_status').html(`<span class="badge bg-${d.status === 'active' ? 'success' : (d.status==='pending'?'warning':'danger')}">${d.status.toUpperCase()}</span>`);
                $('#v_desc').text(d.description || 'N/A');
                $('#v_remarks').text(d.remarks || 'No remarks provided.');

                let imgHtml = '';
                if (d.images && d.images.length > 0) {
                    d.images.forEach(i => {
                        let path = '/' + i.media_path;
                        let isPdf = path.includes('.pdf');
                        let src = isPdf ? 'https://upload.wikimedia.org/wikipedia/commons/8/87/PDF_file_icon.svg' : path;
                        imgHtml += `<a href="${path}" target="_blank"><img src="${src}" class="border rounded p-1 shadow-sm" style="width: 80px; height: 80px; object-fit: cover;"></a>`;
                    });
                } else {
                    imgHtml = '<small class="text-muted">No images attached.</small>';
                }
                $('#v_images').html(imgHtml);
                $('#viewModal').modal('show');
            });
        };

        window.openAddModal = function() {
            $('#siteVisitForm')[0].reset();
            $('#edit_visit_id').val('');
            $('#form_method').prop('disabled', true).val('POST');

            let isRequestOnly = !window.userGodMode && typeof window.userPerms !== 'undefined' && !window.userPerms.includes('sv_add_direct') && window.userPerms.includes('sv_add_request');
            $('#modalTitle').text(isRequestOnly ? 'Request Site Visit' : 'Add Site Visit');
            $('#saveSubmitBtn').text(isRequestOnly ? 'Submit Request' : 'Save Visit');

            $('.edit-image-note').hide();
            $('#image_previews, #existing_image_previews, #scheduled_customers_list').empty();
            selectedFiles = new DataTransfer();

            isProgrammaticChange = true;
            $('#company_id, #branch_id, #department_id, #designation_id, #employee_id, #project_id, #phase_id').empty().trigger('change.select2');
            $('#phase_id').prop('disabled', true);
            isProgrammaticChange = false;

            if (isEmployee && localStorage.getItem('emp_token')) {
                $('#modal_branch_wrap, #modal_dept_wrap, #modal_desig_wrap, #modal_emp_wrap').show();
                $('#company_id, #branch_id, #department_id, #designation_id, #employee_id').prop('disabled', true);

                $.ajax({
                    url: '/api/v1/employee/auth/me',
                    type: 'GET',
                    headers: { 'Authorization': 'Bearer ' + localStorage.getItem('emp_token') },
                    success: function(res) {
                        let emp = res.data;
                        if (!emp) return;

                        isProgrammaticChange = true;
                        if (emp.company_id) {
                            $('#company_id').append(new Option(emp.company_name || 'Company', emp.company_id, true, true)).trigger('change.select2');
                        }
                        if (emp.branch_id) {
                            $('#branch_id').append(new Option(emp.branch_name || 'Branch', emp.branch_id, true, true)).trigger('change.select2');
                        } else {
                            $('#branch_id').append(new Option('Head Office', 'null', true, true)).trigger('change.select2');
                        }
                        if (emp.department_id) {
                            $('#department_id').append(new Option(emp.department_name || 'Department', emp.department_id, true, true)).trigger('change.select2');
                        }
                        if (emp.designation_id) {
                            $('#designation_id').append(new Option(emp.designation_name || 'Designation', emp.designation_id, true, true)).trigger('change.select2');
                        }
                        if (emp.id) {
                            $('#employee_id').append(new Option(emp.name || 'Employee', emp.id, true, true)).trigger('change.select2');
                        }
                        isProgrammaticChange = false;

                        if (emp.company_id) {
                            loadProjectsForModal(emp.company_id, emp.branch_id || 'null');
                        }
                    },
                    error: function() {
                        $('#company_id, #branch_id, #department_id, #designation_id, #employee_id').prop('disabled', false);
                    }
                });
            } else {
                $('#company_id, #branch_id, #department_id, #designation_id, #employee_id').prop('disabled', false);
                $('#modal_branch_wrap, #modal_dept_wrap, #modal_desig_wrap, #modal_emp_wrap').hide();

                $.get('/api/v1/site-visits/search-company', function(res) {
                    fillSelect($('#company_id'), res.data || [], 'id', 'company_name', 'Select Company');
                });
            }

            $('#siteVisitModal').modal('show');
        };

        window.editVisit = function(id) {
            $.get(`/api/v1/site-visits/${id}`, function(res) {
                let d = res.data;
                $('#siteVisitForm')[0].reset();
                $('#edit_visit_id').val(d.id);
                $('#form_method').prop('disabled', false).val('PUT');

                $('#modalTitle').text('Edit Site Visit');
                $('#saveSubmitBtn').text('Update Visit');
                $('.edit-image-note').show();
                $('#image_previews, #existing_image_previews, #scheduled_customers_list').empty();
                selectedFiles = new DataTransfer();

                $('#visit_date').val(d.visit_date);
                $('#visit_time').val(d.visit_time);
                $('#customer_name').val(d.customer_name);
                $('#customer_contact_number').val(d.customer_contact_number);
                $('#description').val(d.description);

                $('#modal_branch_wrap, #modal_dept_wrap, #modal_desig_wrap, #modal_emp_wrap').show();

                isProgrammaticChange = true;
                $('#company_id, #branch_id, #department_id, #designation_id, #employee_id, #project_id, #phase_id').empty();

                if (d.company) $('#company_id').append(new Option(d.company.company_name, d.company_id, true, true));
                if (d.branch_id && d.branch) $('#branch_id').append(new Option(d.branch.branch_name, d.branch_id, true, true));
                else $('#branch_id').append(new Option('Head Office', 'null', true, true));

                if (d.department) $('#department_id').append(new Option(d.department.department_name, d.department_id, true, true));
                if (d.designation) $('#designation_id').append(new Option(d.designation.designation_name, d.designation_id, true, true));
                if (d.employee) $('#employee_id').append(new Option(d.employee.full_name, d.employee_id, true, true));

                $('#company_id, #branch_id, #department_id, #designation_id, #employee_id').trigger('change.select2');
                isProgrammaticChange = false;

                if (isEmployee) {
                    $('#company_id, #branch_id, #department_id, #designation_id, #employee_id').prop('disabled', true);
                }

                let projId = d.project_id || (d.phase ? d.phase.project_id : null);
                loadProjectsForModal(d.company_id, d.branch_id || 'null', projId);
                if (projId) {
                    loadPhasesForProject(projId, d.phase_id);
                } else if (d.phase) {
                    $('#phase_id').prop('disabled', false).append(new Option(d.phase.phase_name, d.phase_id, true, true)).trigger('change.select2');
                }

                if (d.images && d.images.length > 0) {
                    d.images.forEach(img => {
                        let path = '/' + img.media_path;
                        let isPdf = path.includes('.pdf');
                        let src = isPdf ? 'https://upload.wikimedia.org/wikipedia/commons/8/87/PDF_file_icon.svg' : path;
                        $('#existing_image_previews').append(`
                            <div class="position-relative d-inline-block me-2 mb-2 preview-item" id="existing_img_${img.id}">
                                <img src="${src}" class="rounded border bg-white p-1 shadow-sm">
                                <button type="button" class="btn btn-danger position-absolute rounded-circle remove-existing-img" data-id="${img.id}"><i class="fas fa-times"></i></button>
                            </div>
                        `);
                    });
                }
                $('#siteVisitModal').modal('show');
            });
        };

        $('#siteVisitForm').submit(function(e) {
            e.preventDefault();

            let disabledFields = $(this).find(':disabled');
            disabledFields.prop('disabled', false);
            let formData = new FormData(this);
            disabledFields.prop('disabled', true);

            if (isEmployee && !formData.get('employee_id')) {
                formData.append('employee_id', window.userId);
            }

            let editId = $('#edit_visit_id').val();
            let url = editId ? `/api/v1/site-visits/${editId}` : '/api/v1/site-visits';

            let submitBtn = $(this).find('button[type="submit"]');
            submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(res) {
                    $('#siteVisitModal').modal('hide');
                    Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 1500, showConfirmButton: false });
                    loadData();
                },
                error: function(err) {
                    Swal.fire('Error', err.responseJSON?.message || 'Error occurred', 'error');
                },
                complete: function() {
                    submitBtn.prop('disabled', false).html(editId ? 'Update Visit' : 'Save Visit');
                }
            });
        });

        // ============================================================
        // 10. APPROVE / REJECT, PRINT, STATS & BULK DELETE
        // ============================================================
        window.openActionModal = function(id, type, desc, existingRemarks) {
            $('#action_visit_id').val(id);
            $('#action_type').val(type);
            $('#emp_desc_display').text(desc && desc !== 'undefined' ? desc : 'No description provided.');
            $('#action_remarks').val(existingRemarks && existingRemarks !== 'undefined' ? existingRemarks : '');
            $('#actionModalTitle').text(type === 'approve' ? 'Approve / Update Remarks' : 'Reject / Update Remarks');
            $('#actionModal').modal('show');
        };

        window.submitAction = function() {
            let id = $('#action_visit_id').val();
            let type = $('#action_type').val();
            let remarks = $('#action_remarks').val();
            if (!remarks) { Swal.fire('Warning', 'Remarks are mandatory!', 'warning'); return; }

            let btn = $('#actionModal .btn-dark');
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');

            $.ajax({
                url: `/api/v1/site-visits/${id}/${type}`,
                type: 'POST',
                data: { remarks: remarks },
                success: function(res) {
                    $('#actionModal').modal('hide');
                    Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 1500, showConfirmButton: false });
                    loadData();
                    $('#action_remarks').val('');
                },
                complete: function() { btn.prop('disabled', false).text('Update Status'); }
            });
        };

        $('#apply_filter_btn').click(function() {
            let empId = $('#filter_employee_id').val() || (isEmployee ? window.userId : null);
            let start = $('#filter_start_date').val();
            let end = $('#filter_end_date').val();

            loadData();

            if (empId && start && end) {
                $.post('/api/v1/site-visits/calculate-stats', { employee_id: empId, month_start: start, month_end: end }, function(res) {
                    $('#stats_container').fadeIn();
                    $('#stat_total_visits').text(res.data.total_visits);
                    $('#stat_approved_visits').text(res.data.approved_visits);
                    $('#stat_total_amount').text('₹' + parseFloat(res.data.total_amount).toFixed(2));
                    $('#stat_approved_amount').text('₹' + parseFloat(res.data.approved_amount).toFixed(2));
                });
            }
        });

        window.printReport = function() {
            let btn = $('button[onclick="printReport()"]');
            let originalHtml = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

            let payload = { length: -1, filter_month: $('#global_month_filter').val() };
            if (!isEmployee) {
                payload.company_id = $('#filter_company_id').val();
                payload.branch_id = $('#filter_branch_id').val();
                payload.department_id = $('#filter_department_id').val();
                payload.designation_id = $('#filter_designation_id').val();
            }
            payload.employee_id = $('#filter_employee_id').val();
            payload.month_start = $('#filter_start_date').val();
            payload.month_end = $('#filter_end_date').val();

            $.get('/api/v1/site-visits', payload, function(res) {
                let rows = '';
                (res.data || []).forEach(d => {
                    let proj = d.project ? d.project.project_name + ' - ' : '';
                    let phase = d.phase ? d.phase.phase_name : 'N/A';
                    let emp = d.employee ? d.employee.full_name : 'N/A';
                    let custName = d.customer_name ? d.customer_name : 'N/A';

                    rows += `
                        <tr>
                            <td style="border: 1px solid #ddd; padding: 8px;">${d.visit_date} <br><small>${d.visit_time || ''}</small></td>
                            <td style="border: 1px solid #ddd; padding: 8px;">${emp}</td>
                            <td style="border: 1px solid #ddd; padding: 8px;">${proj}${phase}</td>
                            <td style="border: 1px solid #ddd; padding: 8px;">${custName}</td>
                            <td style="border: 1px solid #ddd; padding: 8px;">${d.customer_contact_number}</td>
                            <td style="border: 1px solid #ddd; padding: 8px;">${d.status.toUpperCase()}</td>
                        </tr>
                    `;
                });

                let headerContent = $('#printHeaderContainer').html();
                let periodText = (payload.month_start && payload.month_end) ? `Period: ${payload.month_start} to ${payload.month_end}` : 'Month: ' + (payload.filter_month || 'Current');

                let finalHtml = `
                    <html><head><title>Site Visits Report</title><style>
                        body { font-family: Arial, sans-serif; padding: 20px; }
                        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 12px; }
                        th { background-color: #f4f4f4; border: 1px solid #ddd; padding: 8px; text-align: left; text-transform: uppercase; }
                        .header-wrap { display: flex; align-items: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 12px; }
                        .header-logo { width: 20%; display: flex; flex-direction: column; align-items: center; }
                        .logo-image { width: 100%; max-height: 70px; object-fit: contain; }
                        .iso { font-size: 8px; font-weight: bold; margin-top: 4px; color: #dc3545; text-align: center; }
                        .header-text { width: 80%; display: flex; flex-direction: column; align-items: center; justify-content: center; }
                        .company-title { font-size: 24px; font-weight: 900; color: #000; margin-bottom: 4px; text-align: center; }
                        .cin-text { font-size: 10px; font-weight: bold; margin-bottom: 5px; }
                        .small-text { font-size: 11px; line-height: 1.4; color: #000; text-align: center; }
                    </style></head><body>
                        ${headerContent}
                        <div style="text-align: center; margin-bottom: 20px;"><h3 style="margin: 0; text-transform: uppercase;">Site Visits Report</h3><p style="margin: 5px 0 0 0; font-size: 12px;">${periodText}</p></div>
                        <table><thead><tr><th>Date & Time</th><th>Employee</th><th>Project & Phase</th><th>Customer</th><th>Contact</th><th>Status</th></tr></thead><tbody>${rows}</tbody></table>
                    </body></html>
                `;

                let printWindow = window.open('', '_blank');
                printWindow.document.open();
                printWindow.document.write(finalHtml);
                printWindow.document.close();
                setTimeout(() => { printWindow.print(); }, 500);
                btn.prop('disabled', false).html(originalHtml);
            });
        };

        function toggleActionBar() {
            let count = $('.row-checkbox:checked').length;
            if (count > 0) { $('#selectedCount').text(count); $('#bulkActionBar').fadeIn(); }
            else { $('#bulkActionBar').fadeOut(); }
        }
        $(document).on('change', '.row-checkbox', toggleActionBar);
        $('#selectAllDesktop, #selectAllMobile').change(function() {
            $('.row-checkbox').prop('checked', $(this).prop('checked'));
            toggleActionBar();
        });

        window.bulkDelete = function() {
            let ids = [];
            $('.row-checkbox:checked').each(function() { ids.push($(this).val()); });
            Swal.fire({ title: 'Are you sure?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#E53E3E', confirmButtonText: 'Yes, delete!' }).then((result) => {
                if (result.isConfirmed) {
                    $.post('/api/v1/site-visits/bulk-delete', { ids: ids }, function(res) {
                        $('#bulkActionBar').fadeOut();
                        Swal.fire({ icon: 'success', title: 'Deleted', text: res.message, timer: 1500, showConfirmButton: false });
                        loadData();
                    });
                }
            });
        };

        window.exportExcel = function() { Swal.fire('Info', 'Export feature coming soon!', 'info'); };
    });
</script>
@endpush
