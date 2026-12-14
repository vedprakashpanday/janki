@extends('layout.app')

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    <style>
        .panel-access-wrap {
            width: 100%;
            max-width: 100%;
        }

        .table-custom th {
            background-color: var(--sidebar-bg);
            color: #fff;
            font-size: clamp(12px, 0.85vw, 14px);
            border: none;
            padding: 12px 14px;
            white-space: nowrap;
        }

        .table-custom td {
            font-size: clamp(12px, 0.85vw, 14px);
            vertical-align: middle;
            padding: 12px 14px;
        }

        /* Responsive Card Grid for Mobile & Tablet (< 1200px) */
        .responsive-card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
            gap: 16px;
        }

        .device-card-item {
            background: #fff;
            border-radius: 14px;
            border: 1px solid var(--border-color);
            padding: 16px;
            box-shadow: 0 4px 10px var(--shadow-color);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .slot-box {
            border-radius: 8px;
            padding: 8px 10px;
            font-size: 12px;
            margin-bottom: 6px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }

        .slot-box.primary-slot {
            border-left: 4px solid #10b981;
            background: #f0fdf4;
        }

        .slot-box.secondary-slot {
            border-left: 4px solid #f59e0b;
            background: #fffbeb;
        }

        .status-badge-allow {
            background: #dcfce7;
            color: #166534;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .status-badge-deny {
            background: #fee2e2;
            color: #991b1b;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .kpi-mini-card {
            border-radius: 10px;
            padding: 10px 12px;
            text-align: center;
            border: 1px solid #e2e8f0;
            background: #fff;
        }

        @media print {
            body * {
                visibility: hidden;
            }

            #printArea,
            #printArea * {
                visibility: visible;
            }

            #printArea {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>

    <div class="container-fluid p-0 panel-access-wrap">
        <!-- Header -->
        <div
            class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3 gap-3">
            <div>
                <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">
                    <i class="fas fa-shield-alt me-2 text-primary"></i> Zero-Trust Workspace Access
                </h4>
                <small class="text-muted">Manage Primary (Office/Personal), Secondary, Passkeys &amp; Live Sessions</small>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-danger btn-sm px-3 py-2 shadow-sm d-none" id="btnBulkDelete">
                    <i class="fas fa-trash-alt me-1"></i> Delete Selected
                </button>
                <button type="button" class="btn btn-sm text-white px-3 py-2 shadow-sm d-none"
                    style="background-color: #f59e0b;" id="btnOpenBulkShiftModal">
                    <i class="fas fa-users-cog me-1"></i> Bulk Shift
                </button>
                <button type="button" class="btn btn-sm text-white px-3 py-2 shadow-sm d-none"
                    style="background-color: var(--brand-primary);" id="btnOpenGenerateModal">
                    <i class="fas fa-plus me-1"></i> Generate ID
                </button>
                <button type="button" class="btn btn-info btn-sm text-white px-3 py-2 shadow-sm d-none"
                    id="btnOpenRequestModal">
                    <i class="fas fa-paper-plane me-1"></i> Generate Request
                </button>
            </div>
        </div>

        <!-- Global Branch Filter + Mobile Search -->
        <div class="card border-0 shadow-sm mb-3">
            <div
                class="card-body p-3 d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 420px;">
                    <span class="fw-bold text-secondary small text-nowrap"><i class="fas fa-filter text-primary me-1"></i>
                        Branch:</span>
                    <input type="text" class="form-control form-control-sm fw-medium text-secondary"
                        id="branch_filter_input" list="filterBranchList" placeholder="Search Branch or Head Office..."
                        autocomplete="off">
                    <input type="hidden" id="hidden_branch_filter_id">
                    <datalist id="filterBranchList"></datalist>
                </div>

                <div class="d-flex d-xl-none gap-2">
                    <input type="text" id="mobileSearch" class="form-control form-control-sm shadow-sm"
                        placeholder="Search employee / Panel ID...">
                    <button type="button" class="btn btn-sm text-white shadow-sm px-3" style="background-color: #10b981;"
                        id="mobileExcelBtn">
                        <i class="fas fa-file-excel"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Desktop & Projector Table (>= 1200px) -->
        <div class="card border-0 shadow-sm d-none d-xl-block">
            <div class="card-body p-3">
                <div class="table-responsive">
                    <table id="accessTable" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <th style="width: 36px;" class="text-center"><input type="checkbox" id="selectAllCheckbox"
                                        class="form-check-input"></th>
                                <th>Employee</th>
                                <th>Credentials &amp; Passkey</th>
                                <th>Primary &amp; Secondary Devices</th>
                                <th>Other / Blocked</th>
                                <th>Shift</th>
                                <th>Actions</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Mobile & Tablet Responsive Cards (< 1200px) -->
        <div id="mobileCardsContainer" class="responsive-card-grid d-xl-none"></div>
        <div id="mobilePaginationWrapper" class="d-flex d-xl-none justify-content-between align-items-center mt-3 px-1">
        </div>
    </div>

    <!-- 1. Generate Access Modal -->
    <div class="modal fade" id="generateAccessModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom-0">
                    <h5 class="modal-title fw-bold" style="color: var(--sidebar-bg);"><i
                            class="fas fa-user-plus me-2 text-primary"></i> Generate New Access</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="generateAccessForm">
                        <div class="row g-2 mb-3">
                            <div class="col-12">
                                <label class="form-label text-secondary small fw-bold">Select Company *</label>
                                <input type="text" id="g_company_input" class="form-control" list="g_companyList"
                                    placeholder="Search Company" autocomplete="off" required>
                                <input type="hidden" id="g_company_id">
                                <datalist id="g_companyList"></datalist>
                            </div>
                            <div class="col-12">
                                <label class="form-label text-secondary small fw-bold">Select Branch</label>
                                <input type="text" id="g_branch_input" class="form-control" list="g_branchList"
                                    placeholder="First select company" autocomplete="off" disabled>
                                <input type="hidden" id="g_branch_id">
                                <datalist id="g_branchList"></datalist>
                            </div>
                            <div class="col-12">
                                <label class="form-label text-secondary small fw-bold">Select Department *</label>
                                <input type="text" id="g_dept_input" class="form-control" list="g_deptList"
                                    placeholder="First select branch" autocomplete="off" required disabled>
                                <input type="hidden" id="g_dept_id">
                                <datalist id="g_deptList"></datalist>
                            </div>
                            <div class="col-12">
                                <label class="form-label text-secondary small fw-bold">Select Employee *</label>
                                <input type="text" class="form-control" id="g_emp_search" list="g_empList"
                                    placeholder="First select department" required autocomplete="off" disabled>
                                <input type="hidden" name="user_id" id="g_user_id" required>
                                <datalist id="g_empList"></datalist>
                            </div>
                            <div class="col-12">
                                <label class="form-label text-secondary small fw-bold">Assign Work Panel *</label>
                                <select name="panel_assign" class="form-select" id="g_panel_assign" required>
                                    <option value="Employee">Employee Panel</option>
                                    <option value="Branch Manager">Branch Manager Panel</option>
                                    <option value="Associate">Associate Panel</option>
                                </select>
                            </div>
                            <div class="col-6 mt-2">
                                <label class="form-label text-secondary small fw-bold">Shift Start *</label>
                                <input type="time" class="form-control" id="g_p_time_from" value="09:00" required>
                            </div>
                            <div class="col-6 mt-2">
                                <label class="form-label text-secondary small fw-bold">Shift End *</label>
                                <input type="time" class="form-control" id="g_p_time_to" value="18:00" required>
                            </div>
                        </div>
                        <button type="submit" class="btn text-white w-100 fw-bold shadow-sm mt-2"
                            style="background-color: var(--brand-primary);" id="generateBtn">
                            <i class="fas fa-cogs me-1"></i> Generate ID, Password &amp; Passkey
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Credentials Display Modal -->
    <div class="modal fade" id="credentialsModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-success text-white border-bottom-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-check-circle me-2"></i> Credentials Generated!</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="text-muted small">Share these credentials securely with the employee.</p>
                    <div class="bg-light p-3 rounded border">
                        <h6 class="mb-2">Login ID: <strong class="text-primary" id="show_panel_id"></strong></h6>
                        <h6 class="mb-2">Password: <strong class="text-danger" id="show_password"></strong></h6>
                        <h6 class="mb-0" id="show_passkey_row">6-Digit Passkey: <strong class="text-success"
                                id="show_passkey"></strong></h6>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Emergency / Secondary Access Modal (Date To & Time To Optional = Indefinite) -->
    <div class="modal fade" id="emergencyAccessModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-warning text-dark border-bottom-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-unlock-alt me-2"></i> Secondary Device Schedule</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <form id="emergencyAccessForm">
                        <input type="hidden" id="e_panel_id">
                        <input type="hidden" id="e_device_token">
                        <input type="hidden" id="e_is_swap" value="0">

                        <div id="e_reuse_wrapper" class="form-check p-3 border rounded bg-white mb-3 d-none">
                            <input class="form-check-input ms-0 me-2" type="checkbox" id="e_use_existing_time">
                            <label class="form-check-label fw-bold small text-dark" for="e_use_existing_time">
                                Apply Existing Secondary Schedule Automatically
                            </label>
                            <small class="text-muted d-block mt-1" id="e_existing_summary"></small>
                        </div>

                        <div id="e_time_inputs" class="row g-3">
                            <div class="col-6">
                                <label class="form-label small fw-bold">Date From *</label>
                                <input type="date" class="form-control" id="e_date_from" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Date To <span
                                        class="text-muted fw-normal">(Optional)</span></label>
                                <input type="date" class="form-control" id="e_date_to">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Time From *</label>
                                <input type="time" class="form-control" id="e_time_from" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Time To <span
                                        class="text-muted fw-normal">(Optional)</span></label>
                                <input type="time" class="form-control" id="e_time_to">
                            </div>
                            <div class="col-12">
                                <small class="text-primary"><i class="fas fa-info-circle me-1"></i> Leave <b>Date To /
                                        Time To</b> blank for Indefinite access (stays active until manually
                                    revoked).</small>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-warning w-100 fw-bold mt-4" id="btnEmergencySave">Authorize
                            Secondary Access</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Promote to Primary Modal (Choose Office / Personal) -->
    <div class="modal fade" id="promotePrimaryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-success text-white border-bottom-0">
                    <h6 class="modal-title fw-bold"><i class="fas fa-desktop me-2"></i> Set as Primary Device</h6>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <input type="hidden" id="pp_panel_id">
                    <input type="hidden" id="pp_device_token">
                    <label class="form-label small fw-bold text-secondary">Select Primary Device Type</label>
                    <select class="form-select mb-3" id="pp_device_type">
                        <option value="office">Office Device (24 Hrs Primary)</option>
                        <option value="personal">Personal Device (Working Hours Primary)</option>
                    </select>
                    <button type="button" class="btn btn-success w-100 fw-bold" id="btnConfirmPromotePrimary">Confirm
                        Primary</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 5. Session Logs Modal (With Re-Login After Auto-Logout Stats) -->
    <div class="modal fade" id="sessionLogsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-info text-white border-bottom-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-user-clock me-2"></i> Employee Session &amp;
                        Auto-Logout History</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <div class="mb-3 d-flex align-items-center gap-2">
                        <label class="form-label small fw-bold mb-0 text-nowrap">Select Date:</label>
                        <input type="date" class="form-control form-control-sm fw-bold border-info"
                            style="max-width: 180px;" id="sessionLogDate">
                        <input type="hidden" id="sessionLogUserId">
                    </div>

                    <!-- Summary KPI Cards -->
                    <div class="row g-2 mb-3" id="sessionSummaryCards"></div>

                    <div id="sessionLogsContainer"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 6. Security Gateway & Other Devices Modal -->
    <div class="modal fade" id="deviceRequestsModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white border-bottom-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-shield-alt text-danger me-2"></i> Device Control Room
                    </h5>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-light text-dark fw-bold" onclick="window.print()"><i
                                class="fas fa-print me-1"></i> Print</button>
                        <button type="button" class="btn-close btn-close-white shadow-none"
                            data-bs-dismiss="modal"></button>
                    </div>
                </div>
                <div class="modal-body p-3 bg-light" id="printArea">
                    <div class="d-flex align-items-center mb-3 p-2 bg-white rounded shadow-sm border no-print gap-2">
                        <i class="fas fa-filter text-primary ms-1"></i>
                        <span class="fw-bold small text-secondary">Filter by Date:</span>
                        <input type="date" id="gatewayLogDate"
                            class="form-control form-control-sm fw-bold border-primary" style="max-width: 160px;">
                        <button class="btn btn-sm btn-outline-secondary" id="clearGatewayLogDate">Clear</button>
                    </div>
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-bordered bg-white shadow-sm rounded align-middle mb-0">
                            <thead class="table-dark small">
                                <tr>
                                    <th>Role / Timestamp</th>
                                    <th>Device Token</th>
                                    <th>Location / Info</th>
                                    <th class="text-end no-print">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="requestsTableBody"></tbody>
                        </table>
                    </div>
                    <div id="requestsMobileContainer" class="d-block d-md-none no-print"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 7. Edit Shift Modal -->
    <div class="modal fade" id="editShiftModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-white border-bottom">
                    <h5 class="modal-title fw-bold text-dark"><i class="fas fa-clock text-warning me-2"></i> Adjust Shift
                        Timing</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <form id="editShiftForm">
                        <input type="hidden" id="edit_shift_panel_id">
                        <div class="row g-3">
                            <div class="col-6"><label class="form-label small fw-bold">Start Time</label><input
                                    type="time" class="form-control" id="edit_time_from" required></div>
                            <div class="col-6"><label class="form-label small fw-bold">End Time</label><input
                                    type="time" class="form-control" id="edit_time_to" required></div>
                        </div>
                        <button type="submit" class="btn btn-warning w-100 fw-bold mt-4" id="btnUpdateShift">Update
                            Shift Limits</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- 8. Bulk Company Shift Modal -->
    <div class="modal fade" id="bulkShiftModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-warning text-dark border-bottom-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-users-cog me-2"></i> Company Bulk Shift Update</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <form id="bulkShiftForm">
                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold">Select Company *</label>
                            <input type="text" id="b_company_input" class="form-control fw-bold border-warning"
                                list="b_companyList" placeholder="Search Company" autocomplete="off" required>
                            <input type="hidden" id="b_company_id" required>
                            <datalist id="b_companyList"></datalist>
                        </div>
                        <div class="row g-3">
                            <div class="col-6"><label class="form-label small fw-bold">Global Start Time</label><input
                                    type="time" class="form-control border-warning" id="b_time_from" value="09:00"
                                    required></div>
                            <div class="col-6"><label class="form-label small fw-bold">Global End Time</label><input
                                    type="time" class="form-control border-warning" id="b_time_to" value="18:00"
                                    required></div>
                        </div>
                        <button type="submit" class="btn btn-warning w-100 fw-bold mt-4 shadow-sm"
                            id="btnUpdateBulkShift">
                            <i class="fas fa-check-double me-1"></i> Apply to All Employees
                        </button>
                    </form>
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

    <script>
        // 1. Declare Permission Flags FIRST (Bug Fix)
        var IS_ADMIN = false;
        var CAN_DELETE = false;
        var CAN_ADD_DIRECT = false;
        var CAN_ADD_REQUEST = false;
        var CAN_EXPORT = false;

        let adminToken = localStorage.getItem('admin_token');
        let empToken = localStorage.getItem('emp_token');
        let activeToken = adminToken || empToken;
        let apiUrl = adminToken ? '/api/v1/admin/auth/me' : '/api/v1/employee/auth/me';

        if (activeToken) {
            $.ajax({
                url: apiUrl,
                type: 'GET',
                async: false,
                headers: {
                    'Authorization': 'Bearer ' + activeToken,
                    'Accept': 'application/json'
                },
                success: function(res) {
                    if (res.data) {
                        let userEmail = res.data.email ? res.data.email.toLowerCase().trim() : '';
                        let userRole = res.data.designation_name || '';
                        let perms = res.data.permissions || [];

                        IS_ADMIN = (userEmail === 'admin@jankivilla.com') || userRole === 'super_admin' ||
                            userRole === 'director' || userRole === 'Admin';
                        CAN_DELETE = IS_ADMIN || perms.includes('device_access_delete');
                        CAN_ADD_DIRECT = IS_ADMIN || perms.includes('device_access_add_direct');
                        CAN_ADD_REQUEST = IS_ADMIN || perms.includes('device_access_add_request');
                        CAN_EXPORT = IS_ADMIN || perms.includes('device_access_print') || perms.includes(
                            'device_access_export');
                    }
                }
            });
        }

        $(document).ready(function() {
            if (!CAN_EXPORT) $('#mobileExcelBtn').addClass('d-none');
            if (CAN_ADD_DIRECT || CAN_ADD_REQUEST) $('#btnOpenBulkShiftModal').removeClass('d-none');
            if (CAN_ADD_DIRECT) $('#btnOpenGenerateModal').removeClass('d-none');
            else if (CAN_ADD_REQUEST) $('#btnOpenRequestModal').removeClass('d-none');

            let gCompanyMap = {},
                gBranchMap = {},
                gDeptMap = {},
                gEmpMap = {},
                branchFilterMap = {},
                bCompanyMap = {};
            let currentGatewayRowData = null;

            function shortToken(tok) {
                if (!tok) return '';
                let parts = tok.split('_');
                let base = parts.length >= 3 ? parts.slice(2).join('_') : tok;
                return base.length > 16 ? base.substring(0, 16) + '...' : base;
            }

            function formatSecondaryBadge(r) {
                if (!r.s_date_from) return '<span class="badge bg-secondary">No Time Set</span>';
                let dRange = r.s_date_to ? `${r.s_date_from} → ${r.s_date_to}` : `${r.s_date_from} → Indefinite`;
                let tRange = r.s_time_from ? (r.s_time_to ?
                    `${r.s_time_from.substring(0,5)}-${r.s_time_to.substring(0,5)}` :
                    `${r.s_time_from.substring(0,5)} → Open`) : '';
                return `<span class="badge bg-warning text-dark">${dRange} ${tRange}</span>`;
            }

            function renderDeviceSlotsHtml(r) {
                let html = '';
                // PRIMARY SLOT
                if (r.primary_device) {
                    let type = r.primary_device_type || 'office';
                    let typeBadge = type === 'office' ?
                        `<span class="badge bg-primary"><i class="fas fa-building me-1"></i>Office (24h)</span>` :
                        `<span class="badge bg-info text-dark"><i class="fas fa-mobile-alt me-1"></i>Personal</span>`;
                    let nextType = type === 'office' ? 'personal' : 'office';

                    html += `<div class="slot-box primary-slot">
                        <div class="d-flex justify-content-between align-items-center gap-1 flex-wrap">
                            <span class="fw-bold text-success"><i class="fas fa-desktop me-1"></i>Primary</span>
                            ${typeBadge}
                        </div>
                        <div class="font-monospace text-muted small mt-1">${shortToken(r.primary_device)}</div>
                        ${IS_ADMIN ? `<div class="d-flex flex-wrap gap-1 mt-1">
                                <button class="btn btn-xs btn-outline-primary py-0 px-1 toggle-type-btn" data-panel="${r.panel_id}" data-type="${nextType}" title="Switch to ${nextType}">Switch ${nextType}</button>
                                <button class="btn btn-xs btn-outline-warning py-0 px-1 swap-to-sec-btn" data-panel="${r.panel_id}" data-token="${r.primary_device}">Make Secondary</button>
                                <button class="btn btn-xs btn-outline-danger py-0 px-1 set-role-btn" data-panel="${r.panel_id}" data-token="${r.primary_device}" data-role="unbind"><i class="fas fa-unlink"></i></button>
                            </div>` : ''}
                    </div>`;
                } else {
                    html +=
                        `<div class="slot-box text-muted"><i class="fas fa-exclamation-circle text-warning me-1"></i>Primary: Unbound</div>`;
                }

                // SECONDARY SLOT
                if (r.secondary_device) {
                    html += `<div class="slot-box secondary-slot">
                        <div class="d-flex justify-content-between align-items-center gap-1 flex-wrap">
                            <span class="fw-bold text-warning"><i class="fas fa-laptop me-1"></i>Secondary</span>
                            ${formatSecondaryBadge(r)}
                        </div>
                        <div class="font-monospace text-muted small mt-1">${shortToken(r.secondary_device)}</div>
                        ${IS_ADMIN ? `<div class="d-flex flex-wrap gap-1 mt-1">
                                <button class="btn btn-xs btn-outline-success py-0 px-1 open-promote-primary-btn" data-panel="${r.panel_id}" data-token="${r.secondary_device}">Make Primary</button>
                                <button class="btn btn-xs btn-outline-danger py-0 px-1 set-role-btn" data-panel="${r.panel_id}" data-token="${r.secondary_device}" data-role="unbind"><i class="fas fa-unlink"></i></button>
                            </div>` : ''}
                    </div>`;
                }
                return html;
            }

            // Load Branch Filter
            $.get('/api/v1/get-active-companies', function(compRes) {
                let options = '<option value="">-- View All Branches --</option>';
                branchFilterMap = {};
                if (compRes.data) {
                    compRes.data.forEach(c => {
                        let str = `${c.company_name} (Head Office)`;
                        options += `<option value="${str}">`;
                        branchFilterMap[str] = 'HO_' + c.id;
                    });
                }
                $.get('/api/v1/branches', function(res) {
                    if (res.data) {
                        res.data.forEach(b => {
                            let cName = b.company ? b.company.company_name : 'Company';
                            let str = `${cName} - ${b.branch_name} (${b.branch_id})`;
                            options += `<option value="${str}">`;
                            branchFilterMap[str] = b.id;
                        });
                    }
                    $('#filterBranchList').html(options);
                });
            });

            $('#branch_filter_input').on('input change', function() {
                $('#hidden_branch_filter_id').val(branchFilterMap[$(this).val()] || '');
                table.ajax.reload();
            });

            // DataTable
            let table = $('#accessTable').DataTable({
                language: {
                    infoFiltered: ""
                },
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/api/v1/panel-access',
                    type: 'GET',
                    data: function(d) {
                        d.branch_id = $('#hidden_branch_filter_id').val();
                    }
                },
                dom: '<"row mb-3 d-none d-xl-flex"<"col-md-6 d-flex align-items-center gap-3"lB><"col-md-6"f>>rt<"row mt-3 d-none d-xl-flex"<"col-md-6"i><"col-md-6"p>>',
                buttons: [{
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel me-1"></i> Export Excel',
                    className: 'btn btn-success btn-sm shadow-sm rounded-2 fw-bold',
                    title: 'panel_device_access',
                    filename: 'panel_device_access',
                    exportOptions: {
                        orthogonal: 'export',
                        columns: [1, 2, 5, 7]
                    }
                }],
                initComplete: function() {
                    if (!CAN_EXPORT) $('.dt-buttons').addClass('d-none');
                },
                columns: [{
                        data: 'panel_id',
                        orderable: false,
                        searchable: false,
                        visible: CAN_DELETE,
                        className: 'text-center',
                        render: (d) =>
                            `<input type="checkbox" class="row-checkbox form-check-input" value="${d}">`
                    },
                    {
                        data: 'full_name',
                        render: (d, t, r) =>
                            `<div><span class="fw-bold text-dark d-block">${d}</span><small class="text-secondary">${r.user_id}</small><br><span class="badge bg-secondary">${r.panel_assign}</span></div>`
                    },
                    {
                        data: 'panel_id',
                        render: (d, t, r) => {
                            if (t === 'export')
                            return `ID: ${r.panel_id} | Pass: ${r.panel_password} | Passkey: ${r.passkey || 'N/A'}`;
                            let regenBtn = IS_ADMIN ?
                                `<button class="btn btn-xs btn-link p-0 ms-1 text-primary regen-passkey-btn" data-id="${r.panel_id}" title="Regenerate Passkey"><i class="fas fa-sync-alt"></i></button>` :
                                '';
                            return `<div class="small">
                                <div>ID: <code class="fw-bold">${r.panel_id}</code></div>
                                <div>Pass: <code class="text-danger fw-bold">${r.panel_password}</code></div>
                                <div>Passkey: <code class="text-success fw-bold">${r.passkey || '------'}</code> ${regenBtn}</div>
                            </div>`;
                        }
                    },
                    {
                        data: 'primary_device',
                        orderable: false,
                        render: (d, t, r) => renderDeviceSlotsHtml(r)
                    },
                    {
                        data: 'other_devices',
                        orderable: false,
                        visible: IS_ADMIN,
                        render: (d, t, r) => {
                            let attempts = d ? d.length : 0;
                            let blocked = r.blocked_devices ? r.blocked_devices.length : 0;
                            return `<button type="button" class="btn btn-sm btn-outline-dark view-requests-btn py-1 px-2 mb-1" data-id="${r.panel_id}">
                                <i class="fas fa-list me-1"></i> Devices <span class="badge bg-danger ms-1">${attempts}</span>
                            </button>
                            <div class="small text-muted"><i class="fas fa-ban text-danger me-1"></i>Blocked: <b>${blocked}</b></div>`;
                        }
                    },
                    {
                        data: 'p_time_from',
                        visible: IS_ADMIN,
                        render: (d, t, r) => `<div class="d-flex align-items-center gap-1">
                            <span class="small fw-medium">${d.substring(0,5)} - ${r.p_time_to.substring(0,5)}</span>
                            <button class="btn btn-xs btn-light border py-0 px-1 text-primary edit-shift-btn" data-id="${r.panel_id}" data-from="${d.substring(0,5)}" data-to="${r.p_time_to.substring(0,5)}"><i class="fas fa-pencil-alt"></i></button>
                        </div>`
                    },
                    {
                        data: 'panel_id',
                        orderable: false,
                        render: (d, t, r) => {
                            let html =
                                `<div class="d-flex flex-column gap-1">
                                <button type="button" class="btn btn-xs btn-outline-info session-history-btn" data-userid="${r.user_id}"><i class="fas fa-history me-1"></i>Sessions</button>`;
                            if (IS_ADMIN) {
                                html +=
                                    `<button type="button" class="btn btn-xs btn-outline-warning emergency-btn" data-id="${d}"><i class="fas fa-clock me-1"></i>Sec. Time</button>
                                <button type="button" class="btn btn-xs btn-danger hard-reset-btn" data-id="${d}"><i class="fas fa-sync-alt me-1"></i>Hard Reset</button>`;
                            }
                            html += `</div>`;
                            return html;
                        }
                    },
                    {
                        data: 'p_status',
                        render: d => d === 'allow' ? `<span class="status-badge-allow">Active</span>` :
                            `<span class="status-badge-deny">Revoked</span>`
                    }
                ],
                drawCallback: function(settings) {
                    if (settings.json) {
                        renderMobileCards(settings.json.data);
                        renderMobilePagination(settings.json);
                    }
                }
            });

            function findRowByPanelId(pId) {
                let found = null;
                table.rows().every(function() {
                    if (this.data().panel_id === pId) found = this.data();
                });
                return found;
            }

            // Mobile & Tablet Cards Renderer
            function renderMobileCards(data) {
                let html = '';
                if (!data || data.length === 0) {
                    html =
                        '<div class="text-center p-4 text-muted bg-white rounded border">No matching records found.</div>';
                } else {
                    data.forEach(r => {
                        let cb = CAN_DELETE ?
                            `<input type="checkbox" class="row-checkbox form-check-input me-2 mt-1" value="${r.panel_id}">` :
                            '';
                        let reqCount = r.other_devices ? r.other_devices.length : 0;
                        let blockCount = r.blocked_devices ? r.blocked_devices.length : 0;

                        html += `<div class="device-card-item">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div class="d-flex align-items-start">
                                        ${cb}
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark">${r.full_name}</h6>
                                            <small class="text-muted">${r.user_id} | ${r.panel_assign}</small>
                                        </div>
                                    </div>
                                    <span class="${r.p_status === 'allow' ? 'status-badge-allow' : 'status-badge-deny'}">${r.p_status === 'allow' ? 'Active' : 'Revoked'}</span>
                                </div>
                                <div class="bg-light rounded p-2 mb-2 small d-flex flex-wrap justify-content-between gap-1 border">
                                    <span>ID: <code>${r.panel_id}</code></span>
                                    <span>Pass: <code class="text-danger">${r.panel_password}</code></span>
                                    <span>Passkey: <code class="text-success fw-bold">${r.passkey || '------'}</code></span>
                                </div>
                                ${renderDeviceSlotsHtml(r)}
                            </div>
                            <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-1">
                                <button class="btn btn-sm btn-outline-info flex-fill session-history-btn" data-userid="${r.user_id}"><i class="fas fa-history"></i> Sessions</button>
                                ${IS_ADMIN ? `
                                        <button class="btn btn-sm btn-outline-dark flex-fill view-requests-btn" data-id="${r.panel_id}"><i class="fas fa-list"></i> Devices (${reqCount}/${blockCount})</button>
                                        <button class="btn btn-sm btn-outline-warning flex-fill emergency-btn" data-id="${r.panel_id}"><i class="fas fa-clock"></i> Sec. Time</button>
                                        <button class="btn btn-sm btn-danger flex-fill hard-reset-btn" data-id="${r.panel_id}"><i class="fas fa-sync-alt"></i> Reset</button>
                                    ` : ''}
                            </div>
                        </div>`;
                    });
                }
                $('#mobileCardsContainer').html(html);
            }

            function renderMobilePagination(json) {
                let info = table.page.info();
                if (info.pages <= 1) {
                    $('#mobilePaginationWrapper').html('');
                    return;
                }
                $('#mobilePaginationWrapper').html(`
                    <button class="btn btn-sm btn-dark px-3 m-prev" ${info.page === 0 ? 'disabled' : ''}>Prev</button>
                    <span class="small fw-bold text-secondary">Page ${info.page + 1} / ${info.pages}</span>
                    <button class="btn btn-sm btn-dark px-3 m-next" ${info.page === (info.pages - 1) ? 'disabled' : ''}>Next</button>
                `);
            }
            $(document).on('click', '.m-prev', () => table.page('previous').draw('page'));
            $(document).on('click', '.m-next', () => table.page('next').draw('page'));
            $('#mobileSearch').on('keyup', function(e) {
                if (e.key === 'Enter') table.search($(this).val()).draw();
            });
            $('#mobileExcelBtn').click(() => $('.buttons-excel').click());

            // TOGGLE OFFICE <-> PERSONAL
            $(document).on('click', '.toggle-type-btn', function() {
                let pId = $(this).data('panel'),
                    type = $(this).data('type');
                if (!confirm(`Switch Primary Device to ${type.toUpperCase()}?`)) return;
                $.post('/api/v1/toggle-primary-device-type', {
                    panel_id: pId,
                    device_type: type
                }, function(res) {
                    table.ajax.reload(null, false);
                    alert(res.message);
                });
            });

            // REGENERATE PASSKEY
            $(document).on('click', '.regen-passkey-btn', function() {
                let pId = $(this).data('id');
                if (!confirm('Generate a new 6-digit Passkey for this employee?')) return;
                $.post('/api/v1/regenerate-passkey', {
                    panel_id: pId
                }, function(res) {
                    table.ajax.reload(null, false);
                    alert('New Passkey: ' + res.new_passkey);
                });
            });

            // PROMOTE ANY DEVICE TO PRIMARY (WITH OFFICE/PERSONAL CHOICE)
            $(document).on('click', '.open-promote-primary-btn', function() {
                $('#pp_panel_id').val($(this).data('panel'));
                $('#pp_device_token').val($(this).data('token'));
                $('#deviceRequestsModal').modal('hide');
                $('#promotePrimaryModal').modal('show');
            });

            $('#btnConfirmPromotePrimary').click(function() {
                $.post('/api/v1/swap-device-role', {
                    panel_id: $('#pp_panel_id').val(),
                    device_token: $('#pp_device_token').val(),
                    target_role: 'primary',
                    primary_device_type: $('#pp_device_type').val()
                }, function(res) {
                    $('#promotePrimaryModal').modal('hide');
                    table.ajax.reload(null, false);
                    alert(res.message);
                });
            });

            // SWAP ANY DEVICE TO SECONDARY (WITH EXISTING TIME REUSE OPTION)
            $(document).on('click', '.swap-to-sec-btn', function() {
                let pId = $(this).data('panel'),
                    tok = $(this).data('token');
                let row = findRowByPanelId(pId);
                $('#emergencyAccessForm')[0].reset();
                $('#e_panel_id').val(pId);
                $('#e_device_token').val(tok);
                $('#e_is_swap').val('1');
                $('#e_use_existing_time').prop('checked', false);
                $('#e_time_inputs').show();
                $('#e_date_from, #e_time_from').prop('required', true);

                if (row && row.s_date_from) {
                    $('#e_reuse_wrapper').removeClass('d-none');
                    $('#e_existing_summary').text(
                        `Saved: ${row.s_date_from} to ${row.s_date_to || 'Indefinite'} (${row.s_time_from || ''} - ${row.s_time_to || 'Open'})`
                        );
                } else {
                    $('#e_reuse_wrapper').addClass('d-none');
                }
                $('#deviceRequestsModal').modal('hide');
                $('#emergencyAccessModal').modal('show');
            });

            $('#e_use_existing_time').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#e_time_inputs').hide();
                    $('#e_date_from, #e_time_from').prop('required', false);
                } else {
                    $('#e_time_inputs').show();
                    $('#e_date_from, #e_time_from').prop('required', true);
                }
            });

            // EMERGENCY / SECONDARY TIME MODAL
            $(document).on('click', '.emergency-btn', function() {
                $('#emergencyAccessForm')[0].reset();
                $('#e_panel_id').val($(this).data('id'));
                $('#e_device_token').val('');
                $('#e_is_swap').val('0');
                $('#e_reuse_wrapper').addClass('d-none');
                $('#e_time_inputs').show();
                $('#e_date_from, #e_time_from').prop('required', true);
                $('#emergencyAccessModal').modal('show');
            });

            $('#emergencyAccessForm').submit(function(e) {
                e.preventDefault();
                let isSwap = $('#e_is_swap').val() === '1';
                let url = isSwap ? '/api/v1/swap-device-role' : '/api/v1/grant-emergency-access';
                let payload = {
                    panel_id: $('#e_panel_id').val(),
                    device_token: $('#e_device_token').val(),
                    target_role: 'secondary',
                    use_existing_time: $('#e_use_existing_time').is(':checked') ? 1 : 0,
                    s_date_from: $('#e_date_from').val(),
                    s_date_to: $('#e_date_to').val(),
                    s_time_from: $('#e_time_from').val(),
                    s_time_to: $('#e_time_to').val()
                };

                $.post(url, payload, function(res) {
                    $('#emergencyAccessModal').modal('hide');
                    table.ajax.reload(null, false);
                    alert(res.message);
                }).fail(err => alert(err.responseJSON?.message || 'Error saving secondary access.'));
            });

            // UNBIND / REJECT / BLOCK / UNBLOCK / HARD RESET
            $(document).on('click', '.set-role-btn', function(e) {
                e.preventDefault();
                if (!confirm('Unbind this device and terminate its active session?')) return;
                $.post('/api/v1/set-device-role', {
                    panel_id: $(this).data('panel'),
                    device_token: $(this).data('token'),
                    role: $(this).data('role')
                }, function(res) {
                    $('#deviceRequestsModal').modal('hide');
                    table.ajax.reload(null, false);
                    alert(res.message);
                });
            });

            $(document).on('click', '.hard-reset-btn', function() {
                let pId = $(this).data('id');
                if (!confirm(
                    'Unbind all devices, terminate sessions, and generate NEW Password + Passkey?')) return;
                $.post('/api/v1/hard-reset-access', {
                    panel_id: pId
                }, function(res) {
                    table.ajax.reload(null, false);
                    $('#show_panel_id').text(pId);
                    $('#show_password').text(res.new_password);
                    $('#show_passkey').text(res.new_passkey || '------');
                    $('#credentialsModal').modal('show');
                });
            });

            $(document).on('click', '.reject-device-btn', function() {
                if (confirm('Reject this device?')) $.post('/api/v1/reject-device', {
                    panel_id: $(this).data('panel'),
                    device_token: $(this).data('token')
                }, () => {
                    $('#deviceRequestsModal').modal('hide');
                    table.ajax.reload(null, false);
                });
            });
            $(document).on('click', '.block-device-btn', function() {
                if (confirm('Permanently BLOCK this device?')) $.post('/api/v1/block-device', {
                    panel_id: $(this).data('panel'),
                    device_token: $(this).data('token')
                }, () => {
                    $('#deviceRequestsModal').modal('hide');
                    table.ajax.reload(null, false);
                });
            });
            $(document).on('click', '.unblock-device-btn', function() {
                if (confirm('Unblock this device?')) $.post('/api/v1/unblock-device', {
                    panel_id: $(this).data('panel'),
                    device_token: $(this).data('token')
                }, () => {
                    $('#deviceRequestsModal').modal('hide');
                    table.ajax.reload(null, false);
                });
            });
            $(document).on('click', '.remove-other-device-btn', function() {
                if (!confirm('Remove this device from Other Devices list?')) return;
                $.post('/api/v1/remove-other-device', {
                    panel_id: $(this).data('panel'),
                    device_token: $(this).data('token')
                }, () => {
                    $('#deviceRequestsModal').modal('hide');
                    table.ajax.reload(null, false);
                });
            });


            // DEVICE CONTROL ROOM MODAL (PRIMARY + SECONDARY + OTHER + BLOCKED)
            $(document).on('click', '.view-requests-btn', function() {
                currentGatewayRowData = findRowByPanelId($(this).data('id'));
                $('#gatewayLogDate').val('');
                renderGatewayLogs(currentGatewayRowData, null);
                $('#deviceRequestsModal').modal('show');
            });
            $('#gatewayLogDate').on('change', function() {
                renderGatewayLogs(currentGatewayRowData, $(this).val());
            });
            $('#clearGatewayLogDate').on('click', function() {
                $('#gatewayLogDate').val('');
                renderGatewayLogs(currentGatewayRowData, null);
            });

            function renderGatewayLogs(r, filterDate) {
                if (!r) return;
                let pId = r.panel_id,
                    dHtml = '',
                    mHtml = '';

                // Blocked Devices
                if (!filterDate && r.blocked_devices) {
                    r.blocked_devices.forEach(tok => {
                        dHtml += `<tr class="table-danger">
                            <td><span class="badge bg-danger">BLOCKED</span></td>
                            <td><code>${shortToken(tok)}</code></td>
                            <td>Blocked Hardware</td>
                            <td class="text-end"><button class="btn btn-sm btn-success unblock-device-btn" data-panel="${pId}" data-token="${tok}">Unblock</button></td>
                        </tr>`;
                        mHtml +=
                            `<div class="card border-danger p-2 mb-2"><div class="d-flex justify-content-between"><span class="badge bg-danger">BLOCKED</span><button class="btn btn-xs btn-success unblock-device-btn" data-panel="${pId}" data-token="${tok}">Unblock</button></div><code class="small mt-1">${shortToken(tok)}</code></div>`;
                    });
                }

                // Other Devices (Safe Array Parse)
                let otherList = r.other_devices || [];
                if (typeof otherList === 'string') {
                    try {
                        otherList = JSON.parse(otherList) || [];
                    } catch (e) {
                        otherList = [];
                    }
                }

                otherList.forEach(a => {
                    if (filterDate && a.time && a.time.split(' ')[0] !== filterDate) return;
                    let mapBtn = (a.latitude && !['Location Denied', 'Not Supported', 'Unblocked',
                            'Previous Primary', 'Previous Secondary'
                        ].includes(a.latitude)) ?
                        `<a href="https://maps.google.com/?q=${a.latitude},${a.longitude}" target="_blank" class="btn btn-xs btn-outline-primary">GPS Map</a>` :
                        `<span class="text-muted small">${a.latitude || 'No GPS'}</span>`;

                    let actions = `
                        <button class="btn btn-xs btn-success open-promote-primary-btn" data-panel="${pId}" data-token="${a.device_token}">Make Primary</button>
                        <button class="btn btn-xs btn-warning swap-to-sec-btn" data-panel="${pId}" data-token="${a.device_token}">Make Secondary</button>
                        <button class="btn btn-xs btn-danger block-device-btn" data-panel="${pId}" data-token="${a.device_token}">Block</button>
                        <button class="btn btn-xs btn-outline-secondary remove-other-device-btn" data-panel="${pId}" data-token="${a.device_token}" title="Remove"><i class="fas fa-trash-alt"></i> Remove</button>
                    `;


                    dHtml += `<tr>
                        <td class="small fw-bold">${a.time}</td>
                        <td><code class="small">${shortToken(a.device_token)}</code></td>
                        <td>${mapBtn}</td>
                        <td class="text-end"><div class="d-flex justify-content-end gap-1">${actions}</div></td>
                    </tr>`;
                    mHtml +=
                        `<div class="card p-2 mb-2"><div class="small fw-bold">${a.time}</div><code class="small mb-1">${shortToken(a.device_token)}</code><div class="mb-2">${mapBtn}</div><div class="d-flex flex-wrap gap-1">${actions}</div></div>`;
                });

                $('#requestsTableBody').html(dHtml ||
                    '<tr><td colspan="4" class="text-center p-3 text-muted">No other/blocked devices found.</td></tr>'
                    );
                $('#requestsMobileContainer').html(mHtml ||
                    '<div class="text-center p-3 text-muted bg-white rounded">No records found.</div>');
            }

            // SESSION LOGS MODAL (WITH AUTO-LOGOUT & RE-LOGIN SUMMARY)
            $(document).on('click', '.session-history-btn', function() {
                let userId = $(this).data('userid');
                $('#sessionLogUserId').val(userId);
                let today = new Date().toISOString().split('T')[0];
                $('#sessionLogDate').val(today);
                fetchSessionLogs(userId, today);
                $('#sessionLogsModal').modal('show');
            });
            $('#sessionLogDate').on('change', function() {
                fetchSessionLogs($('#sessionLogUserId').val(), $(this).val());
            });

            function fetchSessionLogs(userId, dateStr) {
                $('#sessionLogsContainer').html(
                    '<div class="text-center p-3"><i class="fas fa-spinner fa-spin fa-2x text-info"></i></div>');
                $.get(`/api/v1/get-session-logs?user_id=${userId}&date=${dateStr}`, function(res) {
                    let s = res.summary || {
                        total_logins: 0,
                        auto_logouts: 0,
                        manual_logouts: 0,
                        relogins_after_auto_logout: 0
                    };
                    $('#sessionSummaryCards').html(`
                        <div class="col-6 col-md-3"><div class="kpi-mini-card"><div class="small text-muted">Total Logins</div><h5 class="fw-bold text-success mb-0">${s.total_logins}</h5></div></div>
                        <div class="col-6 col-md-3"><div class="kpi-mini-card"><div class="small text-muted">Auto-Logouts</div><h5 class="fw-bold text-warning mb-0">${s.auto_logouts}</h5></div></div>
                        <div class="col-6 col-md-3"><div class="kpi-mini-card"><div class="small text-muted">Re-Logins After Auto</div><h5 class="fw-bold text-danger mb-0">${s.relogins_after_auto_logout}</h5></div></div>
                        <div class="col-6 col-md-3"><div class="kpi-mini-card"><div class="small text-muted">Manual Logouts</div><h5 class="fw-bold text-primary mb-0">${s.manual_logouts}</h5></div></div>
                    `);

                    let logs = res.data || [];
                    if (logs.length === 0) {
                        $('#sessionLogsContainer').html(
                            '<div class="alert alert-secondary text-center small fw-bold">No session events logged for this date.</div>'
                            );
                        return;
                    }

                    let html = '<ul class="list-group shadow-sm">';
                    logs.forEach((log, idx) => {
                        let badgeMap = {
                            login: '<span class="badge bg-success">LOGIN</span>',
                            manual_logout: '<span class="badge bg-primary">MANUAL LOGOUT</span>',
                            auto_logout: '<span class="badge bg-warning text-dark">AUTO-LOGOUT (15m Idle)</span>',
                            force_logout: '<span class="badge bg-danger">FORCE LOGOUT</span>'
                        };
                        let mapBtn = (log.latitude && log.longitude && log.latitude !==
                                'Location Denied') ?
                            `<a href="https://maps.google.com/?q=${log.latitude},${log.longitude}" target="_blank" class="btn btn-xs btn-outline-primary ms-2"><i class="fas fa-map-marker-alt text-danger"></i> Map</a>` :
                            '';
                        html += `<li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <span class="text-muted small me-2">#${idx + 1}</span>
                                ${badgeMap[log.event_type] || log.event_type}
                                ${log.device_role ? `<span class="badge bg-light text-dark border ms-1">${log.device_role}</span>` : ''}
                                ${mapBtn}
                            </div>
                            <div class="fw-bold small text-dark"><i class="far fa-clock me-1 text-info"></i>${log.event_time}</div>
                        </li>`;
                    });
                    html += '</ul>';
                    $('#sessionLogsContainer').html(html);
                });
            }

            // GENERATE ID, EDIT SHIFT, BULK SHIFT & BULK DELETE
            $('#btnOpenGenerateModal').click(function() {
                $('#generateAccessForm')[0].reset();
                $('#g_p_time_from').val('09:00');
                $('#g_p_time_to').val('18:00');
                $.get('/api/v1/get-active-companies', function(res) {
                    let opts = '';
                    gCompanyMap = {};
                    (res.data || []).forEach(c => {
                        opts += `<option value="${c.company_name}">`;
                        gCompanyMap[c.company_name] = c.id;
                    });
                    $('#g_companyList').html(opts);
                });
                $('#generateAccessModal').modal('show');
            });

            $('#g_company_input').on('input change', function() {
                let compId = gCompanyMap[$(this).val()];
                if (!compId) return;
                $('#g_company_id').val(compId);
                $.post('/api/v1/get-branches-by-companies', {
                    company_ids: [compId]
                }, function(res) {
                    let opts = '';
                    gBranchMap = {};
                    if (res.data && res.data.length) {
                        res.data.forEach(b => {
                            let k = `${b.branch_name} (${b.branch_id})`;
                            opts += `<option value="${k}">`;
                            gBranchMap[k] = b.id;
                        });
                        $('#g_branchList').html(opts);
                        $('#g_branch_input').prop('disabled', false).val('').attr('placeholder',
                            'Search Branch (Blank for HO)');
                    } else {
                        $('#g_branch_input').val('Head Office').prop('disabled', true);
                    }
                });
                $.get('/api/v1/get-departments-by-company?company_id=' + compId, function(res) {
                    let opts = '';
                    gDeptMap = {};
                    (res.data || []).forEach(d => {
                        opts += `<option value="${d.department_name}">`;
                        gDeptMap[d.department_name] = d.id;
                    });
                    $('#g_deptList').html(opts);
                    $('#g_dept_input').prop('disabled', false).val('').attr('placeholder',
                        'Search Department');
                });
            });

            $('#g_branch_input').on('input change', function() {
                $('#g_branch_id').val(gBranchMap[$(this).val()] || '');
                if ($('#g_dept_id').val()) $('#g_dept_input').trigger('change');
            });

            $('#g_dept_input').on('input change', function() {
                let val = $(this).val();
                if (!gDeptMap[val]) return;
                $('#g_dept_id').val(gDeptMap[val]);
                $.get(`/api/v1/get-employees-list?company_id=${$('#g_company_id').val()}&branch_id=${$('#g_branch_id').val() || ''}&department_name=${encodeURIComponent(val)}`,
                    function(res) {
                        let opts = '';
                        gEmpMap = {};
                        (res.data || []).forEach(e => {
                            let k = `${e.full_name} (${e.member_id})`;
                            opts += `<option value="${k}">`;
                            gEmpMap[k] = e.member_id;
                        });
                        $('#g_empList').html(opts);
                        $('#g_emp_search').prop('disabled', false).val('').attr('placeholder',
                            'Search Employee');
                    });
            });

            $('#g_emp_search').on('input change', function() {
                $('#g_user_id').val(gEmpMap[$(this).val()] || '');
            });

            $('#generateAccessForm').submit(function(e) {
                e.preventDefault();
                $.post('/api/v1/generate-access', {
                    user_id: $('#g_user_id').val(),
                    panel_assign: $('#g_panel_assign').val(),
                    p_time_from: $('#g_p_time_from').val(),
                    p_time_to: $('#g_p_time_to').val()
                }, function(res) {
                    table.ajax.reload(null, false);
                    $('#generateAccessModal').modal('hide');
                    $('#show_panel_id').text(res.data.panel_id);
                    $('#show_password').text(res.data.panel_password);
                    $('#show_passkey').text(res.data.passkey);
                    $('#credentialsModal').modal('show');
                }).fail(err => alert(err.responseJSON?.message || 'Error generating credentials.'));
            });

            $(document).on('click', '.edit-shift-btn', function() {
                $('#edit_shift_panel_id').val($(this).data('id'));
                $('#edit_time_from').val($(this).data('from'));
                $('#edit_time_to').val($(this).data('to'));
                $('#editShiftModal').modal('show');
            });
            $('#editShiftForm').submit(function(e) {
                e.preventDefault();
                $.post('/api/v1/update-shift-timings', {
                    panel_id: $('#edit_shift_panel_id').val(),
                    p_time_from: $('#edit_time_from').val(),
                    p_time_to: $('#edit_time_to').val()
                }, function(res) {
                    $('#editShiftModal').modal('hide');
                    table.ajax.reload(null, false);
                    alert(res.message);
                });
            });

            $('#btnOpenBulkShiftModal').click(function() {
                $('#bulkShiftForm')[0].reset();
                $.get('/api/v1/get-active-companies', function(res) {
                    let opts = '';
                    bCompanyMap = {};
                    (res.data || []).forEach(c => {
                        opts += `<option value="${c.company_name}">`;
                        bCompanyMap[c.company_name] = c.id;
                    });
                    $('#b_companyList').html(opts);
                });
                $('#bulkShiftModal').modal('show');
            });
            $('#b_company_input').on('input change', function() {
                $('#b_company_id').val(bCompanyMap[$(this).val()] || '');
            });
            $('#bulkShiftForm').submit(function(e) {
                e.preventDefault();
                if (!confirm('Overwrite shift timings for all employees in this company?')) return;
                $.post('/api/v1/update-company-shift-timings', {
                    company_id: $('#b_company_id').val(),
                    p_time_from: $('#b_time_from').val(),
                    p_time_to: $('#b_time_to').val()
                }, function(res) {
                    $('#bulkShiftModal').modal('hide');
                    table.ajax.reload(null, false);
                    alert(res.message);
                });
            });

            // Bulk Delete Wired Up
            $('#selectAllCheckbox').on('change', function() {
                $('.row-checkbox').prop('checked', $(this).prop('checked'));
                toggleDeleteBtn();
            });
            $(document).on('change', '.row-checkbox', toggleDeleteBtn);

            function toggleDeleteBtn() {
                if (CAN_DELETE && $('.row-checkbox:checked').length > 0) $('#btnBulkDelete').removeClass('d-none');
                else $('#btnBulkDelete').addClass('d-none');
            }
            $('#btnBulkDelete').on('click', function() {
                let ids = $('.row-checkbox:checked').map(function() {
                    return $(this).val();
                }).get();
                if (!confirm(`Permanently delete ${ids.length} selected panel access record(s)?`)) return;
                $.post('/api/v1/panel-access/bulk-delete', {
                    panel_ids: ids
                }, function(res) {
                    $('#selectAllCheckbox').prop('checked', false);
                    toggleDeleteBtn();
                    table.ajax.reload(null, false);
                    alert(res.message);
                });
            });
        });
    </script>
@endpush
