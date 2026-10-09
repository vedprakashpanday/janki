@extends('layout.app')

@php
    $view_type = 'directory'; // Hardcoded for directory
    $prefix = 'agent_dir_';
@endphp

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
            <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">
                Agent Directory (All Time)
            </h4>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-success px-3 py-2 shadow-sm secured-item"
                    data-permission="{{ $prefix }}export" onclick="$('.buttons-excel').click()">
                    <i class="fas fa-file-excel me-1"></i> Export
                </button>
                <button type="button" class="btn text-white px-3 py-2 shadow-sm secured-item"
                    data-permission="{{ $prefix }}add_direct" style="background-color: var(--brand-primary);"
                    onclick="openModal('add')">
                    <i class="fas fa-plus me-1"></i> Register Agent
                </button>
            </div>
        </div>

        <div class="d-flex d-md-none gap-2 mb-3">
            <input type="text" id="mobileSearch" class="form-control shadow-sm" placeholder="Search Agent...">
            <button type="button" class="btn text-white shadow-sm" style="background-color: #10b981;"
                id="mobileExcelBtn"><i class="fas fa-file-excel"></i></button>
        </div>

        <div class="card border-0 shadow-sm d-none d-md-block">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="agentTable" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <th width="3%"><input type="checkbox" id="selectAllCheckbox" class="form-check-input">
                                </th>
                                <th>AGENT ID</th>
                                <th>Branch</th>
                                <th>Name</th>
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

    <!-- 🔥 NAYA: Floating Bulk Action Bar 🔥 -->
    <div id="floatingBulkAction"
        class="position-fixed bottom-0 start-50 translate-middle-x mb-4 shadow-lg rounded-pill px-4 py-3 bg-white d-none"
        style="z-index: 1050; border: 1px solid var(--border-color); width: auto; min-width: 350px;">
        <div class="d-flex align-items-center justify-content-between gap-3">
            <span class="fw-bold text-dark"><span id="selectedCount" class="text-primary fs-5">0</span> Selected</span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-3 rounded-pill"
                    id="selectAllDbBtn">Select All (Database)</button>
                <button type="button" class="btn btn-sm btn-danger fw-bold px-3 rounded-pill secured-item"
                    data-permission="{{ $prefix }}delete" id="bulkDeleteBtn"><i class="fas fa-trash-alt me-1"></i>
                    Delete</button>
            </div>
            <button type="button" class="btn-close ms-2" id="closeFloatingBar"></button>
        </div>
    </div>

    <!-- View Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" style="color: var(--sidebar-bg);"><i
                            class="fas fa-eye me-2 text-info"></i> Agent Overview</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <h6 class="fw-bold text-primary mb-3">Login Credentials</h6>
                                <p class="mb-1"><strong>Agent ID:</strong> <span id="v_agent_id" class="text-dark"></span>
                                </p>
                                <p class="mb-0"><strong>Password:</strong> <span id="v_password"
                                        class="text-danger fw-bold"></span></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light h-100">
                                <h6 class="fw-bold text-primary mb-3">Professional Info</h6>
                                <p class="mb-1"><strong>Branch:</strong> <span id="v_branch" class="text-dark"></span>
                                </p>
                                <p class="mb-0"><strong>Joining Date:</strong> <span id="v_joining"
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

    <!-- Agent Modal -->
    <div class="modal fade" id="agentModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom-0">
                    <h5 class="modal-title fw-bold" id="modalTitle" style="color: var(--sidebar-bg);"><i
                            class="fas fa-user-plus me-2 text-primary"></i> Register Agent</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <form id="agentForm" enctype="multipart/form-data">
                        <input type="hidden" id="edit_id">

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
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Select Company <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="f_company" list="companyList" placeholder="Search Company..." required autocomplete="off">
                                        <input type="hidden" name="company_id" id="company_id_hidden" required>
                                        <datalist id="companyList"></datalist>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Select Branch <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="f_branch" list="branchList" placeholder="Search Branch..." required autocomplete="off">
                                        <input type="hidden" name="branch_id" id="branch_id_hidden">
                                        <datalist id="branchList"></datalist>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Agent ID</label>
                                        <input type="text" name="agent_id" class="form-control bg-light fw-bold text-primary" placeholder="Auto Generated" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Joining Date <span class="text-danger">*</span></label>
                                        <input type="date" name="joining_date" class="form-control" id="f_joining" required>
                                    </div>
                                    <div class="col-md-4 password-div" style="display:none;">
                                        <label class="form-label text-secondary small">Password</label>
                                        <input type="text" name="password" class="form-control" id="f_password">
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
                                    <div class="col-md-4"><label class="form-label text-secondary small">Blood
                                            Group</label>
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
                                    <div class="col-md-4"><label class="form-label text-secondary small">Aadhar Card
                                            No.<span class="text-danger">*</span></label><input type="text"
                                            name="aadhar_no" class="form-control" id="f_aadhar" maxlength="12"
                                            required></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PAN
                                            No.</label><input type="text" name="pan_no"
                                            class="form-control text-uppercase" id="f_pan" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Native
                                            Place</label><input type="text" name="native_place" class="form-control"
                                            id="f_native"></div>
                                    <div class="col-md-8"><label class="form-label text-secondary small">Communication
                                            Address</label><input type="text" name="communication_address"
                                            class="form-control" id="f_address"></div>
                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">City/Town/Village</label><input
                                            type="text" name="city" class="form-control" id="f_city"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Pin
                                            Code</label><input type="text" name="pin_code" class="form-control"
                                            id="f_pin" maxlength="6"></div>
                                </div>
                               <div class="row g-3 mt-4 pt-3 border-top bg-light rounded p-2" id="status_section" style="display: none;">
                                        <div class="col-md-4">
                                            <label class="form-label text-secondary small fw-bold">Agent Status</label>
                                            <select name="agent_status" id="f_status" class="form-select">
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
                                            <input type="text" name="leaving_remarks" class="form-control" id="f_remarks">
                                        </div>
                                    </div>
                            </div>

                            <!-- Tab Bank -->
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

                            <!-- Tab Nominee -->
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

                            <!-- Tab Docs -->
                            <div class="tab-pane fade" id="tab-docs">
                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                        class="fas fa-user-circle me-1"></i> Agent Documents</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Aadhar Card
                                            (.pdf)</label><input type="file" name="aadhar_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PAN Card
                                            (.pdf)</label><input type="file" name="pan_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Bank Passbook
                                            (.pdf)</label><input type="file" name="bank_passbook_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Driving License
                                            (.pdf)</label><input type="file" name="driving_license_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Passport
                                            (.pdf)</label><input type="file" name="passport_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Passport Photo
                                            (Img)</label><input type="file" name="passport_photo"
                                            class="form-control form-control-sm" accept="image/*"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">10th Marksheet
                                            (.pdf)</label><input type="file" name="tenth_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">12th Marksheet
                                            (.pdf)</label><input type="file" name="twelfth_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Graduation Cert
                                            (.pdf)</label><input type="file" name="graduation_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PG Certificate
                                            (.pdf)</label><input type="file" name="pg_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Other Docs
                                            (.pdf)</label><input type="file" name="other_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                </div>
                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                        class="fas fa-user-shield me-1"></i> Nominee Documents</h6>
                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Aadhar
                                            (.pdf)</label><input type="file" name="nom_aadhar_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee PAN
                                            (.pdf)</label><input type="file" name="nom_pan_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Bank
                                            Passbook</label><input type="file" name="nom_bank_passbook_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Driving
                                            License</label><input type="file" name="nom_driving_license_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Passport
                                            (.pdf)</label><input type="file" name="nom_passport_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Photo
                                            (Img)</label><input type="file" name="nom_passport_photo"
                                            class="form-control form-control-sm" accept="image/*"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee 10th
                                            (.pdf)</label><input type="file" name="nom_tenth_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee 12th
                                            (.pdf)</label><input type="file" name="nom_twelfth_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Grad Cert
                                            (.pdf)</label><input type="file" name="nom_graduation_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee PG Cert
                                            (.pdf)</label><input type="file" name="nom_pg_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Other
                                            Docs</label><input type="file" name="nom_other_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer bg-light border-top-0">
                            <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn text-white px-5 shadow-sm fw-medium"
                                style="background-color: var(--brand-primary);" id="saveBtn">Save Agent Details</button>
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
           // Pehle check karo ki admin panel me hain ya employee panel me
let apiToken = localStorage.getItem('admin_token');
if (window.location.pathname.includes('/employee/')) {
    apiToken = localStorage.getItem('emp_token');
} else if (!apiToken) {
    apiToken = localStorage.getItem('emp_token');
}
            let mode = 'add';

            // 1. Fetch Global Context
            let globalContext = null;
            $.get({
                url: '/api/v1/context',
                headers: {
                    'Authorization': 'Bearer ' + apiToken
                },
                success: function(res) {
                    globalContext = res;
                }
            });

            // 2. Company & Branch Mapping Logic
            let companyMap = {};
            let branchMap = {};

            $('#f_company').on('input', function() {
                let val = $(this).val();
                if (val.length >= 3) {
                    $.get({
                        url: '/api/v1/companies/search-dynamic?q=' + val,
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        success: function(res) {
                            let options = '';
                            companyMap = {};
                            res.data.forEach(c => {
                                options += `<option value="${c.company_name}">`;
                                companyMap[c.company_name] = c.id;
                            });
                            $('#companyList').html(options);
                        }
                    });
                }
            });

            $('#f_company').on('change', function() {
                let val = $(this).val();
                if (companyMap[val]) {
                    $('#company_id_hidden').val(companyMap[val]);
                    $('#branchList').html(`<option value="Head Office (${val})">`);
                    branchMap[`Head Office (${val})`] = '';
                } else {
                    $('#company_id_hidden').val('');
                }
            });

            $('#f_branch').on('input', function() {
                let val = $(this).val();
                let compId = $('#company_id_hidden').val();
                if (val.length >= 3 && compId) {
                    $.get({
                        url: '/api/v1/branches/search-dynamic?q=' + val + '&company_id=' + compId,
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        success: function(res) {
                            let compName = $('#f_company').val();
                            let options = `<option value="Head Office (${compName})">`;
                            branchMap = {};
                            branchMap[`Head Office (${compName})`] = '';

                            res.data.forEach(b => {
                                options += `<option value="${b.branch_name}">`;
                                branchMap[b.branch_name] = b.id;
                            });
                            $('#branchList').html(options);
                        }
                    });
                }
            });

            $('#f_branch').on('change', function() {
                let val = $(this).val();
                if (branchMap[val] !== undefined) {
                    $('#branch_id_hidden').val(branchMap[val]);
                    this.setCustomValidity('');
                } else {
                    $('#branch_id_hidden').val('');
                    this.setCustomValidity('Please select a valid branch');
                }
            });

            // 3. DataTables Initialization
            let table = $('#agentTable').DataTable({
                language: {
                    infoFiltered: ""
                },
                processing: true,
                serverSide: true,
                ajax: {
    url: '/api/v1/agents',
    headers: {
        'Authorization': 'Bearer ' + apiToken
    },
    data: function (d) {
        d.page_type = '{{ $view_type }}'; // Query params ki jagah isme pass karein
    }
},
                dom: '<"row mb-3"<"col-md-6"B><"col-md-6"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>',
                buttons: [{
                    extend: 'excelHtml5',
                    className: 'd-none'
                }],
                columns: [{
                        data: 'id',
                        orderable: false,
                        render: d =>
                            `<input type="checkbox" class="row-checkbox form-check-input" value="${d}">`
                    },
                    {
                        data: 'agent_id',
                        render: d => `<span class="fw-bold text-primary">${d}</span>`
                    },
                    {
                        data: 'branch_id',
                        render: (d, t, row) =>
                            `<span class="badge bg-light text-dark border"><i class="fas fa-map-marker-alt text-danger me-1"></i> ${row.branch ? row.branch.branch_name : 'Head Office'}</span>`
                    },
                    {
                        data: 'full_name'
                    },
                    {
                        data: 'contact_no'
                    },
                    {
                        data: 'agent_status',
                        render: d => d === 'active' ? `<span class="badge bg-success">Active</span>` :
                            `<span class="badge bg-warning">Pending/Inactive</span>`
                    },
                    {
                        data: 'id',
                        render: function(d, type, row) {
                            let html = `<div class="text-end">`;
                            html +=
                                `<button type="button" class="btn btn-sm btn-light text-info me-1 view-btn secured-item" data-permission="{{ $prefix }}view" data-id="${d}"><i class="fas fa-eye"></i></button>`;
                            html +=
                                `<button type="button" class="btn btn-sm btn-light text-primary me-1 edit-btn secured-item" data-permission="{{ $prefix }}edit" data-id="${d}"><i class="fas fa-edit"></i></button>`;

                            if (row.agent_status === 'pending') {
                                html +=
                                    `<button type="button" class="btn btn-sm btn-success me-1 appr-btn secured-item" data-permission="{{ $prefix }}appr" data-id="${d}"><i class="fas fa-check"></i></button>`;
                                html +=
                                    `<button type="button" class="btn btn-sm btn-danger me-1 rej-btn secured-item" data-permission="{{ $prefix }}rej" data-id="${d}"><i class="fas fa-times"></i></button>`;
                            }

                            html +=
                                `<button type="button" class="btn btn-sm btn-light text-danger delete-btn secured-item" data-permission="{{ $prefix }}delete" data-id="${d}"><i class="fas fa-trash-alt"></i></button>`;
                            html += `</div>`;
                            return html;
                        }
                    }
                ],
                drawCallback: function(settings) {
    if (typeof window.applyPermissions === 'function') window.applyPermissions();
    // JSON response successfully aane par hi mobile cards render karein
    if (settings.json && settings.json.data) {
        renderMobileCards(settings.json.data);
    }
}
            });

            function renderMobileCards(data) {
                let html = '';
                if (!data || data.length === 0) {
                    html = '<div class="text-center p-3 text-muted border rounded bg-light">No agents found.</div>';
                } else {
                    data.forEach(d => {
                        let st = d.agent_status === 'active' ?
                            `<span class="badge bg-success">Active</span>` :
                            `<span class="badge bg-danger">In-Active/Pending</span>`;
                        let compName = d.branch && d.branch.company ? d.branch.company.company_name :
                            'Head Office';
                        let branchName = d.branch ? d.branch.branch_name : 'N/A';

                        html += `<div class="mobile-item">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div><h6 class="fw-bold text-dark mb-0">${d.full_name}</h6><span class="text-primary small fw-bold">${d.agent_id}</span></div>
                                ${st}
                            </div>
                            <div class="small text-muted mb-1"><i class="fas fa-building text-info me-1"></i> ${compName} - ${branchName}</div>
                            <div class="small text-muted"><i class="fas fa-phone me-1"></i> ${d.contact_no}</div>
                            <div class="mt-2 pt-2 border-top d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-light text-info flex-fill view-btn secured-item" data-permission="{{ $prefix }}view" data-id="${d.id}">View</button>
                                <button type="button" class="btn btn-sm btn-light text-primary flex-fill edit-btn secured-item" data-permission="{{ $prefix }}edit" data-id="${d.id}">Edit</button>
                                <button type="button" class="btn btn-sm btn-light text-danger flex-fill delete-btn secured-item" data-permission="{{ $prefix }}delete" data-id="${d.id}">Delete</button>
                            </div>
                        </div>`;
                    });
                }
                $('#mobileCardsContainer').html(html);
                if (typeof window.applyPermissions === 'function') window.applyPermissions();
            }

            $('#mobileSearch').on('keyup', function() {
                let v = $(this).val().toLowerCase();
                $('.mobile-item').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(v) > -1)
                });
            });

            // 4. Bulk Delete Logic
            let isEntireDatabaseSelected = false;

            $('#selectAllCheckbox').on('change', function() {
                let isChecked = $(this).is(':checked');
                $('.row-checkbox').prop('checked', isChecked);

                if (isChecked) {
                    if (confirm(
                            'Kya aap pura database table ka data select karna chahte hai? \n\n[OK] = Pura Database\n[Cancel] = Sirf current page (10 records)'
                            )) {
                        isEntireDatabaseSelected = true;
                        $('#btnSelectAllDB').text('Entire DB Selected').removeClass('btn-warning').addClass(
                            'btn-success');
                    } else {
                        isEntireDatabaseSelected = false;
                        $('#btnSelectAllDB').text('Select Entire Database').removeClass('btn-success')
                            .addClass('btn-warning');
                    }
                    $('#floatingButtons').show();
                } else {
                    isEntireDatabaseSelected = false;
                    $('#floatingButtons').hide();
                }
            });

            $('#btnBulkDelete').on('click', function() {
                let selectedIds = [];
                $('.row-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                });
                if (selectedIds.length === 0 && !isEntireDatabaseSelected) return alert(
                    'No records selected!');

                $.ajax({
                    url: '/api/v1/agents/bulk-delete',
                    type: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    data: {
                        ids: selectedIds,
                        delete_entire_db: isEntireDatabaseSelected ? 1 : 0,
                        search_query: $('#agentTable_filter input').val(),
                        page_type: '{{ $view_type }}'
                    },
                    success: function(res) {
                        alert('Bulk Delete Successful');
                        table.ajax.reload(null, false);
                        $('#floatingButtons').hide();
                        $('#selectAllCheckbox').prop('checked', false);
                    }
                });
            });

            // 5. Approve & Reject Action Listeners
            $(document).on('click', '.appr-btn', function() {
                if (confirm("Approve this agent?")) {
                    $.post({
                        url: `/api/v1/agents/${$(this).data('id')}/approve`,
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        success: function() {
                            table.ajax.reload(null, false);
                        }
                    });
                }
            });
            $(document).on('click', '.rej-btn', function() {
                if (confirm("Reject this agent?")) {
                    $.post({
                        url: `/api/v1/agents/${$(this).data('id')}/reject`,
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        success: function() {
                            table.ajax.reload(null, false);
                        }
                    });
                }
            });

            // 6. Open Modal Logic with Smart Context Locking
            window.openModal = function(type, id = null) {
                mode = type;
                $('#agentForm')[0].reset();
                $('#company_id_hidden, #branch_id_hidden').val('');
                $('#modalTitle').text(type === 'add' ? 'Register Agent' : 'Edit Agent');
                $('.nav-tabs button:first').tab('show');
                $('#f_status').trigger('change');
                $('.file-preview-wrapper').hide().find('.preview-content').empty();
                $('.password-div').toggle(type === 'edit');

                // 🔥 NAYA: Status dropdown logic
    if (type === 'add') {
        $('#status_section').hide(); // Add mode me status chup jayega
    } else {
        $('#status_section').show(); // Edit mode me status dikhega
    }

               // Smart Locking based on Global Context
                let $comp = $('#f_company');
                let $branch = $('#f_branch');
                $comp.prop('readonly', false).css('background-color', '#fff');
                $branch.prop('readonly', false).css('background-color', '#fff');

                if (globalContext && !globalContext.is_god) {
                    // 🔥 FIX: Safe variable extraction (Crash-proof) 🔥
                    let compName = globalContext.company ? globalContext.company.company_name : Object.keys(companyMap).find(key => companyMap[key] == globalContext.company_id);
                    let brName = globalContext.branch_name ? globalContext.branch_name : (Object.keys(branchMap).find(key => branchMap[key] == globalContext.branch_id) || 'Allocated Branch');

                    if (globalContext.is_director || (globalContext.company_id && !globalContext.branch_id)) {
                        $comp.val(compName || 'Master Company').prop('readonly', true).css('background-color', '#e9ecef');
                        $('#company_id_hidden').val(globalContext.company_id);
                    } else if (globalContext.company_id && globalContext.branch_id) {
                        $comp.val(compName || 'Master Company').prop('readonly', true).css('background-color', '#e9ecef');
                        $('#company_id_hidden').val(globalContext.company_id);
                        $branch.val(brName).prop('readonly', true).css('background-color', '#e9ecef');
                        $('#branch_id_hidden').val(globalContext.branch_id);
                    }
                }

                if (type === 'edit') {
                    $.get({
                        url: `/api/v1/agents/${id}`,
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        success: function(res) {
                            let d = res.data;
                            $('#edit_id').val(d.id);

                            if (d.branch) {
                                let compName = d.branch.company ? d.branch.company.company_name :
                                    'Master Company';
                                $('#f_company').val(compName);
                                $('#company_id_hidden').val(d.branch.company_id);
                                $('#f_branch').val(d.branch.branch_name);
                                $('#branch_id_hidden').val(d.branch_id);
                            } else {
                                $('#f_branch').val('Head Office');
                            }

                            Object.keys(d).forEach(key => {
                                let input = $(`#agentForm [name="${key}"]`);
                                if (input.length && input.attr('type') !== 'file' && input
                                    .attr('type') !== 'radio') {
                                    if (typeof d[key] === 'object' && d[key] !== null)
                                        return;
                                    if (key !== 'branch_id' && key !== 'company_id') input
                                        .val(d[key]);
                                }
                            });

                            if (d.gender) $(`input[name="gender"][value="${d.gender}"]`).prop(
                                'checked', true);
                            if (d.marital_status) $(
                                    `input[name="marital_status"][value="${d.marital_status}"]`)
                                .prop('checked', true);

                            $('#f_status').trigger('change');

                            const docFields = ['aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf',
                                'driving_license_pdf', 'passport_pdf', 'passport_photo',
                                'tenth_pdf', 'twelfth_pdf', 'graduation_pdf', 'pg_pdf',
                                'other_pdf', 'nom_aadhar_pdf', 'nom_pan_pdf',
                                'nom_bank_passbook_pdf', 'nom_driving_license_pdf',
                                'nom_passport_pdf', 'nom_passport_photo', 'nom_tenth_pdf',
                                'nom_twelfth_pdf', 'nom_graduation_pdf', 'nom_pg_pdf',
                                'nom_other_pdf'
                            ];
                            docFields.forEach(field => {
                                let filePath = d[field];
                                let input = $(`#agentForm [name="${field}"]`);
                                if (input.length && filePath) {
                                    let wrapper = input.next('.file-preview-wrapper');
                                    let content = wrapper.find('.preview-content');
                                    let fullUrl = filePath.startsWith('/') ? filePath :
                                        '/' + filePath;
                                    let ext = filePath.split('.').pop().toLowerCase();
                                    if (['jpg', 'jpeg', 'png', 'webp', 'bmp'].includes(
                                        ext)) {
                                        content.html(
                                            `<img src="${fullUrl}" style="max-height:80px; border-radius:6px;">`
                                            );
                                    } else {
                                        content.html(
                                            `<div class="p-2 small"><i class="fas fa-file-pdf text-danger me-2"></i><a href="${fullUrl}" target="_blank">View File</a></div>`
                                            );
                                    }
                                    wrapper.show();
                                }
                            });
                        }
                    });
                }
                $('#agentModal').modal('show');
            };

            $('#f_status').on('change', function() {
                if ($(this).val() === 'inactive') {
                    $('.leave-fields').removeClass('d-none');
                } else {
                    $('.leave-fields').addClass('d-none');
                    $('#f_dol, #f_remarks').val('');
                }
            });

            $('#agentForm').submit(function(e) {
                e.preventDefault();
                let formData = new FormData(this);
                let id = $('#edit_id').val();
                let url = mode === 'add' ? '/api/v1/agents' : `/api/v1/agents/${id}`;
                if (mode === 'edit') formData.append('_method', 'PUT');
                formData.append('page_type', '{{ $view_type }}');

                let btn = $('#saveBtn');
                btn.prop('disabled', true).text('Saving...');

                $.ajax({
                    url: url,
                    type: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        alert(res.message);
                        $('#agentModal').modal('hide');
                        table.ajax.reload(null, false);
                    },
                    error: function(err) {
                        alert('Error saving data!');
                    },
                    complete: function() {
                        btn.prop('disabled', false).text('Save Agent Details');
                    }
                });
            });

            $(document).on('click', '.view-btn', function() {
                $.get({
                    url: `/api/v1/agents/${$(this).data('id')}`,
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    success: function(res) {
                        let d = res.data;
                        $('#v_agent_id').text(d.agent_id || 'N/A');
                        $('#v_password').text(d.password || 'N/A');
                        let branchText = 'Head Office';
                        if (d.branch) {
                            let compName = d.branch.company ? d.branch.company.company_name :
                                'Master Company';
                            branchText = compName + ' - ' + d.branch.branch_name;
                        }
                        $('#v_branch').text(branchText);
                        $('#v_joining').text(d.joining_date || 'N/A');
                        if (d.agent_status === 'active') {
                            $('#v_status').text('Active').attr('class', 'badge bg-success');
                        } else {
                            $('#v_status').text(`In-Active (Left: ${d.d_o_l})`).attr('class',
                                'badge bg-danger');
                        }
                        $('#v_name').text(d.full_name || 'N/A');
                        $('#v_mobile').text(d.contact_no || 'N/A');
                        $('#v_email').text(d.email || 'N/A');
                        $('#v_aadhar').text(d.aadhar_no || 'N/A');
                        $('#v_pan').text(d.pan_no || 'N/A');
                        $('#v_nom_name').text(d.nominee_name || 'N/A');
                        $('#v_nom_rel').text(d.nominee_relation || 'N/A');
                        $('#v_nom_mob').text(d.nominee_mobile || 'N/A');
                        $('#viewModal').modal('show');
                    }
                });
            });

            $(document).on('click', '.delete-btn', function() {
                if (confirm("Delete Agent?")) {
                    $.ajax({
                        url: `/api/v1/agents/${$(this).data('id')}`,
                        type: 'DELETE',
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        success: function() {
                            table.ajax.reload(null, false);
                        }
                    });
                }
            });

            $('input[type="file"]').each(function() {
                if ($(this).next('.file-preview-wrapper').length === 0) {
                    $(this).after(
                        `<div class="file-preview-wrapper"><button type="button" class="btn btn-danger remove-preview-btn" title="Remove File"><i class="fas fa-times"></i></button><div class="preview-content text-center"></div></div>`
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
                let wrapper = $(this).closest('.file-preview-wrapper');
                wrapper.prev('input[type="file"]').val('');
                wrapper.slideUp();
            });



            // ==========================================
            // 🔥 NAYA: EDIT BUTTON EVENT (Modal Open Fix) 🔥
            // ==========================================
            $(document).on('click', '.edit-btn', function() {
                window.openModal('edit', $(this).data('id'));
            });

            // ========================================================
            // 🔥 NAYA: BULK DELETE & SELECTION LOGIC 🔥
            // ========================================================
            let isBulkAll = false;
            let selectedIds = new Set();

            function updateFloatingBar() {
                let count = selectedIds.size;
                $('#selectedCount').text(isBulkAll ? 'All Database' : count);

                if (count > 0 || isBulkAll) {
                    $('#floatingBulkAction').removeClass('d-none');
                } else {
                    $('#floatingBulkAction').addClass('d-none');
                }
            }

            // Single Row Checkbox Click
            $(document).on('change', '.row-checkbox', function() {
                if (isBulkAll) isBulkAll = false;
                let val = $(this).val();
                if ($(this).is(':checked')) {
                    selectedIds.add(val);
                } else {
                    selectedIds.delete(val);
                    $('#selectAllCheckbox').prop('checked', false);
                }
                updateFloatingBar();
            });

            // Master Checkbox Click (Select Visible 10 Data)
            $(document).on('change', '#selectAllCheckbox', function() {
                isBulkAll = false;
                let isChecked = $(this).is(':checked');
                $('.row-checkbox').each(function() {
                    $(this).prop('checked', isChecked);
                    if (isChecked) {
                        selectedIds.add($(this).val());
                    } else {
                        selectedIds.delete($(this).val());
                    }
                });
                updateFloatingBar();
            });

            // "Select All (Database)" Floating Button Click
            $('#selectAllDbBtn').click(function() {
                if (confirm('Kya aap is table ka pura data select karna chahte hain?')) {
                    isBulkAll = true;
                    $('.row-checkbox').prop('checked', true);
                    $('#selectAllCheckbox').prop('checked', true);
                    updateFloatingBar();
                }
            });

            // Close Floating Bar
            $('#closeFloatingBar').click(function() {
                isBulkAll = false;
                selectedIds.clear();
                $('.row-checkbox, #selectAllCheckbox').prop('checked', false);
                updateFloatingBar();
            });

            // Bulk Delete Request
            $('#bulkDeleteBtn').click(function() {
                if (selectedIds.size === 0 && !isBulkAll) return alert('No records selected!');

                let msg = isBulkAll ? "Aap table ka SAARA data delete karne wale hain!" :
                    `Aap ${selectedIds.size} records delete karne wale hain!`;

                if (confirm(msg)) {
                    $.ajax({
                        url: '/api/v1/agents/bulk-delete',
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        data: {
                            ids: Array.from(selectedIds),
                            delete_entire_db: isBulkAll ? 1 : 0,
                            search_query: $('#agentTable_filter input').val(),
                            page_type: '{{ $view_type }}'
                        },
                        success: function(res) {
                            alert('Bulk Delete Successful');
                            $('#closeFloatingBar').trigger('click');
                            table.ajax.reload(null, false);
                        }
                    });
                }
            });

        });
    </script>
@endpush
