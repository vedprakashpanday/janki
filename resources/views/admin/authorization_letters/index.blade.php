@extends('layout.app')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet" />

    <style>
        .auth-page-card {
            border: 0;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
        }

        .mobile-auth-card {
            border: 1px solid #e2e8f0;
            border-left: 4px solid #1e293b;
            border-radius: 12px;
            background: #fff;
            transition: box-shadow 0.2s ease, border-color 0.2s ease;
        }

        .mobile-auth-card.card-selected {
            border-color: #2563eb;
            background: #f8fbff;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.14);
        }

        /* Bottom-Center Floating Bulk Action Bar */
        .floating-bulk-bar {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1055;
            background: #0f172a;
            color: #fff;
            padding: 10px 16px;
            border-radius: 50px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.35);
            display: none;
            align-items: center;
            gap: 10px;
            max-width: 94vw;
            white-space: nowrap;
        }

        .floating-bulk-bar.show {
            display: inline-flex;
        }

        .section-subhead {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #1e293b;
            background: #f1f5f9;
            padding: 6px 10px;
            border-left: 3px solid #2563eb;
            border-radius: 4px;
            margin-bottom: 10px;
        }

        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
        }

        @media (max-width: 767.98px) {
            .floating-bulk-bar {
                bottom: 14px;
                padding: 8px 12px;
                gap: 8px;
            }

            .floating-bulk-bar .bulk-btn-text {
                display: none;
            }
        }
    </style>

    <div class="container-fluid p-0">
        <!-- HEADER -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg, #1e293b);">
                    <i class="fas fa-file-signature me-2 text-primary"></i>Authorization Letters
                </h4>
                <small class="text-muted">Manage, approve &amp; print Sale Deed / Property Registration Authorization
                    Letters</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" id="btnReloadLetters">
                    <i class="fas fa-sync-alt me-1"></i> <span class="d-none d-sm-inline">Refresh</span>
                </button>
                <button type="button" class="btn btn-primary btn-sm fw-bold px-3 shadow-sm d-none" id="btnAddAuthLetter">
                    <i class="fas fa-plus me-1"></i> Create Authorization Letter
                </button>
            </div>
        </div>

        <!-- FILTER BAR -->
        <div class="card auth-page-card mb-3">
            <div class="card-body py-3">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-bold text-secondary mb-1">Filter by Company</label>
                        <select id="filterCompany" class="form-select form-select-sm">
                            <option value="">All Companies</option>
                        </select>
                    </div>
                    <div class="col-md-4 col-sm-6 d-md-none">
                        <label class="form-label small fw-bold text-secondary mb-1">Search</label>
                        <input type="text" id="mobileSearchInput" class="form-control form-control-sm"
                            placeholder="Ref No, Resolution, Director, Khata...">
                    </div>
                    <div class="col-md-4 col-sm-12 text-md-end ms-auto">
                        <span class="badge bg-light text-dark border px-3 py-2" id="totalCountBadge">
                            Total Records: 0
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- DESKTOP & TABLET VIEW (DataTable) -->
        <div class="card auth-page-card d-none d-md-block">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="authLettersTable" class="table table-bordered table-hover align-middle w-100"
                        style="font-size: 13px;">
                        <thead class="table-dark">
                            <tr>
                                <th class="text-center" style="width: 36px;">
                                    <input type="checkbox" class="form-check-input" id="selectAllDesktop"
                                        title="Select All">
                                </th>
                                <th style="width: 45px;">S.N.</th>
                                <th>Ref No. &amp; Date</th>
                                <th>Company</th>
                                <th>Resolution</th>
                                <th>Customers</th>
                                <th>Registry (New)</th>
                                <th>Signatories</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width: 170px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MOBILE VIEW (Cards) -->
        <div class="d-block d-md-none">
            <div id="mobileCardsContainer" class="d-flex flex-column gap-3 pb-5">
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-spinner fa-spin me-1"></i> Loading records...
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2 mb-5 px-1" id="mobilePaginationWrap"
                style="display: none !important;">
                <button type="button" class="btn btn-outline-primary btn-sm" id="mobilePrevBtn">
                    <i class="fas fa-chevron-left"></i> Prev
                </button>
                <span class="small fw-bold text-secondary" id="mobilePageInfo">Page 1</span>
                <button type="button" class="btn btn-outline-primary btn-sm" id="mobileNextBtn">
                    Next <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- BOTTOM-CENTER FLOATING BULK ACTION BAR -->
    <div class="floating-bulk-bar" id="floatingBulkBar">
        <span class="badge bg-primary rounded-pill px-2 py-1" id="selectedCountBadge">0 Selected</span>
        <button type="button" class="btn btn-outline-light btn-sm rounded-pill fw-semibold" id="btnFloatingSelectAll"
            title="Select / Unselect All">
            <i class="fas fa-check-double"></i>
            <span class="bulk-btn-text ms-1" id="lblFloatingSelectAll">Select All</span>
        </button>
        <button type="button" class="btn btn-danger btn-sm rounded-pill fw-bold d-none" id="btnFloatingDeleteSelected"
            title="Delete Selected">
            <i class="fas fa-trash-alt"></i>
            <span class="bulk-btn-text ms-1">Delete Selected</span>
        </button>
        <button type="button" class="btn btn-link text-light btn-sm p-0 px-1" id="btnFloatingClear"
            title="Clear Selection">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- CREATE / EDIT MODAL -->
    <div class="modal fade" id="authLetterModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white py-2">
                    <h6 class="modal-title fw-bold mb-0" id="authLetterModalTitle">
                        <i class="fas fa-file-signature me-2 text-warning"></i>Create Authorization Letter
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <form id="authLetterForm">
                    <input type="hidden" id="edit_letter_id" value="">

                    <div class="modal-body p-3 p-md-4" style="max-height: 75vh; overflow-y: auto;">
                        <!-- 1. COMPANY, REF & RESOLUTION -->
                        <div class="section-subhead">1. Company, Reference &amp; Board Resolution Details</div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Select Company <span
                                        class="text-danger">*</span></label>
                                <select id="company_id" name="company_id" class="form-select" required
                                    style="width: 100%;">
                                    <option value="">-- Select Company --</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Ref. No. <span
                                        class="text-danger">*</span></label>
                                <input type="text" id="ref_no" name="ref_no" class="form-control fw-bold"
                                    placeholder="e.g. ABDPL/AUTH/01" required>
                                <small class="text-muted">Auto-generated (editable)</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Authorization Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" id="auth_date" name="auth_date" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Board Resolution No. <span
                                        class="text-danger">*</span></label>
                                <input type="text" id="resolution_no" name="resolution_no"
                                    class="form-control fw-bold" placeholder="e.g. 01" required>
                                <small class="text-muted">Auto-generated series starting from 01 (editable)</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Board Resolution Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" id="resolution_date" name="resolution_date" class="form-control"
                                    required>
                            </div>
                        </div>

                        <!-- 2. CUSTOMERS (MULTI-SELECT) -->
                        <div class="section-subhead">2. Customer Details (Multiple Selection Supported)</div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Select Customer(s) <span
                                        class="text-danger">*</span></label>
                                <select id="customer_ids" name="customer_ids[]" class="form-select" multiple="multiple"
                                    required style="width: 100%;"></select>
                                <small class="text-muted">Selected company ke sabhi customers `Name (Code)` format me
                                    dikhenge.</small>
                            </div>
                        </div>

                        <!-- 3. REGISTRY / PROPERTY RECORD -->
                        <div class="section-subhead">3. Registry / Property Record Details</div>
                        <div class="border rounded p-3 mb-3 bg-light">
                            <div class="small fw-bold text-secondary mb-2">
                                <i class="fas fa-history me-1"></i> Row 1: Old Registry Record <span
                                    class="badge bg-secondary ms-1">Optional</span>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-1">Old Khata No.</label>
                                    <input type="text" id="old_khata" name="old_khata"
                                        class="form-control form-control-sm" placeholder="Optional">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-1">Old Khesra No.</label>
                                    <input type="text" id="old_khesra" name="old_khesra"
                                        class="form-control form-control-sm" placeholder="Optional">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-1">Old Rakwa</label>
                                    <input type="text" id="old_rakwa" name="old_rakwa"
                                        class="form-control form-control-sm" placeholder="Optional">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-1">Old Decimal</label>
                                    <input type="text" id="old_decimal" name="old_decimal"
                                        class="form-control form-control-sm" placeholder="Optional">
                                </div>
                            </div>

                            <hr class="my-2">

                            <div class="small fw-bold text-primary mb-2">
                                <i class="fas fa-landmark me-1"></i> Row 2: New Registry Record <span
                                    class="badge bg-danger ms-1">Mandatory</span>
                            </div>
                            <div class="row g-2">
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-1">New Khata No. <span
                                            class="text-danger">*</span></label>
                                    <input type="text" id="new_khata" name="new_khata"
                                        class="form-control form-control-sm" required>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-1">New Khesra No. <span
                                            class="text-danger">*</span></label>
                                    <input type="text" id="new_khesra" name="new_khesra"
                                        class="form-control form-control-sm" required>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-1">New Rakwa <span
                                            class="text-danger">*</span></label>
                                    <input type="text" id="new_rakwa" name="new_rakwa"
                                        class="form-control form-control-sm" required>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-1">New Decimal <span
                                            class="text-danger">*</span></label>
                                    <input type="text" id="new_decimal" name="new_decimal"
                                        class="form-control form-control-sm" required>
                                </div>
                            </div>
                        </div>

                        <!-- 4. SIGNATORIES -->
                        <div class="section-subhead">4. Signatories &amp; Specimen Signature</div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Authorising Director <span
                                        class="text-danger">*</span></label>
                                <select id="director_id" name="director_id" class="form-select" required
                                    style="width: 100%;">
                                    <option value="">-- Select Director --</option>
                                </select>
                                <input type="hidden" id="director_name" name="director_name">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Director DIN</label>
                                <input type="text" id="director_din" name="director_din" class="form-control"
                                    value="10876865">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Authorised CEO / CMD <span
                                        class="text-danger">*</span></label>
                                <select id="ceo_id" name="ceo_id" class="form-select" required style="width: 100%;">
                                    <option value="">-- Select CEO --</option>
                                </select>
                                <input type="hidden" id="ceo_name" name="ceo_name">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">CEO DIN</label>
                                <input type="text" id="ceo_din" name="ceo_din" class="form-control"
                                    value="10876864">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Name of Specimen Signatory <span
                                        class="text-danger">*</span></label>
                                <input type="text" id="specimen_name" name="specimen_name" class="form-control"
                                    placeholder="e.g. Amitabh Kumar" required>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-secondary btn-sm px-3"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold" id="btnSubmitAuthLetter">
                            <i class="fas fa-save me-1"></i> Save Authorization Letter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            const MODULE_SLUG = 'auth_letter';
            const portalPrefix = window.location.pathname.split('/')[1] || 'admin';

            function getAuthToken() {
                if (portalPrefix === 'employee') {
                    return localStorage.getItem('emp_token') || localStorage.getItem('admin_token') || '';
                }
                if (portalPrefix === 'member') {
                    return localStorage.getItem('member_token') || localStorage.getItem('mem_token') || '';
                }
                if (portalPrefix === 'ceo' || portalPrefix === 'director') {
                    return localStorage.getItem('board_token') || localStorage.getItem('admin_token') || '';
                }
                return localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || '';
            }

            function authHeaders() {
                return {
                    'Authorization': 'Bearer ' + getAuthToken(),
                    'Accept': 'application/json'
                };
            }

            // State
            let userContext = null;
            let isGodMode = false;
            let userPerms = [];
            let formMeta = {
                companies: [],
                directors: [],
                ceos: [],
                default_dins: {
                    director_din: '10876865',
                    ceo_din: '10876864'
                }
            };
            let dataTable = null;
            let currentPageRows = [];
            let selectedIds = new Set();
            let isEditMode = false;
            let mobilePage = 0;
            const mobilePageSize = 10;
            let mobileSearchTimer = null;

            const authModalEl = document.getElementById('authLetterModal');
            const authModal = new bootstrap.Modal(authModalEl);

            function hasPerm(action) {
                if (isGodMode) return true;
                return userPerms.includes(MODULE_SLUG + '_' + action);
            }

            function canAddAny() {
                return hasPerm('add_direct') || hasPerm('add_request') || hasPerm('add');
            }

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function todayIso() {
                const d = new Date();
                const m = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                return `${d.getFullYear()}-${m}-${day}`;
            }

            function renderStatusBadge(status) {
                const st = (status || 'active').toLowerCase();
                if (st === 'active') return '<span class="badge bg-success">Active</span>';
                if (st === 'pending') return '<span class="badge bg-warning text-dark">Pending</span>';
                return '<span class="badge bg-danger">Inactive</span>';
            }

            function buildActionButtons(row) {
                const st = (row.status || 'active').toLowerCase();
                let btns = '<div class="d-flex flex-wrap justify-content-center gap-1">';

                if (hasPerm('print')) {
                    btns += `<button type="button" class="btn btn-outline-dark btn-sm py-0 px-2 btn-print-letter" data-id="${row.id}" title="Print PDF">
                                <i class="fas fa-print"></i>
                             </button>`;
                }

                if (hasPerm('edit')) {
                    btns += `<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 btn-edit-letter" data-id="${row.id}" title="Edit">
                                <i class="fas fa-edit"></i>
                             </button>`;
                }

                if (st === 'pending' && hasPerm('appr')) {
                    btns += `<button type="button" class="btn btn-success btn-sm py-0 px-2 btn-approve-letter" data-id="${row.id}" title="Approve (Active)">
                                <i class="fas fa-check"></i>
                             </button>`;
                }

                if (st === 'pending' && hasPerm('rej')) {
                    btns += `<button type="button" class="btn btn-warning btn-sm py-0 px-2 btn-reject-letter" data-id="${row.id}" title="Reject (Inactive)">
                                <i class="fas fa-ban"></i>
                             </button>`;
                }

                if (hasPerm('delete')) {
                    btns += `<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 btn-delete-letter" data-id="${row.id}" title="Delete">
                                <i class="fas fa-trash"></i>
                             </button>`;
                }

                btns += '</div>';
                return btns;
            }

            // =================================================================
            // FLOATING BULK SELECTION BAR LOGIC
            // =================================================================
            function updateFloatingBar() {
                const count = selectedIds.size;
                const bar = $('#floatingBulkBar');

                if (count > 0) {
                    $('#selectedCountBadge').text(`${count} Selected`);
                    bar.addClass('show');

                    if (hasPerm('delete')) {
                        $('#btnFloatingDeleteSelected').removeClass('d-none');
                    } else {
                        $('#btnFloatingDeleteSelected').addClass('d-none');
                    }

                    const visibleIds = currentPageRows.map(r => String(r.id));
                    const allVisibleSelected = visibleIds.length > 0 && visibleIds.every(id => selectedIds.has(id));
                    $('#lblFloatingSelectAll').text(allVisibleSelected ? 'Unselect All' : 'Select All');
                    $('#selectAllDesktop').prop('checked', allVisibleSelected);
                } else {
                    bar.removeClass('show');
                    $('#selectAllDesktop').prop('checked', false);
                }
            }

            function syncCheckboxesUi() {
                $('.row-checkbox, .mobile-row-checkbox').each(function() {
                    const id = String($(this).val());
                    const checked = selectedIds.has(id);
                    $(this).prop('checked', checked);
                    $(this).closest('.mobile-auth-card').toggleClass('card-selected', checked);
                });
                updateFloatingBar();
            }

            $(document).on('change', '.row-checkbox, .mobile-row-checkbox', function() {
                const id = String($(this).val());
                if ($(this).is(':checked')) selectedIds.add(id);
                else selectedIds.delete(id);
                syncCheckboxesUi();
            });

            $('#selectAllDesktop').on('change', function() {
                const isChecked = $(this).is(':checked');
                currentPageRows.forEach(r => {
                    if (isChecked) selectedIds.add(String(r.id));
                    else selectedIds.delete(String(r.id));
                });
                syncCheckboxesUi();
            });

            $('#btnFloatingSelectAll').on('click', function() {
                const visibleIds = currentPageRows.map(r => String(r.id));
                const allSelected = visibleIds.length > 0 && visibleIds.every(id => selectedIds.has(id));
                visibleIds.forEach(id => {
                    if (allSelected) selectedIds.delete(id);
                    else selectedIds.add(id);
                });
                syncCheckboxesUi();
            });

            $('#btnFloatingClear').on('click', function() {
                selectedIds.clear();
                syncCheckboxesUi();
            });

            $('#btnFloatingDeleteSelected').on('click', function() {
                const ids = Array.from(selectedIds).map(Number);
                if (!ids.length) return;
                if (!confirm(
                        `Are you sure you want to delete ${ids.length} selected Authorization Letter(s)?`))
                    return;

                $.ajax({
                    url: '/api/v1/authorization-letters/bulk-delete',
                    type: 'POST',
                    headers: authHeaders(),
                    data: {
                        ids: ids
                    },
                    success: function(res) {
                        selectedIds.clear();
                        updateFloatingBar();
                        reloadListing();
                        alert(res.message || 'Deleted successfully!');
                    },
                    error: function(xhr) {
                        alert(xhr.responseJSON?.message || 'Bulk delete failed!');
                    }
                });
            });

            // =================================================================
            // INIT SELECT2 DROPDOWNS
            // =================================================================
            function initSelect2() {
                $('#company_id').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#authLetterModal'),
                    placeholder: '-- Select Company --',
                    allowClear: true
                });

                $('#customer_ids').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#authLetterModal'),
                    placeholder: 'Select one or more customers...',
                    closeOnSelect: false
                });

                $('#director_id').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#authLetterModal'),
                    placeholder: '-- Select Director --',
                    allowClear: true
                });

                $('#ceo_id').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#authLetterModal'),
                    placeholder: '-- Select CEO --',
                    allowClear: true
                });
            }

            // =================================================================
            // LOAD CONTEXT & FORM META
            // =================================================================
            function loadContextAndMeta() {
                const ctxReq = $.ajax({
                    url: '/api/v1/context',
                    type: 'GET',
                    headers: authHeaders()
                });
                const metaReq = $.ajax({
                    url: '/api/v1/authorization-letters/meta',
                    type: 'GET',
                    headers: authHeaders()
                });

                $.when(ctxReq, metaReq).done(function(ctxRes, metaRes) {
                    userContext = ctxRes[0] || {};
                    isGodMode = Boolean(userContext.is_god || portalPrefix === 'admin' || portalPrefix ===
                        'ceo');
                    userPerms = Array.isArray(userContext.permissions) ? userContext.permissions : [];

                    if (canAddAny()) {
                        $('#btnAddAuthLetter').removeClass('d-none');
                    }

                    formMeta = metaRes[0] || formMeta;

                    // Populate Companies (Filter + Form)
                    let filterOpts = '<option value="">All Companies</option>';
                    let formCompOpts = '<option value="">-- Select Company --</option>';
                    (formMeta.companies || []).forEach(c => {
                        const label = c.company_code ? `${c.company_name} (${c.company_code})` : c
                            .company_name;
                        filterOpts += `<option value="${c.id}">${escapeHtml(label)}</option>`;
                        formCompOpts += `<option value="${c.id}">${escapeHtml(label)}</option>`;
                    });
                    $('#filterCompany').html(filterOpts);
                    $('#company_id').html(formCompOpts);

                    // Populate Directors
                    let dirOpts = '<option value="">-- Select Director --</option>';
                    (formMeta.directors || []).forEach(d => {
                        const label = d.code ? `${d.name} (${d.code})` : d.name;
                        dirOpts +=
                            `<option value="${d.id}" data-name="${escapeHtml(d.name)}">${escapeHtml(label)}</option>`;
                    });
                    $('#director_id').html(dirOpts);

                    // Populate CEOs
                    let ceoOpts = '<option value="">-- Select CEO --</option>';
                    (formMeta.ceos || []).forEach(c => {
                        const label = c.code ? `${c.name} (${c.code})` : c.name;
                        ceoOpts +=
                            `<option value="${c.id}" data-name="${escapeHtml(c.name)}">${escapeHtml(label)}</option>`;
                    });
                    $('#ceo_id').html(ceoOpts);

                    initSelect2();
                    initDataTable();
                    loadMobileCards();
                }).fail(function() {
                    alert('Failed to initialize Authorization Letters module. Please re-login or refresh.');
                });
            }

            // =================================================================
            // DESKTOP DATATABLE & MOBILE CARDS RENDERER
            // =================================================================
            function initDataTable() {
                if (dataTable) {
                    dataTable.ajax.reload(null, false);
                    return;
                }

                dataTable = $('#authLettersTable').DataTable({
                    processing: true,
                    serverSide: true,
                    ordering: false,
                    pageLength: 10,
                    ajax: {
                        url: '/api/v1/authorization-letters',
                        type: 'GET',
                        headers: authHeaders(),
                        data: function(d) {
                            d.company_id = $('#filterCompany').val();
                        },
                        dataSrc: function(json) {
                            currentPageRows = json.data || [];
                            $('#totalCountBadge').text(`Total Records: ${json.recordsFiltered ?? 0}`);
                            return currentPageRows;
                        }
                    },
                    columns: [{
                            data: 'id',
                            className: 'text-center',
                            render: function(id) {
                                const checked = selectedIds.has(String(id)) ? 'checked' : '';
                                return `<input type="checkbox" class="form-check-input row-checkbox" value="${id}" ${checked}>`;
                            }
                        },
                        {
                            data: null,
                            render: function(data, type, row, meta) {
                                return meta.row + meta.settings._iDisplayStart + 1;
                            }
                        },
                        {
                            data: null,
                            render: function(r) {
                                return `<div class="fw-bold text-primary">${escapeHtml(r.ref_no)}</div>
                                        <small class="text-muted"><i class="far fa-calendar-alt me-1"></i>${escapeHtml(r.auth_date_fmt)}</small>`;
                            }
                        },
                        {
                            data: 'company_name',
                            render: function(val, type, r) {
                                return `<div class="fw-semibold">${escapeHtml(val)}</div>
                                        ${r.company_code ? `<small class="text-muted">${escapeHtml(r.company_code)}</small>` : ''}`;
                            }
                        },
                        {
                            data: null,
                            render: function(r) {
                                return `<div><strong>No:</strong> ${escapeHtml(r.resolution_no)}</div>
                                        <small class="text-muted">${escapeHtml(r.resolution_date)}</small>`;
                            }
                        },
                        {
                            data: 'customers_text',
                            render: function(val, type, r) {
                                return `<div style="max-width: 210px; white-space: normal;">${escapeHtml(val)}</div>`;
                            }
                        },
                        {
                            data: null,
                            render: function(r) {
                                return `<small><strong>Khata:</strong> ${escapeHtml(r.new_khata)}<br><strong>Khesra:</strong> ${escapeHtml(r.new_khesra)}</small>`;
                            }
                        },
                        {
                            data: null,
                            render: function(r) {
                                return `<small><strong>Dir:</strong> ${escapeHtml(r.director_name)}<br><strong>CEO:</strong> ${escapeHtml(r.ceo_name)}</small>`;
                            }
                        },
                        {
                            data: 'status',
                            className: 'text-center',
                            render: function(st) {
                                return renderStatusBadge(st);
                            }
                        },
                        {
                            data: null,
                            className: 'text-center',
                            render: function(r) {
                                return buildActionButtons(r);
                            }
                        }
                    ],
                    drawCallback: function() {
                        syncCheckboxesUi();
                    }
                });
            }

            function loadMobileCards() {
                if (window.innerWidth >= 768) return;

                const searchVal = $('#mobileSearchInput').val() || '';
                const compVal = $('#filterCompany').val() || '';

                $('#mobileCardsContainer').html(
                    '<div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Loading...</div>'
                    );

                $.ajax({
                    url: '/api/v1/authorization-letters',
                    type: 'GET',
                    headers: authHeaders(),
                    data: {
                        start: mobilePage * mobilePageSize,
                        length: mobilePageSize,
                        company_id: compVal,
                        search: searchVal
                    },
                    success: function(res) {
                        const rows = res.data || [];
                        const totalFiltered = res.recordsFiltered || 0;
                        currentPageRows = rows;
                        $('#totalCountBadge').text(`Total Records: ${totalFiltered}`);

                        if (!rows.length) {
                            $('#mobileCardsContainer').html(
                                '<div class="card p-4 text-center text-muted">No Authorization Letters found.</div>'
                                );
                            $('#mobilePaginationWrap').hide();
                            updateFloatingBar();
                            return;
                        }

                        let html = '';
                        rows.forEach(r => {
                            const isChecked = selectedIds.has(String(r.id));
                            html += `
                                <div class="mobile-auth-card p-3 shadow-sm ${isChecked ? 'card-selected' : ''}">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div class="d-flex align-items-start gap-2">
                                            <input type="checkbox" class="form-check-input mt-1 mobile-row-checkbox" value="${r.id}" ${isChecked ? 'checked' : ''}>
                                            <div>
                                                <div class="fw-bold text-primary">${escapeHtml(r.ref_no)}</div>
                                                <small class="text-muted">${escapeHtml(r.company_name)}</small>
                                            </div>
                                        </div>
                                        <div>${renderStatusBadge(r.status)}</div>
                                    </div>

                                    <div class="small mb-2" style="line-height: 1.55;">
                                        <div><strong>Auth Date:</strong> ${escapeHtml(r.auth_date_fmt)} &nbsp;|&nbsp; <strong>Res No:</strong> ${escapeHtml(r.resolution_no)} (${escapeHtml(r.resolution_date)})</div>
                                        <div><strong>Customers:</strong> ${escapeHtml(r.customers_text)}</div>
                                        <div><strong>New Registry:</strong> Khata ${escapeHtml(r.new_khata)}, Khesra ${escapeHtml(r.new_khesra)}</div>
                                        <div><strong>Director:</strong> ${escapeHtml(r.director_name)} &nbsp;|&nbsp; <strong>CEO:</strong> ${escapeHtml(r.ceo_name)}</div>
                                    </div>

                                    <div class="border-top pt-2 d-flex justify-content-end">
                                        ${buildActionButtons(r)}
                                    </div>
                                </div>
                            `;
                        });

                        $('#mobileCardsContainer').html(html);

                        const totalPages = Math.max(1, Math.ceil(totalFiltered / mobilePageSize));
                        $('#mobilePageInfo').text(`Page ${mobilePage + 1} of ${totalPages}`);
                        $('#mobilePrevBtn').prop('disabled', mobilePage <= 0);
                        $('#mobileNextBtn').prop('disabled', (mobilePage + 1) >= totalPages);
                        $('#mobilePaginationWrap').css('display', totalPages > 1 ? 'flex' : 'none');

                        updateFloatingBar();
                    }
                });
            }

            function reloadListing() {
                if (dataTable) dataTable.ajax.reload(null, false);
                loadMobileCards();
            }

            $('#filterCompany').on('change', function() {
                mobilePage = 0;
                reloadListing();
            });

            $('#mobileSearchInput').on('input', function() {
                clearTimeout(mobileSearchTimer);
                mobileSearchTimer = setTimeout(() => {
                    mobilePage = 0;
                    loadMobileCards();
                }, 350);
            });

            $('#mobilePrevBtn').on('click', function() {
                if (mobilePage > 0) {
                    mobilePage--;
                    loadMobileCards();
                }
            });

            $('#mobileNextBtn').on('click', function() {
                mobilePage++;
                loadMobileCards();
            });

            $('#btnReloadLetters').on('click', reloadListing);

            // =================================================================
            // FORM INTERACTIONS (Company -> Auto Series + Customers, Signatories)
            // =================================================================
            function loadCustomersForCompany(companyId, preselectedIds = []) {
                const $cust = $('#customer_ids');
                $cust.empty().trigger('change');
                if (!companyId) return;

                $.ajax({
                    url: '/api/v1/authorization-letters/customers',
                    type: 'GET',
                    headers: authHeaders(),
                    data: {
                        company_id: companyId
                    },
                    success: function(res) {
                        const list = res.data || [];
                        list.forEach(c => {
                            const selected = preselectedIds.map(Number).includes(Number(c.id));
                            $cust.append(new Option(c.label, c.id, selected, selected));
                        });
                        $cust.trigger('change');
                    }
                });
            }

            function fetchNextSeries(companyId) {
                if (!companyId) return;
                $.ajax({
                    url: '/api/v1/authorization-letters/next-series',
                    type: 'GET',
                    headers: authHeaders(),
                    data: {
                        company_id: companyId
                    },
                    success: function(res) {
                        $('#ref_no').val(res.next_ref_no || '');
                        $('#resolution_no').val(res.next_resolution_no || '01');
                    }
                });
            }

            $('#company_id').on('change', function() {
                const companyId = $(this).val();
                if (!isEditMode) {
                    fetchNextSeries(companyId);
                    loadCustomersForCompany(companyId, []);
                } else {
                    // Edit mode me manually company change hone par customers reload honge
                    if ($(this).data('manual-change')) {
                        loadCustomersForCompany(companyId, []);
                    }
                }
            });

            $('#director_id').on('change', function() {
                const name = $(this).find(':selected').data('name') || '';
                $('#director_name').val(name);
            });

            $('#ceo_id').on('change', function() {
                const name = $(this).find(':selected').data('name') || '';
                $('#ceo_name').val(name);
                if (!isEditMode && name) {
                    $('#specimen_name').val(name);
                }
            });

            // Open Create Modal
            $('#btnAddAuthLetter').on('click', function() {
                isEditMode = false;
                $('#edit_letter_id').val('');
                $('#authLetterForm')[0].reset();
                $('#authLetterModalTitle').html(
                    '<i class="fas fa-file-signature me-2 text-warning"></i>Create Authorization Letter'
                    );
                $('#btnSubmitAuthLetter').html(
                '<i class="fas fa-save me-1"></i> Save Authorization Letter');

                $('#auth_date').val(todayIso());
                $('#resolution_date').val(todayIso());
                $('#director_din').val(formMeta.default_dins?.director_din || '10876865');
                $('#ceo_din').val(formMeta.default_dins?.ceo_din || '10876864');

                $('#company_id').data('manual-change', false).val('').trigger('change');
                $('#customer_ids').empty().trigger('change');
                $('#director_id').val('').trigger('change');
                $('#ceo_id').val('').trigger('change');

                authModal.show();
            });

            // Open Edit Modal
            $(document).on('click', '.btn-edit-letter', function() {
                const id = $(this).data('id');
                isEditMode = true;

                $.ajax({
                    url: `/api/v1/authorization-letters/${id}`,
                    type: 'GET',
                    headers: authHeaders(),
                    success: function(res) {
                        const d = res.data;
                        $('#edit_letter_id').val(d.id);
                        $('#authLetterModalTitle').html(
                            '<i class="fas fa-edit me-2 text-warning"></i>Edit Authorization Letter'
                            );
                        $('#btnSubmitAuthLetter').html(
                            '<i class="fas fa-save me-1"></i> Update Authorization Letter');

                        $('#company_id').data('manual-change', false).val(d.company_id).trigger(
                            'change');
                        $('#company_id').data('manual-change', true);

                        $('#ref_no').val(d.ref_no || '');
                        $('#auth_date').val(d.auth_date || '');
                        $('#resolution_no').val(d.resolution_no || '');
                        $('#resolution_date').val(d.resolution_date || '');

                        $('#old_khata').val(d.old_khata || '');
                        $('#old_khesra').val(d.old_khesra || '');
                        $('#old_rakwa').val(d.old_rakwa || '');
                        $('#old_decimal').val(d.old_decimal || '');

                        $('#new_khata').val(d.new_khata || '');
                        $('#new_khesra').val(d.new_khesra || '');
                        $('#new_rakwa').val(d.new_rakwa || '');
                        $('#new_decimal').val(d.new_decimal || '');

                        $('#director_id').val(d.director_id || '').trigger('change');
                        $('#director_name').val(d.director_name || '');
                        $('#director_din').val(d.director_din || '10876865');

                        $('#ceo_id').val(d.ceo_id || '').trigger('change');
                        $('#ceo_name').val(d.ceo_name || '');
                        $('#ceo_din').val(d.ceo_din || '10876864');

                        $('#specimen_name').val(d.specimen_name || '');

                        loadCustomersForCompany(d.company_id, d.customer_ids || []);
                        authModal.show();
                    },
                    error: function(xhr) {
                        alert(xhr.responseJSON?.message || 'Failed to load record.');
                    }
                });
            });

            // Save / Update Submit
            $('#authLetterForm').on('submit', function(e) {
                e.preventDefault();

                const editId = $('#edit_letter_id').val();
                const isUpdate = Boolean(editId);
                const btn = $('#btnSubmitAuthLetter');
                const origHtml = btn.html();

                const dirName = $('#director_name').val() || $('#director_id option:selected').data(
                    'name') || '';
                const ceoName = $('#ceo_name').val() || $('#ceo_id option:selected').data('name') || '';

                const payload = {
                    company_id: $('#company_id').val(),
                    ref_no: $('#ref_no').val(),
                    auth_date: $('#auth_date').val(),
                    resolution_no: $('#resolution_no').val(),
                    resolution_date: $('#resolution_date').val(),
                    customer_ids: $('#customer_ids').val() || [],
                    old_khata: $('#old_khata').val(),
                    old_khesra: $('#old_khesra').val(),
                    old_rakwa: $('#old_rakwa').val(),
                    old_decimal: $('#old_decimal').val(),
                    new_khata: $('#new_khata').val(),
                    new_khesra: $('#new_khesra').val(),
                    new_rakwa: $('#new_rakwa').val(),
                    new_decimal: $('#new_decimal').val(),
                    director_id: $('#director_id').val(),
                    director_name: dirName,
                    director_din: $('#director_din').val(),
                    ceo_id: $('#ceo_id').val(),
                    ceo_name: ceoName,
                    ceo_din: $('#ceo_din').val(),
                    specimen_name: $('#specimen_name').val(),
                };

                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

                $.ajax({
                    url: isUpdate ? `/api/v1/authorization-letters/${editId}` :
                        '/api/v1/authorization-letters',
                    type: isUpdate ? 'PUT' : 'POST',
                    headers: authHeaders(),
                    data: payload,
                    success: function(res) {
                        authModal.hide();
                        reloadListing();
                        alert(res.message || 'Saved successfully!');
                    },
                    error: function(xhr) {
                        const errors = xhr.responseJSON?.errors;
                        if (errors) {
                            const firstErr = Object.values(errors)[0]?.[0];
                            alert(firstErr || 'Validation error!');
                        } else {
                            alert(xhr.responseJSON?.message ||
                                'Error saving Authorization Letter!');
                        }
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(origHtml);
                    }
                });
            });

            // =================================================================
            // ROW ACTIONS: APPROVE, REJECT, DELETE, PRINT
            // =================================================================
            $(document).on('click', '.btn-approve-letter', function() {
                const id = $(this).data('id');
                if (!confirm('Approve this Authorization Letter and set status to Active?')) return;

                $.ajax({
                    url: `/api/v1/authorization-letters/${id}/approve`,
                    type: 'POST',
                    headers: authHeaders(),
                    success: function(res) {
                        reloadListing();
                        alert(res.message || 'Approved!');
                    },
                    error: function(xhr) {
                        alert(xhr.responseJSON?.message || 'Approve failed!');
                    }
                });
            });

            $(document).on('click', '.btn-reject-letter', function() {
                const id = $(this).data('id');
                if (!confirm('Reject this Authorization Letter and set status to Inactive?')) return;

                $.ajax({
                    url: `/api/v1/authorization-letters/${id}/reject`,
                    type: 'POST',
                    headers: authHeaders(),
                    success: function(res) {
                        reloadListing();
                        alert(res.message || 'Rejected!');
                    },
                    error: function(xhr) {
                        alert(xhr.responseJSON?.message || 'Reject failed!');
                    }
                });
            });

            $(document).on('click', '.btn-delete-letter', function() {
                const id = $(this).data('id');
                if (!confirm('Are you sure you want to delete this Authorization Letter?')) return;

                $.ajax({
                    url: `/api/v1/authorization-letters/${id}`,
                    type: 'DELETE',
                    headers: authHeaders(),
                    success: function(res) {
                        selectedIds.delete(String(id));
                        reloadListing();
                        alert(res.message || 'Deleted!');
                    },
                    error: function(xhr) {
                        alert(xhr.responseJSON?.message || 'Delete failed!');
                    }
                });
            });

            $(document).on('click', '.btn-print-letter', function() {
                const id = $(this).data('id');
                const token = getAuthToken();
                window.open(
                    `/${portalPrefix}/authorization-letters/print/${id}?token=${encodeURIComponent(token)}`,
                    '_blank');
            });

            // Boot
            loadContextAndMeta();
        });
    </script>
@endpush
