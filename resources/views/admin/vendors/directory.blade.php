@extends('layout.app')

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    <style>
        .table-custom th {
            background-color: var(--sidebar-bg);
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            border: none;
            white-space: nowrap;
            padding: 12px 14px;
        }

        .table-custom td {
            font-size: 13px;
            vertical-align: middle;
            border-bottom: 1px solid var(--border-color);
            padding: 11px 14px;
        }

        .mobile-item {
            background: #fff;
            border-radius: 14px;
            border: 1px solid var(--border-color);
            padding: 14px;
            margin-bottom: 12px;
            box-shadow: 0 3px 8px rgba(15, 23, 42, 0.06);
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
            margin-bottom: 0.25rem;
        }

        /* Fixed Document Preview Box (No Overlap) */
        .file-preview-wrapper {
            display: none;
            position: relative;
            margin-top: 8px;
            padding: 10px 28px 10px 10px;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            width: 100%;
            max-width: 100%;
            overflow: hidden;
            box-sizing: border-box;
            transition: all 0.2s ease;
        }

        .file-preview-wrapper .preview-content {
            max-width: 100%;
            overflow: hidden;
        }

        .file-preview-wrapper .preview-filename {
            display: block;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 12px;
        }

        .remove-preview-btn {
            position: absolute;
            top: 4px;
            right: 4px;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            padding: 0;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            z-index: 2;
        }

        .c-pointer {
            cursor: pointer;
        }

        @media (max-width: 767.98px) {

            #vendorForm .form-control,
            #vendorForm .form-select {
                min-height: 40px;
                font-size: 14px;
            }

            .vd-page-header h4 {
                font-size: 1.1rem;
            }
        }
    </style>

    <script>
        window.currentViewType = "directory";
        window.rbacPrefix = "vendor_dir";
    </script>

    <div class="container-fluid p-0 pb-5">
        <!-- Page Header (Mobile: Icons Only | Tablet & Desktop: Icon + Label) -->
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3 mb-md-4 vd-page-header">
            <div>
                <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">
                    <i class="fas fa-store text-primary me-2"></i>Vendor Details
                </h4>
                <p class="text-secondary small d-none d-md-block mb-0">All-time vendor records</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button"
                    class="btn btn-success text-white px-3 py-2 shadow-sm rounded-3 secured-item export-excel-btn"
                    data-permission="vendor_dir_export" title="Export Excel">
                    <i class="fas fa-file-excel"></i>
                    <span class="d-none d-md-inline ms-1">Export Excel</span>
                </button>
                <button type="button" class="btn text-white px-3 py-2 shadow-sm rounded-3 secured-item print-list-btn"
                    data-permission="vendor_dir_print" style="background-color: #17a2b8;" title="Print List">
                    <i class="fas fa-print"></i>
                    <span class="d-none d-md-inline ms-1">Print List</span>
                </button>
                <button type="button" class="btn text-white px-3 py-2 shadow-sm rounded-3 secured-item"
                    data-permission="vendor_dir_add_direct" style="background-color: var(--brand-primary);"
                    onclick="openModal('add')" title="Register Vendor">
                    <i class="fas fa-plus"></i>
                    <span class="d-none d-md-inline ms-1">Register Vendor</span>
                </button>
            </div>
        </div>

        <!-- Live Company & Branch Filters (Only Admin & Privileged Employee) -->
        <div class="card border-0 shadow-sm rounded-3 mb-3" id="globalFilterCard" style="display: none;">
            <div class="card-body py-3">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-sm-5 col-md-4">
                        <label class="form-label text-secondary small mb-1">Select Company</label>
                        <select id="filter_company_id" class="form-select form-select-sm shadow-sm">
                            <option value="">-- All Companies --</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-5 col-md-4">
                        <label class="form-label text-secondary small mb-1">Select Branch</label>
                        <select id="filter_branch_id" class="form-select form-select-sm shadow-sm" disabled>
                            <option value="">-- All Branches --</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-2 col-md-2">
                        <button type="button" id="resetFiltersBtn" class="btn btn-outline-secondary btn-sm w-100 shadow-sm"
                            title="Reset Filters">
                            <i class="fas fa-undo"></i>
                            <span class="d-none d-md-inline ms-1">Reset</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile Search -->
        <div class="d-flex d-md-none gap-2 mb-3">
            <div class="input-group shadow-sm">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                <input type="text" id="mobileSearch" class="form-control border-start-0 ps-0"
                    placeholder="Search Vendor...">
            </div>
        </div>

        <!-- Desktop DataTable -->
        <div class="card border-0 shadow-sm rounded-3 d-none d-md-block">
            <div class="card-body p-3 p-lg-4">
                <div class="table-responsive">
                    <table id="vendorTable" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <th style="width: 40px;" class="text-center">
                                    <input type="checkbox" id="selectAllPage" class="form-check-input">
                                </th>
                                <th>VENDOR ID</th>
                                <th>Company / Branch</th>
                                <th>Name</th>
                                <th>Vendor Type</th>
                                <th>Mobile</th>
                                <th>Status</th>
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
    </div>

    <!-- Floating Bulk Action Bar (Mobile: Icons Only | Tablet & Desktop: Icon + Label) -->
    <div id="floatingActionBar"
        class="position-fixed bottom-0 start-50 translate-middle-x mb-3 mb-md-4 shadow-lg rounded-pill px-3 px-md-4 py-2 py-md-3 bg-white d-none"
        style="z-index: 1050; border: 1px solid var(--border-color); width: auto; max-width: 95vw;">
        <div class="d-flex align-items-center justify-content-between gap-2 gap-md-3">
            <span class="fw-bold text-dark small text-nowrap">
                <span id="selectedCount" class="text-primary fs-6">0</span>
                <span class="d-none d-md-inline ms-1">Selected</span>
            </span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-2 px-md-3 rounded-pill"
                    id="selectAllDbBtn" title="Select All (Database)">
                    <i class="fas fa-check-double"></i>
                    <span class="d-none d-md-inline ms-1">Select All</span>
                </button>
                <button type="button" class="btn btn-sm btn-danger fw-bold px-2 px-md-3 rounded-pill secured-item"
                    data-permission="vendor_dir_delete" id="bulkDeleteBtn" title="Delete Selected">
                    <i class="fas fa-trash-alt"></i>
                    <span class="d-none d-md-inline ms-1">Delete Selected</span>
                </button>
                <button type="button" class="btn btn-sm btn-dark fw-bold px-2 px-md-3 rounded-pill d-none"
                    id="bulkPermanentDeleteBtn" title="Delete Permanently">
                    <i class="fas fa-skull-crossbones"></i>
                    <span class="d-none d-md-inline ms-1">Delete Permanently</span>
                </button>
            </div>
            <button type="button" class="btn-close ms-1" id="closeFloatingBar" aria-label="Close"></button>
        </div>
    </div>

    <!-- View Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" style="color: var(--sidebar-bg);"><i
                            class="fas fa-eye me-2 text-info"></i> Vendor Overview</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <h6 class="fw-bold text-primary mb-3">Login Credentials</h6>
                                <p class="mb-1"><strong>Vendor ID:</strong> <span id="v_vendor_id"
                                        class="text-dark"></span></p>
                                <p class="mb-0"><strong>Password:</strong> <span id="v_password"
                                        class="text-danger fw-bold"></span></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light h-100">
                                <h6 class="fw-bold text-primary mb-3">Professional Info</h6>
                                <p class="mb-1"><strong>Branch:</strong> <span id="v_branch" class="text-dark"></span>
                                </p>
                                <p class="mb-1"><strong>Vendor Type:</strong> <span id="v_type"
                                        class="text-dark"></span></p>
                                <p class="mb-0 mt-2"><strong>Status:</strong> <span id="v_status"
                                        class="badge bg-success"></span></p>
                            </div>
                        </div>

                        <div class="col-12 mt-4">
                            <h6 class="fw-bold text-secondary border-bottom pb-2">Personal Information</h6>
                        </div>
                        <div class="col-6 col-md-4">
                            <p class="small text-muted mb-0">Full Name</p>
                            <h6 class="fw-bold" id="v_name"></h6>
                        </div>
                        <div class="col-6 col-md-4">
                            <p class="small text-muted mb-0">Mobile Number</p>
                            <h6 class="fw-bold" id="v_mobile"></h6>
                        </div>
                        <div class="col-6 col-md-4">
                            <p class="small text-muted mb-0">Email</p>
                            <h6 class="fw-bold" id="v_email"></h6>
                        </div>
                        <div class="col-6 col-md-4">
                            <p class="small text-muted mb-0">Aadhar No.</p>
                            <h6 class="fw-bold" id="v_aadhar"></h6>
                        </div>
                        <div class="col-6 col-md-4">
                            <p class="small text-muted mb-0">PAN No.</p>
                            <h6 class="fw-bold text-uppercase" id="v_pan"></h6>
                        </div>
                        <div class="col-6 col-md-4">
                            <p class="small text-muted mb-0">GSTIN</p>
                            <h6 class="fw-bold text-uppercase" id="v_gstin"></h6>
                        </div>

                        <div class="col-12 mt-3">
                            <h6 class="fw-bold text-secondary border-bottom pb-2">Nominee Info</h6>
                        </div>
                        <div class="col-6 col-md-4">
                            <p class="small text-muted mb-0">Nominee Name</p>
                            <h6 class="fw-bold" id="v_nom_name"></h6>
                        </div>
                        <div class="col-6 col-md-4">
                            <p class="small text-muted mb-0">Relation</p>
                            <h6 class="fw-bold" id="v_nom_rel"></h6>
                        </div>
                        <div class="col-12 col-md-4">
                            <p class="small text-muted mb-0">Nominee Mobile</p>
                            <h6 class="fw-bold" id="v_nom_mob"></h6>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-secondary px-4 rounded-pill"
                        data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add / Edit Vendor Modal -->
    <div class="modal fade" id="vendorModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom-0">
                    <h5 class="modal-title fw-bold" id="modalTitle" style="color: var(--sidebar-bg);">
                        <i class="fas fa-user-plus me-2 text-primary"></i> Register Vendor
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <form id="vendorForm" enctype="multipart/form-data">
                        <input type="hidden" id="edit_id">

                        <ul class="nav nav-tabs px-3 px-md-4 pt-3 bg-light" role="tablist">
                            <li class="nav-item"><button class="nav-link active fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-personal" type="button"><i class="fas fa-user"></i><span
                                        class="d-none d-sm-inline ms-1">1. Personal Info</span></button></li>
                            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-bank" type="button"><i class="fas fa-university"></i><span
                                        class="d-none d-sm-inline ms-1">2. Bank Details</span></button></li>
                            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-nominee" type="button"><i class="fas fa-user-shield"></i><span
                                        class="d-none d-sm-inline ms-1">3. Nominee Info</span></button></li>
                            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-docs" type="button"><i class="fas fa-file-upload"></i><span
                                        class="d-none d-sm-inline ms-1">4. Documents</span></button></li>
                        </ul>

                        <div class="tab-content p-3 p-md-4">

                            <!-- TAB 1: PERSONAL INFO -->
                            <div class="tab-pane fade show active" id="tab-personal">

                                <!-- Smart Auto-Detect Input: 10-Digit Mobile OR 12-Digit Aadhar -->
                                <div class="row mb-4 p-3 bg-white border border-primary rounded-3 shadow-sm align-items-center"
                                    id="aadharCheckSection">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label text-primary fw-bold mb-1">
                                            <i class="fas fa-id-card me-1"></i> Mobile No. (10 Digits) OR Aadhar No. (12
                                            Digits) <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" id="smart_identifier" class="form-control fw-bold"
                                            maxlength="12" inputmode="numeric"
                                            placeholder="Enter 10-digit Mobile or 12-digit Aadhar (Auto-checks)">
                                        <small class="text-muted">Auto-detects Mobile (10 digits) or Aadhar (12 digits) and
                                            maps to the right field.</small>
                                    </div>
                                    <div class="col-12 col-md-6 mt-2 mt-md-4" id="aadharCheckMsg"></div>
                                </div>

                                <!-- Company, Branch, Vendor ID, Password, Type, GSTIN -->
                                <div class="row g-3 mb-4 pb-3 border-bottom">
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label text-secondary small">Company <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control req-field" id="company_search_input"
                                            list="companyList" placeholder="Select Company..." autocomplete="off"
                                            required>
                                        <input type="hidden" name="company_id" id="hidden_company_id" class="req-field"
                                            required>
                                        <datalist id="companyList"></datalist>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label text-secondary small">Branch <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control req-field" id="branch_search_input"
                                            list="branchList" placeholder="Select Branch..." autocomplete="off" required>
                                        <input type="hidden" name="branch_id" id="hidden_branch_id">
                                        <datalist id="branchList"></datalist>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label text-secondary small">Vendor ID</label>
                                        <input type="text" name="vendor_id" id="f_vendor_id"
                                            class="form-control bg-light fw-bold text-primary"
                                            placeholder="Auto Generated" readonly>
                                    </div>
                                    <div class="col-6 col-md-3 password-div">
                                        <label class="form-label text-secondary small">Password <span
                                                class="text-info">(Auto)</span></label>
                                        <input type="text" name="password" class="form-control fw-bold text-danger"
                                            id="f_password" placeholder="Auto Generated">
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label text-secondary small">Vendor Type <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="vendor_type" class="form-control req-field"
                                            id="f_vtype" placeholder="e.g. Supplier" required>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label text-secondary small">Vendor GSTIN</label>
                                        <input type="text" name="vendor_gstin" class="form-control text-uppercase"
                                            id="f_gstin">
                                    </div>
                                </div>

                                <!-- Personal Details -->
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Name in Full <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="full_name" class="form-control req-field" id="f_name" required>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Father's Name <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="father_name" class="form-control req-field" id="f_father" required>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Mother's Name</label><input
                                            type="text" name="mother_name" class="form-control" id="f_mother"></div>
                                    <div class="col-6 col-md-4">
                                        <label class="form-label text-secondary small">Blood Group</label>
                                        <select name="blood_group" class="form-select" id="f_blood">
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
                                    <div class="col-6 col-md-4">
                                        <label class="form-label text-secondary small">Gender <span
                                                class="text-danger">*</span></label>
                                        <div class="d-flex mt-1">
                                            <div class="form-check me-3"><input class="form-check-input req-field"
                                                    type="radio" name="gender" value="Male" id="g_m"
                                                    required><label class="form-check-label" for="g_m">Male</label>
                                            </div>
                                            <div class="form-check me-3"><input class="form-check-input req-field"
                                                    type="radio" name="gender" value="Female" id="g_f"
                                                    required><label class="form-check-label" for="g_f">Female</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label text-secondary small">Marital Status</label>
                                        <div class="d-flex flex-wrap mt-1">
                                            <div class="form-check me-3"><input class="form-check-input " type="radio"
                                                    name="marital_status" value="Married" id="ms_m"><label
                                                    class="form-check-label" for="ms_m">Married</label></div>
                                            <div class="form-check me-3"><input class="form-check-input " type="radio"
                                                    name="marital_status" value="Unmarried" id="ms_u"><label
                                                    class="form-check-label" for="ms_u">Unmarried</label></div>
                                            <div class="form-check me-3"><input class="form-check-input" type="radio"
                                                    name="marital_status" value="Other" id="ms_o"><label
                                                    class="form-check-label" for="ms_o">Other</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4 d-none" id="vd_spouse_div"><label
                                            class="form-label text-secondary small">Spouse's Name</label><input
                                            type="text" name="spouse_name" class="form-control" id="f_spouse"></div>
                                    <div class="col-12 col-sm-6 col-md-4 d-none" id="vd_anniversary_div"><label
                                            class="form-label text-secondary small">Anniversary Date</label><input
                                            type="date" name="anniversary_date" class="form-control" id="f_doa">
                                    </div>
                                    <div class="col-6 col-md-4"><label
                                            class="form-label text-secondary small">Nationality</label><input
                                            type="text" name="nationality" class="form-control" value="Indian"
                                            readonly></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Date of
                                            Birth </label><input type="date" name="dob" class="form-control "
                                            id="f_dob"></div>
                                    <div class="col-6 col-md-4">
                                        <label class="form-label text-secondary small">Contact No. <span
                                                class="text-info">(Mobile or Aadhar req.)</span></label>
                                        <input type="text" name="contact_no" class="form-control" id="f_mob"
                                            maxlength="10" inputmode="numeric" placeholder="10-digit Mobile">
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <label class="form-label text-secondary small">Aadhar Card No.</label>
                                        <input type="text" name="aadhar_no" class="form-control" id="f_aadhar"
                                            maxlength="12" inputmode="numeric" placeholder="12-digit Aadhar">
                                    </div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Alternate
                                            No.</label><input type="text" name="alternate_no" class="form-control"
                                            id="f_alt" maxlength="10" inputmode="numeric"></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Email
                                            ID</label><input type="email" name="email" class="form-control"
                                            id="f_email"></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">PAN
                                            No.</label><input type="text" name="pan_no"
                                            class="form-control text-uppercase" id="f_pan" maxlength="10"></div>

                                    <!-- Communication Address -->
                                    <div class="col-12 mt-4">
                                        <h6 class="fw-bold text-primary border-bottom pb-2">Communication Address</h6>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Ward
                                            No/House No.</label><input type="text" name="comm_ward_no"
                                            class="form-control comm-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Mohalla/Village</label><input
                                            type="text" name="comm_mohalla" class="form-control comm-field "></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Panchayat
                                        </label><input type="text" name="comm_panchayat"
                                            class="form-control comm-field ">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Post Office
                                        </label><input type="text" name="comm_po" class="form-control comm-field ">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Police
                                            Station </label><input type="text" name="comm_ps"
                                            class="form-control comm-field "></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Block/Circle </label><input
                                            type="text" name="comm_block" class="form-control comm-field "></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">District
                                        </label><input type="text" name="comm_district"
                                            class="form-control comm-field "></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">State
                                        </label><input type="text" name="comm_state" class="form-control comm-field ">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Pin Code
                                        </label><input type="text" name="comm_pincode"
                                            class="form-control comm-field " maxlength="6" inputmode="numeric"></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Landmark
                                        </label><input type="text" name="comm_landmark"
                                            class="form-control comm-field "></div>

                                    <!-- Correspondence Address -->
                                    <div
                                        class="col-12 mt-4 d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 gap-2">
                                        <h6 class="fw-bold text-info mb-0">Correspondence Address</h6>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input border-primary shadow-sm" type="checkbox"
                                                id="sameAsComm" style="cursor:pointer;">
                                            <label class="form-check-label fw-bold text-primary small" for="sameAsComm"
                                                style="cursor:pointer;">Same as Communication</label>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Ward
                                            No/House No. </label><input type="text" name="corr_ward_no"
                                            class="form-control corr-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Mohalla/Village </label><input
                                            type="text" name="corr_mohalla" class="form-control corr-field "></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Panchayat
                                        </label><input type="text" name="corr_panchayat"
                                            class="form-control corr-field ">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Post Office
                                        </label><input type="text" name="corr_po" class="form-control corr-field ">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Police
                                            Station </label><input type="text" name="corr_ps"
                                            class="form-control corr-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Block/Circle </label><input
                                            type="text" name="corr_block" class="form-control corr-field "></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">District
                                        </label><input type="text" name="corr_district"
                                            class="form-control corr-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">State</label><input type="text"
                                            name="corr_state" class="form-control corr-field"></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Pin Code
                                        </label><input type="text" name="corr_pincode" class="form-control corr-field"
                                            maxlength="6" inputmode="numeric"></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Landmark
                                        </label><input type="text" name="corr_landmark"
                                            class="form-control corr-field"></div>
                                </div>

                                <div class="row g-3 mt-4 pt-3 border-top bg-light rounded p-2" id="statusSection"
                                    style="display:none;">
                                    <div class="col-12 col-md-4">
                                        <label class="form-label text-secondary small fw-bold">Vendor Status</label>
                                        <select name="vendor_status" id="f_status" class="form-select">
                                            <option value="active">Active</option>
                                            <option value="pending">Pending</option>
                                            <option value="inactive">In-Active</option>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-4 leave-fields d-none"><label
                                            class="form-label text-secondary small fw-bold">Date of Leaving</label><input
                                            type="date" name="d_o_l" class="form-control" id="f_dol"></div>
                                    <div class="col-6 col-md-4 leave-fields d-none"><label
                                            class="form-label text-secondary small fw-bold">Leaving Remarks</label><input
                                            type="text" name="leaving_remarks" class="form-control" id="f_remarks">
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 2: MULTIPLE BANK DETAILS -->
                            <div class="tab-pane fade" id="tab-bank">
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                                    <h6 class="text-primary fw-bold mb-0"><i class="fas fa-university me-1"></i> Bank
                                        Account Details <span class="text-danger">*</span></h6>
                                    <button type="button" class="btn btn-sm btn-outline-primary fw-bold"
                                        id="addBankRowBtn">
                                        <i class="fas fa-plus"></i><span class="d-none d-sm-inline ms-1">Add Bank</span>
                                    </button>
                                </div>
                                <div id="bankRowsContainer"></div>
                            </div>

                            <!-- TAB 3: NOMINEE INFO (Optional) -->
                            <div class="tab-pane fade" id="tab-nominee">
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Nominee Name</label><input
                                            type="text" name="nominee_name" class="form-control" id="f_n_name">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Relation</label><input type="text"
                                            name="nominee_relation" class="form-control" id="f_n_rel"></div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Father's Name</label><input
                                            type="text" name="nominee_father_name" class="form-control"
                                            id="f_n_father"></div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Date of Birth</label><input
                                            type="date" name="nominee_dob" class="form-control" id="f_n_dob"></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Mobile
                                            No</label><input type="text" name="nominee_mobile" class="form-control"
                                            id="f_n_mob" maxlength="10" inputmode="numeric"></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Alt. Mobile
                                            No</label><input type="text" name="nominee_alternate_mobile"
                                            class="form-control" id="f_n_alt" maxlength="10" inputmode="numeric">
                                    </div>
                                    <div class="col-12 col-md-4"><label class="form-label text-secondary small">Email
                                            Id</label><input type="email" name="nominee_email" class="form-control"
                                            id="f_n_email"></div>
                                    <div class="col-6"><label
                                            class="form-label text-secondary small">Aadhar</label><input type="text"
                                            name="nominee_aadhar" class="form-control" id="f_n_aadhar" maxlength="12"
                                            inputmode="numeric"></div>
                                    <div class="col-6"><label class="form-label text-secondary small">PAN</label><input
                                            type="text" name="nominee_pan" class="form-control text-uppercase"
                                            id="f_n_pan" maxlength="10"></div>

                                    <div class="col-12 mt-3">
                                        <h6 class="text-primary fw-bold border-bottom pb-2 mb-0"><i
                                                class="fas fa-map-marker-alt me-1"></i> Nominee Communication Address</h6>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Ward
                                            No/House No.</label><input type="text" name="nom_comm_ward_no"
                                            class="form-control nom-comm-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Mohalla/Village</label><input
                                            type="text" name="nom_comm_mohalla" class="form-control nom-comm-field">
                                    </div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Panchayat</label><input type="text"
                                            name="nom_comm_panchayat" class="form-control nom-comm-field"></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Post
                                            Office</label><input type="text" name="nom_comm_po"
                                            class="form-control nom-comm-field"></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Police
                                            Station</label><input type="text" name="nom_comm_ps"
                                            class="form-control nom-comm-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Block/Circle</label><input
                                            type="text" name="nom_comm_block" class="form-control nom-comm-field">
                                    </div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">District</label><input type="text"
                                            name="nom_comm_district" class="form-control nom-comm-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">State</label><input type="text"
                                            name="nom_comm_state" class="form-control nom-comm-field"></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Pin
                                            Code</label><input type="text" name="nom_comm_pincode"
                                            class="form-control nom-comm-field" maxlength="6" inputmode="numeric"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Landmark</label><input type="text"
                                            name="nom_comm_landmark" class="form-control nom-comm-field"></div>

                                    <div
                                        class="col-12 mt-4 d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-0 gap-2">
                                        <h6 class="text-info fw-bold mb-0"><i class="fas fa-home me-1"></i> Nominee
                                            Correspondence Address</h6>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input shadow-sm" type="checkbox" id="nomSameAsComm"
                                                style="cursor:pointer;">
                                            <label class="form-check-label fw-bold text-dark small" for="nomSameAsComm"
                                                style="cursor:pointer;">Same as Communication</label>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Ward
                                            No/House No.</label><input type="text" name="nom_corr_ward_no"
                                            class="form-control nom-corr-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Mohalla/Village</label><input
                                            type="text" name="nom_corr_mohalla" class="form-control nom-corr-field">
                                    </div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Panchayat</label><input type="text"
                                            name="nom_corr_panchayat" class="form-control nom-corr-field"></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Post
                                            Office</label><input type="text" name="nom_corr_po"
                                            class="form-control nom-corr-field"></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Police
                                            Station</label><input type="text" name="nom_corr_ps"
                                            class="form-control nom-corr-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Block/Circle</label><input
                                            type="text" name="nom_corr_block" class="form-control nom-corr-field">
                                    </div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">District</label><input type="text"
                                            name="nom_corr_district" class="form-control nom-corr-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">State</label><input type="text"
                                            name="nom_corr_state" class="form-control nom-corr-field"></div>
                                    <div class="col-6 col-md-3"><label class="form-label small text-secondary">Pin
                                            Code</label><input type="text" name="nom_corr_pincode"
                                            class="form-control nom-corr-field" maxlength="6" inputmode="numeric"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Landmark</label><input type="text"
                                            name="nom_corr_landmark" class="form-control nom-corr-field"></div>
                                </div>
                            </div>

                            <!-- TAB 4: DOCUMENTS (All Optional) -->
                            <div class="tab-pane fade" id="tab-docs">
                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                        class="fas fa-user-circle me-1"></i> Vendor Documents (Optional)</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Aadhar Card (.pdf)</label><input
                                            type="file" name="aadhar_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">PAN Card (.pdf)</label><input
                                            type="file" name="pan_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Bank Passbook (.pdf)</label><input
                                            type="file" name="bank_passbook_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Driving License (.pdf)</label><input
                                            type="file" name="driving_license_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Passport (.pdf)</label><input
                                            type="file" name="passport_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Passport Photo (Img)</label><input
                                            type="file" name="passport_photo" class="form-control form-control-sm"
                                            accept="image/*"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Other Docs (.pdf)</label><input
                                            type="file" name="other_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                </div>

                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                        class="fas fa-user-shield me-1"></i> Nominee Documents (Optional)</h6>
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Aadhar (.pdf)</label><input
                                            type="file" name="nom_aadhar_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee PAN (.pdf)</label><input
                                            type="file" name="nom_pan_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Bank Passbook</label><input
                                            type="file" name="nom_bank_passbook_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Driving License</label><input
                                            type="file" name="nom_driving_license_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Passport (.pdf)</label><input
                                            type="file" name="nom_passport_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Photo (Img)</label><input
                                            type="file" name="nom_passport_photo" class="form-control form-control-sm"
                                            accept="image/*"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Other Docs</label><input
                                            type="file" name="nom_other_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Stepper Modal Footer -->
                        <div
                            class="modal-footer bg-light border-top-0 d-flex justify-content-between align-items-center gap-2">
                            <button type="button" class="btn btn-secondary px-3 px-md-4"
                                data-bs-dismiss="modal">Cancel</button>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-secondary px-3 px-md-4 d-none"
                                    id="vdPrevBtn">
                                    <i class="fas fa-arrow-left"></i><span class="d-none d-sm-inline ms-1">Previous</span>
                                </button>
                                <button type="button" class="btn btn-primary px-3 px-md-4 fw-bold shadow-sm"
                                    id="vdSaveNextBtn">
                                    <span>Save &amp; Next</span><i class="fas fa-arrow-right ms-1"></i>
                                </button>
                                <button type="submit" class="btn text-white px-4 px-md-5 shadow-sm fw-medium d-none"
                                    style="background-color: var(--brand-primary);" id="saveBtn">Save Vendor</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Autofill Confirmation Modal -->
    <div class="modal fade" id="vendorAadharAutofillModal" data-bs-backdrop="static" tabindex="-1"
        style="z-index: 1075;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-user-check me-1"></i> Existing Vendor Found</h6>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1 text-muted small">A previous vendor record was found for:</p>
                    <h5 class="fw-bold text-dark mb-1" id="autofillVendorName"></h5>
                    <span class="badge bg-light text-primary border mb-3" id="autofillVendorCode"></span>
                    <p class="mb-0 small">Do you want to autofill all details into this form?</p>
                </div>
                <div class="modal-footer border-top-0 justify-content-center pb-3">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary px-4 fw-bold" id="confirmVendorAutofillBtn">Yes,
                        Autofill</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Toggle Confirmation Modal -->
    <div class="modal fade" id="statusToggleModal" data-bs-backdrop="static" tabindex="-1" style="z-index: 1070;">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-warning text-dark py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-exchange-alt me-1"></i> Change Status</h6>
                    <button type="button" class="btn-close shadow-none" id="cancelStatusModalBtn"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="fw-bold text-dark mb-3">Do you want this status to be?</p>
                    <input type="hidden" id="status_target_id">
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-warning fw-bold px-3 status-choice-btn"
                            data-status="pending">1. Pending</button>
                        <button type="button" class="btn btn-secondary fw-bold px-3 status-choice-btn"
                            data-status="inactive">2. Inactive</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Response Modal -->
    <div class="modal fade" id="responseModal" tabindex="-1" style="z-index: 1080;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="responseModalTitle">Message</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <i id="responseModalIcon" class="fas fa-3x mb-3"></i>
                    <p id="responseModalMessage" class="mb-0 fw-medium" style="word-wrap: break-word; font-size: 14px;">
                    </p>
                </div>
                <div class="modal-footer border-top-0 justify-content-center pb-4">
                    <button type="button" class="btn px-5 text-white fw-bold shadow-sm" id="responseModalBtn"
                        data-bs-dismiss="modal">OK</button>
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
            const apiToken = localStorage.getItem('emp_token') || localStorage.getItem('admin_token') || '';
            const VIEW_TYPE = window.currentViewType || 'daily';
            const PERM_PREFIX = window.rbacPrefix || 'vendor';
            const VD_TABS = ['#tab-personal', '#tab-bank', '#tab-nominee', '#tab-docs'];

            let mode = 'add';
            let isAdminPower = false;
            let canAppr = false;
            let canRej = false;
            let canToggleStatus = false;
            let activeToggleSwitch = null;
            let isFullDatabaseSelected = false;
            let selectedIds = new Set();
            let pendingVendorAutofillData = null;
            let identifierDebounceTimer = null;
            let lastCheckedIdentifier = '';
            let mobileSearchTimer = null;
            window.isVdEditLoading = false;

            const docFields = [
                'aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf', 'driving_license_pdf', 'passport_pdf',
                'passport_photo', 'other_pdf',
                'nom_aadhar_pdf', 'nom_pan_pdf', 'nom_bank_passbook_pdf', 'nom_driving_license_pdf',
                'nom_passport_pdf', 'nom_passport_photo', 'nom_other_pdf'
            ];

            // ==========================================
            // 1. CONTEXT & PERMISSIONS
            // ==========================================
            $.get('/api/v1/context', function(res) {
                let roleLevel = (res.role_level || '').toLowerCase();
                let privMods = res.privileged_modules || res.module_admin_powers || [];
                isAdminPower = Boolean(
                    res.is_god || ['ceo', 'director', 'admin', 'developer', 'delegated_admin',
                        'scoped_admin'
                    ].includes(roleLevel) ||
                    privMods.includes('*') || privMods.includes('vendor') || privMods.includes(
                        'vendors') || privMods.includes('vendor_dir')
                );
                let perms = res.permissions || [];
                canAppr = Boolean(isAdminPower || perms.includes(PERM_PREFIX + '_appr') || perms.includes(
                    'vendor_appr'));
                canRej = Boolean(isAdminPower || perms.includes(PERM_PREFIX + '_rej') || perms.includes(
                    'vendor_rej'));
                canToggleStatus = Boolean(isAdminPower || canAppr || canRej);

                if (isAdminPower) {
                    $('#bulkPermanentDeleteBtn').removeClass('d-none');
                    $('#globalFilterCard').show();
                    loadTopFilterCompanies();
                } else {
                    $('#globalFilterCard').hide();
                }

                if (typeof table !== 'undefined' && table) table.ajax.reload(null, false);
            });

            // ==========================================
            // 2. INLINE VALIDATION HELPERS
            // ==========================================
            function clearFormErrors() {
                $('#vendorForm .field-error-msg').remove();
                $('#vendorForm .is-invalid').removeClass('is-invalid');
            }

            function showFieldError(el, msg) {
                if (!el || !el.length) return;
                el.addClass('is-invalid');
                let box = el.closest('[class*="col-"]');
                if (!box.length) box = el.parent();
                box.find('.field-error-msg').remove();
                box.append(
                    `<span class="field-error-msg text-danger small d-block mt-1 fw-semibold"><i class="fas fa-exclamation-circle me-1"></i>${msg}</span>`
                );
            }

            $(document).on('input change', '#vendorForm input, #vendorForm select', function() {
                $(this).removeClass('is-invalid');
                $(this).closest('[class*="col-"]').find('.field-error-msg').remove();
            });

            // ==========================================
            // 3. MARITAL STATUS, BANK ROWS & ADDRESS SYNC
            // ==========================================
            function toggleMaritalFields() {
                let val = $('#vendorForm input[name="marital_status"]:checked').val();
                if (val === 'Married') {
                    $('#vd_spouse_div, #vd_anniversary_div').removeClass('d-none');
                } else if (val === 'Other') {
                    $('#vd_spouse_div').removeClass('d-none');
                    $('#vd_anniversary_div').addClass('d-none').find('input').val('');
                } else {
                    $('#vd_spouse_div, #vd_anniversary_div').addClass('d-none').find('input').val('');
                }
            }
            $(document).on('change', '#vendorForm input[name="marital_status"]', toggleMaritalFields);

            function createBankRowHtml(idx, data = {}, isFirst = false) {
                return `
                <div class="bank-row border rounded p-3 mb-3 bg-light position-relative">
                    ${!isFirst ? `<button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2 remove-bank-row"><i class="fas fa-times"></i></button>` : ''}
                    <div class="row g-3">
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Account Holder Name <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][account_name]" class="form-control req-field" value="${data.account_name || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Bank A/c No. <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][account_no]" class="form-control req-field" value="${data.account_no || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Account Type <span class="text-danger">*</span></label>
                            <select name="banks[${idx}][account_type]" class="form-select req-field" required>
                                <option value="">-- Select --</option>
                                <option value="saving" ${(data.account_type || '').toLowerCase() === 'saving' ? 'selected' : ''}>Saving</option>
                                <option value="current" ${(data.account_type || '').toLowerCase() === 'current' ? 'selected' : ''}>Current</option>
                                <option value="cc" ${(data.account_type || '').toLowerCase() === 'cc' ? 'selected' : ''}>CC</option>
                                <option value="od" ${(data.account_type || '').toLowerCase() === 'od' ? 'selected' : ''}>OD</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Bank Name <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][bank_name]" class="form-control req-field" value="${data.bank_name || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Branch Name <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][branch]" class="form-control req-field" value="${data.branch || data.bank_branch || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">IFSC Code <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][ifsc_code]" class="form-control text-uppercase req-field" value="${data.ifsc_code || ''}" required></div>
                    </div>
                </div>`;
            }

            function renderBankRows(banksList = []) {
                $('#bankRowsContainer').empty();
                let list = (Array.isArray(banksList) && banksList.length > 0) ? banksList : [{}];
                list.forEach((b, i) => $('#bankRowsContainer').append(createBankRowHtml(i, b, i === 0)));
            }

            $('#addBankRowBtn').on('click', function() {
                let idx = $('#bankRowsContainer .bank-row').length;
                $('#bankRowsContainer').append(createBankRowHtml(idx, {}, false));
            });

            $(document).on('click', '.remove-bank-row', function() {
                $(this).closest('.bank-row').remove();
                $('#bankRowsContainer .bank-row').each(function(i) {
                    $(this).find('input, select').each(function() {
                        let n = $(this).attr('name');
                        if (n) $(this).attr('name', n.replace(/banks\[\d+\]/,
                            `banks[${i}]`));
                    });
                });
            });

            $('#f_status').on('change', function() {
                if ($(this).val() === 'inactive') $('.leave-fields').removeClass('d-none');
                else {
                    $('.leave-fields').addClass('d-none');
                    $('#f_dol, #f_remarks').val('');
                }
            });

            function fillAddressFields(addressString, prefix) {
                if (!addressString) return;
                let mappings = {
                    'Ward No/House No.': 'ward_no',
                    'Ward No': 'ward_no',
                    'Mohalla/Village': 'mohalla',
                    'Panchayat': 'panchayat',
                    'Panchayat/Circle': 'panchayat',
                    'Post Office': 'po',
                    'Post Office (P.O)': 'po',
                    'P.O': 'po',
                    'Police Station': 'ps',
                    'Police Station (P.S)': 'ps',
                    'P.S.': 'ps',
                    'Block/Circle': 'block',
                    'Block': 'block',
                    'District': 'district',
                    'State': 'state',
                    'Pincode': 'pincode',
                    'Landmark': 'landmark'
                };
                let parts = addressString.split(', ');
                let currentKey = null,
                    currentValue = '';
                parts.forEach(part => {
                    let kv = part.split(' :- ');
                    if (kv.length >= 2 && mappings[kv[0].trim()]) {
                        if (currentKey) $(`input[name="${prefix}_${mappings[currentKey]}"]`).val(
                            currentValue.trim() === 'N/A' ? '' : currentValue.trim());
                        currentKey = kv[0].trim();
                        currentValue = kv.slice(1).join(' :- ');
                    } else if (currentKey) {
                        currentValue += ', ' + part;
                    }
                });
                if (currentKey) $(`input[name="${prefix}_${mappings[currentKey]}"]`).val(currentValue.trim() ===
                    'N/A' ? '' : currentValue.trim());
            }

            function fillNomineeAddressJson(jsonObj) {
                if (!jsonObj || typeof jsonObj !== 'object') return;
                let map = {
                    'Ward No/House No.': 'ward_no',
                    'Ward No': 'ward_no',
                    'Mohalla/Village': 'mohalla',
                    'Panchayat': 'panchayat',
                    'Panchayat/Circle': 'panchayat',
                    'Post Office': 'po',
                    'P.O': 'po',
                    'Police Station': 'ps',
                    'P.S.': 'ps',
                    'Block/Circle': 'block',
                    'Block': 'block',
                    'District': 'district',
                    'State': 'state',
                    'Pincode': 'pincode',
                    'Landmark': 'landmark'
                };
                if (jsonObj.communication_address) {
                    Object.entries(jsonObj.communication_address).forEach(([k, v]) => {
                        if (map[k]) $(`input[name="nom_comm_${map[k]}"]`).val(v || '');
                    });
                }
                if (jsonObj.correspondence_address) {
                    Object.entries(jsonObj.correspondence_address).forEach(([k, v]) => {
                        if (map[k]) $(`input[name="nom_corr_${map[k]}"]`).val(v || '');
                    });
                }
            }

            $('.comm-field').on('input', function() {
                if ($('#sameAsComm').is(':checked')) $(
                    `input[name="${$(this).attr('name').replace('comm_', 'corr_')}"]`).val($(this)
                    .val());
            });
            $('#sameAsComm').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.comm-field').each(function() {
                        $(`input[name="${$(this).attr('name').replace('comm_', 'corr_')}"]`).val($(
                            this).val());
                    });
                    $('.corr-field').prop('readonly', true).addClass('bg-light');
                } else {
                    $('.corr-field').prop('readonly', false).removeClass('bg-light').val('');
                }
            });

            $('.nom-comm-field').on('input', function() {
                if ($('#nomSameAsComm').is(':checked')) $(
                    `input[name="${$(this).attr('name').replace('nom_comm_', 'nom_corr_')}"]`).val($(
                    this).val());
            });
            $('#nomSameAsComm').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.nom-comm-field').each(function() {
                        $(`input[name="${$(this).attr('name').replace('nom_comm_', 'nom_corr_')}"]`)
                            .val($(this).val());
                    });
                    $('.nom-corr-field').prop('readonly', true).addClass('bg-light');
                } else {
                    $('.nom-corr-field').prop('readonly', false).removeClass('bg-light').val('');
                }
            });

            // ==========================================
            // 4. COMPANY / BRANCH DATALIST & LIVE ID
            // ==========================================
            function loadCompanies(callback = null) {
                $.get('/api/v1/landowners/dropdown/companies', function(res) {
                    let opts = '';
                    (res.data || []).forEach(c => opts +=
                        `<option data-value="${c.id}" value="${c.company_name}"></option>`);
                    $('#companyList').html(opts);
                    if (typeof callback === 'function') callback();
                });
            }

            function loadBranches(companyId, callback = null) {
                if (!companyId) {
                    $('#branchList').empty();
                    $('#branch_search_input').val('').prop('readonly', true);
                    $('#hidden_branch_id').val('');
                    return;
                }
                $.get(`/api/v1/landowners/dropdown/branches?company_id=${companyId}`, function(res) {
                    let compName = $('#company_search_input').val();
                    let opts = `<option data-value="" value="Head Office (${compName})"></option>`;
                    (res.data || []).forEach(b => opts +=
                        `<option data-value="${b.id}" value="${b.branch_name}"></option>`);
                    $('#branchList').html(opts);
                    $('#branch_search_input').prop('readonly', false);
                    if (typeof callback === 'function') callback();
                });
            }

            function fetchNextVendorId() {
                if (mode !== 'add') return;
                let compId = $('#hidden_company_id').val();
                let branchId = $('#hidden_branch_id').val() || '';
                if (compId) {
                    $('#f_vendor_id').val('Generating...');
                    $.get(`/api/v1/vendors/next-id?company_id=${compId}&branch_id=${branchId}`, function(res) {
                        if (res.status === 'success') $('#f_vendor_id').val(res.next_id);
                    });
                }
            }

            $('#company_search_input').on('input', function() {
                let val = $(this).val();
                let selectedOption = $(`#companyList option[value="${val}"]`);
                if (selectedOption.length > 0) {
                    let compId = selectedOption.data('value');
                    $('#hidden_company_id').val(compId);
                    $('#branch_search_input').val('');
                    $('#hidden_branch_id').val('');
                    loadBranches(compId, fetchNextVendorId);
                } else {
                    $('#hidden_company_id').val('');
                    $('#branch_search_input').val('').prop('readonly', true);
                    $('#f_vendor_id').val('');
                }
            });

            $('#branch_search_input').on('input', function() {
                let val = $(this).val();
                let selectedOption = $(`#branchList option[value="${val}"]`);
                if (selectedOption.length > 0) {
                    $('#hidden_branch_id').val(selectedOption.data('value'));
                    fetchNextVendorId();
                } else {
                    $('#hidden_branch_id').val('');
                }
            });

            function generatePassword() {
                if (mode === 'edit') return;
                let name = ($('#f_name').val() || '').trim();
                let aadhar = ($('#f_aadhar').val() || '').replace(/\D/g, '');
                let mob = ($('#f_mob').val() || '').replace(/\D/g, '');
                let source = aadhar.length >= 4 ? aadhar : mob;
                if (name.length >= 3 && source.length >= 4) {
                    let pass = name.substring(0, 3).toLowerCase() + '@' + source.slice(-4);
                    $('#f_password').val(pass.charAt(0).toUpperCase() + pass.slice(1));
                } else {
                    $('#f_password').val('');
                }
            }
            $('#f_name, #f_aadhar, #f_mob').on('input', generatePassword);

            // ==========================================
            // 5. SMART IDENTIFIER (10-DIGIT MOBILE OR 12-DIGIT AADHAR)
            // ==========================================
            function triggerSmartIdentifierCheck() {
                if (mode !== 'add') return;
                let val = ($('#smart_identifier').val() || '').replace(/\D/g, '').trim();
                $('#smart_identifier').val(val);
                let msgBox = $('#aadharCheckMsg');

                if (val.length !== 10 && val.length !== 12) {
                    lastCheckedIdentifier = '';
                    msgBox.empty();
                    return;
                }

                // Auto-map value into the exact target field
                if (val.length === 10) {
                    $('#f_mob').val(val);
                    if ($('#f_aadhar').val() === lastCheckedIdentifier) $('#f_aadhar').val('');
                } else if (val.length === 12) {
                    $('#f_aadhar').val(val);
                    if ($('#f_mob').val() === lastCheckedIdentifier) $('#f_mob').val('');
                }
                generatePassword();

                if (val === lastCheckedIdentifier) return;
                lastCheckedIdentifier = val;

                let label = val.length === 12 ? 'Aadhar' : 'Mobile';
                msgBox.html(
                    `<span class="text-info small"><i class="fas fa-spinner fa-spin me-1"></i>Checking ${label}...</span>`
                );

                $.ajax({
                    url: '/api/v1/vendors/check-aadhar',
                    type: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    data: {
                        identifier: val,
                        aadhar: val
                    },
                    success: function(res) {
                        if (res.status === 'success' && res.data) {
                            pendingVendorAutofillData = res.data;
                            $('#autofillVendorName').text(res.data.full_name || 'Vendor');
                            $('#autofillVendorCode').text(res.data.vendor_id || '');
                            msgBox.html(
                                `<span class="text-success small fw-bold"><i class="fas fa-check-circle me-1"></i>Matched by ${label}!</span>`
                            );
                            $('#vendorAadharAutofillModal').modal('show');
                        } else {
                            pendingVendorAutofillData = null;
                            msgBox.html(
                                `<span class="text-muted small">New ${label} mapped to ${label === 'Aadhar' ? 'Aadhar No.' : 'Contact No.'}</span>`
                            );
                        }
                    },
                    error: function() {
                        pendingVendorAutofillData = null;
                        msgBox.empty();
                    }
                });
            }

            $('#smart_identifier').on('input', function() {
                clearTimeout(identifierDebounceTimer);
                let val = $(this).val().replace(/\D/g, '');
                $(this).val(val);
                if (val.length === 10 || val.length === 12) {
                    identifierDebounceTimer = setTimeout(triggerSmartIdentifierCheck, 550);
                } else {
                    lastCheckedIdentifier = '';
                    $('#aadharCheckMsg').empty();
                }
            }).on('blur', function() {
                clearTimeout(identifierDebounceTimer);
                let len = $(this).val().trim().length;
                if (len === 10 || len === 12) triggerSmartIdentifierCheck();
            });

            function applyVendorAutofill(d) {
                Object.keys(d).forEach(key => {
                    if (['id', 'vendor_id', 'password', 'company_id', 'branch_id', 'communication_address',
                            'correspondence_address', 'nominee_address_json', 'vendor_status'
                        ].includes(key)) return;
                    let input = $(`#vendorForm [name="${key}"]`);
                    if (input.length && input.attr('type') !== 'file' && input.attr('type') !== 'radio') {
                        if (typeof d[key] !== 'object' && d[key] !== null) input.val(d[key]);
                    }
                });

                fillAddressFields(d.communication_address, 'comm');
                fillAddressFields(d.correspondence_address, 'corr');
                if (d.communication_address && d.communication_address === d.correspondence_address) {
                    $('#sameAsComm').prop('checked', true).trigger('change');
                }
                fillNomineeAddressJson(d.nominee_address_json);

                let banks = (d.banks && d.banks.length) ? d.banks : (d.account_no ? [{
                    account_name: d.account_name,
                    account_no: d.account_no,
                    account_type: d.account_type,
                    bank_name: d.bank_name,
                    branch: d.bank_branch,
                    ifsc_code: d.ifsc_code
                }] : [{}]);
                renderBankRows(banks);

                $('input[name="gender"]').prop('checked', false);
                if (d.gender) $(`input[name="gender"][value="${d.gender}"]`).prop('checked', true);
                $('input[name="marital_status"]').prop('checked', false);
                if (d.marital_status) $(`input[name="marital_status"][value="${d.marital_status}"]`).prop('checked',
                    true);
                toggleMaritalFields();

                $('.old-doc-hidden').remove();
                docFields.forEach(field => {
                    let filePath = d[field];
                    let input = $(`#vendorForm [name="${field}"]`);
                    if (input.length && filePath) {
                        $('#vendorForm').append(
                            `<input type="hidden" name="old_${field}" class="old-doc-hidden" value="${filePath}">`
                        );
                        let wrapper = input.next('.file-preview-wrapper');
                        let content = wrapper.find('.preview-content');
                        let fullUrl = filePath.startsWith('/') ? filePath : '/' + filePath;
                        let ext = filePath.split('.').pop().toLowerCase();
                        content.html(['jpg', 'jpeg', 'png', 'webp', 'bmp'].includes(ext) ?
                            `<img src="${fullUrl}" style="max-height:70px; max-width:100%; border-radius:6px; object-fit:contain;">` :
                            `<div class="d-flex align-items-center gap-2"><i class="fas fa-file-pdf text-danger flex-shrink-0"></i><a href="${fullUrl}" target="_blank" class="preview-filename fw-bold text-decoration-none">View File</a></div>`
                        );
                        wrapper.show();
                    }
                });

                $('#edit_id').val('');
                generatePassword();
            }

            $('#confirmVendorAutofillBtn').on('click', function() {
                if (pendingVendorAutofillData) {
                    applyVendorAutofill(pendingVendorAutofillData);
                    $('#aadharCheckMsg').html(
                        '<span class="text-success small fw-bold"><i class="fas fa-check-circle me-1"></i>Autofilled!</span>'
                    );
                }
                $('#vendorAadharAutofillModal').modal('hide');
            });

            // ==========================================
            // 6. TAB LOCKING & STEPPER NAVIGATION
            // ==========================================
            function isVdTabValid(tabSelector, highlight = false) {
                let valid = true,
                    checkedRadios = {};

                // Personal tab: Require either 10-digit Mobile OR 12-digit Aadhar
                if (tabSelector === '#tab-personal') {
                    let mob = ($('#f_mob').val() || '').replace(/\D/g, '');
                    let aad = ($('#f_aadhar').val() || '').replace(/\D/g, '');
                    if (mob.length !== 10 && aad.length !== 12) {
                        valid = false;
                        if (highlight) showFieldError($('#smart_identifier'),
                            'Please enter a valid 10-digit Mobile No. or 12-digit Aadhar No.');
                    }
                }

                $(`${tabSelector} .req-field`).each(function() {
                    let el = $(this);
                    if (el.closest('.d-none').length) return;
                    let name = el.attr('name') || el.attr('id'),
                        ok = true;

                    if (el.attr('type') === 'radio') {
                        if (checkedRadios[name]) return;
                        checkedRadios[name] = true;
                        ok = $(`${tabSelector} [name="${name}"]:checked`).length > 0;
                    } else {
                        ok = (el.val() || '').toString().trim() !== '';
                    }

                    if (!ok) {
                        valid = false;
                        if (highlight) {
                            let targetEl = el.attr('type') === 'hidden' ? el.prev('input') : el;
                            let lbl = targetEl.closest('[class*="col-"]').find('label.form-label').first()
                                .text().replace('*', '').trim() || 'This field';
                            showFieldError(targetEl, `${lbl} is required.`);
                        } else {
                            return false;
                        }
                    }
                });
                return valid;
            }

            function updateStepperFooter() {
                let activeTab = $('#vendorModal .nav-tabs .nav-link.active').attr('data-bs-target');
                let idx = VD_TABS.indexOf(activeTab);
                $('#vdPrevBtn').toggleClass('d-none', idx <= 0);
                $('#vdSaveNextBtn').toggleClass('d-none', idx === VD_TABS.length - 1);
                $('#saveBtn').toggleClass('d-none', idx !== VD_TABS.length - 1);
            }

            $('#vendorModal .nav-tabs button[data-bs-toggle="tab"]').on('show.bs.tab', function(e) {
                if (window.isVdEditLoading) return;
                let targetIdx = VD_TABS.indexOf($(e.target).attr('data-bs-target'));
                let currentIdx = VD_TABS.indexOf($(e.relatedTarget).attr('data-bs-target'));
                if (targetIdx > currentIdx) {
                    for (let i = 0; i < targetIdx; i++) {
                        if (!isVdTabValid(VD_TABS[i], true)) {
                            e.preventDefault();
                            showMessage(
                                'Please fill all mandatory (*) fields before moving to the next tab.',
                                'error');
                            return;
                        }
                    }
                }
            }).on('shown.bs.tab', updateStepperFooter);

            $('#vdSaveNextBtn').on('click', function() {
                let activeTab = $('#vendorModal .nav-tabs .nav-link.active').attr('data-bs-target');
                let idx = VD_TABS.indexOf(activeTab);
                if (!isVdTabValid(activeTab, true)) {
                    let firstErr = $(`${activeTab} .is-invalid`).first();
                    if (firstErr.length) firstErr[0].scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                    return;
                }
                if (idx < VD_TABS.length - 1) $(`#vendorModal button[data-bs-target="${VD_TABS[idx + 1]}"]`)
                    .tab('show');
            });

            $('#vdPrevBtn').on('click', function() {
                let activeTab = $('#vendorModal .nav-tabs .nav-link.active').attr('data-bs-target');
                let idx = VD_TABS.indexOf(activeTab);
                if (idx > 0) $(`#vendorModal button[data-bs-target="${VD_TABS[idx - 1]}"]`).tab('show');
            });

            // ==========================================
            // 7. CONTEXT LOCK, OPEN MODAL & SUBMIT
            // ==========================================
            window.applyContextLock = function() {
                $.get('/api/v1/branches/ui-context', function(res) {
                    let ctx = res.context || res.data || res || {};
                    let company = res.company || {};
                    let isMaster = (company && !company.parent_id && !ctx.branch_id);

                    let compInput = $('#company_search_input');
                    let branchInput = $('#branch_search_input');

                    if (isAdminPower || ctx.is_god || isMaster) {
                        compInput.prop('readonly', false);
                        branchInput.prop('readonly', false);
                    } else if (ctx.is_director || (company && company.parent_id && !ctx.branch_id)) {
                        compInput.val(company.company_name).prop('readonly', true);
                        $('#hidden_company_id').val(ctx.company_id);
                        loadBranches(ctx.company_id, fetchNextVendorId);
                        branchInput.prop('readonly', false);
                    } else {
                        compInput.val(company ? company.company_name : 'Unknown').prop('readonly',
                            true);
                        $('#hidden_company_id').val(ctx.company_id);
                        branchInput.prop('readonly', true);
                        if (mode === 'add') {
                            branchInput.val('Locked to your Branch');
                            $('#hidden_branch_id').val(ctx.branch_id || '');
                            fetchNextVendorId();
                        }
                    }
                });
            };

            window.openModal = function(type, id = null) {
                mode = type;
                $('#vendorForm')[0].reset();
                clearFormErrors();
                $('#edit_id').val('');
                $('.file-preview-wrapper').hide().find('.preview-content').empty();
                $('#modalTitle').html(type === 'add' ?
                    '<i class="fas fa-user-plus me-2 text-primary"></i> Register Vendor' :
                    '<i class="fas fa-edit me-2 text-primary"></i> Edit Vendor');
                $('.old-doc-hidden').remove();
                $('#aadharCheckMsg').empty();
                lastCheckedIdentifier = '';
                pendingVendorAutofillData = null;
                $('#vd_spouse_div, #vd_anniversary_div').addClass('d-none');
                $('.corr-field, .nom-corr-field').prop('readonly', false).removeClass('bg-light');

                window.isVdEditLoading = true;
                $('#vendorModal .nav-tabs button:first').tab('show');
                window.isVdEditLoading = false;
                updateStepperFooter();
                renderBankRows([{}]);

                if (type === 'add') $('#statusSection').hide();
                else $('#statusSection').show();

                $('#vendorModal').modal('show');
                $('#company_search_input').val('Loading...').prop('readonly', true);

                loadCompanies(function() {
                    if (type === 'add') {
                        $('#f_password').val('').prop('readonly', true);
                        $('#f_vendor_id').val('');
                        $('#company_search_input').val('').prop('readonly', false);
                        applyContextLock();
                    } else {
                        $('#f_password').prop('readonly', false);
                        $.get(`/api/v1/vendors/${id}`, function(res) {
                            let d = res.data;
                            $('#edit_id').val(d.id);
                            if (d.company) {
                                $('#company_search_input').val(d.company.company_name).prop(
                                    'readonly', false);
                                $('#hidden_company_id').val(d.company_id);
                            }
                            if (d.branch) {
                                $('#branch_search_input').val(d.branch.branch_name);
                                $('#hidden_branch_id').val(d.branch_id);
                            } else if (d.company) {
                                $('#branch_search_input').val('Head Office (' + d.company
                                    .company_name + ')');
                                $('#hidden_branch_id').val('');
                            }
                            $('#f_vendor_id').val(d.vendor_id);
                            $('#f_password').val(d.password);
                            $('#f_name').val(d.full_name);
                            $('#f_vtype').val(d.vendor_type);
                            $('#f_gstin').val(d.vendor_gstin);
                            $('#f_father').val(d.father_name);
                            $('#f_mother').val(d.mother_name);
                            $('#f_blood').val(d.blood_group);
                            $('#f_dob').val(d.dob);
                            $('#f_spouse').val(d.spouse_name);
                            $('#f_doa').val(d.anniversary_date);
                            $('#f_mob').val(d.contact_no);
                            $('#f_alt').val(d.alternate_no);
                            $('#f_email').val(d.email);
                            $('#f_aadhar').val(d.aadhar_no);
                            $('#smart_identifier').val(d.aadhar_no || d.contact_no || '');
                            $('#f_pan').val(d.pan_no);

                            fillAddressFields(d.communication_address, 'comm');
                            fillAddressFields(d.correspondence_address, 'corr');
                            if (d.communication_address && d.communication_address === d
                                .correspondence_address) {
                                $('#sameAsComm').prop('checked', true).trigger('change');
                            }
                            fillNomineeAddressJson(d.nominee_address_json);

                            if (d.gender) $(`input[name="gender"][value="${d.gender}"]`).prop(
                                'checked', true);
                            if (d.marital_status) $(
                                    `input[name="marital_status"][value="${d.marital_status}"]`)
                                .prop('checked', true);
                            toggleMaritalFields();

                            $('#f_status').val(d.vendor_status).trigger('change');
                            $('#f_dol').val(d.d_o_l);
                            $('#f_remarks').val(d.leaving_remarks);

                            let banks = (d.banks && d.banks.length) ? d.banks : (d.account_no ?
                                [{
                                    account_name: d.account_name,
                                    account_no: d.account_no,
                                    account_type: d.account_type,
                                    bank_name: d.bank_name,
                                    branch: d.bank_branch,
                                    ifsc_code: d.ifsc_code
                                }] : [{}]);
                            renderBankRows(banks);

                            $('#f_n_name').val(d.nominee_name);
                            $('#f_n_rel').val(d.nominee_relation);
                            $('#f_n_father').val(d.nominee_father_name);
                            $('#f_n_dob').val(d.nominee_dob);
                            $('#f_n_mob').val(d.nominee_mobile);
                            $('#f_n_alt').val(d.nominee_alternate_mobile);
                            $('#f_n_email').val(d.nominee_email);
                            $('#f_n_aadhar').val(d.nominee_aadhar);
                            $('#f_n_pan').val(d.nominee_pan);

                            docFields.forEach(field => {
                                let filePath = d[field];
                                let input = $(`#vendorForm [name="${field}"]`);
                                if (input.length && filePath) {
                                    $('#vendorForm').append(
                                        `<input type="hidden" name="old_${field}" class="old-doc-hidden" value="${filePath}">`
                                    );
                                    let wrapper = input.next('.file-preview-wrapper');
                                    let content = wrapper.find('.preview-content');
                                    let fullUrl = filePath.startsWith('/') ? filePath :
                                        '/' + filePath;
                                    let ext = filePath.split('.').pop().toLowerCase();
                                    content.html(['jpg', 'jpeg', 'png', 'webp', 'bmp']
                                        .includes(ext) ?
                                        `<img src="${fullUrl}" style="max-height:70px; max-width:100%; border-radius:6px; object-fit:contain;">` :
                                        `<div class="d-flex align-items-center gap-2"><i class="fas fa-file-pdf text-danger flex-shrink-0"></i><a href="${fullUrl}" target="_blank" class="preview-filename fw-bold text-decoration-none">View File</a></div>`
                                    );
                                    wrapper.show();
                                }
                            });
                        });
                    }
                });
            };

            $('#vendorForm').on('submit', function(e) {
                e.preventDefault();
                clearFormErrors();
                let formData = new FormData(this);
                let id = $('#edit_id').val();
                let url = mode === 'add' ? '/api/v1/vendors' : `/api/v1/vendors/${id}`;
                if (mode === 'edit') formData.append('_method', 'PUT');

                let btn = $('#saveBtn');
                btn.prop('disabled', true).text('Saving...');

                $.ajax({
                    url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        $('#vendorModal').modal('hide');
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    },
                    error: function(err) {
                        if (err.status === 422 && err.responseJSON && err.responseJSON.errors) {
                            let firstEl = null;
                            Object.keys(err.responseJSON.errors).forEach(key => {
                                let fieldName = key.includes('.') ? key.replace(
                                    /\.(\d+)\./g, '[$1][').replace(/\.(\w+)$/,
                                    '][$1]') : key;
                                let el = $(`#vendorForm [name="${fieldName}"]`).first();
                                if (el.length) {
                                    let targetEl = el.attr('type') === 'hidden' ? el
                                        .prev('input') : el;
                                    showFieldError(targetEl, err.responseJSON.errors[
                                        key][0]);
                                    if (!firstEl) firstEl = targetEl;
                                }
                            });
                            if (firstEl) {
                                let pane = firstEl.closest('.tab-pane');
                                if (pane.length) {
                                    window.isVdEditLoading = true;
                                    $(`#vendorModal button[data-bs-target="#${pane.attr('id')}"]`)
                                        .tab('show');
                                    window.isVdEditLoading = false;
                                    updateStepperFooter();
                                }
                                firstEl[0].scrollIntoView({
                                    behavior: 'smooth',
                                    block: 'center'
                                });
                            }
                        } else {
                            showMessage(err.responseJSON?.message || 'Something went wrong!',
                                'error');
                        }
                    },
                    complete: () => btn.prop('disabled', false).text('Save Vendor')
                });
            });

            // ==========================================
            // 8. DATATABLE & MOBILE CARDS
            // ==========================================
            let table = $('#vendorTable').DataTable({
                language: {
                    infoFiltered: ''
                },
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/api/v1/vendors',
                    data: function(d) {
                        d.type = VIEW_TYPE;
                        d.company_id = $('#filter_company_id').val() || '';
                        d.branch_id = $('#filter_branch_id').val() || '';
                    }
                },
                dom: '<"row mb-3"<"col-md-6"l><"col-md-6"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>',
                buttons: [],
                columns: [{
                        data: 'id',
                        orderable: false,
                        className: 'text-center',
                        render: d =>
                            `<input type="checkbox" class="form-check-input row-checkbox" value="${d}">`
                    },
                    {
                        data: 'vendor_id',
                        render: d => `<span class="fw-bold text-primary">${d}</span>`
                    },
                    {
                        data: 'branch_id',
                        render: (d, t, row) => {
                            let compName = row.company?.company_name || row.branch?.company
                                ?.company_name || 'N/A';
                            let branchName = row.branch ? row.branch.branch_name : 'Head Office';
                            return `<div class="small fw-bold text-dark">${compName}</div><div class="small text-muted"><i class="fas fa-code-branch me-1"></i>${branchName}</div>`;
                        }
                    },
                    {
                        data: 'full_name',
                        render: d => `<span class="fw-bold text-dark">${d || 'N/A'}</span>`
                    },
                    {
                        data: 'vendor_type',
                        render: d => d || '-'
                    },
                    {
                        data: 'contact_no',
                        render: d => d || 'N/A'
                    },
                    {
                        data: 'vendor_status',
                        render: (d, t, row) => {
                            if (row.deleted_at) {
                                let delBy = row.deleted_by_name ?
                                    `<br><small class="text-muted">By: ${row.deleted_by_name}</small>` :
                                    '';
                                return `<span class="badge bg-danger">Deleted</span>${delBy}`;
                            }
                            let isActive = (d === 'active');
                            let isPending = (d === 'pending' || !d);
                            let badge = isActive ?
                                `<span class="badge bg-success">Active</span>` :
                                (isPending ?
                                    `<span class="badge bg-warning text-dark">Pending</span>` :
                                    `<span class="badge bg-secondary">Inactive</span>`);
                            let toggleHtml = canToggleStatus ?
                                `<div class="form-check form-switch d-inline-block ms-2 mb-0 align-middle">
                                       <input class="form-check-input status-toggle-switch c-pointer" type="checkbox" data-id="${row.id}" ${isActive ? 'checked' : ''}>
                                   </div>` : '';
                            let apprRejHtml = '';
                            if (isPending && (canAppr || canRej)) {
                                apprRejHtml = `<div class="mt-1 d-flex gap-1">
                                    ${canAppr ? `<button type="button" class="btn btn-xs btn-success py-0 px-2 approve-btn" data-id="${row.id}" title="Approve"><i class="fas fa-check"></i></button>` : ''}
                                    ${canRej  ? `<button type="button" class="btn btn-xs btn-danger py-0 px-2 reject-btn" data-id="${row.id}" title="Reject"><i class="fas fa-times"></i></button>` : ''}
                                </div>`;
                            }
                            return `<div><div class="d-flex align-items-center">${badge}${toggleHtml}</div>${apprRejHtml}</div>`;
                        }
                    },
                    {
                        data: 'id',
                        className: 'text-end text-nowrap',
                        orderable: false,
                        render: (d, t, row) => {
                            let delOrRestore = row.deleted_at ?
                                (isAdminPower ?
                                    `<button type="button" class="btn btn-sm btn-light text-success restore-btn" data-id="${d}" title="Restore"><i class="fas fa-trash-restore"></i></button>` :
                                    '') :
                                `<button type="button" class="btn btn-sm btn-light text-danger delete-btn secured-item" data-permission="${PERM_PREFIX}_delete" data-id="${d}" title="Delete"><i class="fas fa-trash-alt"></i></button>`;
                            return `<div class="d-flex justify-content-end gap-1">
                                <button type="button" class="btn btn-sm btn-light text-info view-btn" data-id="${d}" title="View"><i class="fas fa-eye"></i></button>
                                <button type="button" class="btn btn-sm btn-light text-primary edit-btn secured-item" data-permission="${PERM_PREFIX}_edit" data-id="${d}" title="Edit"><i class="fas fa-edit"></i></button>
                                ${delOrRestore}
                            </div>`;
                        }
                    }
                ],
                drawCallback: function(settings) {
                    renderMobileCards(settings.json ? settings.json.data : []);
                    $('#selectAllPage').prop('checked', false);
                    isFullDatabaseSelected = false;
                    selectedIds.clear();
                    updateFloatingBar();
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();
                }
            });

            function renderMobileCards(data) {
                let html = '';
                if (!data || data.length === 0) {
                    html = '<div class="text-center p-3 text-muted bg-light rounded">No vendors found.</div>';
                } else {
                    data.forEach(d => {
                        let isActive = (d.vendor_status === 'active');
                        let isPending = (d.vendor_status === 'pending' || !d.vendor_status);
                        let badge = d.deleted_at ?
                            `<span class="badge bg-danger">Deleted</span>` :
                            (isActive ? `<span class="badge bg-success">Active</span>` : (isPending ?
                                `<span class="badge bg-warning text-dark">Pending</span>` :
                                `<span class="badge bg-secondary">Inactive</span>`));
                        let mobileToggle = (!d.deleted_at && canToggleStatus) ?
                            `<div class="form-check form-switch d-inline-block ms-2 mb-0 align-middle">
                                   <input class="form-check-input status-toggle-switch c-pointer" type="checkbox" data-id="${d.id}" ${isActive ? 'checked' : ''}>
                               </div>` : '';
                        let mobileApprRej = (!d.deleted_at && isPending && (canAppr || canRej)) ?
                            `<div class="mt-1 d-flex justify-content-end gap-1">
                                   ${canAppr ? `<button type="button" class="btn btn-xs btn-success py-0 px-2 approve-btn" data-id="${d.id}" title="Approve"><i class="fas fa-check"></i></button>` : ''}
                                   ${canRej  ? `<button type="button" class="btn btn-xs btn-danger py-0 px-2 reject-btn" data-id="${d.id}" title="Reject"><i class="fas fa-times"></i></button>` : ''}
                               </div>` : '';
                        let compName = d.company?.company_name || d.branch?.company?.company_name || 'N/A';
                        let branchName = d.branch ? d.branch.branch_name : 'Head Office';
                        let delOrRestore = d.deleted_at ?
                            (isAdminPower ?
                                `<button type="button" class="btn btn-sm btn-light text-success flex-fill restore-btn" data-id="${d.id}" title="Restore"><i class="fas fa-trash-restore"></i></button>` :
                                '') :
                            `<button type="button" class="btn btn-sm btn-light text-danger flex-fill delete-btn secured-item" data-permission="${PERM_PREFIX}_delete" data-id="${d.id}" title="Delete"><i class="fas fa-trash-alt"></i></button>`;

                        html += `<div class="mobile-item">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-start gap-2">
                                    <input type="checkbox" class="form-check-input row-checkbox mt-1" value="${d.id}">
                                    <div><h6 class="fw-bold text-dark mb-0">${d.full_name}</h6><span class="text-primary small fw-bold">${d.vendor_id}</span></div>
                                </div>
                                <div class="text-end">
                                    <div class="d-flex align-items-center justify-content-end">${badge}${mobileToggle}</div>
                                    ${mobileApprRej}
                                </div>
                            </div>
                            <div class="small text-muted"><i class="fas fa-building me-1 text-primary"></i> ${compName} &bull; ${branchName}</div>
                            <div class="small text-muted"><i class="fas fa-tag me-1"></i> ${d.vendor_type || 'N/A'} | <i class="fas fa-phone me-1"></i> ${d.contact_no || 'N/A'}</div>
                            <div class="mt-2 pt-2 border-top d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-light text-info flex-fill view-btn" data-id="${d.id}" title="View"><i class="fas fa-eye"></i></button>
                                <button type="button" class="btn btn-sm btn-light text-primary flex-fill edit-btn secured-item" data-permission="${PERM_PREFIX}_edit" data-id="${d.id}" title="Edit"><i class="fas fa-edit"></i></button>
                                ${delOrRestore}
                            </div>
                        </div>`;
                    });
                }
                $('#mobileCardsContainer').html(html);
                if (typeof window.applyPermissions === 'function') window.applyPermissions();
            }

            $('#mobileSearch').on('keyup', function() {
                clearTimeout(mobileSearchTimer);
                let v = $(this).val();
                mobileSearchTimer = setTimeout(() => table.search(v).draw(), 350);
            });

            // ==========================================
            // 9. ACTIONS, FLOATING BAR, PRINT, TOGGLE
            // ==========================================
            function updateFloatingBar() {
                $('#selectedCount').text(isFullDatabaseSelected ? 'All' : selectedIds.size);
                $('#floatingActionBar').toggleClass('d-none', !(selectedIds.size > 0 || isFullDatabaseSelected));
            }

            $(document).on('change', '.row-checkbox', function() {
                if (isFullDatabaseSelected) isFullDatabaseSelected = false;
                if ($(this).is(':checked')) selectedIds.add($(this).val());
                else {
                    selectedIds.delete($(this).val());
                    $('#selectAllPage').prop('checked', false);
                }
                updateFloatingBar();
            });

            $('#selectAllPage').on('change', function() {
                isFullDatabaseSelected = false;
                let checked = $(this).is(':checked');
                $('.row-checkbox').each(function() {
                    $(this).prop('checked', checked);
                    if (checked) selectedIds.add($(this).val());
                    else selectedIds.delete($(this).val());
                });
                updateFloatingBar();
            });

            $('#selectAllDbBtn').on('click', function() {
                isFullDatabaseSelected = true;
                $('.row-checkbox, #selectAllPage').prop('checked', true);
                updateFloatingBar();
            });

            $('#closeFloatingBar').on('click', function() {
                isFullDatabaseSelected = false;
                selectedIds.clear();
                $('.row-checkbox, #selectAllPage').prop('checked', false);
                updateFloatingBar();
            });

            $('#bulkDeleteBtn').on('click', function() {
                if (!confirm('Move selected vendors to trash?')) return;
                $.post('/api/v1/vendors/bulk-delete', {
                    ids: Array.from(selectedIds),
                    full_database: isFullDatabaseSelected,
                    search: $('#vendorTable_filter input').val(),
                    type: VIEW_TYPE
                }, function(res) {
                    $('#closeFloatingBar').click();
                    table.ajax.reload(null, false);
                    showMessage(res.message, 'success');
                });
            });

            $('#bulkPermanentDeleteBtn').on('click', function() {
                if (!confirm('WARNING: Permanently delete selected vendors? This cannot be undone!'))
                    return;
                $.post('/api/v1/vendors/bulk-delete-permanent', {
                    ids: Array.from(selectedIds)
                }, function(res) {
                    $('#closeFloatingBar').click();
                    table.ajax.reload(null, false);
                    showMessage(res.message, 'success');
                });
            });

            $(document).on('click', '.edit-btn', function() {
                openModal('edit', $(this).data('id'));
            });

            $(document).on('click', '.view-btn', function() {
                $.get(`/api/v1/vendors/${$(this).data('id')}`, function(res) {
                    let d = res.data;
                    $('#v_vendor_id').text(d.vendor_id || 'N/A');
                    $('#v_password').text(d.password || 'N/A');
                    let branchText = d.branch ?
                        ((d.branch.company ? d.branch.company.company_name : '') + ' - ' + d.branch
                            .branch_name) :
                        ('Head Office' + (d.company ? ` (${d.company.company_name})` : ''));
                    $('#v_branch').text(branchText);
                    $('#v_type').text(d.vendor_type || 'N/A');
                    $('#v_status').text(d.vendor_status ? d.vendor_status.toUpperCase() : 'PENDING')
                        .attr('class', d.vendor_status === 'active' ? 'badge bg-success' : (d
                            .vendor_status === 'pending' ? 'badge bg-warning text-dark' :
                            'badge bg-secondary'));
                    $('#v_name').text(d.full_name || 'N/A');
                    $('#v_mobile').text(d.contact_no || 'N/A');
                    $('#v_email').text(d.email || 'N/A');
                    $('#v_aadhar').text(d.aadhar_no || 'N/A');
                    $('#v_pan').text(d.pan_no || 'N/A');
                    $('#v_gstin').text(d.vendor_gstin || 'N/A');
                    $('#v_nom_name').text(d.nominee_name || 'N/A');
                    $('#v_nom_rel').text(d.nominee_relation || 'N/A');
                    $('#v_nom_mob').text(d.nominee_mobile || 'N/A');
                    $('#viewModal').modal('show');
                });
            });

            $(document).on('click', '.delete-btn', function() {
                if (confirm('Move this Vendor to trash?')) {
                    $.ajax({
                        url: `/api/v1/vendors/${$(this).data('id')}`,
                        type: 'DELETE',
                        success: res => {
                            table.ajax.reload(null, false);
                            showMessage(res.message, 'success');
                        }
                    });
                }
            });

            $(document).on('click', '.restore-btn', function() {
                if (confirm('Restore this Vendor?')) {
                    $.post(`/api/v1/vendors/${$(this).data('id')}/restore`, res => {
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    });
                }
            });

            $(document).on('click', '.approve-btn', function() {
                if (confirm('Approve this vendor?')) {
                    $.post(`/api/v1/vendors/${$(this).data('id')}/approve`, res => {
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    });
                }
            });

            $(document).on('click', '.reject-btn', function() {
                if (confirm('Reject this vendor?')) {
                    $.post(`/api/v1/vendors/${$(this).data('id')}/reject`, res => {
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    });
                }
            });

            // Status Toggle Switch
            $(document).on('change', '.status-toggle-switch', function() {
                let sw = $(this),
                    id = sw.data('id');
                if (sw.is(':checked')) {
                    updateVendorStatus(id, 'active', sw);
                } else {
                    activeToggleSwitch = sw;
                    $('#status_target_id').val(id);
                    $('#statusToggleModal').modal('show');
                }
            });

            $('.status-choice-btn').on('click', function() {
                let id = $('#status_target_id').val(),
                    chosen = $(this).data('status');
                $('#statusToggleModal').modal('hide');
                updateVendorStatus(id, chosen, activeToggleSwitch);
                activeToggleSwitch = null;
            });

            $('#cancelStatusModalBtn').on('click', function() {
                if (activeToggleSwitch) {
                    activeToggleSwitch.prop('checked', true);
                    activeToggleSwitch = null;
                }
            });

            function updateVendorStatus(id, status, sw) {
                $.ajax({
                    url: `/api/v1/vendors/${id}/status`,
                    type: 'POST',
                    data: {
                        status: status
                    },
                    success: res => {
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    },
                    error: err => {
                        if (sw) sw.prop('checked', !sw.is(':checked'));
                        showMessage(err.responseJSON?.message || 'Failed to update status!', 'error');
                    }
                });
            }

            // Top Live Filters (Admin & Privileged Only)
            function loadTopFilterCompanies() {
                $.get('/api/v1/landowners/dropdown/companies', function(res) {
                    let opts = '<option value="">-- All Companies --</option>';
                    (res.data || []).forEach(c => opts +=
                        `<option value="${c.id}">${c.company_name}</option>`);
                    $('#filter_company_id').html(opts);
                });
            }

            $('#filter_company_id').on('change', function() {
                let compId = $(this).val();
                let $br = $('#filter_branch_id');
                if (!compId) {
                    $br.html('<option value="">-- All Branches --</option>').prop('disabled', true);
                    table.ajax.reload();
                    return;
                }
                $br.prop('disabled', false).html('<option value="">Loading...</option>');
                $.get(`/api/v1/landowners/dropdown/branches?company_id=${compId}`, function(res) {
                    let opts =
                        `<option value="">-- All Branches --</option><option value="HO_${compId}">Head Office</option>`;
                    (res.data || []).forEach(b => opts +=
                        `<option value="${b.id}">${b.branch_name}</option>`);
                    $br.html(opts);
                });
                table.ajax.reload();
            });

            $('#filter_branch_id').on('change', () => table.ajax.reload());
            $('#resetFiltersBtn').on('click', function() {
                $('#filter_company_id').val('');
                $('#filter_branch_id').html('<option value="">-- All Branches --</option>').prop('disabled',
                    true);
                table.ajax.reload();
            });

            // Filtered Export Excel & Print List
            function buildVendorQueryParams() {
                let params = new URLSearchParams({
                    type: VIEW_TYPE,
                    company_id: $('#filter_company_id').val() || '',
                    branch_id: $('#filter_branch_id').val() || '',
                    token: apiToken
                });
                if (selectedIds.size > 0 && !isFullDatabaseSelected) params.set('ids', Array.from(selectedIds).join(
                    ','));
                return params.toString();
            }

            $(document).on('click', '.export-excel-btn', function(e) {
                e.preventDefault();
                let portal = window.location.pathname.split('/')[1] || 'admin';
                window.location.href = `/${portal}/vendors/export-excel?${buildVendorQueryParams()}`;
            });

            $(document).on('click', '.print-list-btn', function(e) {
                e.preventDefault();
                let portal = window.location.pathname.split('/')[1] || 'admin';
                window.open(`/${portal}/vendors/print-list?${buildVendorQueryParams()}`, '_blank');
            });

            // Overlap-Free File Previews
            $('input[type="file"]').each(function() {
                if ($(this).next('.file-preview-wrapper').length === 0) {
                    $(this).after(
                        `<div class="file-preview-wrapper"><button type="button" class="btn btn-danger remove-preview-btn" title="Remove"><i class="fas fa-times"></i></button><div class="preview-content text-center"></div></div>`
                    );
                }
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
                                `<img src="${e.target.result}" style="max-height:70px; max-width:100%; border-radius:6px; object-fit:contain;">`
                            );
                            wrapper.slideDown();
                        };
                        reader.readAsDataURL(file);
                    } else {
                        content.html(
                            `<div class="d-flex align-items-center gap-2 text-start"><i class="fas fa-file-pdf text-danger flex-shrink-0"></i><span class="preview-filename fw-bold text-dark" title="${file.name}">${file.name}</span></div>`
                        );
                        wrapper.slideDown();
                    }
                }
            });

            $(document).on('click', '.remove-preview-btn', function() {
                let wrapper = $(this).closest('.file-preview-wrapper');
                wrapper.prev('input[type="file"]').val('');
                wrapper.slideUp();
            });

            window.showMessage = function(message, type = 'success') {
                let modal = $('#responseModal');
                let header = modal.find('.modal-header'),
                    icon = $('#responseModalIcon'),
                    btn = $('#responseModalBtn'),
                    closeBtn = modal.find('.btn-close');
                header.removeClass('bg-success bg-danger text-white');
                icon.removeClass('fa-check-circle text-success fa-times-circle text-danger');
                btn.removeClass('btn-success btn-danger');
                closeBtn.removeClass('btn-close-white');

                if (type === 'error') {
                    $('#responseModalTitle').text('Error Occurred!');
                    header.addClass('bg-danger text-white');
                    icon.addClass('fas fa-times-circle text-danger');
                    btn.addClass('btn-danger');
                    closeBtn.addClass('btn-close-white');
                } else {
                    $('#responseModalTitle').text('Success!');
                    header.addClass('bg-success text-white');
                    icon.addClass('fas fa-check-circle text-success');
                    btn.addClass('btn-success');
                    closeBtn.addClass('btn-close-white');
                }
                $('#responseModalMessage').text(message);
                modal.modal('show');
            };
        });
    </script>
@endpush
