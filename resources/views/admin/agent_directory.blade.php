@extends('layout.app')

@php
    $view_type = $view_type ?? 'daily';
    $prefix = $view_type === 'directory' ? 'agent_dir_' : 'agent_';
@endphp

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />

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
                {{ $view_type === 'directory' ? 'Agent Directory (All Time)' : 'Agent Details (Today)' }}
            </h4>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-success px-3 py-2 shadow-sm secured-item"
                    data-permission="{{ $prefix }}export" id="btnExportAgents">
                    <i class="fas fa-file-excel me-1"></i> Export
                </button>
                <button type="button" class="btn btn-secondary px-3 py-2 shadow-sm secured-item"
                    data-permission="{{ $prefix }}print" id="btnPrintAgents">
                    <i class="fas fa-print me-1"></i> Print
                </button>
                <button type="button" class="btn text-white px-3 py-2 shadow-sm secured-item"
                    data-permission="{{ $prefix }}add_direct" style="background-color: var(--brand-primary);"
                    onclick="openModal('add')">
                    <i class="fas fa-plus me-1"></i> Register Agent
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
                        <button type="button" id="resetFiltersBtn"
                            class="btn btn-outline-secondary btn-sm w-100 shadow-sm">
                            <i class="fas fa-undo me-1"></i> Reset
                        </button>
                    </div>
                </div>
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
                                <th>Deleted By</th>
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

    <!-- Floating Bulk Action Bar (Mobile: Icons Only) -->
    <div id="floatingBulkAction"
        class="position-fixed bottom-0 start-50 translate-middle-x mb-4 shadow-lg rounded-pill px-3 px-md-4 py-2 py-md-3 bg-white d-none"
        style="z-index: 1050; border: 1px solid var(--border-color); width: auto; max-width: 95vw;">
        <div class="d-flex align-items-center justify-content-between gap-2 gap-md-3">
            <span class="fw-bold text-dark small"><span id="selectedCount" class="text-primary fs-6">0</span> <span
                    class="d-none d-md-inline">Selected</span></span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-2 px-md-3 rounded-pill"
                    id="selectAllDbBtn" title="Select All (Database)">
                    <i class="fas fa-check-double"></i><span class="d-none d-md-inline ms-1">Select All (Database)</span>
                </button>
                <button type="button" class="btn btn-sm btn-danger fw-bold px-2 px-md-3 rounded-pill secured-item"
                    data-permission="{{ $prefix }}delete" id="bulkDeleteBtn" title="Delete Selected">
                    <i class="fas fa-trash-alt"></i><span class="d-none d-md-inline ms-1">Delete Selected</span>
                </button>
                <button type="button" class="btn btn-sm btn-dark fw-bold px-2 px-md-3 rounded-pill d-none"
                    id="bulkPermanentDeleteBtn" title="Delete Permanently">
                    <i class="fas fa-skull-crossbones"></i><span class="d-none d-md-inline ms-1">Delete Permanently</span>
                </button>
            </div>
            <button type="button" class="btn-close ms-1" id="closeFloatingBar"></button>
        </div>
    </div>

    <!-- MODERN VIEW MODAL -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header text-white border-bottom-0 rounded-top-4"
                    style="background: linear-gradient(135deg, #1e3a8a, #3b82f6);">
                    <h5 class="modal-title fw-bold"><i class="fas fa-id-badge me-2"></i> Agent Profile Overview</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" style="background-color: #f8fafc;">

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="card h-100 border-0 shadow-sm rounded-3 border-start border-4 border-primary">
                                <div class="card-body p-3">
                                    <h6 class="fw-bold text-primary mb-3"><i class="fas fa-key me-1"></i> Login
                                        Credentials</h6>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted small fw-semibold">Agent ID</span>
                                        <span id="v_agent_id" class="fw-bold text-dark"></span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted small fw-semibold">Password</span>
                                        <span id="v_password" class="fw-bold text-danger"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card h-100 border-0 shadow-sm rounded-3 border-start border-4 border-info">
                                <div class="card-body p-3">
                                    <h6 class="fw-bold text-info mb-3"><i class="fas fa-building me-1"></i> Branch Details
                                    </h6>
                                    <div class="d-flex flex-column mb-2">
                                        <span class="text-muted small fw-semibold">Assigned Branch</span>
                                        <span id="v_branch" class="fw-bold text-dark" style="font-size:13px;"></span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="text-muted small fw-semibold">Status</span>
                                        <span id="v_status" class="badge bg-success"></span>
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
                                <div class="col-sm-6 col-md-4 mb-3">
                                    <label class="text-muted small fw-semibold mb-1">Full Name</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_name"></h6>
                                </div>
                                <div class="col-sm-6 col-md-4 mb-3">
                                    <label class="text-muted small fw-semibold mb-1">Mobile Number</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_mobile"></h6>
                                </div>
                                <div class="col-sm-6 col-md-4 mb-3">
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
                                    <label class="text-muted small fw-semibold mb-1">Joining Date</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_joining"></h6>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="fw-bold text-secondary mb-0"><i class="fas fa-user-shield me-2"></i>Nominee Basic
                                Info</h6>
                        </div>
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-sm-12 col-md-4 mb-3 mb-md-0">
                                    <label class="text-muted small fw-semibold mb-1">Nominee Name</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_nom_name"></h6>
                                </div>
                                <div class="col-sm-6 col-md-4 mb-3 mb-md-0">
                                    <label class="text-muted small fw-semibold mb-1">Relation</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_nom_rel"></h6>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <label class="text-muted small fw-semibold mb-1">Nominee Mobile</label>
                                    <h6 class="fw-bold text-dark mb-0" id="v_nom_mob"></h6>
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
                                <!-- Smart Identifier: 10-Digit Mobile OR 12-Digit Aadhar -->
                                <div class="bg-light border border-primary rounded p-3 mb-4" id="aadharSearchSection">
                                    <div class="row align-items-center">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-primary small mb-1">
                                                <i class="fas fa-fingerprint me-1"></i> Mobile No. (10 Digits) OR Aadhar
                                                No. (12 Digits) <span class="text-danger">*</span>
                                            </label>
                                            <input type="text" id="search_aadhar"
                                                class="form-control fw-bold shadow-sm"
                                                placeholder="Enter 10-digit Mobile or 12-digit Aadhar (Auto-checks)"
                                                maxlength="12" inputmode="numeric">
                                            <small class="text-muted">Jo upar daloge wo niche hide ho kar sahi column me
                                                save hoga.</small>
                                        </div>
                                        <div class="col-md-6 mt-2 mt-md-4" id="aadharMsg"></div>
                                    </div>
                                </div>

                                <div class="row g-3 mb-4 pb-3 border-bottom">
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Select Company <span
                                                class="text-danger">*</span></label>
                                        <select name="company_id" id="f_company"
                                            class="form-select select2-agent req-field" required>
                                            <option value="">-- Select Company --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Select Branch <span
                                                class="text-danger">*</span></label>
                                        <select name="branch_id" id="f_branch"
                                            class="form-select select2-agent req-field" required disabled>
                                            <option value="">-- Select Branch --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Select Phase</label>
                                        <select name="phase_id" id="f_phase" class="form-select select2-agent"
                                            disabled>
                                            <option value="">-- Select Phase --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Agent ID</label>
                                        <input type="text" name="agent_id" id="f_agent_id"
                                            class="form-control bg-light fw-bold text-primary"
                                            placeholder="Auto Generated" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Joining Date <span
                                                class="text-danger">*</span></label>
                                        <input type="date" name="joining_date" class="form-control req-field"
                                            id="f_joining" required>
                                    </div>
                                    <div class="col-md-4 password-div" style="display:none;">
                                        <label class="form-label text-secondary small">Password</label>
                                        <input type="text" name="password" class="form-control" id="f_password">
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Name in Full <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="full_name" class="form-control req-field"
                                            id="f_name" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Father's Name <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="father_name" class="form-control req-field"
                                            id="f_father" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Mother's Name</label>
                                        <input type="text" name="mother_name" class="form-control" id="f_mother">
                                    </div>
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
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Gender <span
                                                class="text-danger">*</span></label>
                                        <div class="d-flex mt-1">
                                            <div class="form-check me-3">
                                                <input class="form-check-input req-field" type="radio" name="gender"
                                                    value="Male" id="g_m" required>
                                                <label class="form-check-label" for="g_m">Male</label>
                                            </div>
                                            <div class="form-check me-3">
                                                <input class="form-check-input req-field" type="radio" name="gender"
                                                    value="Female" id="g_f" required>
                                                <label class="form-check-label" for="g_f">Female</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Marital Status <span
                                                class="text-danger">*</span></label>
                                        <div class="d-flex mt-1">
                                            <div class="form-check me-3">
                                                <input class="form-check-input req-field" type="radio"
                                                    name="marital_status" value="Married" id="ms_m" required>
                                                <label class="form-check-label" for="ms_m">Married</label>
                                            </div>
                                            <div class="form-check me-3">
                                                <input class="form-check-input req-field" type="radio"
                                                    name="marital_status" value="Unmarried" id="ms_u" required>
                                                <label class="form-check-label" for="ms_u">Unmarried</label>
                                            </div>
                                            <div class="form-check me-3">
                                                <input class="form-check-input req-field" type="radio"
                                                    name="marital_status" value="Other" id="ms_o" required>
                                                <label class="form-check-label" for="ms_o">Other</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 d-none" id="spouse_name_div">
                                        <label class="form-label text-secondary small">Spouse's Name</label>
                                        <input type="text" name="spouse_name" class="form-control" id="f_spouse">
                                    </div>
                                    <div class="col-md-4 d-none" id="anniversary_date_div">
                                        <label class="form-label text-secondary small">Anniversary Date</label>
                                        <input type="date" name="anniversary_date" class="form-control"
                                            id="f_doa">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Nationality</label>
                                        <input type="text" name="nationality" class="form-control" value="Indian"
                                            readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Date of Birth <span
                                                class="text-danger">*</span></label>
                                        <input type="date" name="dob" class="form-control req-field"
                                            id="f_dob" required>
                                    </div>
                                    <div class="col-md-4" id="wrap_f_mob">
                                        <label class="form-label text-secondary small">Contact No. <span
                                                class="text-info">(Optional if Aadhar given)</span></label>
                                        <input type="text" name="contact_no" class="form-control" id="f_mob"
                                            maxlength="10" inputmode="numeric">
                                    </div>
                                    <div class="col-md-4" id="wrap_f_aadhar">
                                        <label class="form-label text-secondary small">Aadhar Card No. <span
                                                class="text-info">(Optional if Mobile given)</span></label>
                                        <input type="text" name="aadhar_no" class="form-control" id="f_aadhar"
                                            maxlength="12" inputmode="numeric">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Alternate No.</label>
                                        <input type="text" name="alternate_no" class="form-control" id="f_alt"
                                            maxlength="10" inputmode="numeric">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Email ID</label>
                                        <input type="email" name="email" class="form-control" id="f_email">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">PAN No.</label>
                                        <input type="text" name="pan_no" class="form-control text-uppercase"
                                            id="f_pan" maxlength="10">
                                    </div>
                                    <!-- Communication Address Fields -->
                                    <div class="col-12 mt-3">
                                        <h6 class="text-primary fw-bold border-bottom pb-2 mb-0"><i
                                                class="fas fa-map-marker-alt me-1"></i> Communication Address <span
                                                class="text-danger">*</span></h6>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Ward No/House No.
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="comm_ward_no" class="form-control comm-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Mohalla/Village
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="comm_mohalla" class="form-control comm-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Panchayat <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_panchayat" class="form-control comm-field req-field" required>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Post Office (P.O)
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="comm_po" class="form-control comm-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Police Station
                                            (P.S) <span class="text-danger">*</span></label><input type="text"
                                            name="comm_ps" class="form-control comm-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Block/Circle
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="comm_block" class="form-control comm-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_district" class="form-control comm-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_state" class="form-control comm-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_pincode" class="form-control comm-field req-field" maxlength="6"
                                            required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_landmark" class="form-control comm-field req-field" required></div>

                                    <!-- Correspondence Address & Checkbox -->
                                    <div
                                        class="col-12 mt-4 d-flex justify-content-between align-items-center border-bottom pb-2 mb-0">
                                        <h6 class="text-info fw-bold mb-0"><i class="fas fa-map me-1"></i> Correspondence
                                            Address <span class="text-danger">*</span></h6>
                                        <div class="form-check">
                                            <input class="form-check-input shadow-sm border-secondary" type="checkbox"
                                                id="sameAsComm">
                                            <label class="form-check-label fw-bold text-dark small" for="sameAsComm">Same
                                                as Communication</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Ward No/House No.
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_ward_no" class="form-control corr-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Mohalla/Village
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_mohalla" class="form-control corr-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Panchayat <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_panchayat" class="form-control corr-field req-field" required>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Post Office (P.O)
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_po" class="form-control corr-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Police Station
                                            (P.S) <span class="text-danger">*</span></label><input type="text"
                                            name="corr_ps" class="form-control corr-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Block/Circle
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_block" class="form-control corr-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">District <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_district" class="form-control corr-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_state" class="form-control corr-field req-field" required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Pincode <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_pincode" class="form-control corr-field req-field" maxlength="6"
                                            required></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Landmark <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_landmark" class="form-control corr-field req-field" required></div>
                                </div>

                                <!-- 🔥 Status Section with ID and inline hide initially 🔥 -->
                                <div class="row g-3 mt-4 pt-3 border-top bg-light rounded p-2" id="status_section"
                                    style="display: none;">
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
                                        <input type="text" name="leaving_remarks" class="form-control"
                                            id="f_remarks">
                                    </div>
                                </div>
                            </div>

                            <!-- Tab Bank -->
                            <!-- Tab Bank (Multiple Banks Support) -->
                            <div class="tab-pane fade" id="tab-bank">
                                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                    <h6 class="text-primary fw-bold mb-0"><i class="fas fa-university me-1"></i> Bank
                                        Account Details <span class="text-danger">*</span></h6>
                                    <button type="button" class="btn btn-sm btn-outline-primary fw-bold"
                                        id="addBankRowBtn">
                                        <i class="fas fa-plus me-1"></i> Add Another Bank
                                    </button>
                                </div>
                                <div id="bank-container">
                                    <div class="bank-row border rounded p-3 mb-3 bg-light position-relative">
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label text-secondary small">Account Holder Name <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="banks[0][account_name]"
                                                    class="form-control req-field" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label text-secondary small">Bank A/c No. <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="banks[0][account_no]"
                                                    class="form-control req-field" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label text-secondary small">Account Type <span
                                                        class="text-danger">*</span></label>
                                                <select class="form-select req-field" name="banks[0][account_type]"
                                                    required>
                                                    <option value="">-- Select --</option>
                                                    <option value="saving">Saving</option>
                                                    <option value="current">Current</option>
                                                    <option value="cc">CC</option>
                                                    <option value="od">OD</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label text-secondary small">Bank Name <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="banks[0][bank_name]"
                                                    class="form-control req-field" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label text-secondary small">Branch Name <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="banks[0][branch]"
                                                    class="form-control req-field" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label text-secondary small">IFSC Code <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="banks[0][ifsc_code]"
                                                    class="form-control text-uppercase req-field" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>


                            <!-- Tab Nominee -->
                            <div class="tab-pane fade" id="tab-nominee">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Nominee Name</label>
                                        <input type="text" name="nominee_name" class="form-control " id="f_n_name">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Relation</label>
                                        <input type="text" name="nominee_relation" class="form-control"
                                            id="f_n_rel">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Father's Name</label>
                                        <input type="text" name="nominee_father_name" class="form-control "
                                            id="f_n_father">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Date of Birth</label>
                                        <input type="date" name="nominee_dob" class="form-control" id="f_n_dob">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Mobile No</label>
                                        <input type="text" name="nominee_mobile" class="form-control" id="f_n_mob"
                                            maxlength="10">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Alt. Mobile No</label>
                                        <input type="text" name="nominee_alternate_mobile" class="form-control"
                                            id="f_n_alt" maxlength="10">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Email Id</label>
                                        <input type="email" name="nominee_email" class="form-control" id="f_n_email">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label text-secondary small">Aadhar</label>
                                        <input type="text" name="nominee_aadhar" class="form-control" id="f_n_aadhar"
                                            maxlength="12">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label text-secondary small">PAN</label>
                                        <input type="text" name="nominee_pan" class="form-control text-uppercase"
                                            id="f_n_pan" maxlength="10">
                                    </div>

                                    <!-- Nominee Communication Address -->
                                    <div class="col-12 mt-3">
                                        <h6 class="text-primary fw-bold border-bottom pb-2 mb-0"><i
                                                class="fas fa-map-marker-alt me-1"></i> Nominee Communication Address</h6>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Ward No/House
                                            No.</label><input type="text" name="nom_comm_ward_no"
                                            class="form-control nom-comm-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Mohalla/Village</label><input
                                            type="text" name="nom_comm_mohalla" class="form-control nom-comm-field">
                                    </div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Panchayat</label><input type="text"
                                            name="nom_comm_panchayat" class="form-control nom-comm-field"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Post Office
                                            (P.O)</label><input type="text" name="nom_comm_po"
                                            class="form-control nom-comm-field"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Police Station
                                            (P.S)</label><input type="text" name="nom_comm_ps"
                                            class="form-control nom-comm-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Block/Circle</label><input
                                            type="text" name="nom_comm_block" class="form-control nom-comm-field">
                                    </div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">District</label><input type="text"
                                            name="nom_comm_district" class="form-control nom-comm-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">State</label><input type="text"
                                            name="nom_comm_state" class="form-control nom-comm-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Pincode</label><input type="text"
                                            name="nom_comm_pincode" class="form-control nom-comm-field " maxlength="6">
                                    </div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Landmark</label><input type="text"
                                            name="nom_comm_landmark" class="form-control nom-comm-field "></div>

                                    <!-- Nominee Correspondence Address -->
                                    <div
                                        class="col-12 mt-4 d-flex justify-content-between align-items-center border-bottom pb-2 mb-0">
                                        <h6 class="text-info fw-bold mb-0"><i class="fas fa-map me-1"></i> Nominee
                                            Correspondence Address </h6>
                                        <div class="form-check">
                                            <input class="form-check-input shadow-sm border-secondary" type="checkbox"
                                                id="nomSameAsComm">
                                            <label class="form-check-label fw-bold text-dark small"
                                                for="nomSameAsComm">Same as Communication</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Ward No/House
                                            No.</label><input type="text" name="nom_corr_ward_no"
                                            class="form-control nom-corr-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Mohalla/Village</label><input
                                            type="text" name="nom_corr_mohalla" class="form-control nom-corr-field">
                                    </div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Panchayat</label><input type="text"
                                            name="nom_corr_panchayat" class="form-control nom-corr-field"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Post Office
                                            (P.O)</label><input type="text" name="nom_corr_po"
                                            class="form-control nom-corr-field"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Police Station
                                            (P.S)</label><input type="text" name="nom_corr_ps"
                                            class="form-control nom-corr-field"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Block/Circle
                                        </label><input type="text" name="nom_corr_block"
                                            class="form-control nom-corr-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">District</label><input type="text"
                                            name="nom_corr_district" class="form-control nom-corr-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">State</label><input type="text"
                                            name="nom_corr_state" class="form-control nom-corr-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Pincode</label><input type="text"
                                            name="nom_corr_pincode" class="form-control nom-corr-field" maxlength="6">
                                    </div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Landmark</label><input type="text"
                                            name="nom_corr_landmark" class="form-control nom-corr-field"></div>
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
                                            class="form-control form-control-sm " accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Bank Passbook
                                            (.pdf) </label><input type="file" name="bank_passbook_pdf"
                                            class="form-control form-control-sm " accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Driving
                                            License (.pdf)</label><input type="file" name="driving_license_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Passport
                                            (.pdf)</label><input type="file" name="passport_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Passport Photo
                                            (Img) </label><input type="file" name="passport_photo"
                                            class="form-control form-control-sm " accept="image/*"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">10th
                                            Marksheet (.pdf)</label><input type="file" name="tenth_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">12th
                                            Marksheet (.pdf)</label><input type="file" name="twelfth_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Graduation
                                            Cert (.pdf)</label><input type="file" name="graduation_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PG
                                            Certificate (.pdf)</label><input type="file" name="pg_pdf"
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
                                            class="form-control form-control-sm " accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                            Driving License</label><input type="file" name="nom_driving_license_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                            Passport (.pdf)</label><input type="file" name="nom_passport_pdf"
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
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Grad
                                            Cert (.pdf)</label><input type="file" name="nom_graduation_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee PG
                                            Cert (.pdf)</label><input type="file" name="nom_pg_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Other
                                            Docs</label><input type="file" name="nom_other_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer bg-light border-top-0 d-flex justify-content-between align-items-center">
                            <div>
                                <button type="button" class="btn btn-secondary px-4"
                                    data-bs-dismiss="modal">Cancel</button>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-secondary px-4 d-none" id="agentPrevBtn">
                                    <i class="fas fa-arrow-left me-1"></i> Previous
                                </button>
                                <button type="button" class="btn btn-primary px-4 fw-bold shadow-sm"
                                    id="agentSaveNextBtn">
                                    Save &amp; Next <i class="fas fa-arrow-right ms-1"></i>
                                </button>
                                <button type="submit" class="btn text-white px-5 shadow-sm fw-medium d-none"
                                    style="background-color: var(--brand-primary);" id="saveBtn">Save Agent
                                    Details</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Change Confirmation Modal -->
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
                            data-status="pending">
                            1. Pending
                        </button>
                        <button type="button" class="btn btn-secondary fw-bold px-3 status-choice-btn"
                            data-status="inactive">
                            2. Inactive
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Agent Aadhar Autofill Confirmation Modal -->
    <div class="modal fade" id="agentAadharAutofillModal" data-bs-backdrop="static" tabindex="-1"
        style="z-index: 1075;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-user-check me-1"></i> Existing Agent Found
                    </h6>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1 text-muted small">A previous agent record was found for:</p>
                    <h5 class="fw-bold text-dark mb-1" id="autofillAgentName"></h5>
                    <span class="badge bg-light text-primary border mb-3" id="autofillAgentCode"></span>
                    <p class="mb-0 small">Do you want to autofill all details into this form?</p>
                </div>
                <div class="modal-footer border-top-0 justify-content-center pb-3">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary px-4 fw-bold" id="confirmAgentAutofillBtn">Yes,
                        Autofill</button>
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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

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
            const ADDRESS_KEY_MAP = {
                'Ward No/House No.': 'ward_no',
                'Ward No': 'ward_no',
                'Mohalla/Village': 'mohalla',
                'Panchayat': 'panchayat',
                'Panchayat/Circle': 'panchayat',
                'Post Office (P.O)': 'po',
                'P.O': 'po',
                'Police Station (P.S)': 'ps',
                'P.S.': 'ps',
                'Block/Circle': 'block',
                'Block': 'block',
                'District': 'district',
                'State': 'state',
                'Pincode': 'pincode',
                'Landmark': 'landmark'
            };

            let globalContext = null;
            let hasAgentAdminPower = false;
            let canToggleStatus = false;
            let canAppr = false;
            let canRej = false;
            let activeToggleSwitch = null;
            $.get({
                url: '/api/v1/context',
                headers: {
                    'Authorization': 'Bearer ' + apiToken
                },
                success: function(res) {
                    globalContext = res;
                    let privMods = res.privileged_modules || [];
                    hasAgentAdminPower = Boolean(
                        res.is_god || ['ceo', 'director', 'admin', 'developer', 'delegated_admin',
                            'scoped_admin'
                        ].includes(res.role_level) ||
                        privMods.includes('*') || privMods.includes('agent') || privMods.includes(
                            'agents') || privMods.includes('agent_dir')
                    );
                    let perms = res.permissions || [];
                    canAppr = Boolean(hasAgentAdminPower || perms.includes('{{ $prefix }}appr'));
                    canRej = Boolean(hasAgentAdminPower || perms.includes('{{ $prefix }}rej'));
                    canToggleStatus = Boolean(
                        hasAgentAdminPower ||
                        canAppr ||
                        canRej ||
                        perms.includes('{{ $prefix }}add_direct')
                    );
                    if (typeof table !== 'undefined' && table) {
                        table.column(6).visible(hasAgentAdminPower); // Deleted By column
                        table.ajax.reload(null, false);
                    }
                }
            });

            // ==========================================
            // 1. SELECT2 CASCADING: COMPANY -> BRANCH -> PHASE + LIVE AGENT ID
            // ==========================================
            $('.select2-agent').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('#agentModal'),
                width: '100%',
                minimumInputLength: 0
            });

            function fetchLiveAgentId() {
                if (mode === 'edit') return;
                let compId = $('#f_company').val();
                let branchId = $('#f_branch').val();
                if (!compId) {
                    $('#f_agent_id').val('Auto Generated');
                    return;
                }
                $.get({
                    url: '/api/v1/agents/next-id',
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    data: {
                        company_id: compId,
                        branch_id: branchId || ''
                    },
                    success: function(res) {
                        $('#f_agent_id').val(res.next_id || 'Auto Generated');
                    }
                });
            }

            function loadFormCompanies(selectedCompId = null, callback = null) {
                $.get({
                    url: '/api/v1/companies/search-dynamic?q=',
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    success: function(res) {
                        let opts = '<option value="">-- Select Company --</option>';
                        (res.data || []).forEach(c => {
                            opts += `<option value="${c.id}">${c.company_name}</option>`;
                        });
                        $('#f_company').html(opts);
                        if (selectedCompId) {
                            $('#f_company').val(selectedCompId).trigger('change.select2');
                        }
                        if (typeof callback === 'function') callback();
                    }
                });
            }

            function loadFormBranches(compId, selectedBranchVal = null, callback = null) {
                let $br = $('#f_branch');
                if (!compId) {
                    $br.html('<option value="">-- Select Branch --</option>').prop('disabled', true).trigger(
                        'change.select2');
                    $('#f_phase').html('<option value="">-- Select Phase --</option>').prop('disabled', true)
                        .trigger('change.select2');
                    return;
                }
                $br.prop('disabled', false).html('<option value="">Loading...</option>');
                $.get({
                    url: `/api/v1/branches/search-dynamic?q=&company_id=${compId}`,
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    success: function(res) {
                        let opts = '<option value="">-- Select Branch --</option>';
                        opts += `<option value="HO_${compId}">Head Office</option>`;
                        (res.data || []).forEach(b => {
                            opts += `<option value="${b.id}">${b.branch_name}</option>`;
                        });
                        $br.html(opts);
                        if (selectedBranchVal !== null && selectedBranchVal !== undefined) {
                            $br.val(selectedBranchVal).trigger('change.select2');
                        }
                        if (typeof callback === 'function') callback();
                    }
                });
            }

            function loadFormPhases(compId, branchVal, selectedPhaseId = null) {
                let $ph = $('#f_phase');
                if (!compId || !branchVal) {
                    $ph.html('<option value="">-- Select Phase --</option>').prop('disabled', true).trigger(
                        'change.select2');
                    return;
                }
                $ph.prop('disabled', false).html('<option value="">Loading...</option>');
                $.get({
                    url: '/api/v1/agents/phases-by-branch',
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    data: {
                        company_id: compId,
                        branch_id: branchVal
                    },
                    success: function(res) {
                        let opts = '<option value="">-- Select Phase --</option>';
                        (res.data || []).forEach(p => {
                            opts += `<option value="${p.id}">${p.phase_name}</option>`;
                        });
                        $ph.html(opts);
                        if (selectedPhaseId) {
                            $ph.val(selectedPhaseId).trigger('change.select2');
                        }
                    }
                });
            }

            $('#f_company').on('change', function() {
                if (window.isAgentEditLoading) return;
                let compId = $(this).val();
                $('#f_phase').html('<option value="">-- Select Phase --</option>').prop('disabled', true)
                    .trigger('change.select2');
                loadFormBranches(compId);
                fetchLiveAgentId();
                updateAgentTabLockUI();
            });

            $('#f_branch').on('change', function() {
                if (window.isAgentEditLoading) return;
                let compId = $('#f_company').val();
                let branchVal = $(this).val();
                loadFormPhases(compId, branchVal);
                fetchLiveAgentId();
                updateAgentTabLockUI();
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
                    data: function(d) {
                        d.page_type = '{{ $view_type }}';
                        d.company_id = $('#filter_company_id').val() || '';
                        d.branch_id = $('#filter_branch_id').val() || '';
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
                        render: (d, t, row) => {
                            if (row.deleted_at) return `<span class="badge bg-dark">Deleted</span>`;
                            if (d === 'draft') {
                                return `<span class="badge bg-info text-dark"><i class="fas fa-pencil-alt me-1"></i>Draft</span>`;
                            }
                            let isActive = (d === 'active');
                            let isPending = (d === 'pending' || !d);
                            let badge = isActive ?
                                `<span class="badge bg-success">Active</span>` :
                                (isPending ?
                                    `<span class="badge bg-warning text-dark">Pending</span>` :
                                    `<span class="badge bg-danger">Inactive</span>`);

                            let toggleHtml = canToggleStatus ?
                                `<div class="form-check form-switch d-inline-block ms-2 mb-0 align-middle">
                                       <input class="form-check-input status-toggle-switch" type="checkbox" style="cursor:pointer;" data-id="${row.id}" ${isActive ? 'checked' : ''}>
                                   </div>` :
                                '';

                            let apprRejHtml = '';
                            if (isPending && (canAppr || canRej)) {
                                apprRejHtml = `<div class="mt-1 d-flex gap-1">
                                    ${canAppr ? `<button type="button" class="btn btn-xs btn-success py-0 px-2 appr-btn" data-id="${row.id}" title="Approve"><i class="fas fa-check"></i></button>` : ''}
                                    ${canRej ? `<button type="button" class="btn btn-xs btn-danger py-0 px-2 rej-btn" data-id="${row.id}" title="Reject"><i class="fas fa-times"></i></button>` : ''}
                                </div>`;
                            }

                            return `<div><div class="d-flex align-items-center">${badge}${toggleHtml}</div>${apprRejHtml}</div>`;
                        }
                    },
                    {
                        data: 'deleted_by_name',
                        visible: false,
                        orderable: false,
                        searchable: false,
                        render: (d, t, row) => {
                            if (!row.deleted_at) return '<span class="text-muted small">-</span>';
                            return `<span class="badge bg-danger-subtle text-danger border border-danger-subtle">${d || row.deleted_by || 'Deleted'}</span>`;
                        }
                    },
                    {
                        data: 'id',
                        render: function(d, type, row) {
                            let html = `<div class="text-end">`;
                            html +=
                                `<button type="button" class="btn btn-sm btn-light text-info me-1 view-btn secured-item" data-permission="{{ $prefix }}view" data-id="${d}"><i class="fas fa-eye"></i></button>`;
                            if (row.deleted_at) {
                                if (hasAgentAdminPower) {
                                    html +=
                                        `<button type="button" class="btn btn-sm btn-success me-1 restore-btn" data-id="${d}" title="Restore Agent"><i class="fas fa-undo"></i></button>`;
                                }
                                html += `</div>`;
                                return html;
                            }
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
                        let isDraft = (d.agent_status === 'draft');
                        let isActive = (d.agent_status === 'active');
                        let isPending = (d.agent_status === 'pending' || !d.agent_status);
                        let st = d.deleted_at ?
                            `<span class="badge bg-dark">Deleted</span>` :
                            (isDraft ?
                                `<span class="badge bg-info text-dark"><i class="fas fa-pencil-alt me-1"></i>Draft</span>` :
                                (isActive ?
                                    `<span class="badge bg-success">Active</span>` :
                                    (isPending ? `<span class="badge bg-warning text-dark">Pending</span>` :
                                        `<span class="badge bg-danger">Inactive</span>`)));

                        let mobileToggle = (!d.deleted_at && !isDraft && canToggleStatus) ?
                            `<div class="form-check form-switch d-inline-block ms-2 mb-0 align-middle">
                                   <input class="form-check-input status-toggle-switch" type="checkbox" style="cursor:pointer;" data-id="${d.id}" ${isActive ? 'checked' : ''}>
                               </div>` :
                            '';

                        let mobileApprRej = (!d.deleted_at && !isDraft && isPending && (canAppr ||
                            canRej)) ?
                            `<div class="mt-1 d-flex gap-1">
                                   ${canAppr ? `<button type="button" class="btn btn-xs btn-success py-0 px-2 appr-btn" data-id="${d.id}" title="Approve"><i class="fas fa-check"></i></button>` : ''}
                                   ${canRej ? `<button type="button" class="btn btn-xs btn-danger py-0 px-2 rej-btn" data-id="${d.id}" title="Reject"><i class="fas fa-times"></i></button>` : ''}
                               </div>` :
                            '';

                        let compName = d.branch && d.branch.company ? d.branch.company.company_name : (d
                            .company ? d.company.company_name : 'Head Office');
                        let branchName = d.branch ? d.branch.branch_name : 'Head Office';

                        let deletedByLine = (d.deleted_at && hasAgentAdminPower) ?
                            `<div class="small text-danger fw-bold mt-1"><i class="fas fa-user-times me-1"></i> Deleted By: ${d.deleted_by_name || d.deleted_by || 'N/A'}</div>` :
                            '';

                        let cardActions = d.deleted_at ?
                            `<button type="button" class="btn btn-sm btn-light text-info flex-fill view-btn" data-id="${d.id}">View</button>
                               ${hasAgentAdminPower ? `<button type="button" class="btn btn-sm btn-success flex-fill restore-btn" data-id="${d.id}"><i class="fas fa-undo me-1"></i>Restore</button>` : ''}` :
                            `<button type="button" class="btn btn-sm btn-light text-info flex-fill view-btn secured-item" data-permission="{{ $prefix }}view" data-id="${d.id}">View</button>
                               <button type="button" class="btn btn-sm btn-light text-primary flex-fill edit-btn secured-item" data-permission="{{ $prefix }}edit" data-id="${d.id}">Edit</button>
                               <button type="button" class="btn btn-sm btn-light text-danger flex-fill delete-btn secured-item" data-permission="{{ $prefix }}delete" data-id="${d.id}">Delete</button>`;

                        html += `<div class="mobile-item position-relative">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-start gap-2">
                                    <input type="checkbox" class="row-checkbox form-check-input mt-1" value="${d.id}">
                                    <div><h6 class="fw-bold text-dark mb-0">${d.full_name}</h6><span class="text-primary small fw-bold">${d.agent_id}</span></div>
                                </div>
                                <div class="text-end">
                                    <div class="d-flex align-items-center justify-content-end">${st}${mobileToggle}</div>
                                    ${mobileApprRej}
                                </div>
                            </div>
                            <div class="small text-muted mb-1"><i class="fas fa-building text-info me-1"></i> ${compName} - ${branchName}</div>
                            <div class="small text-muted"><i class="fas fa-phone me-1"></i> ${d.contact_no}</div>
                            ${deletedByLine}
                            <div class="mt-2 pt-2 border-top d-flex gap-2">
                                ${cardActions}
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
                $('#bulkPermanentDeleteBtn').toggleClass('d-none', !hasAgentAdminPower);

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
                $('#edit_id').val('');
                clearAgentFormErrors();
                $('#company_id_hidden, #branch_id_hidden').val('');
                $('#modalTitle').text(type === 'add' ? 'Register Agent' : 'Edit Agent');
                $('.nav-tabs button:first').tab('show');
                $('#f_status').trigger('change');
                toggleMaritalFields();
                $('.file-preview-wrapper').hide().find('.preview-content').empty();
                $('.old-doc-hidden').remove();
                $('.password-div').toggle(type === 'edit');
                renderBankRows([]);
                $('#f_agent_id').val('Auto Generated');
                $('#f_branch, #f_phase').html('<option value="">-- Select --</option>').prop('disabled', true)
                    .trigger('change.select2');
                $('#wrap_f_mob, #wrap_f_aadhar').removeClass('d-none');
                loadFormCompanies();
                // 🔥 NAYA: Status dropdown logic
                if (type === 'add') {
                    $('#status_section').hide();
                    $('#aadharSearchSection').show();
                    $('#search_aadhar, #aadharMsg').val('').html('');
                    lastCheckedAgentAadhar = '';
                    pendingAgentAutofillData = null;
                } else {
                    $('#status_section').show();
                    $('#aadharSearchSection').show();
                }

                // Smart Locking based on Global Context
                let $comp = $('#f_company');
                let $branch = $('#f_branch');
                $comp.prop('readonly', false).css('background-color', '#fff');
                $branch.prop('readonly', false).css('background-color', '#fff');

                if (globalContext && !globalContext.is_god) {
                    // 🔥 FIX: Safe variable extraction (Crash-proof) 🔥
                    let compName = globalContext.company ? globalContext.company.company_name : Object.keys(
                        companyMap).find(key => companyMap[key] == globalContext.company_id);
                    let brName = globalContext.branch_name ? globalContext.branch_name : (Object.keys(branchMap)
                        .find(key => branchMap[key] == globalContext.branch_id) || 'Allocated Branch');

                    if (globalContext.is_director || (globalContext.company_id && !globalContext.branch_id)) {
                        $comp.val(compName || 'Master Company').prop('readonly', true).css('background-color',
                            '#e9ecef');
                        $('#company_id_hidden').val(globalContext.company_id);
                    } else if (globalContext.company_id && globalContext.branch_id) {
                        $comp.val(compName || 'Master Company').prop('readonly', true).css('background-color',
                            '#e9ecef');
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

                            window.isAgentEditLoading = true;
                            let brVal = d.branch_id ? String(d.branch_id) : `HO_${d.company_id}`;
                            loadFormCompanies(d.company_id, function() {
                                loadFormBranches(d.company_id, brVal, function() {
                                    loadFormPhases(d.company_id, brVal, d.phase_id);
                                    window.isAgentEditLoading = false;
                                    updateAgentTabLockUI();
                                });
                            });

                            if (d.banks && d.banks.length > 0) {
                                renderBankRows(d.banks);
                            } else if (d.account_no) {
                                renderBankRows([{
                                    account_name: d.account_name,
                                    account_no: d.account_no,
                                    account_type: d.account_type,
                                    bank_name: d.bank_name,
                                    branch: d.bank_branch,
                                    ifsc_code: d.ifsc_code
                                }]);
                            }
                            if (d.nominee_address_json) fillNomineeAddressJson(d
                                .nominee_address_json);

                            $('#search_aadhar').val(d.aadhar_no || d.contact_no || '');
                            syncSmartIdentifierUI();

                            // Form Fields Autofill (Address ko chhod kar)
                            Object.keys(d).forEach(key => {
                                let input = $(`#agentForm [name="${key}"]`);
                                if (input.length && input.attr('type') !== 'file' && input
                                    .attr('type') !== 'radio') {
                                    if (typeof d[key] === 'object' && d[key] !== null)
                                        return;
                                    // Address keys skip karenge kyunki niche manually handle kiya hai
                                    if (key !== 'branch_id' && key !== 'company_id' &&
                                        key !== 'communication_address' && key !==
                                        'correspondence_address') {
                                        input.val(d[key]);
                                    }
                                }
                            });

                            if (d.gender) $(`input[name="gender"][value="${d.gender}"]`).prop(
                                'checked', true);
                            if (d.marital_status) $(
                                    `input[name="marital_status"][value="${d.marital_status}"]`)
                                .prop('checked', true);
                            toggleMaritalFields();
                            $('#f_status').trigger('change');

                            // 🔥 FIX 2: Smart Address Reverse-Parser 🔥
                            // Ye function string ko wapas tod kar sahi dabbo me set karega
                            function fillAddressFields(addressString, prefix) {
                                if (!addressString) return;

                                let mappings = ADDRESS_KEY_MAP;

                                let parts = addressString.split(', ');
                                let currentKey = null;
                                let currentValue = "";

                                parts.forEach(part => {
                                    let kv = part.split(' :- ');
                                    if (kv.length >= 2 && mappings[kv[0].trim()]) {
                                        if (currentKey) $(
                                            `input[name="${prefix}_${mappings[currentKey]}"]`
                                        ).val(currentValue.trim());
                                        currentKey = kv[0].trim();
                                        currentValue = kv.slice(1).join(' :- ');
                                    } else if (currentKey) {
                                        currentValue += ', ' +
                                            part; // Agar user ne mohalla me comma lagaya tha
                                    }
                                });
                                if (currentKey) $(`input[name="${prefix}_${mappings[currentKey]}"]`)
                                    .val(currentValue.trim());
                            }

                            // Dono address fields me data fill karo
                            fillAddressFields(d.communication_address, 'comm');
                            fillAddressFields(d.correspondence_address, 'corr');

                            // "Same as Communication" checkbox ka logic
                            if (d.communication_address && d.communication_address === d
                                .correspondence_address) {
                                $('#sameAsComm').prop('checked', true);
                                $('.corr-field').prop('readonly', true).addClass('bg-light');
                            } else {
                                $('#sameAsComm').prop('checked', false);
                                $('.corr-field').prop('readonly', false).removeClass('bg-light');
                            }

                            // File previews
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

            function toggleMaritalFields() {
                let status = $('input[name="marital_status"]:checked').val();
                if (status === 'Married') {
                    $('#spouse_name_div, #anniversary_date_div').removeClass('d-none');
                } else if (status === 'Other') {
                    $('#spouse_name_div').removeClass('d-none');
                    $('#anniversary_date_div').addClass('d-none');
                    $('#f_doa').val('');
                } else {
                    $('#spouse_name_div, #anniversary_date_div').addClass('d-none');
                    $('#f_spouse, #f_doa').val('');
                }
            }

            $(document).on('change', 'input[name="marital_status"]', toggleMaritalFields);

            $('#agentForm').submit(function(e) {
                e.preventDefault();

                let formData = new FormData(this);
                let id = $('#edit_id').val();
                let url = mode === 'add' ? '/api/v1/agents' : `/api/v1/agents/${id}`;
                if (mode === 'edit') formData.append('_method', 'PUT');
                formData.append('page_type', '{{ $view_type }}'); // Send context to backend
                formData.append('is_draft', '0');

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
                        clearAgentFormErrors();
                        if (err.status === 422 && err.responseJSON && err.responseJSON.errors) {
                            let errors = err.responseJSON.errors;
                            let firstErrorEl = null;

                            Object.keys(errors).forEach(function(key) {
                                let msg = errors[key][0];
                                // Laravel dot notation (e.g. banks.0.account_no -> banks[0][account_no])
                                let fieldName = key.replace(/\.(\d+)\./g, '[$1][')
                                    .replace(/\.(\w+)$/, '][$1]');
                                if (!key.includes('.')) fieldName = key;

                                let el = $(`#agentForm [name="${fieldName}"]`).first();
                                if (el.length) {
                                    showAgentFieldError(el, msg);
                                    if (!firstErrorEl) firstErrorEl = el;
                                }
                            });

                            if (firstErrorEl) {
                                let tabPane = firstErrorEl.closest('.tab-pane');
                                if (tabPane.length) {
                                    let tabId = '#' + tabPane.attr('id');
                                    window.isAgentEditLoading = true;
                                    $(`#agentModal button[data-bs-target="${tabId}"]`).tab(
                                        'show');
                                    window.isAgentEditLoading = false;
                                }
                                firstErrorEl[0].scrollIntoView({
                                    behavior: 'smooth',
                                    block: 'center'
                                });
                            } else {
                                alert(err.responseJSON.message ||
                                    'Validation failed. Please check all tabs.');
                            }
                        } else {
                            alert(err.responseJSON?.message || 'Error saving data!');
                        }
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

                        function formatDate(dateStr) {
                            if (!dateStr) return 'N/A';
                            let parts = dateStr.split('-');
                            if (parts.length === 3)
                                return `${parts[2]}/${parts[1]}/${parts[0]}`;
                            return dateStr;
                        }

                        $('#v_agent_id').text(d.agent_id || 'N/A');
                        $('#v_password').text(d.password || 'N/A');

                        let branchText = 'HQ - Head Office';
                        if (d.branch) {
                            let compName = d.branch.company ? d.branch.company.company_name :
                                'Master Company';
                            branchText = compName + ' - ' + d.branch.branch_name;
                        }
                        $('#v_branch').text(branchText);
                        $('#v_joining').text(formatDate(d.joining_date));

                        if (d.agent_status === 'active') {
                            $('#v_status').text('Active').attr('class', 'badge bg-success');
                        } else {
                            $('#v_status').text(`In-Active (Left: ${formatDate(d.d_o_l)})`)
                                .attr('class', 'badge bg-danger');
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


            // 🔥 NAYA: Aadhar Check Logic 🔥
            // Auto-Debounce Aadhar Check Logic
            let pendingAgentAutofillData = null;
            let agentAadharTimer = null;
            let lastCheckedAgentAadhar = '';

            function applyAgentAutofill(d) {
                if (d.banks && d.banks.length > 0) {
                    renderBankRows(d.banks);
                } else if (d.account_no) {
                    renderBankRows([{
                        account_name: d.account_name,
                        account_no: d.account_no,
                        account_type: d.account_type,
                        bank_name: d.bank_name,
                        branch: d.bank_branch,
                        ifsc_code: d.ifsc_code
                    }]);
                }
                if (d.nominee_address_json) fillNomineeAddressJson(d.nominee_address_json);

                Object.keys(d).forEach(key => {
                    if (key !== 'id' && key !== 'agent_id' && key !== 'company_id' && key !== 'branch_id' &&
                        key !== 'password' && key !== 'agent_status' && key !== 'communication_address' &&
                        key !== 'correspondence_address') {
                        let input = $(`#agentForm [name="${key}"]`);
                        if (input.length && input.attr('type') !== 'file' && input.attr('type') !==
                            'radio') {
                            input.val(d[key]);
                        }
                    }
                });

                if (d.gender) $(`input[name="gender"][value="${d.gender}"]`).prop('checked', true);
                if (d.marital_status) $(`input[name="marital_status"][value="${d.marital_status}"]`).prop('checked',
                    true);
                toggleMaritalFields();

                function fillAddr(addressString, prefix) {
                    if (!addressString) return;
                    let parts = addressString.split(', ');
                    let currentKey = null,
                        currentValue = '';
                    parts.forEach(part => {
                        let kv = part.split(' :- ');
                        if (kv.length >= 2 && ADDRESS_KEY_MAP[kv[0].trim()]) {
                            if (currentKey) $(`input[name="${prefix}_${ADDRESS_KEY_MAP[currentKey]}"]`).val(
                                currentValue.trim());
                            currentKey = kv[0].trim();
                            currentValue = kv.slice(1).join(' :- ');
                        } else if (currentKey) {
                            currentValue += ', ' + part;
                        }
                    });
                    if (currentKey) $(`input[name="${prefix}_${ADDRESS_KEY_MAP[currentKey]}"]`).val(currentValue
                        .trim());
                }

                fillAddr(d.communication_address, 'comm');
                fillAddr(d.correspondence_address, 'corr');

                if (d.communication_address && d.communication_address === d.correspondence_address) {
                    $('#sameAsComm').prop('checked', true);
                    $('.corr-field').prop('readonly', true).addClass('bg-light');
                } else {
                    $('#sameAsComm').prop('checked', false);
                    $('.corr-field').prop('readonly', false).removeClass('bg-light');
                }

                const docFields = ['aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf', 'driving_license_pdf',
                    'passport_pdf', 'passport_photo', 'tenth_pdf', 'twelfth_pdf', 'graduation_pdf', 'pg_pdf',
                    'other_pdf', 'nom_aadhar_pdf', 'nom_pan_pdf', 'nom_bank_passbook_pdf',
                    'nom_driving_license_pdf', 'nom_passport_pdf', 'nom_passport_photo', 'nom_tenth_pdf',
                    'nom_twelfth_pdf', 'nom_graduation_pdf', 'nom_pg_pdf', 'nom_other_pdf'
                ];
                $('.old-doc-hidden').remove();

                docFields.forEach(field => {
                    let filePath = d[field];
                    let input = $(`#agentForm [name="${field}"]`);
                    if (input.length && filePath) {
                        $('#agentForm').append(
                            `<input type="hidden" name="old_${field}" class="old-doc-hidden" value="${filePath}">`
                        );
                        let wrapper = input.next('.file-preview-wrapper');
                        let content = wrapper.find('.preview-content');
                        let fullUrl = filePath.startsWith('/') ? filePath : '/' + filePath;
                        let ext = filePath.split('.').pop().toLowerCase();
                        content.html(['jpg', 'jpeg', 'png', 'webp', 'bmp'].includes(ext) ?
                            `<img src="${fullUrl}" style="max-height:80px; border-radius:6px;">` :
                            `<div class="p-2 small"><i class="fas fa-file-pdf text-danger me-2"></i><a href="${fullUrl}" target="_blank">View File</a></div>`
                        );
                        wrapper.show();
                    }
                });

                $('#edit_id').val('');
                $('input[name="agent_id"]').val('Auto Generated');
                updateAgentTabLockUI();
            }

            function syncSmartIdentifierUI() {
                let val = ($('#search_aadhar').val() || '').replace(/\D/g, '').trim();
                $('#search_aadhar').val(val);

                if (val.length === 10) {
                    $('#f_mob').val(val);
                    $('#wrap_f_mob').addClass('d-none');
                    $('#wrap_f_aadhar').removeClass('d-none');
                } else if (val.length === 12) {
                    $('#f_aadhar').val(val);
                    $('#wrap_f_aadhar').addClass('d-none');
                    $('#wrap_f_mob').removeClass('d-none');
                } else {
                    $('#wrap_f_mob, #wrap_f_aadhar').removeClass('d-none');
                }
            }

            function triggerAgentAadharCheck() {
                syncSmartIdentifierUI();
                if (mode !== 'add') return;

                let val = $('#search_aadhar').val().trim();
                let msgBox = $('#aadharMsg');

                if (val.length !== 10 && val.length !== 12) {
                    lastCheckedAgentAadhar = '';
                    msgBox.empty();
                    return;
                }
                if (val === lastCheckedAgentAadhar) return;
                lastCheckedAgentAadhar = val;

                let label = val.length === 12 ? 'Aadhar' : 'Mobile';
                msgBox.html(
                    `<span class="text-info small"><i class="fas fa-spinner fa-spin me-1"></i>Checking ${label}...</span>`
                );

                $.ajax({
                    url: '/api/v1/agents/check-aadhar',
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
                            pendingAgentAutofillData = res.data;
                            $('#autofillAgentName').text(res.data.full_name || 'Agent');
                            $('#autofillAgentCode').text(res.data.agent_id || '');
                            msgBox.html(
                                `<span class="text-success small fw-bold"><i class="fas fa-check-circle me-1"></i>Matched by ${label}!</span>`
                            );
                            $('#agentAadharAutofillModal').modal('show');
                        } else {
                            pendingAgentAutofillData = null;
                            msgBox.html(
                                `<span class="text-muted small">New ${label} mapped automatically.</span>`
                            );
                        }
                    },
                    error: function() {
                        pendingAgentAutofillData = null;
                        msgBox.empty();
                    }
                });
            }

            $('#search_aadhar').on('input', function() {
                clearTimeout(agentAadharTimer);
                let val = $(this).val().replace(/\D/g, '');
                $(this).val(val);
                syncSmartIdentifierUI();

                if (val.length === 10 || val.length === 12) {
                    agentAadharTimer = setTimeout(triggerAgentAadharCheck, 550);
                } else {
                    lastCheckedAgentAadhar = '';
                    $('#aadharMsg').empty();
                }
            }).on('blur', function() {
                clearTimeout(agentAadharTimer);
                let len = $(this).val().trim().length;
                if (len === 10 || len === 12) triggerAgentAadharCheck();
            });

            $('#confirmAgentAutofillBtn').on('click', function() {
                if (pendingAgentAutofillData) {
                    applyAgentAutofill(pendingAgentAutofillData);
                    $('#aadharMsg').html(
                        '<span class="text-success small fw-bold"><i class="fas fa-check-circle me-1"></i>Autofilled!</span>'
                    );
                }
                $('#agentAadharAutofillModal').modal('hide');
            });

            // 🔥 NAYA: Same as Communication Address Logic 🔥
            $('#sameAsComm').on('change', function() {
                let isChecked = $(this).is(':checked');

                if (isChecked) {
                    // Data copy karna
                    $('input[name="corr_ward_no"]').val($('input[name="comm_ward_no"]').val());
                    $('input[name="corr_mohalla"]').val($('input[name="comm_mohalla"]').val());
                    $('input[name="corr_panchayat"]').val($('input[name="comm_panchayat"]').val());
                    $('input[name="corr_po"]').val($('input[name="comm_po"]').val());
                    $('input[name="corr_ps"]').val($('input[name="comm_ps"]').val());
                    $('input[name="corr_block"]').val($('input[name="comm_block"]').val());
                    $('input[name="corr_district"]').val($('input[name="comm_district"]').val());
                    $('input[name="corr_state"]').val($('input[name="comm_state"]').val());
                    $('input[name="corr_pincode"]').val($('input[name="comm_pincode"]').val());
                    $('input[name="corr_landmark"]').val($('input[name="comm_landmark"]').val());

                    // Readonly banana taaki edit na ho sake
                    $('.corr-field').prop('readonly', true).addClass('bg-light');
                } else {
                    // Clear karna
                    $('.corr-field').val('').prop('readonly', false).removeClass('bg-light');
                }
            });

            // ==========================================
            // 2. MULTIPLE BANK ROWS (ADD / REMOVE / RENDER)
            // ==========================================
            function buildBankRowHtml(idx, b = {}) {
                let removeBtn = idx > 0 ?
                    `<button type="button" class="btn btn-sm btn-outline-danger position-absolute top-0 end-0 m-2 remove-bank-row"><i class="fas fa-times"></i></button>` :
                    '';
                return `
                    <div class="bank-row border rounded p-3 mb-3 bg-light position-relative">
                        ${removeBtn}
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label text-secondary small">Account Holder Name <span class="text-danger">*</span></label>
                                <input type="text" name="banks[${idx}][account_name]" class="form-control req-field" value="${b.account_name || ''}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-secondary small">Bank A/c No. <span class="text-danger">*</span></label>
                                <input type="text" name="banks[${idx}][account_no]" class="form-control req-field" value="${b.account_no || ''}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-secondary small">Account Type <span class="text-danger">*</span></label>
                                <select class="form-select req-field" name="banks[${idx}][account_type]" required>
                                    <option value="">-- Select --</option>
                                    <option value="saving" ${(b.account_type || '').toLowerCase() === 'saving' ? 'selected' : ''}>Saving</option>
                                    <option value="current" ${(b.account_type || '').toLowerCase() === 'current' ? 'selected' : ''}>Current</option>
                                    <option value="cc" ${(b.account_type || '').toLowerCase() === 'cc' ? 'selected' : ''}>CC</option>
                                    <option value="od" ${(b.account_type || '').toLowerCase() === 'od' ? 'selected' : ''}>OD</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-secondary small">Bank Name <span class="text-danger">*</span></label>
                                <input type="text" name="banks[${idx}][bank_name]" class="form-control req-field" value="${b.bank_name || ''}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-secondary small">Branch Name <span class="text-danger">*</span></label>
                                <input type="text" name="banks[${idx}][branch]" class="form-control req-field" value="${b.branch || b.bank_branch || ''}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-secondary small">IFSC Code <span class="text-danger">*</span></label>
                                <input type="text" name="banks[${idx}][ifsc_code]" class="form-control text-uppercase req-field" value="${b.ifsc_code || ''}" required>
                            </div>
                        </div>
                    </div>`;
            }

            function renderBankRows(banks = []) {
                let list = (Array.isArray(banks) && banks.length > 0) ? banks : [{}];
                let html = '';
                list.forEach((b, idx) => {
                    html += buildBankRowHtml(idx, b);
                });
                $('#bank-container').html(html);
            }

            $(document).on('click', '#addBankRowBtn', function() {
                let idx = $('#bank-container .bank-row').length;
                $('#bank-container').append(buildBankRowHtml(idx, {}));
                updateAgentTabLockUI();
            });

            $(document).on('click', '.remove-bank-row', function() {
                $(this).closest('.bank-row').remove();
                $('#bank-container .bank-row').each(function(i) {
                    $(this).find('input, select').each(function() {
                        let n = $(this).attr('name');
                        if (n) $(this).attr('name', n.replace(/banks\[\d+\]/,
                            `banks[${i}]`));
                    });
                });
                updateAgentTabLockUI();
            });

            // ==========================================
            // 3. NOMINEE SAME AS COMMUNICATION CHECKBOX
            // ==========================================
            $('#nomSameAsComm').on('change', function() {
                let checked = $(this).is(':checked');
                const keys = ['ward_no', 'mohalla', 'panchayat', 'po', 'ps', 'block', 'district', 'state',
                    'pincode', 'landmark'
                ];
                if (checked) {
                    keys.forEach(k => {
                        $(`input[name="nom_corr_${k}"]`).val($(`input[name="nom_comm_${k}"]`)
                            .val());
                    });
                    $('.nom-corr-field').prop('readonly', true).addClass('bg-light');
                } else {
                    $('.nom-corr-field').val('').prop('readonly', false).removeClass('bg-light');
                }
                updateAgentTabLockUI();
            });

            $('.nom-comm-field').on('input', function() {
                if ($('#nomSameAsComm').is(':checked')) {
                    let target = $(this).attr('name').replace('nom_comm_', 'nom_corr_');
                    $(`input[name="${target}"]`).val($(this).val());
                }
            });

            function fillNomineeAddressJson(nomJson) {
                if (!nomJson) return;
                let parsed = typeof nomJson === 'string' ? JSON.parse(nomJson) : nomJson;
                if (parsed.communication_address) {
                    Object.keys(parsed.communication_address).forEach(lbl => {
                        let fieldKey = ADDRESS_KEY_MAP[lbl];
                        if (fieldKey) $(`input[name="nom_comm_${fieldKey}"]`).val(parsed
                            .communication_address[lbl] || '');
                    });
                }
                if (parsed.correspondence_address) {
                    Object.keys(parsed.correspondence_address).forEach(lbl => {
                        let fieldKey = ADDRESS_KEY_MAP[lbl];
                        if (fieldKey) $(`input[name="nom_corr_${fieldKey}"]`).val(parsed
                            .correspondence_address[lbl] || '');
                    });
                }
            }

            function clearAgentFormErrors(scope = '#agentForm') {
                $(`${scope} .field-error-msg`).remove();
                $(`${scope} .is-invalid`).removeClass('is-invalid');
                $(`${scope} .select2-selection.border-danger`).removeClass('border-danger');
            }

            function showAgentFieldError(el, msg) {
                if (!el || !el.length) return;
                el.addClass('is-invalid');

                let targetContainer = el.closest('.col-md-3, .col-md-4, .col-md-6, .col-md-12, .col-12');
                if (!targetContainer.length) targetContainer = el.parent();

                if (el.hasClass('select2-hidden-accessible')) {
                    el.next('.select2-container').find('.select2-selection').addClass('border-danger');
                }

                targetContainer.find('.field-error-msg').remove();
                targetContainer.append(
                    `<span class="field-error-msg text-danger small d-block mt-1 fw-semibold"><i class="fas fa-exclamation-circle me-1"></i>${msg}</span>`
                );
            }

            // ==========================================
            // 4. TAB LOCKING (MANDATORY FIELDS CHECK)
            // ==========================================
            const AGENT_TAB_ORDER = ['#tab-personal', '#tab-bank', '#tab-nominee', '#tab-docs'];

            function isAgentTabValid(tabSelector, highlight = false) {
                let valid = true;
                let checkedRadios = {};
                if (tabSelector === '#tab-personal') {
                    let mob = ($('#f_mob').val() || '').replace(/\D/g, '');
                    let aad = ($('#f_aadhar').val() || '').replace(/\D/g, '');
                    if (mob.length !== 10 && aad.length !== 12) {
                        valid = false;
                        if (highlight) showAgentFieldError($('#search_aadhar'),
                            'Enter a valid 10-digit Mobile No. or 12-digit Aadhar No.');
                    }
                }

                $(`${tabSelector} .req-field, ${tabSelector} .req-doc, ${tabSelector} [required]`).each(function() {
                    let el = $(this);
                    if (el.is(':hidden') && !el.hasClass('select2-hidden-accessible')) return;

                    let name = el.attr('name') || '';
                    let ok = false;

                    if (el.attr('type') === 'radio') {
                        if (checkedRadios[name]) return;
                        checkedRadios[name] = true;
                        ok = $(`${tabSelector} [name="${name}"]:checked`).length > 0;
                    } else if (el.attr('type') === 'file') {
                        let hasNewFile = el[0].files && el[0].files.length > 0;
                        let hasOldHidden = $(`#agentForm input[name="old_${name}"]`).val() ? true : false;
                        let hasPreview = el.next('.file-preview-wrapper').is(':visible');
                        ok = hasNewFile || hasOldHidden || hasPreview;
                    } else {
                        ok = (el.val() || '').toString().trim() !== '';
                    }

                    if (!ok) {
                        valid = false;
                        if (highlight) {
                            let labelText = el.closest(
                                    '.col-md-3, .col-md-4, .col-md-6, .col-md-12, .col-12').find(
                                    'label.form-label').first().text().replace('*', '').trim() ||
                                'This field';
                            showAgentFieldError(el, `${labelText} is required.`);
                        } else {
                            return false;
                        }
                    } else if (highlight) {
                        el.removeClass('is-invalid');
                        el.closest('.col-md-3, .col-md-4, .col-md-6, .col-md-12, .col-12').find(
                            '.field-error-msg').remove();
                        if (el.hasClass('select2-hidden-accessible')) {
                            el.next('.select2-container').find('.select2-selection').removeClass(
                                'border-danger');
                        }
                    }
                });

                return valid;
            }

            function updateAgentTabLockUI() {
                let firstIncomplete = AGENT_TAB_ORDER.length;
                for (let i = 0; i < AGENT_TAB_ORDER.length; i++) {
                    if (!isAgentTabValid(AGENT_TAB_ORDER[i], false)) {
                        firstIncomplete = i;
                        break;
                    }
                }
                AGENT_TAB_ORDER.forEach((sel, idx) => {
                    let btn = $(`#agentModal button[data-bs-target="${sel}"]`);
                    let locked = idx > firstIncomplete;
                    btn.toggleClass('opacity-50', locked);
                });
            }

            function updateAgentStepperButtons() {
                let activeId = '#' + $('#agentModal .tab-pane.active').attr('id');
                let idx = AGENT_TAB_ORDER.indexOf(activeId);
                if (idx === -1) idx = 0;

                $('#agentPrevBtn').toggleClass('d-none', idx === 0);

                if (idx < AGENT_TAB_ORDER.length - 1) {
                    $('#agentSaveNextBtn').removeClass('d-none');
                    $('#saveBtn').addClass('d-none');
                } else {
                    $('#agentSaveNextBtn').addClass('d-none');
                    $('#saveBtn').removeClass('d-none');
                }
            }

            $(document).on('shown.bs.tab', '#agentModal button[data-bs-toggle="tab"]', function() {
                updateAgentStepperButtons();
            });

            $(document).on('click', '#agentPrevBtn', function() {
                let activeId = '#' + $('#agentModal .tab-pane.active').attr('id');
                let idx = AGENT_TAB_ORDER.indexOf(activeId);
                if (idx > 0) {
                    $(`#agentModal button[data-bs-target="${AGENT_TAB_ORDER[idx - 1]}"]`).tab('show');
                }
            });

            $(document).on('click', '#agentSaveNextBtn', function() {
                let activeId = '#' + $('#agentModal .tab-pane.active').attr('id');
                let idx = AGENT_TAB_ORDER.indexOf(activeId);
                if (!isAgentTabValid(activeId, true)) {
                    alert('Please fill all mandatory (*) fields in this tab first.');
                    return;
                }

                let btn = $(this);
                let origHtml = btn.html();
                btn.prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin me-1"></i> Saving Draft...');

                let formData = new FormData($('#agentForm')[0]);
                formData.append('is_draft', '1');
                formData.append('page_type', '{{ $view_type }}');

                let id = $('#edit_id').val();
                let url = id ? `/api/v1/agents/${id}` : '/api/v1/agents';
                if (id) formData.append('_method', 'PUT');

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
                        if (res.data && res.data.id) {
                            $('#edit_id').val(res.data.id);
                            mode = 'edit';
                        }
                        if (res.data && res.data.agent_id) {
                            $('#f_agent_id').val(res.data.agent_id);
                        }
                        table.ajax.reload(null, false);
                        updateAgentTabLockUI();
                        if (idx < AGENT_TAB_ORDER.length - 1) {
                            $(`#agentModal button[data-bs-target="${AGENT_TAB_ORDER[idx + 1]}"]`)
                                .tab('show');
                        }
                    },
                    error: function(err) {
                        alert(err.responseJSON?.message || 'Draft save failed!');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(origHtml);
                    }
                });
            });

            $('#agentModal button[data-bs-toggle="tab"]').on('show.bs.tab', function(e) {
                if (window.isAgentEditLoading) return;
                let targetSel = $(e.target).attr('data-bs-target');
                let targetIdx = AGENT_TAB_ORDER.indexOf(targetSel);
                let currentSel = '#' + $('#agentModal .tab-pane.active').attr('id');
                let currentIdx = AGENT_TAB_ORDER.indexOf(currentSel);

                if (targetIdx <= currentIdx) return;

                for (let i = 0; i < targetIdx; i++) {
                    if (!isAgentTabValid(AGENT_TAB_ORDER[i], false)) {
                        e.preventDefault();
                        if (i !== currentIdx) {
                            $(`#agentModal button[data-bs-target="${AGENT_TAB_ORDER[i]}"]`).tab('show');
                        }
                        isAgentTabValid(AGENT_TAB_ORDER[i], true);
                        alert('Please fill all mandatory (*) fields in this tab first.');
                        return;
                    }
                }
            });

            $(document).on('input change', '#agentForm input, #agentForm select', function() {
                $(this).removeClass('is-invalid');
                if ($(this).hasClass('select2-hidden-accessible')) {
                    $(this).next('.select2-container').find('.select2-selection').removeClass(
                        'border-danger');
                }
                $(this).closest('.col-md-3, .col-md-4, .col-md-6, .col-md-12, .col-12').find(
                    '.field-error-msg').remove();
                updateAgentTabLockUI();
            });

            // Agar box checked hai aur user Comm field me type kar raha hai, toh automatically Corr me bhi type hoga
            $('.comm-field').on('input', function() {
                if ($('#sameAsComm').is(':checked')) {
                    let corrName = $(this).attr('name').replace('comm_', 'corr_');
                    $(`input[name="${corrName}"]`).val($(this).val());
                }
            });

            // Top Live Filters (Company -> Branch -> Reload)
            $.get({
                url: '/api/v1/companies/search-dynamic?q=',
                headers: {
                    'Authorization': 'Bearer ' + apiToken
                },
                success: function(res) {
                    let opts = '<option value="">-- All Companies --</option>';
                    (res.data || []).forEach(c => {
                        opts += `<option value="${c.id}">${c.company_name}</option>`;
                    });
                    $('#filter_company_id').html(opts);
                }
            });

            $('#filter_company_id').on('change', function() {
                let compId = $(this).val();
                let $br = $('#filter_branch_id');
                if (!compId) {
                    $br.html('<option value="">-- All Branches --</option>').prop('disabled', true);
                    table.ajax.reload();
                    return;
                }
                $br.prop('disabled', false).html('<option value="">Loading...</option>');
                $.get({
                    url: `/api/v1/branches/search-dynamic?q=&company_id=${compId}`,
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    success: function(res) {
                        let opts = '<option value="">-- All Branches --</option>';
                        opts += `<option value="HO_${compId}">Head Office</option>`;
                        (res.data || []).forEach(b => {
                            opts += `<option value="${b.id}">${b.branch_name}</option>`;
                        });
                        $br.html(opts);
                    }
                });
                table.ajax.reload();
            });

            $('#filter_branch_id').on('change', function() {
                table.ajax.reload();
            });
            $('#resetFiltersBtn').on('click', function() {
                $('#filter_company_id').val('');
                $('#filter_branch_id').html('<option value="">-- All Branches --</option>').prop('disabled',
                    true);
                table.ajax.reload();
            });

            // Permanent Delete (Admin / Privileged Only)
            $('#bulkPermanentDeleteBtn').on('click', function() {
                let ids = Array.from(selectedIds);
                if (ids.length === 0) return alert('Select at least one agent!');
                if (confirm('WARNING: Permanently delete selected agents? This cannot be undone!')) {
                    $.ajax({
                        url: '/api/v1/agents/bulk-delete-permanent',
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        data: {
                            ids: ids
                        },
                        success: function(res) {
                            alert(res.message);
                            $('#closeFloatingBar').trigger('click');
                            table.ajax.reload(null, false);
                        },
                        error: function(err) {
                            alert(err.responseJSON?.message || 'Permanent delete failed!');
                        }
                    });
                }
            });

            // Restore Soft-Deleted Agent
            $(document).on('click', '.restore-btn', function() {
                let id = $(this).data('id');
                if (confirm('Restore this agent?')) {
                    $.post({
                        url: `/api/v1/agents/${id}/restore`,
                        headers: {
                            'Authorization': 'Bearer ' + apiToken
                        },
                        success: function(res) {
                            alert(res.message);
                            table.ajax.reload(null, false);
                        },
                        error: function(err) {
                            alert(err.responseJSON?.message || 'Restore failed!');
                        }
                    });
                }
            });

            // Live Filtered Export Excel & Print
            function buildAgentExportUrl(endpoint) {
                let portal = window.location.pathname.split('/')[1] || 'admin';
                let compId = $('#filter_company_id').val() || '';
                let brId = $('#filter_branch_id').val() || '';
                let ids = Array.from(selectedIds);
                let url =
                    `/${portal}/agents/${endpoint}?page_type={{ $view_type }}&company_id=${compId}&branch_id=${brId}&token=${encodeURIComponent(apiToken)}`;
                if (ids.length > 0) url += `&ids=${ids.join(',')}`;
                return url;
            }

            $('#btnExportAgents, #mobileExcelBtn').on('click', function() {
                window.location.href = buildAgentExportUrl('export-excel');
            });

            $('#btnPrintAgents').on('click', function() {
                window.open(buildAgentExportUrl('print'), '_blank', 'width=950,height=800');
            });

            // Status Toggle Switch Logic
            $(document).on('change', '.status-toggle-switch', function() {
                let sw = $(this);
                let id = sw.data('id');
                if (sw.is(':checked')) {
                    updateAgentStatus(id, 'active', sw);
                } else {
                    activeToggleSwitch = sw;
                    $('#status_target_id').val(id);
                    $('#statusToggleModal').modal('show');
                }
            });

            $('.status-choice-btn').on('click', function() {
                let id = $('#status_target_id').val();
                let chosenStatus = $(this).data('status');
                $('#statusToggleModal').modal('hide');
                updateAgentStatus(id, chosenStatus, activeToggleSwitch);
                activeToggleSwitch = null;
            });

            $('#cancelStatusModalBtn').on('click', function() {
                if (activeToggleSwitch) {
                    activeToggleSwitch.prop('checked', true);
                    activeToggleSwitch = null;
                }
            });

            function updateAgentStatus(id, status, sw) {
                $.ajax({
                    url: `/api/v1/agents/${id}/status`,
                    type: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    data: {
                        status: status
                    },
                    success: function(res) {
                        table.ajax.reload(null, false);
                    },
                    error: function(err) {
                        if (sw) sw.prop('checked', !sw.is(':checked'));
                        alert(err.responseJSON?.message || 'Failed to update status!');
                    }
                });
            }

        });
    </script>
@endpush
