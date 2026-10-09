@extends('layout.app')

@section('content')
    <!-- SheetJS for Excel Import -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

    <style>
        .lead-card {
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            transition: all 0.3s ease-in-out;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.04);
            background-color: #ffffff;
            position: relative;
        }

        .lead-card:hover {
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.12);
            transform: translateY(-4px);
            border-color: #c9d6ea;
        }

        .status-badge {
            font-size: 11px;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 700;
            letter-spacing: 0.3px;
        }

        .modal-custom-bg {
            background-color: #f8f9fa;
        }

        .form-control,
        .form-select {
            border-radius: 8px;
            border-color: #ced4da;
            box-shadow: none !important;
            padding: 0.5rem 0.75rem;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.15) !important;
        }

        /* Timeline History Box */
        .history-timeline {
            max-height: 250px;
            overflow-y: auto;
            border-radius: 10px;
            background: #fff;
            padding: 12px;
            border: 1px solid #e9ecef;
        }

        .history-item {
            border-left: 4px solid #0d6efd;
            background-color: #f8f9fa;
            padding: 10px 14px;
            margin-bottom: 10px;
            border-radius: 0 8px 8px 0;
            transition: all 0.2s;
        }

        .history-item:hover {
            background-color: #f1f5f9;
        }

        /* Custom Scrollbar for Timeline */
        .history-timeline::-webkit-scrollbar {
            width: 6px;
        }

        .history-timeline::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
    </style>

    <div class="container-fluid p-0">
        <!-- 1. TOP ACTION BAR -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <h4 class="fw-bold mb-1 text-dark"><i class="fas fa-headset text-primary me-2"></i> My Calling Portal</h4>
                <small class="text-muted">Manage your daily follow-ups and fresh leads.</small>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="interested-customers/import-template"
                    class="btn btn-info text-white shadow-sm fw-bold rounded-pill px-3">
                    <i class="fas fa-download me-1"></i> Template
                </a>
                <button type="button" class="btn btn-success shadow-sm fw-bold rounded-pill px-3" id="openImportModalBtn">
                    <i class="fas fa-file-import me-1"></i> Upload Excel
                </button>
                <button type="button" class="btn btn-primary shadow-sm fw-bold rounded-pill px-4"
                    onclick="openLeadModal('add')">
                    <i class="fas fa-plus me-1"></i> Add Lead
                </button>
            </div>
        </div>

        <!-- 2. FILTER BAR -->
        <div class="card border-0 shadow-sm mb-4 rounded-4">
            <div class="card-body p-3 p-md-4">
                <form id="filterForm" class="row g-3 align-items-end">
                    <div class="col-12 col-sm-6 col-md-2">
                        <label class="small fw-bold text-muted mb-1">Mobile</label>
                        <input type="text" id="filterMobile" class="form-control form-control-sm"
                            placeholder="Number...">
                    </div>
                    <div class="col-12 col-sm-6 col-md-2">
                        <label class="small fw-bold text-muted mb-1">Name</label>
                        <input type="text" id="filterName" class="form-control form-control-sm"
                            placeholder="Search Name...">
                    </div>
                    <div class="col-12 col-sm-6 col-md-2">
                        <label class="small fw-bold text-muted mb-1">Date</label>
                        <input type="date" id="filterDate" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 col-sm-6 col-md-2">
                        <label class="small fw-bold text-muted mb-1">Status</label>
                        <select id="filterStatus" class="form-select form-select-sm">
                            <option value="">-- All Status --</option>
                           <option value="Pending">22. Pending status</option>
                                <option value="Connected">1. Connected Call</option>
                                <option value="Interested">2. Interested Call</option>
                                <option value="Not Interested">3. Not Interested Call</option>
                                <option value="Not Answering Call">4. Not Answering Call</option>
                                <option value="Not Reachable">5. Not Reachable call</option>
                                <option value="Number Doesn't Exists call">6. Number Doesn't Exists call</option>
                                <option value="Site visit Scheduled">7. Site visit Scheduled Call</option>
                                <option value="Site Visit Done Call">8. Site Visit Done Call</option>
                                <option value="Booking Done">9. Booking Done</option>
                                <option value="Lost Lead">10. Lost Lead</option>
                                <option value="Booking Confirm">11. Booking Confirm</option>
                                <option value="Follow Up">12. FollowUp Required</option>
                                <option value="Registry Completed">13. Registry Completed</option>
                                <option value="On Hold">14. On Hold</option>
                                <option value="Highly Interested">15. Highly Interested</option>
                                <option value="Call Back Requested">16. Call Back Requested</option>
                                <option value="Busy">17. Busy</option>
                                <option value="Switched Off">18. Switched Off</option>
                                <option value="DND/Call Rejected">19. DND/Call Rejected</option>
                                <option value="Price Discussion">20. Price Discussion</option>
                                <option value="Incoming Call Not Available">23. Incoming Call Not Available</option>
                        </select>
                    </div>
                     
                    <div class="col-12 col-sm-8 col-md-2">
                        <label class="small fw-bold text-muted mb-1">Address/City</label>
                        <input type="text" id="filterAddress" class="form-control form-control-sm"
                            placeholder="Search Address...">
                    </div>
                    <div class="col-6 col-sm-2 col-md-1">
                        <button type="submit" class="btn btn-dark btn-sm w-100 fw-bold shadow-sm"><i
                                class="fas fa-search"></i></button>
                    </div>
                    <div class="col-6 col-sm-2 col-md-1">
                        <button type="button" class="btn btn-light border btn-sm w-100 text-danger fw-bold shadow-sm"
                            id="resetFilterBtn"><i class="fas fa-times"></i></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 3. LEADS DATA SECTION -->
        <div class="row" id="leadsContainer">
            <div class="col-12 text-center py-5">
                <i class="fas fa-spinner fa-spin fa-3x text-muted mb-3"></i>
                <p class="text-muted fw-bold">Loading your leads...</p>
            </div>
        </div>

        <div class="text-center mb-5 d-none" id="loadMoreContainer">
            <button class="btn btn-outline-primary rounded-pill px-5 py-2 fw-bold shadow-sm" id="loadMoreBtn">
                Load More Leads <i class="fas fa-arrow-down ms-1"></i>
            </button>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MODAL 1: ADD / EDIT LEAD  -->
    <!-- ========================================== -->
    <div class="modal fade" id="leadModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-light border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark" id="leadModalTitle">Add New Lead</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 p-md-5 modal-custom-bg">
                    <form id="leadForm" class="row g-4">
                        <input type="hidden" id="edit_id">

                        <!-- 🔥 1. COMPANY & BRANCH UI (Admin vs Member) 🔥 -->
                        <div class="col-md-6">
                            <label class="small fw-bold text-muted mb-1">Assigned Company <span
                                    class="text-danger">*</span></label>
                            <!-- Locked View (For Members) -->
                            <input type="text" id="l_company_disp"
                                class="form-control bg-light border-secondary d-none fw-bold" readonly>
                            <!-- Unlocked View (For Admins) -->
                            <select id="l_company_select" name="company_id"
                                class="form-select border-primary bg-white shadow-sm d-none">
                                <option value="">-- Select Company --</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold text-primary mb-1">Select Branch <span
                                    class="text-danger">*</span></label>
                            <select id="l_branch_select" name="branch_id"
                                class="form-select border-primary bg-white shadow-sm" required>
                                <option value="">-- Select Branch --</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <hr class="my-0 text-muted" style="opacity: 0.1;">
                        </div>

                        <!-- Basic Details -->
                        <div class="col-md-4">
                            <label class="small fw-bold text-dark mb-1">Customer Name <span
                                    class="text-danger">*</span></label>
                            <input type="text" id="l_name" name="cust_name" class="form-control shadow-sm"
                                required placeholder="Enter full name">
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-dark mb-1">Entry Date</label>
                            <input type="date" id="l_entry_date" name="entry_date" class="form-control shadow-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-dark mb-1">Mobile Number <span
                                    class="text-danger">*</span></label>
                            <input type="text" id="l_mob" name="mobile" class="form-control shadow-sm"
                                maxlength="10" required placeholder="10-digit number">
                            <small id="mobileError" class="text-danger fw-bold d-none mt-1 d-block"><i
                                    class="fas fa-exclamation-triangle me-1"></i>This number already exists!</small>
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-dark mb-1">WhatsApp No.</label>
                            <input type="text" id="l_alt" name="alternate_no" class="form-control shadow-sm"
                                maxlength="10" placeholder="10-digit number">
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-dark mb-1">Email ID</label>
                            <input type="email" id="l_email" name="email" class="form-control shadow-sm"
                                placeholder="example@mail.com">
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-dark mb-1">Full Address / City</label>
                            <input type="text" id="l_addr" name="address" class="form-control shadow-sm"
                                placeholder="City or Full Address...">
                        </div>

                        <div class="col-12">
                            <hr class="my-0 text-muted" style="opacity: 0.1;">
                        </div>

                        <!-- 🔥 2. PROJECT AND PHASE CASCADING 🔥 -->
                        <div class="col-md-4">
                            <label class="small fw-bold text-primary mb-1">Select Project <span
                                    class="text-danger">*</span></label>
                            <select id="l_project" name="project_id"
                                class="form-select border-primary bg-white shadow-sm" required>
                                <option value="">-- Load Projects --</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-primary mb-1">Required For (Phase) <span
                                    class="text-danger">*</span></label>
                            <select id="l_req" name="required_for"
                                class="form-select border-primary bg-white shadow-sm" required>
                                <option value="">-- Select Phase --</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-primary mb-1">Lead Probability (0-10)</label>
                            <div class="input-group shadow-sm">
                                <input type="number" id="l_prob" name="probability"
                                    class="form-control border-primary bg-white" placeholder="0-10" min="0"
                                    max="10">
                                <span class="input-group-text bg-primary text-white border-primary"><i
                                        class="fas fa-fire"></i></span>
                            </div>
                        </div>

                        <div class="col-12">
                            <hr class="my-0 text-muted" style="opacity: 0.1;">
                        </div>

                        <!-- Status & Followup -->
                        <div class="col-md-4">
                            <label class="small fw-bold text-dark mb-1">Current Status <span
                                    class="text-danger">*</span></label>
                            <select id="l_status" name="status" class="form-select border-primary" required>
                                <option value="Pending">22. Pending status</option>
                                <option value="Connected">1. Connected Call</option>
                                <option value="Interested">2. Interested Call</option>
                                <option value="Not Interested">3. Not Interested Call</option>
                                <option value="Not Answering Call">4. Not Answering Call</option>
                                <option value="Not Reachable">5. Not Reachable call</option>
                                <option value="Number Doesn't Exists call">6. Number Doesn't Exists call</option>
                                <option value="Site visit Scheduled">7. Site visit Scheduled Call</option>
                                <option value="Site Visit Done Call">8. Site Visit Done Call</option>
                                <option value="Booking Done">9. Booking Done</option>
                                <option value="Lost Lead">10. Lost Lead</option>
                                <option value="Booking Confirm">11. Booking Confirm</option>
                                <option value="Follow Up">12. FollowUp Required</option>
                                <option value="Registry Completed">13. Registry Completed</option>
                                <option value="On Hold">14. On Hold</option>
                                <option value="Highly Interested">15. Highly Interested</option>
                                <option value="Call Back Requested">16. Call Back Requested</option>
                                <option value="Busy">17. Busy</option>
                                <option value="Switched Off">18. Switched Off</option>
                                <option value="DND/Call Rejected">19. DND/Call Rejected</option>
                                <option value="Price Discussion">20. Price Discussion</option>
                                <option value="Incoming Call Not Available">23. Incoming Call Not Available</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-dark mb-1">Next Follow-up Date</label>
                            <input type="date" id="l_fdate" name="followup_date"
                                class="form-control border-info shadow-sm fw-bold text-primary">
                        </div>

                        <!-- 🔥 3. PROVIDER SUGGESTION FIELD 🔥 -->
                        <div class="col-md-4">
                            <label class="small fw-bold text-dark mb-1">Provider / Source</label>
                            <input type="text" id="l_provider_name" name="provider_name"
                                class="form-control shadow-sm" list="providerList" placeholder="Select or type new..."
                                autocomplete="off">
                            <datalist id="providerList"></datalist>
                            <input type="hidden" id="l_provider_id" name="provider_id">
                        </div>

                        <div class="col-12">
                            <label class="small fw-bold text-dark mb-1">Discussion Remarks</label>
                            <textarea id="l_rem" name="remark" class="form-control shadow-sm" rows="3"
                                placeholder="Write discussion summary here..."></textarea>
                        </div>

                        <!-- 🔥 4. TIMELINE HISTORY UI 🔥 -->
                        <div class="col-12 mt-4 d-none" id="remarkHistoryContainer">
                            <label class="small fw-bold text-secondary mb-2"><i class="fas fa-history me-1"></i> Call
                                Timeline & History</label>
                            <div class="history-timeline shadow-sm" id="l_rem_hist_box">
                                <!-- Timeline items injected via JS -->
                            </div>
                        </div>

                        <div class="col-12 text-end mt-4 pt-3 border-top">
                            <button type="button"
                                class="btn btn-light border px-4 me-2 fw-bold text-secondary shadow-sm rounded-pill"
                                data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success px-5 fw-bold shadow-sm rounded-pill"
                                id="saveLeadBtn"><i class="fas fa-check-circle me-1"></i> Save Details</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 2: IMPORT EXCEL -->
    <div class="modal fade" id="importModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-light border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark"><i class="fas fa-file-excel text-success me-2"></i> Import
                        Leads</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-white">
                    <form id="importForm" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="small fw-bold text-muted mb-1">Provider/Source Name <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="provider_name" class="form-control shadow-sm"
                                placeholder="Enter source name e.g. Facebook Ads" required>
                        </div>
                        <div class="mb-4">
                            <label class="small fw-bold text-muted mb-1">Upload Excel File <span
                                    class="text-danger">*</span></label>
                            <input type="file" name="file" class="form-control shadow-sm"
                                accept=".xlsx, .xls, .csv" required>
                            <small class="text-muted d-block mt-2"><i class="fas fa-info-circle text-info"></i> Please
                                ensure columns match the provided template.</small>
                        </div>
                    </form>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-light border shadow-sm rounded-pill fw-bold"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="importForm" class="btn btn-success shadow-sm px-4 rounded-pill fw-bold"
                        id="submitImportBtn"><i class="fas fa-upload me-2"></i> Import Data</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            let apiPrefix = '/api/v1';
            let currentPage = 1;
            let lastPage = 1;
            let memberContext = {
                company_id: '',
                branch_id: '',
                member_id: '',
                is_admin: false
            };

            // Context Load Function
            $.ajax({
                url: apiPrefix + '/context',
                type: 'GET',
                success: function(res) {
                    memberContext.company_id = res.company_id || '';
                    memberContext.member_id = res.profile_id || '';
                    let role = res.role_level ? res.role_level.toLowerCase() : '';

                    memberContext.is_admin = res.is_god || ['ceo', 'developer', 'admin', 'superadmin',
                        'manager'
                    ].includes(role);

                    if (!memberContext.is_admin && memberContext.company_id) {
                        $('#l_company_disp').removeClass('d-none');
                        $('#l_company_select').addClass('d-none').removeAttr('name');

                        $.get(apiPrefix + '/companies/' + memberContext.company_id, function(compRes) {
                            if (compRes.status === 'success' && compRes.data) {
                                memberContext.company_name = compRes.data.company_name;
                                $('#l_company_disp').val(compRes.data.company_name +
                                    ' (Locked)');
                                loadBranches(memberContext.company_id, memberContext
                                    .company_name);
                            }
                        });
                    } else {
                        $('#l_company_disp').addClass('d-none');
                        $('#l_company_select').removeClass('d-none').attr('name', 'company_id');

                        $.get(apiPrefix + '/companies?length=-1', function(compRes) {
                            let opts = '<option value="">-- Select Company --</option>';
                            if (compRes.data) {
                                compRes.data.forEach(c => {
                                    opts +=
                                        `<option value="${c.id}">${c.company_name}</option>`;
                                });
                            }
                            $('#l_company_select').html(opts);
                        });
                    }

                    loadLeads(1);
                    loadMemberProviders();
                }
            });

            // Company change trigger for Admin
            $('#l_company_select').on('change', function() {
                let compId = $(this).val();
                let compName = $(this).find('option:selected').text();
                loadBranches(compId, compName);
                loadProjects();
            });

            // Branch change trigger 
            $('#l_branch_select').on('change', function() {
                loadProjects();
            });

            function loadBranches(companyId, companyName, selectedBranch = null) {
                if (!companyId) {
                    $('#l_branch_select').html('<option value="" disabled selected>-- Select Branch --</option>');
                    return;
                }
                
                $.get(apiPrefix + '/branches?length=-1&company_id=' + companyId, function(res) {
                    // 1. Ek hidden/disabled option jise user save nahi kar sakta (Required error dega)
                    let opts = `<option value="" disabled selected>-- Select Branch --</option>`;
                    
                    // 2. Head Office ko "0" value diya taaki form submit ho sake
                    opts += `<option value="0">Head Office (${companyName})</option>`;
                    
                    if (res.data) {
                        res.data.forEach(b => {
                            opts += `<option value="${b.id}">${b.branch_name}</option>`;
                        });
                    }
                    $('#l_branch_select').html(opts);
                    
                    // Agar edit ke time lead Head Office ki hai (null ya empty), to "0" auto-select karo
                    if(selectedBranch === null || selectedBranch === '') {
                        $('#l_branch_select').val('0');
                    } else {
                        $('#l_branch_select').val(selectedBranch);
                    }
                });
            }

           function loadProjects(selectedProjectId = null, autoTriggerPhase = false, selectedPhaseId = null) {
                let compId = memberContext.company_id || $('#l_company_select').val() || '';
                let branchId = $('#l_branch_select').val(); 
                
                if(!compId) {
                    $('#l_project').html('<option value="">-- Select Project --</option>');
                    return;
                }

                // 🔥 FIX: Agar branchId '0' (Head Office) hai, toh bina branch id ke API call karo
                let url;
                if (branchId && branchId !== "0") {
                    url = `${apiPrefix}/projects/get-by-branch/${branchId}?company_id=${compId}`;
                } else {
                    url = `${apiPrefix}/projects/get-by-branch?company_id=${compId}`;
                }

                $.get(url, function(res) {
                    let opts = '<option value="">-- Select Project --</option>';
                    if (res.success && res.data) {
                        res.data.forEach(p => {
                            opts += `<option value="${p.id}">${p.project_name}</option>`;
                        });
                    }
                    $('#l_project').html(opts);
                    if (selectedProjectId) {
                        $('#l_project').val(selectedProjectId);
                        if (autoTriggerPhase) loadPhases(selectedProjectId, selectedPhaseId);
                    }
                });
            }

            function loadPhases(projectId, selectedPhaseId = null) {
                if (!projectId) {
                    $('#l_req').html('<option value="">-- Select Phase --</option>');
                    return;
                }
                $('#l_req').html('<option value="">Loading...</option>');

                $.get(`${apiPrefix}/phases/get-by-project/${projectId}`, function(res) {
                    let opts = '<option value="">-- Select Phase --</option>';
                    if (res.success && res.data) {
                        res.data.forEach(p => {
                            opts += `<option value="${p.id}">${p.phase_name}</option>`;
                        });
                    }
                    $('#l_req').html(opts);
                    if (selectedPhaseId) $('#l_req').val(selectedPhaseId);
                });
            }
            $('#l_project').on('change', function() {
                loadPhases($(this).val());
            });

            function loadMemberProviders() {
                $.ajax({
                    url: apiPrefix + '/available-providers',
                    type: 'GET',
                    data: {
                        member_id: memberContext.member_id
                    },
                    success: function(res) {
                        if (res.data) {
                            let options = '';
                            res.data.forEach(p => {
                                let pId = p.id || p.provider_id || '';
                                let pName = p.name || p.provider_name || '';
                                if (pName) {
                                    options +=
                                        `<option data-id="${pId}" value="${pName}"></option>`;
                                }
                            });
                            $('#providerList').html(options);
                        }
                    }
                });
            }

            $('#l_provider_name').on('input', function() {
                let val = $(this).val();
                let option = $('#providerList option').filter(function() {
                    return this.value === val;
                });
                if (option.length > 0) $('#l_provider_id').val(option.data('id'));
                else $('#l_provider_id').val('');
            });

            function getStatusBadge(status) {
                if (!status) return 'bg-secondary text-white';
                let s = status.toLowerCase();
                if (s.includes('done') || s.includes('confirm') || s.includes('registry'))
                return 'bg-success text-white';
                if (s.includes('follow') || s.includes('call back')) return 'bg-warning text-dark';
                if (s.includes('not interested') || s.includes('lost')) return 'bg-danger text-white';
                if (s.includes('interested')) return 'bg-primary text-white';
                if (s.includes('site visit') || s.includes('connected')) return 'bg-info text-dark';
                if (s.includes('busy') || s.includes('off')) return 'bg-dark text-white';
                return 'bg-secondary text-white';
            }

            function loadLeads(page, append = false) {
                let filterName = $('#filterName').val();
                let filterDate = $('#filterDate').val();
                let filterMobile = $('#filterMobile').val();
                let filterStatus = $('#filterStatus').val();
                let filterAddress = $('#filterAddress').val();

                if (!append) {
                    $('#leadsContainer').html(
                        '<div class="col-12 text-center py-5"><i class="fas fa-spinner fa-spin fa-3x text-primary mb-3"></i></div>'
                        );
                    $('#loadMoreContainer').addClass('d-none');
                }

                let params = new URLSearchParams({
                    page: page,
                    name: filterName,
                    date: filterDate,
                    mobile: filterMobile,
                    status: filterStatus,
                    address: filterAddress,
                    member_id: memberContext.member_id
                }).toString();

                $.ajax({
                    url: `${apiPrefix}/interested-customers/member-portal/leads?${params}`,
                    type: 'GET',
                    success: function(res) {
                        if (res.success) {
                            currentPage = res.current_page;
                            lastPage = res.last_page;
                            renderLeads(res.data, append);
                            if (currentPage < lastPage) $('#loadMoreContainer').removeClass('d-none');
                            else $('#loadMoreContainer').addClass('d-none');
                        }
                    }
                });
            }

            // 🔥 FIX: HTML RENDER BLOCK - PROPERLY CLOSED DIVS & FULLY RESPONSIVE GRID 🔥
            function renderLeads(leads, append) {
                let html = '';
                if (leads.length === 0 && !append) {
                    html =
                        `<div class="col-12 text-center text-muted py-5"><i class="fas fa-box-open fa-3x mb-3 text-secondary"></i><h5 class="fw-bold">No leads found!</h5></div>`;
                } else {
                    leads.forEach(lead => {
                        let badgeClass = getStatusBadge(lead.status);

                        let prob = parseInt(lead.probability) || 0;
                        if (prob > 10) prob = 10;
                        let hue = (prob / 10) * 120;
                        let probColor = `hsl(${hue}, 90%, 40%)`;
                        let probHtml =
                            `<span class="badge shadow-sm border border-white" style="background-color: ${probColor}; color: white; font-size: 11px; padding: 5px 8px; position:absolute; top:-12px; right:15px; border-radius:10px;"><i class="fas fa-fire me-1"></i> ${prob}/10</span>`;

                        let dateHtml = lead.followup_date ?
                            `<small class="text-danger fw-bold"><i class="fas fa-calendar-alt me-1"></i> Follow-up: ${lead.followup_date}</small>` :
                            `<small class="text-muted fw-bold"><i class="fas fa-clock me-1"></i> Fresh</small>`;

                        let cardMarker = '';
                        let sLower = lead.status ? lead.status.toLowerCase() : '';
                        if (sLower.includes('booking')) {
                            cardMarker =
                                `<span class="position-absolute top-0 start-0 translate-middle-y badge bg-success shadow px-2 py-1" style="margin-left: 20px; font-size:10px; z-index:10;"><i class="fas fa-key me-1"></i> Booking Done</span>`;
                        } else if (sLower.includes('site visit')) {
                            cardMarker =
                                `<span class="position-absolute top-0 start-0 translate-middle-y badge bg-info text-dark shadow border border-light px-2 py-1" style="margin-left: 20px; font-size:10px; z-index:10;"><i class="fas fa-home me-1"></i> Site Visit</span>`;
                        }

                        let callBtn =
                            `<a href="tel:${lead.mobile}" class="btn btn-sm btn-primary rounded-circle shadow-sm d-inline-flex align-items-center justify-content-center" title="Call Now" style="width:36px; height:36px;"><i class="fas fa-phone-alt"></i></a>`;
                        let waBtn = lead.mobile ?
                            `<a href="https://wa.me/91${lead.mobile}" target="_blank" class="btn btn-sm btn-success rounded-circle shadow-sm d-inline-flex align-items-center justify-content-center" title="WhatsApp Now" style="width:36px; height:36px;"><i class="fab fa-whatsapp" style="font-size: 18px;"></i></a>` :
                            '';

                        // 🔥 PROPER RESPONSIVE GRID (Mobile: 1 card/row, Tablet: 2, Desktop: 3, Large: 4)
                        html += `
                        <div class="col-12 col-sm-6 col-lg-4 col-xl-3 mb-4">
                            <div class="lead-card p-3 h-100 d-flex flex-column mt-2">
                                ${cardMarker}
                                ${probHtml}
                                
                                <div class="d-flex justify-content-between align-items-start mb-3 border-bottom pb-3">
                                    <div style="max-width: 65%;">
                                        <h6 class="fw-bold text-dark mb-1 text-truncate" title="${lead.cust_name}">${lead.cust_name}</h6>
                                        <span class="status-badge ${badgeClass} text-truncate d-inline-block" style="max-width:100%;">${lead.status}</span>
                                    </div>
                                    <div class="text-end d-flex align-items-center gap-2">
                                        ${callBtn}
                                        ${waBtn}
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="small fw-bold text-dark mb-1"><i class="fas fa-mobile-alt text-primary me-2"></i> ${lead.mobile}</div>
                                    <div class="small text-muted fw-bold text-truncate" title="${lead.address || 'Location N/A'}"><i class="fas fa-map-marker-alt text-danger me-2"></i> ${lead.address || 'Location N/A'}</div>
                                </div>
                                
                                <div class="mt-auto border-top pt-3 d-flex justify-content-between align-items-center">
                                    ${dateHtml}
                                    <button class="btn btn-sm btn-outline-primary edit-lead-btn fw-bold rounded-pill px-3 shadow-sm" data-id="${lead.id}">
                                        <i class="fas fa-edit me-1"></i> Edit
                                    </button>
                                </div>
                            </div>
                        </div>`;
                    });
                }
                if (append) $('#leadsContainer').append(html);
                else $('#leadsContainer').html(html);
            }

            $('#loadMoreBtn').click(function() {
                let originalText = $(this).html();
                $(this).html('<i class="fas fa-spinner fa-spin"></i> Loading...').prop('disabled', true);
                loadLeads(currentPage + 1, true);
                setTimeout(() => {
                    $(this).html(originalText).prop('disabled', false);
                }, 1000);
            });

            $('#filterForm').submit(function(e) {
                e.preventDefault();
                loadLeads(1);
            });
            $('#resetFilterBtn').click(function() {
                $('#filterForm')[0].reset();
                loadLeads(1);
            });

            window.openLeadModal = function(mode, id = null) {
                $('#leadForm')[0].reset();
                $('#edit_id').val('');
                $('#mobileError').addClass('d-none');
                $('#saveLeadBtn').prop('disabled', false);
                $('#l_provider_id').val('');
                $('#l_req').html('<option value="">-- Select Phase --</option>');

                if (mode === 'add') {
                    $('#leadModalTitle').text('Add New Lead');
                    $('#l_entry_date').val(new Date().toLocaleDateString('en-CA'));
                    $('#remarkHistoryContainer').addClass('d-none');
                    if (memberContext.company_id) {
                        loadProjects();
                    }
                    $('#leadModal').modal('show');
                } else {
                    $('#leadModalTitle').text('Update Lead Details');
                    $.get(apiPrefix + `/interested-customers/${id}`, function(res) {
                        let d = res.data;
                        $('#edit_id').val(d.id);
                        $('#l_name').val(d.cust_name);
                        $('#l_mob').val(d.mobile);
                        $('#l_alt').val(d.alternate_no);
                        $('#l_email').val(d.email);
                        $('#l_addr').val(d.address);
                        $('#l_status').val(d.status);
                        $('#l_fdate').val(d.followup_date);
                        $('#l_prob').val(d.probability || 0);
                        $('#l_rem').val('');
                        $('#l_provider_name').val(d.provider_name || '');
                        $('#l_provider_id').val(d.provider_id || '');
                        $('#l_entry_date').val(d.entry_date || '');

                        if (!memberContext.company_id && d.company_id) {
                            $('#l_company_select').val(d.company_id);
                            let compName = d.company ? d.company.company_name : 'Company';

                            $.get(apiPrefix + '/branches?length=-1&company_id=' + d.company_id,
                                function(bRes) {
                                   let opts = `<option value="" disabled selected>-- Select Branch --</option>`;
opts += `<option value="0">Head Office (${compName})</option>`; // Value "0" kar di

if (bRes.data) {
    bRes.data.forEach(b => { opts += `<option value="${b.id}">${b.branch_name}</option>`; });
}
$('#l_branch_select').html(opts);

// Agar branch_id null hai, to "0" select karo warna id daalo
if(d.branch_id === null || d.branch_id === '') {
    $('#l_branch_select').val('0');
} else {
    $('#l_branch_select').val(d.branch_id);
}
                                    loadProjects(d.project_id, true, d.required_for);
                                });
                        } else {
                            // 🔥 FIX: Member ke case me bhi null hone par '0' set karna hai
                            if(d.branch_id === null || d.branch_id === '') {
                                $('#l_branch_select').val('0');
                            } else {
                                $('#l_branch_select').val(d.branch_id);
                            }
                            
                            loadProjects(d.project_id, true, d.required_for);
                        }


                       // 🔥 2. AAPKI ORIGINAL TIMELINE LOGIC (Ab ye perfectly chalegi) 🔥
                        if (d.history_records && d.history_records.length > 0) {
                            let histHtml = '';
                            d.history_records.forEach(rec => {
                                histHtml += `
                                    <div class="history-item shadow-sm">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <strong class="small text-dark"><i class="fas fa-user-circle text-primary me-1"></i> ${rec.caller || 'System'}</strong>
                                            <small class="text-muted fw-bold" style="font-size:10px;"><i class="fas fa-clock me-1"></i> ${rec.date}</small>
                                        </div>
                                        <div class="small fw-bold text-primary mb-1">${rec.status}</div>
                                        <div class="small text-secondary" style="line-height:1.4;">${rec.remark}</div>
                                    </div>
                                `;
                            });
                            $('#l_rem_hist_box').html(histHtml);
                            $('#remarkHistoryContainer').removeClass('d-none'); // Ye timeline ko show karega
                        } else {
                            $('#remarkHistoryContainer').addClass('d-none'); // Agar history nahi hai to chhupa dega
                        }

                        $('#leadModal').modal('show');
                    });
                }
            };

            $(document).on('click', '.edit-lead-btn', function() {
                openLeadModal('edit', $(this).data('id'));
            });

            $('#l_mob').on('keyup', function() {
                let mobile = $(this).val();
                let excludeId = $('#edit_id').val();
                if (mobile.length >= 10) {
                    $.post(apiPrefix + '/interested-customers/check-mobile', {
                        mobile: mobile,
                        exclude_id: excludeId
                    }, function(res) {
                        if (res.exists) {
                            $('#mobileError').removeClass('d-none');
                            $('#saveLeadBtn').prop('disabled', true);
                        } else {
                            $('#mobileError').addClass('d-none');
                            $('#saveLeadBtn').prop('disabled', false);
                        }
                    });
                }
            });

            $('#leadForm').submit(function(e) {
                e.preventDefault();
                let id = $('#edit_id').val();
                let isAdd = (id === '');
                let url = isAdd ? apiPrefix + '/interested-customers' : apiPrefix +
                    `/interested-customers/${id}`;
                let type = isAdd ? 'POST' : 'PUT';

                let formData = $(this).serializeArray();
                if (isAdd) {
                    formData.push({
                        name: 'company_id',
                        value: memberContext.company_id
                    });
                    formData.push({
                        name: 'branch_id',
                        value: memberContext.branch_id
                    });
                    formData.push({
                        name: 'assigned_telecaller',
                        value: memberContext.member_id
                    });
                    formData.push({
                        name: 'is_member',
                        value: 1
                    });
                    formData.push({
                        name: 'member_id',
                        value: memberContext.member_id
                    });
                    formData.push({
                        name: 'entry_type',
                        value: 'direct'
                    });
                }

                let btn = $('#saveLeadBtn');
                let og = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...').prop('disabled', true);

                $.ajax({
                    url: url,
                    type: type,
                    data: $.param(formData),
                    success: function(res) {
                        if (res.is_duplicate) {
                            Swal.fire('Duplicate', res.message, 'warning');
                        } else {
                            Swal.fire({
                                icon: 'success',
                                title: 'Saved Successfully!',
                                timer: 1500,
                                showConfirmButton: false
                            });
                            $('#leadModal').modal('hide');
                            loadLeads(currentPage);
                            loadMemberProviders();
                        }
                    },
                    complete: function() {
                        btn.html(og).prop('disabled', false);
                    }
                });
            });

            $('#openImportModalBtn').click(function() {
                $('#importForm')[0].reset();
                $('#importModal').modal('show');
            });

            const expectedHeaders = ['cust_name', 'mobile', 'email', 'address', 'remark', 'status',
                'assigned_telecaller', 'reference', 'refer_by'
            ];

            $('#importForm').on('submit', function(e) {
                e.preventDefault();
                let fileInput = $(this).find('input[type="file"]')[0];
                let file = fileInput.files[0];
                if (!file) return;

                let btn = $('#submitImportBtn');
                let originalText = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin me-2"></i> Reading Excel...').prop('disabled',
                    true);
                let pName = $('input[name="provider_name"]').val().trim();
                let reader = new FileReader();

                reader.onload = function(e) {
                    let data = new Uint8Array(e.target.result);
                    let workbook = XLSX.read(data, {
                        type: 'array'
                    });
                    let firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                    let excelData = XLSX.utils.sheet_to_json(firstSheet, {
                        defval: ""
                    });

                    if (excelData.length === 0) {
                        Swal.fire('Empty File!', 'No data found in the Excel file.', 'error');
                        btn.html(originalText).prop('disabled', false);
                        return;
                    }
                    let actualHeaders = Object.keys(excelData[0]);
                    let isValid = expectedHeaders.every(h => actualHeaders.includes(h));

                    if (!isValid) {
                        Swal.fire('Format Mismatch!',
                            'Please download the Template first. Columns must match exactly!',
                            'error');
                        btn.html(originalText).prop('disabled', false);
                        return;
                    }

                    btn.html('<i class="fas fa-spinner fa-spin me-2"></i> Generating ID...');

                    $.ajax({
                        url: apiPrefix + '/interested-customers/next-provider-id',
                        type: 'GET',
                        success: function(res) {
                            if (res.status === 'success') {
                                processChunkedImport(excelData, pName, res.provider_id, btn,
                                    originalText);
                            } else {
                                Swal.fire('Error', 'Could not generate Provider ID',
                                    'error');
                                btn.html(originalText).prop('disabled', false);
                            }
                        },
                        error: function() {
                            Swal.fire('Error', 'API Route missing for Provider ID!',
                                'error');
                            btn.html(originalText).prop('disabled', false);
                        }
                    });
                };
                reader.readAsArrayBuffer(file);
            });

            function processChunkedImport(allData, pName, pId, btn, originalText) {
                let chunkSize = 100;
                let totalRows = allData.length;
                let currentIndex = 0;
                let totalInserted = 0;
                let totalDuplicates = 0;

                function uploadNextChunk() {
                    let chunk = allData.slice(currentIndex, currentIndex + chunkSize);
                    if (chunk.length === 0) {
                        $('#importModal').modal('hide');
                        btn.html(originalText).prop('disabled', false);
                        Swal.fire({
                            title: 'Import Complete!',
                            html: `<b>Inserted:</b> ${totalInserted} records <br> <b>Skipped (Duplicates):</b> ${totalDuplicates} records`,
                            icon: 'success'
                        }).then(() => {
                            $('#importForm')[0].reset();
                            loadLeads(1);
                            loadMemberProviders();
                        });
                        return;
                    }
                    $.ajax({
                        url: apiPrefix + '/interested-customers/import',
                        type: 'POST',
                        data: {
                            leads: chunk,
                            provider_name: pName,
                            provider_id: pId,
                            company_id: memberContext.company_id,
                            branch_id: memberContext.branch_id,
                            is_member: 1,
                            member_id: memberContext.member_id
                        },
                        success: function(res) {
                            if (res.status === 'success') {
                                totalInserted += res.inserted;
                                totalDuplicates += res.db_duplicates;
                                currentIndex += chunkSize;
                                let percent = Math.min(Math.round((currentIndex / totalRows) * 100),
                                    100);
                                btn.html(
                                    `<i class="fas fa-spinner fa-spin me-2"></i> Importing... ${percent}%`
                                    );
                                uploadNextChunk();
                            } else {
                                Swal.fire('Error', 'Server returned an error.', 'error');
                                btn.html(originalText).prop('disabled', false);
                            }
                        },
                        error: function() {
                            Swal.fire('Error', 'Import failed midway!', 'error');
                            btn.html(originalText).prop('disabled', false);
                        }
                    });
                }
                uploadNextChunk();
            }
        });
    </script>
@endpush
