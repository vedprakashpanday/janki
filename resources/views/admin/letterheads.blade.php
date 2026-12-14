@extends('layout.app')

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    <style>
        .lh-page-header {
            background: #fff;
            border-radius: 14px;
            padding: 16px 20px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        }

        .table-custom th {
            background-color: var(--sidebar-bg);
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            border: none;
            padding: 13px 15px;
            white-space: nowrap;
        }

        .table-custom td {
            font-size: 13px;
            vertical-align: middle;
            padding: 12px 15px;
        }

        .action-icon-btn {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all 0.15s ease;
        }

        .action-icon-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        }

        .mobile-item {
            background: #fff;
            border-radius: 14px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            padding: 16px;
            margin-bottom: 14px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
            position: relative;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .mobile-item.selected-card {
            border-color: var(--brand-primary);
            background-color: #f8fafc;
        }

        .mobile-actions-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }

        /* TinyMCE branding removal */
        .tox-promotion,
        .tox-statusbar__branding {
            display: none !important;
        }

        /* Floating Bulk Action Bar */
        #bulkActionBar {
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            transform: translateY(110%);
            z-index: 1045;
            left: 0;
            right: 0;
            backdrop-filter: blur(8px);
            background: rgba(255, 255, 255, 0.96);
        }

        #bulkActionBar.show {
            transform: translateY(0);
        }

        @media (max-width: 767.98px) {
            .lh-page-header {
                padding: 12px 14px;
                border-radius: 12px;
            }

            .lh-page-header h4 {
                font-size: 1.05rem;
            }

            #bulkActionBar {
                padding: 10px 14px !important;
            }
        }
    </style>

    <div class="container-fluid p-0 pb-5">
        <!-- FRESH RESPONSIVE HEADER -->
        <div class="lh-page-header d-flex justify-content-between align-items-center gap-2 mb-3 mb-md-4">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-3 d-none d-sm-flex align-items-center justify-content-center text-white"
                    style="width: 38px; height: 38px; background-color: var(--sidebar-bg);">
                    <i class="fas fa-file-signature"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">Letterhead Directory</h4>
                    <small class="text-muted d-none d-sm-inline">All-time generated &amp; dispatched official
                        records</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <!-- Master Templates Button (Icon only on mobile, Icon + Text on desktop) -->
                <button type="button" class="btn btn-outline-dark px-2 px-md-3 py-2 shadow-sm fw-semibold"
                    id="btnManageTemplates" style="display: none;" onclick="openMasterTemplateModal()"
                    title="Master Templates">
                    <i class="fas fa-layer-group text-warning me-0 me-md-1"></i>
                    <span class="d-none d-md-inline">Master Templates</span>
                </button>

                <!-- Create Letterhead Button (Icon only on mobile, Icon + Text on desktop) -->
                <button type="button" class="btn text-white px-2 px-md-3 py-2 shadow-sm fw-semibold"
                    id="btnCreateLetterhead" style="background-color: var(--brand-primary); display: none;"
                    onclick="openModal('add')" title="Create Letterhead">
                    <i class="fas fa-plus-circle me-0 me-md-1"></i>
                    <span class="d-none d-md-inline">Create Letterhead</span>
                </button>
            </div>
        </div>

        <!-- MOBILE SEARCH & EXPORT BAR -->
        <div class="d-flex d-md-none gap-2 mb-3">
            <div class="input-group shadow-sm">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                <input type="text" id="mobileSearch" class="form-control border-start-0 ps-0"
                    placeholder="Search Ref No, Name, Date...">
            </div>
            <button type="button" class="btn text-white shadow-sm px-3 secured-item"
                data-permission="letterhead_dir_export" style="background-color: #10b981;"
                onclick="$('.buttons-excel').click()" title="Export Excel">
                <i class="fas fa-file-excel"></i>
            </button>
        </div>

        <!-- DESKTOP DATATABLE CARD -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 d-none d-md-block">
            <div class="card-body p-4 table-responsive">
                <table id="lhTable" class="table table-hover table-custom w-100">
                    <thead>
                        <tr>
                            <th style="width: 40px;" class="text-center">
                                <input type="checkbox" id="selectAllMaster" class="form-check-input">
                            </th>
                            <th>Ref No</th>
                            <th>Date</th>
                            <th>Assigned To</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <!-- MOBILE CARDS CONTAINER -->
        <div id="mobileCardsContainer" class="d-block d-md-none"></div>
    </div>

    <!-- 🔥 FLOATING BULK ACTION BAR (RESPONSIVE + PRINT ALL) 🔥 -->
    <div id="bulkActionBar"
        class="position-fixed bottom-0 w-100 border-top shadow-lg p-3 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <span class="badge bg-primary rounded-pill fs-6 px-3 py-2 me-2">
                <span id="selectedCount">0</span> <span class="d-none d-sm-inline">Selected</span>
            </span>
        </div>

        <div class="d-flex align-items-center gap-2">
            <!-- Select All -->
            <button type="button" class="btn btn-outline-secondary px-2 px-md-3" id="btnSelectAllFloating"
                title="Select / Deselect All">
                <i class="fas fa-check-double me-0 me-md-1"></i>
                <span class="d-none d-md-inline" id="selectAllFloatingText">Select All</span>
            </button>

            <!-- 🔥 NAYA: Bulk Print Selected -->
            <button type="button" class="btn btn-success text-white shadow-sm px-2 px-md-3 secured-item"
                data-permission="letterhead_print" id="btnBulkPrint" title="Print Selected">
                <i class="fas fa-print me-0 me-md-1"></i>
                <span class="d-none d-md-inline">Print Selected</span>
            </button>

            <!-- Bulk Send -->
            <button type="button" class="btn text-white shadow-sm px-2 px-md-3 secured-item"
                style="background-color: #0ea5e9;" data-permission="letterhead_send" id="btnBulkSend" title="Send Selected">
                <i class="fas fa-paper-plane me-0 me-md-1"></i>
                <span class="d-none d-md-inline">Send Selected</span>
            </button>

            <!-- Bulk Delete -->
            <button type="button" class="btn btn-danger shadow-sm px-2 px-md-3 secured-item"
                data-permission="letterhead_delete" id="btnBulkDelete" title="Delete Selected">
                <i class="fas fa-trash-alt me-0 me-md-1"></i>
                <span class="d-none d-md-inline">Delete Selected</span>
            </button>
        </div>
    </div>

    <!-- MAIN CREATE / EDIT MODAL -->
    <div class="modal fade" id="lhModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fw-bold" id="modalTitle" style="color: var(--sidebar-bg);">Create Letterhead
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <form id="lhForm" class="row g-3">
                        <input type="hidden" id="edit_id">

                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-bold">Letterhead ID / Ref No <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="ref_no" id="ref_no"
                                class="form-control fw-bold text-primary" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-bold">Select Company</label>
                            <select name="company_id" id="company_id" class="form-select">
                                <option value="">-- Select Company --</option>
                                <option value="global">Global (All Companies)</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-bold">Select Branch</label>
                            <select name="branch_id" id="branch_id" class="form-select">
                                <option value="">Head Office</option>
                            </select>
                        </div>

                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-bold">Reference Year <span
                                    class="text-danger">*</span></label>
                            <input type="number" name="ref_year" id="f_year" class="form-control"
                                value="{{ date('Y') }}" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-bold">Letter Date <span class="text-danger">*</span></label>
                            <input type="date" name="letter_date" id="f_date" class="form-control" required>
                        </div>

                        <!-- Assign To Field -->
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold">Assign To <small class="text-muted">(Type 3 letters to
                                    search)</small></label>
                            <input type="text" name="emp_code" id="f_emp" class="form-control"
                                placeholder="Select Group, Manual or Search Name/ID..." list="staffList"
                                autocomplete="off" required>
                            <datalist id="staffList">
                                <option value="All Employees">All Employees</option>
                                <option value="All Members">All Members</option>
                                <option value="All Directors">All Directors</option>
                                <option value="All CEOs">All CEOs</option>
                                <option value="Manual">Manual</option>
                            </datalist>
                        </div>

                        <!-- MASTER TEMPLATE SELECTOR -->
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold text-success">
                                <i class="fas fa-magic me-1"></i> Choose Master Template (Optional)
                            </label>
                            <select id="select_master_template" class="form-select border-success">
                                <option value="">-- Blank / Custom Letter (No Template) --</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold">Subject</label>
                            <input type="text" name="subject" id="f_sub" class="form-control">
                        </div>

                        <!-- DYNAMIC PLACEHOLDER / MULTI-RECORD DROPDOWN FIELDS -->
                        <div class="col-12" id="dynamicPlaceholdersBox" style="display: none;">
                            <div class="p-3 bg-light border border-primary rounded-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-bold text-primary">
                                        <i class="fas fa-bolt me-1"></i> Template Auto-Fill &amp; Relational Fields
                                    </span>
                                    <span class="badge bg-primary">Live Sync</span>
                                </div>
                                <div class="row g-2" id="dynamicPlaceholderFields"></div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-primary"><i class="fas fa-edit me-1"></i> Letter Content
                                <span class="text-danger">*</span></label>
                            <textarea id="message_editor" name="message"></textarea>
                        </div>

                        <div class="col-12 d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                            <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn text-white px-4 px-md-5 shadow-sm fw-medium"
                                style="background-color: var(--brand-primary);" id="saveBtn">Save Letterhead</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- PRINT MODAL (SINGLE & BULK BOTH USE THIS) -->
    <div class="modal fade" id="printModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" id="printModalTitle" style="color: var(--sidebar-bg);">
                        <i class="fas fa-file-pdf me-2 text-danger"></i> Print Preview
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0" style="height: 72vh;">
                    <iframe id="printFrame" src="" style="width: 100%; height: 100%; border: none;"></iframe>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-3 px-md-4" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success px-3 px-md-4 shadow-sm"
                        onclick="document.getElementById('printFrame').contentWindow.print()">
                        <i class="fas fa-print me-1 me-md-2"></i> Print Document
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden File Input for Signed Copy Upload -->
    <input type="file" id="signedFileInput" accept=".pdf,.jpg,.jpeg,.png" style="display: none;">
    <input type="hidden" id="uploadLetterheadId">

    <!-- EXACT VIEW PREVIEW MODAL -->
    <div class="modal fade" id="viewLetterheadModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fw-bold text-dark"><i class="fas fa-eye text-primary me-2"></i> Document
                        Preview</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0 bg-white" id="viewLetterheadContent"></div>
            </div>
        </div>
    </div>

    <!-- SEND EMAIL MODAL -->
    <div class="modal fade" id="sendEmailModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="fas fa-envelope text-primary me-2"></i> Send Letterhead via Email
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <form id="sendEmailForm" enctype="multipart/form-data">
                        <input type="hidden" id="email_letterhead_id" name="letterhead_id">

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Recipient Email (To) <span
                                    class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email_to" name="to_email"
                                placeholder="e.g. client@example.com" required>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold small text-muted">CC Email (Optional)</label>
                                <input type="email" class="form-control" id="email_cc" name="cc_email"
                                    placeholder="e.g. manager@example.com">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold small text-muted">BCC Email (Optional)</label>
                                <input type="email" class="form-control" id="email_bcc" name="bcc_email"
                                    placeholder="e.g. admin@example.com">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Message Body <span
                                    class="text-danger">*</span></label>
                            <textarea class="form-control" id="email_message" name="message" rows="4"
                                placeholder="Type your email message here..." required></textarea>
                        </div>

                        <div class="mb-3 p-3 bg-light rounded border">
                            <label class="form-label fw-bold text-dark mb-2">Attachment Options <span
                                    class="text-danger">*</span></label>
                            <div class="d-flex flex-column flex-sm-row gap-2 gap-sm-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="attachment_type"
                                        id="attachOnlyLh" value="only_lh" checked>
                                    <label class="form-check-label fw-bold" for="attachOnlyLh">
                                        <i class="fas fa-file-pdf text-danger me-1"></i> Letterhead Only
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="attachment_type"
                                        id="attachLhWithOther" value="lh_with_other">
                                    <label class="form-check-label fw-bold" for="attachLhWithOther">
                                        <i class="fas fa-paperclip text-primary me-1"></i> Letterhead with Other Files
                                    </label>
                                </div>
                            </div>

                            <div class="mt-3" id="otherFilesWrapper" style="display: none;">
                                <label class="form-label fw-bold small text-dark">Attach Additional Files (Max 5MB
                                    total)</label>
                                <input type="file" class="form-control" id="other_files" name="other_files[]"
                                    multiple>
                                <div class="form-text text-muted small">Allowed formats: PDF, DOC, DOCX, JPG, PNG (Max
                                    size: 5MB)</div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary px-4 fw-bold" id="btnSendEmailSubmit">
                                <i class="fas fa-paper-plane me-1"></i> Send Email
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @include('admin.partials.letterhead_template_modal')
@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.tiny.cloud/1/x34jz09l49eq4m2bh1dl4olj6a26dxjoly00pun0lmtla5pb/tinymce/8/tinymce.min.js"
        referrerpolicy="origin" crossorigin="anonymous"></script>

    <script>
        $(document).ready(function() {
            // === 1. SMART LOCAL STORAGE TOKEN & PORTAL SETUP ===
            let currentPath = window.location.pathname;
            let portalPrefix = currentPath.split('/')[1] || 'admin';
            let userToken = localStorage.getItem(currentPath.includes('/admin') ? 'admin_token' : (currentPath
                .includes('/employee') ? 'emp_token' : 'token')) || localStorage.getItem('token');

            if (!userToken) console.error("Auth Token missing!");

            $.ajaxSetup({
                headers: {
                    'Authorization': 'Bearer ' + userToken,
                    'Accept': 'application/json'
                }
            });

            let globalUserContext = null;
            let mode = 'add';
            let table;
            let allDirectoryRecords = [];

            window.openMasterTemplateModal = function() {
                $('#masterTemplateModal').modal('show');
            };

            // === 2. INITIALIZE CONTEXT & DROPDOWNS ===
            function initContext() {
                $.ajax({
                    url: '/api/v1/context',
                    type: 'GET',
                    success: function(context) {
                        globalUserContext = context;
                        loadCompaniesAndSetAccess(context);
                    }
                });
            }

            function loadCompaniesAndSetAccess(context) {
                $.ajax({
                    url: '/api/v1/get-active-companies',
                    type: 'GET',
                    success: function(res) {
                        let companies = res.data || [];
                        companies.forEach(comp => {
                            $('#company_id').append(
                                `<option value="${comp.id}">${comp.company_name}</option>`);
                        });

                        let isAdmin = context.is_god || context.is_director;

                        if (!isAdmin) {
                            if (context.company_id && !context.branch_id) {
                                $('#company_id').val(context.company_id).css('pointer-events', 'none')
                                    .prop('readonly', true);
                                loadBranches(context.company_id);
                            } else if (context.company_id && context.branch_id) {
                                $('#company_id').val(context.company_id).css('pointer-events', 'none')
                                    .prop('readonly', true);
                                loadBranches(context.company_id, function() {
                                    $('#branch_id').val(context.branch_id).css('pointer-events',
                                        'none').prop('readonly', true);
                                });
                            }
                        }

                        let perms = context.permissions || [];
                        let canAdd = isAdmin || (perms.length > 0 && (
                            perms.includes('letterhead_add_direct') ||
                            perms.includes('letterhead_add_request') ||
                            perms.includes('letterhead_dir_add_direct') ||
                            perms.includes('letterhead_dir_add_request')
                        ));

                        if (canAdd) {
                            $('#btnCreateLetterhead').show();
                            $('#btnManageTemplates').show();
                        }
                    }
                });
            }

            $('#company_id').on('change', function(e, selectedBranchId = null) {
                let compId = $(this).val();
                let branchDropdown = $('#branch_id');
                branchDropdown.empty();

                if (compId === 'global') {
                    branchDropdown.append('<option value="all">All Branches</option>').css('pointer-events',
                        'none').prop('readonly', true);
                } else if (compId) {
                    branchDropdown.css('pointer-events', 'auto').prop('readonly', false).append(
                        '<option value="">Head Office</option>');
                    loadBranches(compId, null, selectedBranchId);
                } else {
                    branchDropdown.css('pointer-events', 'auto').prop('readonly', false).append(
                        '<option value="">Head Office</option>');
                }
            });

            function loadBranches(companyId, callback = null, selectedBranchId = null) {
                if (!companyId || companyId === 'global') return;
                $.ajax({
                    url: `/api/v1/branches?company_id=${companyId}`,
                    type: 'GET',
                    success: function(res) {
                        (res.data || []).forEach(branch => {
                            $('#branch_id').append(
                                `<option value="${branch.id}">${branch.branch_name}</option>`
                            );
                        });
                        if (selectedBranchId) $('#branch_id').val(selectedBranchId);
                        if (callback) callback();
                    }
                });
            }

            initContext();

            // === 3. TINYMCE SETUP ===
            tinymce.init({
                selector: '#message_editor',
                height: 380,
                plugins: ['advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview', 'anchor',
                    'searchreplace', 'visualblocks', 'code', 'fullscreen', 'insertdatetime', 'media',
                    'table', 'help', 'wordcount'
                ],
                toolbar: 'undo redo | fontfamily fontsize | blocks | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | image table code help',
                font_family_formats: 'Arial=arial,helvetica,sans-serif; Courier New=courier new,courier; Times New Roman=times new roman,times; Verdana=verdana,geneva; Noto Sans Devanagari=Noto Sans Devanagari,sans-serif; Mangal=Mangal,sans-serif; Kokila=Kokila,sans-serif; Kruti Dev 010=Kruti Dev 010,sans-serif',
                font_size_formats: '8pt 10pt 12pt 14pt 16pt 18pt 24pt 36pt',
                paste_as_text: false,
                paste_data_images: true,
                images_upload_handler: (blobInfo) => new Promise((resolve, reject) => {
                    let formData = new FormData();
                    formData.append('file', blobInfo.blob(), blobInfo.filename());
                    $.ajax({
                        url: '/api/v1/letterheads/upload-image',
                        type: 'POST',
                        data: formData,
                        contentType: false,
                        processData: false,
                        success: res => resolve(res.location),
                        error: () => reject('Image upload failed.')
                    });
                })
            });

            // === 4. DATATABLE (DIRECTORY VIEW) ===
            table = $('#lhTable').DataTable({
                language: {
                    infoFiltered: ""
                },
                ajax: {
                    url: '/api/v1/letterheads',
                    dataSrc: function(json) {
                        allDirectoryRecords = json.data || [];
                        renderMobileCards(allDirectoryRecords);
                        return allDirectoryRecords;
                    }
                },
                dom: '<"row mb-3"<"col-md-6"B><"col-md-6"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>',
                buttons: [{
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel me-1"></i> Export',
                    className: 'btn btn-success btn-sm shadow-sm secured-item',
                    attr: {
                        'data-permission': 'letterhead_dir_export'
                    }
                }],
                order: [],
                columns: [{
                        data: 'id',
                        orderable: false,
                        className: 'text-center',
                        render: d =>
                            `<input type="checkbox" class="desktop-checkbox form-check-input" value="${d}">`
                    },
                    {
                        data: 'ref_no',
                        render: d => `<span class="fw-bold text-primary">${d}</span>`
                    },
                    {
                        data: 'letter_date'
                    },
                    {
                        data: 'assigned_display',
                        render: function(data, type, row) {
                            let label = row.assigned_display || row.emp_code || '-';
                            return `<span class="fw-medium text-dark">${label}</span>`;
                        }
                    },
                    {
                        data: 'status',
                        render: d => {
                            if (d === 'active')
                                return `<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Active</span>`;
                            if (d === 'pending')
                                return `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">Pending</span>`;
                            return `<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">Inactive</span>`;
                        }
                    },
                    {
                        data: null,
                        className: 'text-end text-nowrap',
                        render: function(row) {
                            let btns =
                                `<button class="btn btn-sm btn-light text-primary action-icon-btn me-1 view-btn secured-item" data-permission="letterhead_view" data-id="${row.id}" title="View Document"><i class="fas fa-eye"></i></button>`;
                            btns +=
                                `<button class="btn btn-sm btn-light text-primary action-icon-btn me-1 edit-btn secured-item" data-permission="letterhead_edit" data-id="${row.id}" title="Edit"><i class="fas fa-edit"></i></button>`;
                            btns +=
                                `<button class="btn btn-sm btn-light text-warning action-icon-btn me-1 upload-btn secured-item" data-permission="letterhead_edit" data-id="${row.id}" title="Upload Signed Copy"><i class="fas fa-cloud-upload-alt"></i></button>`;
                            btns +=
                                `<button class="btn btn-sm btn-light text-info action-icon-btn me-1 send-btn secured-item" data-permission="letterhead_send" data-id="${row.id}" title="Send Notice"><i class="fas fa-paper-plane"></i></button>`;
                            btns +=
                                `<button class="btn btn-sm btn-light text-success action-icon-btn me-1 whatsapp-btn secured-item" data-permission="letterhead_view" data-id="${row.id}" title="Send on WhatsApp"><i class="fab fa-whatsapp"></i></button>`;
                            btns +=
                                `<button class="btn btn-sm btn-light text-success action-icon-btn me-1 print-btn secured-item" data-permission="letterhead_print" data-id="${row.id}" title="Print"><i class="fas fa-print"></i></button>`;
                            btns +=
                                `<button class="btn btn-sm btn-light text-info action-icon-btn me-1 email-btn secured-item" data-permission="letterhead_view" data-id="${row.id}" title="Send Email"><i class="fas fa-envelope"></i></button>`;
                            btns +=
                                `<button class="btn btn-sm btn-light text-danger action-icon-btn me-1 delete-btn secured-item" data-permission="letterhead_delete" data-id="${row.id}" title="Delete"><i class="fas fa-trash-alt"></i></button>`;

                            if (row.status === 'pending') {
                                btns +=
                                    `<button class="btn btn-sm btn-success action-icon-btn me-1 approve-btn secured-item" data-permission="letterhead_appr" data-id="${row.id}" title="Approve"><i class="fas fa-check-circle"></i></button>`;
                                btns +=
                                    `<button class="btn btn-sm btn-danger action-icon-btn me-1 reject-btn secured-item" data-permission="letterhead_rej" data-id="${row.id}" title="Reject"><i class="fas fa-times-circle"></i></button>`;
                            }
                            return btns;
                        }
                    }
                ],
                drawCallback: function() {
                    handleCheckboxLogic();
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();
                }
            });

            // === 5. MOBILE CARDS & LIVE SEARCH ===
            function renderMobileCards(data) {
                let html = '';
                data.forEach(item => {
                    let stBadge = item.status === 'active' ?
                        'bg-success-subtle text-success border border-success-subtle' :
                        (item.status === 'pending' ?
                            'bg-warning-subtle text-warning-emphasis border border-warning-subtle' :
                            'bg-danger-subtle text-danger border border-danger-subtle');

                    let approveBtns = '';
                    if (item.status === 'pending') {
                        approveBtns = `
                            <button class="btn btn-sm btn-success approve-btn secured-item" data-permission="letterhead_appr" data-id="${item.id}" title="Approve"><i class="fas fa-check-circle"></i></button>
                            <button class="btn btn-sm btn-danger reject-btn secured-item" data-permission="letterhead_rej" data-id="${item.id}" title="Reject"><i class="fas fa-times-circle"></i></button>
                        `;
                    }

                    html += `
                        <div class="mobile-item lh-card" data-id="${item.id}">
                            <div class="position-absolute top-0 end-0 p-3">
                                <input type="checkbox" class="mobile-checkbox form-check-input" value="${item.id}" style="width: 18px; height: 18px;">
                            </div>
                            <div class="pe-4 mb-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <span class="fw-bold text-primary" style="font-size: 14px;">${item.ref_no}</span>
                                    <span class="badge ${stBadge}">${item.status.toUpperCase()}</span>
                                </div>
                                <small class="text-muted"><i class="far fa-calendar-alt me-1"></i>${item.letter_date}</small>
                            </div>
                            <div class="small text-dark mb-3">
                                <span class="text-muted">Assigned:</span> <strong>${item.assigned_display || item.emp_code || '-'}</strong>
                            </div>
                            <div class="pt-2 border-top mobile-actions-grid">
                                <button class="btn btn-sm btn-light text-primary border view-btn secured-item" data-permission="letterhead_view" data-id="${item.id}" title="View"><i class="fas fa-eye"></i></button>
                                <button class="btn btn-sm btn-light text-primary border edit-btn secured-item" data-permission="letterhead_edit" data-id="${item.id}" title="Edit"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-sm btn-light text-warning border upload-btn secured-item" data-permission="letterhead_edit" data-id="${item.id}" title="Upload Signed Copy"><i class="fas fa-cloud-upload-alt"></i></button>
                                <button class="btn btn-sm btn-light text-success border print-btn secured-item" data-permission="letterhead_print" data-id="${item.id}" title="Print"><i class="fas fa-print"></i></button>
                                <button class="btn btn-sm btn-light text-info border send-btn secured-item" data-permission="letterhead_send" data-id="${item.id}" title="Send Notice"><i class="fas fa-paper-plane"></i></button>
                                <button class="btn btn-sm btn-light text-success border whatsapp-btn secured-item" data-permission="letterhead_view" data-id="${item.id}" title="WhatsApp"><i class="fab fa-whatsapp"></i></button>
                                <button class="btn btn-sm btn-light text-info border email-btn secured-item" data-permission="letterhead_view" data-id="${item.id}" title="Email"><i class="fas fa-envelope"></i></button>
                                <button class="btn btn-sm btn-light text-danger border delete-btn secured-item" data-permission="letterhead_delete" data-id="${item.id}" title="Delete"><i class="fas fa-trash-alt"></i></button>
                                ${approveBtns}
                            </div>
                        </div>`;
                });

                $('#mobileCardsContainer').html(html ||
                    '<div class="text-center text-muted py-5 bg-white rounded-4 border">No Letterheads found.</div>'
                    );
                handleCheckboxLogic();
                if (typeof window.applyPermissions === 'function') window.applyPermissions();
            }

            // Live Mobile Search Filter
            $('#mobileSearch').on('input', function() {
                let term = $(this).val().toLowerCase().trim();
                if (!term) {
                    renderMobileCards(allDirectoryRecords);
                    return;
                }
                let filtered = allDirectoryRecords.filter(item =>
                    (item.ref_no || '').toLowerCase().includes(term) ||
                    (item.assigned_display || item.emp_code || '').toLowerCase().includes(term) ||
                    (item.letter_date || '').toLowerCase().includes(term) ||
                    (item.subject || '').toLowerCase().includes(term)
                );
                renderMobileCards(filtered);
            });

            // === 6. UNIFIED BULK SELECTION (DESKTOP + MOBILE SYNC) & BULK PRINT ===
            function getActiveCheckboxSelector() {
                return window.innerWidth < 768 ? '.mobile-checkbox' : '.desktop-checkbox';
            }

            function getSelectedIds() {
                let selector = getActiveCheckboxSelector();
                return $(`${selector}:checked`).map(function() {
                    return $(this).val();
                }).get();
            }

            function handleCheckboxLogic() {
                let selector = getActiveCheckboxSelector();
                let totalBoxes = $(selector).length;
                let checkedCount = $(`${selector}:checked`).length;

                $('#selectedCount').text(checkedCount);

                // Highlight selected mobile cards
                $('.mobile-item').removeClass('selected-card');
                $('.mobile-checkbox:checked').each(function() {
                    $(this).closest('.mobile-item').addClass('selected-card');
                });

                if (checkedCount > 0) {
                    $('#bulkActionBar').addClass('show');
                    $('#selectAllFloatingText').text(checkedCount === totalBoxes ? 'Deselect All' : 'Select All');
                } else {
                    $('#bulkActionBar').removeClass('show');
                    $('#selectAllMaster').prop('checked', false);
                    $('#selectAllFloatingText').text('Select All');
                }
            }

            $(document).on('change', '.desktop-checkbox, .mobile-checkbox', function() {
                let val = $(this).val();
                let isChecked = this.checked;
                // Sync desktop & mobile checkboxes for same ID
                $(`.desktop-checkbox[value="${val}"], .mobile-checkbox[value="${val}"]`).prop('checked',
                    isChecked);
                handleCheckboxLogic();
            });

            $('#selectAllMaster').on('change', function() {
                $('.desktop-checkbox, .mobile-checkbox').prop('checked', this.checked);
                handleCheckboxLogic();
            });

            $('#btnSelectAllFloating').on('click', function() {
                let selector = getActiveCheckboxSelector();
                let allChecked = $(`${selector}:checked`).length === $(selector).length && $(selector)
                    .length > 0;
                $('.desktop-checkbox, .mobile-checkbox').prop('checked', !allChecked);
                $('#selectAllMaster').prop('checked', !allChecked);
                handleCheckboxLogic();
            });

            // 🔥 BULK PRINT SELECTED LETTERHEADS 🔥
            $('#btnBulkPrint').on('click', function() {
                let ids = getSelectedIds();
                if (ids.length === 0) {
                    Swal.fire('Warning', 'Please select at least one letterhead to print.', 'warning');
                    return;
                }

                $('#printModalTitle').html(
                    `<i class="fas fa-print me-2 text-success"></i> Bulk Print Preview (${ids.length} Letterheads)`
                );
                $('#printFrame').attr('src',
                `/${portalPrefix}/letterheads/print-bulk?ids=${ids.join(',')}`);
                $('#printModal').modal('show');
            });

            // BULK DELETE
            $('#btnBulkDelete').on('click', function() {
                let ids = getSelectedIds();
                if (ids.length === 0) return;

                Swal.fire({
                    title: `Delete ${ids.length} Letterheads?`,
                    text: 'This action cannot be undone!',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, Delete'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('/api/v1/letterheads/bulk-delete', {
                            ids: ids
                        }, function(res) {
                            Swal.fire('Deleted!', res.message, 'success');
                            table.ajax.reload(null, false);
                            $('#bulkActionBar').removeClass('show');
                        }).fail(() => Swal.fire('Error', 'Error deleting records.', 'error'));
                    }
                });
            });

            // === 7. MODAL LOGIC & ENTITY SEARCH ===
            window.openModal = function(type, id = null) {
                mode = type;
                $('#lhForm')[0].reset();
                $('#select_master_template').val('');
                $('#dynamicPlaceholdersBox').hide();
                $('#dynamicPlaceholderFields').empty();
                $('#ref_no').prop('readonly', false);
                if (tinymce.get('message_editor')) tinymce.get('message_editor').setContent('');
                $('#modalTitle').text(type === 'add' ? 'Create Letterhead' : 'Edit Letterhead');

                if (type === 'add') {
                    $.get('/api/v1/letterheads/next-ref', res => {
                        if (res.status === 'success') $('#ref_no').val(res.next_ref_no);
                    });
                }

                if (type === 'edit') {
                    $.get(`/api/v1/letterheads/${id}`, res => {
                        let d = res.data;
                        $('#edit_id').val(d.id);
                        $('#ref_no').val(d.ref_no).prop('readonly', true);
                        let cId = d.company_id || 'global';
                        $('#company_id').val(cId);
                        $('#company_id').trigger('change', [d.branch_id || (cId === 'global' ? 'all' :
                            '')]);
                        $('#f_year').val(d.ref_year);
                        $('#f_date').val(d.letter_date);
                        $('#f_emp').val(d.emp_code);
                        $('#f_sub').val(d.subject);
                        if (tinymce.get('message_editor')) tinymce.get('message_editor').setContent(d
                            .message || '');
                    });
                }
                $('#lhModal').modal('show');
            };

            $('#f_emp').on('keyup', function() {
                let q = $(this).val();
                let defaultOptions = `
                    <option value="All Employees">All Employees</option>
                    <option value="All Members">All Members</option>
                    <option value="All Directors">All Directors</option>
                    <option value="All CEOs">All CEOs</option>
                    <option value="Manual">Manual</option>
                `;

                if (q.length < 3) {
                    $('#staffList').html(defaultOptions);
                    return;
                }

                let skipWords = ['all employees', 'all members', 'all directors', 'all ceos', 'manual'];
                if (skipWords.includes(q.toLowerCase())) return;

                $.ajax({
                    url: '/api/v1/letterheads/search-entities?q=' + encodeURIComponent(q),
                    type: 'GET',
                    success: function(res) {
                        let opts = defaultOptions;
                        res.forEach(i => opts += `<option value="${i.id}">${i.text}</option>`);
                        $('#staffList').html(opts);
                    }
                });
            });

            // === 8. CRUD ACTIONS ===
            $(document).on('click', '.edit-btn', function() {
                openModal('edit', $(this).data('id'));
            });

            $('#lhForm').submit(function(e) {
                e.preventDefault();
                if (tinymce.get('message_editor')) tinymce.triggerSave();

                let id = $('#edit_id').val();
                if (mode === 'edit' && !id) {
                    Swal.fire('Warning', 'Record ID missing, please reopen Edit modal.', 'warning');
                    return;
                }

                let url = mode === 'add' ? '/api/v1/letterheads' : `/api/v1/letterheads/${id}`;
                let formData = $(this).serialize();
                if (mode === 'edit') formData += '&_method=PUT';

                let btn = $('#saveBtn');
                btn.prop('disabled', true).text('Saving...');

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    success: res => {
                        Swal.fire('Saved!', res.message, 'success');
                        $('#lhModal').modal('hide');
                        table.ajax.reload(null, false);
                    },
                    error: err => Swal.fire('Error', err.responseJSON?.message || 'Error occurred.',
                        'error'),
                    complete: () => btn.prop('disabled', false).text('Save Letterhead')
                });
            });

            $(document).on('click', '.delete-btn', function() {
                let id = $(this).data('id');
                Swal.fire({
                    title: 'Delete this Letterhead?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, Delete'
                }).then((r) => {
                    if (r.isConfirmed) {
                        $.ajax({
                            url: `/api/v1/letterheads/${id}`,
                            type: 'DELETE',
                            success: () => table.ajax.reload(null, false)
                        });
                    }
                });
            });

            $(document).on('click', '.print-btn', function() {
                $('#printModalTitle').html(
                '<i class="fas fa-file-pdf me-2 text-danger"></i> Print Preview');
                $('#printFrame').attr('src', `/${portalPrefix}/letterheads/print/${$(this).data('id')}`);
                $('#printModal').modal('show');
            });

            $(document).on('click', '.approve-btn', function() {
                $.post(`/api/v1/letterheads/${$(this).data('id')}/approve`, res => {
                    Swal.fire('Approved!', res.message, 'success');
                    table.ajax.reload(null, false);
                });
            });

            $(document).on('click', '.reject-btn', function() {
                $.post(`/api/v1/letterheads/${$(this).data('id')}/reject`, res => {
                    Swal.fire('Rejected!', res.message, 'info');
                    table.ajax.reload(null, false);
                });
            });

            // === UPLOAD SIGNED COPY ===
            $(document).on('click', '.upload-btn', function(e) {
                e.preventDefault();
                $('#uploadLetterheadId').val($(this).data('id'));
                $('#signedFileInput').click();
            });

            $('#signedFileInput').on('change', function() {
                let file = this.files[0];
                if (!file) return;

                if (file.size > 512000) {
                    Swal.fire('File Too Large', 'Please select a file smaller than 500KB.', 'warning');
                    this.value = '';
                    return;
                }

                let id = $('#uploadLetterheadId').val();
                let formData = new FormData();
                formData.append('signed_file', file);

                Swal.fire({
                    title: 'Uploading...',
                    text: 'Please wait',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: `/api/v1/letterheads/${id}/upload-signed`,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        Swal.fire('Uploaded!', res.message, 'success');
                        if (typeof table !== 'undefined') table.ajax.reload(null, false);
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON?.message ||
                            'Failed to upload file.', 'error');
                    },
                    complete: () => $('#signedFileInput').val('')
                });
            });

            // === SEND TO NOTICE BOARD ===
            function handleSend(ids, isBulk = false) {
                Swal.fire({
                    title: `<i class="fas fa-paper-plane text-info"></i> Send ${isBulk ? ids.length + ' Notices' : 'Notice'}`,
                    html: `
                        <p class="text-muted small mb-3">Choose how you want this to appear on the Notice Board.</p>
                        <div class="text-start mb-3 border p-3 rounded bg-light">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="requireReplyCheck" checked>
                                <label class="form-check-label fw-bold text-dark" for="requireReplyCheck">Require Reply / Acknowledgment</label>
                            </div>
                        </div>
                    `,
                    showDenyButton: true,
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-file-code"></i> Send Digital HTML',
                    denyButtonText: '<i class="fas fa-file-signature"></i> Send Uploaded Copy',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#10b981',
                    denyButtonColor: '#f59e0b',
                }).then((result) => {
                    let sendType = result.isConfirmed ? 'digital' : (result.isDenied ? 'uploaded' : null);
                    if (sendType) {
                        let requiresReply = document.getElementById('requireReplyCheck').checked ? 1 : 0;
                        Swal.fire({
                            title: 'Sending...',
                            text: 'Dispatching notices',
                            allowOutsideClick: false,
                            didOpen: () => Swal.showLoading()
                        });

                        $.ajax({
                            url: '/api/v1/letterheads/send',
                            type: 'POST',
                            data: {
                                ids: ids,
                                requires_reply: requiresReply,
                                send_type: sendType
                            },
                            success: function(res) {
                                Swal.fire('Sent!', res.message, 'success');
                                if (typeof table !== 'undefined') table.ajax.reload(null,
                                false);
                                $('#bulkActionBar').removeClass('show');
                                $('#selectAllMaster').prop('checked', false);
                            },
                            error: function(err) {
                                Swal.fire('Error', err.responseJSON?.message ||
                                    'Error sending notices.', 'error');
                            }
                        });
                    }
                });
            }

            $(document).off('click', '.send-btn').on('click', '.send-btn', function(e) {
                e.preventDefault();
                handleSend([$(this).data('id')], false);
            });

            $(document).off('click', '#btnBulkSend').on('click', '#btnBulkSend', function(e) {
                e.preventDefault();
                let ids = getSelectedIds();
                if (ids.length === 0) {
                    Swal.fire('Warning', 'Please select at least one letterhead.', 'warning');
                    return;
                }
                handleSend(ids, true);
            });

            // === VIEW LETTERHEAD ===
            $(document).on('click', '.view-btn', function(e) {
                e.preventDefault();
                let id = $(this).data('id');
                let btn = $(this);
                let originalHtml = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

                $.ajax({
                    url: `/api/v1/letterheads/${id}`,
                    type: 'GET',
                    success: function(res) {
                        if (res.status === 'success') {
                            let lh = res.data;
                            if (lh.signed_file_path) {
                                let ext = lh.signed_file_path.split('.').pop().toLowerCase();
                                if (ext === 'pdf') {
                                    $('#viewLetterheadContent').html(
                                        `<iframe src="/${lh.signed_file_path}" style="width: 100%; height: 75vh; border: none;"></iframe>`
                                    );
                                } else {
                                    $('#viewLetterheadContent').html(
                                        `<div class="text-center p-4"><img src="/${lh.signed_file_path}" class="img-fluid rounded border shadow-sm"></div>`
                                    );
                                }
                            } else {
                                let printUrl = `/${portalPrefix}/letterheads/print/${id}`;
                                $('#viewLetterheadContent').html(
                                    `<iframe src="${printUrl}" style="width: 100%; height: 75vh; border: none; background: #fff;"></iframe>`
                                );
                            }
                            $('#viewLetterheadModal').modal('show');
                        }
                    },
                    error: function() {
                        Swal.fire('Error', 'Failed to fetch letterhead details.', 'error');
                    },
                    complete: function() {
                        btn.html(originalHtml).prop('disabled', false);
                    }
                });
            });

            // === WHATSAPP SHARE ===
            $(document).off('click', '.whatsapp-btn').on('click', '.whatsapp-btn', function(e) {
                e.preventDefault();
                let id = $(this).data('id');
                let btn = $(this);
                let originalHtml = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

                Swal.fire({
                    title: 'Preparing PDF & WhatsApp...',
                    text: 'Generating letterhead PDF, please wait...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: `/api/v1/letterheads/${id}/prepare-whatsapp`,
                    type: 'GET',
                    success: function(res) {
                        Swal.close();
                        if (res.status === 'success') {
                            let phone = res.phone || '';
                            let msgText =
                                `Namaste ${res.name},\n\nAapka Official Letterhead (*${res.subject}* | Ref: *${res.ref_no}*) ready hai.\n\n📄 *Download PDF:* ${res.pdf_url}`;

                            if (phone.length >= 10) {
                                openWhatsAppWindow(phone, msgText);
                            } else {
                                Swal.fire({
                                    title: 'Enter WhatsApp Number',
                                    input: 'text',
                                    inputLabel: 'Mobile number not found in record. Enter 10-digit WhatsApp number:',
                                    inputPlaceholder: 'e.g. 9876543210',
                                    showCancelButton: true,
                                    confirmButtonText: '<i class="fab fa-whatsapp"></i> Open WhatsApp',
                                    confirmButtonColor: '#25D366',
                                    inputValidator: (value) => {
                                        let clean = (value || '').replace(/[^0-9]/g,
                                            '');
                                        if (clean.length < 10)
                                            return 'Please enter a valid 10-digit mobile number!';
                                    }
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        let clean = result.value.replace(/[^0-9]/g, '');
                                        if (clean.length === 10) clean = '91' + clean;
                                        openWhatsAppWindow(clean, msgText);
                                    }
                                });
                            }
                        }
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON?.message ||
                            'Failed to prepare WhatsApp PDF.', 'error');
                    },
                    complete: function() {
                        btn.html(originalHtml).prop('disabled', false);
                    }
                });
            });

            function openWhatsAppWindow(phone, text) {
                let encodedText = encodeURIComponent(text);
                let isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
                let waUrl = isMobile ?
                    `https://api.whatsapp.com/send?phone=${phone}&text=${encodedText}` :
                    `https://web.whatsapp.com/send?phone=${phone}&text=${encodedText}`;

                let win = window.open(waUrl, '_blank');
                if (!win || win.closed || typeof win.closed == 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'PDF Ready for WhatsApp!',
                        html: `<p class="small text-muted">Browser blocked auto-popup. Click below to open WhatsApp Web:</p>
                               <a href="${waUrl}" target="_blank" class="btn btn-success fw-bold px-4" onclick="Swal.close()">
                                   <i class="fab fa-whatsapp me-1"></i> Open WhatsApp Chat
                               </a>`,
                        showConfirmButton: false,
                        showCloseButton: true
                    });
                }
            }

            // === EMAIL MODAL ===
            $(document).on('click', '.email-btn', function(e) {
                e.preventDefault();
                let id = $(this).data('id');
                let form = $('#sendEmailForm')[0];
                if (form) form.reset();

                $('#email_letterhead_id').val(id);
                $('#otherFilesWrapper').hide();
                $('#sendEmailModal').modal('show');
            });

            $('input[name="attachment_type"]').on('change', function() {
                if ($(this).val() === 'lh_with_other') {
                    $('#otherFilesWrapper').slideDown(200);
                } else {
                    $('#otherFilesWrapper').slideUp(200);
                    $('#other_files').val('');
                }
            });

            $('#other_files').on('change', function() {
                let totalSize = 0;
                for (let i = 0; i < this.files.length; i++) {
                    totalSize += this.files[i].size;
                }
                if (totalSize > 5 * 1024 * 1024) {
                    Swal.fire('File Size Limit Exceeded', 'Total attachment size must be less than 5MB.',
                        'warning');
                    this.value = '';
                }
            });

            $('#sendEmailForm').on('submit', function(e) {
                e.preventDefault();
                let formData = new FormData(this);
                let btn = $('#btnSendEmailSubmit');
                let originalText = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin me-1"></i> Sending...').prop('disabled', true);

                $.ajax({
                    url: '/api/v1/letterheads/send-email',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Email Sent!',
                            text: res.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                        $('#sendEmailModal').modal('hide');
                    },
                    error: function(err) {
                        Swal.fire('Sending Failed', err.responseJSON?.message ||
                            'Something went wrong.', 'error');
                    },
                    complete: function() {
                        btn.html(originalText).prop('disabled', false);
                    }
                });
            });
        });
    </script>
@endpush
