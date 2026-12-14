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

        /* Clean Clickable Landowner Name (No Underline) */
        .lo-lands-trigger {
            color: #0f172a;
            text-decoration: none !important;
            font-weight: 700;
            cursor: pointer;
            transition: color 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .lo-lands-trigger:hover {
            color: var(--brand-primary);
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

        /* Fixed Document Preview Box (No Overlap on Neighbouring Inputs) */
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

            #loForm .form-control,
            #loForm .form-select,
            #quickAgentForm .form-control,
            #quickAgentForm .form-select {
                min-height: 40px;
                font-size: 14px;
            }

            .lo-page-header h4 {
                font-size: 1.1rem;
            }
        }
    </style>

    <!-- DYNAMIC VIEW ROUTING CONFIG FOR DIRECTORY -->
    <script>
        window.currentViewType = "directory";
        window.rbacPrefix = "landowner_dir";
    </script>

    <div class="container-fluid p-0 pb-5">
        <!-- Page Header (Mobile: Icons Only | Tablet & Desktop: Icon + Label) -->
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3 mb-md-4 lo-page-header">
            <div>
                <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">
                    <i class="fas fa-map-marked-alt text-primary me-2"></i>Landowner Directory
                </h4>
                <p class="text-secondary small d-none d-md-block mb-0">All-time landowner records &amp; land details</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button"
                    class="btn btn-success text-white px-3 py-2 shadow-sm rounded-3 secured-item export-excel-btn"
                    data-permission-dynamic="export" title="Export Excel">
                    <i class="fas fa-file-excel"></i>
                    <span class="d-none d-md-inline ms-1">Export Excel</span>
                </button>
                <button type="button" class="btn text-white px-3 py-2 shadow-sm rounded-3 secured-item print-list-btn"
                    data-permission-dynamic="print" style="background-color: #17a2b8;" title="Print List">
                    <i class="fas fa-print"></i>
                    <span class="d-none d-md-inline ms-1">Print List</span>
                </button>
                <button type="button" class="btn text-white px-3 py-2 shadow-sm rounded-3 secured-item"
                    data-permission-dynamic="add_direct" style="background-color: var(--brand-primary);"
                    onclick="openModal('add')" title="Add Landowner">
                    <i class="fas fa-plus"></i>
                    <span class="d-none d-md-inline ms-1">Add Landowner</span>
                </button>
            </div>
        </div>

        <!-- Live Top Filters (Only Admin & Privileged Employee) -->
        <div class="card border-0 shadow-sm rounded-3 mb-3" id="globalFilterCard" style="display: none;">
            <div class="card-body py-3">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label small text-secondary mb-1">Filter Company</label>
                        <select id="filter_company" class="form-select form-select-sm">
                            <option value="">All Companies</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label small text-secondary mb-1">Filter Branch</label>
                        <select id="filter_branch" class="form-select form-select-sm" disabled>
                            <option value="">All Branches</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label small text-secondary mb-1">Filter Phase</label>
                        <select id="filter_phase" class="form-select form-select-sm" disabled>
                            <option value="">All Phases</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <button type="button" class="btn btn-sm btn-outline-secondary w-100 fw-bold" id="resetFiltersBtn"
                            title="Reset Filters">
                            <i class="fas fa-undo"></i>
                            <span class="d-none d-md-inline ms-1">Reset Filters</span>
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
                    placeholder="Search Landowner...">
            </div>
        </div>

        <!-- Desktop & Tablet DataTable -->
        <div class="card border-0 shadow-sm rounded-3 d-none d-md-block">
            <div class="card-body p-3 p-lg-4">
                <div class="table-responsive">
                    <table id="landownerTable" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <th style="width: 40px;" class="text-center">
                                    <input type="checkbox" class="form-check-input" id="selectAllVisible">
                                </th>
                                <th>Owner ID</th>
                                <th>Land ID</th>
                                <th>Name</th>
                                <th>Agent ID</th>
                                <th>Mobile</th>
                                <th>Mauza / Khesra</th>
                                <th>Status</th>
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
    </div>

    <!-- Unified Floating Bulk Action Bar (Mobile: Icons Only | Tablet & Desktop: Icon + Label) -->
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
                    id="selectAllDbBtn" title="Select All (Database)">
                    <i class="fas fa-check-double"></i>
                    <span class="d-none d-md-inline ms-1">Select All</span>
                </button>
                <button type="button" class="btn btn-sm btn-danger fw-bold px-2 px-md-3 rounded-pill secured-item"
                    data-permission-dynamic="delete" id="bulkDeleteBtn" title="Delete Selected">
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

    <!-- Khesra-Wise All Lands Modal (Expand/Collapse for All Devices - Admin & Privileged Only) -->
    <div class="modal fade" id="landownerLandsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header text-white" style="background-color: var(--sidebar-bg);">
                    <div>
                        <h6 class="modal-title fw-bold mb-0"><i class="fas fa-layer-group me-2"></i> Landowner Lands
                            (Khesra-Wise)</h6>
                        <small class="opacity-75" id="loLandsModalSubtitle"></small>
                    </div>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light p-3 p-md-4" id="loLandsModalBody">
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-spinner fa-spin fa-2x mb-2"></i><br>Loading Lands...
                    </div>
                </div>
                <div class="modal-footer bg-white border-top-0">
                    <button type="button" class="btn btn-secondary btn-sm px-4 rounded-pill fw-bold"
                        data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- View Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" style="color: var(--sidebar-bg);"><i
                            class="fas fa-eye me-2 text-info"></i> Landowner Overview</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <h6 class="fw-bold text-primary mb-3">System IDs</h6>
                                <p class="mb-1"><strong>Owner ID:</strong> <span id="v_lo_id"
                                        class="text-dark"></span></p>
                                <p class="mb-0"><strong>Land ID:</strong> <span id="v_land_id"
                                        class="text-danger fw-bold"></span></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light h-100">
                                <h6 class="fw-bold text-primary mb-3">Agent &amp; Branch Info</h6>
                                <p class="mb-1"><strong>Branch:</strong> <span id="v_branch" class="text-dark"></span>
                                </p>
                                <p class="mb-0"><strong>Agent:</strong> <span id="v_agent" class="text-dark"></span>
                                </p>
                            </div>
                        </div>

                        <div class="col-12 mt-4">
                            <h6 class="fw-bold text-secondary border-bottom pb-2">Personal Information</h6>
                        </div>
                        <div class="col-6 col-md-4">
                            <p class="small text-muted mb-0">Name</p>
                            <h6 class="fw-bold" id="v_name"></h6>
                        </div>
                        <div class="col-6 col-md-4">
                            <p class="small text-muted mb-0">Mobile</p>
                            <h6 class="fw-bold" id="v_mobile"></h6>
                        </div>
                        <div class="col-12 col-md-4">
                            <p class="small text-muted mb-0">Aadhar/PAN</p>
                            <h6 class="fw-bold" id="v_docs"></h6>
                        </div>

                        <div class="col-12 mt-3">
                            <h6 class="fw-bold text-secondary border-bottom pb-2">Land Specifications</h6>
                        </div>
                        <div class="col-6">
                            <p class="small text-muted mb-0">Khesra (Old/New)</p>
                            <h6 class="fw-bold" id="v_khesra"></h6>
                        </div>
                        <div class="col-6">
                            <p class="small text-muted mb-0">Khata (Old/New)</p>
                            <h6 class="fw-bold" id="v_khata"></h6>
                        </div>
                        <div class="col-12">
                            <p class="small text-muted mb-0">Rakwa Measurement</p>
                            <h6 class="fw-bold text-primary" id="v_rakwa"></h6>
                        </div>
                        <div class="col-12">
                            <p class="small text-muted mb-0">Chauhaddi</p>
                            <div class="p-2 border rounded bg-light" style="font-size:12px;" id="v_chauhaddi"></div>
                        </div>

                        <div class="col-12 mt-3">
                            <h6 class="fw-bold text-secondary border-bottom pb-2">Financials</h6>
                        </div>
                        <div class="col-6">
                            <p class="small text-muted mb-0">Total Land Value</p>
                            <h6 class="fw-bold text-success" id="v_land_value"></h6>
                        </div>
                        <div class="col-6">
                            <p class="small text-muted mb-0">Agent Commission</p>
                            <h6 class="fw-bold text-danger" id="v_agent_comm"></h6>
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

    <!-- Add/Edit Modal -->
    <div class="modal fade" id="landownerModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom-0">
                    <h5 class="modal-title fw-bold" id="modalTitle" style="color: var(--sidebar-bg);"><i
                            class="fas fa-map-marked-alt me-2 text-primary"></i> Register Landowner</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <form id="loForm" enctype="multipart/form-data">
                        <input type="hidden" id="edit_id">

                        <ul class="nav nav-tabs px-3 px-md-4 pt-3 bg-light" role="tablist">
                            <li class="nav-item"><button class="nav-link active fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-personal" type="button">1. Personal &amp; Bank</button></li>
                            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-land" type="button">2. Land &amp; Finance</button></li>
                            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-nominee" type="button">3. Nominee Info</button></li>
                            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-docs" type="button">4. Documents</button></li>
                        </ul>

                        <div class="tab-content p-3 p-md-4">
                            <!-- TAB 1: PERSONAL & BANK -->
                            <div class="tab-pane fade show active" id="tab-personal">
                                <div class="row mb-4 p-3 bg-white border border-primary rounded shadow-sm align-items-center"
                                    id="aadharCheckSection">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label text-primary fw-bold mb-1"><i
                                                class="fas fa-id-card me-1"></i> Aadhar Number (12 Digits)</label>
                                        <input type="text" name="lo_aadhar" id="check_aadhar_no"
                                            class="form-control fw-bold " maxlength="12" inputmode="numeric"
                                            placeholder="Enter 12 Digit Aadhar Number (Auto-checks)">
                                    </div>
                                    <div class="col-12 col-md-6 mt-2 mt-md-4" id="aadharCheckMsg"></div>
                                </div>

                                <div class="row g-3 mb-4 pb-3 border-bottom" id="standardFormFields">
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label text-secondary small">Select Company <span
                                                class="text-danger">*</span></label>
                                        <select name="company_id" id="f_company" class="form-select req-field" required>
                                            <option value="">-- Select Company --</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label text-secondary small">Select Branch</label>
                                        <select name="branch_id" id="f_branch" class="form-select" disabled>
                                            <option value="">-- Select Branch --</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label text-secondary small">Select Phase <span
                                                class="text-danger">*</span></label>
                                        <select name="phase_id" id="f_phase" class="form-select req-field" disabled
                                            required>
                                            <option value="">-- Select Phase --</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <label class="form-label text-secondary small mb-1">Select Agent
                                                (Optional)</label>
                                            <button type="button" class="btn btn-xs btn-primary py-0 px-2 mb-1 fw-bold"
                                                id="openQuickAgentModalBtn" title="Add New Agent">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </div>
                                        <select name="agent_id" id="f_agent" class="form-select" disabled>
                                            <option value="">-- Select Agent --</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Land Owner Name <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="land_owner_name" class="form-control req-field" id="f_name"
                                            required></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Father's Name <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="father_name" class="form-control req-field" id="f_father" required>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Date of Birth <span
                                                class="text-danger">*</span></label><input type="date" name="lo_dob"
                                            class="form-control req-field" id="f_dob" required></div>
                                    <div class="col-6 col-md-4">
                                        <label class="form-label text-secondary small">Gender <span
                                                class="text-danger">*</span></label>
                                        <div class="d-flex mt-1">
                                            <div class="form-check me-3"><input class="form-check-input req-field"
                                                    type="radio" name="gender" value="Male" id="lo_g_m"
                                                    required><label class="form-check-label" for="lo_g_m">Male</label>
                                            </div>
                                            <div class="form-check me-3"><input class="form-check-input req-field"
                                                    type="radio" name="gender" value="Female" id="lo_g_f"
                                                    required><label class="form-check-label" for="lo_g_f">Female</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <label class="form-label text-secondary small">Marital Status <span
                                                class="text-danger">*</span></label>
                                        <div class="d-flex flex-wrap mt-1">
                                            <div class="form-check me-3"><input class="form-check-input req-field"
                                                    type="radio" name="marital_status" value="Married" id="lo_ms_m"
                                                    required><label class="form-check-label"
                                                    for="lo_ms_m">Married</label></div>
                                            <div class="form-check me-3"><input class="form-check-input req-field"
                                                    type="radio" name="marital_status" value="Unmarried"
                                                    id="lo_ms_u" required><label class="form-check-label"
                                                    for="lo_ms_u">Unmarried</label></div>
                                            <div class="form-check me-3"><input class="form-check-input req-field"
                                                    type="radio" name="marital_status" value="Other" id="lo_ms_o"
                                                    required><label class="form-check-label" for="lo_ms_o">Other</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4 d-none" id="lo_spouse_div"><label
                                            class="form-label text-secondary small">Spouse's Name</label><input
                                            type="text" name="spouse_name" class="form-control" id="f_spouse"></div>
                                    <div class="col-12 col-sm-6 col-md-4 d-none" id="lo_anniversary_div"><label
                                            class="form-label text-secondary small">Anniversary Date</label><input
                                            type="date" name="anniversary_date" class="form-control" id="f_doa">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">PAN Number <span
                                                class="text-danger">*</span></label><input type="text" name="lo_pan"
                                            class="form-control text-uppercase req-field" id="f_pan" maxlength="10"
                                            required></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Mobile No.
                                            1 <span class="text-danger">*</span></label><input type="text"
                                            name="mobile1" class="form-control req-field" id="f_mob1" maxlength="10"
                                            inputmode="numeric" required></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Mobile No.
                                            2 </label><input type="text" name="mobile2" class="form-control "
                                            id="f_mob2" maxlength="10" inputmode="numeric"></div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Email ID</label><input type="email"
                                            name="email" class="form-control" id="f_email"></div>
                                </div>

                                <h6 class="text-primary fw-bold border-bottom pb-2 mt-4 mb-3"><i
                                        class="fas fa-map-marker-alt me-1"></i> Communication Address <span
                                        class="text-danger">*</span></h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Ward
                                            No/House No. <span class="text-danger">*</span></label><input type="text"
                                            name="comm_ward_no" class="form-control comm-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Mohalla/Village <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_mohalla" class="form-control comm-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Panchayat
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="comm_panchayat" class="form-control comm-field req-field" required>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Post Office
                                            (P.O) <span class="text-danger">*</span></label><input type="text"
                                            name="comm_po" class="form-control comm-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Police
                                            Station (P.S) <span class="text-danger">*</span></label><input type="text"
                                            name="comm_ps" class="form-control comm-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_block" class="form-control comm-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">District
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="comm_district" class="form-control comm-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="comm_state" class="form-control comm-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Pincode
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="comm_pincode" class="form-control comm-field req-field" maxlength="6"
                                            inputmode="numeric" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Landmark
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="comm_landmark" class="form-control comm-field req-field" required></div>
                                </div>

                                <div
                                    class="d-flex flex-wrap justify-content-between align-items-end border-bottom pb-2 mt-4 mb-3 gap-2">
                                    <h6 class="text-info fw-bold mb-0"><i class="fas fa-home me-1"></i> Correspondence
                                        Address <span class="text-danger">*</span></h6>
                                    <div class="form-check">
                                        <input class="form-check-input shadow-sm" type="checkbox" id="sameAsComm"
                                            style="cursor: pointer;">
                                        <label class="form-check-label fw-bold text-dark small" for="sameAsComm"
                                            style="cursor: pointer;">Same as Communication</label>
                                    </div>
                                </div>
                                <div class="row g-3 mb-4">
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Ward
                                            No/House No. <span class="text-danger">*</span></label><input type="text"
                                            name="corr_ward_no" class="form-control corr-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Mohalla/Village <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_mohalla" class="form-control corr-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Panchayat
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_panchayat" class="form-control corr-field req-field" required>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Post Office
                                            (P.O) <span class="text-danger">*</span></label><input type="text"
                                            name="corr_po" class="form-control corr-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Police
                                            Station (P.S) <span class="text-danger">*</span></label><input type="text"
                                            name="corr_ps" class="form-control corr-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Block/Circle <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_block" class="form-control corr-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">District
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_district" class="form-control corr-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">State <span
                                                class="text-danger">*</span></label><input type="text"
                                            name="corr_state" class="form-control corr-field req-field" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Pincode
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_pincode" class="form-control corr-field req-field" maxlength="6"
                                            inputmode="numeric" required></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Landmark
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="corr_landmark" class="form-control corr-field req-field" required></div>
                                </div>

                                <div
                                    class="d-flex justify-content-between align-items-center border-bottom pb-2 mt-4 mb-3">
                                    <h6 class="text-primary fw-bold mb-0"><i class="fas fa-university me-1"></i> Bank
                                        Details <span class="text-danger">*</span></h6>
                                    <button type="button" class="btn btn-sm btn-outline-primary fw-bold"
                                        id="addBankRowBtn">
                                        <i class="fas fa-plus"></i><span class="d-none d-sm-inline ms-1">Add Bank</span>
                                    </button>
                                </div>
                                <div id="bankRowsContainer"></div>
                            </div>

                            <!-- TAB 2: LAND & FINANCE -->
                            <div class="tab-pane fade" id="tab-land">
                                <div class="row g-3 mb-4 pb-3 border-bottom">
                                    <div class="col-6 col-md-4"><label
                                            class="form-label text-secondary small">Halka</label><input type="text"
                                            name="halka" class="form-control" id="f_halka"></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Mauza
                                            Name</label><input type="text" name="mauze_name" class="form-control"
                                            id="f_mauza"></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Thana
                                            No.</label><input type="text" name="thana_no" class="form-control"
                                            id="f_thana"></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Jamabandi
                                            (Old)</label><input type="text" name="jamabandi_old" class="form-control"
                                            id="f_jama_old"></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Jamabandi
                                            (Comp.)</label><input type="text" name="jamabandi_computerized"
                                            class="form-control" id="f_jama_comp"></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Agreement
                                            Date</label><input type="date" name="agree_date" class="form-control"
                                            id="f_agr_date"></div>
                                </div>

                                <h6 class="text-primary fw-bold mb-3">Land Measurement</h6>
                                <div class="row g-3 p-3 bg-light rounded border mb-4">
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Old
                                            Khata</label><input type="text" name="khata[old_khata]"
                                            class="form-control" id="f_kha_old"></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">New
                                            Khata</label><input type="text" name="khata[new_khata]"
                                            class="form-control" id="f_kha_new"></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Old
                                            Khesra</label><input type="text" name="khesra_no[old_khesra_no]"
                                            class="form-control" id="f_kh_old"></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">New
                                            Khesra</label><input type="text" name="khesra_no[new_khesra_no]"
                                            class="form-control" id="f_kh_new"></div>

                                    <div class="col-12 mt-3"><label class="form-label text-secondary small fw-bold">Rakwa
                                            Details</label></div>
                                    <div class="col-4 col-md-2"><label
                                            class="form-label text-secondary small">Bigha</label><input type="number"
                                            step="any" name="rakuwa[bigha]" class="form-control" id="f_r_big">
                                    </div>
                                    <div class="col-4 col-md-2"><label
                                            class="form-label text-secondary small">Kattha</label><input type="number"
                                            step="any" name="rakuwa[kattha]" class="form-control" id="f_r_kat">
                                    </div>
                                    <div class="col-4 col-md-2"><label
                                            class="form-label text-secondary small">Dhoor</label><input type="number"
                                            step="any" name="rakuwa[dhoor]" class="form-control" id="f_r_dho">
                                    </div>
                                    <div class="col-4 col-md-2"><label
                                            class="form-label text-secondary small">Kanma</label><input type="number"
                                            step="any" name="rakuwa[kanma]" class="form-control" id="f_r_kan">
                                    </div>
                                    <div class="col-4 col-md-2"><label
                                            class="form-label text-secondary small">Dismil</label><input type="number"
                                            step="any" name="rakuwa[dismil]" class="form-control" id="f_r_dis">
                                    </div>
                                    <div class="col-4 col-md-2"><label class="form-label text-secondary small">Sq.
                                            Feet</label><input type="number" step="any" name="rakuwa[squarefeet]"
                                            class="form-control" id="f_r_sqf"></div>

                                    <div class="col-12 mt-3"><label
                                            class="form-label text-secondary small fw-bold">Chauhaddi</label></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">North</label><input type="text"
                                            name="chauhaddi[north]" class="form-control" id="f_c_n"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">South</label><input type="text"
                                            name="chauhaddi[south]" class="form-control" id="f_c_s"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">East</label><input type="text"
                                            name="chauhaddi[east]" class="form-control" id="f_c_e"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">West</label><input type="text"
                                            name="chauhaddi[west]" class="form-control" id="f_c_w"></div>
                                </div>

                                <h6 class="text-primary fw-bold mb-3">Financials</h6>
                                <div class="row g-3">
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Rate Per
                                            Katha</label><input type="number" step="0.01" name="rate_per_katha"
                                            class="form-control" id="f_rate"></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Total Land
                                            Value</label><input type="number" step="0.01" name="total_land_value"
                                            class="form-control" id="f_tot_val"></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Agent
                                            Rate/Katha</label><input type="number" step="0.01"
                                            name="agent_rate_per_katha" class="form-control" id="f_ag_rate"></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Agent Total
                                            Comm.</label><input type="number" step="0.01"
                                            name="agent_total_land_value" class="form-control" id="f_ag_tot"></div>
                                </div>
                            </div>

                            <!-- TAB 3: NOMINEE -->
                            <div class="tab-pane fade" id="tab-nominee">
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Nominee Name</label><input
                                            type="text" name="nominee_name" class="form-control"></div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Relation</label><input type="text"
                                            name="nominee_relation" class="form-control"></div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Father's Name</label><input
                                            type="text" name="nominee_father_name" class="form-control"></div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Date of Birth</label><input
                                            type="date" name="nominee_dob" class="form-control"></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Mobile
                                            No</label><input type="text" name="nominee_mobile" class="form-control"
                                            maxlength="10" inputmode="numeric"></div>
                                    <div class="col-6 col-md-4"><label class="form-label text-secondary small">Alt.
                                            Mobile</label><input type="text" name="nominee_alternate_mobile"
                                            class="form-control" maxlength="10" inputmode="numeric"></div>
                                    <div class="col-12 col-md-4"><label class="form-label text-secondary small">Email
                                            Id</label><input type="email" name="nominee_email" class="form-control">
                                    </div>
                                    <div class="col-6"><label class="form-label text-secondary small">Aadhar
                                            No.</label><input type="text" name="nominee_aadhar" class="form-control"
                                            maxlength="12" inputmode="numeric"></div>
                                    <div class="col-6"><label class="form-label text-secondary small">PAN
                                            No.</label><input type="text" name="nominee_pan"
                                            class="form-control text-uppercase" maxlength="10"></div>

                                    <div class="col-12 mt-3">
                                        <h6 class="text-primary fw-bold border-bottom pb-2 mb-0"><i
                                                class="fas fa-map-marker-alt me-1"></i> Nominee Communication Address</h6>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Ward
                                            No/House No.</label><input type="text" name="nom_comm_ward_no"
                                            class="form-control nom-comm-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Mohalla/Village</label><input
                                            type="text" name="nom_comm_mohalla" class="form-control nom-comm-field">
                                    </div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Panchayat</label><input type="text"
                                            name="nom_comm_panchayat" class="form-control nom-comm-field"></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Post Office
                                            (P.O)</label><input type="text" name="nom_comm_po"
                                            class="form-control nom-comm-field"></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Police
                                            Station (P.S)</label><input type="text" name="nom_comm_ps"
                                            class="form-control nom-comm-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Block/Circle</label><input
                                            type="text" name="nom_comm_block" class="form-control nom-comm-field">
                                    </div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">District</label><input type="text"
                                            name="nom_comm_district" class="form-control nom-comm-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">State</label><input type="text"
                                            name="nom_comm_state" class="form-control nom-comm-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Pincode</label><input type="text"
                                            name="nom_comm_pincode" class="form-control nom-comm-field" maxlength="6"
                                            inputmode="numeric"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Landmark</label><input type="text"
                                            name="nom_comm_landmark" class="form-control nom-comm-field"></div>

                                    <div
                                        class="col-12 mt-4 d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-0 gap-2">
                                        <h6 class="text-info fw-bold mb-0"><i class="fas fa-home me-1"></i> Nominee
                                            Correspondence Address</h6>
                                        <div class="form-check">
                                            <input class="form-check-input shadow-sm" type="checkbox" id="nomSameAsComm"
                                                style="cursor: pointer;">
                                            <label class="form-check-label fw-bold text-dark small" for="nomSameAsComm"
                                                style="cursor: pointer;">Same as Communication</label>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Ward
                                            No/House No.</label><input type="text" name="nom_corr_ward_no"
                                            class="form-control nom-corr-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Mohalla/Village</label><input
                                            type="text" name="nom_corr_mohalla" class="form-control nom-corr-field">
                                    </div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Panchayat</label><input type="text"
                                            name="nom_corr_panchayat" class="form-control nom-corr-field"></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Post Office
                                            (P.O)</label><input type="text" name="nom_corr_po"
                                            class="form-control nom-corr-field"></div>
                                    <div class="col-6 col-md-3"><label class="form-label text-secondary small">Police
                                            Station (P.S)</label><input type="text" name="nom_corr_ps"
                                            class="form-control nom-corr-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Block/Circle</label><input
                                            type="text" name="nom_corr_block" class="form-control nom-corr-field">
                                    </div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">District</label><input type="text"
                                            name="nom_corr_district" class="form-control nom-corr-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">State</label><input type="text"
                                            name="nom_corr_state" class="form-control nom-corr-field"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Pincode</label><input type="text"
                                            name="nom_corr_pincode" class="form-control nom-corr-field" maxlength="6"
                                            inputmode="numeric"></div>
                                    <div class="col-6 col-md-3"><label
                                            class="form-label text-secondary small">Landmark</label><input type="text"
                                            name="nom_corr_landmark" class="form-control nom-corr-field"></div>
                                </div>
                            </div>

                            <!-- TAB 4: DOCUMENTS -->
                            <div class="tab-pane fade" id="tab-docs">
                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3">Landowner Documents</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Aadhar (.pdf)</label><input
                                            type="file" name="aadhar_pdf" class="form-control form-control-sm"
                                            accept=".pdf">
                                        <div id="link_aadhar_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">PAN (.pdf) </label><input
                                            type="file" name="pan_pdf" class="form-control form-control-sm "
                                            accept=".pdf">
                                        <div id="link_pan_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Bank Passbook (.pdf) </label><input
                                            type="file" name="bank_passbook_pdf" class="form-control form-control-sm "
                                            accept=".pdf">
                                        <div id="link_bank_passbook_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Passport Photo (Img) </label><input
                                            type="file" name="passport_photo" class="form-control form-control-sm"
                                            accept="image/*">
                                        <div id="link_passport_photo"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Signature (Img)</label><input
                                            type="file" name="sign" class="form-control form-control-sm"
                                            accept="image/*">
                                        <div id="link_sign"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Khatiyaan (.pdf)</label><input
                                            type="file" name="khatiyaan_pdf" class="form-control form-control-sm"
                                            accept=".pdf">
                                        <div id="link_khatiyaan_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Jamabandi (.pdf)</label><input
                                            type="file" name="jamabandi_pdf" class="form-control form-control-sm"
                                            accept=".pdf">
                                        <div id="link_jamabandi_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">LO Agreement (.pdf)</label><input
                                            type="file" name="lo_agreement_pdf" class="form-control form-control-sm"
                                            accept=".pdf">
                                        <div id="link_lo_agreement_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Registry Deed (.pdf)</label><input
                                            type="file" name="registry_deed_pdf" class="form-control form-control-sm"
                                            accept=".pdf">
                                        <div id="link_registry_deed_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Link Deed (.pdf)</label><input
                                            type="file" name="link_deed_pdf" class="form-control form-control-sm"
                                            accept=".pdf">
                                        <div id="link_link_deed_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Final Deed (.pdf)</label><input
                                            type="file" name="final_deed_pdf" class="form-control form-control-sm"
                                            accept=".pdf">
                                        <div id="link_final_deed_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-3"><label
                                            class="form-label text-secondary small">Other Doc (.pdf)</label><input
                                            type="file" name="other_pdf" class="form-control form-control-sm"
                                            accept=".pdf">
                                        <div id="link_other_pdf"></div>
                                    </div>
                                </div>

                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3">Nominee Documents</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Aadhar (.pdf)</label><input
                                            type="file" name="nom_aadhar_pdf" class="form-control form-control-sm"
                                            accept=".pdf">
                                        <div id="link_nom_aadhar_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee PAN (.pdf)</label><input
                                            type="file" name="nom_pan_pdf" class="form-control form-control-sm"
                                            accept=".pdf">
                                        <div id="link_nom_pan_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Bank Passbook</label><input
                                            type="file" name="nom_bank_passbook_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_nom_bank_passbook_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Passport (.pdf)</label><input
                                            type="file" name="nom_passport_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_nom_passport_pdf"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Photo (Img)</label><input
                                            type="file" name="nom_passport_photo"
                                            class="form-control form-control-sm" accept="image/*">
                                        <div id="link_nom_passport_photo"></div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4"><label
                                            class="form-label text-secondary small">Nominee Other Doc</label><input
                                            type="file" name="nom_other_pdf" class="form-control form-control-sm"
                                            accept=".pdf">
                                        <div id="link_nom_other_pdf"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            class="modal-footer bg-light border-top-0 d-flex justify-content-between align-items-center gap-2">
                            <button type="button" class="btn btn-secondary px-3 px-md-4"
                                data-bs-dismiss="modal">Cancel</button>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-secondary px-3 px-md-4 d-none"
                                    id="loPrevBtn">
                                    <i class="fas fa-arrow-left"></i><span
                                        class="d-none d-sm-inline ms-1">Previous</span>
                                </button>
                                <button type="button" class="btn btn-primary px-3 px-md-4 fw-bold shadow-sm"
                                    id="loSaveNextBtn">
                                    <span>Save &amp; Next</span><i class="fas fa-arrow-right ms-1"></i>
                                </button>
                                <button type="submit" class="btn text-white px-4 px-md-5 shadow-sm fw-medium d-none"
                                    style="background-color: var(--brand-primary);" id="saveBtn">Save
                                    Landowner</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Aadhar Autofill Confirmation Modal -->
    <div class="modal fade" id="aadharAutofillModal" data-bs-backdrop="static" tabindex="-1"
        style="z-index: 1075;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white py-2">
                    <h6 class="modal-title fw-bold mb-0"><i class="fas fa-user-check me-1"></i> Existing Record Found
                    </h6>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="mb-1 text-muted small">A previous record was found for:</p>
                    <h5 class="fw-bold text-dark mb-3" id="autofillOwnerName"></h5>
                    <p class="mb-0 small">Do you want to autofill all details into this form?</p>
                </div>
                <div class="modal-footer border-top-0 justify-content-center pb-3">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary px-4 fw-bold" id="confirmAutofillBtn">Yes,
                        Autofill</button>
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

    <!-- Response Modal -->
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

    <!-- Quick Add Agent Modal -->
    <div class="modal fade" id="quickAgentModal" data-bs-backdrop="static" tabindex="-1" style="z-index: 1065;">
        <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2"></i> Quick Add Agent</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <form id="quickAgentForm" enctype="multipart/form-data">
                        <input type="hidden" name="quick_add" value="1">
                        <input type="hidden" name="company_id" id="qa_company_id">
                        <input type="hidden" name="branch_id" id="qa_branch_id">
                        <input type="hidden" name="phase_id" id="qa_phase_id">

                        <h6 class="text-primary fw-bold border-bottom pb-2 mb-3">1. Personal Information</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-4"><label class="form-label small">Joining Date <span
                                        class="text-danger">*</span></label><input type="date" name="joining_date"
                                    id="qa_joining_date" class="form-control req-qa" required></div>
                            <div class="col-6 col-md-4"><label class="form-label small">Full Name <span
                                        class="text-danger">*</span></label><input type="text" name="full_name"
                                    class="form-control req-qa" required></div>
                            <div class="col-6 col-md-4"><label class="form-label small">Father's Name <span
                                        class="text-danger">*</span></label><input type="text" name="father_name"
                                    class="form-control req-qa" required></div>
                            <div class="col-6 col-md-4"><label class="form-label small">Date of Birth <span
                                        class="text-danger">*</span></label><input type="date" name="dob"
                                    class="form-control req-qa" required></div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small">Gender <span class="text-danger">*</span></label>
                                <div class="d-flex mt-1">
                                    <div class="form-check me-3"><input class="form-check-input req-qa" type="radio"
                                            name="gender" value="Male" id="qa_g_m" required><label
                                            class="form-check-label" for="qa_g_m">Male</label></div>
                                    <div class="form-check me-3"><input class="form-check-input req-qa" type="radio"
                                            name="gender" value="Female" id="qa_g_f" required><label
                                            class="form-check-label" for="qa_g_f">Female</label></div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small">Marital Status <span
                                        class="text-danger">*</span></label>
                                <div class="d-flex flex-wrap mt-1">
                                    <div class="form-check me-3"><input class="form-check-input req-qa" type="radio"
                                            name="marital_status" value="Married" id="qa_ms_m" required><label
                                            class="form-check-label" for="qa_ms_m">Married</label></div>
                                    <div class="form-check me-3"><input class="form-check-input req-qa" type="radio"
                                            name="marital_status" value="Unmarried" id="qa_ms_u" required><label
                                            class="form-check-label" for="qa_ms_u">Unmarried</label></div>
                                    <div class="form-check me-3"><input class="form-check-input req-qa" type="radio"
                                            name="marital_status" value="Other" id="qa_ms_o" required><label
                                            class="form-check-label" for="qa_ms_o">Other</label></div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 d-none" id="qa_spouse_div"><label
                                    class="form-label small">Spouse's Name</label><input type="text"
                                    name="spouse_name" class="form-control"></div>
                            <div class="col-6 col-md-4 d-none" id="qa_anniversary_div"><label
                                    class="form-label small">Anniversary Date</label><input type="date"
                                    name="anniversary_date" class="form-control"></div>
                            <div class="col-6 col-md-4"><label class="form-label small">Contact No. <span
                                        class="text-danger">*</span></label><input type="text" name="contact_no"
                                    class="form-control req-qa" maxlength="10" inputmode="numeric" required></div>
                            <div class="col-6 col-md-4"><label class="form-label small">Alternate No. <span
                                        class="text-danger">*</span></label><input type="text" name="alternate_no"
                                    class="form-control req-qa" maxlength="10" inputmode="numeric" required></div>
                            <div class="col-6 col-md-4"><label class="form-label small">Aadhar No. <span
                                        class="text-danger">*</span></label><input type="text" name="aadhar_no"
                                    class="form-control req-qa" maxlength="12" inputmode="numeric" required></div>
                            <div class="col-6 col-md-4"><label class="form-label small">PAN No.</label><input
                                    type="text" name="pan_no" class="form-control text-uppercase"
                                    maxlength="10"></div>
                        </div>

                        <h6 class="text-primary fw-bold border-bottom pb-2 mb-3">2. Communication Address <span
                                class="text-danger">*</span></h6>
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3"><label class="form-label small">Ward No/House No. <span
                                        class="text-danger">*</span></label><input type="text" name="comm_ward_no"
                                    class="form-control qa-comm-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Mohalla/Village <span
                                        class="text-danger">*</span></label><input type="text" name="comm_mohalla"
                                    class="form-control qa-comm-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Panchayat <span
                                        class="text-danger">*</span></label><input type="text"
                                    name="comm_panchayat" class="form-control qa-comm-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Post Office (P.O) <span
                                        class="text-danger">*</span></label><input type="text" name="comm_po"
                                    class="form-control qa-comm-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Police Station (P.S) <span
                                        class="text-danger">*</span></label><input type="text" name="comm_ps"
                                    class="form-control qa-comm-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Block/Circle <span
                                        class="text-danger">*</span></label><input type="text" name="comm_block"
                                    class="form-control qa-comm-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">District <span
                                        class="text-danger">*</span></label><input type="text" name="comm_district"
                                    class="form-control qa-comm-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">State <span
                                        class="text-danger">*</span></label><input type="text" name="comm_state"
                                    class="form-control qa-comm-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Pincode <span
                                        class="text-danger">*</span></label><input type="text" name="comm_pincode"
                                    class="form-control qa-comm-field req-qa" maxlength="6" inputmode="numeric"
                                    required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Landmark <span
                                        class="text-danger">*</span></label><input type="text" name="comm_landmark"
                                    class="form-control qa-comm-field req-qa" required></div>
                        </div>

                        <div
                            class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-3 gap-2">
                            <h6 class="text-info fw-bold mb-0">3. Correspondence Address <span
                                    class="text-danger">*</span></h6>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="qaSameAsComm"
                                    style="cursor:pointer;">
                                <label class="form-check-label small fw-bold" for="qaSameAsComm"
                                    style="cursor:pointer;">Same as Communication</label>
                            </div>
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3"><label class="form-label small">Ward No/House No. <span
                                        class="text-danger">*</span></label><input type="text" name="corr_ward_no"
                                    class="form-control qa-corr-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Mohalla/Village <span
                                        class="text-danger">*</span></label><input type="text" name="corr_mohalla"
                                    class="form-control qa-corr-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Panchayat <span
                                        class="text-danger">*</span></label><input type="text"
                                    name="corr_panchayat" class="form-control qa-corr-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Post Office (P.O) <span
                                        class="text-danger">*</span></label><input type="text" name="corr_po"
                                    class="form-control qa-corr-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Police Station (P.S) <span
                                        class="text-danger">*</span></label><input type="text" name="corr_ps"
                                    class="form-control qa-corr-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Block/Circle <span
                                        class="text-danger">*</span></label><input type="text" name="corr_block"
                                    class="form-control qa-corr-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">District <span
                                        class="text-danger">*</span></label><input type="text" name="corr_district"
                                    class="form-control qa-corr-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">State <span
                                        class="text-danger">*</span></label><input type="text" name="corr_state"
                                    class="form-control qa-corr-field req-qa" required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Pincode <span
                                        class="text-danger">*</span></label><input type="text" name="corr_pincode"
                                    class="form-control qa-corr-field req-qa" maxlength="6" inputmode="numeric"
                                    required></div>
                            <div class="col-6 col-md-3"><label class="form-label small">Landmark <span
                                        class="text-danger">*</span></label><input type="text" name="corr_landmark"
                                    class="form-control qa-corr-field req-qa" required></div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                            <h6 class="text-primary fw-bold mb-0">4. Bank Details <span class="text-danger">*</span>
                            </h6>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-bold" id="qaAddBankBtn"><i
                                    class="fas fa-plus me-1"></i> Add Bank</button>
                        </div>
                        <div id="qaBankRowsContainer" class="mb-4"></div>

                        <h6 class="text-primary fw-bold border-bottom pb-2 mb-3">5. Mandatory Documents</h6>
                        <div class="row g-3">
                            <div class="col-12 col-sm-6 col-md-3"><label class="form-label small">Aadhar (.pdf) <span
                                        class="text-danger">*</span></label><input type="file" name="aadhar_pdf"
                                    class="form-control form-control-sm req-qa" accept=".pdf" required></div>
                            <div class="col-12 col-sm-6 col-md-3"><label class="form-label small">PAN (.pdf) <span
                                        class="text-danger">*</span></label><input type="file" name="pan_pdf"
                                    class="form-control form-control-sm req-qa" accept=".pdf" required></div>
                            <div class="col-12 col-sm-6 col-md-3"><label class="form-label small">Bank Passbook (.pdf)
                                    <span class="text-danger">*</span></label><input type="file"
                                    name="bank_passbook_pdf" class="form-control form-control-sm req-qa"
                                    accept=".pdf" required></div>
                            <div class="col-12 col-sm-6 col-md-3"><label class="form-label small">Passport Photo <span
                                        class="text-danger">*</span></label><input type="file"
                                    name="passport_photo" class="form-control form-control-sm req-qa" accept="image/*"
                                    required></div>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-secondary px-4"
                                data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary px-4 fw-bold" id="qaSaveBtn">Save &amp;
                                Select Agent</button>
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
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

    <script>
        $(document).ready(function() {
            let mode = 'add';
            let globalContext = null;
            let isAdminPower = false;
            let canToggleStatus = false;
            let canApprove = false;
            let canReject = false;
            let pendingAutofillData = null;
            let aadharDebounceTimer = null;
            let lastCheckedAadhar = '';
            let activeToggleSwitch = null;
            let mobileSearchTimer = null;
            window.isLoEditLoading = false;

            const LO_TABS = ['#tab-personal', '#tab-land', '#tab-nominee', '#tab-docs'];

            // Dynamic RBAC attributes
            $('[data-permission-dynamic]').each(function() {
                let suffix = $(this).data('permission-dynamic');
                $(this).attr('data-permission', window.rbacPrefix + '_' + suffix);
            });

            // ========================================================
            // 1. GLOBAL CONTEXT & ADMIN POWER CHECK
            // ========================================================
            $.get('/api/v1/context', function(res) {
                globalContext = res;
                let roleLevel = (res.role_level || '').toLowerCase();
                let adminModules = res.module_admin_powers || res.privileged_modules || [];

                isAdminPower = Boolean(
                    res.is_god || ['ceo', 'director', 'admin', 'developer', 'delegated_admin',
                        'scoped_admin'
                    ].includes(roleLevel) ||
                    adminModules.includes('*') ||
                    adminModules.includes('landowner') ||
                    adminModules.includes('landowners') ||
                    adminModules.includes('landowner_dir')
                );

                let perms = res.permissions || [];
                canApprove = Boolean(isAdminPower || perms.includes(window.rbacPrefix + '_approve') || perms
                    .includes('landowner_approve'));
                canReject = Boolean(isAdminPower || perms.includes(window.rbacPrefix + '_reject') || perms
                    .includes('landowner_reject'));
                canToggleStatus = Boolean(isAdminPower || canApprove || canReject);

                if (isAdminPower) {
                    $('#bulkPermanentDeleteBtn').removeClass('d-none');
                    $('#globalFilterCard').show();
                    loadFilterCompanies();
                } else {
                    $('#globalFilterCard').hide();
                }

                if (typeof table !== 'undefined' && table) {
                    table.ajax.reload(null, false);
                }
            });

            // ========================================================
            // 2. INLINE VALIDATION ERROR HELPERS
            // ========================================================
            function clearFormErrors(scope = '#loForm') {
                $(`${scope} .field-error-msg`).remove();
                $(`${scope} .is-invalid`).removeClass('is-invalid');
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

            $(document).on('input change',
                '#loForm input, #loForm select, #quickAgentForm input, #quickAgentForm select',
                function() {
                    $(this).removeClass('is-invalid');
                    $(this).closest('[class*="col-"]').find('.field-error-msg').remove();
                });

            // ========================================================
            // 3. TOP LIVE FILTERS (Admin & Privileged Only)
            // ========================================================
            function loadFilterCompanies() {
                $.get('/api/v1/landowners/dropdown/companies', function(res) {
                    let opts = '<option value="">All Companies</option>';
                    if (res.data) res.data.forEach(c => opts +=
                        `<option value="${c.id}">${c.company_name}</option>`);
                    $('#filter_company').html(opts);
                });
            }

            $('#filter_company').change(function() {
                let cid = $(this).val();
                $('#filter_branch').html('<option value="">All Branches</option>').prop('disabled', !cid);
                $('#filter_phase').html('<option value="">All Phases</option>').prop('disabled', !cid);
                if (cid) {
                    $.get(`/api/v1/landowners/dropdown/branches?company_id=${cid}`, function(res) {
                        let opts =
                            '<option value="">All Branches</option><option value="HO">Head Office</option>';
                        if (res.data) res.data.forEach(b => opts +=
                            `<option value="${b.id}">${b.branch_name}</option>`);
                        $('#filter_branch').html(opts).prop('disabled', false);
                    });
                    $.get(`/api/v1/landowners/dropdown/phases?company_id=${cid}`, function(res) {
                        let opts = '<option value="">All Phases</option>';
                        if (res.data) res.data.forEach(p => opts +=
                            `<option value="${p.id}">${p.phase_name}</option>`);
                        $('#filter_phase').html(opts).prop('disabled', false);
                    });
                }
                table.ajax.reload();
            });

            $('#filter_branch').change(function() {
                let cid = $('#filter_company').val();
                let bid = $(this).val();
                let url = `/api/v1/landowners/dropdown/phases?company_id=${cid}`;
                if (bid && bid !== 'HO') url += `&branch_id=${bid}`;
                $.get(url, function(res) {
                    let opts = '<option value="">All Phases</option>';
                    if (res.data) res.data.forEach(p => opts +=
                        `<option value="${p.id}">${p.phase_name}</option>`);
                    $('#filter_phase').html(opts).prop('disabled', false);
                });
                table.ajax.reload();
            });

            $('#filter_phase').change(() => table.ajax.reload());

            $('#resetFiltersBtn').click(function() {
                $('#filter_company').val('');
                $('#filter_branch').html('<option value="">All Branches</option>').prop('disabled', true);
                $('#filter_phase').html('<option value="">All Phases</option>').prop('disabled', true);
                table.ajax.reload();
            });

            // ========================================================
            // 4. FORM DROPDOWNS & MARITAL / ADDRESS SYNC
            // ========================================================
            function loadCompanies(callback = null) {
                $.get('/api/v1/landowners/dropdown/companies', function(res) {
                    let opts = '<option value="">-- Select Company --</option>';
                    if (res.data) res.data.forEach(c => opts +=
                        `<option value="${c.id}">${c.company_name}</option>`);
                    $('#f_company').html(opts);
                    if (typeof callback === 'function') callback();
                });
            }

            function loadBranches(companyId, cb = null) {
                if (!companyId) {
                    $('#f_branch').html('<option value="">-- Select Branch --</option>').prop('disabled', true);
                    $('#f_phase').html('<option value="">-- Select Phase --</option>').prop('disabled', true);
                    $('#f_agent').html('<option value="">-- Select Agent --</option>').prop('disabled', true);
                    return;
                }
                $.get(`/api/v1/landowners/dropdown/branches?company_id=${companyId}`, function(res) {
                    let opts = '<option value="">Head Office</option>';
                    if (res.data) res.data.forEach(b => opts +=
                        `<option value="${b.id}">${b.branch_name}</option>`);
                    $('#f_branch').html(opts).prop('disabled', false);
                    loadPhases(companyId, '');
                    loadDependentAgents(companyId, '');
                    if (typeof cb === 'function') cb();
                });
            }

            function loadPhases(companyId, branchId, cb = null) {
                let url = `/api/v1/landowners/dropdown/phases?company_id=${companyId}`;
                if (branchId) url += `&branch_id=${branchId}`;
                $.get(url, function(res) {
                    let opts = '<option value="">-- Select Phase --</option>';
                    if (res.data) res.data.forEach(p => opts +=
                        `<option value="${p.id}">${p.phase_name}</option>`);
                    $('#f_phase').html(opts).prop('disabled', false);
                    if (typeof cb === 'function') cb();
                });
            }

            function loadDependentAgents(companyId, branchId, selectedAgentId = null) {
                let url = `/api/v1/landowners/dropdown/agents?company_id=${companyId}`;
                if (branchId) url += `&branch_id=${branchId}`;
                $.get(url, function(res) {
                    let opts = '<option value="">-- Select Agent --</option>';
                    if (res.data) res.data.forEach(a => {
                        let label = a.display_name || `${a.full_name} (${a.agent_id})`;
                        opts += `<option value="${a.agent_id}">${label}</option>`;
                    });
                    $('#f_agent').html(opts).prop('disabled', false);
                    if (selectedAgentId) $('#f_agent').val(selectedAgentId);
                });
            }

            $('#f_company').change(function() {
                loadBranches($(this).val());
            });
            $('#f_branch').change(function() {
                loadPhases($('#f_company').val(), $(this).val());
                loadDependentAgents($('#f_company').val(), $(this).val());
            });

            $(document).on('change', '#loForm input[name="marital_status"]', function() {
                let val = $(this).val();
                if (val === 'Married') {
                    $('#lo_spouse_div, #lo_anniversary_div').removeClass('d-none');
                } else if (val === 'Other') {
                    $('#lo_spouse_div').removeClass('d-none');
                    $('#lo_anniversary_div').addClass('d-none').find('input').val('');
                } else {
                    $('#lo_spouse_div, #lo_anniversary_div').addClass('d-none').find('input').val('');
                }
            });

            $('.comm-field').on('input', function() {
                if ($('#sameAsComm').is(':checked')) {
                    $(`input[name="${$(this).attr('name').replace('comm_', 'corr_')}"]`).val($(this).val());
                }
            });
            $('#sameAsComm').change(function() {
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
                if ($('#nomSameAsComm').is(':checked')) {
                    $(`input[name="${$(this).attr('name').replace('nom_comm_', 'nom_corr_')}"]`).val($(this)
                        .val());
                }
            });
            $('#nomSameAsComm').change(function() {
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

            function fillAddressFields(addressString, prefix) {
                if (!addressString) return;
                let mappings = {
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

            // ========================================================
            // 5. MULTIPLE BANK ROWS (Landowner & Quick Agent)
            // ========================================================
            function createBankRowHtml(idx, data = {}, isFirst = false, reqClass = 'req-field') {
                return `
                <div class="bank-row border rounded p-3 mb-3 bg-light position-relative">
                    ${!isFirst ? `<button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2 remove-bank-row"><i class="fas fa-times"></i></button>` : ''}
                    <div class="row g-3">
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Account Holder Name <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][account_name]" class="form-control ${reqClass}" value="${data.account_name || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Account No. <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][account_no]" class="form-control ${reqClass}" value="${data.account_no || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Account Type <span class="text-danger">*</span></label>
                            <select name="banks[${idx}][account_type]" class="form-select ${reqClass}" required>
                                <option value="">-- Select Type --</option>
                                <option value="saving" ${(data.account_type === 'saving') ? 'selected' : ''}>Saving Account</option>
                                <option value="current" ${(data.account_type === 'current') ? 'selected' : ''}>Current Account</option>
                                <option value="cc" ${(data.account_type === 'cc') ? 'selected' : ''}>Cash Credit</option>
                                <option value="od" ${(data.account_type === 'od') ? 'selected' : ''}>Over Draft</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Bank Name <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][bank_name]" class="form-control ${reqClass}" value="${data.bank_name || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Branch Name <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][branch]" class="form-control ${reqClass}" value="${data.branch || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">IFSC Code <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][ifsc_code]" class="form-control text-uppercase ${reqClass}" value="${data.ifsc_code || ''}" required></div>
                    </div>
                </div>`;
            }

            function renderBankRows(container, banksList = [], reqClass = 'req-field') {
                $(container).empty();
                let list = (banksList && banksList.length) ? banksList : [{}];
                list.forEach((b, i) => $(container).append(createBankRowHtml(i, b, i === 0, reqClass)));
            }

            $('#addBankRowBtn').click(function() {
                let idx = $('#bankRowsContainer .bank-row').length;
                $('#bankRowsContainer').append(createBankRowHtml(idx, {}, false, 'req-field'));
            });

            $(document).on('click', '.remove-bank-row', function() {
                $(this).closest('.bank-row').remove();
            });

            // ========================================================
            // 6. TAB LOCKING & STEPPER NAVIGATION
            // ========================================================
            function isLoTabValid(tabSelector, highlight = false) {
                let valid = true,
                    checkedRadios = {};
                $(`${tabSelector} .req-field, ${tabSelector} .req-doc`).each(function() {
                    let el = $(this);
                    if (el.closest('.d-none').length) return;
                    let name = el.attr('name'),
                        ok = true;

                    if (el.attr('type') === 'radio') {
                        if (checkedRadios[name]) return;
                        checkedRadios[name] = true;
                        ok = $(`${tabSelector} [name="${name}"]:checked`).length > 0;
                    } else if (el.attr('type') === 'file') {
                        let hasNewFile = el[0].files && el[0].files.length > 0;
                        let hasOldHidden = Boolean($(`#loForm input[name="old_${name}"]`).val());
                        let hasPreview = el.next('.file-preview-wrapper').is(':visible');
                        ok = hasNewFile || hasOldHidden || hasPreview;
                    } else {
                        ok = (el.val() || '').toString().trim() !== '';
                    }

                    if (!ok) {
                        valid = false;
                        if (highlight) {
                            let lbl = el.closest('[class*="col-"]').find('label.form-label').first().text()
                                .replace('*', '').trim() || 'This field';
                            showFieldError(el, `${lbl} is required.`);
                        } else {
                            return false;
                        }
                    }
                });
                return valid;
            }

            function updateStepperFooter() {
                let activeTab = $('#landownerModal .nav-tabs .nav-link.active').attr('data-bs-target');
                let idx = LO_TABS.indexOf(activeTab);
                $('#loPrevBtn').toggleClass('d-none', idx <= 0);
                $('#loSaveNextBtn').toggleClass('d-none', idx === LO_TABS.length - 1);
                $('#saveBtn').toggleClass('d-none', idx !== LO_TABS.length - 1);
            }

            $('#landownerModal .nav-tabs button[data-bs-toggle="tab"]').on('show.bs.tab', function(e) {
                if (window.isLoEditLoading) return;
                let targetIdx = LO_TABS.indexOf($(e.target).attr('data-bs-target'));
                let currentIdx = LO_TABS.indexOf($(e.relatedTarget).attr('data-bs-target'));
                if (targetIdx > currentIdx) {
                    for (let i = 0; i < targetIdx; i++) {
                        if (!isLoTabValid(LO_TABS[i], true)) {
                            e.preventDefault();
                            showMessage(
                                'Please fill all mandatory (*) fields before moving to the next tab.',
                                'error');
                            return;
                        }
                    }
                }
            }).on('shown.bs.tab', updateStepperFooter);

            $('#loSaveNextBtn').click(function() {
                let activeTab = $('#landownerModal .nav-tabs .nav-link.active').attr('data-bs-target');
                let idx = LO_TABS.indexOf(activeTab);
                if (!isLoTabValid(activeTab, true)) {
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

                let formData = new FormData($('#loForm')[0]);
                formData.append('is_draft', '1');
                formData.append('view_type', window.currentViewType);
                if ($('#f_company').is(':disabled')) formData.append('company_id', $('#f_company').val());
                if ($('#f_branch').is(':disabled') && $('#f_branch').val()) formData.append('branch_id', $(
                    '#f_branch').val());
                if ($('#f_phase').is(':disabled') && $('#f_phase').val()) formData.append('phase_id', $(
                    '#f_phase').val());

                let id = $('#edit_id').val();
                let url = id ? `/api/v1/landowners/${id}` : '/api/v1/landowners';
                if (id) formData.append('_method', 'PUT');

                $.ajax({
                    url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        if (res.data && res.data.id) {
                            $('#edit_id').val(res.data.id);
                            mode = 'edit';
                        }
                        table.ajax.reload(null, false);
                        if (idx < LO_TABS.length - 1) {
                            $(`#landownerModal button[data-bs-target="${LO_TABS[idx + 1]}"]`)
                                .tab('show');
                        }
                    },
                    error: function(err) {
                        showMessage(err.responseJSON?.message || 'Draft save failed!', 'error');
                    },
                    complete: () => btn.prop('disabled', false).html(origHtml)
                });
            });

            $('#loPrevBtn').click(function() {
                let activeTab = $('#landownerModal .nav-tabs .nav-link.active').attr('data-bs-target');
                let idx = LO_TABS.indexOf(activeTab);
                if (idx > 0) $(`#landownerModal button[data-bs-target="${LO_TABS[idx - 1]}"]`).tab('show');
            });

            // ========================================================
            // 7. QUICK-ADD AGENT (+) MODAL LOGIC
            // ========================================================
            $('#openQuickAgentModalBtn').click(function() {
                let cid = $('#f_company').val();
                if (!cid) {
                    showMessage('Please select a Company first before adding an Agent.', 'error');
                    return;
                }
                $('#quickAgentForm')[0].reset();
                clearFormErrors('#quickAgentForm');
                $('#qa_company_id').val(cid);
                $('#qa_branch_id').val($('#f_branch').val() || '');
                $('#qa_phase_id').val($('#f_phase').val() || '');
                $('#qa_joining_date').val(new Date().toISOString().split('T')[0]);
                $('#qa_spouse_div, #qa_anniversary_div').addClass('d-none');
                renderBankRows('#qaBankRowsContainer', [{}], 'req-qa');
                $('#quickAgentModal').modal('show');
            });

            $('#qaAddBankBtn').click(function() {
                let idx = $('#qaBankRowsContainer .bank-row').length;
                $('#qaBankRowsContainer').append(createBankRowHtml(idx, {}, false, 'req-qa'));
            });

            $(document).on('change', '#quickAgentForm input[name="marital_status"]', function() {
                let val = $(this).val();
                if (val === 'Married') $('#qa_spouse_div, #qa_anniversary_div').removeClass('d-none');
                else if (val === 'Other') {
                    $('#qa_spouse_div').removeClass('d-none');
                    $('#qa_anniversary_div').addClass('d-none').find('input').val('');
                } else $('#qa_spouse_div, #qa_anniversary_div').addClass('d-none').find('input').val('');
            });

            $('.qa-comm-field').on('input', function() {
                if ($('#qaSameAsComm').is(':checked')) {
                    $(`#quickAgentForm input[name="${$(this).attr('name').replace('comm_', 'corr_')}"]`)
                        .val($(this).val());
                }
            });
            $('#qaSameAsComm').change(function() {
                if ($(this).is(':checked')) {
                    $('.qa-comm-field').each(function() {
                        $(`#quickAgentForm input[name="${$(this).attr('name').replace('comm_', 'corr_')}"]`)
                            .val($(this).val());
                    });
                    $('.qa-corr-field').prop('readonly', true).addClass('bg-light');
                } else {
                    $('.qa-corr-field').prop('readonly', false).removeClass('bg-light').val('');
                }
            });

            $('#quickAgentForm').submit(function(e) {
                e.preventDefault();
                clearFormErrors('#quickAgentForm');
                let fd = new FormData(this);
                let btn = $('#qaSaveBtn');
                btn.prop('disabled', true).text('Saving...');

                $.ajax({
                    url: '/api/v1/agents',
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        $('#quickAgentModal').modal('hide');
                        let newAgentId = res.data ? res.data.agent_id : null;
                        loadDependentAgents($('#f_company').val(), $('#f_branch').val(),
                            newAgentId);
                        showMessage(res.message || 'Agent added & selected!', 'success');
                    },
                    error: function(err) {
                        if (err.status === 422 && err.responseJSON && err.responseJSON.errors) {
                            Object.keys(err.responseJSON.errors).forEach(key => {
                                let fieldName = key.includes('.') ? key.replace(
                                    /\.(\d+)\./g, '[$1][').replace(/\.(\w+)$/,
                                    '][$1]') : key;
                                let el = $(`#quickAgentForm [name="${fieldName}"]`)
                                    .first();
                                if (el.length) showFieldError(el, err.responseJSON
                                    .errors[key][0]);
                            });
                        } else {
                            showMessage(err.responseJSON?.message || 'Error saving agent!',
                                'error');
                        }
                    },
                    complete: () => btn.prop('disabled', false).text('Save & Select Agent')
                });
            });

            // ========================================================
            // 8. AUTO-DEBOUNCE AADHAR CHECK & AUTOFILL
            // ========================================================
            function triggerAadharCheck() {
                if (mode !== 'add') return;
                let aadhar = $('#check_aadhar_no').val().replace(/\D/g, '').trim();
                $('#check_aadhar_no').val(aadhar);
                let msgBox = $('#aadharCheckMsg');

                if (aadhar.length !== 12) {
                    lastCheckedAadhar = '';
                    msgBox.empty();
                    return;
                }
                if (aadhar === lastCheckedAadhar) return;
                lastCheckedAadhar = aadhar;

                msgBox.html(
                    '<span class="text-info small"><i class="fas fa-spinner fa-spin me-1"></i>Checking...</span>'
                );
                $.post('/api/v1/landowners/check-aadhar', {
                    aadhar: aadhar
                }, function(res) {
                    if (res.status === 'success' && res.data) {
                        pendingAutofillData = res.data;
                        $('#autofillOwnerName').text(res.data.land_owner_name || 'Landowner');
                        msgBox.html(
                            '<span class="text-success small fw-bold"><i class="fas fa-check-circle me-1"></i>Record found!</span>'
                        );
                        $('#aadharAutofillModal').modal('show');
                    } else {
                        pendingAutofillData = null;
                        msgBox.html(
                            '<span class="text-muted small">New Aadhar (No previous record).</span>');
                    }
                });
            }

            $('#check_aadhar_no').on('input', function() {
                clearTimeout(aadharDebounceTimer);
                let val = $(this).val().replace(/\D/g, '');
                if (val.length === 12) aadharDebounceTimer = setTimeout(triggerAadharCheck, 600);
                else {
                    lastCheckedAadhar = '';
                    $('#aadharCheckMsg').empty();
                }
            }).on('blur', function() {
                clearTimeout(aadharDebounceTimer);
                if ($(this).val().trim().length === 12) triggerAadharCheck();
            });

            $('#confirmAutofillBtn').click(function() {
                if (pendingAutofillData) {
                    populateLandownerForm(pendingAutofillData, true);
                    $('#edit_id').val('');
                    $('#aadharCheckMsg').html(
                        '<span class="text-success small fw-bold"><i class="fas fa-check-circle me-1"></i>Autofilled!</span>'
                    );
                }
                $('#aadharAutofillModal').modal('hide');
            });

            function populateLandownerForm(d, isAutofill = false) {
                Object.keys(d).forEach(key => {
                    if (['id', 'land_owner_id', 'land_id', 'company_id', 'branch_id', 'phase_id',
                            'agent_id', 'communication_address', 'correspondence_address',
                            'nominee_address_json'
                        ].includes(key)) return;
                    let input = $(`#loForm [name="${key}"]`);
                    if (input.length && input.attr('type') !== 'file') {
                        if (input.attr('type') === 'radio') {
                            $(`#loForm [name="${key}"][value="${d[key]}"]`).prop('checked', true).trigger(
                                'change');
                        } else if (typeof d[key] !== 'object' && d[key] !== null) {
                            input.val(d[key]);
                        }
                    }
                });

                if (!d.father_name && d.relation_name) $('#f_father').val(d.relation_name);
                if (!d.nominee_father_name && d.nominee_so_do_wo) $('#loForm [name="nominee_father_name"]').val(d
                    .nominee_so_do_wo);

                if (d.company_id) {
                    $('#f_company').val(d.company_id);
                    loadBranches(d.company_id, function() {
                        if (d.branch_id) $('#f_branch').val(d.branch_id);
                        loadPhases(d.company_id, d.branch_id || '', function() {
                            if (d.phase_id) $('#f_phase').val(d.phase_id);
                        });
                        loadDependentAgents(d.company_id, d.branch_id || '', d.agent_id || null);
                    });
                }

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
                    branch: d.bank_branch_text,
                    ifsc_code: d.ifsc_code
                }] : [{}]);
                renderBankRows('#bankRowsContainer', banks, 'req-field');

                if (d.khata) {
                    $('#f_kha_old').val(d.khata.old_khata);
                    $('#f_kha_new').val(d.khata.new_khata);
                }
                if (d.khesra_no) {
                    $('#f_kh_old').val(d.khesra_no.old_khesra_no);
                    $('#f_kh_new').val(d.khesra_no.new_khesra_no);
                }
                if (d.rakuwa) {
                    $('#f_r_big').val(d.rakuwa.bigha);
                    $('#f_r_kat').val(d.rakuwa.kattha);
                    $('#f_r_dho').val(d.rakuwa.dhoor);
                    $('#f_r_kan').val(d.rakuwa.kanma);
                    $('#f_r_dis').val(d.rakuwa.dismil);
                    $('#f_r_sqf').val(d.rakuwa.squarefeet);
                }
                if (d.chauhaddi) {
                    $('#f_c_n').val(d.chauhaddi.north);
                    $('#f_c_s').val(d.chauhaddi.south);
                    $('#f_c_e').val(d.chauhaddi.east);
                    $('#f_c_w').val(d.chauhaddi.west);
                }

                $('.old-doc-hidden').remove();
                const docFields = ['aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf', 'passport_photo', 'sign',
                    'khatiyaan_pdf', 'jamabandi_pdf', 'lo_agreement_pdf', 'registry_deed_pdf', 'link_deed_pdf',
                    'final_deed_pdf', 'other_pdf', 'nom_aadhar_pdf', 'nom_pan_pdf', 'nom_bank_passbook_pdf',
                    'nom_passport_pdf', 'nom_passport_photo', 'nom_other_pdf'
                ];
                docFields.forEach(field => {
                    let filePath = d[field];
                    let input = $(`#loForm [name="${field}"]`);
                    if (input.length && filePath) {
                        if (isAutofill) $('#loForm').append(
                            `<input type="hidden" name="old_${field}" class="old-doc-hidden" value="${filePath}">`
                        );
                        let wrapper = input.next('.file-preview-wrapper');
                        let content = wrapper.find('.preview-content');
                        let fullUrl = filePath.startsWith('/') ? filePath : '/' + filePath;
                        let ext = filePath.split('.').pop().toLowerCase();
                        content.html(['jpg', 'jpeg', 'png', 'webp', 'bmp'].includes(ext) ?
                            `<img src="${fullUrl}" style="max-height:70px; max-width:100%; border-radius:6px; object-fit:contain;">` :
                            `<div class="d-flex align-items-center gap-2"><i class="fas fa-file-pdf text-danger flex-shrink-0"></i><a href="${fullUrl}" target="_blank" class="preview-filename fw-bold text-decoration-none">View Uploaded File</a></div>`
                        );
                        wrapper.show();
                    }
                });
            }

            // ========================================================
            // 9. OPEN MODAL & FORM SUBMIT
            // ========================================================
            window.openModal = function(type, id = null) {
                mode = type;
                lastCheckedAadhar = '';
                pendingAutofillData = null;
                $('#loForm')[0].reset();
                clearFormErrors('#loForm');
                $('#edit_id').val('');
                $('#modalTitle').html(type === 'add' ?
                    '<i class="fas fa-map-marked-alt me-2 text-primary"></i> Register Landowner' :
                    '<i class="fas fa-edit me-2 text-primary"></i> Edit Landowner');
                $('.file-preview-wrapper').hide().find('.preview-content').empty();
                $('#aadharCheckMsg').empty();
                $('.old-doc-hidden').remove();
                $('.remove-doc-hidden').remove();
                $('#lo_spouse_div, #lo_anniversary_div').addClass('d-none');
                $('.corr-field, .nom-corr-field').prop('readonly', false).removeClass('bg-light');

                window.isLoEditLoading = true;
                $('#landownerModal .nav-tabs button:first').tab('show');
                window.isLoEditLoading = false;
                updateStepperFooter();

                renderBankRows('#bankRowsContainer', [{}], 'req-field');

                loadCompanies(function() {
                    $('#landownerModal').modal('show');
                    if (type === 'edit') {
                        $.get(`/api/v1/landowners/${id}`, function(r) {
                            let d = r.data || r;
                            $('#edit_id').val(d.id);
                            populateLandownerForm(d, false);
                        });
                    } else if (globalContext && !isAdminPower && globalContext.company_id) {
                        $('#f_company').val(globalContext.company_id).prop('disabled', true);
                        loadBranches(globalContext.company_id, function() {
                            if (globalContext.branch_id) {
                                $('#f_branch').val(globalContext.branch_id).prop('disabled',
                                    true).trigger('change');
                            }
                        });
                    }
                });
            };

            $(document).on('click', '.edit-btn', function() {
                openModal('edit', $(this).data('id'));
            });

            $('#loForm').submit(function(e) {
                e.preventDefault();
                clearFormErrors('#loForm');



                let formData = new FormData(this);
                formData.append('is_draft', '0');
                formData.append('view_type', window.currentViewType);
                if ($('#f_company').is(':disabled')) formData.append('company_id', $('#f_company').val());
                if ($('#f_branch').is(':disabled') && $('#f_branch').val()) formData.append('branch_id', $(
                    '#f_branch').val());
                if ($('#f_phase').is(':disabled') && $('#f_phase').val()) formData.append('phase_id', $(
                    '#f_phase').val());

                let id = $('#edit_id').val();
                let url = mode === 'add' ? '/api/v1/landowners' : `/api/v1/landowners/${id}`;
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
                        $('#landownerModal').modal('hide');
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
                                let el = $(`#loForm [name="${fieldName}"]`).first();
                                if (el.length) {
                                    showFieldError(el, err.responseJSON.errors[key][0]);
                                    if (!firstEl) firstEl = el;
                                }
                            });
                            if (firstEl) {
                                let pane = firstEl.closest('.tab-pane');
                                if (pane.length) {
                                    window.isLoEditLoading = true;
                                    $(`#landownerModal button[data-bs-target="#${pane.attr('id')}"]`)
                                        .tab('show');
                                    window.isLoEditLoading = false;
                                    updateStepperFooter();
                                }
                                firstEl[0].scrollIntoView({
                                    behavior: 'smooth',
                                    block: 'center'
                                });
                            } else {
                                showMessage(err.responseJSON.message || 'Validation failed.',
                                    'error');
                            }
                        } else {
                            showMessage(err.responseJSON?.message || 'Something went wrong!',
                                'error');
                        }
                    },
                    complete: () => btn.prop('disabled', false).text('Save Landowner')
                });
            });

            // ========================================================
            // 10. FILE PREVIEWS (NO OVERLAP), VIEW, KHESRA-WISE MODAL
            // ========================================================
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
                    $(this).closest('form').find(`input[name="remove_${$(this).attr('name')}"]`).remove();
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
                let input = wrapper.prev('input[type="file"]');
                let fieldName = input.attr('name');

                input.val('');
                wrapper.slideUp();

                if (fieldName) {
                    let form = input.closest('form');
                    form.find(`input[name="old_${fieldName}"]`).remove();
                    if (form.find(`input[name="remove_${fieldName}"]`).length === 0) {
                        form.append(
                            `<input type="hidden" name="remove_${fieldName}" class="remove-doc-hidden" value="1">`
                            );
                    }
                }
            });

            // Khesra-Wise Expand/Collapse Modal (All Devices - Admin & Privileged Only)
            $(document).on('click', '.lo-lands-trigger', function() {
                if (!isAdminPower) return;
                let id = $(this).data('id');
                $('#loLandsModalSubtitle').text('Loading...');
                $('#loLandsModalBody').html(
                    '<div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><br>Loading Lands...</div>'
                );
                $('#landownerLandsModal').modal('show');

                $.get(`/api/v1/landowners/${id}`, function(res) {
                    let lo = res.data || res;
                    let lands = lo.related_lands || [lo];
                    $('#loLandsModalSubtitle').text(
                        `${lo.land_owner_name || 'N/A'} (${lands.length} Land${lands.length > 1 ? 's' : ''})`
                    );

                    if (!lands.length) {
                        $('#loLandsModalBody').html(
                            '<div class="alert alert-light text-center border mb-0">No land records found.</div>'
                        );
                        return;
                    }

                    let accHtml = '<div class="accordion" id="loKhesraAccordion">';
                    lands.forEach((item, idx) => {
                        let cid = `loKhesraCollapse_${idx}`;
                        let oldK = item.khesra_no?.old_khesra_no || '-';
                        let newK = item.khesra_no?.new_khesra_no || '-';
                        let khesraLabel = `Khesra: ${newK !== '-' ? newK : oldK}` + (
                            oldK !== '-' && newK !== '-' ? ` (Old: ${oldK})` : '');
                        let mauza = item.mauze_name || 'N/A';
                        let agentInfo = item.agent_name && item.agent_name !==
                            'Direct / N/A' ?
                            `${item.agent_name} (${item.agent_id || ''})` :
                            (item.agent_id || 'Direct / N/A');
                        let landVal =
                            `₹ ${Number(item.total_land_value || 0).toLocaleString('en-IN')}`;
                        let st = (item.status || 'active').toUpperCase();
                        let stBadge = st === 'ACTIVE' ? 'bg-success' : (st === 'PENDING' ?
                            'bg-warning text-dark' : 'bg-secondary');

                        accHtml += `
                        <div class="accordion-item mb-2 border rounded-3 overflow-hidden shadow-sm">
                            <h2 class="accordion-header">
                                <button class="accordion-button ${idx > 0 ? 'collapsed' : ''} fw-bold py-2 px-3 bg-white text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#${cid}">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between w-100 pe-2 gap-2">
                                        <span><i class="fas fa-map-pin text-danger me-2"></i>${khesraLabel} &bull; <span class="text-primary">${mauza}</span></span>
                                        <span class="badge ${stBadge}">${st}</span>
                                    </div>
                                </button>
                            </h2>
                            <div id="${cid}" class="accordion-collapse collapse ${idx === 0 ? 'show' : ''}" data-bs-parent="#loKhesraAccordion">
                                <div class="accordion-body bg-light p-3 small">
                                    <div class="row g-2">
                                        <div class="col-6 col-md-4"><span class="text-muted d-block">Land ID</span><strong class="text-danger">${item.land_id || 'N/A'}</strong></div>
                                        <div class="col-6 col-md-4"><span class="text-muted d-block">Owner ID</span><strong class="text-primary">${item.land_owner_id || 'N/A'}</strong></div>
                                        <div class="col-12 col-md-4"><span class="text-muted d-block">Agent</span><strong>${agentInfo}</strong></div>
                                        <div class="col-6 col-md-4"><span class="text-muted d-block">Mauza</span><strong>${mauza}</strong></div>
                                        <div class="col-6 col-md-4"><span class="text-muted d-block">Khesra (Old / New)</span><strong>${oldK} / ${newK}</strong></div>
                                        <div class="col-6 col-md-4"><span class="text-muted d-block">Land Value</span><strong class="text-success">${landVal}</strong></div>
                                        <div class="col-6 col-md-4"><span class="text-muted d-block">Company</span><strong>${item.company?.company_name || 'N/A'}</strong></div>
                                        <div class="col-6 col-md-4"><span class="text-muted d-block">Branch / Phase</span><strong>${item.branch?.branch_name || 'Head Office'} / ${item.phase?.phase_name || 'N/A'}</strong></div>
                                        <div class="col-12 col-md-4"><span class="text-muted d-block">Rakwa</span><strong>${formatRakwa(item.rakuwa)}</strong></div>
                                    </div>
                                </div>
                            </div>
                        </div>`;
                    });
                    accHtml += '</div>';

                    $('#loLandsModalBody').html(accHtml);
                }).fail(() => {
                    $('#loLandsModalBody').html(
                        '<div class="alert alert-danger text-center mb-0">Failed to load land records.</div>'
                    );
                });
            });

            $(document).on('click', '.view-btn', function() {
                $.get(`/api/v1/landowners/${$(this).data('id')}`, function(res) {
                    let d = res.data || res;
                    $('#v_lo_id').text(d.land_owner_id || 'N/A');
                    $('#v_land_id').text(d.land_id || 'N/A');
                    $('#v_branch').text(d.branch ? d.branch.branch_name : 'Head Office');
                    $('#v_agent').text(d.agent_id || 'N/A');
                    $('#v_name').text(d.land_owner_name);
                    $('#v_mobile').text(d.mobile1);
                    $('#v_docs').text(
                        `Aadhar: ${d.lo_aadhar || 'N/A'} / PAN: ${d.lo_pan || 'N/A'}`);
                    $('#v_khesra').text(
                        `Old: ${d.khesra_no?.old_khesra_no || '-'} / New: ${d.khesra_no?.new_khesra_no || '-'}`
                    );
                    $('#v_khata').text(
                        `Old: ${d.khata?.old_khata || '-'} / New: ${d.khata?.new_khata || '-'}`);
                    $('#v_rakwa').text(formatRakwa(d.rakuwa));
                    $('#v_chauhaddi').html(formatChauhaddi(d.chauhaddi));
                    $('#v_land_value').text(`₹ ${d.total_land_value || 0}`);
                    $('#v_agent_comm').text(`₹ ${d.agent_total_land_value || 0}`);
                    $('#viewModal').modal('show');
                });
            });

            $(document).on('click', '.delete-btn', function() {
                if (confirm('Move this Landowner to trash?')) {
                    $.ajax({
                        url: `/api/v1/landowners/${$(this).data('id')}`,
                        type: 'DELETE',
                        success: res => {
                            table.ajax.reload(null, false);
                            showMessage(res.message, 'success');
                        }
                    });
                }
            });

            $(document).on('click', '.restore-btn', function() {
                if (confirm('Restore this Landowner?')) {
                    $.post(`/api/v1/landowners/${$(this).data('id')}/restore`, res => {
                        table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    });
                }
            });

            // Floating Bulk Bar
            let isBulkAll = false;
            let selectedIds = new Set();

            function updateFloatingBar() {
                $('#selectedCount').text(isBulkAll ? 'All' : selectedIds.size);
                $('#floatingBulkAction').toggleClass('d-none', !(selectedIds.size > 0 || isBulkAll));
            }

            $(document).on('change', '.row-checkbox', function() {
                if (isBulkAll) isBulkAll = false;
                if ($(this).is(':checked')) selectedIds.add($(this).val());
                else {
                    selectedIds.delete($(this).val());
                    $('#selectAllVisible').prop('checked', false);
                }
                updateFloatingBar();
            });

            $(document).on('change', '#selectAllVisible', function() {
                isBulkAll = false;
                let checked = $(this).is(':checked');
                $('.row-checkbox').each(function() {
                    $(this).prop('checked', checked);
                    if (checked) selectedIds.add($(this).val());
                    else selectedIds.delete($(this).val());
                });
                updateFloatingBar();
            });

            $('#selectAllDbBtn').click(function() {
                isBulkAll = true;
                $('.row-checkbox, #selectAllVisible').prop('checked', true);
                updateFloatingBar();
            });

            $('#closeFloatingBar').click(function() {
                isBulkAll = false;
                selectedIds.clear();
                $('.row-checkbox, #selectAllVisible').prop('checked', false);
                updateFloatingBar();
            });

            $('#bulkDeleteBtn').click(function() {
                if (!confirm('Move selected landowners to trash?')) return;
                $.post('/api/v1/landowners/bulk-delete', {
                    is_bulk_all: isBulkAll,
                    ids: Array.from(selectedIds),
                    view_type: window.currentViewType
                }, function(res) {
                    $('#closeFloatingBar').click();
                    table.ajax.reload(null, false);
                    showMessage(res.message, 'success');
                });
            });

            $('#bulkPermanentDeleteBtn').click(function() {
                if (!confirm('WARNING: Permanently delete selected landowners? This cannot be undone!'))
                    return;
                $.post('/api/v1/landowners/bulk-delete-permanent', {
                    ids: Array.from(selectedIds)
                }, function(res) {
                    $('#closeFloatingBar').click();
                    table.ajax.reload(null, false);
                    showMessage(res.message, 'success');
                });
            });

            // ========================================================
            // 11. EXPORT EXCEL, PRINT & MOBILE SEARCH
            // ========================================================
            function buildFilterQueryParams() {
                let token = localStorage.getItem('emp_token') || localStorage.getItem('admin_token') || '';
                let params = new URLSearchParams({
                    view_type: window.currentViewType,
                    company_id: $('#filter_company').val() || '',
                    branch_id: $('#filter_branch').val() || '',
                    phase_id: $('#filter_phase').val() || '',
                    token: token
                });
                if (selectedIds.size > 0 && !isBulkAll) params.set('ids', Array.from(selectedIds).join(','));
                return params.toString();
            }

            $(document).on('click', '.export-excel-btn', function(e) {
                e.preventDefault();
                let portalPrefix = window.location.pathname.split('/')[1];
                window.open(`/${portalPrefix}/landowners/export-excel?${buildFilterQueryParams()}`,
                    '_blank');
            });

            $(document).on('click', '.print-list-btn', function(e) {
                e.preventDefault();
                let portalPrefix = window.location.pathname.split('/')[1];
                window.open(`/${portalPrefix}/landowners/print-list?${buildFilterQueryParams()}`, '_blank');
            });

            $(document).on('click', '.print-btn', function(e) {
                e.preventDefault();
                let portalPrefix = window.location.pathname.split('/')[1];
                let token = localStorage.getItem('emp_token') || localStorage.getItem('admin_token') || '';
                window.open(`/${portalPrefix}/landowners/print/${$(this).data('id')}?token=${token}`,
                    '_blank');
            });

            $('#mobileSearch').on('keyup', function() {
                clearTimeout(mobileSearchTimer);
                let v = $(this).val();
                mobileSearchTimer = setTimeout(() => {
                    if (table) table.search(v).draw();
                }, 350);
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

            const formatRakwa = (json) => {
                if (!json) return 'N/A';
                let parts = [];
                if (json.bigha) parts.push(`${json.bigha} Bigha`);
                if (json.kattha) parts.push(`${json.kattha} Kattha`);
                if (json.dhoor) parts.push(`${json.dhoor} Dhoor`);
                if (json.squarefeet) parts.push(`${json.squarefeet} SqFt`);
                return parts.join(', ') || 'N/A';
            };

            const formatChauhaddi = (json) => json ?
                `<b>N:</b> ${json.north || '-'}, <b>S:</b> ${json.south || '-'}, <b>E:</b> ${json.east || '-'}, <b>W:</b> ${json.west || '-'}` :
                'N/A';

            // ========================================================
            // 12. DATATABLE & MOBILE CARDS
            // ========================================================
            let table = $('#landownerTable').DataTable({
                language: {
                    infoFiltered: ''
                },
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/api/v1/landowners',
                    data: function(d) {
                        d.view_type = window.currentViewType;
                        d.company_id = $('#filter_company').val();
                        d.branch_id = $('#filter_branch').val();
                        d.phase_id = $('#filter_phase').val();
                    }
                },
                columns: [{
                        data: 'id',
                        orderable: false,
                        className: 'text-center',
                        render: d =>
                            `<input type="checkbox" class="form-check-input row-checkbox" value="${d}">`
                    },
                    {
                        data: 'land_owner_id',
                        render: d => `<span class="fw-bold text-primary">${d}</span>`
                    },
                    {
                        data: 'land_id',
                        render: d => `<span class="fw-bold text-danger">${d}</span>`
                    },
                    {
                        data: 'land_owner_name',
                        render: (d, type, row) => isAdminPower ?
                            `<a href="javascript:void(0)" class="lo-lands-trigger" data-id="${row.id}" title="View All Lands (Khesra-Wise)">${d || 'N/A'}</a>` :
                            `<span class="fw-bold text-dark">${d || 'N/A'}</span>`
                    },
                    {
                        data: 'agent_id',
                        render: d => d || 'N/A'
                    },
                    {
                        data: 'mobile1'
                    },
                    {
                        data: 'mauze_name',
                        render: (d, type, row) => {
                            let mauza = d || 'N/A';
                            let oldK = row.khesra_no?.old_khesra_no || '-';
                            let newK = row.khesra_no?.new_khesra_no || '-';
                            return `<div class="small"><strong>${mauza}</strong><br><span class="text-muted">Khesra: ${oldK} / ${newK}</span></div>`;
                        }
                    },
                    {
                        data: 'status',
                        render: (d, type, row) => {
                            if (row.deleted_at) {
                                let delBy = row.deleted_by_name ?
                                    `<br><small class="text-muted">By: ${row.deleted_by_name}</small>` :
                                    '';
                                return `<span class="badge bg-danger">Deleted</span>${delBy}`;
                            }
                            if (d === 'draft') {
                                return `<span class="badge bg-info text-dark"><i class="fas fa-pencil-alt me-1"></i>Draft</span>`;
                            }
                            let isActive = (d === 'active');
                            let isPending = (d === 'pending' || !d);
                            let badge = isActive ?
                                `<span class="badge bg-success">Active</span>` :
                                (d === 'inactive' ?
                                    `<span class="badge bg-secondary">Inactive</span>` :
                                    `<span class="badge bg-warning text-dark">Pending</span>`);
                            let toggleHtml = canToggleStatus ?
                                `<div class="form-check form-switch d-inline-block ms-2 mb-0 align-middle">
                                       <input class="form-check-input status-toggle-switch c-pointer" type="checkbox" data-id="${row.id}" ${isActive ? 'checked' : ''}>
                                   </div>` : '';
                            let apprRejHtml = '';
                            if (isPending && (canApprove || canReject)) {
                                apprRejHtml = `<div class="mt-1 d-flex gap-1">
                                    ${canApprove ? `<button type="button" class="btn btn-xs btn-success py-0 px-2 quick-status-btn" data-id="${row.id}" data-status="active" title="Approve"><i class="fas fa-check"></i></button>` : ''}
                                    ${canReject  ? `<button type="button" class="btn btn-xs btn-danger py-0 px-2 quick-status-btn" data-id="${row.id}" data-status="inactive" title="Reject"><i class="fas fa-times"></i></button>` : ''}
                                </div>`;
                            }
                            return `<div><div class="d-flex align-items-center">${badge}${toggleHtml}</div>${apprRejHtml}</div>`;
                        }
                    },
                    {
                        data: 'id',
                        orderable: false,
                        render: (d, type, row) => {
                            let delOrRestore = row.deleted_at ?
                                (isAdminPower ?
                                    `<button type="button" class="btn btn-sm btn-light text-success restore-btn" data-id="${d}" title="Restore"><i class="fas fa-trash-restore"></i></button>` :
                                    '') :
                                `<button type="button" class="btn btn-sm btn-light text-danger delete-btn secured-item" data-permission="${window.rbacPrefix}_delete" data-id="${d}" title="Delete"><i class="fas fa-trash-alt"></i></button>`;
                            return `
                            <div class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-light text-info view-btn secured-item" data-permission="${window.rbacPrefix}_view" data-id="${d}" title="View"><i class="fas fa-eye"></i></button>
                                <button type="button" class="btn btn-sm btn-light text-primary edit-btn secured-item" data-permission="${window.rbacPrefix}_edit" data-id="${d}" title="Edit"><i class="fas fa-edit"></i></button>
                                <button type="button" class="btn btn-sm btn-light text-secondary print-btn secured-item" data-permission="${window.rbacPrefix}_print" data-id="${d}" title="Print"><i class="fas fa-print"></i></button>
                                ${delOrRestore}
                            </div>`;
                        }
                    }
                ],
                drawCallback: function(settings) {
                    renderMobileCards(settings.json ? settings.json.data : []);
                    $('[data-permission-dynamic]').each(function() {
                        $(this).attr('data-permission', window.rbacPrefix + '_' + $(this).attr(
                            'data-permission-dynamic'));
                    });
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();
                }
            });

            function renderMobileCards(data) {
                let html = '';
                if (!data || data.length === 0) {
                    html = '<div class="text-center p-3 text-muted bg-light rounded">No landowners found.</div>';
                } else {
                    data.forEach(d => {
                        let isDraft = (d.status === 'draft');
                        let isActive = (d.status === 'active');
                        let isPending = (d.status === 'pending' || !d.status);

                        let statusBadge = d.deleted_at ?
                            `<span class="badge bg-danger">Deleted</span>` :
                            (isDraft ?
                                `<span class="badge bg-info text-dark"><i class="fas fa-pencil-alt me-1"></i>Draft</span>` :
                                (isActive ? `<span class="badge bg-success">Active</span>` :
                                    (d.status === 'inactive' ?
                                        `<span class="badge bg-secondary">Inactive</span>` :
                                        `<span class="badge bg-warning text-dark">Pending</span>`)));

                        let mobileToggle = (!d.deleted_at && !isDraft && canToggleStatus) ?
                            `<div class="form-check form-switch d-inline-block ms-2 mb-0 align-middle">
                                   <input class="form-check-input status-toggle-switch c-pointer" type="checkbox" data-id="${d.id}" ${isActive ? 'checked' : ''}>
                               </div>` : '';

                        let mobileApprRej = (!d.deleted_at && !isDraft && isPending && (canApprove ||
                                canReject)) ?
                            `<span class="ms-2 d-inline-flex gap-1">
                                   ${canApprove ? `<button type="button" class="btn btn-xs btn-success py-0 px-2 quick-status-btn" data-id="${d.id}" data-status="active" title="Approve"><i class="fas fa-check"></i></button>` : ''}
                                   ${canReject  ? `<button type="button" class="btn btn-xs btn-danger py-0 px-2 quick-status-btn" data-id="${d.id}" data-status="inactive" title="Reject"><i class="fas fa-times"></i></button>` : ''}
                               </span>` : '';

                        let mauzaText = d.mauze_name || 'N/A';
                        let khesraText =
                            `${d.khesra_no?.old_khesra_no || '-'} / ${d.khesra_no?.new_khesra_no || '-'}`;
                        let nameHtml = isAdminPower ?
                            `<a href="javascript:void(0)" class="lo-lands-trigger fs-6" data-id="${d.id}">${d.land_owner_name}</a>` :
                            `<span class="fw-bold text-dark">${d.land_owner_name}</span>`;
                        let delOrRestore = d.deleted_at ?
                            (isAdminPower ?
                                `<button type="button" class="btn btn-sm btn-light text-success flex-fill restore-btn" data-id="${d.id}" title="Restore"><i class="fas fa-trash-restore"></i></button>` :
                                '') :
                            `<button type="button" class="btn btn-sm btn-light text-danger flex-fill delete-btn secured-item" data-permission="${window.rbacPrefix}_delete" data-id="${d.id}" title="Delete"><i class="fas fa-trash-alt"></i></button>`;

                        html += `<div class="mobile-item position-relative">
                            <div class="position-absolute top-0 end-0 mt-3 me-3">
                                <input type="checkbox" class="form-check-input row-checkbox" value="${d.id}" style="transform: scale(1.2);">
                            </div>
                            <div class="d-flex flex-column mb-2 pe-4">
                                <div class="d-flex flex-wrap align-items-center gap-1 mb-1">${nameHtml} ${statusBadge} ${mobileToggle} ${mobileApprRej}</div>
                                <span class="badge bg-light border text-primary align-self-start"><i class="fas fa-user-tie me-1"></i> ${d.land_owner_id}</span>
                            </div>
                            <div class="small text-muted mt-2"><i class="fas fa-phone me-1"></i> ${d.mobile1 || 'N/A'}</div>
                            <div class="small text-muted mt-1"><i class="fas fa-map-pin me-1"></i> Mauza: <strong>${mauzaText}</strong> | Khesra: ${khesraText}</div>
                            ${d.agent_id ? `<div class="small text-muted mt-1"><i class="fas fa-briefcase me-1"></i> Agent: ${d.agent_id}</div>` : ''}
                            <div class="mt-3 pt-2 border-top d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-light text-info flex-fill view-btn secured-item" data-permission="${window.rbacPrefix}_view" data-id="${d.id}" title="View"><i class="fas fa-eye"></i></button>
                                <button type="button" class="btn btn-sm btn-light text-primary flex-fill edit-btn secured-item" data-permission="${window.rbacPrefix}_edit" data-id="${d.id}" title="Edit"><i class="fas fa-edit"></i></button>
                                <button type="button" class="btn btn-sm btn-light text-secondary flex-fill print-btn secured-item" data-permission="${window.rbacPrefix}_print" data-id="${d.id}" title="Print"><i class="fas fa-print"></i></button>
                                ${delOrRestore}
                            </div>
                        </div>`;
                    });
                }
                $('#mobileCardsContainer').html(html);
                if (typeof window.applyPermissions === 'function') window.applyPermissions();
            }

            // Status Toggle Switch Logic
            $(document).on('change', '.status-toggle-switch', function() {
                let sw = $(this),
                    id = sw.data('id');
                if (sw.is(':checked')) {
                    updateLandownerStatus(id, 'active', sw);
                } else {
                    activeToggleSwitch = sw;
                    $('#status_target_id').val(id);
                    $('#statusToggleModal').modal('show');
                }
            });

            $('.status-choice-btn').click(function() {
                let id = $('#status_target_id').val(),
                    chosenStatus = $(this).data('status');
                $('#statusToggleModal').modal('hide');
                updateLandownerStatus(id, chosenStatus, activeToggleSwitch);
                activeToggleSwitch = null;
            });

            $('#cancelStatusModalBtn').click(function() {
                if (activeToggleSwitch) {
                    activeToggleSwitch.prop('checked', true);
                    activeToggleSwitch = null;
                }
            });

            $(document).on('click', '.quick-status-btn', function() {
                let id = $(this).data('id'),
                    targetStatus = $(this).data('status');
                let label = targetStatus === 'active' ? 'Approve (Active)' : 'Reject (Inactive)';
                if (confirm(`Are you sure you want to ${label} this landowner?`)) {
                    updateLandownerStatus(id, targetStatus, null);
                }
            });

            function updateLandownerStatus(id, status, sw) {
                $.ajax({
                    url: `/api/v1/landowners/${id}/status`,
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
        });
    </script>
@endpush
