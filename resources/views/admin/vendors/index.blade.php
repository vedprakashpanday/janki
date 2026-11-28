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

        /* File Preview Styling */
        .file-preview-wrapper {
            display: none;
            position: relative;
            margin-top: 10px;
            padding: 12px;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            width: fit-content;
            transition: all 0.3s ease;
        }

        .remove-preview-btn {
            position: absolute;
            top: -12px;
            right: -12px;
            border-radius: 50%;
            width: 26px;
            height: 26px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.3);
        }
    </style>

    <div class="container-fluid p-0">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">Vendor Details (Daily Entries)</h4>
            <button type="button" class="btn text-white px-3 py-2 shadow-sm secured-item" data-permission="vendor_add_direct"
                style="background-color: var(--brand-primary);" onclick="openModal('add')">
                <i class="fas fa-plus me-1"></i> Register Vendor
            </button>
        </div>

        <div class="d-flex d-md-none gap-2 mb-3">
            <input type="text" id="mobileSearch" class="form-control shadow-sm" placeholder="Search Vendor...">
            <button type="button" class="btn text-white shadow-sm" style="background-color: #10b981;"
                id="mobileExcelBtn"><i class="fas fa-file-excel"></i></button>
        </div>

        <div class="card border-0 shadow-sm d-none d-md-block">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="vendorTable" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" id="selectAllPage" class="form-check-input"></th>
                                <th>VENDOR ID</th>
                                <th>Branch</th>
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

        <div id="mobileCardsContainer" class="d-block d-md-none"></div>
    </div>

    <!-- Main div se d-flex aur gap-3 hata diya gaya hai -->
<div id="floatingActionBar" style="display:none; position:fixed; bottom:30px; left:50%; transform:translateX(-50%); z-index:1050;" class="bg-dark p-3 rounded-pill shadow-lg border border-secondary">
    <!-- Naya inner div add kiya for flex layout -->
    <div class="d-flex align-items-center gap-3">
        <span class="text-white fw-bold" id="selectedCountText">0 Selected</span>
        <div class="form-check m-0">
            <input class="form-check-input border-warning" type="checkbox" id="selectAllDatabase">
            <label class="form-check-label text-warning fw-bold" for="selectAllDatabase" style="cursor:pointer;">Select All (Full Database)</label>
        </div>
        <button class="btn btn-danger btn-sm rounded-pill px-3 secured-item" data-permission="vendor_delete" id="bulkDeleteBtn">
            <i class="fas fa-trash-alt me-1"></i> Delete
        </button>
    </div>
</div>

    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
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
                        <div class="col-md-4">
                            <p class="small text-muted mb-0">Full Name</p>
                            <h6 class="fw-bold" id="v_name"></h6>
                        </div>
                        <div class="col-md-4">
                            <p class="small text-muted mb-0">Mobile Number</p>
                            <h6 class="fw-bold" id="v_mobile"></h6>
                        </div>
                        <div class="col-md-4">
                            <p class="small text-muted mb-0">Email</p>
                            <h6 class="fw-bold" id="v_email"></h6>
                        </div>
                        <div class="col-md-4">
                            <p class="small text-muted mb-0">Aadhar No.</p>
                            <h6 class="fw-bold" id="v_aadhar"></h6>
                        </div>
                        <div class="col-md-4">
                            <p class="small text-muted mb-0">PAN No.</p>
                            <h6 class="fw-bold text-uppercase" id="v_pan"></h6>
                        </div>
                        <div class="col-md-4">
                            <p class="small text-muted mb-0">GSTIN.</p>
                            <h6 class="fw-bold text-uppercase" id="v_gstin"></h6>
                        </div>

                        <div class="col-12 mt-3">
                            <h6 class="fw-bold text-secondary border-bottom pb-2">Nominee Info</h6>
                        </div>
                        <div class="col-md-4">
                            <p class="small text-muted mb-0">Nominee Name</p>
                            <h6 class="fw-bold" id="v_nom_name"></h6>
                        </div>
                        <div class="col-md-4">
                            <p class="small text-muted mb-0">Relation</p>
                            <h6 class="fw-bold" id="v_nom_rel"></h6>
                        </div>
                        <div class="col-md-4">
                            <p class="small text-muted mb-0">Nominee Mobile</p>
                            <h6 class="fw-bold" id="v_nom_mob"></h6>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="vendorModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom-0">
                    <h5 class="modal-title fw-bold" id="modalTitle" style="color: var(--sidebar-bg);"><i
                            class="fas fa-user-plus me-2 text-primary"></i> Register Vendor</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <form id="vendorForm" enctype="multipart/form-data">
                        <input type="hidden" id="edit_id">
<!-- 🔥 NAYA: Aadhar Quick Autofill at Top 🔥 -->
<div class="p-3 bg-light border-bottom d-flex flex-wrap align-items-center gap-3" id="aadharCheckSection">
    <label class="mb-0 fw-bold text-primary text-nowrap"><i class="fas fa-search me-1"></i> Quick Autofill:</label>
    <div class="input-group input-group-sm" style="max-width: 300px;">
        <input type="text" id="check_aadhar_no" class="form-control border-primary" placeholder="Enter 12-digit Aadhar..." maxlength="12">
        <button type="button" id="btnCheckAadhar" class="btn btn-primary fw-bold text-white">Auto-Fill</button>
    </div>
    <div id="aadharCheckMsg" class="small fw-medium"></div>
</div>
                        <ul class="nav nav-tabs px-4 pt-3 bg-light" role="tablist">
                            <li class="nav-item"><button class="nav-link active fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-personal" type="button"><i class="fas fa-user me-1"></i>
                                    Personal Info</button></li>
                            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-bank" type="button"><i class="fas fa-university me-1"></i> Bank
                                    Details</button></li>
                            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-nominee" type="button"><i class="fas fa-user-shield me-1"></i>
                                    Nominee Info</button></li>
                            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-docs" type="button"><i class="fas fa-file-upload me-1"></i>
                                    Documents</button></li>
                        </ul>

                        <div class="tab-content p-4">

                            <div class="tab-pane fade show active" id="tab-personal">

                                <div class="row g-3 mb-4 pb-3 border-bottom">
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Company <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="company_search_input" list="companyList" placeholder="Type 3 letters..." autocomplete="off" required>
                                        <input type="hidden" name="company_id" id="hidden_company_id" required>
                                        <input type="hidden" id="hidden_company_name">
                                        <datalist id="companyList"></datalist>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Branch <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="branch_search_input" list="branchList" placeholder="Type 3 letters..." autocomplete="off" required>
                                        <input type="hidden" name="branch_id" id="hidden_branch_id">
                                        <datalist id="branchList"></datalist>
                                    </div>
                                    
                                    <!-- 🔥 NAYA: Editable Vendor ID Field 🔥 -->
<div class="col-md-3">
    <label class="form-label text-secondary small">Vendor ID</label>
    <input type="text" name="vendor_id" id="f_vendor_id" class="form-control fw-bold text-primary" placeholder="Auto Generated">
</div>

<!-- 🔥 NAYA: Editable Password Field 🔥 -->
<div class="col-md-3 password-div">
    <label class="form-label text-secondary small">Password <span class="text-info">(Auto)</span></label>
    <input type="text" name="password" class="form-control fw-bold text-danger" id="f_password" placeholder="Auto Generated">
</div>

                                    <div class="col-md-6 mt-3">
                                        <label class="form-label text-secondary small">Vendor Type</label>
                                        <input type="text" name="vendor_type" class="form-control" id="f_vtype" placeholder="e.g. Supplier">
                                    </div>
                                    <div class="col-md-6 mt-3">
                                        <label class="form-label text-secondary small">Vendor GSTIN</label>
                                        <input type="text" name="vendor_gstin" class="form-control" id="f_gstin">
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Name in Full
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="full_name" class="form-control" id="f_name" required></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">S/o, D/o,
                                            Spouse's Name</label><input type="text" name="father_spouse_name"
                                            class="form-control" id="f_sodowo"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Mother's
                                            Name</label><input type="text" name="mother_name" class="form-control"
                                            id="f_mother"></div>

                                    <div class="col-md-4">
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
                                    <div class="col-md-4"><label class="form-label text-secondary small">Gender</label>
                                        <div class="d-flex mt-1">
                                            <div class="form-check me-3"><input class="form-check-input" type="radio"
                                                    name="gender" value="Male" id="g_m"><label
                                                    class="form-check-label" for="g_m">Male</label></div>
                                            <div class="form-check me-3"><input class="form-check-input" type="radio"
                                                    name="gender" value="Female" id="g_f"><label
                                                    class="form-check-label" for="g_f">Female</label></div>
                                        </div>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Marital
                                            Status</label>
                                        <div class="d-flex mt-1">
                                            <div class="form-check me-3"><input class="form-check-input" type="radio"
                                                    name="marital_status" value="Married" id="ms_m"><label
                                                    class="form-check-label" for="ms_m">Married</label></div>
                                            <div class="form-check me-3"><input class="form-check-input" type="radio"
                                                    name="marital_status" value="Unmarried" id="ms_u"><label
                                                    class="form-check-label" for="ms_u">Unmarried</label></div>
                                        </div>
                                    </div>

                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">Nationality</label><input
                                            type="text" name="nationality" class="form-control" value="Indian"
                                            readonly></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Date of
                                            Birth</label><input type="date" name="dob" class="form-control"
                                            id="f_dob"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Anniversary
                                            Date</label><input type="date" name="anniversary_date"
                                            class="form-control" id="f_doa"></div>

                                    <div class="col-md-4"><label class="form-label text-secondary small">Contact No. <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="contact_no" class="form-control" id="f_mob" maxlength="10"
                                            required></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Alternate
                                            No.</label><input type="text" name="alternate_no" class="form-control"
                                            id="f_alt" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Email
                                            ID</label><input type="email" name="email" class="form-control"
                                            id="f_email"></div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Aadhar Card No.<span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="aadhar_no" class="form-control" id="f_aadhar"
                                            maxlength="12" required>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PAN
                                            No.</label><input type="text" name="pan_no"
                                            class="form-control text-uppercase" id="f_pan" maxlength="10"></div>
                                   <!-- ====== COMMUNICATION ADDRESS ====== -->
<div class="col-12 mt-4">
    <h6 class="fw-bold text-primary border-bottom pb-2">Communication Address</h6>
</div>
<div class="col-md-3"><label class="small text-secondary">Ward No</label><input type="text" name="comm_ward_no" class="form-control comm-field"></div>
<div class="col-md-3"><label class="small text-secondary">Mohalla/Village</label><input type="text" name="comm_mohalla" class="form-control comm-field"></div>
<div class="col-md-3"><label class="small text-secondary">Panchayat/Circle</label><input type="text" name="comm_panchayat" class="form-control comm-field"></div>
<div class="col-md-3"><label class="small text-secondary">P.O</label><input type="text" name="comm_po" class="form-control comm-field"></div>
<div class="col-md-3"><label class="small text-secondary">P.S.</label><input type="text" name="comm_ps" class="form-control comm-field"></div>
<div class="col-md-3"><label class="small text-secondary">Block</label><input type="text" name="comm_block" class="form-control comm-field"></div>
<div class="col-md-3"><label class="small text-secondary">District</label><input type="text" name="comm_district" class="form-control comm-field"></div>
<div class="col-md-3"><label class="small text-secondary">State</label><input type="text" name="comm_state" class="form-control comm-field"></div>
<div class="col-md-3"><label class="small text-secondary">Pin Code</label><input type="text" name="comm_pincode" class="form-control comm-field" maxlength="6"></div>
<div class="col-md-3"><label class="small text-secondary">Landmark</label><input type="text" name="comm_landmark" class="form-control comm-field"></div>

<!-- ====== CHECKBOX ====== -->
<div class="col-12 mt-3 mb-2">
    <div class="form-check">
        <input class="form-check-input border-primary shadow-sm" type="checkbox" id="sameAsComm">
        <label class="form-check-label fw-bold text-primary" for="sameAsComm">Correspondence Address Same as Communication Address</label>
    </div>
</div>

<!-- ====== CORRESPONDENCE ADDRESS ====== -->
<div class="col-12">
    <h6 class="fw-bold text-primary border-bottom pb-2">Correspondence Address</h6>
</div>
<div class="col-md-3"><label class="small text-secondary">Ward No</label><input type="text" name="corr_ward_no" class="form-control corr-field"></div>
<div class="col-md-3"><label class="small text-secondary">Mohalla/Village</label><input type="text" name="corr_mohalla" class="form-control corr-field"></div>
<div class="col-md-3"><label class="small text-secondary">Panchayat/Circle</label><input type="text" name="corr_panchayat" class="form-control corr-field"></div>
<div class="col-md-3"><label class="small text-secondary">P.O</label><input type="text" name="corr_po" class="form-control corr-field"></div>
<div class="col-md-3"><label class="small text-secondary">P.S.</label><input type="text" name="corr_ps" class="form-control corr-field"></div>
<div class="col-md-3"><label class="small text-secondary">Block</label><input type="text" name="corr_block" class="form-control corr-field"></div>
<div class="col-md-3"><label class="small text-secondary">District</label><input type="text" name="corr_district" class="form-control corr-field"></div>
<div class="col-md-3"><label class="small text-secondary">State</label><input type="text" name="corr_state" class="form-control corr-field"></div>
<div class="col-md-3"><label class="small text-secondary">Pin Code</label><input type="text" name="corr_pincode" class="form-control corr-field" maxlength="6"></div>
<div class="col-md-3"><label class="small text-secondary">Landmark</label><input type="text" name="corr_landmark" class="form-control corr-field"></div>
                                </div>

                                <div class="row g-3 mt-4 pt-3 border-top bg-light rounded p-2" id="statusSection">
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small fw-bold">Vendor Status</label>
                                        <select name="vendor_status" id="f_status" class="form-select">
                                            <option value="active">Active</option>
                                            <option value="inactive">In-Active</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 leave-fields d-none">
                                        <label class="form-label text-secondary small fw-bold">Date of Leaving</label>
                                        <input type="date" name="d_o_l" class="form-control" id="f_dol">
                                    </div>
                                    <div class="col-md-4 leave-fields d-none">
                                        <label class="form-label text-secondary small fw-bold">Leaving Remarks</label>
                                        <input type="text" name="leaving_remarks" class="form-control"
                                            id="f_remarks">
                                    </div>
                                </div>

                            </div>

                            <div class="tab-pane fade" id="tab-bank">
                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Account Holder
                                            Name</label><input type="text" name="account_name" class="form-control"
                                            id="f_acc_name"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Bank A/c
                                            No.</label><input type="text" name="account_no" class="form-control"
                                            id="f_acc_no"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Account
                                            Type</label>
                                        <select class="form-select" name="account_type" id="f_acc_type">
                                            <option value="">-- Select --</option>
                                            <option value="saving">Saving</option>
                                            <option value="current">Current</option>
                                            <option value="cc">CC</option>
                                            <option value="od">OD</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Bank
                                            Name</label><input type="text" name="bank_name" class="form-control"
                                            id="f_bank_name"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Branch
                                            Name</label><input type="text" name="bank_branch" class="form-control"
                                            id="f_bank_branch"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">IFSC
                                            Code</label><input type="text" name="ifsc_code"
                                            class="form-control text-uppercase" id="f_ifsc"></div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tab-nominee">
                                <div class="row g-3">
                                    <div class="col-md-3"><label class="form-label text-secondary small">Nominee
                                            Name</label><input type="text" name="nominee_name" class="form-control"
                                            id="f_n_name"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Relation</label><input type="text"
                                            name="nominee_relation" class="form-control" id="f_n_rel"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">S/o, D/o,
                                            W/o</label><input type="text" name="nominee_so_do_wo" class="form-control"
                                            id="f_n_so"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Date of
                                            Birth</label><input type="date" name="nominee_dob" class="form-control"
                                            id="f_n_dob"></div>

                                    <div class="col-md-4"><label class="form-label text-secondary small">Mobile
                                            No</label><input type="text" name="nominee_mobile" class="form-control"
                                            id="f_n_mob" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Alt. Mobile
                                            No</label><input type="text" name="nominee_alternate_mobile"
                                            class="form-control" id="f_n_alt" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Email
                                            Id</label><input type="email" name="nominee_email" class="form-control"
                                            id="f_n_email"></div>

                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">Aadhar</label><input type="text"
                                            name="nominee_aadhar" class="form-control" id="f_n_aadhar" maxlength="12">
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PAN</label><input
                                            type="text" name="nominee_pan" class="form-control text-uppercase"
                                            id="f_n_pan" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PIN
                                            Code</label><input type="text" name="nominee_pincode" class="form-control"
                                            id="f_n_pin" maxlength="6"></div>

                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">State</label><input type="text"
                                            name="nominee_state" class="form-control" id="f_n_state"></div>
                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">District</label><input type="text"
                                            name="nominee_district" class="form-control" id="f_n_dist"></div>
                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">Address</label><input type="text"
                                            name="nominee_address" class="form-control" id="f_n_addr"></div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tab-docs">
                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                        class="fas fa-user-circle me-1"></i> Vendor Documents</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Aadhar Card
                                            (.pdf)</label><input type="file" name="aadhar_pdf"
                                            class="form-control form-control-sm" accept=".pdf">

                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PAN Card
                                            (.pdf)</label><input type="file" name="pan_pdf"
                                            class="form-control form-control-sm" accept=".pdf">

                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Bank Passbook
                                            (.pdf)</label><input type="file" name="bank_passbook_pdf"
                                            class="form-control form-control-sm" accept=".pdf">

                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Driving License
                                            (.pdf)</label><input type="file" name="driving_license_pdf"
                                            class="form-control form-control-sm" accept=".pdf">

                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Passport
                                            (.pdf)</label><input type="file" name="passport_pdf"
                                            class="form-control form-control-sm" accept=".pdf">

                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Passport Photo
                                            (Img)</label><input type="file" name="passport_photo"
                                            class="form-control form-control-sm" accept="image/*">

                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Other Docs
                                            (.pdf)</label><input type="file" name="other_pdf"
                                            class="form-control form-control-sm" accept=".pdf">

                                    </div>
                                </div>

                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                        class="fas fa-user-shield me-1"></i> Nominee Documents</h6>
                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Aadhar
                                            (.pdf)</label><input type="file" name="nom_aadhar_pdf"
                                            class="form-control form-control-sm" accept=".pdf">

                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee PAN
                                            (.pdf)</label><input type="file" name="nom_pan_pdf"
                                            class="form-control form-control-sm" accept=".pdf">

                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Bank
                                            Passbook</label><input type="file" name="nom_bank_passbook_pdf"
                                            class="form-control form-control-sm" accept=".pdf">

                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Driving
                                            License</label><input type="file" name="nom_driving_license_pdf"
                                            class="form-control form-control-sm" accept=".pdf">

                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Passport
                                            (.pdf)</label><input type="file" name="nom_passport_pdf"
                                            class="form-control form-control-sm" accept=".pdf">

                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Photo
                                            (Img)</label><input type="file" name="nom_passport_photo"
                                            class="form-control form-control-sm" accept="image/*">

                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Other
                                            Docs</label><input type="file" name="nom_other_pdf"
                                            class="form-control form-control-sm" accept=".pdf">

                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="modal-footer bg-light border-top-0">
                            <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn text-white px-5 shadow-sm fw-medium"
                                style="background-color: var(--brand-primary);" id="saveBtn">Save Vendor
                                Details</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="responseModal" tabindex="-1" style="z-index: 1060;">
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
            const apiToken = localStorage.getItem('emp_token') || localStorage.getItem('admin_token');
            let mode = 'add';
            let isFullDatabaseSelected = false;

            const docFields = [
                'aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf', 'driving_license_pdf', 'passport_pdf',
                'passport_photo', 'other_pdf',
                'nom_aadhar_pdf', 'nom_pan_pdf', 'nom_bank_passbook_pdf', 'nom_driving_license_pdf',
                'nom_passport_pdf', 'nom_passport_photo', 'nom_other_pdf'
            ];

            // Address Parsing Function (Reusable)
            function fillAddressFields(addressString, prefix) {
                if(!addressString) return;
                let mappings = {
                    'Ward No': 'ward_no', 'Mohalla/Village': 'mohalla', 'Panchayat/Circle': 'panchayat',
                    'P.O': 'po', 'P.S.': 'ps', 'Block': 'block', 'District': 'district',
                    'State': 'state', 'Pincode': 'pincode', 'Landmark': 'landmark'
                };
                let parts = addressString.split(', ');
                let currentKey = null; let currentValue = "";
                parts.forEach(part => {
                    let kv = part.split(' :- ');
                    if(kv.length >= 2 && mappings[kv[0].trim()]) {
                        if(currentKey) $(`input[name="${prefix}_${mappings[currentKey]}"]`).val(currentValue.trim());
                        currentKey = kv[0].trim();
                        currentValue = kv.slice(1).join(' :- ');
                    } else if (currentKey) { currentValue += ', ' + part; }
                });
                if(currentKey) $(`input[name="${prefix}_${mappings[currentKey]}"]`).val(currentValue.trim());
            }

            $('.comm-field').on('input', function() {
                if ($('#sameAsComm').is(':checked')) {
                    let name = $(this).attr('name').replace('comm_', 'corr_');
                    $(`input[name="${name}"]`).val($(this).val());
                }
            });

            $('#sameAsComm').change(function() {
                if ($(this).is(':checked')) {
                    $('.comm-field').each(function() {
                        let name = $(this).attr('name').replace('comm_', 'corr_');
                        $(`input[name="${name}"]`).val($(this).val());
                    });
                    $('.corr-field').prop('readonly', true).addClass('bg-light');
                } else {
                    $('.corr-field').prop('readonly', false).removeClass('bg-light').val('');
                }
            });

          // ====== COMPANY & BRANCH DATALIST LOGIC ======
function loadCompanies(callback = null) {
    $.get('/api/v1/landowners/dropdown/companies', function(res) {
        let opts = '';
        if (res.data) {
            res.data.forEach(c => {
                opts += `<option data-value="${c.id}" value="${c.company_name}"></option>`;
            });
        }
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
        if (res.data) {
            res.data.forEach(b => {
                opts += `<option data-value="${b.id}" value="${b.branch_name}"></option>`;
            });
        }
        $('#branchList').html(opts);
        $('#branch_search_input').prop('readonly', false);
        if (typeof callback === 'function') callback();
    });
}

$('#company_search_input').on('input', function() {
    let val = $(this).val();
    let selectedOption = $(`#companyList option[value="${val}"]`);
    
    if(selectedOption.length > 0) {
        let compId = selectedOption.data('value');
        $('#hidden_company_id').val(compId);
        $('#branch_search_input').val('');
        $('#hidden_branch_id').val('');
        loadBranches(compId, fetchNextVendorId); // <-- Yahan add kiya
    } else {
        $('#hidden_company_id').val('');
        $('#branch_search_input').val('').prop('readonly', true);
        $('#f_vendor_id').val(''); // <-- Clear ID
    }
});

$('#branch_search_input').on('input', function() {
    let val = $(this).val();
    let selectedOption = $(`#branchList option[value="${val}"]`);
    if(selectedOption.length > 0) {
        $('#hidden_branch_id').val(selectedOption.data('value'));
        fetchNextVendorId(); // <-- Yahan add kiya
    } else {
        $('#hidden_branch_id').val('');
    }
});
            $('#f_company').change(function() { loadBranches($(this).val()); });

            // ==========================================
            // 🔥 NAYA: AADHAR QUICK AUTOFILL 🔥
            // ==========================================
            $('#btnCheckAadhar').click(function() {
                let aadhar = $('#check_aadhar_no').val();
                let msgBox = $('#aadharCheckMsg');
                if(aadhar.length !== 12) {
                    msgBox.html('<span class="text-danger fw-bold">Please enter a valid 12-digit Aadhar.</span>');
                    return;
                }
                msgBox.html('<span class="text-info"><i class="fas fa-spinner fa-spin"></i> Checking Database...</span>');

                $.ajax({
                    url: '/api/v1/vendors/check-aadhar',
                    type: 'POST',
                    data: { aadhar: aadhar },
                    headers: { 'Authorization': 'Bearer ' + apiToken },
                    success: function(res) {
                        if (res.status === 'success' && res.data) {
                            msgBox.html('<span class="text-success fw-bold"><i class="fas fa-check-circle"></i> Data Found! Regenerating.</span>');
                            let d = res.data;

                            Object.keys(d).forEach(key => {
                                if (['id', 'vendor_id', 'password', 'company_id', 'branch_id', 'communication_address', 'correspondence_address'].includes(key)) return;
                                let input = $(`#vendorForm [name="${key}"]`);
                                if (input.length && input.attr('type') !== 'file' && input.attr('type') !== 'radio') {
                                    if (typeof d[key] !== 'object' && d[key] !== null) input.val(d[key]);
                                }
                            });

                            if (d.company_id) {
                                $('#f_company').val(d.company_id);
                                loadBranches(d.company_id, function(){
                                    if (d.branch_id) $('#f_branch').val(d.branch_id);
                                });
                            }

                            fillAddressFields(d.communication_address, 'comm');
                            fillAddressFields(d.correspondence_address, 'corr');
                            if(d.communication_address && d.communication_address === d.correspondence_address) {
                                $('#sameAsComm').prop('checked', true).trigger('change');
                            }
                            
                            $('input[name="gender"]').prop('checked', false);
                            if (d.gender) $(`input[name="gender"][value="${d.gender}"]`).prop('checked', true);

                            $('input[name="marital_status"]').prop('checked', false);
                            if (d.marital_status) $(`input[name="marital_status"][value="${d.marital_status}"]`).prop('checked', true);

                            $('.old-doc-hidden').remove();
                            docFields.forEach(field => {
                                let filePath = d[field];
                                let input = $(`#vendorForm [name="${field}"]`);
                                if (input.length && filePath) {
                                    $('#vendorForm').append(`<input type="hidden" name="old_${field}" class="old-doc-hidden" value="${filePath}">`);
                                    let wrapper = input.next('.file-preview-wrapper');
                                    let content = wrapper.find('.preview-content');
                                    let fullUrl = filePath.startsWith('/') ? filePath : '/' + filePath;
                                    let ext = filePath.split('.').pop().toLowerCase();
                                    
                                    if (['jpg', 'jpeg', 'png', 'webp', 'bmp'].includes(ext)) {
                                        content.html(`<img src="${fullUrl}" style="max-height:80px; border-radius:6px;">`);
                                    } else {
                                        content.html(`<div class="p-2 small"><i class="fas fa-file-pdf text-danger me-2"></i><a href="${fullUrl}" target="_blank">View File</a></div>`);
                                    }
                                    wrapper.show();
                                }
                            });

                            $('#edit_id').val(''); 
                        } else {
                            msgBox.html('<span class="text-danger fw-bold">No previous record found!</span>');
                        }
                    }
                });
            });


            // ==========================================
            // 1. DATA TABLES 
            // ==========================================
            let table = $('#vendorTable').DataTable({
                language: { infoFiltered: "" },
                processing: true,
                serverSide: true,
                ajax: {
    url: '/api/v1/vendors',
    data: function (d) {
        d.type = 'daily'; // 🔥 SIRF AAJ KA DATA LANE KE LIYE
    }
},
                dom: '<"row mb-3"<"col-md-6"B><"col-md-6"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>',
                buttons: [{
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel me-1"></i> Export All to Excel',
                    className: 'btn btn-success btn-sm shadow-sm rounded-3'
                }],
                columns: [
                    { data: 'id', orderable: false, render: d => `<input type="checkbox" class="form-check-input row-checkbox" value="${d}">` },
                    { data: 'vendor_id', render: d => `<span class="fw-bold text-primary">${d}</span>` },
                    { 
                        data: 'branch_id',
                        render: (d, t, row) => {
                            // 🔥 FIX: Company & Head Office proper display
                            let compName = row.company ? row.company.company_name : (row.branch && row.branch.company ? row.branch.company.company_name : 'Master Company');
                            let branchName = row.branch ? row.branch.branch_name : 'Head Office';
                            return `<div class="small fw-bold text-primary"><i class="fas fa-building me-1"></i> ${compName}</div>
                                    <div class="small text-muted"><i class="fas fa-map-marker-alt text-danger me-1"></i> ${branchName}</div>`;
                        }
                    },
                    { data: 'full_name' },
                    { data: 'vendor_type', render: d => d ? d : '-' },
                    { data: 'contact_no' },
                    { 
                        data: 'vendor_status',
                        render: d => d === 'active' ? `<span class="badge bg-success">Active</span>` : 
                                    (d === 'pending' ? `<span class="badge bg-warning text-dark">Pending</span>` : `<span class="badge bg-danger">In-Active</span>`)
                    },
                    {
                        data: 'id',
                        className: 'text-end text-nowrap',
                        orderable: false,
                        render: function(d, t, row) {
                            let permPrefix = window.currentViewType === 'directory' ? 'vendor_dir' : 'vendor';
                            let actions = `<div class="d-flex justify-content-end flex-nowrap gap-1">
                                <button type="button" class="btn btn-sm btn-light text-info view-btn" title="View" data-id="${d}"><i class="fas fa-eye"></i></button>
                                <button type="button" class="btn btn-sm btn-light text-primary edit-btn secured-item" data-permission="${permPrefix}_edit" title="Edit" data-id="${d}"><i class="fas fa-edit"></i></button>
                                <button type="button" class="btn btn-sm btn-light text-danger delete-btn secured-item" data-permission="${permPrefix}_delete" title="Delete" data-id="${d}"><i class="fas fa-trash-alt"></i></button>`;
                            
                            if(row.vendor_status === 'pending') {
                                actions += `<button type="button" class="btn btn-sm btn-success approve-btn secured-item" data-permission="${permPrefix}_appr" title="Approve" data-id="${d}"><i class="fas fa-check"></i></button>
                                            <button type="button" class="btn btn-sm btn-warning reject-btn secured-item" data-permission="${permPrefix}_rej" title="Reject" data-id="${d}"><i class="fas fa-times"></i></button>`;
                            }
                            actions += `</div>`;
                            return actions;
                        }
                    }
                ],
              drawCallback: function(settings) {
    $('#selectAllPage, #selectAllDatabase').prop('checked', false); 
    isFullDatabaseSelected = false;
    $('#floatingActionBar').fadeOut(); // Data change hone par bar hide ho jaye
    if (typeof window.applyPermissions === 'function') window.applyPermissions();
}
            });

        window.applyContextLock = function(prefillCompId = null, prefillBranchId = null) {
    $.get('/api/v1/branches/ui-context', function(res) {
        let ctx = res.context || res.data || res || {}; 
        let company = res.company || {};
        let isMaster = (company && !company.parent_id && !ctx.branch_id);

        let compInput = $('#company_search_input');
        let branchInput = $('#branch_search_input');

        // 1. GOD ya Master Admin (Sab allowed, editable)
        if (ctx.is_god || isMaster) {
            compInput.prop('readonly', false);
            branchInput.prop('readonly', false);
        } 
        // 2. Director (Company locked, Branch changeable)
        else if (ctx.is_director || (company && company.parent_id && !ctx.branch_id)) {
            compInput.val(company.company_name).prop('readonly', true);
            $('#hidden_company_id').val(ctx.company_id);
            branchInput.prop('readonly', false);
        } 
        // 3. Normal Employee (Dono Fields Locked)
        else {
            compInput.val(company ? company.company_name : 'Unknown').prop('readonly', true);
            $('#hidden_company_id').val(ctx.company_id);
            
            branchInput.prop('readonly', true);
            if(mode === 'add') {
                branchInput.val("Locked to your Branch");
                $('#hidden_branch_id').val(ctx.branch_id || '');
            }
        }
    });
};

            // ==========================================
            // 5. MODALS OPEN LOGIC (UPDATED WITH LOCK)
            // ==========================================
            window.openModal = function(type, id = null) {
                mode = type;
                $('#vendorForm')[0].reset();
                $('.file-preview-wrapper').hide().find('.preview-content').empty();
                $('#modalTitle').text(type === 'add' ? 'Register Vendor' : 'Edit Vendor');
                $('.nav-tabs button:first').tab('show');
                $('#f_status').trigger('change');
                $('.old-doc-hidden').remove();
                $('#aadharCheckMsg').empty();

                // Dropdowns ko reset aur loading state me dalna
                $('#f_company').html('<option value="">Loading...</option>').prop('disabled', false);
                $('#f_branch').html('<option value="">-- Select Branch --</option>').prop('disabled', true);

                loadCompanies(function() {
                    $('#vendorModal').modal('show');

                    if (type === 'add') {
                        $('#f_password').val('').prop('readonly', true);
                        $('input[name="vendor_id"]').val('');
                        applyContextLock(); // 🔥 ADD MODE KE LIYE LOCK
                    } else if (type === 'edit') {
                        $('#f_password').prop('readonly', false);
                        $.get({
                            url: `/api/v1/vendors/${id}`, 
                            success: function(res) {
                                let d = res.data;
                                $('#edit_id').val(d.id);
                                
                              // Datalist (Company & Branch) ko properly name se autofill karna
if (d.company) {
    $('#company_search_input').val(d.company.company_name);
    $('#hidden_company_id').val(d.company_id);
}
if (d.branch) {
    $('#branch_search_input').val(d.branch.branch_name);
    $('#hidden_branch_id').val(d.branch_id);
} else if (d.company) {
    $('#branch_search_input').val('Head Office (' + d.company.company_name + ')');
    $('#hidden_branch_id').val('');
}

// Vendor ID aur Password ko fetch aur editable karna
$('#f_vendor_id').val(d.vendor_id);
$('.password-div').show();
$('#f_password').val(d.password);

                                $('#f_name').val(d.full_name);
                                $('#f_vtype').val(d.vendor_type);
                                $('#f_gstin').val(d.vendor_gstin);
                                $('#f_sodowo').val(d.father_spouse_name);
                                $('#f_mother').val(d.mother_name);
                                $('#f_blood').val(d.blood_group);
                                $('#f_dob').val(d.dob);
                                $('#f_doa').val(d.anniversary_date);
                                $('#f_mob').val(d.contact_no);
                                $('#f_alt').val(d.alternate_no);
                                $('#f_email').val(d.email);
                                $('#f_aadhar').val(d.aadhar_no);
                                $('#f_pan').val(d.pan_no);
                                $('#f_native').val(d.native_place);
                                
                                fillAddressFields(d.communication_address, 'comm');
                                fillAddressFields(d.correspondence_address, 'corr');
                                if(d.communication_address && d.communication_address === d.correspondence_address) {
                                    $('#sameAsComm').prop('checked', true).trigger('change');
                                }

                                $('input[name="gender"]').prop('checked', false);
                                if (d.gender) $(`input[name="gender"][value="${d.gender}"]`).prop('checked', true);

                                $('input[name="marital_status"]').prop('checked', false);
                                if (d.marital_status) $(`input[name="marital_status"][value="${d.marital_status}"]`).prop('checked', true);

                                $('#f_status').val(d.vendor_status).trigger('change');
                                $('#f_dol').val(d.d_o_l);
                                $('#f_remarks').val(d.leaving_remarks);

                                $('#f_acc_name').val(d.account_name);
                                $('#f_acc_no').val(d.account_no);
                                $('#f_acc_type').val(d.account_type);
                                $('#f_bank_name').val(d.bank_name);
                                $('#f_bank_branch').val(d.bank_branch);
                                $('#f_ifsc').val(d.ifsc_code);

                                $('#f_n_name').val(d.nominee_name);
                                $('#f_n_rel').val(d.nominee_relation);
                                $('#f_n_so').val(d.nominee_so_do_wo);
                                $('#f_n_dob').val(d.nominee_dob);
                                $('#f_n_mob').val(d.nominee_mobile);
                                $('#f_n_alt').val(d.nominee_alternate_mobile);
                                $('#f_n_email').val(d.nominee_email);
                                $('#f_n_aadhar').val(d.nominee_aadhar);
                                $('#f_n_pan').val(d.nominee_pan);
                                $('#f_n_pin').val(d.nominee_pincode);
                                $('#f_n_state').val(d.nominee_state);
                                $('#f_n_dist').val(d.nominee_district);
                                $('#f_n_addr').val(d.nominee_address);

                                docFields.forEach(field => {
                                    let filePath = d[field];
                                    let input = $(`#vendorForm [name="${field}"]`);
                                    if (input.length && filePath) {
                                        $('#vendorForm').append(`<input type="hidden" name="old_${field}" class="old-doc-hidden" value="${filePath}">`);
                                        let wrapper = input.next('.file-preview-wrapper');
                                        let content = wrapper.find('.preview-content');
                                        let fullUrl = filePath.startsWith('/') ? filePath : '/' + filePath;
                                        let ext = filePath.split('.').pop().toLowerCase();
                                        if (['jpg', 'jpeg', 'png', 'webp', 'bmp'].includes(ext)) {
                                            content.html(`<img src="${fullUrl}" style="max-height:80px; border-radius:6px;">`);
                                        } else {
                                            content.html(`<div class="p-2 small"><i class="fas fa-file-pdf text-danger me-2"></i><a href="${fullUrl}" target="_blank">View File</a></div>`);
                                        }
                                        wrapper.show();
                                    }
                                });
                            }
                        });
                    }
                });
            };

            // ==========================================
            // 6. FORM SUBMIT (UPDATED)
            // ==========================================
            $('#vendorForm').submit(function(e) {
                e.preventDefault();
                let formData = new FormData(this);
                
                // 🔥 FORCE APPEND DISABLED FIELDS: Agar employee ya director ho aur disabled hon, to backend me null nahi jayega
                if($('#f_company').is(':disabled') && $('#f_company').val()) {
                    formData.append('company_id', $('#f_company').val());
                }
                if($('#f_branch').is(':disabled')) {
                    formData.append('branch_id', $('#f_branch').val() || ''); // Branch na hone par (Head Office) empty hi jayega
                }
                
                let id = $('#edit_id').val();
                let url = mode === 'add' ? '/api/v1/vendors' : `/api/v1/vendors/${id}`; 
                if (mode === 'edit') formData.append('_method', 'PUT');

                let btn = $('#saveBtn');
                btn.prop('disabled', true).text('Saving...');

                $.ajax({
                    url: url, type: 'POST', data: formData, processData: false, contentType: false,
                    success: function(res) {
                        $('#vendorModal').modal('hide');
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    },
                    error: function(err) {
                        showMessage(err.responseJSON?.message || 'Something went wrong!', 'error');
                    },
                    complete: function() { btn.prop('disabled', false).text('Save Vendor Details'); }
                });
            });


            $(document).on('click', '.edit-btn', function() {
                openModal('edit', $(this).data('id'));
            });


            // View Modal Fixes
            $(document).on('click', '.view-btn', function() {
                $.get({
                    url: `/api/v1/vendors/${$(this).data('id')}`, 
                    success: function(res) {
                        let d = res.data;
                        $('#v_vendor_id').text(d.vendor_id || 'N/A');
                        $('#v_password').text(d.password || 'N/A');

                        // 🔥 FIX: Branch N/A Display 
                        let branchText = 'Head Office';
                        if (d.company) branchText += ' (' + d.company.company_name + ')';
                        if (d.branch) branchText = (d.branch.company ? d.branch.company.company_name : 'Master Company') + ' - ' + d.branch.branch_name;
                        
                        $('#v_branch').text(branchText);
                        $('#v_type').text(d.vendor_type || 'N/A');

                        if (d.vendor_status === 'active') {
                            $('#v_status').text('Active').attr('class', 'badge bg-success');
                        } else if (d.vendor_status === 'pending') {
                            $('#v_status').text('Pending').attr('class', 'badge bg-warning text-dark');
                        } else {
                            $('#v_status').text(`In-Active (Left: ${d.d_o_l})`).attr('class', 'badge bg-danger');
                        }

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
                    }
                });
            });

            // ==========================================
            // 🔥 FLOATING BAR FIX 🔥 (Point 1)
            // ==========================================
            function toggleFloatingBar() {
                let count = $('.row-checkbox:checked').length;
                if(count > 0 || isFullDatabaseSelected) {
                    $('#selectedCountText').text(isFullDatabaseSelected ? 'All Database Selected' : `${count} Selected`);
                    $('#floatingActionBar').fadeIn();
                } else {
                    $('#floatingActionBar').fadeOut();
                }
            }
            
          

            $(document).on('click', '.delete-btn', function() {
                if (confirm("Delete Vendor?")) {
                    $.ajax({
                        url: `/api/v1/vendors/${$(this).data('id')}`, 
                        type: 'DELETE',
                        success: function() {
                            table.ajax.reload(null, false);
                            showMessage("Deleted successfully!", 'success');
                        }
                    });
                }
            });

            $(document).on('click', '.approve-btn', function() {
                if(confirm("Approve this vendor request?")) {
                    $.post(`/api/v1/vendors/${$(this).data('id')}/approve`, function(res) {
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    });
                }
            });

            $(document).on('click', '.reject-btn', function() {
                if(confirm("Reject this vendor request?")) {
                    $.post(`/api/v1/vendors/${$(this).data('id')}/reject`, function(res) {
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    });
                }
            });

            // ==========================================
            // 8. FLOATING BULK DELETE ACTION BAR
            // ==========================================
            function toggleFloatingBar() {
                let count = $('.row-checkbox:checked').length;
                if(count > 0 || isFullDatabaseSelected) {
                    $('#selectedCountText').text(isFullDatabaseSelected ? 'All Database Selected' : `${count} Selected`);
                    $('#floatingActionBar').fadeIn();
                } else {
                    $('#floatingActionBar').fadeOut();
                }
            }

            $('#selectAllPage').on('change', function() {
                $('.row-checkbox').prop('checked', $(this).prop('checked'));
                isFullDatabaseSelected = false;
                $('#selectAllDatabase').prop('checked', false);
                toggleFloatingBar();
            });

            $(document).on('change', '.row-checkbox', function() {
                isFullDatabaseSelected = false;
                $('#selectAllDatabase').prop('checked', false);
                toggleFloatingBar();
            });

            $('#selectAllDatabase').on('change', function() {
                if($(this).prop('checked')) {
                    if(confirm('Warning: Are you sure you want to select ALL records in the database (with active filters)?')) {
                        isFullDatabaseSelected = true;
                        $('.row-checkbox').prop('checked', true);
                    } else {
                        $(this).prop('checked', false);
                        isFullDatabaseSelected = false;
                    }
                } else {
                    isFullDatabaseSelected = false;
                }
                toggleFloatingBar();
            });

            $('#bulkDeleteBtn').on('click', function() {
                let ids = [];
                if(!isFullDatabaseSelected) {
                    $('.row-checkbox:checked').each(function() { ids.push($(this).val()); });
                }

                $.post('/api/v1/vendors/bulk-delete', { 
                    ids: ids, 
                    full_database: isFullDatabaseSelected,
                    search: $('#vendorTable_filter input').val(),
                    type: 'daily' 
                }, function(res) {
                    table.ajax.reload();
                    $('#floatingActionBar').fadeOut();
                    isFullDatabaseSelected = false;
                    $('#selectAllPage, #selectAllDatabase').prop('checked', false);
                    showMessage("Bulk delete successful!", 'success');
                });
            });

            // File Preview Handlers
            $('input[type="file"]').each(function() {
                if ($(this).next('.file-preview-wrapper').length === 0) {
                    $(this).after(`
                        <div class="file-preview-wrapper">
                            <button type="button" class="btn btn-danger remove-preview-btn" title="Remove File"><i class="fas fa-times"></i></button>
                            <div class="preview-content text-center"></div>
                        </div>
                    `);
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
                            content.html(`<img src="${e.target.result}" style="max-height:80px; border-radius:6px;">`);
                            wrapper.slideDown();
                        }
                        reader.readAsDataURL(file);
                    } else {
                        content.html(`<div class="p-2 small fw-bold text-dark"><i class="fas fa-file-alt text-primary me-2"></i>${file.name}</div>`);
                        wrapper.slideDown();
                    }
                }
            });

            $(document).on('click', '.remove-preview-btn', function() {
                let wrapper = $(this).closest('.file-preview-wrapper');
                wrapper.prev('input[type="file"]').val('');
                wrapper.slideUp();
            });


                function generatePassword() {
    if(mode === 'edit') return; // Edit mode me auto-generate nahi karna
    let name = $('#f_name').val() || '';
    let aadhar = $('#f_aadhar').val() || '';
    
    if (name.length >= 3 && aadhar.length >= 4) {
        let pass = name.substring(0, 3).toLowerCase() + '@' + aadhar.substring(aadhar.length - 4);
        $('#f_password').val(pass.charAt(0).toUpperCase() + pass.slice(1));
    } else {
        $('#f_password').val('');
    }
}
$('#f_name, #f_aadhar').on('input', generatePassword);

function fetchNextVendorId() {
    if(mode !== 'add') return;
    let compId = $('#hidden_company_id').val();
    let branchId = $('#hidden_branch_id').val() || '';
    
    if(compId) {
        $('#f_vendor_id').val('Generating...');
        $.get(`/api/v1/vendors/next-id?company_id=${compId}&branch_id=${branchId}`, function(res) {
            if(res.status === 'success') {
                $('#f_vendor_id').val(res.next_id);
            }
        });
    }
}









        });
    </script>
@endpush