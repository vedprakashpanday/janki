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
            bottom: 22px;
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
            <div class="d-flex align-items-center gap-2 flex-wrap">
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
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="declarationTableMain" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <th style="width: 38px;"><input type="checkbox" id="selectAllDesktop"
                                        class="form-check-input"></th>
                                <th>Token No.</th>
                                <th>Company / Branch</th>
                                <th>Customer</th>
                                <th>Passbook No.</th>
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
    <!-- 🟢 ADD / EDIT DECLARATION FORM MODAL 🟢 -->
    <!-- ============================================================== -->
    <div class="modal fade" id="declarationFormModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="decModalTitle">
                        <i class="fas fa-sitemap me-2"></i> Add Declaration Form
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light p-4">
                    <form id="declarationEntryForm">
                        <input type="hidden" id="df_edit_id">

                        <div class="row g-3 mb-4 bg-white p-3 rounded shadow-sm border">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Select Company <span
                                        class="text-danger">*</span></label>
                                <select id="df_company_id" name="company_id" class="form-select" required>
                                    <option value="">Select Company</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Select Branch</label>
                                <select id="df_branch_id" name="branch_id" class="form-select">
                                    <option value="">Head Office</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Select Customer <span
                                        class="text-danger">*</span></label>
                                <select id="df_customer_id" name="customer_id" class="form-select" required>
                                    <option value="">Select Customer</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Passbook No.</label>
                                <input type="text" id="df_pb_no" name="pb_no" class="form-control fw-bold"
                                    placeholder="Enter or Auto-filled Passbook No.">
                                <small id="pb_status_msg" class="fw-bold d-block mt-1"></small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Select Managing Director</label>
                                <select id="df_md_id" name="managing_director_id" class="form-select">
                                    <option value="">Select Managing Director</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Site Visit By (Member)</label>
                                <select id="df_site_visit_member_id" name="site_visit_member_id" class="form-select">
                                    <option value="">Select Site Visit Member</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Submission Date <span
                                        class="text-muted fw-normal">(Optional)</span></label>
                                <div class="input-group">
                                    <input type="date" id="df_submission_date" name="submission_date"
                                        class="form-control">
                                    <button type="button" class="btn btn-outline-danger"
                                        onclick="$('#df_submission_date').val('')" title="Clear / Delete Date">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Hierarchy / Split Commission Table -->
                        <div class="bg-white p-3 rounded shadow-sm border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="fw-bold text-primary mb-0"><i class="fas fa-users me-1"></i> Commission
                                    Hierarchy</h6>
                                <button type="button" class="btn btn-sm btn-outline-primary fw-bold" id="btnAddFirstRow"
                                    onclick="addTopDeclarationRow()">
                                    <i class="fas fa-plus me-1"></i> Add Row
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle mb-0">
                                    <thead class="table-dark">
                                        <tr>
                                            <th style="width: 26%;">Select Member</th>
                                            <th style="width: 20%;">Designation From</th>
                                            <th style="width: 20%;">Designation To</th>
                                            <th style="width: 19%;">Commission Type</th>
                                            <th style="width: 15%; text-align: center;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="dfDeclarationBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary rounded-pill px-4"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success rounded-pill px-5 fw-bold" id="btnSaveDeclarationForm">
                        <i class="fas fa-save me-1"></i> Save Declaration Form
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- 🟢 DOWNLOAD BLANK DECLARATION FORM MODAL (PDF) 🟢 -->
    <!-- ============================================================== -->
    <div class="modal fade" id="downloadBlankModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-file-pdf text-danger me-2"></i> Download Blank
                        Declaration Form</h5>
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
                        <span id="dlBtnText" class="position-relative"><i class="fas fa-download me-1"></i> Download
                            PDF</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- 🟢 VIEW MODAL (EXACT PRINT FORMAT PREVIEW) 🟢 -->
    <!-- ============================================================== -->
    <div class="modal fade" id="viewDeclarationModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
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

        // Portal-aware Token Lookup (admin_token / emp_token / mem_token)
        let apiToken = '';
        if (PORTAL_SEG === 'admin' || PORTAL_SEG === 'ceo') {
            apiToken = localStorage.getItem('admin_token');
        } else if (PORTAL_SEG === 'employee') {
            apiToken = localStorage.getItem('emp_token');
        } else if (PORTAL_SEG === 'member') {
            apiToken = localStorage.getItem('mem_token') || localStorage.getItem('member_token');
        }
        if (!apiToken) {
            apiToken = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || localStorage.getItem(
                'mem_token') || localStorage.getItem('member_token') || '';
        }

        $.ajaxSetup({
            headers: {
                'Authorization': 'Bearer ' + apiToken,
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        let globalContext = {};
        let allDesignations = [];
        let allTeamHeadsCache = [];
        let dfTable;
        let mobileLimit = 10;
        let rowCounter = 0;
        let isEditMode = false;
        let currentViewingId = null;
        let memberMaxPos = 12;
        let rootSponsorId = '';


        function hasPerm(action) {
            if (globalContext.is_god) return true;
            let p = globalContext.permissions || [];
            if (action === 'add') {
                return p.includes('declaration_form_add_direct') || p.includes('declaration_form_add_request') ||
                    p.includes('declaration_dir_add_direct') || p.includes('declaration_dir_add_request') ||
                    globalContext.is_member === true;
            }
            return p.includes(MODULE_BASE + '_' + action) || p.includes('declaration_form_' + action) || p.includes(
                'declaration_dir_' + action);
        }

        $(document).ready(function() {
            // 1. Load Context + Designations + MDs
            $.get('/api/v1/context', function(ctx) {
                globalContext = ctx || {};

                if (hasPerm('add')) $('#btnAddDeclaration').show();
                if (hasPerm('delete')) $('#btnBulkSoftDelete').show();
                if (globalContext.is_god) $('#btnBulkForceDelete').show();

                if (globalContext.is_member && globalContext.profile_id) {
                    $.get(`/api/v1/bookings/check-declaration/0?profile_id=${encodeURIComponent(globalContext.profile_id)}`,
                        function(chkRes) {
                            if (chkRes && chkRes.logged_in_position) {
                                memberMaxPos = parseInt(chkRes.logged_in_position) || 12;
                            }
                        });
                }

                initMainDataTable();
            });


            $.get('/api/v1/declarations/get-all-designations', function(res) {
                if (res.status === 'success') {
                    allDesignations = (res.data || []).sort((a, b) => b.position - a.position);
                }
            });

            $.get('/api/v1/declaration-forms/managing-directors', function(res) {
                let opts = '<option value="">Select Managing Director</option>';
                if (res.status === 'success' && res.data) {
                    res.data.forEach(md => {
                        opts +=
                            `<option value="${md.id}">${md.full_name} (${md.ceo_id || md.id})</option>`;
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
                let visibleBoxes = $(window).width() >= 768 ? $('#declarationTableMain .row-checkbox') : $(
                    '#mobileCardsContainer .row-checkbox');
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

            // Add/Edit Modal Cascading Events
            $('#df_company_id').on('change', function() {
                if (isEditMode) return;
                let cId = $(this).val();
                $('#df_branch_id').html('<option value="">Head Office</option>').trigger('change.select2');
                $('#df_customer_id').html('<option value="">Select Customer</option>').trigger(
                    'change.select2');
                $('#df_pb_no').val('');
                $('#pb_status_msg').text('');
                if (!cId) return;

                loadBranchesForSelect('#df_branch_id', cId, true);
                loadCustomersForSelect('#df_customer_id', cId, '');
                loadMembersForCompany(cId);
            });

            $('#df_branch_id').on('change', function() {
                if (isEditMode) return;
                let cId = $('#df_company_id').val();
                let bId = $(this).val() || '';
                $('#df_pb_no').val('');
                $('#pb_status_msg').text('');
                if (cId) loadCustomersForSelect('#df_customer_id', cId, bId);
            });

            // Customer Select -> Auto-check receipt_vouchers for Passbook No.
            $('#df_customer_id').on('change', function() {
                let custId = $(this).val();
                $('#df_pb_no').val('');
                $('#pb_status_msg').text('');
                if (!custId) return;

                $.get(`/api/v1/declaration-forms/customer-passbook/${custId}`, function(res) {
                    if (res.status === 'success' && res.found) {
                        $('#df_pb_no').val(res.passbook_no);
                        $('#pb_status_msg').removeClass('text-danger').addClass('text-success')
                            .html('<i class="fas fa-check-circle me-1"></i> Passbook No. found');
                    } else {
                        $('#df_pb_no').val('');
                        $('#pb_status_msg').removeClass('text-success').addClass('text-danger')
                            .html(
                                '<i class="fas fa-exclamation-circle me-1"></i> No passbook no generated yet.'
                            );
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

                // Button lock + 1% se animation start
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
                        // Filename extract karo
                        let disp = response.headers.get('Content-Disposition') || '';
                        let match = disp.match(/filename="?([^"]+)"?/);
                        let fileName = match ? match[1] : 'Declaration_Form.pdf';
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

                        // Direct download trigger (Bina naya tab khole)
                        let blobUrl = window.URL.createObjectURL(blob);
                        let a = document.createElement('a');
                        a.href = blobUrl;
                        a.download = fileName;
                        document.body.appendChild(a);
                        a.click();
                        a.remove();
                        setTimeout(() => window.URL.revokeObjectURL(blobUrl), 2000);

                        // Modal close aur button reset
                        setTimeout(() => {
                            $('#downloadBlankModal').modal('hide');
                            $btn.prop('disabled', false).removeClass('btn-success').addClass(
                                'btn-primary');
                            $cancelBtn.prop('disabled', false);
                            $fill.css('width', '0%');
                            $text.html(`<i class="fas fa-download me-1"></i> Download PDF`);
                        }, 650);
                    })
                    .catch(err => {
                        clearInterval(progressTimer);
                        $btn.prop('disabled', false).removeClass('btn-success').addClass('btn-primary');
                        $cancelBtn.prop('disabled', false);
                        $fill.css('width', '0%');
                        $text.html(`<i class="fas fa-download me-1"></i> Download PDF`);
                        Swal.fire('Download Error',
                            'PDF generate nahi ho paya, kripya dobara try karein.', 'error');
                    });
            });
            // Save / Update Declaration Form
            $('#btnSaveDeclarationForm').on('click', function() {
                let compId = $('#df_company_id').val();
                let custId = $('#df_customer_id').val();
                if (!compId || !custId) {
                    return Swal.fire('Error', 'Please select Company and Customer.', 'error');
                }

                let rows = [];
                let isValid = true;
                $('#dfDeclarationBody tr').each(function() {
                    let memId = $(this).find('.dec-member-select').val();
                    let dFrom = $(this).find('.dec-desig-from').val();
                    let dTo = $(this).find('.dec-desig-to').val();
                    let cType = $(this).find('.dec-com-type').val() || 'both';
                    if (!memId || !dFrom || !dTo || !cType) isValid = false;
                    else rows.push({
                        member_id: memId,
                        designation_from: dFrom,
                        designation_to: dTo,
                        discount_type: cType
                    });
                });

                if (!isValid || rows.length === 0) {
                    return Swal.fire('Error', 'Please complete all Declaration rows.', 'error');
                }

                let editId = $('#df_edit_id').val();
                let url = editId ? `/api/v1/declaration-forms/${editId}` : '/api/v1/declaration-forms';
                let payload = {
                    company_id: compId,
                    branch_id: $('#df_branch_id').val() || '',
                    customer_id: custId,
                    pb_no: $('#df_pb_no').val() || '',
                    managing_director_id: $('#df_md_id').val() || '',
                    site_visit_member_id: $('#df_site_visit_member_id').val() || '',
                    submission_date: $('#df_submission_date').val() || '',
                    rows: rows
                };
                if (editId) payload._method = 'PUT';

                let btn = $(this);
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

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
                    btn.prop('disabled', false).html(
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
                        render: d => `<span class="fw-bold text-primary">${d}</span>`
                    },
                    {
                        data: 'company',
                        render: (d, t, r) => {
                            let cName = d ? d.company_name : 'N/A';
                            let bName = r.branch ? r.branch.branch_name : 'Head Office';
                            return `<span class="fw-bold">${cName}</span><br><small class="text-muted">${bName}</small>`;
                        }
                    },
                    {
                        data: 'customer',
                        render: d => d ?
                            `<span class="fw-bold">${d.customer_name}</span><br><small class="text-muted">${d.customer_code || d.customer_id || ''}</small>` :
                            '<span class="text-muted">-</span>'
                    },
                    {
                        data: 'pb_no',
                        render: d => d ? `<span class="badge bg-info text-dark">${d}</span>` :
                            '<span class="text-muted">-</span>'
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
                        render: d => d || '-'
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
                    if (json && json.logged_in_position) {
                        memberMaxPos = parseInt(json.logged_in_position) || 12;
                    }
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
            if (hasPerm('edit')) {
                btns +=
                    `<button type="button" class="btn btn-sm btn-light text-primary" onclick="openDeclarationModal('edit', ${row.id})" title="Edit"><i class="fas fa-edit"></i></button>`;
            }
            if (hasPerm('delete')) {
                btns +=
                    `<button type="button" class="btn btn-sm btn-light text-danger" onclick="deleteSingleDeclaration(${row.id})" title="Delete"><i class="fas fa-trash-alt"></i></button>`;
            }
            return `<div class="d-inline-flex gap-1">${btns}</div>`;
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
                    let custName = r.customer ? `${r.customer.customer_name} (${r.customer.customer_code || ''})` :
                        'N/A';
                    let compName = r.company ? r.company.company_name : 'N/A';
                    let dt = r.created_at ? new Date(r.created_at).toLocaleDateString('en-IN') : '-';
                    let subDt = r.submission_date ? new Date(r.submission_date).toLocaleDateString('en-IN') : '-';

                    html += `
                    <div class="mobile-card">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <input type="checkbox" class="form-check-input row-checkbox mt-0" value="${r.id}">
                                <span class="fw-bold text-primary">${r.token_no}</span>
                            </div>
                            <span class="badge ${cls}">${st.toUpperCase()}</span>
                        </div>
                        <div class="small text-dark fw-bold mb-1">${custName}</div>
                        <div class="small text-muted mb-2">
                            <i class="fas fa-building me-1"></i> ${compName} |
                            <i class="fas fa-book me-1"></i> PB: ${r.pb_no || 'N/A'} |
                            <i class="fas fa-calendar me-1"></i>Sub: ${subDt} ${dt}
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
                })
                .then(r => {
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
                })
                .then(r => {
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
                })
                .then(r => {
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
        // DROPDOWN HELPERS & MODALS
        // ==============================================================
        function loadCompaniesForSelect(selector, modalSelector, preselectId = '') {
            $(selector).select2({
                width: '100%',
                dropdownParent: $(modalSelector)
            });
            $.get('/api/v1/get-active-companies', function(res) {
                let opts = '<option value="">Select Company</option>';
                if (res.data) res.data.forEach(c => opts += `<option value="${c.id}">${c.company_name}</option>`);
                $(selector).html(opts);

                let canSelectAll = globalContext.is_god || globalContext.can_select_all_companies;
                if (preselectId) {
                    $(selector).val(preselectId).trigger('change.select2');
                } else if (!canSelectAll && globalContext.company_id) {
                    $(selector).val(globalContext.company_id).trigger('change').prop('disabled', true);
                } else {
                    $(selector).prop('disabled', false).trigger('change.select2');
                }
            });
        }

        function loadBranchesForSelect(selector, companyId, applyLock = false, preselectId = '') {
            $.get(`/api/v1/phases/get-branches/${companyId}`, function(res) {
                let opts = '<option value="">Head Office</option>';
                if (res.data) res.data.forEach(b => opts += `<option value="${b.id}">${b.branch_name}</option>`);
                $(selector).html(opts);

                let canSelectAll = globalContext.is_god || globalContext.can_select_all_companies;
                if (preselectId) {
                    $(selector).val(preselectId).trigger('change.select2');
                } else if (applyLock && !canSelectAll && globalContext.branch_id) {
                    $(selector).val(globalContext.branch_id).trigger('change.select2').prop('disabled', true);
                } else {
                    $(selector).prop('disabled', false).trigger('change.select2');
                }
            });
        }

        function loadCustomersForSelect(selector, companyId, branchId, isBlankMode = false, preselectId = '') {
            $.get(`/api/v1/declaration-forms/customers?company_id=${companyId}&branch_id=${branchId}`, function(res) {
                let opts = isBlankMode ? '<option value="">Blank Customer</option>' :
                    '<option value="">Select Customer</option>';
                if (res.data && res.data.length > 0) {
                    res.data.forEach(c => {
                        opts += `<option value="${c.id}">${c.customer_name} (${c.customer_id})</option>`;
                    });
                }
                $(selector).html(opts);
                if (preselectId) {
                    $(selector).val(preselectId);
                }
                $(selector).trigger('change.select2');
            });
        }

        function populateSiteVisitDropdown(preselectId = '', preselectName = '') {
            let opts = '<option value="">Select Site Visit Member</option>';
            let found = false;
            (allTeamHeadsCache || []).forEach(m => {
                if (m.member_id == preselectId) found = true;
                opts +=
                    `<option value="${m.member_id}" ${m.member_id == preselectId ? 'selected' : ''}>${m.member_name} (${m.member_id})</option>`;
            });
            if (preselectId && !found) {
                let lbl = preselectName ? `${preselectName} (${preselectId})` : preselectId;
                opts += `<option value="${preselectId}" selected>${lbl}</option>`;
            }
            $('#df_site_visit_member_id').html(opts).trigger('change.select2');
        }

        function loadMembersForCompany(companyId, callback = null) {
            let profileId = globalContext.profile_id || '';

            if (globalContext.is_member) {
                $.get(`/api/v1/declarations/get-downline?sponsor_id=${encodeURIComponent(profileId)}&all_downline=1`,
                    function(res) {
                        allTeamHeadsCache = [{
                            member_id: profileId,
                            member_name: globalContext.name || profileId
                        }];
                        if (res.data) allTeamHeadsCache = allTeamHeadsCache.concat(res.data);
                        populateSiteVisitDropdown();
                        if (callback) callback();
                    });
            } else {
                $.get(`/api/v1/declarations/search-associate?company_id=${companyId}`, function(res) {
                    allTeamHeadsCache = res.data || [];
                    populateSiteVisitDropdown();
                    if (callback) callback();
                });
            }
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
            $('#pb_status_msg').text('');
            $('#dfDeclarationBody').empty();
            rowCounter = 0;
            rootSponsorId = globalContext.is_member ? (globalContext.profile_id || '') : '';

            $('#df_branch_id, #df_customer_id, #df_md_id, #df_site_visit_member_id').select2({
                width: '100%',
                dropdownParent: $('#declarationFormModal')
            });

            if (mode === 'add') {
                $('#decModalTitle').html('<i class="fas fa-sitemap me-2"></i> Add Declaration Form');
                loadCompaniesForSelect('#df_company_id', '#declarationFormModal');
                if (globalContext.is_member && globalContext.profile_id) {
                    addDeclarationRow(globalContext.profile_id, '', '', 'plot', true, '', false, globalContext.name ||
                        '');
                }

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
                    if (res.status !== 'success') return Swal.fire('Error', 'Failed to load data.', 'error');

                    if (res.logged_in_position) {
                        memberMaxPos = parseInt(res.logged_in_position) || 12;
                    }

                    let d = res.data;
                    let rows = res.rows || [];
                    $('#df_edit_id').val(d.id);
                    $('#df_pb_no').val(d.pb_no || '');
                    $('#df_submission_date').val(d.submission_date ? String(d.submission_date).substring(0,
                        10) : '');
                    $('#df_md_id').val(d.managing_director_id || '').trigger('change.select2');

                    let cId = d.company_id || (d.customer ? d.customer.company_id : '');
                    let bId = d.branch_id || (d.customer ? d.customer.branch_id : '') || '';
                    rootSponsorId = globalContext.is_member ?
                        (globalContext.profile_id || '') :
                        (rows.length > 0 ? rows[0].member_id : '');

                    loadCompaniesForSelect('#df_company_id', '#declarationFormModal', cId);
                    if (cId) {
                        loadBranchesForSelect('#df_branch_id', cId, false, bId);
                        loadCustomersForSelect('#df_customer_id', cId, bId, false, d.customer_id);
                        loadMembersForCompany(cId, function() {
                            rows.forEach((r, idx) => {
                                let isRootRow = (idx === 0);
                                let isSplitRow = (idx > 0 && r.member_id === rows[idx - 1]
                                    .member_id);
                                let parentSp = (!isRootRow && !isSplitRow) ? rootSponsorId : '';
                                addDeclarationRow(
                                    r.member_id,
                                    r.designation_from,
                                    r.designation_to,
                                    r.discount_type || 'both',
                                    isRootRow,
                                    parentSp,
                                    isSplitRow,
                                    r.member_name || ''
                                );
                            });
                            populateSiteVisitDropdown(res.site_visit_member_id || '', res
                                .site_visit_member_name || '');
                            isEditMode = false;
                        });
                    } else {
                        isEditMode = false;
                    }
                    $('#declarationFormModal').modal('show');
                });
            }
        };


        // ==============================================================
        // SPLIT & HIERARCHY TABLE LOGIC (DIRECT + INDIRECT CHAIN BREAK)
        // ==============================================================
        window.addTopDeclarationRow = function() {
            let existingCount = $('#dfDeclarationBody tr').length;
            if (globalContext.is_member) {
                if (existingCount === 0) {
                    rootSponsorId = globalContext.profile_id;
                    addDeclarationRow(globalContext.profile_id, '', '', 'plot', true, '', false, globalContext.name ||
                        '');
                } else {
                    addDeclarationRow('', '', '', 'plot', false, globalContext.profile_id, false);
                }
            } else {
                if (existingCount === 0) {
                    addDeclarationRow('', '', '', 'plot', true);
                } else {
                    let baseSponsor = rootSponsorId || $('#dfDeclarationBody tr:first .dec-member-select').val();
                    if (!baseSponsor) return Swal.fire('Wait!', 'Pehle Row 1 me Member/Team Head select karein.',
                        'warning');
                    addDeclarationRow('', '', '', 'plot', false, baseSponsor, false);
                }
            }
        };


        window.getMaxPosForRow = function(currentRow, commType, isRoot) {
            let ceiling = globalContext.is_member ? (memberMaxPos || 12) : 12;
            if (isRoot) return ceiling;

            let minPlot = null,
                minConst = null;
            let currMem = currentRow.find('.dec-member-select').val();

            currentRow.prevAll('tr').each(function() {
                let r = $(this);
                let rMem = r.find('.dec-member-select').val();
                if (currMem && rMem && currMem === rMem) return true;

                let rType = r.find('.dec-com-type').val() || 'both';
                let posAttr = r.find('.dec-desig-to option:selected').data('pos');
                if (posAttr !== undefined && posAttr !== '') {
                    let p = parseInt(posAttr);
                    if (rType === 'plot' || rType === 'both') {
                        if (minPlot === null || p < minPlot) minPlot = p;
                    }
                    if (rType === 'construction' || rType === 'both') {
                        if (minConst === null || p < minConst) minConst = p;
                    }
                }
            });

            if (commType === 'plot') {
                return Math.min(minPlot !== null ? minPlot - 1 : ceiling, ceiling);
            }
            if (commType === 'construction') {
                return Math.min(minConst !== null ? minConst - 1 : ceiling, ceiling);
            }
            let pLim = minPlot !== null ? minPlot - 1 : ceiling;
            let cLim = minConst !== null ? minConst - 1 : ceiling;
            return Math.min(pLim, cLim, ceiling);
        };

        window.refreshRowDesigs = function(row, preFrom = '', preTo = '') {
            let isRoot = row.attr('data-is-root') === 'true';
            let cType = row.find('.dec-com-type').val() || 'both';
            let maxPos = getMaxPosForRow(row, cType, isRoot);

            let fromSel = row.find('.dec-desig-from');
            let targetFrom = preFrom || fromSel.val();
            let opts = '<option value="">-- From --</option>';
            allDesignations.forEach(d => {
                if (parseInt(d.position) <= maxPos) {
                    opts +=
                        `<option value="${d.id}" data-pos="${d.position}" ${d.id == targetFrom ? 'selected' : ''}>${d.designation_name} (Pos: ${d.position})</option>`;
                }
            });
            fromSel.html(opts);

            let selPos = fromSel.find('option:selected').data('pos');
            let toSel = row.find('.dec-desig-to');
            let targetTo = preTo || toSel.val();
            let toOpts = '<option value="">-- To --</option>';
            if (selPos !== undefined && selPos !== '') {
                allDesignations.forEach(d => {
                    if (parseInt(d.position) <= parseInt(selPos)) {
                        toOpts +=
                            `<option value="${d.id}" data-pos="${d.position}" ${d.id == targetTo ? 'selected' : ''}>${d.designation_name} (Pos: ${d.position})</option>`;
                    }
                });
                toSel.html(toOpts).prop('disabled', false);
            } else {
                toSel.html(toOpts).prop('disabled', true);
            }
            row.find('.add-dec-row-btn').prop('disabled', !toSel.val());
        };

        window.addDeclarationRow = function(preMember = '', preFrom = '', preTo = '', preType = 'plot', isRoot = false,
            parentSponsorId = '', isSplit = false, preMemberName = '') {
            rowCounter++;
            let rowId = 'df_row_' + rowCounter;
            let showSplit = preType !== 'both' && !isSplit;
            let lockMember = isSplit || (isRoot && globalContext.is_member);

            let html = `
            <tr id="${rowId}" data-is-root="${isRoot ? 'true' : 'false'}" data-is-split="${isSplit ? 'true' : 'false'}">
                <td><select class="form-select form-select-sm border-primary fw-bold dec-member-select" required><option value="">Loading...</option></select></td>
                <td><select class="form-select form-select-sm dec-desig-from" required></select></td>
                <td><select class="form-select form-select-sm dec-desig-to" required disabled></select></td>
                <td>
                    <select class="form-select form-select-sm border-info fw-bold dec-com-type" required>
                        <option value="plot" ${preType === 'plot' ? 'selected' : ''}>Plot Only</option>
                        <option value="construction" ${preType === 'construction' ? 'selected' : ''}>Const. Only</option>
                        <option value="both" ${preType === 'both' ? 'selected' : ''}>Both (Plot+Const)</option>
                    </select>
                </td>

                <td class="text-center text-nowrap">
                    <button type="button" class="btn btn-sm btn-info split-dec-row-btn" style="${showSplit ? '' : 'display:none;'}" title="Split Plot/Const"><i class="fas fa-code-branch"></i></button>
                    <button type="button" class="btn btn-sm btn-primary add-dec-row-btn" disabled title="Add Downline"><i class="fas fa-plus"></i></button>
                    <button type="button" class="btn btn-sm btn-danger remove-dec-row-btn" title="Remove"><i class="fas fa-trash"></i></button>
                </td>
            </tr>`;

            $('#dfDeclarationBody').append(html);
            let row = $('#' + rowId);

            if (parentSponsorId && !isSplit) {
                let baseSponsor = globalContext.is_member ?
                    (globalContext.profile_id || parentSponsorId) :
                    (rootSponsorId || parentSponsorId);

                $.get(`/api/v1/declarations/get-downline?sponsor_id=${encodeURIComponent(baseSponsor)}&all_downline=1`,
                    function(res) {
                        let mOpts = '<option value="">-- Select Direct / Indirect Downline --</option>';
                        let found = false;
                        (res.data || []).forEach(m => {
                            if (m.member_id == preMember) found = true;
                            mOpts +=
                                `<option value="${m.member_id}" ${m.member_id == preMember ? 'selected' : ''}>${m.member_name} (${m.member_id})</option>`;
                        });
                        if (preMember && !found) {
                            let dispText = preMemberName ? `${preMemberName} (${preMember})` : preMember;
                            mOpts += `<option value="${preMember}" selected>${dispText}</option>`;
                        }
                        row.find('.dec-member-select').html(mOpts);
                        refreshRowDesigs(row, preFrom, preTo);
                    });
            } else {
                let mOpts = '<option value="">-- Select Member --</option>';
                let found = false;
                allTeamHeadsCache.forEach(m => {
                    if (m.member_id == preMember) found = true;
                    mOpts +=
                        `<option value="${m.member_id}" ${m.member_id == preMember ? 'selected' : ''}>${m.member_name} (${m.member_id})</option>`;
                });
                if (preMember && !found) {
                    let dispText = preMemberName ? `${preMemberName} (${preMember})` : preMember;
                    mOpts += `<option value="${preMember}" selected>${dispText}</option>`;
                }
                row.find('.dec-member-select').html(mOpts);
                if (lockMember) {
                    row.find('.dec-member-select').css('pointer-events', 'none').addClass('bg-light');
                }
                if (isRoot && preMember) {
                    rootSponsorId = preMember;
                }
                refreshRowDesigs(row, preFrom, preTo);
            }
        };

        $(document).on('change', '.dec-member-select', function() {
            let row = $(this).closest('tr');
            if (row.attr('data-is-root') === 'true' && !globalContext.is_member) {
                rootSponsorId = $(this).val() || '';
            }
            refreshRowDesigs(row);
        });

        $(document).on('change', '.dec-com-type', function() {
            let row = $(this).closest('tr');
            let isSplit = row.attr('data-is-split') === 'true';
            row.find('.split-dec-row-btn').toggle(row.find('.dec-com-type').val() !== 'both' && !isSplit);
            refreshRowDesigs(row);
        });

        $(document).on('change', '.dec-desig-from', function() {
            let row = $(this).closest('tr');
            refreshRowDesigs(row, $(this).val(), '');
        });

        $(document).on('change', '.dec-desig-to', function() {
            $(this).closest('tr').find('.add-dec-row-btn').prop('disabled', !$(this).val());
        });

        $(document).on('click', '.split-dec-row-btn', function() {
            let row = $(this).closest('tr');
            let memId = row.find('.dec-member-select').val();
            let memName = row.find('.dec-member-select option:selected').text();
            let currType = row.find('.dec-com-type').val();
            if (!memId || currType === 'both') return;
            let newType = currType === 'plot' ? 'construction' : 'plot';
            $(this).hide();
            row.find('.add-dec-row-btn').hide();
            addDeclarationRow(memId, '', '', newType, false, '', true, memName);
        });

        $(document).on('click', '.add-dec-row-btn', function() {
            let row = $(this).closest('tr');
            let sponsorId = row.find('.dec-member-select').val();
            if (!sponsorId) return Swal.fire('Wait!', 'Select a member first.', 'warning');
            let baseSponsor = globalContext.is_member ?
                globalContext.profile_id :
                (rootSponsorId || sponsorId);
            $(this).hide();
            row.find('.split-dec-row-btn').hide();
            addDeclarationRow('', '', '', 'plot', false, baseSponsor, false);

        });

        $(document).on('click', '.remove-dec-row-btn', function() {
            let row = $(this).closest('tr');
            let prev = row.prev('tr');
            if (prev.length) {
                prev.find('.add-dec-row-btn').show();
                if (prev.find('.dec-com-type').val() !== 'both' && prev.attr('data-is-split') !== 'true') {
                    prev.find('.split-dec-row-btn').show();
                }
            }
            row.remove();
        });
    </script>
@endpush
