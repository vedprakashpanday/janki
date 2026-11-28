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

        /* 🔥 MOBILE TABS SWIPEABLE FIX 🔥 */
        .nav-tabs {
            flex-wrap: nowrap !important;
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 2px;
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

        .created-badge {
            background-color: #e0e7ff;
            color: #2b6cb0;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            border: 1px solid #c3dafe;
        }

        /* Navbar Hover Bug Fix */
        .dataTables_wrapper,
        .dataTables_filter {
            position: relative;
            z-index: 1;
        }
    </style>

    @php
        // 🔥 SERVER SIDE PERMISSION LOGIC 🔥
        $currentUser = auth()->user() ?? auth('sanctum')->user();
        $perms = [];
        $isGod = false;
        $globalContext = null;

        if ($currentUser) {
            $controller = new \App\Http\Controllers\Controller();
            $perms = $controller::getLiveActivePermissions($currentUser);
            $globalContext = $controller->getGlobalContext();
            $isGod = $globalContext->is_god ?? false;
        }

        // 🔥 UPDATE: Naya RBAC print aur export slug bypass ke sath
        $canExport = $isGod || in_array('customer_export', $perms) || in_array('export', $perms);
        $canPrint  = $isGod || in_array('customer_print', $perms) || in_array('print', $perms);
    @endphp

    <div class="container-fluid p-0">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">Customer Details (Daily)</h4>
            </div>
           <!-- 🔥 UPDATE: Added flex-wrap for mobile screens -->
            <div class="d-flex align-items-center gap-2 flex-wrap">
               <span id="bulkActions" style="display: none;">
                    <button class="btn btn-dark px-3 py-2 shadow-sm" id="btnSelectAll">Select All</button>
                    <button class="btn btn-danger px-3 py-2 shadow-sm secured-item" data-permission="cust_dir_delete"
                        onclick="bulkDelete()">Delete Selected</button>
                </span>

               <!-- 🔥 NAYA: Print aur Excel Buttons (Hidden by default, JS show karega) 🔥 -->
                <button type="button" class="btn btn-info px-3 py-2 shadow-sm text-white" id="customPrintBtn" style="display: none;">
                    <i class="fas fa-print me-1"></i> Print
                </button>
                
                <button type="button" class="btn btn-success px-3 py-2 shadow-sm" id="customExcelBtn" style="display: none;">
                    <i class="fas fa-file-excel me-1"></i> Excel
                </button>

                <!-- 🔥 NAYA: New Booking Button (Hidden by default, JS se show hoga) 🔥 -->
                <a href="/{{ request()->segment(1) }}/bookings/create" class="btn btn-success px-3 py-2 shadow-sm" id="newBookingBtn" style="display: none;">
                    <i class="fas fa-file-signature me-1"></i> New Booking
                </a>

                <button type="button" class="btn text-white px-3 py-2 shadow-sm secured-item" id="addCustomerBtn"
                    data-permission="customer_add" style="background-color: var(--brand-primary);"
                    onclick="openModal('add')">
                    <i class="fas fa-plus me-1"></i>New Customer Registration
                </button>
            </div>
        </div>

        <div class="d-flex d-md-none gap-2 mb-3">
            <input type="text" id="mobileSearch" class="form-control shadow-sm w-100" placeholder="Search Customer...">
        </div>

        <div class="card border-0 shadow-sm d-none d-md-block">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="customerTable" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>CUST ID</th>
                                <th>Branch Info</th>
                                <th>Name</th>
                                <th>Mobile</th>
                                <th>Status</th>
                                <th>Created By</th>
                                <!-- 🔥 NAYA: Hidden columns for Export/Print -->
                                <th style="display:none;">Cust Code</th>
                                <th style="display:none;">Team Head</th>
                                <th style="display:none;">Associate Member</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="mobileCardsContainer" class="d-block d-md-none"></div>

        <!-- 🔥 LOAD MORE BUTTON FOR MOBILE 🔥 -->
        <div class="text-center mt-2 mb-4 d-block d-md-none">
            <button type="button" id="btnLoadMore" class="btn btn-primary rounded-pill px-4 shadow-sm"
                style="display: none; background-color: var(--brand-primary);">
                <i class="fas fa-chevron-down me-1"></i> Load More
            </button>
        </div>
    </div>

    <!-- MODALS SECTION -->
    <div class="modal fade" id="customerModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom-0">
                    <h5 class="modal-title fw-bold" id="modalTitle" style="color: var(--sidebar-bg);"><i
                            class="fas fa-user-plus me-2 text-primary"></i> Register Customer</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <form id="customerForm" enctype="multipart/form-data">
                        <input type="hidden" id="edit_id">

                        <ul class="nav nav-tabs px-4 pt-3 bg-light" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active fw-bold" data-bs-toggle="tab" data-bs-target="#tab-personal"
                                    type="button"><i class="fas fa-user me-1"></i> Personal Info</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-bank"
                                    type="button"><i class="fas fa-university me-1"></i> Bank Details</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-nominee"
                                    type="button"><i class="fas fa-user-shield me-1"></i> Nominee Info</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-docs"
                                    type="button"><i class="fas fa-file-upload me-1"></i> Documents</button>
                            </li>
                        </ul>

                        <div class="tab-content p-4">
                            <div class="tab-pane fade show active" id="tab-personal">
                                <div class="row g-3">
                                    <div class="col-12 mb-3 pb-3 border-bottom bg-light p-3 rounded"
                                        id="old_customer_block">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="is_old_customer"
                                                name="is_old_customer" value="true">
                                            <label class="form-check-label fw-bold text-primary" for="is_old_customer">Is
                                                it an Old Customer?</label>
                                        </div>
                                        <div id="old_customer_sec" style="display:none;" class="row g-2">
                                            <div class="col-md-5">
                                                <select class="form-select fw-bold" id="old_search_company">
                                                    <option value="">-- All Companies --</option>
                                                </select>
                                            </div>
                                            <div class="col-md-7 position-relative">
                                                <input type="text" class="form-control" id="old_search_input"
                                                    list="oldCustomerList" placeholder="Search by Name/ID/Code..."
                                                    autocomplete="off">
                                                <datalist id="oldCustomerList"></datalist>
                                                <input type="hidden" name="old_customer_code" id="old_customer_code">
                                            </div>
                                        </div>
                                    </div>

                               
                            <!-- STANDARD FORM FIELDS -->
                                <div class="row g-3 mb-4 pb-3 border-bottom" id="standardFormFields">

                                    <!-- TAB-PERSONAL KE ANDAR SABSE UPAR YE DAALO -->
                                    <div class="row g-3 mb-3 pb-3 border-bottom bg-white shadow-sm rounded p-2">
                                        <div class="col-md-6">
                                            <label class="form-label text-primary small fw-bold"><i class="fas fa-id-card"></i> Aadhar Number (Enter First for Auto-Fill) <span class="text-danger">*</span></label>
                                            <input type="text" name="aadhar_number" class="form-control border-primary fw-bold" id="f_aadhar" maxlength="12" placeholder="Enter 12 Digit Aadhar Number" required>
                                        </div>
                                    </div>
                                                                        
                                                                        <!-- 1. Company Field -->
                                    <div class="col-md-3" id="wrap_company">
                                        <label class="form-label text-secondary small">Select Company <span class="text-danger">*</span></label>
                                        <select name="company_id" id="f_company" class="form-select select2-ajax" style="width: 100%;" required>
                                            <option value="">Search Company...</option>
                                        </select>
                                    </div>

                                    <!-- 2. Branch Field -->
                                    <div class="col-md-3" id="wrap_branch">
                                        <label class="form-label text-secondary small">Select Branch <span class="text-info">(Leave blank for HO)</span></label>
                                        <select name="branch_id" id="f_branch" class="form-select select2-ajax" style="width: 100%;">
                                            <option value="">Search Branch...</option>
                                        </select>
                                    </div>

                                     <!-- NAYA CUSTOMER CODE AUR ID -->
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Customer ID <span class="text-danger">*</span></label>
                                        <input type="text" name="customer_id" class="form-control fw-bold text-primary bg-light" id="f_cust_id" >
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Customer Code <span class="text-danger">*</span></label>
                                        <input type="text" name="customer_code" class="form-control fw-bold text-success bg-light" id="f_cust_code" >
                                    </div>
                                    

                                    <!-- Customer Status (Hidden by default, shown in edit) -->
                                    <div class="col-md-3 status-div" style="display: none;">
                                        <label class="form-label text-secondary small">Customer Status <span class="text-danger">*</span></label>
                                        <select class="form-select fw-bold" name="status" id="f_status">
                                            <option value="active" class="text-success">Active</option>
                                            <option value="pending" class="text-warning">Pending</option>
                                            <option value="inactive" class="text-danger">Inactive</option>
                                        </select>
                                    </div>

                                    <!-- 3. Team Head & Declaration Form -->
                                    <div class="col-md-6 position-relative">
                                        <label class="form-label text-secondary small">Team Head <span class="text-danger">*</span></label>
                                        <div class="input-group shadow-sm">
                                            <select name="team_head" id="f_team_head" class="form-select select2-ajax fw-bold border-warning" style="width: 70%;" required>
                                                <option value="">Search Team Head...</option>
                                            </select>
                                            <button type="button" class="btn btn-warning fw-bold px-3 text-dark" id="btnOpenDeclaration" disabled style="width: 30%;">
                                                <i class="fas fa-sitemap me-1"></i> Declaration Form
                                            </button>
                                        </div>
                                        <input type="hidden" name="declaration_token" id="f_declaration_token">
                                    </div>

                                    <!-- 4. Associate Member -->
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Associate Member (Optional)</label>
                                        <select name="member_id" id="f_member_id" class="form-select select2-ajax" style="width: 100%;">
                                            <option value="">Search Member...</option>
                                        </select>
                                    </div>

                                   

                                    <!-- PASSWORD & DATE -->
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Login Password <span class="text-danger">*</span></label>
                                        <input type="text" name="password" class="form-control fw-bold text-danger bg-light" id="f_password" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Registration Date <span class="text-danger">*</span></label>
                                        <input type="date" name="registration_date" class="form-control" id="f_joining" required>
                                    </div>

                                </div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Name in Full <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="customer_name" class="form-control" id="f_name"
                                            required autocomplete="off">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Father's Name</label>
                                        <input type="text" name="father_name" class="form-control" id="f_father">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Spouse's Name</label>
                                        <input type="text" name="spouse_name" class="form-control" id="f_spouse">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Mother's Name</label>
                                        <input type="text" name="mothers_name" class="form-control" id="f_mother">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Occupation</label>
                                        <input type="text" name="occupation" class="form-control" id="f_occupation">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Date of Birth</label>
                                        <input type="date" name="dob" class="form-control" id="f_dob">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small d-block">Gender</label>
                                        <div class="form-check form-check-inline mt-2">
                                            <input class="form-check-input" type="radio" name="gender" value="Male"
                                                id="gender_male">
                                            <label class="form-check-label" for="gender_male">Male</label>
                                        </div>
                                        <div class="form-check form-check-inline mt-2">
                                            <input class="form-check-input" type="radio" name="gender" value="Female"
                                                id="gender_female">
                                            <label class="form-check-label" for="gender_female">Female</label>
                                        </div>
                                        <div class="form-check form-check-inline mt-2">
                                            <input class="form-check-input" type="radio" name="gender" value="Others"
                                                id="gender_other">
                                            <label class="form-check-label" for="gender_other">Others</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small d-block">Marital Status</label>
                                        <div class="form-check form-check-inline mt-2">
                                            <input class="form-check-input marital-radio" type="radio"
                                                name="marital_status" value="Married" id="ms_married">
                                            <label class="form-check-label" for="ms_married">Married</label>
                                        </div>
                                        <div class="form-check form-check-inline mt-2">
                                            <input class="form-check-input marital-radio" type="radio"
                                                name="marital_status" value="Unmarried" id="ms_unmarried">
                                            <label class="form-check-label" for="ms_unmarried">Unmarried</label>
                                        </div>
                                    </div>

                                    <div class="col-md-4" id="wrap_anniversary" style="display: none;">
                                        <label class="form-label text-secondary small">Date of Anniversary</label>
                                        <input type="date" name="date_of_anniversary" class="form-control"
                                            id="f_anniversary">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Nationality</label>
                                        <input type="text" name="nationality" class="form-control" value="Indian"
                                            readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Contact No. (+91) <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="customer_mobile" class="form-control" id="f_mobile"
                                            maxlength="10" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Alternate Mobile No.</label>
                                        <input type="text" name="alternate_mobile" class="form-control"
                                            id="f_alt_mobile" maxlength="10">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Email ID</label>
                                        <input type="email" name="customer_email" class="form-control" id="f_email">
                                    </div>
                                    {{-- <div class="col-md-4">
                                        <label class="form-label text-secondary small">Aadhar Card No.<span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="aadhar_number" class="form-control" id="f_aadhar"
                                            maxlength="12" placeholder="XXXX XXXX XXXX" required>
                                    </div> --}}
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">PAN NO.</label>
                                        <input type="text" name="pan_number" class="form-control text-uppercase"
                                            id="f_pan" maxlength="10">
                                    </div>
                                   <!-- ================= COMMUNICATION ADDRESS ================= -->
                                <div class="col-12 mt-4">
                                    <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i class="fas fa-map-marker-alt me-1"></i> Communication Address</h6>
                                </div>
                                <div class="col-md-3"><label class="form-label text-secondary small">Ward No</label><input type="text" name="comm_ward_no" id="comm_ward_no" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">Mohalla/Village</label><input type="text" name="comm_mohalla" id="comm_mohalla" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">Panchayat/Circle</label><input type="text" name="comm_panchayat" id="comm_panchayat" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">P.O</label><input type="text" name="comm_po" id="comm_po" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">P.S.</label><input type="text" name="comm_ps" id="comm_ps" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">Block</label><input type="text" name="comm_block" id="comm_block" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">District</label><input type="text" name="comm_district" id="comm_district" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">State</label><input type="text" name="comm_state" id="comm_state" class="form-control"></div>
                                <div class="col-md-6"><label class="form-label text-secondary small">Pincode</label><input type="text" name="comm_pincode" id="comm_pincode" class="form-control" maxlength="6"></div>
                                <div class="col-md-6"><label class="form-label text-secondary small">Landmark</label><input type="text" name="comm_landmark" id="comm_landmark" class="form-control"></div>

                                <!-- ================= CORRESPONDENCE ADDRESS ================= -->
                                <div class="col-12 mt-3 mb-2 border-top pt-3">
                                    <div class="form-check">
                                        <input class="form-check-input border-primary shadow-sm" type="checkbox" id="same_as_comm">
                                        <label class="form-check-label fw-bold text-primary" for="same_as_comm">Same as Communication Address</label>
                                    </div>
                                </div>

                                <div class="col-md-3"><label class="form-label text-secondary small">Ward No</label><input type="text" name="corr_ward_no" id="corr_ward_no" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">Mohalla/Village</label><input type="text" name="corr_mohalla" id="corr_mohalla" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">Panchayat/Circle</label><input type="text" name="corr_panchayat" id="corr_panchayat" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">P.O</label><input type="text" name="corr_po" id="corr_po" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">P.S.</label><input type="text" name="corr_ps" id="corr_ps" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">Block</label><input type="text" name="corr_block" id="corr_block" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">District</label><input type="text" name="corr_district" id="corr_district" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label text-secondary small">State</label><input type="text" name="corr_state" id="corr_state" class="form-control"></div>
                                <div class="col-md-6"><label class="form-label text-secondary small">Pincode</label><input type="text" name="corr_pincode" id="corr_pincode" class="form-control" maxlength="6"></div>
                                <div class="col-md-6"><label class="form-label text-secondary small">Landmark</label><input type="text" name="corr_landmark" id="corr_landmark" class="form-control"></div>
                                </div>
                            </div>

                            <!-- BANK TAB -->
                            <div class="tab-pane fade" id="tab-bank">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Account Holder Name</label>
                                        <input type="text" name="account_name" class="form-control fw-medium"
                                            id="f_acc_name">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Bank A/c No.</label>
                                        <input type="text" name="account_no" class="form-control fw-medium"
                                            id="f_acc_no">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Select Account Type</label>
                                        <select class="form-select" name="account_type" id="f_acc_type">
                                            <option value="">-- Select Account Type --</option>
                                            <option value="saving">Saving Account</option>
                                            <option value="current">Current Account</option>
                                            <option value="cc">Cash Credit Account</option>
                                            <option value="od">Over Draft Account</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Bank Name</label>
                                        <input type="text" name="bank_name" class="form-control fw-medium"
                                            id="f_bank_name">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Branch Name</label>
                                        <input type="text" name="branch" class="form-control fw-medium"
                                            id="f_bank_branch">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">IFSC Code</label>
                                        <input type="text" name="ifsc_code"
                                            class="form-control fw-medium text-uppercase" id="f_ifsc">
                                    </div>
                                </div>
                            </div>

                            <!-- NOMINEE TAB -->
                            <div class="tab-pane fade" id="tab-nominee">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Nominee Name</label>
                                        <input type="text" name="nominee_name" class="form-control" id="f_nom_name">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Relation</label>
                                        <input type="text" name="nominee_relation" class="form-control"
                                            id="f_nom_relation" placeholder="e.g. Father, Wife">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">S/o, D/o, W/o</label>
                                        <input type="text" name="nominee_so_do_wo" class="form-control"
                                            id="f_nom_sodowo">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Date of Birth</label>
                                        <input type="date" name="nominee_dob" class="form-control" id="f_nom_dob">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Nominee Mobile No</label>
                                        <input type="text" name="nominee_mobile" class="form-control"
                                            id="f_nom_mobile" maxlength="10">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Alternate Mobile No</label>
                                        <input type="text" name="nominee_alternate_mobile" class="form-control"
                                            id="f_nom_alt_mobile" maxlength="10">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Nominee Email Id</label>
                                        <input type="email" name="nominee_email" class="form-control"
                                            id="f_nom_email">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Nominee Aadhar</label>
                                        <input type="text" name="nominee_aadhar" class="form-control"
                                            id="f_nom_aadhar" maxlength="12">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Nominee PAN</label>
                                        <input type="text" name="nominee_pan" class="form-control text-uppercase"
                                            id="f_nom_pan" maxlength="10">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Nominee Address</label>
                                        <input type="text" name="nominee_address" class="form-control"
                                            id="f_nom_address">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Nominee PIN Code</label>
                                        <input type="text" name="nominee_pincode" class="form-control"
                                            id="f_nom_pincode" maxlength="6">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Nominee State</label>
                                        <input type="text" name="nominee_state" class="form-control"
                                            id="f_nom_state">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Nominee District</label>
                                        <input type="text" name="nominee_district" class="form-control"
                                            id="f_nom_district">
                                    </div>
                                </div>
                            </div>

                            <!-- DOCUMENTS TAB -->
                            <div class="tab-pane fade" id="tab-docs">
                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                        class="fas fa-user-circle me-1"></i> Customer Documents</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Upload Aadhar
                                            Card (.pdf)</label><input type="file" name="aadharcard"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Upload PAN Card
                                            (.pdf)</label><input type="file" name="pancard"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Upload Bank
                                            Passbook (.pdf)</label><input type="file" name="bank_passbook_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Upload Driving
                                            License (.pdf)</label><input type="file" name="drivinglicense"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Upload Passport
                                            (.pdf)</label><input type="file" name="passport"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Passport Size
                                            Photo (Image)</label><input type="file" name="passport_photo"
                                            class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">10th Marksheet
                                            (.pdf)</label><input type="file" name="tenthmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">12th Marksheet
                                            (.pdf)</label><input type="file" name="twelvethmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Graduation
                                            Certificate (.pdf)</label><input type="file" name="graduationcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PG Certificate
                                            (.pdf)</label><input type="file" name="pgcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Other Documents
                                            (.pdf)</label><input type="file" name="otherdoc"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                </div>

                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                        class="fas fa-user-shield me-1"></i> Nominee Documents</h6>
                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Aadhar
                                            Card (.pdf)</label><input type="file" name="nom_aadharcard"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee PAN Card
                                            (.pdf)</label><input type="file" name="nom_pancard"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Bank
                                            Passbook (.pdf)</label><input type="file" name="nom_bankpassbook"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Driving
                                            License (.pdf)</label><input type="file" name="nom_drivinglicense"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Passport
                                            (.pdf)</label><input type="file" name="nom_passport"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Passport
                                            Photo (Img)</label><input type="file" name="nom_passport_photo"
                                            class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee 10th
                                            Marksheet (.pdf)</label><input type="file" name="nom_tenthmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee 12th
                                            Marksheet (.pdf)</label><input type="file" name="nom_twelvethmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                            Graduation Cert (.pdf)</label><input type="file"
                                            name="nom_graduationcertificate" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee PG
                                            Certificate (.pdf)</label><input type="file" name="nom_pgcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Other
                                            Docs (.pdf)</label><input type="file" name="nom_otherdoc"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer bg-light border-top-0">
                            <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn text-white px-5 shadow-sm fw-medium"
                                style="background-color: var(--brand-primary);" id="saveBtn">Save Customer
                                Details</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

   <!-- MODERN VIEW MODAL -->
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header text-white border-bottom-0 rounded-top-4" style="background: linear-gradient(135deg, #1e3a8a, #3b82f6);">
                <h5 class="modal-title fw-bold"><i class="fas fa-id-card-alt me-2"></i> Customer Profile Overview</h5>
                <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" style="background-color: #f8fafc;">

                <!-- Top Cards: Credentials & Branch -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6 secure-view-element">
                        <div class="card h-100 border-0 shadow-sm rounded-3 border-start border-4 border-primary">
                            <div class="card-body p-3">
                                <h6 class="fw-bold text-primary mb-3"><i class="fas fa-key me-1"></i> Login Credentials</h6>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted small fw-semibold">Customer ID</span>
                                    <span id="v_cust_id" class="fw-bold text-dark"></span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small fw-semibold">Password</span>
                                    <span id="v_password" class="fw-bold text-danger"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 secure-view-element">
                        <div class="card h-100 border-0 shadow-sm rounded-3 border-start border-4 border-info">
                            <div class="card-body p-3">
                                <h6 class="fw-bold text-info mb-3"><i class="fas fa-building me-1"></i> Branch Details</h6>
                                <div class="d-flex flex-column">
                                    <span class="text-muted small fw-semibold mb-1">Assigned Branch & Company</span>
                                    <span id="v_branch" class="fw-bold text-dark" style="font-size:14px;"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Personal Information -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-secondary mb-0"><i class="fas fa-user-circle me-2"></i>Personal Information</h6>
                    </div>
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-sm-6 col-md-4 mb-3">
                                <label class="text-muted small fw-semibold mb-1">Full Name</label>
                                <h6 class="fw-bold text-dark mb-0" id="v_name"></h6>
                            </div>
                            <div class="col-sm-6 col-md-4 mb-3 secure-view-element">
                                <label class="text-muted small fw-semibold mb-1">Mobile Number</label>
                                <h6 class="fw-bold text-dark mb-0" id="v_mobile"></h6>
                            </div>
                            <div class="col-sm-6 col-md-4 mb-3 secure-view-element">
                                <label class="text-muted small fw-semibold mb-1">Email ID</label>
                                <h6 class="fw-bold text-dark mb-0" id="v_email"></h6>
                            </div>
                            <div class="col-sm-6 col-md-4 mb-3">
                                <label class="text-muted small fw-semibold mb-1">Aadhar No.</label>
                                <h6 class="fw-bold text-dark mb-0" id="v_aadhar"></h6>
                            </div>
                            <div class="col-sm-6 col-md-4 mb-3">
                                <label class="text-muted small fw-semibold mb-1">PAN No.</label>
                                <h6 class="fw-bold text-dark mb-0 text-uppercase" id="v_pan"></h6>
                            </div>
                            <div class="col-sm-6 col-md-4 mb-3">
                                <label class="text-muted small fw-semibold mb-1">Registration Date</label>
                                <h6 class="fw-bold text-dark mb-0" id="v_joining"></h6>
                            </div>
                            <div class="col-sm-6 col-md-4 mb-3">
                                <label class="text-muted small fw-semibold mb-1">Father's Name</label>
                                <h6 class="fw-bold text-dark mb-0" id="v_father"></h6>
                            </div>
                            <div class="col-sm-6 col-md-4 mb-3">
                                <label class="text-muted small fw-semibold mb-1">Marital Status</label>
                                <h6 class="fw-bold text-dark mb-0" id="v_marital"></h6>
                            </div>
                            <!-- SPOUSE WALA SECTION (Isko JS se handle karenge) -->
                            <div class="col-sm-6 col-md-4 mb-3" id="view_spouse_wrap">
                                <label class="text-muted small fw-semibold mb-1">Spouse's Name</label>
                                <h6 class="fw-bold text-dark mb-0" id="v_spouse"></h6>
                            </div>
                            <div class="col-sm-6 col-md-4 mb-3" id="view_anniversary_wrap" style="display:none;">
                                <label class="text-muted small fw-semibold mb-1">Date of Anniversary</label>
                                <h6 class="fw-bold text-dark mb-0" id="v_anniversary"></h6>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Nominee Information -->
                <div class="card border-0 shadow-sm rounded-3 secure-view-element">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-secondary mb-0"><i class="fas fa-user-shield me-2"></i>Nominee Basic Info</h6>
                    </div>
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-sm-12 col-md-4 mb-3 mb-md-0">
                                <label class="text-muted small fw-semibold mb-1">Nominee Name</label>
                                <h6 class="fw-bold text-dark mb-0" id="v_nom_name"></h6>
                            </div>
                            <div class="col-sm-6 col-md-4 mb-3 mb-md-0">
                                <label class="text-muted small fw-semibold mb-1">Relation</label>
                                <h6 class="fw-bold text-dark mb-0" id="v_nom_relation"></h6>
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <label class="text-muted small fw-semibold mb-1">Nominee Mobile</label>
                                <h6 class="fw-bold text-dark mb-0" id="v_nom_mobile"></h6>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <div class="modal-footer border-top-0 bg-white rounded-bottom-4">
                <button type="button" class="btn btn-secondary px-4 fw-bold rounded-pill shadow-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

    <!-- RESPONSE MODAL -->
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

<!-- 🔥 DECLARATION FORM MODAL 🔥 -->
    <div class="modal fade" id="declarationModal" tabindex="-1" style="z-index: 1060;">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-warning text-dark border-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-sitemap me-2"></i> Commission Declaration Form</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light">
                    <div class="table-responsive">
                        <table class="table table-bordered bg-white shadow-sm" id="declarationTable">
                            <thead class="bg-dark text-white">
                                <tr>
                                    <th style="width: 25%;">Select Downline Member</th>
                                    <th style="width: 20%;">Designation From</th>
                                    <th style="width: 20%;">Designation To</th>
                                    <th style="width: 20%;">Commission Type</th>
                                    <th style="width: 15%; text-align: center;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="declarationBody">
                                <!-- Rows dynamically JS se aayengi -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top-0 d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 fw-bold rounded-pill" data-bs-dismiss="modal" id="skipDeclarationBtn">Skip For Now</button>
                    <button type="button" class="btn btn-success px-5 fw-bold shadow-sm rounded-pill" id="saveDeclarationBtn">Save Declaration Form</button>
                </div>
            </div>
        </div>
    </div>


@endsection

@push('scripts')
    <script>
        window.userPerms = {!! json_encode($perms) !!};
        window.userGodMode = {{ $isGod ? 'true' : 'false' }};
        window.userContext = {!! json_encode($globalContext) !!};

        // 🔥 CRITICAL: SLUG FOR CUSTOMER (DAILY) PAGE 🔥
        window.moduleBase = 'customer';
       window.canExport = {{ $canExport ? 'true' : 'false' }};
        window.canPrint = {{ $canPrint ? 'true' : 'false' }}; // 🔥 NAYA
    </script>

    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

    <script>
        $(document).ready(function() {
            const apiToken = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') ||
                localStorage.getItem('member_token');
            let mode = 'add';
            let branchMap = {};
            let companyMap = {};
            let memberMap = {};

            let currentMobileLimit = 20;

            let permsArray = window.userPerms || [];
            let isGod = window.userGodMode === true || window.userGodMode === 'true' || (window.userContext &&
                window.userContext.is_god);

            let hasDirectAdd = isGod || permsArray.includes('customer_add_direct') || permsArray.includes(
                'customer_add');
            let hasRequestAdd = permsArray.includes('customer_add_request');

            if (!hasDirectAdd && hasRequestAdd) {
                $('#addCustomerBtn').html('<i class="fas fa-paper-plane me-1"></i> Request Customer Register');
            }
            if (isGod) {
                $('.secured-item').css('visibility', 'visible');
            }


            // 🔥 NAYA: JS function jo LocalStorage se aane wale auth ko check karega
            window.applyPrintExportPermissions = function() {
                let p = window.userPerms || [];
                let isG = window.userGodMode === true || window.userGodMode === 'true' || (window.userContext && window.userContext.is_god);
                
                let hasExport = isG || p.includes(window.moduleBase + '_export') || p.includes('export');
                let hasPrint = isG || p.includes(window.moduleBase + '_print') || p.includes('print');
                
                if(hasExport) $('#customExcelBtn').show();
                if(hasPrint) $('#customPrintBtn').show();
            };

    $(document).ajaxSuccess(function(event, xhr, settings) {
                if (settings.url.indexOf('/auth/me') !== -1) {
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();
                    if (typeof table !== 'undefined') table.draw(false);

                    let user = xhr.responseJSON?.data || xhr.responseJSON?.user || xhr.responseJSON;
                    if (user) {
                        // 🔥 THE REAL FIX: PHP se aaye hue purane Context ko zinda rakhna hai
                        let existingCtx = window.userContext || {};
                        
                        let profId = user.member_id || user.id || existingCtx.profile_id || '';
                        
                        // Check: Agar purane context me member tha YA ID me "-M/" aata hai, toh Member hi maano
                        let isMem = existingCtx.is_member === true || (typeof profId === 'string' && profId.includes('-M/'));
                        let rLevel = existingCtx.role_level || (isMem ? 'member' : 'employee');

                        window.userContext = {
                            company_id: user.company_id || existingCtx.company_id || null,
                            branch_id: user.branch_id || existingCtx.branch_id || null,
                            profile_id: profId,
                            name: user.employee_name || user.member_name || user.full_name || user.name || existingCtx.name,
                            is_member: isMem, 
                            role_level: rLevel,
                            is_god: user.is_god || existingCtx.is_god || false
                        };
                        
                        //console.log("--- DEBUG: Updated Context ---", window.userContext);
                    }

                    // Naya updated context banne ke baad Auto Lock chalega
                   applyAutoLockUI();
                    
                    // 🔥 YAHAN CALL KAREIN 🔥
                    window.applyPrintExportPermissions();

                    let p = window.userPerms || [];
                    let isG = window.userGodMode === true || window.userGodMode === 'true' || (window.userContext && window.userContext.is_god);
                    let hasDirect = isG || p.includes('customer_add_direct') || p.includes('customer_add');
                    let hasReq = p.includes('customer_add_request');
                    if (!hasDirect && hasReq) $('#addCustomerBtn').html('<i class="fas fa-paper-plane me-1"></i> Request Customer Register');

                    let hasBookingPerm = isG || p.includes('bookings_add_direct') || p.includes('bookings_add_request');
                    if (hasBookingPerm) {
                        $('#newBookingBtn').show();
                    } else {
                        $('#newBookingBtn').hide();
                    }
                }
            });


            $(document).on('change', '.marital-radio', function() {
                if ($(this).val() === 'Married') $('#wrap_anniversary').slideDown();
                else {
                    $('#wrap_anniversary').slideUp();
                    $('#f_anniversary').val('');
                }
            });

            let isDir = window.userContext && (window.userContext.is_director || window.userContext.role_level ===
                'director');
            let showSecureData = isGod || isDir;

            function applyScopeUI() {
                $('#wrap_company, #wrap_branch').show();
                let isDir = window.userContext && (window.userContext.is_director || window.userContext
                    .role_level === 'director');
                let isGodMode = window.userGodMode === true || window.userGodMode === 'true' || (window
                    .userContext && window.userContext.is_god);
                let showSecureData = isGodMode || isDir;

                if (!showSecureData) {
                    $('.secure-view-element').hide();
                }
            }

         function applyAutoLockUI() {
                //console.log("--- DEBUG: applyAutoLockUI Called ---");
                let isGodMode = window.userGodMode === true || window.userGodMode === 'true' || (window.userContext && window.userContext.is_god);
                let ctx = window.userContext || {};
                let isMember = ctx.is_member === true || ctx.role_level === 'member';

                //console.log("User Context:", ctx);

                // Sabko pehle unlock aur clear karo
                $('#f_company, #f_branch, #member_search_input').css('pointer-events', 'auto').removeClass('bg-light').prop('readonly', false);
                
                // Agar Employee hai to uski search khali karo
                if (!isMember) {
                    $('#member_search_input').val(''); 
                    $('#f_member_id').val('');
                }

                if (isGodMode) {
                    //console.log("DEBUG: God Mode active, skipping locks");
                    return; 
                }

                let compId = ctx.company_id ? parseInt(ctx.company_id) : null;
                let branchId = ctx.branch_id ? parseInt(ctx.branch_id) : null;
                //console.log("DEBUG: CompID:", compId, "| BranchID:", branchId);

                // 🔥 FIX: Company ko Map se dhoondh kar bharo
                if (compId && Object.keys(companyMap).length > 0) {
                    let cName = Object.keys(companyMap).find(key => companyMap[key] == compId);
                    if (cName) {
                        //console.log("DEBUG: Found Company Name:", cName);
                        $('#f_company').val(cName);
                        $('#hidden_company_id').val(compId);
                    }
                }

                // 🔥 FIX: Branch null ya 0 aayi toh "Head Office" set kardo
                if (!branchId || branchId === 0) {
                    $('#f_branch').val('Head Office');
                    $('#branch_id_hidden').val('');
                } else if (Object.keys(branchMap).length > 0) {
                    let bName = Object.keys(branchMap).find(key => branchMap[key] == branchId);
                    if(bName) {
                        $('#f_branch').val(bName);
                        $('#branch_id_hidden').val(branchId);
                    }
                }

              if (isMember) {
                    // 1. Sabse pehle dono fields (Team Head aur Associate) ko completely lock kar do
                    $('#f_company, #f_branch, #member_search_input, #team_head_search_input').css('pointer-events', 'none').addClass('bg-light').prop('readonly', true);

                    // 2. 🔥 Upline API Call: Check karega ki login member khud Team Head hai ya Associate
                    $.get({
                        url: `/api/v1/declarations/get-upline-team-head?member_id=${ctx.profile_id}`,
                        headers: { 'Authorization': 'Bearer ' + apiToken },
                        success: function(res) {
                            if (res.status === 'success') {
                                let th = res.data;
                                let memberNameDisp = ctx.name ? `${ctx.name} (${ctx.profile_id})` : ctx.profile_id;
                                let thDisp = `${th.member_name} (${th.member_id}) - ${th.company_name}`;

                                // CONDITION 1: Agar login member khud Marketing Director ya usse upar ka hai (Team Head)
                                if (th.member_id === ctx.profile_id) {
                                    // Team Head me usko khud ko lock kar do
                                    $('#team_head_search_input').val(thDisp);
                                    $('#f_team_head').val(th.member_id);
                                    
                                    // Associate Member wale box ko UNLOCK kar do aur khali kar do, taaki wo apni downline search kar sake
                                    $('#member_search_input').css('pointer-events', 'auto').removeClass('bg-light').prop('readonly', false).val('');
                                    $('#f_member_id').val('');
                                } 
                                // CONDITION 2: Agar login member Marketing Director se niche ka hai (Associate)
                                else {
                                    // Associate me usko khud ko lock kar do
                                    $('#member_search_input').val(memberNameDisp);
                                    $('#f_member_id').val(ctx.profile_id);
                                    
                                    // Team Head me uske senior (Marketing Director) ko lock kar do
                                    $('#team_head_search_input').val(thDisp);
                                    $('#f_team_head').val(th.member_id);
                                }
                                
                                // Form data load hone ke baad declaration button on kar do
                                $('#btnOpenDeclaration').prop('disabled', false).removeClass('btn-secondary').addClass('btn-warning');
                            }
                        }
                    });
                    return; 
                }

                // Employee ke case me sirf Company aur Branch Lock hoga
                $('#f_company, #f_branch').css('pointer-events', 'none').addClass('bg-light').prop('readonly', true);
            }

            window.showMessage = function(message, type = 'success') {
                let modal = $('#responseModal');
                let header = modal.find('.modal-header');
                let title = $('#responseModalTitle');
                let icon = $('#responseModalIcon');
                let btn = $('#responseModalBtn');
                let closeBtn = modal.find('.btn-close');

                header.removeClass('bg-success bg-danger text-white');
                icon.removeClass('fa-check-circle text-success fa-times-circle text-danger');
                btn.removeClass('btn-success btn-danger');
                closeBtn.removeClass('btn-close-white');

                if (type === 'error') {
                    title.text('Error Occurred!');
                    header.addClass('bg-danger text-white');
                    icon.addClass('fas fa-times-circle text-danger');
                    btn.addClass('btn-danger');
                    closeBtn.addClass('btn-close-white');
                } else {
                    title.text('Success!');
                    header.addClass('bg-success text-white');
                    icon.addClass('fas fa-check-circle text-success');
                    btn.addClass('btn-success');
                    closeBtn.addClass('btn-close-white');
                }

                $('#responseModalMessage').text(message);
                modal.modal('show');
            };

    //         function loadCompanies() {
    //             $.ajax({
    //                 url: '/api/v1/get-active-companies',
    //                 type: 'GET',
    //                 headers: {
    //                     'Authorization': 'Bearer ' + apiToken
    //                 },
    //                 success: function(res) {
    //                     let opts = '';
    //                     companyMap = {};
    //                     res.data.forEach(c => {
    //                         opts += `<option value="${c.company_name}">`;
    //                         companyMap[c.company_name] = c.id;
    //                     });
    //                     $('#companyList').html(opts);
    //                     applyAutoLockUI();
    //                 }
    //             });
    //         }
    //         loadCompanies();

    //         function validateBranchField() {
    //             let val = $('#f_branch').val().trim();
    //             let errorSpan = $('#branch_error');
    //             let hiddenId = $('#branch_id_hidden');

    //             if (val === '') {
    //                 hiddenId.val('');
    //                 errorSpan.hide().text('');
    //                 document.getElementById('f_branch').setCustomValidity('');
    //             } else if (branchMap[val]) {
    //                 hiddenId.val(branchMap[val]);
    //                 errorSpan.hide().text('');
    //                 document.getElementById('f_branch').setCustomValidity('');
    //             } else {
    //                 let isTyping = false;
    //                 for (let key in branchMap) {
    //                     if (key.toLowerCase().includes(val.toLowerCase())) {
    //                         isTyping = true;
    //                         break;
    //                     }
    //                 }
    //                 if (isTyping) {
    //                     hiddenId.val('');
    //                     errorSpan.hide().text('');
    //                     document.getElementById('f_branch').setCustomValidity('Incomplete branch name');
    //                 } else {
    //                     hiddenId.val('');
    //                     errorSpan.text('❌ This branch does not belong to the selected company!').show();
    //                     document.getElementById('f_branch').setCustomValidity('Invalid branch');
    //                 }
    //             }
    //         }

    //  $('#f_company').on('change blur', function() {
    //             let val = $(this).val();
    //             //console.log("--- DEBUG: Company Field Changed to:", val, "---");
                
    //             if (companyMap[val]) {
    //                 let cId = companyMap[val];
    //                 $('#hidden_company_id').val(cId);
                    
    //                 let ctx = window.userContext || {};
    //                 let isMember = ctx.is_member === true || ctx.role_level === 'member';
                    
    //                 if (!isMember) {
    //                     $('#member_search_input').val('');
    //                     $('#f_member_id').val('');
    //                     $('#memberListOptions').empty();
    //                 }

    //                 // 🔥 CRITICAL FIX: Explicitly company id pass karke ID fetch karein
    //                 if (mode === 'add') {
    //                     //console.log("DEBUG: Fetching new ID for Company:", cId);
    //                     $.ajax({
    //                         url: `/api/v1/customers/generate-id?company_id=${cId}`,
    //                         type: 'GET',
    //                         headers: { 'Authorization': 'Bearer ' + apiToken },
    //                         success: function(res) {
    //                             if (res && res.customer_id) {
    //                                 //console.log("DEBUG: New ID Generated:", res.customer_id);
    //                                 $('#f_cust_id').val(res.customer_id);
    //                             }
    //                         }
    //                     });
    //                 }

    //                 $.ajax({
    //                     url: '/api/v1/branches?company_id=' + cId,
    //                     type: 'GET',
    //                     headers: { 'Authorization': 'Bearer ' + apiToken },
    //                     success: function(res) {
    //                         //console.log("DEBUG: Branches Fetched for Company", res.data);
    //                         let bOpts = '<option value="Head Office">';
    //                         branchMap = { "Head Office": "" };

    //                         // Agar userContext me company nahi mili, toh API result se fallback karo
    //                         if(res.data && res.data.length > 0 && res.data[0].company && $('#f_company').val() === '') {
    //                             $('#f_company').val(res.data[0].company.company_name);
    //                         }

    //                         res.data.forEach(b => {
    //                             bOpts += `<option value="${b.branch_name}">`;
    //                             branchMap[b.branch_name] = b.id;
    //                         });
    //                         $('#branchList').html(bOpts);
    //                         validateBranchField();
                            
    //                         // Wapas branch set karna zaroori hai
    //                         let isGodMode = window.userGodMode === true || window.userGodMode === 'true' || (ctx && ctx.is_god);
    //                         if (mode === 'add' && !isGodMode) {
    //                             if (ctx.branch_id && ctx.branch_id !== 0) {
    //                                 let branchDisp = Object.keys(branchMap).find(key => branchMap[key] == ctx.branch_id);
    //                                 if (branchDisp) {
    //                                     $('#f_branch').val(branchDisp);
    //                                     $('#branch_id_hidden').val(ctx.branch_id);
    //                                 }
    //                             } else {
    //                                 $('#f_branch').val('Head Office');
    //                                 $('#branch_id_hidden').val('');
    //                             }
    //                         }
    //                     }
    //                 });
    //             }
    //         });


    //         $('#f_branch').on('input change blur', function() {
    //             validateBranchField();
    //         });

// 🔥 1. COMPANY SELECT2
$('#f_company').select2({
    ajax: {
        url: '/api/v1/members/search-companies', dataType: 'json', delay: 250,
        data: function(params) { return { q: params.term || '' }; },
        processResults: function(data) {
            return { results: $.map(data.data, function(item) { return { text: item.company_name, id: item.id }; }) };
        }
    },
    minimumInputLength: 0, dropdownParent: $('#customerModal')
}).on('select2:select', function(e) {
    let selectedCompId = e.params.data.id;
    $('#hidden_company_id').val(selectedCompId);
    
    $('#f_branch').empty().trigger('change');
    $('#f_team_head').empty().trigger('change');
    $('#f_member_id').empty().trigger('change');
    $('#team_head_search_input').val('');
    
    // 🔥 FIX: 'true' pass kiya taaki edit mode me bhi ID properly badal jaye
    fetchNewID(selectedCompId);
});

// 🔥 2. BRANCH SELECT2 (Company ke based par)
$('#f_branch').select2({
    ajax: {
        url: '/api/v1/members/search-branches', dataType: 'json', delay: 250,
        data: function(params) { return { q: params.term || '', company_id: $('#f_company').val() }; },
        processResults: function(data) {
            let results = $.map(data.data, function(item) { return { text: item.branch_name, id: item.id }; });
            let compId = $('#f_company').val();
            // 'HO_' + compId ki jagah sirf blank string '' bhejenge
if(compId) results.unshift({ id: '', text: 'Head Office' });
            return { results: results };
        }
    },
    minimumInputLength: 0, dropdownParent: $('#customerModal')
});


// 🔥 3. TEAM HEAD SELECT2 (Company aur Branch ke based par)
$('#f_team_head').select2({
    ajax: {
        url: '/api/v1/declarations/search-team-heads', dataType: 'json', delay: 250,
        data: function(params) { 
            let ctx = window.userContext || {};
            return { 
                q: params.term || '', 
                company_id: $('#f_company').val(),
                branch_id: $('#f_branch').val(), 
                role_level: ctx.role_level || (ctx.is_member ? 'member' : 'employee'),
                profile_id: ctx.profile_id || ''
            }; 
        },
        processResults: function(data) {
            return { results: $.map(data.data, function(item) { 
                return { text: item.member_name + ' (' + item.member_id + ')', id: item.member_id }; 
            }) };
        }
    },
    minimumInputLength: 0, dropdownParent: $('#customerModal')
}).on('change', function() {
    if ($(this).val()) {
        $('#btnOpenDeclaration').prop('disabled', false).removeClass('btn-secondary').addClass('btn-warning');
        $('#team_head_search_input').val($(this).find('option:selected').text());
    } else {
        $('#btnOpenDeclaration').prop('disabled', true).removeClass('btn-warning').addClass('btn-secondary');
        $('#team_head_search_input').val('');
    }
});

// 🔥 4. ASSOCIATE MEMBER SELECT2 (Team Head ke downline me)
$('#f_member_id').select2({
    ajax: {
        url: '/api/v1/declarations/search-associate', dataType: 'json', delay: 250,
        data: function(params) { 
            return { 
                q: params.term || '', 
                company_id: $('#f_company').val(),
                team_head_id: $('#f_team_head').val()
            }; 
        },
        processResults: function(data) {
            return { results: $.map(data.data, function(item) { 
                let compName = item.company ? item.company.company_name : 'N/A';
                return { text: item.member_name + ' (' + item.member_id + ') - ' + compName, id: item.member_id }; 
            }) };
        }
    },
    minimumInputLength: 0, dropdownParent: $('#customerModal')
}).on('change', function() {
    $('#member_search_input').val($(this).find('option:selected').text());
});

           let dtButtons = [];

          // 🔥 UPDATE: Excel Config Fix (Merge Text & Sorting Issue)
            dtButtons.push({
                extend: 'excelHtml5',
                className: 'd-none my-custom-excel-btn', 
                title: 'Customer Data',
                exportOptions: {
                    // Export Indices: 0(SL No), 3(Name), 1(Cust ID), 7(Code), 8(Team Head), 9(Associate), 5(Status)
                    columns: [0, 3, 1, 7, 8, 9, 5], 
                    format: {
                        body: function(data, row, column, node) {
                            let temp = document.createElement('div');
                            temp.innerHTML = data;
                            
                            // 🔥 FIX 1: Cust ID column se sirf original ID extract karna (Code drop kar dena)
                            // Humare HTML me Cust ID 'span.text-primary' ke andar hai
                            let primarySpan = temp.querySelector('span.text-primary');
                            if (primarySpan) {
                                return primarySpan.innerText || primarySpan.textContent;
                            }
                            
                            return temp.textContent || temp.innerText || '';
                        }
                    }
                },
                customizeData: function(data) {
                    // 🔥 FIX 2: Excel generate hone se theek pehle Customer Code ke hisaab se ASCENDING sort karna
                    // 'data.body' me export hone wale rows hain. Index 3 par 'Cust Code' hai.
                    data.body.sort((a, b) => {
                        let codeA = a[3] || ''; 
                        let codeB = b[3] || '';
                        // numeric: true ensures natural sorting like 1, 2, 3.. 10 (instead of 1, 10, 2)
                        return codeA.localeCompare(codeB, undefined, { numeric: true, sensitivity: 'base' });
                    });
                    
                    // 🔥 FIX 3: Sort hone ke baad Sl No. (Index 0) ko theek se 1, 2, 3.. re-assign karna
                    data.body.forEach((row, index) => {
                        row[0] = index + 1;
                    });
                },
                action: function(e, dt, button, config) {
                    let self = this; 
                    let oldLength = dt.page.len();
                    
                    // Server se saara data laane ke liye pagination off
                    dt.page.len(-1).draw();
                    
                    dt.one('draw', function() {
                        $.fn.dataTable.ext.buttons.excelHtml5.action.call(self, e, dt, button, config);
                        
                        // Download ke baad wapas normal pagination set karein
                        dt.page.len(oldLength).draw();
                    });
                }
            });
$('#customExcelBtn').click(function() {
                // 🔥 NAYA: Custom class ke zariye excel download trigger karega
                table.button('.my-custom-excel-btn').trigger();
            });

            // 🔥 DATATABLES INITIALIZATION 🔥
            let table = $('#customerTable').DataTable({
                 language: {
        infoFiltered: ""
    },
                processing: true,
                serverSide: true,
                pageLength: currentMobileLimit,
                lengthMenu: [
                    [20, 50, 100, -1],
                    [20, 50, 100, "All"]
                ],
                ajax: {
                    url: '/api/v1/customers',
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    }
                },
                dom: '<"row mb-3 align-items-center"<"col-sm-6"B><"col-sm-6 text-md-end"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>',
                buttons: dtButtons,
                columns: [{
                        data: 'id',
                        orderable: false,
                        render: d =>
                            `<input type="checkbox" class="form-check-input row-checkbox" value="${d}">`
                    },
                    {
                        data: 'customer_id',
                        render: (d, t, r) =>
                            `<span class="fw-bold text-primary">${d}</span><br><small class="text-muted">Code: ${r.customer_code||''}</small>`
                    },
                    {
                        data: 'branch_id',
                        visible: showSecureData,
                        render: function(d, t, r) {
                            let branchName = r.branch ? r.branch.branch_name : 'Head Office';
                        // Ab sidha actual company ka naam aayega
let compName = (r.branch && r.branch.company) ? r.branch.company.company_name : (r.company ? r.company.company_name : 'N/A');
                            return `<span class="fw-bold text-dark">${branchName}</span><br><small class="text-muted">${compName}</small>`;
                        }
                    },
                    {
                        data: 'customer_name'
                    },
                    {
                        data: 'customer_mobile',
                        visible: showSecureData
                    },
                    {
                        data: 'status',
                        render: function(d, t, r) {
                            if (r.deleted_at)
                            return `<span class="badge bg-danger"><i class="fas fa-trash"></i> Deleted</span>`;
                            let badgeClass = d === 'active' ? 'bg-success' : (d === 'pending' ?
                                'bg-warning text-dark' : 'bg-danger');
                            return `<span class="badge ${badgeClass}">${d.toUpperCase()}</span>`;
                        }
                    },
                    {
                                                data: 'created_by',
                                                visible: showSecureData,
                                                render: d => d || '-'
                                            },
                                           // 🔥 NAYA: Hidden Columns Data For Excel & Print
                                            {
                                                data: 'customer_code',
                                                visible: false,
                                                render: d => d || '-'
                                            },
                                           {
                                                data: 'team_head',
                                                visible: false,
                                                render: function(d, t, r) {
                                                    let name = r.team_head_member ? r.team_head_member.member_name : '';
                                                    let id = d || '';
                                                    if (name && id) return `${name} (${id})`;
                                                    return name || id || '-';
                                                }
                                            },
                                            {
                                                data: 'member_id',
                                                visible: false,
                                                render: function(d, t, r) {
                                                    // 🔥 NAYA: associate_member relation se naam nikalega
                                                    let name = r.associate_member ? r.associate_member.member_name : '';
                                                    let id = d || '';
                                                    if (name && id) return `${name} (${id})`;
                                                    return name || id || '-';
                                                }
                                            },
                                            // 🔥 END NAYA
                                            {
                                                data: 'id',
                                                orderable: false,
                        className: 'text-end text-nowrap',
                        render: function(d, t, r) {
                            let btns = '';
                            let p = window.userPerms || [];
                            let godMode = window.userGodMode === true || window.userGodMode ===
                                'true' || (window.userContext && window.userContext.is_god);

                            let hasView = godMode || p.includes(window.moduleBase + '_view');
                            let hasEdit = godMode || p.includes(window.moduleBase + '_edit');
                            let hasDelete = godMode || p.includes(window.moduleBase + '_delete');
                            let hasRestore = godMode || p.includes(window.moduleBase + '_restore');
                            let hasAppr = godMode || p.includes(window.moduleBase + '_appr');
                            let hasRej = godMode || p.includes(window.moduleBase + '_rej');

                            if (r.deleted_at) {
                                if (hasRestore) {
                                    btns +=
                                        `<button type="button" class="btn btn-sm btn-light text-success restore-btn" data-id="${d}" title="Restore"><i class="fas fa-trash-restore"></i></button>`;
                                }
                            } else {
                                if (hasView) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-info view-btn" data-id="${d}" title="View"><i class="fas fa-eye"></i></button>`;
                                if (hasAppr) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-success" onclick="updateStatus(${d}, 'approve')" title="Approve"><i class="fas fa-check-circle"></i></button>`;
                                if (hasRej) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-warning" onclick="updateStatus(${d}, 'reject')" title="Reject"><i class="fas fa-times-circle"></i></button>`;
                                if (hasEdit) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-primary edit-btn" data-id="${d}" title="Edit"><i class="fas fa-edit"></i></button>`;
                                if (hasDelete) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-danger delete-btn" data-id="${d}" title="Delete"><i class="fas fa-trash-alt"></i></button>`;
                            }
                            return `<div class="d-flex justify-content-end gap-1">${btns}</div>`;
                        }
                    }
                ]
            });

            // 🔥 MOBILE CARDS 🔥
            function renderMobileCards(data) {
                let html = '';
                if (!data || data.length === 0) {
                    html =
                        '<div class="text-center p-3 text-muted border rounded bg-light">No customers found.</div>';
                } else {
                    let p = window.userPerms || [];
                    let godMode = window.userGodMode === true || window.userGodMode === 'true' || (window
                        .userContext && window.userContext.is_god);

                    let hasView = godMode || p.includes(window.moduleBase + '_view');
                    let hasEdit = godMode || p.includes(window.moduleBase + '_edit');
                    let hasDelete = godMode || p.includes(window.moduleBase + '_delete');
                    let hasRestore = godMode || p.includes(window.moduleBase + '_restore');

                    data.forEach(d => {
                        let compName = (d.branch && d.branch.company) ? d.branch.company.company_name : (d.company ? d.company.company_name : 'N/A');
                        let branchName = d.branch ? d.branch.branch_name : 'Head Office';
                        let creator = d.created_by && showSecureData ?
                            `<span class="created-badge float-end"><i class="fas fa-user-edit me-1"></i>${d.created_by}</span>` :
                            '';

                        let statusBadge = '';
                        if (d.deleted_at) statusBadge =
                            `<span class="badge bg-danger float-end mt-1"><i class="fas fa-trash"></i> Deleted</span>`;
                        else if (d.status === 'active') statusBadge =
                            `<span class="badge bg-success float-end mt-1">Active</span>`;
                        else if (d.status === 'pending') statusBadge =
                            `<span class="badge bg-warning text-dark float-end mt-1">Pending</span>`;
                        else if (d.status === 'inactive') statusBadge =
                            `<span class="badge bg-danger float-end mt-1">Inactive</span>`;

                        let actionBtns = '';
                        if (d.deleted_at) {
                            if (hasRestore) actionBtns +=
                                `<button type="button" class="btn btn-sm btn-light text-success flex-fill restore-btn" data-id="${d.id}"><i class="fas fa-trash-restore"></i> Restore</button>`;
                        } else {
                            if (hasView) actionBtns +=
                                `<button type="button" class="btn btn-sm btn-light text-info flex-fill view-btn" data-id="${d.id}">View</button>`;
                            if (hasEdit) actionBtns +=
                                `<button type="button" class="btn btn-sm btn-light text-primary flex-fill edit-btn" data-id="${d.id}">Edit</button>`;
                            if (hasDelete) actionBtns +=
                                `<button type="button" class="btn btn-sm btn-light text-danger flex-fill delete-btn" data-id="${d.id}">Delete</button>`;
                        }
                        if (!actionBtns) actionBtns =
                            `<span class="small fw-bold text-muted w-100 text-center"><i class="fas fa-lock"></i> Locked</span>`;

                        let checkHtml =
                            `<input type="checkbox" class="form-check-input row-checkbox me-2" value="${d.id}">`;
                        let mobHtml = showSecureData ?
                            `<div class="small text-muted"><i class="fas fa-phone me-1"></i> ${d.customer_mobile}</div>` :
                            '';
                        let branchHtml = showSecureData ?
                            `<div class="small text-muted mb-1"><i class="fas fa-building text-info me-1"></i> ${branchName} <br><span style="font-size:10px;">${compName}</span></div>` :
                            '';

                        html += `<div class="mobile-item ledger-card">
                            <div class="d-flex align-items-start mb-2">
                                ${checkHtml}
                                <div class="w-100">
                                    <h6 class="fw-bold text-dark mb-0">${d.customer_name} ${creator}</h6>
                                    <div class="small fw-bold text-primary mt-1">${d.customer_id} ${statusBadge}</div>
                                    ${branchHtml}
                                    ${mobHtml}
                                </div>
                            </div>
                           <div class="mt-2 pt-2 border-top d-flex gap-2 flex-wrap">${actionBtns}</div>
                        </div>`;
                    });
                }
                $('#mobileCardsContainer').html(html);
            }

            table.on('draw', function() {
                let json = table.ajax.json();
                if (json && json.data) {
                    renderMobileCards(json.data);
                }

                let info = table.page.info();
                if (info.length < info.recordsDisplay) {
                    $('#btnLoadMore').show();
                } else {
                    $('#btnLoadMore').hide();
                }
            });

            $('#btnLoadMore').click(function() {
                currentMobileLimit += 20;
                table.page.len(currentMobileLimit).draw(false);
            });

            $('#mobileSearch').on('keyup', function() {
                let v = $(this).val();
                table.search(v).draw();
            });

         

            $('input[type="file"]').each(function() {
                $(this).after(`
                    <div class="file-preview-wrapper">
                        <button type="button" class="btn btn-danger remove-preview-btn" title="Remove File"><i class="fas fa-times"></i></button>
                        <div class="preview-content text-center"></div>
                    </div>
                `);
            });

            $(document).on('change', '.row-checkbox', toggleBulkActions);
            $('#btnSelectAll').click(function() {
                let allChecked = $('.row-checkbox').length === $('.row-checkbox:checked').length;
                $('.row-checkbox').prop('checked', !allChecked);
                toggleBulkActions();
            });

            // 🔥 NAYA: Custom Print & Excel Button Click Handlers
            $('#customExcelBtn').click(function() {
                // Table ka chhupa hua excel button chalayega
                table.button('.buttons-excel').trigger();
            });

            $('#customPrintBtn').click(function() {
                // Determine the correct API based on the current page
                let apiUrlForPrint = window.moduleBase === 'cust_dir' ? '/api/v1/customers/directory' : '/api/v1/customers';
                
                let printUrl = '/admin/customers/print?token=' + encodeURIComponent(apiToken) + '&api=' + encodeURIComponent(apiUrlForPrint);
                
                let searchValue = table.search();
                if (searchValue) {
                    printUrl += '&search=' + encodeURIComponent(searchValue);
                }
                
                window.open(printUrl, '_blank');
            });

            function toggleBulkActions() {
                $('#bulkActions').toggle($('.row-checkbox:checked').length > 0);
            }

            window.bulkDelete = function() {
                let ids = [];
                $('.row-checkbox:checked').each(function() {
                    ids.push($(this).val());
                });
                if (ids.length === 0) return;
                if (confirm(`Are you sure you want to soft-delete ${ids.length} selected customers?`)) {
                    $.ajax({
                        url: '/api/v1/customers/bulk-delete',
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        data: {
                            ids: ids
                        },
                        success: function(res) {
                            table.ajax.reload(null, false);
                            $('#bulkActions').hide();
                            showMessage(res.message, 'success');
                        }
                    });
                }
            };

            $(document).on('change', 'input[type="file"]', function(e) {
                let file = this.files[0];
                let wrapper = $(this).next('.file-preview-wrapper');
                let content = wrapper.find('.preview-content');

                if (file) {
                    if (file.type.startsWith('image/')) {
                        let reader = new FileReader();
                        reader.onload = function(event) {
                            content.html(
                                `<img src="${event.target.result}" style="max-height:90px; border-radius:6px; object-fit:contain;">`
                            );
                            wrapper.slideDown();
                        }
                        reader.readAsDataURL(file);
                    } else {
                        let icon = file.type === 'application/pdf' ? 'fa-file-pdf text-danger' :
                            'fa-file-alt text-primary';
                        content.html(
                            `<div class="d-flex align-items-center gap-2 fw-bold text-dark px-2"><i class="fas ${icon} fs-3"></i><span style="font-size:12px; max-width: 150px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${file.name}</span></div>`
                        );
                        wrapper.slideDown();
                    }
                } else {
                    wrapper.slideUp();
                }
            });

            $(document).on('click', '.remove-preview-btn', function() {
                let wrapper = $(this).closest('.file-preview-wrapper');
                let input = wrapper.prev('input[type="file"]');
                input.val('');
                wrapper.slideUp();
            });
                let memberDataMap = {};

          

      window.openModal = function(type, id = null) {
    mode = type;
    $('#customerForm')[0].reset();
    
    // 🔥 FIX: Select2 elements ko manually completely clear karein
    $('#f_company, #f_branch, #f_team_head, #f_member_id').empty().trigger('change');
    $('#f_cust_id, #f_cust_code').val('');
    
    $('#branch_id_hidden, #hidden_company_id').val('');
    $('#team_head_search_input').val('');
    $('#wrap_anniversary').hide();
    $('#branch_error').hide();
    document.getElementById('f_branch').setCustomValidity('');

    let isReq = $('#addCustomerBtn').text().toLowerCase().includes('request');

    if (type === 'add') {
        if (isReq) {
            $('#modalTitle').html('<i class="fas fa-paper-plane me-2 text-warning"></i> Request Customer Registration');
            $('#saveBtn').text('Submit Customer Request');
        } else {
            $('#modalTitle').html('<i class="fas fa-user-plus me-2 text-primary"></i> Register Customer');
            $('#saveBtn').text('Save Customer Details');
        }
        $('#old_customer_block').show();
        $('.password-div').hide();
        $('.status-div').hide();$('#btnOpenDeclaration').prop('disabled', true).removeClass('btn-warning').addClass('btn-secondary');
    } else {
        $('#modalTitle').html('<i class="fas fa-edit me-2 text-primary"></i> Edit Customer Details');
        $('#saveBtn').text('Update Customer Details');
        $('#old_customer_block').hide();
        $('.password-div').show();$('.status-div').show();
    }

    $('.nav-tabs button:first').tab('show');$('.file-preview-wrapper').hide().find('.preview-content').empty();

    let isGodMode = window.userGodMode === true || window.userGodMode === 'true' || (window.userContext && window.userContext.is_god);
    let ctx = window.userContext || {};

    applyScopeUI();
    applyAutoLockUI();

    if (type === 'add') {
        if (!isGodMode && ctx.company_id) {
            let compName = ctx.company ? ctx.company.company_name : 'Master Company';
            $('#f_company').val(compName).css('pointer-events', 'none').addClass('bg-light');
            $('#hidden_company_id').val(ctx.company_id);
            
            if (ctx.branch_id) {
                let brName = ctx.branch_name || 'Allocated Branch';
                $('#f_branch').val(brName).css('pointer-events', 'none').addClass('bg-light');
                $('#branch_id_hidden').val(ctx.branch_id);
            } else {
                $('#f_branch').val('Head Office').css('pointer-events', 'none').addClass('bg-light');
                $('#branch_id_hidden').val('');
            }
            
            // Form load hote hi auto-generate id API hit hogi
            fetchNewID();
        } else {
            fetchNewID();
        }
    }

    if (type === 'edit') {
        $('#f_company, #f_branch, #member_search_input').css('pointer-events', 'auto').removeClass('bg-light').prop('readonly', false);
    }

    if (window.userGodMode) {
        $('#branchList').empty();
        $('#f_branch').val('');
    } else if (window.userContext && window.userContext.company_id) {
        $.ajax({
            url: '/api/v1/branches?company_id=' + window.userContext.company_id,
            type: 'GET',
            headers: {
                'Authorization': 'Bearer ' + apiToken
            },
            success: function(res) {
                let options = '';
                branchMap = {};
                res.data.forEach(b => {
                    let compName = b.company ? b.company.company_name : 'Master Company';
                    let disp = `${compName} - ${b.branch_name} (${b.branch_id})`;
                    options += `<option value="${disp}">`;
                    branchMap[disp] = b.id;
                });
                $('#branchList').html(options);
            }
        });
    }

    if (type === 'edit') {
        $.ajax({
            url: `/api/v1/customers/${id}`,
            type: 'GET',
            headers: {
                'Authorization': 'Bearer ' + apiToken
            },
            success: function(res) {
                let cust = res.data;
                $('#edit_id').val(cust.id);
                if (cust.status) $('#f_status').val(cust.status);

                // 🔥 MAIN FIX: Sabse pehle input box mein original ids daal dein
                if(cust.customer_id) $('#f_cust_id').val(cust.customer_id);
                if(cust.customer_code) $('#f_cust_code').val(cust.customer_code);

                // ====== SELECT2 FIXES FOR EDIT ======
                // 1. Company Autofill
                if (cust.company_id && cust.company) {
                    let companyOption = new Option(cust.company.company_name, cust.company_id, true, true);
                    // 🔥 SILENT TRIGGER: hum event pass kar rahe hain jisko trigger capture na kare (ya fetchNewID ko roke)
                    $('#f_company').empty().append(companyOption).trigger({
                        type: 'select2:select',
                        params: { data: { id: cust.company_id } }
                    });
                } else {
                    $('#f_company').empty().trigger('change');
                }

                // 2. Branch Autofill
                if (cust.branch_id && cust.branch) {
                    let branchOption = new Option(cust.branch.branch_name, cust.branch_id, true, true);
                    $('#f_branch').empty().append(branchOption).trigger('change');
                    $('#f_branch').prop('disabled', false); 
                } else {
                    let hoOption = new Option('Head Office', '', true, true);
                    $('#f_branch').empty().append(hoOption).trigger('change');
                }

                // 3. Team Head Autofill
                if (cust.team_head && cust.team_head_member) {
                    let thText = cust.team_head_member.member_name + " (" + cust.team_head + ")";
                    let thOption = new Option(thText, cust.team_head, true, true);
                    $('#f_team_head').empty().append(thOption).trigger('change');
                } else {
                    $('#f_team_head').empty().trigger('change');
                }

                if (cust.member_id) {
                    let memText = cust.member_name ? `${cust.member_name} (${cust.member_id})` : cust.member_id;
                    $('#f_member_id').empty().append(new Option(memText, cust.member_id, true, true)).trigger('change');
                }
                
                // Address aur baaki normal text fields bind karna (Jo pehle se sahi hai usko rehne dein)
                Object.keys(cust).forEach(key => {
                    let input = $(`#customerForm [name="${key}"]`);
                    if (input.length && input.attr('type') !== 'file' && input.attr('type') !== 'radio') {
                        if (typeof cust[key] === 'object' && cust[key] !== null) return;
                        // 🔥 FIX: id aur code yaha override nahi hona chahiye isliye unhe ignore list me daal dein
                        if (!['branch_id', 'member_id', 'status', 'company_id', 'customer_id', 'customer_code'].includes(key)) {
                            input.val(cust[key]);
                        }
                    }
                });
                
                // 🔥 FINAL ENFORCEMENT: Kisi bhi callback ke baad ID wapas same set karein taaki override na ho!
                setTimeout(() => {
                    $('#f_cust_id').val(cust.customer_id);
                    $('#f_cust_code').val(cust.customer_code);
                }, 500);

// ====== ROBUST ADDRESS BINDING LOGIC ======
$('#comm_ward_no, #comm_mohalla, #comm_panchayat, #comm_po, #comm_ps, #comm_block, #comm_district, #comm_state, #comm_pincode, #comm_landmark').val('');
$('#corr_ward_no, #corr_mohalla, #corr_panchayat, #corr_po, #corr_ps, #corr_block, #corr_district, #corr_state, #corr_pincode, #corr_landmark').val('');
$('#same_as_comm').prop('checked', false);

// 1. Pehle direct columns check karke bharo (Agar API direct columns bhej rahi hai)
if (cust.comm_ward_no !== undefined) {
    $('#comm_ward_no').val(cust.comm_ward_no || '');
    $('#comm_mohalla').val(cust.comm_mohalla || cust.comm_mohalla_village || '');
    $('#comm_panchayat').val(cust.comm_panchayat || '');
    $('#comm_po').val(cust.comm_po || '');
    $('#comm_ps').val(cust.comm_ps || '');
    $('#comm_block').val(cust.comm_block || '');
    $('#comm_district').val(cust.comm_district || '');
    $('#comm_state').val(cust.comm_state || '');
    $('#comm_pincode').val(cust.comm_pincode || '');
    $('#comm_landmark').val(cust.comm_landmark || '');
}

if (cust.corr_ward_no !== undefined) {
    $('#corr_ward_no').val(cust.corr_ward_no || '');
    $('#corr_mohalla').val(cust.corr_mohalla || '');
    $('#corr_panchayat').val(cust.corr_panchayat || '');
    $('#corr_po').val(cust.corr_po || '');
    $('#corr_ps').val(cust.corr_ps || '');
    $('#corr_block').val(cust.corr_block || '');
    $('#corr_district').val(cust.corr_district || '');
    $('#corr_state').val(cust.corr_state || '');
    $('#corr_pincode').val(cust.corr_pincode || '');
    $('#corr_landmark').val(cust.corr_landmark || '');
}

// 2. Fallback: Agar API string format (`communication_address`) bhej rahi hai toh usko parse karo
let commStr = cust.communication_address || '';
let corrStr = cust.correspondence_address || '';

if (commStr && !$('#comm_ward_no').val()) {
    let parts = commStr.split(',');
    parts.forEach(part => {
        let splitData = part.split(':-');
        if(splitData.length >= 2) {
            let label = splitData[0].trim();
            let val = splitData.slice(1).join(':-').trim();
            if(label === 'Ward No') $('#comm_ward_no').val(val);
            else if(label === 'Mohalla/Village') $('#comm_mohalla').val(val);
            else if(label === 'Panchayat/Circle') $('#comm_panchayat').val(val);
            else if(label === 'P.O') $('#comm_po').val(val);
            else if(label === 'P.S.') $('#comm_ps').val(val);
            else if(label === 'Block') $('#comm_block').val(val);
            else if(label === 'District') $('#comm_district').val(val);
            else if(label === 'State') $('#comm_state').val(val);
            else if(label === 'Pincode') $('#comm_pincode').val(val);
            else if(label === 'Landmark') $('#comm_landmark').val(val);
        }
    });
}

if (corrStr && !$('#corr_ward_no').val()) {
    let parts = corrStr.split(',');
    parts.forEach(part => {
        let splitData = part.split(':-');
        if(splitData.length >= 2) {
            let label = splitData[0].trim();
            let val = splitData.slice(1).join(':-').trim();
            if(label === 'Ward No') $('#corr_ward_no').val(val);
            else if(label === 'Mohalla/Village') $('#corr_mohalla').val(val);
            else if(label === 'Panchayat/Circle') $('#corr_panchayat').val(val);
            else if(label === 'P.O') $('#corr_po').val(val);
            else if(label === 'P.S.') $('#corr_ps').val(val);
            else if(label === 'Block') $('#corr_block').val(val);
            else if(label === 'District') $('#corr_district').val(val);
            else if(label === 'State') $('#corr_state').val(val);
            else if(label === 'Pincode') $('#corr_pincode').val(val);
            else if(label === 'Landmark') $('#corr_landmark').val(val);
        }
    });
}

if ((commStr !== '' && commStr === corrStr) || ($('#comm_pincode').val() && $('#comm_pincode').val() === $('#corr_pincode').val() && $('#comm_district').val() === $('#corr_district').val())) {
    $('#same_as_comm').prop('checked', true);
}
                // Loop over standard text inputs
                Object.keys(cust).forEach(key => {
                    let input = $(`#customerForm [name="${key}"]`);
                    if (input.length && input.attr('type') !== 'file' && input.attr('type') !== 'radio') {
                        if (typeof cust[key] === 'object' && cust[key] !== null) return;
                        if (key !== 'branch_id' && key !== 'member_id' && key !== 'status') {
                            input.val(cust[key]);
                        }
                    }
                });

                // 🔥 BANK DETAILS BINDING FROM RELATION (NEW) 🔥
                let bankData = cust.bank_details ? cust.bank_details : cust; // Agar relation hai to wo use karo, nahi to main object
                $('#f_bank_branch').val(bankData.bank_branch_text || bankData.branch_name || (typeof cust.branch === 'string' ? cust.branch : ''));
                $('#f_acc_name').val(bankData.account_name || '');
                $('#f_acc_no').val(bankData.account_no || '');
                $('#f_acc_type').val(bankData.account_type || '');
                $('#f_bank_name').val(bankData.bank_name || '');
                $('#f_ifsc').val(bankData.ifsc_code || '');

               // ====== GENDER RADIO FIX ======
if (cust.gender) {
    let genderVal = cust.gender.trim();
    $(`input[name="gender"]`).prop('checked', false); // Pehle sab uncheck karo
    $(`input[name="gender"][value="${genderVal}"]`).prop('checked', true);
}

// ====== MARITAL STATUS RADIO FIX ======
if (cust.marital_status) {
    let maritalVal = cust.marital_status.trim();
    $(`input[name="marital_status"]`).prop('checked', false); // Pehle sab uncheck karo
    $(`input[name="marital_status"][value="${maritalVal}"]`).prop('checked', true);

    if (maritalVal === 'Married' || maritalVal === 'married') {
        $('#wrap_anniversary').show();
        $('#f_anniversary').val(cust.date_of_anniversary || '');
    } else {
        $('#wrap_anniversary').hide();
        $('#f_anniversary').val('');
    }
}

                // 🔥 FILE PREVIEWS 🔥
                let fileFields = [
                    'aadharcard', 'pancard', 'bank_passbook_pdf', 'drivinglicense',
                    'passport', 'passport_photo',
                    'tenthmarksheet', 'twelvethmarksheet', 'graduationcertificate',
                    'pgcertificate', 'otherdoc',
                    'nom_aadharcard', 'nom_pancard', 'nom_bankpassbook',
                    'nom_drivinglicense', 'nom_passport',
                    'nom_passport_photo', 'nom_tenthmarksheet',
                    'nom_twelvethmarksheet', 'nom_graduationcertificate',
                    'nom_pgcertificate', 'nom_otherdoc'
                ];

                fileFields.forEach(function(field) {
                    let filePath = cust[field];
                    let input = $(`#customerForm input[name="${field}"]`);
                    if (input.length > 0 && filePath) {
                        let wrapper = input.next('.file-preview-wrapper');
                        let content = wrapper.find('.preview-content');
                        let fullUrl = filePath.startsWith('/') ? filePath : '/' + filePath;
                        let ext = filePath.split('.').pop().toLowerCase();
                        let imageExts = ['jpg', 'jpeg', 'png', 'webp', 'bmp'];

                        if (imageExts.includes(ext)) {
                            content.html(`<img src="${fullUrl}" style="max-height:90px; border-radius:6px; object-fit:contain;">`);
                        } else {
                            let icon = ext === 'pdf' ? 'fa-file-pdf text-danger' : 'fa-file-alt text-primary';
                            content.html(`<div class="d-flex align-items-center gap-2 fw-bold text-dark px-2"><i class="fas ${icon} fs-3"></i><a href="${fullUrl}" target="_blank" class="text-decoration-none" style="font-size:12px;">View Document</a></div>`);
                        }
                        wrapper.show();
                    }
                });
            }
        });
    }
    $('#customerModal').modal('show');
};
          $('#customerForm').submit(function(e) {
    e.preventDefault();
    if (!this.checkValidity()) return;
    let formData = new FormData(this);
    
    // 🔥 NAYA FIX YAHAN DAALEIN 🔥
    // Agar branch_id galti se HO_ se start ho rahi hai, toh usko null/empty kar do
    let branchVal = formData.get('branch_id');
    if (branchVal && branchVal.startsWith('HO_')) {
        formData.set('branch_id', '');
    }

    let id = $('#edit_id').val();
    let url = mode === 'add' ? '/api/v1/customers' : `/api/v1/customers/${id}`;
                if (mode === 'edit') formData.append('_method', 'PUT');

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
                        $('#customerModal').modal('hide');
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    },
                    error: function(err) {
                        let errMsg = 'Something went wrong!';
                        if (err.responseJSON && err.responseJSON.message) errMsg = err
                            .responseJSON.message;
                        showMessage(errMsg, 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).text('Save Customer Details');
                    }
                });
            });

            $(document).on('click', '.view-btn', function() {
                let id = $(this).data('id');
                $.ajax({
                    url: `/api/v1/customers/${id}`,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    success: function(res) {
                        let d = res.data;
                        // 🔥 NAYA: Date ko YYYY-MM-DD se DD/MM/YYYY banane ka function
    function formatToIndianDate(dateStr) {
        if (!dateStr) return 'N/A';
        let parts = dateStr.split('-'); 
        // Agar date 2025-03-24 format me hai, toh tukde karke reverse kar dega
        if (parts.length === 3) {
            return `${parts[2]}/${parts[1]}/${parts[0]}`;
        }
        return dateStr;
    }
                        $('#v_cust_id').text(d.customer_id || 'N/A');
                        $('#v_password').text(d.password || 'N/A');

                        let branchText = 'N/A';
                        if (d.branch) {
                            let compName = d.branch.company ? d.branch.company.company_name :
                                'Master Company';
                            branchText = compName + ' - ' + d.branch.branch_name;
                       } else if (d.company_id && d.company) {
    branchText = d.company.company_name + ' (Head Office)';
}
                        $('#v_branch').text(branchText);

                        $('#v_name').text(d.customer_name || 'N/A');
                        $('#v_mobile').text(d.customer_mobile || 'N/A');
                        $('#v_email').text(d.customer_email || 'N/A');
                        $('#v_aadhar').text(d.aadhar_number || 'N/A');
                        $('#v_pan').text(d.pan_number || 'N/A');

                     // 🔥 FIX: Registration Date ko format karke show karein
    $('#v_joining').text(formatToIndianDate(d.registration_date));

                        $('#v_father').text(d.father_name || 'N/A');
                        $('#v_spouse').text(d.spouse_name || 'N/A');
                        $('#v_marital').text(d.marital_status || 'N/A');

                       // 🔥 NAYA SMART LOGIC: Spouse aur Anniversary ko hide/show karne ke liye
if (d.marital_status === 'Married' || d.marital_status === 'married') {
    $('#view_spouse_wrap').show();
    
    if (d.date_of_anniversary) {
        $('#view_anniversary_wrap').show();
        $('#v_anniversary').text(d.date_of_anniversary);
    } else {
        $('#view_anniversary_wrap').hide();
    }
} else {
    // Agar unmarried hai, toh Dono (Spouse + Anniversary) ko hide kar do
    $('#view_spouse_wrap').hide();
    $('#view_anniversary_wrap').hide();
}

                        $('#v_nom_name').text(d.nominee_name || 'N/A');
                        $('#v_nom_relation').text(d.nominee_relation || 'N/A');
                        $('#v_nom_mobile').text(d.nominee_mobile || 'N/A');

                        $('#viewModal').modal('show');
                    }
                });
            });

            $(document).on('click', '.edit-btn', function() {
                window.openModal('edit', $(this).data('id'));
            });

            $(document).on('click', '.delete-btn', function() {
                if (confirm("Delete Customer?")) {
                    $.ajax({
                        url: `/api/v1/customers/${$(this).data('id')}`,
                        type: 'DELETE',
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        success: function(res) {
                            table.ajax.reload(null, false);
                            showMessage(res.message || 'Deleted successfully!', 'success');
                        },
                        error: function(err) {
                            showMessage(err.responseJSON?.message || 'Unauthorized Action',
                                'error');
                        }
                    });
                }
            });

            $(document).on('click', '.restore-btn', function() {
                if (confirm("Restore Customer?")) {
                    $.ajax({
                        url: `/api/v1/customers/${$(this).data('id')}/restore`,
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        success: function(res) {
                            table.ajax.reload(null, false);
                            showMessage(res.message || 'Restored successfully!', 'success');
                        },
                        error: function(err) {
                            showMessage(err.responseJSON?.message || 'Unauthorized Action',
                                'error');
                        }
                    });
                }
            });

            let oldCustomerDataMap = {};

          $(document).on('change', '#is_old_customer', function() {
                //console.log("--- DEBUG: Old Customer Toggle Triggered ---");
                if ($(this).is(':checked')) {
                    $('#old_customer_sec').slideDown();
                    let compOpts = '<option value="">-- All Companies --</option>';
                    if (typeof companyMap !== 'undefined' && Object.keys(companyMap).length > 0) {
                        Object.keys(companyMap).forEach(compName => {
                            compOpts += `<option value="${companyMap[compName]}">${compName}</option>`;
                        });
                    }
                    $('#old_search_company').html(compOpts);
                } else {
                    $('#old_customer_sec').slideUp();
                    $('#old_search_input').val('');
                    $('#old_customer_code').val('');
                    
                    // Reset sab mita deta hai
                    $('#customerForm')[0].reset();
                    $(this).prop('checked', false);
                    
                    // 🔥 NAYA FIX: Reset hone ke baad wapas applyAutoLockUI chalayen aur Company Change trigger karein!
                    //console.log("DEBUG: Form Reset Hua, re-applying locks");
                    applyScopeUI();
                    applyAutoLockUI();
                    
                    let ctx = window.userContext || {};
                    if (ctx.company_id) {
                        // Trigger change hone se branch and ID dono theek se wapas load ho jayenge
                        $('#f_company').trigger('change');
                    } else {
                        fetchNewID();
                    }
                }
            });

            $(document).on('change', '#old_search_company', function() {
                let compId = $(this).val();
                $('#old_search_input').val('');

                if (!compId) {
                    $('#oldCustomerList').empty();
                    return;
                }

                $.ajax({
                    url: `/api/v1/customers/search-old?company_id=${compId}`,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    success: function(res) {
                        let options = '';
                        oldCustomerDataMap = {};
                        res.data.forEach(c => {
                            options += `<option value="${c.display_text}">`;
                            oldCustomerDataMap[c.display_text] = c;
                        });
                        $('#oldCustomerList').html(options);
                    }
                });
            });

            $('#old_search_input').on('input', function() {
                let q = $(this).val();
                let compId = $('#old_search_company').val();
                if (oldCustomerDataMap[q]) {
                    autofillOldCustomer(oldCustomerDataMap[q]);
                    return;
                }
                if (q.length >= 3) {
                    $.ajax({
                        url: `/api/v1/customers/search-old?q=${q}&company_id=${compId}`,
                        type: 'GET',
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        success: function(res) {
                            let options = '';
                            oldCustomerDataMap = {};
                            res.data.forEach(c => {
                                options += `<option value="${c.display_text}">`;
                                oldCustomerDataMap[c.display_text] = c;
                            });
                            $('#oldCustomerList').html(options);
                        }
                    });
                }
            });

            window.updateStatus = function(id, action) {
                if (confirm(`Are you sure you want to ${action} this customer?`)) {
                    $.ajax({
                        url: `/api/v1/customers/${id}/status`,
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        data: {
                            action: action
                        },
                        success: function(res) {
                            showMessage(res.message, 'success');
                            table.ajax.reload(null, false);
                        },
                        error: function(err) {
                            showMessage(err.responseJSON?.message || "Unauthorized!", 'error');
                        }
                    });
                }
            };

          function autofillOldCustomer(data) {
    $('#old_customer_code').val(data.customer_code);
    
    Object.keys(data).forEach(key => {
        let input = $(`#customerForm [name="${key}"]`);
        if (input.length && input.attr('type') !== 'file' && !['branch_id', 'company_id', 'member_id', 'customer_id', 'password', 'registration_date'].includes(key)) {
            if(typeof data[key] !== 'object') {
                input.val(data[key]);
            }
        }
    });

    // 🔥 FIX: Company, Branch aur Member Select2 proper binding 🔥
    if (data.company) {
        let compOption = new Option(data.company.company_name, data.company_id, true, true);
        $('#f_company').empty().append(compOption).trigger('change');
    }
    if (data.branch) {
        let branchOption = new Option(data.branch.branch_name, data.branch_id, true, true);
        $('#f_branch').empty().append(branchOption).trigger('change');
    } else {
        $('#f_branch').empty().append(new Option('Head Office', '', true, true)).trigger('change');
    }
    if (data.member_id) {
        let memOption = new Option(data.member_id, data.member_id, true, true);
        $('#f_member_id').empty().append(memOption).trigger('change');
    }

    // Explicit bank binding...
    $('#f_bank_branch').val(data.bank_branch_text || (typeof data.branch === 'string' ? data.branch : ''));
    $('#f_acc_name').val(data.account_name || '');
    $('#f_acc_no').val(data.account_no || '');
    $('#f_acc_type').val(data.account_type || '');
    $('#f_bank_name').val(data.bank_name || '');
    $('#f_ifsc').val(data.ifsc_code || '');

   // ====== GENDER RADIO FIX (Case-Insensitive) ======
if (data.gender) {
    let gVal = data.gender.toString().trim().toLowerCase();
    $('input[name="gender"]').prop('checked', false);
    $('input[name="gender"]').each(function() {
        if ($(this).val().toLowerCase() === gVal) {
            $(this).prop('checked', true);
        }
    });
}

// ====== MARITAL STATUS RADIO FIX (Case-Insensitive) ======
if (data.marital_status) {
    let mVal = data.marital_status.toString().trim().toLowerCase();
    $('input[name="marital_status"]').prop('checked', false);
    $('input[name="marital_status"]').each(function() {
        if ($(this).val().toLowerCase() === mVal) {
            $(this).prop('checked', true);
        }
    });

    if (mVal === 'married') {
        $('#wrap_anniversary').show();
        $('#f_anniversary').val(data.date_of_anniversary || '');
    } else {
        $('#wrap_anniversary').hide();
        $('#f_anniversary').val('');
    }
}
    if (data.team_head) {
        let thName = data.team_head_member ? data.team_head_member.member_name : '';
        let thText = thName ? `${thName} (${data.team_head})` : data.team_head;
        let thOption = new Option(thText, data.team_head, true, true);
        $('#f_team_head').empty().append(thOption).trigger('change');
        $('#team_head_search_input').val(thText);
        $('#btnOpenDeclaration').prop('disabled', false).removeClass('btn-secondary').addClass('btn-warning');
    } else {
        $('#team_head_search_input').val('');
        $('#f_team_head').empty().trigger('change');
        $('#btnOpenDeclaration').prop('disabled', true).removeClass('btn-warning').addClass('btn-secondary');
    }

    renderFilePreviews(data);
    showMessage("Old customer details auto-filled successfully!", "success");
    fetchNewID();
}

          

           function generatePassword() {
                let name = $('#f_name').val() || '';
                let aadhar = $('#f_aadhar').val() || '';
                if (name.length >= 3 && aadhar.length >= 4) {
                    let cleanName = name.trim();
                    // First letter capital, baaki 2 letters lowercase (e.g., Ved)
                    let namePart = cleanName.charAt(0).toUpperCase() + cleanName.substring(1, 3).toLowerCase();
                    let aadharPart = aadhar.substring(aadhar.length - 4);
                    let pass = namePart + '@' + aadharPart;
                    $('#f_password').val(pass);
                }
            }
            $('#f_name, #f_aadhar').on('input', generatePassword);


function fetchNewID(cId) {
    if(cId) {
        console.log("1. Selected Company ID:", cId);
        
        // URL wahi rakha hai jo aapne Tarika 2 me change kiya tha
        let apiUrl = `/api/v1/customers/generate-credentials?company_id=${cId}`;
        console.log("2. AJAX Request URL:", apiUrl);

        $.ajax({
            url: apiUrl,
            type: 'GET',
            success: function(response) {
                console.log("3. API Success! Raw Response received:", response);
                console.log("4. Extracted Customer ID:", response.customer_id);
                console.log("5. Extracted Customer Code:", response.customer_code);

                // Values ko input fields me dalna
                $('input[name="customer_id"]').val(response.customer_id);
                $('input[name="customer_code"]').val(response.customer_code);
                
                console.log("6. Input fields updated successfully.");
            },
            error: function(xhr, status, error) {
                console.error("🚨 API Error Status:", status);
                console.error("🚨 Error Details:", error);
                console.error("🚨 Full Error Response:", xhr.responseText);
            }
        });
    } else {
        console.log("0. No company selected, clearing fields.");
        $('#customer_id').val('');
        $('#customer_code').val('');
    }
}

// Company dropdown change hone par function call
$('#company_id').on('change', function() {
    fetchNewID($(this).val());
});

            // ==========================================
            // 🔥 TEAM HEAD & DECLARATION FORM LOGIC 🔥
            // ==========================================
            let teamHeadDataMap = {};
          // Load Designations once and SORT highest to lowest
            let allDesignations = [];
            window.rowCounter = 0;
            
            $.get({
                url: '/api/v1/declarations/get-all-designations',
                headers: { 'Authorization': 'Bearer ' + apiToken },
                success: function(res) {
                    if (res.status === 'success') {
                        // 🔥 THE FIX: Position sort descending (e.g. 14, 13, 12... 1)
                        allDesignations = res.data.sort((a, b) => b.position - a.position);
                    }
                }
            });

    // ==============================================================
        // 🔥 UNIFIED DECLARATION MODAL LOGIC (SPLIT + STRICT HIERARCHY) 🔥
        // ==============================================================
        window.declarationMaxPos = 12; // Global Ceiling for Logged-In User
        window.currentBookingIsPlot = false; // Customer page par hamesha false rakhenge taaki Plot/Const/Both sab dikhe
    
    
        $('#btnOpenDeclaration').off('click').on('click', function() {
            $('#unified_th_row').hide();
            let thId = $('#f_team_head').val();
            let thNameFull = $('#team_head_search_input').val() || $('#f_team_head option:selected').text(); 
            let isOldCustomer = $('#is_old_customer').is(':checked');
            let oldCustomerCode = $('#old_customer_code').val();

            // Customer Modal me har type ka commission allow rakhenge
            window.currentBookingIsPlot = false;

            if (!thId) return Swal.fire('Error', 'Select a Team Head first!', 'error');
            if ($('#f_declaration_token').val() !== '') {
                $('#declarationModal').modal('show');
                return;
            }

            let custId = $('#edit_id').val() || '0';
            Swal.fire({ title: 'Checking Hierarchy...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            // 🔥 YAHAN FIX KIYA HAI: globalContext ki jagah window.userContext
            let profileId = (window.userContext && window.userContext.profile_id) ? window.userContext.profile_id : '';

            $.get(`/api/v1/bookings/check-declaration/${custId}?profile_id=${profileId}`, function(res) {
                Swal.close();
                let loggedInPos = res.logged_in_position || 12;

                if (isOldCustomer && oldCustomerCode && res.success && res.has_declaration && res.forms && res.forms.length > 0) {
                    Swal.fire({
                        title: 'Existing Declaration Found!',
                        text: 'Is customer ka pehle se Declaration Form majood hai.',
                        icon: 'info',
                        showCancelButton: true,
                        showDenyButton: true,
                        confirmButtonText: '<i class="fas fa-check"></i> Use Existing',
                        denyButtonText: '<i class="fas fa-edit"></i> Top-Up / Edit Form',
                        cancelButtonText: '<i class="fas fa-plus"></i> Make New Form',
                        confirmButtonColor: '#28a745',
                        denyButtonColor: '#17a2b8'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $('#f_declaration_token').val(res.latest_token);
                            $('#btnOpenDeclaration').removeClass('btn-warning').addClass('btn-success text-white').html('<i class="fas fa-check-circle me-1"></i> Attached');
                            Swal.fire('Linked!', 'Purana form link kar diya gaya hai.', 'success');
                        } else if (result.isDenied) {
                            window.openUnifiedDeclarationModal(thId, thNameFull, res.forms[0].rows, loggedInPos);
                        } else if (result.dismiss === Swal.DismissReason.cancel) {
                            window.openUnifiedDeclarationModal(thId, thNameFull, [], 12); 
                        }
                    });
                } else {
                    window.openUnifiedDeclarationModal(thId, thNameFull, [], 12); 
                }
            }).fail(function() {
                Swal.close();
                window.openUnifiedDeclarationModal(thId, thNameFull, [], 12);
            });
        });

        // Helper 1: Position nikalna
        window.getMaxPosForCommissionType = function(currentRow, commType, isFirstHeadRow = false) 
        {
            let ceiling = window.declarationMaxPos || 12;
            if (isFirstHeadRow) return ceiling;

            let minPlotToPos = null;
            let minConstToPos = null;
            let currentMemId = currentRow.find('.dec-member-select').val();

            currentRow.prevAll('tr').not('#topup_btn_row').each(function() {
                let r = $(this);
                let rMemId = r.hasClass('locked-row') ? r.data('member') : r.find('.dec-member-select').val();

                if (currentMemId && rMemId && currentMemId.toString() === rMemId.toString()) return true;

                let rType = r.hasClass('locked-row') ? (r.data('type') || 'plot') : (r.find('.dec-com-type').val() || 'plot');
                let rToPos = null;

                if (r.hasClass('locked-row')) {
                    let dObj = allDesignations.find(d => d.id == r.data('to'));
                    if (dObj) rToPos = parseInt(dObj.position);  
                } else {
                    let posAttr = r.find('.dec-desig-to option:selected').data('pos');
                    if (posAttr !== undefined && posAttr !== '') rToPos = parseInt(posAttr);
                }

                if (rToPos !== null && !isNaN(rToPos)) {
                    if (rType === 'plot' || rType === 'both') {
                        if (minPlotToPos === null || rToPos < minPlotToPos) minPlotToPos = rToPos;
                    }
                    if (rType === 'construction' || rType === 'both') {
                        if (minConstToPos === null || rToPos < minConstToPos) minConstToPos = rToPos;
                    }
                }
            });

            let allowedMax = ceiling;
            if (commType === 'plot') allowedMax = minPlotToPos !== null ? (minPlotToPos - 1) : ceiling;
            else if (commType === 'construction') allowedMax = minConstToPos !== null ? (minConstToPos - 1) : ceiling;
            else if (commType === 'both') {
                let pLimit = minPlotToPos !== null ? (minPlotToPos - 1) : ceiling;
                let cLimit = minConstToPos !== null ? (minConstToPos - 1) : ceiling;
                allowedMax = Math.min(pLimit, cLimit);
            }
            return Math.min(allowedMax, ceiling);
        };

        // Helper 2: Dropdown Refresh
        window.refreshRowDesigFrom = function(row) {
            let isFirstHeadRow = (row.attr('data-is-root') === 'true');
            let cType = row.find('.dec-com-type').val() || 'both';
            let allowedMaxPos = window.getMaxPosForCommissionType(row, cType, isFirstHeadRow);

            let desigFromSelect = row.find('.dec-desig-from');
            let prevVal = desigFromSelect.val();
            let desigFromOptions = '<option value="">-- Select Designation From --</option>';

            allDesignations.forEach(d => {
                if (parseInt(d.position) <= allowedMaxPos) {
                    let sel = (d.id == prevVal) ? 'selected' : '';
                    desigFromOptions += `<option value="${d.id}" data-pos="${d.position}" ${sel}>${d.designation_name} (Pos: ${d.position})</option>`;
                }
            });

            desigFromSelect.html(desigFromOptions);
            if (!desigFromSelect.val()) {
                row.find('.dec-desig-to').empty().append('<option value="">-- Select Designation To --</option>').prop('disabled', true);
                row.find('.add-dec-row-btn').prop('disabled', true);
            } else {
                desigFromSelect.trigger('change');
            }
        };

       // Modal Open Logic (with Split Support)
        window.openUnifiedDeclarationModal = function(prefillThId = null, prefillThName = null, existingRows = [], loggedInPos = 12) {
            $('#f_declaration_token').val('');
            
            // 🔥 YAHAN FIX KIYA HAI: globalContext ki jagah window.userContext
            let ctx = window.userContext || {};
            let isMember = (ctx.is_member === true || ctx.role_level === 'member' || (typeof ctx.profile_id === 'string' && ctx.profile_id.includes('-M/')));
            let myProfileId = ctx.profile_id;
            
            window.declarationMaxPos = parseInt(loggedInPos) || 12;
            $('#declarationBody').empty(); window.rowCounter = 0;

            let selectedCustomersCount = $('#customer_id').val() ? (Array.isArray($('#customer_id').val()) ? $('#customer_id').val().length : 1) : 0;
            
            if (prefillThId && prefillThName) {
                if (selectedCustomersCount > 1) {
                    $('#unified_th_row').show();
                    $('#unified_team_head_search').val(prefillThName).prop('readonly', false).removeClass('bg-light').css('pointer-events', 'auto');
                } else { $('#unified_th_row').hide(); }
                $('#unified_team_head_id').val(prefillThId);
            } else {
                $('#unified_th_row').show();
                $('#unified_team_head_search').val('').prop('readonly', false).removeClass('bg-light').css('pointer-events', 'auto'); 
                $('#unified_team_head_id').val('');
            }

            if (existingRows && existingRows.length > 0) {
                let highestExistingPos = 0; 
                existingRows.forEach(r => {
                    window.rowCounter++;
                    let dFromObj = allDesignations.find(d => d.id == r.designation_from);
                    let pFrom = dFromObj ? parseInt(dFromObj.position) : 0;
                    if (pFrom > highestExistingPos) highestExistingPos = pFrom;
                    
                    let fromDesigName = dFromObj?.designation_name || `ID: ${r.designation_from}`;
                    let toDesigName = allDesignations.find(d => d.id == r.designation_to)?.designation_name || `ID: ${r.designation_to}`;
                    let cType = r.discount_type || 'both';
                    let cTypeText = cType === 'both' ? 'Both (Plot+Const)' : (cType === 'construction' ? 'Const. Only' : 'Plot Only');
                    let isHidden = (isMember && pFrom > window.declarationMaxPos) ? 'd-none' : '';

                    $('#declarationBody').append(`
                    <tr class="bg-light locked-row ${isHidden}" data-member="${r.member_id}" data-from="${r.designation_from}" data-to="${r.designation_to}" data-type="${cType}">
                        <td><input type="text" class="form-control bg-light text-secondary fw-bold border-0" value="${r.member_id}" readonly></td>
                        <td><input type="text" class="form-control bg-light text-secondary border-0" value="${fromDesigName}" readonly></td>
                        <td><input type="text" class="form-control bg-light text-secondary border-0" value="${toDesigName}" readonly></td>
                        <td><input type="text" class="form-control bg-light text-secondary border-0 text-center fw-bold" value="${cTypeText}" readonly></td>
                        <td class="text-center align-middle"><span class="badge bg-secondary"><i class="fas fa-lock"></i> Locked</span></td>
                    </tr>`);
                });

                let canTopUp = (!isMember) ? (highestExistingPos < 12) : (window.declarationMaxPos > highestExistingPos);
                if (canTopUp) {
                    $('#declarationBody').prepend(`
                    <tr id="topup_btn_row">
                        <td colspan="5" class="text-center bg-white py-3 border-bottom-0">
                            <button type="button" class="btn btn-outline-success fw-bold px-4 shadow-sm" onclick="window.addDeclarationRow('${prefillThId || ''}', ${window.declarationMaxPos}, true, '${prefillThName || ''}'); $('#topup_btn_row').remove();">
                                <i class="fas fa-arrow-up me-2"></i> Add Senior Hierarchy (Top-Up)
                            </button>
                        </td>
                    </tr>`); 
                }
            } else {
                // 🔥 YAHAN BHI FIX KIYA HAI: window.loggedInTeamHead ki jagah default Team Head logic
                let startId = prefillThId || (isMember && window.loggedInTeamHead ? window.loggedInTeamHead : '');
                let startName = prefillThName || (isMember && window.loggedInTeamHeadDisp ? window.loggedInTeamHeadDisp : '');
                
                if (isMember && !startId) { 
                    startId = myProfileId; 
                    startName = `My Self (${myProfileId})`; 
                }
                
                if (startId) window.addDeclarationRow(startId, window.declarationMaxPos, true, startName);
            }
            $('#declarationModal').modal('show');
        };
        // Add Row & Split Logic
        window.addDeclarationRow = function(parentSponsorId, maxDesigFromPosition, isFirstRow = false, firstRowName = '', forceType = '', isSplitRow = false) {
            window.rowCounter++; 
            let rowId = `dec_row_${window.rowCounter}`; 
            
            let defaultType = forceType ? forceType : 'both';
            let typeOptions = `
                <option value="plot" ${defaultType === 'plot' ? 'selected' : ''}>Plot Only</option>
                <option value="construction" ${defaultType === 'construction' ? 'selected' : ''}>Const. Only</option>
                <option value="both" ${defaultType === 'both' ? 'selected' : ''}>Both (Plot+Const)</option>
            `;
            let typeDropdown = `<select class="form-select border-info fw-bold dec-com-type" required>${typeOptions}</select>`;
            let showSplitBtn = defaultType !== 'both' && !isSplitRow;
            let isRootMember = (isFirstRow && !isSplitRow && $('#declarationBody tr').not('#topup_btn_row').length === 0);

            let html = `
                <tr id="${rowId}" data-row="${window.rowCounter}" data-is-root="${isRootMember ? 'true' : 'false'}" data-is-split="${isSplitRow ? 'true' : 'false'}">
                    <td><select class="form-select border-primary fw-bold dec-member-select" required><option value="">Loading...</option></select></td>
                    <td><select class="form-select dec-desig-from" required><option value="">-- Select Designation From --</option></select></td>
                    <td><select class="form-select dec-desig-to" required disabled><option value="">-- Select Designation To --</option></select></td>
                    <td>${typeDropdown}</td>
                    <td class="text-center align-middle text-nowrap">
                        <button type="button" class="btn btn-sm btn-info split-dec-row-btn shadow-sm" style="${showSplitBtn ? '' : 'display:none;'}" title="Split for Const/Plot"><i class="fas fa-code-branch"></i></button>
                        <button type="button" class="btn btn-sm btn-primary add-dec-row-btn shadow-sm" disabled title="Add Downline"><i class="fas fa-plus"></i></button>
                        ${window.rowCounter > 1 ? `<button type="button" class="btn btn-sm btn-danger ms-1 remove-dec-row-btn shadow-sm"><i class="fas fa-trash"></i></button>` : ''}
                    </td>
                </tr>`;
            
            $('#declarationBody').append(html);
            let newRowObj = $(`#${rowId}`);

            if (isFirstRow) {
                newRowObj.find('.dec-member-select').html(`<option value="${parentSponsorId}" selected>${firstRowName}</option>`).css('pointer-events', 'none').addClass('bg-light');
                window.refreshRowDesigFrom(newRowObj);
            } else {
                $.get({
                    url: `/api/v1/declarations/get-downline?sponsor_id=${parentSponsorId}`,
                    headers: { 'Authorization': 'Bearer ' + apiToken },
                    success: function(res) {
                        let memOpts = `<option value="">-- Select Downline Member --</option>`;
                        if (res.data.length === 0) memOpts = `<option value="">No downline found!</option>`;
                        else res.data.forEach(m => { memOpts += `<option value="${m.member_id}">${m.member_name} (${m.member_id})</option>`; });
                        newRowObj.find('.dec-member-select').html(memOpts);
                        window.refreshRowDesigFrom(newRowObj);
                    }
                });
            }
        };

        // Events
        $(document).off('click', '.split-dec-row-btn').on('click', '.split-dec-row-btn', function() {
            let currentRow = $(this).closest('tr');
            let sponsorId = currentRow.find('.dec-member-select').val();
            let sponsorName = currentRow.find('.dec-member-select option:selected').text();
            let currentType = currentRow.find('.dec-com-type').val();

            if (!sponsorId) return Swal.fire('Error', 'Please select a member first.', 'warning');
            if (currentType === 'both') return Swal.fire('Info', 'Commission is already set to Both.', 'info');

            let newType = (currentType === 'plot') ? 'construction' : 'plot';
            $(this).hide(); currentRow.find('.add-dec-row-btn').hide();
            window.addDeclarationRow(sponsorId, window.declarationMaxPos, true, sponsorName, newType, true);
        });

        $(document).off('change', '.dec-member-select').on('change', '.dec-member-select', function() { window.refreshRowDesigFrom($(this).closest('tr')); });
        
        $(document).off('change', '.dec-com-type').on('change', '.dec-com-type', function() {
            let row = $(this).closest('tr');
            let isSplitRow = (row.attr('data-is-split') === 'true');
            if ($(this).val() === 'both' || isSplitRow) row.find('.split-dec-row-btn').hide();
            else row.find('.split-dec-row-btn').show();
            window.refreshRowDesigFrom(row);
        });

        $(document).off('change', '.dec-desig-from').on('change', '.dec-desig-from', function() {
            let row = $(this).closest('tr'); 
            let selectedPos = $(this).find('option:selected').data('pos'); 
            let desigToSelect = row.find('.dec-desig-to');
            let prevToVal = desigToSelect.val();
            
            desigToSelect.empty().append('<option value="">-- Select Designation To --</option>').prop('disabled', true); 
            row.find('.add-dec-row-btn').prop('disabled', true);
            
            if (selectedPos !== undefined && selectedPos !== '') {
                allDesignations.forEach(d => { 
                    if (parseInt(d.position) <= parseInt(selectedPos)) {
                        let sel = (d.id == prevToVal) ? 'selected' : '';
                        desigToSelect.append(`<option value="${d.id}" data-pos="${d.position}" ${sel}>${d.designation_name} (Pos: ${d.position})</option>`); 
                    }
                });
                desigToSelect.prop('disabled', false);
                if (desigToSelect.val()) desigToSelect.trigger('change');
            }
        });

        $(document).off('change', '.dec-desig-to').on('change', '.dec-desig-to', function() {
            let row = $(this).closest('tr');
            if ($(this).val() !== '') row.find('.add-dec-row-btn').prop('disabled', false); 
            else row.find('.add-dec-row-btn').prop('disabled', true); 
        });

        $(document).off('click', '.add-dec-row-btn').on('click', '.add-dec-row-btn', function() {
            let currentRow = $(this).closest('tr');
            let sponsorId = currentRow.find('.dec-member-select').val();
            if (!sponsorId) return alert('Select downline first!'); 
            $(this).hide(); currentRow.find('.split-dec-row-btn').hide();
            window.addDeclarationRow(sponsorId, window.declarationMaxPos, false);
        });

        $(document).off('click', '.remove-dec-row-btn').on('click', '.remove-dec-row-btn', function() {
            let row = $(this).closest('tr');
            let prevRow = row.prev('tr');
            prevRow.find('.add-dec-row-btn').show();
            if (prevRow.find('.dec-com-type').val() !== 'both' && prevRow.attr('data-is-split') !== 'true') {
                prevRow.find('.split-dec-row-btn').show();
            }
            row.remove();
        });

        // 4. SAVE FINAL FORM
       $('#saveDeclarationBtn').off('click').on('click', function() {
            let isValid = true; let declarationData = [];
            $('#declarationBody tr').not('.locked-row').not('#topup_btn_row').each(function() {
                let memId = $(this).find('.dec-member-select').val(); 
                let dFrom = $(this).find('.dec-desig-from').val(); 
                let dTo = $(this).find('.dec-desig-to').val();
                let cType = $(this).find('.dec-com-type').val() || 'both'; 
                
                if (!memId || !dFrom || !dTo || !cType) isValid = false; 
                else declarationData.push({ member_id: memId, designation_from: dFrom, designation_to: dTo, discount_type: cType });
            });
            
            $('#declarationBody tr.locked-row').each(function() {
                declarationData.push({ member_id: $(this).data('member'), designation_from: $(this).data('from'), designation_to: $(this).data('to'), discount_type: $(this).data('type') || 'both' });
            });

            if (!isValid) return Swal.fire('Error', 'Please fill all required fields.', 'error');
            if (declarationData.length === 0) return Swal.fire('Error', 'No data to save.', 'error');

            let isQuickCustomerModalOpen = $('#customerModal').hasClass('show');
            let custIds = $('#edit_id').val() || '';
            let custIdString = Array.isArray(custIds) ? custIds.join(',') : (custIds || '');
            let thId = $('#unified_team_head_id').val() || $('#f_team_head').val();

            if (isQuickCustomerModalOpen && !custIdString) custIdString = '0';
            else if (!custIdString) return Swal.fire('Error', 'Select a customer first.', 'error');

            let btn = $(this); btn.text('Saving...').prop('disabled', true);
            $.post('/api/v1/declarations/save-declaration', {
                rows: declarationData, customer_ids: custIdString, team_head_id: thId, _token: $('meta[name="csrf-token"]').attr('content')
            }, function(res) {
                if (res.status === 'success') {
                    $('#f_declaration_token').val(res.token_no); $('#declarationModal').modal('hide');
                    if (isQuickCustomerModalOpen) {
                        $('#btnOpenDeclaration').removeClass('btn-warning').addClass('btn-success text-white').html('<i class="fas fa-check-circle me-1"></i> Attached');
                        Swal.fire('Success', 'Declaration attached to customer form!', 'success');
                    }
                } else { Swal.fire('Error', res.message || 'Saving failed', 'error'); }
            }).always(function() { btn.text('Save & Attach Declaration').prop('disabled', false); });
        });

          
// 🔥 NAYA: Unified File Preview Function 🔥
function renderFilePreviews(data) {
    $('.file-preview-wrapper').hide().find('.preview-content').empty();
    
    let fileFields = [
        'aadharcard', 'pancard', 'bank_passbook_pdf', 'drivinglicense', 'passport', 'passport_photo',
        'tenthmarksheet', 'twelvethmarksheet', 'graduationcertificate', 'pgcertificate', 'otherdoc',
        'nom_aadharcard', 'nom_pancard', 'nom_bankpassbook', 'nom_drivinglicense', 'nom_passport',
        'nom_passport_photo', 'nom_tenthmarksheet', 'nom_twelvethmarksheet', 'nom_graduationcertificate',
        'nom_pgcertificate', 'nom_otherdoc'
    ];

    fileFields.forEach(function(field) {
        let filePath = data[field];
        let input = $(`#customerForm input[name="${field}"]`);
        
        if (input.length > 0 && filePath) {
            let wrapper = input.next('.file-preview-wrapper');
            let content = wrapper.find('.preview-content');
            let fullUrl = filePath.startsWith('/') ? filePath : '/' + filePath;
            let ext = filePath.split('.').pop().toLowerCase();
            let imageExts = ['jpg', 'jpeg', 'png', 'webp', 'bmp'];
            
            if (imageExts.includes(ext)) {
                content.html(`<img src="${fullUrl}" style="max-height:90px; border-radius:6px; object-fit:contain;">`);
            } else {
                let icon = ext === 'pdf' ? 'fa-file-pdf text-danger' : 'fa-file-alt text-primary';
                content.html(`<div class="d-flex align-items-center gap-2 fw-bold text-dark px-2"><i class="fas ${icon} fs-3"></i><a href="${fullUrl}" target="_blank" class="text-decoration-none" style="font-size:12px;">View Document</a></div>`);
            }
            wrapper.show();
        }
    });
}



// 1. AADHAR AUTO-FILL TRIGGER
$('#f_aadhar').on('input blur', function() {
    let aadhar = $(this).val();
    if (aadhar.length === 12) {
        $.ajax({
            url: '/api/v1/customers/check-aadhar',
            type: 'POST',
            headers: { 'Authorization': 'Bearer ' + apiToken },
            data: { aadhar_number: aadhar },
            success: function(res) {
                // Aadhar check ajax ke success me is part ko replace karein:
if (res.exists) {
    let data = res.data;
    
    $('#is_old_customer').prop('checked', true);
    $('#old_customer_code').val(data.customer_code);

    // 🔥 FIX: Select2 ke liye naya Option banake append karna padta hai
    if (data.company) {
        let compOption = new Option(data.company.company_name, data.company_id, true, true);
        $('#f_company').empty().append(compOption).trigger('change');
    }
    
    if (data.branch) {
        let branchOption = new Option(data.branch.branch_name, data.branch_id, true, true);
        $('#f_branch').empty().append(branchOption).trigger('change');
    } else {
        $('#f_branch').empty().append(new Option('Head Office', '', true, true)).trigger('change');
    }
    
    if (data.team_head) {
        let thName = data.team_head_member ? data.team_head_member.member_name : '';
        let thText = thName ? `${thName} (${data.team_head})` : data.team_head;
        let thOption = new Option(thText, data.team_head, true, true);
        $('#f_team_head').empty().append(thOption).trigger('change');
        $('#team_head_search_input').val(thText);
        $('#btnOpenDeclaration').prop('disabled', false).removeClass('btn-secondary').addClass('btn-warning');
    }
    
    if (data.member_id) {
        let memOption = new Option(data.member_id, data.member_id, true, true);
        $('#f_member_id').empty().append(memOption).trigger('change');
        $('#member_search_input').val(data.member_id); 
    }

    // Aadhar autofill ke baad password aur latest ID series generate karne ke liye
    generatePassword();
    if (data.company_id) {
        fetchNewID(data.company_id);
    }

    // ====== GENDER RADIO SELECTOR ======
if (data.gender) {
    $('input[name="gender"]').prop('checked', false);
    $(`input[name="gender"][value="${data.gender}"]`).prop('checked', true);
}

// ====== MARITAL STATUS RADIO SELECTOR ======
if (data.marital_status) {
    $('input[name="marital_status"]').prop('checked', false);
    $(`input[name="marital_status"][value="${data.marital_status}"]`).prop('checked', true);

    // Anniversary wrapper toggle check
    if (data.marital_status === 'Married') {
        $('#wrap_anniversary').show();
        $('#f_anniversary').val(data.date_of_anniversary || '');
    } else {
        $('#wrap_anniversary').hide();
        $('#f_anniversary').val('');
    }
}


   Object.keys(data).forEach(key => {
    let input = $(`#customerForm [name="${key}"]`);
    // ✅ ADDED: && input.attr('type') !== 'radio'
    if (input.length && input.attr('type') !== 'file' && input.attr('type') !== 'radio' && !['branch_id', 'company_id', 'member_id', 'customer_id', 'password', 'registration_date'].includes(key)) {
        if(typeof data[key] !== 'object') {
            input.val(data[key]);
        }
    }
});
                    // 🔥 EXPLICIT BANK DETAILS BINDING 🔥
                    $('#f_bank_branch').val(data.bank_branch_text || (typeof data.branch === 'string' ? data.branch : ''));
                    $('#f_acc_name').val(data.account_name || '');
                    $('#f_acc_no').val(data.account_no || '');
                    $('#f_acc_type').val(data.account_type || '');
                    $('#f_bank_name').val(data.bank_name || '');
                    $('#f_ifsc').val(data.ifsc_code || '');
                    
                    if (data.gender) $(`input[name="gender"][value="${data.gender}"]`).prop('checked', true);
                    if (data.marital_status) $(`input[name="marital_status"][value="${data.marital_status}"]`).prop('checked', true);
                    
                    // 🔥 SHOW DOCUMENTS PREVIEW 🔥
                    renderFilePreviews(data);

                   showMessage("Old customer details auto-filled successfully!", "success");
    fetchNewID(); 
}
            }
        });
    }
});



$(document).off('change', '#same_as_comm').on('change', '#same_as_comm', function() {
    if($(this).is(':checked')) {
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
        $('#corr_ward_no, #corr_mohalla, #corr_panchayat, #corr_po, #corr_ps, #corr_block, #corr_district, #corr_state, #corr_pincode, #corr_landmark').val('');
    }
});

$(document).on('keyup change', '#comm_ward_no, #comm_mohalla, #comm_panchayat, #comm_po, #comm_ps, #comm_block, #comm_district, #comm_state, #comm_pincode, #comm_landmark', function() {
    if($('#same_as_comm').is(':checked')) {
        let fieldName = $(this).attr('id').replace('comm_', 'corr_');
        $('#' + fieldName).val($(this).val());
    }
});







        });
    </script>
@endpush
