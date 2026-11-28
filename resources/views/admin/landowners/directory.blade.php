@extends('layout.app')

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <!-- Buttons CSS -->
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

        .c-pointer {
            cursor: pointer;
        }
    </style>

    <!-- 🔥 DYNAMIC VIEW ROUTING CONFIG FOR DIRECTORY 🔥 -->
    <script>
        window.currentViewType = "directory"; // Directory view
        window.rbacPrefix = "landowner_dir"; // Prefix for RBAC
    </script>

    <div class="container-fluid p-0">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">Landowner Details (<span
                    id="viewTitleDynamic">Today</span>)</h4>
            <div>
                <!-- NAYA: Top Print List Button -->
                <button type="button" class="btn text-white px-3 py-2 shadow-sm secured-item print-list-btn"
                    data-permission-dynamic="print" style="background-color: #17a2b8;">
                    <i class="fas fa-print me-1"></i> Print List
                </button>

                <button type="button" class="btn text-white px-3 py-2 shadow-sm secured-item ms-2"
                    data-permission-dynamic="add_direct" style="background-color: var(--brand-primary);"
                    onclick="openModal('add')">
                    <i class="fas fa-plus me-1"></i> Add Landowner
                </button>
            </div>
        </div>

        <div class="d-flex d-md-none gap-2 mb-3">
            <input type="text" id="mobileSearch" class="form-control shadow-sm" placeholder="Search Landowner...">
            <button type="button" class="btn text-white shadow-sm" style="background-color: #10b981;"
                id="mobileExcelBtn"><i class="fas fa-file-excel"></i></button>

            <!-- NAYA: Mobile Print List Button -->
            <button type="button" class="btn text-white shadow-sm print-list-btn" style="background-color: #17a2b8;">
                <i class="fas fa-print"></i>
            </button>
        </div>

        <!-- Table Data -->
        <div class="card border-0 shadow-sm d-none d-md-block">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="landownerTable" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <!-- NAYA: Select All Checkbox -->
                                <th style="width: 40px;"><input type="checkbox" class="form-check-input"
                                        id="selectAllVisible"></th>
                                <th>Owner ID</th>
                                <th>Land ID</th>
                                <th>Name</th>
                                <th>Agent ID</th>
                                <th>Mobile</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="mobileCardsContainer" class="d-block d-md-none"></div>
    </div> <!-- Container End -->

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
                    data-permission-dynamic="delete" id="bulkDeleteBtn"><i class="fas fa-trash-alt me-1"></i>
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
                            class="fas fa-eye me-2 text-info"></i> Landowner Overview</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <h6 class="fw-bold text-primary mb-3">System IDs</h6>
                                <p class="mb-1"><strong>Owner ID:</strong> <span id="v_lo_id" class="text-dark"></span>
                                </p>
                                <p class="mb-0"><strong>Land ID:</strong> <span id="v_land_id"
                                        class="text-danger fw-bold"></span></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light h-100">
                                <h6 class="fw-bold text-primary mb-3">Agent & Branch Info</h6>
                                <p class="mb-1"><strong>Branch:</strong> <span id="v_branch" class="text-dark"></span>
                                </p>
                                <p class="mb-0"><strong>Agent:</strong> <span id="v_agent" class="text-dark"></span></p>
                            </div>
                        </div>

                        <div class="col-12 mt-4">
                            <h6 class="fw-bold text-secondary border-bottom pb-2">Personal Information</h6>
                        </div>
                        <div class="col-md-4">
                            <p class="small text-muted mb-0">Name</p>
                            <h6 class="fw-bold" id="v_name"></h6>
                        </div>
                        <div class="col-md-4">
                            <p class="small text-muted mb-0">Mobile</p>
                            <h6 class="fw-bold" id="v_mobile"></h6>
                        </div>
                        <div class="col-md-4">
                            <p class="small text-muted mb-0">Aadhar/PAN</p>
                            <h6 class="fw-bold" id="v_docs"></h6>
                        </div>

                        <div class="col-12 mt-3">
                            <h6 class="fw-bold text-secondary border-bottom pb-2">Land Specifications</h6>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted mb-0">Khesra (Old/New)</p>
                            <h6 class="fw-bold" id="v_khesra"></h6>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted mb-0">Khata (Old/New)</p>
                            <h6 class="fw-bold" id="v_khata"></h6>
                        </div>
                        <div class="col-md-12">
                            <p class="small text-muted mb-0">Rakwa Measurement</p>
                            <h6 class="fw-bold text-primary" id="v_rakwa"></h6>
                        </div>
                        <div class="col-md-12">
                            <p class="small text-muted mb-0">Chauhaddi</p>
                            <div class="p-2 border rounded bg-light" style="font-size:12px;" id="v_chauhaddi"></div>
                        </div>

                        <div class="col-12 mt-3">
                            <h6 class="fw-bold text-secondary border-bottom pb-2">Financials</h6>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted mb-0">Total Land Value</p>
                            <h6 class="fw-bold text-success" id="v_land_value"></h6>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted mb-0">Agent Commission</p>
                            <h6 class="fw-bold text-danger" id="v_agent_comm"></h6>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div class="modal fade" id="landownerModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom-0">
                    <h5 class="modal-title fw-bold" id="modalTitle" style="color: var(--sidebar-bg);"><i
                            class="fas fa-map-marked-alt me-2 text-primary"></i> Register Landowner</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <form id="loForm" enctype="multipart/form-data">
                        <input type="hidden" id="edit_id">

                        <ul class="nav nav-tabs px-4 pt-3 bg-light" role="tablist">
                            <li class="nav-item"><button class="nav-link active fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-personal" type="button">1. Personal & Bank</button></li>
                            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-land" type="button">2. Land & Finance</button></li>
                            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-nominee" type="button">3. Nominee Info</button></li>
                            <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-docs" type="button">4. Documents</button></li>
                        </ul>

                        <div class="tab-content p-4">

                            <div class="tab-pane fade show active" id="tab-personal">

                                <!-- 🔥 NAYA: AADHAR QUICK VERIFY SECTION 🔥 -->
                                <div class="row mb-4 p-3 bg-white border border-primary rounded shadow-sm align-items-end"
                                    id="aadharCheckSection">
                                    <div class="col-md-5">
                                        <label class="form-label text-primary fw-bold"><i class="fas fa-id-card me-1"></i>
                                            Quick Autofill (Search Existing Landowner)</label>
                                        <input type="text" id="check_aadhar_no" class="form-control fw-bold"
                                            maxlength="12" placeholder="Enter 12 Digit Aadhar Number">
                                    </div>
                                    <div class="col-md-3">
                                        <button type="button" class="btn btn-primary w-100 fw-bold shadow-sm"
                                            id="btnCheckAadhar">
                                            <i class="fas fa-search me-1"></i> Find & Autofill
                                        </button>
                                    </div>
                                    <div class="col-md-4" id="aadharCheckMsg"></div>
                                </div>

                                <!-- 🔥 NAYA: STANDARD DROPDOWNS 🔥 -->
                                <div class="row g-3 mb-4 pb-3 border-bottom" id="standardFormFields">
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Select Company <span
                                                class="text-danger">*</span></label>
                                        <select name="company_id" id="f_company" class="form-select" required>
                                            <option value="">-- Select Company --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Select Branch <span
                                                class="text-danger">*</span></label>
                                        <select name="branch_id" id="f_branch" class="form-select" disabled>
                                            <option value="">-- Select Branch --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Select Phase <span
                                                class="text-danger">*</span></label>
                                        <select name="phase_id" id="f_phase" class="form-select" disabled required>
                                            <option value="">-- Select Phase --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-secondary small">Select Agent (Optional)</label>
                                        <select name="agent_id" id="f_agent" class="form-select" disabled>
                                            <option value="">-- Select Agent --</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Land Owner Name
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="land_owner_name" class="form-control" id="f_name" required></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">S/o, D/o,
                                            W/o</label><input type="text" name="relation_name" class="form-control"
                                            id="f_rel"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Date of
                                            Birth</label><input type="date" name="lo_dob" class="form-control"
                                            id="f_dob"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Aadhar
                                            Number</label><input type="text" name="lo_aadhar" class="form-control"
                                            id="f_aadhar" maxlength="12"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PAN
                                            Number</label><input type="text" name="lo_pan"
                                            class="form-control text-uppercase" id="f_pan" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Mobile No. 1
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="mobile1" class="form-control" id="f_mob1" required maxlength="10">
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Mobile No.
                                            2</label><input type="text" name="mobile2" class="form-control"
                                            id="f_mob2" maxlength="10"></div>
                                </div>

                                <!-- 🔥 NAYA: COMMUNICATION ADDRESS 🔥 -->
                                <h6 class="text-primary fw-bold border-bottom pb-2 mt-4 mb-3"><i
                                        class="fas fa-map-marker-alt me-1"></i> Communication Address</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-2"><label class="form-label text-secondary small">Ward
                                            No.</label><input type="text" name="comm_ward_no"
                                            class="form-control comm-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Mohalla/Village</label><input
                                            type="text" name="comm_mohalla" class="form-control comm-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Panchayat/Circle</label><input
                                            type="text" name="comm_panchayat" class="form-control comm-field"></div>
                                    <div class="col-md-2"><label class="form-label text-secondary small">Post Office
                                            (P.O)</label><input type="text" name="comm_po"
                                            class="form-control comm-field"></div>
                                    <div class="col-md-2"><label class="form-label text-secondary small">Police
                                            Station</label><input type="text" name="comm_ps"
                                            class="form-control comm-field"></div>
                                    <div class="col-md-2"><label
                                            class="form-label text-secondary small">Block</label><input type="text"
                                            name="comm_block" class="form-control comm-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">District</label><input type="text"
                                            name="comm_district" class="form-control comm-field"></div>
                                    <div class="col-md-2"><label
                                            class="form-label text-secondary small">State</label><input type="text"
                                            name="comm_state" class="form-control comm-field"></div>
                                    <div class="col-md-2"><label
                                            class="form-label text-secondary small">Pincode</label><input type="text"
                                            name="comm_pincode" class="form-control comm-field" maxlength="6"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Landmark</label><input type="text"
                                            name="comm_landmark" class="form-control comm-field"></div>
                                </div>

                                <!-- 🔥 NAYA: CORRESPONDENCE ADDRESS 🔥 -->
                                <div class="d-flex justify-content-between align-items-end border-bottom pb-2 mt-4 mb-3">
                                    <h6 class="text-primary fw-bold mb-0"><i class="fas fa-home me-1"></i> Correspondence
                                        Address</h6>
                                    <div class="form-check">
                                        <input class="form-check-input shadow-sm" type="checkbox" id="sameAsComm"
                                            style="cursor: pointer;">
                                        <label class="form-check-label fw-bold text-dark" for="sameAsComm"
                                            style="cursor: pointer; font-size: 13px;">Same as Communication Address</label>
                                    </div>
                                </div>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-2"><label class="form-label text-secondary small">Ward
                                            No.</label><input type="text" name="corr_ward_no"
                                            class="form-control corr-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Mohalla/Village</label><input
                                            type="text" name="corr_mohalla" class="form-control corr-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Panchayat/Circle</label><input
                                            type="text" name="corr_panchayat" class="form-control corr-field"></div>
                                    <div class="col-md-2"><label class="form-label text-secondary small">Post Office
                                            (P.O)</label><input type="text" name="corr_po"
                                            class="form-control corr-field"></div>
                                    <div class="col-md-2"><label class="form-label text-secondary small">Police
                                            Station</label><input type="text" name="corr_ps"
                                            class="form-control corr-field"></div>
                                    <div class="col-md-2"><label
                                            class="form-label text-secondary small">Block</label><input type="text"
                                            name="corr_block" class="form-control corr-field"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">District</label><input type="text"
                                            name="corr_district" class="form-control corr-field"></div>
                                    <div class="col-md-2"><label
                                            class="form-label text-secondary small">State</label><input type="text"
                                            name="corr_state" class="form-control corr-field"></div>
                                    <div class="col-md-2"><label
                                            class="form-label text-secondary small">Pincode</label><input type="text"
                                            name="corr_pincode" class="form-control corr-field" maxlength="6"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Landmark</label><input type="text"
                                            name="corr_landmark" class="form-control corr-field"></div>
                                </div>

                                <!-- BANK DETAILS -->
                                <h6 class="text-primary fw-bold border-bottom pb-2 mt-4 mb-3"><i
                                        class="fas fa-university me-1"></i> Bank Details</h6>
                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Account
                                            Name</label><input type="text" name="account_name" class="form-control"
                                            id="f_b_name"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Account
                                            No.</label><input type="text" name="account_no" class="form-control"
                                            id="f_b_acc"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Account
                                            Type</label>
                                        <select class="form-select" name="account_type" id="f_b_type">
                                            <option value="">-- Select Type --</option>
                                            <option value="saving">Saving Account</option>
                                            <option value="current">Current Account</option>
                                            <option value="cc">Cash Credit Account</option>
                                            <option value="od">Over Draft Account</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Bank
                                            Name</label><input type="text" name="bank_name" class="form-control"
                                            id="f_b_bank"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Branch
                                            Name</label><input type="text" name="branch" class="form-control"
                                            id="f_b_branch"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">IFSC
                                            Code</label><input type="text" name="ifsc_code"
                                            class="form-control text-uppercase" id="f_b_ifsc"></div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tab-land">
                                <div class="row g-3 mb-4 pb-3 border-bottom">
                                    <div class="col-md-3"><label class="form-label text-secondary small">Mauza
                                            Name</label><input type="text" name="mauze_name" class="form-control"
                                            id="f_mauza"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Thana
                                            No.</label><input type="text" name="thana_no" class="form-control"
                                            id="f_thana"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Jamabandi</label><input type="text"
                                            name="jamabandi" class="form-control" id="f_jama"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Agreement
                                            Date</label><input type="date" name="agree_date" class="form-control"
                                            id="f_agr_date"></div>
                                </div>

                                <h6 class="text-primary fw-bold mb-3">Land Measurement (JSON)</h6>
                                <div class="row g-3 p-3 bg-light rounded border mb-4">
                                    <div class="col-md-3"><label class="form-label text-secondary small">Old
                                            Khesra</label><input type="text" name="khesra_no[old_khesra_no]"
                                            class="form-control" id="f_kh_old"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">New
                                            Khesra</label><input type="text" name="khesra_no[new_khesra_no]"
                                            class="form-control" id="f_kh_new"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Old
                                            Khata</label><input type="text" name="khata[old_khata]"
                                            class="form-control" id="f_kha_old"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">New
                                            Khata</label><input type="text" name="khata[new_khata]"
                                            class="form-control" id="f_kha_new"></div>

                                    <div class="col-12 mt-3"><label class="form-label text-secondary small fw-bold">Rakwa
                                            Details</label></div>

                                    <div class="col-md-2">
                                        <label class="form-label text-secondary small">Bigha</label>
                                        <!-- step="any" add kiya gaya hai -->
                                        <input type="number" step="any" name="rakuwa[bigha]" class="form-control"
                                            id="f_r_big">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label text-secondary small">Kattha</label>
                                        <input type="number" step="any" name="rakuwa[kattha]" class="form-control"
                                            id="f_r_kat">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label text-secondary small">Dhoor</label>
                                        <input type="number" step="any" name="rakuwa[dhoor]" class="form-control"
                                            id="f_r_dho">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label text-secondary small">Kanma</label>
                                        <input type="number" step="any" name="rakuwa[kanma]" class="form-control"
                                            id="f_r_kan">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label text-secondary small">Dismil</label>
                                        <input type="number" step="any" name="rakuwa[dismil]" class="form-control"
                                            id="f_r_dis">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label text-secondary small">Sq. Feet</label>
                                        <input type="number" step="any" name="rakuwa[squarefeet]"
                                            class="form-control" id="f_r_sqf">
                                    </div>

                                    <div class="col-12 mt-3"><label
                                            class="form-label text-secondary small fw-bold">Chauhaddi</label></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">North</label><input type="text"
                                            name="chauhaddi[north]" class="form-control" id="f_c_n"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">South</label><input type="text"
                                            name="chauhaddi[south]" class="form-control" id="f_c_s"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">East</label><input type="text"
                                            name="chauhaddi[east]" class="form-control" id="f_c_e"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">West</label><input type="text"
                                            name="chauhaddi[west]" class="form-control" id="f_c_w"></div>
                                </div>

                                <h6 class="text-primary fw-bold mb-3">Financials</h6>
                                <div class="row g-3">
                                    <div class="col-md-3"><label class="form-label text-secondary small">Rate Per
                                            Katha</label><input type="number" step="0.01" name="rate_per_katha"
                                            class="form-control" id="f_rate"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Total Land
                                            Value</label><input type="number" step="0.01" name="total_land_value"
                                            class="form-control" id="f_tot_val"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Agent
                                            Rate/Katha</label><input type="number" step="0.01"
                                            name="agent_rate_per_katha" class="form-control" id="f_ag_rate"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Agent Total
                                            Comm.</label><input type="number" step="0.01"
                                            name="agent_total_land_value" class="form-control" id="f_ag_tot"></div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tab-nominee">
                                <div class="row g-3">
                                    <div class="col-md-3"><label class="form-label text-secondary small">Nominee
                                            Name</label><input type="text" name="nominee_name" class="form-control">
                                    </div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Relation</label><input type="text"
                                            name="nominee_relation" class="form-control"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">S/o, D/o,
                                            W/o</label><input type="text" name="nominee_so_do_wo"
                                            class="form-control"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Date of
                                            Birth</label><input type="date" name="nominee_dob" class="form-control">
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Mobile
                                            No</label><input type="text" name="nominee_mobile" class="form-control"
                                            maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Alt.
                                            Mobile</label><input type="text" name="nominee_alternate_mobile"
                                            class="form-control" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Email
                                            Id</label><input type="email" name="nominee_email" class="form-control">
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Aadhar
                                            No.</label><input type="text" name="nominee_aadhar" class="form-control"
                                            maxlength="12"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PAN
                                            No.</label><input type="text" name="nominee_pan"
                                            class="form-control text-uppercase" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PIN
                                            Code</label><input type="text" name="nominee_pincode" class="form-control"
                                            maxlength="6"></div>
                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">State</label><input type="text"
                                            name="nominee_state" class="form-control"></div>
                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">District</label><input type="text"
                                            name="nominee_district" class="form-control"></div>
                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">Address</label><input type="text"
                                            name="nominee_address" class="form-control"></div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tab-docs">
                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3">Landowner Documents</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-3"><label class="form-label text-secondary small">Aadhar
                                            (.pdf)</label><input type="file" name="aadhar_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_aadhar_pdf"></div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">PAN
                                            (.pdf)</label><input type="file" name="pan_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_pan_pdf"></div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Bank Passbook
                                            (.pdf)</label><input type="file" name="bank_passbook_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_bank_passbook_pdf"></div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Passport Photo
                                            (Img)</label><input type="file" name="passport_photo"
                                            class="form-control form-control-sm" accept="image/*">
                                        <div id="link_passport_photo"></div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Signature
                                            (Img)</label><input type="file" name="sign"
                                            class="form-control form-control-sm" accept="image/*">
                                        <div id="link_sign"></div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Khatiyaan
                                            (.pdf)</label><input type="file" name="khatiyaan_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_khatiyaan_pdf"></div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Jamabandi
                                            (.pdf)</label><input type="file" name="jamabandi_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_jamabandi_pdf"></div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">LO Agreement
                                            (.pdf)</label><input type="file" name="lo_agreement_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_lo_agreement_pdf"></div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Registry Deed
                                            (.pdf)</label><input type="file" name="registry_deed_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_registry_deed_pdf"></div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Link Deed
                                            (.pdf)</label><input type="file" name="link_deed_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_link_deed_pdf"></div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Final Deed
                                            (.pdf)</label><input type="file" name="final_deed_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_final_deed_pdf"></div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Other Doc
                                            (.pdf)</label><input type="file" name="other_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_other_pdf"></div>
                                    </div>
                                </div>

                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3">Nominee Documents</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Aadhar
                                            (.pdf)</label><input type="file" name="nom_aadhar_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_nom_aadhar_pdf"></div>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee PAN
                                            (.pdf)</label><input type="file" name="nom_pan_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_nom_pan_pdf"></div>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Bank
                                            Passbook</label><input type="file" name="nom_bank_passbook_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_nom_bank_passbook_pdf"></div>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Passport
                                            (.pdf)</label><input type="file" name="nom_passport_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_nom_passport_pdf"></div>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Photo
                                            (Img)</label><input type="file" name="nom_passport_photo"
                                            class="form-control form-control-sm" accept="image/*">
                                        <div id="link_nom_passport_photo"></div>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Other
                                            Doc</label><input type="file" name="nom_other_pdf"
                                            class="form-control form-control-sm" accept=".pdf">
                                        <div id="link_nom_other_pdf"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer bg-light border-top-0">
                            <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn text-white px-5 shadow-sm fw-medium"
                                style="background-color: var(--brand-primary);" id="saveBtn">Save Landowner</button>
                        </div>
                    </form>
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

    <!-- 🔥 DATA TABLES EXPORT/PRINT LIBRARIES 🔥 -->
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

    <script>
        $(document).ready(function() {
            let mode = 'add';

            // ========================================================
            // 🔥 GLOBAL CONTEXT & AUTO-LOCK FETCHING 🔥
            // ========================================================
            let globalContext = null;
            let prefilledCompanyName = '';
            let prefilledBranchName = '';

            $.get('/api/v1/context', function(res) {
                globalContext = res;
                if (!globalContext.is_god && globalContext.company_id) {
                    $.get(`/api/v1/companies/${globalContext.company_id}`, function(cRes) {
                        if (cRes.status === 'success') {
                            prefilledCompanyName = cRes.data.company_name;
                            if (globalContext.branch_id) {
                                $.get(`/api/v1/branches/${globalContext.branch_id}`, function(
                                bRes) {
                                    if (bRes.status === 'success') {
                                        prefilledBranchName =
                                            `${prefilledCompanyName} - ${bRes.data.branch_name} (${bRes.data.branch_id})`;
                                    }
                                });
                            }
                        }
                    });
                }
            });

            $('[data-permission-dynamic]').each(function() {
                let suffix = $(this).data('permission-dynamic');
                $(this).attr('data-permission', window.rbacPrefix + '_' + suffix);
            });

            function debounce(func, delay) {
                let timer;
                return function(...args) {
                    clearTimeout(timer);
                    timer = setTimeout(() => func.apply(this, args), delay);
                };
            }

            // ========================================================
            // 🔥 NAYA: DROPDOWNS & AADHAR CHECK LOGIC 🔥
            // ========================================================

            // 1. Fetch Companies (With Callback Support)
            function loadCompanies(callback = null) {
                $.get('/api/v1/landowners/dropdown/companies', function(res) {
                    let opts = '<option value="">-- Select Company --</option>';
                    if (res.data) res.data.forEach(c => opts +=
                        `<option value="${c.id}">${c.company_name}</option>`);
                    $('#f_company').html(opts);

                    if (typeof callback === 'function') {
                        callback();
                    }
                });
            }

            // 2. Fetch Branches
            function loadBranches(companyId) {
                if (!companyId) {
                    $('#f_branch').html('<option value="">-- Select Branch --</option>').prop('disabled', true);
                    return;
                }
                $.get(`/api/v1/landowners/dropdown/branches?company_id=${companyId}`, function(res) {
                    let opts = '<option value="">Head Office</option>';
                    if (res.data) res.data.forEach(b => opts +=
                        `<option value="${b.id}">${b.branch_name}</option>`);
                    $('#f_branch').html(opts).prop('disabled', false);
                    loadPhases(companyId, '');
                    loadDependentAgents(companyId, '');
                });
            }

            // 3. Fetch Phases
            function loadPhases(companyId, branchId) {
                let url = `/api/v1/landowners/dropdown/phases?company_id=${companyId}`;
                if (branchId) url += `&branch_id=${branchId}`;
                $.get(url, function(res) {
                    let opts = '<option value="">-- Select Phase --</option>';
                    if (res.data) res.data.forEach(p => opts +=
                        `<option value="${p.id}">${p.phase_name}</option>`);
                    $('#f_phase').html(opts).prop('disabled', false);
                });
            }

            // 4. Fetch Agents
            function loadDependentAgents(companyId, branchId) {
                let url = `/api/v1/landowners/dropdown/agents?company_id=${companyId}`;
                if (branchId) url += `&branch_id=${branchId}`;
                $.get(url, function(res) {
                    let opts = '<option value="">-- Select Agent --</option>';
                    if (res.data) res.data.forEach(a => opts +=
                        `<option value="${a.agent_id}">${a.display_name}</option>`);
                    $('#f_agent').html(opts).prop('disabled', false);
                });
            }

            $('#f_company').change(function() {
                loadBranches($(this).val());
            });
            $('#f_branch').change(function() {
                loadPhases($('#f_company').val(), $(this).val());
                loadDependentAgents($('#f_company').val(), $(this).val());
            });

            // Address Parsing Function
            function fillAddressFields(addressString, prefix) {
                if (!addressString) return;
                let mappings = {
                    'Ward No': 'ward_no',
                    'Mohalla/Village': 'mohalla',
                    'Panchayat/Circle': 'panchayat',
                    'P.O': 'po',
                    'P.S.': 'ps',
                    'Block': 'block',
                    'District': 'district',
                    'State': 'state',
                    'Pincode': 'pincode',
                    'Landmark': 'landmark'
                };
                let parts = addressString.split(', ');
                let currentKey = null;
                let currentValue = "";
                parts.forEach(part => {
                    let kv = part.split(' :- ');
                    if (kv.length >= 2 && mappings[kv[0].trim()]) {
                        if (currentKey) $(`input[name="${prefix}_${mappings[currentKey]}"]`).val(
                            currentValue.trim());
                        currentKey = kv[0].trim();
                        currentValue = kv.slice(1).join(' :- ');
                    } else if (currentKey) {
                        currentValue += ', ' + part;
                    }
                });
                if (currentKey) $(`input[name="${prefix}_${mappings[currentKey]}"]`).val(currentValue.trim());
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

            // AADHAR CHECK EVENT
            $('#btnCheckAadhar').click(function() {
                let aadhar = $('#check_aadhar_no').val();
                let msgBox = $('#aadharCheckMsg');
                if (aadhar.length !== 12) {
                    msgBox.html(
                        '<span class="text-danger fw-bold">Please enter a valid 12-digit Aadhar.</span>'
                        );
                    return;
                }

                msgBox.html(
                    '<span class="text-info"><i class="fas fa-spinner fa-spin"></i> Checking Database...</span>'
                    );

                $.ajax({
                    url: '/api/v1/landowners/check-aadhar',
                    type: 'POST',
                    data: {
                        aadhar: aadhar
                    },
                    headers: {
                        'Authorization': 'Bearer ' + (localStorage.getItem('emp_token') ||
                            localStorage.getItem('admin_token'))
                    },
                    success: function(res) {
                        if (res.status === 'success' && res.data) {
                            msgBox.html(
                                '<span class="text-success fw-bold"><i class="fas fa-check-circle"></i> Data Found! Generating New Copy.</span>'
                                );
                            let d = res.data;

                            Object.keys(d).forEach(key => {
                                if (['id', 'land_owner_id', 'land_id', 'company_id',
                                        'branch_id', 'phase_id', 'agent_id',
                                        'communication_address',
                                        'correspondence_address'
                                    ].includes(key)) return;
                                let input = $(`#loForm [name="${key}"]`);
                                if (input.length && input.attr('type') !== 'file' &&
                                    input.attr('type') !== 'radio') {
                                    if (typeof d[key] !== 'object' && d[key] !== null)
                                        input.val(d[key]);
                                }
                            });

                            if (d.company_id) {
                                $('#f_company').val(d.company_id);
                                loadBranches(d.company_id);
                                setTimeout(() => {
                                    if (d.branch_id) $('#f_branch').val(d.branch_id);
                                    loadPhases(d.company_id, d.branch_id);
                                    loadDependentAgents(d.company_id, d.branch_id);
                                    setTimeout(() => {
                                        if (d.phase_id) $('#f_phase').val(d
                                            .phase_id);
                                        if (d.agent_id) $('#f_agent').val(d
                                            .agent_id);
                                    }, 500);
                                }, 500);
                            }

                            fillAddressFields(d.communication_address, 'comm');
                            fillAddressFields(d.correspondence_address, 'corr');
                            if (d.communication_address && d.communication_address === d
                                .correspondence_address) {
                                $('#sameAsComm').prop('checked', true).trigger('change');
                            }

                            $('#f_b_branch').val(d.bank_branch_text);

                            if (d.khesra_no) {
                                $('#f_kh_old').val(d.khesra_no.old_khesra_no);
                                $('#f_kh_new').val(d.khesra_no.new_khesra_no);
                            }
                            if (d.khata) {
                                $('#f_kha_old').val(d.khata.old_khata);
                                $('#f_kha_new').val(d.khata.new_khata);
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
                            const docFields = ['aadhar_pdf', 'pan_pdf', 'bank_passbook_pdf',
                                'passport_photo', 'sign', 'khatiyaan_pdf', 'jamabandi_pdf',
                                'lo_agreement_pdf', 'registry_deed_pdf', 'link_deed_pdf',
                                'final_deed_pdf', 'other_pdf', 'nom_aadhar_pdf',
                                'nom_pan_pdf', 'nom_bank_passbook_pdf', 'nom_passport_pdf',
                                'nom_passport_photo', 'nom_other_pdf'
                            ];
                            docFields.forEach(field => {
                                let filePath = d[field];
                                let input = $(`#loForm [name="${field}"]`);
                                if (input.length && filePath) {
                                    $('#loForm').append(
                                        `<input type="hidden" name="old_${field}" class="old-doc-hidden" value="${filePath}">`
                                        );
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

                            $('#edit_id').val('');
                        } else {
                            msgBox.html(
                                '<span class="text-danger fw-bold">No previous record found!</span>'
                                );
                        }
                    }
                });
            });


            // ========================================================
            // 🔥 MODAL & FORM OPERATIONS 🔥
            // ========================================================
            window.openModal = function(type, id = null) {
                mode = type;
                $('#loForm')[0].reset();
                $('#branch_id_hidden').val('');
                $('#modalTitle').text(type === 'add' ? 'Register Landowner' : 'Edit Landowner');
                $('.nav-tabs button:first').tab('show');
                $('.file-preview-wrapper').hide().find('.preview-content').empty();
                $('#aadharCheckMsg').empty();

                $('#f_company').prop('disabled', false).html('<option value="">Loading...</option>');
                $('#f_branch').prop('disabled', true).val('');
                $('#f_phase').prop('disabled', true).val('');
                $('#f_agent').prop('disabled', true).val('');
                $('.old-doc-hidden').remove();

                loadCompanies(function() {

                    $('#landownerModal').modal(
                    'show'); // 🔥 FIX: Ye line miss ho gayi thi! Ab form popup open hoga.

                    if (type === 'edit') {
                        $.get({
                            url: `/api/v1/landowners/${id}`,
                            success: function(r) {
                                let d = r.data;
                                $('#edit_id').val(d.id);

                                if (d.company_id) {
                                    $('#f_company').val(d.company_id);
                                    loadBranches(d.company_id);
                                    setTimeout(() => {
                                        if (d.branch_id) $('#f_branch').val(d
                                            .branch_id);
                                        loadPhases(d.company_id, d.branch_id);
                                        loadDependentAgents(d.company_id, d
                                            .branch_id);
                                        setTimeout(() => {
                                            if (d.phase_id) $('#f_phase')
                                                .val(d.phase_id);
                                            if (d.agent_id) $('#f_agent')
                                                .val(d.agent_id);
                                        }, 500);
                                    }, 500);
                                }

                                Object.keys(d).forEach(key => {
                                    let input = $(`#loForm [name="${key}"]`);
                                    if (input.length && input.attr('type') !==
                                        'file' && input.attr('type') !== 'radio') {
                                        if (typeof d[key] === 'object' && d[key] !==
                                            null) return;
                                        if (key !== 'branch_id' && key !==
                                            'company_id' && key !== 'phase_id' &&
                                            key !== 'agent_id') {
                                            input.val(d[key]);
                                        }
                                    }
                                });
                                $('#f_b_branch').val(d.bank_branch_text);

                                fillAddressFields(d.communication_address, 'comm');
                                fillAddressFields(d.correspondence_address, 'corr');
                                if (d.communication_address && d.communication_address === d
                                    .correspondence_address) {
                                    $('#sameAsComm').prop('checked', true).trigger(
                                    'change');
                                }

                                if (d.khesra_no) {
                                    $('#f_kh_old').val(d.khesra_no.old_khesra_no);
                                    $('#f_kh_new').val(d.khesra_no.new_khesra_no);
                                }
                                if (d.khata) {
                                    $('#f_kha_old').val(d.khata.old_khata);
                                    $('#f_kha_new').val(d.khata.new_khata);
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

                                const loDocFields = ['aadhar_pdf', 'pan_pdf',
                                    'bank_passbook_pdf', 'passport_photo', 'sign',
                                    'khatiyaan_pdf', 'jamabandi_pdf',
                                    'lo_agreement_pdf', 'registry_deed_pdf',
                                    'link_deed_pdf', 'final_deed_pdf', 'other_pdf',
                                    'nom_aadhar_pdf', 'nom_pan_pdf',
                                    'nom_bank_passbook_pdf', 'nom_passport_pdf',
                                    'nom_passport_photo', 'nom_other_pdf'
                                ];
                                loDocFields.forEach(field => {
                                    let filePath = d[field];
                                    let input = $(`#loForm [name="${field}"]`);
                                    if (input.length && filePath) {
                                        let wrapper = input.next(
                                            '.file-preview-wrapper');
                                        let content = wrapper.find(
                                            '.preview-content');
                                        let fullUrl = filePath.startsWith('/') ?
                                            filePath : '/' + filePath;
                                        let ext = filePath.split('.').pop()
                                            .toLowerCase();
                                        let imageExts = ['jpg', 'jpeg', 'png',
                                            'webp', 'bmp'
                                        ];
                                        if (imageExts.includes(ext)) {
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

                    } else {
                        // ADD MODE
                        if (globalContext) {
                            if (globalContext.is_god) {
                                $('#f_company').prop('disabled', false);
                            } else {
                                if (globalContext.company_id) {
                                    setTimeout(() => {
                                        $('#f_company').val(globalContext.company_id).prop(
                                            'disabled', true).trigger('change');
                                        if (globalContext.branch_id) {
                                            setTimeout(() => {
                                                $('#f_branch').val(globalContext
                                                    .branch_id).prop('disabled',
                                                    true).trigger('change');
                                            }, 500);
                                        }
                                    }, 500);
                                }
                            }
                        }
                    }

                });
            };

            $(document).on('click', '.edit-btn', function() {
                openModal('edit', $(this).data('id'));
            });

            $('#loForm').submit(function(e) {
                e.preventDefault();
                let formData = new FormData(this);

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
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        $('#landownerModal').modal('hide');
                        if (typeof table !== 'undefined') table.ajax.reload(null, false);
                        showMessage(res.message, 'success');
                    },
                    error: function(err) {
                        let errMsg = 'Something went wrong!';
                        if (err.responseJSON && err.responseJSON.message) errMsg = err
                            .responseJSON.message;
                        showMessage(errMsg, 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).text('Save Landowner');
                    }
                });
            });

            $(document).on('click', '.view-btn', function() {
                $.get({
                    url: `/api/v1/landowners/${$(this).data('id')}`,
                    success: function(res) {
                        let d = res.data;
                        $('#v_lo_id').text(d.land_owner_id || 'N/A');
                        $('#v_land_id').text(d.land_id || 'N/A');
                        $('#v_branch').text(d.branch ? d.branch.branch_name : 'N/A');
                        $('#v_agent').text(d.agent_id || 'N/A');
                        $('#v_name').text(d.land_owner_name);
                        $('#v_mobile').text(d.mobile1);
                        $('#v_docs').text(
                            `Aadhar: ${d.lo_aadhar||'N/A'} / PAN: ${d.lo_pan||'N/A'}`);
                        $('#v_khesra').text(
                            `Old: ${d.khesra_no?.old_khesra_no||'-'} / New: ${d.khesra_no?.new_khesra_no||'-'}`
                            );
                        $('#v_khata').text(
                            `Old: ${d.khata?.old_khata||'-'} / New: ${d.khata?.new_khata||'-'}`
                            );
                        $('#v_rakwa').text(formatRakwa(d.rakuwa));
                        $('#v_chauhaddi').html(formatChauhaddi(d.chauhaddi));
                        $('#v_land_value').text(`₹ ${d.total_land_value}`);
                        $('#v_agent_comm').text(`₹ ${d.agent_total_land_value}`);
                        $('#viewModal').modal('show');
                    }
                });
            });

            $(document).on('click', '.delete-btn', function() {
                if (confirm("Delete Landowner?")) {
                    $.ajax({
                        url: `/api/v1/landowners/${$(this).data('id')}`,
                        type: 'DELETE',
                        success: function() {
                            table.ajax.reload(null, false);
                        }
                    });
                }
            });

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

            // BULK DELETE & SELECTION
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

            $(document).on('change', '.row-checkbox', function() {
                if (isBulkAll) isBulkAll = false;
                let val = $(this).val();
                if ($(this).is(':checked')) {
                    selectedIds.add(val);
                } else {
                    selectedIds.delete(val);
                    $('#selectAllVisible').prop('checked', false);
                }
                updateFloatingBar();
            });

            $(document).on('change', '#selectAllVisible', function() {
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

            $('#selectAllDbBtn').click(function() {
                Swal.fire({
                    title: 'Select Entire Database?',
                    text: "Kya aap is table ka pura data select karna chahte hain?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, Select All!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        isBulkAll = true;
                        $('.row-checkbox').prop('checked', true);
                        $('#selectAllVisible').prop('checked', true);
                        updateFloatingBar();
                    }
                });
            });

            $('#closeFloatingBar').click(function() {
                isBulkAll = false;
                selectedIds.clear();
                $('.row-checkbox, #selectAllVisible').prop('checked', false);
                updateFloatingBar();
            });

            $('#bulkDeleteBtn').click(function() {
                Swal.fire({
                    title: 'Are you sure?',
                    text: isBulkAll ? "Aap table ka SAARA data delete karne wale hain!" :
                        `Aap ${selectedIds.size} records delete karne wale hain!`,
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, Delete!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: '/api/v1/landowners/bulk-delete',
                            type: 'POST',
                            data: {
                                is_bulk_all: isBulkAll,
                                ids: Array.from(selectedIds),
                                view_type: window.currentViewType
                            },
                            success: function(res) {
                                $('#closeFloatingBar').trigger('click');
                                table.ajax.reload(null, false);
                                showMessage(res.message, 'success');
                            }
                        });
                    }
                });
            });

            // PRINT BUTTONS
            $(document).on('click', '.print-list-btn', function(e) {
                e.preventDefault();
                let portalPrefix = window.location.pathname.split('/')[1];
                let token = localStorage.getItem('emp_token') || localStorage.getItem('admin_token');
                let printUrl =
                    `/${portalPrefix}/landowners/print-list?view_type=${window.currentViewType}&token=${token}`;
                window.open(printUrl, '_blank');
            });

            $(document).on('click', '.print-btn', function(e) {
                e.preventDefault();
                let id = $(this).data('id');
                let portalPrefix = window.location.pathname.split('/')[1];
                let token = localStorage.getItem('emp_token') || localStorage.getItem('admin_token');
                let printUrl = `/${portalPrefix}/landowners/print/${id}?token=${token}`;
                window.open(printUrl, '_blank');
            });

            window.showMessage = function(message, type = 'success') {
                let modal = $('#responseModal');
                let header = modal.find('.modal-header');
                let icon = $('#responseModalIcon');
                let btn = $('#responseModalBtn');
                let closeBtn = modal.find('.btn-close');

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

            const formatChauhaddi = (json) => {
                if (!json) return 'N/A';
                return `<b>N:</b> ${json.north||'-'}, <b>S:</b> ${json.south||'-'}, <b>E:</b> ${json.east||'-'}, <b>W:</b> ${json.west||'-'}`;
            };

            // DATATABLE INITIALIZATION
            let table = $('#landownerTable').DataTable({
                language: {
                    infoFiltered: ""
                },
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/api/v1/landowners',
                    data: function(d) {
                        d.view_type = window.currentViewType;
                    }
                },
                dom: '<"row mb-3"<"col-md-6"B><"col-md-6"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>',
                buttons: [{
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel me-1"></i> Export All',
                    className: 'btn btn-success btn-sm shadow-sm rounded-3 secured-item',
                    attr: {
                        'data-permission-dynamic': 'export'
                    },
                    action: function(e, dt, button, config) {
                        let self = this;
                        let oldLength = dt.page.len();
                        dt.page.len(-1).draw();
                        dt.one('draw', function() {
                            $.fn.dataTable.ext.buttons.excelHtml5.action.call(self, e,
                                dt, button, config);
                            dt.page.len(oldLength).draw();
                        });
                    }
                }, ],
                columns: [{
                        data: 'id',
                        orderable: false,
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
                        data: 'land_owner_name'
                    },
                    {
                        data: 'agent_id',
                        render: d => d ? d : 'N/A'
                    },
                    {
                        data: 'mobile1'
                    },
                    {
                        data: 'id',
                        orderable: false,
                        render: d => `
                        <div class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-light text-info view-btn secured-item" data-permission="${window.rbacPrefix}_view" data-id="${d}"><i class="fas fa-eye"></i></button>
                            <button type="button" class="btn btn-sm btn-light text-primary edit-btn secured-item" data-permission="${window.rbacPrefix}_edit" data-id="${d}"><i class="fas fa-edit"></i></button>
                            <button type="button" class="btn btn-sm btn-light text-secondary print-btn secured-item" data-permission="${window.rbacPrefix}_print" data-id="${d}"><i class="fas fa-print"></i></button>
                            <button type="button" class="btn btn-sm btn-light text-danger delete-btn secured-item" data-permission="${window.rbacPrefix}_delete" data-id="${d}"><i class="fas fa-trash-alt"></i></button>
                        </div>`
                    }
                ],
                drawCallback: function(settings) {
                    renderMobileCards(settings.json.data);

                    $('[data-permission-dynamic]').each(function() {
                        let suffix = $(this).attr('data-permission-dynamic');
                        $(this).attr('data-permission', window.rbacPrefix + '_' + suffix);
                    });

                    if (typeof window.applyPermissions === 'function') {
                        window.applyPermissions();
                    }
                }
            });

            function renderMobileCards(data) {
                let html = '';
                if (!data || data.length === 0) {
                    html = '<div class="text-center p-3 text-muted bg-light rounded">No landowners found.</div>';
                } else {
                    data.forEach(d => {
                        html += `<div class="mobile-item position-relative">
                        <div class="position-absolute top-0 end-0 mt-3 me-3">
                            <input type="checkbox" class="form-check-input row-checkbox" value="${d.id}" style="transform: scale(1.3);">
                        </div>
                        <div class="d-flex flex-column mb-2">
                            <h6 class="fw-bold text-dark mb-1 pe-4">${d.land_owner_name}</h6>
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <span class="badge bg-light border text-primary"><i class="fas fa-user-tie me-1"></i> ${d.land_owner_id}</span>
                            </div>
                        </div>
                        <div class="small text-muted mt-2"><i class="fas fa-phone me-1"></i> ${d.mobile1}</div>
                        ${d.agent_id ? `<div class="small text-muted mt-1"><i class="fas fa-briefcase me-1"></i> Agent: ${d.agent_id}</div>` : ''}
                        
                        <div class="mt-3 pt-3 border-top d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-light text-info flex-fill fw-bold view-btn secured-item" data-permission="${window.rbacPrefix}_view" data-id="${d.id}"><i class="fas fa-eye"></i></button>
                            <button type="button" class="btn btn-sm btn-light text-primary flex-fill fw-bold edit-btn secured-item" data-permission="${window.rbacPrefix}_edit" data-id="${d.id}"><i class="fas fa-edit"></i></button>
                            <button type="button" class="btn btn-sm btn-light text-secondary flex-fill fw-bold print-btn secured-item" data-permission="${window.rbacPrefix}_print" data-id="${d.id}"><i class="fas fa-print"></i></button>
                            <button type="button" class="btn btn-sm btn-light text-danger flex-fill fw-bold delete-btn secured-item" data-permission="${window.rbacPrefix}_delete" data-id="${d.id}"><i class="fas fa-trash-alt"></i></button>
                        </div>
                    </div>`;
                    });
                }
                $('#mobileCardsContainer').html(html);

                $('[data-permission-dynamic]').each(function() {
                    let suffix = $(this).attr('data-permission-dynamic');
                    $(this).attr('data-permission', window.rbacPrefix + '_' + suffix);
                });

                if (typeof window.applyPermissions === 'function') window.applyPermissions();
            }

        });
    </script>
@endpush
