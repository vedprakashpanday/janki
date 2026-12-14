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
            margin-bottom: 0.25rem;
        }

        /* Overlap-Free Document Preview Box */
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

        .created-badge {
            background-color: #e0e7ff;
            color: #2b6cb0;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            border: 1px solid #c3dafe;
        }

        .dataTables_wrapper,
        .dataTables_filter {
            position: relative;
            z-index: 1;
        }

        @media (max-width: 767.98px) {

            #customerForm .form-control,
            #customerForm .form-select {
                min-height: 40px;
                font-size: 14px;
            }

            .cust-page-header h4 {
                font-size: 1.1rem;
            }
        }
    </style>

    @php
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

        $canExport =
            $isGod ||
            in_array('cust_dir_export', $perms) ||
            in_array('customer_export', $perms) ||
            in_array('export', $perms);
        $canPrint =
            $isGod ||
            in_array('cust_dir_print', $perms) ||
            in_array('customer_print', $perms) ||
            in_array('print', $perms);
    @endphp

    <div class="container-fluid p-0 pb-5">
        <!-- Page Header (Mobile: Icons Only | Tablet & Desktop: Icon + Label) -->
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3 mb-md-4 cust-page-header">
            <div>
                <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">
                    <i class="fas fa-users text-primary me-2"></i>Customer Directory
                </h4>
                <p class="text-secondary small d-none d-md-block mb-0">All-time customer records &amp; declarations</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-info px-3 py-2 shadow-sm rounded-3 text-white" id="customPrintBtn"
                    style="display: none;" title="Print List">
                    <i class="fas fa-print"></i>
                    <span class="d-none d-md-inline ms-1">Print</span>
                </button>

                <button type="button" class="btn btn-success px-3 py-2 shadow-sm rounded-3" id="customExcelBtn"
                    style="display: none;" title="Export Excel">
                    <i class="fas fa-file-excel"></i>
                    <span class="d-none d-md-inline ms-1">Excel</span>
                </button>

                <a href="/{{ request()->segment(1) }}/bookings/create" class="btn btn-success px-3 py-2 shadow-sm rounded-3"
                    id="newBookingBtn" style="display: none;" title="New Booking">
                    <i class="fas fa-file-signature"></i>
                    <span class="d-none d-md-inline ms-1">New Booking</span>
                </a>

                <button type="button" class="btn text-white px-3 py-2 shadow-sm rounded-3 secured-item" id="addCustomerBtn"
                    data-permission="cust_dir_add" style="background-color: var(--brand-primary);"
                    onclick="openModal('add')" title="Register Customer">
                    <i class="fas fa-plus"></i>
                    <span class="d-none d-md-inline ms-1">Register Customer</span>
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
                    placeholder="Search Customer...">
            </div>
        </div>

        <!-- Desktop & Tablet DataTable -->
        <div class="card border-0 shadow-sm rounded-3 d-none d-md-block">
            <div class="card-body p-3 p-lg-4">
                <div class="table-responsive">
                    <table id="customerTable" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <th style="width: 40px;" class="text-center">#</th>
                                <th>CUST ID</th>
                                <th>Branch Info</th>
                                <th>Name</th>
                                <th>Mobile</th>
                                <th>Status</th>
                                <th>Created By</th>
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

        <!-- Mobile Cards -->
        <div id="mobileCardsContainer" class="d-block d-md-none"></div>

        <!-- Mobile Load More -->
        <div class="text-center mt-2 mb-4 d-block d-md-none">
            <button type="button" id="btnLoadMore" class="btn btn-primary rounded-pill px-4 shadow-sm"
                style="display: none; background-color: var(--brand-primary);">
                <i class="fas fa-chevron-down me-1"></i> Load More
            </button>
        </div>
    </div>

    <!-- Floating Bulk Action Bar (Mobile: Icons Only | Tablet & Desktop: Icon + Label) -->
    <div id="floatingBulkAction"
        class="position-fixed bottom-0 start-50 translate-middle-x mb-3 mb-md-4 shadow-lg rounded-pill px-3 px-md-4 py-2 py-md-3 bg-white d-none"
        style="z-index: 1050; border: 1px solid var(--border-color); width: auto; max-width: 95vw;">
        <div class="d-flex align-items-center justify-content-between gap-2 gap-md-3">
            <span class="fw-bold text-dark small text-nowrap">
                <span id="selectedCount" class="text-primary fs-6">0</span>
                <span class="d-none d-md-inline ms-1">Selected</span>
            </span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-2 px-md-3 rounded-pill"
                    id="selectAllDbBtn" title="Select All">
                    <i class="fas fa-check-double"></i>
                    <span class="d-none d-md-inline ms-1">Select All</span>
                </button>
                <button type="button" class="btn btn-sm btn-danger fw-bold px-2 px-md-3 rounded-pill secured-item"
                    data-permission="cust_dir_delete" id="bulkDeleteBtn" title="Delete Selected">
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

    <!-- ADD / EDIT CUSTOMER MODAL -->
    <div class="modal fade" id="customerModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom-0">
                    <h5 class="modal-title fw-bold" id="modalTitle" style="color: var(--sidebar-bg);">
                        <i class="fas fa-user-plus me-2 text-primary"></i> New Customer Registration
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <form id="customerForm" enctype="multipart/form-data">
                        <input type="hidden" id="edit_id">

                        <ul class="nav nav-tabs px-3 px-md-4 pt-3 bg-light" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-personal" type="button">
                                    <i class="fas fa-user"></i><span class="d-none d-sm-inline ms-1">Personal Info</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-bank"
                                    type="button">
                                    <i class="fas fa-university"></i><span class="d-none d-sm-inline ms-1">Bank
                                        Details</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-nominee"
                                    type="button">
                                    <i class="fas fa-user-shield"></i><span class="d-none d-sm-inline ms-1">Nominee
                                        Info</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-docs"
                                    type="button">
                                    <i class="fas fa-file-upload"></i><span
                                        class="d-none d-sm-inline ms-1">Documents</span>
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content p-3 p-md-4">
                            <!-- TAB 1: PERSONAL -->
                            <div class="tab-pane fade show active" id="tab-personal">
                                <div class="row g-3 mb-4 pb-3 border-bottom" id="standardFormFields">
                                    <div class="col-12 bg-white shadow-sm rounded p-3 border border-primary">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-12 col-md-6">
                                                <label class="form-label text-primary small fw-bold">
                                                    <i class="fas fa-id-card me-1"></i> Aadhar Number (12 Digits) <span
                                                        class="text-danger">*</span>
                                                </label>
                                                <input type="text" name="aadhar_number"
                                                    class="form-control border-primary fw-bold req-field" id="f_aadhar"
                                                    maxlength="12" inputmode="numeric"
                                                    placeholder="Enter 12 Digit Aadhar Number (Auto-checks)" required>
                                            </div>
                                            <div class="col-12 col-md-6 mt-1 mt-md-4" id="aadharCheckMsg"></div>
                                        </div>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-3" id="wrap_company">
                                        <label class="form-label text-secondary small">Select Company <span
                                                class="text-danger">*</span></label>
                                        <select name="company_id" id="f_company" class="form-select select2-ajax"
                                            style="width: 100%;" required>
                                            <option value="">Search Company...</option>
                                        </select>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-3" id="wrap_branch">
                                        <label class="form-label text-secondary small">Select Branch <span
                                                class="text-info">(Blank for HO)</span></label>
                                        <select name="branch_id" id="f_branch" class="form-select select2-ajax"
                                            style="width: 100%;">
                                            <option value="">Search Branch...</option>
                                        </select>
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <label class="form-label text-secondary small">Customer ID <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="customer_id"
                                            class="form-control fw-bold text-primary bg-light" id="f_cust_id">
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <label class="form-label text-secondary small">Customer Code <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="customer_code"
                                            class="form-control fw-bold text-success bg-light" id="f_cust_code">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-3 status-div" style="display: none;">
                                        <label class="form-label text-secondary small">Customer Status <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select fw-bold" name="status" id="f_status">
                                            <option value="active" class="text-success">Active</option>
                                            <option value="pending" class="text-warning">Pending</option>
                                            <option value="inactive" class="text-danger">Inactive</option>
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-6 position-relative">
                                        <label class="form-label text-secondary small">Team Head <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group shadow-sm">
                                            <select name="team_head" id="f_team_head"
                                                class="form-select select2-ajax fw-bold border-warning"
                                                style="width: 68%;" required>
                                                <option value="">Search Team Head...</option>
                                            </select>
                                            <button type="button" class="btn btn-warning fw-bold px-2 px-md-3 text-dark"
                                                id="btnOpenDeclaration" disabled style="width: 32%;">
                                                <i class="fas fa-sitemap"></i><span
                                                    class="d-none d-sm-inline ms-1">Form</span>
                                            </button>
                                        </div>
                                        <input type="hidden" name="declaration_token" id="f_declaration_token">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label text-secondary small">Associate Member (Optional)</label>
                                        <select name="member_id" id="f_member_id" class="form-select select2-ajax"
                                            style="width: 100%;">
                                            <option value="">Search Member...</option>
                                        </select>
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <label class="form-label text-secondary small">Login Password <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="password"
                                            class="form-control fw-bold text-danger bg-light" id="f_password" required>
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <label class="form-label text-secondary small">Registration Date <span
                                                class="text-danger">*</span></label>
                                        <input type="date" name="registration_date" class="form-control"
                                            id="f_joining" required>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Name in Full <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="customer_name" class="form-control req-field" id="f_name" required
                                            autocomplete="off"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Father's Name <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="father_name" class="form-control req-field" id="f_father" required>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Mother's Name</label><input
                                            type="text" name="mothers_name" class="form-control" id="f_mother">
                                    </div>
                                    <div class="col-6 col-md-4"><label
                                            class="form-label text-secondary small">Occupation</label><input
                                            type="text" name="occupation" class="form-control" id="f_occupation">
                                    </div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Date of
                                            Birth <span class="text-danger">*</span></label><input type="date"
                                            name="dob" class="form-control req-field" id="f_dob" required></div>
                                    <div class="col-6 col-md-4">
                                        <label class="form-label text-secondary small d-block">Gender <span
                                                class="text-danger">*</span></label>
                                        <div class="form-check form-check-inline mt-2"><input
                                                class="form-check-input req-field" type="radio" name="gender"
                                                value="Male" id="gender_male" required><label class="form-check-label"
                                                for="gender_male">Male</label></div>
                                        <div class="form-check form-check-inline mt-2"><input
                                                class="form-check-input req-field" type="radio" name="gender"
                                                value="Female" id="gender_female" required><label
                                                class="form-check-label" for="gender_female">Female</label></div>
                                        <div class="form-check form-check-inline mt-2"><input
                                                class="form-check-input req-field" type="radio" name="gender"
                                                value="Others" id="gender_other" required><label class="form-check-label"
                                                for="gender_other">Others</label></div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <label class="form-label text-secondary small d-block">Marital Status <span
                                                class="text-danger">*</span></label>
                                        <div class="form-check form-check-inline mt-2"><input
                                                class="form-check-input marital-radio req-field" type="radio"
                                                name="marital_status" value="Married" id="ms_married" required><label
                                                class="form-check-label" for="ms_married">Married</label></div>
                                        <div class="form-check form-check-inline mt-2"><input
                                                class="form-check-input marital-radio req-field" type="radio"
                                                name="marital_status" value="Unmarried" id="ms_unmarried" required><label
                                                class="form-check-label" for="ms_unmarried">Unmarried</label></div>
                                        <div class="form-check form-check-inline mt-2"><input
                                                class="form-check-input marital-radio req-field" type="radio"
                                                name="marital_status" value="Other" id="ms_other" required><label
                                                class="form-check-label" for="ms_other">Other</label></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4 d-none" id="wrap_spouse"><label
                                            class="form-label text-secondary small">Spouse's Name</label><input
                                            type="text" name="spouse_name" class="form-control" id="f_spouse"></div>
                                    <div class="col-12 col-sm-6 col-md-4 d-none" id="wrap_anniversary"><label
                                            class="form-label text-secondary small">Date of Anniversary</label><input
                                            type="date" name="date_of_anniversary" class="form-control"
                                            id="f_anniversary"></div>
                                    <div class="col-6 col-md-4"><label
                                            class="form-label text-secondary small">Nationality</label><input
                                            type="text" name="nationality" class="form-control" value="Indian"
                                            readonly></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Contact No.
                                            (+91) <span class="text-danger">*</span></label><input type="text"
                                            name="customer_mobile" class="form-control req-field" id="f_mobile"
                                            maxlength="10" inputmode="numeric" required></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Alternate
                                            Mobile No.</label><input type="text" name="alternate_mobile"
                                            class="form-control" id="f_alt_mobile" maxlength="10" inputmode="numeric">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Email ID</label><input type="email"
                                            name="customer_email" class="form-control" id="f_email"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">PAN NO. <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="pan_number" class="form-control text-uppercase req-field"
                                            id="f_pan" maxlength="10" required></div>

                                    <!-- Communication Address -->
                                    <div class="col-12 mt-4">
                                        <h6 class="text-primary fw-bold border-bottom pb-2 mb-2"><i
                                                class="fas fa-map-marker-alt me-1"></i> Communication Address <span
                                                class="text-danger">*</span></h6>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Ward
                                            No/House No. <span class="text-danger">*</span></label><input type="text"
                                            name="comm_ward_no" id="comm_ward_no" class="form-control req-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Mohalla/Village <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_mohalla" id="comm_mohalla" class="form-control req-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Panchayat
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="comm_panchayat" id="comm_panchayat" class="form-control req-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Post Office
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="comm_po" id="comm_po" class="form-control req-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Police
                                            Station <span class="text-danger">*</span></label><input type="text"
                                            name="comm_ps" id="comm_ps" class="form-control req-field" required></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_block" id="comm_block" class="form-control req-field" required>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">District
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="comm_district" id="comm_district" class="form-control req-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_state" id="comm_state" class="form-control req-field" required>
                                    </div>
                                    <div class="col-6"><label class="form-label text-secondary small">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_pincode" id="comm_pincode" class="form-control req-field"
                                            maxlength="6" inputmode="numeric" required></div>
                                    <div class="col-6"><label class="form-label text-secondary small">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_landmark" id="comm_landmark" class="form-control req-field"
                                            required></div>

                                    <!-- Correspondence Address -->
                                    <div class="col-12 mt-3 mb-2 border-top pt-3">
                                        <div class="form-check">
                                            <input class="form-check-input border-primary shadow-sm" type="checkbox"
                                                id="same_as_comm">
                                            <label class="form-check-label fw-bold text-primary small"
                                                for="same_as_comm">Same as Communication Address</label>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Ward
                                            No/House No. <span class="text-danger">*</span></label><input type="text"
                                            name="corr_ward_no" id="corr_ward_no" class="form-control req-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Mohalla/Village <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_mohalla" id="corr_mohalla" class="form-control req-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Panchayat
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_panchayat" id="corr_panchayat" class="form-control req-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Post Office
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_po" id="corr_po" class="form-control req-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Police
                                            Station <span class="text-danger">*</span></label><input type="text"
                                            name="corr_ps" id="corr_ps" class="form-control req-field" required></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_block" id="corr_block" class="form-control req-field" required>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">District
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_district" id="corr_district" class="form-control req-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_state" id="corr_state" class="form-control req-field" required>
                                    </div>
                                    <div class="col-6"><label class="form-label text-secondary small">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_pincode" id="corr_pincode" class="form-control req-field"
                                            maxlength="6" inputmode="numeric" required></div>
                                    <div class="col-6"><label class="form-label text-secondary small">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_landmark" id="corr_landmark" class="form-control req-field"
                                            required></div>
                                </div>
                            </div>

                            <!-- TAB 2: BANK DETAILS (Optional) -->
                            <div class="tab-pane fade" id="tab-bank">
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                                    <h6 class="text-primary fw-bold mb-0"><i class="fas fa-university me-1"></i> Bank
                                        Account Details (Optional)</h6>
                                    <button type="button" class="btn btn-sm btn-outline-primary fw-bold"
                                        id="addBankRowBtn">
                                        <i class="fas fa-plus"></i><span class="d-none d-sm-inline ms-1">Add Bank</span>
                                    </button>
                                </div>
                                <div id="bankRowsContainer"></div>
                            </div>

                            <!-- TAB 3: NOMINEE INFO (Father Name & Aadhar Optional) -->
                            <div class="tab-pane fade" id="tab-nominee">
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Nominee Name <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nominee_name" class="form-control req-field" id="f_nom_name" required>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Relation <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nominee_relation" class="form-control req-field" id="f_nom_relation"
                                            placeholder="e.g. Father, Wife" required></div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Father's Name</label><input
                                            type="text" name="nominee_father_name" class="form-control"
                                            id="f_nom_father"></div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Date of Birth</label><input
                                            type="date" name="nominee_dob" class="form-control" id="f_nom_dob"></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Nominee
                                            Mobile No <span class="text-danger">*</span></label><input type="text"
                                            name="nominee_mobile" class="form-control req-field" id="f_nom_mobile"
                                            maxlength="10" inputmode="numeric" required></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Alternate
                                            Mobile No</label><input type="text" name="nominee_alternate_mobile"
                                            class="form-control" id="f_nom_alt_mobile" maxlength="10"
                                            inputmode="numeric"></div>
                                    <div class="col-12 col-md-4"><label class="form-label text-secondary small">Nominee
                                            Email Id</label><input type="email" name="nominee_email"
                                            class="form-control" id="f_nom_email"></div>
                                    <div class="col-6"><label class="form-label text-secondary small">Nominee
                                            Aadhar</label><input type="text" name="nominee_aadhar"
                                            class="form-control" id="f_nom_aadhar" maxlength="12" inputmode="numeric">
                                    </div>
                                    <div class="col-6"><label class="form-label text-secondary small">Nominee
                                            PAN</label><input type="text" name="nominee_pan"
                                            class="form-control text-uppercase" id="f_nom_pan" maxlength="10"></div>

                                    <!-- Nominee Communication Address -->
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
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Pincode</label><input type="text"
                                            name="nom_comm_pincode" class="form-control nom-comm-field" maxlength="6"
                                            inputmode="numeric"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Landmark</label><input type="text"
                                            name="nom_comm_landmark" class="form-control nom-comm-field"></div>

                                    <!-- Nominee Correspondence Address -->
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
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Pincode</label><input type="text"
                                            name="nom_corr_pincode" class="form-control nom-corr-field" maxlength="6"
                                            inputmode="numeric"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label small text-secondary">Landmark</label><input type="text"
                                            name="nom_corr_landmark" class="form-control nom-corr-field"></div>
                                </div>
                            </div>

                            <!-- TAB 4: DOCUMENTS (Nominee Aadhar PDF Optional) -->
                            <div class="tab-pane fade" id="tab-docs">
                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                        class="fas fa-user-circle me-1"></i> Customer Documents</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Upload Aadhar Card (.pdf) <span
                                                class="text-danger">*</span></label><input type="file"
                                            name="aadharcard" class="form-control form-control-sm req-doc"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Upload PAN Card (.pdf) <span
                                                class="text-danger">*</span></label><input type="file" name="pancard"
                                            class="form-control form-control-sm req-doc" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Upload Bank Passbook (.pdf) <span
                                                class="text-danger">*</span></label><input type="file"
                                            name="bank_passbook_pdf" class="form-control form-control-sm req-doc"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Upload Driving License
                                            (.pdf)</label><input type="file" name="drivinglicense"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Upload Passport (.pdf)</label><input
                                            type="file" name="passport" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Passport Size Photo (Img) <span
                                                class="text-danger">*</span></label><input type="file"
                                            name="passport_photo" class="form-control form-control-sm req-doc"
                                            accept="image/jpeg,image/png,image/webp"></div>

                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Customer Signature (5KB-20KB,
                                            Img)</label><input type="file" name="signature_photo"
                                            id="f_cust_signature_photo"
                                            class="form-control form-control-sm cust-sig-input"
                                            accept="image/jpeg,image/png,image/webp"></div>

                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">10th Marksheet (.pdf)</label><input
                                            type="file" name="tenthmarksheet" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">12th Marksheet (.pdf)</label><input
                                            type="file" name="twelvethmarksheet" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Graduation Cert (.pdf)</label><input
                                            type="file" name="graduationcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">PG Certificate (.pdf)</label><input
                                            type="file" name="pgcertificate" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Other Documents (.pdf)</label><input
                                            type="file" name="otherdoc" class="form-control form-control-sm"
                                            accept=".pdf"></div>

                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Signed KYC (.pdf)</label><input
                                            type="file" name="kyc_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>

                                </div>

                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                        class="fas fa-user-shield me-1"></i> Nominee Documents (Optional)</h6>
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Aadhar Card
                                            (.pdf)</label><input type="file" name="nom_aadharcard"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee PAN Card (.pdf)</label><input
                                            type="file" name="nom_pancard" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Bank Passbook
                                            (.pdf)</label><input type="file" name="nom_bankpassbook"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Driving License
                                            (.pdf)</label><input type="file" name="nom_drivinglicense"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Passport (.pdf)</label><input
                                            type="file" name="nom_passport" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Passport Photo
                                            (Img)</label><input type="file" name="nom_passport_photo"
                                            class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Signature (5KB-20KB,
                                            Img)</label><input type="file" name="nom_signature_photo"
                                            id="f_cust_nom_signature_photo"
                                            class="form-control form-control-sm cust-sig-input"
                                            accept="image/jpeg,image/png,image/webp">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee 10th Marksheet
                                            (.pdf)</label><input type="file" name="nom_tenthmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee 12th Marksheet
                                            (.pdf)</label><input type="file" name="nom_twelvethmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Graduation Cert
                                            (.pdf)</label><input type="file" name="nom_graduationcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee PG Certificate
                                            (.pdf)</label><input type="file" name="nom_pgcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Other Docs (.pdf)</label><input
                                            type="file" name="nom_otherdoc" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                </div>
                            </div>
                        </div>

                        <div
                            class="modal-footer bg-light border-top-0 d-flex justify-content-between align-items-center gap-2">
                            <button type="button" class="btn btn-secondary px-3 px-md-4"
                                data-bs-dismiss="modal">Cancel</button>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-secondary px-3 px-md-4 d-none"
                                    id="custPrevBtn">
                                    <i class="fas fa-arrow-left"></i><span class="d-none d-sm-inline ms-1">Previous</span>
                                </button>
                                <button type="button" class="btn btn-primary px-3 px-md-4 fw-bold shadow-sm"
                                    id="custSaveNextBtn">
                                    <span>Save &amp; Next</span><i class="fas fa-arrow-right ms-1"></i>
                                </button>
                                <button type="submit" class="btn text-white px-4 px-md-5 shadow-sm fw-medium d-none"
                                    style="background-color: var(--brand-primary);" id="saveBtn">Save Customer</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- MODERN VIEW MODAL -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header text-white border-bottom-0 rounded-top-4"
                    style="background: linear-gradient(135deg, #1e3a8a, #3b82f6);">
                    <h5 class="modal-title fw-bold"><i class="fas fa-id-card-alt me-2"></i> Customer Profile Overview</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 p-md-4" style="background-color: #f8fafc;">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6 secure-view-element">
                            <div class="card h-100 border-0 shadow-sm rounded-3 border-start border-4 border-primary">
                                <div class="card-body p-3">
                                    <h6 class="fw-bold text-primary mb-3"><i class="fas fa-key me-1"></i> Login
                                        Credentials</h6>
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
                                    <h6 class="fw-bold text-info mb-3"><i class="fas fa-building me-1"></i> Branch Details
                                    </h6>
                                    <div class="d-flex flex-column">
                                        <span class="text-muted small fw-semibold mb-1">Assigned Branch &amp;
                                            Company</span>
                                        <span id="v_branch" class="fw-bold text-dark" style="font-size:14px;"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-3 mb-4">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="fw-bold text-secondary mb-0"><i class="fas fa-user-circle me-2"></i>Personal
                                Information</h6>
                        </div>
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-6 col-md-4 mb-3"><label class="text-muted small fw-semibold mb-1">Full
                                        Name</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_name"></h6>
                                </div>
                                <div class="col-6 col-md-4 mb-3 secure-view-element"><label
                                        class="text-muted small fw-semibold mb-1">Mobile Number</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_mobile"></h6>
                                </div>
                                <div class="col-12 col-md-4 mb-3 secure-view-element"><label
                                        class="text-muted small fw-semibold mb-1">Email ID</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_email"></h6>
                                </div>
                                <div class="col-6 col-md-4 mb-3"><label class="text-muted small fw-semibold mb-1">Aadhar
                                        No.</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_aadhar"></h6>
                                </div>
                                <div class="col-6 col-md-4 mb-3"><label class="text-muted small fw-semibold mb-1">PAN
                                        No.</label>
                                    <h6 class="fw-bold text-dark mb-0 text-uppercase" id="v_pan"></h6>
                                </div>
                                <div class="col-6 col-md-4 mb-3"><label
                                        class="text-muted small fw-semibold mb-1">Registration Date</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_joining"></h6>
                                </div>
                                <div class="col-6 col-md-4 mb-3"><label
                                        class="text-muted small fw-semibold mb-1">Father's Name</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_father"></h6>
                                </div>
                                <div class="col-6 col-md-4 mb-3"><label
                                        class="text-muted small fw-semibold mb-1">Marital Status</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_marital"></h6>
                                </div>
                                <div class="col-6 col-md-4 mb-3" id="view_spouse_wrap"><label
                                        class="text-muted small fw-semibold mb-1">Spouse's Name</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_spouse"></h6>
                                </div>
                                <div class="col-6 col-md-4 mb-3" id="view_anniversary_wrap" style="display:none;">
                                    <label class="text-muted small fw-semibold mb-1">Date of Anniversary</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_anniversary"></h6>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-3 secure-view-element">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="fw-bold text-secondary mb-0"><i class="fas fa-user-shield me-2"></i>Nominee Basic
                                Info</h6>
                        </div>
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-12 col-md-4 mb-3 mb-md-0"><label
                                        class="text-muted small fw-semibold mb-1">Nominee Name</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_nom_name"></h6>
                                </div>
                                <div class="col-6 col-md-4 mb-3 mb-md-0"><label
                                        class="text-muted small fw-semibold mb-1">Relation</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_nom_relation"></h6>
                                </div>
                                <div class="col-6 col-md-4"><label class="text-muted small fw-semibold mb-1">Nominee
                                        Mobile</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_nom_mobile"></h6>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 bg-white rounded-bottom-4">
                    <button type="button" class="btn btn-secondary px-4 fw-bold rounded-pill shadow-sm"
                        data-bs-dismiss="modal">Close</button>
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
                    <p id="responseModalMessage" class="mb-0 fw-medium"
                        style="word-wrap: break-word; font-size: 14px;"></p>
                </div>
                <div class="modal-footer border-top-0 justify-content-center pb-4">
                    <button type="button" class="btn px-5 text-white fw-bold shadow-sm" id="responseModalBtn"
                        data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- DECLARATION FORM MODAL -->
    <div class="modal fade" id="declarationModal" tabindex="-1" style="z-index: 1060;">
        <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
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
                            <tbody id="declarationBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top-0 d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 fw-bold rounded-pill" data-bs-dismiss="modal"
                        id="skipDeclarationBtn">Skip For Now</button>
                    <button type="button" class="btn btn-success px-4 px-md-5 fw-bold shadow-sm rounded-pill"
                        id="saveDeclarationBtn">Save Declaration Form</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Aadhar Autofill Confirmation Modal -->
    <div class="modal fade" id="custAadharAutofillModal" data-bs-backdrop="static" tabindex="-1"
        style="z-index: 1075;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-user-check me-1"></i> Existing Customer Found
                    </h6>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1 text-muted small">A previous record was found for:</p>
                    <h5 class="fw-bold text-dark mb-1" id="autofillCustName"></h5>
                    <span class="badge bg-light text-primary border mb-3" id="autofillCustCode"></span>
                    <p class="mb-0 small">Do you want to autofill all details into this form?</p>
                </div>
                <div class="modal-footer border-top-0 justify-content-center pb-3">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary px-4 fw-bold" id="confirmCustAutofillBtn">Yes,
                        Autofill</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Toggle Confirmation Modal -->
    <div class="modal fade" id="statusToggleModal" data-bs-backdrop="static" tabindex="-1"
        style="z-index: 1070;">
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
@endsection

@push('scripts')
    <script>
        window.userPerms = {!! json_encode($perms) !!};
        window.userGodMode = {{ $isGod ? 'true' : 'false' }};
        window.userContext = {!! json_encode($globalContext) !!};
        window.moduleBase = 'cust_dir';
        window.canExport = {{ $canExport ? 'true' : 'false' }};
        window.canPrint = {{ $canPrint ? 'true' : 'false' }};
    </script>

    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            $.fn.dataTable.ext.errMode = 'none';

            const apiToken = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') ||
                localStorage.getItem('member_token') || '';
            const ajaxHeaders = apiToken ? {
                'Authorization': 'Bearer ' + apiToken
            } : {};
            const CUST_TABS = ['#tab-personal', '#tab-bank', '#tab-nominee', '#tab-docs'];
            const ALL_FILE_FIELDS = [
                'aadharcard', 'pancard', 'bank_passbook_pdf', 'drivinglicense', 'passport', 'passport_photo',
                'signature_photo', 'tenthmarksheet', 'twelvethmarksheet', 'graduationcertificate',
                'pgcertificate', 'otherdoc', 'kyc_pdf',
                'nom_aadharcard', 'nom_pancard', 'nom_bankpassbook', 'nom_drivinglicense', 'nom_passport',
                'nom_passport_photo', 'nom_signature_photo', 'nom_tenthmarksheet', 'nom_twelvethmarksheet',
                'nom_graduationcertificate',
                'nom_pgcertificate', 'nom_otherdoc'
            ];


            let mode = 'add';
            let currentMobileLimit = 20;
            let isAdminPower = false;
            let showSecureData = false;
            let canCustAppr = false;
            let canCustRej = false;
            let canToggleCustStatus = false;
            let activeToggleSwitch = null;
            let selectedIds = new Set();
            let isFullDbSelected = false;
            let pendingCustAutofillData = null;
            let custAadharTimer = null;
            let lastCheckedCustAadhar = '';
            let mobileSearchTimer = null;
            let allDesignations = [];
            window.isCustTabLoading = false;
            window.rowCounter = 0;
            window.declarationMaxPos = 12;
            let isMemberLogin = false;
            let myMemberProfileId = '';
            let loggedInTeamHeadId = '';
            let loggedInTeamHeadText = '';
            let rootDeclarationSponsorId = '';


            function formatIndianDate(dateStr) {
                if (!dateStr) return 'N/A';
                let clean = dateStr.toString().split('T')[0].split(' ')[0];
                let p = clean.split('-');
                return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : clean;
            }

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

            // ========================================================
            // 1. LIVE CONTEXT & PERMISSIONS
            // ========================================================
            $.ajax({
                url: '/api/v1/context',
                type: 'GET',
                async: false,
                headers: ajaxHeaders,
                success: function(res) {
                    window.userContext = res;
                    let rLevel = (res.role_level || '').toLowerCase();
                    let pMods = res.privileged_modules || res.module_admin_powers || [];
                    let perms = res.permissions || [];
                    window.userPerms = perms;

                    isAdminPower = Boolean(
                        res.is_god || ['ceo', 'director', 'admin', 'developer', 'delegated_admin',
                            'scoped_admin'
                        ].includes(rLevel) ||
                        pMods.includes('*') || pMods.includes('customer') || pMods.includes(
                            'customers') || pMods.includes('cust_dir')
                    );
                    if (isAdminPower) window.userGodMode = true;
                    showSecureData = isAdminPower;

                    canCustAppr = Boolean(isAdminPower || perms.includes(window.moduleBase + '_appr') ||
                        perms.includes('customer_appr'));
                    canCustRej = Boolean(isAdminPower || perms.includes(window.moduleBase + '_rej') ||
                        perms.includes('customer_rej'));
                    canToggleCustStatus = Boolean(isAdminPower || canCustAppr || canCustRej);

                    if (isAdminPower) {
                        $('#bulkPermanentDeleteBtn').removeClass('d-none');
                        $('#globalFilterCard').show();
                        $('#customPrintBtn, #customExcelBtn').show();
                        loadTopFilterCompanies();
                    } else {
                        $('#globalFilterCard').hide();
                        if (perms.includes(window.moduleBase + '_print') || perms.includes('print')) $(
                            '#customPrintBtn').show();
                        if (perms.includes(window.moduleBase + '_export') || perms.includes('export'))
                            $('#customExcelBtn').show();
                    }

                    let hasBookingPerm = isAdminPower || perms.includes('bookings_add_direct') || perms
                        .includes('bookings_add_request');
                    if (hasBookingPerm) $('#newBookingBtn').show();

                    let hasDirectAdd = isAdminPower || perms.includes(window.moduleBase +
                        '_add_direct') || perms.includes(window.moduleBase + '_add');
                    let hasRequestAdd = perms.includes(window.moduleBase + '_add_request');
                    if (!hasDirectAdd && hasRequestAdd) {
                        $('#addCustomerBtn').html(
                            '<i class="fas fa-paper-plane"></i><span class="d-none d-md-inline ms-1">Request Customer</span>'
                        );
                    }

                    isMemberLogin = Boolean(!isAdminPower && (res.is_member || rLevel === 'member'));
                    myMemberProfileId = res.profile_id || '';

                    if (isMemberLogin && myMemberProfileId) {
                        $.ajax({
                            url: `/api/v1/declarations/get-upline-team-head?member_id=${encodeURIComponent(myMemberProfileId)}`,
                            type: 'GET',
                            headers: ajaxHeaders,
                            success: thRes => {
                                if (thRes.status === 'success' && thRes.data) {
                                    loggedInTeamHeadId = thRes.data.member_id;
                                    loggedInTeamHeadText =
                                        `${thRes.data.member_name} (${thRes.data.member_id})`;
                                }
                            }
                        });

                        $.ajax({
                            url: `/api/v1/bookings/check-declaration/0?profile_id=${encodeURIComponent(myMemberProfileId)}`,
                            type: 'GET',
                            headers: ajaxHeaders,
                            success: chkRes => {
                                if (chkRes && chkRes.logged_in_position) {
                                    window.declarationMaxPos = parseInt(chkRes
                                        .logged_in_position) || 12;
                                }
                            }
                        });
                    }

                }
            });

            // Load Designations for Declaration Form
            $.ajax({
                url: '/api/v1/declarations/get-all-designations',
                type: 'GET',
                headers: ajaxHeaders,
                success: res => {
                    if (res.status === 'success' && Array.isArray(res.data)) {
                        allDesignations = res.data.sort((a, b) => b.position - a.position);
                    }
                }
            });

            // ========================================================
            // 2. TOP LIVE FILTERS (Admin & Privileged Only)
            // ========================================================
            function loadTopFilterCompanies() {
                $.ajax({
                    url: '/api/v1/members/search-companies',
                    type: 'GET',
                    headers: ajaxHeaders,
                    data: {
                        q: ''
                    },
                    success: res => {
                        let opts = '<option value="">-- All Companies --</option>';
                        (res.data || []).forEach(c => opts +=
                            `<option value="${c.id}">${c.company_name}</option>`);
                        $('#filter_company_id').html(opts);
                    }
                });
            }

            $('#filter_company_id').on('change', function() {
                let cid = $(this).val(),
                    $br = $('#filter_branch_id');
                if (!cid) {
                    $br.html('<option value="">-- All Branches --</option>').prop('disabled', true);
                    if (table) table.ajax.reload();
                    return;
                }
                $br.prop('disabled', false).html('<option value="">Loading...</option>');
                $.ajax({
                    url: '/api/v1/members/search-branches',
                    type: 'GET',
                    headers: ajaxHeaders,
                    data: {
                        q: '',
                        company_id: cid
                    },
                    success: res => {
                        let opts =
                            `<option value="">-- All Branches --</option><option value="HO_${cid}">Head Office</option>`;
                        (res.data || []).forEach(b => opts +=
                            `<option value="${b.id}">${b.branch_name}</option>`);
                        $br.html(opts);
                    }
                });
                if (table) table.ajax.reload();
            });

            $('#filter_branch_id').on('change', () => {
                if (table) table.ajax.reload();
            });
            $('#resetFiltersBtn').on('click', function() {
                $('#filter_company_id').val('');
                $('#filter_branch_id').html('<option value="">-- All Branches --</option>').prop('disabled',
                    true);
                if (table) table.ajax.reload();
            });

            // ========================================================
            // 3. SELECT2 DROPDOWNS (MODAL)
            // ========================================================
            $('#f_company').select2({
                ajax: {
                    url: '/api/v1/members/search-companies',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: p => ({
                        q: p.term || ''
                    }),
                    processResults: d => ({
                        results: $.map(d.data || [], i => ({
                            text: i.company_name,
                            id: i.id
                        }))
                    })
                },
                minimumInputLength: 0,
                dropdownParent: $('#customerModal')
            }).on('select2:select', function(e) {
                let compId = e.params.data.id;
                $('#f_branch, #f_team_head, #f_member_id').empty().trigger('change');
                if (mode === 'add') fetchNewID(compId);
            });

            $('#f_branch').select2({
                ajax: {
                    url: '/api/v1/members/search-branches',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: p => ({
                        q: p.term || '',
                        company_id: $('#f_company').val()
                    }),
                    processResults: d => {
                        let res = $.map(d.data || [], i => ({
                            text: i.branch_name,
                            id: i.id
                        }));
                        if ($('#f_company').val()) res.unshift({
                            id: '',
                            text: 'Head Office'
                        });
                        return {
                            results: res
                        };
                    }
                },
                minimumInputLength: 0,
                dropdownParent: $('#customerModal')
            });

            $('#f_team_head').select2({
                ajax: {
                    url: '/api/v1/declarations/search-team-heads',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: p => {
                        let ctx = window.userContext || {};
                        return {
                            q: p.term || '',
                            company_id: $('#f_company').val(),
                            branch_id: $('#f_branch').val(),
                            role_level: ctx.role_level || (ctx.is_member ? 'member' : 'employee'),
                            profile_id: ctx.profile_id || ''
                        };
                    },
                    processResults: d => ({
                        results: $.map(d.data || [], i => ({
                            text: `${i.member_name} (${i.member_id})`,
                            id: i.member_id
                        }))
                    })
                },
                minimumInputLength: 0,
                dropdownParent: $('#customerModal')
            }).on('change', function() {
                let hasVal = Boolean($(this).val());
                $('#btnOpenDeclaration').prop('disabled', !hasVal).toggleClass('btn-warning', hasVal)
                    .toggleClass('btn-secondary', !hasVal);
            });

            $('#f_member_id').select2({
                ajax: {
                    url: '/api/v1/declarations/search-associate',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: p => ({
                        q: p.term || '',
                        company_id: $('#f_company').val(),
                        team_head_id: $('#f_team_head').val()
                    }),
                    processResults: d => ({
                        results: $.map(d.data || [], i => ({
                            text: `${i.member_name} (${i.member_id}) - ${i.company?.company_name || 'N/A'}`,
                            id: i.member_id
                        }))
                    })
                },
                minimumInputLength: 0,
                dropdownParent: $('#customerModal')
            });

            function fetchNewID(cId) {
                if (!cId) return;
                $.ajax({
                    url: `/api/v1/customers/generate-credentials?company_id=${cId}`,
                    type: 'GET',
                    headers: ajaxHeaders,
                    success: res => {
                        if (res.customer_id) $('#f_cust_id').val(res.customer_id);
                        if (res.customer_code && !$('#f_cust_code').val()) $('#f_cust_code').val(res
                            .customer_code);
                    }
                });
            }

            // ========================================================
            // 4. DATATABLE & MOBILE CARDS (ICONS-ONLY ON MOBILE)
            // ========================================================
            let table = $('#customerTable').DataTable({
                language: {
                    infoFiltered: ''
                },
                processing: true,
                serverSide: true,
                pageLength: currentMobileLimit,
                lengthMenu: [
                    [10, 20, 50, 100],
                    [10, 20, 50, 100]
                ],
                ajax: {
                    url: window.moduleBase === 'cust_dir' ? '/api/v1/customers/directory' :
                        '/api/v1/customers',
                    headers: ajaxHeaders,
                    data: function(d) {
                        d.company_id = $('#filter_company_id').val() || '';
                        d.branch_id = $('#filter_branch_id').val() || '';
                    }
                },
                dom: '<"row mb-3 align-items-center"<"col-sm-6"l><"col-sm-6 text-md-end"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>',
                columns: [{
                        data: 'id',
                        orderable: false,
                        className: 'text-center',
                        render: d =>
                            `<input type="checkbox" class="form-check-input row-checkbox" value="${d}">`
                    },
                    {
                        data: 'customer_id',
                        render: (d, t, r) =>
                            `<span class="fw-bold text-primary">${d || 'N/A'}</span><br><small class="text-muted">Code: ${r.customer_code || ''}</small>`
                    },
                    {
                        data: 'branch_id',
                        visible: showSecureData,
                        render: (d, t, r) =>
                            `<span class="fw-bold text-dark">${r.branch ? r.branch.branch_name : 'Head Office'}</span><br><small class="text-muted">${r.branch?.company?.company_name || r.company?.company_name || 'N/A'}</small>`
                    },
                    {
                        data: 'customer_name',
                        render: d => `<span class="fw-bold text-dark">${d || 'N/A'}</span>`
                    },
                    {
                        data: 'customer_mobile',
                        visible: showSecureData
                    },
                    {
                        data: 'status',
                        render: (d, t, r) => {
                            if (r.deleted_at) {
                                let delBy = r.deleted_by_name ?
                                    `<br><small class="text-muted">By: ${r.deleted_by_name}</small>` :
                                    '';
                                return `<span class="badge bg-danger"><i class="fas fa-trash"></i> Deleted</span>${delBy}`;
                            }
                            if (d === 'draft') {
                                return `<span class="badge bg-info text-dark"><i class="fas fa-pencil-alt me-1"></i>DRAFT</span>`;
                            }
                            let isActive = (d === 'active'),
                                isPending = (d === 'pending' || !d);
                            let badge = isActive ? `<span class="badge bg-success">ACTIVE</span>` :
                                (isPending ?
                                    `<span class="badge bg-warning text-dark">PENDING</span>` :
                                    `<span class="badge bg-secondary">INACTIVE</span>`);
                            let toggleHtml = canToggleCustStatus ?
                                `<div class="form-check form-switch d-inline-block ms-2 mb-0 align-middle"><input class="form-check-input status-toggle-switch" type="checkbox" style="cursor:pointer;" data-id="${r.id}" ${isActive ? 'checked' : ''}></div>` :
                                '';
                            let apprRejHtml = (isPending && (canCustAppr || canCustRej)) ?
                                `<div class="mt-1 d-flex gap-1">
                                       ${canCustAppr ? `<button type="button" class="btn btn-xs btn-success py-0 px-2" onclick="updateStatus(${r.id}, 'approve')" title="Approve"><i class="fas fa-check"></i></button>` : ''}
                                       ${canCustRej  ? `<button type="button" class="btn btn-xs btn-danger py-0 px-2" onclick="updateStatus(${r.id}, 'reject')" title="Reject"><i class="fas fa-times"></i></button>` : ''}
                                   </div>` : '';
                            return `<div><div class="d-flex align-items-center">${badge}${toggleHtml}</div>${apprRejHtml}</div>`;
                        }
                    },
                    {
                        data: 'created_by',
                        visible: showSecureData,
                        render: d => d || '-'
                    },
                    {
                        data: 'customer_code',
                        visible: false
                    },
                    {
                        data: 'team_head',
                        visible: false
                    },
                    {
                        data: 'member_id',
                        visible: false
                    },
                    {
                        data: 'id',
                        orderable: false,
                        className: 'text-end text-nowrap',
                        render: (d, t, r) => {
                            let p = window.userPerms || [];
                            let hasView = isAdminPower || p.includes(window.moduleBase + '_view');
                            let hasEdit = isAdminPower || p.includes(window.moduleBase + '_edit');
                            let hasDelete = isAdminPower || p.includes(window.moduleBase +
                                '_delete');
                            let hasRestore = isAdminPower || p.includes(window.moduleBase +
                                '_restore');
                            let btns = '';
                            if (r.deleted_at) {
                                if (hasRestore) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-success restore-btn" data-id="${d}" title="Restore"><i class="fas fa-trash-restore"></i></button>`;
                            } else {
                                if (hasView) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-info view-btn" data-id="${d}" title="View"><i class="fas fa-eye"></i></button>`;
                                if (isAdminPower) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-secondary cust-kyc-print-btn" data-id="${d}" title="Application Form / KYC"><i class="fas fa-file-pdf"></i></button>`;

                                if (hasEdit) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-primary edit-btn" data-id="${d}" title="Edit"><i class="fas fa-edit"></i></button>`;
                                if (hasDelete) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-danger delete-btn" data-id="${d}" title="Delete"><i class="fas fa-trash-alt"></i></button>`;
                            }
                            return `<div class="d-flex justify-content-end gap-1">${btns}</div>`;
                        }
                    }
                ],
                drawCallback: function() {
                    let json = this.api().ajax.json();
                    renderMobileCards(json && json.data ? json.data : []);
                    let info = this.api().page.info();
                    $('#btnLoadMore').toggle(info.length < info.recordsDisplay);
                    selectedIds.clear();
                    isFullDbSelected = false;
                    updateFloatingBar();
                }
            });

            function renderMobileCards(data) {
                let html = '';
                if (!data.length) {
                    html =
                        '<div class="text-center p-3 text-muted border rounded bg-light">No customers found.</div>';
                } else {
                    let p = window.userPerms || [];
                    let hasView = isAdminPower || p.includes(window.moduleBase + '_view');
                    let hasEdit = isAdminPower || p.includes(window.moduleBase + '_edit');
                    let hasDelete = isAdminPower || p.includes(window.moduleBase + '_delete');
                    let hasRestore = isAdminPower || p.includes(window.moduleBase + '_restore');

                    data.forEach(d => {
                        let compName = d.branch?.company?.company_name || d.company?.company_name || 'N/A';
                        let branchName = d.branch ? d.branch.branch_name : 'Head Office';
                        let isDraft = (d.status === 'draft');
                        let isActive = (d.status === 'active'),
                            isPending = (d.status === 'pending' || !d.status);
                        let badge = d.deleted_at ? `<span class="badge bg-danger">Deleted</span>` :
                            (isDraft ?
                                `<span class="badge bg-info text-dark"><i class="fas fa-pencil-alt me-1"></i>Draft</span>` :
                                (isActive ? `<span class="badge bg-success">Active</span>` : (isPending ?
                                    `<span class="badge bg-warning text-dark">Pending</span>` :
                                    `<span class="badge bg-secondary">Inactive</span>`)));
                        let mobileToggle = (!d.deleted_at && !isDraft && canToggleCustStatus) ?
                            `<div class="form-check form-switch d-inline-block ms-2 mb-0 align-middle"><input class="form-check-input status-toggle-switch" type="checkbox" style="cursor:pointer;" data-id="${d.id}" ${isActive ? 'checked' : ''}></div>` :
                            '';
                        let mobileApprRej = (!d.deleted_at && !isDraft && isPending && (canCustAppr ||
                                canCustRej)) ?
                            `<div class="mt-1 d-flex justify-content-end gap-1">
                                   ${canCustAppr ? `<button type="button" class="btn btn-xs btn-success py-0 px-2" onclick="updateStatus(${d.id}, 'approve')" title="Approve"><i class="fas fa-check"></i></button>` : ''}
                                   ${canCustRej  ? `<button type="button" class="btn btn-xs btn-danger py-0 px-2" onclick="updateStatus(${d.id}, 'reject')" title="Reject"><i class="fas fa-times"></i></button>` : ''}
                               </div>` : '';

                        // Mobile Icons-Only Action Buttons
                        let actionBtns = '';
                        if (d.deleted_at) {
                            if (hasRestore) actionBtns +=
                                `<button type="button" class="btn btn-sm btn-light text-success flex-fill restore-btn border" data-id="${d.id}" title="Restore"><i class="fas fa-trash-restore"></i></button>`;
                        } else {
                            if (hasView) actionBtns +=
                                `<button type="button" class="btn btn-sm btn-light text-info flex-fill view-btn border" data-id="${d.id}" title="View"><i class="fas fa-eye"></i></button>`;
                            if (isAdminPower) actionBtns +=
                                `<button type="button" class="btn btn-sm btn-light text-secondary flex-fill cust-kyc-print-btn border" data-id="${d.id}" title="Application Form / KYC"><i class="fas fa-file-pdf"></i></button>`;

                            if (hasEdit) actionBtns +=
                                `<button type="button" class="btn btn-sm btn-light text-primary flex-fill edit-btn border" data-id="${d.id}" title="Edit"><i class="fas fa-edit"></i></button>`;
                            if (hasDelete) actionBtns +=
                                `<button type="button" class="btn btn-sm btn-light text-danger flex-fill delete-btn border" data-id="${d.id}" title="Delete"><i class="fas fa-trash-alt"></i></button>`;
                        }

                        html += `<div class="mobile-item">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2 pb-2 border-bottom">
                                <div class="d-flex align-items-start gap-2">
                                    <input type="checkbox" class="form-check-input row-checkbox mt-1" value="${d.id}">
                                    <div>
                                        <h6 class="fw-bold text-dark mb-0">${d.customer_name || 'N/A'}</h6>
                                        <div class="small fw-bold text-primary">${d.customer_id || 'N/A'}</div>
                                    </div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <div class="d-flex align-items-center justify-content-end">${badge}${mobileToggle}</div>
                                    ${mobileApprRej}
                                </div>
                            </div>
                            ${showSecureData ? `<div class="small text-muted"><i class="fas fa-building me-1 text-primary"></i> ${compName} &bull; ${branchName}</div><div class="small text-muted"><i class="fas fa-phone me-1 text-success"></i> ${d.customer_mobile || 'N/A'}</div>` : ''}
                            <div class="mt-2 pt-2 border-top d-flex gap-2">${actionBtns || '<span class="small text-muted w-100 text-center"><i class="fas fa-lock"></i></span>'}</div>
                        </div>`;
                    });
                }
                $('#mobileCardsContainer').html(html);
            }

            $('#btnLoadMore').on('click', function() {
                currentMobileLimit += 20;
                table.page.len(currentMobileLimit).draw(false);
            });
            $('#mobileSearch').on('keyup', function() {
                clearTimeout(mobileSearchTimer);
                let v = $(this).val();
                mobileSearchTimer = setTimeout(() => table.search(v).draw(), 350);
            });

            // ========================================================
            // 5. EXPORT, PRINT & FLOATING BULK BAR
            // ========================================================
            function buildCustomerExportParams() {
                let params = new URLSearchParams({
                    type: window.moduleBase === 'cust_dir' ? 'directory' : 'daily',
                    company_id: $('#filter_company_id').val() || '',
                    branch_id: $('#filter_branch_id').val() || '',
                    token: apiToken
                });
                if (selectedIds.size > 0 && !isFullDbSelected) params.set('ids', Array.from(selectedIds).join(','));
                return params.toString();
            }

            $('#customExcelBtn').on('click', () => {
                window.location.href =
                    `/${window.location.pathname.split('/')[1] || 'admin'}/customers/export-excel?${buildCustomerExportParams()}`;
            });
            $('#customPrintBtn').on('click', () => {
                window.open(
                    `/${window.location.pathname.split('/')[1] || 'admin'}/customers/print-list?${buildCustomerExportParams()}`,
                    '_blank');
            });

            function updateFloatingBar() {
                $('#selectedCount').text(isFullDbSelected ? 'All' : selectedIds.size);
                $('#floatingBulkAction').toggleClass('d-none', !(selectedIds.size > 0 || isFullDbSelected));
            }

            $(document).on('change', '.row-checkbox', function() {
                isFullDbSelected = false;
                if ($(this).is(':checked')) selectedIds.add($(this).val());
                else selectedIds.delete($(this).val());
                updateFloatingBar();
            });

            $('#selectAllDbBtn').on('click', function() {
                isFullDbSelected = true;
                $('.row-checkbox').prop('checked', true).each(function() {
                    selectedIds.add($(this).val());
                });
                updateFloatingBar();
            });

            $('#closeFloatingBar').on('click', function() {
                isFullDbSelected = false;
                selectedIds.clear();
                $('.row-checkbox').prop('checked', false);
                updateFloatingBar();
            });

            $('#bulkDeleteBtn').on('click', function() {
                let ids = Array.from(selectedIds);
                if (!ids.length || !confirm(`Soft-delete ${ids.length} selected customers?`)) return;
                $.ajax({
                    url: '/api/v1/customers/bulk-delete',
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: {
                        ids
                    },
                    success: res => {
                        $('#closeFloatingBar').click();
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    }
                });
            });

            $('#bulkPermanentDeleteBtn').on('click', function() {
                let ids = Array.from(selectedIds);
                if (!ids.length || !confirm(
                        'WARNING: Permanently delete selected customers? This cannot be undone!')) return;
                $.ajax({
                    url: '/api/v1/customers/bulk-delete-permanent',
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: {
                        ids
                    },
                    success: res => {
                        $('#closeFloatingBar').click();
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    },
                    error: err => showMessage(err.responseJSON?.message || 'Unauthorized!', 'error')
                });
            });

            // ========================================================
            // 6. BANK ROWS (OPTIONAL - NO REQUIRED), ADDRESS SYNC & MARITAL
            // ========================================================
            window.createCustBankRowHtml = function(idx, data = {}, isFirst = false) {
                return `
                <div class="bank-row border rounded p-3 mb-3 bg-light position-relative">
                    ${!isFirst ? `<button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2 remove-bank-row"><i class="fas fa-times"></i></button>` : ''}
                    <div class="row g-3">
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Account Holder Name</label><input type="text" name="banks[${idx}][account_name]" class="form-control" value="${data.account_name || ''}"></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Bank A/c No.</label><input type="text" name="banks[${idx}][account_no]" class="form-control" value="${data.account_no || ''}"></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Account Type</label>
                            <select name="banks[${idx}][account_type]" class="form-select">
                                <option value="">-- Select --</option>
                                <option value="saving" ${(data.account_type || '').toLowerCase() === 'saving' ? 'selected' : ''}>Saving</option>
                                <option value="current" ${(data.account_type || '').toLowerCase() === 'current' ? 'selected' : ''}>Current</option>
                                <option value="cc" ${(data.account_type || '').toLowerCase() === 'cc' ? 'selected' : ''}>CC</option>
                                <option value="od" ${(data.account_type || '').toLowerCase() === 'od' ? 'selected' : ''}>OD</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Bank Name</label><input type="text" name="banks[${idx}][bank_name]" class="form-control" value="${data.bank_name || ''}"></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Branch Name</label><input type="text" name="banks[${idx}][branch]" class="form-control" value="${data.branch || data.bank_branch_text || ''}"></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">IFSC Code</label><input type="text" name="banks[${idx}][ifsc_code]" class="form-control text-uppercase" value="${data.ifsc_code || ''}"></div>
                    </div>
                </div>`;
            };

            window.renderCustBankRows = function(banksList = []) {
                $('#bankRowsContainer').empty();
                let list = (Array.isArray(banksList) && banksList.length > 0) ? banksList : [{}];
                list.forEach((b, i) => $('#bankRowsContainer').append(window.createCustBankRowHtml(i, b, i ===
                    0)));
            };

            $('#addBankRowBtn').on('click', () => $('#bankRowsContainer').append(window.createCustBankRowHtml($(
                '#bankRowsContainer .bank-row').length, {}, false)));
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

            $(document).on('change', '.marital-radio', function() {
                let v = $(this).val();
                if (v === 'Married') {
                    $('#wrap_spouse, #wrap_anniversary').removeClass('d-none').show();
                } else if (v === 'Other') {
                    $('#wrap_spouse').removeClass('d-none').show();
                    $('#wrap_anniversary').addClass('d-none').hide();
                    $('#f_anniversary').val('');
                } else {
                    $('#wrap_spouse, #wrap_anniversary').addClass('d-none').hide();
                    $('#f_spouse, #f_anniversary').val('');
                }
            });

            $('#same_as_comm').on('change', function() {
                const keys = ['ward_no', 'mohalla', 'panchayat', 'po', 'ps', 'block', 'district', 'state',
                    'pincode', 'landmark'
                ];
                keys.forEach(k => $(`#corr_${k}`).val($(this).is(':checked') ? $(`#comm_${k}`).val() : ''));
            });
            $(document).on('keyup change',
                '#comm_ward_no, #comm_mohalla, #comm_panchayat, #comm_po, #comm_ps, #comm_block, #comm_district, #comm_state, #comm_pincode, #comm_landmark',
                function() {
                    if ($('#same_as_comm').is(':checked')) $('#' + $(this).attr('id').replace('comm_', 'corr_'))
                        .val($(this).val());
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

            function parseAddressString(addrStr, prefix) {
                if (!addrStr) return;
                const map = {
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
                addrStr.split(',').forEach(part => {
                    let sp = part.split(':-');
                    if (sp.length >= 2 && map[sp[0].trim()]) {
                        let val = sp.slice(1).join(':-').trim();
                        $(`#${prefix}_${map[sp[0].trim()]}`).val(val === 'N/A' ? '' : val);
                    }
                });
            }

            function fillNomineeAddressJson(jsonObj) {
                $('.nom-comm-field, .nom-corr-field').val('');
                if (!jsonObj || typeof jsonObj !== 'object') return;
                const map = {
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
                if (jsonObj.communication_address) Object.entries(jsonObj.communication_address).forEach(([k,
                    v
                ]) => {
                    if (map[k]) $(`input[name="nom_comm_${map[k]}"]`).val(v || '');
                });
                if (jsonObj.correspondence_address) Object.entries(jsonObj.correspondence_address).forEach(([k,
                    v
                ]) => {
                    if (map[k]) $(`input[name="nom_corr_${map[k]}"]`).val(v || '');
                });
            }

            // ========================================================
            // 7. OVERLAP-FREE FILE PREVIEWS, PASSWORD & AADHAR AUTOFILL
            // ========================================================
            $('input[type="file"]').each(function() {
                $(this).after(
                    '<div class="file-preview-wrapper"><button type="button" class="btn btn-danger remove-preview-btn" title="Remove"><i class="fas fa-times"></i></button><div class="preview-content text-center"></div></div>'
                );
            });

            $(document).on('change', 'input[type="file"]', function() {
                let file = this.files[0],
                    wrapper = $(this).next('.file-preview-wrapper'),
                    content = wrapper.find('.preview-content');
                if (file) {
                    if (file.type.startsWith('image/')) {
                        let r = new FileReader();
                        r.onload = e => {
                            content.html(
                                `<img src="${e.target.result}" style="max-height:70px; max-width:100%; border-radius:6px; object-fit:contain;">`
                            );
                            wrapper.slideDown();
                        };
                        r.readAsDataURL(file);
                    } else {
                        content.html(
                            `<div class="d-flex align-items-center gap-2 text-start"><i class="fas fa-file-pdf text-danger flex-shrink-0"></i><span class="preview-filename fw-bold text-dark" title="${file.name}">${file.name}</span></div>`
                        );
                        wrapper.slideDown();
                    }
                } else wrapper.slideUp();
            });

            $(document).on('click', '.remove-preview-btn', function() {
                let w = $(this).closest('.file-preview-wrapper');
                w.prev('input[type="file"]').val('');
                w.slideUp();
            });

            function renderFilePreviews(data, addOldHidden = false) {
                $('.file-preview-wrapper').hide().find('.preview-content').empty();
                $('.old-doc-hidden').remove();
                ALL_FILE_FIELDS.forEach(field => {
                    let filePath = data[field],
                        input = $(`#customerForm input[name="${field}"]`);
                    if (input.length && filePath) {
                        if (addOldHidden) $('#customerForm').append(
                            `<input type="hidden" name="old_${field}" class="old-doc-hidden" value="${filePath}">`
                        );
                        let wrapper = input.next('.file-preview-wrapper'),
                            content = wrapper.find('.preview-content');
                        let fullUrl = filePath.startsWith('/') ? filePath : '/' + filePath;
                        let ext = filePath.split('.').pop().toLowerCase();
                        content.html(['jpg', 'jpeg', 'png', 'webp', 'bmp'].includes(ext) ?
                            `<img src="${fullUrl}" style="max-height:70px; max-width:100%; border-radius:6px; object-fit:contain;">` :
                            `<div class="d-flex align-items-center gap-2"><i class="fas fa-file-pdf text-danger flex-shrink-0"></i><a href="${fullUrl}" target="_blank" class="preview-filename fw-bold text-decoration-none">View Document</a></div>`
                        );
                        wrapper.show();
                    }
                });
            }

            function generatePassword() {
                if (mode === 'edit') return;
                let name = ($('#f_name').val() || '').trim(),
                    aad = ($('#f_aadhar').val() || '').replace(/\D/g, '');
                if (name.length >= 3 && aad.length >= 4) {
                    $('#f_password').val(name.charAt(0).toUpperCase() + name.substring(1, 3).toLowerCase() + '@' +
                        aad.slice(-4));
                }
            }
            $('#f_name, #f_aadhar').on('input', generatePassword);

            $('#f_aadhar').on('input', function() {
                clearTimeout(custAadharTimer);
                let v = $(this).val().replace(/\D/g, '').slice(0, 12);
                $(this).val(v);
                if (mode !== 'add' || v.length !== 12) {
                    lastCheckedCustAadhar = '';
                    $('#aadharCheckMsg').empty();
                    return;
                }
                if (v === lastCheckedCustAadhar) return;
                custAadharTimer = setTimeout(() => {
                    lastCheckedCustAadhar = v;
                    $('#aadharCheckMsg').html(
                        '<span class="text-info small"><i class="fas fa-spinner fa-spin me-1"></i>Checking...</span>'
                    );
                    $.ajax({
                        url: '/api/v1/customers/check-aadhar',
                        type: 'POST',
                        headers: ajaxHeaders,
                        data: {
                            aadhar_number: v
                        },
                        success: res => {
                            if (res.exists && res.data) {
                                pendingCustAutofillData = res.data;
                                $('#autofillCustName').text(res.data.customer_name ||
                                    'Customer');
                                $('#autofillCustCode').text(res.data.customer_code ||
                                    '');
                                $('#aadharCheckMsg').html(
                                    '<span class="text-success small fw-bold"><i class="fas fa-check-circle me-1"></i>Existing record found!</span>'
                                );
                                $('#custAadharAutofillModal').modal('show');
                            } else {
                                pendingCustAutofillData = null;
                                $('#aadharCheckMsg').empty();
                            }
                        },
                        error: () => $('#aadharCheckMsg').empty()
                    });
                }, 500);
            });

            $('#confirmCustAutofillBtn').on('click', function() {
                if (pendingCustAutofillData) {
                    populateCustomerForm(pendingCustAutofillData, true);
                    $('#edit_id').val('');
                }
                $('#custAadharAutofillModal').modal('hide');
            });

            function populateCustomerForm(cust, isAutofill = false) {
                if (cust.company_id && cust.company) $('#f_company').empty().append(new Option(cust.company
                    .company_name, cust.company_id, true, true)).trigger('change');
                if (cust.branch_id && cust.branch) $('#f_branch').empty().append(new Option(cust.branch.branch_name,
                    cust.branch_id, true, true)).trigger('change');
                else $('#f_branch').empty().append(new Option('Head Office', '', true, true)).trigger('change');

                if (cust.team_head) {
                    let thText = cust.team_head_member ?
                        `${cust.team_head_member.member_name} (${cust.team_head})` : cust.team_head;
                    $('#f_team_head').empty().append(new Option(thText, cust.team_head, true, true)).trigger(
                        'change');
                }
                if (cust.member_id) $('#f_member_id').empty().append(new Option(cust.member_id, cust.member_id,
                    true, true)).trigger('change');

                Object.keys(cust).forEach(key => {
                    if (['id', 'company_id', 'branch_id', 'team_head', 'member_id', 'status', 'customer_id',
                            'customer_code', 'password', 'communication_address', 'correspondence_address',
                            'nominee_address_json'
                        ].includes(key)) return;
                    let input = $(`#customerForm [name="${key}"]`);
                    if (input.length && input.attr('type') !== 'file' && input.attr('type') !== 'radio' &&
                        typeof cust[key] !== 'object' && cust[key] !== null) {
                        input.val(cust[key]);
                    }
                });

                parseAddressString(cust.communication_address || '', 'comm');
                parseAddressString(cust.correspondence_address || '', 'corr');
                if (cust.communication_address && cust.communication_address === cust.correspondence_address) $(
                    '#same_as_comm').prop('checked', true);
                fillNomineeAddressJson(cust.nominee_address_json);

                let banksList = (cust.banks && cust.banks.length) ? cust.banks : (cust.account_no ? [{
                    account_name: cust.account_name,
                    account_no: cust.account_no,
                    account_type: cust.account_type,
                    bank_name: cust.bank_name,
                    branch: cust.bank_branch_text || cust.branch,
                    ifsc_code: cust.ifsc_code
                }] : [{}]);
                window.renderCustBankRows(banksList);

                if (cust.gender) $(`input[name="gender"][value="${cust.gender.trim()}"]`).prop('checked', true);
                if (cust.marital_status) $(`input[name="marital_status"][value="${cust.marital_status.trim()}"]`)
                    .prop('checked', true).trigger('change');

                renderFilePreviews(cust, isAutofill);

                if (isAutofill) {
                    $('#f_cust_code').val(cust.customer_code || '');
                    if (cust.company_id) fetchNewID(cust.company_id);
                    generatePassword();
                } else {
                    $('#f_cust_id').val(cust.customer_id || '');
                    $('#f_cust_code').val(cust.customer_code || '');
                    $('#f_password').val(cust.password || '');
                    if (cust.status) $('#f_status').val(cust.status);
                }
            }

            // ========================================================
            // 8. OPEN MODAL, STEPPER, SUBMIT, VIEW, DELETE, STATUS
            // ========================================================
            function isCustTabValid(tabSelector, highlight = false) {
                let valid = true,
                    checkedRadios = {};
                $(`${tabSelector} .is-invalid`).removeClass('is-invalid');
                $(`${tabSelector} .req-field, ${tabSelector} .req-doc`).each(function() {
                    let el = $(this);
                    if (el.closest('.d-none').length) return;
                    let name = el.attr('name') || el.attr('id'),
                        ok = true;
                    if (el.attr('type') === 'radio') {
                        if (checkedRadios[name]) return;
                        checkedRadios[name] = true;
                        ok = $(`${tabSelector} [name="${name}"]:checked`).length > 0;
                    } else if (el.attr('type') === 'file') {
                        ok = (el[0].files && el[0].files.length > 0) || Boolean($(
                            `#customerForm input[name="old_${name}"]`).val()) || el.next(
                            '.file-preview-wrapper').is(':visible');
                    } else {
                        ok = (el.val() || '').toString().trim() !== '';
                    }
                    if (!ok) {
                        valid = false;
                        if (highlight) el.addClass('is-invalid');
                        else return false;
                    }
                });
                return valid;
            }

            function updateCustStepper() {
                let activeTab = $('#customerModal .nav-tabs .nav-link.active').attr('data-bs-target');
                let idx = CUST_TABS.indexOf(activeTab);
                $('#custPrevBtn').toggleClass('d-none', idx <= 0);
                $('#custSaveNextBtn').toggleClass('d-none', idx === CUST_TABS.length - 1);
                $('#saveBtn').toggleClass('d-none', idx !== CUST_TABS.length - 1);
            }

            $('#customerModal .nav-tabs button[data-bs-toggle="tab"]').on('show.bs.tab', function(e) {
                if (window.isCustTabLoading) return;
                let tIdx = CUST_TABS.indexOf($(e.target).attr('data-bs-target'));
                let cIdx = CUST_TABS.indexOf($(e.relatedTarget).attr('data-bs-target'));
                if (tIdx > cIdx) {
                    for (let i = 0; i < tIdx; i++) {
                        if (!isCustTabValid(CUST_TABS[i], true)) {
                            e.preventDefault();
                            showMessage(
                                'Please fill all mandatory (*) fields before moving to the next tab.',
                                'error');
                            return;
                        }
                    }
                }
            }).on('shown.bs.tab', updateCustStepper);

            $('#custSaveNextBtn').on('click', function() {
                let activeTab = $('#customerModal .nav-tabs .nav-link.active').attr('data-bs-target');
                let idx = CUST_TABS.indexOf(activeTab);
                if (!isCustTabValid(activeTab, true)) {
                    let firstErr = $(`${activeTab} .is-invalid`).first();
                    if (firstErr.length) firstErr[0].scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                    return;
                }

                let btn = $(this);
                let origHtml = btn.html();
                btn.prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin me-1"></i> Saving Draft...');

                let formData = new FormData($('#customerForm')[0]);
                formData.append('is_draft', '1');
                formData.set('company_id', $('#f_company').val() || '');
                let branchVal = $('#f_branch').val() || '';
                formData.set('branch_id', (branchVal && branchVal.startsWith('HO_')) ? '' : branchVal);
                formData.set('team_head', $('#f_team_head').val() || '');
                formData.set('member_id', $('#f_member_id').val() || '');


                let id = $('#edit_id').val();
                let url = id ? `/api/v1/customers/${id}` : '/api/v1/customers';
                if (id) formData.append('_method', 'PUT');

                $.ajax({
                    url,
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        if (res.data && res.data.id) {
                            $('#edit_id').val(res.data.id);
                            mode = 'edit';
                        }
                        table.ajax.reload(null, false);
                        if (idx < CUST_TABS.length - 1) {
                            $(`#customerModal button[data-bs-target="${CUST_TABS[idx + 1]}"]`)
                                .tab('show');
                        }
                    },
                    error: err => showMessage(err.responseJSON?.message || 'Draft save failed!',
                        'error'),
                    complete: () => btn.prop('disabled', false).html(origHtml)
                });
            });

            $('#custPrevBtn').on('click', function() {
                let idx = CUST_TABS.indexOf($('#customerModal .nav-tabs .nav-link.active').attr(
                    'data-bs-target'));
                if (idx > 0) $(`#customerModal button[data-bs-target="${CUST_TABS[idx - 1]}"]`).tab('show');
            });

            window.openModal = function(type, id = null) {
                mode = type;
                $('#customerForm')[0].reset();
                $('#customerForm .is-invalid').removeClass('is-invalid');
                $('#f_company, #f_branch, #f_team_head, #f_member_id').empty().trigger('change');
                $('#edit_id, #f_cust_id, #f_cust_code, #f_declaration_token').val('');
                $('.file-preview-wrapper').hide().find('.preview-content').empty();
                $('.old-doc-hidden').remove();
                $('#aadharCheckMsg').empty();
                $('#wrap_spouse, #wrap_anniversary').addClass('d-none');
                lastCheckedCustAadhar = '';
                pendingCustAutofillData = null;

                window.isCustTabLoading = true;
                $('#customerModal .nav-tabs button:first').tab('show');
                window.isCustTabLoading = false;
                updateCustStepper();
                window.renderCustBankRows([{}]);

                if (type === 'add') {
                    $('#modalTitle').html(
                        '<i class="fas fa-user-plus me-2 text-primary"></i> Register Customer');
                    $('#saveBtn').text('Save Customer');
                    $('.status-div').hide();
                    $('#btnOpenDeclaration').prop('disabled', true).removeClass(
                        'btn-warning btn-success text-white').addClass('btn-secondary').html(
                        '<i class="fas fa-sitemap"></i><span class="d-none d-sm-inline ms-1">Form</span>');

                    $('#f_company, #f_branch, #f_team_head, #f_member_id').prop('disabled', false);

                    if (!isAdminPower && window.userContext && window.userContext.company_id) {
                        let uCompId = window.userContext.company_id;
                        let uBranchId = window.userContext.branch_id;

                        $.ajax({
                            url: '/api/v1/members/search-companies',
                            type: 'GET',
                            headers: ajaxHeaders,
                            data: {
                                q: ''
                            },
                            success: cRes => {
                                let foundComp = (cRes.data || []).find(c => c.id == uCompId);
                                let compLabel = foundComp ? foundComp.company_name :
                                    'Assigned Company';
                                $('#f_company').empty().append(new Option(compLabel, uCompId, true,
                                        true))
                                    .trigger('change').prop('disabled', true);
                                fetchNewID(uCompId);
                            }
                        });

                        if (uBranchId) {
                            $.ajax({
                                url: '/api/v1/members/search-branches',
                                type: 'GET',
                                headers: ajaxHeaders,
                                data: {
                                    q: '',
                                    company_id: uCompId
                                },
                                success: bRes => {
                                    let foundBr = (bRes.data || []).find(b => b.id == uBranchId);
                                    let brLabel = foundBr ? foundBr.branch_name : 'Assigned Branch';
                                    $('#f_branch').empty().append(new Option(brLabel, uBranchId,
                                            true, true))
                                        .trigger('change').prop('disabled', true);
                                }
                            });
                        } else {
                            $('#f_branch').empty().append(new Option('Head Office', '', true, true))
                                .trigger('change').prop('disabled', true);
                        }
                    }

                    if (isMemberLogin && myMemberProfileId) {
                        // Member ke liye sirf uska Team Head lock rahega
                        if (loggedInTeamHeadId) {
                            $('#f_team_head').empty()
                                .append(new Option(loggedInTeamHeadText, loggedInTeamHeadId, true, true))
                                .trigger('change')
                                .prop('disabled', true);
                            $('#btnOpenDeclaration').prop('disabled', false)
                                .removeClass('btn-secondary').addClass('btn-warning');
                        } else {
                            $.ajax({
                                url: `/api/v1/declarations/get-upline-team-head?member_id=${encodeURIComponent(myMemberProfileId)}`,
                                type: 'GET',
                                headers: ajaxHeaders,
                                success: thRes => {
                                    if (thRes.status === 'success' && thRes.data) {
                                        loggedInTeamHeadId = thRes.data.member_id;
                                        loggedInTeamHeadText =
                                            `${thRes.data.member_name} (${thRes.data.member_id})`;
                                        $('#f_team_head').empty()
                                            .append(new Option(loggedInTeamHeadText,
                                                loggedInTeamHeadId, true, true))
                                            .trigger('change')
                                            .prop('disabled', true);
                                        $('#btnOpenDeclaration').prop('disabled', false)
                                            .removeClass('btn-secondary').addClass('btn-warning');
                                    }
                                }
                            });
                        }

                        // Associate Member me default khud ka naam rahega, par dropdown open rahega taaki direct/indirect downline bhi chun sake
                        let myDispName = `${window.userContext.name || 'Self'} (${myMemberProfileId})`;
                        $('#f_member_id').empty()
                            .append(new Option(myDispName, myMemberProfileId, true, true))
                            .trigger('change')
                            .prop('disabled', false);
                    }


                } else {
                    $('#modalTitle').html('<i class="fas fa-edit me-2 text-primary"></i> Edit Customer');
                    $('#saveBtn').text('Update Customer');
                    $('.status-div').show();
                    $.ajax({
                        url: `/api/v1/customers/${id}`,
                        type: 'GET',
                        headers: ajaxHeaders,
                        success: res => {
                            if (res.data) {
                                $('#edit_id').val(res.data.id);
                                populateCustomerForm(res.data, false);
                            }
                        }
                    });
                }

                $('#customerModal').modal('show');
            };

            $('#customerForm').on('submit', function(e) {
                e.preventDefault();
                if (!isCustTabValid('#tab-docs', true)) {
                    showMessage('Please upload all mandatory (*) Customer documents.', 'error');
                    return;
                }
                let formData = new FormData(this);
                formData.append('is_draft', '0');
                formData.set('company_id', $('#f_company').val() || '');
                let branchVal = $('#f_branch').val() || '';
                formData.set('branch_id', (branchVal && branchVal.startsWith('HO_')) ? '' : branchVal);
                formData.set('team_head', $('#f_team_head').val() || '');
                formData.set('member_id', $('#f_member_id').val() || '');


                let id = $('#edit_id').val();
                let url = mode === 'add' ? '/api/v1/customers' : `/api/v1/customers/${id}`;
                if (mode === 'edit') formData.append('_method', 'PUT');

                let btn = $('#saveBtn'),
                    orig = btn.text();
                btn.prop('disabled', true).text('Saving...');
                $.ajax({
                    url,
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: res => {
                        $('#customerModal').modal('hide');
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    },
                    error: err => showMessage(err.responseJSON?.message || 'Something went wrong!',
                        'error'),
                    complete: () => btn.prop('disabled', false).text(orig)
                });
            });

            $(document).on('click', '.edit-btn', function() {
                openModal('edit', $(this).data('id'));
            });

            $(document).on('click', '.view-btn', function() {
                $.ajax({
                    url: `/api/v1/customers/${$(this).data('id')}`,
                    type: 'GET',
                    headers: ajaxHeaders,
                    success: res => {
                        let d = res.data;
                        if (!showSecureData) $('.secure-view-element').hide();
                        else $('.secure-view-element').show();

                        $('#v_cust_id').text(d.customer_id || 'N/A');
                        $('#v_password').text(d.password || 'N/A');
                        $('#v_branch').text(d.branch ?
                            `${d.branch.company?.company_name || 'Company'} - ${d.branch.branch_name}` :
                            `${d.company?.company_name || 'Company'} (Head Office)`);
                        $('#v_name').text(d.customer_name || 'N/A');
                        $('#v_mobile').text(d.customer_mobile || 'N/A');
                        $('#v_email').text(d.customer_email || 'N/A');
                        $('#v_aadhar').text(d.aadhar_number || 'N/A');
                        $('#v_pan').text(d.pan_number || 'N/A');
                        $('#v_joining').text(formatIndianDate(d.registration_date));
                        $('#v_father').text(d.father_name || 'N/A');
                        $('#v_marital').text(d.marital_status || 'N/A');
                        $('#v_spouse').text(d.spouse_name || 'N/A');

                        if ((d.marital_status || '').toLowerCase() === 'married') {
                            $('#view_spouse_wrap').show();
                            $('#view_anniversary_wrap').toggle(Boolean(d.date_of_anniversary));
                            $('#v_anniversary').text(formatIndianDate(d.date_of_anniversary));
                        } else {
                            $('#view_spouse_wrap, #view_anniversary_wrap').hide();
                        }
                        $('#v_nom_name').text(d.nominee_name || 'N/A');
                        $('#v_nom_relation').text(d.nominee_relation || 'N/A');
                        $('#v_nom_mobile').text(d.nominee_mobile || 'N/A');
                        $('#viewModal').modal('show');
                    }
                });
            });

            $(document).on('click', '.delete-btn', function() {
                if (!confirm('Move this customer to trash?')) return;
                $.ajax({
                    url: `/api/v1/customers/${$(this).data('id')}`,
                    type: 'DELETE',
                    headers: ajaxHeaders,
                    success: res => {
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    }
                });
            });

            $(document).on('click', '.restore-btn', function() {
                if (!confirm('Restore this customer?')) return;
                $.ajax({
                    url: `/api/v1/customers/${$(this).data('id')}/restore`,
                    type: 'POST',
                    headers: ajaxHeaders,
                    success: res => {
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    }
                });
            });

            window.updateStatus = function(id, action) {
                if (!confirm(`Are you sure you want to ${action} this customer?`)) return;
                $.ajax({
                    url: `/api/v1/customers/${id}/status`,
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: {
                        action
                    },
                    success: res => {
                        showMessage(res.message, 'success');
                        table.ajax.reload(null, false);
                    },
                    error: err => showMessage(err.responseJSON?.message || 'Unauthorized!', 'error')
                });
            };

            $(document).on('change', '.status-toggle-switch', function() {
                let sw = $(this),
                    id = sw.data('id');
                if (sw.is(':checked')) postCustomerStatus(id, 'active', sw);
                else {
                    activeToggleSwitch = sw;
                    $('#status_target_id').val(id);
                    $('#statusToggleModal').modal('show');
                }
            });
            $('.status-choice-btn').on('click', function() {
                let id = $('#status_target_id').val(),
                    chosen = $(this).data('status');
                $('#statusToggleModal').modal('hide');
                postCustomerStatus(id, chosen, activeToggleSwitch);
                activeToggleSwitch = null;
            });
            $('#cancelStatusModalBtn').on('click', function() {
                if (activeToggleSwitch) {
                    activeToggleSwitch.prop('checked', true);
                    activeToggleSwitch = null;
                }
            });

            function postCustomerStatus(id, status, sw) {
                $.ajax({
                    url: `/api/v1/customers/${id}/status`,
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: {
                        status
                    },
                    success: res => {
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    },
                    error: err => {
                        if (sw) sw.prop('checked', !sw.is(':checked'));
                        showMessage(err.responseJSON?.message || 'Unauthorized!', 'error');
                    }
                });
            }

            // ========================================================
            // 9. DECLARATION FORM MODAL (SPLIT + DIRECT/INDIRECT CHAIN BREAK)
            // ========================================================
            window.getMaxPosForCommissionType = function(currentRow, commType, isFirstHeadRow = false) {
                let ceiling = isMemberLogin ? (window.declarationMaxPos || 12) : 12;
                if (isFirstHeadRow) return ceiling;

                let minPlotToPos = null;
                let minConstToPos = null;
                let currentMemId = currentRow.find('.dec-member-select').val();

                currentRow.prevAll('tr').each(function() {
                    let r = $(this);
                    let rMemId = r.find('.dec-member-select').val();

                    // Same member ki split row ho to plot vs construction ko aapas me block na kare
                    if (currentMemId && rMemId && currentMemId.toString() === rMemId.toString()) {
                        return true;
                    }

                    let rType = r.find('.dec-com-type').val() || 'plot';
                    let posAttr = r.find('.dec-desig-to option:selected').data('pos');
                    let rToPos = (posAttr !== undefined && posAttr !== '') ? parseInt(posAttr) : null;

                    if (rToPos !== null && !isNaN(rToPos)) {
                        if (rType === 'plot' || rType === 'both') {
                            if (minPlotToPos === null || rToPos < minPlotToPos) minPlotToPos = rToPos;
                        }
                        if (rType === 'construction' || rType === 'both') {
                            if (minConstToPos === null || rToPos < minConstToPos) minConstToPos =
                            rToPos;
                        }
                    }
                });

                let allowedMax = ceiling;
                if (commType === 'plot') {
                    if (minPlotToPos !== null) allowedMax = minPlotToPos - 1;
                } else if (commType === 'construction') {
                    if (minConstToPos !== null) allowedMax = minConstToPos - 1;
                } else if (commType === 'both') {
                    let pLimit = minPlotToPos !== null ? (minPlotToPos - 1) : ceiling;
                    let cLimit = minConstToPos !== null ? (minConstToPos - 1) : ceiling;
                    allowedMax = Math.min(pLimit, cLimit);
                }

                return Math.min(allowedMax, ceiling);
            };

            window.refreshRowDesigFrom = function(row) {
                let isFirstHeadRow = (row.attr('data-is-root') === 'true');
                let cType = row.find('.dec-com-type').val() || 'plot';
                let allowedMaxPos = window.getMaxPosForCommissionType(row, cType, isFirstHeadRow);

                let $from = row.find('.dec-desig-from');
                let prevVal = $from.val();
                let opts = '<option value="">-- From --</option>';

                allDesignations.forEach(d => {
                    if (parseInt(d.position) <= allowedMaxPos) {
                        let sel = (d.id == prevVal) ? 'selected' : '';
                        opts +=
                            `<option value="${d.id}" data-pos="${d.position}" ${sel}>${d.designation_name} (Pos: ${d.position})</option>`;
                    }
                });

                $from.html(opts);
                if (!$from.val()) {
                    row.find('.dec-desig-to').html('<option value="">-- To --</option>').prop('disabled', true);
                    row.find('.add-dec-row-btn').prop('disabled', true);
                } else {
                    $from.trigger('change');
                }
            };

            $('#btnOpenDeclaration').on('click', function() {
                let thId = $('#f_team_head').val(),
                    thName = $('#f_team_head option:selected').text();
                if (!thId) return Swal.fire('Error', 'Select a Team Head first!', 'error');

                if ($('#f_declaration_token').val()) {
                    $('#declarationModal').modal('show');
                    return;
                }

                $('#declarationBody').empty();
                window.rowCounter = 0;

                if (isMemberLogin && myMemberProfileId) {
                    // Member login: Row 1 me khud Member aur niche direct/indirect sabhi downline select kar sakega
                    rootDeclarationSponsorId = myMemberProfileId;
                    let selfLabel = `${window.userContext.name || 'My Self'} (${myMemberProfileId})`;
                    window.addDeclarationRow(myMemberProfileId, window.declarationMaxPos, true, selfLabel);
                } else {
                    // Admin / Employee / Director: Row 1 me Team Head aur niche uske direct/indirect downline
                    rootDeclarationSponsorId = thId;
                    window.addDeclarationRow(thId, 12, true, thName);
                }

                $('#declarationModal').modal('show');
            });

            window.addDeclarationRow = function(parentSponsorId, maxPos, isFirstRow = false, firstRowName = '',
                forceType = '', isSplitRow = false) {
                window.rowCounter++;
                let rowId = `dec_row_${window.rowCounter}`;
                let defaultType = forceType ? forceType : 'plot';
                let showSplitBtn = (defaultType !== 'both' && !isSplitRow);
                let isRootMember = (isFirstRow && !isSplitRow && $('#declarationBody tr').length === 0);

                let html = `
                <tr id="${rowId}" data-is-root="${isRootMember ? 'true' : 'false'}" data-is-split="${isSplitRow ? 'true' : 'false'}">
                    <td><select class="form-select border-primary fw-bold dec-member-select" required><option value="">Loading...</option></select></td>
                    <td><select class="form-select dec-desig-from" required><option value="">-- From --</option></select></td>
                    <td><select class="form-select dec-desig-to" required disabled><option value="">-- To --</option></select></td>
                    <td>
                        <select class="form-select border-info fw-bold dec-com-type" required>
                            <option value="plot" ${defaultType === 'plot' ? 'selected' : ''}>Plot Only</option>
                            <option value="construction" ${defaultType === 'construction' ? 'selected' : ''}>Const. Only</option>
                            <option value="both" ${defaultType === 'both' ? 'selected' : ''}>Both (Plot+Const)</option>
                        </select>
                    </td>
                    <td class="text-center align-middle text-nowrap">
                        <button type="button" class="btn btn-sm btn-info split-dec-row-btn shadow-sm" style="${showSplitBtn ? '' : 'display:none;'}" title="Split for Const/Plot"><i class="fas fa-code-branch"></i></button>
                        <button type="button" class="btn btn-sm btn-primary add-dec-row-btn shadow-sm" disabled title="Add Downline"><i class="fas fa-plus"></i></button>
                        ${window.rowCounter > 1 ? `<button type="button" class="btn btn-sm btn-danger ms-1 remove-dec-row-btn shadow-sm"><i class="fas fa-trash"></i></button>` : ''}
                    </td>
                </tr>`;

                $('#declarationBody').append(html);
                let row = $(`#${rowId}`);

                if (isFirstRow) {
                    row.find('.dec-member-select')
                        .html(`<option value="${parentSponsorId}" selected>${firstRowName}</option>`)
                        .css('pointer-events', 'none')
                        .addClass('bg-light');
                    window.refreshRowDesigFrom(row);
                } else {
                    // Chain Break: Root sponsor (Member ya Team Head) ke direct + indirect sabhi downline load honge
                    let baseSponsor = rootDeclarationSponsorId || parentSponsorId;
                    $.ajax({
                        url: `/api/v1/declarations/get-downline?sponsor_id=${encodeURIComponent(baseSponsor)}&all_downline=1`,
                        type: 'GET',
                        headers: ajaxHeaders,
                        success: res => {
                            let opts =
                                '<option value="">-- Select Direct / Indirect Downline --</option>';
                            let list = res.data || [];
                            if (list.length === 0) {
                                opts = '<option value="">No downline member found!</option>';
                            } else {
                                list.forEach(m => {
                                    opts +=
                                        `<option value="${m.member_id}">${m.member_name} (${m.member_id})</option>`;
                                });
                            }
                            row.find('.dec-member-select').html(opts);
                            window.refreshRowDesigFrom(row);
                        }
                    });
                }
            };

            // Split Button Click (Same associate member ke liye Plot vs Construction alag cadre)
            $(document).off('click', '.split-dec-row-btn').on('click', '.split-dec-row-btn', function() {
                let currentRow = $(this).closest('tr');
                let memId = currentRow.find('.dec-member-select').val();
                let memName = currentRow.find('.dec-member-select option:selected').text();
                let currentType = currentRow.find('.dec-com-type').val();

                if (!memId) return Swal.fire('Error', 'Please select a member first.', 'warning');
                if (currentType === 'both') return Swal.fire('Info',
                    'Commission is already Both. No need to split.', 'info');

                let newType = (currentType === 'plot') ? 'construction' : 'plot';
                $(this).hide();
                currentRow.find('.add-dec-row-btn').hide();

                window.addDeclarationRow(memId, window.declarationMaxPos, true, memName, newType, true);
            });

            $(document).off('change', '.dec-member-select').on('change', '.dec-member-select', function() {
                window.refreshRowDesigFrom($(this).closest('tr'));
            });

            $(document).off('change', '.dec-com-type').on('change', '.dec-com-type', function() {
                let row = $(this).closest('tr');
                let isSplitRow = (row.attr('data-is-split') === 'true');
                if ($(this).val() === 'both' || isSplitRow) {
                    row.find('.split-dec-row-btn').hide();
                } else {
                    row.find('.split-dec-row-btn').show();
                }
                window.refreshRowDesigFrom(row);
            });

            $(document).off('change', '.dec-desig-from').on('change', '.dec-desig-from', function() {
                let row = $(this).closest('tr'),
                    pos = parseInt($(this).find('option:selected').data('pos'));
                let $to = row.find('.dec-desig-to');
                let prevTo = $to.val();

                $to.html('<option value="">-- To --</option>').prop('disabled', true);
                row.find('.add-dec-row-btn').prop('disabled', true);

                if (!isNaN(pos)) {
                    allDesignations.forEach(d => {
                        if (parseInt(d.position) <= pos) {
                            let sel = (d.id == prevTo) ? 'selected' : '';
                            $to.append(
                                `<option value="${d.id}" data-pos="${d.position}" ${sel}>${d.designation_name} (Pos: ${d.position})</option>`
                                );
                        }
                    });
                    $to.prop('disabled', false);
                    if ($to.val()) $to.trigger('change');
                }
            });

            $(document).off('change', '.dec-desig-to').on('change', '.dec-desig-to', function() {
                $(this).closest('tr').find('.add-dec-row-btn').prop('disabled', !$(this).val());
            });

            $(document).off('click', '.add-dec-row-btn').on('click', '.add-dec-row-btn', function() {
                let row = $(this).closest('tr'),
                    spId = row.find('.dec-member-select').val();
                if (!spId) return Swal.fire('Warning', 'Please select member first!', 'warning');

                $(this).hide();
                row.find('.split-dec-row-btn').hide();
                window.addDeclarationRow(spId, window.declarationMaxPos, false);
            });

            $(document).off('click', '.remove-dec-row-btn').on('click', '.remove-dec-row-btn', function() {
                let row = $(this).closest('tr');
                let prevRow = row.prev('tr');
                prevRow.find('.add-dec-row-btn').show();
                if (prevRow.find('.dec-com-type').val() !== 'both' && prevRow.attr('data-is-split') !==
                    'true') {
                    prevRow.find('.split-dec-row-btn').show();
                }
                row.remove();
            });

            $('#saveDeclarationBtn').off('click').on('click', function() {
                let valid = true,
                    rows = [];
                $('#declarationBody tr').each(function() {
                    let m = $(this).find('.dec-member-select').val(),
                        f = $(this).find('.dec-desig-from').val(),
                        t = $(this).find('.dec-desig-to').val(),
                        c = $(this).find('.dec-com-type').val();
                    if (!m || !f || !t || !c) valid = false;
                    else rows.push({
                        member_id: m,
                        designation_from: f,
                        designation_to: t,
                        discount_type: c
                    });
                });
                if (!valid || !rows.length) return Swal.fire('Error', 'Please fill all declaration rows.',
                    'error');

                let btn = $(this);
                btn.prop('disabled', true).text('Saving...');
                $.ajax({
                    url: '/api/v1/declarations/save-declaration',
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: {
                        rows,
                        customer_ids: $('#edit_id').val() || '0',
                        team_head_id: $('#f_team_head').val(),
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: res => {
                        if (res.status === 'success') {
                            $('#f_declaration_token').val(res.token_no);
                            $('#declarationModal').modal('hide');
                            $('#btnOpenDeclaration').removeClass('btn-warning btn-secondary')
                                .addClass('btn-success text-white').html(
                                    '<i class="fas fa-check-circle"></i><span class="d-none d-sm-inline ms-1">Attached</span>'
                                );
                            Swal.fire('Success', 'Declaration attached!', 'success');
                        } else Swal.fire('Error', res.message || 'Failed!', 'error');
                    },
                    complete: () => btn.prop('disabled', false).text('Save Declaration Form')
                });
            });


            // Customer Application / KYC Form Open
            $(document).on('click', '.cust-kyc-print-btn', function() {
                let id = $(this).data('id');
                let portal = window.location.pathname.split('/')[1] || 'admin';
                let token = '';

                if (portal === 'employee') {
                    token = localStorage.getItem('emp_token') || localStorage.getItem('admin_token') || '';
                } else if (portal === 'member') {
                    token = localStorage.getItem('member_token') || '';
                } else {
                    token = localStorage.getItem('admin_token') || '';
                }

                window.open(`/${portal}/customer-kyc/${id}?token=${encodeURIComponent(token)}`, '_blank');
            });

            // Customer & Nominee Signature 5KB - 20KB Frontend Check
            $(document).on('change', '.cust-sig-input', function() {
                const file = this.files[0];
                if (!file) return;
                const sizeKB = file.size / 1024;
                if (!file.type.startsWith('image/') || sizeKB < 5 || sizeKB > 20) {
                    alert('Signature sirf image (JPG/PNG/WEBP) aur 5 KB se 20 KB ke beech hona chahiye.');
                    $(this).val('');
                    $(this).next('.file-preview-wrapper').slideUp();
                }
            });
        });
    </script>
@endpush
