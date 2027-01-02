@extends('layout.app')

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        .table-custom th {
            background-color: var(--sidebar-bg);
            color: #fff;
            font-size: 13px;
            border: none;
            padding: 12px 14px;
            white-space: nowrap;
        }

        .table-custom td {
            font-size: 13px;
            vertical-align: middle;
            padding: 10px 14px;
        }

        .mobile-card {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 14px;
            margin-bottom: 12px;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.05);
        }

        .floating-bulk-bar {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1050;
            background: #1e293b;
            padding: 10px 18px;
            border-radius: 50px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.35);
            display: none;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
            max-width: 95vw;
        }

        /* Responsive Hierarchy Row Cards */
        .dec-row-item {
            background: #ffffff;
            border: 1px solid #dbe3ef;
            border-left: 4px solid #0d6efd;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 12px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .dec-row-item.is-split-row {
            border-left-color: #0dcaf0;
            background: #f8fdff;
        }

        .dec-row-item.has-sacrifice {
            border-left-color: #f59e0b;
            box-shadow: 0 3px 10px rgba(245, 158, 11, 0.12);
        }

        .dec-row-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px dashed #e2e8f0;
        }

        .dec-field-label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #475569;
            margin-bottom: 4px;
        }

        .dec-sac-panel {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 8px;
            padding: 10px 12px;
            margin-top: 10px;
        }

        .dec-sac-panel-title {
            font-size: 11.5px;
            font-weight: 700;
            color: #b45309;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 6px;
        }

        .dec-switch-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 5px 10px;
            min-height: 31px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .dec-switch-box.active {
            background: #fef3c7;
            border-color: #f59e0b;
        }

        .select2-container--default .select2-selection--single {
            height: 38px;
            padding: 4px 8px;
            border-color: #dee2e6;
            border-radius: 0.375rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }

        @media (max-width: 767.98px) {
            #declarationFormModal .modal-body {
                padding: 12px !important;
            }

            .dec-row-item {
                padding: 12px;
            }

            .page-header-actions {
                width: 100%;
            }

            .page-header-actions .btn {
                flex: 1 1 auto;
                font-size: 13px;
                padding: 8px 10px;
            }
        }
    </style>

    @php
        $isDirectory = ($view_type ?? 'daily') === 'directory';
        $pageTitle = $isDirectory ? 'Declaration Forms (Directory)' : 'Declaration Forms (Today)';
        $moduleBase = $isDirectory ? 'declaration_dir' : 'declaration_form';
    @endphp

    <div class="container-fluid p-0">
        <!-- Header & Action Buttons -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">
                    <i class="fas fa-sitemap text-primary me-2"></i> {{ $pageTitle }}
                </h4>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap page-header-actions">
                <button type="button" class="btn btn-outline-primary fw-bold shadow-sm" onclick="openDownloadBlankModal()">
                    <i class="fas fa-file-pdf me-1"></i> Download Declaration Form
                </button>
                <button type="button" class="btn text-white fw-bold shadow-sm" id="btnAddDeclaration"
                    style="background-color: var(--brand-primary); display: none;" onclick="openDeclarationModal('add')">
                    <i class="fas fa-plus me-1"></i> Add Declaration Form
                </button>
            </div>
        </div>

        <!-- Mobile Search -->
        <div class="d-md-none mb-3">
            <input type="text" id="mobileSearch" class="form-control shadow-sm"
                placeholder="Search Token, Customer, Passbook...">
        </div>

        <!-- Desktop DataTable -->
        <div class="card border-0 shadow-sm d-none d-md-block">
            <div class="card-body p-3 p-lg-4">
                <div class="table-responsive">
                    <table id="declarationTableMain" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <th style="width: 36px;">
                                    <input type="checkbox" id="selectAllDesktop" class="form-check-input">
                                </th>
                                <th>Token No.</th>
                                <th>Company / Branch</th>
                                <th>Customer</th>
                                <th>Team Head</th>
                                <th>Passbook No.</th>
                                <th>Cadre Disc.</th>
                                <th>Status</th>
                                <th>Created By</th>
                                <th>Submission Date</th>
                                <th>Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Mobile Cards -->
        <div id="mobileCardsContainer" class="d-block d-md-none"></div>
        <div class="text-center mt-2 mb-5 d-block d-md-none">
            <button type="button" id="btnLoadMore" class="btn btn-primary rounded-pill px-4 shadow-sm"
                style="display: none;">
                <i class="fas fa-chevron-down me-1"></i> Load More
            </button>
        </div>
    </div>

    <!-- Floating Bulk Action Bar (Desktop + Mobile) -->
    <div id="floatingBulkBar" class="floating-bulk-bar">
        <span class="text-white small fw-bold"><span id="selectedCount">0</span> Selected</span>
        <button type="button" class="btn btn-sm btn-light rounded-pill fw-bold" id="btnFloatingSelectAll">Select
            All</button>
        <button type="button" class="btn btn-sm btn-danger rounded-pill fw-bold" id="btnBulkSoftDelete"
            style="display: none;">
            <i class="fas fa-trash me-1"></i> Delete Selected
        </button>
        <button type="button" class="btn btn-sm btn-dark border border-danger text-danger rounded-pill fw-bold"
            id="btnBulkForceDelete" style="display: none;">
            <i class="fas fa-skull-crossbones me-1"></i> Permanently Delete Selected
        </button>
    </div>

    <!-- ============================================================== -->
    <!-- ADD / EDIT DECLARATION FORM MODAL (ALL-DEVICE RESPONSIVE)      -->
    <!-- ============================================================== -->
    <div class="modal fade" id="declarationFormModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-fullscreen-md-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title fw-bold" id="decModalTitle">
                        <i class="fas fa-sitemap me-2"></i> Add Declaration Form
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body bg-light p-3 p-lg-4">
                    <form id="declarationEntryForm" autocomplete="off">
                        <input type="hidden" id="df_edit_id">

                        <!-- Top Form Metadata Card -->
                        <div class="row g-3 mb-4 bg-white p-3 rounded-3 shadow-sm border">
                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="form-label small fw-bold mb-1">Select Company <span
                                        class="text-danger">*</span></label>
                                <select id="df_company_id" name="company_id" class="form-select" required>
                                    <option value="">Select Company</option>
                                </select>
                            </div>

                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="form-label small fw-bold mb-1">Select Branch</label>
                                <select id="df_branch_id" name="branch_id" class="form-select">
                                    <option value="">Head Office</option>
                                </select>
                            </div>

                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="form-label small fw-bold mb-1">Select Customer <span
                                        class="text-danger">*</span></label>
                                <select id="df_customer_id" name="customer_id" class="form-select" required>
                                    <option value="">Select Customer</option>
                                </select>
                            </div>

                            <!-- Team Head Selection (Pos >= 12) -->
                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="form-label small fw-bold mb-1">
                                    Select Team Head <span class="text-danger">*</span>
                                    <span class="badge bg-primary-subtle text-primary ms-1 fw-semibold"
                                        style="font-size: 10px;">Pos 12+</span>
                                </label>
                                <select id="df_team_head" name="team_head" class="form-select" required>
                                    <option value="">Select Team Head (Pos 12+)</option>
                                </select>
                                <small id="team_head_hint" class="text-muted d-block mt-1" style="font-size: 11px;">
                                    Only Position 12 &amp; above members in chain.
                                </small>
                            </div>

                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="form-label small fw-bold mb-1">Passbook No.</label>
                                <select id="df_pb_no" class="form-select border-warning fw-bold">
                                    <option value="">-- Auto / Blank (Without Passbook) --</option>
                                </select>
                                <small id="pb_status_msg" class="fw-bold d-block mt-1"></small>
                                <small id="active_booking_strip" class="d-block mt-1" style="display: none;"></small>
                            </div>

                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="form-label small fw-bold mb-1">Select Managing Director</label>
                                <select id="df_md_id" name="managing_director_id" class="form-select">
                                    <option value="">Select Managing Director</option>
                                </select>
                            </div>

                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="form-label small fw-bold mb-1">Site Visit By (Member)</label>
                                <select id="df_site_visit_member_id" name="site_visit_member_id" class="form-select">
                                    <option value="">Select Site Visit Member</option>
                                </select>
                            </div>

                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="form-label small fw-bold mb-1">Submission Date <span
                                        class="text-muted fw-normal">(Optional)</span></label>
                                <div class="input-group">
                                    <input type="date" id="df_submission_date" name="submission_date"
                                        class="form-control">
                                    <button type="button" class="btn btn-outline-danger"
                                        onclick="$('#df_submission_date').val('')" title="Clear Date">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Hierarchy / Split Commission & Cadre Sacrifice Section -->
                        <div class="bg-white p-3 rounded-3 shadow-sm border">
                            <div
                                class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-2 border-bottom">
                                <div>
                                    <h6 class="fw-bold text-primary mb-0">
                                        <i class="fas fa-users me-1"></i> Commission Hierarchy &amp; Cadre Sacrifice
                                    </h6>
                                    <small class="text-muted" style="font-size: 11.5px;">
                                        Same chain members with Designation Position &ge; selected &ldquo;From&rdquo;
                                        position will appear.
                                    </small>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                   <span id="totalCadreDiscountBadge"
                                        class="badge bg-warning-subtle text-dark border border-warning px-3 py-2 fw-bold"
                                        style="font-size: 12px; display: none;">
                                        <i class="fas fa-tags me-1 text-warning"></i> Total Cadre Disc:
                                        <span id="totalCadrePctText" class="text-danger">0%</span>
                                        <span class="mx-1 text-muted">|</span>
                                        <span id="totalCadreDiscountText">₹0.00</span>
                                    </span>
                                    <button type="button" class="btn btn-sm btn-warning text-dark fw-bold"
                                        id="btnAddUpperRow" onclick="addUpperDeclarationRow()" style="display: none;"
                                        title="Add Upper Designation Row above existing rows">
                                        <i class="fas fa-level-up-alt me-1"></i> Add Upper Row
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary fw-bold"
                                        id="btnAddFirstRow" onclick="addTopDeclarationRow()">
                                        <i class="fas fa-plus me-1"></i> Add Row
                                    </button>
                                </div>
                            </div>

                            <!-- Empty State Banner -->
                            <div id="dfEmptyRowsHint" class="alert alert-light border text-center text-muted py-4 mb-0">
                                <i class="fas fa-user-tie fa-lg mb-2 text-primary d-block"></i>
                                Pehle upar <strong>Team Head</strong> select karein, fir <strong>Add Row</strong> par
                                click karein.
                            </div>

                            <!-- Responsive Row Container -->
                            <div id="dfDeclarationBody"></div>

                            <!-- Live Booking & Ascending FIFO Commission Adjustment Preview (Booked Customers Only) -->
                            <div id="dfLiveAdjustmentCard" class="mt-3 p-3 rounded-3 border border-warning bg-warning-subtle"
                                style="display: none;">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 pb-2 border-bottom border-warning">
                                    <h6 class="fw-bold text-dark mb-0" style="font-size: 13px;">
                                        <i class="fas fa-calculator text-warning me-1"></i>
                                        Live Booking &amp; Commission Adjustment Preview (Ascending FIFO)
                                    </h6>
                                    <span id="dfAdjBookingBadge" class="badge bg-dark text-white" style="font-size: 11px;"></span>
                                </div>
                                <div id="dfLiveAdjustmentBody"></div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="modal-footer bg-white d-flex justify-content-between flex-wrap gap-2">
                    <div class="small text-muted d-none d-sm-block">
                        <i class="fas fa-info-circle text-primary me-1"></i> Cadre Discount (₹) automatically booking
                        record me sync hoga.
                    </div>
                    <div class="d-flex gap-2 ms-auto">
                        <button type="button" class="btn btn-secondary rounded-pill px-4"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-success rounded-pill px-4 px-sm-5 fw-bold"
                            id="btnSaveDeclarationForm">
                            <i class="fas fa-save me-1"></i> Save Declaration Form
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- DOWNLOAD BLANK DECLARATION FORM MODAL (PDF)                    -->
    <!-- ============================================================== -->
    <div class="modal fade" id="downloadBlankModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-file-pdf text-danger me-2"></i> Download Blank Declaration Form
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Select Company <span class="text-danger">*</span></label>
                        <select id="dl_company_id" class="form-select">
                            <option value="">Select Company</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Select Branch</label>
                        <select id="dl_branch_id" class="form-select">
                            <option value="">Head Office</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Select Customer (Optional)</label>
                        <select id="dl_customer_id" class="form-select">
                            <option value="">Blank Customer</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-pill px-4"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="button"
                        class="btn btn-primary rounded-pill px-4 fw-bold position-relative overflow-hidden"
                        id="btnConfirmBlankDownload" style="min-width: 195px;">
                        <span id="dlBtnFill"
                            style="position:absolute; left:0; top:0; bottom:0; width:0%; background:rgba(255,255,255,0.28); transition:width 0.2s ease; pointer-events:none;"></span>
                        <span id="dlBtnText" class="position-relative">
                            <i class="fas fa-download me-1"></i> Download PDF
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- VIEW MODAL (EXACT PRINT FORMAT PREVIEW)                        -->
    <!-- ============================================================== -->
    <div class="modal fade" id="viewDeclarationModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-fullscreen-md-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-eye me-2"></i> Declaration Form Preview</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light p-2" id="viewDeclarationBody">
                    <div class="text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i></div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary rounded-pill px-4"
                        data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-info text-white rounded-pill px-4 fw-bold"
                        id="btnViewModalPrint" style="display: none;">
                        <i class="fas fa-print me-1"></i> Print
                    </button>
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
        const IS_DIRECTORY = {{ $isDirectory ? 'true' : 'false' }};
        const MODULE_BASE = '{{ $moduleBase }}';
        const PORTAL_SEG = window.location.pathname.split('/')[1] || 'admin';

        // Strict Portal-Aware Token Lookup (No cross-portal token collision)
        let apiToken = '';
        if (PORTAL_SEG === 'admin' || PORTAL_SEG === 'ceo' || PORTAL_SEG === 'director') {
            apiToken = localStorage.getItem('admin_token') || '';
        } else if (PORTAL_SEG === 'employee') {
            apiToken = localStorage.getItem('emp_token') || '';
        } else if (PORTAL_SEG === 'member') {
            apiToken = localStorage.getItem('mem_token') || localStorage.getItem('member_token') || '';
        } else {
            apiToken = localStorage.getItem('admin_token') ||
                localStorage.getItem('emp_token') ||
                localStorage.getItem('mem_token') || '';
        }

        $.ajaxSetup({
            headers: {
                'Authorization': 'Bearer ' + apiToken,
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        let globalContext = {};
        let allDesignations = []; // Sorted DESC by position (filtered <= 12 for declaration commission slots)
        let teamHeadsCache = [];
        let chainMembers = []; // Selected Team Head chain members (with position + sponsor_id)
        let chainMembersMap = {}; // member_id -> member object
        let childrenBySponsor = {}; // sponsor_id -> array of direct child member_ids
        let dfTable;
        let mobileLimit = 10;
        let rowCounter = 0;
        let isEditMode = false;
        let isSyncingRows = false;
        let currentViewingId = null;
        let activeBookingInfo = null;
        let availablePassbooksMap = {};
        let unallottedBookingInfo = null;

        function escHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatINR(val) {
            let num = parseFloat(val) || 0;
            return '₹' + num.toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function hasPerm(action) {
            if (globalContext.is_god) return true;
            let p = globalContext.permissions || [];
            if (action === 'add') {
                return p.includes('declaration_form_add_direct') ||
                    p.includes('declaration_form_add_request') ||
                    p.includes('declaration_dir_add_direct') ||
                    p.includes('declaration_dir_add_request') ||
                    globalContext.is_member === true;
            }
            return p.includes(MODULE_BASE + '_' + action) ||
                p.includes('declaration_form_' + action) ||
                p.includes('declaration_dir_' + action);
        }

        $(document).ready(function() {
           // 1. Load Module-Aware Context (Admin / CEO / Director / Privileged / Employee / Member)
            $.get('/api/v1/declaration-forms/init-context', function(ctx) {
                globalContext = ctx || {};

                if (hasPerm('add')) $('#btnAddDeclaration').show();
                if (hasPerm('delete')) $('#btnBulkSoftDelete').show();
                if (globalContext.is_god) $('#btnBulkForceDelete').show();

                initMainDataTable();
            });

            // 2. Load Designations (Position 12 down to 1)
            $.get('/api/v1/declarations/get-all-designations', function(res) {
                if (res.status === 'success') {
                    allDesignations = (res.data || [])
                        .filter(d => d.position !== null && parseInt(d.position) >= 1 && parseInt(d.position) <= 12)
                        .sort((a, b) => parseInt(b.position) - parseInt(a.position));
                }
            });

            // 3. Load Managing Directors
            $.get('/api/v1/declaration-forms/managing-directors', function(res) {
                let opts = '<option value="">Select Managing Director</option>';
                if (res.status === 'success' && res.data) {
                    res.data.forEach(md => {
                        opts +=
                            `<option value="${md.id}">${escHtml(md.full_name)} (${escHtml(md.ceo_id || md.id)})</option>`;
                    });
                }
                $('#df_md_id').html(opts);
            });

            // Mobile Search
            $('#mobileSearch').on('keyup', function() {
                if (dfTable) dfTable.search($(this).val()).draw();
            });

            // Mobile Load More
            $('#btnLoadMore').on('click', function() {
                mobileLimit += 10;
                dfTable.page.len(mobileLimit).draw(false);
            });

            // Checkbox & Floating Bulk Bar Logic
            $('#selectAllDesktop').on('change', function() {
                $('.row-checkbox').prop('checked', $(this).is(':checked'));
                updateFloatingBar();
            });

            $(document).on('change', '.row-checkbox', updateFloatingBar);

            $('#btnFloatingSelectAll').on('click', function() {
                let visibleBoxes = $(window).width() >= 768 ?
                    $('#declarationTableMain .row-checkbox') :
                    $('#mobileCardsContainer .row-checkbox');
                let allChecked = visibleBoxes.length > 0 && visibleBoxes.length === visibleBoxes.filter(
                    ':checked').length;
                visibleBoxes.prop('checked', !allChecked);
                $('#selectAllDesktop').prop('checked', !allChecked);
                updateFloatingBar();
            });

            // Soft Bulk Delete
            $('#btnBulkSoftDelete').on('click', function() {
                let ids = getSelectedIds();
                if (!ids.length) return;
                Swal.fire({
                    title: `Delete ${ids.length} selected form(s)?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Yes, Delete'
                }).then(r => {
                    if (r.isConfirmed) {
                        $.post('/api/v1/declaration-forms/bulk-delete', {
                            ids: ids
                        }, function(res) {
                            Swal.fire('Deleted!', res.message, 'success');
                            clearSelectionAndReload();
                        }).fail(err => Swal.fire('Error', err.responseJSON?.message ||
                            'Delete failed', 'error'));
                    }
                });
            });

            // Admin-Only Permanent Bulk Delete
            $('#btnBulkForceDelete').on('click', function() {
                let ids = getSelectedIds();
                if (!ids.length) return;
                Swal.fire({
                    title: `Permanently Delete ${ids.length} form(s)?`,
                    text: 'This action cannot be undone!',
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#000',
                    confirmButtonText: 'Yes, Permanently Delete'
                }).then(r => {
                    if (r.isConfirmed) {
                        $.post('/api/v1/declaration-forms/force-bulk-delete', {
                            ids: ids
                        }, function(res) {
                            Swal.fire('Permanently Deleted!', res.message, 'success');
                            clearSelectionAndReload();
                        }).fail(err => Swal.fire('Error', err.responseJSON?.message || 'Failed',
                            'error'));
                    }
                });
            });

            // ==============================================================
            // ADD / EDIT MODAL CASCADING EVENTS
            // ==============================================================
            $('#df_company_id').on('change', function() {
                if (isEditMode) return;
                let cId = $(this).val();
                $('#df_branch_id').html('<option value="">Head Office</option>').trigger('change.select2');
                $('#df_customer_id').html('<option value="">Select Customer</option>').trigger(
                    'change.select2');
                $('#df_team_head').html('<option value="">Select Team Head</option>').prop('disabled', !!globalContext.lock_team_head);
                $('#btnAddUpperRow').hide();
                $('#df_site_visit_member_id').html('<option value="">Select Site Visit Member</option>')
                    .trigger('change.select2');
                $('#df_pb_no').val('');
                $('#pb_status_msg').text('');
                resetChainAndRows();

                if (!cId) return;

                loadBranchesForSelect('#df_branch_id', cId, true);
                loadCustomersForSelect('#df_customer_id', cId, '');
                loadTeamHeadsForCompany(cId);
            });

            $('#df_branch_id').on('change', function() {
                if (isEditMode) return;
                let cId = $('#df_company_id').val();
                let bId = $(this).val() || '';
                $('#df_pb_no').val('');
                $('#pb_status_msg').text('');
                if (cId) loadCustomersForSelect('#df_customer_id', cId, bId);
            });

            // Customer Select -> Auto-check Pending Passbooks & Active Booking Net Payable
            $('#df_customer_id').on('change', function() {
                let custId = $(this).val();
                if (!custId) {
                    $('#df_pb_no').html('<option value="">-- Blank (Without Passbook) --</option>');
                    $('#pb_status_msg').text('');
                    setActiveBookingInfo(null);
                    return;
                }

                loadCustomerPassbookDropdown(custId, '', $('#df_edit_id').val() || '');

               // Customer select par Team Head auto-fill (Employee & Member ke liye readonly lock)
                if (!isEditMode) {
                    let $opt = $(this).find('option:selected');
                    let custTh = String($opt.data('team-head') || '').trim();
                    let custThName = String($opt.data('team-head-name') || '').trim();

                    if (globalContext.lock_team_head) {
                        if (!custTh && globalContext.is_member && globalContext.default_team_head) {
                            custTh = String(globalContext.default_team_head.member_id || '');
                            custThName = String(globalContext.default_team_head.member_name || '');
                        }
                        applyTeamHeadValueAndLock(custTh, custThName, true);
                    } else if (custTh && !$('#df_team_head').val()) {
                        applyTeamHeadValueAndLock(custTh, custThName, false);
                    }
                }
            });

            // Team Head Select -> Load Team Head's Chain Members
            $('#df_team_head').on('change', function() {
                if (isEditMode) return;
                let thId = $(this).val();
                resetChainAndRows();
                if (!thId) return;

                loadChainMembersForTeamHead(thId, function() {
                    if ($('#dfDeclarationBody .dec-row-item').length === 0) {
                        addDeclarationRow({
                            isRoot: true,
                            commType: 'plot',
                            autoDefaultFrom: true
                        });
                    }
                });
            });

            // Download Blank Modal Cascading Events
            $('#dl_company_id').on('change', function() {
                let cId = $(this).val();
                $('#dl_branch_id').html('<option value="">Head Office</option>').trigger('change.select2');
                $('#dl_customer_id').html('<option value="">Blank Customer</option>').trigger(
                    'change.select2');
                if (!cId) return;
                loadBranchesForSelect('#dl_branch_id', cId, false);
                loadCustomersForSelect('#dl_customer_id', cId, '', true);
            });

            $('#dl_branch_id').on('change', function() {
                let cId = $('#dl_company_id').val();
                let bId = $(this).val() || '';
                if (cId) loadCustomersForSelect('#dl_customer_id', cId, bId, true);
            });

            // Blank PDF Download Button
            $('#btnConfirmBlankDownload').on('click', function() {
                let cId = $('#dl_company_id').val();
                if (!cId) return Swal.fire('Wait!', 'Please select a Company first.', 'warning');

                let bId = $('#dl_branch_id').val() || '';
                let custId = $('#dl_customer_id').val() || '';
                let url =
                    `/${PORTAL_SEG}/declaration-forms/download-blank?company_id=${cId}&branch_id=${bId}&customer_id=${custId}`;

                let $btn = $(this);
                let $fill = $('#dlBtnFill');
                let $text = $('#dlBtnText');
                let $cancelBtn = $('#downloadBlankModal .btn-secondary');

                $btn.prop('disabled', true).removeClass('btn-success').addClass('btn-primary');
                $cancelBtn.prop('disabled', true);

                let pct = 1;
                $fill.css('width', pct + '%');
                $text.html(`<i class="fas fa-spinner fa-spin me-1"></i> Preparing... ${pct}%`);

                let progressTimer = setInterval(function() {
                    if (pct < 60) pct += 4;
                    else if (pct < 85) pct += 2;
                    else if (pct < 94) pct += 0.5;

                    let displayPct = Math.min(94, Math.round(pct));
                    $fill.css('width', displayPct + '%');
                    $text.html(
                        `<i class="fas fa-spinner fa-spin me-1"></i> Generating... ${displayPct}%`
                    );
                }, 120);

                fetch(url, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/pdf',
                            'Authorization': 'Bearer ' + apiToken
                        }
                    })
                    .then(async response => {
                        if (!response.ok) {
                            let errText = await response.text();
                            throw new Error(errText || 'PDF generation failed');
                        }
                        let disp = response.headers.get('Content-Disposition') || '';
                        let match = disp.match(/filename\*?=(?:UTF-8''|")?([^";]+)/i);
                        let fileName = match ?
                            decodeURIComponent(match[1].replace(/"/g, '').trim()) :
                            'Declaration Form.pdf';
                        let blob = await response.blob();
                        return {
                            blob,
                            fileName
                        };
                    })
                    .then(({
                        blob,
                        fileName
                    }) => {
                        clearInterval(progressTimer);
                        $fill.css('width', '100%');
                        $btn.removeClass('btn-primary').addClass('btn-success');
                        $text.html(`<i class="fas fa-check-circle me-1"></i> Downloaded 100%`);

                        let blobUrl = window.URL.createObjectURL(blob);
                        let a = document.createElement('a');
                        a.href = blobUrl;
                        a.download = fileName;
                        document.body.appendChild(a);
                        a.click();
                        a.remove();
                        setTimeout(() => window.URL.revokeObjectURL(blobUrl), 2000);

                        setTimeout(() => {
                            $('#downloadBlankModal').modal('hide');
                            $btn.prop('disabled', false).removeClass('btn-success').addClass(
                                'btn-primary');
                            $cancelBtn.prop('disabled', false);
                            $fill.css('width', '0%');
                            $text.html(`<i class="fas fa-download me-1"></i> Download PDF`);
                        }, 650);
                    })
                    .catch(() => {
                        clearInterval(progressTimer);
                        $btn.prop('disabled', false).removeClass('btn-success').addClass('btn-primary');
                        $cancelBtn.prop('disabled', false);
                        $fill.css('width', '0%');
                        $text.html(`<i class="fas fa-download me-1"></i> Download PDF`);
                        Swal.fire('Download Error',
                            'PDF generate nahi ho paya, kripya dobara try karein.', 'error');
                    });
            });

            // ==============================================================
            // SAVE / UPDATE DECLARATION FORM
            // ==============================================================
            $('#btnSaveDeclarationForm').on('click', function() {
                let compId = $('#df_company_id').val();
                let custId = $('#df_customer_id').val();
                let teamHead = $('#df_team_head').val();

                if (!compId || !custId) {
                    return Swal.fire('Error', 'Please select Company and Customer.', 'error');
                }
                if (!teamHead) {
                    return Swal.fire('Error', 'Please select Team Head (Position 12 or above).', 'error');
                }

                let rows = [];
                let validationError = '';

                $('#dfDeclarationBody .dec-row-item').each(function(idx) {
                    let $row = $(this);
                    let rowNum = idx + 1;
                    let memId = $row.find('.dec-member-select').val();
                    let dFrom = $row.find('.dec-desig-from').val();
                    let dTo = $row.find('.dec-desig-to').val();
                    let cType = $row.find('.dec-com-type').val() || 'both';
                    let isSacOn = $row.find('.dec-sac-toggle').is(':checked');
                    let sacFrom = isSacOn ? ($row.find('.dec-sac-from').val() || '') : '';
                    let sacTo = isSacOn ? ($row.find('.dec-sac-to').val() || '') : '';
                    let sacAmtRaw = isSacOn ? ($row.find('.dec-sac-amount').val() || '') : '';
                    let sacAmt = isSacOn ? (parseFloat(sacAmtRaw) || 0) : 0;

                    if (!memId || !dFrom || !dTo || !cType) {
                        validationError = `Row #${rowNum}: Please select Member, Designation From, Designation To and Commission Type.`;
                        return false;
                    }

                    if (isSacOn) {
                        if (!sacFrom || !sacTo) {
                            validationError = `Row #${rowNum}: Cadre Sacrifice ON hai — Sacrifice From aur Sacrifice To select karein.`;
                            return false;
                        }
                        if (sacAmtRaw !== '' && sacAmt < 0) {
                            validationError = `Row #${rowNum}: Cadre Discount Amount negative nahi ho sakta.`;
                            return false;
                        }
                    }

                    let isDirectMem = (String(memId).toUpperCase() === 'DIRECT');
                    rows.push({
                        member_id: isDirectMem ? '' : memId,
                        is_direct_sacrifice: isDirectMem ? 1 : 0,
                        designation_from: dFrom,
                        designation_to: dTo,
                        discount_type: cType,
                        cadre_sacrifice: (isDirectMem || isSacOn) ? 1 : 0,
                        sacrifice_from: (isDirectMem || isSacOn) ? (sacFrom || dFrom) : null,
                        sacrifice_to: (isDirectMem || isSacOn) ? (sacTo || dTo) : null,
                        cadre_discount_amount: (isDirectMem || isSacOn) ? sacAmt : 0
                    });
                });

                if (validationError) {
                    return Swal.fire('Incomplete Row', validationError, 'warning');
                }
                if (rows.length === 0) {
                    return Swal.fire('Error', 'Please add at least one Commission Hierarchy row.', 'error');
                }

                let editId = $('#df_edit_id').val();
                let url = editId ? `/api/v1/declaration-forms/${editId}` : '/api/v1/declaration-forms';
                let payload = {
                    company_id: compId,
                    branch_id: $('#df_branch_id').val() || '',
                    customer_id: custId,
                    team_head: teamHead,
                    pb_no: $('#df_pb_no').val() || '',
                    managing_director_id: $('#df_md_id').val() || '',
                    site_visit_member_id: $('#df_site_visit_member_id').val() || '',
                    submission_date: $('#df_submission_date').val() || '',
                    rows: rows
                };
                if (editId) payload._method = 'PUT';

                let $btn = $(this);
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

                $.post(url, payload, function(res) {
                    if (res.status === 'success') {
                        $('#declarationFormModal').modal('hide');
                        Swal.fire('Success', res.message, 'success');
                        dfTable.ajax.reload(null, false);
                    } else {
                        Swal.fire('Error', res.message || 'Save failed', 'error');
                    }
                }).fail(err => {
                    Swal.fire('Error', err.responseJSON?.message || 'Server error', 'error');
                }).always(() => {
                    $btn.prop('disabled', false).html(
                        '<i class="fas fa-save me-1"></i> Save Declaration Form');
                });
            });

            // View Modal Print Button
            $('#btnViewModalPrint').on('click', function() {
                if (currentViewingId) {
                    window.open(`/${PORTAL_SEG}/declaration-forms/print/${currentViewingId}`, '_blank');
                }
            });
        });

        // ==============================================================
        // DATATABLE & MOBILE CARDS
        // ==============================================================
        function initMainDataTable() {
            let apiUrl = IS_DIRECTORY ? '/api/v1/declaration-forms/directory' : '/api/v1/declaration-forms';

            dfTable = $('#declarationTableMain').DataTable({
                processing: true,
                serverSide: true,
                pageLength: 10,
                ajax: {
                    url: apiUrl,
                    type: 'GET'
                },
                columns: [{
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        render: id =>
                            `<input type="checkbox" class="form-check-input row-checkbox" value="${id}">`
                    },
                    {
                        data: 'token_no',
                        render: d => `<span class="fw-bold text-primary">${escHtml(d)}</span>`
                    },
                    {
                        data: 'company',
                        render: (d, t, r) => {
                            let cName = d ? d.company_name : 'N/A';
                            let bName = r.branch ? r.branch.branch_name : 'Head Office';
                            return `<span class="fw-bold">${escHtml(cName)}</span><br><small class="text-muted">${escHtml(bName)}</small>`;
                        }
                    },
                    {
                        data: 'customer',
                        render: d => d ?
                            `<span class="fw-bold">${escHtml(d.customer_name)}</span><br><small class="text-muted">${escHtml(d.customer_code || d.customer_id || '')}</small>` :
                            '<span class="text-muted">-</span>'
                    },
                    {
                        data: 'team_head',
                        render: (d, t, r) => {
                            let thMem = r.team_head_member;
                            if (thMem && thMem.member_name) {
                                return `<span class="fw-semibold">${escHtml(thMem.member_name)}</span><br><small class="text-muted">${escHtml(thMem.member_id)}</small>`;
                            }
                            let fallback = d || (r.customer ? r.customer.team_head : '');
                            return fallback ? `<span class="small fw-semibold">${escHtml(fallback)}</span>` :
                                '<span class="text-muted">-</span>';
                        }
                    },
                    {
                        data: 'pb_no',
                        render: d => d ? `<span class="badge bg-info text-dark">${escHtml(d)}</span>` :
                            '<span class="text-muted">-</span>'
                    },
                    {
                        data: 'cadre_discount_amount',
                        render: (d, t, r) => {
                            let amt = parseFloat(d) || 0;
                            let pctInfo = getRowCadrePctText(r);
                            if (amt <= 0 && !pctInfo) return '<span class="text-muted">-</span>';
                            let out = '';
                            if (pctInfo) out += `<span class="badge bg-danger-subtle text-danger border border-danger-subtle d-inline-block mb-1">${escHtml(pctInfo)}</span>`;
                            if (amt > 0) out += `${pctInfo ? '<br>' : ''}<span class="badge bg-warning text-dark fw-bold">${formatINR(amt)}</span>`;
                            return out;
                        }
                    },
                    {
                        data: 'status',
                        render: d => {
                            let st = (d || 'active').toLowerCase();
                            let cls = st === 'active' ? 'bg-success' : (st === 'pending' ?
                                'bg-warning text-dark' : 'bg-danger');
                            return `<span class="badge ${cls}">${st.toUpperCase()}</span>`;
                        }
                    },
                    {
                        data: 'created_by',
                        render: d => escHtml(d || '-')
                    },
                    {
                        data: 'submission_date',
                        render: d => d ? new Date(d).toLocaleDateString('en-IN', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        }) : '<span class="text-muted">-</span>'
                    },
                    {
                        data: 'created_at',
                        render: d => d ? new Date(d).toLocaleString('en-IN', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        }) : '-'
                    },
                    {
                        data: 'id',
                        orderable: false,
                        className: 'text-end text-nowrap',
                        render: (id, t, r) => buildActionButtons(r)
                    }
                ],
                drawCallback: function() {
                    let json = dfTable.ajax.json();
                    renderMobileCards(json ? json.data : []);

                    let info = dfTable.page.info();
                    $('#btnLoadMore').toggle(info.length < info.recordsDisplay);
                    $('#selectAllDesktop').prop('checked', false);
                    updateFloatingBar();
                }
            });
        }

        function buildActionButtons(row) {
            let btns = '';
            btns +=
                `<button type="button" class="btn btn-sm btn-light text-info" onclick="viewDeclaration(${row.id})" title="View"><i class="fas fa-eye"></i></button>`;
            if (hasPerm('print')) {
                btns +=
                    `<button type="button" class="btn btn-sm btn-light text-dark" onclick="window.open('/${PORTAL_SEG}/declaration-forms/print/${row.id}', '_blank')" title="Print"><i class="fas fa-print"></i></button>`;
            }
            if (row.status === 'pending') {
                if (hasPerm('appr')) btns +=
                    `<button type="button" class="btn btn-sm btn-light text-success" onclick="approveDeclaration(${row.id})" title="Approve"><i class="fas fa-check-circle"></i></button>`;
                if (hasPerm('rej')) btns +=
                    `<button type="button" class="btn btn-sm btn-light text-warning" onclick="rejectDeclaration(${row.id})" title="Reject"><i class="fas fa-times-circle"></i></button>`;
            }
            if (hasPerm('edit') || row.can_edit_row === true) {
                btns +=
                    `<button type="button" class="btn btn-sm btn-light text-primary" onclick="openDeclarationModal('edit', ${row.id})" title="Edit"><i class="fas fa-edit"></i></button>`;
            }
            if (hasPerm('delete')) {
                btns +=
                    `<button type="button" class="btn btn-sm btn-light text-danger" onclick="deleteSingleDeclaration(${row.id})" title="Delete"><i class="fas fa-trash-alt"></i></button>`;
            }
            return `<div class="d-inline-flex gap-1">${btns}</div>`;
        }

        function getRowCadrePctText(r) {
            let payload = r.declaration_form;
            if (typeof payload === 'string') {
                try { payload = JSON.parse(payload); } catch (e) { payload = null; }
            }
            if (typeof payload === 'string') {
                try { payload = JSON.parse(payload); } catch (e) { payload = null; }
            }
            let list = (payload && Array.isArray(payload.cadre_discount)) ? payload.cadre_discount : [];
            if (!list.length) return '';

            let pSum = 0, cSum = 0;
            list.forEach(item => {
                pSum += parseFloat(item?.discount?.plot) || 0;
                cSum += parseFloat(item?.discount?.construction) || 0;
            });
            pSum = Math.round(pSum * 100) / 100;
            cSum = Math.round(cSum * 100) / 100;
            return (pSum > 0 || cSum > 0) ? formatPctLabel(pSum, cSum) : '';
        }

        function renderMobileCards(rows) {
            let html = '';
            if (!rows || rows.length === 0) {
                html = '<div class="alert alert-light text-center border text-muted">No declaration forms found.</div>';
            } else {
                rows.forEach(r => {
                    let st = (r.status || 'active').toLowerCase();
                    let cls = st === 'active' ? 'bg-success' : (st === 'pending' ? 'bg-warning text-dark' :
                        'bg-danger');
                    let custName = r.customer ?
                        `${r.customer.customer_name} (${r.customer.customer_code || r.customer.customer_id || ''})` :
                        'N/A';
                    let compName = r.company ? r.company.company_name : 'N/A';
                    let thLabel = r.team_head_member ?
                        `${r.team_head_member.member_name} (${r.team_head_member.member_id})` :
                        (r.team_head || (r.customer ? r.customer.team_head : '') || '-');
                    let cadreAmt = parseFloat(r.cadre_discount_amount) || 0;
                    let cadrePct = getRowCadrePctText(r);
                    let cadreParts = [];
                    if (cadrePct) cadreParts.push(cadrePct);
                    if (cadreAmt > 0) cadreParts.push(formatINR(cadreAmt));
                    let cadreBadge = cadreParts.length ?
                        `<span class="badge bg-warning text-dark ms-1">Cadre Disc: ${escHtml(cadreParts.join(' | '))}</span>` :
                        '';
                    let dt = r.created_at ? new Date(r.created_at).toLocaleDateString('en-IN') : '-';

                    html += `
                    <div class="mobile-card">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <input type="checkbox" class="form-check-input row-checkbox mt-0" value="${r.id}">
                                <span class="fw-bold text-primary">${escHtml(r.token_no)}</span>
                            </div>
                            <div>
                                <span class="badge ${cls}">${st.toUpperCase()}</span>
                            </div>
                        </div>
                        <div class="small text-dark fw-bold mb-1">${escHtml(custName)}</div>
                        <div class="small text-muted mb-1">
                            <i class="fas fa-user-tie me-1 text-primary"></i> TH: <strong>${escHtml(thLabel)}</strong>
                            ${cadreBadge}
                        </div>
                        <div class="small text-muted mb-2">
                            <i class="fas fa-building me-1"></i> ${escHtml(compName)} |
                            <i class="fas fa-book me-1"></i> PB: ${escHtml(r.pb_no || 'N/A')} |
                            <i class="fas fa-calendar me-1"></i> ${escHtml(dt)}
                        </div>
                        <div class="border-top pt-2 d-flex justify-content-end">
                            ${buildActionButtons(r)}
                        </div>
                    </div>`;
                });
            }
            $('#mobileCardsContainer').html(html);
        }

        function getSelectedIds() {
            let ids = new Set();
            $('.row-checkbox:checked').each(function() {
                ids.add($(this).val());
            });
            return Array.from(ids);
        }

        function updateFloatingBar() {
            let count = getSelectedIds().length;
            $('#selectedCount').text(count);
            if (count > 0) $('#floatingBulkBar').css('display', 'flex');
            else $('#floatingBulkBar').hide();
        }

        function clearSelectionAndReload() {
            $('.row-checkbox, #selectAllDesktop').prop('checked', false);
            updateFloatingBar();
            dfTable.ajax.reload(null, false);
        }

        // ==============================================================
        // ACTIONS: VIEW, APPROVE, REJECT, DELETE
        // ==============================================================
        window.viewDeclaration = function(id) {
            currentViewingId = id;
            $('#viewDeclarationBody').html(
                '<div class="text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i></div>');
            $('#btnViewModalPrint').toggle(hasPerm('print'));
            $('#viewDeclarationModal').modal('show');

            $.get(`/${PORTAL_SEG}/declaration-forms/print/${id}?modal=1`, function(html) {
                $('#viewDeclarationBody').html(html);
            }).fail(() => {
                $('#viewDeclarationBody').html(
                    '<div class="alert alert-danger m-3">Failed to load preview.</div>');
            });
        };

        window.approveDeclaration = function(id) {
            Swal.fire({
                title: 'Approve this Declaration Form?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                confirmButtonText: 'Approve'
            }).then(r => {
                if (r.isConfirmed) {
                    $.post(`/api/v1/declaration-forms/${id}/approve`, {}, res => {
                        Swal.fire('Approved!', res.message, 'success');
                        dfTable.ajax.reload(null, false);
                    }).fail(e => Swal.fire('Error', e.responseJSON?.message || 'Failed', 'error'));
                }
            });
        };

        window.rejectDeclaration = function(id) {
            Swal.fire({
                title: 'Reject this Declaration Form?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Reject'
            }).then(r => {
                if (r.isConfirmed) {
                    $.post(`/api/v1/declaration-forms/${id}/reject`, {}, res => {
                        Swal.fire('Rejected!', res.message, 'success');
                        dfTable.ajax.reload(null, false);
                    }).fail(e => Swal.fire('Error', e.responseJSON?.message || 'Failed', 'error'));
                }
            });
        };

        window.deleteSingleDeclaration = function(id) {
            Swal.fire({
                title: 'Delete this Declaration Form?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Delete'
            }).then(r => {
                if (r.isConfirmed) {
                    $.ajax({
                        url: `/api/v1/declaration-forms/${id}`,
                        type: 'DELETE',
                        success: res => {
                            Swal.fire('Deleted!', res.message, 'success');
                            dfTable.ajax.reload(null, false);
                        },
                        error: e => Swal.fire('Error', e.responseJSON?.message || 'Failed', 'error')
                    });
                }
            });
        };

        // ==============================================================
        // DROPDOWN & CHAIN DATA LOADERS
        // ==============================================================
        function resetChainAndRows() {
            chainMembers = [];
            chainMembersMap = {};
            childrenBySponsor = {};
            $('#dfDeclarationBody').empty();
            $('#dfEmptyRowsHint').show();
            rowCounter = 0;
            updateTotalCadreDiscount();
        }

        function buildChainIndexes(members) {
            chainMembers = members || [];
            chainMembersMap = {};
            childrenBySponsor = {};

            chainMembers.forEach(m => {
                let mid = String(m.member_id || '');
                if (!mid) return;
                m.position = parseInt(m.position) || 0;
                chainMembersMap[mid] = m;

                let sp = String(m.sponsor_id || '');
                if (sp && sp !== mid) {
                    if (!childrenBySponsor[sp]) childrenBySponsor[sp] = [];
                    childrenBySponsor[sp].push(mid);
                }
            });
        }

        /**
         * Strict Downline Set (Direct + Indirect descendants of a given member_id)
         */
        function getDownlineMemberSet(ancestorMemberId) {
            let visited = new Set();
            let queue = [String(ancestorMemberId)];

            while (queue.length > 0) {
                let curr = queue.shift();
                let kids = childrenBySponsor[curr] || [];
                kids.forEach(k => {
                    if (!visited.has(k) && k !== String(ancestorMemberId)) {
                        visited.add(k);
                        queue.push(k);
                    }
                });
            }
            return visited;
        }

     function applyTeamHeadValueAndLock(thId, thName = '', forceLock = false) {
            let $th = $('#df_team_head');
            let valStr = String(thId || '').trim();

            if (valStr && $th.find(`option[value="${valStr.replace(/"/g, '\\"')}"]`).length === 0) {
                let lbl = thName ? `${thName} (${valStr})` : valStr;
                $th.append(`<option value="${escHtml(valStr)}">${escHtml(lbl)}</option>`);
            }

            let prevVal = String($th.val() || '');
            $th.val(valStr);

            if (forceLock) {
                $th.prop('disabled', true).trigger('change.select2');
                $('#team_head_hint').html(
                    '<i class="fas fa-lock text-warning me-1"></i> Auto-selected from Customer / Chain (Read-only).'
                );
            } else {
                $th.prop('disabled', false).trigger('change.select2');
                $('#team_head_hint').text('Only Position 12 & above members in chain.');
            }

            if (!isEditMode && valStr && (valStr !== prevVal || chainMembers.length === 0)) {
                $th.trigger('change');
            }
        }

        function loadCompaniesForSelect(selector, modalSelector, preselectId = '') {
            $(selector).select2({
                width: '100%',
                dropdownParent: $(modalSelector)
            });

            const renderCompanyOpts = function(list) {
                let opts = '<option value="">Select Company</option>';
                (list || []).forEach(c => {
                    opts += `<option value="${c.id}">${escHtml(c.company_name)}</option>`;
                });
                $(selector).html(opts);

                let shouldLock = !!globalContext.lock_company;
                if (preselectId) {
                    $(selector).val(preselectId).prop('disabled', shouldLock).trigger('change.select2');
                } else if (shouldLock && globalContext.company_id) {
                    $(selector).val(globalContext.company_id).prop('disabled', true).trigger('change');
                } else if (!globalContext.can_select_all_companies && (list || []).length === 1) {
                    $(selector).val(list[0].id).prop('disabled', true).trigger('change');
                } else {
                    $(selector).prop('disabled', false).trigger('change.select2');
                }
            };

            if (Array.isArray(globalContext.companies) && globalContext.companies.length > 0) {
                renderCompanyOpts(globalContext.companies);
            } else {
                $.get('/api/v1/get-active-companies', function(res) {
                    renderCompanyOpts(res.data || []);
                });
            }
        }

        function loadBranchesForSelect(selector, companyId, applyLock = false, preselectId = '') {
            $.get(`/api/v1/phases/get-branches/${companyId}`, function(res) {
                let opts = '<option value="">Head Office</option>';
                if (res.data) {
                    res.data.forEach(b => {
                        opts += `<option value="${b.id}">${escHtml(b.branch_name)}</option>`;
                    });
                }
                $(selector).html(opts);

                let shouldLock = applyLock && !!globalContext.lock_branch;
                if (preselectId !== '' && preselectId !== null && preselectId !== undefined) {
                    $(selector).val(preselectId).prop('disabled', shouldLock).trigger('change.select2');
                } else if (shouldLock) {
                    let targetBranch = globalContext.branch_id ? String(globalContext.branch_id) : '';
                    $(selector).val(targetBranch).prop('disabled', true).trigger('change.select2');
                } else {
                    $(selector).prop('disabled', false).trigger('change.select2');
                }
            });
        }

        function loadCustomersForSelect(selector, companyId, branchId, isBlankMode = false, preselectId = '') {
            let effBranch = (globalContext.lock_branch && !isBlankMode)
                ? (globalContext.branch_id || '')
                : (branchId || '');

            $.get(`/api/v1/declaration-forms/customers?company_id=${companyId}&branch_id=${effBranch}`, function(res) {
                let opts = isBlankMode ? '<option value="">Blank Customer</option>' :
                    '<option value="">Select Customer</option>';
                if (res.data && res.data.length > 0) {
                    res.data.forEach(c => {
                        opts +=
                            `<option value="${c.id}" data-team-head="${escHtml(c.team_head || '')}" data-team-head-name="${escHtml(c.team_head_name || '')}">${escHtml(c.customer_name)} (${escHtml(c.customer_id)})</option>`;
                    });
                }
                $(selector).html(opts);
                if (preselectId) {
                    $(selector).val(preselectId);
                }
                $(selector).trigger('change.select2');
            });
        }

        function loadTeamHeadsForCompany(companyId, preselectId = '', preselectName = '', callback = null) {
            $.get(`/api/v1/declaration-forms/team-heads?company_id=${companyId}`, function(res) {
                teamHeadsCache = res.data || [];
                let opts = '<option value="">Select Team Head</option>';
                let found = false;

                teamHeadsCache.forEach(m => {
                    if (String(m.member_id) === String(preselectId)) found = true;
                    opts +=
                        `<option value="${escHtml(m.member_id)}">${escHtml(m.member_name)} (${escHtml(m.member_id)})</option>`;
                });

                if (preselectId && !found) {
                    let lbl = preselectName ? `${preselectName} (${preselectId})` : preselectId;
                    opts += `<option value="${escHtml(preselectId)}">${escHtml(lbl)}</option>`;
                }

                $('#df_team_head').html(opts);

                let lockTH = !!globalContext.lock_team_head;
                if (preselectId) {
                    applyTeamHeadValueAndLock(preselectId, preselectName, lockTH);
                } else if (!isEditMode && globalContext.is_member && globalContext.default_team_head) {
                    applyTeamHeadValueAndLock(
                        globalContext.default_team_head.member_id,
                        globalContext.default_team_head.member_name,
                        lockTH
                    );
                } else if (lockTH) {
                    $('#df_team_head').val('').prop('disabled', true).trigger('change.select2');
                    $('#team_head_hint').html(
                        '<i class="fas fa-lock text-warning me-1"></i> Customer select karte hi Team Head auto-fill ho jayega (Read-only).'
                    );
                } else {
                    $('#df_team_head').prop('disabled', false).trigger('change.select2');
                    $('#team_head_hint').text('Only Position 12 & above members in chain.');
                }

                if (callback) callback();
            });
        }

        function populateSiteVisitDropdown(preselectId = '', preselectName = '') {
            let currentVal = preselectId || $('#df_site_visit_member_id').val() || '';
            let opts = '<option value="">Select Site Visit Member</option>';
            let found = false;

            (chainMembers || []).forEach(m => {
                if (String(m.member_id) === String(currentVal)) found = true;
                opts +=
                    `<option value="${escHtml(m.member_id)}" ${String(m.member_id) === String(currentVal) ? 'selected' : ''}>${escHtml(m.member_name)} (${escHtml(m.member_id)})</option>`;
            });

            if (currentVal && !found) {
                let lbl = preselectName ? `${preselectName} (${currentVal})` : currentVal;
                opts += `<option value="${escHtml(currentVal)}" selected>${escHtml(lbl)}</option>`;
            }
            $('#df_site_visit_member_id').html(opts).trigger('change.select2');
        }

        function loadChainMembersForTeamHead(teamHeadId, callback = null, siteVisitPreId = '', siteVisitPreName = '') {
            if (!teamHeadId) {
                buildChainIndexes([]);
                populateSiteVisitDropdown(siteVisitPreId, siteVisitPreName);
                if (callback) callback();
                return;
            }

            $.get(`/api/v1/declaration-forms/chain-members?team_head_id=${encodeURIComponent(teamHeadId)}`, function(
                res) {
                buildChainIndexes(res.data || []);
                populateSiteVisitDropdown(siteVisitPreId, siteVisitPreName);
                if (callback) callback();
            }).fail(err => {
                buildChainIndexes([]);
                Swal.fire('Error', err.responseJSON?.message || 'Unable to load Team Head chain.', 'error');
                if (callback) callback();
            });
        }

        window.openDownloadBlankModal = function() {
            $('#dl_branch_id, #dl_customer_id').select2({
                width: '100%',
                dropdownParent: $('#downloadBlankModal')
            });
            loadCompaniesForSelect('#dl_company_id', '#downloadBlankModal');
            $('#downloadBlankModal').modal('show');
        };

        window.openDeclarationModal = function(mode, id = null) {
            isEditMode = (mode === 'edit');
            $('#declarationEntryForm')[0].reset();
            $('#df_edit_id').val('');
            $('#df_pb_no').html('<option value="">-- Auto / Blank (Without Passbook) --</option>');
            $('#pb_status_msg').text('');
            setActiveBookingInfo(null);
            $('#df_team_head').html('<option value="">Select Team Head (Pos 12+)</option>');
            $('#df_site_visit_member_id').html('<option value="">Select Site Visit Member</option>');
            resetChainAndRows();

            $('#df_branch_id, #df_customer_id, #df_team_head, #df_md_id, #df_site_visit_member_id').select2({
                width: '100%',
                dropdownParent: $('#declarationFormModal')
            });

            if (mode === 'add') {
                $('#decModalTitle').html('<i class="fas fa-sitemap me-2"></i> Add Declaration Form');
                loadCompaniesForSelect('#df_company_id', '#declarationFormModal');
                $('#declarationFormModal').modal('show');

                if (globalContext.is_god || globalContext.can_select_all_companies) {
                    setTimeout(() => $('#df_company_id').select2('open'), 400);
                }
            } else {
                $('#decModalTitle').html('<i class="fas fa-edit me-2"></i> Edit Declaration Form');
                Swal.fire({
                    title: 'Loading...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.get(`/api/v1/declaration-forms/${id}`, function(res) {
                    Swal.close();
                    if (res.status !== 'success') {
                        isEditMode = false;
                        return Swal.fire('Error', 'Failed to load data.', 'error');
                    }

                    let d = res.data;
                    let rows = res.rows || [];
                    
                    $('#df_edit_id').val(d.id);
                   loadCustomerPassbookDropdown(d.customer_id, d.pb_no || '', d.id);
                    $('#df_submission_date').val(d.submission_date ? String(d.submission_date).substring(0,
                        10) : '');
                    $('#df_md_id').val(d.managing_director_id || '').trigger('change.select2');

                    let cId = d.company_id || (d.customer ? d.customer.company_id : '');
                    let bId = d.branch_id || (d.customer ? d.customer.branch_id : '') || '';
                    let thId = res.team_head || d.team_head || (d.customer ? d.customer.team_head : '') || (
                        rows.length > 0 ? rows[0].member_id : '');
                    let thName = res.team_head_name || '';

                    loadCompaniesForSelect('#df_company_id', '#declarationFormModal', cId);
                    if (cId) {
                        loadBranchesForSelect('#df_branch_id', cId, true, bId);
                        loadCustomersForSelect('#df_customer_id', cId, bId, false, d.customer_id);
                        loadTeamHeadsForCompany(cId, thId, thName, function() {
                            loadChainMembersForTeamHead(thId, function() {
                                rows.forEach((r, idx) => {
                                    let isRootRow = (idx === 0);
                                    let isDirectRow = !!r.is_direct_sacrifice || !r.member_id || String(r.member_id).toUpperCase() === 'DIRECT';
                                    let prevDirect = idx > 0 && (!!rows[idx - 1].is_direct_sacrifice || !rows[idx - 1].member_id || String(rows[idx - 1].member_id).toUpperCase() === 'DIRECT');
                                    let isSplitRow = (!isDirectRow && !prevDirect && idx > 0 && String(r.member_id) === String(rows[idx - 1].member_id));
                                    addDeclarationRow({
                                        memberId: isDirectRow ? 'DIRECT' : (r.member_id || ''),
                                        memberName: r.member_name || '',
                                        desigFrom: r.designation_from || '',
                                        desigTo: r.designation_to || '',
                                        commType: r.discount_type || 'both',
                                        isRoot: isRootRow,
                                        isSplit: isSplitRow,
                                        cadreSacrifice: !!r.cadre_sacrifice,
                                        sacrificeFrom: r.sacrifice_from || '',
                                        sacrificeTo: r.sacrifice_to || '',
                                        cadreDiscountAmount: r
                                            .cadre_discount_amount || '',
                                        skipSync: true
                                    });
                                });
                                syncAllRowsFromTop();
                                isEditMode = false;
                            }, res.site_visit_member_id || '', res.site_visit_member_name || '');
                        });
                    } else {
                        isEditMode = false;
                    }

                    $('#declarationFormModal').modal('show');
                }).fail(() => {
                    Swal.close();
                    isEditMode = false;
                    Swal.fire('Error', 'Server error while loading form.', 'error');
                });
            }
        };

        // ==============================================================
        // HIERARCHY + CHAIN CONTINUITY + CADRE SACRIFICE ENGINE
        // ==============================================================
        window.addTopDeclarationRow = function() {
            let thId = $('#df_team_head').val();
            if (!thId) {
                return Swal.fire('Team Head Required', 'Pehle upar Team Head (Position 12+) select karein.', 'warning');
            }
            let existing = $('#dfDeclarationBody .dec-row-item').length;
            if (existing === 0) {
                addDeclarationRow({
                    isRoot: true,
                    commType: 'plot',
                    autoDefaultFrom: true
                });
            } else {
                let $last = $('#dfDeclarationBody .dec-row-item:last');
                if (!$last.find('.dec-member-select').val() || !$last.find('.dec-desig-to').val()) {
                    return Swal.fire('Wait!', 'Pehle pichli row me Member aur Designation complete karein.', 'warning');
                }
                addDeclarationRow({
                    isRoot: false,
                    commType: 'plot',
                    autoDefaultFrom: true
                });
            }
        };

        function getEffectiveCeiling() {
            if (globalContext.is_member && !globalContext.is_god) {
                return Math.min(12, parseInt(globalContext.logged_in_position) || 12);
            }
            return 12;
        }

        window.addUpperDeclarationRow = function() {
            let thId = $('#df_team_head').val();
            if (!thId) {
                return Swal.fire('Team Head Required', 'Pehle upar Team Head select karein.', 'warning');
            }
            let ceiling = getEffectiveCeiling();
            let $firstRow = $('#dfDeclarationBody .dec-row-item:first');
            let firstFromPos = parseInt($firstRow.find('.dec-desig-from option:selected').data('pos')) || 0;
            if (firstFromPos >= ceiling) {
                return Swal.fire('Already at Top', `Top row pehle se Pos ${ceiling} par hai.`, 'info');
            }

            addDeclarationRow({
                isRoot: true,
                isSplit: false,
                commType: 'plot',
                autoDefaultFrom: true,
                prependToTop: true,
                isUpperInsert: true
            });
        };

        function getMaxPosForRow($row, commType, isRoot) {
            const CEILING = getEffectiveCeiling();
            if (isRoot) return CEILING;

            let minPlot = null;
            let minConst = null;
            let currMem = String($row.find('.dec-member-select').val() || '');
            let isSplit = $row.attr('data-is-split') === 'true';

            $row.prevAll('.dec-row-item').each(function() {
                let $r = $(this);
                let rMem = String($r.find('.dec-member-select').val() || '');
                // Split row apni hi member ki previous row ko block nahi karega
                if (isSplit && currMem && rMem && currMem === rMem) return true;

                let rType = $r.find('.dec-com-type').val() || 'both';
                let toPosAttr = $r.find('.dec-desig-to option:selected').data('pos');
                if (toPosAttr !== undefined && toPosAttr !== '') {
                    let p = parseInt(toPosAttr);
                    if (rType === 'plot' || rType === 'both') {
                        if (minPlot === null || p < minPlot) minPlot = p;
                    }
                    if (rType === 'construction' || rType === 'both') {
                        if (minConst === null || p < minConst) minConst = p;
                    }
                }
            });

            if (commType === 'plot') {
                return minPlot !== null ? Math.min(minPlot - 1, CEILING) : CEILING;
            }
            if (commType === 'construction') {
                return minConst !== null ? Math.min(minConst - 1, CEILING) : CEILING;
            }
            let pLim = minPlot !== null ? minPlot - 1 : CEILING;
            let cLim = minConst !== null ? minConst - 1 : CEILING;
            return Math.min(pLim, cLim, CEILING);
        }

        /**
         * Pichli different-member row ka member_id nikalna (chain continuity ke liye)
         */
        function getPrevChainAnchorMember($row) {
            let currMem = String($row.find('.dec-member-select').val() || '');
            let isSplit = $row.attr('data-is-split') === 'true';
            let anchor = '';

            $row.prevAll('.dec-row-item').each(function() {
                let mVal = String($(this).find('.dec-member-select').val() || '');
                if (!mVal || mVal === 'DIRECT') return true;
                if (isSplit && currMem && mVal === currMem) return true;
                anchor = mVal;
                return false; // Break: closest previous member mila
            });

            return anchor;
        }

        /**
         * Doosri non-split rows me already selected members ka Set
         */
        function getUsedMembersOutsideRow($currentRow) {
            let used = new Set();
            let currId = $currentRow.attr('id');
            let currMem = String($currentRow.find('.dec-member-select').val() || '');
            let currIsSplit = $currentRow.attr('data-is-split') === 'true';

            $('#dfDeclarationBody .dec-row-item').each(function() {
                let $r = $(this);
                if ($r.attr('id') === currId) return true;
                let m = String($r.find('.dec-member-select').val() || '');
                if (!m || m === 'DIRECT') return true;
                // Agar same member ki split pair row hai to exclude mat karo
                if (currMem && m === currMem && (currIsSplit || $r.attr('data-is-split') === 'true')) {
                    return true;
                }
                used.add(m);
            });

            return used;
        }

        function refreshRowSacrificeControls($row) {
            let fromVal = String($row.find('.dec-desig-from').val() || '');
            let toVal = String($row.find('.dec-desig-to').val() || '');
            let fromPosAttr = $row.find('.dec-desig-from option:selected').data('pos');
            let toPosAttr = $row.find('.dec-desig-to option:selected').data('pos');
            let hasRange = (fromPosAttr !== undefined && fromPosAttr !== '' && toPosAttr !== undefined && toPosAttr !== '');
            let isDirect = (String($row.find('.dec-member-select').val() || '').toUpperCase() === 'DIRECT');

            let $toggle = $row.find('.dec-sac-toggle');
            let $switchBox = $row.find('.dec-switch-box');
            let $panel = $row.find('.dec-sac-panel');
            let $sacFrom = $row.find('.dec-sac-from');
            let $sacTo = $row.find('.dec-sac-to');
            let $sacAmt = $row.find('.dec-sac-amount');

            if (!hasRange) {
                $toggle.prop('checked', false).prop('disabled', true);
                $switchBox.removeClass('active');
                $row.removeClass('has-sacrifice');
                $panel.hide();
                $sacFrom.html('<option value="">-- Sacrifice From --</option>').prop('disabled', true);
                $sacTo.html('<option value="">-- Sacrifice To --</option>').prop('disabled', true);
                return;
            }

            // Direct Sacrifice (No Member) -> Toggle hamesha ON & locked rahega
            if (isDirect) {
                $toggle.prop('checked', true).prop('disabled', true);
            } else {
                $toggle.prop('disabled', false);
            }

            let isOn = $toggle.is(':checked');
            $switchBox.toggleClass('active', isOn);
            $row.toggleClass('has-sacrifice', isOn);

            if (!isOn) {
                $panel.hide();
                return;
            }

            $panel.show();

            let minP = Math.min(parseInt(fromPosAttr), parseInt(toPosAttr));
            let maxP = Math.max(parseInt(fromPosAttr), parseInt(toPosAttr));

            // Sirf assigned range [minP .. maxP] ke designations load honge
            let assignedRange = allDesignations.filter(d => {
                let p = parseInt(d.position);
                return p >= minP && p <= maxP;
            });

           let initSacFrom = $row.attr('data-init-sac-from') || '';
            let initSacTo = $row.attr('data-init-sac-to') || '';
            let currSacFrom = String($sacFrom.val() || '');
            let currSacTo = String($sacTo.val() || '');

            // Direct Sacrifice me pehli baar default fromVal->toVal auto-select hoga, baad me user ka change preserve rahega
            let wantedFrom = initSacFrom || currSacFrom || (isDirect ? fromVal : '');
            let wantedTo = initSacTo || currSacTo || (isDirect ? toVal : '');

            // 1. Sacrifice From dropdown (Direct mode me bhi editable rahega)
            let fromOpts = '<option value="">-- Sacrifice From --</option>';
            let fromValid = false;
            assignedRange.forEach(d => {
                let sel = String(d.id) === String(wantedFrom);
                if (sel) fromValid = true;
                fromOpts +=
                    `<option value="${d.id}" data-pos="${d.position}" ${sel ? 'selected' : ''}>${escHtml(d.designation_name)} (Pos: ${d.position})</option>`;
            });
            $sacFrom.html(fromOpts).prop('disabled', false);
            if (!fromValid) {
                $sacFrom.val(isDirect ? fromVal : '');
                wantedFrom = isDirect ? fromVal : '';
            }

            // 2. Sacrifice To dropdown (Same pos ya usse niche ki range, editable)
            let chosenFromId = String($sacFrom.val() || '');
            let chosenFromPosAttr = $sacFrom.find('option:selected').data('pos');
            let chosenFromPos = (chosenFromPosAttr !== undefined && chosenFromPosAttr !== '') ? parseInt(chosenFromPosAttr) : null;
            let toOpts = '<option value="">-- Sacrifice To --</option>';
            let toValid = false;

            if (chosenFromId && chosenFromPos !== null) {
                let toPool = assignedRange.filter(d => parseInt(d.position) <= chosenFromPos);
                let fallbackTo = (isDirect && toPool.some(d => String(d.id) === String(toVal))) ? toVal : chosenFromId;

                toPool.forEach(d => {
                    let sel = String(d.id) === String(wantedTo) || (!wantedTo && String(d.id) === String(fallbackTo));
                    if (sel) toValid = true;
                    toOpts +=
                        `<option value="${d.id}" data-pos="${d.position}" ${sel ? 'selected' : ''}>${escHtml(d.designation_name)} (Pos: ${d.position})</option>`;
                });
                $sacTo.html(toOpts).prop('disabled', false);
                if (!toValid) {
                    $sacTo.val(fallbackTo);
                }
            } else {
                $sacTo.html(toOpts).prop('disabled', true);
            }

            $row.removeAttr('data-init-sac-from').removeAttr('data-init-sac-to');
            $sacAmt.prop('disabled', false);
        }

       function formatPctLabel(plotPct, constPct) {
            let parts = [];
            if (plotPct > 0) parts.push(`Plot: ${plotPct.toFixed(2).replace(/\.00$/, '')}%`);
            if (constPct > 0) parts.push(`Const: ${constPct.toFixed(2).replace(/\.00$/, '')}%`);
            return parts.length ? parts.join(' | ') : '0%';
        }

        function calcSacrificeRangePct(fromId, toId, commType) {
            if (!fromId || !toId) return { plot: 0, construction: 0 };

            let fromObj = allDesignations.find(d => String(d.id) === String(fromId));
            let toObj = allDesignations.find(d => String(d.id) === String(toId));
            if (!fromObj || !toObj) return { plot: 0, construction: 0 };

            let type = String(commType || 'both').toLowerCase();
            let plotSum = 0;
            let constSum = 0;

            if (String(fromObj.id) === String(toObj.id)) {
                if (type === 'plot' || type === 'both') plotSum = parseFloat(fromObj.plot_commission) || 0;
                if (type === 'construction' || type === 'both') constSum = parseFloat(fromObj.construction_commission) || 0;
            } else {
                let minP = Math.min(parseInt(fromObj.position), parseInt(toObj.position));
                let maxP = Math.max(parseInt(fromObj.position), parseInt(toObj.position));
                let seenPos = new Set();

                allDesignations.forEach(d => {
                    let p = parseInt(d.position);
                    if (p >= minP && p <= maxP && !seenPos.has(p)) {
                        seenPos.add(p);
                        if (type === 'plot' || type === 'both') plotSum += parseFloat(d.plot_commission) || 0;
                        if (type === 'construction' || type === 'both') constSum += parseFloat(d.construction_commission) || 0;
                    }
                });
            }

            return {
                plot: Math.round(plotSum * 100) / 100,
                construction: Math.round(constSum * 100) / 100
            };
        }

       function setActiveBookingInfo(info) {
            activeBookingInfo = info || null;
            let $strip = $('#active_booking_strip');

            if (activeBookingInfo && parseFloat(activeBookingInfo.pre_cadre_net) > 0) {
                let emiTag = activeBookingInfo.has_emi ? ' | <span class="text-primary">EMI Active</span>' : '';
                $strip.html(
                    `<span class="badge bg-info-subtle text-dark border border-info-subtle fw-semibold">` +
                    `<i class="fas fa-file-contract text-primary me-1"></i>` +
                    `Booking: <strong>${escHtml(activeBookingInfo.booking_number)}</strong> | ` +
                    `Pre-Cadre Net: <strong>${formatINR(activeBookingInfo.pre_cadre_net)}</strong>${emiTag}` +
                    `</span>`
                ).show();
            } else {
                $strip.html('').hide();
            }

            updateTotalCadreDiscount();
        }

         availablePassbooksMap = {};
       
        
        unallottedBookingInfo = null;

        function loadCustomerPassbookDropdown(custId, preselectPb = '', excludeFormId = '') {
            availablePassbooksMap = {};
            unallottedBookingInfo = null;
            let $pbSel = $('#df_pb_no');
            $pbSel.html('<option value="">Loading passbooks...</option>');
            $('#pb_status_msg').text('');
            setActiveBookingInfo(null);

            if (!custId) {
                $pbSel.html('<option value="">-- Blank (Without Passbook) --</option>');
                return;
            }

            let qs = excludeFormId ? `?exclude_form_id=${encodeURIComponent(excludeFormId)}` : '';
            $.get(`/api/v1/declaration-forms/customer-passbook/${custId}${qs}`, function(res) {
                let list = (res && Array.isArray(res.available_passbooks)) ? res.available_passbooks : [];
                let usedCount = (res && parseInt(res.used_passbooks_count)) ? parseInt(res.used_passbooks_count) : 0;
                unallottedBookingInfo = (res && res.unallotted_booking) ? res.unallotted_booking : null;

                let opts = '';
                if (list.length > 1) {
                    opts = `<option value="">-- Select Passbook No. (${list.length} Pending) --</option>`;
                } else if (list.length === 1) {
                    opts = '<option value="">-- Blank (Without Passbook) --</option>';
                } else {
                    opts = '<option value="">-- No Pending Passbook (Save Blank) --</option>';
                }

                let matchedPre = false;
                list.forEach(item => {
                    let pb = String(item.passbook_no);
                    availablePassbooksMap[pb] = item.active_booking || null;
                    let isSel = (preselectPb && String(preselectPb) === pb) || (!preselectPb && list.length === 1);
                    if (isSel) matchedPre = true;
                    opts += `<option value="${escHtml(pb)}" ${isSel ? 'selected' : ''}>${escHtml(item.label || pb)}</option>`;
                });

                if (preselectPb && !matchedPre) {
                    opts += `<option value="${escHtml(preselectPb)}" selected>${escHtml(preselectPb)} (Current)</option>`;
                }

                $pbSel.html(opts);

                if (list.length > 1) {
                    $('#pb_status_msg').removeClass('text-danger text-success text-warning text-muted').addClass('text-primary')
                        .html(`<i class="fas fa-list me-1"></i> ${list.length} passbook(s) bina Declaration Form ke hain — select karein.`);
                } else if (list.length === 1) {
                    $('#pb_status_msg').removeClass('text-danger text-primary text-warning text-muted').addClass('text-success')
                        .html('<i class="fas fa-check-circle me-1"></i> Active Passbook auto-selected.');
                } else if (usedCount > 0) {
                    $('#pb_status_msg').removeClass('text-success text-primary text-danger text-muted').addClass('text-warning')
                        .html(`<i class="fas fa-info-circle me-1"></i> Purane ${usedCount} passbook ka Declaration Form bana hua hai — naye ke liye blank save karein.`);
                } else {
                    $('#pb_status_msg').removeClass('text-success text-primary text-danger text-warning').addClass('text-muted')
                        .html('<i class="fas fa-info-circle me-1"></i> Abhi koi active passbook generate nahi hua (blank save hoga).');
                }

                let selectedPb = String($pbSel.val() || '');
                if (selectedPb && availablePassbooksMap[selectedPb] !== undefined) {
                    setActiveBookingInfo(availablePassbooksMap[selectedPb]);
                } else {
                    setActiveBookingInfo(unallottedBookingInfo);
                }
            });
        }

        // Passbook select badalne par usi passbook ki active booking ka preview dikhega
        $(document).on('change', '#df_pb_no', function() {
            let pb = String($(this).val() || '');
            if (pb && availablePassbooksMap[pb] !== undefined) {
                setActiveBookingInfo(availablePassbooksMap[pb]);
            } else {
                setActiveBookingInfo(unallottedBookingInfo);
            }
        });

        function getRangeDesignationsAsc(fromId, toId) {
            let fromObj = allDesignations.find(d => String(d.id) === String(fromId));
            let toObj = allDesignations.find(d => String(d.id) === String(toId));
            if (!fromObj || !toObj) return [];

            if (String(fromObj.id) === String(toObj.id)) {
                return [fromObj];
            }

            let minP = Math.min(parseInt(fromObj.position), parseInt(toObj.position));
            let maxP = Math.max(parseInt(fromObj.position), parseInt(toObj.position));
            let seen = new Set();

            return allDesignations
                .filter(d => {
                    let p = parseInt(d.position);
                    if (p >= minP && p <= maxP && !seen.has(p)) {
                        seen.add(p);
                        return true;
                    }
                    return false;
                })
                .sort((a, b) => parseInt(a.position) - parseInt(b.position)); // Strict ASC (Pos 2 -> Pos 12) for FIFO
        }

        function updateTotalCadreDiscount() {
            let preCadreNet = (activeBookingInfo && parseFloat(activeBookingInfo.pre_cadre_net) > 0)
                ? parseFloat(activeBookingInfo.pre_cadre_net)
                : 0;
            let totalPaidPrincipal = (activeBookingInfo && parseFloat(activeBookingInfo.total_paid_principal) > 0)
                ? parseFloat(activeBookingInfo.total_paid_principal)
                : 0;

            let sacRows = [];
            let totalFlatAmt = 0;
            let totalPctModePlot = 0;
            let totalPctModeConst = 0;
            let totalCadreRupeeOff = 0;

            // Pass 1: Collect active sacrifice rows (Flat ₹ Mode vs Cadre % Mode — No double counting)
            $('#dfDeclarationBody .dec-row-item').each(function(idx) {
                let $r = $(this);
                let isOn = $r.find('.dec-sac-toggle').is(':checked');
                if (!isOn) {
                    $r.find('.dec-row-sac-pct').text('0%');
                    return true;
                }

                let memVal = String($r.find('.dec-member-select').val() || '');
                let memText = memVal === 'DIRECT'
                    ? 'Direct Cadre Sacrifice (No Member)'
                    : ($r.find('.dec-member-select option:selected').text() || memVal || `Row #${idx + 1}`);
                let sFrom = $r.find('.dec-sac-from').val();
                let sTo = $r.find('.dec-sac-to').val();
                let cType = String($r.find('.dec-com-type').val() || 'both').toLowerCase();
                let flatAmt = parseFloat($r.find('.dec-sac-amount').val()) || 0;
                let mode = flatAmt > 0 ? 'amount' : 'percent';
                let pct = calcSacrificeRangePct(sFrom, sTo, cType);
                let maxTotalPct = Math.round((pct.plot + pct.construction) * 100) / 100;

                let rowRupeeOff = 0;
                if (mode === 'amount') {
                    totalFlatAmt += flatAmt;
                    rowRupeeOff = flatAmt;
                } else {
                    totalPctModePlot += pct.plot;
                    totalPctModeConst += pct.construction;
                    rowRupeeOff = preCadreNet > 0 ? Math.round(((preCadreNet * maxTotalPct) / 100) * 100) / 100 : 0;
                }

                totalCadreRupeeOff += rowRupeeOff;

                sacRows.push({
                    $row: $r,
                    rowNum: idx + 1,
                    memVal: memVal,
                    memText: memText,
                    sFrom: sFrom,
                    sTo: sTo,
                    cType: cType,
                    mode: mode,
                    flatAmt: flatAmt,
                    pct: pct,
                    maxTotalPct: maxTotalPct,
                    rowRupeeOff: rowRupeeOff
                });
            });

            totalFlatAmt = Math.round(totalFlatAmt * 100) / 100;
            totalPctModePlot = Math.round(totalPctModePlot * 100) / 100;
            totalPctModeConst = Math.round(totalPctModeConst * 100) / 100;
            totalCadreRupeeOff = Math.round(Math.min(preCadreNet, totalCadreRupeeOff) * 100) / 100;
            let newNetPayable = Math.round(Math.max(0, preCadreNet - totalCadreRupeeOff) * 100) / 100;

            // Pass 2: Per-row badges + Live Ascending FIFO Preview (for already-booked customers)
            let previewItemsHtml = '';
            let overflowWarnings = [];

            sacRows.forEach(item => {
                if (item.mode === 'amount') {
                    let effBadge = `Flat ${formatINR(item.flatAmt)}`;
                    if (newNetPayable > 0) {
                        let reqPct = Math.round(((item.flatAmt / newNetPayable) * 100) * 100) / 100;
                        effBadge += ` (${reqPct.toFixed(2).replace(/\.00$/, '')}% of Net)`;
                    }
                    item.$row.find('.dec-row-sac-pct').text(effBadge);
                } else {
                    let pctLbl = formatPctLabel(item.pct.plot, item.pct.construction);
                    if (preCadreNet > 0 && item.rowRupeeOff > 0) {
                        pctLbl += ` = ${formatINR(item.rowRupeeOff)}`;
                    }
                    item.$row.find('.dec-row-sac-pct').text(pctLbl);
                }

                // Ascending FIFO Breakdown (jab active booking maujood ho)
                if (preCadreNet > 0 && item.sFrom && item.sTo) {
                    let ascDesigs = getRangeDesignationsAsc(item.sFrom, item.sTo);
                    let chips = [];

                    if (item.mode === 'amount') {
                        let reqPct = newNetPayable > 0 ? (item.flatAmt / newNetPayable) * 100 : 0;
                        let remPct = reqPct;

                        ascDesigs.forEach(d => {
                            let avail = 0;
                            if (item.cType === 'plot' || item.cType === 'both') avail += parseFloat(d.plot_commission) || 0;
                            if (item.cType === 'construction' || item.cType === 'both') avail += parseFloat(d.construction_commission) || 0;
                            if (avail <= 0) return;

                            let cut = Math.min(avail, remPct);
                            let left = Math.max(0, avail - cut);
                            remPct = Math.max(0, remPct - cut);

                            let cutRs = Math.round(((newNetPayable * cut) / 100) * 100) / 100;
                            let code = d.designation_code || d.designation_name;
                            if (cut > 0.001) {
                                let cls = left <= 0.001 ? 'bg-danger-subtle text-danger border-danger-subtle' : 'bg-warning-subtle text-dark border-warning';
                                chips.push(
                                    `<span class="badge border ${cls}" style="font-size:10.5px;">` +
                                    `${escHtml(code)} (P${d.position}): ${avail.toFixed(2).replace(/\.00$/, '')}% &rarr; ${left.toFixed(2).replace(/\.00$/, '')}% (-${formatINR(cutRs)})` +
                                    `</span>`
                                );
                            } else {
                                chips.push(
                                    `<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10.5px;">` +
                                    `${escHtml(code)} (P${d.position}): ${avail.toFixed(2).replace(/\.00$/, '')}% safe` +
                                    `</span>`
                                );
                            }
                        });

                        if (remPct > 0.01) {
                            let shortAmt = Math.round(((newNetPayable * remPct) / 100) * 100) / 100;
                            overflowWarnings.push(
                                `<strong>Row #${item.rowNum} (${escHtml(item.memText)}):</strong> ` +
                                `${formatINR(item.flatAmt)} (${reqPct.toFixed(2)}%) selected cadres (${item.maxTotalPct.toFixed(2)}%) se ` +
                                `<strong>${remPct.toFixed(2)}% (~${formatINR(shortAmt)}) zyada</strong> hai. Kripya cadre range badhayein ya doosre member ka sacrifice add karein.`
                            );
                        }

                        previewItemsHtml += `
                            <div class="bg-white rounded p-2 mb-2 border">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                                    <span class="small fw-bold text-dark">${escHtml(item.memText)}</span>
                                    <span class="badge bg-warning text-dark">
                                        Flat Off: ${formatINR(item.flatAmt)} (${reqPct.toFixed(2)}% of Net Payable)
                                    </span>
                                </div>
                                <div class="d-flex flex-wrap gap-1">${chips.join('') || '<span class="small text-muted">No commission % on selected range</span>'}</div>
                            </div>`;
                    } else {
                        ascDesigs.forEach(d => {
                            let avail = 0;
                            if (item.cType === 'plot' || item.cType === 'both') avail += parseFloat(d.plot_commission) || 0;
                            if (item.cType === 'construction' || item.cType === 'both') avail += parseFloat(d.construction_commission) || 0;
                            if (avail <= 0) return;

                            let cutRs = Math.round(((preCadreNet * avail) / 100) * 100) / 100;
                            let code = d.designation_code || d.designation_name;
                            chips.push(
                                `<span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:10.5px;">` +
                                `${escHtml(code)} (P${d.position}): ${avail.toFixed(2).replace(/\.00$/, '')}% &rarr; 0% (-${formatINR(cutRs)})` +
                                `</span>`
                            );
                        });

                        previewItemsHtml += `
                            <div class="bg-white rounded p-2 mb-2 border">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                                    <span class="small fw-bold text-dark">${escHtml(item.memText)}</span>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        Cadre % Off: ${item.maxTotalPct.toFixed(2).replace(/\.00$/, '')}% = ${formatINR(item.rowRupeeOff)}
                                    </span>
                                </div>
                                <div class="d-flex flex-wrap gap-1">${chips.join('') || '<span class="small text-muted">No commission % on selected range</span>'}</div>
                            </div>`;
                    }
                }
            });

            // Top Summary Badge
            if (sacRows.length > 0) {
                let pctModeText = (totalPctModePlot > 0 || totalPctModeConst > 0)
                    ? formatPctLabel(totalPctModePlot, totalPctModeConst)
                    : 'Flat ₹ Mode';
                $('#totalCadrePctText').text(pctModeText);
                $('#totalCadreDiscountText').text(preCadreNet > 0 ? formatINR(totalCadreRupeeOff) : formatINR(totalFlatAmt));
                $('#totalCadreDiscountBadge').show();
            } else {
                $('#totalCadreDiscountBadge').hide();
            }

            // Live Booking Adjustment Card (sirf tab jab customer ki active booking ho aur sacrifice ON ho)
            if (preCadreNet > 0 && sacRows.length > 0) {
                let overpaidWarning = (totalPaidPrincipal > 0 && newNetPayable < totalPaidPrincipal)
                    ? `<div class="alert alert-danger py-2 px-3 small mb-2 fw-semibold">` +
                      `<i class="fas fa-ban me-1"></i> Naya Net Payable (${formatINR(newNetPayable)}) customer ke already jama principal (${formatINR(totalPaidPrincipal)}) se kam hai — save block hoga.` +
                      `</div>`
                    : '';

                let overflowHtml = overflowWarnings.length
                    ? `<div class="alert alert-danger py-2 px-3 small mb-2">` +
                      `<i class="fas fa-exclamation-triangle me-1"></i> ${overflowWarnings.join('<br>')}` +
                      `</div>`
                    : '';

                let emiNote = activeBookingInfo.has_emi
                    ? `<div class="small text-primary mt-1"><i class="fas fa-sync-alt me-1"></i> Save karne par Booking ka Net Payable, Final Rate aur EMI Schedule automatically recalculate ho jayega.</div>`
                    : `<div class="small text-primary mt-1"><i class="fas fa-sync-alt me-1"></i> Save karne par Booking ka Net Payable aur Final Rate automatically update ho jayega.</div>`;

                $('#dfAdjBookingBadge').text(`Booking: ${activeBookingInfo.booking_number}`);
                $('#dfLiveAdjustmentBody').html(`
                    <div class="row g-2 mb-2 text-center">
                        <div class="col-4">
                            <div class="bg-white rounded p-2 border">
                                <div class="text-muted" style="font-size:10.5px;">Pre-Cadre Net</div>
                                <div class="fw-bold text-dark small">${formatINR(preCadreNet)}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-white rounded p-2 border border-danger-subtle">
                                <div class="text-muted" style="font-size:10.5px;">Total Cadre Off</div>
                                <div class="fw-bold text-danger small">-${formatINR(totalCadreRupeeOff)}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-white rounded p-2 border border-success-subtle">
                                <div class="text-muted" style="font-size:10.5px;">New Net Payable</div>
                                <div class="fw-bold text-success small">${formatINR(newNetPayable)}</div>
                            </div>
                        </div>
                    </div>
                    ${overpaidWarning}
                    ${overflowHtml}
                    ${previewItemsHtml}
                    ${emiNote}
                `);
                $('#dfLiveAdjustmentCard').show();
            } else {
                $('#dfLiveAdjustmentCard').hide();
            }
        }

        /**
         * Master Top-Down Cascade Sync:
         * Har row ke Designation From/To, Eligible Same-Chain Members (pos >= fromPos),
         * Cadre Sacrifice dropdowns aur Action buttons ko 100% sync rakhta hai.
         */
        function syncAllRowsFromTop() {
            if (isSyncingRows) return;
            isSyncingRows = true;

            try {
                let $rows = $('#dfDeclarationBody .dec-row-item');
                $('#dfEmptyRowsHint').toggle($rows.length === 0);

                $rows.each(function(idx) {
                    let $row = $(this);
                    let isRoot = (idx === 0);
                    $row.attr('data-is-root', isRoot ? 'true' : 'false');
                    let isSplit = $row.attr('data-is-split') === 'true';

                    // Row badge update
                    $row.find('.dec-row-num').text(`Row #${idx + 1}`);
                    $row.find('.dec-split-badge').toggle(isSplit);

                    let cType = $row.find('.dec-com-type').val() || 'both';
                    let maxPos = getMaxPosForRow($row, cType, isRoot);

                    let $fromSel = $row.find('.dec-desig-from');
                    let $toSel = $row.find('.dec-desig-to');
                    let $memSel = $row.find('.dec-member-select');

                    // Agar pichli row me Member ya Designation To adhura hai to niche ki row lock rahegi
                    // (Exception: agar Team Head/Admin ne upar se naya Upper Row prepend kiya ho aur niche ki row pehle se bhari ho to use preserve rakhein)
                    let prevIncomplete = false;
                    if (!isRoot && !isSplit) {
                        let $prevRow = $row.prev('.dec-row-item');
                        if ($prevRow.length) {
                            let prevMem = String($prevRow.find('.dec-member-select').val() || '');
                            let prevTo = String($prevRow.find('.dec-desig-to').val() || '');
                            let rowAlreadyHasData = !!($row.attr('data-init-member') || $memSel.val()) &&
                                !!($row.attr('data-init-from') || $fromSel.val());
                            let isPrevUpperInsert = $prevRow.attr('data-upper-insert') === 'true';

                            if ((!prevMem || !prevTo) && !(isPrevUpperInsert && rowAlreadyHasData)) {
                                prevIncomplete = true;
                            }
                        }
                    }

                    let availableFrom = allDesignations.filter(d => parseInt(d.position) <= maxPos);

                    if (prevIncomplete) {
                        $fromSel.html('<option value="">-- Complete Previous Row First --</option>').prop('disabled', true);
                        $toSel.html('<option value="">-- To --</option>').prop('disabled', true);
                        $memSel.html('<option value="">-- Complete Previous Row First --</option>').prop('disabled', true);
                        $row.removeAttr('data-init-from').removeAttr('data-init-to').removeAttr('data-auto-default-from')
                            .removeAttr('data-init-member').removeAttr('data-init-member-name');
                        refreshRowSacrificeControls($row);
                        $row.find('.split-dec-row-btn').hide();
                        $row.find('.add-dec-row-btn').toggle(idx === $rows.length - 1).prop('disabled', true);
                        return true;
                    }

                    if (availableFrom.length === 0) {
                        $fromSel.html('<option value="">-- No Designation Left --</option>').prop('disabled', true);
                        $toSel.html('<option value="">-- To --</option>').prop('disabled', true);
                        $memSel.html('<option value="">-- No Position Available --</option>').prop('disabled', true);
                        $row.removeAttr('data-init-from').removeAttr('data-init-to').removeAttr('data-auto-default-from')
                            .removeAttr('data-init-member').removeAttr('data-init-member-name');
                        refreshRowSacrificeControls($row);
                        $row.find('.split-dec-row-btn').hide();
                        $row.find('.add-dec-row-btn').toggle(idx === $rows.length - 1).prop('disabled', true);
                        return true;
                    }

                    $fromSel.prop('disabled', false);
                    $memSel.prop('disabled', false);

                    // 1. Designation From dropdown
                    let initFrom = $row.attr('data-init-from');
                    let autoDefault = $row.attr('data-auto-default-from') === 'true';
                    let wantedFrom = (initFrom !== undefined && initFrom !== '') ? initFrom : ($fromSel.val() || '');

                    let fromOpts = '<option value="">-- From --</option>';
                    let matchedFrom = false;

                    if (autoDefault && !wantedFrom && availableFrom.length > 0) {
                        wantedFrom = String(availableFrom[0].id); // Highest allowed position (e.g. 12 for Row 1, 10 for Row 2)
                    }

                    availableFrom.forEach(d => {
                        let sel = String(d.id) === String(wantedFrom);
                        if (sel) matchedFrom = true;
                        fromOpts +=
                            `<option value="${d.id}" data-pos="${d.position}" ${sel ? 'selected' : ''}>${escHtml(d.designation_name)} (Pos: ${d.position})</option>`;
                    });
                    $fromSel.html(fromOpts);
                    if (!matchedFrom) $fromSel.val('');
                    $row.removeAttr('data-init-from').removeAttr('data-auto-default-from');

                    let fromPosAttr = $fromSel.find('option:selected').data('pos');
                    let fromPos = (fromPosAttr !== undefined && fromPosAttr !== '') ? parseInt(fromPosAttr) : null;

                    // 2. Designation To dropdown (<= fromPos)
                     $toSel = $row.find('.dec-desig-to');
                    let initTo = $row.attr('data-init-to');
                    let wantedTo = (initTo !== undefined && initTo !== '') ? initTo : ($toSel.val() || '');
                    let toOpts = '<option value="">-- To --</option>';
                    let matchedTo = false;

                    if (fromPos !== null) {
                        allDesignations.forEach(d => {
                            if (parseInt(d.position) <= fromPos) {
                                let sel = String(d.id) === String(wantedTo);
                                if (sel) matchedTo = true;
                                toOpts +=
                                    `<option value="${d.id}" data-pos="${d.position}" ${sel ? 'selected' : ''}>${escHtml(d.designation_name)} (Pos: ${d.position})</option>`;
                            }
                        });
                        $toSel.html(toOpts).prop('disabled', false);
                        if (!matchedTo) $toSel.val('');
                    } else {
                        $toSel.html(toOpts).prop('disabled', true);
                    }
                    $row.removeAttr('data-init-to');

                    // 3. Member dropdown (Strict Same Chain + Unselected + Position >= fromPos)
                   $memSel = $row.find('.dec-member-select');
                    let initMem = $row.attr('data-init-member');
                    let initMemName = $row.attr('data-init-member-name') || '';
                    let wantedMem = (initMem !== undefined && initMem !== '') ? initMem : ($memSel.val() || '');

                    if (isSplit) {
                        // Split row locked to previous row's member
                        let prevMemId = String($row.prev('.dec-row-item').find('.dec-member-select').val() || wantedMem);
                        let prevObj = chainMembersMap[prevMemId];
                        let lbl = prevObj ?
                            `${prevObj.member_name} (${prevObj.member_id}) [Pos ${prevObj.position}]` :
                            (initMemName ? `${initMemName} (${prevMemId})` : prevMemId);
                        $memSel.html(`<option value="${escHtml(prevMemId)}" selected>${escHtml(lbl)}</option>`)
                            .css('pointer-events', 'none')
                            .addClass('bg-light');
                    } else {
                        let usedElsewhere = getUsedMembersOutsideRow($row);
                        let anchorMemberId = isRoot ? '' : getPrevChainAnchorMember($row);
                        let allowedSet = anchorMemberId ? getDownlineMemberSet(anchorMemberId) : null;
                        let requiredPos = (fromPos !== null) ? fromPos : maxPos;

                        let eligible = chainMembers.filter(m => {
                            let mid = String(m.member_id);
                            // Member apne upline ko commission row me select nahi kar sakta (sirf self + downline)
                            if (globalContext.is_member && !globalContext.is_god && m.is_self_or_downline === false) {
                                return false;
                            }
                            if (usedElsewhere.has(mid)) return false;
                            if (allowedSet && !allowedSet.has(mid)) return false;
                            return (parseInt(m.position) || 0) >= requiredPos;
                        });

                        // Member ke liye Row 1 me agar sirf khud eligible hai to auto-select
                        if (globalContext.is_member && !globalContext.is_god && isRoot && !wantedMem && eligible.length === 1) {
                            wantedMem = String(eligible[0].member_id);
                        }

                        let isDirectWanted = (String(wantedMem).toUpperCase() === 'DIRECT');
                        let mOpts = eligible.length > 0 ?
                            `<option value="">-- Select Member (Pos ${requiredPos}+) --</option>` :
                            `<option value="">-- No Eligible Member (Pos ${requiredPos}+) --</option>`;

                        mOpts +=
                            `<option value="DIRECT" ${isDirectWanted ? 'selected' : ''}>-- No Member (Direct Cadre Sacrifice) --</option>`;

                        let matchedMem = isDirectWanted;
                        eligible.forEach(m => {
                            let mid = String(m.member_id);
                            let sel = mid === String(wantedMem);
                            if (sel) matchedMem = true;
                            let dName = m.designation_name ? ` - ${m.designation_name}` : '';
                            mOpts +=
                                `<option value="${escHtml(mid)}" data-pos="${m.position}" ${sel ? 'selected' : ''}>${escHtml(m.member_name)} (${escHtml(mid)})${escHtml(dName)} [Pos ${m.position}]</option>`;
                        });

                        // Edit mode legacy fallback: agar saved record me purana member tha to data loss na ho
                        if (initMem && String(initMem).toUpperCase() !== 'DIRECT' && !matchedMem) {
                            let fallbackObj = chainMembersMap[String(initMem)];
                            let fallbackLbl = fallbackObj ?
                                `${fallbackObj.member_name} (${fallbackObj.member_id}) [Pos ${fallbackObj.position}]` :
                                (initMemName ? `${initMemName} (${initMem})` : initMem);
                            mOpts +=
                                `<option value="${escHtml(initMem)}" selected>${escHtml(fallbackLbl)}</option>`;
                            matchedMem = true;
                        }

                        $memSel.html(mOpts).css('pointer-events', '').removeClass('bg-light');
                        if (!matchedMem) $memSel.val('');
                    }
                    $row.removeAttr('data-init-member').removeAttr('data-init-member-name');

                    // 4. Refresh Cadre Sacrifice Controls for this row
                    refreshRowSacrificeControls($row);

                    // 5. Action Buttons Visibility & Enabled State (Last row OR gap before next row)
                    let isLastRow = (idx === $rows.length - 1);
                    let hasMem = !!$memSel.val();
                    let hasFrom = !!$fromSel.val();
                    let hasTo = !!$toSel.val();
                    let toPosVal = parseInt($toSel.find('option:selected').data('pos')) || 0;

                    let $nextRow = $row.next('.dec-row-item');
                    let nextIsSplitOfMe = ($nextRow.attr('data-is-split') === 'true');
                    let nextFromPosVal = (!isLastRow && !nextIsSplitOfMe)
                        ? (parseInt($nextRow.find('.dec-desig-from option:selected').data('pos')) || 0)
                        : 0;
                    let hasGapBelow = !isLastRow && !nextIsSplitOfMe && hasMem && hasTo && nextFromPosVal > 0 && (toPosVal - 1 > nextFromPosVal);

                    let isDirectRowNow = (String($memSel.val() || '').toUpperCase() === 'DIRECT');
                    $row.find('.dec-direct-badge').toggle(isDirectRowNow);

                    let canAddMore = hasMem && hasFrom && hasTo && (hasGapBelow || (isLastRow && (cType !== 'both' || toPosVal > 1)));
                    let showSplitBtn = (cType !== 'both') && !isSplit && !isDirectRowNow && !nextIsSplitOfMe && hasMem && isLastRow;

                    $row.find('.split-dec-row-btn').toggle(showSplitBtn);
                    $row.find('.add-dec-row-btn')
                        .toggle(isLastRow || hasGapBelow)
                        .prop('disabled', !canAddMore)
                        .attr('title', hasGapBelow ? `Insert Missing Row (Pos ${toPosVal - 1} - ${nextFromPosVal + 1})` : 'Add Next Downline Member');
                });

                // Team Head / Senior / Admin ke liye '+ Add Upper Row' button toggle
                let ceiling = getEffectiveCeiling();
                let $firstRow = $('#dfDeclarationBody .dec-row-item:first');
                let firstFromPos = parseInt($firstRow.find('.dec-desig-from option:selected').data('pos')) || 0;
                if ($firstRow.length > 0 && firstFromPos > 0 && firstFromPos < ceiling) {
                    $('#btnAddUpperRow')
                        .html(`<i class="fas fa-level-up-alt me-1"></i> Add Upper Row (Pos ${ceiling}-${firstFromPos + 1})`)
                        .show();
                } else {
                    $('#btnAddUpperRow').hide();
                }

                updateTotalCadreDiscount();
            } finally {
                isSyncingRows = false;
            }
        }

        window.addDeclarationRow = function(cfg = {}) {
            rowCounter++;
            let rowId = 'df_row_' + rowCounter;
            let isRoot = !!cfg.isRoot;
            let isSplit = !!cfg.isSplit;
            let preType = cfg.commType || 'plot';
            let isSacOn = !!cfg.cadreSacrifice;
            let sacAmt = (cfg.cadreDiscountAmount !== undefined && cfg.cadreDiscountAmount !== '' && parseFloat(cfg
                .cadreDiscountAmount) > 0) ? cfg.cadreDiscountAmount : '';

            let html = `
            <div id="${rowId}"
                 class="dec-row-item ${isSplit ? 'is-split-row' : ''} ${isSacOn ? 'has-sacrifice' : ''}"
                 data-is-root="${isRoot ? 'true' : 'false'}"
                 data-is-split="${isSplit ? 'true' : 'false'}"
                 data-upper-insert="${cfg.isUpperInsert ? 'true' : 'false'}"
                 data-init-member="${escHtml(cfg.memberId || '')}"
                 data-init-member-name="${escHtml(cfg.memberName || '')}"
                 data-init-from="${escHtml(cfg.desigFrom || '')}"
                 data-init-to="${escHtml(cfg.desigTo || '')}"
                 data-auto-default-from="${cfg.autoDefaultFrom ? 'true' : 'false'}"
                 data-init-sac-from="${escHtml(cfg.sacrificeFrom || '')}"
                 data-init-sac-to="${escHtml(cfg.sacrificeTo || '')}">

                <!-- Row Header -->
                <div class="dec-row-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary dec-row-num">Row</span>
                        <span class="badge bg-info text-dark dec-split-badge" style="display: none;">
                            <i class="fas fa-code-branch me-1"></i> Split Commission
                        </span>
                        <span class="badge bg-warning text-dark dec-direct-badge" style="display: none;">
                            <i class="fas fa-hand-holding-usd me-1"></i> Direct Cadre Sacrifice
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <button type="button" class="btn btn-sm btn-outline-info fw-semibold split-dec-row-btn"
                            style="display: none;" title="Split Plot / Construction for same member">
                            <i class="fas fa-code-branch me-1"></i><span class="d-none d-sm-inline">Split</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-primary fw-semibold add-dec-row-btn"
                            disabled title="Add Next Downline Member">
                            <i class="fas fa-plus me-1"></i><span class="d-none d-sm-inline">Downline</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-dec-row-btn" title="Remove Row">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>

                <!-- Main Row Fields Grid (Responsive: 1 col Mobile, 2 cols Tablet, 5 cols Desktop) -->
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="dec-field-label">Select Member <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm border-primary fw-bold dec-member-select" required>
                            <option value="">-- Select Member --</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-6 col-lg-2">
                        <label class="dec-field-label">Designation From <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm dec-desig-from" required></select>
                    </div>

                    <div class="col-6 col-md-6 col-lg-2">
                        <label class="dec-field-label">Designation To <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm dec-desig-to" required disabled></select>
                    </div>

                    <div class="col-6 col-md-6 col-lg-2">
                        <label class="dec-field-label">Commission Type</label>
                        <select class="form-select form-select-sm border-info fw-bold dec-com-type" required>
                            <option value="plot" ${preType === 'plot' ? 'selected' : ''}>Plot Only</option>
                            <option value="construction" ${preType === 'construction' ? 'selected' : ''}>Const. Only</option>
                            <option value="both" ${preType === 'both' ? 'selected' : ''}>Both (Plot+Const)</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-12 col-lg-3">
                        <label class="dec-field-label">Cadre Sacrifice</label>
                        <div class="dec-switch-box ${isSacOn ? 'active' : ''}">
                            <label class="small fw-bold mb-0 text-dark" for="${rowId}_sac_toggle" style="cursor: pointer;">
                                <i class="fas fa-hand-holding-usd text-warning me-1"></i> Sacrifice
                            </label>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input dec-sac-toggle" type="checkbox" role="switch"
                                    id="${rowId}_sac_toggle" ${isSacOn ? 'checked' : ''} style="cursor: pointer;">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cadre Sacrifice Sub-Panel (Shown when ON) -->
                <div class="dec-sac-panel" style="${isSacOn ? '' : 'display: none;'}">
                    <div class="dec-sac-panel-title">
                        <span>
                            <i class="fas fa-tags me-1"></i> Cadre Sacrifice Details (Assigned Designations Only)
                        </span>
                        <span class="badge bg-warning text-dark dec-row-sac-pct" style="font-size: 11px;">
                            0%
                        </span>
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="dec-field-label">Sacrifice Designation From <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm border-warning dec-sac-from"></select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="dec-field-label">Sacrifice Designation To <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm border-warning dec-sac-to" disabled></select>
                        </div>
                       <div class="col-12 col-sm-12 col-lg-4">
                            <label class="dec-field-label">
                                Cadre Discount Amount (₹)
                                <span class="text-muted fw-normal text-lowercase">(optional — blank = cadre %)</span>
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-warning-subtle border-warning fw-bold text-dark">₹</span>
                                <input type="number" step="0.01" min="0"
                                    class="form-control border-warning fw-bold dec-sac-amount"
                                    value="${escHtml(sacAmt)}" placeholder="Blank = Full Cadre % Off">
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;

            if (cfg.prependToTop) {
                $('#dfDeclarationBody').prepend(html);
            } else if (cfg.insertAfterRow && cfg.insertAfterRow.length) {
                cfg.insertAfterRow.after(html);
            } else {
                $('#dfDeclarationBody').append(html);
            }

            if (!cfg.skipSync) {
                syncAllRowsFromTop();
            }
        };

        function resetFollowingRows($row, autoDefaultNext = false) {
            let isUpperInsert = $row.attr('data-upper-insert') === 'true';
            if (isUpperInsert) {
                let $next = $row.next('.dec-row-item');
                if ($next.length) {
                    let currMem = String($row.find('.dec-member-select').val() || '');
                    let currToPos = parseInt($row.find('.dec-desig-to option:selected').data('pos')) || 0;
                    let nextMem = String($next.find('.dec-member-select').val() || '');
                    let nextFromPos = parseInt($next.find('.dec-desig-from option:selected').data('pos')) || 0;

                    // Agar upper row abhi bhari ja rahi hai ya next row valid downline & below range hai, to niche ki rows mat udao
                    if (nextMem && nextFromPos > 0) {
                        let posOk = (!currToPos) || (currToPos > nextFromPos);
                        let chainOk = (!currMem || currMem === 'DIRECT' || nextMem === 'DIRECT') || getDownlineMemberSet(currMem).has(nextMem);
                        if (posOk && chainOk) {
                            return;
                        }
                    }
                }
            }

            $row.nextAll('.dec-row-item').each(function(i) {
                let $next = $(this);
                let isNextSplit = $next.attr('data-is-split') === 'true';

                if (!isNextSplit) {
                    $next.find('.dec-member-select').val('');
                }
                $next.find('.dec-desig-from').val('');
                $next.find('.dec-desig-to').val('');

                // Niche wali row ka Cadre Sacrifice bhi reset karein
                $next.find('.dec-sac-toggle').prop('checked', false);
                $next.find('.dec-sac-from').val('');
                $next.find('.dec-sac-to').val('');
                $next.find('.dec-sac-amount').val('');
                $next.removeClass('has-sacrifice');
                $next.find('.dec-switch-box').removeClass('active');
                $next.find('.dec-sac-panel').hide();

                if (i === 0 && autoDefaultNext) {
                    $next.attr('data-auto-default-from', 'true');
                } else {
                    $next.removeAttr('data-auto-default-from');
                }
            });
        }

       $(document).on('change', '.dec-member-select', function() {
            let $row = $(this).closest('.dec-row-item');
            // Member badalne par is row ke purane sacrifice values clear karein taaki naya default cleanly load ho
            $row.find('.dec-sac-from, .dec-sac-to').val('');
            if (String($(this).val() || '').toUpperCase() !== 'DIRECT') {
                $row.find('.dec-sac-toggle').prop('checked', false);
                $row.find('.dec-sac-amount').val('');
            }
            let rowComplete = !!$(this).val() && !!$row.find('.dec-desig-to').val();
            resetFollowingRows($row, rowComplete);
            syncAllRowsFromTop();
        });

        $(document).on('change', '.dec-com-type', function() {
            let $row = $(this).closest('.dec-row-item');
            let cType = $(this).val();
            if (cType === 'both' && $row.next('.dec-row-item').attr('data-is-split') === 'true') {
                $row.next('.dec-row-item').remove();
            }
            $row.find('.dec-desig-to').val('');
            $row.find('.dec-sac-toggle').prop('checked', false);
            $row.find('.dec-sac-from, .dec-sac-to, .dec-sac-amount').val('');
            resetFollowingRows($row, false);
            syncAllRowsFromTop();
        });

        $(document).on('change', '.dec-desig-from', function() {
            let $row = $(this).closest('.dec-row-item');
            $row.find('.dec-desig-to').val('');
            $row.find('.dec-sac-toggle').prop('checked', false);
            $row.find('.dec-sac-from, .dec-sac-to, .dec-sac-amount').val('');
            resetFollowingRows($row, false);
            syncAllRowsFromTop();
        });

        $(document).on('change', '.dec-desig-to', function() {
            let $row = $(this).closest('.dec-row-item');
            let hasTo = !!$(this).val();
            let hasMem = !!$row.find('.dec-member-select').val();

            $row.find('.dec-sac-from, .dec-sac-to').val('');
            if (!hasTo) {
                $row.find('.dec-sac-toggle').prop('checked', false);
                $row.find('.dec-sac-amount').val('');
            }

            resetFollowingRows($row, hasMem && hasTo);
            syncAllRowsFromTop();
        });

        // Cadre Sacrifice Toggle ON/OFF
        $(document).on('change', '.dec-sac-toggle', function() {
            let $row = $(this).closest('.dec-row-item');
            if ($(this).is(':checked')) {
                let dFrom = $row.find('.dec-desig-from').val();
                let dTo = $row.find('.dec-desig-to').val();
                if (!dFrom || !dTo) {
                    $(this).prop('checked', false);
                    return Swal.fire('Wait!', 'Pehle Designation From aur Designation To select karein.', 'warning');
                }
            } else {
                $row.find('.dec-sac-from').val('');
                $row.find('.dec-sac-to').val('');
                $row.find('.dec-sac-amount').val('');
            }
            refreshRowSacrificeControls($row);
            updateTotalCadreDiscount();
        });

        // Sacrifice Designation From Change -> Load remaining assigned designations & refresh %
        $(document).on('change', '.dec-sac-from', function() {
            let $row = $(this).closest('.dec-row-item');
            $row.find('.dec-sac-to').val('');
            refreshRowSacrificeControls($row);
            updateTotalCadreDiscount();
        });

        // Sacrifice Designation To Change -> Live % update
        $(document).on('change', '.dec-sac-to', function() {
            updateTotalCadreDiscount();
        });

        // Cadre Discount Amount Live Total
        $(document).on('input', '.dec-sac-amount', function() {
            updateTotalCadreDiscount();
        });

        // Split Plot / Construction Row for same member
        $(document).on('click', '.split-dec-row-btn', function() {
            let $row = $(this).closest('.dec-row-item');
            let memId = $row.find('.dec-member-select').val();
            let currType = $row.find('.dec-com-type').val();
            if (!memId || currType === 'both') return;

            let newType = currType === 'plot' ? 'construction' : 'plot';
            addDeclarationRow({
                memberId: memId,
                commType: newType,
                isRoot: false,
                isSplit: true,
                autoDefaultFrom: true
            });
        });

       // Add Next Downline Member Row (ya 2 rows ke beech missing gap row insert karna)
        $(document).on('click', '.add-dec-row-btn', function() {
            let $row = $(this).closest('.dec-row-item');
            if (!$row.find('.dec-member-select').val() || !$row.find('.dec-desig-to').val()) {
                return Swal.fire('Wait!', 'Pehle is row me Member aur Designation complete karein.', 'warning');
            }
            let hasRowAfter = $row.next('.dec-row-item').length > 0;
            addDeclarationRow({
                isRoot: false,
                isSplit: false,
                commType: 'plot',
                autoDefaultFrom: true,
                insertAfterRow: hasRowAfter ? $row : null,
                isUpperInsert: hasRowAfter
            });
        });

        // Remove Row
        $(document).on('click', '.remove-dec-row-btn', function() {
            let $row = $(this).closest('.dec-row-item');
            // Agar is row ke theek baad isi ki split row thi, to use bhi hata dein
            if ($row.next('.dec-row-item').attr('data-is-split') === 'true') {
                $row.next('.dec-row-item').remove();
            }
            $row.remove();
            syncAllRowsFromTop();
        });
    </script>
@endpush