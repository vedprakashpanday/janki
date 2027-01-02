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

        /* Clean Clickable Member Name (No Underline) */
        .mem-service-record-trigger {
            color: #0f172a;
            text-decoration: none !important;
            font-weight: 700;
            cursor: pointer;  
            transition: color 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .mem-service-record-trigger:hover {
            color: var(--brand-primary);
        }

        .exec-mode-toggle {
            display: inline-flex;
            border: 1px solid #cbd5e1;
            border-radius: 999px;
            padding: 2px;
            background: #f1f5f9;
            gap: 2px;
            margin-top: 4px;
        }

        .exec-mode-btn {
            border: none;
            background: transparent;
            color: #475569;
            font-size: 10px;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 999px;
            cursor: pointer;
            line-height: 1.3;
            transition: all 0.15s ease;
        }

        .exec-mode-btn.active-dob {
            background: #0d6efd;
            color: #fff;
        }

        .exec-mode-btn.active-doj {
            background: #0f766e;
            color: #fff;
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

        .section-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--brand-primary);
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 6px;
            margin-bottom: 12px;
        }

        .file-preview-wrapper {
            display: none;
            position: relative;
            margin-top: 8px;
            padding: 10px;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            width: fit-content;
            max-width: 100%;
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

            #memberForm .form-control,
            #memberForm .form-select {
                min-height: 40px;
                font-size: 14px;
            }

            .mem-page-header h4 {
                font-size: 1.1rem;
            }
        }
    </style>

    <div class="container-fluid p-0 pb-5">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3 mb-md-4 mem-page-header">
            <div>
                <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">
                    <i class="fas fa-users text-primary me-2"></i>Member Directory
                </h4>
                <p class="text-secondary small d-none d-md-block mb-0">All-time associate member records &amp; service
                    history</p>
            </div>

            <!-- Action Buttons (Mobile: Icons Only | Tablet & Desktop: Icon + Label) -->
            <div class="d-flex align-items-center gap-2">
                <div id="exportPrintDiv" class="align-items-center gap-2 d-none">
                    <button type="button" class="btn btn-success px-3 py-2 fw-bold shadow-sm rounded-3" id="btnExportExcel"
                        title="Export Excel">
                        <i class="fas fa-file-excel"></i>
                        <span class="d-none d-md-inline ms-1">Excel</span>
                    </button>
                    <button type="button" class="btn btn-secondary px-3 py-2 fw-bold shadow-sm rounded-3"
                        id="btnPrintMembers" title="Print List">
                        <i class="fas fa-print"></i>
                        <span class="d-none d-md-inline ms-1">Print</span>
                    </button>
                </div>

                <!-- Strictly gated by mem_dir_add (Hidden by default until verified) -->
                <button type="button" id="addMemberBtn" class="btn text-white px-3 px-md-4 py-2 shadow-sm rounded-3"
                    data-permission="mem_dir_add" style="background-color: var(--brand-primary); display: none;"
                    onclick="openModal('add')" title="Member Registration">
                    <i class="fas fa-user-plus"></i>
                    <span class="d-none d-md-inline ms-1">Member Registration</span>
                </button>
            </div>
        </div>

        <!-- Live Company & Branch Filters (Only Admin & Privileged Employee) -->
        <div class="card border-0 shadow-sm rounded-3 mb-3" id="globalFilterCard" style="display: none;">
            <div class="card-body py-3">
                               <div class="row g-2 align-items-end">
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label text-secondary small mb-1">Select Company</label>
                        <select id="filter_company_id" class="form-select form-select-sm shadow-sm">
                            <option value="">-- All Companies --</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label text-secondary small mb-1">Select Branch</label>
                        <select id="filter_branch_id" class="form-select form-select-sm shadow-sm" disabled>
                            <option value="">-- All Branches --</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-8 col-md-4">
                        <label class="form-label text-secondary small mb-1">Select Designation</label>
                        <select id="filter_designation" class="form-select form-select-sm shadow-sm" disabled>
                            <option value="">-- All Designations --</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-4 col-md-2">
                        <button type="button" id="resetFiltersBtn" class="btn btn-outline-secondary btn-sm w-100 shadow-sm"
                            title="Reset Filters">
                            <i class="fas fa-undo"></i>
                            <span class="d-none d-md-inline ms-1">Reset</span>
                        </button>
                    </div>
                </div>

            </div>
        </div>

        <!-- Mobile Search Bar -->
        <div class="d-flex d-md-none gap-2 mb-3">
            <div class="input-group shadow-sm">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                <input type="text" id="mobileSearch" class="form-control border-start-0 ps-0"
                    placeholder="Search Member...">
            </div>
        </div>

        <!-- Desktop & Tablet DataTable -->
        <div class="card border-0 shadow-sm rounded-3 d-none d-md-block" id="desktopTableCard">
            <div class="card-body p-3 p-lg-4">
                <div class="table-responsive">
                    <table id="allTimeMemberTable" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <th style="width: 40px;" class="text-center">
                                    <input type="checkbox" class="form-check-input" id="selectAllCheckbox">
                                </th>
                                <th>MEMBER ID</th>
                                <th>Company &amp; Branch</th>
                                <th>Name</th>
                                <th>Sponsor ID</th>
                                                                <th>Designation</th>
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

        <!-- Mobile Cards View -->
        <div id="mobileCardsContainer" class="d-block d-md-none"></div>

        <!-- Mobile Load More -->
        <div class="text-center d-md-none mt-3 mb-5" id="mobileLoadMoreDiv" style="display:none;">
            <button type="button" class="btn text-white btn-sm px-4 rounded-pill shadow-sm fw-bold" id="mobileLoadMoreBtn"
                style="background-color: var(--brand-primary);">
                <i class="fas fa-arrow-down me-1"></i> Load More
            </button>
        </div>
    </div>

    <!-- Unified Floating Bulk Action Bar (Mobile: Icons Only | Tablet & Desktop: Icon + Label) -->
    <div id="floatingMemBulkAction"
        class="position-fixed bottom-0 start-50 translate-middle-x mb-3 mb-md-4 shadow-lg rounded-pill px-3 px-md-4 py-2 py-md-3 bg-white d-none"
        style="z-index: 1055; border: 1px solid var(--border-color); width: auto; max-width: 95vw;">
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
                <button type="button" class="btn btn-sm btn-danger fw-bold px-2 px-md-3 rounded-pill" id="bulkDeleteBtn"
                    title="Delete Selected">
                    <i class="fas fa-trash-alt"></i>
                    <span class="d-none d-md-inline ms-1">Delete Selected</span>
                </button>
                <button type="button" class="btn btn-sm btn-dark fw-bold px-2 px-md-3 rounded-pill d-none"
                    id="bulkPermanentDeleteBtn" title="Delete Permanently">
                    <i class="fas fa-skull-crossbones"></i>
                    <span class="d-none d-md-inline ms-1">Delete Permanently</span>
                </button>
            </div>
            <button type="button" class="btn-close ms-1" id="closeMemFloatingBar" aria-label="Close"></button>
        </div>
    </div>

    <!-- Modern View Profile Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header border-0"
                    style="background: linear-gradient(135deg, var(--brand-primary), #2563eb); color: white;">
                    <h5 class="modal-title fw-bold text-white mb-0"><i class="fas fa-id-card me-2"></i> Member Profile
                    </h5>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 p-md-4 bg-light">
                    <div class="card border-0 shadow-sm mb-3 mb-md-4" style="border-radius: 14px;">
                        <div class="card-body p-3 p-md-4">
                            <div
                                class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle overflow-hidden d-flex align-items-center justify-content-center me-3 flex-shrink-0"
                                        style="width: 70px; height: 70px; background-color: rgba(37, 99, 235, 0.1); border: 2px solid #e5e7eb;">
                                        <img id="v_profile_img" src="" alt="Profile"
                                            style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                        <i id="v_avatar_icon" class="fas fa-user-tie fa-2x"
                                            style="color: var(--brand-primary);"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold mb-1 text-dark" id="v_name"></h5>
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="text-secondary small fw-medium"><i
                                                    class="fas fa-briefcase me-1"></i><span
                                                    id="v_designation"></span></span>
                                            <span id="v_grade" class="badge bg-info text-white"></span>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <span class="badge bg-success px-3 py-2 rounded-pill shadow-sm"
                                        id="v_mem_status"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 g-md-4">
                        <div class="col-12 col-md-5">
                            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                                <div class="card-body p-3 p-md-4">
                                    <h6 class="fw-bold text-uppercase text-muted mb-3"
                                        style="letter-spacing: 1px; font-size: 11px;">Authentication</h6>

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

                                    <div class="d-flex align-items-center mb-3">
                                        <div class="bg-light rounded p-2 me-3"><i class="fas fa-key text-danger"></i>
                                        </div>
                                        <div>
                                            <p class="small text-muted mb-0">Password</p>
                                            <h6 class="fw-bold mb-0 text-danger" id="v_password"></h6>
                                        </div>
                                    </div>

                                    <hr class="text-muted opacity-25">
                                    <h6 class="fw-bold text-uppercase text-muted mb-3"
                                        style="letter-spacing: 1px; font-size: 11px;">Office Information</h6>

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

                        <div class="col-12 col-md-7">
                            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                                <div class="card-body p-3 p-md-4">
                                    <h6 class="fw-bold text-uppercase text-muted mb-3"
                                        style="letter-spacing: 1px; font-size: 11px;">Personal &amp; KYC Details</h6>

                                    <div class="row g-3">
                                        <div class="col-6">
                                            <p class="small text-muted mb-1"><i class="fas fa-phone-alt me-1"></i>Mobile
                                            </p>
                                            <h6 class="fw-bold text-dark" id="v_mobile"></h6>
                                        </div>
                                        <div class="col-6">
                                            <p class="small text-muted mb-1"><i
                                                    class="fas fa-calendar-check me-1"></i>Joining Date</p>
                                            <h6 class="fw-bold text-dark" id="v_doj"></h6>
                                        </div>
                                        <div class="col-6">
                                            <p class="small text-muted mb-1"><i class="fas fa-id-card-alt me-1"></i>Aadhar
                                                No.</p>
                                            <h6 class="fw-bold text-dark" id="v_aadhar"></h6>
                                        </div>
                                        <div class="col-6">
                                            <p class="small text-muted mb-1"><i
                                                    class="fas fa-file-invoice-dollar me-1"></i>PAN No.</p>
                                            <h6 class="fw-bold text-dark text-uppercase" id="v_pan"></h6>
                                        </div>

                                        <div class="col-12 border-top pt-3 mt-1">
                                            <h6 class="fw-bold text-uppercase text-muted mb-2"
                                                style="letter-spacing: 1px; font-size: 11px;">Nominee Details</h6>
                                            <div class="row bg-light rounded p-3 g-2">
                                                <div class="col-6">
                                                    <p class="small text-muted mb-0">Nominee Name</p>
                                                    <h6 class="fw-bold text-dark mb-0" id="v_nom_name"></h6>
                                                </div>
                                                <div class="col-6">
                                                    <p class="small text-muted mb-0">Relation</p>
                                                    <h6 class="fw-bold text-dark mb-0" id="v_nom_relation"></h6>
                                                </div>
                                                                                                <div class="col-12">
                                                    <p class="small text-muted mb-0">Nominee Mobile</p>
                                                    <h6 class="fw-bold text-dark mb-0" id="v_nom_mobile"></h6>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-12 border-top pt-3 mt-1" id="v_health_insurance_wrap">
                                            <h6 class="fw-bold text-uppercase text-muted mb-2"
                                                style="letter-spacing: 1px; font-size: 11px;">ESIC / Health Insurance
                                                Policy</h6>
                                            <div id="v_health_insurance_body" class="bg-light rounded p-3 small"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-white py-3">
                    <button type="button" class="btn btn-secondary px-4 rounded-pill fw-medium shadow-sm"
                        data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Member Registration / Edit Modal (Full-screen on Mobile, XL on Tablet/Desktop) -->
    <div class="modal fade" id="memberModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom py-3">
                    <h5 class="modal-title fw-bold mb-0" id="modalTitle" style="color: var(--sidebar-bg);">
                        <i class="fas fa-user-plus me-2 text-primary"></i> Register Member
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <form id="memberForm" enctype="multipart/form-data">
                        <input type="hidden" id="edit_id">
                        <input type="hidden" name="is_draft" id="f_is_draft" value="1">
                        <input type="hidden" name="is_transfer" id="f_is_transfer" value="0">
                        <input type="hidden" name="transfer_old_id" id="f_transfer_old_id">
                        <input type="hidden" name="transfer_source_type" id="f_transfer_source_type">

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
                                <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-health"
                                    type="button">
                                    <i class="fas fa-heartbeat"></i><span class="d-none d-sm-inline ms-1">ESIC/Health
                                        Ins. Policy</span>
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
                                <div class="row g-3 mb-4 pb-3 border-bottom">
                                    <div class="col-12 bg-light p-3 rounded-3 border border-primary">
                                        <div class="row align-items-center g-2">
                                            <div class="col-12 col-md-6">
                                                <label class="form-label text-primary fw-bold mb-1">
                                                    <i class="fas fa-id-card me-1"></i> Aadhar Number <span
                                                        class="text-danger">*</span>
                                                </label>
                                                <input type="text" name="aadhar_number"
                                                    class="form-control fw-bold text-primary req-field" id="f_aadhar"
                                                    maxlength="12" inputmode="numeric"
                                                    placeholder="Enter 12-Digit Aadhar No. (Auto-checks)"
                                                    data-label="Aadhar Number" required>
                                                <span class="text-danger small field-error-msg d-block mt-1"
                                                    data-for="aadhar_number"></span>
                                            </div>
                                            <div class="col-12 col-md-6 small text-muted mt-1 mt-md-4">
                                                Auto-checks existing record on 12 digits; if not found, continue manually.
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4" id="wrap_company">
                                        <label class="form-label">Company <span class="text-danger">*</span></label>
                                        <select name="company_id" id="f_company" class="form-select select2-ajax"
                                            style="width: 100%;" required>
                                            <option value="">Search Company...</option>
                                        </select>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4" id="wrap_branch">
                                        <label class="form-label">Branch <span class="text-danger">*</span></label>
                                        <select name="branch_id" id="f_branch" class="form-select select2-ajax"
                                            style="width: 100%;" required>
                                            <option value="">Search Branch...</option>
                                        </select>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4" id="wrap_dept">
                                        <label class="form-label">Department <span class="text-danger">*</span></label>
                                        <select name="department_id" id="f_department" class="form-select select2-ajax"
                                            style="width: 100%;" required>
                                            <option value="">Search Department...</option>
                                        </select>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Sponsor ID</label>
                                        <select name="sponsor_id" id="f_sponsor_id"
                                            class="form-select select2-ajax fw-bold" style="width: 100%;">
                                            <option value="">Search Sponsor...</option>
                                        </select>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Sponsor Name</label>
                                        <input type="text" name="sponsor_name" class="form-control bg-light fw-bold"
                                            id="f_sponsor_name" readonly placeholder="Sponsor Name">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Member ID <span
                                                class="text-info">(Editable)</span></label>
                                        <input type="text" name="member_id" id="f_member_id"
                                            class="form-control fw-bold" placeholder="Auto-generated if left blank">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4" id="manual_series_div" style="display:none;">
                                        <label class="form-label">Manual Series <span class="text-warning">(001-006
                                                Only)</span></label>
                                        <input type="number" name="manual_series" id="f_manual_series"
                                            class="form-control" min="1" max="6"
                                            placeholder="Leave blank for 007+ auto">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4 password-edit-div" style="display:none;">
                                        <label class="form-label">Login Password <span
                                                class="text-info">(Editable)</span></label>
                                        <input type="text" name="password" id="f_password" class="form-control"
                                            placeholder="Update password">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4 password-gen-div">
                                        <label class="form-label">Login Password <span
                                                class="text-info">(Editable)</span></label>
                                        <input type="text" name="password" id="mem_pass_gen" class="form-control"
                                            placeholder="Auto generated or Type">
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Name in Full <span class="text-danger">*</span></label>
                                        <input type="text" name="member_name" class="form-control" id="f_name"
                                            required>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <label class="form-label">Blood Group</label>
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
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Father's Name <span class="text-danger">*</span></label>
                                        <input type="text" name="father_name" class="form-control req-field"
                                            id="f_father_name" data-label="Father's Name">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="father_name"></span>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Mother's Name</label>
                                        <input type="text" name="parents_name" class="form-control" id="f_mother">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Designation <span class="text-danger">*</span></label>
                                        <select name="designation" id="designation" class="form-select" required>
                                            <option value="">-- Select Designation --</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Grade <span class="text-danger">*</span></label>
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
                                    <div class="col-6 col-md-4">
                                        <label class="form-label d-block">Gender <span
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
                                    <div class="col-6 col-md-4">
                                        <label class="form-label d-block">Marital Status <span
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
                                    <div class="col-6 col-md-4"><label class="form-label">Nationality</label><input
                                            type="text" name="nationality" class="form-control" value="Indian"
                                            readonly></div>
                                    <div class="col-6 col-md-4">
                                        <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                                        <input type="date" name="dob" class="form-control req-field"
                                            id="f_dob" data-label="Date of Birth">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="dob"></span>
                                    </div>
                                    <div class="col-6 col-md-4"><label class="form-label">Date of Joining <span
                                                class="text-danger">*</span></label><input type="date" name="doj"
                                            class="form-control" id="f_doj" required></div>
                                    <div class="col-6 col-md-4" id="doa_container" style="display:none;"><label
                                            class="form-label">Date of Anniversary</label><input type="date"
                                            name="date_of_anniversary" class="form-control" id="f_doa"></div>
                                    <div class="col-12 col-sm-6 col-md-4" id="spouse_name_container"
                                        style="display:none;"><label class="form-label">Spouse's Name</label><input
                                            type="text" name="spouse_name" class="form-control" id="f_spouse_name"
                                            placeholder="Enter Spouse Name"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Contact No. <span
                                                class="text-danger">*</span></label><input type="text" name="mobile"
                                            class="form-control" id="f_mobile" maxlength="10" inputmode="numeric"
                                            required></div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Alt. No. <span class="text-danger">*</span></label>
                                        <input type="text" name="alternate_mobile" class="form-control req-field"
                                            id="f_alt" maxlength="10" inputmode="numeric"
                                            data-label="Alternate No.">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="alternate_mobile"></span>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Email ID</label><input
                                            type="email" name="email" class="form-control" id="f_email"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">PAN No.</label><input
                                            type="text" name="pan_number" class="form-control text-uppercase"
                                            id="f_pan" maxlength="10"></div>

                                    <!-- Communication Address -->
                                    <div class="col-12 mt-4">
                                        <h6 class="section-title mb-2"><i class="fas fa-map-marker-alt me-1"></i>
                                            Communication Address <span class="text-danger">*</span></h6>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label">Ward No/House No. <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_ward_no" id="comm_ward_no" class="form-control req-field"
                                            data-label="Ward No"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_ward_no"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Mohalla/Village <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_mohalla" id="comm_mohalla" class="form-control req-field"
                                            data-label="Mohalla/Village"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_mohalla"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Panchayat <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_panchayat" id="comm_panchayat" class="form-control req-field"
                                            data-label="Panchayat"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_panchayat"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Post Office <span
                                                class="text-danger">*</span></label><input type="text" name="comm_po"
                                            id="comm_po" class="form-control req-field" data-label="Post Office"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_po"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Police Station <span
                                                class="text-danger">*</span></label><input type="text" name="comm_ps"
                                            id="comm_ps" class="form-control req-field"
                                            data-label="Police Station"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_ps"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_block" id="comm_block" class="form-control req-field"
                                            data-label="Block/Circle"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_block"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_district" id="comm_district" class="form-control req-field"
                                            data-label="District"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_district"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_state" id="comm_state" class="form-control req-field"
                                            data-label="State"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_state"></span></div>
                                    <div class="col-6 col-md-6"><label class="form-label">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_pincode" id="comm_pincode" class="form-control req-field"
                                            data-label="Pincode" maxlength="6" inputmode="numeric"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_pincode"></span></div>
                                    <div class="col-6 col-md-6"><label class="form-label">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_landmark" id="comm_landmark" class="form-control req-field"
                                            data-label="Landmark"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="comm_landmark"></span></div>

                                    <!-- Correspondence Address -->
                                    <div class="col-12 mt-3 pt-2 border-top">
                                        <div
                                            class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                            <h6 class="fw-bold mb-0 text-primary" style="font-size: 13px;"><i
                                                    class="fas fa-home me-1"></i> Correspondence Address <span
                                                    class="text-danger">*</span></h6>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input border-primary shadow-sm" type="checkbox"
                                                    id="same_as_comm">
                                                <label class="form-check-label small fw-bold text-primary"
                                                    for="same_as_comm">Same as Communication</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label">Ward No/House No. <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_ward_no" id="corr_ward_no" class="form-control req-field"
                                            data-label="Corr. Ward No"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_ward_no"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Mohalla/Village <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_mohalla" id="corr_mohalla" class="form-control req-field"
                                            data-label="Corr. Mohalla"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_mohalla"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Panchayat <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_panchayat" id="corr_panchayat" class="form-control req-field"
                                            data-label="Corr. Panchayat"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_panchayat"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Post Office <span
                                                class="text-danger">*</span></label><input type="text" name="corr_po"
                                            id="corr_po" class="form-control req-field"
                                            data-label="Corr. Post Office"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_po"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Police Station <span
                                                class="text-danger">*</span></label><input type="text" name="corr_ps"
                                            id="corr_ps" class="form-control req-field"
                                            data-label="Corr. Police Station"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_ps"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_block" id="corr_block" class="form-control req-field"
                                            data-label="Corr. Block"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_block"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_district" id="corr_district" class="form-control req-field"
                                            data-label="Corr. District"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_district"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_state" id="corr_state" class="form-control req-field"
                                            data-label="Corr. State"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_state"></span></div>
                                    <div class="col-6 col-md-6"><label class="form-label">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_pincode" id="corr_pincode" class="form-control req-field"
                                            data-label="Corr. Pincode" maxlength="6" inputmode="numeric"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_pincode"></span></div>
                                    <div class="col-6 col-md-6"><label class="form-label">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_landmark" id="corr_landmark" class="form-control req-field"
                                            data-label="Corr. Landmark"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="corr_landmark"></span></div>
                                </div>
                            </div>

                            <!-- TAB 2: BANK -->
                            <div class="tab-pane fade" id="tab-bank">
                                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                                    <h6 class="text-primary fw-bold mb-0" style="font-size: 13px;"><i
                                            class="fas fa-university me-1"></i> Bank Details <span
                                            class="text-danger">*</span></h6>
                                    <button type="button"
                                        class="btn btn-sm btn-primary shadow-sm rounded-pill px-3 fw-bold" id="addBankBtn"
                                        title="Add Another Bank">
                                        <i class="fas fa-plus"></i><span class="d-none d-sm-inline ms-1">Add Bank</span>
                                    </button>
                                </div>
                                <div id="bank-container"></div>
                            </div>

                            <!-- TAB 3: NOMINEE -->
                            <div class="tab-pane fade" id="tab-nominee">
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label">Nominee Name <span class="text-danger">*</span></label>
                                        <input type="text" name="nominee_name" class="form-control req-field"
                                            id="f_nom_name" data-label="Nominee Name">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nominee_name"></span>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label class="form-label">Relation</label><input
                                            type="text" name="nominee_relation" class="form-control" id="f_nom_rel">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label">Father's Name <span class="text-danger">*</span></label>
                                        <input type="text" name="nominee_father_name" class="form-control req-field"
                                            id="f_nom_father_name" data-label="Nominee Father's Name">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nominee_father_name"></span>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label class="form-label">Date of
                                            Birth</label><input type="date" name="nominee_dob" class="form-control"
                                            id="f_nom_dob"></div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Mobile No <span class="text-danger">*</span></label>
                                        <input type="text" name="nominee_mobile" class="form-control req-field"
                                            id="f_nom_mob" maxlength="10" inputmode="numeric"
                                            data-label="Nominee Mobile">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nominee_mobile"></span>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Alt. Mobile
                                            No</label><input type="text" name="nominee_alternate_mobile"
                                            class="form-control" id="f_nom_alt" maxlength="10" inputmode="numeric">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Email Id</label><input
                                            type="email" name="nominee_email" class="form-control" id="f_nom_email">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Aadhar <span class="text-danger">*</span></label>
                                        <input type="text" name="nominee_aadhar" class="form-control req-field"
                                            id="f_nom_aadhar" maxlength="12" inputmode="numeric"
                                            data-label="Nominee Aadhar">
                                        <span class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nominee_aadhar"></span>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">PAN</label><input
                                            type="text" name="nominee_pan" class="form-control text-uppercase"
                                            id="f_nom_pan" maxlength="10"></div>

                                                                        <!-- Nominee Communication Address -->
                                    <div class="col-12 mt-4 pt-2 border-top">
                                        <div
                                            class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                            <h6 class="fw-bold mb-0 text-primary" style="font-size: 13px;"><i
                                                    class="fas fa-map-marker-alt me-1"></i> Nominee Communication
                                                Address <span class="text-danger">*</span></h6>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input border-primary shadow-sm" type="checkbox"
                                                    id="nom_same_as_mem">
                                                <label class="form-check-label small fw-bold text-primary"
                                                    style="cursor:pointer;" for="nom_same_as_mem">Same as Member
                                                    Address</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-6 col-md-3"><label class="form-label">Ward No/House No. <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_ward_no" id="nom_comm_ward_no" class="form-control req-field"
                                            data-label="Nominee Ward No"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_ward_no"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Mohalla/Village <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_mohalla" id="nom_comm_mohalla" class="form-control req-field"
                                            data-label="Nominee Mohalla"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_mohalla"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Panchayat <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_panchayat" id="nom_comm_panchayat"
                                            class="form-control req-field" data-label="Nominee Panchayat"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_panchayat"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Post Office <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_po" id="nom_comm_po" class="form-control req-field"
                                            data-label="Nominee Post Office"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_po"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Police Station <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_ps" id="nom_comm_ps" class="form-control req-field"
                                            data-label="Nominee Police Station"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_ps"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_block" id="nom_comm_block" class="form-control req-field"
                                            data-label="Nominee Block"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_block"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_district" id="nom_comm_district"
                                            class="form-control req-field" data-label="Nominee District"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_district"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_state" id="nom_comm_state" class="form-control req-field"
                                            data-label="Nominee State"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_state"></span></div>
                                    <div class="col-6 col-md-6"><label class="form-label">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_pincode" id="nom_comm_pincode" class="form-control req-field"
                                            data-label="Nominee Pincode" maxlength="6" inputmode="numeric"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_pincode"></span></div>
                                    <div class="col-6 col-md-6"><label class="form-label">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_comm_landmark" id="nom_comm_landmark"
                                            class="form-control req-field" data-label="Nominee Landmark"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_comm_landmark"></span></div>

                                    <!-- Nominee Correspondence Address -->
                                    <div class="col-12 mt-3 pt-2 border-top">
                                        <div
                                            class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                            <h6 class="fw-bold mb-0 text-primary" style="font-size: 13px;"><i
                                                    class="fas fa-home me-1"></i> Nominee Correspondence Address <span
                                                    class="text-danger">*</span></h6>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input border-primary shadow-sm" type="checkbox"
                                                    id="nom_same_as_comm">
                                                <label class="form-check-label small fw-bold text-primary"
                                                    for="nom_same_as_comm">Same as Communication</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label">Ward No/House No. <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_ward_no" id="nom_corr_ward_no"
                                            class="form-control req-field" data-label="Nominee Corr. Ward No"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_ward_no"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Mohalla/Village <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_mohalla" id="nom_corr_mohalla"
                                            class="form-control req-field" data-label="Nominee Corr. Mohalla"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_mohalla"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Panchayat <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_panchayat" id="nom_corr_panchayat"
                                            class="form-control req-field" data-label="Nominee Corr. Panchayat"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_panchayat"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Post Office <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_po" id="nom_corr_po" class="form-control req-field"
                                            data-label="Nominee Corr. Post Office"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_po"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Police Station <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_ps" id="nom_corr_ps" class="form-control req-field"
                                            data-label="Nominee Corr. Police Station"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_ps"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_block" id="nom_corr_block" class="form-control req-field"
                                            data-label="Nominee Corr. Block"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_block"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_district" id="nom_corr_district"
                                            class="form-control req-field" data-label="Nominee Corr. District"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_district"></span></div>
                                    <div class="col-6 col-md-3"><label class="form-label">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_state" id="nom_corr_state" class="form-control req-field"
                                            data-label="Nominee Corr. State"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_state"></span></div>
                                    <div class="col-6 col-md-6"><label class="form-label">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_pincode" id="nom_corr_pincode"
                                            class="form-control req-field" data-label="Nominee Corr. Pincode"
                                            maxlength="6" inputmode="numeric"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_pincode"></span></div>
                                    <div class="col-6 col-md-6"><label class="form-label">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="nom_corr_landmark" id="nom_corr_landmark"
                                            class="form-control req-field" data-label="Nominee Corr. Landmark"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="nom_corr_landmark"></span></div>
                                </div>
                            </div>

                                                        <!-- TAB: ESIC / HEALTH INS. POLICY -->
                            <div class="tab-pane fade" id="tab-health">
                                <h6 class="section-title"><i class="fas fa-heartbeat me-1"></i> ESIC / Health Ins.
                                    Policy Details</h6>
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Insurance Company</label>
                                        <select name="insurance_company" id="insurance_company" class="form-select"
                                            style="width: 100%;">
                                            <option value=""></option>
                                        </select>
                                        <small class="text-muted" style="font-size: 11px;">Type to search existing
                                            grouped companies or enter a new name</small>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Insurance Date</label>
                                        <input type="date" name="insurance_date" id="insurance_date"
                                            class="form-control">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Policy No</label>
                                        <input type="text" name="policy_no" id="policy_no" class="form-control"
                                            placeholder="Enter Policy Number">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Policy Type</label>
                                        <select name="policy_type" id="policy_type" class="form-select">
                                            <option value="">-- Select Policy Type --</option>
                                            <option value="Individual">1. Individual</option>
                                            <option value="Family">2. Family</option>
                                            <option value="Floater">3. Floater</option>
                                            <option value="Group">4. Group</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Sum Insured (₹)</label>
                                        <input type="number" step="0.01" min="0" name="sum_insured"
                                            id="sum_insured" class="form-control" placeholder="0.00">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Premium Amount (₹)</label>
                                        <input type="number" step="0.01" min="0" name="premium_amount"
                                            id="premium_amount" class="form-control" placeholder="0.00">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Premium Term</label>
                                        <select name="premium_term" id="premium_term" class="form-select">
                                            <option value="">-- Select Term --</option>
                                            <option value="Monthly">1. Monthly</option>
                                            <option value="Quarterly">2. Quarterly</option>
                                            <option value="Half Yearly">3. Half Yearly</option>
                                            <option value="Yearly">4. Yearly</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label text-primary">Premium Due Date</label>
                                        <input type="date" name="premium_due_date" id="premium_due_date"
                                            class="form-control border-primary">
                                        <small class="text-muted" style="font-size: 11px;">Auto-calculated from
                                            Insurance Date &amp; Term (Editable)</small>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Renewal Date</label>
                                        <input type="date" name="renewal_date" id="renewal_date"
                                            class="form-control">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Health Card No</label>
                                        <input type="text" name="health_card_no" id="health_card_no"
                                            class="form-control" placeholder="Enter Health Card No">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">TPA Name</label>
                                        <input type="text" name="tpa_name" id="tpa_name" class="form-control"
                                            placeholder="Enter TPA Name">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label">Policy Status</label>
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
                                            <label class="form-check-label fw-bold text-danger" for="has_tpa_claim"
                                                style="cursor: pointer;">
                                                <i class="fas fa-file-medical me-1"></i> TPA Claimed? (Check if claim
                                                has been raised)
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- TPA CLAIM FIELDS (Multiple Repeatable Rows) -->
                                <div id="tpaClaimFieldsWrap" class="mt-3 p-3 border border-danger rounded-3 bg-light"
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


                            <!-- TAB 4: DOCUMENTS -->
                            <div class="tab-pane fade" id="tab-docs">
                                <h6 class="section-title"><i class="fas fa-user-circle me-1"></i> Member Documents</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Aadhar Card (.pdf)
                                            <span class="text-danger">*</span></label><input type="file"
                                            name="aadharcard" class="form-control form-control-sm req-field"
                                            data-label="Aadhar Card" accept=".pdf"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="aadharcard"></span></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">PAN Card (.pdf)
                                            <span class="text-danger">*</span></label><input type="file"
                                            name="pancard" class="form-control form-control-sm req-field"
                                            data-label="PAN Card" accept=".pdf"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="pancard"></span></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Bank Passbook (.pdf)
                                            <span class="text-danger">*</span></label><input type="file"
                                            name="bankpassbook" class="form-control form-control-sm req-field"
                                            data-label="Bank Passbook" accept=".pdf"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="bankpassbook"></span></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Driving License
                                            (.pdf)</label><input type="file" name="drivinglicense"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Passport
                                            (.pdf)</label><input type="file" name="passport"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Passport Photo (Img)
                                            <span class="text-danger">*</span></label><input type="file"
                                            name="passport_photo" class="form-control form-control-sm req-field"
                                            data-label="Passport Photo" accept="image/*"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="passport_photo"></span></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Signature (Img)
                                            <span class="text-danger">*</span></label><input type="file"
                                            name="sign" class="form-control form-control-sm req-field"
                                            data-label="Signature" accept="image/*"><span
                                            class="text-danger small field-error-msg d-block mt-1"
                                            data-for="sign"></span></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">10th Marksheet
                                            (.pdf)</label><input type="file" name="tenthmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">12th Marksheet
                                            (.pdf)</label><input type="file" name="twelvethmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Graduation Cert
                                            (.pdf)</label><input type="file" name="graduationcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">PG Certificate
                                            (.pdf)</label><input type="file" name="pgcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Other Docs
                                            (.pdf)</label><input type="file" name="otherdoc"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                </div>

                                <h6 class="section-title"><i class="fas fa-user-shield me-1"></i> Nominee Documents</h6>
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Nominee Aadhar
                                            (.pdf)</label><input type="file" name="nom_aadharcard"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Nominee PAN
                                            (.pdf)</label><input type="file" name="nom_pancard"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Nominee Bank
                                            Passbook</label><input type="file" name="nom_bankpassbook"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Nominee Driving
                                            License</label><input type="file" name="nom_drivinglicense"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Nominee Passport
                                            (.pdf)</label><input type="file" name="nom_passport"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Nominee Photo
                                            (Img)</label><input type="file" name="nom_passport_photo"
                                            class="form-control form-control-sm" accept="image/*"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Nominee Signature
                                            (5KB-20KB, Img)</label><input type="file" name="nom_signature_photo"
                                            id="f_nom_signature_photo" class="form-control form-control-sm"
                                            accept="image/jpeg,image/png,image/webp"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Nominee 10th
                                            (.pdf)</label><input type="file" name="nom_tenthmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Nominee 12th
                                            (.pdf)</label><input type="file" name="nom_twelvethmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Nominee Grad Cert
                                            (.pdf)</label><input type="file" name="nom_graduationcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Nominee PG Cert
                                            (.pdf)</label><input type="file" name="nom_pgcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Nominee Other
                                            Docs</label><input type="file" name="nom_otherdoc"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                </div>

                                <div class="col-12 mt-4 pt-3 border-top" id="employment_status_section">
                                    <h6 class="section-title"><i class="fas fa-info-circle me-1"></i> Employment Status
                                        &amp; Weekly Off</h6>
                                    <div class="row g-3">
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label">Associate Status</label>
                                            <select name="status" id="f_status" class="form-select fw-bold">
                                                <option value="active" class="text-success">Active</option>
                                                <option value="inactive" class="text-danger">Inactive</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label">Associate Employment Status</label>
                                            <select name="mem_status" id="f_mem_status"
                                                class="form-select fw-bold text-primary">
                                                <option value="On Board">On Board</option>
                                                <option value="Probation">Probation</option>
                                                <option value="Transferred">Transferred</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label class="form-label text-primary">Weekly Off Day</label>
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
                                        <div class="col-6 col-md-4">
                                            <label class="form-label text-primary">Off Day From</label>
                                            <input type="date" name="weekly_off_start_date" id="f_weekly_off_start"
                                                class="form-control border-primary auto-fill-field">
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <label class="form-label text-primary">Off Day To <span
                                                    class="text-muted">(Optional)</span></label>
                                            <input type="date" name="weekly_off_end_date" id="f_weekly_off_end"
                                                class="form-control border-primary auto-fill-field">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Stepper Footer -->
                        <div class="modal-footer bg-light border-top d-flex flex-wrap justify-content-between gap-2">
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-secondary px-3"
                                    data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-outline-primary px-3" id="prevTabBtn"
                                    style="display:none;">
                                    <i class="fas fa-arrow-left"></i><span
                                        class="d-none d-sm-inline ms-1">Previous</span>
                                </button>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-primary px-3 px-md-4 shadow-sm fw-bold"
                                    id="saveNextTabBtn">
                                    <span>Save &amp; Next</span><i class="fas fa-arrow-right ms-1"></i>
                                </button>
                                <button type="submit" class="btn btn-success px-3 px-md-4 shadow-sm fw-bold"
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

    <!-- Responsive Member Service Record Modal (Admin & Privileged Only) -->
    <div class="modal fade" id="memberServiceRecordModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header text-white" style="background-color: var(--sidebar-bg);">
                    <div>
                        <h6 class="modal-title fw-bold mb-0"><i class="fas fa-history me-2"></i> Associate Service
                            Record</h6>
                        <small class="opacity-75" id="msrModalSubtitle"></small>
                    </div>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light p-3 p-md-4" id="memberServiceRecordBody">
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

    <!-- Status Change Confirmation Modal -->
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

    <!-- Pending Member ID Alert Modal -->
    <div class="modal fade" id="pendingMemberIdModal" tabindex="-1" style="z-index: 1080;">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-warning text-dark py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-exclamation-triangle me-1"></i> Approval
                        Pending</h6>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-0 fw-semibold text-dark" style="font-size: 14px;">
                        यह मेंबर अभी एडमिन की तरफ से अप्रूव नहीं हुआ है, कृपया एडमिन से बात करें।
                    </p>
                </div>
                <div class="modal-footer border-top-0 justify-content-center pb-3 pt-0">
                    <button type="button" class="btn btn-secondary btn-sm px-4 rounded-pill fw-bold"
                        data-bs-dismiss="modal">Close</button>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            $.fn.dataTable.ext.errMode = 'none';

            const currentPortal = window.location.pathname.split('/')[1] || 'admin';
                        const TAB_ORDER = ['#tab-personal', '#tab-bank', '#tab-nominee', '#tab-health', '#tab-docs'];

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
                            <label class="form-label">1. Claim No</label>
                            <input type="text" name="claim_no[]" class="form-control" value="${claim.claim_no || ''}" placeholder="Enter Claim No">
                        </div>
                        <div class="col-12 col-sm-6 col-md-4">
                            <label class="form-label">2. Hospital Name</label>
                            <input type="text" name="hospital_name[]" class="form-control" value="${claim.hospital_name || ''}" placeholder="Enter Hospital Name">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">3. Admission Date</label>
                            <input type="date" name="admission_date[]" class="form-control" value="${cleanIsoDate(claim.admission_date)}">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">4. Discharge Date</label>
                            <input type="date" name="discharge_date[]" class="form-control" value="${cleanIsoDate(claim.discharge_date)}">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">5. Claim Amount (₹)</label>
                            <input type="number" step="0.01" min="0" name="claim_amount[]" class="form-control" value="${claim.claim_amount ?? ''}" placeholder="0.00">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">6. Approve Amount (₹)</label>
                            <input type="number" step="0.01" min="0" name="approved_amount[]" class="form-control" value="${claim.approved_amount ?? ''}" placeholder="0.00">
                        </div>
                        <div class="col-12 col-sm-4">
                            <label class="form-label">7. Settlement Amount (₹)</label>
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
                list.forEach(() => {
                    $('#tpaClaimsContainer').append(createTpaClaimRowHtml({}, list.length > 1));
                });
                $('#tpaClaimsContainer').empty();
                list.forEach(c => {
                    $('#tpaClaimsContainer').append(createTpaClaimRowHtml(c, list.length > 1));
                });
                renumberTpaClaimRows();
            }

            function resetMemberHealthInsuranceForm() {
                $('#insurance_company').empty().trigger('change');
                $('#insurance_date, #policy_no, #policy_type, #sum_insured, #premium_amount, #premium_term, #premium_due_date, #renewal_date, #health_card_no, #tpa_name, #policy_status').val('');
                $('#has_tpa_claim').prop('checked', false);
                $('#tpaClaimsContainer').empty();
                $('#tpaClaimFieldsWrap').hide();
            }

            function populateMemberHealthInsuranceForm(hi) {
                resetMemberHealthInsuranceForm();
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
            const ALL_DOC_FIELDS = [
                'aadharcard', 'pancard', 'bankpassbook', 'drivinglicense', 'passport',
                'passport_photo', 'sign', 'tenthmarksheet', 'twelvethmarksheet',
                'graduationcertificate', 'pgcertificate', 'otherdoc',
                'nom_aadharcard', 'nom_pancard', 'nom_bankpassbook', 'nom_drivinglicense',
                'nom_passport', 'nom_passport_photo', 'nom_signature_photo',
                'nom_tenthmarksheet', 'nom_twelvethmarksheet', 'nom_graduationcertificate',
                'nom_pgcertificate', 'nom_otherdoc'
            ];

            function getActivePortalToken() {
                if (currentPortal === 'employee') return localStorage.getItem('emp_token') || '';
                if (currentPortal === 'member') return localStorage.getItem('member_token') || '';
                return localStorage.getItem('admin_token') || '';
            }

            const apiToken = getActivePortalToken();
            const ajaxHeaders = apiToken ? {
                'Authorization': 'Bearer ' + apiToken
            } : {};

            let mode = 'add';
            let sysContext = null;
            let isMasterAdmin = false;
            let hasMemberAdminPower = false;
            let isRootAdminEmail = false;

            let table = null;
            let bankIndex = 0;
            let activeToggleSwitch = null;
            let isAllDbSelected = false;
            let currentMobilePageLen = 10;
            let aadharDebounceTimer = null;
            let lastCheckedAadhar = '';
            let mobileSearchTimer = null;
            window.isEditLoading = false;

            function formatDateIndian(dateStr) {
                if (!dateStr) return 'N/A';
                let clean = dateStr.toString().split('T')[0].split(' ')[0];
                let parts = clean.split('-');
                return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : clean;
            }

            function renderExecModeToggle(row) {
                let pos = parseInt(row.designation_position ?? row.designation?.position ?? 0, 10) || 0;
                if (!isRootAdminEmail || pos <= 12) return '';

                let modeVal = (row.exec_comm_start_mode || 'dob').toLowerCase() === 'doj' ? 'doj' : 'dob';
                let dobCls = modeVal === 'dob' ? 'active-dob' : '';
                let dojCls = modeVal === 'doj' ? 'active-doj' : '';

                return `
                    <div class="exec-mode-toggle" data-member-id="${row.id}" title="Executive Commission Start Mode (DOB = Booking Date, DOJ = Joining Date)">
                        <button type="button" class="exec-mode-btn ${dobCls}" data-mode="dob" ${modeVal === 'dob' ? 'aria-pressed="true"' : 'aria-pressed="false"'}>DOB</button>
                        <button type="button" class="exec-mode-btn ${dojCls}" data-mode="doj" ${modeVal === 'doj' ? 'aria-pressed="true"' : 'aria-pressed="false"'}>DOJ</button>
                    </div>`;
            }

            $(document).on('click', '.exec-mode-btn', function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (!isRootAdminEmail) return;

                let $btn = $(this);
                let $wrap = $btn.closest('.exec-mode-toggle');
                let memberId = $wrap.data('member-id');
                let nextMode = $btn.data('mode');

                if ($btn.hasClass('active-dob') || $btn.hasClass('active-doj')) return;

                $wrap.find('.exec-mode-btn').prop('disabled', true);

                $.ajax({
                    url: `/api/v1/members/${memberId}/exec-comm-mode`,
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: {
                        mode: nextMode
                    },
                    success: function(res) {
                        $wrap.find('.exec-mode-btn').removeClass('active-dob active-doj').attr(
                            'aria-pressed', 'false');
                        $btn.addClass(nextMode === 'doj' ? 'active-doj' : 'active-dob').attr(
                            'aria-pressed', 'true');
                        if (table) table.ajax.reload(null, false);
                        Swal.fire({
                            icon: 'success',
                            title: 'Updated!',
                            text: res.message ||
                                `Mode set to ${nextMode.toUpperCase()}`,
                            timer: 1200,
                            showConfirmButton: false
                        });
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON?.message ||
                            'Failed to update mode.', 'error');
                    },
                    complete: function() {
                        $wrap.find('.exec-mode-btn').prop('disabled', false);
                    }
                });
            });


            // 1. Fetch Live Context
            $.ajax({
                url: '/api/v1/context',
                type: 'GET',
                async: false,
                headers: ajaxHeaders,
                success: function(res) {
                    sysContext = res;
                    let rLevel = (sysContext.role_level || '').toLowerCase();
                    let privMods = Array.isArray(sysContext.privileged_modules) ?
                        sysContext.privileged_modules :
                        (Array.isArray(sysContext.module_admin_powers) ? sysContext
                            .module_admin_powers : []);

                    isMasterAdmin = Boolean(
                        sysContext.is_god || ['ceo', 'director', 'admin', 'developer',
                            'delegated_admin', 'scoped_admin'
                        ].includes(rLevel)
                    );

                    hasMemberAdminPower = isMasterAdmin || (
                        Boolean(sysContext.is_privileged || privMods.length > 0) &&
                        (privMods.includes('*') || privMods.includes('member') || privMods.includes(
                            'members') || privMods.includes('mem_dir'))
                    );

                    isRootAdminEmail = ((sysContext.email || '').toString().trim().toLowerCase() ===
                        'admin@jankivilla.com');

                    if (!isRootAdminEmail && apiToken) {
                        $.ajax({
                            url: '/api/v1/admin/auth/me',
                            type: 'GET',
                            async: false,
                            headers: ajaxHeaders,
                            success: function(meRes) {
                                let uEmail = (meRes?.email || meRes?.user?.email || meRes
                                        ?.data?.email || '')
                                    .toString().trim().toLowerCase();
                                if (uEmail === 'admin@jankivilla.com') {
                                    isRootAdminEmail = true;
                                }
                            }
                        });
                    }
                }
            });



            let p = (sysContext && Array.isArray(sysContext.permissions)) ? sysContext.permissions : (window
                .userPerms || []);
            let hasView = hasMemberAdminPower || p.includes('mem_dir_view');
            let hasAdd = hasMemberAdminPower || p.includes('mem_dir_add') || p.includes('mem_dir_add_direct') || p
                .includes('mem_dir_add_request');
            let hasEdit = hasMemberAdminPower || p.includes('mem_dir_edit');
            let hasDelete = hasMemberAdminPower || p.includes('mem_dir_delete');
            let canAppr = hasMemberAdminPower || p.includes('mem_dir_appr') || p.includes('member_appr');
            let canRej = hasMemberAdminPower || p.includes('mem_dir_rej') || p.includes('member_rej');
            let canToggleStatus = hasMemberAdminPower || canAppr || canRej;
            let hasExport = hasMemberAdminPower || p.includes('mem_dir_export') || p.includes('member_export');
            let hasPrint = hasMemberAdminPower || p.includes('mem_dir_print') || p.includes('member_print');

            // Strictly gate top buttons & filters
            if (hasAdd) $('#addMemberBtn').show();
            if (hasMemberAdminPower) $('#globalFilterCard').show();

            if (hasExport || hasPrint) {
                $('#exportPrintDiv').removeClass('d-none').addClass('d-flex');
                if (!hasExport) $('#btnExportExcel').hide();
                if (!hasPrint) $('#btnPrintMembers').hide();
            }

            // 2. Select2 Initialization (Modal)
            $('#f_company').select2({
                ajax: {
                    url: '/api/v1/members/search-companies',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: params => ({
                        q: params.term || ''
                    }),
                    processResults: data => ({
                        results: $.map(data.data || [], item => ({
                            text: item.company_name,
                            id: item.id
                        }))
                    })
                },
                minimumInputLength: 0,
                dropdownParent: $('#memberModal')
            }).on('select2:select', function(e) {
                $('#f_branch, #f_department, #f_sponsor_id').empty().trigger('change');
                $('#f_sponsor_name').val('');
                fetchNextMemberId(e.params.data.id);
            });

            $('#f_branch').select2({
                ajax: {
                    url: '/api/v1/members/search-branches',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: params => ({
                        q: params.term || '',
                        company_id: $('#f_company').val()
                    }),
                    processResults: data => {
                        let results = $.map(data.data || [], item => ({
                            text: item.branch_name,
                            id: item.id
                        }));
                        let compId = $('#f_company').val();
                        if (compId) results.unshift({
                            id: 'HO_' + compId,
                            text: 'Head Office'
                        });
                        return {
                            results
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
                    headers: ajaxHeaders,
                    data: params => ({
                        q: params.term || '',
                        company_id: $('#f_company').val(),
                        branch_id: $('#f_branch').val()
                    }),
                    processResults: data => ({
                        results: $.map(data.data || [], item => ({
                            text: item.department_name,
                            id: item.id
                        }))
                    })
                },
                minimumInputLength: 0,
                dropdownParent: $('#memberModal')
            }).on('change', function() {
                if (!window.isEditLoading) loadDesignationsBySponsor($('#f_sponsor_id').val() || null, $(
                    this).val());
            });

            $('#f_sponsor_id').select2({
                ajax: {
                    url: '/api/v1/members/search-sponsor',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: params => ({
                        q: params.term || '',
                        company_id: $('#f_company').val(),
                        branch_id: $('#f_branch').val()
                    }),
                    processResults: data => ({
                        results: $.map(data.data || [], item => ({
                            text: item.member_id + ' - ' + item.member_name,
                            id: item.member_id,
                            name: item.member_name
                        }))
                    })
                },
                minimumInputLength: 0,
                dropdownParent: $('#memberModal'),
                tags: true
            }).on('select2:select', function(e) {
                let sponsorId = (e.params.data.id || '').split(' - ')[0];
                $('#f_sponsor_name').val(e.params.data.name || 'Unknown');
                loadDesignationsBySponsor(sponsorId);
            }).on('select2:clear', function() {
                $('#f_sponsor_name').val('');
                loadDesignationsBySponsor(null);
            });

            function loadDesignationsBySponsor(sponsorId = null, overrideDeptId = null, selectedDesignation = null,
                editingMemberId = null) {
                let deptId = overrideDeptId || $('#f_department').val();
                if (!deptId) return;
                $.ajax({
                    url: '/api/v1/members/available-designations',
                    type: 'GET',
                    headers: ajaxHeaders,
                    data: {
                        sponsor_id: sponsorId,
                        department_id: deptId,
                        member_id: editingMemberId
                    },
                    success: function(res) {
                        let options = '<option value="">-- Select Designation --</option>';
                        let found = false;
                        (res.data || []).forEach(item => {
                            if (selectedDesignation && item.designation_name ===
                                selectedDesignation) found = true;
                            options +=
                                `<option value="${item.designation_name}">${item.designation_name}</option>`;
                        });
                        if (selectedDesignation && !found) options +=
                            `<option value="${selectedDesignation}">${selectedDesignation}</option>`;
                        $('#designation').html(options);
                        if (selectedDesignation) $('#designation').val(selectedDesignation).trigger(
                            'change');
                    }
                });
            }

            function fetchNextMemberId(compId) {
                if (mode === 'add' && !window.isEditLoading && compId) {
                    $.ajax({
                        url: '/api/v1/members/next-id?company_id=' + compId,
                        type: 'GET',
                        headers: ajaxHeaders,
                        success: res => {
                            if (res.next_id) $('#f_member_id').val(res.next_id);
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
                $.ajax({
                    url: url + '/' + id,
                    type: 'GET',
                    headers: ajaxHeaders,
                    success: res => {
                        let text = res.data?.company_name || res.data?.branch_name || res.data
                            ?.department_name || fallbackText;
                        $(selector).empty().append(new Option(text, id, true, true)).trigger('change')
                            .prop('disabled', true);
                    },
                    error: () => $(selector).empty().append(new Option(fallbackText, id, true, true))
                        .trigger('change').prop('disabled', true)
                });
            }

            function applyRoleUI() {
                if (!sysContext) return;
                $('#f_company, #f_branch, #f_department, #f_sponsor_id').prop('disabled', false);
                $('#manual_series_div').toggle(hasMemberAdminPower);

                if (hasMemberAdminPower) return;

                if (sysContext.is_member || sysContext.role_level === 'member') {
                    setLockedOption('#f_company', '/api/v1/companies', sysContext.company_id, 'Your Company');
                    setLockedOption('#f_branch', '/api/v1/branches', sysContext.branch_id || 'HO_' + sysContext
                        .company_id, 'Your Branch');
                    setLockedOption('#f_department', '/api/v1/departments', sysContext.department_id, 'Your Dept');
                    fetchNextMemberId(sysContext.company_id);

                    if (sysContext.profile_id) {
                        $.ajax({
                            url: '/api/v1/members/search-sponsor',
                            type: 'GET',
                            headers: ajaxHeaders,
                            data: {
                                q: sysContext.profile_id
                            },
                            success: res => {
                                let me = (res.data && res.data.length > 0) ? res.data[0] : null;
                                let optText = me ? `${me.member_id} - ${me.member_name}` : sysContext
                                    .profile_id;
                                $('#f_sponsor_id').empty().append(new Option(optText, sysContext
                                    .profile_id, true, true)).trigger('change').prop('disabled',
                                    true);
                                $('#f_sponsor_name').val(me ? me.member_name : 'Self / Sponsor').prop(
                                    'readonly', true);
                                loadDesignationsBySponsor(sysContext.profile_id, sysContext
                                    .department_id);
                            }
                        });
                    }
                } else if (sysContext.is_employee) {
                    setLockedOption('#f_company', '/api/v1/companies', sysContext.company_id, 'Company');
                    setLockedOption('#f_branch', '/api/v1/branches', sysContext.branch_id || 'HO_' + sysContext
                        .company_id, 'Branch');
                    fetchNextMemberId(sysContext.company_id);
                }
            }

            // 3. DataTable Initialization (All-Time Directory)
            if (!hasView) {
                $('#desktopTableCard, #mobileCardsContainer, #mobileSearch, #mobileLoadMoreDiv').hide();
            } else {
                table = $('#allTimeMemberTable').DataTable({
                    language: {
                        infoFiltered: ''
                    },
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: '/api/v1/members/all-time-records',
                        headers: ajaxHeaders,
                        data: function(d) {
                            d.company_id = $('#filter_company_id').val() || '';
                            d.branch_id = $('#filter_branch_id').val() || '';
                                                        d.designation = $('#filter_designation').val() || '';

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
                            render: data => hasDelete ?
                                `<input type="checkbox" class="form-check-input member-checkbox" value="${data}">` :
                                `<i class="fas fa-lock text-muted small"></i>`
                        },
                        {
                            data: 'member_id',
                            render: (d, type, row) => {
                                if (row.status === 'pending' && !hasMemberAdminPower) {
                                    return `<span class="fw-bold text-warning pending-id-click" style="cursor:pointer;" title="Approval Pending">XXXXX</span>`;
                                }
                                return `<span class="fw-bold text-primary">${d || 'N/A'}</span>`;
                            }
                        },
                        {
                            data: 'branch_id',
                            render: (d, t, row) => {
                                let compName = row.company?.company_name || row.branch?.company
                                    ?.company_name || 'N/A';
                                let bName = (row.branch_id === null) ? 'Head Office' : (row.branch
                                    ?.branch_name || 'N/A');
                                return `<div class="small fw-bold text-dark">${compName}</div><div class="small text-muted"><i class="fas fa-code-branch me-1"></i>${bName}</div>`;
                            }
                        },
                        {
                            data: 'member_name',
                            render: (d, type, row) => hasMemberAdminPower ?
                                `<a href="javascript:void(0)" class="mem-service-record-trigger" data-id="${row.id}" title="View Service Record">${d || 'N/A'}</a>` :
                                `<span class="fw-bold text-dark">${d || 'N/A'}</span>`
                        },
                                                {
                            data: 'designation',
                            render: (d, type, row) => {
                                let desigName = (d && typeof d === 'object') ? (d.designation_name || 'N/A') : (d || 'N/A');
                                return `<span class="badge bg-light text-dark border fw-semibold">${desigName}</span>`;
                            }
                        },

                        {
                            data: 'sponsor_id',
                            render: d => d || 'N/A'
                        },
                        {
                            data: 'doj',
                            render: (d, type, row) =>
                                `<div>${formatDateIndian(d)}${renderExecModeToggle(row)}</div>`
                        },

                        {
                            data: 'status',
                            render: function(d, type, row) {
                                if (row.deleted_at)
                                    return `<span class="badge bg-dark shadow-sm">Deleted</span>`;
                                if (d === 'draft')
                                    return `<span class="badge bg-secondary shadow-sm">Draft</span>`;

                                let isActive = (d === 'active');
                                let isPending = (d === 'pending' || !d);
                                let badge = isActive ?
                                    `<span class="badge bg-success shadow-sm">Active</span>` :
                                    (isPending ?
                                        `<span class="badge bg-warning text-dark shadow-sm">Pending</span>` :
                                        `<span class="badge bg-danger shadow-sm">Inactive</span>`);

                                let toggleHtml = canToggleStatus ?
                                    `<div class="form-check form-switch d-inline-block ms-2 mb-0 align-middle">
                                           <input class="form-check-input status-toggle-switch" type="checkbox" style="cursor:pointer;" data-id="${row.id}" ${isActive ? 'checked' : ''}>
                                       </div>` : '';

                                let apprRejHtml = '';
                                if (isPending && (canAppr || canRej)) {
                                    apprRejHtml = `<div class="mt-1 d-flex gap-1">
                                        ${canAppr ? `<button type="button" class="btn btn-xs btn-success py-0 px-2 appr-btn" data-id="${row.id}" title="Approve"><i class="fas fa-check"></i></button>` : ''}
                                        ${canRej  ? `<button type="button" class="btn btn-xs btn-danger py-0 px-2 rej-btn" data-id="${row.id}" title="Reject"><i class="fas fa-times"></i></button>` : ''}
                                    </div>`;
                                }
                                return `<div><div class="d-flex align-items-center">${badge}${toggleHtml}</div>${apprRejHtml}</div>`;
                            }
                        },
                        {
                            data: 'deleted_by_name',
                            visible: hasMemberAdminPower,
                            orderable: false,
                            searchable: false,
                            render: (d, t, row) => row.deleted_at ?
                                `<span class="badge bg-danger-subtle text-danger border border-danger-subtle">${d || row.deleted_by || 'Deleted'}</span>` :
                                '<span class="text-muted small">-</span>'
                        },
                        {
                            data: 'id',
                            orderable: false,
                            className: 'text-end text-nowrap',
                            render: function(d, type, row) {
                                let btns =
                                    `<button type="button" class="btn btn-sm btn-light text-info me-1 view-btn" data-id="${d}" title="View"><i class="fas fa-eye"></i></button>`;
                                if (hasMemberAdminPower) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-secondary me-1 kyc-print-btn" data-id="${d}" title="KYC Form"><i class="fas fa-file-pdf"></i></button>`;
                                if (hasEdit && !row.deleted_at) btns +=
                                    `<button type="button" class="btn btn-sm btn-light text-primary me-1 edit-btn" data-id="${d}" title="Edit"><i class="fas fa-edit"></i></button>`;
                                if (row.deleted_at && hasMemberAdminPower) btns +=
                                    `<button type="button" class="btn btn-sm btn-success me-1 restore-btn" data-id="${d}" title="Restore"><i class="fas fa-undo"></i></button>`;
                                return `<div class="d-flex justify-content-end flex-nowrap">${btns}</div>`;
                            }
                        }
                    ],
                    drawCallback: function() {
                        let api = this.api();
                        let rows = api.rows({
                            page: 'current'
                        }).data();
                        let mobileHtml = '';

                        if (rows.length === 0) {
                            $('#mobileCardsContainer').html(
                                '<div class="alert alert-light text-center border mt-3 shadow-sm rounded-3">No records found</div>'
                            );
                        } else {
                            rows.each(function(row) {
                                let compName = row.company?.company_name || row.branch?.company
                                    ?.company_name || 'N/A';
                                let bName = (row.branch_id === null) ? 'Head Office' : (row
                                    .branch?.branch_name || 'N/A');
                                                                    let desigName = (row.designation && typeof row.designation === 'object') ?
                                    (row.designation.designation_name || 'N/A') : (row.designation || 'N/A');

                                let isActive = (row.status === 'active');
                                let isPending = (row.status === 'pending' || !row.status);

                                let statusBadge = row.deleted_at ?
                                    `<span class="badge bg-dark px-2 py-1">Deleted</span>` :
                                    (row.status === 'draft' ?
                                        `<span class="badge bg-secondary px-2 py-1">Draft</span>` :
                                        (isActive ?
                                            `<span class="badge bg-success px-2 py-1">Active</span>` :
                                            (isPending ?
                                                `<span class="badge bg-warning text-dark px-2 py-1">Pending</span>` :
                                                `<span class="badge bg-danger px-2 py-1">Inactive</span>`
                                            )));

                                let mobileToggle = (!row.deleted_at && row.status !== 'draft' &&
                                        canToggleStatus) ?
                                    `<div class="form-check form-switch d-inline-block ms-2 mb-0 align-middle">
                                           <input class="form-check-input status-toggle-switch" type="checkbox" style="cursor:pointer;" data-id="${row.id}" ${isActive ? 'checked' : ''}>
                                       </div>` : '';

                                let mobileApprRej = (!row.deleted_at && isPending && (canAppr ||
                                        canRej)) ?
                                    `<div class="mt-1 d-flex justify-content-end gap-1">
                                           ${canAppr ? `<button type="button" class="btn btn-xs btn-success py-0 px-2 appr-btn" data-id="${row.id}" title="Approve"><i class="fas fa-check"></i></button>` : ''}
                                           ${canRej  ? `<button type="button" class="btn btn-xs btn-danger py-0 px-2 rej-btn" data-id="${row.id}" title="Reject"><i class="fas fa-times"></i></button>` : ''}
                                       </div>` : '';

                                let idDisplay = (row.status === 'pending' && !
                                        hasMemberAdminPower) ?
                                    `<span class="text-warning pending-id-click" style="cursor:pointer;">XXXXX</span>` :
                                    `<span class="text-primary">${row.member_id || 'N/A'}</span>`;

                                let nameDisplay = hasMemberAdminPower ?
                                    `<a href="javascript:void(0)" class="mem-service-record-trigger fs-6" data-id="${row.id}">${row.member_name || 'N/A'}</a>` :
                                    `<div class="fw-bold text-dark">${row.member_name || 'N/A'}</div>`;

                                let checkHtml = hasDelete ?
                                    `<input type="checkbox" class="form-check-input member-checkbox me-2" value="${row.id}" style="transform: scale(1.15);">` :
                                    '';

                                let deletedByHtml = (row.deleted_at && hasMemberAdminPower) ?
                                    `<div class="small text-danger fw-bold mt-1"><i class="fas fa-user-times me-1"></i> Deleted By: ${row.deleted_by_name || row.deleted_by || 'N/A'}</div>` :
                                    '';

                                // Mobile Icons-Only Action Buttons
                                let actionBtns =
                                    `<button type="button" class="btn btn-sm btn-light text-info flex-fill view-btn border" data-id="${row.id}" title="View"><i class="fas fa-eye"></i></button>`;
                                if (hasMemberAdminPower) actionBtns +=
                                    `<button type="button" class="btn btn-sm btn-light text-secondary flex-fill kyc-print-btn border" data-id="${row.id}" title="KYC"><i class="fas fa-file-pdf"></i></button>`;
                                if (hasEdit && !row.deleted_at) actionBtns +=
                                    `<button type="button" class="btn btn-sm btn-light text-primary flex-fill edit-btn border" data-id="${row.id}" title="Edit"><i class="fas fa-edit"></i></button>`;
                                if (row.deleted_at && hasMemberAdminPower) actionBtns +=
                                    `<button type="button" class="btn btn-sm btn-success flex-fill restore-btn border" data-id="${row.id}" title="Restore"><i class="fas fa-undo"></i></button>`;

                                mobileHtml += `
                                <div class="mobile-item">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2 pb-2 border-bottom">
                                        <div class="d-flex align-items-start">
                                            ${checkHtml}
                                            <div>
                                                ${nameDisplay}
                                                <div class="small fw-bold">${idDisplay}</div>
                                            </div>
                                        </div>
                                        <div class="text-end flex-shrink-0">
                                            <div class="d-flex align-items-center justify-content-end">${statusBadge}${mobileToggle}</div>
                                            ${mobileApprRej}
                                        </div>
                                    </div>
                                    <div class="small text-muted">
                                        <div><i class="fas fa-building me-1 text-primary"></i> ${compName} &bull; ${bName}</div>
                                                                                <div class="mt-1"><i class="fas fa-briefcase me-1 text-info"></i> <span class="fw-semibold text-dark">${desigName}</span></div>

                                        <div class="d-flex justify-content-between mt-1">
                                            <span><i class="fas fa-user-tie me-1 text-secondary"></i> ${row.sponsor_id || 'N/A'}</span>
                                                                                       <span class="text-end"><i class="fas fa-calendar-check me-1"></i> <strong class="text-dark">${formatDateIndian(row.doj)}</strong>${renderExecModeToggle(row)}</span>
                                        </div>

                                        ${deletedByHtml}
                                    </div>
                                    <div class="d-flex gap-2 mt-2 pt-2 border-top">${actionBtns}</div>
                                </div>`;
                            });
                            $('#mobileCardsContainer').html(mobileHtml);
                        }

                        isAllDbSelected = false;
                        $('#selectAllCheckbox').prop('checked', false);
                        updateBulkActionUI();

                        let info = api.page.info();
                        $('#mobileLoadMoreDiv').toggle(info.recordsDisplay > info.length && $(window)
                            .width() < 768);
                    }
                });
            }

            // 4. Top Live Filters (Admin & Privileged Only)
            if (hasMemberAdminPower) {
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

                       function loadFilterDesignations(compId, branchId = '') {
                let $desig = $('#filter_designation');
                if (!compId) {
                    $desig.html('<option value="">-- All Designations --</option>').prop('disabled', true);
                    return;
                }
                $desig.prop('disabled', false).html('<option value="">Loading...</option>');
                $.ajax({
                    url: '/api/v1/members/search-filter-designations',
                    type: 'GET',
                    headers: ajaxHeaders,
                    data: {
                        company_id: compId,
                        branch_id: branchId
                    },
                    success: res => {
                        let opts = '<option value="">-- All Designations --</option>';
                        (res.data || []).forEach(d => opts += `<option value="${d}">${d}</option>`);
                        $desig.html(opts);
                    },
                    error: () => {
                        $desig.html('<option value="">-- All Designations --</option>');
                    }
                });
            }

            $('#filter_company_id').on('change', function() {
                let compId = $(this).val();
                let $br = $('#filter_branch_id');
                let $desig = $('#filter_designation');
                if (!compId) {
                    $br.html('<option value="">-- All Branches --</option>').prop('disabled', true);
                    $desig.html('<option value="">-- All Designations --</option>').prop('disabled', true);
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
                        company_id: compId
                    },
                    success: res => {
                        let opts =
                            `<option value="">-- All Branches --</option><option value="HO_${compId}">Head Office</option>`;
                        (res.data || []).forEach(b => opts +=
                            `<option value="${b.id}">${b.branch_name}</option>`);
                        $br.html(opts);
                    }
                });
                loadFilterDesignations(compId, '');
                if (table) table.ajax.reload();
            });

            $('#filter_branch_id').on('change', function() {
                let compId = $('#filter_company_id').val();
                let branchId = $(this).val();
                loadFilterDesignations(compId, branchId);
                if (table) table.ajax.reload();
            });

            $('#filter_designation').on('change', () => {
                if (table) table.ajax.reload();
            });

            $('#resetFiltersBtn').on('click', function() {
                $('#filter_company_id').val('');
                $('#filter_branch_id').html('<option value="">-- All Branches --</option>').prop('disabled', true);
                $('#filter_designation').html('<option value="">-- All Designations --</option>').prop('disabled', true);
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

            // 5. Unified Floating Bulk Action Bar
            function getSelectedIds() {
                let ids = new Set();
                $('.member-checkbox:checked').each(function() {
                    ids.add($(this).val());
                });
                return Array.from(ids);
            }

            function updateBulkActionUI() {
                let ids = getSelectedIds();
                $('#selectedCount').text(isAllDbSelected ? 'All' : ids.length);
                $('#floatingMemBulkAction').toggleClass('d-none', !(ids.length > 0 && hasDelete));
                $('#bulkPermanentDeleteBtn').toggleClass('d-none', !hasMemberAdminPower);
            }

            $(document).on('change', '#selectAllCheckbox', function() {
                $('.member-checkbox').prop('checked', this.checked);
                isAllDbSelected = false;
                updateBulkActionUI();
            });

            $(document).on('change', '.member-checkbox', function() {
                isAllDbSelected = false;
                updateBulkActionUI();
            });

            $('#selectAllDbBtn').on('click', function() {
                isAllDbSelected = true;
                $('.member-checkbox, #selectAllCheckbox').prop('checked', true);
                updateBulkActionUI();
            });

            $('#closeMemFloatingBar').on('click', function() {
                isAllDbSelected = false;
                $('.member-checkbox, #selectAllCheckbox').prop('checked', false);
                updateBulkActionUI();
            });

            $('#bulkDeleteBtn').on('click', function() {
                let ids = getSelectedIds();
                if (!ids.length) return;
                Swal.fire({
                        title: 'Delete Selected?',
                        text: `Soft-delete ${ids.length} member(s)?`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Yes, Delete'
                    })
                    .then(r => {
                        if (!r.isConfirmed) return;
                        $.ajax({
                            url: '/api/v1/members/bulk-delete',
                            type: 'POST',
                            headers: ajaxHeaders,
                            data: {
                                _token: '{{ csrf_token() }}',
                                ids
                            },
                            success: res => {
                                $('#closeMemFloatingBar').click();
                                if (table) table.ajax.reload(null, false);
                                Swal.fire('Deleted!', res.message, 'success');
                            },
                            error: err => Swal.fire('Error', err.responseJSON?.message ||
                                'Failed!', 'error')
                        });
                    });
            });

            $('#bulkPermanentDeleteBtn').on('click', function() {
                let ids = getSelectedIds();
                if (!ids.length) return;
                Swal.fire({
                        title: 'Permanent Delete!',
                        text: `WARNING: Permanently delete ${ids.length} member(s)? This cannot be undone!`,
                        icon: 'error',
                        showCancelButton: true,
                        confirmButtonColor: '#111',
                        confirmButtonText: 'Yes, Delete Permanently'
                    })
                    .then(r => {
                        if (!r.isConfirmed) return;
                        $.ajax({
                            url: '/api/v1/members/bulk-delete-permanent',
                            type: 'POST',
                            headers: ajaxHeaders,
                            data: {
                                _token: '{{ csrf_token() }}',
                                ids
                            },
                            success: res => {
                                $('#closeMemFloatingBar').click();
                                if (table) table.ajax.reload(null, false);
                                Swal.fire('Deleted!', res.message, 'success');
                            },
                            error: err => Swal.fire('Error', err.responseJSON?.message ||
                                'Unauthorized!', 'error')
                        });
                    });
            });

            $(document).on('click', '.restore-btn', function() {
                let id = $(this).data('id');
                Swal.fire({
                        title: 'Restore Member?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, Restore'
                    })
                    .then(r => {
                        if (!r.isConfirmed) return;
                        $.ajax({
                            url: `/api/v1/members/${id}/restore`,
                            type: 'POST',
                            headers: ajaxHeaders,
                            data: {
                                _token: '{{ csrf_token() }}'
                            },
                            success: res => {
                                if (table) table.ajax.reload(null, false);
                                Swal.fire('Restored!', res.message, 'success');
                            },
                            error: err => Swal.fire('Error', err.responseJSON?.message ||
                                'Failed!', 'error')
                        });
                    });
            });

            // 6. View Profile Modal (Pending XXXXX Masking Applied!)
            $(document).on('click', '.view-btn', function() {
                $.ajax({
                    url: `/api/v1/members/${$(this).data('id')}`,
                    type: 'GET',
                    headers: ajaxHeaders,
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

                        let maskPending = (d.status === 'pending' && !hasMemberAdminPower);
                        $('#v_mem_id').text(maskPending ? 'XXXXX' : (d.member_id || 'N/A'));
                        $('#v_service_id').text(maskPending ? 'XXXXX' : (d.service_id ||
                            'N/A'));
                        $('#v_password').text(maskPending ? 'XXXXX' : (d.password || 'N/A'));

                        let branchText = d.branch_id === null ?
                            `${d.company?.company_name || 'Master Company'} - Head Office` :
                            `${d.branch?.company?.company_name || d.company?.company_name || 'Master Company'} - ${d.branch?.branch_name || 'N/A'}`;

                        $('#v_branch').text(branchText);
                        $('#v_sponsor').text(d.sponsor_name ?
                            `${d.sponsor_name} (${d.sponsor_id})` : (d.sponsor_id || 'N/A'));
                        $('#v_name').text(d.member_name || 'N/A');
                        $('#v_designation').text(d.designation || 'N/A');
                        $('#v_grade').text(d.grade || 'N/A');
                        $('#v_mem_status').text(d.mem_status || 'On Board');
                        $('#v_mobile').text(d.mobile || 'N/A');
                        $('#v_doj').text(formatDateIndian(d.doj));
                        $('#v_aadhar').text(d.aadhar_number || 'N/A');
                        $('#v_pan').text(d.pan_number || 'N/A');
                                                $('#v_nom_name').text(d.nominee_name || 'N/A');
                        $('#v_nom_relation').text(d.nominee_relation || 'N/A');
                        $('#v_nom_mobile').text(d.nominee_mobile || 'N/A');

                        let hi = d.health_insurance || d.healthInsurance || null;
                        if (hi) {
                            let tpaClaims = Array.isArray(hi.tpa_claims) ? hi.tpa_claims : [];
                            if (tpaClaims.length === 0 && hi.has_tpa_claim && (hi.claim_no || hi.hospital_name || hi.claim_amount)) {
                                tpaClaims = [{
                                    claim_no: hi.claim_no, hospital_name: hi.hospital_name,
                                    admission_date: hi.admission_date, discharge_date: hi.discharge_date,
                                    claim_amount: hi.claim_amount, approved_amount: hi.approved_amount,
                                    settlement_amount: hi.settlement_amount
                                }];
                            }
                            let claimsHtml = tpaClaims.length ? `
                                <div class="mt-2 pt-2 border-top">
                                    <div class="fw-bold text-danger mb-1">TPA Claims (${tpaClaims.length})</div>
                                    ${tpaClaims.map((c, idx) => `
                                        <div class="bg-white border rounded p-2 mb-1">
                                            <strong class="text-danger">Claim #${idx + 1}:</strong> ${c.claim_no || 'N/A'} | ${c.hospital_name || 'N/A'}<br>
                                            <span class="text-muted">Claim: ₹${c.claim_amount ?? '0.00'} | Appr: ₹${c.approved_amount ?? '0.00'} | Settle: ₹${c.settlement_amount ?? '0.00'}</span>
                                        </div>
                                    `).join('')}
                                </div>` : '';

                            $('#v_health_insurance_body').html(`
                                <div class="row g-2">
                                    <div class="col-6"><strong>Company:</strong> ${hi.insurance_company || 'N/A'}</div>
                                    <div class="col-6"><strong>Policy No:</strong> ${hi.policy_no || 'N/A'} (${hi.policy_type || 'N/A'})</div>
                                    <div class="col-6"><strong>Sum Insured:</strong> ₹ ${hi.sum_insured || '0.00'}</div>
                                    <div class="col-6"><strong>Premium:</strong> ₹ ${hi.premium_amount || '0.00'} (${hi.premium_term || 'N/A'})</div>
                                    <div class="col-6"><strong>Due / Renewal:</strong> ${formatDateIndian(hi.premium_due_date)} / ${formatDateIndian(hi.renewal_date)}</div>
                                    <div class="col-6"><strong>TPA / Card:</strong> ${hi.tpa_name || 'N/A'} (${hi.health_card_no || 'N/A'})</div>
                                </div>
                                ${claimsHtml}
                            `);
                        } else {
                            $('#v_health_insurance_body').html('<span class="text-muted fst-italic">No ESIC / Health Insurance policy recorded.</span>');
                        }

                        $('#viewModal').modal('show');

                    }
                });
            });

            // 7. Responsive Member Service Record Modal (Admin & Privileged Only)
            $(document).on('click', '.mem-service-record-trigger', function() {
                if (!hasMemberAdminPower) return;
                let id = $(this).data('id');
                $('#msrModalSubtitle').text('Loading...');
                $('#memberServiceRecordBody').html(
                    '<div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><br>Loading Service Record...</div>'
                );
                $('#memberServiceRecordModal').modal('show');

                $.ajax({
                    url: `/api/v1/members/${id}`,
                    type: 'GET',
                    headers: ajaxHeaders,
                    success: function(res) {
                        let m = res.data;
                        let records = m.service_history_data || [];
                        $('#msrModalSubtitle').text(
                            `${m.member_name || 'N/A'} (${m.member_id || 'N/A'})`);

                        if (!records.length) {
                            $('#memberServiceRecordBody').html(
                                '<div class="alert alert-light text-center border mb-0">No service record found.</div>'
                            );
                            return;
                        }

                        let desktopRows = '',
                            groupedByComp = {};
                        records.forEach(r => {
                            let compName = r.company_name || m.company?.company_name ||
                                r.company_code || 'Master Company';
                            let branchName = r.branch_name || 'Head Office';
                            let desig = r.designation_label || m.designation || 'N/A';
                            let actionDate = formatDateIndian(r.action_date);

                            desktopRows += `
                                <tr>
                                    <td class="fw-bold">${m.member_name || 'N/A'}</td>
                                    <td class="text-primary fw-bold">${r.service_code || m.service_id || 'N/A'}</td>
                                    <td>${compName}</td>
                                    <td>${branchName}</td>
                                    <td>${desig}</td>
                                    <td><span class="badge bg-info text-dark">${r.action_type || 'N/A'}</span></td>
                                    <td>${actionDate}</td>
                                    <td class="small text-muted">${r.remarks || '-'}</td>
                                </tr>`;

                            if (!groupedByComp[compName]) groupedByComp[compName] = [];
                            groupedByComp[compName].push({
                                serviceCode: r.service_code || m.service_id ||
                                    'N/A',
                                branchName,
                                desig,
                                actionType: r.action_type || 'N/A',
                                actionDate,
                                remarks: r.remarks || '-'
                            });
                        });

                        let desktopHtml = `
                            <div class="table-responsive d-none d-md-block">
                                <table class="table table-bordered table-hover bg-white mb-0 small align-middle">
                                    <thead class="table-dark">
                                        <tr><th>Name</th><th>Service Code</th><th>Company</th><th>Branch</th><th>Designation</th><th>Action</th><th>Date</th><th>Remarks</th></tr>
                                    </thead>
                                    <tbody>${desktopRows}</tbody>
                                </table>
                            </div>`;

                        let mobileAccordion =
                            '<div class="accordion d-md-none" id="msrCompanyAccordion">';
                        Object.keys(groupedByComp).forEach((cName, idx) => {
                            let cid = `msrCompCollapse_${idx}`;
                            let itemsHtml = groupedByComp[cName].map(it => `
                                <div class="border rounded p-2 mb-2 bg-light small">
                                    <div class="d-flex justify-content-between fw-bold mb-1">
                                        <span class="text-primary">${it.serviceCode}</span>
                                        <span class="badge bg-info text-dark">${it.actionType}</span>
                                    </div>
                                    <div><strong>Branch:</strong> ${it.branchName}</div>
                                    <div><strong>Designation:</strong> ${it.desig}</div>
                                    <div><strong>Date:</strong> ${it.actionDate}</div>
                                    <div class="text-muted mt-1 pt-1 border-top">${it.remarks}</div>
                                </div>`).join('');

                            mobileAccordion += `
                                <div class="accordion-item mb-2 border rounded overflow-hidden">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button ${idx > 0 ? 'collapsed' : ''} fw-bold py-2 bg-white text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#${cid}">
                                            <i class="fas fa-building text-primary me-2"></i> ${cName} (${groupedByComp[cName].length})
                                        </button>
                                    </h2>
                                    <div id="${cid}" class="accordion-collapse collapse ${idx === 0 ? 'show' : ''}" data-bs-parent="#msrCompanyAccordion">
                                        <div class="accordion-body p-2 bg-white">${itemsHtml}</div>
                                    </div>
                                </div>`;
                        });
                        mobileAccordion += '</div>';

                        $('#memberServiceRecordBody').html(desktopHtml + mobileAccordion);
                    },
                    error: () => $('#memberServiceRecordBody').html(
                        '<div class="alert alert-danger text-center mb-0">Failed to load service record.</div>'
                    )
                });
            });

            // 8. Status Toggle, Approve, Reject & Pending ID Click
            $(document).on('click', '.pending-id-click', () => $('#pendingMemberIdModal').modal('show'));

            $(document).on('change', '.status-toggle-switch', function() {
                let sw = $(this),
                    id = sw.data('id');
                if (sw.is(':checked')) {
                    updateMemberStatus(id, 'active', sw);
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
                updateMemberStatus(id, chosen, activeToggleSwitch);
                activeToggleSwitch = null;
            });

            $('#cancelStatusModalBtn').on('click', function() {
                if (activeToggleSwitch) {
                    activeToggleSwitch.prop('checked', true);
                    activeToggleSwitch = null;
                }
            });

            function updateMemberStatus(id, status, sw = null) {
                $.ajax({
                    url: `/api/v1/members/${id}/status`,
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: {
                        status
                    },
                    success: res => {
                        if (table) table.ajax.reload(null, false);
                        Swal.fire({
                            icon: 'success',
                            title: 'Updated!',
                            text: res.message,
                            timer: 1400,
                            showConfirmButton: false
                        });
                    },
                    error: err => {
                        if (sw) sw.prop('checked', !sw.is(':checked'));
                        Swal.fire('Error', err.responseJSON?.message || 'Unauthorized!', 'error');
                    }
                });
            }

            $(document).on('click', '.appr-btn', function() {
                let id = $(this).data('id');
                Swal.fire({
                        title: 'Approve Member?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        confirmButtonText: 'Yes, Approve'
                    })
                    .then(r => {
                        if (!r.isConfirmed) return;
                        $.ajax({
                            url: `/api/v1/members/${id}/approve`,
                            type: 'POST',
                            headers: ajaxHeaders,
                            success: res => {
                                if (table) table.ajax.reload(null, false);
                                Swal.fire('Approved!', res.message, 'success');
                            },
                            error: err => Swal.fire('Error', err.responseJSON?.message ||
                                'Unauthorized!', 'error')
                        });
                    });
            });

            $(document).on('click', '.rej-btn', function() {
                let id = $(this).data('id');
                Swal.fire({
                        title: 'Reject Member?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc3545',
                        confirmButtonText: 'Yes, Reject'
                    })
                    .then(r => {
                        if (!r.isConfirmed) return;
                        $.ajax({
                            url: `/api/v1/members/${id}/reject`,
                            type: 'POST',
                            headers: ajaxHeaders,
                            success: res => {
                                if (table) table.ajax.reload(null, false);
                                Swal.fire('Rejected!', res.message, 'success');
                            },
                            error: err => Swal.fire('Error', err.responseJSON?.message ||
                                'Unauthorized!', 'error')
                        });
                    });
            });

                       $('#btnExportExcel').on('click', function() {
                let ids = getSelectedIds();
                let url =
                    `/${currentPortal}/members/export-excel?company_id=${$('#filter_company_id').val() || ''}&branch_id=${$('#filter_branch_id').val() || ''}&designation=${encodeURIComponent($('#filter_designation').val() || '')}&token=${encodeURIComponent(apiToken)}`;
                if (ids.length) url += `&ids=${ids.join(',')}`;
                window.location.href = url;
            });

            $('#btnPrintMembers').on('click', function() {
                let ids = getSelectedIds();
                let url =
                    `/${currentPortal}/members/print?company_id=${$('#filter_company_id').val() || ''}&branch_id=${$('#filter_branch_id').val() || ''}&designation=${encodeURIComponent($('#filter_designation').val() || '')}&token=${encodeURIComponent(apiToken)}`;
                if (ids.length) url += `&ids=${ids.join(',')}`;
                window.open(url, '_blank', 'width=900,height=800');
            });

            $(document).on('click', '.kyc-print-btn', function() {
                window.open(
                    `/${currentPortal}/member-kyc/${$(this).data('id')}?token=${encodeURIComponent(apiToken)}`,
                    '_blank');
            });

            $('#mobileSearch').on('keyup', function() {
                clearTimeout(mobileSearchTimer);
                let v = $(this).val();
                mobileSearchTimer = setTimeout(() => {
                    if (table) table.search(v).draw();
                }, 350);
            });

            $('#mobileLoadMoreBtn').on('click', function() {
                currentMobilePageLen += 20;
                if (table) table.page.len(currentMobilePageLen).draw(false);
            });

            // 10. Open Modal (Add / Edit), Bank Rows, Address Helpers, Tab Locking & Form Submit
            function appendBankRow(bank = {}, index = null) {
                let idx = index !== null ? index : bankIndex++;
                let row = `
                <div class="bank-row border p-3 mb-3 rounded-3 bg-light position-relative">
                    ${idx > 0 ? `<button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-2 remove-bank-btn" title="Remove"><i class="fas fa-times"></i></button>` : ''}
                    <div class="row g-3">
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Account Holder Name <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][account_name]" class="form-control" value="${bank.account_name || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Bank A/c No. <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][account_no]" class="form-control" value="${bank.account_no || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Account Type <span class="text-danger">*</span></label>
                            <select class="form-select" name="banks[${idx}][account_type]" required>
                                <option value="">-- Select Type --</option>
                                <option value="saving" ${(bank.account_type || '').toLowerCase() === 'saving' ? 'selected' : ''}>Saving</option>
                                <option value="current" ${(bank.account_type || '').toLowerCase() === 'current' ? 'selected' : ''}>Current</option>
                                <option value="cc" ${(bank.account_type || '').toLowerCase() === 'cc' ? 'selected' : ''}>CC</option>
                                <option value="od" ${(bank.account_type || '').toLowerCase() === 'od' ? 'selected' : ''}>OD</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Bank Name <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][bank_name]" class="form-control" value="${bank.bank_name || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label">Branch Name <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][branch]" class="form-control" value="${bank.branch || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label">IFSC Code <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][ifsc_code]" class="form-control text-uppercase" value="${bank.ifsc_code || ''}" required></div>
                    </div>
                </div>`;
                $('#bank-container').append(row);
            }

            $('#addBankBtn').on('click', () => appendBankRow());
            $(document).on('click', '.remove-bank-btn', function() {
                $(this).closest('.bank-row').remove();
            });

            function clearFormValidationErrors() {
                $('#memberForm .field-error-msg').text('');
                $('#memberForm .is-invalid').removeClass('is-invalid');
                $('#memberForm .select2-selection').css('border-color', '');
            }

            function populateAddressFromString(commStr, corrStr) {
                $('#comm_ward_no, #comm_mohalla, #comm_panchayat, #comm_po, #comm_ps, #comm_block, #comm_district, #comm_state, #comm_pincode, #comm_landmark, #corr_ward_no, #corr_mohalla, #corr_panchayat, #corr_po, #corr_ps, #corr_block, #corr_district, #corr_state, #corr_pincode, #corr_landmark')
                    .val('');
                $('#same_as_comm').prop('checked', false);

                const mapPairs = (str, prefix) => {
                    if (!str) return;
                    str.split(',').forEach(part => {
                        let sp = part.split(':-');
                        if (sp.length >= 2) {
                            let lbl = sp[0].trim().toLowerCase(),
                                val = sp.slice(1).join(':-').trim();
                            if (val === 'N/A') val = '';
                            if (['ward no', 'ward no/house', 'ward no/house no', 'ward no/house no.']
                                .includes(lbl)) $(`#${prefix}_ward_no`).val(val);
                            else if (lbl === 'mohalla/village') $(`#${prefix}_mohalla`).val(val);
                            else if (['panchayat', 'panchayat/circle'].includes(lbl)) $(
                                `#${prefix}_panchayat`).val(val);
                            else if (['post office', 'p.o'].includes(lbl)) $(`#${prefix}_po`).val(val);
                            else if (['police station', 'p.s.'].includes(lbl)) $(`#${prefix}_ps`).val(
                                val);
                            else if (['block/circle', 'block'].includes(lbl)) $(`#${prefix}_block`).val(
                                val);
                            else if (lbl === 'district') $(`#${prefix}_district`).val(val);
                            else if (lbl === 'state') $(`#${prefix}_state`).val(val);
                            else if (lbl === 'pincode') $(`#${prefix}_pincode`).val(val);
                            else if (lbl === 'landmark') $(`#${prefix}_landmark`).val(val);
                        }
                    });
                };
                mapPairs(commStr, 'comm');
                mapPairs(corrStr, 'corr');
                if (commStr && corrStr && commStr === corrStr) $('#same_as_comm').prop('checked', true);
            }

            function populateNomineeAddressJson(rawJson) {
                NOM_ADDR_KEYS.forEach(([k]) => $(`#nom_comm_${k}, #nom_corr_${k}`).val(''));
                $('#nom_same_as_comm').prop('checked', false);
                if (!rawJson) return;
                let parsed = typeof rawJson === 'string' ? JSON.parse(rawJson) : rawJson;
                if (!parsed || typeof parsed !== 'object') return;
                const comm = parsed.communication_address || {},
                    corr = parsed.correspondence_address || {};
                const pick = (obj, keys) => {
                    for (let k of keys)
                        if (obj[k] && obj[k] !== 'N/A') return obj[k];
                    return '';
                };
                const keyMap = {
                    ward_no: ['Ward No/House No', 'Ward No/House No.', 'Ward No', 'ward_no'],
                    mohalla: ['Mohalla/Village', 'mohalla_village'],
                    panchayat: ['Panchayat', 'panchayat', 'Panchayat/Circle', 'panchayat_circle'],
                    po: ['Post Office', 'P.O', 'po'],
                    ps: ['Police Station', 'P.S.', 'ps'],
                    block: ['Block/Circle', 'Block', 'block'],
                    district: ['District', 'district'],
                    state: ['State', 'state'],
                    pincode: ['Pincode', 'pincode'],
                    landmark: ['Landmark', 'landmark']
                };
                Object.keys(keyMap).forEach(k => {
                    let cv = pick(comm, keyMap[k]),
                        rv = pick(corr, keyMap[k]);
                    if (cv) $(`#nom_comm_${k}`).val(cv);
                    if (rv) $(`#nom_corr_${k}`).val(rv);
                });
                if (JSON.stringify(comm) === JSON.stringify(corr) && Object.values(comm).some(v => v && v !==
                        'N/A')) {
                    $('#nom_same_as_comm').prop('checked', true);
                }
            }

            window.openModal = function(type, id = null) {
                mode = type;
                $('#memberForm')[0].reset();
                clearFormValidationErrors();
                $('#edit_id').val('');
                $('#f_is_transfer').val('0');
                $('#f_transfer_old_id, #f_transfer_source_type').val('');
                $('#f_company, #f_branch, #f_department, #f_sponsor_id').empty().trigger('change');
                $('#f_sponsor_name').prop('readonly', true).addClass('bg-light').val('');
                $('#modalTitle').html(type === 'add' ?
                    '<i class="fas fa-user-plus me-2 text-primary"></i> Register Member' :
                    '<i class="fas fa-edit me-2 text-primary"></i> Edit Member');
                $('.file-preview-wrapper').hide().find('.preview-content').empty();
                $('#memberForm input[name^="existing_docs["]').remove();
                window.isEditLoading = false;

                                if (type === 'add') {
                    $('.password-edit-div, #employment_status_section').hide();
                    $('.password-gen-div').show();
                    $('#bank-container').empty();
                    bankIndex = 0;
                    appendBankRow();
                    resetMemberHealthInsuranceForm();
                    $('#nom_same_as_mem').prop('checked', false);
                    NOM_ADDR_KEYS.forEach(([k]) => $(`#nom_comm_${k}`).prop('readonly', false).removeClass('bg-light'));
                    applyRoleUI();
                }
 else {
                    $('.password-edit-div, #employment_status_section').show();
                    $('.password-gen-div, #manual_series_div').hide();

                    $.ajax({
                        url: `/api/v1/members/${id}`,
                        type: 'GET',
                        headers: ajaxHeaders,
                        success: function(res) {
                            window.isEditLoading = true;
                            let d = res.data;
                            $('#edit_id').val(d.id);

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
                                $('#f_sponsor_name').val(d.sponsor_name || '');
                            }
                            loadDesignationsBySponsor(d.sponsor_id || null, d.department_id || null,
                                d.designation || null, d.member_id || null);

                            $('#bank-container').empty();
                            bankIndex = 0;
                            if (d.banks && d.banks.length > 0) d.banks.forEach((b, i) => {
                                appendBankRow(b, i);
                                bankIndex = i + 1;
                            });
                            else appendBankRow();

                            Object.keys(d).forEach(key => {
                                let input = $(`#memberForm [name="${key}"]`);
                                if (!input.length) return;
                                if (input.attr('type') === 'file' && d[key] && typeof d[
                                        key] === 'string') {
                                    let wrapper = input.nextAll('.file-preview-wrapper')
                                        .first();
                                    let fileUrl = d[key].startsWith('http') ? d[key] : '/' +
                                        d[key];
                                    let ext = d[key].split('.').pop().toLowerCase();
                                    wrapper.find('.preview-content').html(['jpg', 'jpeg',
                                            'png', 'webp', 'bmp', 'gif'
                                        ].includes(ext) ?
                                        `<a href="${fileUrl}" target="_blank"><img src="${fileUrl}" style="max-height:80px; border-radius:6px;"></a>` :
                                        `<a href="${fileUrl}" target="_blank" class="p-2 small fw-bold text-primary text-decoration-none"><i class="fas fa-file-pdf me-1 text-danger"></i>View File</a>`
                                    );
                                    wrapper.slideDown();
                                } else if (input.attr('type') !== 'radio' && input.attr(
                                        'type') !== 'file' && typeof d[key] !== 'object' &&
                                    d[key] !== null && !input.hasClass('select2-ajax')) {
                                    input.val(d[key]);
                                }
                            });

                                                        populateAddressFromString(d.communication_address || '', d
                                .correspondence_address || '');
                            populateNomineeAddressJson(d.nominee_address_json);
                            populateMemberHealthInsuranceForm(d.health_insurance || d.healthInsurance || null);
                            $('#nom_same_as_mem').prop('checked', false);
                            NOM_ADDR_KEYS.forEach(([k]) => $(`#nom_comm_${k}`).prop('readonly', false).removeClass('bg-light'));

                            if (d.gender) $(`input[name="gender"][value="${d.gender}"]`).prop(
                                'checked', true);
                            if (d.marital_status) $(
                                    `input[name="marital_status"][value="${d.marital_status}"]`)
                                .prop('checked', true).trigger('change');

                            applyRoleUI();
                            clearFormValidationErrors();
                            setTimeout(() => {
                                window.isEditLoading = false;
                                updateStepperButtons();
                                validateFinalSubmitState(false);
                            }, 600);
                        }
                    });
                }

                $('#memberModal .nav-tabs button:first').tab('show');
                updateStepperButtons();
                $('#memberModal').modal('show');
            };

            $(document).on('click', '.edit-btn', function() {
                openModal('edit', $(this).data('id'));
            });

            // 11. Stepper & Tab Locking
            function isTabValidSilent(tabSelector) {
                let valid = true,
                    checkedRadios = {};
                $(`${tabSelector} .req-field, ${tabSelector} [required]`).each(function() {
                    let el = $(this);
                    if (el.is(':hidden') && !el.hasClass('select2-hidden-accessible')) return;
                    let name = el.attr('name') || '',
                        ok = false;
                    if (el.attr('type') === 'radio') {
                        if (checkedRadios[name]) return;
                        checkedRadios[name] = true;
                        ok = $(`${tabSelector} [name="${name}"]:checked`).length > 0;
                    } else if (el.attr('type') === 'file') {
                        ok = (this.files && this.files.length > 0) || Boolean($(`#existing_doc_${name}`)
                            .val()) || el.nextAll('.file-preview-wrapper').first().is(':visible');
                    } else {
                        ok = (el.val() || '').toString().trim() !== '';
                    }
                    if (!ok) {
                        valid = false;
                        return false;
                    }
                });
                return valid;
            }

            function validateTabFields(tabSelector) {
                let isValid = true,
                    firstInvalidEl = null,
                    checkedRadios = {};
                $(`${tabSelector} .field-error-msg`).text('');
                $(`${tabSelector} .is-invalid`).removeClass('is-invalid');
                $(`${tabSelector} .select2-selection`).css('border-color', '');

                $(`${tabSelector} .req-field, ${tabSelector} [required]`).each(function() {
                    let el = $(this);
                    if (el.is(':hidden') && !el.hasClass('select2-hidden-accessible')) return;
                    let name = el.attr('name') || '';
                    let label = el.data('label') || el.closest('[class*="col-"]').find('label').first()
                        .text().replace('*', '').trim() || 'Field';
                    let ok = false;
                    if (el.attr('type') === 'radio') {
                        if (checkedRadios[name]) return;
                        checkedRadios[name] = true;
                        ok = $(`${tabSelector} [name="${name}"]:checked`).length > 0;
                    } else if (el.attr('type') === 'file') {
                        ok = (this.files && this.files.length > 0) || Boolean($(`#existing_doc_${name}`)
                            .val()) || el.nextAll('.file-preview-wrapper').first().is(':visible');
                    } else {
                        ok = (el.val() || '').toString().trim() !== '';
                    }
                    if (!ok) {
                        isValid = false;
                        if (!firstInvalidEl) firstInvalidEl = el;
                        el.addClass('is-invalid');
                        if (el.hasClass('select2-hidden-accessible')) el.next('.select2-container').find(
                            '.select2-selection').css('border-color', '#dc3545');
                        let span = $(`${tabSelector} .field-error-msg[data-for="${name}"]`);
                        if (span.length) span.text(`${label} is required.`);
                    }
                });
                if (!isValid && firstInvalidEl) firstInvalidEl[0].scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
                return isValid;
            }

            function validateFinalSubmitState(showErrors = false) {
                let allFilled = TAB_ORDER.every(sel => isTabValidSilent(sel));
                if (showErrors && !allFilled) TAB_ORDER.forEach(sel => validateTabFields(sel));
                $('#finalSubmitBtn').prop('disabled', !allFilled);
                return allFilled;
            }

            function updateStepperButtons() {
                let activePane = '#' + $('#memberModal .tab-pane.active').attr('id');
                let idx = TAB_ORDER.indexOf(activePane);
                $('#prevTabBtn').toggle(idx > 0);
                $('#saveNextTabBtn').toggle(idx < TAB_ORDER.length - 1);
                validateFinalSubmitState(false);
            }

            $('#memberModal button[data-bs-toggle="tab"]').on('show.bs.tab', function(e) {
                if (window.isEditLoading) return;
                let tIdx = TAB_ORDER.indexOf($(e.target).attr('data-bs-target'));
                let cIdx = TAB_ORDER.indexOf('#' + $('#memberModal .tab-pane.active').attr('id'));
                if (tIdx <= cIdx) return;
                for (let i = 0; i < tIdx; i++) {
                    if (!isTabValidSilent(TAB_ORDER[i])) {
                        e.preventDefault();
                        validateTabFields(TAB_ORDER[i]);
                        return;
                    }
                }
            }).on('shown.bs.tab', updateStepperButtons);

            $('#prevTabBtn').on('click', function() {
                let idx = TAB_ORDER.indexOf('#' + $('#memberModal .tab-pane.active').attr('id'));
                if (idx > 0) $(`#memberModal button[data-bs-target="${TAB_ORDER[idx - 1]}"]`).tab('show');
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
                    url,
                    type: 'POST',
                    headers: ajaxHeaders,
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: res => {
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
                            Swal.fire('Success', res.message || 'Member saved!', 'success');
                            $('#memberModal').modal('hide');
                        }
                    },
                    error: err => {
                        btn.prop('disabled', false).html(oldHtml);
                        applyRoleUI();
                        Swal.fire('Error', err.responseJSON?.message || 'Validation failed.', 'error');
                    }
                });
            }

            $('#saveNextTabBtn').on('click', function() {
                let activePane = '#' + $('#memberModal .tab-pane.active').attr('id');
                if (!validateTabFields(activePane)) return;
                let idx = TAB_ORDER.indexOf(activePane);
                saveMemberForm(true, idx < TAB_ORDER.length - 1 ? TAB_ORDER[idx + 1] : null);
            });

            $('#memberForm').on('submit', function(e) {
                e.preventDefault();
                if (!validateFinalSubmitState(true)) return;
                saveMemberForm(false, null);
            });

            // 12. Auto-Debounce Aadhar Check, Password, Marital, Address Sync, File Previews
            function generatePassword() {
                let fn = ($('#f_name').val() || '').trim(),
                    aad = ($('#f_aadhar').val() || '').replace(/\D/g, '');
                if (!fn || aad.length < 4) {
                    $('#mem_pass_gen').val('');
                    return;
                }
                let part = fn.split(' ')[0].substring(0, 3).toLowerCase();
                $('#mem_pass_gen').val(part.charAt(0).toUpperCase() + part.slice(1) + '@' + aad.slice(-4));
            }
            $('#f_name, #f_aadhar').on('keyup change', generatePassword);

            $('#f_aadhar').on('input', function() {
                clearTimeout(aadharDebounceTimer);
                let v = $(this).val().replace(/\D/g, '').slice(0, 12);
                $(this).val(v);
                if (v.length < 12) {
                    lastCheckedAadhar = '';
                    return;
                }
                if (mode !== 'add' || v === lastCheckedAadhar) return;
                aadharDebounceTimer = setTimeout(() => {
                    lastCheckedAadhar = v;
                    $.ajax({
                        url: '/api/v1/members/check-aadhar',
                        type: 'GET',
                        headers: ajaxHeaders,
                        data: {
                            aadhar: v
                        },
                        success: res => {
                            if (res.status === 'success' && res.data) {
                                let d = res.data;
                                Swal.fire({
                                        title: 'Record Exists!',
                                        text: `Aadhar found for ${d.member_name || 'User'}. Autofill details?`,
                                        icon: 'info',
                                        showCancelButton: true,
                                        confirmButtonText: 'Yes, Autofill'
                                    })
                                    .then(r => {
                                        if (!r.isConfirmed) return;
                                        $('#f_is_transfer').val('1');
                                        $('#f_transfer_old_id').val(d.id || '');
                                        $('#f_transfer_source_type').val(res
                                            .source_type || 'member');
                                        if (d.member_name) $('#f_name').val(d
                                            .member_name);
                                        if (d.father_name) $('#f_father_name').val(d
                                            .father_name);
                                        if (d.mobile) $('#f_mobile').val(d.mobile);
                                        if (d.alternate_mobile) $('#f_alt').val(d
                                            .alternate_mobile);
                                        if (d.email) $('#f_email').val(d.email);
                                        if (d.pan_number) $('#f_pan').val(d
                                            .pan_number);
                                        if (d.dob) $('#f_dob').val(d.dob);
                                        if (d.doj) $('#f_doj').val(d.doj);
                                        if (d.gender) $(
                                            `input[name="gender"][value="${d.gender}"]`
                                        ).prop('checked', true);
                                        if (d.marital_status) $(
                                            `input[name="marital_status"][value="${d.marital_status}"]`
                                        ).prop('checked', true).trigger(
                                            'change');
                                                                                populateAddressFromString(d
                                            .communication_address || '', d
                                            .correspondence_address || '');
                                        populateNomineeAddressJson(d
                                            .nominee_address_json);
                                        populateMemberHealthInsuranceForm(d.health_insurance || d.healthInsurance || null);

                                        if (d.banks && d.banks.length) {
                                            $('#bank-container').empty();
                                            bankIndex = 0;
                                            d.banks.forEach((b, i) => {
                                                appendBankRow(b, i);
                                                bankIndex = i + 1;
                                            });
                                        }
                                        generatePassword();
                                        validateFinalSubmitState(false);
                                    });
                            }
                        }
                    });
                }, 400);
            });

            $(document).on('change', 'input[name="marital_status"]', function() {
                if ($('#ms_m').is(':checked')) $('#doa_container, #spouse_name_container').slideDown(150);
                else {
                    $('#doa_container, #spouse_name_container').slideUp(150);
                    $('#f_doa, #f_spouse_name').val('');
                }
            });

            $('#same_as_comm').on('change', function() {
                const keys = ['ward_no', 'mohalla', 'panchayat', 'po', 'ps', 'block', 'district', 'state',
                    'pincode', 'landmark'
                ];
                keys.forEach(k => $(`#corr_${k}`).val($(this).is(':checked') ? $(`#comm_${k}`).val() : '')
                    .trigger('change'));
            });
            $(document).on('keyup change',
                '#comm_ward_no, #comm_mohalla, #comm_panchayat, #comm_po, #comm_ps, #comm_block, #comm_district, #comm_state, #comm_pincode, #comm_landmark',
                function() {
                    if ($('#same_as_comm').is(':checked')) $('#' + $(this).attr('id').replace('comm_', 'corr_'))
                        .val($(this).val());
                });

            $('#nom_same_as_comm').on('change', function() {
                NOM_ADDR_KEYS.forEach(([k]) => $(`#nom_corr_${k}`).val($(this).is(':checked') ? $(
                    `#nom_comm_${k}`).val() : '').trigger('change'));
            });

                        // Insurance Company Select2 (Blank par koi suggestion nahi; typing par grouped suggestions + new entry)
            $('#insurance_company').select2({
                dropdownParent: $('#memberModal'),
                width: '100%',
                placeholder: 'Type insurance company name...',
                allowClear: true,
                tags: true,
                minimumInputLength: 1,
                language: {
                    inputTooShort: () => 'Type company name to see suggestions or add new'
                },
                ajax: {
                    url: '/api/v1/member-health-insurance/companies',
                    dataType: 'json',
                    delay: 250,
                    headers: ajaxHeaders,
                    data: params => ({ q: (params.term || '').trim() }),
                    processResults: res => ({
                        results: (res.data || []).map(name => ({ id: name, text: name }))
                    })
                }
            });

            // Auto-calculate Premium Due Date (still editable)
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

            // Nominee Communication Address -> Same as Member Communication Address
            function syncNomCommFromMember() {
                NOM_ADDR_KEYS.forEach(([k]) => {
                    let val = $(`#comm_${k}`).val();
                    $(`#nom_comm_${k}`).val(val);
                    if ($('#nom_same_as_comm').is(':checked')) {
                        $(`#nom_corr_${k}`).val(val);
                    }
                });
            }

            $('#nom_same_as_mem').on('change', function() {
                if ($(this).is(':checked')) {
                    syncNomCommFromMember();
                    NOM_ADDR_KEYS.forEach(([k]) => $(`#nom_comm_${k}`).prop('readonly', true).addClass('bg-light'));
                } else {
                    NOM_ADDR_KEYS.forEach(([k]) => $(`#nom_comm_${k}`).prop('readonly', false).removeClass('bg-light').val(''));
                    if ($('#nom_same_as_comm').is(':checked')) {
                        NOM_ADDR_KEYS.forEach(([k]) => $(`#nom_corr_${k}`).val(''));
                    }
                }
            });

            $(document).on('keyup change',
                '#comm_ward_no, #comm_mohalla, #comm_panchayat, #comm_po, #comm_ps, #comm_block, #comm_district, #comm_state, #comm_pincode, #comm_landmark',
                function() {
                    if ($('#nom_same_as_mem').is(':checked')) {
                        syncNomCommFromMember();
                    }
                });


            $(document).on('keyup change', NOM_ADDR_KEYS.map(([k]) => `#nom_comm_${k}`).join(', '), function() {
                if ($('#nom_same_as_comm').is(':checked')) NOM_ADDR_KEYS.forEach(([k]) => $(
                    `#nom_corr_${k}`).val($(`#nom_comm_${k}`).val()));
            });

            $('input[type="file"]').each(function() {
                $(this).after(
                    '<div class="file-preview-wrapper"><button type="button" class="btn btn-danger remove-preview-btn"><i class="fas fa-times"></i></button><div class="preview-content text-center"></div></div>'
                );
            });
            $(document).on('change', 'input[type="file"]', function() {
                let file = this.files[0],
                    wrapper = $(this).nextAll('.file-preview-wrapper').first(),
                    content = wrapper.find('.preview-content');
                if (file) {
                    if (file.type.startsWith('image/')) {
                        let r = new FileReader();
                        r.onload = e => {
                            content.html(
                                `<img src="${e.target.result}" style="max-height:80px; border-radius:6px;">`
                            );
                            wrapper.slideDown();
                        };
                        r.readAsDataURL(file);
                    } else {
                        content.html(
                            `<div class="p-2 small fw-bold text-dark"><i class="fas fa-file-alt text-primary me-1"></i>${file.name}</div>`
                        );
                        wrapper.slideDown();
                    }
                }
            });
            $(document).on('click', '.remove-preview-btn', function() {
                $(this).closest('.file-preview-wrapper').prevAll('input[type="file"]').first().val('');
                $(this).closest('.file-preview-wrapper').slideUp();
            });

            $(document).on('input change', '#memberForm input, #memberForm select', function() {
                $(this).removeClass('is-invalid');
                if ($(this).hasClass('select2-hidden-accessible')) $(this).next('.select2-container').find(
                    '.select2-selection').css('border-color', '');
                let n = $(this).attr('name');
                if (n) $(`#memberForm .field-error-msg[data-for="${n}"]`).text('');
                validateFinalSubmitState(false);
            });
        });
    </script>
@endpush
