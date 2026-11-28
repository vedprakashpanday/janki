@extends('layout.app')

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    <style>
        .table-custom th {
            background-color: var(--sidebar-bg);
            color: #fff;
            font-size: 13px;
            border: none;
            padding: 12px 15px;
        }

        .table-custom td {
            font-size: 13px;
            vertical-align: middle;
            padding: 12px 15px;
        }

        .mobile-item {
            background: #fff;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 4px 6px var(--shadow-color);
        }

        .nav-tabs {
            flex-wrap: nowrap;
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            border-bottom: 1px solid #dee2e6;
        }

        .nav-tabs::-webkit-scrollbar {
            display: none;
        }

        .mobile-floating-bar {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: #fff;
            padding: 10px 20px;
            border-radius: 50px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            z-index: 1050;
            display: none;
            width: 90%;
            max-width: 400px;
            justify-content: space-between;
            align-items: center;
        }

        .nav-tabs .nav-link {
            font-weight: 600;
            color: #6b7280;
            border: none;
            border-bottom: 3px solid transparent;
            white-space: nowrap;
        }

        .nav-tabs .nav-link.active {
            color: var(--brand-primary);
            border-bottom: 3px solid var(--brand-primary);
            background: transparent;
        }

        .form-label {
            font-size: 12px;
            font-weight: 700;
            color: #4b5563;
        }

       #bulkActionDiv {
            position: fixed;
            bottom: 24px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1055;
            background: #fff;
            padding: 10px 22px;
            border-radius: 50px;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.22);
            border: 1px solid #cbd5e1;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
    </style>

    <div class="container-fluid p-0">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">Member Details</h4>
            </div>

            <div class="d-flex gap-2">
                <div id="bulkActionDiv" class="d-none align-items-center gap-2 me-3">
                    <span class="fw-bold text-secondary small border-end pe-2"><span id="selectedCount">0</span>
                        Selected</span>
                    <button type="button" class="btn btn-outline-primary btn-sm fw-bold shadow-sm" id="selectAllDbBtn">
                        <i class="fas fa-check-double me-1"></i> Select All in DB
                    </button>
                    <button type="button" class="btn btn-danger btn-sm fw-bold shadow-sm" id="bulkDeleteBtn">
                        <i class="fas fa-trash-alt me-1"></i> Delete Selected
                    </button>
                    <button type="button" class="btn btn-dark btn-sm fw-bold shadow-sm d-none" id="bulkPermanentDeleteBtn">
                        <i class="fas fa-skull-crossbones me-1"></i> Delete Selected Permanently
                    </button>
                </div>

                <button type="button" id="addMemberBtn" class="btn text-white px-3 py-2 shadow-sm secured-item"
                    data-permission="member_add" style="background-color: var(--brand-primary);" onclick="openModal('add')">
                    <i class="fas fa-plus"></i><span class="ms-1">Member Registration</span>
                </button>
            </div>
        </div>

        <!-- Live Company & Branch Filters -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body py-3">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label text-secondary small mb-1">Select Company</label>
                        <select id="filter_company_id" class="form-select form-select-sm shadow-sm">
                            <option value="">-- All Companies --</option>
                        </select>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label text-secondary small mb-1">Select Branch</label>
                        <select id="filter_branch_id" class="form-select form-select-sm shadow-sm" disabled>
                            <option value="">-- All Branches --</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-12">
                        <button type="button" id="resetFiltersBtn" class="btn btn-outline-secondary btn-sm w-100 shadow-sm">
                            <i class="fas fa-undo me-1"></i> Reset
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex d-md-none gap-2 mb-3">
            <input type="text" id="mobileSearch" class="form-control shadow-sm" placeholder="Search Member...">
            <button type="button" class="btn text-white shadow-sm" style="background-color: #10b981; display: none;"
                id="mobileExcelBtn"><i class="fas fa-file-excel"></i></button>
        </div>

        <div class="card border-0 shadow-sm d-none d-md-block">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="memberTable" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <th style="width: 40px;" class="text-center">
                                    <input type="checkbox" class="form-check-input" id="selectAllCheckbox">
                                </th>
                                <th>MEMBER ID</th>
                                <th>Branch</th>
                                <th>Name</th>
                                <th>Sponsor ID</th>
                                <th>Date Of Joining</th>
                               <th>Status</th>
                                <th class="admin-only-col">Deleted By</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="mobileCardsContainer" class="d-block d-md-none"></div>

        <div class="text-center d-md-none mt-3 mb-5" id="mobileLoadMoreDiv" style="display:none;">
            <button class="btn text-white btn-sm px-4 rounded-pill shadow-sm" id="mobileLoadMoreBtn"
                style="background-color: var(--brand-primary);">
                <i class="fas fa-sync-alt me-1"></i> Load More
            </button>
        </div>

        <div id="mobileBulkActionDiv" class="mobile-floating-bar d-md-none">
            <span class="fw-bold text-secondary small"><span id="mobileSelectedCount">0</span> Selected</span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm rounded-circle shadow-sm"
                    id="mobileSelectAllDbBtn" style="width: 35px; height: 35px;">
                    <i class="fas fa-check-double"></i>
                </button>
                <button type="button" class="btn btn-danger btn-sm rounded-circle shadow-sm" id="mobileBulkDeleteBtn"
                    style="width: 35px; height: 35px;">
                    <i class="fas fa-trash-alt"></i>
                </button>
                <button type="button" class="btn btn-dark btn-sm rounded-circle shadow-sm d-none" id="mobileBulkPermanentDeleteBtn"
                    title="Delete Permanently" style="width: 35px; height: 35px;">
                    <i class="fas fa-skull-crossbones"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- 🔥 Modern View Modal 🔥 -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header border-0"
                    style="background: linear-gradient(135deg, var(--brand-primary), #2563eb); color: white;">
                    <h5 class="modal-title fw-bold text-white"><i class="fas fa-id-card me-2"></i> Member Profile</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <!-- Modern Header Card with Flexbox -->
                    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                                <div class="d-flex align-items-center mb-3 mb-md-0">
                                    <div class="rounded-circle overflow-hidden d-flex align-items-center justify-content-center me-3 flex-shrink-0"
                                        style="width: 75px; height: 75px; background-color: rgba(37, 99, 235, 0.1); border: 2px solid #e5e7eb; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                                        <img id="v_profile_img" src="" alt="Profile"
                                            style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                        <i id="v_avatar_icon" class="fas fa-user-tie fa-2x"
                                            style="color: var(--brand-primary);"></i>
                                    </div>
                                    <div>
                                        <h4 class="fw-bold mb-1 text-dark" id="v_name"
                                            style="word-break: break-word;"></h4>
                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                            <span class="text-secondary fw-medium" style="font-size: 14px;"><i
                                                    class="fas fa-briefcase me-1"></i><span
                                                    id="v_designation"></span></span>
                                            <span id="v_grade" class="badge bg-info text-white"></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="ms-md-3">
                                    <span class="badge bg-success px-3 py-2 rounded-pill shadow-sm" id="v_mem_status"
                                        style="font-size: 13px;"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- Authentication & Office -->
                        <div class="col-md-5">
                            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                                <div class="card-body p-4">
                                    <h6 class="fw-bold text-uppercase text-muted mb-4"
                                        style="letter-spacing: 1px; font-size: 12px;">Authentication</h6>

                                    <div class="d-flex align-items-center mb-3">
                                        <div class="bg-light rounded p-2 me-3"><i
                                                class="fas fa-fingerprint text-primary"></i></div>
                                        <div>
                                            <p class="small text-muted mb-0">Member ID</p>
                                            <h6 class="fw-bold mb-0 text-dark" id="v_mem_id"></h6>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center mb-3">
                                        <div class="bg-light rounded p-2 me-3"><i
                                                class="fas fa-id-badge text-success"></i></div>
                                        <div>
                                            <p class="small text-muted mb-0">Service ID</p>
                                            <h6 class="fw-bold mb-0 text-dark" id="v_service_id"></h6>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center mb-4">
                                        <div class="bg-light rounded p-2 me-3"><i class="fas fa-key text-danger"></i>
                                        </div>
                                        <div>
                                            <p class="small text-muted mb-0">Password</p>
                                            <h6 class="fw-bold mb-0 text-danger" id="v_password"></h6>
                                        </div>
                                    </div>

                                    <hr class="text-muted opacity-25">

                                    <h6 class="fw-bold text-uppercase text-muted mb-3 mt-4"
                                        style="letter-spacing: 1px; font-size: 12px;">Office Information</h6>

                                    <div class="d-flex align-items-center mb-3">
                                        <div class="bg-light rounded p-2 me-3"><i
                                                class="fas fa-building text-warning"></i></div>
                                        <div>
                                            <p class="small text-muted mb-0">Branch</p>
                                            <h6 class="fw-bold mb-0 text-dark" id="v_branch"></h6>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center">
                                        <div class="bg-light rounded p-2 me-3"><i class="fas fa-user-plus text-info"></i>
                                        </div>
                                        <div>
                                            <p class="small text-muted mb-0">Sponsor</p>
                                            <h6 class="fw-bold mb-0 text-dark" id="v_sponsor"></h6>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Personal & KYC -->
                        <div class="col-md-7">
                            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                                <div class="card-body p-4">
                                    <h6 class="fw-bold text-uppercase text-muted mb-4"
                                        style="letter-spacing: 1px; font-size: 12px;">Personal & KYC Details</h6>

                                    <div class="row g-4">
                                        <div class="col-sm-6">
                                            <p class="small text-muted mb-1"><i
                                                    class="fas fa-phone-alt me-2 text-secondary"></i>Mobile</p>
                                            <h6 class="fw-bold text-dark" id="v_mobile"></h6>
                                        </div>
                                        <div class="col-sm-6">
                                            <p class="small text-muted mb-1"><i
                                                    class="fas fa-calendar-check me-2 text-secondary"></i>Joining Date</p>
                                            <h6 class="fw-bold text-dark" id="v_doj"></h6>
                                        </div>
                                        <div class="col-sm-6">
                                            <p class="small text-muted mb-1"><i
                                                    class="fas fa-id-card-alt me-2 text-secondary"></i>Aadhar No.</p>
                                            <h6 class="fw-bold text-dark" id="v_aadhar"></h6>
                                        </div>
                                        <div class="col-sm-6">
                                            <p class="small text-muted mb-1"><i
                                                    class="fas fa-file-invoice-dollar me-2 text-secondary"></i>PAN No.</p>
                                            <h6 class="fw-bold text-dark text-uppercase" id="v_pan"></h6>
                                        </div>

                                        <div class="col-12 border-top pt-3 mt-2">
                                            <h6 class="fw-bold text-uppercase text-muted mb-3"
                                                style="letter-spacing: 1px; font-size: 12px;">Nominee Details</h6>
                                            <div class="row bg-light rounded p-3">
                                                <div class="col-sm-6 mb-2">
                                                    <p class="small text-muted mb-1">Nominee Name</p>
                                                    <h6 class="fw-bold text-dark mb-0" id="v_nom_name"></h6>
                                                </div>
                                                <div class="col-sm-6 mb-2">
                                                    <p class="small text-muted mb-1">Relation</p>
                                                    <h6 class="fw-bold text-dark mb-0" id="v_nom_relation"></h6>
                                                </div>
                                                <div class="col-sm-12 mt-2">
                                                    <p class="small text-muted mb-1">Nominee Mobile</p>
                                                    <h6 class="fw-bold text-dark mb-0" id="v_nom_mobile"></h6>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-white py-3" style="border-radius: 0 0 16px 16px;">
                    <button type="button" class="btn btn-secondary px-4 rounded-pill fw-medium shadow-sm"
                        data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="memberModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom-0">
                    <h5 class="modal-title fw-bold" id="modalTitle" style="color: var(--sidebar-bg);"><i
                            class="fas fa-user-plus me-2 text-primary"></i> Register Member</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <form id="memberForm" enctype="multipart/form-data">
                        <input type="hidden" id="edit_id">
                        <input type="hidden" name="is_draft" id="f_is_draft" value="1">

                        <!-- 🔥 NAYA: Transfer track fields -->
                        <input type="hidden" name="is_transfer" id="f_is_transfer" value="0">
                        <input type="hidden" name="transfer_old_id" id="f_transfer_old_id">
                        <input type="hidden" name="transfer_source_type" id="f_transfer_source_type">

                        <ul class="nav nav-tabs px-4 pt-3 bg-light" role="tablist">
                            <li class="nav-item" role="presentation"><button class="nav-link active fw-bold"
                                    data-bs-toggle="tab" data-bs-target="#tab-personal" type="button"><i
                                        class="fas fa-user me-1"></i> Personal Info</button></li>
                            <li class="nav-item" role="presentation"><button class="nav-link fw-bold"
                                    data-bs-toggle="tab" data-bs-target="#tab-bank" type="button"><i
                                        class="fas fa-university me-1"></i> Bank Details</button></li>
                            <li class="nav-item" role="presentation"><button class="nav-link fw-bold"
                                    data-bs-toggle="tab" data-bs-target="#tab-nominee" type="button"><i
                                        class="fas fa-user-shield me-1"></i> Nominee Info</button></li>
                            <li class="nav-item" role="presentation"><button class="nav-link fw-bold"
                                    data-bs-toggle="tab" data-bs-target="#tab-docs" type="button"><i
                                        class="fas fa-file-upload me-1"></i> Documents</button></li>
                        </ul>

                        <div class="tab-content p-4">
                            <div class="tab-pane fade show active" id="tab-personal">


                                <div class="row g-3 mb-4 pb-3 border-bottom">
                                    <!-- 🔥 Aadhar Check Field (Mandatory) 🔥 -->
                                    <div class="col-12 mb-3 bg-light p-3 rounded border border-primary">
                                        <div class="row align-items-center">
                                            <div class="col-md-6">
                                                <label class="form-label text-primary fw-bold mb-1">
                                                    <i class="fas fa-id-card me-1"></i> Aadhar Number <span
                                                        class="text-danger">*</span>
                                                </label>
                                                <div class="input-group">
                                                    <input type="text" name="aadhar_number"
                                                        class="form-control fw-bold fs-5 text-primary req-field"
                                                        id="f_aadhar" maxlength="12" placeholder="Enter Aadhar No."
                                                        data-label="Aadhar Number" required>
                                                    <button class="btn btn-primary fw-bold" type="button"
                                                        id="btn_check_aadhar">
                                                        Check
                                                    </button>
                                                </div>
                                                <span class="text-danger small field-error-msg d-block mt-1"
                                                    data-for="aadhar_number"></span>
                                                <small class="text-muted">Enter Aadhaar Number to auto-check existing
                                                    record; if not found, continue filling manually.</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4" id="wrap_company">
                                        <label class="form-label text-secondary small">Company <span
                                                class="text-danger">*</span></label>
                                        <select name="company_id" id="f_company" class="form-select select2-ajax"
                                            style="width: 100%;" required>
                                            <option value="">Search Company...</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4" id="wrap_branch">
                                        <label class="form-label text-secondary small">Branch <span
                                                class="text-danger">*</span></label>
                                        <select name="branch_id" id="f_branch" class="form-select select2-ajax"
                                            style="width: 100%;" required>
                                            <option value="">Search Branch...</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4" id="wrap_dept">
                                        <label class="form-label text-secondary small">Department <span
                                                class="text-danger">*</span></label>
                                        <select name="department_id" id="f_department" class="form-select select2-ajax"
                                            style="width: 100%;" required>
                                            <option value="">Search Department...</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Sponsor ID</label>
                                        <select name="sponsor_id" id="f_sponsor_id"
                                            class="form-select select2-ajax fw-bold" style="width: 100%;">
                                            <option value="">Search Sponsor...</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Sponsor Name</label>
                                        <input type="text" name="sponsor_name" class="form-control bg-light fw-bold"
                                            id="f_sponsor_name" readonly placeholder="Enter Sponsor Name">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Member ID <span
                                                class="text-info">(Editable)</span></label>
                                        <input type="text" name="member_id" id="f_member_id"
                                            class="form-control fw-bold" placeholder="Auto-generated if left blank">
                                    </div>

                                    <div class="col-md-4" id="manual_series_div" style="display:none;">
                                        <label class="form-label text-secondary small">Manual Series <span
                                                class="text-warning">(001-006 Only)</span></label>
                                        <!-- max="6" set kar dein -->
                                        <input type="number" name="manual_series" id="f_manual_series"
                                            class="form-control" min="1" max="6"
                                            placeholder="Leave blank for 007+ auto">
                                    </div>

                                    <div class="col-md-4 password-edit-div" style="display:none;">
                                        <label class="form-label text-secondary small">Login Password <span
                                                class="text-info">(Editable)</span></label>
                                        <input type="text" name="password" id="f_password" class="form-control"
                                            placeholder="Update password">
                                    </div>

                                    <div class="col-md-4 password-gen-div">
                                        <label class="form-label text-secondary small">Login Password <span
                                                class="text-info">(Editable)</span></label>
                                        <input type="text" name="password" id="mem_pass_gen" class="form-control"
                                            placeholder="Auto generated or Type">
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Name in Full <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="member_name" class="form-control" id="f_name"
                                            required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Select Blood Group</label>
                                        <select class="form-select" name="blood_group" id="f_blood">
                                            <option value="">-- Select --</option>
                                            <option value="A+">A+</option>
                                            <option value="A-">A-</option>
                                            <option value="B+">B+</option>
                                            <option value="B-">B-</option>
                                            <option value="O+">O+</option>
                                            <option value="O-">O-</option>
                                            <option value="AB+">AB+</option>
                                            <option value="AB-">AB-</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Father's Name <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="father_name" class="form-control req-field"
                                            id="f_father_name" data-label="Father's Name">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="father_name"></span>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Mother's Name</label>
                                        <input type="text" name="parents_name" class="form-control" id="f_mother">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold">Designation <span
                                                class="text-danger">*</span></label>
                                        <select name="designation" id="designation" class="form-select" required>
                                            <option value="">-- Select Designation --</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold">Grade <span
                                                class="text-danger">*</span></label>
                                        <select name="grade" class="form-select req-field" data-label="Grade">
                                            <option value="">-- Select Grade --</option>
                                            <option value="Member Grade A">Member Grade A</option>
                                            <option value="Member Grade B">Member Grade B</option>
                                            <option value="Member Grade C">Member Grade C</option>
                                            <option value="Member Grade D">Member Grade D</option>
                                        </select>
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="grade"></span>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small d-block">Gender <span
                                                class="text-danger">*</span></label>
                                        <div class="form-check form-check-inline mt-2"><input
                                                class="form-check-input req-field" data-label="Gender" type="radio"
                                                name="gender" value="Male" id="g_m"><label
                                                class="form-check-label" for="g_m">Male</label></div>
                                        <div class="form-check form-check-inline mt-2"><input
                                                class="form-check-input req-field" data-label="Gender" type="radio"
                                                name="gender" value="Female" id="g_f"><label
                                                class="form-check-label" for="g_f">Female</label></div>
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="gender"></span>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small d-block">Marital Status <span
                                                class="text-danger">*</span></label>
                                        <div class="form-check form-check-inline mt-2"><input
                                                class="form-check-input req-field" data-label="Marital Status"
                                                type="radio" name="marital_status" value="Married"
                                                id="ms_m"><label class="form-check-label"
                                                for="ms_m">Married</label></div>
                                        <div class="form-check form-check-inline mt-2"><input
                                                class="form-check-input req-field" data-label="Marital Status"
                                                type="radio" name="marital_status" value="Unmarried"
                                                id="ms_u"><label class="form-check-label"
                                                for="ms_u">Unmarried</label></div>
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="marital_status"></span>
                                    </div>

                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">Nationality</label><input
                                            type="text" name="nationality" class="form-control" value="Indian"
                                            readonly></div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Date of Birth <span
                                                class="text-danger">*</span></label>
                                        <input type="date" name="dob" class="form-control req-field"
                                            id="f_dob" data-label="Date of Birth">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="dob"></span>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Date of Joining
                                            <span class="text-danger">*</span></label><input type="date"
                                            name="doj" class="form-control" id="f_doj" required></div>

                                    <div class="col-md-4" id="doa_container" style="display:none;">
                                        <label class="form-label text-secondary small">Date of Anniversary</label>
                                        <input type="date" name="date_of_anniversary" class="form-control"
                                            id="f_doa">
                                    </div>

                                    <div class="col-md-4" id="spouse_name_container" style="display:none;">
                                        <label class="form-label text-secondary small">Spouse's Name</label>
                                        <input type="text" name="spouse_name" class="form-control" id="f_spouse_name"
                                            placeholder="Enter Spouse Name">
                                    </div>

                                    <div class="col-md-4"><label class="form-label text-secondary small">Contact No. <span
                                                class="text-danger">*</span></label><input type="text" name="mobile"
                                            class="form-control" id="f_mobile" maxlength="10" required></div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Alt. No. <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="alternate_mobile" class="form-control req-field"
                                            id="f_alt" maxlength="10" data-label="Alternate No.">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="alternate_mobile"></span>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Email
                                            ID</label><input type="email" name="email" class="form-control"
                                            id="f_email"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PAN
                                            No.</label><input type="text" name="pan_number"
                                            class="form-control text-uppercase" id="f_pan" maxlength="10"></div>
                                    {{-- <div class="col-md-4"><label class="form-label text-secondary small">Aadhar Card No.<span class="text-danger">*</span></label><input type="text" name="aadhar_number" class="form-control" id="f_aadhar" maxlength="12" required></div> --}}
                                    <!-- ================= COMMUNICATION ADDRESS ================= -->
                                    <div class="col-12 mt-4">
                                        <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                                class="fas fa-map-marker-alt me-1"></i> Communication Address</h6>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Ward No <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_ward_no" id="comm_ward_no" class="form-control req-field"
                                            data-label="Ward No"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_ward_no"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Mohalla/Village
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="comm_mohalla" id="comm_mohalla" class="form-control req-field"
                                            data-label="Mohalla/Village"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_mohalla"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Panchayat<span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_panchayat" id="comm_panchayat" class="form-control req-field"
                                            data-label="Panchayat/Circle"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_panchayat"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Post Office <span
                                                class="text-danger">*</span></label><input type="text" name="comm_po"
                                            id="comm_po" class="form-control req-field" data-label="P.O"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_po"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Police Station <span
                                                class="text-danger">*</span></label><input type="text" name="comm_ps"
                                            id="comm_ps" class="form-control req-field" data-label="P.S."><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_ps"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_block" id="comm_block" class="form-control req-field"
                                            data-label="Block"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_block"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_district" id="comm_district" class="form-control req-field"
                                            data-label="District"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_district"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_state" id="comm_state" class="form-control req-field"
                                            data-label="State"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_state"></span></div>
                                    <div class="col-md-6"><label class="form-label text-secondary small">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_pincode" id="comm_pincode" class="form-control req-field"
                                            data-label="Pincode" maxlength="6"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_pincode"></span></div>
                                    <div class="col-md-6"><label class="form-label text-secondary small">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_landmark" id="comm_landmark" class="form-control req-field"
                                            data-label="Landmark"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_landmark"></span></div>

                                    <!-- ================= CORRESPONDENCE ADDRESS ================= -->
                                    <div class="col-12 mt-3 mb-2 border-top pt-3">
                                        <div class="form-check">
                                            <input class="form-check-input border-primary shadow-sm" type="checkbox"
                                                id="same_as_comm">
                                            <label class="form-check-label fw-bold text-primary" for="same_as_comm">Same
                                                as Communication Address</label>
                                        </div>
                                    </div>

                                    <div class="col-md-3"><label class="form-label text-secondary small">Ward No <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_ward_no" id="corr_ward_no" class="form-control req-field"
                                            data-label="Correspondence Ward No"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_ward_no"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Mohalla/Village
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_mohalla" id="corr_mohalla" class="form-control req-field"
                                            data-label="Correspondence Mohalla/Village"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_mohalla"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Panchayat
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_panchayat" id="corr_panchayat" class="form-control req-field"
                                            data-label="Correspondence Panchayat/Circle"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_panchayat"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Post Office <span
                                                class="text-danger">*</span></label><input type="text" name="corr_po"
                                            id="corr_po" class="form-control req-field"
                                            data-label="Correspondence P.O"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_po"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Police Station <span
                                                class="text-danger">*</span></label><input type="text" name="corr_ps"
                                            id="corr_ps" class="form-control req-field"
                                            data-label="Correspondence P.S."><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_ps"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Block/Circle<span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_block" id="corr_block" class="form-control req-field"
                                            data-label="Correspondence Block"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_block"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">District<span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_district" id="corr_district" class="form-control req-field"
                                            data-label="Correspondence District"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_district"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">State<span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_state" id="corr_state" class="form-control req-field"
                                            data-label="Correspondence State"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_state"></span></div>
                                    <div class="col-md-6"><label class="form-label text-secondary small">Pincode<span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_pincode" id="corr_pincode" class="form-control req-field"
                                            data-label="Correspondence Pincode" maxlength="6"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_pincode"></span></div>
                                    <div class="col-md-6"><label class="form-label text-secondary small">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_landmark" id="corr_landmark" class="form-control req-field"
                                            data-label="Correspondence Landmark"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_landmark"></span></div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tab-bank">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="text-primary fw-bold mb-0"><i class="fas fa-university me-1"></i> Multiple
                                        Bank Details</h6>
                                    <button type="button" class="btn btn-sm btn-primary shadow-sm fw-bold"
                                        id="addBankBtn"><i class="fas fa-plus me-1"></i> Add Another Bank</button>
                                </div>
                                <div id="bank-container"></div>
                            </div>

                            <div class="tab-pane fade" id="tab-nominee">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Nominee Name <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="nominee_name" class="form-control req-field"
                                            id="f_nom_name" data-label="Nominee Name">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nominee_name"></span>
                                    </div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Relation</label><input type="text"
                                            name="nominee_relation" class="form-control" id="f_nom_rel"></div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Father's Name <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="nominee_father_name" class="form-control req-field"
                                            id="f_nom_father_name" data-label="Nominee Father's Name">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nominee_father_name"></span>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Date of
                                            Birth</label><input type="date" name="nominee_dob" class="form-control"
                                            id="f_nom_dob"></div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Mobile No <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="nominee_mobile" class="form-control req-field"
                                            id="f_nom_mob" maxlength="10" data-label="Nominee Mobile">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nominee_mobile"></span>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Alt. Mobile
                                            No</label><input type="text" name="nominee_alternate_mobile"
                                            class="form-control" id="f_nom_alt" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Email
                                            Id</label><input type="email" name="nominee_email" class="form-control"
                                            id="f_nom_email"></div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Aadhar <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="nominee_aadhar" class="form-control req-field"
                                            id="f_nom_aadhar" maxlength="12" data-label="Nominee Aadhar">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nominee_aadhar"></span>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PAN</label><input
                                            type="text" name="nominee_pan" class="form-control text-uppercase"
                                            id="f_nom_pan" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PIN
                                            Code</label><input type="text" name="nominee_pincode" class="form-control"
                                            id="f_nom_pin" maxlength="6"></div>
                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">State</label><input type="text"
                                            name="nominee_state" class="form-control" id="f_nom_state"></div>
                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">District</label><input type="text"
                                            name="nominee_district" class="form-control" id="f_nom_dist"></div>
                                    <!-- NOMINEE COMMUNICATION ADDRESS -->
                                    <div class="col-12 mt-4">
                                        <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                                class="fas fa-map-marker-alt me-1"></i> Nominee Communication Address</h6>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Ward No <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_ward_no" id="nom_comm_ward_no" class="form-control req-field"
                                            data-label="Nominee Ward No"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_ward_no"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Mohalla/Village
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_mohalla" id="nom_comm_mohalla" class="form-control req-field"
                                            data-label="Nominee Mohalla/Village"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_mohalla"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Panchayat
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_panchayat" id="nom_comm_panchayat"
                                            class="form-control req-field" data-label="Nominee Panchayat/Circle"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_panchayat"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Post Office <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_po" id="nom_comm_po" class="form-control req-field"
                                            data-label="Nominee P.O"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_po"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Police Station <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_ps" id="nom_comm_ps" class="form-control req-field"
                                            data-label="Nominee P.S."><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_ps"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_block" id="nom_comm_block" class="form-control req-field"
                                            data-label="Nominee Block"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_block"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_district" id="nom_comm_district"
                                            class="form-control req-field" data-label="Nominee District"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_district"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_state" id="nom_comm_state" class="form-control req-field"
                                            data-label="Nominee State"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_state"></span></div>
                                    <div class="col-md-6"><label class="form-label text-secondary small">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_pincode" id="nom_comm_pincode" class="form-control req-field"
                                            data-label="Nominee Pincode" maxlength="6"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_pincode"></span></div>
                                    <div class="col-md-6"><label class="form-label text-secondary small">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_landmark" id="nom_comm_landmark"
                                            class="form-control req-field" data-label="Nominee Landmark"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_landmark"></span></div>

                                    <!-- NOMINEE CORRESPONDENCE ADDRESS -->
                                    <div class="col-12 mt-3 mb-2 border-top pt-3">
                                        <div class="form-check">
                                            <input class="form-check-input border-primary shadow-sm" type="checkbox"
                                                id="nom_same_as_comm">
                                            <label class="form-check-label fw-bold text-primary"
                                                for="nom_same_as_comm">Same as Nominee Communication Address</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Ward No <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_ward_no" id="nom_corr_ward_no" class="form-control req-field"
                                            data-label="Nominee Corr. Ward No"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_ward_no"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Mohalla/Village
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_mohalla" id="nom_corr_mohalla" class="form-control req-field"
                                            data-label="Nominee Corr. Mohalla/Village"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_mohalla"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Panchayat
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_panchayat" id="nom_corr_panchayat"
                                            class="form-control req-field"
                                            data-label="Nominee Corr. Panchayat/Circle"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_panchayat"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Post Office <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_po" id="nom_corr_po" class="form-control req-field"
                                            data-label="Nominee Corr. P.O"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_po"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Police Station <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_ps" id="nom_corr_ps" class="form-control req-field"
                                            data-label="Nominee Corr. P.S."><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_ps"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_block" id="nom_corr_block" class="form-control req-field"
                                            data-label="Nominee Corr. Block"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_block"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_district" id="nom_corr_district"
                                            class="form-control req-field" data-label="Nominee Corr. District"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_district"></span></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_state" id="nom_corr_state" class="form-control req-field"
                                            data-label="Nominee Corr. State"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_state"></span></div>
                                    <div class="col-md-6"><label class="form-label text-secondary small">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_pincode" id="nom_corr_pincode"
                                            class="form-control req-field" data-label="Nominee Corr. Pincode"
                                            maxlength="6"><span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_pincode"></span></div>
                                    <div class="col-md-6"><label class="form-label text-secondary small">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_landmark" id="nom_corr_landmark"
                                            class="form-control req-field" data-label="Nominee Corr. Landmark"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_landmark"></span></div>
                                </div>
                            </div>

                                <div class="tab-pane fade" id="tab-docs">
                                    <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                            class="fas fa-user-circle me-1"></i> Member Documents</h6>
                                    <div class="row g-3 mb-4">
                                        <div class="col-md-4">
                                            <label class="form-label text-secondary small">Aadhar Card (.pdf) <span
                                                    class="text-danger">*</span></label>
                                            <input type="file" name="aadharcard"
                                                class="form-control form-control-sm req-field" data-label="Aadhar Card"
                                                accept=".pdf">
                                            <span class="text-danger small field-error-msg d-block mt-1"
                                                data-for="aadharcard"></span>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-secondary small">PAN Card (.pdf) <span
                                                    class="text-danger">*</span></label>
                                            <input type="file" name="pancard"
                                                class="form-control form-control-sm req-field" data-label="PAN Card"
                                                accept=".pdf">
                                            <span class="text-danger small field-error-msg d-block mt-1"
                                                data-for="pancard"></span>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-secondary small">Bank Passbook (.pdf) <span
                                                    class="text-danger">*</span></label>
                                            <input type="file" name="bankpassbook"
                                                class="form-control form-control-sm req-field"
                                                data-label="Bank Passbook" accept=".pdf">
                                            <span class="text-danger small field-error-msg d-block mt-1"
                                                data-for="bankpassbook"></span>
                                        </div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Driving
                                                License
                                                (.pdf)</label><input type="file" name="drivinglicense"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Passport
                                                (.pdf)</label><input type="file" name="passport"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4">
                                            <label class="form-label text-secondary small">Passport Photo (Img) <span
                                                    class="text-danger">*</span></label>
                                            <input type="file" name="passport_photo"
                                                class="form-control form-control-sm req-field"
                                                data-label="Passport Photo" accept="image/*">
                                            <span class="text-danger small field-error-msg d-block mt-1"
                                                data-for="passport_photo"></span>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-secondary small">Signature (Img) <span
                                                    class="text-danger">*</span></label>
                                            <input type="file" name="sign"
                                                class="form-control form-control-sm req-field" data-label="Signature"
                                                accept="image/*">
                                            <span class="text-danger small field-error-msg d-block mt-1"
                                                data-for="sign"></span>
                                        </div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">10th
                                                Marksheet
                                                (.pdf)</label><input type="file" name="tenthmarksheet"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">12th
                                                Marksheet
                                                (.pdf)</label><input type="file" name="twelvethmarksheet"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Graduation
                                                Cert
                                                (.pdf)</label><input type="file" name="graduationcertificate"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">PG
                                                Certificate
                                                (.pdf)</label><input type="file" name="pgcertificate"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Other Docs
                                                (.pdf)</label><input type="file" name="otherdoc"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                    </div>

                                    <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                            class="fas fa-user-shield me-1"></i> Nominee Documents</h6>
                                    <div class="row g-3">
                                        <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                                Aadhar
                                                (.pdf)</label><input type="file" name="nom_aadharcard"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Nominee PAN
                                                (.pdf)</label><input type="file" name="nom_pancard"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                                Bank
                                                Passbook</label><input type="file" name="nom_bankpassbook"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                                Driving
                                                License</label><input type="file" name="nom_drivinglicense"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                                Passport
                                                (.pdf)</label><input type="file" name="nom_passport"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                                Photo
                                                (Img)</label><input type="file" name="nom_passport_photo"
                                                class="form-control form-control-sm" accept="image/*"></div>
                                        <div class="col-md-4">
                                            <label class="form-label text-secondary small">Nominee Signature (5KB-20KB,
                                                Img)</label>
                                            <input type="file" name="nom_signature_photo"
                                                id="f_nom_signature_photo" class="form-control form-control-sm"
                                                accept="image/jpeg,image/png,image/webp">
                                        </div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                                10th
                                                (.pdf)</label><input type="file" name="nom_tenthmarksheet"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                                12th
                                                (.pdf)</label><input type="file" name="nom_twelvethmarksheet"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                                Grad Cert
                                                (.pdf)</label><input type="file" name="nom_graduationcertificate"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Nominee PG
                                                Cert
                                                (.pdf)</label><input type="file" name="nom_pgcertificate"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                        <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                                Other
                                                Docs</label><input type="file" name="nom_otherdoc"
                                                class="form-control form-control-sm" accept=".pdf"></div>
                                    </div>

                                    <div class="col-12 mt-4 pt-3 border-top" id="employment_status_section">
                                        <h6 class="text-primary fw-bold mb-3"><i class="fas fa-info-circle me-1"></i>
                                            Employment Status & Weekly Off</h6>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label text-secondary small">Associate Status</label>
                                                <select name="status" id="f_status" class="form-select fw-bold">
                                                    <option value="active" class="text-success">Active</option>
                                                    <option value="inactive" class="text-danger">Inactive</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label text-secondary small">Associate Employment
                                                    Status</label>
                                                <select name="mem_status" id="f_mem_status"
                                                    class="form-select fw-bold text-primary">
                                                    <option value="On Board">On Board</option>
                                                    <option value="Probation">Probation</option>
                                                    <option value="Transferred">Transferred</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label text-secondary small text-primary fw-bold">Weekly
                                                    Off
                                                    Day</label>
                                                <select name="weekly_off_day" id="f_weekly_off_day"
                                                    class="form-select border-primary fw-bold auto-fill-field">
                                                    <option value="Sunday">Sunday</option>
                                                    <option value="Monday">Monday</option>
                                                    <option value="Tuesday" selected>Tuesday</option>
                                                    <option value="Wednesday">Wednesday</option>
                                                    <option value="Thursday">Thursday</option>
                                                    <option value="Friday">Friday</option>
                                                    <option value="Saturday">Saturday</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label text-secondary small text-primary fw-bold">Off
                                                    Day
                                                    From</label>
                                                <input type="date" name="weekly_off_start_date"
                                                    id="f_weekly_off_start"
                                                    class="form-control border-primary auto-fill-field">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label text-secondary small text-primary fw-bold">Off
                                                    Day To
                                                    <span class="text-muted"
                                                        style="font-size:10px;">(Optional)</span></label>
                                                <input type="date" name="weekly_off_end_date" id="f_weekly_off_end"
                                                    class="form-control border-primary auto-fill-field">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="modal-footer bg-light border-top d-flex flex-wrap justify-content-between gap-2">
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-secondary px-3"
                                        data-bs-dismiss="modal">Cancel</button>
                                    <button type="button" class="btn btn-outline-primary px-3" id="prevTabBtn"
                                        style="display:none;">
                                        <i class="fas fa-arrow-left me-1"></i> Previous
                                    </button>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-primary px-4 shadow-sm fw-bold"
                                        id="saveNextTabBtn">
                                        Save & Next <i class="fas fa-arrow-right ms-1"></i>
                                    </button>
                                    <button type="submit" class="btn btn-success px-4 shadow-sm fw-bold"
                                        id="finalSubmitBtn" disabled>
                                        <i class="fas fa-check-circle me-1"></i> Final Submit
                                    </button>
                                </div>
                            </div>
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
        $(document).ready(function() {
            $.fn.dataTable.ext.errMode = 'none';

            let mode = 'add';
            let sysContext = null;
            let isMasterAdmin = false;
            let isUserAdmin = false;
            let transferredUsersList = [];

            $('#t_company').on('input change', function() {
                let val = $(this).val().trim();
                if (val.length >= 3) {
                    $.ajax({
                        url: `/api/v1/members/search-companies?q=${val}`,
                        type: 'GET',
                        success: function(res) {
                            let topts = '';
                            res.data.forEach(c => {
                                topts +=
                                    `<option value="${c.id}">${c.company_name}</option>`;
                            });
                            $('#tCompanyList').html(topts);
                        }
                    });
                }
            });

            $('#t_company').on('change', function() {
                let cid = $(this).val();
                if (cid) {
                    $.ajax({
                        url: `/api/v1/members/transferred?company_id=${cid}`,
                        type: 'GET',
                        success: function(res) {
                            transferredUsersList = res.data;
                            let opts = '';
                            res.data.forEach(m => {
                                let displayId = m.member_id || m.emp_id || 'N/A';
                                let displayName = m.member_name || m.name || 'Unknown';
                                let tag = m.source_type === 'employee' ? '(Employee)' :
                                    '(Member)';
                                opts +=
                                    `<option value="${displayName} ${tag} - ${displayId}" data-id="${m.id}" data-type="${m.source_type}">`;
                            });
                            $('#tMemberList').html(opts);
                        }
                    });
                }
            });

            $('#t_member').on('input change', function() {
                let val = $(this).val();
                let selectedOption = $('#tMemberList option').filter(function() {
                    return this.value === val;
                });

                if (selectedOption.length > 0 && transferredUsersList.length > 0) {
                    let memId = selectedOption.attr('data-id');
                    let sType = selectedOption.attr('data-type');
                    let d = transferredUsersList.find(m => m.id == memId && m.source_type == sType);

                    if (d) {
                        $('#f_is_transfer').val('1');
                        $('#f_transfer_old_id').val(d.id);
                        $('#f_transfer_source_type').val(d.source_type);

                        if (d.blood_group) $('#f_blood').val(d.blood_group);
                        if (d.grade) $('select[name="grade"]').val(d.grade);
                        if (d.status) $('#f_status').val(d.status);
                        if (d.mem_status) $('#f_mem_status').val(d.mem_status);
                        if (d.gender) $(`input[name="gender"][value="${d.gender}"]`).prop('checked', true);
                        if (d.marital_status) $(`input[name="marital_status"][value="${d.marital_status}"]`)
                            .prop('checked', true);

                        if (sType === 'employee') {
                            $('#f_name').val(d.name || d.full_name || '');
                            $('#f_mobile').val(d.mobile_no || d.phone || '');
                            $('#f_pan').val(d.pan_no || d.pan || '');
                            $('#f_aadhar').val(d.aadhar_no || d.aadhar || '');
                            $('#f_doj').val(d.joining_date || '');
                        } else {
                            $('#f_name').val(d.member_name || '');
                            $('#f_mobile').val(d.mobile || '');
                            $('#f_pan').val(d.pan_number || '');
                            $('#f_aadhar').val(d.aadhar_number || '');
                            $('#f_doj').val(d.doj || '');
                        }

                        $('#f_email').val(d.email || '');
                        $('#f_dob').val(d.dob || d.date_of_birth || '');
                        $('#f_father_name').val(d.father_name || d.so_do_name || d.husband_name || '');
                        $('#f_mother').val(d.parents_name || d.mother_name || '');
                        $('#f_native').val(d.native_place || d.birth_place || '');
                        $('#f_city').val(d.city || d.town || d.village || '');
                        $('#f_address').val(d.address || d.permanent_address || '');
                        $('#f_pincode').val(d.pincode || d.pin_code || '');
                    }
                }
            });

            // Portal ke hisaab se exact token nikalein
            let currentPortal = window.location.pathname.split('/')[1] || 'admin';
            let activeToken = '';
            if (currentPortal === 'employee') {
                activeToken = localStorage.getItem('emp_token') || localStorage.getItem('admin_token');
            } else if (currentPortal === 'member') {
                activeToken = localStorage.getItem('member_token');
            } else {
                activeToken = localStorage.getItem('admin_token');
            }

            let hasMemberAdminPower = false;

            $.ajax({
                url: '/api/v1/context',
                type: 'GET',
                async: false,
                headers: activeToken ? {
                    'Authorization': 'Bearer ' + activeToken
                } : {},
                success: function(res) {
                    sysContext = res;
                    isMasterAdmin = Boolean(
                        sysContext.is_god || ['ceo', 'developer', 'admin', 'delegated_admin']
                        .includes(sysContext.role_level)
                    );
                    isUserAdmin = isMasterAdmin || ['director', 'branch_manager'].includes(sysContext
                        .role_level);

                    let privMods = Array.isArray(sysContext.privileged_modules) ? sysContext
                        .privileged_modules : [];
                    hasMemberAdminPower = isMasterAdmin || (
                        Boolean(sysContext.is_privileged) &&
                        (privMods.includes('*') || privMods.includes('member') || privMods.includes(
                            'members'))
                    );
                }
            });

            $('#f_company').select2({
                ajax: {
                    url: '/api/v1/members/search-companies',
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            q: params.term || ''
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: $.map(data.data, function(item) {
                                return {
                                    text: item.company_name,
                                    id: item.id
                                };
                            })
                        };
                    }
                },
                minimumInputLength: 0,
                dropdownParent: $('#memberModal')
            });

            $('#f_branch').select2({
                ajax: {
                    url: '/api/v1/members/search-branches',
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            q: params.term || '',
                            company_id: $('#f_company').val()
                        };
                    },
                    processResults: function(data) {
                        let results = $.map(data.data, function(item) {
                            return {
                                text: item.branch_name,
                                id: item.id
                            };
                        });
                        let compId = $('#f_company').val();
                        if (compId) results.unshift({
                            id: 'HO_' + compId,
                            text: 'Head Office'
                        });
                        return {
                            results: results
                        };
                    }
                },
                minimumInputLength: 0,
                dropdownParent: $('#memberModal')
            });

            $('#f_department').select2({
                ajax: {
                    url: '/api/v1/members/search-departments',
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            q: params.term || '',
                            company_id: $('#f_company').val(),
                            branch_id: $('#f_branch').val()
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: $.map(data.data, function(item) {
                                return {
                                    text: item.department_name,
                                    id: item.id
                                };
                            })
                        };
                    }
                },
                minimumInputLength: 0,
                dropdownParent: $('#memberModal')
            });

            $('#f_sponsor_id').select2({
                ajax: {
                    url: '/api/v1/members/search-sponsor',
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            q: params.term || '',
                            // 🔥 NAYA: Company aur Branch dropdown ki value pass karein
                            company_id: $('#f_company').val(),
                            branch_id: $('#f_branch').val()
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: $.map(data.data, function(item) {
                                return {
                                    text: item.member_id + ' - ' + item.member_name,
                                    id: item.member_id,
                                    name: item.member_name
                                };
                            })
                        };
                    }
                },
                minimumInputLength: 0,
                dropdownParent: $('#memberModal'),
                tags: true
            }).on('select2:select', function(e) {
                let sponsorName = e.params.data.name || 'Unknown';
                let sponsorId = e.params.data.id;
                if (sponsorId.includes(' - ')) sponsorId = sponsorId.split(' - ')[0];
                $('#f_sponsor_name').val(sponsorName);
                loadDesignationsBySponsor(sponsorId);
            }).on('select2:clear', function(e) {
                $('#f_sponsor_name').val('');
                loadDesignationsBySponsor(null);
            });

            function loadDesignationsBySponsor(sponsorId = null, overrideDeptId = null, selectedDesignation = null, editingMemberId = null) {
                let deptId = overrideDeptId || $('#f_department').val();
                if (!deptId) return;
                $.ajax({
                    url: '/api/v1/members/available-designations',
                    type: 'GET',
                    data: {
                        sponsor_id: sponsorId,
                        department_id: deptId,
                        member_id: editingMemberId
                    },
                    success: function(res) {
                        let options = '<option value="">-- Select Designation --</option>';
                        let foundSelected = false;

                        (res.data || []).forEach(function(item) {
                            if (selectedDesignation && item.designation_name === selectedDesignation) {
                                foundSelected = true;
                            }
                            options += `<option value="${item.designation_name}">${item.designation_name}</option>`;
                        });

                        // Agar edit mode mein purana saved designation list mein na ho, to use bhi add kar do
                        if (selectedDesignation && !foundSelected) {
                            options += `<option value="${selectedDesignation}">${selectedDesignation}</option>`;
                        }

                        $('#designation').html(options);

                        if (selectedDesignation) {
                            $('#designation').val(selectedDesignation).trigger('change');
                        }
                    }
                });
            }

            function fetchNextMemberId(compId) {
                if (mode === 'add' && !window.isEditLoading && compId) {
                    $.ajax({
                        url: '/api/v1/members/next-id?company_id=' + compId,
                        type: 'GET',
                        success: function(response) {
                            $('#f_member_id').val(response.next_id);
                        }
                    });
                }
            }

            function setLockedOption(selector, url, id, fallbackText) {
                if (!id) return;
                if (id.toString().startsWith('HO_')) {
                    $(selector).empty().append(new Option('Head Office', id, true, true)).trigger('change').prop(
                        'disabled', true);
                    return;
                }
                $.get(url + '/' + id, function(res) {
                    let text = res.data.company_name || res.data.branch_name || res.data.department_name ||
                        fallbackText;
                    $(selector).empty().append(new Option(text, id, true, true)).trigger('change').prop(
                        'disabled', true);
                }).fail(function() {
                    $(selector).empty().append(new Option(fallbackText, id, true, true)).trigger('change')
                        .prop('disabled', true);
                });
            }

            function applyRoleUI() {
                if (!sysContext) return;
                $('#f_company, #f_branch, #f_department, #f_sponsor_id').prop('disabled', false);
                $('#manual_series_div').hide();
                if (isMasterAdmin) $('#manual_series_div').show();

                if (sysContext.is_member || sysContext.role_level === 'member') {
                    setLockedOption('#f_company', '/api/v1/companies', sysContext.company_id, 'Your Company');
                    let branchVal = sysContext.branch_id || 'HO_' + sysContext.company_id;
                    setLockedOption('#f_branch', '/api/v1/branches', branchVal, 'Your Branch');
                    setLockedOption('#f_department', '/api/v1/departments', sysContext.department_id, 'Your Dept');
                    fetchNextMemberId(sysContext.company_id);
                    if (sysContext.profile_id) {
                        $.get('/api/v1/members/search-sponsor', {
                            q: sysContext.profile_id
                        }, function(res) {
                            if (res.data && res.data.length > 0) {
                                let me = res.data[0];
                                let optionText = me.member_id + ' - ' + me.member_name;
                                $('#f_sponsor_id').empty().append(new Option(optionText, me.member_id, true,
                                    true)).trigger('change').prop('disabled', true);
                                $('#f_sponsor_name').val(me.member_name).prop('readonly', true);
                                loadDesignationsBySponsor(me.member_id, sysContext.department_id);
                            } else {
                                $('#f_sponsor_id').empty().append(new Option(sysContext.profile_id,
                                    sysContext.profile_id, true, true)).trigger('change').prop(
                                    'disabled', true);
                                $('#f_sponsor_name').val('Self / Sponsor').prop('readonly', true);
                                loadDesignationsBySponsor(sysContext.profile_id, sysContext.department_id);
                            }
                        });
                    }
                } else if (sysContext.is_employee) {
                    setLockedOption('#f_company', '/api/v1/companies', sysContext.company_id, 'Company');
                    let branchVal = sysContext.branch_id || 'HO_' + sysContext.company_id;
                    setLockedOption('#f_branch', '/api/v1/branches', branchVal, 'Branch');
                    fetchNextMemberId(sysContext.company_id);
                } else if (sysContext.is_director) {
                    setLockedOption('#f_company', '/api/v1/companies', sysContext.company_id, 'Company');
                    fetchNextMemberId(sysContext.company_id);
                }
            }

            window.openModal = function(type, id = null) {
                mode = type;
                if ($('#memberForm').length === 0) {
                    alert('Please go to the main Member Details page to register or edit members.');
                    return;
                }

                $('#memberForm')[0].reset();
                clearFormValidationErrors();
                $('#edit_id').val('');
                $('#form_method').val('POST');
                $('#f_is_transfer').val('0');
                $('#f_transfer_old_id, #f_transfer_source_type').val('');

                $('#f_company, #f_branch, #f_department, #f_sponsor_id').empty().trigger('change');
                $('#f_sponsor_name').prop('readonly', true).addClass('bg-light').val('');
                $('#modalTitle').text(type === 'add' ? 'Register Member' : 'Edit Member');
                $('.file-preview-wrapper').hide().find('.preview-content').empty();
                $('.nav-tabs button:first').tab('show');

                $('#is_transferred').prop('checked', false).trigger('change');
                window.isEditLoading = false;

                if (type === 'add') {
                    $('.password-edit-div').hide();
                    $('.password-gen-div').show();
                    $('#employment_status_section').hide();
                    $('#transferred_section').show();
                    $('#bank-container').empty();
                    bankIndex = 0;
                    appendBankRow();
                    applyRoleUI();
                    if (typeof loadDesignationsBySponsor === "function" && (!sysContext.is_member && sysContext
                            .role_level !== 'member')) {
                        loadDesignationsBySponsor(null);
                    }
                } else {
                    $('.password-edit-div').show();
                    $('.password-gen-div').hide();
                    $('#employment_status_section').show();
                    $('#manual_series_div').hide();
                    $('#transferred_section').hide();

                    $.get({
                        url: `/api/v1/members/${id}`,
                        success: function(res) {
                            window.isEditLoading = true;
                            let d = res.data;
                            $('#edit_id').val(d.id);
                            $('#form_method').val('PUT');

                            if (d.company_id && d.company) $('#f_company').empty().append(
                                    new Option(d.company.company_name, d.company_id, true, true))
                                .trigger('change');
                            if (d.branch_id === null) $('#f_branch').empty().append(new Option(
                                'Head Office', 'HO_' + d.company_id, true, true)).trigger(
                                'change');
                            else if (d.branch) $('#f_branch').empty().append(new Option(d.branch
                                .branch_name, d.branch_id, true, true)).trigger('change');

                            if (d.department) $('#f_department').empty().append(new Option(d
                                    .department.department_name, d.department_id, true, true))
                                .trigger('change');
                            if (d.sponsor_id) {
                                $('#f_sponsor_id').empty().append(new Option(d.sponsor_id, d
                                    .sponsor_id, true, true)).trigger('change');
                                $('#f_sponsor_name').val(d.sponsor_name);
                            }

                            loadDesignationsBySponsor(
                                d.sponsor_id || null,
                                d.department_id || null,
                                d.designation || null,
                                d.member_id || null
                            );

                            $('#bank-container').empty();
                            bankIndex = 0;
                            if (d.banks && d.banks.length > 0) d.banks.forEach((bank, i) => {
                                appendBankRow(bank, i);
                                bankIndex = i + 1;
                            });
                            else appendBankRow();

                            Object.keys(d).forEach(key => {
                                let input = $(`#memberForm [name="${key}"]`);
                                if (input.length) {
                                    if (input.attr('type') === 'file' && d[key] && typeof d[
                                            key] === 'string') {
                                        let wrapper = input.next('.file-preview-wrapper');
                                        let content = wrapper.find('.preview-content');
                                        let fileUrl = d[key].startsWith('http') ? d[key] :
                                            '/' + d[key];
                                        let ext = d[key].split('.').pop().toLowerCase();

                                        if (['jpg', 'jpeg', 'png', 'webp', 'bmp', 'gif']
                                            .includes(ext)) {
                                            content.html(
                                                `<a href="${fileUrl}" target="_blank"><img src="${fileUrl}" style="max-height:80px; border-radius:6px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"></a>`
                                            );
                                        } else {
                                            content.html(
                                                `<a href="${fileUrl}" target="_blank" class="p-2 small fw-bold text-primary text-decoration-none"><i class="fas fa-file-pdf me-2 text-danger"></i>View Uploaded File</a>`
                                            );
                                        }
                                        wrapper.slideDown();
                                    } else if (input.attr('type') !== 'radio' && input.attr(
                                            'type') !== 'file' && typeof d[key] !==
                                        'object' && d[key] !== null) {
                                        if (!input.hasClass('select2-ajax')) {
                                            input.val(d[key]);
                                        }
                                    }
                                }
                            });

                            // Add this inside success: function(res) of your Edit ajax call
                            let commStr = d.communication_address || '';
                            let corrStr = d.correspondence_address || '';

                            $('#comm_ward_no, #comm_mohalla, #comm_panchayat, #comm_po, #comm_ps, #comm_block, #comm_district, #comm_state, #comm_pincode, #comm_landmark')
                                .val('');
                            $('#corr_ward_no, #corr_mohalla, #corr_panchayat, #corr_po, #corr_ps, #corr_block, #corr_district, #corr_state, #corr_pincode, #corr_landmark')
                                .val('');
                            $('#same_as_comm').prop('checked', false);

                            function fillAddressFields(addrStr, prefix) {
                                if (!addrStr) return;
                                addrStr.split(',').forEach(part => {
                                    let splitData = part.split(':-');
                                    if (splitData.length >= 2) {
                                        let label = splitData[0].trim().toLowerCase();
                                        let val = splitData.slice(1).join(':-').trim();
                                        if (val === 'N/A') val = '';

                                        if (['ward no', 'ward no/house', 'ward no/house no'].includes(label)) $(`#${prefix}_ward_no`).val(val);
                                        else if (label === 'mohalla/village') $(`#${prefix}_mohalla`).val(val);
                                        else if (['panchayat', 'panchayat/circle'].includes(label)) $(`#${prefix}_panchayat`).val(val);
                                        else if (['post office', 'p.o'].includes(label)) $(`#${prefix}_po`).val(val);
                                        else if (['police station', 'p.s.'].includes(label)) $(`#${prefix}_ps`).val(val);
                                        else if (['block/circle', 'block'].includes(label)) $(`#${prefix}_block`).val(val);
                                        else if (label === 'district') $(`#${prefix}_district`).val(val);
                                        else if (label === 'state') $(`#${prefix}_state`).val(val);
                                        else if (label === 'pincode') $(`#${prefix}_pincode`).val(val);
                                        else if (label === 'landmark') $(`#${prefix}_landmark`).val(val);
                                    }
                                });
                            }

                            fillAddressFields(commStr, 'comm');
                            fillAddressFields(corrStr, 'corr');

                            if (commStr !== '' && commStr === corrStr) {
                                $('#same_as_comm').prop('checked', true);
                            }
                            populateNomineeAddressJson(d.nominee_address_json);

                            if (d.gender) $(`input[name="gender"][value="${d.gender}"]`).prop(
                                'checked', true);
                            if (d.marital_status) $(
                                    `input[name="marital_status"][value="${d.marital_status}"]`)
                                .prop('checked', true);

                            applyRoleUI();
                            clearFormValidationErrors();
                            setTimeout(() => {
                                window.isEditLoading = false;
                                updateStepperButtons();
                                validateFinalSubmitState(false);
                            }, 800);
                        }
                    });
                }
                $('#memberModal').modal('show');
            };

            $(document).on('click', '.edit-btn', function() {
                openModal('edit', $(this).data('id'));
            });

            let p = (sysContext && sysContext.permissions) ? sysContext.permissions : (window.userPerms || []);
            let hasView = isMasterAdmin || p.includes('member_view') || p.includes('members_view');
            let table = null;

            if (!hasView) {
                $('.card.d-none.d-md-block').hide();
                $('#mobileCardsContainer').hide();
                $('#mobileSearch').hide();
                $('#mobileExcelBtn').hide();
            } else {
                table = $('#memberTable').DataTable({
                    language: {
                        infoFiltered: ""
                    },
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: '/api/v1/members', // directory page par '/api/v1/members/all-time-records'
                        data: function(d) {
                            d.company_id = $('#filter_company_id').val() || '';
                            d.branch_id = $('#filter_branch_id').val() || '';
                        }
                    },
                    dom: '<"row mb-3"<"col-md-6"B><"col-md-6"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>',
                    buttons: [],
                    order: [
                        [1, 'desc']
                    ],
                    columns: [{
                            data: 'id',
                            orderable: false,
                            searchable: false,
                            className: 'text-center',
                            render: function(data) {
                                let hasDelete = isMasterAdmin || p.includes('member_delete') || p
                                    .includes('members_delete');
                                if (!hasDelete)
                                    return `<i class="fas fa-lock text-muted small"></i>`;
                                return `<input type="checkbox" class="form-check-input member-checkbox" value="${data}">`;
                            }
                        },
                        {
                            data: 'member_id',
                            render: d => `<span class="fw-bold text-primary">${d}</span>`
                        },
                        {
                            data: 'branch_id',
                            render: (d, t, row) => {
                                let compName = row.company ? row.company.company_name :
                                    'Master Company';
                                let bName = (row.branch_id === null) ? 'Head Office' : (row.branch ?
                                    row.branch.branch_name : 'N/A');
                                return `<div class="small fw-bold text-primary"><i class="fas fa-building me-1"></i> ${compName}</div><div class="small text-muted"><i class="fas fa-map-marker-alt text-danger me-1"></i> ${bName}</div>`;
                            }
                        },
                        {
                            data: 'member_name'
                        },
                        {
                            data: 'sponsor_id',
                            render: d => d ? d : 'N/A'
                        },
                        {
                            data: 'doj'
                        },
                        {
                            data: 'status',
                            render: function(d, type, row) {
                                if (row.deleted_at)
                                    return `<span class="badge bg-dark shadow-sm">Deleted</span>`;
                                if (d === 'draft')
                                    return `<span class="badge bg-secondary shadow-sm">Draft (Incomplete)</span>`;
                                if (d === 'pending')
                                    return `<span class="badge bg-warning text-dark shadow-sm">Pending</span>`;
                                if (d === 'active')
                                    return `<span class="badge bg-success shadow-sm">Active</span>`;
                                return `<span class="badge bg-danger shadow-sm">Inactive</span>`;
                            }
                        },
                        {
                            data: 'deleted_by_name',
                            visible: hasMemberAdminPower,
                            orderable: false,
                            searchable: false,
                            render: function(d, type, row) {
                                if (!row.deleted_at) return '<span class="text-muted small">-</span>';
                                return `<span class="badge bg-danger-subtle text-danger border border-danger-subtle">${d || row.deleted_by || 'Deleted'}</span>`;
                            }
                        },
                        {
                            data: 'id',
                            orderable: false,
                            className: 'text-end text-nowrap',
                            render: function(d, type, row) {
                                let hasEdit = isMasterAdmin || p.includes('member_edit') || p
                                    .includes('members_edit');
                                let hasAppr = isMasterAdmin || p.includes('member_appr') || p
                                    .includes('members_appr');
                                let hasRej = isMasterAdmin || p.includes('member_rej') || p
                                    .includes('members_rej');

                                let btns =
                                    `<button type="button" class="btn btn-sm btn-light text-info me-1 view-btn" data-id="${d}"><i class="fas fa-eye"></i></button>`;
                                // Desktop Table Action Column me:
                                if (hasMemberAdminPower) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-secondary me-1 kyc-print-btn" data-id="${d}" title="Registration Form / KYC"><i class="fas fa-file-pdf"></i></button>`;
                                if (hasEdit) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-primary me-1 edit-btn" data-id="${d}"><i class="fas fa-edit"></i></button>`;
                                if (row.status === 'pending') {
                                    if (hasAppr) btns +=
                                        `<button type="button" class="btn btn-sm btn-success me-1 appr-btn" data-id="${d}" title="Approve"><i class="fas fa-check"></i></button>`;
                                    if (hasRej) btns +=
                                        `<button type="button" class="btn btn-sm btn-warning me-1 rej-btn" data-id="${d}" title="Reject"><i class="fas fa-times"></i></button>`;
                                }
                                if (row.deleted_at) {
                                    if (hasMemberAdminPower) {
                                        btns += `<button type="button" class="btn btn-sm btn-success me-1 restore-btn" data-id="${d}" title="Restore Member"><i class="fas fa-undo"></i></button>`;
                                    }
                                    return `<div class="d-flex justify-content-end flex-nowrap">${btns}</div>`;
                                }
                                return `<div class="d-flex justify-content-end flex-nowrap">${btns}</div>`;
                            }
                        }
                    ],
                    drawCallback: function(settings) {
                        let api = this.api();
                        let rows = api.rows({
                            page: 'current'
                        }).data();
                        let mobileHtml = '';

                        if (rows.length === 0) {
                            $('#mobileCardsContainer').html(
                                '<div class="alert alert-light text-center border mt-3 shadow-sm rounded">No records found</div>'
                            );
                            return;
                        }

                        rows.each(function(row) {
                            let compName = (row.branch_id === null) ? (row.company ? row.company
                                .company_name : 'Master Company') : (row.branch ? row.branch
                                .company.company_name : 'N/A');
                            let bName = (row.branch_id === null) ? 'Head Office' : (row.branch ?
                                row.branch.branch_name : 'N/A');

                            let statusBadge = '';
                            if (row.status === 'pending') statusBadge =
                                `<span class="badge bg-warning text-dark px-2 py-1">Pending</span>`;
                            else if (row.status === 'active') statusBadge =
                                `<span class="badge bg-success px-2 py-1">Active</span>`;
                            else statusBadge =
                                `<span class="badge bg-danger px-2 py-1">Inactive</span>`;

                            let hasEdit = isMasterAdmin || p.includes('member_edit') || p
                                .includes('mem_dir_edit');
                            let hasDelete = isMasterAdmin || p.includes('member_delete') || p
                                .includes('mem_dir_delete');

                            let actionBtns =
                                `<button class="btn btn-sm btn-light text-info view-btn border me-1" data-id="${row.id}"><i class="fas fa-eye"></i> View</button>`;
                            if (hasMemberAdminPower) actionBtns +=
                                `<button class="btn btn-sm btn-light text-secondary kyc-print-btn border me-1" data-id="${row.id}"><i class="fas fa-file-pdf"></i> KYC</button>`;
                            if (hasEdit) actionBtns +=
                                `<button class="btn btn-sm btn-light text-primary edit-btn border" data-id="${row.id}"><i class="fas fa-edit"></i> Edit</button>`;

                                if (row.deleted_at && hasMemberAdminPower) {
                                actionBtns += `<button class="btn btn-sm btn-success restore-btn border ms-1" data-id="${row.id}"><i class="fas fa-undo"></i> Restore</button>`;
                            }
                            let deletedByHtml = (row.deleted_at && hasMemberAdminPower)
                                ? `<div class="small text-danger fw-bold mb-1"><i class="fas fa-user-times me-2"></i> Deleted By: ${row.deleted_by_name || row.deleted_by || 'N/A'}</div>`
                                : '';
                            let checkHtml = hasDelete ?
                                `<input type="checkbox" class="form-check-input member-checkbox me-2" value="${row.id}" style="transform: scale(1.2);">` :
                                `<i class="fas fa-lock text-muted small me-2"></i>`;

                            mobileHtml += `
                        <div class="mobile-item">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <div class="fw-bold text-primary fs-6 d-flex align-items-center">
                                    ${checkHtml} 
                                    ${row.member_id}
                                </div>
                                <div>${statusBadge}</div>
                            </div>
                            <div class="fw-bold mb-2 text-dark">${row.member_name}</div>
                            <div class="small text-muted mb-1"><i class="fas fa-building me-2 text-warning"></i> ${compName} - ${bName}</div>
                            <div class="small text-muted mb-1"><i class="fas fa-user-tie me-2 text-primary"></i> ${row.sponsor_id || 'N/A'}</div>
                            <div class="small text-muted mb-2"><i class="fas fa-phone me-2 text-success"></i> ${row.mobile || 'N/A'}</div>
                            <div class="small text-muted mb-2"><i class="fas fa-phone me-2 text-success"></i> ${deletedByHtml}</div>
                            <div class="d-flex justify-content-end mt-2 pt-2">
                                ${actionBtns}
                            </div>
                        </div>
                    `;
                        });
                        $('#mobileCardsContainer').html(mobileHtml);
                    }
                });
            }

            const TAB_ORDER = ['#tab-personal', '#tab-bank', '#tab-nominee', '#tab-docs'];

            function updateStepperButtons() {
                let activePaneId = '#' + $('#memberModal .tab-pane.active').attr('id');
                let idx = TAB_ORDER.indexOf(activePaneId);

                $('#prevTabBtn').toggle(idx > 0);
                $('#saveNextTabBtn').toggle(idx < TAB_ORDER.length - 1);
                validateFinalSubmitState();
                updateTabLockUI();
            }

            function isTabValidSilent(tabSelector) {
                let valid = true;
                let checkedRadios = {};

                $(`${tabSelector} .req-field, ${tabSelector} [required]`).each(function() {
                    let el = $(this);
                    if (el.is(':hidden') && !el.hasClass('select2-hidden-accessible')) return;

                    let name = el.attr('name') || '';
                    let ok = false;

                    if (el.attr('type') === 'radio') {
                        if (checkedRadios[name]) return;
                        checkedRadios[name] = true;
                        ok = $(`${tabSelector} [name="${name}"]:checked`).length > 0;
                    } else if (el.attr('type') === 'file') {
                        let hasNew = this.files && this.files.length > 0;
                        let hasOld = Boolean($(`#existing_doc_${name}`).val()) || el.nextAll('.file-preview-wrapper').first().is(':visible');
                        ok = hasNew || hasOld;
                    } else {
                        ok = (el.val() || '').toString().trim() !== '';
                    }

                    if (!ok) {
                        valid = false;
                        return false;
                    }
                });

                // Bank tab ke liye kam se kam 1 bank row ke mandatory fields check
                if (valid && tabSelector === '#tab-bank') {
                    let firstBankRow = $('#bank-container .bank-row').first();
                    if (!firstBankRow.length) {
                        valid = false;
                    } else {
                        firstBankRow.find('input, select').each(function() {
                            if (($(this).val() || '').toString().trim() === '') {
                                valid = false;
                                return false;
                            }
                        });
                    }
                }

                return valid;
            }

            function updateTabLockUI() {
                let firstIncompleteIdx = TAB_ORDER.length;
                for (let i = 0; i < TAB_ORDER.length; i++) {
                    if (!isTabValidSilent(TAB_ORDER[i])) {
                        firstIncompleteIdx = i;
                        break;
                    }
                }

                TAB_ORDER.forEach((selector, idx) => {
                    let tabBtn = $(`#memberModal button[data-bs-target="${selector}"]`);
                    // Agar saare tabs complete hain ya idx <= firstIncompleteIdx hai to unlocked, warna locked
                    let isLocked = idx > firstIncompleteIdx;
                    tabBtn.toggleClass('opacity-50', isLocked);
                    tabBtn.attr('data-locked', isLocked ? '1' : '0');
                });
            }

            // Tab click hone par aage jaane se pehle lock/validation check
            $('#memberModal button[data-bs-toggle="tab"]').on('show.bs.tab', function(e) {
                if (window.isEditLoading) return;

                let targetSelector = $(e.target).attr('data-bs-target');
                let targetIdx = TAB_ORDER.indexOf(targetSelector);
                let currentPaneId = '#' + $('#memberModal .tab-pane.active').attr('id');
                let currentIdx = TAB_ORDER.indexOf(currentPaneId);

                // Peeche wale tab par jaana hamesha allow hai
                if (targetIdx <= currentIdx) return;

                // Aage wale tab par jaane ke liye usse pehle ke saare tabs valid hone chahiye
                for (let i = 0; i < targetIdx; i++) {
                    if (!isTabValidSilent(TAB_ORDER[i])) {
                        e.preventDefault();
                        if (i !== currentIdx) {
                            $(`#memberModal button[data-bs-target="${TAB_ORDER[i]}"]`).tab('show');
                        }
                        validateTabFields(TAB_ORDER[i]);
                        return;
                    }
                }
            });

            $('#memberModal button[data-bs-toggle="tab"]').on('shown.bs.tab', function() {
                updateStepperButtons();
                updateTabLockUI();
            });

            $('#prevTabBtn').on('click', function() {
                let activePaneId = '#' + $('#memberModal .tab-pane.active').attr('id');
                let idx = TAB_ORDER.indexOf(activePaneId);
                if (idx > 0) {
                    $(`#memberModal button[data-bs-target="${TAB_ORDER[idx - 1]}"]`).tab('show');
                }
            });

            function saveMemberForm(isDraft, nextTabSelector = null) {
                $('#f_is_draft').val(isDraft ? '1' : '0');
                $('#f_company, #f_branch, #f_department, #f_sponsor_id').prop('disabled', false);

                let formData = new FormData($('#memberForm')[0]);
                let id = $('#edit_id').val();
                let url = (mode === 'add' && !id) ? '/api/v1/members' : `/api/v1/members/${id}`;
                if (id) formData.append('_method', 'PUT');

                let btn = isDraft ? $('#saveNextTabBtn') : $('#finalSubmitBtn');
                let oldHtml = btn.html();
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        btn.prop('disabled', false).html(oldHtml);
                        if (res.id) {
                            $('#edit_id').val(res.id);
                            mode = 'edit';
                        }
                        if (table) table.ajax.reload(null, false);
                        applyRoleUI();

                        if (isDraft && nextTabSelector) {
                            $(`#memberModal button[data-bs-target="${nextTabSelector}"]`).tab('show');
                            updateStepperButtons();
                        } else {
                            alert(res.message || 'Member submitted successfully!');
                            $('#memberModal').modal('hide');
                        }
                    },
                    error: function(err) {
                        btn.prop('disabled', false).html(oldHtml);
                        applyRoleUI();
                        if (err.status === 422 && err.responseJSON && err.responseJSON.errors) {
                            $('#memberForm .field-error-msg').text('');
                            $('#memberForm .is-invalid').removeClass('is-invalid');
                            $('#memberForm .select2-selection').css('border-color', '');

                            let firstErrEl = null;

                            Object.keys(err.responseJSON.errors).forEach(k => {
                                let msg = err.responseJSON.errors[k][0];

                                // Laravel dot notation (e.g. banks.0.account_no) ko HTML name (banks[0][account_no]) mein convert karein
                                let inputName = k.includes('.') ?
                                    k.replace(/\.(\d+)\./g, '[$1][').replace(/\.([^.]+)$/,
                                        '[$1]') + (k.match(/\.\d+\./) ? ']' : '') :
                                    k;

                                let input = $(`#memberForm [name="${inputName}"]`).first();
                                if (!input.length) input = $(`#memberForm [name="${k}"]`)
                                .first();

                                if (input.length) {
                                    if (!firstErrEl) firstErrEl = input;
                                    input.addClass('is-invalid');

                                    // Agar Select2 hai to uska border bhi red karein
                                    if (input.hasClass('select2-hidden-accessible')) {
                                        input.next('.select2-container').find(
                                            '.select2-selection').css('border-color',
                                            '#dc3545');
                                    }

                                    // Pehle existing span dhundho, nahi mile to usi column ke neeche naya red span bana do
                                    let errSpan = $(
                                        `#memberForm .field-error-msg[data-for="${k}"], #memberForm .field-error-msg[data-for="${inputName}"]`
                                        );
                                    if (errSpan.length) {
                                        errSpan.text(msg);
                                    } else {
                                        let container = input.closest('[class*="col-"]');
                                        if (container.length) {
                                            container.append(
                                                `<span class="text-danger small field-error-msg d-block mt-1" data-for="${inputName}">${msg}</span>`
                                                );
                                        } else {
                                            input.after(
                                                `<span class="text-danger small field-error-msg d-block mt-1" data-for="${inputName}">${msg}</span>`
                                                );
                                        }
                                    }
                                }
                            });

                            if (firstErrEl) {
                                let pane = firstErrEl.closest('.tab-pane');
                                if (pane.length && !pane.hasClass('active')) {
                                    $(`#memberModal button[data-bs-target="#${pane.attr('id')}"]`).tab(
                                        'show');
                                }
                                firstErrEl[0].scrollIntoView({
                                    behavior: 'smooth',
                                    block: 'center'
                                });
                            }

                            alert('Please fill all mandatory fields highlighted in red.');
                        } else {
                            alert(err.responseJSON?.message || 'Error processing request.');
                        }
                    }
                });
            }

            function validateTabFields(tabSelector) {
                let isValid = true;
                let firstInvalidEl = null;
                let checkedRadios = {};

                $(`${tabSelector} .field-error-msg`).text('');
                $(`${tabSelector} .is-invalid`).removeClass('is-invalid');
                $(`${tabSelector} .select2-selection`).css('border-color', '');

                $(`${tabSelector} .req-field, ${tabSelector} [required]`).each(function() {
                    let el = $(this);
                    if (el.is(':hidden') && !el.hasClass('select2-hidden-accessible')) return;

                    let name = el.attr('name') || '';
                    let label = el.data('label') || el.closest('[class*="col-"]').find('label').first()
                        .text().replace('*', '').trim() || 'This field';
                    let ok = false;

                    if (el.attr('type') === 'radio') {
                        if (checkedRadios[name]) return;
                        checkedRadios[name] = true;
                        ok = $(`${tabSelector} [name="${name}"]:checked`).length > 0;
                    } else if (el.attr('type') === 'file') {
                        let hasNew = this.files && this.files.length > 0;
                        let hasOld = Boolean($(`#existing_doc_${name}`).val()) || el.nextAll(
                            '.file-preview-wrapper').first().is(':visible');
                        ok = hasNew || hasOld;
                    } else {
                        ok = (el.val() || '').toString().trim() !== '';
                    }

                    if (!ok) {
                        isValid = false;
                        if (!firstInvalidEl) firstInvalidEl = el;
                        el.addClass('is-invalid');

                        if (el.hasClass('select2-hidden-accessible')) {
                            el.next('.select2-container').find('.select2-selection').css('border-color',
                                '#dc3545');
                        }

                        let msg = `${label} is required.`;
                        let errSpan = $(`${tabSelector} .field-error-msg[data-for="${name}"]`);
                        if (errSpan.length) {
                            errSpan.text(msg);
                        } else {
                            let col = el.closest('[class*="col-"]');
                            if (col.length) {
                                col.append(
                                    `<span class="text-danger small field-error-msg d-block mt-1" data-for="${name}">${msg}</span>`
                                    );
                            } else {
                                el.after(
                                    `<span class="text-danger small field-error-msg d-block mt-1" data-for="${name}">${msg}</span>`
                                    );
                            }
                        }
                    }
                });

                if (!isValid && firstInvalidEl) {
                    firstInvalidEl[0].scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                }
                return isValid;
            }

            $('#saveNextTabBtn').on('click', function() {
                let activePaneId = '#' + $('#memberModal .tab-pane.active').attr('id');
                if (!validateTabFields(activePaneId)) {
                    return; // Blank fields par wahi ruk jayega aur har input ke neeche red error dikhega
                }
                let idx = TAB_ORDER.indexOf(activePaneId);
                let nextTab = (idx >= 0 && idx < TAB_ORDER.length - 1) ? TAB_ORDER[idx + 1] : null;
                saveMemberForm(true, nextTab);
            });

            $('#memberForm').submit(function(e) {
                e.preventDefault();
                if (!validateFinalSubmitState(true)) {
                    alert('Please complete all mandatory fields before Final Submit.');
                    return;
                }
                saveMemberForm(false, null);
            });

            $('#f_member_id, #f_manual_series').on('input change keyup', function() {
                if (window.isEditLoading) return;
                let memIdVal = $('#f_member_id').val().trim().toUpperCase();
                let manualVal = $('#f_manual_series').val();
                let isRoot = false;
                let rootSeries = '001';

                if (manualVal === '1' || memIdVal.endsWith('/001')) {
                    isRoot = true;
                    rootSeries = '001';
                } else if (manualVal === '2' || memIdVal.endsWith('/002')) {
                    isRoot = true;
                    rootSeries = '002';
                } else if (manualVal === '3' || memIdVal.endsWith('/003')) {
                    isRoot = true;
                    rootSeries = '003';
                }

                if (isRoot) {
                    let prefix = 'CMP';
                    if (memIdVal.includes('-M/')) prefix = memIdVal.split('-M/')[0];
                    let defaultSponsor = `${prefix}-M/${rootSeries}`;
                    $('#f_sponsor_id').empty().append(new Option(defaultSponsor, defaultSponsor, true,
                        true)).trigger('change');
                    $('#f_sponsor_name').val('SYSTEM ROOT');
                    loadDesignationsBySponsor(defaultSponsor);
                }
            });

            function generatePassword() {
                let fullName = $('#f_name').val().trim();
                let aadhar = $('#f_aadhar').val().replace(/\D/g, '');
                if (fullName.length < 1 || aadhar.length < 4) {
                    $('#mem_pass_gen').val('');
                    return;
                }
                let firstNamePart = fullName.split(' ')[0].substring(0, 3).toLowerCase();
                let formattedName = firstNamePart.charAt(0).toUpperCase() + firstNamePart.slice(1);
                let aadharLast4 = aadhar.slice(-4);
                $('#mem_pass_gen').val(formattedName + '@' + aadharLast4);
            }
            $('#f_name, #f_aadhar').on('keyup change', generatePassword);

            let aadharDebounceTimer = null;
            let lastCheckedAadhar = '';

            function performAadharCheck(isManualClick = false) {
                let aadharVal = $('#f_aadhar').val().replace(/\D/g, '').trim();
                $('#f_aadhar').val(aadharVal);

                if (aadharVal.length !== 12) {
                    if (isManualClick) alert('Please enter a valid 12-digit Aadhar number.');
                    return;
                }

                if (!isManualClick && lastCheckedAadhar === aadharVal) return;
                if (window.isCheckingAadhar) return;

                window.isCheckingAadhar = true;
                lastCheckedAadhar = aadharVal;

                let currentToken = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') ||
                    localStorage.getItem('member_token');

                $.ajax({
                    url: '/api/v1/members/check-aadhar',
                    type: 'GET',
                    headers: currentToken ? {
                        'Authorization': 'Bearer ' + currentToken
                    } : {},
                    data: {
                        aadhar: aadharVal
                    },
                    success: function(res) {
                        window.isCheckingAadhar = false;

                        if (res.status === 'success' && res.data) {
                            let d = res.data;

                            Swal.fire({
                                title: 'Record Already Exists!',
                                text: `Aadhar found for ${d.member_name || 'User'}. Do you want to load all their details?`,
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonColor: '#3085d6',
                                cancelButtonColor: '#d33',
                                confirmButtonText: 'Yes, Load Data',
                                cancelButtonText: 'Cancel'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    $('#f_is_transfer').val('1');
                                    $('#f_transfer_old_id').val(d.id);
                                    $('#f_transfer_source_type').val(res.source_type ||
                                        'member');

                                    // 1. Personal Info
                                    if (d.member_name) $('#f_name').val(d.member_name);
                                    if (d.mobile) $('#f_mobile').val(d.mobile);
                                    if (d.alternate_mobile) $('#f_alt').val(d.alternate_mobile);
                                    if (d.email) $('#f_email').val(d.email);
                                    if (d.pan_number) $('#f_pan').val(d.pan_number);
                                    if (d.dob) $('#f_dob').val(d.dob);
                                    if (d.doj) $('#f_doj').val(d.doj);
                                    if (d.blood_group) $('#f_blood').val(d.blood_group);
                                    if (d.father_name || d.so_do_name) $('#f_father_name').val(d
                                        .father_name || d.so_do_name);
                                    if (d.parents_name) $('#f_mother').val(d.parents_name);
                                    if (d.grade) $('select[name="grade"]').val(d.grade);
                                    if (d.gender) $(`input[name="gender"][value="${d.gender}"]`)
                                        .prop('checked', true);
                                    if (d.marital_status) $(
                                        `input[name="marital_status"][value="${d.marital_status}"]`
                                        ).prop('checked', true).trigger('change');
                                    if (d.spouse_name) $('#f_spouse_name').val(d.spouse_name);
                                    if (d.date_of_anniversary) $('#f_doa').val(d
                                        .date_of_anniversary);

                                    // 2. Nominee Info + Nominee Address JSON
                                    if (d.nominee_name) $('#f_nom_name').val(d.nominee_name);
                                    if (d.nominee_relation) $('#f_nom_rel').val(d
                                        .nominee_relation);
                                    if (d.nominee_father_name || d.nominee_so_do_wo) $(
                                        '#f_nom_father_name').val(d.nominee_father_name || d
                                        .nominee_so_do_wo);
                                    if (d.nominee_dob) $('#f_nom_dob').val(d.nominee_dob);
                                    if (d.nominee_mobile) $('#f_nom_mob').val(d.nominee_mobile);
                                    if (d.nominee_alternate_mobile) $('#f_nom_alt').val(d
                                        .nominee_alternate_mobile);
                                    if (d.nominee_email) $('#f_nom_email').val(d.nominee_email);
                                    if (d.nominee_aadhar) $('#f_nom_aadhar').val(d
                                        .nominee_aadhar);
                                    if (d.nominee_pan) $('#f_nom_pan').val(d.nominee_pan);
                                    populateNomineeAddressJson(d.nominee_address_json);

                                    // 3. Multiple Banks
                                    if (d.banks && d.banks.length > 0) {
                                        $('#bank-container').empty();
                                        bankIndex = 0;
                                        d.banks.forEach((bank, i) => {
                                            appendBankRow(bank, i);
                                            bankIndex = i + 1;
                                        });
                                    }

                                    // 4. All Documents Preview + Existing Path Hidden Inputs
                                    let fileFields = [
                                        'aadharcard', 'pancard', 'bankpassbook',
                                        'drivinglicense', 'passport',
                                        'passport_photo', 'sign', 'tenthmarksheet',
                                        'twelvethmarksheet',
                                        'graduationcertificate', 'pgcertificate',
                                        'otherdoc',
                                        'nom_aadharcard', 'nom_pancard', 'nom_bankpassbook',
                                        'nom_drivinglicense',
                                        'nom_passport', 'nom_passport_photo',
                                        'nom_signature_photo',
                                        'nom_tenthmarksheet', 'nom_twelvethmarksheet',
                                        'nom_graduationcertificate',
                                        'nom_pgcertificate', 'nom_otherdoc'
                                    ];

                                    fileFields.forEach(key => {
                                        if (d[key] && typeof d[key] === 'string') {
                                            let input = $(
                                            `#memberForm [name="${key}"]`);
                                            if (input.length) {
                                                let hiddenId = `existing_doc_${key}`;
                                                if ($(`#${hiddenId}`).length === 0) {
                                                    input.after(
                                                        `<input type="hidden" name="existing_docs[${key}]" id="${hiddenId}" value="${d[key]}">`
                                                        );
                                                } else {
                                                    $(`#${hiddenId}`).val(d[key]);
                                                }

                                                let wrapper = input.nextAll(
                                                    '.file-preview-wrapper').first();
                                                let content = wrapper.find(
                                                    '.preview-content');
                                                let fileUrl = d[key].startsWith(
                                                    'http') ? d[key] : '/' + d[key];
                                                let ext = d[key].split('.').pop()
                                                    .toLowerCase();

                                                if (['jpg', 'jpeg', 'png', 'webp',
                                                        'bmp', 'gif'
                                                    ].includes(ext)) {
                                                    content.html(
                                                        `<a href="${fileUrl}" target="_blank"><img src="${fileUrl}" style="max-height:80px; border-radius:6px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"></a>`
                                                        );
                                                } else {
                                                    content.html(
                                                        `<a href="${fileUrl}" target="_blank" class="p-2 small fw-bold text-primary text-decoration-none"><i class="fas fa-file-pdf me-2 text-danger"></i>View Uploaded File</a>`
                                                        );
                                                }
                                                wrapper.slideDown();
                                            }
                                        }
                                    });

                                    // 5. Retain Old Service Code
                                    let sCode = d.service_code || d.service_id;
                                    if (sCode) {
                                        if ($('#f_service_code').length === 0) {
                                            $('#memberForm').append(
                                                `<input type="hidden" name="service_code" id="f_service_code" value="${sCode}">`
                                                );
                                        } else {
                                            $('#f_service_code').val(sCode);
                                        }
                                    }

                                    generatePassword();
                                    validateFinalSubmitState();

                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Auto-filled!',
                                        text: 'All available details loaded across tabs.',
                                        timer: 1500,
                                        showConfirmButton: false
                                    });
                                } else {
                                    $('#f_aadhar').val('');
                                    lastCheckedAadhar = '';
                                    $('#f_is_transfer').val('0');
                                    $('#f_transfer_old_id, #f_transfer_source_type').val('');
                                }
                            });
                        }
                    },
                    error: function() {
                        window.isCheckingAadhar = false;
                    }
                });
            }

            // Debounced input event (sirf 12 digits poore hone par 350ms baad chalega)
            $('#f_aadhar').off('input blur').on('input', function() {
                clearTimeout(aadharDebounceTimer);
                let cleanVal = $(this).val().replace(/\D/g, '').slice(0, 12);
                $(this).val(cleanVal);

                if (cleanVal.length < 12) {
                    lastCheckedAadhar = '';
                    return;
                }

                aadharDebounceTimer = setTimeout(function() {
                    performAadharCheck(false);
                }, 350);
            });

            $('#btn_check_aadhar').off('click').on('click', function() {
                clearTimeout(aadharDebounceTimer);
                performAadharCheck(true);
            });

            function clearFormValidationErrors() {
                $('#memberForm .field-error-msg').text('');
                $('#memberForm .is-invalid').removeClass('is-invalid');
                $('#memberForm .select2-selection').css('border-color', '');
            }

            $('#memberModal').on('show.bs.modal', function() {
                window.isCheckingAadhar = false;
                lastCheckedAadhar = '';
                clearFormValidationErrors();
            });

            $('#memberModal').on('hidden.bs.modal', function() {
                clearFormValidationErrors();
                $('#memberForm input[name^="existing_docs["]').remove();
            });

            $(document).on('click', '.view-btn', function() {
                $.get({
                    url: `/api/v1/members/${$(this).data('id')}`,
                    success: function(res) {
                        let d = res.data;

                        if (d.passport_photo) {
                            let imgUrl = d.passport_photo.startsWith('http') ? d
                                .passport_photo : '/' + d.passport_photo;
                            $('#v_profile_img').attr('src', imgUrl).show();
                            $('#v_avatar_icon').hide();
                        } else {
                            $('#v_profile_img').hide().attr('src', '');
                            $('#v_avatar_icon').show();
                        }

                        $('#v_mem_id').text(d.member_id || 'N/A');
                        $('#v_password').text(d.password || 'N/A');
                        $('#v_service_id').text(d.service_id || 'N/A');

                        let branchText = 'N/A';
                        if (d.branch_id === null) {
                            let compName = d.company ? d.company.company_name :
                                'Master Company';
                            branchText = compName + ' - Head Office';
                        } else if (d.branch) {
                            let compName = d.branch.company ? d.branch.company.company_name :
                                'Master Company';
                            branchText = compName + ' - ' + d.branch.branch_name;
                        }
                        $('#v_branch').text(branchText);

                        $('#v_sponsor').text(d.sponsor_name ?
                            `${d.sponsor_name} (${d.sponsor_id})` : (d.sponsor_id || 'N/A'));
                        $('#v_name').text(d.member_name || 'N/A');
                        $('#v_designation').text(d.designation || 'N/A');
                        $('#v_grade').text(d.grade || 'N/A');
                        $('#v_mem_status').text(d.mem_status || 'On Board');
                        $('#v_mobile').text(d.mobile || 'N/A');

                        let formattedDoj = d.doj ? new Date(d.doj).toLocaleDateString('en-IN', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        }) : 'N/A';
                        $('#v_doj').text(formattedDoj);

                        $('#v_aadhar').text(d.aadhar_number || 'N/A');
                        $('#v_pan').text(d.pan_number || 'N/A');
                        $('#v_nom_name').text(d.nominee_name || 'N/A');
                        $('#v_nom_relation').text(d.nominee_relation || 'N/A');
                        $('#v_nom_mobile').text(d.nominee_mobile || 'N/A');

                        $('#viewModal').modal('show');
                    }
                });
            });

            $('input[type="file"]').each(function() {
                $(this).after(
                    `<div class="file-preview-wrapper"><button type="button" class="btn btn-danger remove-preview-btn"><i class="fas fa-times"></i></button><div class="preview-content text-center"></div></div>`
                );
            });

            $(document).on('change', 'input[type="file"]', function() {
                let file = this.files[0];
                let wrapper = $(this).next('.file-preview-wrapper');
                let content = wrapper.find('.preview-content');
                if (file) {
                    if (file.type.startsWith('image/')) {
                        let reader = new FileReader();
                        reader.onload = e => {
                            content.html(
                                `<img src="${e.target.result}" style="max-height:80px; border-radius:6px;">`
                            );
                            wrapper.slideDown();
                        }
                        reader.readAsDataURL(file);
                    } else {
                        content.html(
                            `<div class="p-2 small fw-bold text-dark"><i class="fas fa-file-alt text-primary me-2"></i>${file.name}</div>`
                        );
                        wrapper.slideDown();
                    }
                }
            });

            $(document).on('click', '.remove-preview-btn', function() {
                $(this).closest('.file-preview-wrapper').prev('input[type="file"]').val('');
                $(this).closest('.file-preview-wrapper').slideUp();
            });

            let bankIndex = 0;

            function appendBankRow(bank = {}, index = null) {
                let idx = index !== null ? index : bankIndex++;
                let showBtn = idx > 0 ? '' : 'style="display:none;"';
                let row = `
            <div class="bank-row border p-3 mb-3 rounded bg-white shadow-sm position-relative">
                <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-2 remove-bank-btn" ${showBtn} title="Remove Bank"><i class="fas fa-times"></i></button>
                <div class="row g-3">
                     <div class="col-md-4"><label class="form-label text-secondary small">Bank Name</label><input type="text" name="banks[${idx}][bank_name]" class="form-control" value="${bank.bank_name || ''}"></div>
                     <div class="col-md-4"><label class="form-label text-secondary small">Select Account Type</label>
                        <select class="form-select" name="banks[${idx}][account_type]">
                            <option value="">-- Select Type --</option>
                            <option value="saving" ${bank.account_type === 'saving' ? 'selected' : ''}>Saving</option>
                            <option value="current" ${bank.account_type === 'current' ? 'selected' : ''}>Current</option>
                            <option value="cc" ${bank.account_type === 'cc' ? 'selected' : ''}>CC</option>
                            <option value="od" ${bank.account_type === 'od' ? 'selected' : ''}>OD</option>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label text-secondary small">Account Holder Name</label><input type="text" name="banks[${idx}][account_name]" class="form-control" value="${bank.account_name || ''}"></div>
                    <div class="col-md-4"><label class="form-label text-secondary small">Bank A/c No.</label><input type="text" name="banks[${idx}][account_no]" class="form-control" value="${bank.account_no || ''}"></div>
                    <div class="col-md-4"><label class="form-label text-secondary small">IFSC Code</label><input type="text" name="banks[${idx}][ifsc_code]" class="form-control text-uppercase" value="${bank.ifsc_code || ''}"></div>                   
                    <div class="col-md-4"><label class="form-label text-secondary small">Branch Name</label><input type="text" name="banks[${idx}][branch]" class="form-control" value="${bank.branch || ''}"></div>
                    
                </div>
            </div>
        `;
                $('#bank-container').append(row);
            }

            $('#addBankBtn').on('click', function() {
                appendBankRow();
            });
            $(document).on('click', '.remove-bank-btn', function() {
                $(this).closest('.bank-row').remove();
            });

          function getActivePortalToken() {
                let portal = window.location.pathname.split('/')[1] || 'admin';
                if (portal === 'employee') return localStorage.getItem('emp_token') || '';
                if (portal === 'member') return localStorage.getItem('member_token') || '';
                return localStorage.getItem('admin_token') || '';
            }

            $('#btnExportExcel, #mobileExcelBtn').on('click', function() {
                let companyId = $('#filter_company_id').val() || '';
                let branchId = $('#filter_branch_id').val() || '';
                let portal = window.location.pathname.split('/')[1] || 'admin';
                let token = encodeURIComponent(getActivePortalToken());
                let selectedIds = [];
                $('.member-checkbox:checked').each(function() { selectedIds.push($(this).val()); });

                let url = `/${portal}/members/export-excel?company_id=${companyId}&branch_id=${branchId}&token=${token}`;
                if (selectedIds.length > 0) url += `&ids=${selectedIds.join(',')}`;
                window.location.href = url;
            });

            $('#btnPrintMembers').on('click', function() {
                let companyId = $('#filter_company_id').val() || '';
                let branchId = $('#filter_branch_id').val() || '';
                let portal = window.location.pathname.split('/')[1] || 'admin';
                let token = encodeURIComponent(getActivePortalToken());
                let selectedIds = [];
                $('.member-checkbox:checked').each(function() { selectedIds.push($(this).val()); });

                let url = `/${portal}/members/print?company_id=${companyId}&branch_id=${branchId}&token=${token}`;
                if (selectedIds.length > 0) url += `&ids=${selectedIds.join(',')}`;
                window.open(url, '_blank', 'width=900,height=800');
            });

            $('#mobileSearch').on('keyup', function() {
                if (table) {
                    table.search(this.value).draw();
                }
            });

            let isAllDbSelected = false;
            let currentMobilePageLen = 10;

            function updateBulkActionUI() {
                let checkedCount = $('.member-checkbox:checked').length;
                let totalCheckboxes = $('.member-checkbox').length;
                let p = (sysContext && sysContext.permissions) ? sysContext.permissions : (window.userPerms || []);
                let hasDelete = isMasterAdmin || p.includes('member_delete') || p.includes('mem_dir_delete');

                if (checkedCount > 0 && hasDelete) {
                    $('#bulkActionDiv').attr('style', '').removeClass('d-none').addClass('d-none d-md-flex');
                    $('#selectedCount').text(isAllDbSelected ? 'All DB' : checkedCount);
                    $('#bulkPermanentDeleteBtn').toggleClass('d-none', !hasMemberAdminPower);
                    $('#mobileBulkPermanentDeleteBtn').toggleClass('d-none', !hasMemberAdminPower);
                    $('#mobileBulkActionDiv').attr('style', '').removeClass('d-none').addClass('d-flex d-md-none');
                    $('#mobileSelectedCount').text(isAllDbSelected ? 'All' : checkedCount);

                    if (totalCheckboxes > 0 && checkedCount === totalCheckboxes) {
                        $('#selectAllCheckbox').prop('checked', true);
                    } else {
                        $('#selectAllCheckbox').prop('checked', false);
                    }
                } else {
                    $('#bulkActionDiv').attr('style', '').removeClass('d-md-flex').addClass('d-none');
                    $('#mobileBulkActionDiv').attr('style', '').removeClass('d-flex d-md-none').addClass('d-none');
                    $('#selectAllCheckbox').prop('checked', false);
                    isAllDbSelected = false;
                }
            }

            $(document).on('change', '#selectAllCheckbox', function() {
                let isChecked = $(this).prop('checked');
                $('.member-checkbox').prop('checked', isChecked);
                isAllDbSelected = false;
                updateBulkActionUI();
            });

            $(document).on('change', '.member-checkbox', function() {
                isAllDbSelected = false;
                updateBulkActionUI();
            });

            $(document).on('click', '#selectAllDbBtn, #mobileSelectAllDbBtn', function() {
                isAllDbSelected = true;
                $('.member-checkbox').prop('checked', true);
                $('#selectAllCheckbox').prop('checked', true);
                updateBulkActionUI();
                let totalDbRecords = table ? table.page.info().recordsDisplay : 0;
                alert('All ' + totalDbRecords + ' records have been selected from the database.');
            });

            $(document).on('click', '#bulkDeleteBtn, #mobileBulkDeleteBtn', function() {
                let selectedIds = [];
                $('.member-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                });

                if (selectedIds.length === 0) {
                    alert('Please select at least one member to delete.');
                    return;
                }

                if (confirm('Are you sure you want to delete selected records?')) {
                    $.ajax({
                        url: '/api/v1/members/bulk-delete',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            ids: selectedIds
                        },
                        success: function(res) {
                            alert(res.message);
                            if (table) table.ajax.reload(null, false);
                            updateBulkActionUI();
                        },
                        error: function(err) {
                            alert('Failed to delete records.');
                        }
                    });
                }
            });

            $(document).on('click', '#bulkPermanentDeleteBtn, #mobileBulkPermanentDeleteBtn', function() {
                let selectedIds = [];
                $('.member-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                });

                if (selectedIds.length === 0) {
                    alert('Please select at least one member.');
                    return;
                }

                if (confirm('WARNING: Are you sure you want to PERMANENTLY delete selected records? This cannot be undone!')) {
                    $.ajax({
                        url: '/api/v1/members/bulk-delete-permanent',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            ids: selectedIds
                        },
                        success: function(res) {
                            alert(res.message);
                            if (table) table.ajax.reload(null, false);
                            updateBulkActionUI();
                        },
                        error: function(err) {
                            alert(err.responseJSON?.message || 'Failed to permanently delete records.');
                        }
                    });
                }
            });

            $(document).on('click', '.restore-btn', function() {
                let id = $(this).data('id');
                if (confirm('Are you sure you want to restore this member?')) {
                    $.ajax({
                        url: `/api/v1/members/${id}/restore`,
                        type: 'POST',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function(res) {
                            alert(res.message);
                            if (table) table.ajax.reload(null, false);
                        },
                        error: function(err) {
                            alert(err.responseJSON?.message || 'Failed to restore member.');
                        }
                    });
                }
            });

            $('#mobileLoadMoreBtn').on('click', function() {
                currentMobilePageLen += 20;
                if (table) table.page.len(currentMobilePageLen).draw(false);
            });

            if (table) {
                table.on('draw', function() {
                    isAllDbSelected = false;
                    $('#selectAllCheckbox').prop('checked', false);
                    updateBulkActionUI();
                    let info = table.page.info();
                    if (info.recordsDisplay > info.length && $(window).width() < 768) {
                        $('#mobileLoadMoreDiv').show();
                    } else {
                        $('#mobileLoadMoreDiv').hide();
                    }
                });
            }

            $(document).on('change', 'input[name="marital_status"]', function() {
                if ($('#ms_m').is(':checked')) {
                    $('#doa_container, #spouse_name_container').slideDown(200);
                } else {
                    $('#doa_container, #spouse_name_container').slideUp(200);
                    $('#f_doa, #f_spouse_name').val('');
                }
            });

            $(document).off('change', '#same_as_comm').on('change', '#same_as_comm', function() {
                if ($(this).is(':checked')) {
                    $('#corr_ward_no').val($('#comm_ward_no').val());
                    $('#corr_mohalla').val($('#comm_mohalla').val());
                    $('#corr_panchayat').val($('#comm_panchayat').val());
                    $('#corr_po').val($('#comm_po').val());
                    $('#corr_ps').val($('#comm_ps').val());
                    $('#corr_block').val($('#comm_block').val());
                    $('#corr_district').val($('#comm_district').val());
                    $('#corr_state').val($('#comm_state').val());
                    $('#corr_pincode').val($('#comm_pincode').val());
                    $('#corr_landmark').val($('#comm_landmark').val());
                } else {
                    $('#corr_ward_no, #corr_mohalla, #corr_panchayat, #corr_po, #corr_ps, #corr_block, #corr_district, #corr_state, #corr_pincode, #corr_landmark')
                        .val('');
                }
                // 👇 Ye line red errors clear karne ke liye
                $('#corr_ward_no, #corr_mohalla, #corr_panchayat, #corr_po, #corr_ps, #corr_block, #corr_district, #corr_state, #corr_pincode, #corr_landmark')
                    .trigger('change');
            });

            // Auto-sync while typing if checkbox is ticked
            $(document).on('keyup change',
                '#comm_ward_no, #comm_mohalla, #comm_panchayat, #comm_po, #comm_ps, #comm_block, #comm_district, #comm_state, #comm_pincode, #comm_landmark',
                function() {
                    if ($('#same_as_comm').is(':checked')) {
                        let fieldName = $(this).attr('id').replace('comm_', 'corr_');
                        $('#' + fieldName).val($(this).val());
                    }
                });

            const NOM_ADDR_KEYS = [
                ['ward_no', 'ward_no'],
                ['mohalla', 'mohalla_village'],
                ['panchayat', 'panchayat_circle'],
                ['po', 'po'],
                ['ps', 'ps'],
                ['block', 'block'],
                ['district', 'district'],
                ['state', 'state'],
                ['pincode', 'pincode'],
                ['landmark', 'landmark']
            ];

            function syncNomineeCorrespondence() {
                if (!$('#nom_same_as_comm').is(':checked')) return;
                NOM_ADDR_KEYS.forEach(([domKey]) => {
                    $(`#nom_corr_${domKey}`).val($(`#nom_comm_${domKey}`).val()).trigger('change');
                });
            }

            $(document).off('change', '#nom_same_as_comm').on('change', '#nom_same_as_comm', function() {
                if ($(this).is(':checked')) {
                    syncNomineeCorrespondence();
                } else {
                    NOM_ADDR_KEYS.forEach(([domKey]) => {
                        $(`#nom_corr_${domKey}`).val('');
                    });
                }
            });

            $(document).on('keyup change', NOM_ADDR_KEYS.map(([domKey]) => `#nom_comm_${domKey}`).join(', '),
                function() {
                    syncNomineeCorrespondence();
                });

            function populateNomineeAddressJson(rawJson) {
                NOM_ADDR_KEYS.forEach(([domKey]) => {
                    $(`#nom_comm_${domKey}, #nom_corr_${domKey}`).val('');
                });
                $('#nom_same_as_comm').prop('checked', false);

                if (!rawJson) return;
                let parsed = typeof rawJson === 'string' ? JSON.parse(rawJson) : rawJson;
                if (!parsed || typeof parsed !== 'object') return;

                const comm = parsed.communication_address || {};
                const corr = parsed.correspondence_address || {};

                const pickVal = (obj, keys) => {
                    for (let k of keys) {
                        if (obj[k] !== undefined && obj[k] !== null && obj[k] !== '' && obj[k] !== 'N/A') {
                            return obj[k];
                        }
                    }
                    return '';
                };

                const keyMap = {
                    ward_no:   ['Ward No/House No', 'Ward No/House', 'Ward No', 'ward_no'],
                    mohalla:   ['Mohalla/Village', 'mohalla_village'],
                    panchayat: ['Panchayat', 'panchayat', 'Panchayat/Circle', 'panchayat_circle'],
                    po:        ['Post Office', 'P.O', 'po'],
                    ps:        ['Police Station', 'P.S.', 'ps'],
                    block:     ['Block/Circle', 'Block', 'block'],
                    district:  ['District', 'district'],
                    state:     ['State', 'state'],
                    pincode:   ['Pincode', 'pincode'],
                    landmark:  ['Landmark', 'landmark']
                };

                Object.keys(keyMap).forEach(domKey => {
                    let cVal = pickVal(comm, keyMap[domKey]);
                    let rVal = pickVal(corr, keyMap[domKey]);
                    if (cVal) $(`#nom_comm_${domKey}`).val(cVal);
                    if (rVal) $(`#nom_corr_${domKey}`).val(rVal);
                });

                if (JSON.stringify(comm) === JSON.stringify(corr) && Object.values(comm).some(v => v && v !== 'N/A')) {
                    $('#nom_same_as_comm').prop('checked', true);
                }
            }

            // 🔥 APPROVE BUTTON CLICK EVENT 🔥
            $(document).on('click', '.appr-btn', function() {
                let id = $(this).data('id');
                if (confirm("Are you sure you want to approve and activate this member?")) {
                    $.ajax({
                        url: `/api/v1/members/${id}/approve`, // Make sure yehi route api.php me ho (POST ya GET)
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        success: function(res) {
                            alert(res.message);
                            if (table) table.ajax.reload(null, false);
                        },
                        error: function(err) {
                            alert(err.responseJSON?.message || 'Something went wrong!');
                        }
                    });
                }
            });

            // 🔥 REJECT BUTTON CLICK EVENT 🔥
            $(document).on('click', '.rej-btn', function() {
                let id = $(this).data('id');
                if (confirm("Are you sure you want to reject this member?")) {
                    $.ajax({
                        url: `/api/v1/members/${id}/reject`,
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        success: function(res) {
                            alert(res.message);
                            if (table) table.ajax.reload(null, false);
                        },
                        error: function(err) {
                            alert(err.responseJSON?.message || 'Something went wrong!');
                        }
                    });
                }
            });
            // 🔥 APPROVE BUTTON CLICK EVENT 🔥
            $(document).on('click', '.appr-btn', function() {
                let id = $(this).data('id');
                if (confirm("Are you sure you want to approve and activate this member?")) {

                    // 🔥 FIX: Exact Token Mapping according to portal
                    let portal = window.location.pathname.split('/')[1];
                    let currentToken = '';

                    if (portal === 'employee') {
                        currentToken = localStorage.getItem('emp_token');
                    } else if (portal === 'member') {
                        currentToken = localStorage.getItem('member_token');
                    } else {
                        currentToken = localStorage.getItem('admin_token');
                    }

                    $.ajax({
                        url: `/api/v1/members/${id}/approve`,
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + currentToken
                        },
                        success: function(res) {
                            alert(res.message);
                            if (typeof table !== 'undefined' && table) table.ajax.reload(null,
                                false);
                        },
                        error: function(err) {
                            alert(err.responseJSON?.message || 'Something went wrong!');
                        }
                    });
                }
            });

            // 🔥 REJECT BUTTON CLICK EVENT 🔥
            $(document).on('click', '.rej-btn', function() {
                let id = $(this).data('id');
                if (confirm("Are you sure you want to reject this member?")) {

                    // 🔥 FIX: Exact Token Mapping according to portal
                    let portal = window.location.pathname.split('/')[1];
                    let currentToken = '';

                    if (portal === 'employee') {
                        currentToken = localStorage.getItem('emp_token');
                    } else if (portal === 'member') {
                        currentToken = localStorage.getItem('member_token');
                    } else {
                        currentToken = localStorage.getItem('admin_token');
                    }

                    $.ajax({
                        url: `/api/v1/members/${id}/reject`,
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + currentToken
                        },
                        success: function(res) {
                            alert(res.message);
                            if (typeof table !== 'undefined' && table) table.ajax.reload(null,
                                false);
                        },
                        error: function(err) {
                            alert(err.responseJSON?.message || 'Something went wrong!');
                        }
                    });
                }
            });


            // 1. Member Registration Form / KYC Open
            $(document).on('click', '.kyc-print-btn', function() {
                let id = $(this).data('id');
                let portal = window.location.pathname.split('/')[1] || 'admin';
                let currentToken = '';

                if (portal === 'employee') {
                    currentToken = localStorage.getItem('emp_token');
                } else if (portal === 'member') {
                    currentToken = localStorage.getItem('member_token');
                } else {
                    currentToken = localStorage.getItem('admin_token');
                }

                window.open(`/${portal}/member-kyc/${id}?token=${encodeURIComponent(currentToken || '')}`,
                    '_blank');
            });

            // 2. Nominee Signature 5KB - 20KB Frontend Check
            $(document).on('change', '#f_nom_signature_photo', function() {
                const file = this.files[0];
                if (!file) return;
                const sizeKB = file.size / 1024;
                if (!file.type.startsWith('image/') || sizeKB < 5 || sizeKB > 20) {
                    alert(
                        'Nominee Signature sirf image (JPG/PNG/WEBP) aur 5 KB se 20 KB ke beech hona chahiye.');
                    $(this).val('');
                    $(this).next('.file-preview-wrapper').slideUp();
                }
            });

            function validateFinalSubmitState(showErrors = false) {
                let allFilled = true;
                if (showErrors) $('.field-error-msg').text('');

                $('#memberForm .req-field').each(function() {
                    let el = $(this);
                    let name = el.attr('name');
                    let label = el.data('label') || name;
                    let ok = false;

                    if (el.attr('type') === 'radio') {
                        ok = $(`#memberForm [name="${name}"]:checked`).length > 0;
                    } else if (el.attr('type') === 'file') {
                        let hasNew = this.files && this.files.length > 0;
                        let hasOld = Boolean($(`#existing_doc_${name}`).val()) || el.nextAll(
                            '.file-preview-wrapper').first().is(':visible');
                        ok = hasNew || hasOld;
                    } else {
                        ok = (el.val() || '').toString().trim() !== '';
                    }

                    if (!ok) {
                        allFilled = false;
                        if (showErrors) {
                            $(`.field-error-msg[data-for="${name}"]`).text(`${label} is required.`);
                        }
                    }
                });

                $('#finalSubmitBtn').prop('disabled', !allFilled);
                return allFilled;
            }

            $(document).on('input change', '#memberForm input, #memberForm select, #memberForm textarea',
        function() {
                let name = $(this).attr('name');
                $(this).removeClass('is-invalid');
                if ($(this).hasClass('select2-hidden-accessible')) {
                    $(this).next('.select2-container').find('.select2-selection').css('border-color', '');
                }
                if (name) {
                    $(`#memberForm .field-error-msg[data-for="${name}"]`).text('');
                }
                validateFinalSubmitState(false);
                updateTabLockUI();
            });

            // Load Companies for Top Filter
            $.get('/api/v1/members/search-companies', { q: '' }, function(res) {
                let opts = '<option value="">-- All Companies --</option>';
                (res.data || []).forEach(c => {
                    opts += `<option value="${c.id}">${c.company_name}</option>`;
                });
                $('#filter_company_id').html(opts);
            });

            // Company change -> Live Branches load + Table & Mobile Cards reload
            $('#filter_company_id').on('change', function() {
                let compId = $(this).val();
                let branchSelect = $('#filter_branch_id');

                if (!compId) {
                    branchSelect.html('<option value="">-- All Branches --</option>').prop('disabled', true);
                    if (table) table.ajax.reload();
                    return;
                }

                branchSelect.prop('disabled', false).html('<option value="">Loading...</option>');
                $.get('/api/v1/members/search-branches', { q: '', company_id: compId }, function(res) {
                    let opts = '<option value="">-- All Branches --</option>';
                    opts += `<option value="HO_${compId}">Head Office</option>`;
                    (res.data || []).forEach(b => {
                        opts += `<option value="${b.id}">${b.branch_name}</option>`;
                    });
                    branchSelect.html(opts);
                });

                if (table) table.ajax.reload();
            });

            // Branch change -> Live Table & Mobile Cards reload
            $('#filter_branch_id').on('change', function() {
                if (table) table.ajax.reload();
            });

            // Reset Filters
            $('#resetFiltersBtn').on('click', function() {
                $('#filter_company_id').val('');
                $('#filter_branch_id').html('<option value="">-- All Branches --</option>').prop('disabled', true);
                if (table) table.ajax.reload();
            });


        });
    </script>
@endpush
