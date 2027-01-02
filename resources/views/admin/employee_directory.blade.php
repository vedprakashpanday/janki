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

        /* Clean Clickable Employee Name (No Underline) */
        .emp-service-record-trigger {
            color: #0f172a;
            text-decoration: none !important;
            font-weight: 700;
            cursor: pointer;
            transition: color 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .emp-service-record-trigger:hover {
            color: var(--brand-primary);
        }

        .emp-card {
            background: #fff;
            border-radius: 14px;
            border: 1px solid var(--border-color);
            padding: 14px;
            margin-bottom: 12px;
            box-shadow: 0 3px 8px rgba(15, 23, 42, 0.06);
            transition: transform 0.15s ease;
        }

        .emp-card:active {
            transform: scale(0.99);
        }

        .emp-id-badge {
            color: var(--brand-primary);
            font-weight: 700;
            font-size: 12px;
        }

        .status-active {
            background: #dcfce7;
            color: #166534;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-inactive,
        .status-terminated,
        .status-resigned {
            background: #fee2e2;
            color: #991b1b;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-transferred {
            background: #e0e7ff;
            color: #3730a3;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-pending {
            background: #fef3c7;
            color: #9a3412;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .emp-step-pills {
            gap: 6px;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }

        .emp-step-pills::-webkit-scrollbar {
            display: none;
        }

        .nav-pills .nav-link,
        .nav-tabs .nav-link {
            color: #64748b;
            font-weight: 600;
            white-space: nowrap;
            border-radius: 8px;
        }

        .nav-pills .nav-link.active,
        .nav-tabs .nav-link.active {
            background-color: var(--sidebar-bg);
            color: #fff;
            border: none;
        }

        .form-label {
            color: #475569;
            margin-bottom: 0.25rem;
            font-size: 12px;
        }

        .section-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--brand-primary);
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 6px;
            margin-bottom: 12px;
        }

        input[type="file"]::file-selector-button {
            background-color: var(--bg-light);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            border-radius: 4px;
            padding: 4px 10px;
            margin-right: 10px;
        }

        .file-preview-wrapper {
            display: none;
            position: relative;
            margin-top: 10px;
            padding: 10px;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            width: fit-content;
            max-width: 100%;
            transition: all 0.2s ease;
        }

        .remove-preview-btn {
            position: absolute;
            top: -10px;
            right: -10px;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.25);
        }

        .action-btns .btn {
            padding: 4px 8px;
            font-size: 12px;
        }

        .select2-container--default .select2-selection--single {
            height: 38px;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            display: flex;
            align-items: center;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }

        @media (max-width: 767.98px) {
            .dt-buttons {
                display: none !important;
            }

            #empForm .form-control,
            #empForm .form-select {
                min-height: 40px;
                font-size: 14px;
            }

            .emp-page-header h4 {
                font-size: 1.1rem;
            }
        }
    </style>

    <div class="container-fluid p-0 pb-5">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3 mb-md-4 emp-page-header">
            <div>
                <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">
                    <i class="fas fa-users text-primary me-2"></i>Employee Directory
                </h4>
                <p class="text-secondary small d-none d-md-block mb-0">All-time employee records, filters &amp; service
                    history</p>
            </div>

            <!-- Action Buttons (Mobile: Icons Only | Tablet & Desktop: Icon + Label) -->
            <div class="d-flex gap-2" id="topActionButtons" style="display: none;">
                <button type="button" class="btn text-white px-3 px-md-4 py-2 shadow-sm rounded-3"
                    style="background-color: #0ea5e9;" onclick="openReportFilterModal()" title="Employee Report">
                    <i class="fas fa-file-contract"></i>
                    <span class="d-none d-md-inline ms-1">Employee Report</span>
                </button>

                <button type="button" class="btn text-white px-3 px-md-4 py-2 shadow-sm rounded-3"
                    style="background-color: var(--brand-primary);" onclick="openAddModal()" title="Add Employee">
                    <i class="fas fa-user-plus"></i>
                    <span class="d-none d-md-inline ms-1">Add Employee</span>
                </button>
            </div>
        </div>


        <!-- Global Company & Branch Filter Card (Only Admin & Privileged Employee) -->
        <div class="card border-0 shadow-sm rounded-3 mb-3" id="globalFilterCard" style="display: none;">
            <div class="card-body p-3">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-sm-5 col-md-4" id="filterCompanyContainer">
                        <label class="form-label fw-bold text-secondary mb-1">
                            <i class="fas fa-industry text-primary me-1"></i> Company
                        </label>
                        <select class="form-select fw-medium text-secondary" id="filter_company" style="width: 100%;">
                            <option value="">-- All Companies --</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-5 col-md-4" id="filterBranchContainer">
                        <label class="form-label fw-bold text-secondary mb-1">
                            <i class="fas fa-building text-primary me-1"></i> Branch
                        </label>
                        <select class="form-select fw-medium text-secondary" id="filter_branch" style="width: 100%;">
                            <option value="">-- All Branches --</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-2 col-md-2">
                        <button type="button" id="resetDirFiltersBtn" class="btn btn-outline-secondary w-100"
                            style="height: 38px;" title="Reset Filters">
                            <i class="fas fa-undo"></i>
                            <span class="d-none d-md-inline ms-1">Reset</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile Search + Quick Export/Print Bar -->
        <div class="d-flex d-md-none gap-2 mb-3">
            <div class="input-group shadow-sm">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                <input type="text" id="mobileSearch" class="form-control border-start-0 ps-0"
                    placeholder="Search Employee...">
            </div>
            <button type="button" class="btn btn-success d-none shadow-sm px-3" id="mobileCustomExcelBtn"
                title="Export Excel">
                <i class="fas fa-file-excel"></i>
            </button>
            <button type="button" class="btn btn-primary d-none shadow-sm px-3" id="mobileCustomPrintBtn"
                title="Print List">
                <i class="fas fa-print"></i>
            </button>
        </div>

        <!-- Desktop & Tablet DataTable -->
        <div class="d-none d-md-block">
            <div class="card border-0 shadow-sm rounded-3 secured-item" id="desktopTableContainer"
                data-permission="emp_dir_view" style="display: none;">
                <div class="card-body p-3 p-lg-4">
                    <div class="table-responsive">
                        <table id="empTable" class="table table-hover table-custom w-100">
                            <thead>
                                <tr>
                                    <th style="width: 40px; text-align: center;">
                                        <input type="checkbox" id="selectAll" class="form-check-input border-secondary">
                                    </th>
                                    <th class="d-none">Sl No</th>
                                    <th>Emp ID</th>
                                    <th>Name</th>
                                    <th>Company &amp; Branch</th>
                                    <th class="d-none">Company</th>
                                    <th class="d-none">Branch</th>
                                    <th>Dept &amp; Role</th>
                                    <th class="d-none">Department</th>
                                    <th class="d-none">Role</th>
                                    <th class="d-none">Contact No</th>
                                    <th>Joining Date</th>
                                    <th>Stage</th>
                                    <th class="text-center">Sys Status</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile Cards View + Load More -->
        <div id="mobileViewWrapper" class="d-block d-md-none secured-item" data-permission="emp_dir_view">
            <div class="text-center text-muted my-4" id="cardsLoader">
                <i class="fas fa-spinner fa-spin fs-2 mb-2"></i><br>Loading Employees...
            </div>

            <div id="mobileCardsContainer"></div>

            <div class="text-center mt-3 mb-5" id="loadMoreContainer" style="display: none;">
                <button type="button" id="loadMoreCardsBtn"
                    class="btn text-white px-4 py-2 rounded-pill shadow-sm fw-bold"
                    style="background-color: var(--brand-primary);">
                    <i class="fas fa-arrow-down me-2"></i> Load More
                </button>
            </div>
        </div>
    </div>

    <!-- Unified Floating Bulk Action Bar (Mobile: Icons Only | Tablet & Desktop: Icon + Label) -->
    <div id="floatingEmpBulkAction"
        class="position-fixed bottom-0 start-50 translate-middle-x mb-3 mb-md-4 shadow-lg rounded-pill px-3 px-md-4 py-2 py-md-3 bg-white d-none"
        style="z-index: 1055; border: 1px solid var(--border-color); width: auto; max-width: 95vw;">
        <div class="d-flex align-items-center justify-content-between gap-2 gap-md-3">
            <span class="fw-bold text-dark small text-nowrap">
                <span id="empSelectedCount" class="text-primary fs-6">0</span>
                <span class="d-none d-md-inline ms-1">Selected</span>
            </span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-2 px-md-3 rounded-pill"
                    id="empSelectAllBtn" title="Select All">
                    <i class="fas fa-check-double"></i>
                    <span class="d-none d-md-inline ms-1">Select All</span>
                </button>
                <button type="button" class="btn btn-sm btn-danger fw-bold px-2 px-md-3 rounded-pill"
                    id="empBulkDeleteBtn" title="Delete Selected">
                    <i class="fas fa-trash-alt"></i>
                    <span class="d-none d-md-inline ms-1">Delete Selected</span>
                </button>
                <button type="button" class="btn btn-sm btn-dark fw-bold px-2 px-md-3 rounded-pill d-none"
                    id="empBulkPermanentDeleteBtn" title="Delete Permanently">
                    <i class="fas fa-skull-crossbones"></i>
                    <span class="d-none d-md-inline ms-1">Delete Permanently</span>
                </button>
            </div>
            <button type="button" class="btn-close ms-1" id="closeEmpFloatingBar" aria-label="Close"></button>
        </div>
    </div>

    <!-- Employee Add/Edit Modal (Full-screen on Mobile, XL on Tablet/Desktop) -->
    <div class="modal fade" id="employeeModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom py-3 bg-light">
                    <h5 class="modal-title fw-bold mb-0" style="color: var(--sidebar-bg);" id="modalTitle">
                        <i class="fas fa-user-plus me-2 text-primary"></i> Employee Registration
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-3 p-md-4">
                    <form id="empForm" enctype="multipart/form-data" novalidate>

                        <input type="hidden" name="id" id="edit_id">
                        <input type="hidden" name="_method" id="form_method" value="POST">
                        <input type="hidden" name="is_transfer" id="is_transfer" value="0">
                        <input type="hidden" name="transfer_old_id" id="transfer_old_id">

                        <!-- Step Navigation Pills (Mobile: Icons | Tablet+: Full Labels) -->
                        <ul
                            class="nav nav-pills emp-step-pills mb-4 bg-light p-2 rounded-3 shadow-sm flex-nowrap overflow-auto">
                            <li class="nav-item">
                                <a class="nav-link active small py-2 px-3" data-bs-toggle="tab" href="#personal"
                                    title="Personal Info">
                                    <i class="fas fa-user"></i><span class="d-none d-sm-inline ms-1">1. Personal</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link small py-2 px-3" data-bs-toggle="tab" href="#bank"
                                    title="Bank Details">
                                    <i class="fas fa-university"></i><span class="d-none d-sm-inline ms-1">2. Bank</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link small py-2 px-3" data-bs-toggle="tab" href="#nominee"
                                    title="Nominee Info">
                                    <i class="fas fa-users"></i><span class="d-none d-sm-inline ms-1">3. Nominee</span>
                                </a>
                            </li>
                                                           <li class="nav-item">
                                    <a class="nav-link small py-2 px-3" data-bs-toggle="tab" href="#healthInsurance"
                                        title="ESIC/Health Ins. Policy">
                                        <i class="fas fa-heartbeat"></i><span class="d-none d-sm-inline ms-1">4.
                                            ESIC/Health Ins. Policy</span>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link small py-2 px-3" data-bs-toggle="tab" href="#empDocs"
                                        title="Employee Docs">
                                        <i class="fas fa-file-alt"></i><span class="d-none d-sm-inline ms-1">5. Emp
                                            Docs</span>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link small py-2 px-3" data-bs-toggle="tab" href="#nomDocsStatus"
                                        title="Nominee Docs & Status">
                                        <i class="fas fa-clipboard-check"></i><span class="d-none d-sm-inline ms-1">6. Nom
                                            Docs &amp; Status</span>
                                    </a>
                                </li>

                        </ul>

                        <div class="tab-content">
                            <!-- TAB 1: PERSONAL -->
                            <div class="tab-pane fade show active" id="personal">
                                <h6 class="section-title"><i class="fas fa-user-circle me-1"></i> Employee Personal
                                    Details</h6>

                                <!-- Auto-Check Aadhar Field -->
                                <div class="row g-2 g-md-3 mb-3 p-3 bg-white border border-primary rounded-3 shadow-sm align-items-center"
                                    id="aadharCheckSectionCard">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label fw-bold text-primary mb-1">
                                            <i class="fas fa-id-card me-1"></i> Verify Aadhar Number (12 Digits)
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" name="aadhar_no" id="aadhar_no"
                                            class="form-control border-primary fw-bold auto-fill-field req-field"
                                            maxlength="12" inputmode="numeric"
                                            placeholder="Enter 12 digit Aadhar No (Auto-checks)" required>
                                    </div>
                                    <div class="col-12 col-md-6 mt-1 mt-md-4" id="aadharCheckMsg"></div>
                                </div>

                                <!-- Company, Branch, Department, Designation -->
                                <div class="row g-3 mb-3">
                                    <div class="col-12 col-sm-6 col-lg-3" id="modalCompanyContainer">
                                        <label class="form-label fw-bold">Select Company <span
                                                class="text-danger">*</span></label>
                                        <select class="form-control select2-search" id="m_company_id" name="company_id"
                                            style="width: 100%;" required>
                                            <option value="">-- Select Company --</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-3" id="modalBranchContainer">
                                        <label class="form-label fw-bold">Select Branch <span
                                                class="text-danger">*</span></label>
                                        <select class="form-control select2-search" id="m_branch_id" name="branch_id"
                                            style="width: 100%;" required>
                                            <option value="">-- Select Branch / HO --</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-3" id="modalDepartmentContainer">
                                        <label class="form-label fw-bold">Department <span
                                                class="text-danger">*</span></label>
                                        <select name="department_id" id="m_department_id"
                                            class="form-control select2-search" style="width: 100%;" required>
                                            <option value="">-- Select Company First --</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-3">
                                        <label class="form-label fw-bold">Designation <span
                                                class="text-danger">*</span></label>
                                        <select name="designation_id" id="designation_input"
                                            class="form-control select2-search" style="width: 100%;" required>
                                            <option value="">-- Select Dept First --</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Generated ID, Role, Grade -->
                                <div class="row g-3 mb-3 p-3 bg-light border rounded-3">
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label fw-bold text-secondary">Generated ID <span
                                                class="text-danger">*</span></label>
                                        <input type="text"
                                            class="form-control fw-bold text-primary bg-white border-primary"
                                            name="member_id" id="m_member_id" required>
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label fw-bold text-secondary">Role Level <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select border-primary auto-fill-field" name="role"
                                            id="m_role" required>
                                            <option value="employee">Employee</option>
                                            <option value="manager">Manager</option>
                                            <option value="director">Director</option>
                                            <option value="ceo">CEO</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label fw-bold text-secondary">Employee Grade <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select border-primary auto-fill-field" name="grade"
                                            id="m_grade" required>
                                            <option value="">-- Select Grade --</option>
                                            <option value="Grade A">Grade A</option>
                                            <option value="Grade B">Grade B</option>
                                            <option value="Grade C">Grade C</option>
                                            <option value="Grade D">Grade D</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Personal Details Grid -->
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">Employee Full Name <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="full_name" id="full_name"
                                            class="form-control auto-fill-field" placeholder="Enter Full Name" required>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">Father's Name <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="father_name" id="father_name"
                                            class="form-control auto-fill-field" required>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">Mother's Name</label>
                                        <input type="text" name="mother_name" id="mother_name"
                                            class="form-control auto-fill-field">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold d-block">Gender <span
                                                class="text-danger">*</span></label>
                                        <div class="mt-2">
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input auto-fill-field" type="radio"
                                                    name="gender" value="Male" id="g_male" required>
                                                <label class="form-check-label" for="g_male">Male</label>
                                            </div>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input auto-fill-field" type="radio"
                                                    name="gender" value="Female" id="g_female" required>
                                                <label class="form-check-label" for="g_female">Female</label>
                                            </div>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input auto-fill-field" type="radio"
                                                    name="gender" value="Others" id="g_others" required>
                                                <label class="form-check-label" for="g_others">Others</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold d-block">Marital Status <span
                                                class="text-danger">*</span></label>
                                        <div class="mt-2">
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input marital-radio auto-fill-field"
                                                    type="radio" name="marital_status" value="Married" id="m_married"
                                                    required>
                                                <label class="form-check-label" for="m_married">Married</label>
                                            </div>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input marital-radio auto-fill-field"
                                                    type="radio" name="marital_status" value="Unmarried"
                                                    id="m_unmarried" checked required>
                                                <label class="form-check-label" for="m_unmarried">Unmarried</label>
                                            </div>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input marital-radio auto-fill-field"
                                                    type="radio" name="marital_status" value="Other" id="m_other"
                                                    required>
                                                <label class="form-check-label" for="m_other">Other</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4" id="doa_container" style="display:none;">
                                        <label class="form-label fw-bold text-danger">Date of Anniversary</label>
                                        <input type="date" name="anniversary_date" id="anniversary_date"
                                            class="form-control auto-fill-field border-danger">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4" id="spouse_name_container"
                                        style="display:none;">
                                        <label class="form-label fw-bold text-primary">Spouse's Name</label>
                                        <input type="text" name="spouse_name" id="spouse_name"
                                            class="form-control auto-fill-field border-primary"
                                            placeholder="Enter Spouse Name">
                                    </div>

                                    <div class="col-6 col-md-4">
                                        <label class="form-label fw-bold">Nationality <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="nationality" id="nationality"
                                            class="form-control auto-fill-field" value="Indian" required>
                                    </div>

                                    <div class="col-6 col-md-4">
                                        <label class="form-label fw-bold">Date of Birth <span
                                                class="text-danger">*</span></label>
                                        <input type="date" name="dob" id="dob"
                                            class="form-control auto-fill-field" required>
                                    </div>

                                    <div class="col-6 col-md-4">
                                        <label class="form-label fw-bold">Blood Group</label>
                                        <select name="blood_group" id="blood_group" class="form-select auto-fill-field">
                                            <option value="">-- Select --</option>
                                            <option value="A+">A+</option>
                                            <option value="A-">A-</option>
                                            <option value="B+">B+</option>
                                            <option value="B-">B-</option>
                                            <option value="AB+">AB+</option>
                                            <option value="AB-">AB-</option>
                                            <option value="O+">O+</option>
                                            <option value="O-">O-</option>
                                        </select>
                                    </div>

                                    <div class="col-6 col-md-4">
                                        <label class="form-label fw-bold text-primary">Date of Joining <span
                                                class="text-danger">*</span></label>
                                        <input type="date" name="doj" id="doj"
                                            class="form-control auto-fill-field" required>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">Contact No <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="contact_no" id="contact_no"
                                            class="form-control auto-fill-field" maxlength="10" inputmode="numeric"
                                            required>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">Alternate No <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="alternate_no" id="alternate_no"
                                            class="form-control auto-fill-field" maxlength="10" inputmode="numeric"
                                            required>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">Email ID</label>
                                        <input type="email" name="email" id="email"
                                            class="form-control auto-fill-field" placeholder="Enter Email ID">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">PAN No</label>
                                        <input type="text" name="pan_no" id="pan_no"
                                            class="form-control auto-fill-field" style="text-transform:uppercase;"
                                            maxlength="10">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">Current Salary (₹)</label>
                                        <input type="number" step="0.01" name="current_salary" id="current_salary"
                                            class="form-control auto-fill-field" placeholder="Enter Salary Amount">
                                    </div>

                                    <!-- Communication Address -->
                                    <div class="col-12 mt-4">
                                        <h6 class="section-title mb-2">
                                            <i class="fas fa-map-marker-alt me-1"></i> Communication Address <span
                                                class="text-danger">*</span>
                                        </h6>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Ward No/House No. <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_ward_no" id="comm_ward_no" class="form-control auto-fill-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Mohalla/Village <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_mohalla" id="comm_mohalla" class="form-control auto-fill-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Panchayat <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_panchayat" id="comm_panchayat"
                                            class="form-control auto-fill-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Post Office <span
                                                class="text-danger">*</span></label><input type="text" name="comm_po"
                                            id="comm_po" class="form-control auto-fill-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Police Station <span
                                                class="text-danger">*</span></label><input type="text" name="comm_ps"
                                            id="comm_ps" class="form-control auto-fill-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_block" id="comm_block" class="form-control auto-fill-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_district" id="comm_district" class="form-control auto-fill-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_state" id="comm_state" class="form-control auto-fill-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_pincode" id="comm_pincode" class="form-control auto-fill-field"
                                            maxlength="6" inputmode="numeric" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_landmark" id="comm_landmark" class="form-control auto-fill-field"
                                            required></div>

                                    <!-- Correspondence Address -->
                                    <div class="col-12 mt-4 pt-2 border-top">
                                        <div
                                            class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                            <h6 class="fw-bold mb-0"
                                                style="color: var(--brand-primary); font-size: 13px;">
                                                <i class="fas fa-home me-1"></i> Correspondence Address <span
                                                    class="text-danger">*</span>
                                            </h6>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input border-primary shadow-sm" type="checkbox"
                                                    id="same_as_comm">
                                                <label class="form-check-label small fw-bold text-primary"
                                                    style="cursor:pointer;" for="same_as_comm">
                                                    Same as Communication
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Ward No/House No. <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_ward_no" id="corr_ward_no" class="form-control auto-fill-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Mohalla/Village <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_mohalla" id="corr_mohalla" class="form-control auto-fill-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Panchayat <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_panchayat" id="corr_panchayat"
                                            class="form-control auto-fill-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Post Office <span
                                                class="text-danger">*</span></label><input type="text" name="corr_po"
                                            id="corr_po" class="form-control auto-fill-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Police Station <span
                                                class="text-danger">*</span></label><input type="text" name="corr_ps"
                                            id="corr_ps" class="form-control auto-fill-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_block" id="corr_block" class="form-control auto-fill-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_district" id="corr_district" class="form-control auto-fill-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_state" id="corr_state" class="form-control auto-fill-field"
                                            required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_pincode" id="corr_pincode" class="form-control auto-fill-field"
                                            maxlength="6" inputmode="numeric" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_landmark" id="corr_landmark" class="form-control auto-fill-field"
                                            required></div>

                                    <div class="col-12 col-sm-6 col-md-4 mt-3">
                                        <label class="form-label fw-bold text-primary">Auto Generated Password</label>
                                        <input type="text" name="password" id="mem_pass"
                                            class="form-control bg-light fw-bold" readonly>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 2: BANK DETAILS -->
                            <div class="tab-pane fade" id="bank">
                                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                                    <h6 class="fw-bold mb-0" style="color: var(--brand-primary); font-size: 13px;">
                                        <i class="fas fa-university me-1"></i> Employee Bank Details <span
                                            class="text-danger">*</span>
                                    </h6>
                                    <button type="button" class="btn btn-sm btn-success rounded-pill px-3"
                                        id="addBankRowBtn" title="Add Account">
                                        <i class="fas fa-plus"></i><span class="d-none d-sm-inline ms-1">Add
                                            Account</span>
                                    </button>
                                </div>

                                <div id="bankDetailsContainer">
                                    <div class="row g-3 bank-row mb-3 p-3 border rounded-3 bg-light">
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Account Holder Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" name="account_name[]"
                                                class="form-control auto-fill-field bank-acc-name" required>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Bank A/c No <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" name="account_no[]"
                                                class="form-control auto-fill-field bank-acc-no" required>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Account Type <span
                                                    class="text-danger">*</span></label>
                                            <select class="form-select auto-fill-field bank-acc-type"
                                                name="account_type[]" required>
                                                <option value="">-- Select Type --</option>
                                                <option value="saving">Saving Account</option>
                                                <option value="current">Current Account</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Bank Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" name="bank_name[]"
                                                class="form-control auto-fill-field bank-name" required>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Branch Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" name="bank_branch[]"
                                                class="form-control auto-fill-field bank-branch" required>
                                        </div>
                                        <div class="col-10 col-sm-5 col-md-3">
                                            <label class="form-label fw-bold">IFSC Code <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" name="ifsc_code[]"
                                                class="form-control auto-fill-field bank-ifsc"
                                                style="text-transform:uppercase;" required>
                                        </div>
                                        <div class="col-2 col-sm-1 d-flex align-items-end justify-content-end">
                                            <button type="button" class="btn btn-danger btn-sm remove-bank-btn d-none"
                                                title="Remove">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 3: NOMINEE -->
                            <div class="tab-pane fade" id="nominee">
                                <h6 class="section-title"><i class="fas fa-user-shield me-1"></i> Employee Nominee Details
                                </h6>
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label fw-bold">Nominee Name <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="nominee_name" id="nominee_name"
                                            class="form-control auto-fill-field" required>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label fw-bold">Relation <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="nominee_relation" id="nominee_relation"
                                            class="form-control auto-fill-field" required>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label fw-bold">Nominee Father's Name <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="nominee_father_name" id="nominee_father_name"
                                            class="form-control auto-fill-field" required>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label fw-bold">Date of Birth</label>
                                        <input type="date" name="nominee_dob" id="nominee_dob"
                                            class="form-control auto-fill-field">
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label fw-bold">Mobile No <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="nominee_mobile" id="nominee_mobile"
                                            class="form-control auto-fill-field" maxlength="10" inputmode="numeric"
                                            required>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label fw-bold">Aadhar Card <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="nominee_aadhar" id="nominee_aadhar"
                                            class="form-control auto-fill-field" maxlength="12" inputmode="numeric"
                                            required>
                                    </div>

                                                                           <!-- Nominee Communication Address -->
                                        <div class="col-12 mt-4 pt-2 border-top">
                                            <div
                                                class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                                <h6 class="fw-bold mb-0"
                                                    style="color: var(--brand-primary); font-size: 13px;">
                                                    <i class="fas fa-map-marker-alt me-1"></i> Nominee Communication Address
                                                    <span class="text-danger">*</span>
                                                </h6>
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input border-primary shadow-sm"
                                                        type="checkbox" id="nom_same_as_emp">
                                                    <label class="form-check-label small fw-bold text-primary"
                                                        style="cursor:pointer;" for="nom_same_as_emp">
                                                        Same as Employee Address
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Ward No/House No. <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_ward_no" class="form-control nom-comm-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Mohalla/Village <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_mohalla" class="form-control nom-comm-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Panchayat <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_panchayat" class="form-control nom-comm-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Post Office <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_po" class="form-control nom-comm-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Police Station <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_ps" class="form-control nom-comm-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_block" class="form-control nom-comm-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_district" class="form-control nom-comm-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_state" class="form-control nom-comm-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_pincode" class="form-control nom-comm-field" maxlength="6"
                                            inputmode="numeric" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_landmark" class="form-control nom-comm-field" required></div>

                                    <!-- Nominee Correspondence Address -->
                                    <div class="col-12 mt-4 pt-2 border-top">
                                        <div
                                            class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                            <h6 class="fw-bold mb-0"
                                                style="color: var(--brand-primary); font-size: 13px;">
                                                <i class="fas fa-home me-1"></i> Nominee Correspondence Address <span
                                                    class="text-danger">*</span>
                                            </h6>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input border-primary shadow-sm" type="checkbox"
                                                    id="nom_same_as_comm">
                                                <label class="form-check-label small fw-bold text-primary"
                                                    style="cursor:pointer;" for="nom_same_as_comm">
                                                    Same as Communication
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Ward No/House No. <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_ward_no" class="form-control nom-corr-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Mohalla/Village <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_mohalla" class="form-control nom-corr-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Panchayat <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_panchayat" class="form-control nom-corr-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Post Office <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_po" class="form-control nom-corr-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Police Station <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_ps" class="form-control nom-corr-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_block" class="form-control nom-corr-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_district" class="form-control nom-corr-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_state" class="form-control nom-corr-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_pincode" class="form-control nom-corr-field" maxlength="6"
                                            inputmode="numeric" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_landmark" class="form-control nom-corr-field" required></div>
                                </div>
                            </div>

                                                            <!-- TAB 4: ESIC / HEALTH INS. POLICY -->
                                <div class="tab-pane fade" id="healthInsurance">
                                    <h6 class="section-title"><i class="fas fa-heartbeat me-1"></i> ESIC / Health Ins.
                                        Policy Details</h6>
                                    <div class="row g-3">
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Insurance Company</label>
                                            <select name="insurance_company" id="insurance_company"
                                                class="form-control" style="width: 100%;">
                                                <option value=""></option>
                                            </select>
                                            <small class="text-muted" style="font-size: 11px;">Type to search existing
                                                grouped companies or enter a new name</small>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Insurance Date</label>
                                            <input type="date" name="insurance_date" id="insurance_date"
                                                class="form-control">
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Policy No</label>
                                            <input type="text" name="policy_no" id="policy_no"
                                                class="form-control" placeholder="Enter Policy Number">
                                        </div>

                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Policy Type</label>
                                            <select name="policy_type" id="policy_type" class="form-select">
                                                <option value="">-- Select Policy Type --</option>
                                                <option value="Individual">1. Individual</option>
                                                <option value="Family">2. Family</option>
                                                <option value="Floater">3. Floater</option>
                                                <option value="Group">4. Group</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Sum Insured (₹)</label>
                                            <input type="number" step="0.01" min="0" name="sum_insured"
                                                id="sum_insured" class="form-control" placeholder="0.00">
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Premium Amount (₹)</label>
                                            <input type="number" step="0.01" min="0" name="premium_amount"
                                                id="premium_amount" class="form-control" placeholder="0.00">
                                        </div>

                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Premium Term</label>
                                            <select name="premium_term" id="premium_term" class="form-select">
                                                <option value="">-- Select Term --</option>
                                                <option value="Monthly">1. Monthly</option>
                                                <option value="Quarterly">2. Quarterly</option>
                                                <option value="Half Yearly">3. Half Yearly</option>
                                                <option value="Yearly">4. Yearly</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold text-primary">Premium Due Date</label>
                                            <input type="date" name="premium_due_date" id="premium_due_date"
                                                class="form-control border-primary">
                                            <small class="text-muted" style="font-size: 11px;">Auto-calculated from
                                                Insurance Date &amp; Term (Editable)</small>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Renewal Date</label>
                                            <input type="date" name="renewal_date" id="renewal_date"
                                                class="form-control">
                                        </div>

                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Health Card No</label>
                                            <input type="text" name="health_card_no" id="health_card_no"
                                                class="form-control" placeholder="Enter Health Card No">
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">TPA Name</label>
                                            <input type="text" name="tpa_name" id="tpa_name"
                                                class="form-control" placeholder="Enter TPA Name">
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label fw-bold">Policy Status</label>
                                            <select name="policy_status" id="policy_status" class="form-select">
                                                <option value="">-- Select Status --</option>
                                                <option value="Active">Active</option>
                                                <option value="Pending">Pending</option>
                                                <option value="Lapsed">Lapsed</option>
                                                <option value="Expired">Expired</option>
                                                <option value="Cancelled">Cancelled</option>
                                            </select>
                                        </div>

                                        <!-- TPA CLAIM TOGGLE -->
                                        <div class="col-12 mt-4 pt-3 border-top">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input border-danger" type="checkbox"
                                                    id="has_tpa_claim" name="has_tpa_claim" value="1"
                                                    style="cursor: pointer;">
                                                <label class="form-check-label fw-bold text-danger"
                                                    for="has_tpa_claim" style="cursor: pointer;">
                                                    <i class="fas fa-file-medical me-1"></i> TPA Claimed? (Check if
                                                    claim has been raised)
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                                                      <!-- TPA CLAIM FIELDS (Multiple Repeatable Rows) -->
                                    <div id="tpaClaimFieldsWrap"
                                        class="mt-3 p-3 border border-danger rounded-3 bg-light"
                                        style="display: none;">
                                        <div
                                            class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom border-danger-subtle">
                                            <h6 class="fw-bold text-danger mb-0" style="font-size: 13px;">
                                                <i class="fas fa-hospital-user me-1"></i> TPA Claim Details
                                            </h6>
                                            <button type="button"
                                                class="btn btn-sm btn-danger rounded-pill px-3 fw-bold"
                                                id="addTpaClaimRowBtn">
                                                <i class="fas fa-plus me-1"></i> Add New TPA Claim
                                            </button>
                                        </div>
                                        <div id="tpaClaimsContainer"></div>
                                    </div>

                                </div>


                            <!-- TAB 4: EMPLOYEE DOCUMENTS -->
                            <div class="tab-pane fade" id="empDocs">
                                <h6 class="section-title"><i class="fas fa-file-upload me-1"></i> Employee Upload
                                    Documents</h6>
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">Passport Photo (Img) <span
                                                class="text-danger">*</span></label>
                                        <input type="file" name="passport_photo" class="form-control"
                                            accept="image/*">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">Signature (Img) <span
                                                class="text-danger">*</span></label>
                                        <input type="file" name="signature_photo" class="form-control"
                                            accept="image/*">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">Aadhar Card (PDF) <span
                                                class="text-danger">*</span></label>
                                        <input type="file" name="aadhar_pdf" class="form-control" accept=".pdf">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">PAN Card (PDF)</label>
                                        <input type="file" name="pan_pdf" class="form-control" accept=".pdf">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">Bank Passbook (PDF) <span
                                                class="text-danger">*</span></label>
                                        <input type="file" name="bank_passbook_pdf" class="form-control"
                                            accept=".pdf">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label fw-bold">Driving License (PDF) <span id="dl_req_star"
                                                class="text-danger d-none">*</span></label>
                                        <input type="file" name="driving_license_pdf" class="form-control"
                                            accept=".pdf">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">10th Marksheet
                                            (PDF)</label><input type="file" name="tenth_pdf" class="form-control"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">12th Marksheet
                                            (PDF)</label><input type="file" name="twelfth_pdf" class="form-control"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">Graduation
                                            Cert (PDF)</label><input type="file" name="graduation_pdf"
                                            class="form-control" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">PG Cert
                                            (PDF)</label><input type="file" name="pg_pdf" class="form-control"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">Other Docs
                                            (PDF)</label><input type="file" name="other_pdf" class="form-control"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label fw-bold text-primary">Appointment Letter (PDF)</label><input
                                            type="file" name="appointment_letter" class="form-control"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label fw-bold text-primary">Invitation Letter (PDF)</label><input
                                            type="file" name="invitation_letter" class="form-control" accept=".pdf">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label fw-bold text-primary">KYC Document (PDF)</label><input
                                            type="file" name="kyc_pdf" class="form-control" accept=".pdf"></div>
                                </div>
                            </div>

                            <!-- TAB 5: NOMINEE DOCS & STATUS -->
                            <div class="tab-pane fade" id="nomDocsStatus">
                                <h6 class="section-title"><i class="fas fa-user-shield me-1"></i> Employee Nominee Docs
                                </h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">Nominee Photo
                                            (Img)</label><input type="file" name="nom_passport_photo"
                                            class="form-control" accept="image/*"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">Nominee
                                            Signature (5KB - 20KB, Img)</label><input type="file"
                                            name="nom_signature_photo" id="nom_signature_photo" class="form-control"
                                            accept="image/jpeg,image/png,image/webp"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">Nominee Aadhar
                                            (PDF) <span class="text-danger">*</span></label><input type="file"
                                            name="nom_aadhar_pdf" class="form-control" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">Nominee PAN
                                            (PDF)</label><input type="file" name="nom_pan_pdf" class="form-control"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">Nominee
                                            Passbook (PDF)</label><input type="file" name="nom_bank_passbook_pdf"
                                            class="form-control" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">Nominee 10th
                                            (PDF)</label><input type="file" name="nom_tenth_pdf"
                                            class="form-control" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">Nominee 12th
                                            (PDF)</label><input type="file" name="nom_twelfth_pdf"
                                            class="form-control" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">Nominee Grad
                                            (PDF)</label><input type="file" name="nom_graduation_pdf"
                                            class="form-control" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">Nominee PG
                                            (PDF)</label><input type="file" name="nom_pg_pdf" class="form-control"
                                            accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label fw-bold">Nominee
                                            Others (PDF)</label><input type="file" name="nom_other_pdf"
                                            class="form-control" accept=".pdf"></div>
                                </div>

                                <h6 class="section-title service-status-section">
                                    <i class="fas fa-clipboard-check me-1"></i> Service Status &amp; Stage
                                </h6>
                                <div class="row g-3 service-status-section">
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label fw-bold">System Status <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select border-primary fw-bold" name="emp_status"
                                            id="emp_status">
                                            <option value="active" class="text-success">Active</option>
                                            <option value="inactive" class="text-danger">In-Active</option>
                                            <option value="pending" class="text-warning">Pending</option>
                                        </select>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label fw-bold text-primary">Employment Stage</label>
                                        <select class="form-select border-primary" name="employment_stage"
                                            id="employment_stage">
                                            <option value="On Board">On Board</option>
                                            <option value="Probation">Probation</option>
                                            <option value="Confirmed">Confirmed</option>
                                            <option value="Notice Period">Notice Period</option>
                                            <option value="Resigned">Resigned</option>
                                            <option value="Relieved">Relieved</option>
                                            <option value="Terminated">Terminated</option>
                                            <option value="Dismissed">Dismissed</option>
                                            <option value="Retired">Retired</option>
                                            <option value="Deceased">Deceased</option>
                                            <option value="Suspended">Suspended</option>
                                            <option value="Transferred">Transferred</option>
                                            <option value="Rehired">Rehired</option>
                                        </select>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label fw-bold text-primary">Weekly Off Day</label>
                                        <select class="form-select border-primary auto-fill-field" name="weekly_off_day"
                                            id="weekly_off_day">
                                            <option value="Sunday">Sunday</option>
                                            <option value="Monday">Monday</option>
                                            <option value="Tuesday" selected>Tuesday</option>
                                            <option value="Wednesday">Wednesday</option>
                                            <option value="Thursday">Thursday</option>
                                            <option value="Friday">Friday</option>
                                            <option value="Saturday">Saturday</option>
                                        </select>
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold text-primary">Off Day From</label>
                                        <input type="date" name="weekly_off_start_date" id="weekly_off_start_date"
                                            class="form-control border-primary auto-fill-field">
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold text-primary">Off Day To <span
                                                class="text-muted" style="font-size:10px;">(Optional)</span></label>
                                        <input type="date" name="weekly_off_end_date" id="weekly_off_end_date"
                                            class="form-control border-primary auto-fill-field">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-3 leave-fields" style="display:none;">
                                        <label class="form-label fw-bold text-danger">Date of Leaving (D.O.L)</label>
                                        <input type="date" name="d_o_l" id="d_o_l"
                                            class="form-control border-danger auto-fill-field">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-3 transferred-fields" style="display:none;">
                                        <label class="form-label fw-bold text-primary">Transferred To (Company)</label>
                                        <select class="form-select border-primary" name="transferred_to_company"
                                            id="transferred_to_company">
                                            <option value="">-- Select Company --</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Stepper Footer (Mobile: Compact | Tablet+: Full Text) -->
                        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top gap-2">
                            <button type="button" class="btn btn-outline-secondary px-3 px-md-4 d-none"
                                id="empPrevBtn">
                                <i class="fas fa-arrow-left"></i><span class="d-none d-sm-inline ms-1">Previous</span>
                            </button>
                            <div class="ms-auto d-flex gap-2">
                                <button type="button" class="btn btn-primary px-3 px-md-4 fw-bold shadow-sm"
                                    id="empSaveNextBtn">
                                    <span class="me-1">Save &amp; Next</span><i class="fas fa-arrow-right"></i>
                                </button>
                                <button type="submit" class="btn text-white px-4 px-md-5 fw-bold d-none"
                                    style="background-color: var(--sidebar-bg);" id="saveBtn">
                                    <i class="fas fa-check-circle me-1"></i> Save Employee Record
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- View Full Profile Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header text-white" style="background-color: var(--sidebar-bg);">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-id-badge me-2"></i> Employee Full Profile</h6>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light p-0" id="viewDetailsBody"></div>
            </div>
        </div>
    </div>

    <!-- MODAL 1: Filter Selection Modal -->
    <div class="modal fade" id="reportFilterModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header text-white" style="background-color: var(--sidebar-bg);">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-filter me-2"></i> Filter Employee Report</h6>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold">Select Company</label>
                            <select class="form-select select2-report" id="report_company_id" style="width: 100%;">
                                <option value="">-- Select Company --</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Select Branch</label>
                            <select class="form-select select2-report" id="report_branch_id" style="width: 100%;">
                                <option value="">-- Select Branch --</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Employee Status <span class="text-danger">*</span></label>
                            <select class="form-select fw-bold border-primary" id="report_emp_status">
                                <option value="active" class="text-success">Active</option>
                                <option value="inactive" class="text-danger">In-Active</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary fw-bold" id="seeReportBtn">
                        <i class="fas fa-eye me-1"></i> See Report
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 2: Data Table Report Modal -->
    <div class="modal fade" id="reportDataModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div
                    class="modal-header border-bottom py-3 bg-light d-flex justify-content-between align-items-center gap-2">
                    <h5 class="modal-title fw-bold mb-0" style="color: var(--sidebar-bg);">
                        <i class="fas fa-users me-2 text-primary"></i> Employee Data Report
                    </h5>
                    <div class="badge bg-primary py-2 px-3 shadow-sm" id="reportTotalBadge">
                        Total <span id="reportStatusLabel">Active</span>: <span id="reportTotalCount">0</span>
                    </div>
                    <button type="button" class="btn-close shadow-none m-0" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="table-responsive">
                        <table id="employeeReportTable" class="table table-hover table-custom w-100">
                            <thead>
                                <tr>
                                    <th>Sl No</th>
                                    <th>Employee Name</th>
                                    <th>Employee Code</th>
                                    <th>Designation</th>
                                    <th>Status</th>
                                    <th>Employment Stage</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Responsive Service Record Modal (Admin & Privileged Employee Only) -->
    <div class="modal fade" id="serviceRecordModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header text-white" style="background-color: var(--sidebar-bg);">
                    <div>
                        <h6 class="modal-title fw-bold mb-0"><i class="fas fa-history me-2"></i> Employee Service Record
                        </h6>
                        <small class="opacity-75" id="srModalSubtitle"></small>
                    </div>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light p-3 p-md-4" id="serviceRecordBody">
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-spinner fa-spin fa-2x mb-2"></i><br>Loading Service Record...
                    </div>
                </div>
                <div class="modal-footer bg-white border-top-0">
                    <button type="button" class="btn btn-secondary btn-sm px-4 rounded-pill fw-bold"
                        data-bs-dismiss="modal">Close</button>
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
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        let table;
        const currentPortal = window.location.pathname.split('/')[1] || 'admin';
        const apiToken = (currentPortal === 'employee') ?
            (localStorage.getItem('emp_token') || '') :
            (localStorage.getItem('admin_token') || '');
        const ajaxHeaders = {
            'Authorization': 'Bearer ' + apiToken
        };
               const EMP_TABS = ['#personal', '#bank', '#nominee', '#healthInsurance', '#empDocs', '#nomDocsStatus'];

        function addMonthsSafe(dateStr, monthsToAdd) {
            if (!dateStr) return '';
            let parts = dateStr.split('-');
            if (parts.length !== 3) return '';
            let y = parseInt(parts[0], 10);
            let m = parseInt(parts[1], 10) - 1;
            let d = parseInt(parts[2], 10);
            let totalM = m + monthsToAdd;
            let targetY = y + Math.floor(totalM / 12);
            let targetM = ((totalM % 12) + 12) % 12;
            let maxDay = new Date(targetY, targetM + 1, 0).getDate();
            let finalD = Math.min(d, maxDay);
            return `${targetY}-${String(targetM + 1).padStart(2, '0')}-${String(finalD).padStart(2, '0')}`;
        }

        function autoCalcPremiumDueDate() {
            let insDate = $('#insurance_date').val();
            let term = $('#premium_term').val();
            if (!insDate || !term) return;
            let monthsMap = { 'Monthly': 1, 'Quarterly': 3, 'Half Yearly': 6, 'Yearly': 12 };
            if (monthsMap[term]) {
                $('#premium_due_date').val(addMonthsSafe(insDate, monthsMap[term]));
            }
        }

               function cleanIsoDate(v) {
            return v ? v.toString().split('T')[0].split(' ')[0] : '';
        }

        function createTpaClaimRowHtml(claim = {}, showRemove = false) {
            return `
            <div class="tpa-claim-row bg-white border rounded-3 p-3 mb-3 shadow-sm">
                <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                    <span class="badge bg-danger tpa-claim-badge">Claim #1</span>
                    <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 remove-tpa-claim-btn ${showRemove ? '' : 'd-none'}" title="Remove Claim">
                        <i class="fas fa-trash-alt me-1"></i> Remove
                    </button>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-sm-6 col-md-4">
                        <label class="form-label fw-bold">1. Claim No</label>
                        <input type="text" name="claim_no[]" class="form-control" value="${claim.claim_no || ''}" placeholder="Enter Claim No">
                    </div>
                    <div class="col-12 col-sm-6 col-md-4">
                        <label class="form-label fw-bold">2. Hospital Name</label>
                        <input type="text" name="hospital_name[]" class="form-control" value="${claim.hospital_name || ''}" placeholder="Enter Hospital Name">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fw-bold">3. Admission Date</label>
                        <input type="date" name="admission_date[]" class="form-control" value="${cleanIsoDate(claim.admission_date)}">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fw-bold">4. Discharge Date</label>
                        <input type="date" name="discharge_date[]" class="form-control" value="${cleanIsoDate(claim.discharge_date)}">
                    </div>
                    <div class="col-12 col-sm-4">
                        <label class="form-label fw-bold">5. Claim Amount (₹)</label>
                        <input type="number" step="0.01" min="0" name="claim_amount[]" class="form-control" value="${claim.claim_amount ?? ''}" placeholder="0.00">
                    </div>
                    <div class="col-12 col-sm-4">
                        <label class="form-label fw-bold">6. Approve Amount (₹)</label>
                        <input type="number" step="0.01" min="0" name="approved_amount[]" class="form-control" value="${claim.approved_amount ?? ''}" placeholder="0.00">
                    </div>
                    <div class="col-12 col-sm-4">
                        <label class="form-label fw-bold">7. Settlement Amount (₹)</label>
                        <input type="number" step="0.01" min="0" name="settlement_amount[]" class="form-control" value="${claim.settlement_amount ?? ''}" placeholder="0.00">
                    </div>
                </div>
            </div>`;
        }

        function renumberTpaClaimRows() {
            const rows = $('#tpaClaimsContainer .tpa-claim-row');
            rows.each(function(idx) {
                $(this).find('.tpa-claim-badge').text(`Claim #${idx + 1}`);
                $(this).find('.remove-tpa-claim-btn').toggleClass('d-none', rows.length <= 1);
            });
        }

        function populateTpaClaims(claimsArr) {
            $('#tpaClaimsContainer').empty();
            const list = (Array.isArray(claimsArr) && claimsArr.length > 0) ? claimsArr : [{}];
            list.forEach((c, idx) => {
                $('#tpaClaimsContainer').append(createTpaClaimRowHtml(c, list.length > 1));
            });
            renumberTpaClaimRows();
        }

        function resetHealthInsuranceForm() {
            $('#insurance_company').empty().trigger('change');
            $('#insurance_date, #policy_no, #policy_type, #sum_insured, #premium_amount, #premium_term, #premium_due_date, #renewal_date, #health_card_no, #tpa_name, #policy_status').val('');
            $('#has_tpa_claim').prop('checked', false);
            $('#tpaClaimsContainer').empty();
            $('#tpaClaimFieldsWrap').hide();
        }

        function populateHealthInsuranceForm(hi) {
            resetHealthInsuranceForm();
            if (!hi || typeof hi !== 'object') return;
            if (hi.insurance_company) {
                $('#insurance_company').append(new Option(hi.insurance_company, hi.insurance_company, true, true)).trigger('change');
            }
            $('#insurance_date').val(cleanIsoDate(hi.insurance_date));
            $('#policy_no').val(hi.policy_no || '');
            $('#policy_type').val(hi.policy_type || '');
            $('#sum_insured').val(hi.sum_insured ?? '');
            $('#premium_amount').val(hi.premium_amount ?? '');
            $('#premium_term').val(hi.premium_term || '');
            $('#premium_due_date').val(cleanIsoDate(hi.premium_due_date));
            $('#renewal_date').val(cleanIsoDate(hi.renewal_date));
            $('#health_card_no').val(hi.health_card_no || '');
            $('#tpa_name').val(hi.tpa_name || '');
            $('#policy_status').val(hi.policy_status || '');

            let claims = Array.isArray(hi.tpa_claims) ? hi.tpa_claims : [];
            let claimed = Boolean(hi.has_tpa_claim && hi.has_tpa_claim !== '0') || claims.length > 0;

            // Legacy single-claim fallback
            if (claims.length === 0 && claimed && (hi.claim_no || hi.hospital_name || hi.claim_amount)) {
                claims = [{
                    claim_no: hi.claim_no,
                    hospital_name: hi.hospital_name,
                    admission_date: hi.admission_date,
                    discharge_date: hi.discharge_date,
                    claim_amount: hi.claim_amount,
                    approved_amount: hi.approved_amount,
                    settlement_amount: hi.settlement_amount
                }];
            }

            $('#has_tpa_claim').prop('checked', claimed);
            if (claimed) {
                populateTpaClaims(claims);
                $('#tpaClaimFieldsWrap').show();
            }
        }



        let currentUserData = null;
        let isGodMode = false;
        let isEmpAdminPower = false;
        let canEmpToggleStatus = false;
        let activeEmpToggleSw = null;
        let empAadharTimer = null;
        let lastCheckedEmpAadhar = '';
        let currentIdRequest = null;
        let lastLoadedPage = -1;
        let mobileSearchTimer = null;
        window.isEmpTabLoading = false;

        window.hasPerm = function(perm) {
            return window.userGodMode === true || isEmpAdminPower === true || (window.userPerms && window.userPerms
                .includes(perm));
        };

        function formatDateIndian(dateStr) {
            if (!dateStr) return 'N/A';
            let clean = dateStr.toString().split('T')[0].split(' ')[0];
            let parts = clean.split('-');
            return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : clean;
        }

        function parseAndFillAddress(addressString, prefix) {
            $(`#${prefix}_ward_no, #${prefix}_mohalla, #${prefix}_panchayat, #${prefix}_po, #${prefix}_ps, #${prefix}_block, #${prefix}_district, #${prefix}_state, #${prefix}_pincode, #${prefix}_landmark`)
                .val('');
            if (!addressString) return;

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

            addressString.split(',').forEach(part => {
                let splitData = part.split(':-');
                if (splitData.length >= 2) {
                    let label = splitData[0].trim();
                    let val = splitData.slice(1).join(':-').trim();
                    if (val === 'N/A') val = '';
                    if (map[label]) $(`#${prefix}_${map[label]}`).val(val);
                }
            });
        }

        function fillEmpNomineeAddressJson(jsonObj) {
            $('.nom-comm-field, .nom-corr-field').val('').prop('readonly', false).removeClass('bg-light');
            $('#nom_same_as_comm').prop('checked', false);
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

        function createEmpBankRowHtml(bd = {}, showRemove = false) {
            let accType = (bd.account_type || '').toLowerCase();
            return `
            <div class="row g-3 bank-row mb-3 p-3 border rounded-3 bg-light">
                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label fw-bold">Account Holder Name <span class="text-danger">*</span></label>
                    <input type="text" name="account_name[]" class="form-control auto-fill-field bank-acc-name" value="${bd.account_name || ''}" required>
                </div>
                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label fw-bold">Bank A/c No <span class="text-danger">*</span></label>
                    <input type="text" name="account_no[]" class="form-control auto-fill-field bank-acc-no" value="${bd.account_no || ''}" required>
                </div>
                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label fw-bold">Account Type <span class="text-danger">*</span></label>
                    <select class="form-select auto-fill-field bank-acc-type" name="account_type[]" required>
                        <option value="">-- Select Type --</option>
                        <option value="saving" ${accType === 'saving' ? 'selected' : ''}>Saving Account</option>
                        <option value="current" ${accType === 'current' ? 'selected' : ''}>Current Account</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label fw-bold">Bank Name <span class="text-danger">*</span></label>
                    <input type="text" name="bank_name[]" class="form-control auto-fill-field bank-name" value="${bd.bank_name || ''}" required>
                </div>
                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label fw-bold">Branch Name <span class="text-danger">*</span></label>
                    <input type="text" name="bank_branch[]" class="form-control auto-fill-field bank-branch" value="${bd.branch || ''}" required>
                </div>
                <div class="col-10 col-sm-5 col-md-3">
                    <label class="form-label fw-bold">IFSC Code <span class="text-danger">*</span></label>
                    <input type="text" name="ifsc_code[]" class="form-control auto-fill-field bank-ifsc" value="${bd.ifsc_code || ''}" style="text-transform:uppercase;" required>
                </div>
                <div class="col-2 col-sm-1 d-flex align-items-end justify-content-end">
                    <button type="button" class="btn btn-danger btn-sm remove-bank-btn ${showRemove ? '' : 'd-none'}" title="Remove">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>`;
        }

        function populateBankDetails(bankArray) {
            $('#bankDetailsContainer').empty();
            let list = (Array.isArray(bankArray) && bankArray.length > 0) ? bankArray : [{}];
            list.forEach((bd, idx) => {
                $('#bankDetailsContainer').append(createEmpBankRowHtml(bd, idx > 0));
            });
        }

        function generatePassword() {
            let fullName = ($('#full_name').val() || '').trim();
            let aadhar = ($('#aadhar_no').val() || '').replace(/\D/g, '');
            if (fullName.length < 1 || aadhar.length < 4) {
                $('#mem_pass').val('');
                return;
            }
            let firstNamePart = fullName.split(' ')[0].substring(0, 3).toLowerCase();
            let formattedName = firstNamePart.charAt(0).toUpperCase() + firstNamePart.slice(1);
            $('#mem_pass').val(formattedName + '@' + aadhar.slice(-4));
        }

        function checkDriverDeptRequirement() {
            let deptText = ($('#m_department_id option:selected').text() || '').toLowerCase();
            let isDriver = deptText.includes('driver');
            $('#dl_req_star').toggleClass('d-none', !isDriver);
            $('#empForm input[name="driving_license_pdf"]').toggleClass('driver-req-doc', isDriver);
        }

        function fetchNextSmartId(compId) {
            if ($('#edit_id').val()) return;
            if (!compId) {
                $('#m_member_id').val('');
                return;
            }
            if (currentIdRequest && currentIdRequest.readyState !== 4) currentIdRequest.abort();
            $('#m_member_id').val('Generating...');

            currentIdRequest = $.ajax({
                url: '/api/v1/employees/next-id',
                type: 'POST',
                headers: {
                    'Authorization': 'Bearer ' + apiToken,
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    company_id: compId
                },
                success: function(res) {
                    if (res && res.next_id) $('#m_member_id').val(res.next_id);
                },
                error: function(xhr, status) {
                    if (status !== 'abort') $('#m_member_id').val('');
                }
            });
        }

        function checkUserScope() {
            let isGod = window.userGodMode || isEmpAdminPower || false;
            let isDirector = currentUserData?.designation_name?.toLowerCase().includes('director');
            let isMaster = false;
            if (currentUserData && currentUserData.company) {
                let pid = currentUserData.company.parent_id;
                isMaster = (!pid || pid === 'null' || pid == 0 || pid === '');
            } else if (currentUserData && (!currentUserData.company_id || currentUserData.company_id == 0)) {
                isMaster = true;
            }
            let bId = currentUserData?.branch_id;
            let isHO = (!bId || bId === 'null' || bId === 'N/A' || bId === 'HO');
            return {
                isGod,
                isDirector,
                isMaster,
                isHO
            };
        }

        function renderDocPreviews(emp) {
            $('.file-preview-wrapper').hide().find('.preview-content').empty();
            const fileFields = [
                'passport_photo', 'signature_photo', 'aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf',
                'driving_license_pdf', 'tenth_pdf', 'twelfth_pdf', 'graduation_pdf', 'pg_pdf',
                'other_pdf', 'nom_passport_photo', 'nom_signature_photo', 'nom_aadhar_pdf',
                'nom_pan_pdf', 'nom_bank_passbook_pdf', 'nom_driving_license_pdf', 'nom_passport_pdf',
                'nom_tenth_pdf', 'nom_twelfth_pdf', 'nom_graduation_pdf', 'nom_pg_pdf', 'nom_other_pdf',
                'appointment_letter', 'invitation_letter', 'kyc_pdf'
            ];

            fileFields.forEach(field => {
                let filePath = emp[field];
                let input = $(`#empForm input[name="${field}"]`);
                if (input.length > 0 && filePath) {
                    let wrapper = input.next('.file-preview-wrapper');
                    let content = wrapper.find('.preview-content');
                    let fullUrl = filePath.startsWith('/') ? filePath : '/' + filePath;
                    let ext = filePath.split('.').pop().toLowerCase();
                    if (['jpg', 'jpeg', 'png', 'webp', 'bmp'].includes(ext)) {
                        content.html(
                            `<img src="${fullUrl}" style="max-height:85px; border-radius:6px; object-fit:contain;">`
                        );
                    } else {
                        content.html(
                            `<div class="d-flex align-items-center gap-2 fw-bold text-dark px-2"><i class="fas fa-file-pdf text-danger fs-4"></i><a href="${fullUrl}" target="_blank" class="text-decoration-none small">View Doc</a></div>`
                        );
                    }
                    wrapper.show();
                }
            });
        }

        function fillEmployeeData(emp) {
            let currentAadhar = $('#aadhar_no').val();
            let excludeFields = [
                'company_id', 'branch_id', 'department_id', 'designation_id', 'member_id',
                'role', 'grade', 'emp_status', 'employment_stage', 'd_o_l', 'transferred_to_company',
                'communication_address', 'correspondence_address', 'nominee_address_json'
            ];

            Object.keys(emp).forEach(key => {
                if (!excludeFields.includes(key)) {
                    let input = $(`#empForm [name="${key}"]`);
                    if (input.length && input.attr('type') !== 'file' && input.attr('type') !== 'radio') {
                        if (typeof emp[key] !== 'object' && emp[key] !== null) input.val(emp[key]);
                    }
                }
            });

            let commStr = emp.communication_address || '';
            let corrStr = emp.correspondence_address || '';
            parseAndFillAddress(commStr, 'comm');
            parseAndFillAddress(corrStr, 'corr');
            $('#same_as_comm').prop('checked', commStr !== '' && commStr === corrStr);

            $('#nominee_father_name').val(emp.nominee_father_name || '');
            fillEmpNomineeAddressJson(emp.nominee_address_json);
            populateBankDetails(emp.bank_details || emp.bankDetails || []);
                        populateHealthInsuranceForm(emp.health_insurance || emp.healthInsurance || null);

            renderDocPreviews(emp);

            if (emp.gender) $(`input[name="gender"][value="${emp.gender}"]`).prop('checked', true);
            if (emp.marital_status) $(`input[name="marital_status"][value="${emp.marital_status}"]`).prop('checked', true)
                .trigger('change');

            $('#aadhar_no').val(emp.aadhar_no || currentAadhar);
            $('#edit_id').val('');
            generatePassword();

            let compData = $('#m_company_id').select2('data');
            let selectedCompId = (compData && compData.length > 0 && compData[0].id) ? compData[0].id : $('#m_company_id')
                .val();
            if (selectedCompId) fetchNextSmartId(selectedCompId);
        }

        function buildDirPrintUrl() {
            let comp = $('#filter_company').val() || '';
            let br = $('#filter_branch').val() || '';
            return `/employee-print?company_id=${encodeURIComponent(comp)}&branch_id=${encodeURIComponent(br)}&token=${encodeURIComponent(apiToken)}&time_scope=all_time`;
        }

        $(document).ready(function() {
            $.fn.dataTable.ext.errMode = 'none';

            // 1. Fetch Live Context & Auth User
            $.ajax({
                url: '/api/v1/context',
                type: 'GET',
                headers: ajaxHeaders,
                success: function(res) {
                    let rLevel = (res.role_level || '').toLowerCase();
                    let pMods = res.privileged_modules || res.module_admin_powers || [];
                    let perms = res.permissions || [];
                    window.userPerms = perms;

                    isEmpAdminPower = Boolean(
                        res.is_god || ['ceo', 'director', 'admin', 'developer', 'delegated_admin',
                            'scoped_admin'
                        ].includes(rLevel) ||
                        pMods.includes('*') || pMods.includes('employee') || pMods.includes(
                            'employees') || pMods.includes('emp_dir')
                    );
                    if (isEmpAdminPower) window.userGodMode = true;

                    canEmpToggleStatus = Boolean(
                        isEmpAdminPower ||
                        perms.includes('emp_dir_approve') || perms.includes('employee_approve') ||
                        perms.includes('emp_dir_reject') || perms.includes('employee_reject')
                    );

                    if (isEmpAdminPower) $('#empBulkPermanentDeleteBtn').removeClass('d-none');
                    if (isEmpAdminPower || perms.includes('emp_dir_export') || perms.includes(
                            'employee_export')) {
                        $('#mobileCustomExcelBtn').removeClass('d-none');
                    }
                    if (isEmpAdminPower || perms.includes('emp_dir_print') || perms.includes(
                            'employee_print')) {
                        $('#mobileCustomPrintBtn').removeClass('d-none');
                    }

                    applyRoleRestrictions();
                    if (table) {
                        lastLoadedPage = -1;
                        table.ajax.reload(null, false);
                    }
                }
            });

            $.ajax({
                url: `/api/v1/${currentPortal}/auth/me`,
                type: 'GET',
                headers: ajaxHeaders,
                success: function(res) {
                    currentUserData = res.data;
                    if (currentUserData?.permissions && !window.userPerms) {
                        window.userPerms = currentUserData.permissions;
                    }
                    let developerEmails = ['admin@jankivilla.com', 'superadmin@example.com',
                        'vedprakash@infoera.in'
                    ];
                    if (currentUserData && (developerEmails.includes(currentUserData.email) || ['admin',
                            'superadmin', 'ceo', 'super_admin'
                        ].includes(currentUserData.role?.toLowerCase()))) {
                        window.userGodMode = true;
                        isGodMode = true;
                    }
                    if (currentUserData && currentUserData.company_id) {
                        $.ajax({
                            url: `/api/v1/companies/${currentUserData.company_id}`,
                            type: 'GET',
                            headers: ajaxHeaders,
                            success: function(compRes) {
                                currentUserData.company = compRes.data;
                                applyRoleRestrictions();
                            },
                            error: applyRoleRestrictions
                        });
                    } else {
                        applyRoleRestrictions();
                    }
                }
            });

            function applyRoleRestrictions() {
                if (isEmpAdminPower) {
                    $('#globalFilterCard, #filterCompanyContainer, #filterBranchContainer').show();
                } else {
                    $('#globalFilterCard').hide();
                }

                let canViewTable = isEmpAdminPower || window.hasPerm('emp_dir_view') || window.hasPerm(
                    'employee_view') || window.hasPerm('emp_view');
                $('#desktopTableContainer').toggle(canViewTable);

                let canAdd = isEmpAdminPower || window.hasPerm('emp_dir_add') || window.hasPerm(
                        'emp_dir_add_direct') ||
                    window.hasPerm('employee_add') || window.hasPerm('employee_add_direct');
                if (canAdd) $('#topActionButtons').show();
            }

            // 2. Top Filter Select2 (Company & Branch)
            $('#filter_company').select2({
                width: '100%',
                placeholder: 'Search company...',
                allowClear: true,
                ajax: {
                    url: '/api/v1/companies/search-dynamic',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: p => ({
                        q: p.term || ''
                    }),
                    processResults: res => ({
                        results: $.map(res.data || [], item => ({
                            id: item.id,
                            text: `${item.company_name} (${item.company_code})`
                        }))
                    })
                }
            });

            $('#filter_branch').select2({
                width: '100%',
                placeholder: 'Search branch...',
                allowClear: true,
                ajax: {
                    url: '/api/v1/branches/search-dynamic',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: p => ({
                        q: p.term || '',
                        company_id: $('#filter_company').val()
                    }),
                    processResults: res => {
                        let branches = $.map(res.data || [], item => ({
                            id: item.id,
                            text: item.branch_name
                        }));
                        branches.unshift({
                            id: 'HO',
                            text: 'Head Office'
                        });
                        return {
                            results: branches
                        };
                    }
                }
            });

            $('#filter_company').on('change', function() {
                $('#filter_branch').empty().trigger('change');
                lastLoadedPage = -1;
                if (table) table.ajax.reload();
            });

            $('#filter_branch').on('change', function() {
                lastLoadedPage = -1;
                if (table) table.ajax.reload();
            });

            $('#resetDirFiltersBtn').on('click', function() {
                $('#filter_company, #filter_branch').val(null).trigger('change');
                lastLoadedPage = -1;
                if (table) table.ajax.reload();
            });

            // 3. Modal Select2 Dropdowns
            $('#m_company_id, #transferred_to_company').select2({
                dropdownParent: $('#employeeModal .modal-content'),
                width: '100%',
                placeholder: 'Select company...',
                allowClear: true,
                ajax: {
                    url: '/api/v1/companies/search-dynamic',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: p => ({
                        q: p.term || ''
                    }),
                    processResults: res => ({
                        results: $.map(res.data || [], item => ({
                            id: item.id,
                            text: item.company_name
                        }))
                    })
                }
            });

            $('#m_branch_id').select2({
                dropdownParent: $('#employeeModal .modal-content'),
                width: '100%',
                placeholder: 'Select branch...',
                allowClear: true,
                ajax: {
                    url: '/api/v1/branches/search-dynamic',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: p => ({
                        q: p.term || '',
                        company_id: $('#m_company_id').val()
                    }),
                    processResults: res => {
                        let branches = $.map(res.data || [], item => ({
                            id: item.id,
                            text: item.branch_name
                        }));
                        branches.unshift({
                            id: 'HO',
                            text: 'Head Office (Main)'
                        });
                        return {
                            results: branches
                        };
                    }
                }
            });

            $('#m_department_id').select2({
                dropdownParent: $('#employeeModal .modal-content'),
                width: '100%',
                placeholder: 'Select department...',
                allowClear: true,
                ajax: {
                    url: '/api/v1/departments/search-dynamic',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: p => ({
                        q: p.term || '',
                        company_id: $('#m_company_id').val(),
                        branch_id: $('#m_branch_id').val(),
                        type: 'employee'
                    }),
                    processResults: res => ({
                        results: $.map(res.data || [], item => ({
                            id: item.id,
                            text: item.department_name
                        }))
                    })
                }
            });

            $('#designation_input').select2({
                dropdownParent: $('#employeeModal .modal-content'),
                width: '100%',
                placeholder: 'Select designation...',
                allowClear: true,
                ajax: {
                    url: '/api/v1/designations/search-dynamic',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: p => ({
                        q: p.term || '',
                        department_id: $('#m_department_id').val()
                    }),
                    processResults: res => ({
                        results: $.map(res.data || [], item => ({
                            id: item.id,
                            text: item.designation_name
                        }))
                    })
                }
            });

            $('#m_company_id').on('change select2:select select2:clear', function(e) {
                let compData = $(this).select2('data');
                let compId = (e.params && e.params.data && e.params.data.id) ?
                    e.params.data.id :
                    ((compData && compData.length > 0 && compData[0].id) ? compData[0].id : $(this)
                        .val());

                if (!$('#m_branch_id').prop('disabled')) $('#m_branch_id').empty().trigger('change');
                $('#m_department_id').empty().trigger('change');

                if (!$('#edit_id').val()) {
                    if (compId) fetchNextSmartId(compId);
                    else $('#m_member_id').val('');
                }
            });

            $('#m_branch_id').on('change', function() {
                $('#m_department_id').empty().trigger('change');
            });

            $('#m_department_id').on('change', function() {
                $('#designation_input').empty().trigger('change');
                checkDriverDeptRequirement();
            });

            // 4. DataTable Initialization (All-Time Directory)
            let loggedInEmail = "{{ auth()->user()?->email ?? '' }}";
            let loggedInRole = "{{ strtolower(auth()->user()?->role ?? '') }}";
            let isGodFromBlade = loggedInEmail === 'admin@jankivilla.com' || loggedInEmail ===
                'vedprakash@infoera.in' || ['admin', 'superadmin', 'ceo', 'super_admin'].includes(loggedInRole);
            isGodMode = window.userGodMode === true || isGodFromBlade;
            let isDirectorMode =
                "{{ auth()->check() && (auth()->user()->getTable() === 'directors' || (method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('Director'))) ? 'true' : 'false' }}" ===
                'true';

            let canExport = isGodMode || isDirectorMode || window.hasPerm('emp_dir_export') || window.hasPerm(
                'employee_export');
            let canPrint = isGodMode || isDirectorMode || window.hasPerm('emp_dir_print') || window.hasPerm(
                'employee_print');
            let tableButtons = [];

            if (canExport) {
                $('#mobileCustomExcelBtn').removeClass('d-none');
                tableButtons.push({
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel me-1"></i> Export to Excel',
                    className: 'btn btn-success btn-sm fw-bold shadow-sm d-none d-md-inline-block',
                    filename: () => (currentUserData?.company_name || 'Jankivilla') +
                        ' - Employee Directory',
                    exportOptions: {
                        columns: [2, 3, 5, 6, 8, 9, 10, 11, 12, 13]
                    },
                    action: function(e, dt, button, config) {
                        var self = this;
                        var oldStart = dt.settings()[0]._iDisplayStart;
                        var oldLength = dt.settings()[0]._iDisplayLength;
                        dt.one('preXhr', function(e, s, data) {
                            data.start = 0;
                            data.length = -1;
                            dt.one('preDraw', function(e, settings) {
                                $.fn.dataTable.ext.buttons.excelHtml5.action.call(
                                    self,
                                    e, dt, button, config);
                                dt.one('preXhr', function(e, s, data) {
                                    settings._iDisplayStart = oldStart;
                                    data.length = oldLength;
                                });
                                setTimeout(dt.ajax.reload, 0);
                                return false;
                            });
                        });
                        dt.ajax.reload();
                    }
                });
            }

            if (canPrint) {
                $('#mobileCustomPrintBtn').removeClass('d-none');
                tableButtons.push({
                    text: '<i class="fas fa-print me-1"></i> Print',
                    className: 'btn btn-primary btn-sm fw-bold shadow-sm ms-2 d-none d-md-inline-block',
                    action: function() {
                        window.open(buildDirPrintUrl(), '_blank');
                    }
                });
            }

            $('#mobileCustomExcelBtn').on('click', function() {
                if (table) table.button('.buttons-excel').trigger();
            });

            $('#mobileCustomPrintBtn').on('click', function() {
                window.open(buildDirPrintUrl(), '_blank');
            });

            table = $('#empTable').DataTable({
                language: {
                    infoFiltered: ''
                },
                serverSide: true,
                autoWidth: false,
                ajax: {
                    url: '/api/v1/employees',
                    type: 'GET',
                    headers: ajaxHeaders,
                    data: function(d) {
                        d.company_id = $('#filter_company').val();
                        d.branch_id = $('#filter_branch').val();
                        d.time_scope = 'all_time';
                    },
                    dataSrc: 'data'
                },
                dom: '<"row mb-3"<"col-md-6"B><"col-md-6"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>',
                buttons: tableButtons,
                columns: [{
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: data =>
                            `<input type="checkbox" class="form-check-input border-secondary row-checkbox" value="${data}">`
                    },
                    {
                        data: null,
                        className: 'd-none',
                        orderable: false,
                        searchable: false,
                        render: (d, t, r, meta) => meta.row + 1
                    },
                    {
                        data: 'member_id',
                        render: (data, type) => type === 'export' ? (data || 'N/A') :
                            `<span class="emp-id-badge">${data || 'N/A'}</span>`
                    },
                    {
                        data: 'full_name',
                        render: function(data, type, row) {
                            if (type === 'export') return data || 'Unknown';
                            let nameHtml = isEmpAdminPower ?
                                `<a href="javascript:void(0)" class="emp-service-record-trigger" data-id="${row.id}" title="View Service Record">${data || 'Unknown'}</a>` :
                                `<div class="fw-bold text-dark">${data || 'Unknown'}</div>`;
                            return `${nameHtml}${row.role ? `<div><small class="text-muted"><i class="fas fa-shield-alt text-warning me-1"></i>${row.role}</small></div>` : ''}`;
                        }
                    },
                    {
                        data: null,
                        render: (d, t, row) =>
                            `<div class="fw-medium">${row.company ? row.company.company_name : 'No Company'}</div><small class="text-muted"><i class="fas fa-code-branch me-1"></i>${row.branch ? row.branch.branch_name : 'Head Office'}</small>`
                    },
                    {
                        data: null,
                        className: 'd-none',
                        render: (d, t, row) => row.company ? row.company.company_name :
                            'Master Head Office'
                    },
                    {
                        data: null,
                        className: 'd-none',
                        render: (d, t, row) => row.branch ? row.branch.branch_name : 'Head Office'
                    },
                    {
                        data: null,
                        render: (d, t, row) =>
                            `<div class="fw-medium">${row.department ? row.department.department_name : 'N/A'}</div><small class="text-primary fw-bold">${row.designation ? (typeof row.designation === 'object' ? row.designation.designation_name : row.designation) : 'N/A'}</small>`
                    },
                    {
                        data: null,
                        className: 'd-none',
                        render: (d, t, row) => row.department ? row.department.department_name : 'N/A'
                    },
                    {
                        data: null,
                        className: 'd-none',
                        render: (d, t, row) => row.designation ? (typeof row.designation ===
                            'object' ?
                            row.designation.designation_name : row.designation) : 'N/A'
                    },
                    {
                        data: 'contact_no',
                        className: 'd-none',
                        render: data => data || 'N/A'
                    },
                    {
                        data: 'doj',
                        render: function(data, type) {
                            let formatted = formatDateIndian(data);
                            if (type === 'export') return formatted;
                            return data ?
                                `<i class="fas fa-calendar-alt text-secondary me-1"></i><span class="fw-medium">${formatted}</span>` :
                                '<span class="text-muted">N/A</span>';
                        }
                    },
                    {
                        data: 'employment_stage',
                        render: (data, type) => type === 'export' ? (data || 'On Board') :
                            `<span class="badge border border-info text-info"><i class="fas fa-layer-group me-1"></i>${data || 'On Board'}</span>`
                    },
                    {
                        data: 'emp_status',
                        className: 'text-center',
                        render: function(data, type, row) {
                            let s = (data || 'active').toLowerCase();
                            if (type === 'export') return s.charAt(0).toUpperCase() + s.slice(
                                1);
                            let badge = s === 'active' ?
                                `<span class="status-active">Active</span>` :
                                (s === 'pending' ?
                                    `<span class="status-pending">Pending</span>` :
                                    (s === 'transferred' ?
                                        `<span class="status-transferred">Transferred</span>` :
                                        `<span class="status-inactive">${s.charAt(0).toUpperCase() + s.slice(1)}</span>`
                                    ));
                            let toggleHtml = (canEmpToggleStatus && s !== 'transferred') ?
                                `<div class="form-check form-switch d-inline-block ms-2 mb-0 align-middle">
                                       <input class="form-check-input emp-status-toggle" type="checkbox" style="cursor:pointer;" data-id="${row.id}" ${s === 'active' ? 'checked' : ''}>
                                   </div>` : '';
                            return `<div class="d-flex align-items-center justify-content-center">${badge}${toggleHtml}</div>`;
                        }
                    },
                    {
                        data: 'id',
                        orderable: false,
                        className: 'text-center action-btns text-nowrap',
                        render: function(data, type, row) {
                            let actions =
                                `<button class="btn btn-sm btn-info view-employee text-white shadow-sm" data-id="${row.id}" title="View Details"><i class="fas fa-eye"></i></button>`;
                            if ((row.emp_status || '').toLowerCase() === 'pending') {
                                if (window.hasPerm('emp_dir_approve') || window.hasPerm(
                                        'employee_approve')) actions +=
                                    ` <button class="btn btn-sm btn-success approve-emp-btn shadow-sm" data-id="${row.id}" title="Approve"><i class="fas fa-check-circle"></i></button>`;
                                if (window.hasPerm('emp_dir_reject') || window.hasPerm(
                                        'employee_reject')) actions +=
                                    ` <button class="btn btn-sm btn-danger reject-emp-btn shadow-sm" data-id="${row.id}" title="Reject"><i class="fas fa-times-circle"></i></button>`;
                            }
                            if (window.hasPerm('emp_dir_edit') || window.hasPerm(
                                    'employee_edit'))
                                actions +=
                                ` <button class="btn btn-sm btn-primary edit-employee shadow-sm" data-id="${row.id}" title="Edit"><i class="fas fa-edit"></i></button>`;
                            if (isGodMode || isEmpAdminPower) {
                                actions +=
                                    ` <a href="/${currentPortal}/kyc/${row.id}?token=${encodeURIComponent(apiToken)}" target="_blank" class="btn btn-sm btn-secondary text-white shadow-sm" title="Download KYC"><i class="fas fa-file-pdf"></i></a>`;
                            }
                            return actions;
                        }
                    }
                ],
                drawCallback: function(settings) {
                    let info = this.api().page.info();
                    let currentPage = info.page;
                    let shouldAppend = (currentPage > 0 && currentPage > lastLoadedPage);
                    if (currentPage === 0) shouldAppend = false;

                    loadMobileCards(settings.json && settings.json.data ? settings.json.data : [],
                        shouldAppend);
                    lastLoadedPage = currentPage;

                    $('#selectAll').prop('checked', false);
                    updateEmpFloatingBar();
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();
                }
            });

            // 5. Mobile Cards Renderer + Load More + Server-Side Search
            function loadMobileCards(data, shouldAppend = false) {
                $('#cardsLoader').hide();
                let html = '';

                if (!data || data.length === 0) {
                    if (!shouldAppend) {
                        $('#mobileCardsContainer').html(
                            '<div class="text-center text-muted p-4 border rounded-3 bg-white shadow-sm">No employees found.</div>'
                        );
                    }
                } else {
                    data.forEach(emp => {
                        let s = (emp.emp_status || 'active').toLowerCase();
                        let statusHtml = s === 'active' ? `<span class="status-active">Active</span>` :
                            (s === 'pending' ? `<span class="status-pending">Pending</span>` :
                                (s === 'transferred' ?
                                    `<span class="status-transferred">Transferred</span>` :
                                    `<span class="status-inactive">${s.charAt(0).toUpperCase() + s.slice(1)}</span>`
                                ));

                        let toggleHtml = (canEmpToggleStatus && s !== 'transferred') ?
                            `<div class="form-check form-switch d-inline-block ms-2 mb-0 align-middle">
                                   <input class="form-check-input emp-status-toggle" type="checkbox" style="cursor:pointer;" data-id="${emp.id}" ${s === 'active' ? 'checked' : ''}>
                               </div>` : '';

                        let compName = emp.company ? emp.company.company_name : 'Master HO';
                        let branchName = emp.branch ? emp.branch.branch_name : 'Head Office';
                        let deptName = emp.department ? emp.department.department_name : 'N/A';
                        let desigName = (typeof emp.designation === 'object' && emp.designation !==
                                null) ?
                            emp.designation.designation_name : (emp.designation || '-');

                        let nameHtml = isEmpAdminPower ?
                            `<a href="javascript:void(0)" class="emp-service-record-trigger fs-6" data-id="${emp.id}" title="View Service Record">${emp.full_name}</a>` :
                            `<h6 class="fw-bold mb-0 text-dark">${emp.full_name}</h6>`;

                        let checkboxHtml = (isEmpAdminPower || window.hasPerm('emp_dir_delete') ||
                                window
                                .hasPerm('employee_delete')) ?
                            `<input type="checkbox" class="form-check-input border-secondary mobile-row-checkbox mt-1 me-2" value="${emp.id}" style="transform: scale(1.2);">` :
                            '';

                        // Icons-only action buttons for clean mobile UI
                        let actionHtml =
                            `<div class="d-flex gap-2 border-top pt-2 mt-2">
                            <button type="button" class="btn btn-sm btn-light text-info flex-fill view-employee" data-id="${emp.id}" title="View"><i class="fas fa-eye"></i></button>`;
                        if (s === 'pending') {
                            if (window.hasPerm('emp_dir_approve') || window.hasPerm('employee_approve'))
                                actionHtml +=
                                `<button type="button" class="btn btn-sm btn-light text-success flex-fill approve-emp-btn" data-id="${emp.id}" title="Approve"><i class="fas fa-check-circle"></i></button>`;
                            if (window.hasPerm('emp_dir_reject') || window.hasPerm('employee_reject'))
                                actionHtml +=
                                `<button type="button" class="btn btn-sm btn-light text-danger flex-fill reject-emp-btn" data-id="${emp.id}" title="Reject"><i class="fas fa-times-circle"></i></button>`;
                        }
                        if (window.hasPerm('emp_dir_edit') || window.hasPerm('employee_edit')) {
                            actionHtml +=
                                `<button type="button" class="btn btn-sm btn-light text-primary flex-fill edit-employee" data-id="${emp.id}" title="Edit"><i class="fas fa-edit"></i></button>`;
                        }
                        if (isGodMode || isEmpAdminPower) {
                            actionHtml +=
                                `<a href="/${currentPortal}/kyc/${emp.id}?token=${encodeURIComponent(apiToken)}" target="_blank" class="btn btn-sm btn-light text-secondary flex-fill" title="KYC"><i class="fas fa-file-pdf"></i></a>`;
                        }
                        actionHtml += `</div>`;

                        html += `
                        <div class="emp-card mobile-emp-item">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex align-items-start">
                                    ${checkboxHtml}
                                    <div>
                                        ${nameHtml}
                                        <div class="emp-id-badge">${emp.member_id || 'N/A'}</div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center flex-shrink-0">
                                    ${statusHtml}${toggleHtml}
                                </div>
                            </div>
                            <div class="small text-secondary">
                                <div class="mt-1"><i class="fas fa-building me-1 text-primary"></i> ${compName} &bull; ${branchName}</div>
                                <div class="mt-1"><i class="fas fa-briefcase me-1 text-muted"></i> ${deptName} - ${desigName}</div>
                                <div class="d-flex justify-content-between mt-1">
                                    <span><i class="fas fa-phone-alt me-1 text-muted"></i> ${emp.contact_no || 'N/A'}</span>
                                    <span><i class="fas fa-calendar-check me-1 text-muted"></i> <strong class="text-dark">${formatDateIndian(emp.doj)}</strong></span>
                                </div>
                            </div>
                            ${actionHtml}
                        </div>`;
                    });

                    if (shouldAppend) $('#mobileCardsContainer').append(html);
                    else $('#mobileCardsContainer').html(html);
                }

                if (table && table.page.info()) {
                    let info = table.page.info();
                    $('#loadMoreContainer').toggle(info.page < info.pages - 1);
                }
            }

            $('#loadMoreCardsBtn').on('click', function() {
                let btn = $(this),
                    orig = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin me-2"></i> Loading...').prop('disabled',
                    true);
                table.page('next').draw('page');
                setTimeout(() => btn.html(orig).prop('disabled', false), 600);
            });

            $('#mobileSearch').on('keyup', function() {
                clearTimeout(mobileSearchTimer);
                let val = $(this).val();
                mobileSearchTimer = setTimeout(() => {
                    lastLoadedPage = -1;
                    if (table) table.search(val).draw();
                }, 400);
            });

            // 6. Open Add Modal
            window.openAddModal = function() {
                $('#empForm')[0].reset();
                $('#empForm .is-invalid').removeClass('is-invalid');
                $('#edit_id').val('');
                $('#form_method').val('POST');
                $('#is_transfer').val('0');
                $('#transfer_old_id').val('');
                lastCheckedEmpAadhar = '';
                $('#aadharCheckMsg').empty();
                $('#aadharCheckSectionCard').show();
                $('.service-status-section').hide();
                $('#doa_container, #spouse_name_container').hide();
                $('#m_role').val('employee');
                $('#m_company_id, #m_branch_id, #m_department_id, #designation_input').empty().trigger(
                    'change');
                $('.file-preview-wrapper').hide().find('.preview-content').empty();
                populateBankDetails([{}]);
                                resetHealthInsuranceForm();
                $('#nom_same_as_emp').prop('checked', false);
                $('.nom-comm-field').prop('readonly', false).removeClass('bg-light');

                $('.nom-corr-field').prop('readonly', false).removeClass('bg-light');

                let scope = checkUserScope();
                let hasDirect = scope.isGod || scope.isDirector || window.hasPerm('emp_dir_add_direct') ||
                    window.hasPerm('employee_add_direct') || window.hasPerm('emp_dir_add');

                if (scope.isGod || scope.isDirector || (scope.isMaster && scope.isHO)) {
                    $('#m_company_id, #m_branch_id').prop('disabled', false);
                } else if (scope.isMaster && !scope.isHO) {
                    $('#m_company_id').append(new Option(currentUserData.company_name, currentUserData
                        .company_id, true, true)).prop('disabled', true).trigger('change');
                    $('#m_branch_id').append(new Option(currentUserData.branch_name, currentUserData
                        .branch_id,
                        true, true)).prop('disabled', true).trigger('change');
                } else if (!scope.isMaster && scope.isHO) {
                    $('#m_company_id').append(new Option(currentUserData.company_name, currentUserData
                        .company_id, true, true)).prop('disabled', true).trigger('change');
                    $('#m_branch_id').prop('disabled', false);
                } else if (currentUserData) {
                    $('#m_company_id').append(new Option(currentUserData.company_name, currentUserData
                        .company_id, true, true)).prop('disabled', true).trigger('change');
                    $('#m_branch_id').append(new Option(currentUserData.branch_name, currentUserData
                        .branch_id,
                        true, true)).prop('disabled', true).trigger('change');
                }

                if (!hasDirect) {
                    $('#emp_status').html('<option value="pending" selected>Pending (Request)</option>')
                        .prop(
                            'disabled', true);
                    $('#saveBtn').html('<i class="fas fa-paper-plane me-1"></i> Submit Request');
                } else {
                    $('#emp_status').html(
                            '<option value="active">Active</option><option value="inactive">In-Active</option>'
                        )
                        .val('active').prop('disabled', false);
                    $('#saveBtn').html('<i class="fas fa-check-circle me-1"></i> Save Employee Record');
                }

                let initialCompId = $('#m_company_id').val();
                if (initialCompId) fetchNextSmartId(initialCompId);
                else $('#m_member_id').val('');

                window.isEmpTabLoading = true;
                $('#employeeModal .nav-pills a:first').tab('show');
                window.isEmpTabLoading = false;
                updateEmpStepper();
                checkDriverDeptRequirement();
                $('#employeeModal').modal('show');
            };

            // 7. Edit Employee
            $(document).on('click', '.edit-employee', function() {
                let id = $(this).data('id');
                let btn = $(this),
                    originalHtml = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

                $.ajax({
                    url: `/api/v1/employees/${id}`,
                    type: 'GET',
                    headers: ajaxHeaders,
                    success: function(res) {
                        let emp = res.data;
                        $('#empForm')[0].reset();
                        $('#empForm .is-invalid').removeClass('is-invalid');
                        $('#edit_id').val(emp.id);
                        $('#form_method').val('PUT');
                        $('#aadharCheckSectionCard').show();
                        $('#aadharCheckMsg').empty();
                        $('.service-status-section').show();

                        Object.keys(emp).forEach(key => {
                            let input = $(`#empForm [name="${key}"]`);
                            if (input.length > 0 && input.attr('type') !== 'file' &&
                                input.attr('type') !== 'radio') {
                                if (typeof emp[key] !== 'object' && emp[key] !==
                                    null)
                                    input.val(emp[key]);
                            }
                        });

                        $('#m_role').val(emp.role || 'employee');
                        if (emp.gender) $(`input[name="gender"][value="${emp.gender}"]`)
                            .prop(
                                'checked', true);
                        if (emp.marital_status) $(
                                `input[name="marital_status"][value="${emp.marital_status}"]`
                            )
                            .prop('checked', true).trigger('change');
                        $('#emp_status').val(emp.emp_status).prop('disabled', false)
                            .trigger(
                                'change');
                        $('#employment_stage').val(emp.employment_stage || 'On Board')
                            .trigger(
                                'change');

                        populateBankDetails(emp.bank_details || emp.bankDetails || []);
                                                populateHealthInsuranceForm(emp.health_insurance || emp.healthInsurance || null);
                        $('#nom_same_as_emp').prop('checked', false);
                        $('.nom-comm-field').prop('readonly', false).removeClass('bg-light');


                        let commStr = emp.communication_address || '';
                        let corrStr = emp.correspondence_address || '';
                        parseAndFillAddress(commStr, 'comm');
                        parseAndFillAddress(corrStr, 'corr');
                        $('#same_as_comm').prop('checked', commStr !== '' && commStr ===
                            corrStr);

                        $('#nominee_father_name').val(emp.nominee_father_name || '');
                        fillEmpNomineeAddressJson(emp.nominee_address_json);

                        $('#m_company_id, #m_branch_id, #m_department_id, #designation_input')
                            .empty();
                        if (emp.company) $('#m_company_id').append(new Option(emp.company
                            .company_name, emp.company_id, true, true));
                        if (emp.branch) $('#m_branch_id').append(new Option(emp.branch
                            .branch_name, emp.branch_id, true, true));
                        else $('#m_branch_id').append(new Option('Head Office (Main)', 'HO',
                            true, true));
                        if (emp.department) $('#m_department_id').append(new Option(emp
                            .department.department_name, emp.department_id, true,
                            true));
                        if (emp.designation) {
                            let dName = typeof emp.designation === 'object' ? emp
                                .designation
                                .designation_name : emp.designation;
                            $('#designation_input').append(new Option(dName, emp
                                .designation_id,
                                true, true));
                        }

                        let scope = checkUserScope();
                        if (scope.isGod || scope.isDirector || (scope.isMaster && scope
                                .isHO)) {
                            $('#m_company_id, #m_branch_id').prop('disabled', false);
                        } else if (!scope.isMaster && scope.isHO) {
                            $('#m_company_id').prop('disabled', true);
                            $('#m_branch_id').prop('disabled', false);
                        } else {
                            $('#m_company_id, #m_branch_id').prop('disabled', true);
                        }

                        renderDocPreviews(emp);
                        $('#saveBtn').html(
                            '<i class="fas fa-check-circle me-1"></i> Update Employee Record'
                        );

                        window.isEmpTabLoading = true;
                        $('#employeeModal .nav-pills a:first').tab('show');
                        window.isEmpTabLoading = false;
                        updateEmpStepper();
                        checkDriverDeptRequirement();
                        $('#employeeModal').modal('show');
                    },
                    complete: function() {
                        btn.html(originalHtml).prop('disabled', false);
                    }
                });
            });

            // 8. View Full Profile Modal
            $(document).on('click', '.view-employee', function() {
                let id = $(this).data('id');
                let btn = $(this),
                    originalHtml = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

                $.ajax({
                    url: `/api/v1/employees/${id}`,
                    type: 'GET',
                    headers: ajaxHeaders,
                    success: function(res) {
                        let d = res.data;
                        let desigName = (typeof d.designation === 'object' && d
                            .designation !==
                            null) ? d.designation.designation_name : (d.designation ||
                            'N/A');
                        let deptName = (typeof d.department === 'object' && d.department !==
                            null) ? d.department.department_name : 'N/A';
                        let statusColor = d.emp_status === 'active' ? 'success' : (d
                            .emp_status === 'pending' ? 'warning' : (d.emp_status ===
                                'transferred' ? 'info' : 'danger'));
                        let imgUrl = d.passport_photo ?
                            (d.passport_photo.startsWith('/') ? d.passport_photo : '/' + d
                                .passport_photo) :
                            `https://ui-avatars.com/api/?name=${encodeURIComponent(d.full_name || 'User')}&background=1A365D&color=fff&size=128`;

                        let bdArray = d.bank_details || d.bankDetails || [];
                        let bankCards = bdArray.length ?
                            bdArray.map((b, i) => `
                                <div class="col-12 border rounded p-2 bg-white">
                                    <div class="small fw-bold text-primary mb-1">Account #${i + 1} (${(b.account_type || 'N/A').toUpperCase()})</div>
                                    <div class="row g-2 small">
                                        <div class="col-sm-4"><strong>Bank:</strong> ${b.bank_name || 'N/A'}</div>
                                        <div class="col-sm-4"><strong>A/c No:</strong> ${b.account_no || 'N/A'}</div>
                                        <div class="col-sm-4"><strong>IFSC:</strong> ${(b.ifsc_code || 'N/A').toUpperCase()}</div>
                                    </div>
                                </div>`).join('') :
                            '<div class="col-12 text-muted small">No bank details recorded.</div>';

                                                    let hi = d.health_insurance || d.healthInsurance || null;
                        let healthHtml = hi ? `
                            <div class="row g-2 small">
                                <div class="col-6 col-md-4"><label class="text-muted d-block">Insurance Company</label><strong>${hi.insurance_company || 'N/A'}</strong></div>
                                <div class="col-6 col-md-4"><label class="text-muted d-block">Policy No</label><strong>${hi.policy_no || 'N/A'}</strong></div>
                                <div class="col-6 col-md-4"><label class="text-muted d-block">Policy Type</label><strong>${hi.policy_type || 'N/A'}</strong></div>
                                <div class="col-6 col-md-4"><label class="text-muted d-block">Insurance Date</label><strong>${formatDateIndian(hi.insurance_date)}</strong></div>
                                <div class="col-6 col-md-4"><label class="text-muted d-block">Sum Insured</label><strong>₹ ${hi.sum_insured || '0.00'}</strong></div>
                                <div class="col-6 col-md-4"><label class="text-muted d-block">Premium</label><strong>₹ ${hi.premium_amount || '0.00'} (${hi.premium_term || 'N/A'})</strong></div>
                                <div class="col-6 col-md-4"><label class="text-muted d-block">Premium Due Date</label><strong>${formatDateIndian(hi.premium_due_date)}</strong></div>
                                <div class="col-6 col-md-4"><label class="text-muted d-block">Renewal Date</label><strong>${formatDateIndian(hi.renewal_date)}</strong></div>
                                <div class="col-6 col-md-4"><label class="text-muted d-block">Health Card No</label><strong>${hi.health_card_no || 'N/A'}</strong></div>
                                <div class="col-6 col-md-4"><label class="text-muted d-block">TPA Name</label><strong>${hi.tpa_name || 'N/A'}</strong></div>
                                <div class="col-6 col-md-4"><label class="text-muted d-block">Policy Status</label><strong>${hi.policy_status || 'N/A'}</strong></div>
                            </div>
                                                       ${(() => {
                                let tpaClaims = Array.isArray(hi.tpa_claims) ? hi.tpa_claims : [];
                                if (tpaClaims.length === 0 && hi.has_tpa_claim && (hi.claim_no || hi.hospital_name || hi.claim_amount)) {
                                    tpaClaims = [{
                                        claim_no: hi.claim_no, hospital_name: hi.hospital_name,
                                        admission_date: hi.admission_date, discharge_date: hi.discharge_date,
                                        claim_amount: hi.claim_amount, approved_amount: hi.approved_amount,
                                        settlement_amount: hi.settlement_amount
                                    }];
                                }
                                if (!tpaClaims.length) return '';
                                return `<div class="mt-3 pt-2 border-top">
                                    <div class="fw-bold text-danger small mb-2">TPA Claim Details (${tpaClaims.length})</div>
                                    ${tpaClaims.map((c, idx) => `
                                        <div class="border rounded p-2 mb-2 bg-white small">
                                            <div class="fw-bold text-danger mb-1">Claim #${idx + 1} ${c.claim_no ? `- ${c.claim_no}` : ''}</div>
                                            <div class="row g-2">
                                                <div class="col-6 col-md-4"><label class="text-muted d-block">Hospital</label><strong>${c.hospital_name || 'N/A'}</strong></div>
                                                <div class="col-6 col-md-4"><label class="text-muted d-block">Admission / Discharge</label><strong>${formatDateIndian(c.admission_date)} - ${formatDateIndian(c.discharge_date)}</strong></div>
                                                <div class="col-4 col-md-4"><label class="text-muted d-block">Claim Amt</label><strong>₹ ${c.claim_amount ?? '0.00'}</strong></div>
                                                <div class="col-4 col-md-4"><label class="text-muted d-block">Approved Amt</label><strong>₹ ${c.approved_amount ?? '0.00'}</strong></div>
                                                <div class="col-4 col-md-4"><label class="text-muted d-block">Settlement Amt</label><strong>₹ ${c.settlement_amount ?? '0.00'}</strong></div>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>`;
                            })()}` : '<p class="text-muted fst-italic mb-0 small">No ESIC / Health Insurance policy recorded.</p>';



                        let docList = [{
                                key: 'passport_photo',
                                label: 'Passport Photo'
                            }, {
                                key: 'signature_photo',
                                label: 'Signature'
                            },
                            {
                                key: 'aadhar_pdf',
                                label: 'Aadhar Card'
                            }, {
                                key: 'pan_pdf',
                                label: 'PAN Card'
                            },
                            {
                                key: 'bank_passbook_pdf',
                                label: 'Bank Proof'
                            }, {
                                key: 'driving_license_pdf',
                                label: 'Driving License'
                            },
                            {
                                key: 'tenth_pdf',
                                label: '10th Marksheet'
                            }, {
                                key: 'twelfth_pdf',
                                label: '12th Marksheet'
                            },
                            {
                                key: 'graduation_pdf',
                                label: 'Graduation Cert'
                            }, {
                                key: 'pg_pdf',
                                label: 'PG Cert'
                            },
                            {
                                key: 'other_pdf',
                                label: 'Other Doc'
                            }, {
                                key: 'appointment_letter',
                                label: 'Appointment Letter'
                            },
                            {
                                key: 'invitation_letter',
                                label: 'Invitation Letter'
                            }, {
                                key: 'kyc_pdf',
                                label: 'KYC Document'
                            },
                            {
                                key: 'nom_aadhar_pdf',
                                label: 'Nominee Aadhar'
                            }
                        ];
                        let docsHtml = docList.filter(doc => d[doc.key])
                            .map(doc =>
                                `<a href="/${d[doc.key]}" target="_blank" class="btn btn-outline-primary btn-sm"><i class="fas fa-file-alt me-1"></i> ${doc.label}</a>`
                            )
                            .join('') ||
                            '<p class="text-muted fst-italic mb-0">No documents uploaded.</p>';

                        let html = `
                        <div class="card border-0 shadow-none bg-transparent">
                            <div class="d-flex flex-column flex-md-row align-items-center bg-white p-3 p-md-4 border-bottom">
                                <img src="${imgUrl}" alt="Profile" class="rounded-circle mb-3 mb-md-0 me-md-4" style="width: 90px; height: 90px; object-fit: cover; border: 4px solid #f1f5f9;">
                                <div class="text-center text-md-start flex-grow-1">
                                    <h5 class="fw-bold text-dark mb-1">${d.full_name || '-'}</h5>
                                    <div class="text-secondary small mb-2"><i class="fas fa-briefcase me-1"></i> ${desigName} | ${deptName}</div>
                                    <div class="d-flex flex-wrap gap-2 justify-content-center justify-content-md-start">
                                        <span class="badge bg-dark">${d.member_id || '-'}</span>
                                        <span class="badge bg-warning text-dark">S-ID: ${d.service_id || 'N/A'}</span>
                                        <span class="badge bg-${statusColor} text-uppercase">${d.emp_status}</span>
                                        <span class="badge border border-secondary text-secondary">${d.role || 'Employee'}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="p-3 p-md-4 bg-light">
                                <ul class="nav nav-tabs mb-3 flex-nowrap overflow-auto">
                                    <li class="nav-item"><button class="nav-link active fw-bold small" data-bs-toggle="tab" data-bs-target="#v-tab-official">Official</button></li>
                                    <li class="nav-item"><button class="nav-link fw-bold small" data-bs-toggle="tab" data-bs-target="#v-tab-personal">Personal</button></li>
                                    <li class="nav-item"><button class="nav-link fw-bold small" data-bs-toggle="tab" data-bs-target="#v-tab-bank">Bank &amp; KYC</button></li>
                                    <li class="nav-item"><button class="nav-link fw-bold small" data-bs-toggle="tab" data-bs-target="#v-tab-docs">Documents</button></li>
                                                                        <li class="nav-item"><button class="nav-link fw-bold small" data-bs-toggle="tab" data-bs-target="#v-tab-health">ESIC / Health Ins.</button></li>

                                </ul>
                                <div class="tab-content">
                                    <div class="tab-pane fade show active" id="v-tab-official">
                                        <div class="row g-3 small">
                                            <div class="col-6"><label class="text-muted d-block">Company</label><strong>${d.company ? d.company.company_name : 'N/A'}</strong></div>
                                            <div class="col-6"><label class="text-muted d-block">Branch</label><strong>${d.branch ? d.branch.branch_name : 'Head Office'}</strong></div>
                                            <div class="col-6"><label class="text-muted d-block">Department</label><strong>${deptName}</strong></div>
                                            <div class="col-6"><label class="text-muted d-block">Date of Joining</label><strong>${formatDateIndian(d.doj)}</strong></div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="v-tab-personal">
                                        <div class="row g-3 small">
                                            <div class="col-6"><label class="text-muted d-block">Father's Name</label><strong>${d.father_name || 'N/A'}</strong></div>
                                            <div class="col-6"><label class="text-muted d-block">Mother's Name</label><strong>${d.mother_name || 'N/A'}</strong></div>
                                            <div class="col-4"><label class="text-muted d-block">DOB</label><strong>${formatDateIndian(d.dob)}</strong></div>
                                            <div class="col-4"><label class="text-muted d-block">Gender</label><strong>${d.gender || 'N/A'}</strong></div>
                                            <div class="col-4"><label class="text-muted d-block">Blood Group</label><strong>${d.blood_group || 'N/A'}</strong></div>
                                            <div class="col-6"><label class="text-muted d-block">Contact No</label><strong>${d.contact_no || 'N/A'}</strong></div>
                                            <div class="col-6"><label class="text-muted d-block">Alternate No</label><strong>${d.alternate_no || 'N/A'}</strong></div>
                                            <div class="col-12"><label class="text-muted d-block">Communication Address</label><strong>${d.communication_address || 'N/A'}</strong></div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="v-tab-bank">
                                        <div class="row g-3 small mb-3">
                                            <div class="col-6"><label class="text-muted d-block">Aadhar No</label><strong>${d.aadhar_no || 'N/A'}</strong></div>
                                            <div class="col-6"><label class="text-muted d-block">PAN No</label><strong class="text-uppercase">${d.pan_no || 'N/A'}</strong></div>
                                        </div>
                                        <div class="row g-2">${bankCards}</div>
                                    </div>
                                    <div class="tab-pane fade" id="v-tab-docs">
                                        <div class="d-flex flex-wrap gap-2">${docsHtml}</div>
                                    </div>
                                                                        <div class="tab-pane fade" id="v-tab-health">${healthHtml}</div>

                                </div>
                            </div>
                        </div>`;
                        $('#viewDetailsBody').html(html);
                        $('#viewModal').modal('show');
                    },
                    complete: function() {
                        btn.html(originalHtml).prop('disabled', false);
                    }
                });
            });

            // 9. Form Submit
            $('#empForm').on('submit', function(e) {
                e.preventDefault();
                $('#m_company_id, #m_branch_id, #emp_status').prop('disabled', false);
                if ($('#m_branch_id').val() === 'HO') $('#m_branch_id').val('');

                let id = $('#edit_id').val();
                let formData = new FormData(this);
                                // Mobile browser fix: khali file inputs ko FormData se hatao
                $('#empForm input[type="file"]').each(function() {
                    if (!this.files || this.files.length === 0) {
                        formData.delete(this.name);
                    }
                });

                let btn = $('#saveBtn'),
                    originalHtml = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...').prop('disabled',
                    true);

                $.ajax({
                    url: id ? `/api/v1/employees/${id}` : '/api/v1/employees',
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(res) {
                        $('#employeeModal').modal('hide');
                        Swal.fire('Success', res.message, 'success');
                        lastLoadedPage = -1;
                        if (table) table.ajax.reload(null, false);
                    },
                    error: function(xhr) {
                        if (xhr.status === 422 && xhr.responseJSON?.errors) {
                            let errs = xhr.responseJSON.errors;
                            let firstKey = Object.keys(errs)[0];
                            Swal.fire('Validation Error', errs[firstKey][0], 'error');
                        } else {
                            Swal.fire('Error', xhr.responseJSON?.message ||
                                'Failed to save record.', 'error');
                        }
                    },
                    complete: function() {
                        btn.html(originalHtml).prop('disabled', false);
                    }
                });
            });

            // 10. Auto-Debounce 12-Digit Aadhar Check (No Button)
            function triggerEmpAadharCheck() {
                if ($('#edit_id').val()) return;
                let aadhar = ($('#aadhar_no').val() || '').replace(/\D/g, '').trim();
                $('#aadhar_no').val(aadhar);
                let msgBox = $('#aadharCheckMsg');

                if (aadhar.length !== 12) {
                    lastCheckedEmpAadhar = '';
                    msgBox.empty();
                    return;
                }
                if (aadhar === lastCheckedEmpAadhar) return;
                lastCheckedEmpAadhar = aadhar;

                msgBox.html(
                    '<span class="text-info small"><i class="fas fa-spinner fa-spin me-1"></i>Checking...</span>'
                );
                $.ajax({
                    url: '/api/v1/employees/check-aadhar',
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: {
                        aadhar_no: aadhar
                    },
                    success: function(res) {
                        if (res.exists && res.data) {
                            msgBox.html(
                                '<span class="text-success small fw-bold"><i class="fas fa-check-circle me-1"></i>Existing record found!</span>'
                            );
                            Swal.fire({
                                title: 'Employee Already Exists!',
                                text: `Record found for ${res.data.full_name || 'Employee'}. Do you want to autofill details?`,
                                icon: 'info',
                                showCancelButton: true,
                                confirmButtonText: 'Yes, Autofill',
                                cancelButtonText: 'Cancel'
                            }).then(result => {
                                if (result.isConfirmed) {
                                    fillEmployeeData(res.data);
                                    $('#is_transfer').val('1');
                                    $('#transfer_old_id').val(res.data.id);
                                }
                            });
                        } else {
                            msgBox.empty();
                            $('#is_transfer').val('0');
                            $('#transfer_old_id').val('');
                        }
                    },
                    error: () => msgBox.empty()
                });
            }

            $(document).on('input', '#aadhar_no', function() {
                clearTimeout(empAadharTimer);
                let v = $(this).val().replace(/\D/g, '');
                if (v.length === 12) empAadharTimer = setTimeout(triggerEmpAadharCheck, 600);
                else {
                    lastCheckedEmpAadhar = '';
                    $('#aadharCheckMsg').empty();
                }
            }).on('blur', '#aadhar_no', function() {
                clearTimeout(empAadharTimer);
                if ($(this).val().trim().length === 12) triggerEmpAadharCheck();
            });

            // 11. Tab Locking & Stepper Controls
           function isEmpTabValid(tabSelector, highlight = false) {
                let valid = true,
                    checkedRadios = {},
                    missingLabels = [];

                $(`${tabSelector} .is-invalid`).removeClass('is-invalid');
                $(`${tabSelector} .select2-selection.border-danger`).removeClass('border-danger');

                $(`${tabSelector} [required]`).each(function() {
                    let el = $(this);
                    if (el.prop('disabled')) return;
                    if (el.closest('.d-none').length || (el.is(':hidden') && !el.hasClass('select2-hidden-accessible'))) return;

                    let name = el.attr('name') || el.attr('id');
                    let ok = true;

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
                            el.addClass('is-invalid');
                            if (el.hasClass('select2-hidden-accessible')) {
                                el.next('.select2-container').find('.select2-selection').addClass('border-danger');
                            }
                            let lbl = el.closest('[class*="col-"]').find('label.form-label').first().text().replace('*', '').trim();
                            if (lbl && !missingLabels.includes(lbl)) missingLabels.push(lbl);
                        } else {
                            return false;
                        }
                    }
                });

                if (valid && tabSelector === '#empDocs' && !$('#edit_id').val()) {
                    let reqFiles = ['passport_photo', 'signature_photo', 'aadhar_pdf', 'bank_passbook_pdf'];
                    if ($('#empForm input[name="driving_license_pdf"]').hasClass('driver-req-doc')) reqFiles.push('driving_license_pdf');
                    reqFiles.forEach(fn => {
                        let el = $(`#empForm input[name="${fn}"]`);
                        let hasFile = (el[0]?.files?.length > 0) || el.next('.file-preview-wrapper').is(':visible');
                        if (!hasFile) {
                            valid = false;
                            if (highlight) {
                                el.addClass('is-invalid');
                                let lbl = el.closest('[class*="col-"]').find('label.form-label').first().text().replace('*', '').trim();
                                if (lbl) missingLabels.push(lbl);
                            }
                        }
                    });
                }

                if (valid && tabSelector === '#nomDocsStatus' && !$('#edit_id').val()) {
                    let el = $('#empForm input[name="nom_aadhar_pdf"]');
                    let hasFile = (el[0]?.files?.length > 0) || el.next('.file-preview-wrapper').is(':visible');
                    if (!hasFile) {
                        valid = false;
                        if (highlight) {
                            el.addClass('is-invalid');
                            missingLabels.push('Nominee Aadhar (PDF)');
                        }
                    }
                }

                if (!valid && highlight && missingLabels.length > 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Mandatory Fields Missing',
                        text: 'Please fill: ' + missingLabels.slice(0, 4).join(', '),
                    });
                }

                return valid;
            }


            function updateEmpStepper() {
                let activeHref = $('#employeeModal .nav-pills .nav-link.active').attr('href');
                let idx = EMP_TABS.indexOf(activeHref);
                $('#empPrevBtn').toggleClass('d-none', idx <= 0);
                $('#empSaveNextBtn').toggleClass('d-none', idx === EMP_TABS.length - 1);
                $('#saveBtn').toggleClass('d-none', idx !== EMP_TABS.length - 1);
            }

            $('#employeeModal .nav-pills a[data-bs-toggle="tab"]').on('show.bs.tab', function(e) {
                if (window.isEmpTabLoading) return;
                let tIdx = EMP_TABS.indexOf($(e.target).attr('href'));
                let cIdx = EMP_TABS.indexOf($(e.relatedTarget).attr('href'));
                if (tIdx > cIdx) {
                    for (let i = 0; i < tIdx; i++) {
                        if (!isEmpTabValid(EMP_TABS[i], true)) {
                            e.preventDefault();
                            Swal.fire('Mandatory Fields',
                                'Please fill all mandatory (*) fields before moving to the next tab.',
                                'warning');
                            return;
                        }
                    }
                }
            }).on('shown.bs.tab', updateEmpStepper);

           $('#empSaveNextBtn').on('click', function() {
                let activeHref = $('#employeeModal .nav-pills .nav-link.active').attr('href');
                let idx = EMP_TABS.indexOf(activeHref);
                if (!isEmpTabValid(activeHref, true)) {
                    let firstErr = $(`${activeHref} .is-invalid`).first();
                    if (firstErr.length) {
                        let scrollTarget = firstErr.hasClass('select2-hidden-accessible')
                            ? firstErr.next('.select2-container')[0]
                            : firstErr[0];
                        if (scrollTarget) scrollTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    return;
                }
                if (idx < EMP_TABS.length - 1) {
                    $(`#employeeModal .nav-pills a[href="${EMP_TABS[idx + 1]}"]`).tab('show');
                }
            });

            $('#empPrevBtn').on('click', function() {
                let activeHref = $('#employeeModal .nav-pills .nav-link.active').attr('href');
                let idx = EMP_TABS.indexOf(activeHref);
                if (idx > 0) $(`#employeeModal .nav-pills a[href="${EMP_TABS[idx - 1]}"]`).tab('show');
            });

            // 12. Status Toggle + Approve / Reject
            function postEmpStatus(id, status, sw = null) {
                $.ajax({
                    url: `/api/v1/employees/${id}/status`,
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: {
                        status: status,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Updated!',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        lastLoadedPage = -1;
                        if (table) table.ajax.reload(null, false);
                    },
                    error: function(err) {
                        if (sw) sw.prop('checked', !sw.is(':checked'));
                        Swal.fire('Error', err.responseJSON?.message || 'Unauthorized!', 'error');
                    }
                });
            }

            $(document).on('change', '.emp-status-toggle', function() {
                let sw = $(this),
                    id = sw.data('id');
                if (sw.is(':checked')) {
                    postEmpStatus(id, 'active', sw);
                } else {
                    activeEmpToggleSw = sw;
                    $('#status_target_id').val(id);
                    $('#statusToggleModal').modal('show');
                }
            });

            $('.status-choice-btn').on('click', function() {
                let id = $('#status_target_id').val(),
                    chosen = $(this).data('status');
                $('#statusToggleModal').modal('hide');
                postEmpStatus(id, chosen, activeEmpToggleSw);
                activeEmpToggleSw = null;
            });

            $('#cancelStatusModalBtn').on('click', function() {
                if (activeEmpToggleSw) {
                    activeEmpToggleSw.prop('checked', true);
                    activeEmpToggleSw = null;
                }
            });

            $(document).on('click', '.approve-emp-btn', function() {
                let id = $(this).data('id');
                Swal.fire({
                        title: 'Approve Employee?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        confirmButtonText: 'Yes, Approve!'
                    })
                    .then(r => {
                        if (r.isConfirmed) postEmpStatus(id, 'active');
                    });
            });

            $(document).on('click', '.reject-emp-btn', function() {
                let id = $(this).data('id');
                Swal.fire({
                        title: 'Reject Employee?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc3545',
                        confirmButtonText: 'Yes, Reject!'
                    })
                    .then(r => {
                        if (r.isConfirmed) postEmpStatus(id, 'inactive');
                    });
            });

            // 13. Floating Bulk Action Bar
            function getSelectedEmpIds() {
                let ids = new Set();
                $('.row-checkbox:checked, .mobile-row-checkbox:checked').each(function() {
                    ids.add($(this).val());
                });
                return Array.from(ids);
            }

            function updateEmpFloatingBar() {
                let ids = getSelectedEmpIds();
                $('#empSelectedCount').text(ids.length);
                $('#floatingEmpBulkAction').toggleClass('d-none', ids.length === 0);
                if (isEmpAdminPower) $('#empBulkPermanentDeleteBtn').removeClass('d-none');
            }

            $(document).on('change', '.row-checkbox, .mobile-row-checkbox', updateEmpFloatingBar);

            $('#selectAll').on('change', function() {
                $('.row-checkbox, .mobile-row-checkbox').prop('checked', this.checked);
                updateEmpFloatingBar();
            });

            $('#empSelectAllBtn').on('click', function() {
                let total = $('.row-checkbox, .mobile-row-checkbox').length;
                let checked = $('.row-checkbox:checked, .mobile-row-checkbox:checked').length;
                $('.row-checkbox, .mobile-row-checkbox, #selectAll').prop('checked', checked < total);
                updateEmpFloatingBar();
            });

            $('#closeEmpFloatingBar').on('click', function() {
                $('.row-checkbox, .mobile-row-checkbox, #selectAll').prop('checked', false);
                updateEmpFloatingBar();
            });

            function runBulkDelete(title, text, confirmColor) {
                let ids = getSelectedEmpIds();
                if (!ids.length) return;
                Swal.fire({
                        title,
                        text,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: confirmColor,
                        confirmButtonText: 'Yes, Delete'
                    })
                    .then(r => {
                        if (!r.isConfirmed) return;
                        $.ajax({
                            url: '/api/v1/employees/bulk-delete-permanent',
                            type: 'POST',
                            headers: ajaxHeaders,
                            data: {
                                ids: ids
                            },
                            success: function(res) {
                                $('#closeEmpFloatingBar').click();
                                lastLoadedPage = -1;
                                if (table) table.ajax.reload(null, false);
                                Swal.fire('Deleted!', res.message, 'success');
                            },
                            error: err => Swal.fire('Error', err.responseJSON?.message ||
                                'Unauthorized!', 'error')
                        });
                    });
            }

            $('#empBulkDeleteBtn').on('click', () => runBulkDelete('Delete Selected?',
                'Delete selected employee(s)?', '#d33'));
            $('#empBulkPermanentDeleteBtn').on('click', () => runBulkDelete('Permanent Delete!',
                'WARNING: This cannot be undone!', '#111'));

            // 14. Responsive Service Record Modal (Admin & Privileged Only)
            $(document).on('click', '.emp-service-record-trigger', function() {
                if (!isEmpAdminPower) return;
                let id = $(this).data('id');
                $('#srModalSubtitle').text('Loading...');
                $('#serviceRecordBody').html(
                    '<div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><br>Loading Service Record...</div>'
                );
                $('#serviceRecordModal').modal('show');

                $.ajax({
                    url: `/api/v1/employees/${id}`,
                    type: 'GET',
                    headers: ajaxHeaders,
                    success: function(res) {
                        let emp = res.data;
                        let records = emp.service_history_data || [];
                        $('#srModalSubtitle').text(
                            `${emp.full_name || 'N/A'} (${emp.member_id || 'N/A'})`);

                        if (!records.length) {
                            $('#serviceRecordBody').html(
                                '<div class="alert alert-light text-center border mb-0">No service record found.</div>'
                            );
                            return;
                        }

                        let desktopRows = '',
                            groupedByComp = {};
                        records.forEach(r => {
                            let compName = r.company ? r.company.company_name : (emp
                                .company ? emp.company.company_name :
                                'Master Company');
                            let branchName = r.branch ? r.branch.branch_name :
                                'Head Office';
                            let deptName = r.department ? r.department
                                .department_name :
                                (emp.department ? emp.department.department_name :
                                    'N/A');
                            let desigName = r.designation ? r.designation
                                .designation_name : (r.role || 'N/A');
                            let dojFmt = formatDateIndian(r.joining_date || emp
                                .doj);
                            let dolFmt = r.date_of_leaving ? formatDateIndian(r
                                    .date_of_leaving) :
                                '<span class="badge bg-success-subtle text-success">Present</span>';
                            let st = (r.status || emp.emp_status || 'active')
                                .toUpperCase();
                            let stage = emp.employment_stage || 'On Board';

                            desktopRows += `
                                <tr>
                                    <td class="fw-bold">${emp.full_name || 'N/A'}</td>
                                    <td class="text-primary fw-bold">${r.member_id || emp.member_id}</td>
                                    <td>${compName}</td>
                                    <td>${branchName}</td>
                                    <td>${deptName}</td>
                                    <td>${desigName}</td>
                                    <td><span class="badge bg-info text-dark">${stage}</span></td>
                                    <td><span class="badge bg-secondary">${st}</span></td>
                                    <td>${dojFmt}</td>
                                    <td>${dolFmt}</td>
                                </tr>`;

                            if (!groupedByComp[compName]) groupedByComp[
                                compName] = [];
                            groupedByComp[compName].push({
                                empName: emp.full_name,
                                empId: r.member_id || emp.member_id,
                                branchName,
                                deptName,
                                desigName,
                                stage,
                                st,
                                dojFmt,
                                dolFmt
                            });
                        });

                        let desktopHtml = `
                            <div class="table-responsive d-none d-md-block">
                                <table class="table table-bordered table-hover bg-white mb-0 small align-middle">
                                    <thead class="table-dark">
                                        <tr><th>Name</th><th>Emp ID</th><th>Company</th><th>Branch</th><th>Department</th><th>Designation</th><th>Stage</th><th>Status</th><th>DOJ</th><th>D.O.L</th></tr>
                                    </thead>
                                    <tbody>${desktopRows}</tbody>
                                </table>
                            </div>`;

                        let mobileAccordion =
                            '<div class="accordion d-md-none" id="srCompanyAccordion">';
                        Object.keys(groupedByComp).forEach((cName, cIdx) => {
                            let cid = `srCompCollapse_${cIdx}`;
                            let itemsHtml = groupedByComp[cName].map(item => `
                                <div class="border rounded p-2 mb-2 bg-light small">
                                    <div class="d-flex justify-content-between fw-bold mb-1">
                                        <span class="text-primary">${item.empId}</span>
                                        <span class="badge bg-secondary">${item.st}</span>
                                    </div>
                                    <div><strong>Name:</strong> ${item.empName}</div>
                                    <div><strong>Branch:</strong> ${item.branchName}</div>
                                    <div><strong>Dept / Desig:</strong> ${item.deptName} &bull; ${item.desigName}</div>
                                    <div><strong>Stage:</strong> ${item.stage}</div>
                                    <div class="d-flex justify-content-between mt-1 pt-1 border-top">
                                        <span><strong>DOJ:</strong> ${item.dojFmt}</span>
                                        <span><strong>D.O.L:</strong> ${item.dolFmt}</span>
                                    </div>
                                </div>`).join('');

                            mobileAccordion += `
                                <div class="accordion-item mb-2 border rounded overflow-hidden">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button ${cIdx > 0 ? 'collapsed' : ''} fw-bold py-2 bg-white text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#${cid}">
                                            <i class="fas fa-building text-primary me-2"></i> ${cName} (${groupedByComp[cName].length})
                                        </button>
                                    </h2>
                                    <div id="${cid}" class="accordion-collapse collapse ${cIdx === 0 ? 'show' : ''}" data-bs-parent="#srCompanyAccordion">
                                        <div class="accordion-body p-2 bg-white">${itemsHtml}</div>
                                    </div>
                                </div>`;
                        });
                        mobileAccordion += '</div>';

                        $('#serviceRecordBody').html(desktopHtml + mobileAccordion);
                    },
                    error: () => $('#serviceRecordBody').html(
                        '<div class="alert alert-danger text-center mb-0">Failed to load service record.</div>'
                    )
                });
            });

            // 15. Form Utilities (Marital, Stage, Address Sync, Bank Rows, File Previews)
            $(document).on('click change', 'input[name="marital_status"]', function() {
                if ($('#m_married').is(':checked')) {
                    $('#doa_container, #spouse_name_container').slideDown(150);
                } else if ($('#m_other').is(':checked')) {
                    $('#doa_container').slideUp(150);
                    $('#anniversary_date').val('');
                    $('#spouse_name_container').slideDown(150);
                } else {
                    $('#doa_container, #spouse_name_container').slideUp(150);
                    $('#anniversary_date, #spouse_name').val('');
                }
            });

            $('#employment_stage').on('change', function() {
                let val = $(this).val();
                let leavingStages = ['Notice Period', 'Resigned', 'Relieved', 'Terminated', 'Dismissed',
                    'Absconded', 'Retired', 'Deceased', 'Transferred'
                ];
                if (leavingStages.includes(val)) {
                    $('.leave-fields').slideDown(150);
                    $('#d_o_l').attr('required', true);
                    if (val === 'Transferred') {
                        $('.transferred-fields').slideDown(150);
                        $('#transferred_to_company').attr('required', true);
                    } else {
                        $('.transferred-fields').slideUp(150);
                        $('#transferred_to_company').val('').removeAttr('required');
                    }
                } else {
                    $('.leave-fields, .transferred-fields').slideUp(150);
                    $('#d_o_l, #transferred_to_company').val('').removeAttr('required');
                }
            });

            $('#full_name, #aadhar_no').on('keyup change', generatePassword);

            $('#addBankRowBtn').on('click', () => $('#bankDetailsContainer').append(createEmpBankRowHtml({},
                true)));
            $(document).on('click', '.remove-bank-btn', function() {
                $(this).closest('.bank-row').remove();
            });

            $('#same_as_comm').on('change', function() {
                const suffixes = ['ward_no', 'mohalla', 'panchayat', 'po', 'ps', 'block', 'district',
                    'state', 'pincode', 'landmark'
                ];
                if ($(this).is(':checked')) suffixes.forEach(s => $(`#corr_${s}`).val($(`#comm_${s}`)
                    .val()));
                else suffixes.forEach(s => $(`#corr_${s}`).val(''));
            });
            $(document).on('keyup change',
                '#comm_ward_no, #comm_mohalla, #comm_panchayat, #comm_po, #comm_ps, #comm_block, #comm_district, #comm_state, #comm_pincode, #comm_landmark',
                function() {
                    if ($('#same_as_comm').is(':checked')) $('#' + $(this).attr('id').replace('comm_',
                            'corr_'))
                        .val($(this).val());
                });

            $(document).on('input', '.nom-comm-field', function() {
                if ($('#nom_same_as_comm').is(':checked')) $(
                    `input[name="${$(this).attr('name').replace('nom_comm_', 'nom_corr_')}"]`).val(
                    $(
                        this).val());
            });
                        // Insurance Company Select2 (Blank par koi suggestion nahi; typing par grouped suggestions + new entry)
            $('#insurance_company').select2({
                dropdownParent: $('#employeeModal .modal-content'),
                width: '100%',
                placeholder: 'Type insurance company name...',
                allowClear: true,
                tags: true,
                minimumInputLength: 1,
                language: {
                    inputTooShort: () => 'Type company name to see suggestions or add new'
                },
                ajax: {
                    url: '/api/v1/health-insurance/companies',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: params => ({ q: (params.term || '').trim() }),
                    processResults: res => ({
                        results: (res.data || []).map(name => ({ id: name, text: name }))
                    })
                }
            });

            // Auto-calculate Premium Due Date when Insurance Date or Premium Term changes (still editable)
            $('#insurance_date, #premium_term').on('change', autoCalcPremiumDueDate);

                       // TPA Claimed Toggle + Add/Remove Multiple Claims
            $('#has_tpa_claim').on('change', function() {
                if ($(this).is(':checked')) {
                    if ($('#tpaClaimsContainer .tpa-claim-row').length === 0) {
                        populateTpaClaims([{}]);
                    }
                    $('#tpaClaimFieldsWrap').slideDown(150);
                } else {
                    $('#tpaClaimFieldsWrap').slideUp(150);
                    $('#tpaClaimsContainer').empty();
                }
            });

            $(document).on('click', '#addTpaClaimRowBtn', function() {
                $('#tpaClaimsContainer').append(createTpaClaimRowHtml({}, true));
                renumberTpaClaimRows();
            });

            $(document).on('click', '.remove-tpa-claim-btn', function() {
                $(this).closest('.tpa-claim-row').remove();
                renumberTpaClaimRows();
            });


            // Nominee Communication Address -> Same as Employee Communication Address
            function syncNomCommFromEmp() {
                const suffixes = ['ward_no', 'mohalla', 'panchayat', 'po', 'ps', 'block', 'district', 'state', 'pincode', 'landmark'];
                suffixes.forEach(s => {
                    let val = $(`#comm_${s}`).val();
                    $(`input[name="nom_comm_${s}"]`).val(val);
                    if ($('#nom_same_as_comm').is(':checked')) {
                        $(`input[name="nom_corr_${s}"]`).val(val);
                    }
                });
            }

            $('#nom_same_as_emp').on('change', function() {
                if ($(this).is(':checked')) {
                    syncNomCommFromEmp();
                    $('.nom-comm-field').prop('readonly', true).addClass('bg-light');
                } else {
                    $('.nom-comm-field').prop('readonly', false).removeClass('bg-light').val('');
                    if ($('#nom_same_as_comm').is(':checked')) {
                        $('.nom-corr-field').val('');
                    }
                }
            });

            $(document).on('keyup change',
                '#comm_ward_no, #comm_mohalla, #comm_panchayat, #comm_po, #comm_ps, #comm_block, #comm_district, #comm_state, #comm_pincode, #comm_landmark',
                function() {
                    if ($('#nom_same_as_emp').is(':checked')) {
                        syncNomCommFromEmp();
                    }
                });

            $('#nom_same_as_comm').on('change', function() {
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

            $('input[type="file"]').each(function() {
                $(this).after(
                    '<div class="file-preview-wrapper"><button type="button" class="btn btn-danger remove-preview-btn"><i class="fas fa-times"></i></button><div class="preview-content text-center"></div></div>'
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
                                `<img src="${e.target.result}" style="max-height:85px; border-radius:6px; object-fit:contain;">`
                            );
                            wrapper.slideDown();
                        };
                        reader.readAsDataURL(file);
                    } else {
                        content.html(
                            `<div class="d-flex align-items-center gap-2 fw-bold text-dark px-2"><i class="fas fa-file-pdf text-danger fs-4"></i><span class="small">${file.name}</span></div>`
                        );
                        wrapper.slideDown();
                    }
                } else wrapper.slideUp();
            });
            $(document).on('click', '.remove-preview-btn', function() {
                $(this).closest('.file-preview-wrapper').prev('input[type="file"]').val('');
                $(this).closest('.file-preview-wrapper').slideUp();
            });

            $('#nom_signature_photo').on('change', function() {
                let file = this.files[0];
                if (!file) return;
                let sizeKB = file.size / 1024;
                if (!file.type.startsWith('image/') || sizeKB < 5 || sizeKB > 20) {
                    Swal.fire('Invalid File',
                        'Nominee Signature sirf image (JPG/PNG/WEBP) aur 5 KB se 20 KB ke beech hona chahiye.',
                        'warning');
                    this.value = '';
                    $(this).next('.file-preview-wrapper').slideUp();
                }
            });

            // 16. Employee Report Filter Modal
            $('#report_company_id').select2({
                dropdownParent: $('#reportFilterModal .modal-content'),
                width: '100%',
                placeholder: 'Select company...',
                allowClear: true,
                ajax: {
                    url: '/api/v1/companies/search-dynamic',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: p => ({
                        q: p.term || ''
                    }),
                    processResults: res => ({
                        results: $.map(res.data || [], i => ({
                            id: i.id,
                            text: i.company_name
                        }))
                    })
                }
            }).on('change', function() {
                if (!$('#report_branch_id').prop('disabled')) $('#report_branch_id').empty().trigger(
                    'change');
            });

            $('#report_branch_id').select2({
                dropdownParent: $('#reportFilterModal .modal-content'),
                width: '100%',
                placeholder: 'Select branch...',
                allowClear: true,
                ajax: {
                    url: '/api/v1/branches/search-dynamic',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: p => ({
                        q: p.term || '',
                        company_id: $('#report_company_id').val()
                    }),
                    processResults: res => {
                        let br = $.map(res.data || [], i => ({
                            id: i.id,
                            text: i.branch_name
                        }));
                        br.unshift({
                            id: 'HO',
                            text: 'Head Office (Main)'
                        });
                        return {
                            results: br
                        };
                    }
                }
            });

            window.openReportFilterModal = function() {
                $('#report_company_id, #report_branch_id').empty().trigger('change');
                $('#report_emp_status').val('active');

                if (isEmpAdminPower) {
                    $('#report_company_id, #report_branch_id').prop('disabled', false).closest('.col-12')
                        .show();
                } else {
                    $('#report_company_id, #report_branch_id').prop('disabled', true).closest('.col-12')
                        .hide();
                }
                $('#reportFilterModal').modal('show');
            };

            $('#seeReportBtn').on('click', function() {
                let btn = $(this),
                    orig = btn.html();
                let empStatus = $('#report_emp_status').val();
                btn.html('<i class="fas fa-spinner fa-spin me-1"></i> Loading...').prop('disabled',
                    true);

                $.ajax({
                    url: '/api/v1/employees/report-data',
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: {
                        company_id: $('#report_company_id').val(),
                        branch_id: $('#report_branch_id').val(),
                        emp_status: empStatus
                    },
                    success: function(res) {
                        $('#reportFilterModal').modal('hide');
                        $('#reportStatusLabel').text(empStatus.charAt(0).toUpperCase() +
                            empStatus.slice(1));
                        $('#reportTotalCount').text(res.total_count || 0);
                        if ($.fn.DataTable.isDataTable('#employeeReportTable')) $(
                            '#employeeReportTable').DataTable().clear().destroy();

                        $('#employeeReportTable').DataTable({
                            data: res.data,
                            autoWidth: false,
                            pageLength: 25,
                            columns: [{
                                    data: null,
                                    render: (d, t, r, m) => m.row + 1
                                },
                                {
                                    data: 'full_name',
                                    render: d =>
                                        `<span class="fw-bold text-dark">${d || '-'}</span>`
                                },
                                {
                                    data: 'member_id',
                                    render: d =>
                                        `<span class="text-primary fw-bold">${d || '-'}</span>`
                                },
                                {
                                    data: null,
                                    render: (d, t, r) => r.designation ? r
                                        .designation.designation_name : '-'
                                },
                                {
                                    data: 'emp_status',
                                    render: d => (d || 'active')
                                        .toLowerCase() ===
                                        'active' ?
                                        '<span class="status-active">Active</span>' :
                                        `<span class="status-inactive">${d}</span>`
                                },
                                {
                                    data: 'employment_stage',
                                    render: d =>
                                        `<span class="badge border border-secondary text-secondary">${d || 'On Board'}</span>`
                                }
                            ]
                        });
                        $('#reportDataModal').modal('show');
                    },
                    error: () => Swal.fire('Error', 'Failed to fetch report data.', 'error'),
                    complete: () => btn.html(orig).prop('disabled', false)
                });
            });
        });
    </script>
@endpush
